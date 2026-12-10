<?php

use App\Models\AcademicYear;
use App\Models\AppNotification;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\GradeAssessment;
use App\Models\GradeAssessmentScore;
use App\Models\LmsTask;
use App\Models\LmsTaskSubmission;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\StudentGrade;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\Academic\GradebookService;
use App\Services\Academic\PromotionService;
use App\Services\Academic\ReportCardService;
use Database\Factories\ReportCardFactory;
use Database\Factories\TeachingAssignmentFactory;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);

    $this->report = ReportCardFactory::new()->create();
    $this->enrollment = $this->report->enrollment;
    $this->enrollment->student->user->assignRole(Role::findOrCreate('student', 'web'));
    $this->assignment = TeachingAssignment::where('classroom_id', $this->enrollment->classroom_id)->firstOrFail();
    $this->assignment->teacher->user->assignRole(Role::findOrCreate('teacher', 'web'));
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
    $this->gradebook = app(GradebookService::class);
});

function completeAcademicGrades(TeachingAssignment $assignment, int $studentId, int $userId): void
{
    foreach (['activity' => 85, 'lesson' => 80, 'uts' => 70, 'uas' => 80] as $category => $value) {
        $assessment = GradeAssessment::firstOrCreate(['teaching_assignment_id' => $assignment->id, 'category' => $category], [
            'title' => $category, 'weight' => 1, 'is_included' => true,
        ]);
        GradeAssessmentScore::updateOrCreate(['grade_assessment_id' => $assessment->id, 'student_id' => $studentId], [
            'score' => $value, 'is_exempt' => false, 'reason' => 'Nilai praktik', 'updated_by_user_id' => $userId,
        ]);
    }
}

test('missing scores block submission while a recorded zero is valid', function () {
    $result = $this->gradebook->calculate($this->assignment, $this->enrollment->student_id);
    expect($result['complete'])->toBeFalse()->and($result['final_score'])->toBeNull();
    expect(fn () => $this->gradebook->submit($this->assignment, $this->admin->id))->toThrow(ValidationException::class);
    expect(StudentGrade::count())->toBe(0);

    completeAcademicGrades($this->assignment, $this->enrollment->student_id, $this->admin->id);
    GradeAssessmentScore::query()->update(['score' => 0]);
    $result = $this->gradebook->calculate($this->assignment, $this->enrollment->student_id);
    expect($result['complete'])->toBeTrue()->and($result['final_score'])->toBe(0.0);
    $this->gradebook->submit($this->assignment, $this->admin->id);
    expect(StudentGrade::first()->status)->toBe('submitted');
});

test('weighted grades are frozen in a published report and revisions retain an audit snapshot', function () {
    completeAcademicGrades($this->assignment, $this->enrollment->student_id, $this->admin->id);
    expect($this->gradebook->calculate($this->assignment, $this->enrollment->student_id)['final_score'])->toBe(79.0);
    $this->gradebook->submit($this->assignment, $this->admin->id);
    $report = app(ReportCardService::class)->publish($this->enrollment, $this->assignment->semester, $this->admin->id, 'Pertahankan prestasi.');
    $this->assertDatabaseHas('notifications', ['user_id' => $this->enrollment->student->user_id, 'type' => 'rapor_terbit',
        'ref_type' => 'report_card', 'ref_id' => $report->id]);
    $this->assignment->subject->update(['name' => 'Nama baru', 'kkm' => 99]);
    GradeAssessmentScore::query()->update(['score' => 1]);
    expect((float) $report->items->first()->final_score)->toBe(79.0)->and($report->items->first()->kkm)->toBe(70);
    expect(fn () => $this->gradebook->assertEditable($this->assignment))->toThrow(ValidationException::class);
    app(ReportCardService::class)->reopen($report, $this->admin->id, 'Koreksi penilaian');
    expect($report->fresh()->status)->toBe('draft')->and($report->fresh()->revision)->toBe(2);
    $this->assertDatabaseHas('academic_audit_logs', ['action' => 'report.reopened', 'reason' => 'Koreksi penilaian']);
});

