<?php

use App\Models\Classroom;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;

beforeEach(function () {
    View::share('errors', new ViewErrorBag);
});

test('academic indexes render shared datatable with pagination and continuous row numbers', function (string $area, string $title) {
    $classroom = new Classroom(['grade_level' => 10, 'class_number' => 2]);
    $classroom->id = 4;
    $classroom->setRelation('major', null);
    $classroom->setRelation('teacher', null);
    $classroom->setRelation('academic_year', null);
    $classroom->setRelation('teaching_assignments', collect());
    $classroom->class_enrollments_count = 0;
    foreach (['total_subjects', 'completed_subjects', 'uncompleted_subjects', 'remaining_jp', 'scheduled_jp', 'total_jp'] as $attribute) {
        $classroom->{$attribute} = 0;
    }

    $html = view("pages.academic.{$area}.index", [
        'classrooms' => new LengthAwarePaginator([$classroom], 11, 10, 2),
        'academicYears' => collect(),
        'semesters' => collect(),
        'majors' => collect(),
        'selectedAcademicYearId' => '',
        'selectedSemesterId' => '',
        'selectedMajorId' => null,
        'selectedStatus' => null,
    ])->render();

    expect($html)
        ->toContain($title, 'name="per_page"', 'name="search"', 'Menampilkan 11 sampai 11 dari 11 data')
        ->toMatch('/<td[^>]*>\s*11\s*<\/td>/');
})->with([
    ['classroom', 'Data Kelas'],
    ['teaching-assignment', 'Data Penugasan Mengajar'],
    ['schedule', 'Data Jadwal Pelajaran'],
]);

test('datatable preserves an explicit all semesters filter in both toolbar forms', function () {
    $html = Blade::render('<x-ui.datatable :query-params="[\'semester_id\' => \'\']" />');

    expect(substr_count($html, 'name="semester_id" value=""'))->toBe(2);
});
