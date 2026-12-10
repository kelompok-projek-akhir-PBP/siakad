<?php

use App\Models\PeriodSlot;
use App\Models\Schedules;
use App\Models\Semester;
use App\Models\SppBill;
use App\Models\TeachingAssignment;
use App\Models\User;
use Database\Factories\ReportCardFactory;
use Database\Factories\TeachingAssignmentFactory;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

test('students see their own bills and active class timetable with today selected by default', function () {
    $this->travelTo(now()->startOfWeek()->setTime(9, 0));
    $report = ReportCardFactory::new()->create();
    $enrollment = $report->enrollment;
    $student = $enrollment->student;
    $user = $student->user;
    $user->assignRole(Role::findOrCreate('student', 'web'));
    $assignment = TeachingAssignment::where('classroom_id', $enrollment->classroom_id)->firstOrFail();
    $assignment->subject->update(['name' => 'Pelajaran Senin Milik Siswa']);
    $start = PeriodSlot::create(['slot_number' => 1, 'start_time' => '07:00', 'end_time' => '07:45', 'is_break' => false, 'label' => 'Jam 1']);
    $end = PeriodSlot::create(['slot_number' => 2, 'start_time' => '07:45', 'end_time' => '08:30', 'is_break' => false, 'label' => 'Jam 2']);
    Schedules::create(['teaching_assignment_id' => $assignment->id, 'day_of_week' => 1, 'start_slot_id' => $start->id, 'end_slot_id' => $end->id]);
    $other = TeachingAssignmentFactory::new()->create(['semester_id' => $assignment->semester_id]);
    $other->subject->update(['name' => 'Pelajaran Kelas Lain']);
    Schedules::create(['teaching_assignment_id' => $other->id, 'day_of_week' => 1, 'start_slot_id' => $start->id, 'end_slot_id' => $end->id]);
    $bill = SppBill::factory()->create(['student_id' => $student->id]);
    SppBill::factory()->create(['student_id' => $student->id, 'status' => 'paid', 'paid_at' => now(), 'period' => '2026-10-01']);
    $hiddenBill = SppBill::factory()->create(['period' => '2026-08-01']);
    SppBill::factory()->create(['student_id' => $student->id, 'status' => 'draft', 'period' => '2026-07-01']);
    Semester::query()->update(['is_active' => false]);
    $assignment->semester->update(['is_active' => true]);

    $this->actingAs($user)->get(route('dashboard.index'))->assertOk()->assertViewIs('pages.dashboard')
        ->assertSee($student->name)->assertSee('Pelajaran Senin Milik Siswa')->assertDontSee('Pelajaran Kelas Lain')
        ->assertSee('Desember 2026')->assertSee('Oktober 2026')->assertDontSee('Agustus 2026')->assertDontSee('Juli 2026')
        ->assertSee(route('spp.show', $bill))->assertDontSee(route('spp.show', $hiddenBill))->assertViewHas('day', 1);
    $this->get(route('dashboard.index', ['day' => 2]))->assertOk()->assertDontSee('Pelajaran Senin Milik Siswa')->assertViewHas('day', 2);
    $this->get(route('dashboard.index', ['day' => 8]))->assertSessionHasErrors('day');
});

test('teachers only see their teaching assignments and can download their identity card', function () {
    $assignment = TeachingAssignmentFactory::new()->create();
    $other = TeachingAssignmentFactory::new()->create(['semester_id' => $assignment->semester_id]);
    $other->subject->update(['name' => 'Mapel Guru Lain']);
    $user = $assignment->teacher->user;
    $user->assignRole(Role::findOrCreate('teacher', 'web'));
    $this->actingAs($user)->get(route('dashboard.index'))->assertOk()->assertViewIs('pages.dashboard')
        ->assertSee($assignment->teacher->name)->assertSee($assignment->subject->name)->assertDontSee('Mapel Guru Lain');
    $pdf = $this->get(route('dashboard.identity'))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($pdf->getContent())->toStartWith('%PDF-1.4')->toContain('KARTU IDENTITAS GURU', $assignment->teacher->nip);
});

test('identity PDFs include the current students identity and uploaded photo without exposing another student', function () {
    $report = ReportCardFactory::new()->create();
    $student = $report->enrollment->student;
    $user = $student->user;
    $user->assignRole(Role::findOrCreate('student', 'web'));
    $image = UploadedFile::fake()->image('portrait.jpg', 100, 120);
    $relativePath = 'dashboard-test-'.bin2hex(random_bytes(8)).'.jpg';
    copy($image->getPathname(), public_path($relativePath));
    try {
        $user->update(['avatar' => $relativePath]);
        $response = $this->actingAs($user)->get(route('dashboard.identity'))->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="kartu-identitas-siswa.pdf"');
        expect($response->getContent())->toStartWith('%PDF-1.4')->toContain($student->nis, '/Subtype /Image');
    } finally {
        unlink(public_path($relativePath));
    }
});

test('overview finance totals are restricted and missing profiles and semester have clear empty states', function () {
    $staff = User::factory()->create();
    $staff->assignRole(Role::findOrCreate('staff-akademik', 'web'));
    $this->actingAs($staff)->get(route('dashboard.index'))->assertOk()->assertViewIs('pages.dashboard')
        ->assertSee('Belum ada semester aktif')->assertDontSee('Ringkasan Keuangan SPP');
    $this->get(route('dashboard.identity'))->assertForbidden();
    $financeStaff = User::factory()->create()->assignRole('staff-keuangan');
    $this->actingAs($financeStaff)->get(route('dashboard.index'))->assertOk()
        ->assertSee('Ringkasan Keuangan SPP')->assertDontSee('peran yang dikenali');
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('admin', 'web'));
    $this->actingAs($admin)->get(route('dashboard.index'))->assertOk()->assertSee('Ringkasan Keuangan SPP');
    $student = User::factory()->create();
    $student->assignRole(Role::findOrCreate('student', 'web'));
    $this->actingAs($student)->get(route('dashboard.index'))->assertOk()->assertSee('belum terhubung');
    $this->get(route('dashboard.identity'))->assertNotFound();
    $this->actingAs(User::factory()->create()->assignRole(Role::findOrCreate('teacher', 'web')))
        ->get(route('dashboard.index'))->assertOk()->assertSee('belum terhubung');
});

test('dashboard and identity downloads require authentication', function () {
    $this->get(route('dashboard.index'))->assertRedirect(route('login'));
    $this->get(route('dashboard.identity'))->assertRedirect(route('login'));
});