test('student can only read their own published report and cannot access grading', function () {
    $studentUser = $this->enrollment->student->user;
    $this->actingAs($studentUser)->get(route('grades.index'))->assertForbidden();
    $this->get(route('grades.show', $this->assignment))->assertForbidden();
    $this->get(route('reports.show', $this->report))->assertForbidden();
    completeAcademicGrades($this->assignment, $this->enrollment->student_id, $this->admin->id);
    $this->gradebook->submit($this->assignment, $this->admin->id);
    $report = app(ReportCardService::class)->publish($this->enrollment, $this->assignment->semester, $this->admin->id, null);
    $this->get(route('reports.show', $report))->assertOk()->assertSee('Laporan Hasil Belajar');
    $this->actingAs(User::factory()->create())->get(route('reports.show', $report))->assertForbidden();
    $this->actingAs($studentUser)->post(route('reports.reopen', $report), ['reason' => 'test'])->assertForbidden();
});

test('admin pages render and invalid weights are rejected', function () {
    $this->actingAs($this->admin)->get(route('grades.index'))->assertOk();
    $this->get(route('grades.show', $this->assignment))->assertOk()->assertSee('Rekap Nilai Siswa');
    $this->get(route('reports.index'))->assertOk();
    $this->get(route('promotions.index'))->assertOk();
    $this->post(route('grades.update', $this->assignment), ['operation' => 'policy', 'kkm' => 70, 'weight_activity' => 30, 'weight_lesson' => 40,
        'weight_exam' => 40, 'weight_uts' => 50, 'weight_uas' => 50])->assertSessionHasErrors('policy');
});

test('academic indexes show classes first and keep student lists scoped to the opened class', function () {
    $other = ReportCardFactory::new()->create();
    $this->actingAs($this->admin);
    foreach (['grades', 'reports'] as $section) {
        $this->get(route($section.'.index', ['semester_id' => $this->assignment->semester_id]))
            ->assertOk()->assertSee('Daftar Kelas')->assertDontSee($this->enrollment->student->name);
        $this->get(route($section.'.index', ['semester_id' => $this->assignment->semester_id, 'classroom_id' => $this->assignment->classroom_id]))
            ->assertOk()->assertDontSee($other->enrollment->student->name);
    }
    $this->get(route('reports.index', ['semester_id' => $this->assignment->semester_id, 'classroom_id' => $this->assignment->classroom_id]))
        ->assertSee($this->enrollment->student->name)->assertSee('name="classroom_id"', false);
    $this->actingAs($this->enrollment->student->user)
        ->get(route('reports.index', ['semester_id' => $other->semester_id, 'classroom_id' => $other->enrollment->classroom_id]))->assertForbidden();
});

test('classroom placement notifies each newly assigned student once', function () {
    $year = AcademicYear::create(['name' => '2028/2029', 'start_date' => '2028-07-01', 'end_date' => '2029-06-30', 'is_active' => false]);
    $data = ['academic_year_id' => $year->id, 'major_id' => $this->enrollment->classroom->major_id,
        'grade_level' => 11, 'class_number' => '1', 'student_ids' => [$this->enrollment->student_id]];

    $this->actingAs($this->admin)->post(route('classrooms.store'), $data)->assertRedirect(route('classrooms.index'))->assertSessionHasNoErrors();
    $classroom = Classroom::where('academic_year_id', $year->id)->firstOrFail();
    $this->assertDatabaseHas('notifications', ['user_id' => $this->enrollment->student->user_id, 'type' => 'kelas_baru',
        'ref_type' => 'classroom', 'ref_id' => $classroom->id]);

    $this->put(route('classrooms.update', $classroom), $data)->assertSessionHasNoErrors();
    expect(AppNotification::where('user_id', $this->enrollment->student->user_id)->where('type', 'kelas_baru')
        ->where('ref_id', $classroom->id)->count())->toBe(1);
});

