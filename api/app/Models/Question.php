<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $fillable = ['category_id', 'exam_schedule_id', 'question_text', 'requires_justification', 'question_type'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function options()
    {
        return $this->hasMany(Option::class);
    }

    public function exam_schedule()
    {
        return $this->belongsTo(ExamSchedule::class);
    }
}
