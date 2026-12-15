<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\PerfilInstitucionalService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-082 · Pruebas de Normalización 3NF/BCNF de perfil_institucional_itnn, CCT Oficial 18DIT0005W y Cero JSON.
 */
class NormalizacionPerfilInstitucionalItnnTest extends TestCase
{
    private const CCT_OFICIAL_ITNN = '18DIT0005W';

    /**
     * Test 1: La clave oficial del plantel sede ITNN es 18DIT0005W y existe en las tablas correspondientes.
     */
    public function test_perfil_institucional_itnn_tiene_clave_oficial_18dit0005w(): void
    {
        $this->assertSame(self::CCT_OFICIAL_ITNN, PerfilInstitucionalService::CLAVE_PLANTEL_ITNN);

        $plantel = DB::table('planteles_medio_superior')
            ->where('clave_plantel', self::CCT_OFICIAL_ITNN)
            ->first();
        $this->assertNotNull($plantel, 'El plantel ITNN debe existir con clave 18DIT0005W en planteles_medio_superior.');

        $perfil = DB::table('perfil_institucional_itnn')
            ->where('clave_plantel', self::CCT_OFICIAL_ITNN)
            ->first();
        $this->assertNotNull($perfil, 'El perfil institucional debe existir con clave 18DIT0005W en perfil_institucional_itnn.');
        $this->assertSame(self::CCT_OFICIAL_ITNN, $perfil->clave_plantel);
    }

    /**
     * Test 2: Se eliminaron las columnas geográficas redundantes (estado, municipio, colonia_comunidad) de perfil_institucional_itnn.
     */
    public function test_perfil_institucional_itnn_no_tiene_columnas_redundantes_geograficas(): void
    {
        $this->assertFalse(Schema::hasColumn('perfil_institucional_itnn', 'estado'));
        $this->assertFalse(Schema::hasColumn('perfil_institucional_itnn', 'municipio'));
        $this->assertFalse(Schema::hasColumn('perfil_institucional_itnn', 'colonia_comunidad'));

        // Solo conserva la dupla referencial (id_asentamiento, codigo_postal) y dirección atómica
        $this->assertTrue(Schema::hasColumn('perfil_institucional_itnn', 'id_asentamiento'));
        $this->assertTrue(Schema::hasColumn('perfil_institucional_itnn', 'codigo_postal'));
        $this->assertTrue(Schema::hasColumn('perfil_institucional_itnn', 'calle'));
        $this->assertTrue(Schema::hasColumn('perfil_institucional_itnn', 'numero_exterior'));
    }

    /**
     * Test 3: Se eliminaron las columnas multivaluadas fijas de redes y teléfonos (Violación 1NF).
     */
    public function test_perfil_institucional_itnn_no_tiene_columnas_multivaluadas_fijas(): void
    {
        $columnasRedes = ['red_facebook', 'red_twitter_x', 'red_instagram', 'red_youtube', 'red_tiktok', 'red_otros'];
        foreach ($columnasRedes as $col) {
            $this->assertFalse(Schema::hasColumn('perfil_institucional_itnn', $col), "La columna {$col} no debe existir en perfil_institucional_itnn.");
        }

        $columnasTelefonos = ['telefono_principal', 'extension_telefonica', 'telefono_secundario', 'telefono_soporte'];
        foreach ($columnasTelefonos as $col) {
            $this->assertFalse(Schema::hasColumn('perfil_institucional_itnn', $col), "La columna {$col} no debe existir en perfil_institucional_itnn.");
        }
    }

    /**
     * Test 4: La vista vw_perfil_institucional_completo resuelve la geografía en tiempo real mediante vista_consulta_codigo_postal.
     */
    public function test_resolucion_geografica_3nf_desde_vista_consulta_codigo_postal(): void
    {
        $perfilCompleto = DB::table('vw_perfil_institucional_completo')
            ->where('clave_plantel', self::CCT_OFICIAL_ITNN)
            ->first();

        $this->assertNotNull($perfilCompleto);
        $this->assertSame(self::CCT_OFICIAL_ITNN, $perfilCompleto->clave_plantel);
        $this->assertNotEmpty($perfilCompleto->colonia_comunidad);
        $this->assertNotEmpty($perfilCompleto->municipio);
        $this->assertNotEmpty($perfilCompleto->estado);
    }

