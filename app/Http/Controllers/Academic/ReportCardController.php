<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\ReportPublishRequest;
use App\Models\AcademicAuditLog;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\PromotionDecision;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\StudentGrade;
use App\Models\TeachingAssignment;
use App\Services\Academic\AcademicAccess;
use App\Services\Academic\ReportCardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportCardController extends Controller
{
    public function __construct(private AcademicAccess $access, private ReportCardService $reports) {}

    public function index(Request $request): View
    {
        abort_unless($this->access->isAdmin($request->user()) || $request->user()->teacher || $request->user()->student, 403);
        $semesters = Semester::with('academic_year')->orderByDesc('id')->get();
        $semester = $semesters->firstWhere('id', $request->integer('semester_id')) ?? $semesters->firstWhere('is_active', true) ?? $semesters->first();
        $classroom = $request->filled('classroom_id') ? Classroom::findOrFail($request->integer('classroom_id')) : null;
        if (! $classroom) {
            $classrooms = Classroom::with(['major', 'teacher'])->withCount('class_enrollments')->where('academic_year_id', $semester?->academic_year_id ?? 0)
                ->when(! $this->access->isAdmin($request->user()), function ($q) use ($request): void {
                    if ($request->user()->teacher) {
                        $q->where('teacher_id', $request->user()->teacher->id);
                    } else {
                        $q->whereHas('class_enrollments', fn ($q) => $q->where('student_id', $request->user()->student->id));
                    }
                })
                ->when($request->search, fn ($q, $search) => $q->where(fn ($q) => $q->where('grade_level', 'like', '%'.$search.'%')->orWhereHas('major', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))))
                ->orderBy('grade_level')->orderBy('class_number')->paginate(in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 10)->withQueryString();

            return view('pages.academic.grades.classes', ['classrooms' => $classrooms, 'semesters' => $semesters, 'semester' => $semester, 'section' => 'reports', 'title' => 'Rapor Semester']);
        }
        if ($request->user()->student && ! $this->access->isAdmin($request->user())) {
            abort_unless($classroom->class_enrollments()->where('student_id', $request->user()->student->id)->exists(), 403);
        } else {
            $this->access->classroom($request->user(), $classroom);
        }
        $enrollments = ClassEnrollment::with(['student', 'classroom.major'])
            ->where('classroom_id', $classroom->id)
            ->where('academic_year_id', $semester?->academic_year_id ?? 0)
            ->when(! $this->access->isAdmin($request->user()), function ($q) use ($request): void {
                if ($request->user()->teacher) {
                    $q->whereHas('classroom', fn ($q) => $q->where('teacher_id', $request->user()->teacher->id));
                } else {
                    $q->where('student_id', $request->user()->student->id);
                }
            })
            ->when($request->search, fn ($q, $search) => $q->whereHas('student', fn ($q) => $q->where('name', 'like', '%'.$search.'%')))
            ->paginate(in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 10)->withQueryString();
        $reports = ReportCard::where('semester_id', $semester?->id ?? 0)->whereIn('class_enrollment_id', $enrollments->pluck('id'))->get()->keyBy('class_enrollment_id');
        $assignments = TeachingAssignment::with('subject')->where('semester_id', $semester?->id ?? 0)->whereIn('classroom_id', $enrollments->pluck('classroom_id'))->get()->groupBy('classroom_id');
        $submitted = StudentGrade::whereIn('teaching_assignment_id', $assignments->flatten()->pluck('id'))
            ->whereIn('student_id', $enrollments->pluck('student_id'))->where('status', 'submitted')->get()->groupBy('student_id');

        return view('pages.academic.reports.index', compact('semesters', 'semester', 'classroom', 'enrollments', 'reports', 'assignments', 'submitted'));
    }

    public function prepare(Request $request, ClassEnrollment $enrollment): View
    {
        if ($request->user()->student && ! $this->access->isAdmin($request->user())) {
            abort_unless($enrollment->student_id === $request->user()->student->id, 403);
        } else {
            $this->access->classroom($request->user(), $enrollment->classroom);
        }
        $semesters = Semester::with('academic_year')->where('academic_year_id', $enrollment->academic_year_id)->orderBy('id')->get();
        $semester = $semesters->firstWhere('id', $request->integer('semester_id'))
            ?? $semesters->firstWhere('is_active', true) ?? $semesters->first();
        abort_unless($semester, 404);
        $report = ReportCard::with('items')->where('class_enrollment_id', $enrollment->id)->where('semester_id', $semester->id)->first();
        $assignments = TeachingAssignment::with(['subject', 'teacher'])->where('classroom_id', $enrollment->classroom_id)
            ->where('semester_id', $semester->id)->orderBy('id')->get();
        $grades = StudentGrade::whereIn('teaching_assignment_id', $assignments->pluck('id'))
            ->where('student_id', $enrollment->student_id)->get()->keyBy('teaching_assignment_id');
        $isSubmitted = fn (TeachingAssignment $assignment): bool => $grades->get($assignment->id)?->status === 'submitted'
            && $grades->get($assignment->id)?->final_score !== null;
        $missing = $assignments->reject($isSubmitted);
        $complete = $assignments->isNotEmpty() && $missing->isEmpty();
        $attendance = $this->reports->attendance($enrollment, $semester);
        $history = $report ? AcademicAuditLog::where('subject_type', 'report_card')->where('subject_id', $report->id)->latest('id')->get() : collect();

        return view('pages.academic.reports.prepare', compact('enrollment', 'semesters', 'semester', 'report', 'assignments', 'grades', 'missing', 'complete', 'attendance', 'history'));
    }

    public function show(Request $request, ReportCard $report): View
    {
        if ($request->user()->student && ! $this->access->isAdmin($request->user())) {
            abort_unless($report->enrollment->student_id === $request->user()->student->id && $report->status === 'published', 403);
        } else {
            $this->access->classroom($request->user(), $report->enrollment->classroom);
        }
        $report->load('items');
        $decision = PromotionDecision::where('class_enrollment_id', $report->class_enrollment_id)->where('semester_id', $report->semester_id)
            ->whereIn('status', ['final', 'applied'])->first();
        $history = AcademicAuditLog::where('subject_type', 'report_card')->where('subject_id', $report->id)->latest('id')->get();

        return view('pages.academic.reports.show', compact('report', 'decision', 'history'));
    }

    public function publish(ReportPublishRequest $request, ClassEnrollment $enrollment): RedirectResponse
    {
        $this->access->classroom($request->user(), $enrollment->classroom);
        $report = $this->reports->publish($enrollment, Semester::findOrFail($request->integer('semester_id')), $request->user()->id, $request->validated('homeroom_note'));

        toastr()->success('Rapor berhasil diterbitkan.');

        return redirect()->route('reports.show', $report);
    }

    public function reopen(Request $request, ReportCard $report): RedirectResponse
    {
        $this->access->classroom($request->user(), $report->enrollment->classroom);
        $data = $request->validate(['reason' => 'required|string|max:2000']);
        $this->reports->reopen($report, $request->user()->id, $data['reason']);

        toastr()->success('Rapor dibuka kembali. Versi sebelumnya tersimpan dalam riwayat.');

        return redirect()->route('reports.index', ['semester_id' => $report->semester_id, 'classroom_id' => $report->enrollment->classroom_id]);
    }
}
