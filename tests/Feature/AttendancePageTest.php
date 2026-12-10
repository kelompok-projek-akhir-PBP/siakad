<?php

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassEnrollment;
use App\Models\Schedules;
use App\Models\Student;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    View::share('errors', new ViewErrorBag);

    $student = new Student(['name' => 'Budi Santoso', 'nis' => '12345']);
    $student->id = 12;
    $student->setRelation('user', null);

    $enrollment = new ClassEnrollment(['student_id' => $student->id]);
    $enrollment->setRelation('student', $student);

    $schedule = new Schedules;
    $schedule->setRelation('teaching_assignment', null);
    $schedule->setRelation('start_slot', null);
    $schedule->setRelation('end_slot', null);

    $session = new AttendanceSession(['session_date' => '2026-12-09']);
    $session->id = 3;
    $session->setRelation('schedule', $schedule);

    $this->attendanceData = [
        'session' => $session,
        'enrollments' => collect([$enrollment]),
        'recordsByStudent' => collect([12 => new AttendanceRecord(['status' => 'sakit', 'note' => 'Istirahat di rumah'])]),
        'isAttendanceComplete' => true,
        'errors' => new ViewErrorBag,
    ];
});

test('saved attendance displays information without attendance inputs', function () {
    $html = view('pages.academic.attendances.show', $this->attendanceData)->render();

    expect($html)
        ->toContain('Edit Absensi', 'Sakit', 'Istirahat di rumah', 'edit=1')
        ->not->toContain('name="records[0][status]"', 'name="records[0][note]"', 'Simpan Absensi', 'Tandai Semua Hadir');
});

test('edit mode restores saved attendance inputs and a cancel action', function () {
    request()->merge(['edit' => 1]);

    $html = view('pages.academic.attendances.show', $this->attendanceData)->render();

    expect($html)
        ->toContain('name="records[0][status]"', 'name="records[0][note]"', 'Istirahat di rumah', 'Simpan Absensi', 'Batal', 'Tandai Semua Hadir')
        ->toMatch('/value="sakit"\s+selected/');
});

test('unsaved attendance opens the form immediately', function () {
    $this->attendanceData['isAttendanceComplete'] = false;
    $this->attendanceData['recordsByStudent'] = collect();

    $html = view('pages.academic.attendances.show', $this->attendanceData)->render();

    expect($html)
        ->toContain('name="records[0][status]"', 'Simpan Absensi')
        ->toMatch('/value="hadir"\s+selected/');
});

test('validation errors keep the attendance form open', function () {
    $this->attendanceData['errors']->put('default', new MessageBag([
        'records.0.note' => 'Catatan terlalu panjang.',
    ]));

    $html = view('pages.academic.attendances.show', $this->attendanceData)->render();

    expect($html)->toContain('Catatan terlalu panjang.', 'name="records[0][note]"', 'Simpan Absensi');
});

test('attendance datatable keeps date and classroom filters in both toolbar forms', function () {
    $html = Blade::render('<x-ui.datatable :query-params="$filters" />', [
        'filters' => ['date' => '2026-12-09', 'classroom_id' => 7],
    ]);

    expect(substr_count($html, 'name="date" value="2026-12-09"'))->toBe(2);
    expect(substr_count($html, 'name="classroom_id" value="7"'))->toBe(2);
});

test('attendance index uses the shared datatable with an empty state', function () {
    $html = view('pages.academic.attendances.index', [
        'date' => '2026-12-09',
        'classroomId' => null,
        'classrooms' => collect(),
        'schedules' => new LengthAwarePaginator([], 0, 10),
        'sessions' => collect(),
        'errors' => new ViewErrorBag,
    ])->render();

    expect($html)->toContain('name="per_page"', 'Cari mata pelajaran, kelas, atau guru...', 'Tidak ada data yang ditampilkan', 'Belum ada data jadwal untuk absensi.');
});
