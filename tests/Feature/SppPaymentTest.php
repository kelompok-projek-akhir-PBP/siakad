<?php

use App\Jobs\PublishSppBatch;
use App\Models\FinanceAuditLog;
use App\Models\PaymentWebhookEvent;
use App\Models\SppPaymentAttempt;
use App\Models\SppRate;
use App\Models\StudentSppRate;
use App\Models\User;
use App\Services\Finance\SppBillingService;
use App\Services\Finance\SppPaymentService;
use Database\Factories\SppBillFactory;
use Database\Factories\SppPaymentAttemptFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();
    config(['services.xendit.secret_key' => 'test-key', 'services.xendit.webhook_token' => 'test-callback',
        'services.xendit.return_base_url' => 'https://school.example.test']);
    $this->bill = SppBillFactory::new()->create();
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    $this->student = $this->bill->student->user;
    $this->billing = app(SppBillingService::class);
    $this->bulk = ['operation' => 'preview', 'academic_year_id' => $this->bill->academic_year_id, 'classroom_id' => $this->bill->classroom_id,
        'selection' => 'selected', 'student_ids' => [$this->bill->student_id], 'period' => '2027-01', 'due_date' => '2027-01-10',
        'request_key' => (string) Str::uuid()];
});

/** @return array<string, mixed> */
function sppSession(SppPaymentAttempt $attempt, string $status = 'COMPLETED', array $overrides = []): array
{
    return array_replace(['payment_session_id' => $attempt->gateway_session_id ?? 'ps-test', 'reference_id' => $attempt->reference_id,
        'session_type' => 'PAY', 'currency' => 'IDR', 'amount' => $attempt->amount, 'status' => $status,
        'payment_id' => $status === 'COMPLETED' ? 'py-'.Str::uuid() : null,
        'payment_link_url' => 'https://checkout-staging.xendit.co/sessions/ps-test', 'expires_at' => now()->addMinutes(30)->toIso8601String()], $overrides);
}

test('finance pages render with class first navigation and bounded forms', function () {
    $this->actingAs($this->admin)->get(route('spp.index'))->assertOk()->assertSee('Daftar Kelas')->assertDontSee($this->bill->student->name);
    $this->get(route('spp.index', ['classroom_id' => $this->bill->classroom_id, 'academic_year_id' => $this->bill->academic_year_id]))
        ->assertOk()->assertSee($this->bill->student->name)->assertSee('max-w-3xl');
    foreach (['spp.rates', 'spp.batches', 'spp.transactions', 'spp.report'] as $route) {
        $this->get(route($route))->assertOk();
    }
    $this->get(route('spp.show', $this->bill))->assertOk();
    $this->get(route('spp.batches.show', $this->bill->spp_billing_batch_id))->assertOk();
    $html = $this->get(route('spp.index'))->getContent();
    preg_match('/href="([^"]*classroom_id=[^"]*)"/', $html, $matches);
    $href = html_entity_decode($matches[1], ENT_QUOTES);
    expect($href)->not->toContain('&amp;');
    parse_str(parse_url($href, PHP_URL_QUERY), $parameters);
    expect($parameters['classroom_id'])->toBe((string) $this->bill->classroom_id);
});

test('students see issued bills only and cannot read or pay another students bill', function () {
    $other = SppBillFactory::new()->create();
    $this->actingAs($this->student)->get(route('spp.mine'))->assertOk()->assertSee($this->bill->identity_snapshot['name']);
    $this->get(route('spp.show', $other))->assertForbidden();
    $this->post(route('spp.pay', $other))->assertForbidden();
    $this->get(route('spp.index'))->assertForbidden();
    $this->get(route('spp.report'))->assertForbidden();
    $this->post(route('spp.bulk'), $this->bulk)->assertForbidden();
    $this->bill->update(['status' => 'draft']);
    $this->get(route('spp.mine'))->assertOk()->assertDontSee('SPP-00000001');
    $this->get(route('spp.show', $this->bill))->assertForbidden();
    $this->post(route('spp.pay', $this->bill))->assertSessionHasErrors('payment');
    Http::assertNothingSent();
});

