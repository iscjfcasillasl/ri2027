<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-056 · Datos de dirección/contacto propios del plantel.
 *
 * La ubicación oficial sigue normalizada por `id_asentamiento` + CP; estas
 * columnas guardan la dirección física y contacto institucional del plantel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('planteles_medio_superior', function (Blueprint $table): void {
            if (! Schema::hasColumn('planteles_medio_superior', 'calle_y_numero')) {
                $table->string('calle_y_numero', 180)->nullable()->after('id_asentamiento');
            }
            if (! Schema::hasColumn('planteles_medio_superior', 'telefono_contacto')) {
                $table->string('telefono_contacto', 25)->nullable()->after('calle_y_numero');
            }
            if (! Schema::hasColumn('planteles_medio_superior', 'correo_contacto')) {
                $table->string('correo_contacto', 150)->nullable()->after('telefono_contacto');
            }
        });

        // Aprovechar los datos ya capturados en la configuración del plantel.
        DB::statement("
            UPDATE planteles_medio_superior p
            INNER JOIN planteles_configuracion pc ON pc.clave_plantel = p.clave_plantel
            SET p.calle_y_numero = COALESCE(p.calle_y_numero, pc.calle_y_numero),
                p.telefono_contacto = COALESCE(p.telefono_contacto, pc.telefono_contacto, pc.telefono_principal),
                p.correo_contacto = COALESCE(p.correo_contacto, pc.correo_contacto)
            WHERE p.calle_y_numero IS NULL
               OR p.telefono_contacto IS NULL
               OR p.correo_contacto IS NULL
        ");
    }

    public function down(): void
    {
        Schema::table('planteles_medio_superior', function (Blueprint $table): void {
            $table->dropColumn(['calle_y_numero', 'telefono_contacto', 'correo_contacto']);
        });
    }
};
