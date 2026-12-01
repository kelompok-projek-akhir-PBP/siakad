<?php

namespace App\Services\Lms;

use App\Models\LmsTask;
use Illuminate\Support\Collection;
use Random\Engine\Mt19937;
use Random\Randomizer;

class TaskShuffler
{
    public function seed(LmsTask $task, int $studentId, ?int $questionId = null): int
    {
        $key = "task-{$task->id}-student-{$studentId}".($questionId ? "-q{$questionId}" : '');
        return crc32($key);
    }

    public function shuffle(Collection $items, int $seed): Collection
    {
        $randomizer = new Randomizer(new Mt19937($seed));
        return collect($randomizer->shuffleArray($items->values()->all()))->values();
    }
}