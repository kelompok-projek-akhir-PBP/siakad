<?php

namespace App\Support;

use App\Models\Classroom;

class ClassroomName
{
    public static function of(Classroom $classroom): string
    {
        $major = $classroom->major;
        $abbr = $major->abbrevation ?? $major->abbreviation ?? '';
        return trim("{$classroom->grade_level} {$abbr} {$classroom->class_number}");
    }
}