<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\PromotionDecisionRequest;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\PromotionDecision;
use App\Models\Semester;
use App\Models\SystemSetting;
use App\Services\Academic\AcademicAccess;
use App\Services\Academic\PromotionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(private AcademicAccess $access, private PromotionService $promotions) {}

    public function index(Request $request): View
    {
        abort_unless($this->access->isAdmin($request->user()) || $request->user()->teacher, 403);
        $semesters = Semester::with('academic_year')->where('type', 'genap')->orderByDesc('id')->get();
        $semester = $semesters->firstWhere('id', $request->integer('semester_id')) ?? $semesters->first();
        $classroom = $request->filled('classroom_id') ? Classroom::findOrFail($request->integer('classroom_id')) : null;
        if (! $classroom) {
            $classrooms = Classroom::with(['major', 'teacher'])->withCount('class_enrollments')
                ->where('academic_year_id', $semester?->academic_year_id ?? 0)
                ->when(! $this->access->isAdmin($request->user()), fn ($query) => $query
                    ->where('teacher_id', $request->user()->teacher->id))
                ->when($request->search, fn ($query, $search) => $query->where(fn ($query) => $query->where('grade_level', 'like', '%'.$search.'%')
                    ->orWhereHas('major', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))))
                ->orderBy('grade_level')->orderBy('class_number')
                ->paginate(in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 10)->withQueryString();

            return view('pages.academic.grades.classes', ['classrooms' => $classrooms, 'semesters' => $semesters, 'semester' => $semester, 'section' => 'promotions', 'title' => 'Kenaikan Kelas']);
        }
        $this->access->classroom($request->user(), $classroom);
        $enrollments = ClassEnrollment::with(['student', 'classroom.major'])->where('classroom_id', $classroom->id)
            ->where('academic_year_id', $semester?->academic_year_id ?? 0)
            ->when($request->search, fn ($query, $search) => $query->whereHas('student', fn ($query) => $query->where('name', 'like', '%'.$search.'%')))
            ->paginate(in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 10)->withQueryString();
        $decisions = PromotionDecision::where('semester_id', $semester?->id ?? 0)->whereIn('class_enrollment_id', $enrollments->pluck('id'))->get()->keyBy('class_enrollment_id');
        $evaluations = $semester ? $enrollments->mapWithKeys(fn ($e) => [$e->id => $this->promotions->evaluate($e, $semester)]) : collect();

        return view('pages.academic.promotions.index', compact('semesters', 'semester', 'classroom', 'enrollments', 'decisions', 'evaluations'));
    }

    public function decideForm(Request $request, ClassEnrollment $enrollment): View
    {
        $this->access->classroom($request->user(), $enrollment->classroom);
        $semesters = Semester::where('academic_year_id', $enrollment->academic_year_id)->where('type', 'genap')->orderByDesc('id')->get();
        $semester = $semesters->firstWhere('id', $request->integer('semester_id')) ?? $semesters->first();
        abort_unless($semester, 404);
        $decision = PromotionDecision::where('class_enrollment_id', $enrollment->id)->where('semester_id', $semester->id)->first();
        $evaluation = $this->promotions->evaluate($enrollment, $semester);
        $graduationLevel = (int) (SystemSetting::where('setting_key', 'promotion.graduation_level')->value('setting_value') ?? 12);
        $targets = Classroom::with(['major', 'academic_year'])
            ->whereHas('academic_year', fn ($query) => $query->where('start_date', '>', $semester->academic_year->end_date))
            ->orderBy('grade_level')->orderBy('class_number')->get();

        return view('pages.academic.promotions.decide', compact('enrollment', 'semester', 'decision', 'evaluation', 'graduationLevel', 'targets'));
    }

    public function settingsForm(Request $request): View
    {
        abort_unless($this->access->isAdmin($request->user()), 403);
        $settings = SystemSetting::whereIn('setting_key', ['promotion.max_failed', 'promotion.max_alpa', 'promotion.graduation_level'])->pluck('setting_value', 'setting_key');

        return view('pages.academic.promotions.settings', compact('settings'));
    }

    public function decide(PromotionDecisionRequest $request, ClassEnrollment $enrollment): RedirectResponse
    {
        $this->access->classroom($request->user(), $enrollment->classroom);
        $data = $request->validated();
        $this->promotions->decide($enrollment, Semester::findOrFail($data['semester_id']), $request->user(), $data['decision'], $data['reason'],
            empty($data['target_classroom_id']) ? null : Classroom::findOrFail($data['target_classroom_id']));

        toastr()->success('Keputusan kenaikan kelas disimpan.');

        return redirect()->route('promotions.index', ['semester_id' => $data['semester_id'], 'classroom_id' => $enrollment->classroom_id]);
    }

    public function apply(Request $request, PromotionDecision $decision): RedirectResponse
    {
        abort_unless($this->access->isAdmin($request->user()), 403);
        $this->promotions->apply($decision, $request->user()->id);

        toastr()->success('Keputusan diterapkan. Riwayat kelas lama tetap tersimpan.');

        return back();
    }

    public function settings(Request $request): RedirectResponse
    {
        abort_unless($this->access->isAdmin($request->user()), 403);
        $data = $request->validate(['max_failed' => 'required|integer|between:0,100', 'max_alpa' => 'required|numeric|between:0,100', 'graduation_level' => 'required|integer|between:1,12']);
        foreach ($data as $key => $value) {
            SystemSetting::updateOrCreate(['setting_key' => 'promotion.'.$key], ['setting_value' => (string) $value]);
        }

        toastr()->success('Kriteria kenaikan diperbarui.');

        return back();
    }

    public function retract(Request $request, PromotionDecision $decision): RedirectResponse
    {
        $this->access->classroom($request->user(), ClassEnrollment::findOrFail($decision->class_enrollment_id)->classroom);
        $data = $request->validate(['reason' => 'required|string|max:2000']);
        $this->promotions->retract($decision, $request->user()->id, $data['reason']);

        toastr()->success('Keputusan dibuka kembali untuk evaluasi.');

        return back();
    }
}
