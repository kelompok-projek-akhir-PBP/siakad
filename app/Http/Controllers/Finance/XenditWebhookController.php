<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\PaymentWebhookEvent;
use App\Models\SppPaymentAttempt;
use App\Services\Finance\SppPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class XenditWebhookController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, SppPaymentService $payments): JsonResponse
    {
        $token = (string) config('services.xendit.webhook_token');
        abort_unless($token !== '' && hash_equals($token, (string) $request->header('x-callback-token')), 401);
        $data = $request->validate([
            'event' => ['required', 'in:payment_session.completed,payment_session.expired'],
            'data.payment_session_id' => ['required', 'string', 'max:255'],
            'data.reference_id' => ['required', 'uuid'],
        ]);
        $sessionId = $data['data']['payment_session_id'];
        $reference = $data['data']['reference_id'];
        $event = PaymentWebhookEvent::firstOrCreate(['event_key' => hash('sha256', $data['event'].'|'.$sessionId.'|'.$reference)], [
            'event_name' => $data['event'], 'reference_id' => $reference, 'gateway_session_id' => $sessionId,
            'payload' => ['event' => $data['event'], 'reference_id' => $reference, 'payment_session_id' => $sessionId],
        ]);
        if ($event->status === 'processed') {
            return response()->json(['received' => true]);
        }
        $attempt = SppPaymentAttempt::where('reference_id', $reference)->firstOrFail();
        $result = $payments->reconcile($attempt, $sessionId);
        $event->update(['status' => $result->status === 'review' ? 'review' : 'processed', 'processed_at' => now()]);

        return response()->json(['received' => true]);
    }
}
