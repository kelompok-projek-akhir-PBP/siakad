<?php

use App\Models\AppNotification;
use App\Models\FinanceAuditLog;
use App\Models\PaymentWebhookEvent;
use App\Models\SppBill;
use App\Models\SppBillingBatch;
use App\Models\SppPaymentAttempt;
use App\Models\SppRate;
use App\Models\StudentSppRate;
use App\Models\User;
use App\Services\Finance\SppBillingService;
use App\Services\Finance\SppPaymentService;
use Database\Factories\SppBillFactory;
use Database\Factories\SppPaymentAttemptFactory;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    Http::preventStrayRequests();
    config(['services.xendit.secret_key' => 'test-key', 'services.xendit.webhook_token' => 'test-callback',
        'services.xendit.return_base_url' => 'https://school.example.test']);
    $this->bill = SppBillFactory::new()->create();
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    $this->student = $this->bill->student->user;
    $this->student->assignRole(Role::findOrCreate('student', 'web'));
    $this->billing = app(SppBillingService::class);
    $this->rate = SppRate::factory()->create();
    $this->bulk = ['academic_year_id' => $this->bill->academic_year_id, 'classroom_id' => $this->bill->classroom_id,
        'selection' => 'selected', 'student_ids' => [$this->bill->student_id], 'period' => '2027-01', 'due_date' => '2027-01-10', 'spp_rate_id' => $this->rate->id,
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

test('forbidden checkout explains API key permissions and keeps the bill unpaid', function () {
    Http::fake(['api.xendit.co/sessions' => Http::response([
        'error_code' => 'REQUEST_FORBIDDEN_ERROR', 'message' => 'Insufficient permissions',
    ], 403)]);

    $attempt = app(SppPaymentService::class)->checkout($this->bill);

    expect($attempt->status)->toBe('failed')
        ->and($attempt->review_reason)->toContain('permission Write')
        ->and($attempt->gateway_session_id)->toBeNull()
        ->and($this->bill->fresh()->status)->toBe('unpaid');
});

test('finance uses one billing page and reports include transactions', function () {
    $this->actingAs($this->admin)->get(route('spp.index', [
        'academic_year_id' => $this->bill->academic_year_id,
        'classroom_id' => $this->bill->classroom_id,
    ]))->assertOk()->assertSee('Daftar Siswa')->assertSee('Terbitkan Tagihan')->assertDontSee('Pratinjau Tagihan');
    $this->get(route('spp.index', ['classroom_id' => $this->bill->classroom_id, 'academic_year_id' => $this->bill->academic_year_id]))
        ->assertOk()->assertSee($this->bill->student->name)->assertSee('max-w-3xl');
    foreach (['spp.rates', 'spp.report'] as $route) {
        $this->get(route($route))->assertOk();
    }
    $this->get(route('spp.report', ['period' => '2026-12']))
        ->assertOk()
        ->assertViewHas('bills', fn ($bills) => $bills->total() === 0)
        ->assertSee('Pilih kelas terlebih dahulu untuk menampilkan laporan.');
    $this->get(route('spp.report', ['period' => '2026-12', 'classroom_id' => $this->bill->classroom_id]))
        ->assertOk()
        ->assertSee('300.000');
    $this->get(route('spp.show', $this->bill))->assertOk();
    $this->get(route('spp.batches.show', $this->bill->spp_billing_batch_id))->assertRedirect('/spp');
    $this->get(route('spp.transactions'))->assertRedirect('/spp/report?tab=transactions');
    $attempt = SppPaymentAttemptFactory::new()->create(['spp_bill_id' => $this->bill->id]);
    $this->get(route('spp.report', ['tab' => 'transactions', 'period' => '2026-12', 'classroom_id' => $this->bill->classroom_id]))
        ->assertOk()->assertSee($attempt->reference_id);
});

test('billing students stay empty until a classroom is selected', function () {
    $filters = [
        'academic_year_id' => $this->bill->academic_year_id,
        'classroom_id' => $this->bill->classroom_id,
    ];

    $this->actingAs($this->admin);
    foreach ([[], ['academic_year_id' => $filters['academic_year_id']]] as $selection) {
        $this->get(route('spp.index', ['academic_year_id' => $filters['academic_year_id']] + $selection))
            ->assertOk()
            ->assertViewHas('students', fn ($students) => $students->total() === 0)
            ->assertViewHas('selectedCount', 0)
            ->assertSee('Pilih kelas terlebih dahulu untuk menampilkan siswa.')
            ->assertDontSee($this->bill->student->name);
    }

    $this->get(route('spp.index', $filters))->assertOk()
        ->assertViewHas('students', fn ($students) => $students->total() === 1)
        ->assertSee($this->bill->student->name);
});

test('students see issued bills only and cannot read or pay another students bill', function () {
    $other = SppBillFactory::new()->create();
    $this->actingAs($this->student)->get(route('spp.mine'))->assertOk()->assertSee($this->bill->identity_snapshot['name']);
    $this->get(route('spp.show', $other))->assertForbidden();
    $this->post(route('spp.pay', $other))->assertForbidden();
    $this->get(route('spp.index'))->assertForbidden();
    $this->get(route('spp.report'))->assertForbidden();
    $this->post(route('spp.store'), $this->bulk)->assertForbidden();
    $this->post(route('spp.assign'), $this->bulk)->assertForbidden();
    $this->bill->update(['status' => 'draft']);
    $this->get(route('spp.mine'))->assertOk()->assertDontSee('SPP-00000001');
    $this->get(route('spp.show', $this->bill))->assertForbidden();
    $this->post(route('spp.pay', $this->bill))->assertSessionHasErrors('payment');
    Http::assertNothingSent();
});

test('rate assignment snapshots differ by student and never rewrite an issued bill', function () {
    $rate = SppRate::factory()->create(['amount' => 200000]);
    $data = array_replace($this->bulk, ['spp_rate_id' => $rate->id]);
    $this->actingAs($this->admin)->post(route('spp.assign'), $data)->assertSessionHasNoErrors();
    expect($this->billing->rateFor($this->bill->student_id, '2027-01-01')->amount)->toBe(200000);
    $rate->update(['amount' => 400000]);
    expect($this->billing->rateFor($this->bill->student_id, '2027-01-01')->amount)->toBe(200000)
        ->and($this->bill->fresh()->amount)->toBe(300000);
    $secondRate = SppRate::factory()->create(['amount' => 150000]);
    $data = array_replace($this->bulk, ['spp_rate_id' => $secondRate->id, 'period' => '2027-02']);
    $this->post(route('spp.assign'), $data)->assertSessionHasNoErrors();
    expect($this->billing->rateFor($this->bill->student_id, '2027-01-01')->amount)->toBe(200000)
        ->and($this->billing->rateFor($this->bill->student_id, '2027-02-01')->amount)->toBe(150000);
});

test('direct issuance skips missing rates and duplicate periods and is idempotent', function () {
    $rate = SppRate::factory()->create(['amount' => 200000]);
    $this->billing->assign(array_replace($this->bulk, ['spp_rate_id' => $rate->id]), $this->admin->id);
    $this->actingAs($this->admin)->post(route('spp.store'), $this->bulk)->assertRedirect()->assertSessionHasNoErrors();
    $batch = SppBillingBatch::where('request_key', $this->bulk['request_key'])->firstOrFail();
    expect($batch->bills()->count())->toBe(1)
        ->and($batch->bills()->first()->status)->toBe('unpaid')
        ->and($batch->bills()->first()->issued_at)->not->toBeNull()
        ->and($batch->status)->toBe('published');
    $this->assertDatabaseHas('notifications', ['user_id' => $this->student->id, 'type' => 'tagihan_spp',
        'ref_type' => 'spp_bill', 'ref_id' => $batch->bills()->first()->id]);
    $this->actingAs($this->student)->get(route('spp.mine'))->assertOk()->assertSee('01/2027');
    $this->actingAs($this->admin);
    $updatedRate = SppRate::factory()->create(['amount' => 400000]);
    $this->billing->assign(array_replace($this->bulk, ['spp_rate_id' => $updatedRate->id]), $this->admin->id);
    expect($batch->bills()->first()->amount)->toBe(200000);
    $this->post(route('spp.store'), $this->bulk)->assertRedirect()->assertSessionHasNoErrors();
    expect($this->billing->issue($this->bulk, $this->admin->id)->id)->toBe($batch->id);
    $duplicate = $this->billing->issue(array_replace($this->bulk, ['request_key' => (string) Str::uuid()]), $this->admin->id);
    expect($duplicate->bills()->count())->toBe(0)->and($duplicate->skipped_count)->toBe(1);
    $this->billing->publish($batch);
    $this->billing->publish($batch);
    expect($batch->bills()->first()->status)->toBe('unpaid')->and($batch->fresh()->issued_count)->toBe(1);
    $missing = $this->billing->issue(array_replace($this->bulk, ['period' => '2026-11', 'due_date' => '2026-11-10', 'request_key' => (string) Str::uuid()]), $this->admin->id);
    expect($missing->skipped_count)->toBe(1)->and($missing->skipped_students[0]['reason'])->toBe('Tarif belum ditetapkan');
    expect(AppNotification::where('user_id', $this->student->id)->where('type', 'tagihan_spp')->count())->toBe(1);
});

test('all filtered selections work across pages and cannot include a student outside the class', function () {
    $other = SppBillFactory::new()->create();
    $rate = SppRate::factory()->create(['amount' => 250000]);
    $data = array_replace($this->bulk, ['selection' => 'all', 'spp_rate_id' => $rate->id]);
    $this->actingAs($this->admin)->post(route('spp.assign'), $data)->assertSessionHasNoErrors();
    expect(StudentSppRate::count())->toBe(1)->and(StudentSppRate::first()->student_id)->toBe($this->bill->student_id);
    $data = array_replace($data, ['selection' => 'selected', 'student_ids' => [$other->student_id]]);
    $this->post(route('spp.assign'), $data)->assertSessionHasNoErrors();
    expect(StudentSppRate::where('student_id', $other->student_id)->exists())->toBeFalse();
});

test('legacy drafts can be published immediately by finance staff only', function () {
    $batch = SppBillingBatch::findOrFail($this->bill->spp_billing_batch_id);
    $this->bill->update(['status' => 'draft', 'issued_at' => null]);
    $batch->update(['status' => 'draft', 'published_at' => null]);
    $this->actingAs($this->student)->post(route('spp.batches.publish', $batch))->assertForbidden();
    $this->actingAs($this->admin)->get(route('spp.index'))->assertOk()->assertSee('Terbitkan Draf Lama');
    $this->post(route('spp.batches.publish', $batch))->assertRedirect(route('spp.index'));
    $this->post(route('spp.batches.publish', $batch))->assertRedirect();
    expect($batch->fresh()->status)->toBe('published')->and($this->bill->fresh()->status)->toBe('unpaid');
    $this->actingAs($this->student)->get(route('spp.mine'))->assertOk()->assertSee($this->bill->identity_snapshot['name']);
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
    $data = array_replace($this->bulk, ['period' => '2026-12', 'due_date' => '2026-12-10']);
    $this->billing->assign($data, $this->admin->id);
    $batch = $this->billing->issue($data, $this->admin->id);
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
    $this->actingAs($this->admin)->get(route('spp.report', ['period' => '2026-12', 'classroom_id' => $this->bill->classroom_id]))->assertOk()->assertSee('300.000');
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
    $data = array_replace($this->bulk, ['selection' => 'all']);
    expect($this->billing->assign($data, $this->admin->id))->toBe(12);
    $individualRate = SppRate::factory()->create(['amount' => 150000]);
    $this->billing->assign(array_replace($this->bulk, ['spp_rate_id' => $individualRate->id, 'student_ids' => [$additional->last()->student_id]]), $this->admin->id);
    $batch = $this->billing->issue($data, $this->admin->id);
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

test('issuing requires a selection due date and request key', function () {
    $this->actingAs($this->admin)->post(route('spp.store'), [
        'academic_year_id' => $this->bill->academic_year_id,
        'period' => '2027-01',
        'selection' => 'selected',
        'due_date' => '2026-12-31',
    ])->assertSessionHasErrors(['student_ids', 'due_date', 'request_key']);

    expect(SppBill::count())->toBe(1);
});

test('finance viewers cannot change rates assign fees issue or cancel bills', function () {
    $viewer = User::factory()->create();
    $permission = Permission::firstOrCreate(['name' => 'finance.spp.view', 'guard_name' => 'web']);
    $viewer->givePermissionTo($permission);
    $rate = SppRate::factory()->create();

    $this->actingAs($viewer)->get(route('spp.index'))->assertOk()->assertDontSee('Tindakan Massal');
    $this->get(route('spp.rates'))->assertOk();
    $this->get(route('spp.rates.edit', $rate))->assertForbidden();
    $this->delete(route('spp.rates.destroy', $rate))->assertForbidden();
    $this->post(route('spp.rates.store'), ['name' => 'Baru', 'amount' => 100000, 'is_active' => 1])->assertForbidden();
    $this->put(route('spp.rates.update', $rate), ['name' => 'Ubah', 'amount' => 100000, 'is_active' => 1])->assertForbidden();
    $this->post(route('spp.assign'), $this->bulk)->assertForbidden();
    $this->post(route('spp.store'), $this->bulk)->assertForbidden();
    $this->post(route('spp.cancel', $this->bill), ['reason' => 'Koreksi nominal'])->assertForbidden();
});

test('rate store and update preserve existing student and bill amounts', function () {
    $this->actingAs($this->admin)->post(route('spp.rates.store'), [
        'name' => 'Reguler', 'amount' => 200000, 'is_active' => 1,
    ])->assertRedirect(route('spp.rates'))->assertSessionHasNoErrors();
    $rate = SppRate::where('name', 'Reguler')->firstOrFail();
    $this->billing->assign(array_replace($this->bulk, ['spp_rate_id' => $rate->id]), $this->admin->id);
    $this->put(route('spp.rates.update', $rate), [
        'name' => 'Reguler Baru', 'amount' => 400000, 'is_active' => 0,
    ])->assertRedirect(route('spp.rates'))->assertSessionHasNoErrors();

    expect($rate->fresh()->amount)->toBe(400000)
        ->and($this->billing->rateFor($this->bill->student_id, '2027-01-01')->amount)->toBe(200000)
        ->and($this->bill->fresh()->amount)->toBe(300000);
});

test('rate edit displays only the form and unused rates can be deleted', function () {
    $this->actingAs($this->admin)->get(route('spp.rates.edit', $this->rate))
        ->assertOk()->assertViewIs('pages.finance.rates.edit')
        ->assertSee('Ubah Tarif SPP')->assertDontSee('<table', false);

    $this->delete(route('spp.rates.destroy', $this->rate))->assertRedirect();
    $this->assertDatabaseMissing('spp_rates', ['id' => $this->rate->id]);
});

test('rate deletion protects assignments and bulk deletion is atomic', function () {
    $this->billing->assign($this->bulk, $this->admin->id);
    $unused = SppRate::factory()->create();

    $this->actingAs($this->admin)->delete(route('spp.rates.destroy', $this->rate))->assertRedirect();
    $this->delete(route('spp.rates.destroy', 'bulk'), ['ids' => [$this->rate->id, $unused->id]])->assertRedirect();

    $this->assertDatabaseHas('spp_rates', ['id' => $this->rate->id]);
    $this->assertDatabaseHas('spp_rates', ['id' => $unused->id]);
    expect($this->billing->rateFor($this->bill->student_id, '2027-01-01')->amount)->toBe($this->rate->amount);

    $another = SppRate::factory()->create();
    $this->delete(route('spp.rates.destroy', 'bulk'), ['ids' => [$unused->id, $another->id]])->assertRedirect();
    $this->assertDatabaseMissing('spp_rates', ['id' => $unused->id]);
    $this->assertDatabaseMissing('spp_rates', ['id' => $another->id]);
});