test('rate assignment snapshots differ by student and never rewrite an issued bill', function () {
    $rate = SppRate::factory()->create(['amount' => 200000]);
    $data = array_replace($this->bulk, ['operation' => 'assign', 'spp_rate_id' => $rate->id]);
    $this->actingAs($this->admin)->post(route('spp.bulk'), $data)->assertSessionHasNoErrors();
    expect($this->billing->rateFor($this->bill->student_id, '2027-01-01')->amount)->toBe(200000);
    $rate->update(['amount' => 400000]);
    expect($this->billing->rateFor($this->bill->student_id, '2027-01-01')->amount)->toBe(200000)
        ->and($this->bill->fresh()->amount)->toBe(300000);
    $data = array_replace($this->bulk, ['operation' => 'assign', 'amount' => 150000, 'period' => '2027-02']);
    $this->post(route('spp.bulk'), $data)->assertSessionHasNoErrors();
    expect($this->billing->rateFor($this->bill->student_id, '2027-01-01')->amount)->toBe(200000)
        ->and($this->billing->rateFor($this->bill->student_id, '2027-02-01')->amount)->toBe(150000);
});

test('bulk preview and draft skip missing rates and duplicate periods and issuance is idempotent', function () {
    $this->billing->assign(array_replace($this->bulk, ['amount' => 200000]), $this->admin->id);
    $this->actingAs($this->admin)->post(route('spp.bulk'), $this->bulk)->assertOk()->assertSee('Pratinjau Tagihan SPP')->assertSee('200.000');
    $batch = $this->billing->draft($this->bulk, $this->admin->id);
    expect($batch->bills()->count())->toBe(1)->and($batch->bills()->first()->status)->toBe('draft');
    $this->billing->assign(array_replace($this->bulk, ['amount' => 400000]), $this->admin->id);
    expect($batch->bills()->first()->amount)->toBe(200000);
    expect($this->billing->draft($this->bulk, $this->admin->id)->id)->toBe($batch->id);
    $duplicate = $this->billing->draft(array_replace($this->bulk, ['request_key' => (string) Str::uuid()]), $this->admin->id);
    expect($duplicate->bills()->count())->toBe(0)->and($duplicate->skipped_count)->toBe(1);
    $this->billing->publish($batch);
    $this->billing->publish($batch);
    expect($batch->bills()->first()->status)->toBe('unpaid')->and($batch->fresh()->issued_count)->toBe(1);
    $missing = $this->billing->draft(array_replace($this->bulk, ['period' => '2026-11', 'due_date' => '2026-11-10', 'request_key' => (string) Str::uuid()]), $this->admin->id);
    expect($missing->skipped_count)->toBe(1)->and($missing->skipped_students[0]['reason'])->toBe('Tarif belum ditetapkan');
});

test('all filtered selections work across pages and cannot include a student outside the class', function () {
    $other = SppBillFactory::new()->create();
    $data = array_replace($this->bulk, ['operation' => 'assign', 'selection' => 'all', 'amount' => 250000]);
    $this->actingAs($this->admin)->post(route('spp.bulk'), $data)->assertSessionHasNoErrors();
    expect(StudentSppRate::count())->toBe(1)->and(StudentSppRate::first()->student_id)->toBe($this->bill->student_id);
    $data = array_replace($data, ['selection' => 'selected', 'student_ids' => [$other->student_id]]);
    $this->post(route('spp.bulk'), $data)->assertSessionHasNoErrors();
    expect(StudentSppRate::where('student_id', $other->student_id)->exists())->toBeFalse();
});

