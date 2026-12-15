<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActiveEventQuestion extends Model
{
    /**
     * Esta clase apunta a una VISTA de base de datos que ya filtra
     * los reactivos por el evento marcado como activo.
     */
    protected $table = 'active_event_questions';

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function options()
    {
        // IMPORTANTE: Especificar 'question_id' porque al ser un modelo distinto,
        // Eloquent buscaría 'active_event_question_id' por defecto.
        return $this->hasMany(Option::class, 'question_id');
    }

    public function exam_schedule()
    {
        return $this->belongsTo(ExamSchedule::class, 'exam_schedule_id');
    }
}
