<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Planteles\DirectorPlantelService;
use App\Services\Planteles\InscripcionPlantelConvocatoriaService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Cobertura de la Fase F1/F2 · PLA-046: inscripción de planteles de EMS por
 * convocatoria y designación de directores con periodos históricos y
 * exclusividad vigente.
 *
 * Todas las pruebas corren dentro de una transacción (DatabaseTransactions),
 * por lo que los planteles, convocatorias y personas de prueba se revierten al
 * terminar y no contaminan la base de datos de trabajo `reto_iguanas`.
 */
class PlantelesParticipantesConvocatoriaTest extends TestCase
{
    use DatabaseTransactions;

    private const PLANTEL_UNO = '18TST0001A';

    private const PLANTEL_DOS = '18TST0002B';

    private const CONVOCATORIA_A = 'TST-CONV-A';

    private const CONVOCATORIA_B = 'TST-CONV-B';

    private const CURP_A = 'TSTD850101HNNRRA01';

    private const CURP_B = 'TSTE900202MNNRRB02';

    private const CORREO_A = 'director.a@ems-pruebas.edu.mx';

    private const CORREO_B = 'director.b@ems-pruebas.edu.mx';

    // ---------------------------------------------------------------------
    // Inscripción de planteles por convocatoria
    // ---------------------------------------------------------------------

    public function test_inscripcion_coexiste_en_dos_convocatorias_y_no_duplica_el_pivote(): void
    {
        $this->crearConvocatoria(self::CONVOCATORIA_A);
        $this->crearConvocatoria(self::CONVOCATORIA_B);
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');

        $servicio = $this->servicioInscripcion();

        $primera = $servicio->inscribir(self::CONVOCATORIA_A, self::PLANTEL_UNO, [
            'calle_y_numero' => 'CALLE PRUEBA 100',
            'telefono_contacto' => '3111234567',
            'correo_contacto' => 'plantel.uno@ems-pruebas.edu.mx',
        ]);

        $this->assertSame(self::CONVOCATORIA_A, $primera['codigo_convocatoria']);
        $this->assertSame(self::PLANTEL_UNO, $primera['clave_plantel']);
        $this->assertSame('PROP', $primera['estado']);
        $this->assertTrue($primera['configuracion_creada']);
        $this->assertNull($primera['director']);

        $segunda = $servicio->inscribir(self::CONVOCATORIA_B, self::PLANTEL_UNO, [
            'observaciones' => 'Participa en dos convocatorias simultáneas',
        ]);

        $this->assertSame('PROP', $segunda['estado']);
        $this->assertFalse($segunda['configuracion_creada'], 'La configuración ya existía y no debe reportarse como nueva.');

        $this->assertSame(
            2,
            DB::table('convocatoria_planteles_participantes')->where('clave_plantel', self::PLANTEL_UNO)->count(),
            'El mismo plantel debe coexistir en dos convocatorias con dos filas de pivote.'
        );

        // Reinscribir en la misma convocatoria actualiza, nunca duplica.
        $tercera = $servicio->inscribir(self::CONVOCATORIA_A, self::PLANTEL_UNO, [
            'observaciones' => 'Observación actualizada',
        ]);

        $this->assertSame('PROP', $tercera['estado']);
        $this->assertSame(
            2,
            DB::table('convocatoria_planteles_participantes')->where('clave_plantel', self::PLANTEL_UNO)->count(),
            'Una segunda inscripción en la misma convocatoria no debe crear otra fila.'
        );

        $participacion = $servicio->participacion(self::CONVOCATORIA_A, self::PLANTEL_UNO);
        $this->assertNotNull($participacion);
        $this->assertSame('Observación actualizada', $participacion->observaciones);
        $this->assertSame('PROP', $participacion->codigo_estado);
        $this->assertSame('Propuesto', $participacion->nombre_estado);
    }

