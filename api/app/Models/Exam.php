<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $fillable = [
        'user_id', 
        'exam_schedule_id', 
        'started_at', 
        'finished_at', 
        'status', 
        'questions_data',
        'total_score',
        'verified_at'
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'verified_at' => 'datetime',
        'questions_data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedule()
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }

    public function answers()
    {
        return $this->hasMany(StudentAnswer::class);
    }
}
