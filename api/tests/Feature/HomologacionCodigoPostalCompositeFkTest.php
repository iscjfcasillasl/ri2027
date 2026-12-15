<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Directiva de Arquitectura, Base de Datos y UI: Manejo de Domicilios (PLA-058 / PLA-070)
 *
 * Valida:
 * 1. Homologación de nomenclatura: 'codigo_postal' estandarizado; 'id_cp' eliminado.
 * 2. Entidad codigos_postales con columna codigo_postal NOT NULL.
 * 3. Entidad asentamientos con PRIMARY KEY compuesta (id_asentamiento, codigo_postal) NOT NULL.
 * 4. Relación foránea compuesta en perfil_institucional_itnn y planteles_medio_superior hacia asentamientos.
 * 5. Integridad referencial activa: parejas inválidas son rechazadas por la BD.
 * 6. Estandarización de interfaz UI: vista Perfil Institucional usa componente_cp_asentamiento.
 */
class HomologacionCodigoPostalCompositeFkTest extends TestCase
{
    /**
     * Test 1: Homologación de nomenclatura: codigo_postal en codigos_postales y asentamientos, sin id_cp.
     */
    public function test_columna_codigo_postal_homologada_sin_id_cp(): void
    {
        $dbName = config('database.connections.mysql.database');

        $columnasCp = DB::select("
            SELECT COLUMN_NAME, IS_NULLABLE 
            FROM information_schema.COLUMNS 
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'codigos_postales'
        ", [$dbName]);

        $nombresCp = array_column($columnasCp, 'COLUMN_NAME');
        $this->assertContains('codigo_postal', $nombresCp, 'codigos_postales debe tener columna codigo_postal.');
        $this->assertNotContains('id_cp', $nombresCp, 'codigos_postales NO debe tener columna id_cp.');

        $colCpInfo = collect($columnasCp)->firstWhere('COLUMN_NAME', 'codigo_postal');
        $this->assertEquals('NO', $colCpInfo->IS_NULLABLE, 'codigo_postal en codigos_postales debe ser NOT NULL.');

        $columnasAsenta = DB::select("
            SELECT COLUMN_NAME, IS_NULLABLE 
            FROM information_schema.COLUMNS 
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'asentamientos'
        ", [$dbName]);

        $nombresAsenta = array_column($columnasAsenta, 'COLUMN_NAME');
        $this->assertContains('codigo_postal', $nombresAsenta, 'asentamientos debe tener columna codigo_postal.');
        $this->assertNotContains('id_cp', $nombresAsenta, 'asentamientos NO debe tener columna id_cp.');

        $colAsentaCpInfo = collect($columnasAsenta)->firstWhere('COLUMN_NAME', 'codigo_postal');
        $this->assertEquals('NO', $colAsentaCpInfo->IS_NULLABLE, 'codigo_postal en asentamientos debe ser NOT NULL.');
    }

    /**
     * Test 2: asentamientos tiene clave primaria compuesta (id_asentamiento, codigo_postal).
     */
    public function test_asentamientos_tiene_clave_primaria_compuesta(): void
    {
        $dbName = config('database.connections.mysql.database');

        $pkColumns = DB::select("
            SELECT kcu.COLUMN_NAME, kcu.ORDINAL_POSITION
            FROM information_schema.TABLE_CONSTRAINTS tc
            JOIN information_schema.KEY_COLUMN_USAGE kcu
              ON tc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
             AND tc.TABLE_SCHEMA = kcu.TABLE_SCHEMA
             AND tc.TABLE_NAME = kcu.TABLE_NAME
            WHERE tc.TABLE_SCHEMA = ?
              AND tc.TABLE_NAME = 'asentamientos'
              AND tc.CONSTRAINT_TYPE = 'PRIMARY KEY'
            ORDER BY kcu.ORDINAL_POSITION
        ", [$dbName]);

        $columnas = array_map(fn($r) => $r->COLUMN_NAME, $pkColumns);
        $this->assertEquals(['id_asentamiento', 'codigo_postal'], $columnas, 'La PK de asentamientos debe ser compuesta (id_asentamiento, codigo_postal).');
    }

    /**
     * Test 3: perfil_institucional_itnn tiene clave foránea compuesta hacia asentamientos.
     */
    public function test_perfil_institucional_itnn_tiene_clave_foranea_compuesta(): void
    {
        $dbName = config('database.connections.mysql.database');

        $fkColumns = DB::select("
            SELECT 
                kcu.COLUMN_NAME, 
                kcu.REFERENCED_TABLE_NAME, 
                kcu.REFERENCED_COLUMN_NAME
            FROM information_schema.KEY_COLUMN_USAGE kcu
            WHERE kcu.TABLE_SCHEMA = ?
              AND kcu.TABLE_NAME = 'perfil_institucional_itnn'
              AND kcu.CONSTRAINT_NAME = 'fk_perfil_inst_asentamiento_cp'
            ORDER BY kcu.ORDINAL_POSITION
        ", [$dbName]);

        $this->assertCount(2, $fkColumns, 'La FK fk_perfil_inst_asentamiento_cp debe ser compuesta de 2 columnas.');
        $this->assertEquals('id_asentamiento', $fkColumns[0]->COLUMN_NAME);
        $this->assertEquals('asentamientos', $fkColumns[0]->REFERENCED_TABLE_NAME);
        $this->assertEquals('id_asentamiento', $fkColumns[0]->REFERENCED_COLUMN_NAME);

        $this->assertEquals('codigo_postal', $fkColumns[1]->COLUMN_NAME);
        $this->assertEquals('asentamientos', $fkColumns[1]->REFERENCED_TABLE_NAME);
        $this->assertEquals('codigo_postal', $fkColumns[1]->REFERENCED_COLUMN_NAME);
    }

    /**
     * Test 4: planteles_medio_superior tiene clave foránea compuesta hacia asentamientos.
     */
    public function test_planteles_medio_superior_tiene_clave_foranea_compuesta(): void
    {
        $dbName = config('database.connections.mysql.database');

        $fkColumns = DB::select("
            SELECT 
                kcu.COLUMN_NAME, 
                kcu.REFERENCED_TABLE_NAME, 
                kcu.REFERENCED_COLUMN_NAME
            FROM information_schema.KEY_COLUMN_USAGE kcu
            WHERE kcu.TABLE_SCHEMA = ?
              AND kcu.TABLE_NAME = 'planteles_medio_superior'
              AND kcu.CONSTRAINT_NAME = 'fk_planteles_ems_asentamiento_cp'
            ORDER BY kcu.ORDINAL_POSITION
        ", [$dbName]);

        $this->assertCount(2, $fkColumns, 'La FK fk_planteles_ems_asentamiento_cp debe ser compuesta de 2 columnas.');
        $this->assertEquals('id_asentamiento', $fkColumns[0]->COLUMN_NAME);
        $this->assertEquals('asentamientos', $fkColumns[0]->REFERENCED_TABLE_NAME);
        $this->assertEquals('id_asentamiento', $fkColumns[0]->REFERENCED_COLUMN_NAME);

        $this->assertEquals('codigo_postal', $fkColumns[1]->COLUMN_NAME);
        $this->assertEquals('asentamientos', $fkColumns[1]->REFERENCED_TABLE_NAME);
        $this->assertEquals('codigo_postal', $fkColumns[1]->REFERENCED_COLUMN_NAME);
    }

    /**
     * Test 5: La integridad referencial compuesta rechaza combinaciones inválidas en perfil institucional.
     */
    public function test_integridad_referencial_compuesta_rechaza_combinaciones_invalidas(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();

        // Enviar id_asentamiento existente pero con codigo_postal discordante que no forme pareja en asentamientos
        $response = $this->actingAs($admin)->postJson('/institucional/perfil/guardar', [
            'nombre_oficial'       => 'Instituto Tecnológico del Norte de Nayarit',
            'nombre_corto'         => 'ITNN',
            'subsistema'           => 'TecNM',
            'tipo_institucion'     => 'Educación Superior',
            'lema'                 => 'Ciencia y Tecnología para el Desarrollo',
            'sitio_web'            => 'https://nortenayarit.tecnm.mx',
            'correo_institucional' => 'contacto@nortenayarit.tecnm.mx',
            'telefono_principal'   => '3192330440',
            'calle'                => 'Carretera Ruiz - San Pedro',
            'numero_exterior'      => 'Km 3.5',
            'colonia_comunidad'    => 'Colonia Inexistente',
            'municipio'            => 'Ruiz',
            'estado'               => 'Nayarit',
            'codigo_postal'        => '00000', // CP discordante
            'id_asentamiento'      => '01Y80',
            'director_nombre'      => 'M.C. Director Prueba',
            'director_cargo'       => 'Director General',
            'director_correo'      => 'director@nortenayarit.tecnm.mx',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['id_asentamiento']);
    }

    /**
     * Test 6: La vista Perfil Institucional contiene el componente unificado SEPOMEX (<x-buscador-domicilio-sepomex>).
     */
    public function test_vista_perfil_institucional_contiene_componente_cp_asentamiento(): void
    {
        $admin = User::where('codigo_rol', 'ADM')->first();

        $response = $this->actingAs($admin)->get('/institucional/perfil');

        $response->assertStatus(200);
        $contenido = $response->getContent();

        $this->assertStringContainsString('data-ri-sepomex-root="1"', $contenido);
        $this->assertStringContainsString('data-sepomex-prefix="itnn_perfil"', $contenido);
        $this->assertStringContainsString('id="itnn_perfil_id_asentamiento"', $contenido);
        $this->assertStringContainsString('id="itnn_perfil_codigo_postal"', $contenido);
        $this->assertStringContainsString('id="itnn_perfil_colonia"', $contenido);
        $this->assertStringContainsString('Búsqueda Unificada SEPOMEX', $contenido);
    }
}
