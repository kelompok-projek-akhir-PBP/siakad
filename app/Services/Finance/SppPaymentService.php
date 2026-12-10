<?php

namespace App\Services\Finance;

use App\Models\SppBill;
use App\Models\SppPaymentAttempt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SppPaymentService
{
    public function __construct(private XenditGateway $gateway, private SppBillingService $billing) {}

    public function checkout(SppBill $bill): SppPaymentAttempt
    {
        $created = false;
        $attempt = DB::transaction(function () use ($bill, &$created): SppPaymentAttempt {
            $bill = SppBill::whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if ($bill->status !== 'unpaid') {
                throw ValidationException::withMessages(['payment' => 'Tagihan ini tidak dapat dibayar.']);
            }
            $active = $bill->attempts()->whereIn('status', ['creating', 'pending', 'review', 'succeeded'])->latest('id')->first();
            if ($active) {
                return $active;
            }
            $created = true;

            return $bill->attempts()->create(['reference_id' => (string) Str::uuid(), 'bill_revision' => $bill->revision, 'amount' => $bill->amount, 'currency' => 'IDR']);
        });
        if (! $created) {
            return $attempt;
        }
        try {
            $data = $this->gateway->create($attempt);
            $this->apply($attempt, $data);
        } catch (ConnectionException $exception) {
            $this->creationFailed($attempt, 'review', 'Koneksi terputus saat membuat checkout. Periksa referensi di dashboard Xendit sebelum mencoba ulang.');
        } catch (RequestException $exception) {
            $uncertain = $exception->response->serverError() || $exception->response->status() === 409;
            $reason = $this->gatewayRejectionMessage($exception);
            $this->creationFailed($attempt, $uncertain ? 'review' : 'failed', $uncertain
                ? 'Respons Xendit belum pasti. Periksa referensi di dashboard Xendit.' : $reason);
        } catch (ValidationException $exception) {
            $this->creationFailed($attempt, 'failed', collect($exception->errors())->flatten()->first());
        }

        return $attempt->fresh();
    }

    private function gatewayRejectionMessage(RequestException $exception): string
    {
        $status = $exception->response->status();
        $errorCode = (string) $exception->response->json('error_code', '');

        if ($status === 403 && $errorCode === 'REQUEST_FORBIDDEN_ERROR') {
            return 'API Key Xendit tidak memiliki izin untuk membuat Payment Session. Periksa permission Write untuk produk penerimaan pembayaran pada Secret API Key di dashboard Xendit.';
        }

        if ($status === 401) {
            return 'Autentikasi Xendit ditolak. Periksa XENDIT_SECRET_KEY di konfigurasi aplikasi.';
        }

        return 'Xendit menolak pembuatan checkout (HTTP '.$status.'). Periksa detail error di dashboard atau konfigurasi Payment Sessions.';
    }

    private function creationFailed(SppPaymentAttempt $attempt, string $status, string $reason): void
    {
        DB::transaction(function () use ($attempt, $status, $reason): void {
            SppBill::whereKey($attempt->spp_bill_id)->lockForUpdate()->firstOrFail();
            $attempt = SppPaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($attempt->status !== 'creating') {
                return;
            }
            $before = $attempt->toArray();
            $attempt->update(['status' => $status, 'review_reason' => $reason]);
            $this->billing->audit(null, 'payment.creation_failed', $attempt, $before, $reason);
        });
    }

    public function reconcile(SppPaymentAttempt $attempt, ?string $sessionId = null, ?int $userId = null): SppPaymentAttempt
    {
        $sessionId = $attempt->gateway_session_id ?? $sessionId;
        if (! $sessionId) {
            throw ValidationException::withMessages(['payment' => 'Cari referensi transaksi di dashboard Xendit, lalu masukkan ID Payment Session untuk pemeriksaan.']);
        }
        $data = $this->gateway->session($sessionId);
        if (($data['payment_session_id'] ?? null) !== $sessionId) {
            throw ValidationException::withMessages(['payment' => 'ID sesi dari Xendit tidak cocok.']);
        }
        $this->apply($attempt, $data, $userId);

        return $attempt->fresh();
    }

    /** @param array<string, mixed> $data */
    public function apply(SppPaymentAttempt $attempt, array $data, ?int $userId = null): void
    {
        DB::transaction(function () use ($attempt, $data, $userId): void {
            $bill = SppBill::whereKey($attempt->spp_bill_id)->lockForUpdate()->firstOrFail();
            $attempt = SppPaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $before = $attempt->toArray();
            $matches = ($data['reference_id'] ?? null) === $attempt->reference_id
                && ($data['currency'] ?? null) === 'IDR' && is_numeric($data['amount'] ?? null)
                && (float) $data['amount'] === (float) $attempt->amount && $attempt->amount === $bill->amount
                && ($data['session_type'] ?? null) === 'PAY' && ! empty($data['payment_session_id'])
                && (! $attempt->gateway_session_id || $attempt->gateway_session_id === $data['payment_session_id']);
            if (! $matches) {
                if ($attempt->status !== 'succeeded') {
                    $attempt->update(['status' => 'review', 'review_reason' => 'Referensi, nominal, mata uang, atau sesi pembayaran tidak cocok.']);
                }
                $this->billing->audit($userId, 'payment.mismatch', $attempt, $before, 'Respons Xendit tidak cocok dengan tagihan.');

                return;
            }
            if ($attempt->status === 'succeeded') {
                return;
            }
            if ($attempt->status === 'expired' && ($data['status'] ?? '') === 'ACTIVE') {
                return;
            }
            $attributes = ['gateway_session_id' => $data['payment_session_id']];
            $status = $data['status'] ?? '';
            if ($status === 'COMPLETED' && ! empty($data['payment_id'])) {
                $duplicate = SppPaymentAttempt::where('gateway_payment_id', $data['payment_id'])->whereKeyNot($attempt->id)->exists();
                if ($bill->status !== 'unpaid' || $duplicate || $attempt->bill_revision !== $bill->revision) {
                    $attributes += ['status' => 'review', 'review_reason' => 'Pembayaran diterima untuk tagihan yang sudah lunas/dibatalkan, atau referensi pembayaran ganda. Perlu pemeriksaan staff keuangan.'];
                } else {
                    $attributes += ['status' => 'succeeded', 'gateway_payment_id' => $data['payment_id'], 'paid_at' => now(), 'review_reason' => null];
                    $bill->update(['status' => 'paid', 'paid_at' => now()]);
                }
            } elseif (in_array($status, ['EXPIRED', 'CANCELED'], true)) {
                $attributes += ['status' => 'expired', 'review_reason' => null];
            } elseif ($status === 'ACTIVE' && $bill->status === 'unpaid') {
                $url = $data['payment_link_url'] ?? $attempt->checkout_url;
                $host = parse_url((string) $url, PHP_URL_HOST);
                if ($url && parse_url($url, PHP_URL_SCHEME) === 'https' && in_array($host, ['checkout.xendit.co', 'checkout-staging.xendit.co', 'xen.to', 'dev.xen.to'], true)) {
                    $attributes += ['status' => 'pending', 'checkout_url' => $url, 'expires_at' => $data['expires_at'] ?? null, 'review_reason' => null];
                } else {
                    $attributes += ['status' => 'review', 'review_reason' => 'Alamat checkout Xendit tidak valid.'];
                }
            } else {
                $attributes += ['status' => 'review', 'review_reason' => 'Status pembayaran atau bukti pembayaran perlu diperiksa.'];
            }
            $attempt->update($attributes);
            $this->billing->audit($userId, 'payment.updated', $attempt, $before);
        });
    }
}
