<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\PeriodSlot;
use App\Models\Schedules;
use App\Models\Semester;
use App\Models\TeachingAssignment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canViewAll = $user->can('academic.schedule.view');
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $activeSemester = Semester::where('is_active', true)->first();
        $selectedSemesterId = $request->has('semester_id')
            ? $request->input('semester_id')
            : $activeSemester?->id;
        $selectedSemester = $selectedSemesterId ? Semester::find($selectedSemesterId) : null;
        $selectedMajorId = $request->input('major_id');

        $periodSlots = PeriodSlot::orderBy('slot_number')->get();
        $slotNumberById = $periodSlots->pluck('slot_number', 'id');

        $classrooms = Classroom::with([
            'major',
            'teacher',
            'teaching_assignments' => function ($query) use ($selectedSemesterId) {
                $query->when($selectedSemesterId, fn ($q) => $q->where('semester_id', $selectedSemesterId))
                    ->with('schedules');
            },
        ])
            ->when($selectedSemester?->academic_year_id, fn ($q, $yearId) => $q->where('academic_year_id', $yearId))
            ->when($selectedMajorId, fn ($q) => $q->where('major_id', $selectedMajorId))
            ->when(! $canViewAll, fn ($q) => $q->whereHas('class_enrollments', fn ($q) => $q->where('student_id', $user->student?->id ?? 0)))
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('grade_level', 'LIKE', "%{$search}%")
                        ->orWhere('class_number', 'LIKE', "%{$search}%")
                        ->orWhereHas('major', function ($mq) use ($search) {
                            $mq->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('abbrevation', 'LIKE', "%{$search}%");
                        })
                        ->orWhereRaw("CONCAT(grade_level, ' ', class_number) LIKE ?", ["%{$search}%"]);
                });
            })
            ->orderBy('grade_level')
            ->orderBy('major_id')
            ->orderBy('class_number')
            ->paginate($perPage)
            ->withQueryString();

        $classrooms->each(function ($classroom) use ($periodSlots, $slotNumberById) {
            $assignments = $classroom->teaching_assignments;
            $totalSubjects = $assignments->count();
            $totalJp = $assignments->sum('weekly_jp_target');
            $scheduledJp = 0;
            $completedSubjects = 0;

            foreach ($assignments as $assignment) {
                $usedJp = $assignment->schedules->sum(function ($schedule) use ($periodSlots, $slotNumberById) {
                    $startNum = $slotNumberById[$schedule->start_slot_id] ?? 0;
                    $endNum = $slotNumberById[$schedule->end_slot_id] ?? 0;

                    return $periodSlots
                        ->where('is_break', false)
                        ->whereBetween('slot_number', [$startNum, $endNum])
                        ->count();
                });

                $scheduledJp += $usedJp;
                if ($usedJp >= $assignment->weekly_jp_target) {
                    $completedSubjects++;
                }
            }

            $classroom->total_subjects = $totalSubjects;
            $classroom->completed_subjects = $completedSubjects;
            $classroom->uncompleted_subjects = max(0, $totalSubjects - $completedSubjects);
            $classroom->total_jp = $totalJp;
            $classroom->scheduled_jp = $scheduledJp;
            $classroom->remaining_jp = max(0, $totalJp - $scheduledJp);
        });

        $semesters = Semester::with('academic_year')->orderBy('id', 'desc')->get();
        $majors = Major::where('is_active', true)->orderBy('name')->get();

        return view('pages.academic.schedule.index', compact(
            'classrooms',
            'semesters',
            'majors',
            'selectedSemesterId',
            'selectedMajorId'
        ));
    }

    public function manage(Request $request, Classroom $classroom): View
    {
        $user = $request->user();

        if (! $user->can('academic.schedule.view')) {
            abort_unless($user->student && $classroom->class_enrollments()->where('student_id', $user->student->id)->exists(), 403);
        }

        $editable = $user->can('academic.schedule.edit');
        $activeSemester = Semester::where('is_active', true)->first();
        $selectedSemesterId = $request->input('semester_id', $activeSemester?->id);
        $classroom->load(['major', 'teacher', 'academic_year']);

        $periodSlots = PeriodSlot::orderBy('slot_number')->get();
        $slotNumberById = $periodSlots->pluck('slot_number', 'id');

        $assignments = collect();
        $schedules = collect();

        if ($selectedSemesterId) {
            $assignments = TeachingAssignment::with(['subject', 'teacher'])
                ->where('semester_id', $selectedSemesterId)
                ->where('classroom_id', $classroom->id)
                ->get();

            $schedules = Schedules::with(['teaching_assignment.subject', 'teaching_assignment.teacher', 'start_slot', 'end_slot'])
                ->whereIn('teaching_assignment_id', $assignments->pluck('id'))
                ->get();

            $assignments->each(function ($assignment) use ($schedules, $periodSlots, $slotNumberById) {
                $usedJp = $schedules
                    ->where('teaching_assignment_id', $assignment->id)
                    ->sum(function ($schedule) use ($periodSlots, $slotNumberById) {
                        $startNum = $slotNumberById[$schedule->start_slot_id] ?? 0;
                        $endNum = $slotNumberById[$schedule->end_slot_id] ?? 0;

                        return $periodSlots
                            ->where('is_break', false)
                            ->whereBetween('slot_number', [$startNum, $endNum])
                            ->count();
                    });

                $assignment->used_jp = $usedJp;
                $assignment->remaining_jp = max(0, $assignment->weekly_jp_target - $usedJp);
            });
        }

        $semesters = Semester::with('academic_year')->orderBy('id', 'desc')->get();
        $days = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        return view('pages.academic.schedule.manage', compact(
            'classroom',
            'semesters',
            'selectedSemesterId',
            'periodSlots',
            'assignments',
            'schedules',
            'days',
            'editable'
        ));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'teaching_assignment_id' => ['required', 'exists:teaching_assignments,id'],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'start_slot_id' => ['required', 'exists:period_slots,id'],
            'jp_count' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $assignment = TeachingAssignment::with(['subject', 'teacher'])->findOrFail($validated['teaching_assignment_id']);
        $startSlot = PeriodSlot::findOrFail($validated['start_slot_id']);

        if ($startSlot->is_break) {
            return response()->json(['message' => 'Tidak dapat menempatkan jadwal pada jam istirahat.'], 422);
        }

        $nonBreakSlots = PeriodSlot::where('is_break', false)
            ->where('slot_number', '>=', $startSlot->slot_number)
            ->orderBy('slot_number')
            ->take($validated['jp_count'])
            ->get();

        if ($nonBreakSlots->count() < $validated['jp_count']) {
            return response()->json(['message' => 'Jumlah slot jam pelajaran yang tersisa di hari ini tidak mencukupi.'], 422);
        }

        $endSlot = $nonBreakSlots->last();
        $targetSlotNumbers = $nonBreakSlots->pluck('slot_number')->all();

        $allSlots = PeriodSlot::all()->keyBy('id');

        $classroomSchedules = Schedules::whereHas('teaching_assignment', function ($q) use ($assignment) {
            $q->where('semester_id', $assignment->semester_id)
                ->where('classroom_id', $assignment->classroom_id);
        })->where('day_of_week', $validated['day_of_week'])->get();

        foreach ($classroomSchedules as $existing) {
            $exStart = $allSlots[$existing->start_slot_id]->slot_number ?? 0;
            $exEnd = $allSlots[$existing->end_slot_id]->slot_number ?? 0;
            foreach ($targetSlotNumbers as $num) {
                if ($num >= $exStart && $num <= $exEnd) {
                    return response()->json(['message' => 'Slot waktu tersebut sudah terisi di kelas ini.'], 422);
                }
            }
        }

        $teacherSchedules = Schedules::whereHas('teaching_assignment', function ($q) use ($assignment) {
            $q->where('semester_id', $assignment->semester_id)
                ->where('teacher_id', $assignment->teacher_id);
        })->where('day_of_week', $validated['day_of_week'])->get();

        foreach ($teacherSchedules as $existing) {
            $exStart = $allSlots[$existing->start_slot_id]->slot_number ?? 0;
            $exEnd = $allSlots[$existing->end_slot_id]->slot_number ?? 0;
            foreach ($targetSlotNumbers as $num) {
                if ($num >= $exStart && $num <= $exEnd) {
                    return response()->json([
                        'message' => "Bentrok jadwal: {$assignment->teacher->name} sudah mengajar di kelas lain pada jam tersebut.",
                    ], 422);
                }
            }
        }

        $schedule = Schedules::create([
            'teaching_assignment_id' => $assignment->id,
            'day_of_week' => $validated['day_of_week'],
            'start_slot_id' => $startSlot->id,
            'end_slot_id' => $endSlot->id,
        ]);

        return response()->json([
            'message' => 'Jadwal berhasil ditambahkan.',
            'schedule' => $schedule,
        ], 201);
    }

    public function destroy(Schedules $schedule): JsonResponse
    {
        if ($schedule->attendance_sessions()->exists()) {
            return response()->json(['message' => 'Jadwal ini sudah dipakai untuk absensi sehingga tidak bisa dihapus.'], 422);
        }

        $schedule->delete();

        return response()->json([
            'message' => 'Jadwal berhasil dihapus.',
        ]);
    }

    public function saveBatch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'semester_id' => ['required', 'exists:semesters,id'],
            'items' => ['nullable', 'array'],
            'items.*.teaching_assignment_id' => ['required', 'exists:teaching_assignments,id'],
            'items.*.day_of_week' => ['required', 'integer', 'between:1,6'],
            'items.*.start_slot_id' => ['required', 'exists:period_slots,id'],
            'items.*.jp_count' => ['required', 'integer', 'min:1', 'max:10'],
        ]);

        $slots = PeriodSlot::orderBy('slot_number')->get();
        $slotsById = $slots->keyBy('id');
        $lessonSlots = $slots->where('is_break', false)->values();

        try {
            DB::transaction(function () use ($validated, $slotsById, $lessonSlots) {
                $assignments = TeachingAssignment::with(['subject', 'teacher'])
                    ->where('classroom_id', $validated['classroom_id'])
                    ->where('semester_id', $validated['semester_id'])
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $wanted = [];
                $usedSlots = [];

                foreach ($validated['items'] ?? [] as $item) {
                    $assignment = $assignments->get($item['teaching_assignment_id']);
                    if (! $assignment) {
                        throw new RuntimeException('Ada mata pelajaran yang bukan milik kelas atau semester ini.');
                    }

                    $startSlot = $slotsById->get($item['start_slot_id']);
                    if (! $startSlot || $startSlot->is_break) {
                        throw new RuntimeException('Slot waktu tidak valid atau merupakan jam istirahat.');
                    }

                    $block = $lessonSlots
                        ->where('slot_number', '>=', $startSlot->slot_number)
                        ->take($item['jp_count'])
                        ->values();

                    if ($block->count() < $item['jp_count']) {
                        throw new RuntimeException("Slot jam pelajaran untuk {$assignment->subject->name} tidak mencukupi.");
                    }

                    $endSlot = $block->last();
                    $day = (int) $item['day_of_week'];

                    foreach (range($startSlot->slot_number, $endSlot->slot_number) as $number) {
                        if (isset($usedSlots[$day][$number])) {
                            throw new RuntimeException("{$assignment->subject->name} bertabrakan dengan mapel lain di kelas ini.");
                        }
                        $usedSlots[$day][$number] = true;
                    }

                    $key = $this->scheduleKey($assignment->id, $day, $startSlot->id, $endSlot->id);
                    $wanted[$key] = [
                        'assignment' => $assignment,
                        'day' => $day,
                        'start' => $startSlot,
                        'end' => $endSlot,
                    ];
                }

                $existing = Schedules::whereIn('teaching_assignment_id', $assignments->keys())
                    ->withCount('attendance_sessions')
                    ->get()
                    ->keyBy(fn ($s) => $this->scheduleKey($s->teaching_assignment_id, $s->day_of_week, $s->start_slot_id, $s->end_slot_id));

                $removed = $existing->except(array_keys($wanted));

                if ($removed->contains(fn ($s) => $s->attendance_sessions_count > 0)) {
                    throw new RuntimeException('Ada jadwal yang sudah dipakai untuk absensi, jadi tidak bisa dihapus atau dipindah. Kembalikan jadwal itu ke posisi semula.');
                }

                Schedules::whereIn('id', $removed->pluck('id'))->delete();

                foreach ($wanted as $key => $block) {
                    if ($existing->has($key)) {
                        continue; 
                    }

                    $this->ensureTeacherFree($block, $slotsById);

                    Schedules::create([
                        'teaching_assignment_id' => $block['assignment']->id,
                        'day_of_week' => $block['day'],
                        'start_slot_id' => $block['start']->id,
                        'end_slot_id' => $block['end']->id,
                    ]);
                }
            });
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Jadwal pelajaran berhasil disimpan.',
        ]);
    }

    private function scheduleKey(int|string $assignmentId, int|string $day, int|string $startSlotId, int|string $endSlotId): string
    {
        return ((int) $assignmentId).'|'.((int) $day).'|'.((int) $startSlotId).'|'.((int) $endSlotId);
    }

    private function ensureTeacherFree(array $block, Collection $slotsById): void
    {
        $assignment = $block['assignment'];

        $others = Schedules::where('day_of_week', $block['day'])
            ->whereHas('teaching_assignment', fn ($q) => $q
                ->where('semester_id', $assignment->semester_id)
                ->where('teacher_id', $assignment->teacher_id)
                ->where('classroom_id', '!=', $assignment->classroom_id))
            ->get();

        foreach ($others as $other) {
            $otherStart = $slotsById[$other->start_slot_id]->slot_number ?? 0;
            $otherEnd = $slotsById[$other->end_slot_id]->slot_number ?? 0;

            if ($block['start']->slot_number <= $otherEnd && $block['end']->slot_number >= $otherStart) {
                throw new RuntimeException("Bentrok jadwal: {$assignment->teacher->name} sudah mengajar di kelas lain pada hari dan jam tersebut.");
            }
        }
    }
}
