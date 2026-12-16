<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Pla124RemediacionEstructuralTest extends TestCase
{
    public function test_cuentas_canonicas_itnn_vinculadas_a_plantel_y_segundo_super_admin_activo(): void
    {
        $segundoSa = DB::table('cuentas_acceso')
            ->where('correo_acceso', 'retoiguana@nortenayarit.tecnm.mx')
            ->first();

        $this->assertNotNull($segundoSa, 'Debe existir la cuenta Super Admin retoiguana@nortenayarit.tecnm.mx.');
        $this->assertSame('ITNN000101HNNSAD00', $segundoSa->curp);
        $this->assertSame('SUPER_ADMIN', $segundoSa->codigo_rol);
        $this->assertSame(1, (int) $segundoSa->activo);

        // La CURP externa ya no debe conservar el correo institucional retoiguana@
        $abce = DB::table('cuentas_acceso')->where('curp', 'ABCE281222HTNSML00')->first();
        if ($abce) {
            $this->assertNotSame('retoiguana@nortenayarit.tecnm.mx', strtolower((string) $abce->correo_acceso));
        }

        // Todas las cuentas @nortenayarit.tecnm.mx de liderazgo/departamentos ITNN deben tener plantel activo 18DIT0005W
        $rolesItnnEsperados = [
            'SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'SUB_ADM', 'SUB_PLAN',
            'DPTO_VINC', 'DPTO_ACAD', 'DPTO_PPP', 'DPTO_DEP', 'DPTO_ESC',
            'COMITE_CB', 'DPTO_ING', 'DPTO_FIN', 'DPTO_RH', 'DPTO_MAT',
        ];

        $asignadas = DB::table('usuario_planteles as up')
            ->join('cuentas_acceso as ca', 'ca.curp', '=', 'up.curp')
            ->where('up.clave_plantel', '18DIT0005W')
            ->where('up.activo', 1)
            ->whereIn('ca.codigo_rol', $rolesItnnEsperados)
            ->pluck('ca.codigo_rol')
            ->unique()
            ->values()
            ->all();

        foreach ($rolesItnnEsperados as $rol) {
            $this->assertContains($rol, $asignadas, "Falta asignación de 18DIT0005W para rol ITNN {$rol}.");
        }
    }

    public function test_bloqueo_estricto_entre_pares_y_desbloqueo_por_permiso_explicito(): void
    {
        $sa1 = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $sa2 = User::where('curp', 'ITNN000101HNNSAD00')->first();

        $this->assertNotNull($sa1);
        $this->assertNotNull($sa2);

        $rolesSa1 = DB::table('vw_rbac_usuario_roles')
            ->where('curp', $sa1->curp)
            ->where('activo', 1)
            ->pluck('codigo_rol')
            ->push((string) $sa1->codigo_rol)
            ->unique()
            ->values()
            ->all();

        $nombreOriginalSa2 = (string) DB::table('personas')->where('curp', $sa2->curp)->value('nombre');
        $correoOriginalSa2 = (string) $sa2->correo_acceso;
        $telefonoOriginalSa2 = (string) (DB::table('personas')->where('curp', $sa2->curp)->value('telefono') ?? '');

        $permisosPrevios = DB::table('rol_permisos')
            ->whereIn('codigo_rol', $rolesSa1)
            ->where('codigo_permiso', 'rbac.editar_mismo_nivel')
            ->get()
            ->keyBy('codigo_rol');

        try {
            // 1. Asegurar ausencia del permiso opt-in para comprobar bloqueo estricto entre pares
            DB::table('rol_permisos')
                ->whereIn('codigo_rol', $rolesSa1)
                ->where('codigo_permiso', 'rbac.editar_mismo_nivel')
                ->delete();

            $resBloqueado = $this->actingAs($sa1)->postJson('/dashboard/rbac/usuarios/actualizar', [
                'curp_objetivo'    => $sa2->curp,
                'nombre'           => $nombreOriginalSa2,
                'primer_apellido'  => 'Rectora',
                'segundo_apellido' => 'ITNN',
                'correo_acceso'    => $correoOriginalSa2,
                'clave_plantel'    => '18DIT0005W',
            ]);

            $resBloqueado->assertStatus(403);
            $this->assertFalse((bool) $resBloqueado->json('success'));

            // 2. Otorgar permiso explícito rbac.editar_mismo_nivel y comprobar edición autorizada
            foreach ($rolesSa1 as $codRol) {
                DB::table('rol_permisos')->updateOrInsert(
                    ['codigo_rol' => $codRol, 'codigo_permiso' => 'rbac.editar_mismo_nivel'],
                    ['codigo_ambito_efectivo' => 'GLOBAL', 'activo' => 1]
                );
            }

            $resPermitido = $this->actingAs($sa1)->postJson('/dashboard/rbac/usuarios/actualizar', [
                'curp_objetivo'    => $sa2->curp,
                'nombre'           => $nombreOriginalSa2 . ' Test',
                'primer_apellido'  => 'Rectora',
                'segundo_apellido' => 'ITNN',
                'correo_acceso'    => $correoOriginalSa2,
                'telefono'         => $telefonoOriginalSa2,
                'clave_plantel'    => '18DIT0005W',
            ]);

            $resPermitido->assertStatus(200);
            $this->assertTrue((bool) $resPermitido->json('success'));
        } finally {
            DB::table('personas')->where('curp', $sa2->curp)->update([
                'nombre'   => $nombreOriginalSa2,
                'telefono' => $telefonoOriginalSa2 ?: null,
            ]);
            DB::table('rol_permisos')
                ->whereIn('codigo_rol', $rolesSa1)
                ->where('codigo_permiso', 'rbac.editar_mismo_nivel')
                ->delete();
            foreach ($permisosPrevios as $prev) {
                DB::table('rol_permisos')->insert([
                    'codigo_rol'             => $prev->codigo_rol,
                    'codigo_permiso'         => $prev->codigo_permiso,
                    'codigo_ambito_efectivo' => $prev->codigo_ambito_efectivo ?? 'GLOBAL',
                    'activo'                 => $prev->activo ?? 1,
                ]);
            }
        }
    }

    public function test_director_ems_opera_en_su_plantel_y_se_bloquea_fuera_de_alcance(): void
    {
        $dirEms = User::where('curp', 'DIRE010101HNNEEE01')->first();
        $this->assertNotNull($dirEms);
        $plantelDir = trim((string) $dirEms->clave_plantel_asignada);
        $this->assertNotSame('', $plantelDir);

        // Crear docente aislado temporal en el mismo plantel del DIR_EMS sin mutar fixtures compartidos
        $curpTmpDoc = 'DOCP850101HNNTST99';
        $correoTmpDoc = 'docente.prueba.pla124@nortenayarit.tecnm.mx';
        $itnnSuperAdmin = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $this->assertNotNull($itnnSuperAdmin);

        try {
            DB::table('personas')->updateOrInsert(
                ['curp' => $curpTmpDoc],
                ['nombre' => 'Docente', 'primer_apellido' => 'Prueba', 'segundo_apellido' => 'EMS']
            );
            DB::table('cuentas_acceso')->updateOrInsert(
                ['curp' => $curpTmpDoc],
                ['correo_acceso' => $correoTmpDoc, 'contrasena_hash' => Hash::make('Docente#2027'), 'codigo_rol' => 'DOC_EMS', 'activo' => 1]
            );
            DB::table('usuario_roles')->updateOrInsert(
                ['curp' => $curpTmpDoc, 'codigo_rol' => 'DOC_EMS'],
                ['es_principal' => 1, 'activo' => 1, 'asignado_por_curp' => $dirEms->curp, 'fecha_asignacion' => now()]
            );
            DB::table('usuario_planteles')->updateOrInsert(
                ['curp' => $curpTmpDoc, 'clave_plantel' => $plantelDir],
                ['es_principal' => 1, 'activo' => 1, 'asignado_por_curp' => $dirEms->curp, 'fecha_asignacion' => now()]
            );

            // 1. DIR_EMS SÍ puede editar datos y ejes de su docente del mismo plantel
            $resOk = $this->actingAs($dirEms)->postJson('/dashboard/planteles-ems/docentes/editar', [
                'curp_objetivo'    => $curpTmpDoc,
                'nombre'           => 'Docente Editado',
                'primer_apellido'  => 'Prueba',
                'segundo_apellido' => 'Ramos',
                'correo_acceso'    => $correoTmpDoc,
                'ejes'             => ['MAT'],
            ]);
            $resOk->assertStatus(200)->assertJson(['success' => true]);

            // 2. DIR_EMS NO puede tocar a un usuario de otro plantel o nivel superior (18DIT0005W / SUPER_ADMIN)
            $resBloq = $this->actingAs($dirEms)->postJson('/dashboard/planteles-ems/docentes/estado', [
                'curp_objetivo' => $itnnSuperAdmin->curp,
                'activo'        => false,
            ]);
            $resBloq->assertStatus(403);
        } finally {
            DB::table('usuario_ejes')->where('curp', $curpTmpDoc)->delete();
            DB::table('usuario_planteles')->where('curp', $curpTmpDoc)->delete();
            DB::table('usuario_roles')->where('curp', $curpTmpDoc)->delete();
            DB::table('cuentas_acceso')->where('curp', $curpTmpDoc)->delete();
            DB::table('personas')->where('curp', $curpTmpDoc)->delete();
        }
    }

    public function test_busquedas_asincronas_paginacion_y_gestion_roles_permisos_en_filas(): void
    {
        $sa = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $this->assertNotNull($sa);

        // Buscador asíncrono de planteles (máximo 30, incluye ITNN)
        $resPlanteles = $this->actingAs($sa)->getJson('/dashboard/planteles/buscar?q=18DIT0005W&incluir_itnn=1&limit=30');
        $resPlanteles->assertStatus(200)->assertJson(['success' => true]);
        $listaPlanteles = $resPlanteles->json('planteles');
        $this->assertLessThanOrEqual(30, count($listaPlanteles));
        $this->assertNotEmpty(array_filter($listaPlanteles, static fn ($p) => ($p['clave_plantel'] ?? '') === '18DIT0005W'));

        // Buscador paginado de usuarios RBAC (default 10 por página)
        $resUsuarios = $this->actingAs($sa)->getJson('/dashboard/rbac/usuarios/buscar?page=1&per_page=10');
        $resUsuarios->assertStatus(200)->assertJson(['success' => true]);
        $this->assertLessThanOrEqual(10, count($resUsuarios->json('usuarios') ?? []));

        // Listar permisos en filas
        $resPermisos = $this->actingAs($sa)->getJson('/dashboard/rbac/permisos');
        $resPermisos->assertStatus(200)->assertJson(['success' => true]);
        $this->assertNotEmpty($resPermisos->json('permisos'));
    }

    public function test_convocatoria_activa_se_puede_actualizar_y_reactivos_sanitizan_html_en_respuestas(): void
    {
        $sa = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $this->assertNotNull($sa);

        $conv = DB::table('vw_convocatorias_catalogo')->where('activo', 1)->first();
        $this->assertNotNull($conv);

        try {
            $resConv = $this->actingAs($sa)->postJson('/institucional/convocatorias/actualizar', [
                'codigo_convocatoria'      => $conv->codigo_convocatoria,
                'nombre'                   => $conv->nombre,
                'anio'                     => (int) $conv->anio,
                'periodo'                  => $conv->periodo ?? 'Enero - Junio',
                'lema'                     => $conv->lema ?? 'Lema Oficial',
                'objetivo_general'         => $conv->objetivo_general ?? 'Objetivo Oficial',
                'sede_campus'              => $conv->sede_campus ?? 'ITNN Campus Ruiz',
                'fecha_inicio_inscripcion' => substr((string) $conv->fecha_inicio_inscripcion, 0, 10),
                'fecha_cierre_inscripcion' => substr((string) $conv->fecha_cierre_inscripcion, 0, 10),
                'fecha_evento'             => substr((string) $conv->fecha_evento, 0, 10),
                'permite_registro'         => (bool) $conv->permite_registro,
                'activo'                   => true,
            ]);
            $resConv->assertStatus(200)->assertJson(['success' => true]);
        } catch (\Throwable $e) {
            throw $e;
        }

        // Creación de reactivo con HTML enriquecido seguro + remoción XSS en pregunta y respuestas
        $asig = DB::table('vw_cat_asignaturas')->value('codigo_asignatura') ?? 'MAT_ALG';
        $claveCreada = null;
        try {
            $resRea = $this->actingAs($sa)->postJson('/dashboard/banco-reactivos/crear', [
                'seccion'              => 'stem',
                'codigo_asignatura'    => $asig,
                'codigo_tipo_pregunta' => 'OPC_UNI',
                'nivel_dificultad'     => 2,
                'planteamiento'        => '<p>Calcula <b>$x^2$</b></p><script>alert(1)</script>',
                'activo'               => false,
                'opciones'             => [
                    ['letra_opcion' => 'A', 'texto_opcion' => '<b>$25$</b><img src="x" onerror="alert(1)">', 'es_correcta' => true],
                    ['letra_opcion' => 'B', 'texto_opcion' => '<i>$16$</i><script>xss()</script>', 'es_correcta' => false],
                ],
            ]);
            $resRea->assertStatus(201)->assertJson(['success' => true]);
            $claveCreada = $resRea->json('clave');
            $this->assertNotEmpty($claveCreada);

            $guardado = DB::table('vw_reactivos_stem_catalogo')->where('clave', $claveCreada)->first();
            $this->assertNotNull($guardado);
            $this->assertStringContainsString('<b>$x^2$</b>', (string) $guardado->planteamiento);
            $this->assertStringNotContainsString('<script>', (string) $guardado->planteamiento);

            $opA = DB::table('vw_opciones_respuesta_stem_catalogo')
                ->where('clave_reactivo', $claveCreada)
                ->where('letra_opcion', 'A')
                ->first();
            $this->assertNotNull($opA);
            $this->assertStringContainsString('<b>$25$</b>', (string) $opA->texto_opcion);
            $this->assertStringNotContainsString('onerror', (string) $opA->texto_opcion);
        } finally {
            if ($claveCreada) {
                DB::table('opciones_respuesta')->where('clave_reactivo', $claveCreada)->delete();
                DB::table('reactivos')->where('clave_reactivo', $claveCreada)->delete();
            }
        }
    }

    public function test_relevo_director_itnn_permite_cargar_firma_digital_en_perfil_consolidado(): void
    {
        $sa = User::where('curp', 'ADMI010101HNNSXX01')->first();
        $this->assertNotNull($sa);

        $dirActual = DB::table('historial_directores_itnn')->where('vigente', 'S')->first();
        $perfilActual = DB::table('perfil_institucional_itnn')->where('clave_plantel', '18DIT0005W')->first();
        $fakePng = UploadedFile::fake()->image('firma_dir_test.png', 240, 80);
        $curpPrueba = 'DIRT900101HNNTST01';
        $correoPrueba = 'director.test.pla124@nortenayarit.tecnm.mx';

        try {
            $res = $this->actingAs($sa)->post('/institucional/perfil/director-historico', [
                'curp_director'    => $curpPrueba,
                'nombre'           => 'Director',
                'primer_apellido'  => 'Prueba',
                'segundo_apellido' => 'Firma',
                'cargo_director'   => 'Director de Prueba ITNN',
                'correo_director'  => $correoPrueba,
                'fecha_inicio'     => date('Y-m-d'),
                'oficio'           => 'OF-PLA124-TEST',
                'firma_director'   => $fakePng,
            ], ['Accept' => 'application/json']);

            $res->assertStatus(200)->assertJson(['success' => true]);
            $this->assertDatabaseHas('usuario_firma_autografa', [
                'curp' => $curpPrueba,
            ]);
        } finally {
            $firmas = DB::table('usuario_firma_autografa')->where('curp', $curpPrueba)->get();
            foreach ($firmas as $f) {
                if (!empty($f->ruta_imagen_firma)) {
                    @unlink(public_path(ltrim((string) $f->ruta_imagen_firma, '/')));
                }
            }
            DB::table('usuario_firma_autografa')->where('curp', $curpPrueba)->delete();
            DB::table('cat_autoridades_firmantes')->where('curp_persona', $curpPrueba)->delete();
            DB::table('historial_directores_itnn')->where('curp_director', $curpPrueba)->delete();
            if ($dirActual) {
                DB::table('historial_directores_itnn')
                    ->where('clave_plantel', $dirActual->clave_plantel)
                    ->where('curp_director', $dirActual->curp_director)
                    ->where('fecha_inicio', $dirActual->fecha_inicio)
                    ->update(['vigente' => 'S', 'fecha_fin' => null, 'cve_estatus_cargo' => 'ACTIVO']);
            }
            if ($perfilActual) {
                DB::table('perfil_institucional_itnn')
                    ->where('clave_plantel', '18DIT0005W')
                    ->update(['updated_at' => now()]);
            }
            DB::table('directores')->where('curp', $curpPrueba)->delete();
            DB::table('cuentas_acceso')->where('curp', $curpPrueba)->delete();
            DB::table('personas')->where('curp', $curpPrueba)->delete();
        }
    }
}
