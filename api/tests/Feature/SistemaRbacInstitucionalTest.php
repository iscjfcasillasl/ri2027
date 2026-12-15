<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Rbac\RbacAutorizacionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SistemaRbacInstitucionalTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * 1. Valida la arquitectura RBAC de 3 niveles: 9 roles oficiales, permisos granulares y 6 ámbitos de acceso.
     */
    public function test_arquitectura_rbac_tres_niveles_roles_permisos_y_ambitos_existe_en_5nf(): void
    {
        $rolesOficiales = [
            'SUPER_ADMIN',
            'DIR_ITNN',
            'DIR_EMS',
            'DOC_EVAL',
            'ALUM',
            'DPTO_VINC',
            'DPTO_PLAN',
            'DPTO_ACAD',
            'SUB_ACAD',
        ];

        $rolesEnBd = DB::table('vw_rbac_roles')->pluck('codigo_rol')->all();
        foreach ($rolesOficiales as $rol) {
            $this->assertContains($rol, $rolesEnBd, "El rol oficial {$rol} debe existir en vw_rbac_roles");
        }

        $ambitosOficiales = ['GLOBAL', 'INSTITUTION', 'SCHOOL', 'AXIS', 'OWN', 'AGGREGATE'];
        $ambitosEnBd = DB::table('vw_rbac_ambitos_acceso')->pluck('codigo_ambito')->all();
        foreach ($ambitosOficiales as $ambito) {
            $this->assertContains($ambito, $ambitosEnBd, "El ámbito {$ambito} debe existir en vw_rbac_ambitos_acceso");
        }

        $permisosClave = [
            'alumnos.view',
            'alumnos.view_own',
            'alumnos.view_school',
            'alumnos.export',
            'docentes.view',
            'resultados.view',
            'resultados.evaluate',
            'resultados.approve',
            'reactivos.view',
            'reactivos.review',
            'reactivos.criticos',
            'convocatorias.manage',
            'usuarios.manage',
            'roles.manage',
            'auditoria.view',
            'diplomas.issue',
        ];

        $permisosEnBd = DB::table('vw_rbac_permisos')->pluck('codigo_permiso')->all();
        foreach ($permisosClave as $permiso) {
            $this->assertContains($permiso, $permisosEnBd, "El permiso granular {$permiso} debe existir en vw_rbac_permisos");
        }
    }

    /**
     * 2. Sección 16: Valida que los usuarios canónicos institucionales del ITNN existan intactos y estén protegidos contra borrado.
     */
    public function test_usuarios_canonicos_itnn_existen_intactos_y_estan_protegidos_contra_eliminacion(): void
    {
        $curpsCanonicosRequeridos = [
            'ADMI010101HNNSXX01',
            'DITN010101HNNDIR01',
            'SUBA010101HNNSUB01',
            'VINC010101HNNVNC01',
            'PLAN010101HNNPLN01',
            'ACAD010101HNNACD01',
            'DIRE010101HNNEEE01',
            'DOCE800101MNNRXX01',
            'ALUM080808HNNPRT01',
        ];

        $canonicos = DB::table('vw_rbac_usuarios_canonicos_itnn')->pluck('curp')->all();
        foreach ($curpsCanonicosRequeridos as $curp) {
            $this->assertContains($curp, $canonicos, "El usuario canónico {$curp} debe estar registrado y protegido");
        }

        // Intentar eliminar físicamente una cuenta canónica debe ser bloqueado por el trigger de BD
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::statement("DELETE FROM cuentas_acceso WHERE curp = 'ADMI010101HNNSXX01'");
    }

    /**
     * 3. Sección 16: Valida que no se pueda revocar el rol principal de un usuario canónico ni auto-escalar privilegios.
     */
    public function test_proteccion_contra_degradacion_de_usuarios_canonicos_y_autoescalamiento(): void
    {
        $superAdmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();
        $directorEms = User::where('curp', 'DIRE010101HNNEEE01')->firstOrFail();

        // 3.1 Intento de revocar el rol principal de un usuario canónico ITNN -> Bloqueado (403)
        $respRevocar = $this->actingAs($superAdmin, 'web')
            ->postJson('/institucional/rbac/revocar-rol', [
                'curp_objetivo' => 'VINC010101HNNVNC01',
                'codigo_rol' => 'DPTO_VINC',
            ]);

        $respRevocar->assertStatus(403);
        $respRevocar->assertJson(['success' => false]);

        // 3.2 Intento de un Director EMS de autoasignarse SUPER_ADMIN -> Bloqueado (403)
        $respAutoEscalar = $this->actingAs($directorEms, 'web')
            ->postJson('/institucional/rbac/asignar-rol', [
                'curp_objetivo' => $directorEms->curp,
                'codigo_rol' => 'SUPER_ADMIN',
                'es_principal' => true,
            ]);

        $respAutoEscalar->assertStatus(403);
        $respAutoEscalar->assertJson(['success' => false]);
    }

    /**
     * 4. Nivel 3 (Data Scope SCHOOL + Anti-IDOR): Director EMS no puede consultar planteles ajenos manipulando parámetros.
     */
    public function test_director_ems_bloqueado_ante_intento_idor_de_otro_plantel(): void
    {
        $directorEms = User::where('curp', 'DIRE010101HNNEEE01')->firstOrFail();
        $plantelAjeno = '18DCT0100X';

        // Intento de consultar resultados forzando clave_plantel ajena
        $respResultados = $this->actingAs($directorEms, 'web')
            ->getJson("/institucional/resultados?clave_plantel={$plantelAjeno}");
        $respResultados->assertStatus(403);
        $respResultados->assertJson(['success' => false]);

        // Intento de consultar docentes forzando clave_plantel ajena
        $respDocentes = $this->actingAs($directorEms, 'web')
            ->getJson("/institucional/docentes-evaluadores?clave_plantel={$plantelAjeno}");
        $respDocentes->assertStatus(403);

        // Intento de consultar alumnos forzando clave_plantel ajena
        $respAlumnos = $this->actingAs($directorEms, 'web')
            ->getJson("/institucional/alumnos?clave_plantel={$plantelAjeno}");
        $respAlumnos->assertStatus(403);
    }

    /**
     * 5. Regla Crítica Obligatoria (Sección 3 Rol 4): EXCLUSIÓN ESTRICTA POR PLANTEL para DOC_EVAL.
     */
    public function test_docente_evaluador_bloqueado_por_exclusion_estricta_de_su_propio_plantel(): void
    {
        $evaluador = User::where('curp', 'DOCE800101MNNRXX01')->firstOrFail();
        $rbac = app(RbacAutorizacionService::class);
        $plantelEvaluador = $rbac->obtenerPlantelAutorizado($evaluador) ?? '18ETC0010X';

        // 5.1 Intentar evaluar a un alumno del MISMO plantel -> BLOQUEADO (403)
        $respMismoPlantel = $this->actingAs($evaluador, 'web')
            ->postJson('/institucional/evaluar-sustentante', [
                'curp_alumno' => 'ALUM080808HNNPRT01',
                'clave_plantel_alumno' => $plantelEvaluador,
                'codigo_eje' => 'MAT',
                'puntaje' => 95,
                'observaciones' => 'Intento de evaluar alumno del mismo plantel',
            ]);

        $respMismoPlantel->assertStatus(403);
        $respMismoPlantel->assertJson([
            'success' => false,
            'bloqueo_exclusion' => true,
        ]);

        // 5.2 Evaluar a un alumno de OTRO plantel en su eje asignado (MAT) -> AUTORIZADO (200)
        $respOtroPlantel = $this->actingAs($evaluador, 'web')
            ->postJson('/institucional/evaluar-sustentante', [
                'curp_alumno' => 'ALUM080808HNNPRT01',
                'clave_plantel_alumno' => '18DIT0001A',
                'codigo_eje' => 'MAT',
                'puntaje' => 92.5,
                'observaciones' => 'Evaluación legítima de sustentante externo',
            ]);

        $respOtroPlantel->assertStatus(200);
        $respOtroPlantel->assertJson([
            'success' => true,
            'curp_evaluador' => $evaluador->curp,
        ]);

        // 5.3 Intentar evaluar en un eje NO asignado (QUI) -> BLOQUEADO (403)
        $respEjeNoAsignado = $this->actingAs($evaluador, 'web')
            ->postJson('/institucional/evaluar-sustentante', [
                'curp_alumno' => 'ALUM080808HNNPRT01',
                'clave_plantel_alumno' => '18DIT0001A',
                'codigo_eje' => 'QUI',
                'puntaje' => 88,
            ]);

        $respEjeNoAsignado->assertStatus(403);
        $respEjeNoAsignado->assertJson(['success' => false]);
    }

    /**
     * 6. Aislamiento de Alumno (OWN) y bloqueo de acceso a módulos administrativos y docentes.
     */
    public function test_alumno_restringido_a_ambito_own_y_bloqueado_en_rutas_docentes_o_admin(): void
    {
        $alumno = User::where('curp', 'ALUM080808HNNPRT01')->firstOrFail();

        $this->assertTrue(Gate::forUser($alumno)->allows('alumnos.view_own'));
        $this->assertTrue(Gate::forUser($alumno)->allows('examenes.present'));
        $this->assertFalse(Gate::forUser($alumno)->allows('usuarios.manage'));
        $this->assertFalse(Gate::forUser($alumno)->allows('docentes.view'));

        // Alumno no puede consultar plantilla de docentes/evaluadores
        $respDocentes = $this->actingAs($alumno, 'web')
            ->getJson('/institucional/docentes-evaluadores');
        $respDocentes->assertStatus(403);

        // Alumno no puede activar el simulador de perfiles
        $respSimular = $this->actingAs($alumno, 'web')
            ->postJson('/institucional/simular-perfil', [
                'codigo_rol' => 'SUPER_ADMIN',
            ]);
        $respSimular->assertStatus(403);
    }

    /**
     * 7. Sección 11: Modo Simulación Aislado (Solo Lectura) sin suplantar identidad real y bloqueando escrituras.
     */
    public function test_modo_simulacion_opera_en_solo_lectura_sin_suplantar_identidad_real(): void
    {
        $superAdmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        // Activar simulación como DIR_EMS
        $respInicio = $this->actingAs($superAdmin, 'web')
            ->postJson('/institucional/simular-perfil', [
                'codigo_rol' => 'DIR_EMS',
                'clave_plantel' => '18DIT0001A',
            ]);

        $respInicio->assertStatus(200);
        $respInicio->assertJson([
            'success' => true,
            'rol_simulado' => 'DIR_EMS',
            'modo_simulacion' => true,
            'solo_lectura' => true,
            'ambito_simulado' => 'SCHOOL',
        ]);

        // La identidad autenticada real sigue siendo ADMI010101HNNSXX01 (cero suplantación)
        $this->assertEquals('ADMI010101HNNSXX01', Auth::guard('web')->user()->curp);

        // Mientras está en modo simulación, las escrituras son bloqueadas en el servidor (403)
        $respEscrituraEnSimulacion = $this->actingAs($superAdmin, 'web')
            ->postJson('/institucional/rbac/asignar-rol', [
                'curp_objetivo' => 'ALUM080808HNNPRT01',
                'codigo_rol' => 'DOC_EVAL',
            ]);

        $respEscrituraEnSimulacion->assertStatus(403);

        // Detener simulación restaura el contexto real de SUPER_ADMIN
        $respFin = $this->actingAs($superAdmin, 'web')
            ->postJson('/institucional/detener-simulacion');

        $respFin->assertStatus(200);
        $respFin->assertJson([
            'success' => true,
            'modo_simulacion' => false,
            'solo_lectura' => false,
        ]);
    }

    /**
     * 8. Verificación de permisos por rol para los perfiles institucionales del ITNN (DIR_ITNN, DPTO_VINC, DPTO_PLAN, DPTO_ACAD, SUB_ACAD).
     */
    public function test_perfiles_departamentales_y_directivos_itnn_tienen_permisos_y_ambitos_exactos(): void
    {
        $rbac = app(RbacAutorizacionService::class);

        $dirItnn = User::where('curp', 'DITN010101HNNDIR01')->firstOrFail();
        $this->assertEquals('INSTITUTION', $rbac->obtenerAmbitoEfectivo($dirItnn));
        $this->assertTrue($rbac->tienePermiso($dirItnn, 'diplomas.issue'));
        $this->assertFalse($rbac->tienePermiso($dirItnn, 'roles.manage'));

        $vinculacion = User::where('curp', 'VINC010101HNNVNC01')->firstOrFail();
        $this->assertEquals('INSTITUTION', $rbac->obtenerAmbitoEfectivo($vinculacion));
        $this->assertTrue($rbac->tienePermiso($vinculacion, 'planteles.view'));
        $this->assertFalse($rbac->tienePermiso($vinculacion, 'resultados.approve'));

        $planeacion = User::where('curp', 'PLAN010101HNNPLN01')->firstOrFail();
        $this->assertEquals('AGGREGATE', $rbac->obtenerAmbitoEfectivo($planeacion));
        $this->assertTrue($rbac->tienePermiso($planeacion, 'metricas.view'));
        $this->assertTrue($rbac->tienePermiso($planeacion, 'alumnos.export'));
        $this->assertFalse($rbac->tienePermiso($planeacion, 'usuarios.manage'));

        $desarrolloAcad = User::where('curp', 'ACAD010101HNNACD01')->firstOrFail();
        $this->assertEquals('INSTITUTION', $rbac->obtenerAmbitoEfectivo($desarrolloAcad));
        $this->assertTrue($rbac->tienePermiso($desarrolloAcad, 'reactivos.criticos'));
        $this->assertTrue($rbac->tienePermiso($desarrolloAcad, 'iq_riasec.view'));
        $this->assertFalse($rbac->tienePermiso($desarrolloAcad, 'dictamenes.publish'));

        $subAcad = User::where('curp', 'SUBA010101HNNSUB01')->firstOrFail();
        $this->assertEquals('INSTITUTION', $rbac->obtenerAmbitoEfectivo($subAcad));
        $this->assertTrue($rbac->tienePermiso($subAcad, 'resultados.approve'));
        $this->assertTrue($rbac->tienePermiso($subAcad, 'dictamenes.approve'));
        $this->assertFalse($rbac->tienePermiso($subAcad, 'roles.manage'));
    }

    /**
     * 9. Valida el cambio de perfil activo y el registro en la bitácora de auditoría RBAC.
     */
    public function test_conmutacion_perfil_activo_y_bitacora_auditoria_rbac(): void
    {
        $superAdmin = User::where('curp', 'ADMI010101HNNSXX01')->firstOrFail();

        $respCambio = $this->actingAs($superAdmin, 'web')
            ->postJson('/institucional/cambiar-perfil', [
                'codigo_rol' => 'DIR_ITNN',
            ]);

        $respCambio->assertStatus(200);
        $respCambio->assertJson([
            'success' => true,
            'rol_activo' => 'DIR_ITNN',
        ]);

        // Verificar que la bitácora RBAC haya registrado el evento
        $eventoRegistrado = DB::table('vw_rbac_bitacora_auditoria')
            ->where('curp_actor', 'ADMI010101HNNSXX01')
            ->where('accion', 'CAMBIO_PERFIL_ACTIVO')
            ->exists();

        $this->assertTrue($eventoRegistrado, 'El cambio de perfil activo debe quedar auditado en bitacora_auditoria_rbac');
    }
}
