<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\StudentAnswer;
use App\Models\ImageJustification;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

/**
 * Controlador del Examen para el rol Alumno.
 * Valida acceso por horario, genera examen aleatorizado y procesa respuestas.
 */
class ExamController extends Controller
{
    /**
     * Iniciar el examen: valida horario y crea la sesión del alumno.
     */
    public function iniciar(Request $request)
    {
        $user = auth()->user();
        $ahora = Carbon::now();

        // Buscar el evento marcado como ACTIVO
        $schedule = ExamSchedule::where('is_active', true)
            ->where('start_at', '<=', $ahora)
            ->where('end_at', '>=', $ahora)
            ->first();

        if (!$schedule) {
            return response()->json([
                'message' => 'No hay un evento activo en este momento o el periodo de acceso ha expirado.'
            ], 400);
        }

        $examExistente = Exam::where('user_id', $user->id)
            ->where('exam_schedule_id', $schedule->id)
            ->first();

        // Cargar categorias inscritas del alumno
        $user->load('categories');
        
        if ($user->categories->isEmpty()) {
            return response()->json([
                'message' => 'No tienes categorías asignadas para evaluar. Contacta a un coordinador.'
            ], 400);
        }

        if ($examExistente) {
            if ($examExistente->status === 'in_progress') {
                $assignedIds = $examExistente->questions_data ?? [];
                
                // Determine current categories in the exam
                $assignedQuestions = \App\Models\Question::whereIn('id', $assignedIds)->get();
                $assignedCatIds = $assignedQuestions->pluck('category_id')->unique()->toArray();
                
                $currentUserCatIds = $user->categories->pluck('id')->toArray();
                $needsUpdate = false;
                
                // 1. Remove questions for removed categories
                $catsToRemove = array_diff($assignedCatIds, $currentUserCatIds);
                if (!empty($catsToRemove)) {
                    $questionsToRemove = \App\Models\Question::whereIn('id', $assignedIds)
                        ->whereIn('category_id', $catsToRemove)
                        ->pluck('id')
                        ->toArray();
                        
                    if (!empty($questionsToRemove)) {
                        // Delete answers for removed questions
                        \App\Models\StudentAnswer::where('exam_id', $examExistente->id)
                            ->whereIn('question_id', $questionsToRemove)
                            ->delete();
                            
                        $assignedIds = array_values(array_diff($assignedIds, $questionsToRemove));
                        $needsUpdate = true;
                    }
                }
                
                // 2. Add questions for newly added categories
                $catsToAdd = array_diff($currentUserCatIds, $assignedCatIds);
                if (!empty($catsToAdd)) {
                    foreach ($catsToAdd as $catId) {
                        $ids = \App\Models\ActiveEventQuestion::where('category_id', $catId)
                            ->inRandomOrder()
                            ->limit(10)
                            ->pluck('id')
                            ->toArray();
                        $assignedIds = array_merge($assignedIds, $ids);
                    }
                    $needsUpdate = true;
                }
                
                if ($needsUpdate) {
                    $examExistente->update(['questions_data' => $assignedIds]);
                }
            }
            
            return $this->obtenerExamenConPreguntas($examExistente, $schedule);
        }

        $categories = $user->categories;
        $assignedIds = [];

        foreach ($categories as $cat) {
            $ids = \App\Models\ActiveEventQuestion::where('category_id', $cat->id)
                ->inRandomOrder()
                ->limit(10)
                ->pluck('id')
                ->toArray();
            $assignedIds = array_merge($assignedIds, $ids);
        }

        DB::statement('CALL sp_crear_intento_examen_legacy(?, ?, ?, ?, ?)', [
            $user->id,
            $schedule->id,
            $ahora,
            'in_progress',
            json_encode($assignedIds),
        ]);

        $exam = new Exam([
            'user_id'          => $user->id,
            'exam_schedule_id' => $schedule->id,
            'started_at'       => $ahora,
            'status'           => 'in_progress',
            'questions_data'   => $assignedIds,
        ]);
        $exam->id = 1;

        return $this->obtenerExamenConPreguntas($exam, $schedule);
    }

