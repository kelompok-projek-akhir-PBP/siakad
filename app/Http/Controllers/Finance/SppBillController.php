<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\FinanceIndexRequest;
use App\Http\Requests\Finance\SppBill\SppBillCancelRequest;
use App\Http\Requests\Finance\SppBill\SppBillPublishRequest;
use App\Http\Requests\Finance\SppBill\SppBillStoreRequest;
use App\Http\Requests\Finance\SppBill\SppRateAssignRequest;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\FinanceAuditLog;
use App\Models\SppBill;
use App\Models\SppBillingBatch;
use App\Models\SppRate;
use App\Models\StudentSppRate;
use App\Services\Finance\SppBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SppBillController extends Controller
{
    public function index(FinanceIndexRequest $request, SppBillingService $billing): View
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $years = AcademicYear::orderByDesc('start_date')->get();
        $year = $years->firstWhere('id', $request->integer('academic_year_id')) ?? $years->firstWhere('is_active', true) ?? $years->first();
        $classrooms = Classroom::with('major')->where('academic_year_id', $year?->id)->orderBy('grade_level')->orderBy('class_number')->get();
        $classroom = $request->filled('classroom_id') ? $classrooms->firstWhere('id', $request->integer('classroom_id')) : null;
        abort_if($request->filled('classroom_id') && ! $classroom, 404);

        $period = $request->input('period', now()->format('Y-m'));
        $filters = [
            'academic_year_id' => $year?->id ?? 0,
            'classroom_id' => $classroom?->id,
            'search' => $request->input('search'),
        ];
        $hasStudentFilters = $classroom !== null;
        $students = $billing->students($filters)
            ->when(! $hasStudentFilters, function ($query) {
                $query->whereRaw('1 = 0');
            })
            ->orderBy('name')->paginate($perPage)->withQueryString();
        $assignments = StudentSppRate::whereIn('student_id', $students->pluck('id'))
            ->whereDate('effective_month', '<=', $period.'-01')
            ->orderByDesc('effective_month')->get()->unique('student_id')->keyBy('student_id');
        $bills = SppBill::whereIn('student_id', $students->pluck('id'))->whereDate('period', $period.'-01')->get()->keyBy('student_id');
        $rates = SppRate::where('is_active', true)->orderBy('name')->get();
        $selectedCount = $students->total();
        $canManage = $request->user()->hasAnyRole(['admin', 'superadmin']) || $request->user()->can('finance.spp.manage');
        $legacyDrafts = SppBillingBatch::whereIn('status', ['draft', 'processing'])->orderBy('id')->get();

        return view('pages.finance.bills.index', compact('years', 'year', 'classrooms', 'classroom', 'period', 'filters', 'students', 'assignments', 'bills', 'rates', 'selectedCount', 'canManage', 'legacyDrafts', 'hasStudentFilters'));
    }

    public function assign(SppRateAssignRequest $request, SppBillingService $billing): RedirectResponse
    {
        $requestData = $request->validated();
        $count = $billing->assign($requestData, $request->user()->id);
        toastr()->success("Tarif berhasil ditetapkan untuk {$count} siswa.");

        return back();
    }

    public function store(SppBillStoreRequest $request, SppBillingService $billing): RedirectResponse
    {
        $requestData = $request->validated();
        $batch = $billing->issue($requestData, $request->user()->id);
        toastr()->success("{$batch->issued_count} tagihan diterbitkan, {$batch->skipped_count} siswa dilewati.");

        return back()->with('skippedStudents', $batch->skipped_students);
    }

    public function show(Request $request, SppBill $bill): View
    {
        $canManage = $request->user()->hasAnyRole(['admin', 'superadmin']) || $request->user()->can('finance.spp.manage');
        $canViewFinance = $canManage || $request->user()->can('finance.spp.view');
        abort_unless($canViewFinance || ($request->user()->student?->id === $bill->student_id && ! in_array($bill->status, ['draft', 'cancelled'], true)), 403);
        $attempts = $bill->attempts()->latest('id')->get();
        $audit = FinanceAuditLog::where('subject_type', 'spp_bills')->where('subject_id', $bill->id)->latest('id')->get();

        return view('pages.finance.bills.show', compact('bill', 'attempts', 'audit', 'canManage', 'canViewFinance'));
    }

    public function cancel(SppBillCancelRequest $request, SppBill $bill, SppBillingService $billing): RedirectResponse
    {
        $requestData = $request->validated();
        $billing->cancel($bill, $request->user()->id, $requestData['reason']);
        toastr()->success('Tagihan berhasil dibatalkan. Riwayat pembayaran tetap disimpan.');

        return back();
    }

    public function publish(SppBillPublishRequest $request, SppBillingBatch $batch, SppBillingService $billing): RedirectResponse
    {
        $billing->publish($batch);
        toastr()->success('Draf lama berhasil diterbitkan.');

        return to_route('spp.index');
    }
}
