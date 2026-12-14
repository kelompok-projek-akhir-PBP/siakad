<?php

namespace App\Support;

use App\Models\Classroom;
use App\Models\Exam;
use App\Models\TeachingAssignment;
use Illuminate\Support\Str;

class Breadcrumbs
{
    private const RESOURCES = [
        'academic-years' => ['Tahun Ajaran', 'academic-years.index'],
        'semesters' => ['Semester', 'semesters.index'],
        'subjects' => ['Mata Pelajaran', 'subjects.index'],
        'period-slots' => ['Jam Pelajaran', 'period-slots.index'],
        'majors' => ['Jurusan', 'majors.index'],
        'students' => ['Siswa', 'students.index'],
        'teachers' => ['Guru', 'teachers.index'],
        'classrooms' => ['Kelas', 'classrooms.index'],
        'teaching-assignments' => ['Penugasan Mengajar', 'teaching-assignments.index'],
        'schedules' => ['Jadwal Pelajaran', 'schedules.index'],
        'users' => ['Pengguna', 'users.index'],
        'roles' => ['Role', 'roles.index'],
    ];

    private const ACTIONS = ['create' => 'Tambah', 'edit' => 'Edit', 'import' => 'Import'];

    /** @return array<int, array{label: string, url: ?string}> */
    public static function current(): array
    {
        $route = request()->route();
        $name = $route?->getName();

        if ($name === null || $name === 'dashboard.index') {
            return [self::crumb('Dashboard')];
        }

        $trail = match (true) {
            str_starts_with($name, 'lms.') => self::lms($name, $route->parameters()),
            str_starts_with($name, 'cbt.') => self::cbt($name, $route->parameters()),
            str_starts_with($name, 'notifications.') => [self::crumb('Notifikasi', route('notifications.index'))],
            str_starts_with($name, 'profile.') => [self::crumb('Profil', route('profile.index'))],
            default => self::resource($name, $route->parameters()),
        };

        return [self::crumb('Dashboard', route('dashboard.index')), ...$trail];
    }

    private static function lms(string $name, array $params): array
    {
        if ($name === 'lms.teaching.index') {
            return [self::crumb('Ruang Mengajar', route('lms.teaching.index'))];
        }

        if ($name === 'lms.learning.index') {
            return [self::crumb('Ruang Belajar', route('lms.learning.index'))];
        }

        $teacherView = (bool) request()->user()?->hasRole('teacher');
        $trail = [$teacherView
            ? self::crumb('Ruang Mengajar', route('lms.teaching.index'))
            : self::crumb('Ruang Belajar', route('lms.learning.index'))];

        $room = $params['teachingAssignment']
            ?? ($params['learningMaterial'] ?? null)?->teaching_assignment
            ?? ($params['lmsTask'] ?? null)?->teaching_assignment;

        if ($room instanceof TeachingAssignment) {
            $room->loadMissing(['subject', 'classroom.major']);

            $label = $teacherView
                ? $room->subject->name.' ('.ClassroomName::of($room->classroom).')'
                : $room->subject->name;

            $trail[] = self::crumb($label, route('lms.rooms.show', $room));
        }

        if (str_starts_with($name, 'lms.materials.')) {
            $material = $params['learningMaterial'] ?? null;
            $trail[] = self::crumb('Materi', $material ? route('lms.materials.show', $material) : null);
        } elseif (str_starts_with($name, 'lms.tasks.')) {
            $task = $params['lmsTask'] ?? null;
            $trail[] = self::crumb('Tugas', $task ? route('lms.tasks.show', $task) : null);
        }

        return $trail;
    }

    private static function cbt(string $name, array $params): array
    {
        $admin = str_starts_with($name, 'cbt.admin.');
        $section = $admin
            ? self::crumb('Kelola Ujian', route('cbt.admin.exams.index'))
            : self::crumb('Ujian Saya', route('cbt.exams.index'));

        if (in_array($name, ['cbt.admin.exams.index', 'cbt.exams.index'], true)) {
            return [$section];
        }

        if ($name === 'cbt.admin.exams.create') {
            return [$section, self::crumb('Buat Ujian')];
        }

        $trail = [$section];
        $exam = $params['exam'] ?? null;

        if ($exam instanceof Exam) {
            $trail[] = self::crumb($exam->title, route($admin ? 'cbt.admin.exams.show' : 'cbt.exams.show', $exam));
        }

        $extra = match (true) {
            str_contains($name, '.questions.') => 'Soal',
            str_ends_with($name, '.results') => 'Hasil',
            str_ends_with($name, '.edit') => 'Edit',
            default => null,
        };

        if ($extra) {
            $trail[] = self::crumb($extra);
        }

        return $trail;
    }

    private static function resource(string $name, array $params): array
    {
        $key = Str::before($name, '.');

        if (! isset(self::RESOURCES[$key])) {
            return [self::crumb(Str::headline($key))];
        }

        [$label, $indexRoute] = self::RESOURCES[$key];
        $trail = [self::crumb($label, route($indexRoute))];
        $action = Str::before(Str::after($name, '.'), '.');

        if ($action === 'manage' && ($params['classroom'] ?? null) instanceof Classroom) {
            $params['classroom']->loadMissing('major');
            $trail[] = self::crumb(ClassroomName::of($params['classroom']));
        } elseif (isset(self::ACTIONS[$action])) {
            $trail[] = self::crumb(self::ACTIONS[$action]);
        }

        return $trail;
    }

    private static function crumb(string $label, ?string $url = null): array
    {
        return ['label' => $label, 'url' => $url];
    }
}