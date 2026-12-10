<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\Classroom\ClassroomStoreRequest;
use App\Http\Requests\Academic\Classroom\ClassroomUpdateRequest;
use App\Models\AcademicYear;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\GradingPolicy;
use App\Models\Major;
use App\Models\PromotionDecision;
use App\Models\ReportCard;
use App\Models\Student;
use App\Models\StudentGrade;
use App\Models\Teacher;
use App\Models\TeachingAssignment;
use App\Services\Notification\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassroomController extends Controller
{
    public function __construct(private NotificationService $notifications) {}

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

        $classroom = DB::transaction(function () use ($validated, $studentIds) {
            $classroom = Classroom::create($validated);

            foreach ($studentIds as $studentId) {
                ClassEnrollment::create([
                    'classroom_id' => $classroom->id,
                    'academic_year_id' => $classroom->academic_year_id,
                    'student_id' => $studentId,
                ]);
            }

            return $classroom;
        });

        $this->notifications->classroomAssigned($classroom, $studentIds);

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

        $addedStudentIds = DB::transaction(function () use ($classroom, $validated, $studentIds) {
            $protected = ClassEnrollment::where('classroom_id', $classroom->id)
                ->where(function ($query): void {
                    $query->whereIn('id', ReportCard::select('class_enrollment_id'))
                        ->orWhereIn('id', PromotionDecision::select('class_enrollment_id'))
                        ->orWhereIn('id', PromotionDecision::whereNotNull('target_enrollment_id')->select('target_enrollment_id'));
                });
            $submitted = StudentGrade::whereIn('teaching_assignment_id', TeachingAssignment::where('classroom_id', $classroom->id)->select('id'))->where('status', 'submitted');
            if ((clone $protected)->whereNotIn('student_id', $studentIds)->exists()
                || (clone $submitted)->whereNotIn('student_id', $studentIds)->exists()
                || (((int) $validated['academic_year_id'] !== $classroom->academic_year_id
                    || (int) $validated['grade_level'] !== $classroom->grade_level || (int) $validated['major_id'] !== $classroom->major_id)
                    && ($protected->exists() || $submitted->exists()))) {
                throw ValidationException::withMessages(['student_ids' => 'Keanggotaan kelas yang sudah memiliki rapor atau keputusan kenaikan tidak dapat dihapus atau dipindah tahun.']);
            }
            $classroom->update($validated);

            ClassEnrollment::where('classroom_id', $classroom->id)
                ->whereNotIn('student_id', $studentIds)
                ->delete();

            $existingIds = ClassEnrollment::where('classroom_id', $classroom->id)
                ->pluck('student_id')
                ->all();

            $addedStudentIds = array_values(array_diff($studentIds, $existingIds));
            foreach ($addedStudentIds as $studentId) {
                ClassEnrollment::create([
                    'classroom_id' => $classroom->id,
                    'academic_year_id' => $classroom->academic_year_id,
                    'student_id' => $studentId,
                ]);
            }

            return $addedStudentIds;
        });

        $this->notifications->classroomAssigned($classroom, $addedStudentIds);

        toastr()->success('Berhasil memperbarui data kelas');

        return redirect()->route('classrooms.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        $classroomIds = $request->filled('ids') ? (array) $request->input('ids') : [$id];
        $enrollmentIds = ClassEnrollment::whereIn('classroom_id', $classroomIds)->select('id');
        if (ReportCard::whereIn('class_enrollment_id', clone $enrollmentIds)->exists()
            || PromotionDecision::whereIn('class_enrollment_id', clone $enrollmentIds)->orWhereIn('target_classroom_id', $classroomIds)->exists()
            || GradingPolicy::whereIn('teaching_assignment_id', TeachingAssignment::whereIn('classroom_id', $classroomIds)->select('id'))->exists()) {
            throw ValidationException::withMessages(['classroom' => 'Kelas yang sudah dipakai penilaian, rapor, atau kenaikan tidak dapat dihapus.']);
        }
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
