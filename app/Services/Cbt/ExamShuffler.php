<?php

namespace App\Services\Cbt;

use Illuminate\Support\Collection;
use Random\Engine\Mt19937;
use Random\Randomizer;

class ExamShuffler
{
    public function optionSeed(int $attemptSeed, int $questionId): int
    {
        return crc32("exam-{$attemptSeed}-q{$questionId}");
    }

    public function shuffle(Collection $items, int $seed): Collection
    {
        $randomizer = new Randomizer(new Mt19937($seed));
        return collect($randomizer->shuffleArray($items->values()->all()))->values();
    }

    public function arrange(Collection $questions, int $seed): Collection
    {
        return $this->shuffle($questions, $seed)->map(function ($question) use ($seed) {
            $question->setRelation(
                'options',
                $this->shuffle($question->options, $this->optionSeed($seed, $question->id))
            );
            return $question;
        });
    }
}