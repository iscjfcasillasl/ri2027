<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\NotificacionRecuperacionMailable;
use App\Models\User;
use App\Services\ActivacionCuentaService;
use App\Services\PlantillaDisenoService;
use App\Services\RegistroParticipanteService;
use App\Services\SeguridadMfaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PLA-151: Suite integral de validación para los 6 pilares:
 * 1. Logotipo propio para los 7 planteles Demo Sandbox (cero logo ITNN).
 * 2. Modales Wizard nav-tab de alumnos + bloqueo de validación sin correo + folio hexadecimal
 *    (plantel + fecha + últimos 5 caracteres CURP) + generación automática de examen al activar cuenta.
 * 3. Unificación global del diseño nav-tab (.bs-nav-tabs / .bs-tab-active) en Perfil Institucional y módulos.
 * 4. DataGrid de Imagen y Logos (Tab 2) con alta/reemplazo/eliminación SP-Only.
 * 5. Dirección del Plantel (Tab 5): limpieza de UI (cero historial_directores_itnn expuesto),
 *    modal wizard nav-tab de nuevo director, cierre automático del periodo previo, correo permanente ITNN
 *    y envío automático de correo de actualización de contraseña.
 * 6. Editor Visual WYSIWYG de Plantillas Oficiales (5FN sin JSON) fiel en previsualización y exportación PDF.
 */
class Pla151LogosDemoAlumnosHexNavTabPerfilYEditorPlantillasTest extends TestCase
{
    private function superAdmin(): User
    {
        return User::where('codigo_rol', 'SUPER_ADMIN')->firstOrFail();
    }

    public function test_planteles_demo_sandbox_tienen_logotipo_propio_distinto_al_del_itnn(): void
    {
        $rutaLogoDemo = public_path('images/planteles/logo_plantel_demo_sandbox.png');
        $this->assertFileExists($rutaLogoDemo, 'Debe existir el logotipo propio de planteles Demo Sandbox.');
        $this->assertGreaterThan(5000, filesize($rutaLogoDemo));

        $demos = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', 'like', '18DEMO%')
            ->get();

        $this->assertGreaterThanOrEqual(7, $demos->count(), 'Deben existir los 7 planteles Demo Sandbox.');
        foreach ($demos as $pl) {
            $this->assertSame(
                'images/planteles/logo_plantel_demo_sandbox.png',
                (string) $pl->logo_plantel,
                "El plantel demo {$pl->clave_plantel} debe usar su logotipo propio y no el del ITNN."
            );
            $this->assertStringNotContainsString('logo_itnn', strtolower((string) $pl->logo_plantel));
        }
    }

    public function test_folio_hexadecimal_compuesto_por_plantel_fecha_y_ultimos_5_curp(): void
    {
        $service = app(RegistroParticipanteService::class);
        $curp = 'ALUM080510HNTABC01';
        $folio = $service->generarFolioInscripcionHex('18DCT0100F', $curp, '20261120');

        $this->assertMatchesRegularExpression('/^[0-9A-F]{23}$/', $folio, 'El folio debe ser hexadecimal mayúsculo de 23 caracteres (<= VARCHAR(25)).');
        $this->assertSame($folio, $service->generarFolioInscripcionHex('18DCT0100F', $curp, '20261120'), 'Debe ser determinístico.');
        $this->assertNotSame($folio, $service->generarFolioInscripcionHex('18EMS0011C', $curp, '20261120'), 'Debe cambiar al variar el plantel.');
        $this->assertNotSame($folio, $service->generarFolioInscripcionHex('18DCT0100F', $curp, '20261121'), 'Debe cambiar al variar la fecha.');
        $this->assertNotSame($folio, $service->generarFolioInscripcionHex('18DCT0100F', 'ALUM080510HNTXYZ99', '20261120'), 'Debe cambiar al variar los últimos 5 caracteres de la CURP.');

        // El segmento intermedio de 7 hex decodifica directamente a la fecha YYYYMMDD
        $fechaDecodificada = (string) hexdec(substr($folio, 8, 7));
        $this->assertSame('20261120', $fechaDecodificada);
    }

