<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\Classroom\ClassroomStoreRequest;
use App\Http\Requests\Academic\Classroom\ClassroomUpdateRequest;
use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClassroomController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $activeAcademicYear = AcademicYear::where('is_active', true)->first();
        $selectedAcademicYearId = $request->has('academic_year_id')
            ? $request->input('academic_year_id')
            : $activeAcademicYear?->id;
        $selectedMajorId = $request->input('major_id');

        $classrooms = Classroom::with(['academic_year', 'major', 'teacher'])
            ->withCount('class_enrollments')
            ->when($selectedAcademicYearId, fn ($q) => $q->where('academic_year_id', $selectedAcademicYearId))
            ->when($selectedMajorId, fn ($q) => $q->where('major_id', $selectedMajorId))
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('grade_level', 'LIKE', "%{$search}%")
                        ->orWhere('class_number', 'LIKE', "%{$search}%")
                        ->orWhereHas('major', function ($mq) use ($search) {
                            $mq->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('abbrevation', 'LIKE', "%{$search}%");
                        })
                        ->orWhereRaw(
                            "EXISTS (SELECT 1 FROM majors WHERE majors.id = classrooms.major_id AND CONCAT_WS(' ', classrooms.grade_level, majors.abbrevation, classrooms.class_number) LIKE ?)",
                            ["%{$search}%"]
                        );
                });
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $majors = Major::where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();

        return view('pages.academic.classroom.index', compact(
            'classrooms',
            'academicYears',
            'majors',
            'teachers',
            'selectedAcademicYearId',
            'selectedMajorId'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $majors = Major::where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();
        $students = Student::with('major')->orderBy('name')->get();
        $enrolledByYear = ClassEnrollment::select('academic_year_id', 'student_id')
            ->get()
            ->groupBy('academic_year_id')
            ->map(fn ($items) => $items->pluck('student_id')->values()->all())
            ->toArray();

        return view('pages.academic.classroom.create', compact('academicYears', 'majors', 'teachers', 'students', 'enrolledByYear'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ClassroomStoreRequest $request)
    {
        $validated = $request->validated();
        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        DB::transaction(function () use ($validated, $studentIds) {
            $classroom = Classroom::create($validated);

            foreach ($studentIds as $studentId) {
                ClassEnrollment::create([
                    'classroom_id' => $classroom->id,
                    'academic_year_id' => $classroom->academic_year_id,
                    'student_id' => $studentId,
                ]);
            }
        });

        toastr()->success('Berhasil menambahkan data kelas');

        return redirect()->route('classrooms.index');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $classroom = Classroom::findOrFail($id);
        $academicYears = AcademicYear::orderBy('name', 'desc')->get();
        $majors = Major::where('is_active', true)->orderBy('name')->get();
        $teachers = Teacher::orderBy('name')->get();
        $students = Student::with('major')->orderBy('name')->get();
        $enrolledStudentIds = ClassEnrollment::where('classroom_id', $classroom->id)
            ->pluck('student_id')
            ->all();
        $enrolledByYear = ClassEnrollment::where('classroom_id', '!=', $classroom->id)
            ->select('academic_year_id', 'student_id')
            ->get()
            ->groupBy('academic_year_id')
            ->map(fn ($items) => $items->pluck('student_id')->values()->all())
            ->toArray();

        return view('pages.academic.classroom.edit', compact(
            'classroom',
            'academicYears',
            'majors',
            'teachers',
            'students',
            'enrolledStudentIds',
            'enrolledByYear'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ClassroomUpdateRequest $request, string $id)
    {
        $classroom = Classroom::findOrFail($id);
        $validated = $request->validated();
        $studentIds = $validated['student_ids'] ?? [];
        unset($validated['student_ids']);

        DB::transaction(function () use ($classroom, $validated, $studentIds) {
            $classroom->update($validated);

            ClassEnrollment::where('classroom_id', $classroom->id)
                ->whereNotIn('student_id', $studentIds)
                ->delete();

            $existingIds = ClassEnrollment::where('classroom_id', $classroom->id)
                ->pluck('student_id')
                ->all();

            foreach (array_diff($studentIds, $existingIds) as $studentId) {
                ClassEnrollment::create([
                    'classroom_id' => $classroom->id,
                    'academic_year_id' => $classroom->academic_year_id,
                    'student_id' => $studentId,
                ]);
            }
        });

        toastr()->success('Berhasil memperbarui data kelas');

        return redirect()->route('classrooms.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        if ($request->filled('ids')) {
            $ids = (array) $request->input('ids');
            Classroom::whereIn('id', $ids)->delete();
            toastr()->success('Berhasil menghapus '.count($ids).' data kelas');

            return back();
        }

        $classroom = Classroom::findOrFail($id);
        $classroom->delete();
        toastr()->success('Berhasil menghapus data kelas');

        return back();
    }
}
