<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    protected $fillable = ['title', 'start_at', 'end_at', 'is_active'];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function exams()
    {
        return $this->hasMany(Exam::class);
    }
}
