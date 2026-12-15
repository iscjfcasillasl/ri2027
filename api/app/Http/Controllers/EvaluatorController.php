<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\StudentAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Controlador para el rol Evaluador.
 * Permite ver exámenes enviados, respuestas con justificaciones y asignar puntuación.
 */
class EvaluatorController extends Controller
{
    /**
     * Listar todos los exámenes finalizados pendientes de evaluación.
     */
    public function examenes()
    {
        $user = auth()->user();
        $assignedCategories = $user->categories()->select('categories.id', 'categories.name')->get();
        $assignedCategoryIds = $assignedCategories->pluck('id')->toArray();

        $query = Exam::where('status', 'finished');

        // Si el usuario tiene categorías asignadas, filtramos los exámenes que contengan reactivos de esas categorías
        if (!empty($assignedCategoryIds)) {
            $query->whereHas('answers.question', function($q) use ($assignedCategoryIds) {
                $q->whereIn('category_id', $assignedCategoryIds);
            });
        }

        $exams = $query->with([
            'user:id,name,school,control_number', 
            'schedule:id,title',
            'answers' => function($q) use ($assignedCategoryIds) {
                if (!empty($assignedCategoryIds)) {
                    $q->whereHas('question', function($q2) use ($assignedCategoryIds) {
                        $q2->whereIn('category_id', $assignedCategoryIds);
                    });
                }
                $q->with('question.category');
            }
        ])
        ->orderBy('finished_at', 'desc')
        ->get();

        foreach ($exams as $exam) {
            $total = $exam->answers->count();
            $graded = $exam->answers->whereNotNull('evaluator_score')->count();
            $exam->evaluator_total_answers = $total;
            $exam->evaluator_graded_answers = $graded;

            // Categorías del participante que corresponden a este evaluador
            $examCategoryIds = $exam->answers->pluck('question.category_id')->unique()->filter()->values();
            $exam->participant_categories = $assignedCategories->whereIn('id', $examCategoryIds)->values();

            unset($exam->answers); // Para aligerar respuesta JSON
        }

        return response()->json([
            'exams' => $exams,
            'evaluator_categories' => $assignedCategories,
        ]);
    }

    /**
     * Ver las respuestas de un examen específico con justificaciones.
     */
    public function verRespuestas($examId)
    {
        $user = auth()->user();
        $assignedCategoryIds = $user->categories()->pluck('categories.id')->toArray();

        $exam = Exam::with([
            'user:id,name,school,control_number',
            'answers' => function($q) use ($assignedCategoryIds) {
                // Filtrar para mostrar únicamente las respuestas de las categorías asignadas al evaluador/coordinador
                if (!empty($assignedCategoryIds)) {
                    $q->whereHas('question', function($q2) use ($assignedCategoryIds) {
                        $q2->whereIn('category_id', $assignedCategoryIds);
                    });
                }
                // Ordenar por categoría para agrupar visualmente
                $q->join('questions', 'student_answers.question_id', '=', 'questions.id')
                  ->orderBy('questions.category_id')
                  ->select('student_answers.*');
            },
            'answers.question.category',
            'answers.question.options',
            'answers.option',
            'answers.justifications',
        ])->findOrFail($examId);

        // Marcamos si la respuesta seleccionada por el alumno es la correcta
        foreach ($exam->answers as $ans) {
            if ($ans->question && $ans->question->question_type === 'multiple') {
                $correctOptionIds = collect($ans->question->options)->where('is_correct', true)->pluck('id')->toArray();
                $selectedOptionIds = is_array($ans->selected_options) ? $ans->selected_options : json_decode($ans->selected_options, true) ?? [];
                $ans->is_correct = (count($correctOptionIds) === count($selectedOptionIds) && empty(array_diff($correctOptionIds, $selectedOptionIds)) && empty(array_diff($selectedOptionIds, $correctOptionIds)));
            } else {
                $ans->is_correct = $ans->option ? (bool)$ans->option->is_correct : false;
            }
        }

        // Agrupar respuestas por categoría para mostrarlas en pestañas
        $answersByCategory = $exam->answers->groupBy(fn($ans) => $ans->question?->category?->name ?? 'Sin categoría')
            ->map(fn($answers, $catName) => [
                'category_name' => $catName,
                'answers' => $answers->values(),
            ])->values();

        $exam->answers_by_category = $answersByCategory;

        return response()->json($exam);
    }