    private function obtenerExamenConPreguntas(Exam $exam, ExamSchedule $schedule)
    {
        $assignedIds = $exam->questions_data ?? [];

        // Solo obtener las preguntas que fueron asignadas aleatoriamente a este intento
        $categorias = Category::with(['questions' => function ($query) use ($assignedIds, $schedule) {
            if (!empty($assignedIds)) {
                $query->whereIn('id', $assignedIds);
            } else {
                $query->where('exam_schedule_id', $schedule->id);
            }
            $query->with(['options' => function($q) {
                $q->inRandomOrder();
            }])->inRandomOrder();
        }])->get();

        // Obtener respuestas ya guardadas para restaurar el progreso
        $respuestas = StudentAnswer::where('exam_id', $exam->id)
            ->with(['justifications', 'option'])
            ->get();

        $rankingInfo = null;
        if ($exam->verified_at) {
            $rankingInfo = $this->calcularRankingAlumno($exam->user_id);
        }

        return response()->json([
            'exam_id'    => $exam->id,
            'started_at' => $exam->started_at,
            'end_at'     => $schedule->end_at,
            'status'     => $exam->status,
            'verified_at'=> $exam->verified_at,
            'categorias' => $categorias,
            'respuestas_guardadas' => $respuestas,
            'ranking_info' => $rankingInfo,
        ]);
    }

    /**
     * Guardar una sola respuesta en tiempo real (Autoguardado).
     */
    public function guardarRespuesta(Request $request, $examId)
    {
        $user = auth()->user();
        $exam = Exam::where('id', $examId)->where('user_id', $user->id)->firstOrFail();
        
        if ($exam->status === 'finished') return response()->json(['message' => 'Examen finalizado'], 400);

        $request->validate([
            'question_id' => 'required|exists:questions,id',
            'option_id'   => 'present|nullable', // can be int, empty array, or null
        ]);

        $optionData = [];
        if (is_array($request->option_id)) {
            $optionData = ['selected_options' => $request->option_id, 'option_id' => null];
        } else {
            $optionData = ['option_id' => $request->option_id, 'selected_options' => null];
        }

        // Actualizar o crear respuesta por SP legacy 5FN
        DB::statement('CALL sp_guardar_respuesta_estudiante_legacy(?, ?, ?, ?)', [
            $exam->id,
            $request->question_id,
            is_numeric($request->option_id) ? (int) $request->option_id : null,
            is_array($request->option_id) ? json_encode($request->option_id) : null,
        ]);
        $answer = new StudentAnswer(array_merge(
            ['exam_id' => $exam->id, 'question_id' => $request->question_id],
            $optionData
        ));
        $answer->id = 1;

        return response()->json(['message' => 'Progreso guardado', 'answer' => $answer]);
    }

    /**
     * Subir una imagen de justificación en tiempo real.
     */
    public function subirJustificacion(Request $request, $examId)
    {
        $user = auth()->user();
        $exam = Exam::where('id', $examId)->where('user_id', $user->id)->firstOrFail();
        
        if ($exam->status === 'finished') return response()->json(['message' => 'Examen finalizado'], 400);

        $request->validate([
            'question_id' => 'required|exists:questions,id',
            'imagen'      => 'required|image|max:5120',
        ]);

        // Asegurar que exista un registro de respuesta para vincular la imagen
        DB::statement('CALL sp_guardar_respuesta_estudiante_legacy(?, ?, ?, ?)', [
            $exam->id,
            $request->question_id,
            null,
            null,
        ]);
        $answer = new StudentAnswer(['exam_id' => $exam->id, 'question_id' => $request->question_id, 'option_id' => null]);
        $answer->id = 1;

        $path = $request->file('imagen')->store("justificaciones/{$exam->id}", 'public');
        DB::statement('CALL sp_guardar_justificacion_imagen_legacy(?, ?)', [
            $answer->id,
            $path,
        ]);
        $just = new ImageJustification([
            'student_answer_id' => $answer->id,
            'image_path'        => $path,
        ]);
        $just->id = 1;

        return response()->json([
            'message' => 'Imagen guardada',
            'justification' => $just,
            'url' => asset('storage/' . $path)
        ]);
    }