    /**
     * Test 5: Redes sociales normalizadas en relación 1:N (Maestro -> Detalle -> Catálogo, Cero JSON).
     */
    public function test_redes_sociales_relacion_1_a_n_y_cero_json(): void
    {
        $cct = self::CCT_OFICIAL_ITNN;

        // Inserción mediante SP Zero-Trust
        DB::statement('CALL sp_guardar_red_social_plantel(?, ?, ?, ?, ?)', [
            $cct, 'FACEBOOK', 'https://facebook.com/tecnmnortenayarit', 'tecnmnortenayarit', 1
        ]);
        DB::statement('CALL sp_guardar_red_social_plantel(?, ?, ?, ?, ?)', [
            $cct, 'X_TWITTER', 'https://x.com/itnn_oficial', 'itnn_oficial', 1
        ]);

        $redes = DB::select('CALL sp_obtener_redes_sociales_plantel(?)', [$cct]);
        $this->assertGreaterThanOrEqual(2, count($redes));

        $codigos = array_column((array) $redes, 'codigo_red_social');
        $this->assertContains('FACEBOOK', $codigos);
        $this->assertContains('X_TWITTER', $codigos);

        // Eliminación controlada mediante SP
        DB::statement('CALL sp_eliminar_red_social_plantel(?, ?)', [$cct, 'X_TWITTER']);
        $redesPost = DB::select('CALL sp_obtener_redes_sociales_plantel(?)', [$cct]);
        $codigosPost = array_column((array) $redesPost, 'codigo_red_social');
        $this->assertNotContains('X_TWITTER', $codigosPost);
    }

    /**
     * Test 6: Contactos telefónicos normalizados en relación 1:N (Maestro -> Detalle -> Catálogo, Cero JSON).
     */
    public function test_telefonos_contacto_relacion_1_a_n_y_cero_json(): void
    {
        $cct = self::CCT_OFICIAL_ITNN;

        DB::statement('CALL sp_guardar_telefono_plantel(?, ?, ?, ?, ?)', [
            $cct, 'TEL_PRINCIPAL', '3192330440', '101', 1
        ]);
        DB::statement('CALL sp_guardar_telefono_plantel(?, ?, ?, ?, ?)', [
            $cct, 'TEL_SOPORTE', '3119876543', null, 0
        ]);

        $telefonos = DB::select('CALL sp_obtener_telefonos_plantel(?)', [$cct]);
        $this->assertGreaterThanOrEqual(2, count($telefonos));

        $numeros = array_column((array) $telefonos, 'numero');
        $this->assertContains('3192330440', $numeros);
        $this->assertContains('3119876543', $numeros);

        // Eliminación controlada mediante SP
        DB::statement('CALL sp_eliminar_telefono_plantel(?, ?, ?)', [$cct, 'TEL_SOPORTE', '3119876543']);
        $telefonosPost = DB::select('CALL sp_obtener_telefonos_plantel(?)', [$cct]);
        $numerosPost = array_column((array) $telefonosPost, 'numero');
        $this->assertNotContains('3119876543', $numerosPost);
    }

    /**
     * Test 7: Triggers de auditoría registran eventos en bitacora_auditoria_sistema sin JSON.
     */
    public function test_triggers_auditoria_registran_en_bitacora_sistema_sin_json(): void
    {
        $cct = self::CCT_OFICIAL_ITNN;
        $lemaPrueba = 'Lema Auditoría ' . uniqid();

        DB::table('perfil_institucional_itnn')
            ->where('clave_plantel', $cct)
            ->update(['lema' => $lemaPrueba]);

        $evento = DB::table('bitacora_auditoria_sistema')
            ->where('nombre_tabla', 'perfil_institucional_itnn')
            ->where('tipo_operacion', 'ACTUALIZAR')
            ->orderByDesc('fecha_hora')
            ->first();

        $this->assertNotNull($evento);
        $this->assertSame('perfil_institucional_itnn', $evento->nombre_tabla);
        $this->assertNotEmpty($evento->folio_auditoria);
        $this->assertNotEmpty($evento->hash_evento);
        $this->assertStringContainsString($cct, $evento->descripcion_evento);
    }
}
