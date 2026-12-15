<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Models\Examen;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class PublicacionResultadosPage extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static UnitEnum | string | null $navigationGroup = 'Comité Evaluador';

    protected static ?string $navigationLabel = 'Publicación de Resultados';

    protected static ?string $title = 'Publicación Oficial de Resultados por Eje Temático';

    protected static ?string $slug = 'publicacion-resultados';

    protected string $view = 'filament.admin.pages.publicacion-resultados-page';

    public ?string $ejeSeleccionado = null;

    public function mount(): void
    {
        $primerEje = DB::table('vw_cat_ejes_conocimiento_activos')->first();
        if ($primerEje) {
            $this->ejeSeleccionado = $primerEje->codigo_eje;
        }
    }

    public function seleccionarEje(string $codigoEje): void
    {
        $this->ejeSeleccionado = $codigoEje;
    }

    /**
     * Obtiene estadísticas agregadas de todos los ejes de conocimiento en una única consulta SQL.
     */
    public function getEstadisticasEjesProperty(): array
    {
        static $statsMemoizados = null;
        if ($statsMemoizados !== null) {
            return $statsMemoizados;
        }

        $ejes = DB::table('vw_cat_ejes_conocimiento_activos')->get();
        $agregadosPorEje = Examen::query()
            ->selectRaw("
                codigo_eje,
                COUNT(*) AS total_examenes,
                SUM(CASE WHEN codigo_estado = 'EVAL' THEN 1 ELSE 0 END) AS total_evaluados,
                SUM(CASE WHEN verificado_comite = 1 THEN 1 ELSE 0 END) AS total_verificados,
                SUM(CASE WHEN resultados_publicados = 1 THEN 1 ELSE 0 END) AS total_publicados,
                AVG(CASE WHEN codigo_estado = 'EVAL' THEN calificacion_obtenida ELSE NULL END) AS promedio_eval,
                MAX(CASE WHEN codigo_estado = 'EVAL' THEN calificacion_obtenida ELSE NULL END) AS maximo_eval,
                MAX(fecha_verificacion) AS ultima_fecha_verificacion
            ")
            ->groupBy('codigo_eje')
            ->get()
            ->keyBy('codigo_eje');

        $stats = [];
        foreach ($ejes as $eje) {
            $agg = $agregadosPorEje->get($eje->codigo_eje);
            $total = (int) ($agg->total_examenes ?? 0);
            $evaluados = (int) ($agg->total_evaluados ?? 0);
            $verificados = (int) ($agg->total_verificados ?? 0);
            $publicados = (int) ($agg->total_publicados ?? 0);
            $promedio = $agg?->promedio_eval;
            $maximo = $agg?->maximo_eval;
            $ultimaFecha = $agg?->ultima_fecha_verificacion;

            $stats[] = [
                'codigo_eje' => $eje->codigo_eje,
                'nombre' => $eje->nombre,
                'descripcion' => $eje->descripcion,
                'total_examenes' => $total,
                'total_evaluados' => $evaluados,
                'total_verificados' => $verificados,
                'total_publicados' => $publicados,
                'promedio' => $promedio !== null ? number_format((float) $promedio, 2) : '0.00',
                'maximo' => $maximo !== null ? number_format((float) $maximo, 2) : '0.00',
                'esta_publicado' => $publicados > 0 && $publicados >= $evaluados && $evaluados > 0,
                'fecha_verificacion' => $ultimaFecha,
            ];
        }

        return $statsMemoizados = $stats;
    }

    /**
     * Obtiene los metadatos del eje actualmente seleccionado.
     */
    public function getEjeActualProperty(): ?array
    {
        if (!$this->ejeSeleccionado) {
            return null;
        }

        foreach ($this->estadisticasEjes as $eje) {
            if ($eje['codigo_eje'] === $this->ejeSeleccionado) {
                return $eje;
            }
        }

        return null;
    }

    /**
     * Obtiene el listado oficial de resultados a través del Procedimiento Almacenado y Vista SQL.
     * Regla estricta: Si no existen resultados verificados y publicados, retorna arreglo vacío.
     */
    public function getParticipantesEjeProperty(): array
    {
        if (!$this->ejeSeleccionado) {
            return [];
        }

        $ejeActual = $this->ejeActual;
        if (!$ejeActual || !$ejeActual['esta_publicado']) {
            return [];
        }

        // Consulta mediante Stored Procedure institucional
        $registros = DB::select('CALL sp_consultar_resultados_oficiales(?)', [$this->ejeSeleccionado]);

        $participantes = [];
        foreach ($registros as $row) {
            $participantes[] = [
                'posicion' => (int) $row->posicion_ranking,
                'folio_participante' => $row->folio_participante ?? 'SIN-FOLIO',
                'folio_examen' => $row->folio_examen,
                'curp' => $row->curp_alumno,
                'nombre' => $row->nombre_alumno ?? 'Aspirante Reto Iguana',
                'plantel' => $row->nombre_plantel ?? 'Plantel EMS',
                'subsistema' => $row->subsistema_siglas ?? 'EMS',
                'calificacion' => number_format((float) $row->calificacion_obtenida, 2),
                'verificado' => (bool) $row->verificado_comite,
                'publicado' => (bool) $row->resultados_publicados,
                'fecha_verificacion' => $row->fecha_verificacion,
            ];
        }

        return $participantes;
    }

    /**
     * Acción colegiada: Publicar oficialmente los resultados del eje temático mediante Stored Procedure.
     */
    public function publicarResultadosEje(string $codigoEje): void
    {
        $evaluadorCurp = auth()->user()?->curp ?? 'ADMI010101HNNSXX01';

        $resultado = DB::select('CALL sp_publicar_resultados_eje(?, ?)', [$codigoEje, $evaluadorCurp]);
        $affected = $resultado[0]->total_publicados ?? 0;

        Notification::make()
            ->title('Resultados Oficiales Publicados con Éxito')
            ->body("Se han verificado colegiadamente y publicado oficialmente {$affected} exámenes del eje [{$codigoEje}]. La información ya está disponible en el ranking oficial.")
            ->success()
            ->send();
    }

    /**
     * Acción colegiada: Ocultar o suspender publicación del eje temático mediante Stored Procedure.
     */
    public function ocultarResultadosEje(string $codigoEje): void
    {
        $evaluadorCurp = auth()->user()?->curp ?? 'ADMI010101HNNSXX01';

        $resultado = DB::select('CALL sp_ocultar_resultados_eje(?, ?)', [$codigoEje, $evaluadorCurp]);
        $affected = $resultado[0]->total_ocultados ?? 0;

        Notification::make()
            ->title('Publicación Suspendida')
            ->body("Los resultados del eje [{$codigoEje}] ({$affected} exámenes) han sido colocados en reserva colegiada; no se mostrará información pública.")
            ->warning()
            ->send();
    }
}