    public function test_modales_alumno_en_nav_tab_y_bloqueo_de_validacion_sin_correo(): void
    {
        $admin = $this->superAdmin();
        $blade = file_get_contents(resource_path('views/dashboard/modulos/seccion_alumnos.blade.php'));
        $this->assertNotFalse($blade);

        // Ambos modales (Editar y Registrar) en formato nav-tab con 3 pestañas
        $this->assertStringContainsString('data-edit-alum-tab="datos"', $blade);
        $this->assertStringContainsString('data-edit-alum-tab="domicilio"', $blade);
        $this->assertStringContainsString('data-edit-alum-tab="matricula"', $blade);
        $this->assertStringContainsString('data-reg-alum-tab="datos"', $blade);
        $this->assertStringContainsString('data-reg-alum-tab="domicilio"', $blade);
        $this->assertStringContainsString('data-reg-alum-tab="matricula"', $blade);

        // Bloqueo backend al intentar validar/confirmar un alumno sin correo electrónico válido
        $letrasRand = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ'), 0, 3);
        $curpSinCorreo = 'P151080510HNT' . $letrasRand . '01';
        $folioSinCorreo = 'FF' . strtoupper(bin2hex(random_bytes(9)));
        $plantel = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', 'not like', '18DEMO%')
            ->first();
        $this->assertNotNull($plantel);

        DB::table('personas')->insert([
            'curp'               => $curpSinCorreo,
            'nombre'             => 'SINCORREO',
            'primer_apellido'    => 'PRUEBA',
            'segundo_apellido'   => 'PLA151',
            'correo_electronico' => null,
            'fecha_registro'     => now(),
        ]);
        DB::table('alumnos')->insert([
            'curp'               => $curpSinCorreo,
            'numero_control_ems' => 'NC151' . random_int(100, 999),
            'semestre'           => 6,
        ]);
        $convActiva = (string) (DB::table('vw_convocatorias_activas')->orderByDesc('anio')->value('codigo_convocatoria') ?? 'CONV2027');
        DB::table('inscripciones')->insert([
            'folio_inscripcion'         => $folioSinCorreo,
            'curp_alumno'               => $curpSinCorreo,
            'clave_plantel'             => $plantel->clave_plantel,
            'codigo_convocatoria'       => $convActiva,
            'codigo_estado'             => 'REG',
            'fecha_inscripcion'         => now(),
            'folio_participante_evento' => 'RI27-' . strtoupper(Str::random(4)),
        ]);

        try {
            $res = $this->actingAs($admin, 'web')
                ->postJson('/institucional/alumnos/validar', [
                    'folio_inscripcion' => $folioSinCorreo,
                    'nuevo_estado'      => 'CONF',
                ]);

            $res->assertStatus(422)
                ->assertJsonPath('success', false)
                ->assertJsonPath('requiere_correo', true);
        } finally {
            DB::table('inscripciones')->where('folio_inscripcion', $folioSinCorreo)->delete();
            DB::table('alumnos')->where('curp', $curpSinCorreo)->delete();
            DB::table('personas')->where('curp', $curpSinCorreo)->delete();
        }
    }

