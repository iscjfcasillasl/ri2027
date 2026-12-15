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
        // =========================================================================
        // 1. REFACTORIZACIÓN 5NF: SUBSISTEMAS Y PLANTELES MEDIO SUPERIOR
        // =========================================================================

        // 1.1 Catálogo Oficial de Subsistemas en 5NF (cat_subsistemas)
        if (!Schema::hasTable('cat_subsistemas')) {
            Schema::create('cat_subsistemas', function (Blueprint $table) {
                $table->string('cve_subsistema', 30)->primary(); // PK Natural (DGETI, CECYTEN, COBAEN, etc.)
                $table->string('nombre_subsistema', 150);
                $table->string('siglas', 30);
                $table->text('descripcion')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });

            // Poblar con los subsistemas canónicos y de la tabla previa
            $subsistemasBase = [
                ['cve_subsistema' => 'DGETI', 'nombre_subsistema' => 'Dirección General de Educación Tecnológica Industrial (CBTIS / CETIS)', 'siglas' => 'DGETI'],
                ['cve_subsistema' => 'CECYTEN', 'nombre_subsistema' => 'Colegio de Estudios Científicos y Tecnológicos del Estado de Nayarit', 'siglas' => 'CECYTEN'],
                ['cve_subsistema' => 'COBAEN', 'nombre_subsistema' => 'Colegio de Bachilleres del Estado de Nayarit', 'siglas' => 'COBAEN'],
                ['cve_subsistema' => 'DGB', 'nombre_subsistema' => 'Dirección General del Bachillerato (Preparatorias Federales / Estatales)', 'siglas' => 'DGB'],
                ['cve_subsistema' => 'CONALEP', 'nombre_subsistema' => 'Colegio Nacional de Educación Profesional Técnica', 'siglas' => 'CONALEP'],
                ['cve_subsistema' => 'TELEBACHILLERATO', 'nombre_subsistema' => 'Telebachillerato Comunitario del Estado de Nayarit', 'siglas' => 'TBC'],
                ['cve_subsistema' => 'AUTONOMA', 'nombre_subsistema' => 'Escuelas Preparatorias Autónomas Universitarias', 'siglas' => 'UAN'],
                ['cve_subsistema' => 'PARTICULAR', 'nombre_subsistema' => 'Instituciones Particulares con Reconocimiento de Validez Oficial (RVOE)', 'siglas' => 'PART'],
                ['cve_subsistema' => 'OTRO', 'nombre_subsistema' => 'Otro Subsistema de Educación Media Superior', 'siglas' => 'OTRO'],
            ];

            foreach ($subsistemasBase as $sub) {
                DB::table('cat_subsistemas')->updateOrInsert(
                    ['cve_subsistema' => $sub['cve_subsistema']],
                    [
                        'nombre_subsistema' => $sub['nombre_subsistema'],
                        'siglas' => $sub['siglas'],
                        'activo' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        // 1.2 Depuración de columnas redundantes en planteles_medio_superior (5NF)
        // Se preserva la relación directa y transitiva a través de id_asentamiento
        if (Schema::hasTable('planteles_medio_superior')) {
            // Asegurar columna deleted_at para borrado lógico si no existiera
            if (!Schema::hasColumn('planteles_medio_superior', 'deleted_at')) {
                Schema::table('planteles_medio_superior', function (Blueprint $table) {
                    $table->softDeletes();
                });
            }

            // Eliminar columnas redundantes que violan la 3NF / 5NF
            Schema::table('planteles_medio_superior', function (Blueprint $table) {
                if (Schema::hasColumn('planteles_medio_superior', 'municipio')) {
                    $table->dropColumn('municipio');
                }
                if (Schema::hasColumn('planteles_medio_superior', 'localidad')) {
                    $table->dropColumn('localidad');
                }
                if (Schema::hasColumn('planteles_medio_superior', 'entidad')) {
                    $table->dropColumn('entidad');
                }
            });
        }

        // 1.3 Vista Consolidada en MySQL: vw_planteles_medio_superior_detalle
        DB::statement("DROP VIEW IF EXISTS vw_planteles_medio_superior_detalle");
        DB::statement("
            CREATE VIEW vw_planteles_medio_superior_detalle AS
            SELECT 
                p.clave_plantel,
                p.nombre AS nombre_plantel,
                p.codigo_subsistema AS cve_subsistema,
                COALESCE(cs.nombre_subsistema, s.nombre, 'Sin subsistema') AS nombre_subsistema,
                COALESCE(cs.siglas, s.siglas, p.codigo_subsistema) AS siglas_subsistema,
                p.id_asentamiento,
                COALESCE(a.nombre_asentamiento, 'Centro') AS nombre_asentamiento,
                COALESCE(ta.nombre_tipo_asenta, 'Colonia') AS tipo_asentamiento,
                COALESCE(cp.cp_oficial, p.codigo_postal, '63000') AS codigo_postal,
                COALESCE(c.nombre_ciudad, m.nombre_municipio, 'Localidad') AS localidad,
                COALESCE(m.id_municipio, '18001') AS id_municipio,
                COALESCE(m.nombre_municipio, 'Nayarit') AS municipio,
                COALESCE(e.id_estado, '18') AS id_estado,
                COALESCE(e.nombre_estado, 'Nayarit') AS estado,
                COALESCE(e.siglas, 'NAY') AS estado_siglas,
                p.activo,
                p.deleted_at
            FROM planteles_medio_superior p
            LEFT JOIN cat_subsistemas cs ON p.codigo_subsistema = cs.cve_subsistema
            LEFT JOIN subsistemas s ON p.codigo_subsistema = s.codigo_subsistema
            LEFT JOIN asentamientos a ON p.id_asentamiento = a.id_asentamiento
            LEFT JOIN codigos_postales cp ON a.id_cp = cp.id_cp
            LEFT JOIN geo_municipios m ON a.id_municipio = m.id_municipio
            LEFT JOIN geo_estados e ON m.id_estado = e.id_estado
            LEFT JOIN geo_ciudades c ON a.id_ciudad = c.id_ciudad
            LEFT JOIN geo_tipos_asentamiento ta ON a.id_tipo_asenta = ta.id_tipo_asenta
            WHERE p.deleted_at IS NULL
        ");

        // =========================================================================
        // 2. MODELADO RELACIONAL 5NF DE CONVOCATORIA (CATÁLOGOS Y PIVOTES)
        // =========================================================================

        // 2.1 Desglose de Objetivos Específicos (convocatoria_objetivos_especificos)
        if (!Schema::hasTable('convocatoria_objetivos_especificos')) {
            Schema::create('convocatoria_objetivos_especificos', function (Blueprint $table) {
                $table->string('codigo_convocatoria', 20);
                $table->unsignedInteger('orden')->default(1);
                $table->text('objetivo_especifico');
                $table->timestamps();

                $table->primary(['codigo_convocatoria', 'orden']);
                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');
            });
        }

        // 2.2 Catálogo Reutilizable de Reglas y Lineamientos (cat_reglas_lineamientos)
        if (!Schema::hasTable('cat_reglas_lineamientos')) {
            Schema::create('cat_reglas_lineamientos', function (Blueprint $table) {
                $table->string('codigo_regla', 40)->primary(); // PK Natural (ej. ELEG_INDIVIDUAL, NO_PLANTEL_AUTOR)
                $table->string('titulo', 150);
                $table->text('descripcion_general');
                $table->string('categoria', 50)->default('ACADEMICA'); // ACADEMICA, OPERATIVA, DESEMPATE
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });

            // Poblar reglas maestras de la convocatoria Reto Iguana
            $reglasBase = [
                [
                    'codigo_regla' => 'PARTICIPACION_INDIVIDUAL',
                    'titulo' => 'Participación Estrictamente Individual',
                    'descripcion_general' => 'La participación de los sustentantes se realiza bajo modalidad individual en cada área disciplinar registrada.',
                    'categoria' => 'ELEGIBILIDAD',
                ],
                [
                    'codigo_regla' => 'EXCLUSION_MISMO_PLANTEL',
                    'titulo' => 'Regla de Exclusión por Plantel de Origen',
                    'descripcion_general' => 'Los exámenes asignados jamás incluirán reactivos elaborados por docentes adscritos al mismo plantel de procedencia del alumno.',
                    'categoria' => 'INTEGRIDAD_ACADEMICA',
                ],
                [
                    'codigo_regla' => 'TIEMPO_EXAMEN_SINCRONIZADO',
                    'titulo' => 'Temporizador Inviolable de 60 Minutos',
                    'descripcion_general' => 'El tiempo de resolución es gestionado y validado en servidor de forma inviolable con autoenvío al expirar.',
                    'categoria' => 'OPERATIVA',
                ],
                [
                    'codigo_regla' => 'CRITERIO_DESEMPATE_TIEMPO',
                    'titulo' => 'Criterio de Desempate por Eficiencia Temporal',
                    'descripcion_general' => 'En caso de empate en porcentaje de aciertos, la posición superior corresponderá al sustentante con menor tiempo invertido.',
                    'categoria' => 'DESEMPATE',
                ],
                [
                    'codigo_regla' => 'SESION_UNICA_CONCURRENTE',
                    'titulo' => 'Control Estricto de Sesión Única',
                    'descripcion_general' => 'El aspirante únicamente puede mantener una sesión activa simultánea durante la aplicación de la prueba.',
                    'categoria' => 'SEGURIDAD',
                ],
            ];

            foreach ($reglasBase as $regla) {
                DB::table('cat_reglas_lineamientos')->updateOrInsert(
                    ['codigo_regla' => $regla['codigo_regla']],
                    array_merge($regla, ['created_at' => now(), 'updated_at' => now()])
                );
            }
        }

        // 2.3 Pivote Convocatoria - Reglas (convocatoria_reglas)
        if (!Schema::hasTable('convocatoria_reglas')) {
            Schema::create('convocatoria_reglas', function (Blueprint $table) {
                $table->string('codigo_convocatoria', 20);
                $table->string('codigo_regla', 40);
                $table->unsignedInteger('orden')->default(1);
                $table->text('parametro_especifico')->nullable();
                $table->boolean('es_obligatoria')->default(true);
                $table->timestamps();

                $table->primary(['codigo_convocatoria', 'codigo_regla']);
                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');
                $table->foreign('codigo_regla')
                    ->references('codigo_regla')
                    ->on('cat_reglas_lineamientos')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');
            });
        }

        // 2.4 Catálogo de Tipos de Actividad / Hito (cat_tipos_actividad)
        if (!Schema::hasTable('cat_tipos_actividad')) {
            Schema::create('cat_tipos_actividad', function (Blueprint $table) {
                $table->string('codigo_tipo_actividad', 30)->primary(); // PK Natural (PUBLICACION, PREREGISTRO, etc.)
                $table->string('nombre', 100);
                $table->text('descripcion')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });

            $actividadesBase = [
                ['codigo_tipo_actividad' => 'PUBLICACION', 'nombre' => 'Publicación Oficial de Convocatoria', 'descripcion' => 'Lanzamiento público institucional del certamen.'],
                ['codigo_tipo_actividad' => 'PREREGISTRO', 'nombre' => 'Apertura de Pre-Registro en Línea', 'descripcion' => 'Periodo de inscripción gratuita para sustentantes EMS.'],
                ['codigo_tipo_actividad' => 'CIERRE_INSCRIPCION', 'nombre' => 'Cierre de Convocatoria e Inscripciones', 'descripcion' => 'Conclusión del padrón de aspirantes registrados.'],
                ['codigo_tipo_actividad' => 'EVALUACION_ETAPA1', 'nombre' => 'Evaluación Regional Virtual (Etapa 1)', 'descripcion' => 'Aplicación de la prueba síncrona en línea.'],
                ['codigo_tipo_actividad' => 'PUBLICACION_FINALISTAS', 'nombre' => 'Publicación de Sustentantes Finalistas', 'descripcion' => 'Dictamen oficial del Comité Evaluador.'],
                ['codigo_tipo_actividad' => 'GRAN_FINAL_PRESENCIAL', 'nombre' => 'Gran Final Presencial en Campus ITNN', 'descripcion' => 'Ronda final y evaluación experimental.'],
                ['codigo_tipo_actividad' => 'PREMIACION', 'nombre' => 'Ceremonia de Premiación y Estímulos', 'descripcion' => 'Entrega de reconocimientos, medallas y becas.'],
            ];

            foreach ($actividadesBase as $act) {
                DB::table('cat_tipos_actividad')->updateOrInsert(
                    ['codigo_tipo_actividad' => $act['codigo_tipo_actividad']],
                    array_merge($act, ['created_at' => now(), 'updated_at' => now()])
                );
            }
        }

        // 2.5 Cronograma Detallado de Actividades con Validación CHECK de Fechas (convocatoria_cronograma)
        if (!Schema::hasTable('convocatoria_cronograma')) {
            Schema::create('convocatoria_cronograma', function (Blueprint $table) {
                $table->string('codigo_cronograma', 50)->primary(); // PK Natural (ej. CONV2027-ACT-PREREG)
                $table->string('codigo_convocatoria', 20);
                $table->string('codigo_tipo_actividad', 30);
                $table->unsignedInteger('orden')->default(1);
                $table->string('titulo_actividad', 150);
                $table->dateTime('fecha_inicio');
                $table->dateTime('fecha_fin');
                $table->string('modalidad', 30)->default('VIRTUAL'); // VIRTUAL, PRESENCIAL, HIBRIDA
                $table->string('sede_o_enlace', 255)->nullable();
                $table->boolean('es_hito_critico')->default(false);
                $table->timestamps();

                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');
                $table->foreign('codigo_tipo_actividad')
                    ->references('codigo_tipo_actividad')
                    ->on('cat_tipos_actividad')
                    ->onUpdate('cascade')
                    ->onDelete('cascade');
            });

            // Restricción CHECK en MySQL 8+ para asegurar coherencia cronológica
            DB::statement("
                ALTER TABLE convocatoria_cronograma 
                ADD CONSTRAINT chk_cronograma_fechas 
                CHECK (fecha_fin >= fecha_inicio)
            ");
        }

        // =========================================================================
        // 3. GENERADOR DE FOLIO COMPACTO (8-10 CARACTERES) EN PROCEDIMIENTO ALMACENADO
        // =========================================================================

        DB::statement("DROP PROCEDURE IF EXISTS sp_generar_folio_inscripcion_corto");
        DB::statement("
            CREATE PROCEDURE sp_generar_folio_inscripcion_corto(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_curp_alumno VARCHAR(18),
                OUT p_folio_generado VARCHAR(15)
            )
            BEGIN
                DECLARE v_prefijo VARCHAR(5);
                DECLARE v_alfabeto VARCHAR(32);
                DECLARE v_aleatorio VARCHAR(4);
                DECLARE v_existe INT DEFAULT 1;
                DECLARE v_intentos INT DEFAULT 0;

                -- Alfabeto Base32 Crockford sin caracteres ambiguos (excluye 0, O, 1, I)
                SET v_alfabeto = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
                
                -- Extraer año de convocatoria (ej. 'RI27' o 'CB26')
                IF p_codigo_convocatoria LIKE '%2027%' OR p_codigo_convocatoria LIKE '%27%' THEN
                    SET v_prefijo = 'RI27';
                ELSEIF p_codigo_convocatoria LIKE '%2026%' OR p_codigo_convocatoria LIKE '%26%' THEN
                    SET v_prefijo = 'RI26';
                ELSE
                    SET v_prefijo = 'RI27';
                END IF;

                WHILE v_existe > 0 AND v_intentos < 50 DO
                    SET v_aleatorio = CONCAT(
                        SUBSTRING(v_alfabeto, FLOOR(1 + RAND() * 32), 1),
                        SUBSTRING(v_alfabeto, FLOOR(1 + RAND() * 32), 1),
                        SUBSTRING(v_alfabeto, FLOOR(1 + RAND() * 32), 1),
                        SUBSTRING(v_alfabeto, FLOOR(1 + RAND() * 32), 1)
                    );
                    
                    -- Formato exacto de 9 caracteres: RI27-XXXX
                    SET p_folio_generado = CONCAT(v_prefijo, '-', v_aleatorio);

                    SELECT COUNT(*) INTO v_existe 
                    FROM inscripciones 
                    WHERE folio_inscripcion = p_folio_generado 
                       OR folio_participante_evento = p_folio_generado;

                    SET v_intentos = v_intentos + 1;
                END WHILE;
            END
        ");
    }

    public function down(): void
    {
        DB::statement("DROP PROCEDURE IF EXISTS sp_generar_folio_inscripcion_corto");
        DB::statement("DROP VIEW IF EXISTS vw_planteles_medio_superior_detalle");

        Schema::dropIfExists('convocatoria_cronograma');
        Schema::dropIfExists('cat_tipos_actividad');
        Schema::dropIfExists('convocatoria_reglas');
        Schema::dropIfExists('cat_reglas_lineamientos');
        Schema::dropIfExists('convocatoria_objetivos_especificos');
        Schema::dropIfExists('cat_subsistemas');

        if (Schema::hasTable('planteles_medio_superior')) {
            Schema::table('planteles_medio_superior', function (Blueprint $table) {
                if (!Schema::hasColumn('planteles_medio_superior', 'municipio')) {
                    $table->string('municipio', 100)->nullable();
                }
                if (!Schema::hasColumn('planteles_medio_superior', 'localidad')) {
                    $table->string('localidad', 255)->nullable();
                }
                if (!Schema::hasColumn('planteles_medio_superior', 'entidad')) {
                    $table->string('entidad', 50)->nullable();
                }
            });
        }
    }
};