test('promotion requires both reports and applying placement twice creates one new enrollment', function () {
    $service = app(PromotionService::class);
    $semester = Semester::create(['academic_year_id' => $this->enrollment->academic_year_id, 'type' => 'genap',
        'start_date' => '2027-01-01', 'end_date' => '2027-06-30', 'is_active' => false]);
    $year = AcademicYear::create(['name' => '2027/2028', 'start_date' => '2027-07-01', 'end_date' => '2028-06-30', 'is_active' => false]);
    $target = Classroom::create(['academic_year_id' => $year->id, 'major_id' => $this->assignment->classroom->major_id, 'grade_level' => 11, 'class_number' => 1]);
    expect(fn () => $service->decide($this->enrollment, $semester, $this->admin, 'naik_kelas', 'Rapat', $target))->toThrow(ValidationException::class);
    completeAcademicGrades($this->assignment, $this->enrollment->student_id, $this->admin->id);
    $this->gradebook->submit($this->assignment, $this->admin->id);
    app(ReportCardService::class)->publish($this->enrollment, $this->assignment->semester, $this->admin->id, null);
    $second = TeachingAssignment::create(['classroom_id' => $this->assignment->classroom_id, 'semester_id' => $semester->id,
        'teacher_id' => $this->assignment->teacher_id, 'subject_id' => $this->assignment->subject_id, 'weekly_jp_target' => 4]);
    completeAcademicGrades($second, $this->enrollment->student_id, $this->admin->id);
    $this->gradebook->submit($second, $this->admin->id);
    app(ReportCardService::class)->publish($this->enrollment, $semester, $this->admin->id, null);
    $decision = $service->decide($this->enrollment, $semester, $this->admin, 'naik_kelas', 'Disetujui rapat', $target);
    expect($decision->system_recommendation)->toBe('perlu_evaluasi');
    expect(fn () => app(ReportCardService::class)->reopen($this->report, $this->admin->id, 'Koreksi'))->toThrow(ValidationException::class);
    $service->retract($decision, $this->admin->id, 'Evaluasi ulang');
    expect($decision->fresh()->status)->toBe('draft');
    expect(fn () => $service->decide($this->enrollment, $semester, $this->admin, 'lulus', 'Belum kelas akhir', null))->toThrow(ValidationException::class);
    $decision = $service->decide($this->enrollment, $semester, $this->admin, 'naik_kelas', 'Hasil evaluasi ulang', $target);
    $this->actingAs($this->admin)->get(route('promotions.index', ['semester_id' => $semester->id, 'classroom_id' => $this->assignment->classroom_id]))->assertOk()->assertSee('Terapkan Penempatan');
    $service->apply($decision, $this->admin->id);
    $service->apply($decision, $this->admin->id);
    expect(ClassEnrollment::where('student_id', $this->enrollment->student_id)->count())->toBe(2);
    expect(AppNotification::where('user_id', $this->enrollment->student->user_id)->where('type', 'kelas_baru')
        ->where('ref_id', $target->id)->count())->toBe(1);
    expect($decision->fresh()->status)->toBe('applied');
    expect(fn () => $service->decide($this->enrollment, $semester, $this->admin, 'tidak_naik_kelas', 'Koreksi', $target))->toThrow(ValidationException::class);
});

