<?php

namespace Database\Seeders\Simulation;

use App\Models\PeriodSlot;
use App\Models\Schedules;
use App\Models\TeachingAssignment;
use Database\Seeders\Concerns\SeedsWithRetry;
use Illuminate\Database\Seeder;

class TeachingScheduleSeeder extends Seeder
{
    use SeedsWithRetry;

    /** @var array<int, array<int, array<int, bool>>> kelas => hari => slot */
    private array $classBusy = [];

    /** @var array<int, array<int, array<int, bool>>> guru => hari => slot */
    private array $teacherBusy = [];

    /** @var array<int, array<int, array<int, bool>>> kelas => mapel => hari */
    private array $subjectDays = [];

    private int $cursor = 0;

    public function run(): void
    {
        $this->step('Penugasan mengajar semester aktif (10 mapel x 5 kelas)', fn () => $this->assignments());
        $this->step('Jadwal mingguan tanpa bentrok kelas & guru', fn () => $this->schedules());
    }

    private function assignments(): void
    {
        $semester = SimulationData::activeSemester();

        foreach (SimulationData::CLASSES as $class) {
            $classroom = SimulationData::classroom($class);

            foreach (SimulationData::curriculumFor($class) as $subjectKey => $jp) {
                TeachingAssignment::updateOrCreate(
                    [
                        'semester_id' => $semester->id,
                        'classroom_id' => $classroom->id,
                        'subject_id' => SimulationData::subject($subjectKey)->id,
                    ],
                    [
                        'teacher_id' => SimulationData::teacher(SimulationData::teacherKeyFor($subjectKey, $class['grade']))->id,
                        'weekly_jp_target' => $jp,
                    ]
                );
            }
        }
    }

    /**
     * Jadwal semester aktif dibuat ulang dari nol setiap seeder jalan,
     * supaya hasilnya selalu konsisten (tidak ada sisa jadwal lama yang bentrok).
     */
    private function schedules(): void
    {
        $this->classBusy = $this->teacherBusy = $this->subjectDays = [];
        $this->cursor = 0;

        $semester = SimulationData::activeSemester();
        $slotIds = PeriodSlot::pluck('id', 'slot_number');

        $assignments = TeachingAssignment::with(['subject', 'classroom.major'])
            ->where('semester_id', $semester->id)
            ->get();

        Schedules::whereIn('teaching_assignment_id', $assignments->pluck('id'))->delete();

        $unplaced = [];

        foreach ($assignments->groupBy('classroom_id') as $items) {
            $classroom = $items->first()->classroom;
            $code = strtolower($classroom->grade_level.$classroom->major->abbrevation.$classroom->class_number);
            $skipKey = SimulationData::UNSCHEDULED[$code] ?? null;

            foreach ($items->sortByDesc('weekly_jp_target') as $assignment) {
                if (SimulationData::subjectKeyByName($assignment->subject->name) === $skipKey) {
                    continue;
                }

                foreach (SimulationData::blocksFor((int) $assignment->weekly_jp_target) as $size) {
                    $spot = $this->findSpot($assignment->classroom_id, $assignment->teacher_id, $assignment->subject_id, $size);

                    if ($spot === null) {
                        $unplaced[] = "{$code} {$assignment->subject->name} ({$size} JP)";
                        continue;
                    }

                    [$day, $numbers] = $spot;

                    Schedules::create([
                        'teaching_assignment_id' => $assignment->id,
                        'day_of_week' => $day,
                        'start_slot_id' => $slotIds[$numbers[0]],
                        'end_slot_id' => $slotIds[end($numbers)],
                    ]);
                }
            }
        }

        if ($unplaced !== []) {
            $this->command?->warn('    Tidak muat dijadwalkan: '.implode(', ', $unplaced));
        }
    }

    /** @return array{0:int,1:int[]}|null */
    private function findSpot(int $classroomId, int $teacherId, int $subjectId, int $size): ?array
    {
        $days = SimulationData::SCHOOL_DAYS;
        $start = $this->cursor++;

        // Pass 1: hindari mapel yang sama 2x sehari. Pass 2: izinkan bila terpaksa.
        foreach ([true, false] as $spreadDays) {
            for ($offset = 0; $offset < count($days); $offset++) {
                $day = $days[($start + $offset) % count($days)];

                if ($spreadDays && isset($this->subjectDays[$classroomId][$subjectId][$day])) {
                    continue;
                }

                foreach (SimulationData::LESSON_SEGMENTS as $segment) {
                    for ($i = 0; $i + $size <= count($segment); $i++) {
                        $numbers = array_slice($segment, $i, $size);

                        if (! $this->isFree($classroomId, $teacherId, $day, $numbers)) {
                            continue;
                        }

                        foreach ($numbers as $n) {
                            $this->classBusy[$classroomId][$day][$n] = true;
                            $this->teacherBusy[$teacherId][$day][$n] = true;
                        }
                        $this->subjectDays[$classroomId][$subjectId][$day] = true;

                        return [$day, $numbers];
                    }
                }
            }
        }

        return null;
    }

    private function isFree(int $classroomId, int $teacherId, int $day, array $numbers): bool
    {
        foreach ($numbers as $n) {
            if (isset($this->classBusy[$classroomId][$day][$n]) || isset($this->teacherBusy[$teacherId][$day][$n])) {
                return false;
            }
        }

        return true;
    }
}
