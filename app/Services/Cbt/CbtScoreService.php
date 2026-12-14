<?php

namespace App\Services\Cbt;

use App\Models\ClassEnrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Semester;
use Illuminate\Support\Facades\DB;

class CbtScoreService
{
    public function forStudent(Semester $semester, int $studentId, ?int $subjectId = null): array
    {
        return $this->forStudents($semester, [$studentId], $subjectId)[$studentId] ?? [];
    }

    public function forStudents(Semester $semester, iterable $studentIds, ?int $subjectId = null): array
    {
        $studentIds = collect($studentIds)->map(fn ($id) => (int) $id)->unique()->values();
        if ($studentIds->isEmpty()) {
            return [];
        }

        $exams = Exam::query()
            ->where('semester_id', $semester->id)
            ->whereIn('category', ['UTS', 'UAS'])
            ->whereNotNull('results_announced_at')
            ->when($subjectId, fn ($query, $id) => $query->where('subject_id', $id))
            ->get(['id', 'subject_id', 'category']);

        if ($exams->isEmpty()) {
            return [];
        }

        $examIds = $exams->pluck('id');

        $examClassrooms = DB::table('exam_classes')
            ->whereIn('exam_id', $examIds)
            ->get(['exam_id', 'classroom_id'])
            ->groupBy('exam_id')
            ->map(fn ($rows) => $rows->pluck('classroom_id')->map(fn ($id) => (int) $id)->all());

        $classroomOf = ClassEnrollment::query()
            ->where('academic_year_id', $semester->academic_year_id)
            ->whereIn('student_id', $studentIds)
            ->pluck('classroom_id', 'student_id');

        $scores = ExamAttempt::query()
            ->whereIn('exam_id', $examIds)
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('submitted_at')
            ->get(['exam_id', 'student_id', 'score'])
            ->mapWithKeys(fn ($attempt) => [$attempt->exam_id.':'.$attempt->student_id => (float) $attempt->score]);

        $bucket = [];

        foreach ($studentIds as $studentId) {
            $classroomId = $classroomOf[$studentId] ?? null;

            if ($classroomId === null) {
                continue;
            }

            foreach ($exams as $exam) {
                $participantClassrooms = $examClassrooms[$exam->id] ?? [];

                if (! in_array((int) $classroomId, $participantClassrooms, true)) {
                    continue;
                }

                $bucket[$studentId][$exam->subject_id][$exam->category][] =
                    $scores[$exam->id.':'.$studentId] ?? 0.0;
            }
        }

        $result = [];

        foreach ($bucket as $studentId => $bySubject) {
            foreach ($bySubject as $subject => $byCategory) {
                $uts = isset($byCategory['UTS']) ? $this->average($byCategory['UTS']) : null;
                $uas = isset($byCategory['UAS']) ? $this->average($byCategory['UAS']) : null;

                $available = array_filter([$uts, $uas], fn ($value) => $value !== null);

                $result[$studentId][$subject] = [
                    'uts' => $uts,
                    'uas' => $uas,
                    'score' => $available === [] ? null : round(array_sum($available) / count($available), 2),
                    'complete' => $uts !== null && $uas !== null,
                ];
            }
        }
        return $result;
    }

    private function average(array $values): float
    {
        return round(array_sum($values) / count($values), 2);
    }
}