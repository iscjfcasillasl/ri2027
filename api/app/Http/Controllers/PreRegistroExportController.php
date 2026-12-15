<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Inscripcion;
use App\Models\PlantelMedioSuperior;
use App\Services\Rbac\RbacAutorizacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PreRegistroExportController extends Controller
{
    private function autorizarYScopear(Request $request, $query): array
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            abort(401, 'Se requiere sesión autenticada para exportar registros de participantes.');
        }

        $rol = app(RbacAutorizacionService::class)->obtenerRolEfectivo($user);
        if (in_array($rol, ['ALUM', 'DOC_EVAL', 'DOC_EMS'], true)) {
            abort(403, 'Acceso denegado: los alumnos o evaluadores no pueden exportar padrones globales.');
        }

        $rolesEms = ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'COORD'];
        if (in_array($rol, $rolesEms, true)) {
            if (empty($user->clave_plantel_asignada)) {
                abort(403, 'No cuentas con plantel asignado para exportar registros.');
            }
            $query->where('clave_plantel', $user->clave_plantel_asignada);
        } elseif ($request->filled('clave_plantel')) {
            $query->where('clave_plantel', $request->input('clave_plantel'));
        }

        return [$user, $rol];
    }

    /**
     * Exporta el listado de inscripciones por plantel en formato CSV compatible con Microsoft Excel (UTF-8 con BOM).
     */
    public function exportarExcel(Request $request)
    {
        $query = Inscripcion::with(['alumno.persona', 'plantel.subsistema', 'convocatoria'])
            ->orderBy('fecha_inscripcion', 'desc');

        [$user] = $this->autorizarYScopear($request, $query);

        if ($request->filled('codigo_convocatoria')) {
            $query->where('codigo_convocatoria', $request->input('codigo_convocatoria'));
        }

        $inscripciones = $query->get();
        $plantelNombre = 'General';

        if ($user && $user->clave_plantel_asignada) {
            $plantelObj = PlantelMedioSuperior::find($user->clave_plantel_asignada);
            if ($plantelObj) {
                $plantelNombre = preg_replace('/[^A-Za-z0-9_-]/', '_', $plantelObj->clave_plantel);
            }
        }

        $nombreArchivo = 'Pre_Registros_Reto_Iguana_' . $plantelNombre . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($inscripciones) {
            $output = fopen('php://output', 'w');

            // Escribir BOM UTF-8 para garantizar compatibilidad con acentos en Excel
            fputs($output, "\xEF\xBB\xBF");

            // Encabezados oficiales de columna
            fputcsv($output, [
                'Folio Inscripción',
                'Folio Evento',
                'CURP Aspirante',
                'Nombre Completo',
                'Semestre',
                'Clave CCT',
                'Nombre del Plantel',
                'Subsistema',
                'Convocatoria',
                'Fecha de Pre-Registro',
                'Estado',
            ]);

            foreach ($inscripciones as $reg) {
                $persona = $reg->alumno?->persona;
                $plantel = $reg->plantel;

                fputcsv($output, [
                    $reg->folio_inscripcion,
                    $reg->folio_participante_evento ?? 'PENDIENTE',
                    $reg->curp_alumno,
                    $persona?->nombre_completo ?? 'N/A',
                    $reg->alumno?->semestre ? "{$reg->alumno->semestre}º Sem" : 'N/A',
                    $reg->clave_plantel,
                    $plantel?->nombre ?? 'N/A',
                    $plantel?->subsistema?->siglas ?? 'N/A',
                    $reg->codigo_convocatoria,
                    $reg->fecha_inscripcion ? $reg->fecha_inscripcion->format('d/m/Y H:i') : 'N/A',
                    $reg->codigo_estado === 'CONF' ? 'Confirmado' : 'Pre-Registrado',
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Genera la cédula y listado oficial para impresión / exportación en formato PDF institucional.
     */
    public function exportarPdf(Request $request)
    {
        $query = Inscripcion::with(['alumno.persona', 'plantel.subsistema', 'convocatoria'])
            ->orderBy('fecha_inscripcion', 'desc');

        [$user, $rol] = $this->autorizarYScopear($request, $query);
        $plantel = null;

        if (in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'COORD'], true) && $user->clave_plantel_asignada) {
            $plantel = PlantelMedioSuperior::with('subsistema')->find($user->clave_plantel_asignada);
        } elseif ($request->filled('clave_plantel')) {
            $plantel = PlantelMedioSuperior::with('subsistema')->find($request->input('clave_plantel'));
        }

        if ($request->filled('codigo_convocatoria')) {
            $query->where('codigo_convocatoria', $request->input('codigo_convocatoria'));
        }

        $inscripciones = $query->get();

        return view('exports.pre_registros_oficial_pdf', compact('inscripciones', 'plantel', 'user'));
    }
}
