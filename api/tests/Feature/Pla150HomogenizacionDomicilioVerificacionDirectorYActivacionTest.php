<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\ActivacionDirectorPlantelMailable;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Suite integral PLA-150:
 * 1. Homogenización global de domicilio (Calle, Número, Número interior (opcional)) y persistencia en Plantel EMS.
 * 2. Verificación previa de CURP del Director(a) (RENAPO, alumno, director en otro plantel, docente en otro plantel).
 * 3. Validación obligatoria de datos del director al guardar, corrección de `novalidate` en el modal,
 *    notificación/invitación por correo al plantel y al director, y cambio de estado a ACTIVO (CONF).
 */
class Pla150HomogenizacionDomicilioVerificacionDirectorYActivacionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->assertNotNull($admin, 'Debe existir un administrador activo.');
        $this->actingAs($admin, 'web');
    }

    public function test_domicilio_homogenizado_a_calle_numero_y_numero_interior_opcional_en_formularios(): void
    {
        $vistas = [
            resource_path('views/dashboard/modulos/seccion_directorio_ems.blade.php'),
            resource_path('views/dashboard/modulos/seccion_coordinadores.blade.php'),
            resource_path('views/dashboard/modulos/seccion_perfil.blade.php'),
            resource_path('views/dashboard/modulos/seccion_alumnos.blade.php'),
            resource_path('views/dashboard/modulos/seccion_docentes_plantel.blade.php'),
            resource_path('views/dashboard/perfil_institucional/formulario.blade.php'),
        ];

        foreach ($vistas as $ruta) {
            $html = File::get($ruta);
            $this->assertStringContainsString('Número interior (opcional)', $html, "Falta etiqueta homogenizada en {$ruta}");
            $this->assertMatchesRegularExpression('/<label[^>]*>\s*Calle\b/u', $html, "Falta etiqueta 'Calle' en {$ruta}");
        }

        // Plantel EMS: sin campo visible "Calle y número", con los 3 inputs separados y novalidate
        $emsBlade = File::get(resource_path('views/dashboard/modulos/seccion_directorio_ems.blade.php'));
        $this->assertStringContainsString('id="formEditarPlantelEms" novalidate', $emsBlade);
        $this->assertStringContainsString('id="editCalle"', $emsBlade);
        $this->assertStringContainsString('id="editNumeroExterior"', $emsBlade);
        $this->assertStringContainsString('id="editNumeroInterior"', $emsBlade);
        $this->assertStringContainsString('id="editDirectorNombre"', $emsBlade);
        $this->assertStringContainsString('id="editDirectorPrimerApellido"', $emsBlade);
        $this->assertStringContainsString('id="editDirectorCorreo"', $emsBlade);
        $this->assertStringContainsString('id="btnConsultarCurpDirector"', $emsBlade);
        $this->assertStringContainsString('id="btnCambiarCurpDirector"', $emsBlade);

        // Persistencia real de calle + numero_exterior + numero_interior (opcional) en Plantel EMS
        $plantel = PlantelMedioSuperior::query()->whereNull('deleted_at')->first();
        $this->assertNotNull($plantel);

        $respGuardar = $this->postJson('/dashboard/planteles-ems/' . urlencode((string) $plantel->clave_plantel) . '/guardar', [
            'calle' => 'av. tecnologico',
            'numero_exterior' => '450',
            'numero_interior' => 'b-2',
            'correo_contacto' => 'contacto.homog@ems.edu.mx',
        ]);
        $respGuardar->assertOk()->assertJson(['success' => true]);

        $respObtener = $this->getJson('/dashboard/planteles-ems/' . urlencode((string) $plantel->clave_plantel));
        $respObtener->assertOk();
        $p = $respObtener->json('plantel');
        $this->assertSame('AV. TECNOLOGICO #450 INT. B-2', $p['calle_y_numero']);
        $this->assertSame('AV. TECNOLOGICO', $p['calle']);
        $this->assertSame('450', $p['numero_exterior']);
        $this->assertSame('B-2', $p['numero_interior']);

        // Verificar que cadenas con "NO" interno como "CONOCIDO" no se fragmenten falsamente
        $domConocido = app(\App\Services\Planteles\PlantelEdicionYNotificacionService::class)->descomponerDomicilio('CONOCIDO');
        $this->assertSame('CONOCIDO', $domConocido['calle']);
        $this->assertSame('', $domConocido['numero_exterior']);
    }

    public function test_consultar_curp_director_bloquea_alumno_y_asignados_en_otro_plantel(): void
    {
        $plantelDestino = PlantelMedioSuperior::query()
            ->whereNull('deleted_at')
            ->where('clave_plantel', 'not like', 'TEST%')
            ->where('clave_plantel', 'not like', 'DEMO%')
            ->first();
        $this->assertNotNull($plantelDestino);
        $cctDestino = (string) $plantelDestino->clave_plantel;

        // 1. Formato RENAPO inválido -> 422
        $this->getJson('/dashboard/planteles-ems/consultar-curp-director?curp=ABCD990230HNTXYZ01&clave_plantel=' . urlencode($cctDestino))
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // 2. CURP de un estudiante registrado -> bloqueado = true y rechazo 422 al guardar
        $curpAlumno = (string) (DB::table('vw_curp_es_alumno')->value('curp') ?? '');
        if ($curpAlumno !== '') {
            $respAlum = $this->getJson('/dashboard/planteles-ems/consultar-curp-director?curp=' . urlencode($curpAlumno) . '&clave_plantel=' . urlencode($cctDestino));
            $respAlum->assertOk()
                ->assertJson([
                    'success' => true,
                    'es_alumno' => true,
                    'bloqueado' => true,
                ]);

            $this->postJson('/dashboard/planteles-ems/' . urlencode($cctDestino) . '/guardar', [
                'correo_contacto' => 'plantel.test@ems.edu.mx',
                'curp_director_actual' => $curpAlumno,
                'director_nombre' => 'ALUMNO',
                'director_primer_apellido' => 'BLOQUEADO',
                'director_correo' => 'alumno.dir@ems.edu.mx',
            ])->assertStatus(422)->assertJson(['success' => false]);
        }

        // 3. CURP de un director vigente en OTRO plantel -> bloqueado = true
        $dirOtro = DB::table('vw_historial_directores_plantel')
            ->where('codigo_estado', 'ACT')
            ->where('clave_plantel', '<>', $cctDestino)
            ->first();
        if ($dirOtro !== null) {
            $this->getJson('/dashboard/planteles-ems/consultar-curp-director?curp=' . urlencode((string) $dirOtro->curp) . '&clave_plantel=' . urlencode($cctDestino))
                ->assertOk()
                ->assertJson([
                    'success' => true,
                    'es_director_otro_plantel' => true,
                    'bloqueado' => true,
                ]);
        }

        // 4. CURP de un docente adscrito a OTRO plantel -> bloqueado = true
        $docOtro = DB::table('vw_docentes_docente')
            ->whereNotNull('clave_plantel_adscripcion')
            ->where('clave_plantel_adscripcion', '<>', '')
            ->where('clave_plantel_adscripcion', '<>', $cctDestino)
            ->first();
        if ($docOtro !== null) {
            $this->getJson('/dashboard/planteles-ems/consultar-curp-director?curp=' . urlencode((string) $docOtro->curp) . '&clave_plantel=' . urlencode($cctDestino))
                ->assertOk()
                ->assertJson([
                    'success' => true,
                    'bloqueado' => true,
                ]);
        }

        // 5. CURP nueva válida RENAPO -> disponible sin bloqueo con fecha/género derivados
        $curpNueva = 'GARC850615HNTZRP09';
        $this->getJson('/dashboard/planteles-ems/consultar-curp-director?curp=' . $curpNueva . '&clave_plantel=' . urlencode($cctDestino))
            ->assertOk()
            ->assertJson([
                'success' => true,
                'existe_persona' => false,
                'bloqueado' => false,
                'datos_derivados_curp' => [
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1985-06-15',
                ],
            ]);
    }

    public function test_guardar_plantel_valida_director_envia_notificacion_dual_y_activa_a_estado_activo(): void
    {
        Mail::fake();

        $plantel = PlantelMedioSuperior::query()
            ->whereNull('deleted_at')
            ->where('clave_plantel', 'not like', 'TEST%')
            ->where('clave_plantel', 'not like', 'DEMO%')
            ->first();
        $this->assertNotNull($plantel);
        $cct = (string) $plantel->clave_plantel;

        // 1. Si se envía CURP sin nombre/primer apellido obligatorios -> rechazo 422
        $this->postJson('/dashboard/planteles-ems/' . urlencode($cct) . '/guardar', [
            'correo_contacto' => 'oficial.plantel@ems.edu.mx',
            'curp_director_actual' => 'MEND820410MNTKLM03',
            'director_nombre' => '',
            'director_primer_apellido' => '',
            'director_correo' => 'directora.nueva@ems.edu.mx',
            'participa_evento' => 1,
        ])->assertStatus(422)->assertJson(['success' => false]);

        // 2. Guardado completo con correo oficial del plantel distinto al correo del director -> 200, correos enviados a AMBOS y estado ACTIVO (CONF)
        $correoOficial = 'oficial.pla150@ems.edu.mx';
        $correoDirector = 'directora.pla150@ems.edu.mx';
        $curpNueva = 'MEND820410MNTKLM03';

        $resp = $this->postJson('/dashboard/planteles-ems/' . urlencode($cct) . '/guardar', [
            'calle' => 'av. insurgentes',
            'numero_exterior' => '88',
            'numero_interior' => '',
            'correo_contacto' => $correoOficial,
            'telefono_contacto' => '3112223344',
            'curp_director_actual' => $curpNueva,
            'director_nombre' => 'MARIA ELENA',
            'director_primer_apellido' => 'MENDOZA',
            'director_segundo_apellido' => 'LOPEZ',
            'director_correo' => $correoDirector,
            'director_telefono' => '3119998877',
            'participa_evento' => 1,
        ]);

        $resp->assertOk()
            ->assertJson([
                'success' => true,
                'estado_validacion' => 'ACTIVO',
                'notificacion_enviada' => true,
            ]);

        $correosNotificados = $resp->json('correos_notificados');
        $this->assertContains($correoOficial, $correosNotificados);
        $this->assertContains($correoDirector, $correosNotificados);

        // Verificar despacho efectivo a AMBOS correos (plantel oficial + persona director)
        Mail::assertQueued(ActivacionDirectorPlantelMailable::class, static fn ($m) => $m->hasTo($correoOficial));
        Mail::assertQueued(ActivacionDirectorPlantelMailable::class, static fn ($m) => $m->hasTo($correoDirector));

        // Verificar que la persona/director quedó registrada y la participación pasó a CONF (ACTIVO)
        $persona = DB::table('vw_personas_docente')->where('curp', $curpNueva)->first();
        $this->assertNotNull($persona);
        $this->assertSame('MARIA ELENA', $persona->nombre);
        $this->assertSame('MENDOZA', $persona->primer_apellido);
        $this->assertSame($correoDirector, $persona->correo_electronico);

        $conv = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->value('codigo_convocatoria');
        if ($conv !== null) {
            $estadoConv = DB::table('vw_convocatoria_planteles_participantes')
                ->where('codigo_convocatoria', $conv)
                ->where('clave_plantel', $cct)
                ->value('codigo_estado');
            $this->assertSame('CONF', $estadoConv, 'El plantel debe quedar en estado CONF (ACTIVO) tras completar y notificar.');
        }

        // Verificar que directorio-ems.js expone las funciones de verificación de director y sincronización de domicilio
        $js = File::get(public_path('js/modulos/directorio-ems.js'));
        $this->assertStringContainsString('consultarCurpDirectorPlantel(', $js);
        $this->assertStringContainsString('habilitarCambioPersonaDirector(', $js);
        $this->assertStringContainsString('sincronizarCalleYNumeroPlantel(', $js);
    }
}
