<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Concerns\DeletesRecords;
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
    use DeletesRecords;

    public function __construct(private NotificationService $notifications) {}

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

    public function store(ClassroomStoreRequest $request)
    {
        $validated = $request->validated();
        $studentIds = array_values(array_unique($validated['student_ids'] ?? []));
        unset($validated['student_ids']);

        $this->ensureStudentsAvailable($studentIds, (int) $validated['academic_year_id']);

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

    public function show(string $id)
    {
        //
    }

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

    public function update(ClassroomUpdateRequest $request, string $id)
    {
        $classroom = Classroom::findOrFail($id);
        $validated = $request->validated();
        $studentIds = array_values(array_unique($validated['student_ids'] ?? []));
        unset($validated['student_ids']);

        $this->ensureStudentsAvailable($studentIds, (int) $validated['academic_year_id'], $classroom->id);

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

            // Jika tahun ajaran kelas diubah, penempatan siswa ikut pindah ke tahun yang sama
            ClassEnrollment::where('classroom_id', $classroom->id)
                ->update(['academic_year_id' => $classroom->academic_year_id]);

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

    public function destroy(Request $request, string $id)
    {
        $ids = $request->filled('ids') ? (array) $request->input('ids') : [$id];

        [$deleted, $blocked] = $this->deleteEach(Classroom::whereIn('id', $ids)->get());
        $this->flashDeleteResult($deleted, $blocked, 'kelas', 'Kelas yang masih punya siswa, penugasan, atau ujian tidak bisa dihapus. Keluarkan siswanya lewat menu Edit dulu.');

        return back();
    }

    /** Satu siswa hanya boleh punya satu kelas per tahun ajaran. */
    private function ensureStudentsAvailable(array $studentIds, int $academicYearId, ?int $classroomId = null): void
    {
        if ($studentIds === []) {
            return;
        }

        $taken = ClassEnrollment::with('student:id,name')
            ->whereIn('student_id', $studentIds)
            ->where('academic_year_id', $academicYearId)
            ->when($classroomId, fn ($q) => $q->where('classroom_id', '!=', $classroomId))
            ->get();

        if ($taken->isNotEmpty()) {
            $message = 'Siswa berikut sudah punya kelas di tahun ajaran ini: '.$taken->pluck('student.name')->implode(', ').'.';
            toastr()->error($message);

            throw ValidationException::withMessages(['student_ids' => $message]);
        }
    }
}
