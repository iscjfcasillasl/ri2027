<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Admin\Resources\ConvocatoriaResource;
use App\Filament\Admin\Resources\ConvocatoriaResource\Pages\EditConvocatoria;
use App\Filament\Admin\Resources\ConvocatoriaResource\RelationManagers\PlantelesParticipantesRelationManager;
use App\Filament\Admin\Resources\PlantelConfiguracionResource\Pages\EditPlantelConfiguracion;
use App\Filament\Admin\Resources\PlantelConfiguracionResource\Pages\ListPlantelConfiguracions;
use App\Mail\ActivacionDirectorPlantelMailable;
use App\Models\Convocatoria;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use App\Services\Planteles\DirectorPlantelService;
use App\Services\Planteles\InscripcionPlantelConvocatoriaService;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * F4 · UI Admin (Filament) para planteles participantes por convocatoria y
 * designación de director de plantel.
 *
 * Cubre: registro del RelationManager en el Resource de Convocatorias, montaje
 * real de la tabla/acciones con datos inscritos vía servicios, exposición de
 * los campos de contacto del plantel y delegación de la acción "Designar
 * director" en DirectorPlantelService.
 */
class PlantelesParticipantesAdminTest extends TestCase
{
    use DatabaseTransactions;

    private const PLANTEL = '18TST0001A';

    private const CONVOCATORIA = 'TST-ADMIN-A';

    private const CURP_DIRECTOR = 'TSTD850101HNNRRA01';

    private const CORREO_DIRECTOR = 'director.admin@ems-pruebas.edu.mx';

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    // ---------------------------------------------------------------------
    // Registro e integración del RelationManager
    // ---------------------------------------------------------------------

    public function test_relation_manager_registrado_en_convocatoria_resource(): void
    {
        $this->assertContains(
            PlantelesParticipantesRelationManager::class,
            ConvocatoriaResource::getRelations(),
            'El Resource de Convocatorias debe registrar el RelationManager de planteles participantes.'
        );

        $this->assertTrue(
            is_subclass_of(PlantelesParticipantesRelationManager::class, RelationManager::class),
            'El componente debe extender el RelationManager de Filament.'
        );

        $this->assertSame('plantelesParticipantes', PlantelesParticipantesRelationManager::getRelationshipName());

        [$convocatoria] = $this->crearEscenario();

        $this->assertSame(
            'Planteles participantes',
            PlantelesParticipantesRelationManager::getTitle($convocatoria, EditConvocatoria::class)
        );

        // La tabla debe renderizarse desde el primer load (sin placeholder
        // diferido) para que «Inscribir plantel» esté disponible en el panel.
        $this->assertFalse(PlantelesParticipantesRelationManager::isLazy());
    }

    public function test_relation_manager_monta_tabla_y_expone_acciones_con_participacion(): void
    {
        [$convocatoria, $plantel] = $this->crearEscenario();

        app(InscripcionPlantelConvocatoriaService::class)->inscribir(
            (string) $convocatoria->codigo_convocatoria,
            (string) $plantel->clave_plantel,
            [
                'calle_y_numero' => 'CALLE ADMIN 123',
                'telefono_contacto' => '3111234567',
                'correo_contacto' => 'admin.plantel@ems-pruebas.edu.mx',
            ],
        );

        Livewire::test(PlantelesParticipantesRelationManager::class, [
            'ownerRecord' => $convocatoria->fresh(),
            'pageClass' => EditConvocatoria::class,
        ])
            ->assertSuccessful()
            ->assertSee('Planteles participantes')
            ->assertCanSeeTableRecords([$plantel])
            ->assertTableHeaderActionsExistInOrder(['inscribir'])
            ->assertTableActionExists('editar_datos')
            ->assertTableActionExists('validar')
            ->assertTableActionExists('dar_de_baja');
    }

