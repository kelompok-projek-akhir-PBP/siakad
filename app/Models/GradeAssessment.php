<?php

namespace App\Models;

use Database\Factories\GradeAssessmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeAssessment extends Model
{
    /** @use HasFactory<GradeAssessmentFactory> */
    use HasFactory;

    protected $guarded = ['id'];
}