    public function test_activacion_cuenta_alumno_genera_examen_respetando_exclusion_y_subsistema(): void
    {
        $reactivoAprobado = DB::table('reactivos')
            ->where('codigo_estado', 'APRO')
            ->where('clave_reactivo', 'not like', 'READEM%')
            ->where('clave_reactivo', 'not like', 'REASBX%')
            ->first();

        if (! $reactivoAprobado) {
            $this->markTestSkipped('Sin reactivo aprobado real para probar ensamble automático.');
        }

        $codigoEje = DB::table('vw_cat_asignaturas')
            ->where('codigo_asignatura', $reactivoAprobado->codigo_asignatura)
            ->value('codigo_eje');
        $plantelAlumno = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', '!=', $reactivoAprobado->clave_plantel_autor)
            ->where('clave_plantel', 'not like', '18DEMO%')
            ->where('codigo_subsistema', $reactivoAprobado->codigo_subsistema_autor)
            ->first()
            ?? DB::table('vw_planteles_detalle_completo')
                ->where('clave_plantel', '!=', $reactivoAprobado->clave_plantel_autor)
                ->where('clave_plantel', 'not like', '18DEMO%')
                ->first();

        if (! $codigoEje || ! $plantelAlumno) {
            $this->markTestSkipped('No hay combinación plantel/eje disponible para prueba.');
        }

        // Asegurar reactivo aprobado del subsistema del plantel alumno y distinto plantel autor
        $tieneBanco = DB::table('reactivos')
            ->where('codigo_estado', 'APRO')
            ->where('codigo_asignatura', $reactivoAprobado->codigo_asignatura)
            ->where('clave_plantel_autor', '!=', $plantelAlumno->clave_plantel)
            ->whereIn('codigo_subsistema_autor', [$plantelAlumno->codigo_subsistema, 'TRANS'])
            ->exists();
        if (! $tieneBanco) {
            $this->markTestSkipped('Banco insuficiente para el subsistema del plantel seleccionado.');
        }

        $letrasActv = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ'), 0, 3);
        $curpAlum = 'ACTV080510HNT' . $letrasActv . '01';
        $correoAlum = 'actv.' . strtolower(Str::random(6)) . '@plantel.edu.mx';
        $folioIns = app(RegistroParticipanteService::class)->generarFolioInscripcionHex((string) $plantelAlumno->clave_plantel, $curpAlum);
        $convActiva = (string) (DB::table('vw_convocatorias_activas')->orderByDesc('anio')->value('codigo_convocatoria') ?? 'CONV2027');

        DB::table('personas')->insert([
            'curp'               => $curpAlum,
            'nombre'             => 'ACTIVACION',
            'primer_apellido'    => 'EXAMEN',
            'correo_electronico' => $correoAlum,
            'fecha_registro'     => now(),
        ]);
        DB::table('alumnos')->insert([
            'curp'               => $curpAlum,
            'numero_control_ems' => 'AC' . random_int(10000, 99999),
            'semestre'           => 6,
        ]);
        DB::table('inscripciones')->insert([
            'folio_inscripcion'         => $folioIns,
            'curp_alumno'               => $curpAlum,
            'clave_plantel'             => $plantelAlumno->clave_plantel,
            'codigo_convocatoria'       => $convActiva,
            'codigo_estado'             => 'CONF',
            'fecha_inscripcion'         => now(),
            'folio_participante_evento' => 'RI27-' . strtoupper(Str::random(4)),
        ]);
        DB::table('inscripciones_ejes')->insert([
            'folio_inscripcion' => $folioIns,
            'codigo_eje'        => $codigoEje,
        ]);

        $usuario = User::create([
            'curp'              => $curpAlum,
            'correo_acceso'     => $correoAlum,
            'contrasena_hash'   => bcrypt('Temp1234!'),
            'codigo_rol'        => 'ALUM',
            'activo'            => true,
            'cuenta_confirmada' => false,
            'token_activacion'  => Str::random(40),
            'fecha_expiracion_token' => now()->addDays(2),
        ]);

        $mfaSvc = app(SeguridadMfaService::class);
        $secreto = $mfaSvc->generarSecreto();
        $codigoTotp = $mfaSvc->calcularCodigoTotp($secreto);

        try {
            $res = app(ActivacionCuentaService::class)->completarActivacionConMfa(
                $usuario,
                'Act1v@2027!',
                $codigoTotp,
                $secreto
            );

            $this->assertTrue($res['exito']);
            $this->assertNotEmpty($res['examenes_generados'], 'Al confirmar activación de cuenta de alumno debe generarse su examen automáticamente.');
            $folioEx = $res['examenes_generados'][0]['folio_examen'];

            $violaciones = DB::table('examenes_reactivos')
                ->join('reactivos', 'examenes_reactivos.clave_reactivo', '=', 'reactivos.clave_reactivo')
                ->where('examenes_reactivos.folio_examen', $folioEx)
                ->where('reactivos.clave_plantel_autor', $plantelAlumno->clave_plantel)
                ->count();
            $this->assertSame(0, $violaciones, 'El examen generado al activar cuenta debe cumplir Exclusión por Plantel.');
        } finally {
            $foliosEx = DB::table('examenes_hechos')->where('folio_inscripcion', $folioIns)->pluck('folio_examen')->all();
            if ($foliosEx !== []) {
                DB::table('examenes_reactivos')->whereIn('folio_examen', $foliosEx)->delete();
                DB::table('examenes_hechos')->whereIn('folio_examen', $foliosEx)->delete();
            }
            try { DB::table('alumno_elegibilidad_eje')->where('curp', $curpAlum)->delete(); } catch (\Throwable) {}
            try { DB::table('alumno_sede_registro')->where('curp', $curpAlum)->delete(); } catch (\Throwable) {}
            try { DB::table('historial_alumnos_plantel')->where('curp_alumno', $curpAlum)->delete(); } catch (\Throwable) {}
            DB::table('inscripciones_ejes')->where('folio_inscripcion', $folioIns)->delete();
            DB::table('inscripciones')->where('folio_inscripcion', $folioIns)->delete();
            User::where('curp', $curpAlum)->delete();
            DB::table('alumnos')->where('curp', $curpAlum)->delete();
            DB::table('personas')->where('curp', $curpAlum)->delete();
        }
    }