test('retention and graduation preserve the original class enrollment', function () {
    $semester = Semester::create(['academic_year_id' => $this->enrollment->academic_year_id, 'type' => 'genap',
        'start_date' => '2027-01-01', 'end_date' => '2027-06-30', 'is_active' => false]);
    $this->report->update(['status' => 'published']);
    ReportCard::create(['class_enrollment_id' => $this->enrollment->id, 'semester_id' => $semester->id, 'status' => 'published']);
    $year = AcademicYear::create(['name' => '2027/2028', 'start_date' => '2027-07-01', 'end_date' => '2028-06-30', 'is_active' => false]);
    $target = Classroom::create(['academic_year_id' => $year->id, 'major_id' => $this->assignment->classroom->major_id, 'grade_level' => 10, 'class_number' => 1]);
    $service = app(PromotionService::class);
    $retention = $service->decide($this->enrollment, $semester, $this->admin, 'tidak_naik_kelas', 'Pengulangan tingkat', $target);
    $service->apply($retention, $this->admin->id);
    expect(ClassEnrollment::findOrFail($retention->fresh()->target_enrollment_id)->classroom->grade_level)->toBe(10);
    expect($this->enrollment->fresh()->classroom_id)->toBe($this->assignment->classroom_id);

    $other = ReportCardFactory::new()->create();
    $other->enrollment->classroom->update(['grade_level' => 12]);
    $other->update(['status' => 'published']);
    $lastSemester = Semester::create(['academic_year_id' => $other->enrollment->academic_year_id, 'type' => 'genap',
        'start_date' => '2027-01-01', 'end_date' => '2027-06-30', 'is_active' => false]);
    ReportCard::create(['class_enrollment_id' => $other->class_enrollment_id, 'semester_id' => $lastSemester->id, 'status' => 'published']);
    $graduation = $service->decide($other->enrollment, $lastSemester, $this->admin, 'lulus', 'Lulus rapat sekolah', null);
    $service->apply($graduation, $this->admin->id);
    expect($other->enrollment->student->fresh()->status)->toBe('lulus');
    expect(ClassEnrollment::where('student_id', $other->enrollment->student_id)->count())->toBe(1);
});

test('unrelated teacher cannot change another assignments grades', function () {
    $teacher = $this->assignment->teacher->user;
    $this->actingAs($teacher)->get(route('grades.show', $this->assignment))->assertOk();
    $other = TeachingAssignmentFactory::new()->create();
    $this->post(route('grades.update', $other), ['operation' => 'sync'])->assertForbidden();
    $this->post(route('reports.publish', $this->enrollment), ['semester_id' => $this->assignment->semester_id])->assertForbidden();
});

test('student can view their own class schedule without editing', function () {
    $studentUser = $this->enrollment->student->user;
    $this->actingAs($studentUser)->get(route('schedules.index'))->assertOk()
        ->assertSee('Lihat Jadwal')->assertDontSee('Edit Jadwal');
    $this->get(route('schedules.manage', ['classroom' => $this->enrollment->classroom_id, 'semester_id' => $this->assignment->semester_id]))
        ->assertOk()->assertSee('Daftar Mata Pelajaran')->assertDontSee('Simpan Jadwal');

    $other = TeachingAssignmentFactory::new()->create();
    $this->get(route('schedules.manage', ['classroom' => $other->classroom_id]))->assertForbidden();
    $this->postJson(route('schedules.batch'), ['classroom_id' => $this->enrollment->classroom_id,
        'semester_id' => $this->assignment->semester_id, 'items' => []])->assertForbidden();
    $this->postJson(route('schedules.store'), ['teaching_assignment_id' => $this->assignment->id, 'day_of_week' => 1,
        'start_slot_id' => 1, 'jp_count' => 1])->assertForbidden();
});

test('LMS and CBT sources are opt in and unfinished exams stay incomplete', function () {
    $task = LmsTask::create(['teaching_assignment_id' => $this->assignment->id, 'title' => 'Tugas LMS', 'due_at' => now()->addDay(),
        'created_by_teacher_id' => $this->assignment->teacher_id, 'published_at' => now()]);
    $exam = Exam::create(['semester_id' => $this->assignment->semester_id, 'subject_id' => $this->assignment->subject_id,
        'title' => 'UTS CBT', 'category' => 'UTS', 'open_at' => now()->subHours(2), 'close_at' => now()->subHour(), 'token' => 'ABC123',
        'token_updated_at' => now(), 'status' => 'diterbitkan', 'results_announced_at' => now(), 'created_by_user_id' => $this->admin->id]);
    $exam->classrooms()->attach($this->assignment->classroom_id);
    $this->gradebook->syncSources($this->assignment);
    $this->gradebook->syncSources($this->assignment);
    expect(GradeAssessment::where('lms_task_id', $task->id)->count())->toBe(1);
    expect(GradeAssessment::where('exam_id', $exam->id)->first()->is_included)->toBeFalsy();
    $this->gradebook->policy($this->assignment)->update(['weight_activity' => 0, 'weight_lesson' => 50, 'weight_exam' => 50, 'weight_uts' => 100, 'weight_uas' => 0]);
    GradeAssessment::where('teaching_assignment_id', $this->assignment->id)->update(['is_included' => false]);
    GradeAssessment::where('lms_task_id', $task->id)->orWhere('exam_id', $exam->id)->update(['is_included' => true]);
    LmsTaskSubmission::create(['lms_task_id' => $task->id, 'student_id' => $this->enrollment->student_id,
        'submitted_at' => now(), 'correct_count' => 4, 'total_questions' => 5, 'score' => 80]);
    $attempt = ExamAttempt::create(['exam_id' => $exam->id, 'student_id' => $this->enrollment->student_id,
        'shuffle_seed' => 1, 'started_at' => now()->subHours(2), 'score' => 0, 'is_locked' => false]);
    expect($this->gradebook->calculate($this->assignment, $this->enrollment->student_id)['complete'])->toBeFalse();
    $attempt->update(['submitted_at' => now(), 'submit_type' => 'manual']);
    $result = $this->gradebook->calculate($this->assignment, $this->enrollment->student_id);
    expect($result['complete'])->toBeTrue()->and($result['final_score'])->toBe(40.0);
});

