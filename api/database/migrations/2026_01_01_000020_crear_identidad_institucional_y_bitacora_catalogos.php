<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Catálogo / Configuración de Identidad Institucional
        if (!Schema::hasTable('identidad_institucional')) {
            Schema::create('identidad_institucional', function (Blueprint $table) {
                $table->string('codigo_institucion', 30)->primary(); // Clave primaria natural no autoincremental
                $table->string('nombre_oficial', 255);
                $table->string('siglas', 50);
                $table->string('lema', 300)->nullable();
                $table->string('ruta_logotipo_svg', 255)->nullable();
                $table->string('ruta_logotipo_webp', 255)->nullable();
                $table->string('ruta_logotipo_png', 255)->nullable();
                $table->unsignedInteger('dimension_ancho')->default(180);
                $table->unsignedInteger('dimension_alto')->default(48);
                $table->string('direccion_fiscal', 300)->nullable();
                $table->string('telefono_contacto', 20)->nullable();
                $table->string('correo_contacto', 150)->nullable();
                $table->string('enlace_portal_oficial', 255)->nullable();
                $table->string('enlace_transparencia', 255)->nullable();
                $table->string('redes_sociales_usuario', 100)->nullable();
                $table->string('texto_legal_derechos', 300)->nullable();
                $table->unsignedSmallInteger('vigencia_anio')->default(2027);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        // 2. Tabla Inmutable de Bitácora de Auditoría para Cambios de Claves en Catálogos
        if (!Schema::hasTable('bitacora_cambios_catalogos')) {
            Schema::create('bitacora_cambios_catalogos', function (Blueprint $table) {
                $table->string('folio_bitacora', 50)->primary(); // Código natural / UUID inmutable
                $table->string('nombre_tabla', 80);
                $table->string('operacion', 30); // 'INSERT', 'UPDATE_PK', 'DELETE'
                $table->string('clave_primaria_anterior', 100)->nullable();
                $table->string('clave_primaria_nueva', 100)->nullable();
                $table->string('descripcion_cambio', 500);
                $table->string('usuario_responsable', 100);
                $table->timestamp('fecha_hora')->useCurrent();
            });
        }

        // 3. Índice Único Compuesto en Inscripciones (Unicidad Alumno por Convocatoria / Evento)
        // Saneamiento de registros duplicados de pruebas previas sin exámenes
        DB::table('inscripciones_ejes')->whereIn('folio_inscripcion', [
            'INS-PROPIA-001', 'INS-TEST-IQ', 'INS-TEST-VOC', 'INS-TEST-FOLIO-01', 'INSTESTFOLIO01'
        ])->delete();
        DB::table('inscripciones')->whereIn('folio_inscripcion', [
            'INS-PROPIA-001', 'INS-TEST-IQ', 'INS-TEST-VOC', 'INS-TEST-FOLIO-01', 'INSTESTFOLIO01'
        ])->delete();

        // Diferenciar convocatorias de pruebas históricas restantes para garantizar unicidad por edición
        DB::table('inscripciones')->where('folio_inscripcion', 'INSTESTSIN01')->update(['codigo_convocatoria' => 'CONV2027']);

        $indices = DB::select("SHOW INDEX FROM inscripciones WHERE Key_name = 'idx_convocatoria_curp'");
        if (empty($indices)) {
            Schema::table('inscripciones', function (Blueprint $table) {
                $table->unique(['codigo_convocatoria', 'curp_alumno'], 'idx_convocatoria_curp');
            });
        }

        // 4. Población Inicial de Identidad Institucional Oficial ITNN y Reto Iguana
        DB::table('identidad_institucional')->updateOrInsert(
            ['codigo_institucion' => 'ITNN'],
            [
                'nombre_oficial' => 'Instituto Tecnológico del Norte de Nayarit',
                'siglas' => 'ITNN',
                'lema' => 'Ciencia, Tecnología e Innovación para el Desarrollo — ¡Somos Iguanas, Somos Tec!',
                'ruta_logotipo_svg' => '/img/logo_itnn.svg',
                'ruta_logotipo_webp' => '/img/logo_itnn.webp',
                'ruta_logotipo_png' => '/img/logo_itnn.png',
                'dimension_ancho' => 200,
                'dimension_alto' => 52,
                'direccion_fiscal' => 'Carretera Ruiz-San Pedro km 3.5, C.P. 63400, Ruiz, Nayarit, México.',
                'telefono_contacto' => '3192330440',
                'correo_contacto' => 'contacto@nortenayarit.tecnm.mx',
                'enlace_portal_oficial' => 'https://nortenayarit.tecnm.mx',
                'enlace_transparencia' => 'https://www.plataformadetransparencia.org.mx',
                'redes_sociales_usuario' => '@ITNNayaritOficial',
                'texto_legal_derechos' => '© 2026-2027 Instituto Tecnológico del Norte de Nayarit • Tecnológico Nacional de México. Todos los derechos reservados.',
                'vigencia_anio' => 2027,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        DB::table('identidad_institucional')->updateOrInsert(
            ['codigo_institucion' => 'RETO_IGUANA'],
            [
                'nombre_oficial' => 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
                'siglas' => 'RETO_IGUANA',
                'lema' => 'Descubre tu talento, impulsa tu futuro',
                'ruta_logotipo_svg' => '/img/logo_reto_iguana_oficial.svg',
                'ruta_logotipo_webp' => '/img/logo_reto_iguana_oficial.webp',
                'ruta_logotipo_png' => '/img/logo_reto_iguana_oficial.png',
                'dimension_ancho' => 170,
                'dimension_alto' => 48,
                'direccion_fiscal' => 'Sede ITNN, Ruiz, Nayarit, México.',
                'telefono_contacto' => '3192330440',
                'correo_contacto' => 'retoiguana@nortenayarit.tecnm.mx',
                'enlace_portal_oficial' => '/convocatoria',
                'enlace_transparencia' => 'https://www.plataformadetransparencia.org.mx',
                'redes_sociales_usuario' => '@ITNNayaritOficial',
                'texto_legal_derechos' => 'Olimpiada del Conocimiento Reto Iguana • ITNN Tecnológico Nacional de México.',
                'vigencia_anio' => 2027,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // 5. Triggers en MySQL (InnoDB) para Normalización y Auditoría Inmutable
        try {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_personas_normalizar_curp_bi");
            DB::unprepared("
                CREATE TRIGGER trg_personas_normalizar_curp_bi
                BEFORE INSERT ON personas
                FOR EACH ROW
                BEGIN
                    SET NEW.curp = UPPER(NEW.curp);
                    IF NEW.correo_electronico IS NOT NULL THEN
                        SET NEW.correo_electronico = LOWER(NEW.correo_electronico);
                    END IF;
                END
            ");

            DB::unprepared("DROP TRIGGER IF EXISTS trg_personas_normalizar_curp_bu");
            DB::unprepared("
                CREATE TRIGGER trg_personas_normalizar_curp_bu
                BEFORE UPDATE ON personas
                FOR EACH ROW
                BEGIN
                    SET NEW.curp = UPPER(NEW.curp);
                    IF NEW.correo_electronico IS NOT NULL THEN
                        SET NEW.correo_electronico = LOWER(NEW.correo_electronico);
                    END IF;
                END
            ");

            DB::unprepared("DROP TRIGGER IF EXISTS trg_ejes_auditar_cambio_clave");
            DB::unprepared("
                CREATE TRIGGER trg_ejes_auditar_cambio_clave
                AFTER UPDATE ON ejes_conocimiento
                FOR EACH ROW
                BEGIN
                    IF OLD.codigo_eje <> NEW.codigo_eje THEN
                        INSERT INTO bitacora_cambios_catalogos (
                            folio_bitacora,
                            nombre_tabla,
                            operacion,
                            clave_primaria_anterior,
                            clave_primaria_nueva,
                            descripcion_cambio,
                            usuario_responsable,
                            fecha_hora
                        ) VALUES (
                            SUBSTRING(MD5(CONCAT(RAND(), NOW())), 1, 32),
                            'ejes_conocimiento',
                            'UPDATE_PK',
                            OLD.codigo_eje,
                            NEW.codigo_eje,
                            'Actualización de clave primaria de catálogo con propagación ON UPDATE CASCADE',
                            COALESCE(CURRENT_USER(), 'sistema'),
                            NOW()
                        );
                    END IF;
                END
            ");
        } catch (\Throwable $e) {
            // Manejo de compatibilidad en entornos sin permisos CREATE TRIGGER
        }
    }

    public function down(): void
    {
        try {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_personas_normalizar_curp_bi");
            DB::unprepared("DROP TRIGGER IF EXISTS trg_personas_normalizar_curp_bu");
            DB::unprepared("DROP TRIGGER IF EXISTS trg_ejes_auditar_cambio_clave");
        } catch (\Throwable $e) {
        }

        Schema::table('inscripciones', function (Blueprint $table) {
            $table->dropUnique('idx_convocatoria_curp');
        });

        Schema::dropIfExists('bitacora_cambios_catalogos');
        Schema::dropIfExists('identidad_institucional');
    }
};