    public function eliminarJustificacion($id)
    {
        $user = auth()->user();
        $just = ImageJustification::findOrFail($id);
        
        // Verificar que pertenezca al usuario (a través del examen)
        $exam = $just->studentAnswer->exam;
        if ($exam->user_id !== $user->id) return response()->json(['message' => 'No autorizado'], 403);
        if ($exam->status === 'finished') return response()->json(['message' => 'Examen finalizado'], 400);

        // Eliminar archivo físico
        \Illuminate\Support\Facades\Storage::disk('public')->delete($just->image_path);
        $just->delete();

        return response()->json(['message' => 'Imagen eliminada']);
    }

    /**
     * Enviar respuestas del examen con imágenes de justificación.
     */
    public function enviar(Request $request, $examId)
    {
        $user = auth()->user();
        $ahora = Carbon::now();

        $exam = Exam::where('id', $examId)
            ->where('user_id', $user->id)
            ->first();

        if (!$exam) {
            return response()->json(['message' => 'Examen no encontrado.'], 404);
        }

        if ($exam->status === 'finished') {
            return response()->json(['message' => 'Este examen ya fue enviado.'], 400);
        }

        // Finalizar examen y Calcular Puntuación Automática (10 pts por acierto)
        $respuestas = $exam->answers()->with(['option', 'question.options'])->get();
        $totalScore = 0;
        foreach ($respuestas as $ans) {
            $score = 0;
            $question = $ans->question;
            if ($question && $question->question_type === 'multiple') {
                $correctOptionIds = $question->options()->where('is_correct', true)->pluck('id')->toArray();
                $selectedOptionIds = $ans->selected_options ?? [];
                
                if (count($correctOptionIds) === count($selectedOptionIds) && empty(array_diff($correctOptionIds, $selectedOptionIds)) && empty(array_diff($selectedOptionIds, $correctOptionIds))) {
                    $score = 10;
                }
            } else {
                $score = ($ans->option && $ans->option->is_correct) ? 10 : 0;
            }
            $ans->update(['evaluator_score' => $score]);
            $totalScore += $score;
        }

        $exam->update([
            'status'      => 'finished',
            'finished_at' => $ahora,
            'total_score' => $totalScore,
            'duration'    => $exam->started_at ? $ahora->diffInSeconds($exam->started_at) : 0
        ]);

        return response()->json([
            'message' => 'Examen finalizado correctamente.',
            'exam'    => $exam
        ]);
    }

    /**
     * Obtener el estado actual del examen del alumno.
     */
    public function estado()
    {
        $user = auth()->user();
        $exams = Exam::where('user_id', $user->id)
            ->with('schedule')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($exams);
    }

