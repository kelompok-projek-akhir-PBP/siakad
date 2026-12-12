<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\DeletesRecords;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TeachingAssignmentController extends Controller
{
    use DeletesRecords;

    public function index(Request $request): View
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $activeSemester = Semester::where('is_active', true)->first();
        $selectedSemesterId = $request->has('semester_id')
            ? $request->input('semester_id')
            : $activeSemester?->id;
        $selectedSemester = $selectedSemesterId ? Semester::find($selectedSemesterId) : null;
        $selectedMajorId = $request->input('major_id');
        $selectedStatus = $request->input('status');

        $classrooms = Classroom::with([
            'major',
            'teacher',
            'teaching_assignments' => function ($query) use ($selectedSemesterId) {
                $query->when($selectedSemesterId, fn ($q) => $q->where('semester_id', $selectedSemesterId))
                    ->with(['subject', 'teacher']);
            },
        ])
            ->when($selectedSemester?->academic_year_id, fn ($q, $yearId) => $q->where('academic_year_id', $yearId))
            ->when($selectedMajorId, fn ($q) => $q->where('major_id', $selectedMajorId))
            ->when($selectedStatus === 'assigned', function ($q) use ($selectedSemesterId) {
                $q->whereHas('teaching_assignments', fn ($tq) => $tq->when($selectedSemesterId, fn ($sq) => $sq->where('semester_id', $selectedSemesterId)));
            })
            ->when($selectedStatus === 'unassigned', function ($q) use ($selectedSemesterId) {
                $q->whereDoesntHave('teaching_assignments', fn ($tq) => $tq->when($selectedSemesterId, fn ($sq) => $sq->where('semester_id', $selectedSemesterId)));
            })
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('grade_level', 'LIKE', "%{$search}%")
                        ->orWhere('class_number', 'LIKE', "%{$search}%")
                        ->orWhereHas('major', fn ($mq) => $mq->where('name', 'LIKE', "%{$search}%")->orWhere('abbrevation', 'LIKE', "%{$search}%"))
                        ->orWhereHas('teacher', fn ($tq) => $tq->where('name', 'LIKE', "%{$search}%"));
                });
            })
            ->orderBy('grade_level')
            ->orderBy('major_id')
            ->orderBy('class_number')
            ->paginate($perPage)
            ->withQueryString();

        $semesters = Semester::with('academic_year')->orderBy('id', 'desc')->get();
        $majors = Major::where('is_active', true)->orderBy('name')->get();

        return view('pages.academic.teaching-assignment.index', compact(
            'classrooms',
            'semesters',
            'majors',
            'selectedSemesterId',
            'selectedMajorId',
            'selectedStatus'
        ));
    }

    public function manage(Request $request, Classroom $classroom): View
    {
        $activeSemester = Semester::where('is_active', true)->first();
        $selectedSemesterId = $request->input('semester_id', $activeSemester?->id);

        $classroom->load(['major', 'teacher', 'academic_year']);

        $assignments = TeachingAssignment::with(['subject', 'teacher', 'semester.academic_year'])
            ->where('classroom_id', $classroom->id)
            ->when($selectedSemesterId, fn ($q) => $q->where('semester_id', $selectedSemesterId))
            ->latest()
            ->get();

        $semesters = Semester::with('academic_year')->orderBy('id', 'desc')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();

        return view('pages.academic.teaching-assignment.manage', compact(
            'classroom',
            'assignments',
            'semesters',
            'subjects',
            'teachers',
            'selectedSemesterId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules($request), $this->messages());

        TeachingAssignment::create($validated);
        toastr()->success('Berhasil menambahkan data penugasan mengajar');

        return back();
    }

    public function edit(string $id): View
    {
        $assignment = TeachingAssignment::findOrFail($id);
        $semesters = Semester::with('academic_year')->orderBy('id', 'desc')->get();
        $classrooms = Classroom::with('major')->orderBy('grade_level')->orderBy('class_number')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();

        return view('pages.academic.teaching-assignment.edit', compact('assignment', 'semesters', 'classrooms', 'subjects', 'teachers'));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $assignment = TeachingAssignment::findOrFail($id);

        $validated = $request->validate($this->rules($request, $assignment), $this->messages());

        $assignment->update($validated);
        toastr()->success('Berhasil memperbarui data penugasan mengajar');

        return redirect()->route('teaching-assignments.index');
    }

    public function destroy(string $id): RedirectResponse
    {
        [$deleted, $blocked] = $this->deleteEach(TeachingAssignment::whereKey($id)->get());
        $this->flashDeleteResult($deleted, $blocked, 'penugasan mengajar', 'Penugasan yang sudah punya jadwal, nilai, materi, atau tugas tidak bisa dihapus. Cukup ganti guru pengampunya lewat menu Edit.');

        return back();
    }

    /** Aturan isian. Saat edit ($current terisi), mapel lama yang sudah nonaktif tetap boleh dipertahankan. */
    private function rules(Request $request, ?TeachingAssignment $current = null): array
    {
        return [
            'semester_id' => ['required', 'exists:semesters,id'],
            'classroom_id' => ['required', 'exists:classrooms,id', function ($attribute, $value, $fail) use ($request) {
                $semester = Semester::find($request->input('semester_id'));
                $classroom = Classroom::find($value);

                if ($semester && $classroom && $semester->academic_year_id != $classroom->academic_year_id) {
                    $fail('Kelas ini tidak berada di tahun ajaran dari semester yang dipilih.');
                }
            }],
            'subject_id' => [
                'required',
                $current ? 'exists:subjects,id' : Rule::exists('subjects', 'id')->where('is_active', true),
                Rule::unique('teaching_assignments', 'subject_id')
                    ->ignore($current?->id)
                    ->where(fn ($q) => $q
                        ->where('semester_id', $request->input('semester_id'))
                        ->where('classroom_id', $request->input('classroom_id'))),
            ],
            'teacher_id' => ['required', Rule::exists('teachers', 'id')->where('status', 'aktif')],
            'weekly_jp_target' => ['required', 'integer', 'min:1', 'max:40'],
        ];
    }

    private function messages(): array
    {
        return [
            'subject_id.unique' => 'Mata pelajaran ini sudah ada di kelas tersebut pada semester yang sama.',
            'subject_id.exists' => 'Mata pelajaran tidak valid atau sudah nonaktif.',
            'teacher_id.exists' => 'Guru tidak valid atau berstatus tidak aktif.',
        ];
    }
}