    public function test_unificacion_nav_tab_perfil_institucional_medios_datagrid_y_limpieza_directores(): void
    {
        $admin = $this->superAdmin();
        $res = $this->actingAs($admin, 'web')->get('/institucional/perfil');
        $res->assertOk();
        $html = (string) $res->getContent();

        // Nav-tab unificado en Perfil Institucional
        $this->assertStringContainsString('bs-nav-tabs', $html);
        $this->assertStringContainsString('bs-tab-active', $html);

        // Regla #15: prohibido exponer nombre de tabla historial_directores_itnn en UI
        $this->assertStringNotContainsString('historial_directores_itnn', $html);

        // Tab 2 DataGrid de imágenes institucionales + Tab 5 DataGrid de directores + modal wizard nav-tab
        $this->assertStringContainsString('gridMediosInstitucionales', $html);
        $this->assertStringContainsString('modalMedioInstitucional', $html);
        $this->assertStringContainsString('gridDirectoresItnn', $html);
        $this->assertStringContainsString('modalNuevoDirectorItnn', $html);
        $this->assertStringContainsString('data-nuevo-dir-tab="personales"', $html);
        $this->assertStringContainsString('data-nuevo-dir-tab="firma"', $html);

        // CRUD de Imagen Institucional en DataGrid (alta -> edición -> eliminación lógica)
        $archivoFake = UploadedFile::fake()->image('banner_pla151.png', 200, 80);
        $resGuardar = $this->actingAs($admin, 'web')->post('/institucional/perfil-institucional/medios/guardar', [
            'cve_tipo_medio'    => 'OTRO',
            'texto_alternativo' => 'Recurso Prueba PLA-151',
            'es_principal'      => 0,
            'archivo_medio'     => $archivoFake,
        ]);
        $resGuardar->assertOk()->assertJsonPath('success', true);
        $idMedio = (string) $resGuardar->json('id_medio');
        $this->assertNotSame('', $idMedio);

        $resEliminar = $this->actingAs($admin, 'web')->postJson('/institucional/perfil-institucional/medios/eliminar', [
            'id_medio' => $idMedio,
        ]);
        $resEliminar->assertOk()->assertJsonPath('success', true);
    }

    public function test_nuevo_director_cierra_periodo_previo_mantiene_correo_permanente_y_envia_reset_password(): void
    {
        Mail::fake();
        $admin = $this->superAdmin();

        $directorPrevio = DB::table('vw_historial_directores_itnn')
            ->where('clave_plantel', '18DIT0005W')
            ->where('vigente', 'S')
            ->first();

        $letrasDir = substr(str_shuffle('ABCDEFGHJKLMNPQRSTUVWXYZ'), 0, 3);
        $curpNuevo = 'DIRP800101HNT' . $letrasDir . '01';
        $firmaFake = UploadedFile::fake()->image('firma_dir_pla151.png', 200, 80);
        $fotoFake = UploadedFile::fake()->image('foto_dir_pla151.png', 160, 160);

        try {
            $res = $this->actingAs($admin, 'web')->post('/institucional/perfil/director-historico', [
                'curp_director'    => $curpNuevo,
                'nombre'           => 'NUEVA',
                'primer_apellido'  => 'DIRECTORA',
                'segundo_apellido' => 'ITNN',
                'cargo_director'   => 'Directora del Instituto Tecnológico del Norte de Nayarit',
                'correo_director'  => 'intento.cambiar@otro.com',
                'fecha_inicio'     => date('Y-m-d'),
                'oficio'           => 'OF-PLA151-TEST',
                'firma_director'   => $firmaFake,
                'foto_director'    => $fotoFake,
            ]);

            $res->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('correo_director_permanente', 'direccion@nortenayarit.tecnm.mx')
                ->assertJsonPath('correo_actualizacion_enviado', true);

            // Verificar que el periodo previo cerró automáticamente y solo queda 1 vigente
            $vigentes = DB::table('vw_historial_directores_itnn')
                ->where('clave_plantel', '18DIT0005W')
                ->where('vigente', 'S')
                ->get();
            $this->assertCount(1, $vigentes);
            $this->assertSame($curpNuevo, $vigentes[0]->curp_director);
            $this->assertSame('direccion@nortenayarit.tecnm.mx', $vigentes[0]->correo_institucional);
            $this->assertNotEmpty($vigentes[0]->ruta_fotografia_director);

            // Verificar que se envió/encoló el correo de actualización de contraseña al correo permanente del Director ITNN
            Mail::assertQueued(NotificacionRecuperacionMailable::class, function (NotificacionRecuperacionMailable $mail): bool {
                return $mail->hasTo('direccion@nortenayarit.tecnm.mx');
            });
        } finally {
            // Restaurar director previo como vigente para dejar la BD limpia
            DB::table('usuario_firma_autografa')->where('curp', $curpNuevo)->delete();
            DB::table('historial_directores_itnn')->where('curp_director', $curpNuevo)->delete();
            DB::table('directores')->where('curp', $curpNuevo)->delete();
            DB::table('personas')->where('curp', $curpNuevo)->delete();
            if ($directorPrevio) {
                DB::table('historial_directores_itnn')
                    ->where('clave_plantel', '18DIT0005W')
                    ->where('curp_director', $directorPrevio->curp_director)
                    ->where('fecha_inicio', $directorPrevio->fecha_inicio)
                    ->update(['vigente' => 'S', 'fecha_fin' => null, 'cve_estatus_cargo' => 'ACTIVO']);
            }
        }
    }

