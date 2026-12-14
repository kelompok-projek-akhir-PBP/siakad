<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\FinanceIndexRequest;
use App\Models\Classroom;
use App\Models\SppBill;
use App\Models\SppPaymentAttempt;
use Illuminate\View\View;

class SppReportController extends Controller
{
    public function index(FinanceIndexRequest $request): View
    {
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $period = $request->input('period', now()->format('Y-m'));
        $tab = $request->input('tab', 'bills');
        $hasClassroomFilter = $request->filled('classroom_id');
        $query = SppBill::whereDate('period', $period.'-01')->whereIn('status', ['unpaid', 'paid'])
            ->when($request->input('classroom_id'), function ($query, $classroomId) {
                $query->where('classroom_id', $classroomId);
            })
            ->when($request->input('search'), function ($query, $search) {
                $query->whereHas('student', function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%");
                });
            })
            ->when(! $hasClassroomFilter, function ($query) {
                $query->whereRaw('1 = 0');
            });
        $totals = [
            'billed' => (clone $query)->sum('amount'),
            'paid' => (clone $query)->where('status', 'paid')->sum('amount'),
            'outstanding' => (clone $query)->where('status', 'unpaid')->sum('amount'),
            'overdue' => (clone $query)->where('status', 'unpaid')->where('due_date', '<', today())->sum('amount'),
        ];
        $payments = SppPaymentAttempt::where('status', 'succeeded')->whereIn('spp_bill_id', (clone $query)->select('id'));
        $feesKnown = ! (clone $payments)->whereNull('gateway_fee')->exists();
        $fees = (clone $payments)->sum('gateway_fee');
        $bills = $tab === 'bills' ? $query->orderBy('student_id')->paginate($perPage)->withQueryString() : null;
        $attempts = $tab === 'transactions' ? SppPaymentAttempt::with('bill')
            ->whereHas('bill', function ($query) use ($request, $period) {
                $query->whereDate('period', $period.'-01')
                    ->when($request->input('classroom_id'), fn ($query, $id) => $query->where('classroom_id', $id));
            })
            ->when(! $hasClassroomFilter, function ($query) {
                $query->whereRaw('1 = 0');
            })
            ->when($request->input('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->input('search'), function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('reference_id', 'like', "%{$search}%")
                        ->orWhereHas('bill.student', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')->paginate($perPage)->withQueryString() : null;
        $classrooms = Classroom::with(['major', 'academic_year'])->orderByDesc('academic_year_id')->orderBy('grade_level')->get();

        return view('pages.finance.reports.index', compact('period', 'tab', 'bills', 'attempts', 'totals', 'feesKnown', 'fees', 'classrooms', 'hasClassroomFilter'));
    }
}