test('publication queues a job and never exposes draft bills early', function () {
    Queue::fake();
    $this->billing->assign(array_replace($this->bulk, ['amount' => 200000]), $this->admin->id);
    $batch = $this->billing->draft($this->bulk, $this->admin->id);
    $this->actingAs($this->admin)->post(route('spp.batches.publish', $batch))->assertRedirect();
    Queue::assertPushed(PublishSppBatch::class, fn ($job) => $job->batchId === $batch->id);
    expect($batch->fresh()->status)->toBe('processing')->and($batch->bills()->first()->status)->toBe('draft');
    (new PublishSppBatch($batch->id))->handle($this->billing);
    expect($batch->bills()->first()->status)->toBe('unpaid');
});

test('checkout uses the server amount and repeated clicks reuse one active session', function () {
    Http::fake(['api.xendit.co/sessions' => function ($request) {
        $attempt = SppPaymentAttempt::where('reference_id', $request['reference_id'])->firstOrFail();

        return Http::response(sppSession($attempt, 'ACTIVE'), 201);
    }]);
    $this->actingAs($this->student)->post(route('spp.pay', $this->bill), ['amount' => 1])->assertRedirect('https://checkout-staging.xendit.co/sessions/ps-test');
    $this->post(route('spp.pay', $this->bill))->assertRedirect('https://checkout-staging.xendit.co/sessions/ps-test');
    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request['amount'] === 300000 && $request['currency'] === 'IDR' && $request['session_type'] === 'PAY'
        && str_starts_with($request['success_return_url'], 'https://school.example.test/'));
    expect(SppPaymentAttempt::count())->toBe(1)->and($this->bill->fresh()->status)->toBe('unpaid');
});

test('return page query parameters do not mark a bill paid', function () {
    $this->actingAs($this->student)->get(route('spp.show', $this->bill).'?status=COMPLETED&payment_id=fake')->assertOk();
    expect($this->bill->fresh()->status)->toBe('unpaid');
    Http::assertNothingSent();
});

test('verified webhook settles once and repeated or stale events cannot undo payment', function () {
    $attempt = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id]);
    $session = sppSession($attempt);
    Http::fake(['api.xendit.co/sessions/*' => Http::response($session)]);
    $payload = ['event' => 'payment_session.completed', 'data' => ['payment_session_id' => $attempt->gateway_session_id, 'reference_id' => $attempt->reference_id]];
    $this->postJson(route('spp.webhook'), $payload, ['x-callback-token' => 'bad'])->assertUnauthorized();
    expect(PaymentWebhookEvent::count())->toBe(0);
    $this->postJson(route('spp.webhook'), $payload, ['x-callback-token' => 'test-callback'])->assertOk();
    $this->postJson(route('spp.webhook'), $payload, ['x-callback-token' => 'test-callback'])->assertOk();
    expect($this->bill->fresh()->status)->toBe('paid')->and($attempt->fresh()->status)->toBe('succeeded')->and(PaymentWebhookEvent::count())->toBe(1);
    app(SppPaymentService::class)->apply($attempt, sppSession($attempt, 'EXPIRED'));
    expect($attempt->fresh()->status)->toBe('succeeded')->and($this->bill->fresh()->status)->toBe('paid');
    $this->actingAs($this->student)->get(route('spp.show', $this->bill))->assertOk()->assertSee('Kuitansi Pembayaran SPP');
    Http::assertSentCount(1);
});

test('amount reference currency and session mismatches require review', function () {
    foreach ([['amount' => 1], ['reference_id' => (string) Str::uuid()], ['currency' => 'PHP'], ['payment_session_id' => 'ps-wrong']] as $override) {
        $attempt = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id]);
        app(SppPaymentService::class)->apply($attempt, sppSession($attempt, 'COMPLETED', $override));
        expect($attempt->fresh()->status)->toBe('review')->and($this->bill->fresh()->status)->toBe('unpaid');
    }
});

