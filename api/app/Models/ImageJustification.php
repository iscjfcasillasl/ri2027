<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImageJustification extends Model
{
    protected $fillable = ['student_answer_id', 'image_path'];

    public function studentAnswer()
    {
        return $this->belongsTo(StudentAnswer::class);
    }
}
