<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Examen;
use App\Models\PlantelMedioSuperior;
use App\Services\PerfilPsicometricoIntegralService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Pla120RemediacionIntegralTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Valida que las llamadas a Stored Procedures se ejecuten con el número exacto
     * de parámetros sin provocar error SQLSTATE[42000] (Incorrect number of arguments).
     */
    public function test_stored_procedures_argumentos_exactos(): void
    {
        // 1. sp_guardar_aspirante_persona (13 parámetros)
        $curpTest = 'TEST010101HNNSAL99';
        DB::statement('CALL sp_guardar_aspirante_persona(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $curpTest,
            'JUAN',
            'PEREZ',
            'LOPEZ',
            null,
            null,
            '3111234567',
            'test.aspirante@nortenayarit.tecnm.mx',
            null,
            null,
            null,
            null,
            null
        ]);

        $persona = DB::table('personas')->where('curp', $curpTest)->first();
        $this->assertNotNull($persona);
        $this->assertSame('JUAN', $persona->nombre);

        // 2. sp_crear_cuenta_director (5 parámetros: curp, correo, contrasena_hash, token_activacion, fecha_expiracion)
        $curpDirector = 'DIRT010101HNNSAL99';
        DB::statement('CALL sp_guardar_aspirante_persona(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $curpDirector,
            'CARLOS',
            'DIRECTOR',
            'PRUEBA',
            null,
            null,
            '3117654321',
            'director.test@nortenayarit.tecnm.mx',
            null,
            null,
            null,
            null,
            null
        ]);

        DB::statement('CALL sp_crear_cuenta_director(?, ?, ?, ?, ?)', [
            $curpDirector,
            'director.test@nortenayarit.tecnm.mx',
            bcrypt('ClaveSegura123!'),
            'TOKEN_ACTIVACION_64_CHARS_PLA120_OK',
            now()->addDays(7)->toDateTimeString()
        ]);

        $cuentaDir = DB::table('cuentas_acceso')->where('curp', $curpDirector)->first();
        $this->assertNotNull($cuentaDir);
        $this->assertSame('DIR_PLANT', $cuentaDir->codigo_rol);

        // 3. sp_rbac_asignar_perfil_usuario (4 parámetros)
        $curpAdmin = DB::table('cuentas_acceso')->where('codigo_rol', 'ADM')->value('curp');
        $this->assertNotNull($curpAdmin);

        DB::statement('CALL sp_rbac_asignar_perfil_usuario(?, ?, ?, ?)', [
            $curpAdmin,
            $curpDirector,
            'PERFIL_DIRECTOR_EMS',
            1
        ]);

        $perfilAsignado = DB::table('usuario_perfiles')
            ->where('curp', $curpDirector)
            ->where('codigo_perfil', 'PERFIL_DIRECTOR_EMS')
            ->first();
        $this->assertNotNull($perfilAsignado);

        // 4. sp_asociar_eje_inscripcion (3 parámetros)
        $inscripcion = DB::table('inscripciones')->first();
        $eje = DB::table('cat_ejes_conocimiento')->first();
        if ($inscripcion && $eje) {
            DB::statement('CALL sp_asociar_eje_inscripcion(?, ?, ?)', [
                $inscripcion->folio_inscripcion,
                $eje->codigo_eje,
                null
            ]);

            $asociado = DB::table('inscripciones_ejes')
                ->where('folio_inscripcion', $inscripcion->folio_inscripcion)
                ->where('codigo_eje', $eje->codigo_eje)
                ->exists();
            $this->assertTrue($asociado);
        }
    }

    /**
     * Valida que las rutas de API y RBAC requieran autenticación real y rechacen
     * la suplantación por headers o parámetros arbitrarios (X-User-Curp).
     */
    public function test_blindaje_api_rbac_y_rutas_protegidas(): void
    {
        // 1. PUT /api/personas/mi-perfil sin autenticación debe retornar 401
        $res = $this->putJson('/api/personas/mi-perfil', [
            'nombre' => 'Intruso'
        ]);
        $this->assertTrue(in_array($res->status(), [401, 302]), 'PUT /api/personas/mi-perfil debe requerir auth:api');

        // 2. Intento de creación en RBAC con X-User-Curp sin autenticar debe ser 401
        $resRbac = $this->withHeaders([
            'X-User-Curp' => 'ADMN010101HNNSAL01'
        ])->postJson('/api/rbac/roles', [
            'codigo_rol' => 'ROL_HACK',
            'nombre' => 'Rol Hack'
        ]);
        $this->assertSame(401, $resRbac->status(), 'RbacGestionController no debe aceptar X-User-Curp sin estar autenticado');

        // 3. /dashboard/banco-reactivos/listar debe requerir autenticación
        $resBanco = $this->get('/dashboard/banco-reactivos/listar');
        $this->assertTrue(in_array($resBanco->status(), [302, 401]), 'Ruta banco-reactivos debe requerir login');

        // 4. /institucional/perfil debe requerir autenticación
        $resInst = $this->get('/institucional/perfil');
        $this->assertTrue(in_array($resInst->status(), [302, 401]), 'Ruta institucional/perfil debe requerir login');
    }

    /**
     * Valida que la relación Eloquent en Examen use examenesReactivos()
     * y que PlantelMedioSuperior use codigo_subsistema correctamente.
     */
    public function test_modelos_eloquent_relaciones_y_columnas_reales(): void
    {
        $examen = Examen::first();
        if ($examen) {
            $count = $examen->examenesReactivos()->count();
            $this->assertIsInt($count);
        }

        $plantel = PlantelMedioSuperior::first();
        if ($plantel) {
            $this->assertNotEmpty($plantel->codigo_subsistema);
            $this->assertNotNull($plantel->subsistema);
        }
    }

    /**
     * Valida que el servicio psicométrico integral haya erradicado el término 'IQ'/'CI'
     * y utilice 'resolucion_practica'.
     */
    public function test_perfil_psicometrico_terminologia_resolucion_practica(): void
    {
        $servicio = app(PerfilPsicometricoIntegralService::class);
        $alumno = DB::table('alumnos')->first();
        if ($alumno) {
            $perfil = $servicio->calcularPerfilIntegral($alumno->curp);
            $this->assertIsArray($perfil);
            $this->assertArrayHasKey('resolucion_practica', $perfil, 'Debe incluir la clave resolucion_practica');
            $this->assertArrayNotHasKey('ci', $perfil, 'No debe existir la clave ci');
            $this->assertArrayNotHasKey('iq', $perfil, 'No debe existir la clave iq');
        }
    }

    /**
     * Valida que las contraseñas nunca se almacenen en texto plano
     * y que el campo plain_password no exista en la tabla cuentas_acceso.
     */
    public function test_cero_contrasenas_en_texto_plano_y_cero_plain_password(): void
    {
        $columnas = DB::getSchemaBuilder()->getColumnListing('cuentas_acceso');
        $this->assertNotContains('plain_password', $columnas, 'La tabla cuentas_acceso no debe tener la columna plain_password');

        $passwords = DB::table('cuentas_acceso')->limit(50)->pluck('contrasena_hash');
        foreach ($passwords as $pwd) {
            if ($pwd !== null) {
                $esHash = str_starts_with($pwd, '$2y$') || str_starts_with($pwd, '$argon2');
                $this->assertTrue($esHash, 'Toda contraseña debe estar hasheada con Bcrypt o Argon2');
            }
        }
    }

    /**
     * Valida que no existan claves autoincrementales en las tablas del dominio institucional.
     */
    public function test_cero_claves_autoincrementales_en_tablas_principales(): void
    {
        $tablas = [
            'personas',
            'cuentas_acceso',
            'planteles_medio_superior',
            'cat_subsistemas',
            'cat_ejes_conocimiento',
            'reactivos',
            'examenes',
            'inscripciones'
        ];

        foreach ($tablas as $tabla) {
            $columnasAutoincrement = DB::select("
                SELECT COLUMN_NAME
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND EXTRA LIKE '%auto_increment%'
            ", [$tabla]);

            $this->assertEmpty(
                $columnasAutoincrement,
                "La tabla {$tabla} no debe tener columnas autoincrementales."
            );
        }
    }
}
