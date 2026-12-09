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
        $enrollments = ClassEnrollment::with(['student', 'classroom.major'])->where('academic_year_id', $semester?->academic_year_id ?? 0)
            ->when(! $this->access->isAdmin($request->user()), fn ($q) => $q->whereHas('classroom', fn ($q) => $q->where('teacher_id', $request->user()->teacher->id)))
            ->when($request->search, fn ($q, $search) => $q->whereHas('student', fn ($q) => $q->where('name', 'like', '%'.$search.'%')))
            ->paginate(in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 10)->withQueryString();
        $decisions = PromotionDecision::where('semester_id', $semester?->id ?? 0)->whereIn('class_enrollment_id', $enrollments->pluck('id'))->get()->keyBy('class_enrollment_id');
        $evaluations = $semester ? $enrollments->mapWithKeys(fn ($e) => [$e->id => $this->promotions->evaluate($e, $semester)]) : collect();
        $targets = Classroom::with(['major', 'academic_year'])->whereHas('academic_year', fn ($q) => $q->where('start_date', '>', $semester?->academic_year?->end_date ?? '9999-12-31'))->get();
        $settings = SystemSetting::whereIn('setting_key', ['promotion.max_failed', 'promotion.max_alpa', 'promotion.graduation_level'])->pluck('setting_value', 'setting_key');

        return view('pages.academic.promotions.index', compact('semesters', 'semester', 'enrollments', 'decisions', 'evaluations', 'targets', 'settings'));
    }

    public function decide(PromotionDecisionRequest $request, ClassEnrollment $enrollment): RedirectResponse
    {
        $this->access->classroom($request->user(), $enrollment->classroom);
        $data = $request->validated();
        $this->promotions->decide($enrollment, Semester::findOrFail($data['semester_id']), $request->user(), $data['decision'], $data['reason'],
            empty($data['target_classroom_id']) ? null : Classroom::findOrFail($data['target_classroom_id']));

        toastr()->success('Keputusan kenaikan kelas disimpan.');

        return back();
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
