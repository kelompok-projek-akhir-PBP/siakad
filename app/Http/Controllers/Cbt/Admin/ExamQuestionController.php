<?php

namespace App\Http\Controllers\Cbt\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cbt\UpdateExamQuestionsRequest;
use App\Models\Exam;
use App\Models\ExamQuestionOption;
use Illuminate\Support\Facades\DB;

class ExamQuestionController extends Controller
{
    public function index(Exam $exam)
    {
        return view('pages.cbt.admin.questions.index', [
            'exam' => $exam->load('subject'),
            'questions' => $this->loadQuestions($exam),
            'locked' => $exam->questionsLocked(),
        ]);
    }

    public function edit(Exam $exam)
    {
        if ($exam->questionsLocked()) {
            toastr()->error($exam->isLocked()
                ? 'Ujian sedang diterbitkan. Sembunyikan ujian (ke draf) dulu untuk mengubah soal.'
                : 'Sudah ada pengerjaan siswa, soal dan kunci jawaban terkunci.');

            return redirect()->route('cbt.admin.exams.questions.index', $exam);
        }

        $questionsData = $this->loadQuestions($exam)
            ->map(fn ($question) => [
                'text' => $question->question_text,
                'options' => $question->options->pluck('option_text')->all(),
                'correct' => (int) $question->options->search(fn ($option) => $option->is_correct),
            ])
            ->all();

        return view('pages.cbt.admin.questions.edit', [
            'exam' => $exam->load('subject'),
            'questionsData' => $questionsData,
        ]);
    }

    public function update(UpdateExamQuestionsRequest $request, Exam $exam)
    {
        $saved = DB::transaction(function () use ($request, $exam) {
            $fresh = Exam::whereKey($exam->id)->lockForUpdate()->firstOrFail();

            if ($fresh->questionsLocked()) {
                return false;
            }

            $this->replaceQuestions($fresh, $request->validated()['questions']);
            return true;
        });

        if (! $saved) {
            toastr()->error('Ujian baru saja diterbitkan atau sudah ada pengerjaan, soal tidak dapat diubah.');
            return redirect()->route('cbt.admin.exams.questions.index', $exam);
        }

        toastr()->success('Soal berhasil disimpan');
        return redirect()->route('cbt.admin.exams.questions.index', $exam);
    }

    private function loadQuestions(Exam $exam)
    {
        return $exam->questions()
            ->orderBy('sort_order')
            ->with(['options' => fn ($query) => $query->orderBy('sort_order')])
            ->get();
    }

    private function replaceQuestions(Exam $exam, array $questions): void
    {
        $exam->questions()->delete();

        $now = now();
        $optionRows = [];

        foreach (array_values($questions) as $qi => $q) {
            $question = $exam->questions()->create([
                'question_text' => $q['text'],
                'sort_order' => $qi,
            ]);

            foreach (array_values($q['options']) as $oi => $text) {
                $optionRows[] = [
                    'exam_question_id' => $question->id,
                    'option_text' => $text,
                    'is_correct' => $oi === (int) $q['correct'],
                    'sort_order' => $oi,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        ExamQuestionOption::insert($optionRows);
    }
}