    public function test_tabla_refleja_director_vigente_y_completitud_de_datos(): void
    {
        [$convocatoria, $plantel] = $this->crearEscenario();

        $inscripcion = app(InscripcionPlantelConvocatoriaService::class);
        $inscripcion->inscribir(
            (string) $convocatoria->codigo_convocatoria,
            (string) $plantel->clave_plantel,
            [
                'calle_y_numero' => 'AV. PRINCIPAL 742',
                'telefono_principal' => '3111234567',
                'correo_contacto' => 'contacto.admin@ems-pruebas.edu.mx',
                'ruta_logotipo' => 'images/planteles/18TST0001A.png',
            ],
        );

        app(DirectorPlantelService::class)->designar(
            (string) $plantel->clave_plantel,
            self::CURP_DIRECTOR,
            [
                'nombre' => 'ANA',
                'primer_apellido' => 'PRUEBA',
                'segundo_apellido' => 'DIRECTORA',
                'correo' => self::CORREO_DIRECTOR,
            ],
        );

        Livewire::test(PlantelesParticipantesRelationManager::class, [
            'ownerRecord' => $convocatoria->fresh(),
            'pageClass' => EditConvocatoria::class,
        ])
            ->assertSuccessful()
            ->assertSee('ANA PRUEBA DIRECTORA')
            ->assertSee('4/4 datos')
            ->assertSee('Propuesto');
    }

    // ---------------------------------------------------------------------
    // Resource de configuración de planteles
    // ---------------------------------------------------------------------

    public function test_plantel_configuracion_resource_expone_campos_de_contacto_requeridos(): void
    {
        [, $plantel] = $this->crearEscenario();

        Livewire::test(EditPlantelConfiguracion::class, [
            'record' => $plantel->getRouteKey(),
        ])
            ->assertSuccessful()
            ->assertSee('Calle y Número (Domicilio Oficial)')
            ->assertSee('Teléfono de Contacto / Enlace')
            ->assertSee('Teléfono Oficial (10 dígitos)')
            ->assertSee('Correo Electrónico Oficial')
            ->assertSee('Logotipo Institucional Propio del Plantel NMS');
    }

