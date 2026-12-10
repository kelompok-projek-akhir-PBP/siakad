<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\SppPayment\SppPaymentReconcileRequest;
use App\Models\SppBill;
use App\Models\SppPaymentAttempt;
use App\Services\Finance\SppPaymentService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SppPaymentController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->student, 403);
        $perPage = min(100, max(1, (int) $request->input('per_page', 10)));
        $query = SppBill::where('student_id', $request->user()->student->id)->whereNotIn('status', ['draft', 'cancelled']);
        $outstanding = (clone $query)->where('status', 'unpaid')->sum('amount');
        $bills = $query
            ->when($request->input('search'), function ($query, $search) {
                $query->where('period', 'like', "%{$search}%");
            })
            ->orderByDesc('period')->paginate($perPage)->withQueryString();

        return view('pages.finance.payments.index', compact('bills', 'outstanding'));
    }

    public function store(Request $request, SppBill $bill, SppPaymentService $payments): RedirectResponse
    {
        abort_unless($request->user()->student?->id === $bill->student_id, 403);
        $attempt = $payments->checkout($bill);
        if ($attempt->status === 'pending' && $attempt->checkout_url && (! $attempt->expires_at || $attempt->expires_at->isFuture())) {
            return redirect()->away($attempt->checkout_url);
        }

        $message = $attempt->review_reason ?? 'Periksa status pembayaran terakhir sebelum membuat checkout baru.';
        toastr()->error($message);

        return back()->withErrors(['payment' => $message]);
    }

    public function reconcile(SppPaymentReconcileRequest $request, SppPaymentAttempt $attempt, SppPaymentService $payments): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasRole('admin') && ! $user->can('finance.spp.manage')) {
            abort_unless($user->student?->id === $attempt->bill?->student_id, 403);
        }

        $requestData = $request->validated();
        try {
            $result = $payments->reconcile($attempt, $requestData['session_id'] ?? null, $request->user()->id);
        } catch (ConnectionException|RequestException $exception) {
            $message = 'Xendit belum dapat dihubungi. Silakan periksa kembali.';
            toastr()->error($message);

            return back()->withErrors(['payment' => $message]);
        }

        if ($result->status === 'review') {
            toastr()->error($result->review_reason ?? 'Transaksi perlu diperiksa oleh staff keuangan.');
        } else {
            toastr()->success('Status transaksi: '.($result->status === 'succeeded' ? 'berhasil, tagihan lunas' : $result->status));
        }

        return back();
    }
}