    /**
     * Calificar una respuesta individual del alumno.
     */
    public function calificar(Request $request, $answerId)
    {
        $request->validate([
            'evaluator_feedback' => 'nullable|string|max:1000',
            'score'              => 'nullable|integer|in:0,10',
        ]);

        $answer = StudentAnswer::with('question.options')->findOrFail($answerId);
        
        $user = auth()->user();
        $assignedCategoryIds = $user->categories()->pluck('categories.id')->toArray();
        
        // Validar que el evaluador/coordinador tenga asignada la categoría del reactivo
        if (!empty($assignedCategoryIds)) {
            if (!$answer->question || !in_array($answer->question->category_id, $assignedCategoryIds)) {
                return response()->json(['message' => 'No tienes permisos para evaluar esta categoría.'], 403);
            }
        }

        // 1. Determinar si el alumno contestó correctamente de forma automática
        $isAnswerCorrect = false;
        if ($answer->question) {
            if ($answer->question->question_type === 'multiple') {
                $correctOptionIds = collect($answer->question->options)->where('is_correct', true)->pluck('id')->toArray();
                $selectedOptionIds = is_array($answer->selected_options) ? $answer->selected_options : json_decode($answer->selected_options, true) ?? [];
                $isAnswerCorrect = (count($correctOptionIds) === count($selectedOptionIds) && empty(array_diff($correctOptionIds, $selectedOptionIds)) && empty(array_diff($selectedOptionIds, $correctOptionIds)));
            } else {
                $isAnswerCorrect = $answer->option ? (bool)$answer->option->is_correct : false;
            }
        }

        // 2. El evaluador puede ingresar un puntaje de 0 o 10.
        // Pero NO puede calificar como válida (10) una respuesta incorrecta.
        $chosenScore = $request->input('score'); // Puede ser null, 0, o 10
        
        if (!$isAnswerCorrect && $chosenScore == 10) {
            return response()->json(['message' => 'No puedes marcar como válida una respuesta incorrecta.'], 422);
        }

        // Si es correcta, se toma el score elegido (por defecto 10 si es null). Si es incorrecta, es obligatoriamente 0.
        $score = $isAnswerCorrect ? ($chosenScore ?? 10) : 0;

        $answer->update([
            'evaluator_score'    => $score,
            'evaluator_feedback' => $request->evaluator_feedback,
        ]);

        // Recalcular puntaje total del examen (Suma de puntos de cada reactivo)
        $exam = $answer->exam;
        $totalScore = $exam->answers()->sum('evaluator_score') ?? 0;
        $exam->update(['total_score' => $totalScore]);
 
        return response()->json([
            'message'     => 'Revisión registrada correctamente.',
            'answer'      => $answer,
            'is_correct'  => ($score == 10),
            'total_score' => $totalScore,
        ]);
    }

    /**
     * Valida permisos de evaluación y regla de exclusión por plantel antes de modificar un examen (PLA-146).
     */
    private function autorizarGestionExamen(Exam $exam): ?\Illuminate\Http\JsonResponse
    {
        $actor = auth('web')->user() ?? auth('api')->user();
        if (!$actor) {
            return response()->json(['message' => 'Sesión no autorizada.'], 401);
        }

        $rol = strtoupper((string) ($actor->codigo_rol ?? ''));
        $rolesAutorizados = ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'COMITE_CB', 'DOC_EVAL'];
        if (!in_array($rol, $rolesAutorizados, true)) {
            return response()->json(['message' => 'No tienes autorización para dictaminar o reabrir exámenes.'], 403);
        }

        // Regla de exclusión por plantel para evaluadores EMS
        if ($rol === 'DOC_EVAL' && !empty($actor->clave_plantel_asignada)) {
            $plantelAlumno = $exam->user?->clave_plantel_asignada ?? null;
            if (!empty($plantelAlumno) && strtoupper((string) $plantelAlumno) === strtoupper((string) $actor->clave_plantel_asignada)) {
                return response()->json([
                    'message' => 'Exclusión por plantel: un evaluador no puede dictaminar ni reabrir exámenes de alumnos de su mismo plantel.',
                ], 403);
            }
        }