    public function test_accion_designar_director_delega_en_el_servicio(): void
    {
        [$convocatoria, $plantel] = $this->crearEscenario();

        $admin = User::query()->where('codigo_rol', 'ADM')->firstOrFail();

        $this->actingAs($admin, 'web');

        Livewire::test(ListPlantelConfiguracions::class)
            ->assertSuccessful()
            ->assertTableActionExists('designar_director')
            ->callTableAction('designar_director', $plantel, data: [
                'curp' => self::CURP_DIRECTOR,
                'nombre' => 'ANA',
                'primer_apellido' => 'PRUEBA',
                'segundo_apellido' => 'DIRECTORA',
                'correo' => self::CORREO_DIRECTOR,
                'telefono' => '3115550001',
                'codigo_genero' => 'F',
                'fecha_inicio' => '2026-10-01',
                'oficio_designacion' => 'OF-ADMIN-001',
            ])
            ->assertHasNoTableActionErrors()
            ->assertNotified('Director(a) designado(a) y cuenta creada');

        $this->assertDatabaseHas('personas', [
            'curp' => self::CURP_DIRECTOR,
            'nombre' => 'ANA',
            'primer_apellido' => 'PRUEBA',
            'correo_electronico' => self::CORREO_DIRECTOR,
        ]);

        $this->assertDatabaseHas('historial_directores_plantel', [
            'curp' => self::CURP_DIRECTOR,
            'clave_plantel' => self::PLANTEL,
            'codigo_estado' => 'ACT',
            'oficio_designacion' => 'OF-ADMIN-001',
        ]);

        $cuenta = User::query()->where('curp', self::CURP_DIRECTOR)->first();
        $this->assertNotNull($cuenta);
        $this->assertSame('DIR_PLANT', $cuenta->codigo_rol);
        $this->assertSame(self::CORREO_DIRECTOR, $cuenta->correo_acceso);

        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => self::PLANTEL,
            'curp_director_actual' => self::CURP_DIRECTOR,
        ]);
    }

    // ---------------------------------------------------------------------
    // Wizard «Inscribir plantel» (rediseño F4)
    // ---------------------------------------------------------------------

    public function test_accion_inscribir_es_wizard_de_cinco_pasos_con_modal_ancho(): void
    {
        [$convocatoria] = $this->crearEscenario();

        $componente = Livewire::test(PlantelesParticipantesRelationManager::class, [
            'ownerRecord' => $convocatoria->fresh(),
            'pageClass' => EditConvocatoria::class,
        ])->mountTableAction('inscribir');

        $componente
            ->assertWizardStepExists(1)
            ->assertWizardStepExists(2)
            ->assertWizardStepExists(3)
            ->assertWizardStepExists(4)
            ->assertWizardStepExists(5)
            ->assertWizardCurrentStep(1)
            ->assertSchemaComponentExists('clave_plantel')
            ->assertSchemaComponentExists('asentamiento_busqueda')
            ->assertSchemaComponentExists('calle_y_numero')
            ->assertSchemaComponentExists('correo_contacto')
            ->assertSchemaComponentExists('persona_director')
            ->assertSchemaComponentExists('correo_director')
            ->assertSchemaComponentExists('resumen_confirmacion');

        $accion = $componente->instance()->getMountedAction();

        $this->assertNotNull($accion);
        $this->assertTrue($accion->isWizard(), 'La acción «inscribir» debe exponerse como wizard de Filament.');
        $this->assertSame('7xl', $accion->getModalWidth(), 'El modal debe ser ancho (7xl).');
    }

    public function test_accion_inscribir_ejecuta_el_flujo_y_envia_correo_de_activacion(): void
    {
        [$convocatoria, $plantel] = $this->crearEscenario();

        $admin = User::query()->where('codigo_rol', 'ADM')->firstOrFail();
        $this->actingAs($admin, 'web');

        Mail::fake();

        $curpDirectora = 'TSTD850101HNNRRA02';
        $correoDirectora = 'directora.wizard@ems-pruebas.edu.mx';

        Livewire::test(PlantelesParticipantesRelationManager::class, [
            'ownerRecord' => $convocatoria->fresh(),
            'pageClass' => EditConvocatoria::class,
        ])
            ->mountTableAction('inscribir')
            ->fillForm(['clave_plantel' => $plantel->clave_plantel])
            ->goToWizardStep(2)
            ->assertWizardCurrentStep(2)
            ->fillForm(['calle_y_numero' => 'AV. WIZARD 100'])
            ->goToWizardStep(3)
            ->fillForm([
                'telefono_principal' => '3111234567',
                'correo_contacto' => 'contacto.wizard@ems-pruebas.edu.mx',
            ])
            ->goToWizardStep(4)
            ->fillForm([
                'registrar_director' => true,
                'registrar_persona_nueva' => true,
                'curp_director' => $curpDirectora,
                'nombre_director' => 'LAURA',
                'primer_apellido_director' => 'WIZARD',
                'segundo_apellido_director' => 'PRUEBA',
                'correo_director' => $correoDirectora,
                'telefono_director' => '3115550101',
                'codigo_genero_director' => 'F',
                'fecha_nacimiento_director' => '1988-03-15',
                'fecha_inicio_director' => '2026-10-01',
                'oficio_designacion_director' => 'OF-WIZ-001',
            ])
            ->goToWizardStep(5)
            ->assertWizardCurrentStep(5)
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Plantel inscrito correctamente');

        // Participación inscrita en el pivote.
        $this->assertDatabaseHas('convocatoria_planteles_participantes', [
            'codigo_convocatoria' => self::CONVOCATORIA,
            'clave_plantel' => self::PLANTEL,
            'codigo_estado' => 'PROP',
        ]);

        // Director designado con cuenta DIR_PLANT y configuración sincronizada.
        $this->assertDatabaseHas('personas', [
            'curp' => $curpDirectora,
            'nombre' => 'LAURA',
            'primer_apellido' => 'WIZARD',
            'correo_electronico' => $correoDirectora,
        ]);

        $cuenta = User::query()->where('curp', $curpDirectora)->first();
        $this->assertNotNull($cuenta);
        $this->assertSame('DIR_PLANT', $cuenta->codigo_rol);
        $this->assertSame($correoDirectora, $cuenta->correo_acceso);

        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => self::PLANTEL,
            'curp_director_actual' => $curpDirectora,
        ]);

        // Correo de activación construido con enlace y encolado sin romper la inscripción.
        Mail::assertQueued(
            ActivacionDirectorPlantelMailable::class,
            fn (ActivacionDirectorPlantelMailable $mailable): bool => $mailable->correo === $correoDirectora
                && $mailable->clavePlantel === self::PLANTEL
                && $mailable->codigoConvocatoria === self::CONVOCATORIA
                && $mailable->enlaceActivacion !== null
                && $mailable->cuentaNueva === true,
        );
    }

    public function test_mailable_de_activacion_director_se_construye_y_la_vista_existe(): void
    {
        Mail::fake();

        $this->assertTrue(
            view()->exists('emails.activacion_director_plantel'),
            'La vista del correo de activación del director debe existir.'
        );

        $mailableNueva = new ActivacionDirectorPlantelMailable(
            nombreDirector: 'ANA PRUEBA',
            curp: self::CURP_DIRECTOR,
            correo: self::CORREO_DIRECTOR,
            nombrePlantel: 'PLANTEL ADMIN PRUEBA',
            clavePlantel: self::PLANTEL,
            codigoConvocatoria: self::CONVOCATORIA,
            nombreConvocatoria: 'Convocatoria de prueba UI Admin',
            enlaceActivacion: 'https://localhost/activar-cuenta/token-prueba',
            cuentaNueva: true,
        );

        Mail::to(self::CORREO_DIRECTOR)->send($mailableNueva);

        Mail::assertQueued(
            ActivacionDirectorPlantelMailable::class,
            fn (ActivacionDirectorPlantelMailable $mailable): bool => $mailable->enlaceActivacion === 'https://localhost/activar-cuenta/token-prueba'
                && $mailable->cuentaNueva === true,
        );

        $mailableExistente = new ActivacionDirectorPlantelMailable(
            nombreDirector: 'ANA PRUEBA',
            curp: self::CURP_DIRECTOR,
            correo: self::CORREO_DIRECTOR,
            nombrePlantel: 'PLANTEL ADMIN PRUEBA',
            clavePlantel: self::PLANTEL,
            codigoConvocatoria: self::CONVOCATORIA,
            nombreConvocatoria: 'Convocatoria de prueba UI Admin',
            enlaceActivacion: null,
            cuentaNueva: false,
        );

        Mail::to(self::CORREO_DIRECTOR)->send($mailableExistente);

        Mail::assertQueued(
            ActivacionDirectorPlantelMailable::class,
            fn (ActivacionDirectorPlantelMailable $mailable): bool => $mailable->enlaceActivacion === null
                && $mailable->cuentaNueva === false,
        );
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /**
     * @return array{0: Convocatoria, 1: PlantelMedioSuperior}
     */
    private function crearEscenario(): array
    {
        DB::table('convocatorias')->insert([
            'codigo_convocatoria' => self::CONVOCATORIA,
            'nombre' => 'Convocatoria de prueba UI Admin',
            'anio' => 2027,
            'fecha_inicio_inscripcion' => '2027-01-10',
            'fecha_cierre_inscripcion' => '2027-02-10',
            'fecha_evento' => '2027-05-20',
            'activo' => 1,
        ]);

        DB::table('planteles_medio_superior')->insert([
            'clave_plantel' => self::PLANTEL,
            'codigo_subsistema' => 'DGB',
            'nombre' => 'PLANTEL ADMIN PRUEBA',
            'codigo_postal' => '63000',
            'id_asentamiento' => '01X8N',
            'codigo_postal' => '63000',
            'activo' => 1,
            'participa_evento' => 1,
            'tipo_sostenimiento' => 'PUBLICO',
        ]);

        $convocatoria = Convocatoria::query()->where('codigo_convocatoria', self::CONVOCATORIA)->firstOrFail();
        $plantel = PlantelMedioSuperior::query()->where('clave_plantel', self::PLANTEL)->firstOrFail();

        return [$convocatoria, $plantel];
    }
}
