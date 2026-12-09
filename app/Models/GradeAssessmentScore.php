<?php

namespace App\Models;

use Database\Factories\GradeAssessmentScoreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeAssessmentScore extends Model
{
    /** @use HasFactory<GradeAssessmentScoreFactory> */
    use HasFactory;

    protected $guarded = ['id'];
}