test('checkout timeout blocks a replacement and a verified webhook can recover the unknown session', function () {
    Http::fake(['api.xendit.co/sessions' => Http::failedConnection()]);
    $this->actingAs($this->student)->post(route('spp.pay', $this->bill))->assertSessionHasErrors('payment');
    $this->post(route('spp.pay', $this->bill))->assertSessionHasErrors('payment');
    expect(SppPaymentAttempt::count())->toBe(1)->and(SppPaymentAttempt::first()->status)->toBe('review');
    $attempt = SppPaymentAttempt::first();
    Http::fake(['api.xendit.co/sessions/ps-recovered' => Http::response(sppSession($attempt, 'COMPLETED', ['payment_session_id' => 'ps-recovered']))]);
    $this->postJson(route('spp.webhook'), ['event' => 'payment_session.completed', 'data' => ['reference_id' => $attempt->reference_id, 'payment_session_id' => 'ps-recovered']], ['x-callback-token' => 'test-callback'])->assertOk();
    expect($this->bill->fresh()->status)->toBe('paid')->and($attempt->fresh()->gateway_session_id)->toBe('ps-recovered');
});

test('expired checkout leaves debt intact and allows a fresh checkout after gateway confirmation', function () {
    $attempt = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id, 'expires_at' => now()->subMinute()]);
    Http::fake(['api.xendit.co/sessions/'.$attempt->gateway_session_id => Http::response(sppSession($attempt, 'EXPIRED')),
        'api.xendit.co/sessions' => function ($request) {
            return Http::response(sppSession(SppPaymentAttempt::where('reference_id', $request['reference_id'])->firstOrFail(), 'ACTIVE', ['payment_session_id' => 'ps-new']), 201);
        }]);
    $this->actingAs($this->student)->post(route('spp.pay', $this->bill))->assertSessionHasErrors('payment');
    expect(SppPaymentAttempt::count())->toBe(1);
    $this->post(route('spp.reconcile', $attempt))->assertSessionHasNoErrors();
    expect($this->bill->fresh()->status)->toBe('unpaid')->and($attempt->fresh()->status)->toBe('expired');
    $this->post(route('spp.pay', $this->bill))->assertRedirect('https://checkout-staging.xendit.co/sessions/ps-test');
    expect(SppPaymentAttempt::count())->toBe(2);
});

test('active payments and paid bills cannot be cancelled and replacement retains old revision history', function () {
    $attempt = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id]);
    expect(fn () => $this->billing->cancel($this->bill, $this->admin->id, 'Koreksi nominal'))->toThrow(ValidationException::class);
    $attempt->update(['status' => 'expired']);
    $this->billing->cancel($this->bill, $this->admin->id, 'Koreksi nominal');
    $data = array_replace($this->bulk, ['period' => '2026-12', 'due_date' => '2026-12-10', 'amount' => 300000]);
    $this->billing->assign($data, $this->admin->id);
    $batch = $this->billing->draft($data, $this->admin->id);
    $this->billing->publish($batch);
    expect($this->bill->fresh()->revision)->toBe(2);
    app(SppPaymentService::class)->apply($attempt, sppSession($attempt));
    expect($attempt->fresh()->status)->toBe('review')->and($this->bill->fresh()->status)->toBe('unpaid');
    expect(FinanceAuditLog::where('action', 'bill.replaced')->exists())->toBeTrue();
});

test('late payment settles an overdue bill and a second successful payment is flagged', function () {
    $this->bill->update(['due_date' => now()->subMonth()->toDateString()]);
    $attempt = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id]);
    app(SppPaymentService::class)->apply($attempt, sppSession($attempt));
    $other = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id]);
    app(SppPaymentService::class)->apply($other, sppSession($other));
    expect($this->bill->fresh()->status)->toBe('paid')->and($other->fresh()->status)->toBe('review');
    expect(fn () => $this->billing->cancel($this->bill, $this->admin->id, 'Koreksi nominal'))->toThrow(ValidationException::class);
    $this->actingAs($this->admin)->get(route('spp.report', ['period' => '2026-12']))->assertOk()->assertSee('300.000');
});