    /**
     * Calcular ranking del alumno.
     */
    private function calcularRankingAlumno($userId)
    {
        $schedule = ExamSchedule::where('is_active', true)->first() ?? ExamSchedule::latest()->first();
        if (!$schedule) return null;

        $examsQuery = Exam::with(['user.categories', 'answers.question.category'])
            ->where('exam_schedule_id', $schedule->id)
            ->whereNotNull('verified_at')
            ->get();

        $results = [];
        foreach ($examsQuery as $exam) {
            $catScores = [];

            // Inicializar las categorías registradas del usuario con 0 puntos
            if ($exam->user && $exam->user->categories) {
                foreach ($exam->user->categories as $category) {
                    $catScores[$category->name] = 0;
                }
            }

            foreach ($exam->answers as $ans) {
                if ($ans->question && $ans->question->category) {
                    $catName = $ans->question->category->name;
                    if (!isset($catScores[$catName])) {
                        $catScores[$catName] = 0;
                    }
                    $catScores[$catName] += (float) $ans->evaluator_score;
                }
            }

            $totalCatScore = array_sum($catScores);
            $numCats = count($catScores);
            if ($numCats === 0) {
                $numCats = 1;
            }
            $averageScore = $totalCatScore / $numCats;

            $results[] = [
                'user_id' => $exam->user_id,
                'puntuacion_general' => round($averageScore, 2),
                'puntuacion_bruta' => $exam->total_score,
                'duration' => $exam->duration,
                'categorias' => $catScores
            ];
        }

        // Ordenar globalmente por criterios de desempate en orden de prioridad:
        // 1. Mayor promedio general (puntuacion_general)
        // 2. Mayor número de categorías (más categorías participadas tiene mayor mérito y dificultad)
        // 3. Mayor puntuación bruta acumulada (puntuacion_bruta)
        // 4. Menor tiempo de duración del examen (duration)
        usort($results, function($a, $b) {
            if ($b['puntuacion_general'] != $a['puntuacion_general']) {
                return $b['puntuacion_general'] <=> $a['puntuacion_general'];
            }

            $catsA = count($a['categorias']);
            $catsB = count($b['categorias']);
            if ($catsB != $catsA) {
                return $catsB <=> $catsA;
            }

            if ($b['puntuacion_bruta'] != $a['puntuacion_bruta']) {
                return $b['puntuacion_bruta'] <=> $a['puntuacion_bruta'];
            }

            return $a['duration'] <=> $b['duration'];
        });

        // Buscar posición global
        $globalPos = 0;
        $studentResult = null;
        foreach ($results as $index => $r) {
            if ($r['user_id'] == $userId) {
                $globalPos = $index + 1;
                $studentResult = $r;
                break;
            }
        }

        if (!$studentResult) return null;

        // Calcular posiciones por categoría
        $categoryRankings = [];
        $userObj = \App\Models\User::find($userId);
        if ($userObj) {
            $categories = $userObj->categories;

            foreach ($categories as $cat) {
                $catResults = [];
                foreach ($examsQuery as $exam) {
                    $score = 0;
                    $isRegistered = false;
                    if ($exam->user && $exam->user->categories) {
                        $isRegistered = $exam->user->categories->contains('id', $cat->id);
                    }
                    $hasCat = false;
                    foreach ($exam->answers as $ans) {
                        if ($ans->question && $ans->question->category_id == $cat->id) {
                            $score += (float) $ans->evaluator_score;
                            $hasCat = true;
                        }
                    }
                    if ($hasCat || $isRegistered) {
                        $catResults[] = [
                            'user_id' => $exam->user_id,
                            'score' => $score,
                            'duration' => $exam->duration
                        ];
                    }
                }

                usort($catResults, function($a, $b) {
                    if ($a['score'] == $b['score']) {
                        return $a['duration'] <=> $b['duration'];
                    }
                    return $b['score'] <=> $a['score'];
                });

                $catPos = 0;
                foreach ($catResults as $index => $cr) {
                    if ($cr['user_id'] == $userId) {
                        $catPos = $index + 1;
                        break;
                    }
                }

                if ($catPos > 0) {
                    $categoryRankings[] = [
                        'category_id' => $cat->id,
                        'category_name' => $cat->name,
                        'posicion' => $catPos,
                        'score' => $studentResult['categorias'][$cat->name] ?? 0
                    ];
                }
            }
        }

        return [
            'global_posicion' => $globalPos,
            'global_puntuacion' => $studentResult['puntuacion_general'],
            'total_participantes' => count($results),
            'categorias_ranking' => $categoryRankings
        ];
    }
}
