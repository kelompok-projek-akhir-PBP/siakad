<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\GradebookUpdateRequest;
use App\Models\AcademicAuditLog;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\GradeAssessment;
use App\Models\GradeAssessmentScore;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\StudentGrade;
use App\Models\TeachingAssignment;
use App\Services\Academic\AcademicAccess;
use App\Services\Academic\GradebookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GradebookController extends Controller
{
    public function __construct(private AcademicAccess $access, private GradebookService $gradebook) {}

    public function index(Request $request): View
    {
        abort_unless($this->access->isAdmin($request->user()) || $request->user()->teacher, 403);
        $semesters = Semester::with('academic_year')->orderByDesc('id')->get();
        $semester = $semesters->firstWhere('id', $request->integer('semester_id')) ?? $semesters->firstWhere('is_active', true) ?? $semesters->first();
        $classroom = $request->filled('classroom_id') ? Classroom::findOrFail($request->integer('classroom_id')) : null;
        if (! $classroom) {
            $classrooms = Classroom::with(['major', 'teacher'])->withCount('class_enrollments')
                ->where('academic_year_id', $semester?->academic_year_id ?? 0)
                ->when(! $this->access->isAdmin($request->user()), fn ($q) => $q->where(fn ($q) => $q->where('teacher_id', $request->user()->teacher->id)
                    ->orWhereHas('teaching_assignments', fn ($q) => $q->where('teacher_id', $request->user()->teacher->id)->where('semester_id', $semester?->id))))
                ->when($request->search, fn ($q, $search) => $q->where(fn ($q) => $q->where('grade_level', 'like', '%'.$search.'%')->orWhereHas('major', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))))
                ->orderBy('grade_level')->orderBy('class_number')->paginate(in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 10)->withQueryString();

            return view('pages.academic.grades.classes', ['classrooms' => $classrooms, 'semesters' => $semesters, 'semester' => $semester, 'section' => 'grades', 'title' => 'Penilaian']);
        }
        $assignments = TeachingAssignment::with(['classroom.major', 'subject', 'semester.academic_year', 'teacher'])
            ->where('classroom_id', $classroom->id)->where('semester_id', $semester?->id ?? 0)
            ->when(! $this->access->isAdmin($request->user()), fn ($q) => $q->where(fn ($q) => $q->where('teacher_id', $request->user()->teacher->id)
                ->orWhereHas('classroom', fn ($q) => $q->where('teacher_id', $request->user()->teacher->id))))
            ->when($request->search, fn ($q, $search) => $q->whereHas('subject', fn ($q) => $q->where('name', 'like', '%'.$search.'%')))
            ->orderByDesc('semester_id')->paginate(in_array((int) $request->per_page, [10, 25, 50, 100]) ? (int) $request->per_page : 10)->withQueryString();

        abort_unless($this->access->isAdmin($request->user()) || $classroom->teacher_id === $request->user()->teacher?->id
            || $classroom->teaching_assignments()->where('semester_id', $semester?->id)->where('teacher_id', $request->user()->teacher?->id)->exists(), 403);

        return view('pages.academic.grades.index', compact('assignments', 'classroom', 'semesters', 'semester'));
    }

    public function show(Request $request, TeachingAssignment $assignment): View
    {
        $canManage = $this->access->isAdmin($request->user()) || ($request->user()->teacher && $request->user()->teacher->id === $assignment->teacher_id);
        if (! $canManage) {
            $this->access->classroom($request->user(), $assignment->classroom);
        }
        $policy = $this->gradebook->policy($assignment);
        $assessments = GradeAssessment::where('teaching_assignment_id', $assignment->id)->get();
        $enrollments = ClassEnrollment::with('student')->where('classroom_id', $assignment->classroom_id)->where('academic_year_id', $assignment->semester->academic_year_id)
            ->when($request->search, fn ($q, $search) => $q->whereHas('student', fn ($q) => $q->where('name', 'like', '%'.$search.'%')))
            ->orderBy('id')->paginate(in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 10)->withQueryString();
        $grades = StudentGrade::where('teaching_assignment_id', $assignment->id)->get()->keyBy('student_id');
        $results = $enrollments->mapWithKeys(fn ($e) => [$e->student_id => $grades->get($e->student_id)?->status === 'submitted'
            ? $grades[$e->student_id]->calculation : $this->gradebook->calculate($assignment, $e->student_id)]);
        $scores = GradeAssessmentScore::whereIn('grade_assessment_id', $assessments->pluck('id'))->get()->keyBy(fn ($s) => $s->grade_assessment_id.':'.$s->student_id);
        $locked = $grades->contains('status', 'submitted') || ! $canManage;
        $activeAssessment = $assessments->firstWhere('id', $request->integer('assessment_id'))
            ?? $assessments->firstWhere('is_included', true) ?? $assessments->first();
        $allStudents = ClassEnrollment::where('classroom_id', $assignment->classroom_id)
            ->where('academic_year_id', $assignment->semester->academic_year_id)->pluck('student_id');
        $totalStudents = $allStudents->count();
        $completedStudents = $allStudents->filter(fn (int $studentId) => $this->gradebook->calculate($assignment, $studentId)['complete'])->count();

        return view('pages.academic.grades.show', compact('assignment', 'policy', 'assessments', 'enrollments', 'grades', 'results', 'scores', 'locked', 'activeAssessment', 'completedStudents', 'totalStudents'));
    }

    public function settings(Request $request, TeachingAssignment $assignment): View
    {
        $this->access->assignment($request->user(), $assignment);
        $policy = $this->gradebook->policy($assignment);
        $assessments = GradeAssessment::where('teaching_assignment_id', $assignment->id)->get();
        $locked = StudentGrade::where('teaching_assignment_id', $assignment->id)->where('status', 'submitted')->exists();

        return view('pages.academic.grades.settings', compact('assignment', 'policy', 'assessments', 'locked'));
    }

    public function update(GradebookUpdateRequest $request, TeachingAssignment $assignment): RedirectResponse
    {
        if ($request->input('operation') === 'reopen') {
            $this->access->classroom($request->user(), $assignment->classroom);
        } else {
            $this->access->assignment($request->user(), $assignment);
        }
        $data = $request->validated();
        DB::transaction(function () use ($request, $assignment, $data): void {
            TeachingAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            if ($data['operation'] === 'reopen') {
                $this->access->classroom($request->user(), $assignment->classroom);
                $published = ReportCard::where('semester_id', $assignment->semester_id)->where('status', 'published')
                    ->whereHas('enrollment', fn ($q) => $q->where('classroom_id', $assignment->classroom_id))->exists();
                if ($published) {
                    throw ValidationException::withMessages(['grades' => 'Buka kembali seluruh rapor terbit pada kelas ini sebelum mengoreksi nilai.']);
                }
                AcademicAuditLog::create(['user_id' => $request->user()->id, 'action' => 'grades.reopened', 'subject_type' => 'teaching_assignment',
                    'subject_id' => $assignment->id, 'reason' => $data['reason'], 'before' => StudentGrade::where('teaching_assignment_id', $assignment->id)->get()->toArray()]);
                StudentGrade::where('teaching_assignment_id', $assignment->id)->update(['status' => 'draft', 'submitted_at' => null]);

                return;
            }
            $this->gradebook->assertEditable($assignment);
            switch ($data['operation']) {
                case 'policy':
                    if ($data['weight_activity'] + $data['weight_lesson'] + $data['weight_exam'] !== 100 || $data['weight_uts'] + $data['weight_uas'] !== 100) {
                        throw ValidationException::withMessages(['policy' => 'Total bobot utama dan total bobot UTS/UAS masing-masing harus 100%.']);
                    }
                    $this->gradebook->policy($assignment)->update(collect($data)->only(['kkm', 'weight_activity', 'weight_lesson', 'weight_exam', 'weight_uts', 'weight_uas'])->all());
                    break;
                case 'sync':
                    $this->gradebook->syncSources($assignment);
                    break;
                case 'assessment':
                    $assessment = ! empty($data['assessment_id']) ? GradeAssessment::where('teaching_assignment_id', $assignment->id)->findOrFail($data['assessment_id']) : new GradeAssessment(['teaching_assignment_id' => $assignment->id]);
                    $assessment->fill(collect($data)->only(['title', 'category', 'weight'])->all());
                    $assessment->is_included = $request->boolean('is_included');
                    $assessment->save();
                    break;
                case 'scores':
                    $assessment = GradeAssessment::where('teaching_assignment_id', $assignment->id)->findOrFail($data['assessment_id']);
                    $students = ClassEnrollment::where('classroom_id', $assignment->classroom_id)
                        ->where('academic_year_id', $assignment->semester->academic_year_id)->pluck('student_id')->flip();
                    foreach ($data['scores'] ?? [] as $studentId => $score) {
                        if ($score === null || $score === '' || ! $students->has((int) $studentId)) {
                            continue;
                        }
                        $previous = GradeAssessmentScore::where('grade_assessment_id', $assessment->id)->where('student_id', $studentId)->first();
                        $record = GradeAssessmentScore::updateOrCreate(['grade_assessment_id' => $assessment->id, 'student_id' => $studentId], [
                            'score' => $score, 'is_exempt' => false, 'reason' => $data['reason'] ?? 'Input nilai massal',
                            'updated_by_user_id' => $request->user()->id,
                        ]);
                        AcademicAuditLog::create(['user_id' => $request->user()->id, 'action' => 'score.updated', 'subject_type' => 'grade_assessment_score',
                            'subject_id' => $record->id, 'reason' => $data['reason'] ?? 'Input nilai massal', 'before' => $previous?->toArray(), 'after' => $record->toArray()]);
                    }
                    break;
                case 'score':
                case 'description':
                    ClassEnrollment::where('classroom_id', $assignment->classroom_id)->where('academic_year_id', $assignment->semester->academic_year_id)->where('student_id', $data['student_id'])->firstOrFail();
                    if ($data['operation'] === 'score') {
                        $assessment = GradeAssessment::where('teaching_assignment_id', $assignment->id)->findOrFail($data['assessment_id'] ?? 0);
                        if (! $request->boolean('is_exempt') && ($data['score'] ?? null) === null) {
                            throw ValidationException::withMessages(['score' => 'Isi nilai atau tandai pengecualian.']);
                        }
                        $previous = GradeAssessmentScore::where('grade_assessment_id', $assessment->id)->where('student_id', $data['student_id'])->first();
                        $score = GradeAssessmentScore::updateOrCreate(['grade_assessment_id' => $assessment->id, 'student_id' => $data['student_id']], [
                            'score' => $request->boolean('is_exempt') ? null : $data['score'], 'is_exempt' => $request->boolean('is_exempt'),
                            'reason' => $data['reason'], 'updated_by_user_id' => $request->user()->id]);
                        AcademicAuditLog::create(['user_id' => $request->user()->id, 'action' => 'score.updated', 'subject_type' => 'grade_assessment_score', 'subject_id' => $score->id,
                            'reason' => $data['reason'], 'before' => $previous?->toArray(), 'after' => $score->toArray()]);
                    } else {
                        StudentGrade::updateOrCreate(['teaching_assignment_id' => $assignment->id, 'student_id' => $data['student_id']], [
                            'description' => $data['description'] ?? null, 'updated_by_user_id' => $request->user()->id]);
                    }
                    break;
                case 'submit':
                    $this->gradebook->submit($assignment, $request->user()->id);
                    break;
            }
        });

        toastr()->success('Penilaian berhasil diperbarui.');

        return back();
    }
}