    public function test_inscripcion_persiste_completitud_de_datos_y_telefono_principal_valido(): void
    {
        $this->crearConvocatoria(self::CONVOCATORIA_A);
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');

        $servicio = $this->servicioInscripcion();

        $servicio->inscribir(self::CONVOCATORIA_A, self::PLANTEL_UNO, [
            'calle_y_numero' => 'AV. INSURGENTES 456',
            'telefono_contacto' => '3112345678',
            'telefono_principal' => '311 123 4567',
            'correo_contacto' => 'contacto.plantel.uno@ems-pruebas.edu.mx',
            'sitio_web' => 'https://plantel-uno.example.mx',
            'ruta_logotipo' => 'images/planteles/18TST0001A.png',
        ]);

        $configuracion = DB::table('planteles_configuracion')->where('clave_plantel', self::PLANTEL_UNO)->first();

        $this->assertNotNull($configuracion);
        $this->assertSame('AV. INSURGENTES 456', $configuracion->calle_y_numero);
        $this->assertSame('3112345678', $configuracion->telefono_contacto);
        $this->assertSame('3111234567', $configuracion->telefono_principal, 'El teléfono principal debe normalizarse a 10 dígitos.');
        $this->assertSame('contacto.plantel.uno@ems-pruebas.edu.mx', $configuracion->correo_contacto);
        $this->assertSame('https://plantel-uno.example.mx', $configuracion->sitio_web);
        $this->assertSame('images/planteles/18TST0001A.png', $configuracion->ruta_logotipo);
        $this->assertNotNull($configuracion->fecha_verificacion_datos);

        // Un teléfono principal inválido no debe sobrescribir el valor válido previo.
        $servicio->inscribir(self::CONVOCATORIA_A, self::PLANTEL_UNO, ['telefono_principal' => '123']);

        $configuracionRefrescada = DB::table('planteles_configuracion')->where('clave_plantel', self::PLANTEL_UNO)->first();
        $this->assertSame('3111234567', $configuracionRefrescada->telefono_principal);
    }

    // ---------------------------------------------------------------------
    // Designación de directores
    // ---------------------------------------------------------------------

