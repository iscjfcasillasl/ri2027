<?php

declare(strict_types=1);

namespace App\Domains\Publicaciones\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * SPEC-020 (#6): Servicio unificado de Notificaciones Directas Transaccionales (CQRS SP-Only).
 *
 * Cubre todas las notificaciones directas al alumno, docente, coordinador o plantel vía
 * `CALL sp_outbox_encolar(...)` y consulta de catálogo vía `vw_cat_tipos_evento_outbox`.
 */
final class NotificacionDirectaEventoService
{
    /**
     * Definición canónica de las 10 notificaciones directas del certamen Reto Iguana ITNN.
     *
     * @return array<string, array{
     *     codigo: string,
     *     titulo: string,
     *     destinatario_defecto: string,
     *     asunto_plantilla: string,
     *     cuerpo_plantilla: string,
     *     variables: list<string>
     * }>
     */
    public function catalogoPlantillasDirectas(): array
    {
        return [
            'CAMBIO_CONTRASENA' => [
                'codigo'               => 'CAMBIO_CONTRASENA',
                'titulo'               => 'Cambio o restablecimiento de contraseña',
                'destinatario_defecto' => 'Usuario / Alumno',
                'asunto_plantilla'     => 'Aviso de seguridad: actualización de contraseña — Reto Iguana ITNN',
                'cuerpo_plantilla'     => 'Hola {{nombre}}, confirmamos que se realizó un cambio de contraseña en tu cuenta de Reto Iguana ITNN el {{fecha}}. Si no reconoces esta operación, contacta de inmediato a soporte institucional.',
                'variables'            => ['nombre', 'fecha'],
            ],
            'PASE_SIGUIENTE_FASE' => [
                'codigo'               => 'PASE_SIGUIENTE_FASE',
                'titulo'               => 'Pase a la siguiente fase del certamen',
                'destinatario_defecto' => 'Alumno Participante',
                'asunto_plantilla'     => '¡Felicidades {{nombre}}! Avanzaste a {{fase}} — Reto Iguana ITNN',
                'cuerpo_plantilla'     => 'Estimado(a) {{nombre}} ({{plantel}}), nos complace informarte que has clasificado a la fase {{fase}} del certamen Reto Iguana ITNN con folio {{folio}}. Consulta las fechas y sede en tu tablero.',
                'variables'            => ['nombre', 'plantel', 'fase', 'folio'],
            ],
            'LUGAR_OBTENIDO_EVENTO' => [
                'codigo'               => 'LUGAR_OBTENIDO_EVENTO',
                'titulo'               => 'Lugar obtenido en el evento / ranking oficial',
                'destinatario_defecto' => 'Alumno / Plantel',
                'asunto_plantilla'     => 'Resultado oficial: {{lugar}}° lugar en {{eje}} — Reto Iguana ITNN',
                'cuerpo_plantilla'     => '¡Enhorabuena {{nombre}}! Has obtenido el {{lugar}}° lugar en {{eje}} representando a {{plantel}} (folio {{folio}}). Ya puedes descargar tu reconocimiento y Kárdex Integral desde tu portal.',
                'variables'            => ['nombre', 'lugar', 'eje', 'plantel', 'folio'],
            ],
            'CONFIRMACION_INSCRIPCION' => [
                'codigo'               => 'CONFIRMACION_INSCRIPCION',
                'titulo'               => 'Confirmación de inscripción al certamen',
                'destinatario_defecto' => 'Alumno Participante',
                'asunto_plantilla'     => 'Inscripción confirmada ({{folio}}) — Reto Iguana ITNN',
                'cuerpo_plantilla'     => 'Hola {{nombre}}, tu inscripción al certamen {{convocatoria}} por el plantel {{plantel}} quedó registrada con folio oficial {{folio}}.',
                'variables'            => ['nombre', 'convocatoria', 'plantel', 'folio'],
            ],
            'ACTIVACION_CUENTA' => [
                'codigo'               => 'ACTIVACION_CUENTA',
                'titulo'               => 'Bienvenida y activación de cuenta',
                'destinatario_defecto' => 'Usuario Nuevo',
                'asunto_plantilla'     => 'Bienvenido(a) a la Plataforma Reto Iguana ITNN',
                'cuerpo_plantilla'     => 'Hola {{nombre}}, tu cuenta institucional con perfil {{rol}} ha sido activada correctamente. Ingresa con tu correo registrado para completar tu perfil.',
                'variables'            => ['nombre', 'rol'],
            ],
            'EMISION_KARDEX_CONSTANCIA' => [
                'codigo'               => 'EMISION_KARDEX_CONSTANCIA',
                'titulo'               => 'Emisión de Kárdex Integral o Reconocimiento',
                'destinatario_defecto' => 'Alumno / Docente',
                'asunto_plantilla'     => 'Tu {{documento}} oficial ya está disponible — Reto Iguana ITNN',
                'cuerpo_plantilla'     => 'Hola {{nombre}}, se ha emitido tu {{documento}} oficial con folio {{folio}} y código de verificación QR {{codigo_qr}}. Descárgalo desde tu tablero de Reto Iguana.',
                'variables'            => ['nombre', 'documento', 'folio', 'codigo_qr'],
            ],
            'CONTINGENCIA_REPROGRAMACION' => [
                'codigo'               => 'CONTINGENCIA_REPROGRAMACION',
                'titulo'               => 'Contingencia o reprogramación de examen',
                'destinatario_defecto' => 'Alumno / Plantel EMS',
                'asunto_plantilla'     => 'Aviso importante: reprogramación de evaluación — {{plantel}}',
                'cuerpo_plantilla'     => 'Estimado(a) {{nombre}}, te informamos que tu evaluación de {{eje}} fue reprogramada para el {{nueva_fecha}} por motivo: {{motivo}}.',
                'variables'            => ['nombre', 'plantel', 'eje', 'nueva_fecha', 'motivo'],
            ],
            'RECORDATORIO_VENTANA_EXAMEN' => [
                'codigo'               => 'RECORDATORIO_VENTANA_EXAMEN',
                'titulo'               => 'Recordatorio de ventana de evaluación',
                'destinatario_defecto' => 'Alumno / Coordinador EMS',
                'asunto_plantilla'     => 'Recordatorio: tu ventana de evaluación inicia el {{fecha_inicio}}',
                'cuerpo_plantilla'     => 'Hola {{nombre}}, recuerda que tu ventana de examen para {{eje}} estará abierta del {{fecha_inicio}} al {{fecha_fin}}. Ingresa con anticipación desde tu tablero.',
                'variables'            => ['nombre', 'eje', 'fecha_inicio', 'fecha_fin'],
            ],
            'VALIDACION_PLANTEL_DIRECTOR' => [
                'codigo'               => 'VALIDACION_PLANTEL_DIRECTOR',
                'titulo'               => 'Validación de plantel EMS o relevo directivo',
                'destinatario_defecto' => 'Director / Coordinador Plantel',
                'asunto_plantilla'     => 'Actualización oficial del plantel {{plantel}} — Reto Iguana ITNN',
                'cuerpo_plantilla'     => 'Estimado(a) {{nombre}}, el plantel {{plantel}} ({{clave_plantel}}) ha actualizado su estatus a {{estatus}}. Ya puedes operar en la convocatoria vigente.',
                'variables'            => ['nombre', 'plantel', 'clave_plantel', 'estatus'],
            ],
            'MENSAJE_DIRECTO_USUARIO' => [
                'codigo'               => 'MENSAJE_DIRECTO_USUARIO',
                'titulo'               => 'Mensaje directo institucional a usuario o plantel',
                'destinatario_defecto' => 'Usuario o Plantel',
                'asunto_plantilla'     => 'Mensaje oficial de Reto Iguana ITNN para {{nombre}}',
                'cuerpo_plantilla'     => 'Estimado(a) {{nombre}}, {{mensaje}}',
                'variables'            => ['nombre', 'mensaje'],
            ],
        ];
    }

    /**
     * Lista el catálogo activo desde `vw_cat_tipos_evento_outbox` enriquecido con las plantillas directas.
     *
     * @return list<array<string, mixed>>
     */
    public function listarEventosDisponibles(): array
    {
        $bd = DB::table('vw_cat_tipos_evento_outbox')->get()->keyBy('codigo');
        $plantillas = $this->catalogoPlantillasDirectas();
        $resultado = [];

        foreach ($plantillas as $codigo => $tpl) {
            if (! $bd->has($codigo)) {
                continue;
            }
            $row = $bd->get($codigo);
            $resultado[] = [
                'codigo'               => $codigo,
                'descripcion'          => (string) ($row->descripcion ?? $tpl['titulo']),
                'titulo'               => $tpl['titulo'],
                'destinatario_defecto' => $tpl['destinatario_defecto'],
                'asunto_plantilla'     => $tpl['asunto_plantilla'],
                'cuerpo_plantilla'     => $tpl['cuerpo_plantilla'],
                'variables'            => $tpl['variables'],
            ];
        }

        return $resultado;
    }

    /**
     * Encola una notificación directa transaccional vía `CALL sp_outbox_encolar(...)`.
     *
     * @param array<string, string|int|float|null> $variables
     * @return array<string, mixed>
     */
    public function encolarNotificacionDirecta(
        string $codigoEvento,
        string $correoDestino,
        array $variables = [],
        ?string $referenciaId = null,
        ?string $asuntoPersonalizado = null,
        ?string $cuerpoPersonalizado = null,
        ?string $curpActor = null,
    ): array {
        $codigo = strtoupper(trim($codigoEvento));
        $plantillas = $this->catalogoPlantillasDirectas();
        if (! isset($plantillas[$codigo])) {
            throw new \InvalidArgumentException("Tipo de notificación directa no reconocido: {$codigo}");
        }

        $email = trim($correoDestino);
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('El correo electrónico del destinatario no es válido.');
        }

        $tpl = $plantillas[$codigo];
        $asunto = $this->hidratarPlantilla($asuntoPersonalizado !== null && trim($asuntoPersonalizado) !== '' ? $asuntoPersonalizado : $tpl['asunto_plantilla'], $variables);
        $cuerpo = $this->hidratarPlantilla($cuerpoPersonalizado !== null && trim($cuerpoPersonalizado) !== '' ? $cuerpoPersonalizado : $tpl['cuerpo_plantilla'], $variables);

        $idOutbox = (string) Str::ulid();
        $ref = ($referenciaId !== null && strlen(trim($referenciaId)) === 26) ? trim($referenciaId) : (string) Str::ulid();

        $payload = [
            'canal'        => 'CORREO_ELECTRONICO',
            'modo'         => 'NOTIFICACION_DIRECTA',
            'evento'       => $codigo,
            'titulo'       => $tpl['titulo'],
            'cuerpo_texto' => $cuerpo,
            'variables'    => $variables,
            'curp_actor'   => $curpActor,
            'generado_en'  => now()->toIso8601String(),
        ];

        $encolado = DB::selectOne('CALL sp_outbox_encolar(?, ?, ?, ?, ?, ?)', [
            $idOutbox,
            $codigo,
            $ref,
            $email,
            mb_substr($asunto, 0, 220),
            (string) json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        return $encolado ? (array) $encolado : [
            'id'                 => $idOutbox,
            'evento_tipo_cod'    => $codigo,
            'destinatario_email' => $email,
            'asunto'             => $asunto,
            'estado_envio_cod'   => 'PENDIENTE',
        ];
    }

    public function notificarCambioContrasena(string $correo, string $nombre, ?string $curpActor = null): array
    {
        return $this->encolarNotificacionDirecta('CAMBIO_CONTRASENA', $correo, [
            'nombre' => $nombre,
            'fecha'  => now()->format('d/m/Y H:i'),
        ], null, null, null, $curpActor);
    }

    public function notificarPaseSiguienteFase(string $correo, string $nombre, string $plantel, string $fase, string $folio, ?string $curpActor = null): array
    {
        return $this->encolarNotificacionDirecta('PASE_SIGUIENTE_FASE', $correo, [
            'nombre'  => $nombre,
            'plantel' => $plantel,
            'fase'    => $fase,
            'folio'   => $folio,
        ], null, null, null, $curpActor);
    }

    public function notificarLugarObtenido(string $correo, string $nombre, int $lugar, string $eje, string $plantel, string $folio, ?string $curpActor = null): array
    {
        return $this->encolarNotificacionDirecta('LUGAR_OBTENIDO_EVENTO', $correo, [
            'nombre'  => $nombre,
            'lugar'   => (string) $lugar,
            'eje'     => $eje,
            'plantel' => $plantel,
            'folio'   => $folio,
        ], null, null, null, $curpActor);
    }

    public function notificarConfirmacionInscripcion(string $correo, string $nombre, string $convocatoria, string $plantel, string $folio, ?string $curpActor = null): array
    {
        return $this->encolarNotificacionDirecta('CONFIRMACION_INSCRIPCION', $correo, [
            'nombre'       => $nombre,
            'convocatoria' => $convocatoria,
            'plantel'      => $plantel,
            'folio'        => $folio,
        ], null, null, null, $curpActor);
    }

    public function notificarEmisionDocumento(string $correo, string $nombre, string $documento, string $folio, string $codigoQr, ?string $curpActor = null): array
    {
        return $this->encolarNotificacionDirecta('EMISION_KARDEX_CONSTANCIA', $correo, [
            'nombre'    => $nombre,
            'documento' => $documento,
            'folio'     => $folio,
            'codigo_qr' => $codigoQr,
        ], null, null, null, $curpActor);
    }

    public function notificarContingenciaReprogramacion(string $correo, string $nombre, string $plantel, string $eje, string $nuevaFecha, string $motivo, ?string $curpActor = null): array
    {
        return $this->encolarNotificacionDirecta('CONTINGENCIA_REPROGRAMACION', $correo, [
            'nombre'      => $nombre,
            'plantel'     => $plantel,
            'eje'         => $eje,
            'nueva_fecha' => $nuevaFecha,
            'motivo'      => $motivo,
        ], null, null, null, $curpActor);
    }

    /**
     * @param array<string, string|int|float|null> $variables
     */
    private function hidratarPlantilla(string $texto, array $variables): string
    {
        $reemplazos = [];
        foreach ($variables as $clave => $valor) {
            $reemplazos['{{' . trim((string) $clave) . '}}'] = trim((string) ($valor ?? ''));
        }

        return strtr($texto, $reemplazos);
    }
}
