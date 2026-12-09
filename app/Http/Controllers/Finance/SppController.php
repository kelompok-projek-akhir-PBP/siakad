<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\SppBulkRequest;
use App\Http\Requests\Finance\SppRateRequest;
use App\Jobs\PublishSppBatch;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\FinanceAuditLog;
use App\Models\Major;
use App\Models\SppBill;
use App\Models\SppBillingBatch;
use App\Models\SppPaymentAttempt;
use App\Models\SppRate;
use App\Models\StudentSppRate;
use App\Services\Finance\SppBillingService;
use App\Services\Finance\SppPaymentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SppController extends Controller
{
    public function __construct(private SppBillingService $billing, private SppPaymentService $payments) {}

    private function admin(Request $request, bool $manage = false): void
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'superadmin']) || $request->user()->can('finance.spp.manage')
            || (! $manage && $request->user()->can('finance.spp.view')), 403);
    }

    private function canManage(Request $request): bool
    {
        return $request->user()->hasAnyRole(['admin', 'superadmin']) || $request->user()->can('finance.spp.manage');
    }

    private function perPage(Request $request): int
    {
        return in_array($request->integer('per_page'), [10, 25, 50, 100]) ? $request->integer('per_page') : 10;
    }

    public function rates(Request $request): View
    {
        $this->admin($request);
        $rates = SppRate::when($request->search, fn ($q, $search) => $q->where('name', 'like', '%'.$search.'%'))->orderBy('name')->paginate($this->perPage($request))->withQueryString();
        $editing = $request->filled('edit') ? SppRate::findOrFail($request->integer('edit')) : null;

        return view('pages.finance.rates', ['rates' => $rates, 'editing' => $editing, 'canManage' => $this->canManage($request)]);
    }

    public function saveRate(SppRateRequest $request, ?SppRate $rate = null): RedirectResponse
    {
        DB::transaction(function () use ($request, $rate): void {
            $before = $rate?->toArray();
            $rate ??= new SppRate;
            $rate->fill($request->validated())->save();
            $this->billing->audit($request->user()->id, 'rate.saved', $rate, $before);
        });

        toastr()->success('Tarif disimpan. Penetapan tarif siswa dan nominal tagihan yang sudah ada tetap mengikuti riwayatnya.');

        return to_route('spp.rates');
    }

    public function index(Request $request): View
    {
        $this->admin($request);
        $request->validate(['search' => ['nullable', 'string', 'max:100'], 'period' => ['nullable', 'date_format:Y-m']]);
        $years = AcademicYear::orderByDesc('start_date')->get();
        $year = $years->firstWhere('id', $request->integer('academic_year_id')) ?? $years->firstWhere('is_active', true) ?? $years->first();
        $classroom = $request->filled('classroom_id') ? Classroom::with('major')->where('academic_year_id', $year?->id)->findOrFail($request->integer('classroom_id')) : null;
        $filters = ['academic_year_id' => $year?->id ?? 0, 'classroom_id' => $classroom?->id, 'major_id' => $request->integer('major_id') ?: null, 'search' => $request->search];
        $period = $request->input('period', now()->format('Y-m'));
        $common = ['years' => $years, 'year' => $year, 'classroom' => $classroom, 'filters' => $filters, 'period' => $period,
            'majors' => Major::orderBy('name')->get(), 'canManage' => $this->canManage($request)];
        if (! $classroom) {
            $classrooms = Classroom::with(['major', 'teacher'])->withCount('class_enrollments')->where('academic_year_id', $year?->id ?? 0)
                ->when($filters['major_id'], fn ($q, $id) => $q->where('major_id', $id))
                ->when($request->search, fn ($q, $search) => $q->where(fn ($q) => $q->where('grade_level', 'like', '%'.$search.'%')->orWhereHas('major', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))))
                ->orderBy('grade_level')->orderBy('class_number')->paginate($this->perPage($request))->withQueryString();

            return view('pages.finance.classes', $common + compact('classrooms'));
        }
        $students = $this->billing->students($filters)->orderBy('name')->paginate($this->perPage($request))->withQueryString();
        $assignments = StudentSppRate::whereIn('student_id', $students->pluck('id'))->whereDate('effective_month', '<=', $period.'-01')->orderByDesc('effective_month')->get()->unique('student_id')->keyBy('student_id');
        $bills = SppBill::whereIn('student_id', $students->pluck('id'))->whereDate('period', $period.'-01')->get()->keyBy('student_id');

        return view('pages.finance.students', $common + ['students' => $students, 'assignments' => $assignments, 'bills' => $bills,
            'rates' => SppRate::where('is_active', true)->orderBy('name')->get(), 'selectedCount' => $this->billing->students($filters)->count()]);
    }

    public function bulk(SppBulkRequest $request): View|RedirectResponse
    {
        $data = $request->validated();
        if ($data['operation'] === 'assign') {
            $count = $this->billing->assign($data, $request->user()->id);

            toastr()->success("Tarif ditetapkan untuk {$count} siswa.");

            return back();
        }
        if ($data['operation'] === 'preview') {
            $rows = $this->billing->preview($data);
            $data['request_key'] = (string) Str::uuid();
            $data['operation'] = 'draft';
            $data['selection'] = 'selected';
            $data['student_ids'] = $rows->pluck('student.id')->all();

            return view('pages.finance.preview', ['data' => $data, 'rows' => $rows]);
        }
        $batch = $this->billing->draft($data, $request->user()->id);

        toastr()->success('Draf disimpan. Periksa nominal sebelum menerbitkan tagihan.');

        return to_route('spp.batches.show', $batch);
    }

    public function batches(Request $request): View
    {
        $this->admin($request);
        $batches = SppBillingBatch::withCount('bills')->when($request->search, fn ($q, $search) => $q->where(fn ($q) => $q->where('period', 'like', '%'.$search.'%')->orWhere('id', $search)))
            ->orderByDesc('id')->paginate($this->perPage($request))->withQueryString();

        return view('pages.finance.batches', compact('batches'));
    }

    public function batch(Request $request, SppBillingBatch $batch): View
    {
        $this->admin($request);
        $bills = $batch->bills()->when($request->search, fn ($q, $search) => $q->whereHas('student', fn ($q) => $q->where('name', 'like', '%'.$search.'%')))->orderBy('id')->paginate($this->perPage($request))->withQueryString();
        $skips = $batch->skipped_students ?? [];

        return view('pages.finance.batch', ['batch' => $batch, 'bills' => $bills, 'skips' => $skips, 'canManage' => $this->canManage($request)]);
    }

    public function publish(Request $request, SppBillingBatch $batch): RedirectResponse
    {
        $this->admin($request, true);
        DB::transaction(function () use ($batch): void {
            $batch = SppBillingBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if ($batch->status === 'published') {
                return;
            }
            $batch->update(['status' => 'processing']);
            PublishSppBatch::dispatch($batch->id)->afterCommit();
        });

        toastr()->success('Penerbitan dijadwalkan. Muat ulang halaman untuk melihat hasil; tagihan tampil pada siswa setelah terbit.');

        return back();
    }

    public function mine(Request $request): View
    {
        abort_unless($request->user()->student, 403);
        $query = SppBill::where('student_id', $request->user()->student->id)->whereNotIn('status', ['draft', 'cancelled']);
        $outstanding = (clone $query)->where('status', 'unpaid')->sum('amount');
        $bills = $query->when($request->search, fn ($q, $search) => $q->where('period', 'like', '%'.$search.'%'))->orderByDesc('period')->paginate($this->perPage($request))->withQueryString();

        return view('pages.finance.mine', compact('bills', 'outstanding'));
    }

    private function billAccess(Request $request, SppBill $bill): void
    {
        if ($this->canManage($request) || $request->user()->can('finance.spp.view')) {
            return;
        }
        abort_unless($request->user()->student?->id === $bill->student_id && ! in_array($bill->status, ['draft', 'cancelled'], true), 403);
    }

    public function show(Request $request, SppBill $bill): View
    {
        $this->billAccess($request, $bill);
        $attempts = $bill->attempts()->latest('id')->get();
        $audit = FinanceAuditLog::where('subject_type', 'spp_bills')->where('subject_id', $bill->id)->latest('id')->get();

        return view('pages.finance.show', ['bill' => $bill, 'attempts' => $attempts, 'audit' => $audit, 'canManage' => $this->canManage($request),
            'canViewFinance' => $this->canManage($request) || $request->user()->can('finance.spp.view')]);
    }

    public function pay(Request $request, SppBill $bill): RedirectResponse
    {
        abort_unless($request->user()->student?->id === $bill->student_id, 403);
        $attempt = $this->payments->checkout($bill);
        if ($attempt->status === 'pending' && $attempt->checkout_url && (! $attempt->expires_at || $attempt->expires_at->isFuture())) {
            return redirect()->away($attempt->checkout_url);
        }

        $message = $attempt->review_reason ?? 'Periksa status pembayaran terakhir sebelum membuat checkout baru.';
        toastr()->error($message);

        return back()->withErrors(['payment' => $message]);
    }

    public function reconcile(Request $request, SppPaymentAttempt $attempt): RedirectResponse
    {
        $this->billAccess($request, $attempt->bill);
        $data = $request->validate(['session_id' => ['nullable', 'string', 'regex:/^ps-[a-zA-Z0-9-]+$/', 'max:100']]);
        if (! $this->canManage($request)) {
            abort_unless($request->user()->student?->id === $attempt->bill->student_id, 403);
            $data = [];
        }
        try {
            $result = $this->payments->reconcile($attempt, $data['session_id'] ?? null, $request->user()->id);
        } catch (ConnectionException|RequestException $exception) {
            toastr()->error('Xendit belum dapat dihubungi. Status pembayaran tetap tersimpan; silakan periksa kembali.');

            return back()->withErrors(['payment' => 'Xendit belum dapat dihubungi. Status pembayaran tetap tersimpan; silakan periksa kembali.']);
        }

        if ($result->status === 'review') {
            toastr()->error($result->review_reason ?? 'Transaksi perlu diperiksa oleh bendahara.');
        } else {
            toastr()->success('Status transaksi: '.($result->status === 'succeeded' ? 'berhasil, tagihan lunas' : $result->status));
        }

        return back();
    }

    public function cancel(Request $request, SppBill $bill): RedirectResponse
    {
        $this->admin($request, true);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->billing->cancel($bill, $request->user()->id, $data['reason']);

        toastr()->success('Tagihan dibatalkan. Terbitkan tagihan pengganti dari daftar kelas bila diperlukan.');

        return back();
    }

    public function transactions(Request $request): View
    {
        $this->admin($request);
        $request->validate(['status' => ['nullable', 'in:pending,review,succeeded,expired,failed,creating']]);
        $attempts = SppPaymentAttempt::with('bill')->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->search, fn ($q, $search) => $q->where(fn ($q) => $q->where('reference_id', 'like', '%'.$search.'%')->orWhereHas('bill.student', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))))
            ->latest('id')->paginate($this->perPage($request))->withQueryString();

        return view('pages.finance.transactions', compact('attempts'));
    }

    public function report(Request $request): View
    {
        $this->admin($request);
        $request->validate(['period' => ['nullable', 'date_format:Y-m'], 'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id']]);
        $period = $request->input('period', now()->format('Y-m'));
        $query = SppBill::whereDate('period', $period.'-01')->whereIn('status', ['unpaid', 'paid'])
            ->when($request->classroom_id, fn ($q, $id) => $q->where('classroom_id', $id))
            ->when($request->search, fn ($q, $search) => $q->whereHas('student', fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('nis', 'like', '%'.$search.'%')));
        $totals = ['billed' => (clone $query)->sum('amount'), 'paid' => (clone $query)->where('status', 'paid')->sum('amount'),
            'outstanding' => (clone $query)->where('status', 'unpaid')->sum('amount'),
            'overdue' => (clone $query)->where('status', 'unpaid')->where('due_date', '<', today())->sum('amount')];
        $payments = SppPaymentAttempt::where('status', 'succeeded')->whereHas('bill', fn ($q) => $q->whereDate('period', $period.'-01')
            ->when($request->classroom_id, fn ($q, $id) => $q->where('classroom_id', $id))
            ->when($request->search, fn ($q, $search) => $q->whereHas('student', fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('nis', 'like', '%'.$search.'%'))));
        $feesKnown = ! (clone $payments)->whereNull('gateway_fee')->exists();
        $fees = (clone $payments)->sum('gateway_fee');
        $bills = $query->orderBy('student_id')->paginate($this->perPage($request))->withQueryString();
        $classrooms = Classroom::with(['major', 'academic_year'])->orderByDesc('academic_year_id')->orderBy('grade_level')->get();

        return view('pages.finance.report', compact('period', 'bills', 'totals', 'feesKnown', 'fees', 'classrooms'));
    }
}