    public function test_editor_wysiwyg_plantillas_persiste_bloques_5fn_y_exporta_pdf_fiel(): void
    {
        $admin = $this->superAdmin();
        $codigo = 'PLANTILLA-WYSIWYG-151';
        $convActiva = (string) (DB::table('vw_convocatorias_activas')->orderByDesc('anio')->value('codigo_convocatoria') ?? 'CONV2027');

        $bloquesCustom = app(PlantillaDisenoService::class)->bloquesPredeterminados();
        // Personalizar acomodo: mover TITULO_DOCUMENTO al puesto 2, alinear a la izquierda y ocultar PLANTEL_ADSCRIPCION
        foreach ($bloquesCustom as &$b) {
            if ($b['codigo_bloque'] === 'TITULO_DOCUMENTO') {
                $b['orden'] = 2;
                $b['codigo_alineacion'] = 'LEFT';
                $b['etiqueta_personalizada'] = 'DIPLOMA PERSONALIZADO PLA-151';
            } elseif ($b['codigo_bloque'] === 'INSTITUCION_SEDE') {
                $b['orden'] = 4;
            } elseif ($b['codigo_bloque'] === 'PLANTEL_ADSCRIPCION') {
                $b['visible'] = 0;
            }
        }
        unset($b);

        try {
            $resSave = $this->actingAs($admin, 'web')->postJson('/institucional/plantillas/guardar', [
                'codigo_plantilla'         => $codigo,
                'nombre_plantilla'         => 'Diploma WYSIWYG Prueba PLA-151',
                'codigo_tipo_documento'    => 'CONSTANCIA_PARTICIPANTE',
                'codigo_convocatoria'      => $convActiva,
                'orientacion'              => 'HORIZONTAL',
                'color_texto_principal'    => '#1b396a',
                'color_texto_acento'       => '#0f766e',
                'texto_introductorio'      => 'OTORGA EL PRESENTE RECONOCIMIENTO PERSONALIZADO',
                'texto_motivo'             => 'Por su destacada participación en la edición de prueba WYSIWYG.',
                'texto_legal_acreditacion' => 'Validación oficial mediante sello criptográfico.',
                'activo'                   => 0,
                'bloques_diseno'           => json_encode($bloquesCustom),
            ]);

            $resSave->assertOk()->assertJsonPath('success', true);

            // Verificar persistencia 5FN en vista vw_plantilla_bloques_diseno (cero JSON en BD)
            $bloqueTitulo = DB::table('vw_plantilla_bloques_diseno')
                ->where('codigo_plantilla', $codigo)
                ->where('codigo_bloque', 'TITULO_DOCUMENTO')
                ->first();
            $this->assertNotNull($bloqueTitulo);
            $this->assertSame(2, (int) $bloqueTitulo->orden);
            $this->assertSame('LEFT', (string) $bloqueTitulo->codigo_alineacion);
            $this->assertSame('DIPLOMA PERSONALIZADO PLA-151', (string) $bloqueTitulo->etiqueta_personalizada);

            // Verificar previsualización fiel
            $resPrev = $this->actingAs($admin, 'web')->getJson("/institucional/plantillas/{$codigo}/previsualizar");
            $resPrev->assertOk()->assertJsonPath('success', true);
            $htmlPrev = (string) $resPrev->json('html');
            $this->assertStringContainsString('DIPLOMA PERSONALIZADO PLA-151', $htmlPrev);
            $this->assertStringNotContainsString('CBTIS NO. 100', $htmlPrev, 'El bloque PLANTEL_ADSCRIPCION oculto no debe aparecer.');

            // Verificar exportación PDF fiel
            $resPdf = $this->actingAs($admin, 'web')->get("/institucional/plantillas/{$codigo}/pdf");
            $resPdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $resPdf->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', (string) $resPdf->getContent());
        } finally {
            DB::table('plantilla_bloques_diseno')->where('codigo_plantilla', $codigo)->delete();
            DB::table('plantillas_reconocimientos')->where('codigo_plantilla', $codigo)->delete();
        }
    }
}
