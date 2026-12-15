<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ampliar convocatorias con campos descriptivos de la Convocatoria Oficial
        if (Schema::hasTable('convocatorias')) {
            Schema::table('convocatorias', function (Blueprint $table) {
                if (!Schema::hasColumn('convocatorias', 'periodo')) {
                    $table->string('periodo', 50)->nullable()->after('anio');
                }
                if (!Schema::hasColumn('convocatorias', 'lema')) {
                    $table->string('lema', 200)->nullable()->after('periodo');
                }
                if (!Schema::hasColumn('convocatorias', 'institucion_convocante')) {
                    $table->string('institucion_convocante', 255)->nullable()->after('lema');
                }
                if (!Schema::hasColumn('convocatorias', 'objetivo_general')) {
                    $table->text('objetivo_general')->nullable()->after('institucion_convocante');
                }
                if (!Schema::hasColumn('convocatorias', 'sitio_web')) {
                    $table->string('sitio_web', 150)->nullable()->after('objetivo_general');
                }
                if (!Schema::hasColumn('convocatorias', 'correo_contacto')) {
                    $table->string('correo_contacto', 120)->nullable()->after('sitio_web');
                }
                if (!Schema::hasColumn('convocatorias', 'redes_sociales')) {
                    $table->string('redes_sociales', 100)->nullable()->after('correo_contacto');
                }
                if (!Schema::hasColumn('convocatorias', 'sede_campus')) {
                    $table->string('sede_campus', 150)->nullable()->after('redes_sociales');
                }
                if (!Schema::hasColumn('convocatorias', 'es_gratuita')) {
                    $table->boolean('es_gratuita')->default(true)->after('sede_campus');
                }
            });
        }

        // 2. tracks_convocatoria (Categorías y Tracks Disciplinares alineados a Ingenierías ITNN)
        if (!Schema::hasTable('tracks_convocatoria')) {
            Schema::create('tracks_convocatoria', function (Blueprint $table) {
                $table->string('codigo_track', 30)->primary();
                $table->string('codigo_convocatoria', 30);
                $table->string('nombre', 100);
                $table->string('carrera_alineada', 150);
                $table->text('disciplinas');
                $table->string('color_hex', 10)->default('#0F766E');
                $table->string('icono', 50)->default('heroicon-o-academic-cap');
                $table->tinyInteger('orden')->default(1);

                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }

        // 3. fases_convocatoria (Ampliar fases_convocatoria con datos de la Convocatoria Oficial)
        if (Schema::hasTable('fases_convocatoria')) {
            Schema::table('fases_convocatoria', function (Blueprint $table) {
                if (!Schema::hasColumn('fases_convocatoria', 'numero_fase')) {
                    $table->tinyInteger('numero_fase')->default(1)->after('codigo_fase');
                }
                if (!Schema::hasColumn('fases_convocatoria', 'nombre')) {
                    $table->string('nombre', 150)->nullable()->after('numero_fase');
                }
                if (!Schema::hasColumn('fases_convocatoria', 'modalidad')) {
                    $table->string('modalidad', 80)->nullable()->after('nombre');
                }
                if (!Schema::hasColumn('fases_convocatoria', 'sede')) {
                    $table->string('sede', 150)->nullable()->after('modalidad');
                }
                if (!Schema::hasColumn('fases_convocatoria', 'descripcion')) {
                    $table->text('descripcion')->nullable()->after('sede');
                }
                if (!Schema::hasColumn('fases_convocatoria', 'regla_clave')) {
                    $table->text('regla_clave')->nullable()->after('descripcion');
                }
            });
        } else {
            Schema::create('fases_convocatoria', function (Blueprint $table) {
                $table->string('codigo_convocatoria', 20);
                $table->string('codigo_fase', 20);
                $table->tinyInteger('numero_fase')->default(1);
                $table->string('nombre', 150)->nullable();
                $table->string('modalidad', 80)->nullable();
                $table->string('sede', 150)->nullable();
                $table->text('descripcion')->nullable();
                $table->text('regla_clave')->nullable();
                $table->dateTime('fecha_inicio')->nullable();
                $table->dateTime('fecha_fin')->nullable();
                $table->boolean('activa')->default(false);

                $table->primary(['codigo_convocatoria', 'codigo_fase'], 'pk_fases_convocatoria');
                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }

        // 4. cronograma_convocatoria (Cronograma de Actividades Enero - Junio 2027)
        if (!Schema::hasTable('cronograma_convocatoria')) {
            Schema::create('cronograma_convocatoria', function (Blueprint $table) {
                $table->string('codigo_hito', 30)->primary();
                $table->string('codigo_convocatoria', 30);
                $table->tinyInteger('orden')->default(1);
                $table->string('fecha_texto', 60);
                $table->date('fecha_inicio')->nullable();
                $table->date('fecha_fin')->nullable();
                $table->string('actividad', 200);
                $table->string('sede_canal', 150);

                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }

        // 5. estimulos_convocatoria (Premios y Reconocimientos Institucionales)
        if (!Schema::hasTable('estimulos_convocatoria')) {
            Schema::create('estimulos_convocatoria', function (Blueprint $table) {
                $table->string('codigo_estimulo', 30)->primary();
                $table->string('codigo_convocatoria', 30);
                $table->string('tipo_destinatario', 50); // ALUMNOS_6TO, ALUMNOS_MENORES, PLANTEL, DOCENTE_ASESOR
                $table->string('titulo', 150);
                $table->text('descripcion');

                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }

        // 6. tokens_recuperacion_contrasena (Recuperación segura de contraseñas)
        if (!Schema::hasTable('tokens_recuperacion_contrasena')) {
            Schema::create('tokens_recuperacion_contrasena', function (Blueprint $table) {
                $table->string('id_token', 64)->primary();
                $table->char('curp', 18);
                $table->string('correo_acceso', 120);
                $table->string('token_hash', 100);
                $table->dateTime('fecha_expiracion');
                $table->boolean('utilizado')->default(false);
                $table->timestamp('fecha_creacion')->useCurrent();

                $table->foreign('curp')
                    ->references('curp')
                    ->on('cuentas_acceso')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tokens_recuperacion_contrasena');
        Schema::dropIfExists('estimulos_convocatoria');
        Schema::dropIfExists('cronograma_convocatoria');

        if (Schema::hasTable('fases_convocatoria')) {
            Schema::table('fases_convocatoria', function (Blueprint $table) {
                $colsFases = ['regla_clave', 'descripcion', 'sede', 'modalidad', 'nombre', 'numero_fase'];
                foreach ($colsFases as $c) {
                    if (Schema::hasColumn('fases_convocatoria', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }

        Schema::dropIfExists('tracks_convocatoria');

        if (Schema::hasTable('convocatorias')) {
            Schema::table('convocatorias', function (Blueprint $table) {
                $cols = ['es_gratuita', 'sede_campus', 'redes_sociales', 'correo_contacto', 'sitio_web', 'objetivo_general', 'institucion_convocante', 'lema', 'periodo'];
                foreach ($cols as $c) {
                    if (Schema::hasColumn('convocatorias', $c)) {
                        $table->dropColumn($c);
                    }
                }
            });
        }
    }
};
