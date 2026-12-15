<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-020 (#6): Catálogo completo de eventos de notificación directa transaccional
 * (cambio de contraseña, pase a siguiente fase, lugar obtenido en evento, inscripción,
 * activación de cuenta, emisión de kárdex/constancia, contingencia/reprogramación,
 * recordatorio de ventana de examen, validación de plantel/director y mensaje directo).
 */
return new class extends Migration
{
    public function up(): void
    {
        $eventos = [
            ['CAMBIO_CONTRASENA',           'Notificación de cambio o restablecimiento de contraseña'],
            ['PASE_SIGUIENTE_FASE',         'Notificación al alumno de pase / clasificación a la siguiente fase'],
            ['LUGAR_OBTENIDO_EVENTO',       'Notificación oficial del lugar obtenido en el evento / ranking'],
            ['CONFIRMACION_INSCRIPCION',    'Confirmación de inscripción oficial al certamen Reto Iguana'],
            ['ACTIVACION_CUENTA',           'Bienvenida y activación de cuenta institucional'],
            ['EMISION_KARDEX_CONSTANCIA',   'Emisión de Kárdex Integral, constancia o reconocimiento oficial'],
            ['CONTINGENCIA_REPROGRAMACION', 'Aviso de contingencia o reprogramación de examen'],
            ['RECORDATORIO_VENTANA_EXAMEN', 'Recordatorio de apertura o cierre de ventana de evaluación'],
            ['VALIDACION_PLANTEL_DIRECTOR', 'Notificación de validación de plantel EMS o relevo de autoridad'],
            ['MENSAJE_DIRECTO_USUARIO',     'Mensaje directo institucional a usuario o plantel'],
        ];

        foreach ($eventos as [$codigo, $descripcion]) {
            DB::statement(
                'INSERT INTO cat_tipos_evento_outbox (codigo, descripcion, activo)
                 VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion), activo = 1',
                [$codigo, $descripcion]
            );
        }

        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_evento_outbox');
        DB::unprepared(<<<'SQL'
            CREATE VIEW vw_cat_tipos_evento_outbox AS
            SELECT codigo, descripcion, activo
            FROM cat_tipos_evento_outbox
            WHERE activo = 1
            ORDER BY codigo ASC
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_evento_outbox');
    }
};