        return null;
    }

    /**
     * Finalizar la verificación del examen para que el alumno pueda ver sus resultados.
     */
    public function finalizarVerificacion($examId)
    {
        $exam = Exam::with('user')->findOrFail($examId);
        if ($denegado = $this->autorizarGestionExamen($exam)) {
            return $denegado;
        }
        $exam->update(['verified_at' => now()]);

        return response()->json([
            'message' => 'Verificación finalizada. El alumno ahora puede ver sus resultados.',
            'verified_at' => $exam->verified_at
        ]);
    }

    /**
     * Reabrir la verificación del examen para poder calificar nuevamente.
     */
    public function reabrirVerificacion($examId)
    {
        $exam = Exam::with('user')->findOrFail($examId);
        if ($denegado = $this->autorizarGestionExamen($exam)) {
            return $denegado;
        }
        $exam->update(['verified_at' => null]);

        return response()->json([
            'message' => 'Verificación reabierta. Puedes editar la evaluación.',
        ]);
    }

    /**
     * Reabrir el examen completo para que el alumno pueda continuar.
     */
    public function reabrirExamen($examId)
    {
        $exam = Exam::with('user')->findOrFail($examId);
        if ($denegado = $this->autorizarGestionExamen($exam)) {
            return $denegado;
        }
        $exam->update(['status' => 'in_progress', 'finished_at' => null, 'verified_at' => null]);

        return response()->json([
            'message' => 'Examen reabierto para el alumno. Podrá seguir contestando.',
        ]);
    }

    /**
     * Listar alumnos para ver contraseñas (solo lectura)
     * Incluye las categorías en las que participó cada alumno.
     */
    public function listarAlumnos()
    {
        $evaluator = auth()->user();
        $assignedCategoryIds = $evaluator->categories()->pluck('categories.id')->toArray();

        $role = \App\Models\Role::where('name', 'student')->first();
        if (!$role) return response()->json([]);

        // Traer alumnos que hayan participado en alguna categoría asignada al evaluador
        $users = \App\Models\User::where('role_id', $role->id)
            ->with(['exams' => function($q) {
                $q->where('status', 'finished')
                  ->with(['answers.question.category']);
            }])
            ->get();

        // Añadir categorías de participación a cada alumno
        $users->each(function($user) use ($assignedCategoryIds) {
            $categories = collect();
            foreach ($user->exams as $exam) {
                foreach ($exam->answers as $ans) {
                    if ($ans->question && $ans->question->category) {
                        // Solo categorías asignadas al evaluador
                        if (empty($assignedCategoryIds) || in_array($ans->question->category_id, $assignedCategoryIds)) {
                            $categories->push($ans->question->category);
                        }
                    }
                }
            }
            $user->participant_categories = $categories->unique('id')->values(['id', 'name']);
            unset($user->exams);
        });

        return response()->json($users);
    }

    /**
     * Reenviar credenciales (Genera nueva contraseña) para un alumno
     */
    public function reenviarCredenciales($id)
    {
        $user = \App\Models\User::findOrFail($id);

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esSandboxActivo() || $guard->esCurpDemo((string) $user->curp) || $guard->esCorreoDemo((string) $user->email)) {
            return $guard->respuestaBloqueoContrasena('Operación bloqueada: En el entorno Sandbox o en cuentas Demo está prohibido restablecer contraseñas.');
        }
        
        // Verificar que sea alumno
        $role = \App\Models\Role::where('name', 'student')->first();
        if ($user->role_id !== $role->id) {
            return response()->json(['message' => 'Solo puedes regenerar contraseñas de alumnos.'], 403);
        }

        // Generar nueva contraseña cifrada
        $passwordPlano = \Illuminate\Support\Str::random(10);
        $user->password = bcrypt($passwordPlano);
        // Prohibido almacenar contraseñas en texto plano (Regla 5 de AGENTS.md)
        $user->save();

        // Enviar credenciales por correo
        \Illuminate\Support\Facades\Mail::to($user->email)->send(
            new \App\Mail\CredencialesAlumno($user->name, $user->email, $passwordPlano)
        );

        return response()->json([
            'message' => 'Contraseña regenerada. Nuevas credenciales enviadas a ' . $user->email,
        ]);
    }
}
