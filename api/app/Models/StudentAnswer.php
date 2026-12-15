<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAnswer extends Model
{
    protected $fillable = [
        'exam_id', 
        'question_id', 
        'option_id', 
        'selected_options',
        'evaluator_score', 
        'evaluator_feedback'
    ];

    protected $casts = [
        'selected_options' => 'array',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function option()
    {
        return $this->belongsTo(Option::class);
    }

    public function justifications()
    {
        return $this->hasMany(ImageJustification::class);
    }
}
