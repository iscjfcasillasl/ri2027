<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\AuditoriaAtomicaService;
use App\Services\Planteles\CoordinadorPlantelService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PDO;
use Tests\TestCase;

/**
 * PLA-059 · Fase 4b — Integración de servicios a la auditoría atómica.
 *
 * Cada prueba corre dentro de una transacción (DatabaseTransactions); los SPs
 * de auditoría no hacen COMMIT explícito, por lo que el rollback deja intacta
 * la cadena histórica de 793 eventos.
 */
class IntegracionAuditoriaAtomica5FNTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::query()->where('codigo_rol', 'ADM')->firstOrFail();
    }

    public function test_guardar_perfil_genera_evento_atomico_con_detalle_y_cadena_valida(): void
    {
        $lemaNuevo = 'Lema atómico 4B ' . Str::random(8);

        $response = $this->actingAs($this->admin)->postJson('/institucional/perfil/guardar', [
            'nombre_oficial'       => 'Tecnológico Nacional de México - Instituto Tecnológico del Norte de Nayarit',
            'nombre_corto'         => 'ITNN',
            'subsistema'           => 'TecNM',
            'tipo_institucion'     => 'Educación Superior',
            'lema'                 => $lemaNuevo,
            'sitio_web'            => 'https://nortenayarit.tecnm.mx',
            'correo_institucional' => 'contacto@nortenayarit.tecnm.mx',
            'telefono_principal'   => '3192330440',
            'calle'                => 'Carretera Ruiz - San Pedro',
            'numero_exterior'      => 'Km 3.5',
            'colonia_comunidad'    => 'El Venado',
            'municipio'            => 'Ruiz',
            'estado'               => 'Nayarit',
            'codigo_postal'        => '63400',
            'director_nombre'      => 'M.C. Dirección ITNN',
            'director_cargo'       => 'Director del ITNN',
            'director_correo'      => 'direccion@nortenayarit.tecnm.mx',
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $evento = DB::table('auditoria_eventos_atomicos')
            ->where('entidad_afectada', 'perfil_institucional_itnn')
            ->orderByDesc('fecha_micro')
            ->orderByDesc('id_evento')
            ->first();

        $this->assertNotNull($evento, 'Guardar perfil debe crear un evento atómico.');
        $this->assertSame('UPDATE', (string) $evento->codigo_tipo_operacion);
        $this->assertSame($this->admin->curp, (string) $evento->curp_actor);
        $this->assertNotNull($evento->ip_actor);
        $this->assertNotNull($evento->user_agent);

        $detalle = DB::table('auditoria_evento_campos')
            ->where('id_evento', $evento->id_evento)
            ->where('nombre_campo', 'lema')
            ->first();

        $this->assertNotNull($detalle, 'El evento debe incluir el campo lema modificado.');
        $this->assertSame($lemaNuevo, (string) $detalle->valor_nuevo);

        $verificacion = DB::select('CALL sp_verificar_cadena_auditoria()');
        $this->assertSame(1, (int) $verificacion[0]->cadena_valida);
    }

    public function test_cambio_de_preferencia_genera_evento_atomico(): void
    {
        $actual = DB::select('CALL sp_obtener_preferencias_usuario(?)', [$this->admin->curp]);
        $temaAnterior = (string) ($actual[0]->codigo_modo_tema ?? 'system');
        $temaNuevo = $temaAnterior === 'dark' ? 'light' : 'dark';

        $response = $this->actingAs($this->admin, 'web')->postJson('/usuario/preferencias', [
            'theme_mode' => $temaNuevo,
            'sidebar_collapsed' => true,
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $evento = DB::table('auditoria_eventos_atomicos')
            ->where('entidad_afectada', 'preferencias_usuario')
            ->orderByDesc('fecha_micro')
            ->orderByDesc('id_evento')
            ->first();

        $this->assertNotNull($evento, 'Cambiar preferencias debe crear un evento atómico.');
        $this->assertSame('UPDATE', (string) $evento->codigo_tipo_operacion);
        $this->assertSame($this->admin->curp, (string) $evento->curp_actor);
        $this->assertSame($this->admin->curp, (string) $evento->clave_primaria_valor);

        $detalle = DB::table('auditoria_evento_campos')
            ->where('id_evento', $evento->id_evento)
            ->where('nombre_campo', 'codigo_modo_tema')
            ->first();

        $this->assertNotNull($detalle);
        $this->assertSame($temaNuevo, (string) $detalle->valor_nuevo);
    }

    public function test_banco_reactivo_genera_evento_ademas_de_bitacora_legacy(): void
    {
        $reactivo = DB::table('reactivos')->orderBy('clave_reactivo')->first();
        $this->assertNotNull($reactivo, 'Debe existir al menos un reactivo STEM para la prueba.');

        $clave = (string) $reactivo->clave_reactivo;
        $planteamiento = 'Planteamiento atómico 4B ' . Str::random(8);

        $response = $this->actingAs($this->admin)->postJson(
            "/dashboard/banco-reactivos/{$clave}/actualizar",
            [
                'seccion' => 'stem',
                'planteamiento' => $planteamiento,
                'activo' => true,
            ]
        );

        $response->assertStatus(200)->assertJson(['success' => true]);

        // La bitácora legacy se conserva por compatibilidad.
        $this->assertDatabaseHas('bitacora_auditoria_sistema', [
            'nombre_tabla' => 'reactivos',
            'tipo_operacion' => 'EDICION_REACTIVO_CALIENTE',
            'clave_primaria_nueva' => $clave,
        ]);

        $evento = DB::table('auditoria_eventos_atomicos')
            ->where('entidad_afectada', 'reactivos')
            ->where('clave_primaria_valor', $clave)
            ->orderByDesc('fecha_micro')
            ->orderByDesc('id_evento')
            ->first();

        $this->assertNotNull($evento, 'La edición del reactivo debe crear un evento atómico.');
        $this->assertSame($this->admin->curp, (string) $evento->curp_actor);

        $detalle = DB::table('auditoria_evento_campos')
            ->where('id_evento', $evento->id_evento)
            ->where('nombre_campo', 'planteamiento')
            ->first();

        $this->assertNotNull($detalle);
        $this->assertSame($planteamiento, (string) $detalle->valor_nuevo);
    }

    public function test_coordinador_genera_evento_ademas_de_bitacora_legacy(): void
    {
        $curpAlumno = 'TSTA020202HNNRRA02';
        $folio = 'TEST-4B-COORD-INS-01';
        $curpCoordinador = 'TSTC020202HNNRRC02';
        $clavePlantel = '18DIT0001A';

        DB::table('personas')->insertOrIgnore([
            'curp' => $curpAlumno,
            'nombre' => 'ALUMNO',
            'primer_apellido' => 'AUDITORIA',
            'segundo_apellido' => '4B',
        ]);
        DB::table('alumnos')->insertOrIgnore([
            'curp' => $curpAlumno,
            'semestre' => 6,
            'promedio_general' => 9.0,
        ]);
        DB::table('inscripciones')->insertOrIgnore([
            'folio_inscripcion' => $folio,
            'curp_alumno' => $curpAlumno,
            'clave_plantel' => $clavePlantel,
            'codigo_convocatoria' => 'CONV2027',
            'codigo_estado' => 'IR',
        ]);

        DB::table('personas')->insertOrIgnore([
            'curp' => $curpCoordinador,
            'nombre' => 'COORDINADOR',
            'primer_apellido' => 'AUDITORIA',
            'segundo_apellido' => '4B',
        ]);
        DB::table('plantel_coordinadores')->insertOrIgnore([
            'clave_plantel' => $clavePlantel,
            'curp_coordinador' => $curpCoordinador,
            'fecha_inicio' => now()->toDateString(),
            'fecha_fin' => null,
            'codigo_estado' => 'ACT',
        ]);

        $resultado = (new CoordinadorPlantelService())->validarInscripcion($folio, $curpCoordinador);

        $this->assertSame('CONF', $resultado['estado']);

        // La bitácora legacy se conserva por compatibilidad.
        $this->assertDatabaseHas('bitacora_auditoria_sistema', [
            'nombre_tabla' => 'inscripciones',
            'tipo_operacion' => 'VALIDACION_COORDINADOR_PLANTEL',
            'clave_primaria_nueva' => $folio,
        ]);

        $evento = DB::table('auditoria_eventos_atomicos')
            ->where('entidad_afectada', 'inscripciones')
            ->where('clave_primaria_valor', $folio)
            ->orderByDesc('fecha_micro')
            ->orderByDesc('id_evento')
            ->first();

        $this->assertNotNull($evento, 'La validación del coordinador debe crear un evento atómico.');
        $this->assertSame($curpCoordinador, (string) $evento->curp_actor);

        $detalle = DB::table('auditoria_evento_campos')
            ->where('id_evento', $evento->id_evento)
            ->where('nombre_campo', 'codigo_estado')
            ->first();

        $this->assertNotNull($detalle);
        $this->assertSame('IR', (string) $detalle->valor_anterior);
        $this->assertSame('CONF', (string) $detalle->valor_nuevo);
    }

    public function test_lock_no_disponible_no_inserta_evento(): void
    {
        $config = (array) config('database.connections.mysql');
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['host'] ?? '127.0.0.1',
            $config['port'] ?? '3306',
            $config['database'] ?? 'reto_iguanas'
        );

        try {
            $pdo = new PDO($dsn, $config['username'] ?? 'root', $config['password'] ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
        } catch (\Throwable) {
            $this->markTestSkipped('No fue posible abrir una segunda conexión para simular el lock.');
        }

        $baseEventos = DB::table('auditoria_eventos_atomicos')->count();
        $bloqueo = $pdo->query("SELECT GET_LOCK('reto_iguanas_auditoria', 0) AS bloqueo")->fetch(PDO::FETCH_OBJ);

        $this->assertSame(1, (int) ($bloqueo->bloqueo ?? 0), 'La conexión auxiliar debe tomar el lock.');

        try {
            try {
                app(AuditoriaAtomicaService::class)->registrarEvento(
                    'test_lock_auditoria_4b',
                    'UPDATE',
                    'LOCK-PK',
                    $this->admin->curp,
                    '127.0.0.1',
                    'PHPUnit',
                    'Este evento no debe registrarse'
                );

                $this->fail('El servicio debió lanzar DomainException cuando el lock no está disponible.');
            } catch (DomainException $excepcion) {
                $this->assertStringContainsStringIgnoringCase('lock', $excepcion->getMessage());
            }

            $this->assertSame($baseEventos, DB::table('auditoria_eventos_atomicos')->count());
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('reto_iguanas_auditoria')");
            $pdo = null;
        }

        $libre = DB::selectOne("SELECT IS_FREE_LOCK('reto_iguanas_auditoria') AS libre");
        $this->assertSame(1, (int) ($libre->libre ?? 0));
    }
}