    public function test_designacion_crea_persona_director_cuenta_dir_plant_y_sincroniza_configuracion(): void
    {
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');

        $resultado = $this->servicioDirectores()->designar(self::PLANTEL_UNO, self::CURP_A, [
            'nombre' => 'ANA',
            'primer_apellido' => 'PRUEBA',
            'segundo_apellido' => 'DIRECTORA',
            'correo' => self::CORREO_A,
            'telefono' => '3115550001',
            'fecha_nacimiento' => '1985-01-01',
            'codigo_genero' => 'F',
            'oficio_designacion' => 'OF-EMS-TST-001',
        ]);

        $this->assertSame('designado', $resultado['accion']);
        $this->assertSame(self::CURP_A, $resultado['curp']);
        $this->assertSame(self::CORREO_A, $resultado['correo']);
        $this->assertTrue($resultado['cuenta_creada']);
        $this->assertNotNull($resultado['token_activacion']);
        $this->assertSame(60, strlen((string) $resultado['token_activacion']));

        $this->assertDatabaseHas('personas', [
            'curp' => self::CURP_A,
            'nombre' => 'ANA',
            'primer_apellido' => 'PRUEBA',
            'segundo_apellido' => 'DIRECTORA',
            'codigo_genero' => 'F',
            'correo_electronico' => self::CORREO_A,
        ]);

        $this->assertDatabaseHas('directores', [
            'curp' => self::CURP_A,
            'correo_institucional' => self::CORREO_A,
        ]);

        $this->assertDatabaseHas('historial_directores_plantel', [
            'curp' => self::CURP_A,
            'clave_plantel' => self::PLANTEL_UNO,
            'codigo_estado' => 'ACT',
            'fecha_inicio' => now()->toDateString(),
            'oficio_designacion' => 'OF-EMS-TST-001',
        ]);

        $cuenta = User::query()->where('curp', self::CURP_A)->first();
        $this->assertNotNull($cuenta, 'Debe crearse la cuenta de acceso del director.');
        $this->assertSame('DIR_PLANT', $cuenta->codigo_rol, 'El rol debe ser DIR_PLANT (compatible con el panel director).');
        $this->assertSame(self::CORREO_A, $cuenta->correo_acceso);
        $this->assertSame('PASSWORD', $cuenta->metodo_autenticacion);
        $this->assertFalse((bool) $cuenta->cuenta_confirmada);
        $this->assertSame('bcrypt', password_get_info((string) $cuenta->contrasena_hash)['algoName']);

        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => self::PLANTEL_UNO,
            'curp_director_actual' => self::CURP_A,
        ]);

        $vigente = $this->servicioDirectores()->directorVigente(self::PLANTEL_UNO);
        $this->assertNotNull($vigente);
        $this->assertSame(self::CURP_A, $vigente->curp);
        $this->assertSame('ANA PRUEBA DIRECTORA', $vigente->nombre_completo);
    }

    public function test_designacion_exclusiva_cierra_periodo_anterior_y_conserva_historico(): void
    {
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');
        $this->crearPlantel(self::PLANTEL_DOS, 'PLANTEL TST DOS');

        $directores = $this->servicioDirectores();

        $directores->designar(self::PLANTEL_UNO, self::CURP_A, $this->opcionesDirector(self::CORREO_A));

        // La misma persona no puede quedar vigente en dos planteles a la vez.
        try {
            $directores->designar(self::PLANTEL_DOS, self::CURP_A, $this->opcionesDirector(self::CORREO_A));
            $this->fail('Se esperaba DomainException al intentar designar a una persona ya vigente en otro plantel.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString(self::PLANTEL_UNO, $excepcion->getMessage(), 'El mensaje de negocio debe citar el CCT del plantel donde ya es vigente.');
        }

        $this->assertDatabaseMissing('historial_directores_plantel', [
            'curp' => self::CURP_A,
            'clave_plantel' => self::PLANTEL_DOS,
        ]);

        // Un segundo director cierra el periodo del anterior y conserva la fila histórica.
        $designacionB = $directores->designar(self::PLANTEL_UNO, self::CURP_B, $this->opcionesDirector(self::CORREO_B, 'BEATRIZ'));
        $this->assertSame('designado', $designacionB['accion']);

        $periodoAnterior = DB::table('historial_directores_plantel')
            ->where('curp', self::CURP_A)
            ->where('clave_plantel', self::PLANTEL_UNO)
            ->first();

        $this->assertNotNull($periodoAnterior, 'El periodo histórico no debe borrarse.');
        $this->assertSame('CONC', $periodoAnterior->codigo_estado);
        $this->assertSame(now()->toDateString(), (string) $periodoAnterior->fecha_fin);

        $this->assertDatabaseHas('historial_directores_plantel', [
            'curp' => self::CURP_B,
            'clave_plantel' => self::PLANTEL_UNO,
            'codigo_estado' => 'ACT',
            'fecha_fin' => null,
        ]);

        $this->assertSame(2, DB::table('historial_directores_plantel')->where('clave_plantel', self::PLANTEL_UNO)->count());
        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => self::PLANTEL_UNO,
            'curp_director_actual' => self::CURP_B,
        ]);
        $this->assertSame(self::CURP_B, $directores->directorVigente(self::PLANTEL_UNO)?->curp);

        // Ratificar al director vigente no crea filas nuevas ni cuentas nuevas.
        $ratificacion = $directores->designar(self::PLANTEL_UNO, self::CURP_B, $this->opcionesDirector(self::CORREO_B, 'BEATRIZ'));
        $this->assertSame('sin_cambios', $ratificacion['accion']);
        $this->assertFalse($ratificacion['cuenta_creada']);
        $this->assertSame(2, DB::table('historial_directores_plantel')->where('clave_plantel', self::PLANTEL_UNO)->count());
        $this->assertSame(1, DB::table('cuentas_acceso')->where('curp', self::CURP_B)->count());
    }

    public function test_cerrar_periodo_vigente_concluye_el_mandato_de_forma_logica(): void
    {
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');

        $directores = $this->servicioDirectores();
        $directores->designar(self::PLANTEL_UNO, self::CURP_A, $this->opcionesDirector(self::CORREO_A));

        $this->assertNotNull($directores->directorVigente(self::PLANTEL_UNO));

        $directores->cerrarPeriodoVigente(self::PLANTEL_UNO);

        $this->assertNull($directores->directorVigente(self::PLANTEL_UNO));

        $periodo = DB::table('historial_directores_plantel')
            ->where('clave_plantel', self::PLANTEL_UNO)
            ->where('curp', self::CURP_A)
            ->first();

        $this->assertNotNull($periodo, 'El cierre debe ser lógico, la fila permanece.');
        $this->assertSame('CONC', $periodo->codigo_estado);
        $this->assertSame(now()->toDateString(), (string) $periodo->fecha_fin);
    }

    // ---------------------------------------------------------------------
    // Inscripción con director responsable
    // ---------------------------------------------------------------------

    public function test_inscribir_con_director_delega_designacion_y_guarda_curp_responsable(): void
    {
        $this->crearConvocatoria(self::CONVOCATORIA_A);
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');

        $servicio = $this->servicioInscripcion();

        $resultado = $servicio->inscribir(
            self::CONVOCATORIA_A,
            self::PLANTEL_UNO,
            ['calle_y_numero' => 'CALLE DIRECTOR 742'],
            ['curp' => self::CURP_A] + $this->opcionesDirector(self::CORREO_A)
        );

        $this->assertSame('PROP', $resultado['estado']);
        $this->assertNotNull($resultado['director']);
        $this->assertSame('designado', $resultado['director']['accion']);

        $participacion = $servicio->participacion(self::CONVOCATORIA_A, self::PLANTEL_UNO);
        $this->assertNotNull($participacion);
        $this->assertSame(self::CURP_A, $participacion->curp_director_responsable);
        $this->assertSame('ANA PRUEBA DIRECTORA', $participacion->nombre_director);
        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => self::PLANTEL_UNO,
            'curp_director_actual' => self::CURP_A,
        ]);
    }

    public function test_correo_duplicado_en_director_aborta_la_transaccion_completa(): void
    {
        $this->crearConvocatoria(self::CONVOCATORIA_A);
        $this->crearConvocatoria(self::CONVOCATORIA_B);
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');
        $this->crearPlantel(self::PLANTEL_DOS, 'PLANTEL TST DOS');

        $servicio = $this->servicioInscripcion();

        $servicio->inscribir(
            self::CONVOCATORIA_A,
            self::PLANTEL_UNO,
            [],
            ['curp' => self::CURP_A] + $this->opcionesDirector(self::CORREO_A)
        );

        try {
            $servicio->inscribir(
                self::CONVOCATORIA_B,
                self::PLANTEL_DOS,
                [],
                ['curp' => self::CURP_B] + $this->opcionesDirector(self::CORREO_A, 'BEATRIZ')
            );
            $this->fail('Se esperaba DomainException por correo institucional duplicado.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('ya está registrado', $excepcion->getMessage());
            $this->assertStringNotContainsString('SQLSTATE', $excepcion->getMessage(), 'Nunca debe filtrarse un error SQL crudo.');
            $this->assertStringNotContainsString('Duplicate entry', $excepcion->getMessage());
        }

        // Rollback total: no debe quedar pivote, configuración ni persona a medias.
        $this->assertSame(0, DB::table('convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', self::CONVOCATORIA_B)
            ->where('clave_plantel', self::PLANTEL_DOS)
            ->count());
        $this->assertSame(0, DB::table('planteles_configuracion')->where('clave_plantel', self::PLANTEL_DOS)->count());
        $this->assertSame(0, DB::table('personas')->where('curp', self::CURP_B)->count());
    }

    // ---------------------------------------------------------------------
    // Validación y baja lógica de la participación
    // ---------------------------------------------------------------------

    public function test_validar_y_dar_de_baja_son_cambios_logicos_de_estado(): void
    {
        $this->crearConvocatoria(self::CONVOCATORIA_A);
        $this->crearConvocatoria(self::CONVOCATORIA_B);
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');

        $admin = User::query()->where('codigo_rol', 'ADM')->firstOrFail();
        $servicio = $this->servicioInscripcion();

        $servicio->inscribir(self::CONVOCATORIA_A, self::PLANTEL_UNO);

        $servicio->validar(self::CONVOCATORIA_A, self::PLANTEL_UNO, $admin->curp);

        $validada = $servicio->participacion(self::CONVOCATORIA_A, self::PLANTEL_UNO);
        $this->assertNotNull($validada);
        $this->assertSame('CONF', $validada->codigo_estado);
        $this->assertNotNull($validada->fecha_validacion);
        $this->assertSame($admin->curp, $validada->curp_valido_por);

        $servicio->darDeBaja(self::CONVOCATORIA_A, self::PLANTEL_UNO, $admin->curp, 'Baja por duplicidad de sede');

        $baja = $servicio->participacion(self::CONVOCATORIA_A, self::PLANTEL_UNO);
        $this->assertNotNull($baja);
        $this->assertSame('BAJA', $baja->codigo_estado);
        $this->assertStringContainsString('Baja por duplicidad de sede', (string) $baja->observaciones);
        $this->assertSame(
            1,
            DB::table('convocatoria_planteles_participantes')
                ->where('codigo_convocatoria', self::CONVOCATORIA_A)
                ->where('clave_plantel', self::PLANTEL_UNO)
                ->count(),
            'La baja es lógica: el pivote no se elimina.'
        );

        $this->expectException(DomainException::class);
        $servicio->darDeBaja(self::CONVOCATORIA_B, self::PLANTEL_UNO);
    }

    // ---------------------------------------------------------------------
    // Búsqueda de planteles y validaciones de negocio
    // ---------------------------------------------------------------------

    public function test_buscar_plantel_por_cct_y_por_nombre_con_su_subsistema(): void
    {
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');

        $servicio = $this->servicioInscripcion();

        $porCct = $servicio->buscarPlantel(self::PLANTEL_UNO);
        $this->assertCount(1, $porCct);
        $this->assertSame(self::PLANTEL_UNO, $porCct[0]['clave_plantel']);
        $this->assertSame('DGB', $porCct[0]['codigo_subsistema']);
        $this->assertNotEmpty($porCct[0]['nombre_subsistema'], 'La búsqueda debe resolver el nombre del subsistema.');
        $this->assertStringContainsString('Bachillerato', (string) $porCct[0]['nombre_subsistema']);

        $porNombre = $servicio->buscarPlantel('TST UNO');
        $this->assertNotEmpty($porNombre);
        $this->assertContains(self::PLANTEL_UNO, array_column($porNombre, 'clave_plantel'));

        $this->assertSame([], $servicio->buscarPlantel('   '));
        $this->assertSame([], $servicio->buscarPlantel('CLAVE-QUE-NO-EXISTE-9999'));
    }

    public function test_validaciones_de_negocio_para_plantel_convocatoria_y_curp_invalidos(): void
    {
        $this->crearConvocatoria(self::CONVOCATORIA_A);
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL TST UNO');

        $directores = $this->servicioDirectores();
        $servicio = $this->servicioInscripcion();

        try {
            $directores->designar('18TST9999X', self::CURP_A, $this->opcionesDirector(self::CORREO_A));
            $this->fail('Se esperaba DomainException por plantel inexistente.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('no existe', $excepcion->getMessage());
        }

        try {
            $directores->designar(self::PLANTEL_UNO, 'CURP-CORTA', $this->opcionesDirector(self::CORREO_A));
            $this->fail('Se esperaba DomainException por CURP inválida.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('18 caracteres', $excepcion->getMessage());
        }

        try {
            $servicio->inscribir('CONVOCATORIA-INEXISTENTE', self::PLANTEL_UNO);
            $this->fail('Se esperaba DomainException por convocatoria inexistente.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('no existe', $excepcion->getMessage());
        }

        try {
            $servicio->validar(self::CONVOCATORIA_A, self::PLANTEL_UNO, 'ADMI010101HNNSXX01');
            $this->fail('Se esperaba DomainException al validar una participación inexistente.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('no está inscrito', $excepcion->getMessage());
        }
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function servicioDirectores(): DirectorPlantelService
    {
        return new DirectorPlantelService();
    }

    private function servicioInscripcion(): InscripcionPlantelConvocatoriaService
    {
        return new InscripcionPlantelConvocatoriaService($this->servicioDirectores());
    }

    /**
     * @return array<string, mixed>
     */
    private function opcionesDirector(string $correo, string $nombre = 'ANA'): array
    {
        return [
            'nombre' => $nombre,
            'primer_apellido' => 'PRUEBA',
            'segundo_apellido' => 'DIRECTORA',
            'correo' => $correo,
            'telefono' => '3115550001',
            'fecha_nacimiento' => '1985-01-01',
            'codigo_genero' => 'F',
            'oficio_designacion' => 'OF-EMS-TST-001',
        ];
    }

    public function test_actualizar_ubicacion_plantel_resuelve_catalogo_postal_y_sincroniza_configuracion(): void
    {
        $this->crearPlantel(self::PLANTEL_UNO, 'PLANTEL PRUEBA UBICACION');

        $detalle = DB::table('vista_consulta_codigo_postal')
            ->whereNotNull('id_asentamiento')
            ->whereNotNull('codigo_postal')
            ->first();

        $this->assertNotNull($detalle, 'El catálogo postal debe tener asentamientos para la prueba.');

        $resultado = app(InscripcionPlantelConvocatoriaService::class)
            ->actualizarUbicacionPlantel(
                self::PLANTEL_UNO,
                (string) $detalle->codigo_postal,
                (string) $detalle->id_asentamiento,
            );

        $this->assertSame((string) $detalle->codigo_postal, $resultado['codigo_postal']);
        $this->assertSame((string) $detalle->id_asentamiento, $resultado['id_asentamiento']);
        $this->assertNotEmpty($resultado['municipio']);
        $this->assertNotEmpty($resultado['estado']);

        $this->assertDatabaseHas('planteles_medio_superior', [
            'clave_plantel' => self::PLANTEL_UNO,
            'codigo_postal' => (string) $detalle->codigo_postal,
            'id_asentamiento' => (string) $detalle->id_asentamiento,
        ]);

        $this->assertDatabaseHas('planteles_configuracion', [
            'clave_plantel' => self::PLANTEL_UNO,
            'codigo_postal' => (string) $detalle->codigo_postal,
            'id_asentamiento' => (string) $detalle->id_asentamiento,
        ]);
    }

    private function crearPlantel(string $clavePlantel, string $nombre): void
    {
        DB::table('planteles_medio_superior')->insert([
            'clave_plantel' => $clavePlantel,
            'codigo_subsistema' => 'DGB',
            'nombre' => $nombre,
            'codigo_postal' => '63000',
            'id_asentamiento' => '01X8N',
            'activo' => 1,
            'participa_evento' => 1,
            'tipo_sostenimiento' => 'PUBLICO',
        ]);
    }

    private function crearConvocatoria(string $codigoConvocatoria): void
    {
        DB::table('convocatorias')->insert([
            'codigo_convocatoria' => $codigoConvocatoria,
            'nombre' => 'Convocatoria de prueba ' . $codigoConvocatoria,
            'anio' => 2027,
            'fecha_inicio_inscripcion' => '2027-01-10',
            'fecha_cierre_inscripcion' => '2027-02-10',
            'fecha_evento' => '2027-05-20',
            'activo' => 1,
        ]);
    }
}