test('teacher input persists with audit and locks once submitted', function () {
    $this->actingAs($this->assignment->teacher->user);
    $assessment = GradeAssessment::where('teaching_assignment_id', $this->assignment->id)->firstOrFail();
    $this->post(route('grades.update', $this->assignment), ['operation' => 'score', 'assessment_id' => $assessment->id,
        'student_id' => $this->enrollment->student_id, 'score' => 95, 'reason' => 'Remedial praktik'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('academic_audit_logs', ['action' => 'score.updated', 'reason' => 'Remedial praktik']);
    completeAcademicGrades($this->assignment, $this->enrollment->student_id, $this->admin->id);
    $this->post(route('grades.update', $this->assignment), ['operation' => 'submit'])->assertSessionHasNoErrors();
    $this->post(route('grades.update', $this->assignment), ['operation' => 'sync'])->assertSessionHasErrors('grades');
});

test('bulk score entry saves filled values and opens a focused report preparation page', function () {
    $assessment = GradeAssessment::where('teaching_assignment_id', $this->assignment->id)->firstOrFail();
    $this->actingAs($this->admin)->post(route('grades.update', $this->assignment), ['operation' => 'scores', 'assessment_id' => $assessment->id,
        'scores' => [$this->enrollment->student_id => 88], 'reason' => 'Input kelas'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('grade_assessment_scores', ['grade_assessment_id' => $assessment->id,
        'student_id' => $this->enrollment->student_id, 'score' => 88, 'reason' => 'Input kelas']);
    $this->post(route('grades.update', $this->assignment), ['operation' => 'scores', 'assessment_id' => $assessment->id,
        'scores' => [$this->enrollment->student_id => 90], 'reason' => ''])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('grade_assessment_scores', ['grade_assessment_id' => $assessment->id,
        'student_id' => $this->enrollment->student_id, 'score' => 90, 'reason' => 'Input nilai massal']);

    $this->get(route('grades.settings', $this->assignment))->assertOk()->assertSee('Aturan Penilaian');
    $this->get(route('reports.prepare', ['enrollment' => $this->enrollment, 'semester_id' => $this->report->semester_id]))
        ->assertOk()->assertSee('Kelengkapan Nilai')->assertSee('Terbitkan Rapor');
});

test('promotion settings and decision forms are separated from the evaluation list', function () {
    $semester = Semester::create(['academic_year_id' => $this->enrollment->academic_year_id, 'type' => 'genap',
        'start_date' => '2027-01-01', 'end_date' => '2027-06-30', 'is_active' => false]);
    $this->actingAs($this->admin)
        ->get(route('promotions.settings.edit'))->assertOk()->assertSee('Kriteria Kenaikan Kelas');
    $this->get(route('promotions.decide.form', ['enrollment' => $this->enrollment, 'semester_id' => $semester->id]))
        ->assertOk()->assertSee('Form Keputusan');
});
