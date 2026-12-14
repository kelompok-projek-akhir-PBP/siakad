<?php

namespace App\Services\Academic;

use App\Models\AcademicAuditLog;
use App\Models\ClassEnrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\GradeAssessment;
use App\Models\GradeAssessmentScore;
use App\Models\GradingPolicy;
use App\Models\LmsTask;
use App\Models\LmsTaskSubmission;
use App\Models\ReportCard;
use App\Models\StudentGrade;
use App\Models\TeachingAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradebookService
{
    public function policy(TeachingAssignment $assignment): GradingPolicy
    {
        $subject = $assignment->subject;
        $weights = [$subject->weight_activity, $subject->weight_lesson, $subject->weight_exam];

        return GradingPolicy::firstOrCreate(['teaching_assignment_id' => $assignment->id], [
            'kkm' => max(0, min(100, $subject->kkm)),
            'weight_activity' => array_sum($weights) === 100 ? $weights[0] : 20,
            'weight_lesson' => array_sum($weights) === 100 ? $weights[1] : 40,
            'weight_exam' => array_sum($weights) === 100 ? $weights[2] : 40,
            'weight_uts' => 50, 'weight_uas' => 50,
        ]);
    }

    public function assertEditable(TeachingAssignment $assignment): void
    {
        $locked = StudentGrade::where('teaching_assignment_id', $assignment->id)->where('status', 'submitted')->exists();
        $reports = ReportCard::where('semester_id', $assignment->semester_id)
            ->whereHas('enrollment', fn ($q) => $q->where('classroom_id', $assignment->classroom_id))->where('status', 'published')->exists();
        if ($locked || $reports) {
            throw ValidationException::withMessages(['grades' => 'Nilai sudah diajukan atau rapor sudah terbit. Buka kembali terlebih dahulu.']);
        }
    }

    public function syncSources(TeachingAssignment $assignment): void
    {
        foreach (LmsTask::where('teaching_assignment_id', $assignment->id)->whereNotNull('published_at')->get() as $task) {
            GradeAssessment::firstOrCreate(['teaching_assignment_id' => $assignment->id, 'lms_task_id' => $task->id], [
                'title' => $task->title, 'category' => 'lesson', 'is_included' => false,
            ]);
        }
        foreach (Exam::where('semester_id', $assignment->semester_id)->where('subject_id', $assignment->subject_id)
            ->whereIn('category', ['UTS', 'UAS'])->whereNotNull('results_announced_at')
            ->whereHas('classrooms', fn ($q) => $q->whereKey($assignment->classroom_id))->get() as $exam) {
            GradeAssessment::firstOrCreate(['teaching_assignment_id' => $assignment->id, 'exam_id' => $exam->id], [
                'title' => $exam->title, 'category' => strtolower($exam->category), 'is_included' => false,
            ]);
        }
    }

    /** @return array{components: array<string, ?float>, final_score: ?float, complete: bool, kkm: int, policy: array, sources: array} */
    public function calculate(TeachingAssignment $assignment, int $studentId): array
    {
        $policy = $this->policy($assignment);
        $buckets = ['activity' => [], 'lesson' => [], 'uts' => [], 'uas' => []];
        $sources = [];
        foreach (GradeAssessment::where('teaching_assignment_id', $assignment->id)->where('is_included', true)->get() as $assessment) {
            $override = GradeAssessmentScore::where('grade_assessment_id', $assessment->id)->where('student_id', $studentId)->first();
            if ($override?->is_exempt) {
                $sources[] = ['id' => $assessment->id, 'title' => $assessment->title, 'exempt' => true, 'reason' => $override->reason];

                continue;
            }
            $score = $override?->score;
            if ($score === null && $assessment->lms_task_id && LmsTask::whereKey($assessment->lms_task_id)->whereNotNull('published_at')->exists()) {
                $score = LmsTaskSubmission::where('lms_task_id', $assessment->lms_task_id)->where('student_id', $studentId)->value('score');
            }
            if ($score === null && $assessment->exam_id && Exam::whereKey($assessment->exam_id)->whereNotNull('results_announced_at')->exists()) {
                $score = ExamAttempt::where('exam_id', $assessment->exam_id)->where('student_id', $studentId)->whereNotNull('submitted_at')->value('score');
            }
            $buckets[$assessment->category][] = ['score' => $score === null ? null : (float) $score, 'weight' => (float) $assessment->weight];
            $sources[] = ['id' => $assessment->id, 'title' => $assessment->title, 'score' => $score, 'weight' => $assessment->weight, 'category' => $assessment->category, 'reason' => $override?->reason];
        }
        $components = [];
        foreach ($buckets as $category => $rows) {
            $components[$category] = $rows === [] || collect($rows)->contains(fn ($row) => $row['score'] === null)
                ? null : round(collect($rows)->sum(fn ($row) => $row['score'] * $row['weight']) / collect($rows)->sum('weight'), 2);
        }
        $examComplete = ($policy->weight_uts == 0 || $components['uts'] !== null) && ($policy->weight_uas == 0 || $components['uas'] !== null);
        $components['exam'] = $examComplete ? round((($components['uts'] ?? 0) * $policy->weight_uts + ($components['uas'] ?? 0) * $policy->weight_uas) / 100, 2) : null;
        $complete = true;
        $final = 0;
        foreach (['activity', 'lesson', 'exam'] as $category) {
            $weight = $policy->{'weight_'.$category};
            if ($weight > 0 && $components[$category] === null) {
                $complete = false;
            }
            $final += ($components[$category] ?? 0) * $weight / 100;
        }

        return ['components' => $components, 'final_score' => $complete ? round($final, 2) : null, 'complete' => $complete,
            'kkm' => (int) $policy->kkm, 'policy' => $policy->toArray(), 'sources' => $sources];
    }

    public function submit(TeachingAssignment $assignment, int $userId): void
    {
        DB::transaction(function () use ($assignment, $userId): void {
            TeachingAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $this->assertEditable($assignment);
            $students = ClassEnrollment::where('classroom_id', $assignment->classroom_id)->where('academic_year_id', $assignment->semester->academic_year_id)->pluck('student_id');
            if ($students->isEmpty()) {
                throw ValidationException::withMessages(['grades' => 'Kelas belum memiliki siswa.']);
            }
            foreach ($students as $studentId) {
                $result = $this->calculate($assignment, $studentId);
                if (! $result['complete']) {
                    throw ValidationException::withMessages(['grades' => 'Nilai belum lengkap. Lengkapi seluruh komponen berbobot sebelum mengajukan.']);
                }
                StudentGrade::updateOrCreate(['teaching_assignment_id' => $assignment->id, 'student_id' => $studentId], [
                    'activity_score' => $result['components']['activity'], 'lesson_score' => $result['components']['lesson'],
                    'exam_score' => $result['components']['exam'], 'final_score' => $result['final_score'], 'calculation' => $result,
                    'status' => 'submitted', 'submitted_at' => now(), 'updated_by_user_id' => $userId,
                ]);
            }
            AcademicAuditLog::create(['user_id' => $userId, 'action' => 'grades.submitted', 'subject_type' => 'teaching_assignment', 'subject_id' => $assignment->id]);
        });
    }
}
