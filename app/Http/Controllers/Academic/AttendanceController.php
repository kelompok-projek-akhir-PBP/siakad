<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Schedules;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->input('date', now()->toDateString());
        $classroomId = $request->input('classroom_id');
        $dayOfWeek = Carbon::parse($date)->dayOfWeekIso;

        $schedules = Schedules::with([
            'teaching_assignment.classroom.major',
            'teaching_assignment.subject',
            'teaching_assignment.teacher.user',
            'start_slot',
            'end_slot',
        ])
            ->where('day_of_week', $dayOfWeek)
            ->when($classroomId, function ($query, $classroomId): void {
                $query->whereHas('teaching_assignment', function ($q) use ($classroomId): void {
                    $q->where('classroom_id', $classroomId);
                });
            })
            ->orderBy('start_slot_id')
            ->get();

        $sessions = AttendanceSession::with('records')
            ->whereDate('session_date', $date)
            ->whereIn('schedule_id', $schedules->pluck('id'))
            ->get()
            ->keyBy('schedule_id');

        $classrooms = Classroom::with('major')
            ->orderBy('grade_level')
            ->orderBy('class_number')
            ->get();

        return view('pages.academic.attendances.index', compact(
            'date',
            'classroomId',
            'schedules',
            'sessions',
            'classrooms',
        ));
    }

    public function open(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'schedule_id' => ['required', 'exists:schedules,id'],
            'session_date' => ['required', 'date'],
        ]);

        $schedule = Schedules::with('teaching_assignment')->findOrFail($validated['schedule_id']);
        $sessionDate = Carbon::parse($validated['session_date'])->startOfDay();

        $session = AttendanceSession::firstOrCreate(
            [
                'schedule_id' => $schedule->id,
                'session_date' => $sessionDate,
            ],
            [
                'teacher_id' => $schedule->teaching_assignment->teacher_id,
            ]
        );

        return redirect()->route('attendances.show', $session);
    }

    public function show(AttendanceSession $attendanceSession): View
    {
        $attendanceSession->load([
            'schedule.teaching_assignment.classroom.major',
            'schedule.teaching_assignment.subject',
            'schedule.teaching_assignment.teacher.user',
            'schedule.start_slot',
            'schedule.end_slot',
            'records',
        ]);

        $classroomId = $attendanceSession->schedule->teaching_assignment->classroom_id;

        $enrollments = ClassEnrollment::with('student.user')
            ->where('classroom_id', $classroomId)
            ->get()
            ->sortBy(fn ($enrollment) => $enrollment->student?->name ?? '')
            ->values();

        $recordsByStudent = $attendanceSession->records->keyBy('student_id');

        return view('pages.academic.attendances.show', [
            'session' => $attendanceSession,
            'enrollments' => $enrollments,
            'recordsByStudent' => $recordsByStudent,
        ]);
    }

    public function update(Request $request, AttendanceSession $attendanceSession): RedirectResponse
    {
        $validated = $request->validate([
            'records' => ['required', 'array'],
            'records.*.student_id' => ['required', 'exists:students,id'],
            'records.*.status' => ['required', 'in:hadir,sakit,izin,alpa'],
            'records.*.note' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($validated['records'] as $item) {
            AttendanceRecord::updateOrCreate(
                [
                    'attendance_session_id' => $attendanceSession->id,
                    'student_id' => $item['student_id'],
                ],
                [
                    'status' => $item['status'],
                    'note' => $item['note'] ?? null,
                    'updated_by_user_id' => auth()->id(),
                ]
            );
        }

        toastr()->success('Data absensi berhasil disimpan.');

        return redirect()->route('attendances.show', $attendanceSession);
    }
}
