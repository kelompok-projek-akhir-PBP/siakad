<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeachingAssignmentController extends Controller
{
    public function index(Request $request): View
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $activeSemester = Semester::where('is_active', true)->first();
        $selectedSemesterId = $request->has('semester_id')
            ? $request->input('semester_id')
            : $activeSemester?->id;
        $selectedClassroomId = $request->input('classroom_id');

        $assignments = TeachingAssignment::with(['semester.academic_year', 'classroom.major', 'subject', 'teacher'])
            ->when($selectedSemesterId, fn ($q) => $q->where('semester_id', $selectedSemesterId))
            ->when($selectedClassroomId, fn ($q) => $q->where('classroom_id', $selectedClassroomId))
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('teacher', function ($tq) use ($search) {
                        $tq->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('nip', 'LIKE', "%{$search}%");
                    })->orWhereHas('subject', function ($sq) use ($search) {
                        $sq->where('name', 'LIKE', "%{$search}%");
                    })->orWhereHas('classroom', function ($cq) use ($search) {
                        $cq->where('grade_level', 'LIKE', "%{$search}%")
                            ->orWhere('class_number', 'LIKE', "%{$search}%");
                    });
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $semesters = Semester::with('academic_year')->orderBy('id', 'desc')->get();
        $classrooms = Classroom::with('major')->orderBy('grade_level')->orderBy('class_number')->get();
        $subjects = Subject::where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();

        return view('pages.academic.teaching-assignment.index', compact(
            'assignments',
            'semesters',
            'classrooms',
            'subjects',
            'teachers',
            'selectedSemesterId',
            'selectedClassroomId'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
            'weekly_jp_target' => ['required', 'integer', 'min:1', 'max:40'],
        ]);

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

        $validated = $request->validate([
            'semester_id' => ['required', 'exists:semesters,id'],
            'classroom_id' => ['required', 'exists:classrooms,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'teacher_id' => ['required', 'exists:teachers,id'],
            'weekly_jp_target' => ['required', 'integer', 'min:1', 'max:40'],
        ]);

        $assignment->update($validated);
        toastr()->success('Berhasil memperbarui data penugasan mengajar');

        return redirect()->route('teaching-assignments.index');
    }

    public function destroy(string $id): RedirectResponse
    {
        $assignment = TeachingAssignment::findOrFail($id);
        $assignment->delete();
        toastr()->success('Berhasil menghapus data penugasan mengajar');

        return back();
    }
}
