<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradingPolicy extends Model
{
    use HasFactory;

    protected $fillable = ['teaching_assignment_id', 'kkm', 'weight_activity', 'weight_lesson', 'weight_exam', 'weight_uts', 'weight_uas'];
}
