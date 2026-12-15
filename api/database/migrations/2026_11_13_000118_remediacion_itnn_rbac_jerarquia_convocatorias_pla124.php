<?php

declare(strict_types=1);

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-124: Remediación estructural BD (SP-Only / View-Only, MariaDB 10.4 compatible):
 * 1. Completar catálogo de roles ITNN (17 roles) y roles de plantel EMS (`DOC_EMS`, `DOC_ORIENT`, `DOC_ASESOR`).
 * 2. Registrar permiso granular `rbac.editar_mismo_nivel` en `cat_permisos`.
 * 3. Desvincular `retoiguana@nortenayarit.tecnm.mx` de `ABCE281222HTNSML00`, restaurar correo alumno,
 *    provisionar `ITNN000101HNNSAD00` (2do Super Admin) + los 15 canónicos ITNN adscritos a `18DIT0005W`.
 * 4. Corregir vistas `vw_rbac_usuario_planteles`, `vw_usuarios_seguridad_principal`,
 *    `vw_usuarios_roles_asignacion`, `vw_planteles_busqueda_completa` y `vw_cat_roles_permisos_filas`.
 * 5. Centralizar guardia jerárquica anti-pares en SPs RBAC + CRUD de roles/permisos/usuarios/ejes y `sp_actualizar_convocatoria`.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->sincronizarCatalogoRolesYPermiso();
        $this->provisionarCuentasCanonicasItnnYSuperAdmin();
        $this->actualizarVistas();
        $this->crearProcedimientosAlmacenados();
    }

    public function down(): void
    {
        foreach ([
            'sp_actualizar_convocatoria',
            'sp_rbac_guardar_permiso_catalogo',
            'sp_rbac_actualizar_rol',
            'sp_rbac_sincronizar_ejes_usuario',
            'sp_rbac_alternar_estado_usuario',
            'sp_rbac_actualizar_usuario',
            'sp_rbac_validar_gestion_usuario',
        ] as $proc) {
            DB::unprepared("DROP PROCEDURE IF EXISTS `{$proc}`");
        }
        DB::unprepared('DROP VIEW IF EXISTS `vw_cat_roles_permisos_filas`');
    }

    private function sincronizarCatalogoRolesYPermiso(): void
    {
        $rolesCatalogo = [
            ['codigo_rol' => 'SUPER_ADMIN', 'nombre' => 'Super Administrador', 'descripcion' => 'Autoridad técnica máxima de la plataforma Reto Iguana', 'codigo_ambito' => 'GLOBAL', 'jerarquia' => 100, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'ADM', 'nombre' => 'Super Administrador', 'descripcion' => 'Administración absoluta de la plataforma (alias canónico ADM)', 'codigo_ambito' => 'GLOBAL', 'jerarquia' => 100, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DIR_ITNN', 'nombre' => 'Director del ITNN', 'descripcion' => 'Dirección del Instituto Tecnológico del Norte de Nayarit', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 90, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'SUB_ACAD', 'nombre' => 'Subdirección Académica ITNN', 'descripcion' => 'Validación de comités y dictamen académico oficial', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 85, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'SUB_ADM', 'nombre' => 'Subdirección Administrativa ITNN', 'descripcion' => 'Supervisión logística y recursos institucionales ITNN', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 85, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'SUB_PLAN', 'nombre' => 'Subdirección de Planeación ITNN', 'descripcion' => 'Planeación y seguimiento institucional ITNN', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 85, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_ACAD', 'nombre' => 'Departamento de Desarrollo Académico', 'descripcion' => 'Análisis psicométrico y reactivos críticos', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 75, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_VINC', 'nombre' => 'Departamento de Vinculación', 'descripcion' => 'Gestión Tecnológica y Vinculación con planteles EMS', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_PLAN', 'nombre' => 'Departamento de Planeación', 'descripcion' => 'Indicadores de cobertura y métricas agregadas', 'codigo_ambito' => 'AGGREGATE', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_PPP', 'nombre' => 'Depto. Planeación y Presupuesto ITNN', 'descripcion' => 'Programación y presupuesto institucional', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_DEP', 'nombre' => 'División Estudios Profesionales ITNN', 'descripcion' => 'Seguimiento académico profesional ITNN', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_ESC', 'nombre' => 'Depto. Servicios Escolares ITNN', 'descripcion' => 'Validación documental y registro histórico escolar', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'COMITE_CB', 'nombre' => 'Comité Ciencias Básicas y Jurado', 'descripcion' => 'Comité revisor de reactivos científicos y matemáticos', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_ING', 'nombre' => 'Depto. de Ingenierías ITNN', 'descripcion' => 'Coordinación técnica de ejes STEM del ITNN', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_FIN', 'nombre' => 'Depto. Recursos Financieros ITNN', 'descripcion' => 'Control presupuestal y estímulos del certamen', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_RH', 'nombre' => 'Depto. Recursos Humanos ITNN', 'descripcion' => 'Registro de personal institucional participante', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DPTO_MAT', 'nombre' => 'Depto. Recursos Materiales ITNN', 'descripcion' => 'Suministros e infraestructura operativa ITNN', 'codigo_ambito' => 'INSTITUTION', 'jerarquia' => 70, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DIR_EMS', 'nombre' => 'Director de Plantel EMS', 'descripcion' => 'Dirección de institución de Educación Media Superior', 'codigo_ambito' => 'SCHOOL', 'jerarquia' => 60, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DIR_PLANT', 'nombre' => 'Director de Plantel EMS', 'descripcion' => 'Alias institucional de Director de Plantel EMS', 'codigo_ambito' => 'SCHOOL', 'jerarquia' => 60, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'COORD', 'nombre' => 'Coordinador de Plantel EMS', 'descripcion' => 'Enlace operativo y pre-registro en plantel EMS', 'codigo_ambito' => 'SCHOOL', 'jerarquia' => 55, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'COORD_EMS', 'nombre' => 'Coordinador de Plantel EMS', 'descripcion' => 'Coordinación operativa de alumnos y eventos en plantel EMS', 'codigo_ambito' => 'SCHOOL', 'jerarquia' => 55, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DOC_EVAL', 'nombre' => 'Docente Evaluador', 'descripcion' => 'Evaluación académica y reactivos con exclusión estricta por plantel', 'codigo_ambito' => 'AXIS', 'jerarquia' => 50, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DOC_EMS', 'nombre' => 'Docente de Plantel EMS', 'descripcion' => 'Aportación y revisión de reactivos en ejes temáticos asignados', 'codigo_ambito' => 'AXIS', 'jerarquia' => 50, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DOC_ORIENT', 'nombre' => 'Docente de Orientación Vocacional', 'descripcion' => 'Acompañamiento vocacional de sustentantes del plantel EMS', 'codigo_ambito' => 'SCHOOL', 'jerarquia' => 50, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'DOC_ASESOR', 'nombre' => 'Docente Asesor EMS', 'descripcion' => 'Asesoría académica de estudiantes participantes en su plantel', 'codigo_ambito' => 'AXIS', 'jerarquia' => 45, 'es_sistema' => 1, 'activo' => 1],
            ['codigo_rol' => 'ALUM', 'nombre' => 'Alumno Sustentante', 'descripcion' => 'Participación individual del estudiante sustentante', 'codigo_ambito' => 'OWN', 'jerarquia' => 10, 'es_sistema' => 1, 'activo' => 1],
        ];

        foreach ($rolesCatalogo as $rol) {
            DB::table('cat_roles')->updateOrInsert(
                ['codigo_rol' => $rol['codigo_rol']],
                $rol
            );

            if (Schema::hasTable('roles')) {
                DB::table('roles')->updateOrInsert(
                    ['codigo_rol' => $rol['codigo_rol']],
                    [
                        'codigo_rol' => $rol['codigo_rol'],
                        'nombre' => $rol['nombre'],
                        'descripcion' => $rol['descripcion'],
                    ]
                );
            }
        }

        // Permiso explícito para alterar usuarios del mismo nivel jerárquico (no preasignado por defecto)
        DB::table('cat_permisos')->updateOrInsert(
            ['codigo_permiso' => 'rbac.editar_mismo_nivel'],
            [
                'codigo_permiso' => 'rbac.editar_mismo_nivel',
                'nombre' => 'Alterar cuentas del mismo nivel jerárquico',
                'modulo' => 'rbac',
                'codigo_ambito' => 'GLOBAL',
                'descripcion' => 'Autoriza explícitamente modificar, asignar rol o cambiar estado a otro usuario con el mismo nivel jerárquico.',
                'activo' => 1,
            ]
        );
    }

    private function provisionarCuentasCanonicasItnnYSuperAdmin(): void
    {
        $ahora = Carbon::now();
        $claveItnn = '18DIT0005W';
        $hashAdmin = Hash::make('Admin#2027!');

        // 1. Liberar retoiguana@nortenayarit.tecnm.mx si estaba asociado al alumno ABCE281222HTNSML00
        DB::transaction(function () use ($ahora, $claveItnn, $hashAdmin): void {
            $curpAlumnoDemo = 'ABCE281222HTNSML00';
            $alumnoPrevio = DB::table('cuentas_acceso')->where('curp', $curpAlumnoDemo)->first();
            if ($alumnoPrevio && strtolower((string) $alumnoPrevio->correo_acceso) === 'retoiguana@nortenayarit.tecnm.mx') {
                $correoSeguro = DB::table('cuentas_acceso')
                    ->where('correo_acceso', 'juan.perez@alumnos.tecnm.mx')
                    ->where('curp', '<>', $curpAlumnoDemo)
                    ->exists()
                    ? 'abce281222.alumno@nortenayarit.tecnm.mx'
                    : 'juan.perez@alumnos.tecnm.mx';

                DB::table('personas')
                    ->where('curp', $curpAlumnoDemo)
                    ->update(['correo_electronico' => $correoSeguro]);

                DB::table('cuentas_acceso')
                    ->where('curp', $curpAlumnoDemo)
                    ->update([
                        'correo_acceso' => $correoSeguro,
                        'es_canonico' => 0,
                    ]);

                DB::table('usuario_roles')
                    ->where('curp', $curpAlumnoDemo)
                    ->update(['es_canonico' => 0]);
            }

            // Si otro CURP distinto a ITNN000101HNNSAD00 aún tuviera retoiguana@nortenayarit.tecnm.mx, preservarlo sin colisión
            $otroConCorreo = DB::table('cuentas_acceso')
                ->where('correo_acceso', 'retoiguana@nortenayarit.tecnm.mx')
                ->where('curp', '<>', 'ITNN000101HNNSAD00')
                ->first();

            // 2. Asegurar 2do Super Administrador oficial: retoiguana@nortenayarit.tecnm.mx
            $curpSegundoSuperAdmin = $otroConCorreo ? $otroConCorreo->curp : 'ITNN000101HNNSAD00';
            if (!$otroConCorreo) {
                DB::table('personas')->updateOrInsert(
                    ['curp' => $curpSegundoSuperAdmin],
                    [
                        'curp' => $curpSegundoSuperAdmin,
                        'nombre' => 'Coordinación General',
                        'primer_apellido' => 'Reto Iguana',
                        'segundo_apellido' => 'ITNN',
                        'correo_electronico' => 'retoiguana@nortenayarit.tecnm.mx',
                        'telefono' => '3192330440',
                        'codigo_genero' => 'M',
                        'fecha_nacimiento' => '1985-01-01',
                        'codigo_postal' => '63610',
                        'fecha_registro' => $ahora,
                    ]
                );

                DB::table('cuentas_acceso')->updateOrInsert(
                    ['curp' => $curpSegundoSuperAdmin],
                    [
                        'curp' => $curpSegundoSuperAdmin,
                        'correo_acceso' => 'retoiguana@nortenayarit.tecnm.mx',
                        'metodo_autenticacion' => 'CONTRASENA',
                        'contrasena_hash' => $hashAdmin,
                        'codigo_rol' => 'SUPER_ADMIN',
                        'rol_activo' => 'SUPER_ADMIN',
                        'es_canonico' => 1,
                        'cuenta_confirmada' => 1,
                        'activo' => 1,
                        'ultimo_acceso' => $ahora,
                        'fecha_creacion' => $ahora,
                    ]
                );
            } else {
                DB::table('cuentas_acceso')
                    ->where('curp', $curpSegundoSuperAdmin)
                    ->update([
                        'codigo_rol' => 'SUPER_ADMIN',
                        'rol_activo' => 'SUPER_ADMIN',
                        'es_canonico' => 1,
                        'activo' => 1,
                    ]);
            }

            $this->asegurarRolYPlantel($curpSegundoSuperAdmin, 'SUPER_ADMIN', $claveItnn, 1, $ahora);
            $this->asegurarRolSecundario($curpSegundoSuperAdmin, 'ADM', 1, $ahora);

            // 3. Garantizar directorio completo de las 15 autoridades oficiales ITNN
            $canonicosItnn = [
                ['curp' => 'ADMI010101HNNSXX01', 'correo' => 'admin_service@nortenayarit.tecnm.mx', 'nombre' => 'Centro de Cómputo', 'ap1' => 'Administrador', 'ap2' => 'Sistemas', 'rol' => 'ADM', 'tel' => '3192345001'],
                ['curp' => 'DITN010101HNNDIR01', 'correo' => 'direccion@nortenayarit.tecnm.mx', 'nombre' => 'Dirección General', 'ap1' => 'ITNN', 'ap2' => 'Titular', 'rol' => 'DIR_ITNN', 'tel' => '3192345002'],
                ['curp' => 'SUBA010101HNNSUB01', 'correo' => 'subdireccion.academica@nortenayarit.tecnm.mx', 'nombre' => 'Subdirección', 'ap1' => 'Académica', 'ap2' => 'ITNN', 'rol' => 'SUB_ACAD', 'tel' => '3192345003'],
                ['curp' => 'ITNN000101HNNSAD04', 'correo' => 'administrativa@nortenayarit.tecnm.mx', 'nombre' => 'Subdirección', 'ap1' => 'Administrativa', 'ap2' => 'ITNN', 'rol' => 'SUB_ADM', 'tel' => '3192345004'],
                ['curp' => 'ITNN000101HNNSPL05', 'correo' => 'subdireccion.planeacion@nortenayarit.tecnm.mx', 'nombre' => 'Subdirección', 'ap1' => 'Planeación', 'ap2' => 'ITNN', 'rol' => 'SUB_PLAN', 'tel' => '3192345005'],
                ['curp' => 'PLAN010101HNNPLN01', 'correo' => 'planeacion@nortenayarit.tecnm.mx', 'nombre' => 'Roberto', 'ap1' => 'Méndez', 'ap2' => 'Peña', 'rol' => 'DPTO_PLAN', 'tel' => '3192345016'],
                ['curp' => 'VINC010101HNNVNC01', 'correo' => 'vinculacion@nortenayarit.tecnm.mx', 'nombre' => 'Gabriela', 'ap1' => 'Soto', 'ap2' => 'Rivas', 'rol' => 'DPTO_VINC', 'tel' => '3192345006'],
                ['curp' => 'ACAD010101HNNACD01', 'correo' => 'academico@nortenayarit.tecnm.mx', 'nombre' => 'Fernando', 'ap1' => 'Morales', 'ap2' => 'Castro', 'rol' => 'DPTO_ACAD', 'tel' => '3192345007'],
                ['curp' => 'ITNN000101HNNDPP08', 'correo' => 'd.ppp@nortenayarit.tecnm.mx', 'nombre' => 'Depto. Planeación', 'ap1' => 'Programación', 'ap2' => 'Presupuesto', 'rol' => 'DPTO_PPP', 'tel' => '3192345008'],
                ['curp' => 'ITNN000101HNNDEP09', 'correo' => 'ddep@nortenayarit.tecnm.mx', 'nombre' => 'División Estudios', 'ap1' => 'Profesionales', 'ap2' => 'ITNN', 'rol' => 'DPTO_DEP', 'tel' => '3192345009'],
                ['curp' => 'ITNN000101HNNDES10', 'correo' => 'escolares@nortenayarit.tecnm.mx', 'nombre' => 'Depto. Servicios', 'ap1' => 'Escolares', 'ap2' => 'ITNN', 'rol' => 'DPTO_ESC', 'tel' => '3192345010'],
                ['curp' => 'ITNN000101HNNECB11', 'correo' => 'ev.cb@nortenayarit.tecnm.mx', 'nombre' => 'Comité Ciencias', 'ap1' => 'Básicas', 'ap2' => 'Jurado', 'rol' => 'COMITE_CB', 'tel' => '3192345011'],
                ['curp' => 'ITNN000101HNNDIN12', 'correo' => 'ingenierias@nortenayarit.tecnm.mx', 'nombre' => 'Depto. Ingenierías', 'ap1' => 'Coordinación', 'ap2' => 'ITNN', 'rol' => 'DPTO_ING', 'tel' => '3192345012'],
                ['curp' => 'ITNN000101HNNDRF13', 'correo' => 'recursos.financieros@nortenayarit.tecnm.mx', 'nombre' => 'Depto. Recursos', 'ap1' => 'Financieros', 'ap2' => 'ITNN', 'rol' => 'DPTO_FIN', 'tel' => '3192345013'],
                ['curp' => 'ITNN000101HNNDRH14', 'correo' => 'recursos.humanos@nortenayarit.tecnm.mx', 'nombre' => 'Depto. Recursos', 'ap1' => 'Humanos', 'ap2' => 'ITNN', 'rol' => 'DPTO_RH', 'tel' => '3192345014'],
                ['curp' => 'ITNN000101HNNDRM15', 'correo' => 'recursos.materiales@nortenayarit.tecnm.mx', 'nombre' => 'Depto. Recursos', 'ap1' => 'Materiales', 'ap2' => 'ITNN', 'rol' => 'DPTO_MAT', 'tel' => '3192345015'],
            ];

            foreach ($canonicosItnn as $item) {
                $existentePorCorreo = DB::table('cuentas_acceso')->where('correo_acceso', $item['correo'])->first();
                $curpUso = $existentePorCorreo ? (string) $existentePorCorreo->curp : $item['curp'];

                if (!$existentePorCorreo) {
                    $existeCurp = DB::table('cuentas_acceso')->where('curp', $curpUso)->exists();
                    if (!$existeCurp) {
                        DB::table('personas')->updateOrInsert(
                            ['curp' => $curpUso],
                            [
                                'curp' => $curpUso,
                                'nombre' => $item['nombre'],
                                'primer_apellido' => $item['ap1'],
                                'segundo_apellido' => $item['ap2'],
                                'correo_electronico' => $item['correo'],
                                'telefono' => $item['tel'],
                                'codigo_genero' => 'M',
                                'fecha_nacimiento' => '1980-01-01',
                                'codigo_postal' => '63610',
                                'fecha_registro' => $ahora,
                            ]
                        );

                        DB::table('cuentas_acceso')->insert([
                            'curp' => $curpUso,
                            'correo_acceso' => $item['correo'],
                            'metodo_autenticacion' => 'CONTRASENA',
                            'contrasena_hash' => $hashAdmin,
                            'codigo_rol' => $item['rol'],
                            'rol_activo' => $item['rol'],
                            'es_canonico' => 1,
                            'cuenta_confirmada' => 1,
                            'activo' => 1,
                            'ultimo_acceso' => $ahora,
                            'fecha_creacion' => $ahora,
                        ]);
                    }
                } else {
                    DB::table('cuentas_acceso')
                        ->where('curp', $curpUso)
                        ->update([
                            'es_canonico' => 1,
                            'activo' => 1,
                        ]);
                }

                $this->asegurarRolYPlantel($curpUso, $item['rol'], $claveItnn, 1, $ahora);
            }

            // 4. Asegurar plantel 18DIT0005W a todo el personal directivo/departamental ITNN ya registrado
            $rolesItnn = [
                'ADM', 'SUPER_ADMIN', 'DIR_ITNN', 'SUB_ACAD', 'SUB_ADM', 'SUB_PLAN',
                'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD', 'DPTO_PPP', 'DPTO_DEP', 'DPTO_ESC',
                'COMITE_CB', 'DPTO_ING', 'DPTO_FIN', 'DPTO_RH', 'DPTO_MAT',
            ];
            $cuentasItnn = DB::table('cuentas_acceso')
                ->whereIn('codigo_rol', $rolesItnn)
                ->get(['curp', 'codigo_rol', 'es_canonico']);

            foreach ($cuentasItnn as $cta) {
                $this->asegurarRolYPlantel(
                    (string) $cta->curp,
                    (string) $cta->codigo_rol,
                    $claveItnn,
                    (int) ($cta->es_canonico ?? 0),
                    $ahora
                );
            }
        });
    }

    private function asegurarRolYPlantel(string $curp, string $rol, string $clavePlantel, int $esCanonico, Carbon $ahora): void
    {
        DB::table('usuario_roles')->updateOrInsert(
            ['curp' => $curp, 'codigo_rol' => $rol],
            [
                'es_principal' => 1,
                'es_canonico' => $esCanonico,
                'activo' => 1,
                'asignado_por_curp' => 'ADMI010101HNNSXX01',
                'fecha_asignacion' => $ahora,
            ]
        );

        DB::table('usuario_planteles')
            ->where('curp', $curp)
            ->where('clave_plantel', '<>', $clavePlantel)
            ->update(['es_principal' => 0]);

        DB::table('usuario_planteles')->updateOrInsert(
            ['curp' => $curp, 'clave_plantel' => $clavePlantel],
            [
                'es_principal' => 1,
                'activo' => 1,
                'asignado_por_curp' => 'ADMI010101HNNSXX01',
                'fecha_asignacion' => $ahora,
            ]
        );
    }

    private function asegurarRolSecundario(string $curp, string $rol, int $esCanonico, Carbon $ahora): void
    {
        DB::table('usuario_roles')->updateOrInsert(
            ['curp' => $curp, 'codigo_rol' => $rol],
            [
                'es_principal' => 0,
                'es_canonico' => $esCanonico,
                'activo' => 1,
                'asignado_por_curp' => 'ADMI010101HNNSXX01',
                'fecha_asignacion' => $ahora,
            ]
        );
    }

    private function actualizarVistas(): void
    {
        // 1. Vista usuario_planteles resolviendo 18DIT0005W desde perfil_institucional_itnn y planteles_medio_superior
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_rbac_usuario_planteles AS
            SELECT
                up.curp,
                up.clave_plantel,
                COALESCE(pi.nombre_oficial, pl.nombre) COLLATE utf8mb4_unicode_ci AS nombre_plantel,
                COALESCE(pi.nombre_corto, pl.nombre_corto) COLLATE utf8mb4_unicode_ci AS nombre_corto,
                COALESCE(IF(pi.clave_plantel IS NOT NULL, 'TECNM', NULL), pl.codigo_subsistema) COLLATE utf8mb4_unicode_ci AS codigo_subsistema,
                up.es_principal,
                up.activo,
                up.asignado_por_curp,
                up.fecha_asignacion
            FROM usuario_planteles up
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = up.clave_plantel
            LEFT JOIN perfil_institucional_itnn pi ON pi.clave_plantel = up.clave_plantel
            WHERE up.activo = 1;
        SQL);

        // 2. Vista principal de seguridad/usuarios con adscripción prioritaria en usuario_planteles y jerarquía
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_usuarios_seguridad_principal AS
            SELECT
                ca.curp AS curp,
                ca.correo_acceso AS correo_acceso,
                p.nombre AS nombre,
                p.primer_apellido AS primer_apellido,
                p.segundo_apellido AS segundo_apellido,
                p.telefono AS telefono,
                COALESCE(
                    NULLIF(TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), IFNULL(CONCAT(' ', p.segundo_apellido), ''))), ''),
                    ca.correo_acceso
                ) AS nombre_completo,
                ca.codigo_rol AS codigo_rol,
                COALESCE(ca.rol_activo, ca.codigo_rol) AS rol_activo,
                COALESCE(jr.jerarquia_maxima, cr.jerarquia, 10) AS jerarquia,
                COALESCE(cr.codigo_ambito, 'OWN') AS codigo_ambito,
                ca.es_canonico AS es_canonico,
                COALESCE(up_act.clave_plantel, cfg.clave_plantel, hdp.clave_plantel, pc.clave_plantel, d.clave_plantel_adscripcion, hap.clave_plantel) AS clave_plantel,
                COALESCE(pi.nombre_oficial, pl.nombre, pl.nombre_corto) COLLATE utf8mb4_unicode_ci AS nombre_plantel,
                COALESCE(IF(pi.clave_plantel IS NOT NULL, 'TECNM', NULL), pl.codigo_subsistema) COLLATE utf8mb4_unicode_ci AS codigo_subsistema,
                COALESCE(ca.foto_personal_url, ca.avatar_url) AS avatar_url,
                ca.activo AS activo,
                ca.ultimo_acceso AS ultimo_acceso
            FROM cuentas_acceso ca
            LEFT JOIN personas p ON p.curp = ca.curp
            LEFT JOIN cat_roles cr ON cr.codigo_rol = COALESCE(ca.rol_activo, ca.codigo_rol)
            LEFT JOIN (
                SELECT ur.curp, MAX(r.jerarquia) AS jerarquia_maxima
                FROM usuario_roles ur
                INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
                WHERE ur.activo = 1
                GROUP BY ur.curp
            ) jr ON jr.curp = ca.curp
            LEFT JOIN (
                SELECT up1.curp,
                       SUBSTRING_INDEX(GROUP_CONCAT(up1.clave_plantel ORDER BY up1.es_principal DESC, up1.fecha_asignacion DESC SEPARATOR ','), ',', 1) AS clave_plantel
                FROM usuario_planteles up1
                WHERE up1.activo = 1
                GROUP BY up1.curp
            ) up_act ON up_act.curp = ca.curp
            LEFT JOIN (
                SELECT curp_director_actual AS curp, MAX(clave_plantel) AS clave_plantel
                FROM planteles_configuracion
                WHERE deleted_at IS NULL AND curp_director_actual IS NOT NULL
                GROUP BY curp_director_actual
            ) cfg ON cfg.curp = ca.curp
            LEFT JOIN (
                SELECT curp, MAX(clave_plantel) AS clave_plantel
                FROM historial_directores_plantel
                WHERE fecha_fin IS NULL OR codigo_estado = 'ACT'
                GROUP BY curp
            ) hdp ON hdp.curp = ca.curp
            LEFT JOIN (
                SELECT curp_coordinador AS curp, MAX(clave_plantel) AS clave_plantel
                FROM plantel_coordinadores
                WHERE fecha_fin IS NULL OR codigo_estado = 'ACT'
                GROUP BY curp_coordinador
            ) pc ON pc.curp = ca.curp
            LEFT JOIN docentes d ON d.curp = ca.curp
            LEFT JOIN (
                SELECT curp, MAX(clave_plantel) AS clave_plantel
                FROM historial_alumnos_plantel
                WHERE fecha_fin IS NULL OR codigo_estado = 'ACT'
                GROUP BY curp
            ) hap ON hap.curp = ca.curp
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = COALESCE(up_act.clave_plantel, cfg.clave_plantel, hdp.clave_plantel, pc.clave_plantel, d.clave_plantel_adscripcion, hap.clave_plantel)
            LEFT JOIN perfil_institucional_itnn pi ON pi.clave_plantel = COALESCE(up_act.clave_plantel, cfg.clave_plantel, hdp.clave_plantel, pc.clave_plantel, d.clave_plantel_adscripcion, hap.clave_plantel);
        SQL);

        // 3. Vista de asignación de roles y ejes sin fallback falso a 18DIT0005W para cuentas sin plantel
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_usuarios_roles_asignacion AS
            SELECT
                c.curp,
                c.correo_acceso,
                p.nombre,
                p.primer_apellido,
                p.segundo_apellido,
                p.telefono,
                TRIM(CONCAT(COALESCE(p.nombre, ''), ' ', COALESCE(p.primer_apellido, ''), ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_completo,
                COALESCE(c.rol_activo, c.codigo_rol) AS codigo_rol_principal,
                COALESCE(cr.nombre, c.codigo_rol) AS nombre_rol_principal,
                COALESCE(jr.jerarquia_maxima, cr.jerarquia, 10) AS jerarquia,
                COALESCE(cr.codigo_ambito, 'OWN') AS codigo_ambito,
                cr.es_sistema AS rol_principal_es_sistema,
                c.es_canonico,
                c.activo,
                c.ultimo_acceso,
                ur_det.roles_asignados_detalle,
                ue_det.ejes_asignados,
                COALESCE(up_act.clave_plantel, ins_act.clave_plantel, hdp_act.clave_plantel, cdp_act.clave_plantel, plc_act.clave_plantel) AS clave_plantel,
                COALESCE(pi_final.nombre_oficial, pl_final.nombre, pl_final.nombre_corto) COLLATE utf8mb4_unicode_ci AS nombre_plantel,
                COALESCE(IF(pi_final.clave_plantel IS NOT NULL, 'TECNM', NULL), pl_final.codigo_subsistema) COLLATE utf8mb4_unicode_ci AS codigo_subsistema
            FROM cuentas_acceso c
            LEFT JOIN personas p ON p.curp = c.curp
            LEFT JOIN cat_roles cr ON cr.codigo_rol = COALESCE(c.rol_activo, c.codigo_rol)
            LEFT JOIN (
                SELECT ur.curp, MAX(r.jerarquia) AS jerarquia_maxima
                FROM usuario_roles ur
                INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
                WHERE ur.activo = 1
                GROUP BY ur.curp
            ) jr ON jr.curp = c.curp
            LEFT JOIN (
                SELECT
                    ur.curp,
                    GROUP_CONCAT(CONCAT(ur.codigo_rol, ':', COALESCE(cr2.nombre, ur.codigo_rol), ':', ur.es_principal) SEPARATOR '||') AS roles_asignados_detalle
                FROM usuario_roles ur
                LEFT JOIN cat_roles cr2 ON cr2.codigo_rol = ur.codigo_rol
                WHERE ur.activo = 1
                GROUP BY ur.curp
            ) ur_det ON ur_det.curp = c.curp
            LEFT JOIN (
                SELECT ue.curp, GROUP_CONCAT(ue.codigo_eje ORDER BY ue.codigo_eje SEPARATOR ',') AS ejes_asignados
                FROM usuario_ejes ue
                WHERE ue.activo = 1
                GROUP BY ue.curp
            ) ue_det ON ue_det.curp = c.curp
            LEFT JOIN (
                SELECT up1.curp, SUBSTRING_INDEX(GROUP_CONCAT(up1.clave_plantel ORDER BY up1.es_principal DESC, up1.fecha_asignacion DESC SEPARATOR ','), ',', 1) AS clave_plantel
                FROM usuario_planteles up1
                WHERE up1.activo = 1
                GROUP BY up1.curp
            ) up_act ON up_act.curp = c.curp
            LEFT JOIN (
                SELECT i1.curp_alumno AS curp, SUBSTRING_INDEX(GROUP_CONCAT(i1.clave_plantel ORDER BY i1.fecha_inscripcion DESC SEPARATOR ','), ',', 1) AS clave_plantel
                FROM inscripciones i1
                GROUP BY i1.curp_alumno
            ) ins_act ON ins_act.curp = c.curp
            LEFT JOIN (
                SELECT h1.curp, SUBSTRING_INDEX(GROUP_CONCAT(h1.clave_plantel ORDER BY h1.fecha_inicio DESC SEPARATOR ','), ',', 1) AS clave_plantel
                FROM historial_directores_plantel h1
                WHERE h1.fecha_fin IS NULL OR h1.codigo_estado = 'ACT'
                GROUP BY h1.curp
            ) hdp_act ON hdp_act.curp = c.curp
            LEFT JOIN (
                SELECT d1.curp_docente AS curp, MAX(d1.clave_plantel) AS clave_plantel
                FROM convocatoria_docentes_plantel d1
                GROUP BY d1.curp_docente
            ) cdp_act ON cdp_act.curp = c.curp
            LEFT JOIN (
                SELECT pc1.curp_coordinador AS curp, MAX(pc1.clave_plantel) AS clave_plantel
                FROM plantel_coordinadores pc1
                WHERE pc1.fecha_fin IS NULL OR pc1.codigo_estado = 'ACT'
                GROUP BY pc1.curp_coordinador
            ) plc_act ON plc_act.curp = c.curp
            LEFT JOIN planteles_medio_superior pl_final
                ON pl_final.clave_plantel = COALESCE(up_act.clave_plantel, ins_act.clave_plantel, hdp_act.clave_plantel, cdp_act.clave_plantel, plc_act.clave_plantel)
            LEFT JOIN perfil_institucional_itnn pi_final
                ON pi_final.clave_plantel = COALESCE(up_act.clave_plantel, ins_act.clave_plantel, hdp_act.clave_plantel, cdp_act.clave_plantel, plc_act.clave_plantel);
        SQL);

        // 4. Vista de búsqueda de planteles incluyendo 18DIT0005W (ITNN) para asignación administrativa sin mezclar EMS
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_planteles_busqueda_completa AS
            SELECT
                pl.clave_plantel COLLATE utf8mb4_unicode_ci AS clave_plantel,
                pl.nombre COLLATE utf8mb4_unicode_ci AS nombre,
                pl.codigo_subsistema COLLATE utf8mb4_unicode_ci AS codigo_subsistema,
                pl.participa_evento AS participa_evento,
                pl.activo AS activo,
                pl.deleted_at AS deleted_at,
                s.siglas COLLATE utf8mb4_unicode_ci AS siglas_subsistema,
                COALESCE(s.nombre_subsistema, s.nombre) COLLATE utf8mb4_unicode_ci AS nombre_subsistema,
                v.estado COLLATE utf8mb4_unicode_ci AS estado,
                v.municipio COLLATE utf8mb4_unicode_ci AS municipio,
                v.localidad COLLATE utf8mb4_unicode_ci AS localidad,
                v.codigo_postal COLLATE utf8mb4_unicode_ci AS codigo_postal,
                v.id_asentamiento COLLATE utf8mb4_unicode_ci AS id_asentamiento
            FROM planteles_medio_superior pl
            LEFT JOIN cat_subsistemas s ON s.cve_subsistema = pl.codigo_subsistema
            LEFT JOIN vw_planteles_medio_superior_detalle v ON v.clave_plantel = pl.clave_plantel
            WHERE pl.clave_plantel <> '18DIT0005W'
            UNION ALL
            SELECT
                pi.clave_plantel COLLATE utf8mb4_unicode_ci AS clave_plantel,
                pi.nombre_oficial COLLATE utf8mb4_unicode_ci AS nombre,
                'TECNM' COLLATE utf8mb4_unicode_ci AS codigo_subsistema,
                0 AS participa_evento,
                1 AS activo,
                NULL AS deleted_at,
                'TecNM' COLLATE utf8mb4_unicode_ci AS siglas_subsistema,
                'Tecnológico Nacional de México (Sede Anfitriona ITNN)' COLLATE utf8mb4_unicode_ci AS nombre_subsistema,
                'Nayarit' COLLATE utf8mb4_unicode_ci AS estado,
                'Ruiz' COLLATE utf8mb4_unicode_ci AS municipio,
                'Ruiz' COLLATE utf8mb4_unicode_ci AS localidad,
                pi.codigo_postal COLLATE utf8mb4_unicode_ci AS codigo_postal,
                pi.id_asentamiento COLLATE utf8mb4_unicode_ci AS id_asentamiento
            FROM perfil_institucional_itnn pi
            LIMIT 1000000;
        SQL);

        // 5. Vista de permisos por filas para pantalla RBAC tabular
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_cat_roles_permisos_filas AS
            SELECT
                cp.codigo_permiso,
                cp.nombre,
                cp.modulo,
                cp.codigo_ambito,
                cp.descripcion,
                cp.activo,
                COUNT(DISTINCT CASE WHEN rp.activo = 1 THEN rp.codigo_rol END) AS total_roles_asignados,
                GROUP_CONCAT(DISTINCT CASE WHEN rp.activo = 1 THEN rp.codigo_rol END ORDER BY rp.codigo_rol SEPARATOR ',') AS roles_asignados_csv
            FROM cat_permisos cp
            LEFT JOIN rol_permisos rp ON rp.codigo_permiso = cp.codigo_permiso
            GROUP BY cp.codigo_permiso, cp.nombre, cp.modulo, cp.codigo_ambito, cp.descripcion, cp.activo;
        SQL);
    }

    private function crearProcedimientosAlmacenados(): void
    {
        // Guard centralizado jerárquico y anti-alteración de pares
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_validar_gestion_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_validar_gestion_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_permitir_mismo_nivel TINYINT(1),
                IN p_codigo_rol_objetivo VARCHAR(20),
                IN p_permitir_auto_edicion TINYINT(1)
            )
            BEGIN
                DECLARE v_rol_actor VARCHAR(20) DEFAULT '';
                DECLARE v_ambito_actor VARCHAR(20) DEFAULT 'OWN';
                DECLARE v_jerarquia_actor INT DEFAULT 0;
                DECLARE v_jerarquia_objetivo INT DEFAULT 0;
                DECLARE v_es_canonico_objetivo TINYINT(1) DEFAULT 0;
                DECLARE v_rol_primario_objetivo VARCHAR(20) DEFAULT '';
                DECLARE v_tiene_permiso_pares TINYINT(1) DEFAULT 0;
                DECLARE v_plantel_actor VARCHAR(30) DEFAULT NULL;
                DECLARE v_mismo_plantel INT DEFAULT 0;
                DECLARE v_jerarquia_rol_solicitado INT DEFAULT 0;

                SELECT
                    COALESCE(MAX(r.jerarquia), 0),
                    SUBSTRING_INDEX(GROUP_CONCAT(ur.codigo_rol ORDER BY r.jerarquia DESC SEPARATOR ','), ',', 1),
                    SUBSTRING_INDEX(GROUP_CONCAT(r.codigo_ambito ORDER BY r.jerarquia DESC SEPARATOR ','), ',', 1)
                INTO v_jerarquia_actor, v_rol_actor, v_ambito_actor
                FROM usuario_roles ur
                INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
                WHERE ur.curp = p_curp_actor AND ur.activo = 1;

                IF v_jerarquia_actor = 0 THEN
                    SELECT COALESCE(r.jerarquia, 0), ca.codigo_rol, COALESCE(r.codigo_ambito, 'OWN')
                    INTO v_jerarquia_actor, v_rol_actor, v_ambito_actor
                    FROM cuentas_acceso ca
                    LEFT JOIN cat_roles r ON r.codigo_rol = ca.codigo_rol
                    WHERE ca.curp = p_curp_actor AND ca.activo = 1
                    LIMIT 1;
                END IF;

                IF v_jerarquia_actor = 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] No cuentas con una cuenta activa autorizada.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cuentas_acceso WHERE curp = p_curp_objetivo) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El usuario objetivo no existe.';
                END IF;

                SELECT COALESCE(MAX(r.jerarquia), 0)
                INTO v_jerarquia_objetivo
                FROM usuario_roles ur
                INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
                WHERE ur.curp = p_curp_objetivo AND ur.activo = 1;

                SELECT COALESCE(ca.es_canonico, 0), ca.codigo_rol, GREATEST(v_jerarquia_objetivo, COALESCE(r.jerarquia, 0))
                INTO v_es_canonico_objetivo, v_rol_primario_objetivo, v_jerarquia_objetivo
                FROM cuentas_acceso ca
                LEFT JOIN cat_roles r ON r.codigo_rol = ca.codigo_rol
                WHERE ca.curp = p_curp_objetivo
                LIMIT 1;

                -- Verificar permiso explícito rbac.editar_mismo_nivel en rol_permisos (sin bypass)
                SELECT CASE WHEN COUNT(*) > 0 THEN 1 ELSE 0 END
                INTO v_tiene_permiso_pares
                FROM usuario_roles ur
                INNER JOIN rol_permisos rp ON rp.codigo_rol = ur.codigo_rol AND rp.activo = 1
                WHERE ur.curp = p_curp_actor
                  AND ur.activo = 1
                  AND rp.codigo_permiso = 'rbac.editar_mismo_nivel';

                IF p_permitir_mismo_nivel = 1 THEN
                    SET v_tiene_permiso_pares = 1;
                END IF;

                IF p_curp_actor = p_curp_objetivo AND p_permitir_auto_edicion = 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Operación denegada: no puedes alterar tus propios privilegios ni desactivarte.';
                END IF;

                IF p_curp_actor <> p_curp_objetivo THEN
                    IF v_jerarquia_objetivo > v_jerarquia_actor THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Violación de jerarquía: no puedes modificar cuentas de un nivel superior.';
                    END IF;

                    IF v_jerarquia_objetivo = v_jerarquia_actor AND v_tiene_permiso_pares = 0 THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Regla de pares: ningún usuario del mismo nivel puede alterar a otro sin permiso explícito.';
                    END IF;
                END IF;

                IF p_codigo_rol_objetivo IS NOT NULL AND TRIM(p_codigo_rol_objetivo) <> '' THEN
                    SELECT COALESCE(jerarquia, 0) INTO v_jerarquia_rol_solicitado
                    FROM cat_roles WHERE codigo_rol = p_codigo_rol_objetivo AND activo = 1 LIMIT 1;

                    IF v_jerarquia_rol_solicitado = 0 THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El rol solicitado no existe o está inactivo.';
                    END IF;

                    IF v_jerarquia_rol_solicitado > v_jerarquia_actor THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] No puedes asignar un rol con jerarquía superior a la tuya.';
                    END IF;
                END IF;

                -- Alcance SCHOOL (Director de Plantel EMS): estrictamente limitado a su plantel y roles de plantel (< 60)
                IF v_ambito_actor = 'SCHOOL' AND v_jerarquia_actor < 70 THEN
                    SELECT up.clave_plantel INTO v_plantel_actor
                    FROM usuario_planteles up
                    WHERE up.curp = p_curp_actor AND up.activo = 1
                    ORDER BY up.es_principal DESC, up.fecha_asignacion DESC
                    LIMIT 1;

                    IF v_plantel_actor IS NULL OR TRIM(v_plantel_actor) = '' THEN
                        SELECT hdp.clave_plantel INTO v_plantel_actor
                        FROM historial_directores_plantel hdp
                        WHERE hdp.curp = p_curp_actor AND (hdp.fecha_fin IS NULL OR hdp.codigo_estado = 'ACT')
                        ORDER BY hdp.fecha_inicio DESC LIMIT 1;
                    END IF;

                    IF v_plantel_actor IS NULL OR TRIM(v_plantel_actor) = '' THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Tu cuenta de dirección EMS no tiene plantel activo asignado.';
                    END IF;

                    IF p_curp_actor <> p_curp_objetivo THEN
                        SELECT COUNT(*) INTO v_mismo_plantel
                        FROM (
                            SELECT curp, clave_plantel FROM usuario_planteles WHERE curp = p_curp_objetivo AND activo = 1
                            UNION ALL
                            SELECT curp, clave_plantel_adscripcion AS clave_plantel FROM docentes WHERE curp = p_curp_objetivo
                            UNION ALL
                            SELECT curp_coordinador AS curp, clave_plantel FROM plantel_coordinadores WHERE curp_coordinador = p_curp_objetivo AND (fecha_fin IS NULL OR codigo_estado = 'ACT')
                        ) t
                        WHERE t.clave_plantel = v_plantel_actor;

                        IF v_mismo_plantel = 0 THEN
                            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Acceso denegado: solo puedes gestionar personal asignado a tu plantel EMS.';
                        END IF;

                        IF v_es_canonico_objetivo = 1 OR v_rol_primario_objetivo = 'ALUM' THEN
                            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] El director de plantel solo gestiona personal docente/evaluador/coordinador/orientador de su plantel.';
                        END IF;
                    END IF;

                    IF p_codigo_rol_objetivo IS NOT NULL AND TRIM(p_codigo_rol_objetivo) <> ''
                       AND p_codigo_rol_objetivo NOT IN ('DOC_EVAL', 'DOC_EMS', 'COORD_EMS', 'COORD', 'DOC_ORIENT', 'DOC_ASESOR') THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Solo puedes asignar roles operativos de plantel (Evaluador, Docente, Coordinador, Orientador o Asesor).';
                    END IF;
                END IF;
            END;
        SQL);

        // Actualizar usuario (nombre, apellidos, correo, teléfono, contraseña Bcrypt opcional, plantel, estado opcional)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_actualizar_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_actualizar_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(80),
                IN p_segundo_apellido VARCHAR(80),
                IN p_correo VARCHAR(150),
                IN p_telefono VARCHAR(20),
                IN p_contrasena_hash VARCHAR(255),
                IN p_clave_plantel VARCHAR(30),
                IN p_permitir_mismo_nivel TINYINT(1)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;

                START TRANSACTION;
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, p_permitir_mismo_nivel, NULL, 1);

                IF TRIM(COALESCE(p_nombre, '')) = '' OR TRIM(COALESCE(p_primer_apellido, '')) = '' OR TRIM(COALESCE(p_correo, '')) = '' THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Nombre, primer apellido y correo son obligatorios.';
                END IF;

                IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE correo_acceso = TRIM(p_correo) AND curp <> p_curp_objetivo) THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] El correo institucional ya está asignado a otra cuenta.';
                END IF;

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico
                FROM cuentas_acceso WHERE curp = p_curp_objetivo FOR UPDATE;

                UPDATE personas
                SET nombre = TRIM(p_nombre),
                    primer_apellido = TRIM(p_primer_apellido),
                    segundo_apellido = NULLIF(TRIM(COALESCE(p_segundo_apellido, '')), ''),
                    correo_electronico = LOWER(TRIM(p_correo)),
                    telefono = COALESCE(NULLIF(TRIM(COALESCE(p_telefono, '')), ''), telefono)
                WHERE curp = p_curp_objetivo;

                UPDATE cuentas_acceso
                SET correo_acceso = LOWER(TRIM(p_correo)),
                    contrasena_hash = CASE WHEN TRIM(COALESCE(p_contrasena_hash, '')) <> '' THEN p_contrasena_hash ELSE contrasena_hash END
                WHERE curp = p_curp_objetivo;

                IF TRIM(COALESCE(p_clave_plantel, '')) <> '' AND v_es_canonico = 0 THEN
                    UPDATE usuario_planteles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                    INSERT INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                    VALUES (p_curp_objetivo, UPPER(TRIM(p_clave_plantel)), 1, 1, p_curp_actor, NOW())
                    ON DUPLICATE KEY UPDATE
                        es_principal = 1,
                        activo = 1,
                        asignado_por_curp = p_curp_actor,
                        fecha_asignacion = NOW();
                END IF;

                COMMIT;
                SELECT * FROM vw_usuarios_roles_asignacion WHERE curp = p_curp_objetivo LIMIT 1;
            END;
        SQL);

        // Activar / Desactivar cuenta con protección del último Super Admin activo
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_alternar_estado_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_alternar_estado_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_activo TINYINT(1),
                IN p_permitir_mismo_nivel TINYINT(1)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;
                DECLARE v_es_superadmin_obj TINYINT(1) DEFAULT 0;
                DECLARE v_superadmins_activos INT DEFAULT 0;

                START TRANSACTION;
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, p_permitir_mismo_nivel, NULL, 0);

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico
                FROM cuentas_acceso WHERE curp = p_curp_objetivo FOR UPDATE;

                IF p_activo = 0 AND v_es_canonico = 1 THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Las cuentas canónicas oficiales del ITNN no pueden desactivarse.';
                END IF;

                SELECT COUNT(*) INTO v_es_superadmin_obj
                FROM usuario_roles ur
                WHERE ur.curp = p_curp_objetivo AND ur.activo = 1 AND ur.codigo_rol IN ('ADM', 'SUPER_ADMIN');

                IF p_activo = 0 AND v_es_superadmin_obj > 0 THEN
                    SELECT COUNT(DISTINCT c.curp) INTO v_superadmins_activos
                    FROM cuentas_acceso c
                    INNER JOIN usuario_roles ur ON ur.curp = c.curp AND ur.activo = 1
                    WHERE c.activo = 1 AND ur.codigo_rol IN ('ADM', 'SUPER_ADMIN')
                    FOR UPDATE;

                    IF v_superadmins_activos <= 1 THEN
                        ROLLBACK;
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] Debe permanecer al menos un Super Administrador activo.';
                    END IF;
                END IF;

                UPDATE cuentas_acceso SET activo = p_activo WHERE curp = p_curp_objetivo;
                COMMIT;

                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_activo AS activo;
            END;
        SQL);

        // Sincronizar ejes temáticos en usuario_ejes (CSV 100% compatible MariaDB 10.4)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_sincronizar_ejes_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_sincronizar_ejes_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_ejes_csv MEDIUMTEXT,
                IN p_permitir_mismo_nivel TINYINT(1)
            )
            BEGIN
                DECLARE v_eje VARCHAR(20);
                DECLARE v_pos INT;
                DECLARE v_csv MEDIUMTEXT;

                START TRANSACTION;
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, p_permitir_mismo_nivel, NULL, 1);

                UPDATE usuario_ejes SET activo = 0 WHERE curp = p_curp_objetivo;

                SET v_csv = TRIM(COALESCE(p_ejes_csv, ''));
                WHILE LENGTH(v_csv) > 0 DO
                    SET v_pos = INSTR(v_csv, ',');
                    IF v_pos > 0 THEN
                        SET v_eje = UPPER(TRIM(SUBSTRING(v_csv, 1, v_pos - 1)));
                        SET v_csv = TRIM(SUBSTRING(v_csv, v_pos + 1));
                    ELSE
                        SET v_eje = UPPER(TRIM(v_csv));
                        SET v_csv = '';
                    END IF;

                    IF LENGTH(v_eje) > 0 THEN
                        IF NOT EXISTS (SELECT 1 FROM cat_ejes_conocimiento WHERE codigo_eje = v_eje AND activo = 1) THEN
                            ROLLBACK;
                            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Eje temático inválido o inactivo en catálogo oficial.';
                        END IF;

                        INSERT INTO usuario_ejes (curp, codigo_eje, activo, asignado_por_curp, fecha_asignacion)
                        VALUES (p_curp_objetivo, v_eje, 1, p_curp_actor, NOW())
                        ON DUPLICATE KEY UPDATE
                            activo = 1,
                            asignado_por_curp = p_curp_actor,
                            fecha_asignacion = NOW();
                    END IF;
                END WHILE;

                COMMIT;
                SELECT * FROM vw_rbac_usuario_ejes WHERE curp = p_curp_objetivo AND activo = 1;
            END;
        SQL);

        // Endurecer sp_rbac_asignar_rol_usuario, sp_rbac_revocar_rol_usuario y sp_rbac_asignar_plantel_usuario
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_asignar_rol_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_asignar_rol_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                DECLARE v_es_canonico_objetivo TINYINT(1) DEFAULT 0;

                START TRANSACTION;
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, 0, p_codigo_rol, 0);

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico_objetivo
                FROM cuentas_acceso WHERE curp = p_curp_objetivo FOR UPDATE;

                IF p_es_principal = 1 AND v_es_canonico_objetivo = 0 THEN
                    UPDATE usuario_roles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                    UPDATE cuentas_acceso SET codigo_rol = p_codigo_rol, rol_activo = p_codigo_rol WHERE curp = p_curp_objetivo;
                END IF;

                INSERT INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp_objetivo, p_codigo_rol, p_es_principal, v_es_canonico_objetivo, 1, p_curp_actor, NOW())
                ON DUPLICATE KEY UPDATE
                    activo = 1,
                    es_principal = GREATEST(es_principal, p_es_principal),
                    asignado_por_curp = p_curp_actor,
                    fecha_asignacion = NOW();

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_codigo_rol AS codigo_rol;
            END;
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_revocar_rol_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_revocar_rol_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_rol VARCHAR(20)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;
                DECLARE v_es_principal TINYINT(1) DEFAULT 0;
                DECLARE v_roles_activos INT DEFAULT 0;

                START TRANSACTION;
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, 0, p_codigo_rol, 0);

                SELECT COALESCE(es_canonico, 0), COALESCE(es_principal, 0)
                INTO v_es_canonico, v_es_principal
                FROM usuario_roles
                WHERE curp = p_curp_objetivo AND codigo_rol = p_codigo_rol
                LIMIT 1;

                IF v_es_canonico = 1 AND v_es_principal = 1 THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Operación bloqueada: no se puede revocar el rol principal de una cuenta canónica del ITNN.';
                END IF;

                SELECT COUNT(*) INTO v_roles_activos
                FROM usuario_roles WHERE curp = p_curp_objetivo AND activo = 1;

                IF v_roles_activos <= 1 AND v_es_principal = 1 THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El usuario debe conservar al menos un rol principal activo.';
                END IF;

                UPDATE usuario_roles SET activo = 0
                WHERE curp = p_curp_objetivo AND codigo_rol = p_codigo_rol;

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_codigo_rol AS codigo_rol_revocado;
            END;
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_asignar_plantel_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_asignar_plantel_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                START TRANSACTION;
                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, 0, NULL, 1);

                IF p_es_principal = 1 THEN
                    UPDATE usuario_planteles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                END IF;

                INSERT INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp_objetivo, UPPER(TRIM(p_clave_plantel)), p_es_principal, 1, p_curp_actor, NOW())
                ON DUPLICATE KEY UPDATE
                    es_principal = VALUES(es_principal),
                    activo = 1,
                    asignado_por_curp = p_curp_actor,
                    fecha_asignacion = NOW();

                COMMIT;
                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, UPPER(TRIM(p_clave_plantel)) AS clave_plantel;
            END;
        SQL);

        // Editar metadatos de un rol existente y crear/editar permisos de catálogo desde vista en filas
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_actualizar_rol');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_actualizar_rol(
                IN p_curp_actor CHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_nombre VARCHAR(50),
                IN p_descripcion VARCHAR(255),
                IN p_codigo_ambito VARCHAR(20),
                IN p_jerarquia INT,
                IN p_activo TINYINT(1)
            )
            BEGIN
                DECLARE v_jerarquia_actor INT DEFAULT 0;

                SELECT COALESCE(MAX(r.jerarquia), 0) INTO v_jerarquia_actor
                FROM usuario_roles ur
                INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
                WHERE ur.curp = p_curp_actor AND ur.activo = 1;

                IF v_jerarquia_actor < 100 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Solo el Super Administrador puede editar la definición de roles.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM cat_roles WHERE codigo_rol = p_codigo_rol) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El rol indicado no existe.';
                END IF;

                IF p_codigo_rol IN ('SUPER_ADMIN', 'ADM') AND p_activo = 0 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] No se puede desactivar el rol Super Administrador.';
                END IF;

                UPDATE cat_roles
                SET nombre = TRIM(p_nombre),
                    descripcion = TRIM(p_descripcion),
                    codigo_ambito = COALESCE(NULLIF(TRIM(p_codigo_ambito), ''), codigo_ambito),
                    jerarquia = CASE WHEN p_codigo_rol IN ('SUPER_ADMIN', 'ADM') THEN 100 ELSE LEAST(99, GREATEST(1, COALESCE(p_jerarquia, jerarquia))) END,
                    activo = CASE WHEN p_codigo_rol IN ('SUPER_ADMIN', 'ADM') THEN 1 ELSE COALESCE(p_activo, activo) END
                WHERE codigo_rol = p_codigo_rol;

                SELECT * FROM vw_rbac_roles_gestion WHERE codigo_rol = p_codigo_rol LIMIT 1;
            END;
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_guardar_permiso_catalogo');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_guardar_permiso_catalogo(
                IN p_curp_actor CHAR(18),
                IN p_codigo_permiso VARCHAR(60),
                IN p_nombre VARCHAR(100),
                IN p_modulo VARCHAR(50),
                IN p_codigo_ambito VARCHAR(20),
                IN p_descripcion VARCHAR(255),
                IN p_activo TINYINT(1)
            )
            BEGIN
                DECLARE v_jerarquia_actor INT DEFAULT 0;

                SELECT COALESCE(MAX(r.jerarquia), 0) INTO v_jerarquia_actor
                FROM usuario_roles ur
                INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
                WHERE ur.curp = p_curp_actor AND ur.activo = 1;

                IF v_jerarquia_actor < 100 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Solo el Super Administrador puede crear o personalizar permisos.';
                END IF;

                IF TRIM(COALESCE(p_codigo_permiso, '')) = '' OR TRIM(COALESCE(p_nombre, '')) = '' THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El código y nombre del permiso son obligatorios.';
                END IF;

                INSERT INTO cat_permisos (codigo_permiso, nombre, modulo, codigo_ambito, descripcion, activo)
                VALUES (
                    LOWER(TRIM(p_codigo_permiso)),
                    TRIM(p_nombre),
                    LOWER(COALESCE(NULLIF(TRIM(p_modulo), ''), 'general')),
                    UPPER(COALESCE(NULLIF(TRIM(p_codigo_ambito), ''), 'GLOBAL')),
                    TRIM(COALESCE(p_descripcion, '')),
                    COALESCE(p_activo, 1)
                )
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    modulo = VALUES(modulo),
                    codigo_ambito = VALUES(codigo_ambito),
                    descripcion = VALUES(descripcion),
                    activo = VALUES(activo);

                SELECT * FROM vw_cat_roles_permisos_filas WHERE codigo_permiso = LOWER(TRIM(p_codigo_permiso)) LIMIT 1;
            END;
        SQL);

        // SP para editar convocatoria existente (incluyendo activa actual) sin mutar su código PK
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_convocatoria');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_actualizar_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_nombre VARCHAR(150),
                IN p_anio SMALLINT,
                IN p_periodo VARCHAR(50),
                IN p_lema VARCHAR(200),
                IN p_objetivo_general TEXT,
                IN p_sede_campus VARCHAR(150),
                IN p_fecha_inicio_inscripcion DATE,
                IN p_fecha_cierre_inscripcion DATE,
                IN p_fecha_evento DATE,
                IN p_permite_registro TINYINT(1),
                IN p_activo TINYINT(1)
            )
            BEGIN
                DECLARE v_activas_otras INT DEFAULT 0;

                START TRANSACTION;

                IF NOT EXISTS (SELECT 1 FROM convocatorias WHERE codigo_convocatoria = p_codigo_convocatoria FOR UPDATE) THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La convocatoria indicada no existe.';
                END IF;

                IF TRIM(COALESCE(p_nombre, '')) = '' THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El nombre oficial de la convocatoria es obligatorio.';
                END IF;

                IF p_fecha_cierre_inscripcion < p_fecha_inicio_inscripcion THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La fecha de cierre no puede ser anterior al inicio de inscripciones.';
                END IF;

                IF p_activo = 0 THEN
                    SELECT COUNT(*) INTO v_activas_otras
                    FROM convocatorias
                    WHERE activo = 1 AND codigo_convocatoria <> p_codigo_convocatoria;

                    IF v_activas_otras = 0 THEN
                        ROLLBACK;
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] No se puede desactivar la única convocatoria vigente sin activar otra.';
                    END IF;
                ELSE
                    UPDATE convocatorias SET activo = 0 WHERE codigo_convocatoria <> p_codigo_convocatoria;
                END IF;

                UPDATE convocatorias
                SET nombre = TRIM(p_nombre),
                    anio = p_anio,
                    periodo = NULLIF(TRIM(COALESCE(p_periodo, '')), ''),
                    lema = COALESCE(NULLIF(TRIM(COALESCE(p_lema, '')), ''), lema),
                    objetivo_general = p_objetivo_general,
                    sede_campus = COALESCE(NULLIF(TRIM(COALESCE(p_sede_campus, '')), ''), sede_campus),
                    fecha_inicio_inscripcion = p_fecha_inicio_inscripcion,
                    fecha_cierre_inscripcion = p_fecha_cierre_inscripcion,
                    fecha_evento = p_fecha_evento,
                    permite_registro = p_permite_registro,
                    activo = p_activo
                WHERE codigo_convocatoria = p_codigo_convocatoria;

                COMMIT;
                SELECT * FROM vw_convocatorias_catalogo WHERE codigo_convocatoria = p_codigo_convocatoria LIMIT 1;
            END;
        SQL);
    }
};
