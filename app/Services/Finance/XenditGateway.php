<?php

namespace App\Services\Finance;

use App\Models\SppPaymentAttempt;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class XenditGateway
{
    private function client(): PendingRequest
    {
        if (! config('services.xendit.secret_key')) {
            throw ValidationException::withMessages(['payment' => 'Pembayaran belum diaktifkan. Hubungi administrasi sekolah.']);
        }

        return Http::baseUrl('https://api.xendit.co')->withBasicAuth(config('services.xendit.secret_key'), '')
            ->acceptJson()->asJson()->connectTimeout(10)->timeout(25);
    }

    /** @return array<string, mixed> */
    public function create(SppPaymentAttempt $attempt): array
    {
        $base = rtrim((string) config('services.xendit.return_base_url'), '/');
        if (! filter_var($base, FILTER_VALIDATE_URL) || parse_url($base, PHP_URL_SCHEME) !== 'https') {
            throw ValidationException::withMessages(['payment' => 'Alamat kembali pembayaran HTTPS belum dikonfigurasi. Hubungi administrasi sekolah.']);
        }
        $returnUrl = $base.route('spp.show', $attempt->spp_bill_id, false);

        return $this->client()->post('/sessions', [
            'reference_id' => $attempt->reference_id, 'session_type' => 'PAY', 'mode' => 'PAYMENT_LINK', 'amount' => $attempt->amount,
            'currency' => 'IDR', 'country' => 'ID', 'locale' => 'id', 'capture_method' => 'AUTOMATIC',
            'description' => 'SPP '.$attempt->bill->period->format('m/Y').' - '.$attempt->bill->identity_snapshot['name'],
            'success_return_url' => $returnUrl, 'cancel_return_url' => $returnUrl,
        ])->throw()->json();
    }

    /** @return array<string, mixed> */
    public function session(string $sessionId): array
    {
        return $this->client()->get('/sessions/'.rawurlencode($sessionId))->throw()->json();
    }
}