test('missing gateway configuration fails safely without issuing network requests', function () {
    config(['services.xendit.secret_key' => null]);
    $this->actingAs($this->student)->post(route('spp.pay', $this->bill))->assertSessionHasErrors('payment');
    expect($this->bill->fresh()->status)->toBe('unpaid')->and(SppPaymentAttempt::first()->status)->toBe('failed');
    Http::assertNothingSent();
});

test('an early webhook is not overwritten by a stale checkout response', function () {
    Http::fake(['api.xendit.co/sessions' => function ($request) {
        $attempt = SppPaymentAttempt::where('reference_id', $request['reference_id'])->firstOrFail();
        app(SppPaymentService::class)->apply($attempt, sppSession($attempt));

        return Http::response(sppSession($attempt, 'ACTIVE'), 201);
    }]);
    $result = app(SppPaymentService::class)->checkout($this->bill);
    expect($result->status)->toBe('succeeded')->and($this->bill->fresh()->status)->toBe('paid');
});

test('creation reference survives an interrupted gateway request and blocks a second checkout', function () {
    Http::fake(['api.xendit.co/sessions' => fn () => throw new RuntimeException('process interrupted')]);
    expect(fn () => app(SppPaymentService::class)->checkout($this->bill))->toThrow(RuntimeException::class);
    expect(SppPaymentAttempt::count())->toBe(1)->and(SppPaymentAttempt::first()->status)->toBe('creating');
    $result = app(SppPaymentService::class)->checkout($this->bill);
    expect($result->id)->toBe(SppPaymentAttempt::first()->id);
});

test('webhook retries recover after the gateway is temporarily unavailable', function () {
    $attempt = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id]);
    $session = sppSession($attempt);
    Http::fake(['api.xendit.co/sessions/*' => Http::sequence()->push([], 503)->push($session)]);
    $payload = ['event' => 'payment_session.completed', 'data' => ['payment_session_id' => $attempt->gateway_session_id, 'reference_id' => $attempt->reference_id]];
    $this->postJson(route('spp.webhook'), $payload, ['x-callback-token' => 'test-callback'])->assertServerError();
    expect(PaymentWebhookEvent::first()->status)->toBe('received')->and($this->bill->fresh()->status)->toBe('unpaid');
    $this->postJson(route('spp.webhook'), $payload, ['x-callback-token' => 'test-callback'])->assertOk();
    expect(PaymentWebhookEvent::count())->toBe(1)->and(PaymentWebhookEvent::first()->status)->toBe('processed')->and($this->bill->fresh()->status)->toBe('paid');
});

test('bulk actions include recipients beyond the first page and preserve individual amounts', function () {
    $additional = SppBillFactory::new()->count(11)->create(['classroom_id' => $this->bill->classroom_id, 'academic_year_id' => $this->bill->academic_year_id]);
    $data = array_replace($this->bulk, ['selection' => 'all', 'amount' => 300000]);
    expect($this->billing->assign($data, $this->admin->id))->toBe(12);
    $this->billing->assign(array_replace($this->bulk, ['amount' => 150000, 'student_ids' => [$additional->last()->student_id]]), $this->admin->id);
    $batch = $this->billing->draft($data, $this->admin->id);
    expect($batch->bills()->count())->toBe(12)->and($batch->bills()->sum('amount'))->toBe(3450000);
    $this->actingAs($this->admin)->get(route('spp.index', ['classroom_id' => $this->bill->classroom_id, 'academic_year_id' => $this->bill->academic_year_id, 'per_page' => 10]))
        ->assertOk()->assertSee('Semua 12 hasil filter');
});

test('scheduled reconciliation repairs a missed webhook', function () {
    $attempt = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id, 'updated_at' => now()->subMinutes(10)]);
    Http::fake(['api.xendit.co/sessions/*' => Http::response(sppSession($attempt))]);
    $this->artisan('spp:reconcile')->assertSuccessful();
    expect($this->bill->fresh()->status)->toBe('paid');
});
