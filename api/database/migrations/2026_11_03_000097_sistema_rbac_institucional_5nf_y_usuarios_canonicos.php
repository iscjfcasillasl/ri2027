<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // 1. CATÁLOGO DE ÁMBITOS DE ACCESO (NIVEL 3 - DATA SCOPE, 5NF, SIN ENUM)
        // =====================================================================
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_ambitos_acceso (
                codigo_ambito VARCHAR(20) NOT NULL PRIMARY KEY,
                nombre VARCHAR(80) NOT NULL,
                descripcion VARCHAR(255) NULL,
                nivel_aislamiento INT NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $ambitos = [
            ['GLOBAL', 'Acceso Global Total', 'Acceso irrestricto a todos los registros de la plataforma', 100],
            ['INSTITUTION', 'Acceso Institucional ITNN', 'Acceso a registros institucionales consolidados de la sede anfitriona', 80],
            ['AGGREGATE', 'Acceso Estadístico Agregado', 'Acceso exclusivamente a indicadores consolidados y anonimizados', 70],
            ['SCHOOL', 'Aislamiento por Plantel EMS', 'Acceso estrictamente restringido a los registros del plantel asignado', 50],
            ['AXIS', 'Aislamiento por Eje y Exclusión de Plantel', 'Acceso a ejes asignados excluyendo sustentantes del propio plantel', 40],
            ['OWN', 'Aislamiento Individual Propio', 'Acceso exclusivamente a los registros pertenecientes al propio titular (CURP)', 10],
        ];

        foreach ($ambitos as [$codigo, $nombre, $desc, $nivel]) {
            DB::statement("
                INSERT INTO cat_ambitos_acceso (codigo_ambito, nombre, descripcion, nivel_aislamiento, activo)
                VALUES (?, ?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    descripcion = VALUES(descripcion),
                    nivel_aislamiento = VALUES(nivel_aislamiento),
                    activo = 1
            ", [$codigo, $nombre, $desc, $nivel]);
        }

        // =====================================================================
        // 2. EXTENSIÓN NO DESTRUCTIVA DE cat_roles Y SINCRONIZACIÓN DE 9 ROLES
        // =====================================================================
        if (Schema::hasTable('cat_roles')) {
            if (!Schema::hasColumn('cat_roles', 'codigo_ambito')) {
                DB::statement("ALTER TABLE cat_roles ADD COLUMN codigo_ambito VARCHAR(20) NOT NULL DEFAULT 'OWN'");
            }
            if (!Schema::hasColumn('cat_roles', 'jerarquia')) {
                DB::statement("ALTER TABLE cat_roles ADD COLUMN jerarquia INT NOT NULL DEFAULT 10");
            }
            if (!Schema::hasColumn('cat_roles', 'es_sistema')) {
                DB::statement("ALTER TABLE cat_roles ADD COLUMN es_sistema TINYINT(1) NOT NULL DEFAULT 1");
            }
            if (!Schema::hasColumn('cat_roles', 'activo')) {
                DB::statement("ALTER TABLE cat_roles ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1");
            }
        }

        $rolesCatalogo = [
            ['SUPER_ADMIN', 'Super Administrador', 'Administración absoluta de la plataforma, seguridad, roles y bitácoras', 'GLOBAL', 100],
            ['ADM', 'Super Administrador', 'Administración absoluta de la plataforma (alias canónico ADM)', 'GLOBAL', 100],
            ['DIR_ITNN', 'Director del ITNN', 'Supervisión general de la participación institucional y operación del evento en la sede anfitriona', 'INSTITUTION', 90],
            ['SUB_ACAD', 'Subdirección Académica ITNN', 'Supervisión de comités académicos, validación de resultados, desempates y cuadro de honor', 'INSTITUTION', 85],
            ['DPTO_ACAD', 'Departamento de Desarrollo Académico', 'Análisis psicométrico, reactivos críticos (>= 75% error), reportes pedagógicos y perfiles IQ/RIASEC', 'INSTITUTION', 75],
            ['DPTO_PLAN', 'Departamento de Planeación', 'Consulta de estadísticas de participación, tasas de conversión, cobertura y reportes agregados', 'AGGREGATE', 70],
            ['DPTO_VINC', 'Departamento de Vinculación', 'Gestión del directorio nacional EMS, enlaces, cartas compromiso y promoción de oferta educativa ITNN', 'INSTITUTION', 70],
            ['DIR_EMS', 'Director de Plantel EMS', 'Supervisión exclusiva de docentes, alumnos, resultados de exámenes, IQ y RIASEC de su plantel', 'SCHOOL', 60],
            ['DIR_PLANT', 'Director de Plantel EMS', 'Supervisión exclusiva de su institución de Educación Media Superior (alias canónico DIR_PLANT)', 'SCHOOL', 60],
            ['COORD', 'Coordinador de Plantel EMS', 'Gestión operativa de inscripciones y seguimiento de participantes de su plantel', 'SCHOOL', 55],
            ['COORD_EMS', 'Coordinador de Plantel EMS', 'Coordinador operativo de plantel EMS', 'SCHOOL', 55],
            ['DOC_EVAL', 'Docente Evaluador', 'Evaluación académica de reactivos y sustentantes de sus ejes asignados con exclusión estricta por plantel', 'AXIS', 50],
            ['ALUM', 'Alumno Sustentante', 'Participación individual en la Olimpiada Reto Iguana, sala de examen, test IQ/vocacional y resultados propios', 'OWN', 10],
        ];

        foreach ($rolesCatalogo as [$cod, $nom, $desc, $ambito, $jerarquia]) {
            DB::statement("
                INSERT INTO cat_roles (codigo_rol, nombre, descripcion, codigo_ambito, jerarquia, es_sistema, activo)
                VALUES (?, ?, ?, ?, ?, 1, 1)
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    descripcion = VALUES(descripcion),
                    codigo_ambito = VALUES(codigo_ambito),
                    jerarquia = VALUES(jerarquia),
                    es_sistema = 1,
                    activo = 1
            ", [$cod, $nom, $desc, $ambito, $jerarquia]);

            if (Schema::hasTable('roles')) {
                DB::statement("
                    INSERT INTO roles (codigo_rol, nombre, descripcion, activo)
                    VALUES (?, ?, ?, 1)
                    ON DUPLICATE KEY UPDATE
                        nombre = VALUES(nombre),
                        descripcion = VALUES(descripcion),
                        activo = 1
                ", [$cod, $nom, $desc]);
            }
        }

        // =====================================================================
        // 3. CATÁLOGO DE PERMISOS GRANULARES (NIVEL 2 - cat_permisos y rol_permisos)
        // =====================================================================
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_permisos (
                codigo_permiso VARCHAR(60) NOT NULL PRIMARY KEY,
                nombre VARCHAR(120) NOT NULL,
                modulo VARCHAR(40) NOT NULL,
                codigo_ambito VARCHAR(20) NOT NULL DEFAULT 'GLOBAL',
                descripcion VARCHAR(255) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                CONSTRAINT fk_cat_permisos_ambito FOREIGN KEY (codigo_ambito)
                    REFERENCES cat_ambitos_acceso (codigo_ambito)
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS rol_permisos (
                codigo_rol VARCHAR(20) NOT NULL,
                codigo_permiso VARCHAR(60) NOT NULL,
                codigo_ambito_efectivo VARCHAR(20) NOT NULL DEFAULT 'OWN',
                activo TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo_rol, codigo_permiso),
                CONSTRAINT fk_rol_permisos_rol FOREIGN KEY (codigo_rol)
                    REFERENCES cat_roles (codigo_rol)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_rol_permisos_permiso FOREIGN KEY (codigo_permiso)
                    REFERENCES cat_permisos (codigo_permiso)
                    ON DELETE CASCADE ON UPDATE CASCADE,
                CONSTRAINT fk_rol_permisos_ambito FOREIGN KEY (codigo_ambito_efectivo)
                    REFERENCES cat_ambitos_acceso (codigo_ambito)
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        $permisos = [
            ['planteles.view', 'Consultar planteles EMS', 'planteles', 'INSTITUTION', 'Consulta de directorio y participación de planteles EMS'],
            ['planteles.manage', 'Administrar planteles EMS', 'planteles', 'GLOBAL', 'Alta, edición y configuración de planteles EMS'],
            ['alumnos.view', 'Consultar padrón de alumnos', 'alumnos', 'INSTITUTION', 'Consulta general o institucional de alumnos inscritos'],
            ['alumnos.view_school', 'Consultar alumnos de su plantel', 'alumnos', 'SCHOOL', 'Consulta de alumnos inscritos exclusivamente en el plantel asignado'],
            ['alumnos.view_own', 'Consultar ficha propia de alumno', 'alumnos', 'OWN', 'Consulta exclusiva de la propia ficha de registro y folio'],
            ['alumnos.export', 'Exportar información de alumnos/participación', 'alumnos', 'AGGREGATE', 'Exportación autorizada de padrones o estadísticas de participación'],
            ['docentes.view', 'Consultar plantilla de docentes', 'docentes', 'SCHOOL', 'Consulta de docentes registrados según ámbito'],
            ['evaluadores.view', 'Consultar docentes evaluadores', 'evaluadores', 'SCHOOL', 'Consulta de personal docente designado como evaluador'],
            ['evaluadores.validate', 'Validar y acreditar evaluadores', 'evaluadores', 'INSTITUTION', 'Validación académica de comités y evaluadores designados'],
            ['reactivos.view', 'Consultar banco de reactivos', 'reactivos', 'AXIS', 'Consulta de reactivos por eje de conocimiento asignado'],
            ['reactivos.review', 'Revisar y evaluar reactivos', 'reactivos', 'AXIS', 'Evaluación técnica/pedagógica de reactivos y registro de observaciones'],
            ['reactivos.criticos', 'Analizar reactivos críticos (>= 75% error)', 'reactivos', 'INSTITUTION', 'Identificación psicométrica de reactivos con porcentaje de error >= 75%'],
            ['resultados.view', 'Consultar resultados de evaluaciones', 'resultados', 'SCHOOL', 'Consulta de puntajes y resultados de exámenes según ámbito'],
            ['resultados.evaluate', 'Calificar sustentantes asignados', 'resultados', 'AXIS', 'Evaluación de sustentantes respetando exclusión estricta por plantel'],
            ['resultados.approve', 'Validar y aprobar calificaciones finales', 'resultados', 'INSTITUTION', 'Validación oficial de resultados y dictámenes de desempate'],
            ['iq_riasec.view', 'Consultar diagnósticos IQ y perfil RIASEC', 'psicometria', 'SCHOOL', 'Consulta de resultados psicométricos de IQ y orientación vocacional STEM'],
            ['examenes.present', 'Presentar evaluaciones y simulacros', 'examenes', 'OWN', 'Acceso a sala de examen cronometrada, test IQ y encuesta vocacional'],
            ['metricas.view', 'Consultar estadísticas e indicadores', 'reportes', 'AGGREGATE', 'Consulta de tasas de conversión, retención, subsistemas y cobertura'],
            ['dictamenes.approve', 'Aprobar listas de ganadores y cuadro de honor', 'dictamenes', 'INSTITUTION', 'Autorización académica del cuadro de honor y desempates'],
            ['dictamenes.publish', 'Publicar dictámenes oficiales', 'dictamenes', 'GLOBAL', 'Publicación definitiva de dictámenes oficiales de la convocatoria'],
            ['diplomas.issue', 'Emitir diplomas y reconocimientos QR', 'diplomas', 'INSTITUTION', 'Expedición y descarga de reconocimientos oficiales con validación QR'],
            ['convocatorias.manage', 'Configurar convocatorias y ejes', 'convocatorias', 'GLOBAL', 'Administración de convocatorias, etapas y ejes de conocimiento'],
            ['usuarios.manage', 'Administrar cuentas de usuario', 'seguridad', 'GLOBAL', 'Consulta y administración de usuarios y accesos'],
            ['roles.manage', 'Administrar roles y permisos RBAC', 'seguridad', 'GLOBAL', 'Asignación y gestión de roles y matriz de permisos'],
            ['auditoria.view', 'Consultar bitácoras de auditoría', 'seguridad', 'GLOBAL', 'Consulta de auditoría inmutable de seguridad y operaciones'],
        ];

        foreach ($permisos as [$codPermiso, $nombre, $modulo, $ambitoDefault, $desc]) {
            DB::statement("
                INSERT INTO cat_permisos (codigo_permiso, nombre, modulo, codigo_ambito, descripcion, activo)
                VALUES (?, ?, ?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    modulo = VALUES(modulo),
                    codigo_ambito = VALUES(codigo_ambito),
                    descripcion = VALUES(descripcion),
                    activo = 1
            ", [$codPermiso, $nombre, $modulo, $ambitoDefault, $desc]);
        }

        // Matriz oficial Rol -> Permisos -> Ámbito Efectivo (Secciones 3, 4 y 10)
        $todosLosPermisos = array_column($permisos, 0);
        $matrizRolPermisos = [
            'SUPER_ADMIN' => array_fill_keys($todosLosPermisos, 'GLOBAL'),
            'ADM' => array_fill_keys($todosLosPermisos, 'GLOBAL'),
            'DIR_ITNN' => [
                'planteles.view' => 'INSTITUTION',
                'alumnos.view' => 'INSTITUTION',
                'docentes.view' => 'INSTITUTION',
                'evaluadores.view' => 'INSTITUTION',
                'resultados.view' => 'INSTITUTION',
                'iq_riasec.view' => 'INSTITUTION',
                'metricas.view' => 'INSTITUTION',
                'diplomas.issue' => 'INSTITUTION',
            ],
            'DIR_EMS' => [
                'planteles.view' => 'SCHOOL',
                'docentes.view' => 'SCHOOL',
                'alumnos.view' => 'SCHOOL',
                'alumnos.view_school' => 'SCHOOL',
                'resultados.view' => 'SCHOOL',
                'iq_riasec.view' => 'SCHOOL',
                'evaluadores.view' => 'SCHOOL',
                'metricas.view' => 'SCHOOL',
            ],
            'DIR_PLANT' => [
                'planteles.view' => 'SCHOOL',
                'docentes.view' => 'SCHOOL',
                'alumnos.view' => 'SCHOOL',
                'alumnos.view_school' => 'SCHOOL',
                'resultados.view' => 'SCHOOL',
                'iq_riasec.view' => 'SCHOOL',
                'evaluadores.view' => 'SCHOOL',
                'metricas.view' => 'SCHOOL',
            ],
            'COORD' => [
                'planteles.view' => 'SCHOOL',
                'docentes.view' => 'SCHOOL',
                'alumnos.view' => 'SCHOOL',
                'alumnos.view_school' => 'SCHOOL',
                'resultados.view' => 'SCHOOL',
            ],
            'COORD_EMS' => [
                'planteles.view' => 'SCHOOL',
                'docentes.view' => 'SCHOOL',
                'alumnos.view' => 'SCHOOL',
                'alumnos.view_school' => 'SCHOOL',
                'resultados.view' => 'SCHOOL',
            ],
            'DOC_EVAL' => [
                'reactivos.view' => 'AXIS',
                'reactivos.review' => 'AXIS',
                'resultados.view' => 'AXIS',
                'resultados.evaluate' => 'AXIS',
            ],
            'ALUM' => [
                'alumnos.view_own' => 'OWN',
                'examenes.present' => 'OWN',
                'resultados.view' => 'OWN',
                'iq_riasec.view' => 'OWN',
                'diplomas.issue' => 'OWN',
            ],
            'DPTO_VINC' => [
                'planteles.view' => 'INSTITUTION',
                'docentes.view' => 'INSTITUTION',
                'alumnos.view' => 'INSTITUTION',
                'metricas.view' => 'INSTITUTION',
            ],
            'DPTO_PLAN' => [
                'planteles.view' => 'AGGREGATE',
                'alumnos.view' => 'AGGREGATE',
                'alumnos.export' => 'AGGREGATE',
                'resultados.view' => 'AGGREGATE',
                'metricas.view' => 'AGGREGATE',
            ],
            'DPTO_ACAD' => [
                'reactivos.view' => 'INSTITUTION',
                'reactivos.criticos' => 'INSTITUTION',
                'resultados.view' => 'INSTITUTION',
                'iq_riasec.view' => 'INSTITUTION',
                'metricas.view' => 'INSTITUTION',
            ],
            'SUB_ACAD' => [
                'docentes.view' => 'INSTITUTION',
                'alumnos.view' => 'INSTITUTION',
                'evaluadores.view' => 'INSTITUTION',
                'evaluadores.validate' => 'INSTITUTION',
                'resultados.view' => 'INSTITUTION',
                'resultados.approve' => 'INSTITUTION',
                'dictamenes.approve' => 'INSTITUTION',
                'metricas.view' => 'INSTITUTION',
            ],
        ];

        foreach ($matrizRolPermisos as $codRol => $mapaPermisos) {
            foreach ($mapaPermisos as $codPermiso => $ambitoEfectivo) {
                DB::statement("
                    INSERT INTO rol_permisos (codigo_rol, codigo_permiso, codigo_ambito_efectivo, activo)
                    VALUES (?, ?, ?, 1)
                    ON DUPLICATE KEY UPDATE
                        codigo_ambito_efectivo = VALUES(codigo_ambito_efectivo),
                        activo = 1
                ", [$codRol, $codPermiso, $ambitoEfectivo]);
            }
        }

        // =====================================================================
        // 4. ASIGNACIONES RELACIONALES 5NF (usuario_roles, usuario_planteles, usuario_ejes)
        // =====================================================================
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS usuario_roles (
                curp CHAR(18) NOT NULL,
                codigo_rol VARCHAR(20) NOT NULL,
                es_principal TINYINT(1) NOT NULL DEFAULT 0,
                es_canonico TINYINT(1) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                asignado_por_curp CHAR(18) NULL,
                fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (curp, codigo_rol),
                CONSTRAINT fk_usuario_roles_rol FOREIGN KEY (codigo_rol)
                    REFERENCES cat_roles (codigo_rol)
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS usuario_planteles (
                curp CHAR(18) NOT NULL,
                clave_plantel VARCHAR(30) NOT NULL,
                es_principal TINYINT(1) NOT NULL DEFAULT 1,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                asignado_por_curp CHAR(18) NULL,
                fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (curp, clave_plantel)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS usuario_ejes (
                curp CHAR(18) NOT NULL,
                codigo_eje VARCHAR(20) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                asignado_por_curp CHAR(18) NULL,
                fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (curp, codigo_eje),
                CONSTRAINT fk_usuario_ejes_eje FOREIGN KEY (codigo_eje)
                    REFERENCES cat_ejes_conocimiento (codigo_eje)
                    ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS bitacora_auditoria_rbac (
                folio_evento_rbac VARCHAR(40) NOT NULL PRIMARY KEY,
                curp_actor CHAR(18) NULL,
                rol_activo VARCHAR(20) NULL,
                rol_simulado VARCHAR(20) NULL,
                modulo VARCHAR(60) NOT NULL,
                accion VARCHAR(80) NOT NULL,
                recurso_afectado VARCHAR(120) NULL,
                resultado_operacion VARCHAR(20) NOT NULL DEFAULT 'AUTORIZADO',
                motivo VARCHAR(255) NULL,
                direccion_ip VARCHAR(45) NULL,
                agente_usuario VARCHAR(255) NULL,
                fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_rbac_audit_actor (curp_actor),
                INDEX idx_rbac_audit_fecha (fecha_evento)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        if (Schema::hasTable('cuentas_acceso')) {
            if (!Schema::hasColumn('cuentas_acceso', 'es_canonico')) {
                DB::statement("ALTER TABLE cuentas_acceso ADD COLUMN es_canonico TINYINT(1) NOT NULL DEFAULT 0");
            }
            if (!Schema::hasColumn('cuentas_acceso', 'rol_activo')) {
                DB::statement("ALTER TABLE cuentas_acceso ADD COLUMN rol_activo VARCHAR(20) NULL");
            }
        }

        // =====================================================================
        // 5. SECCIÓN 16: RESPETO Y PROTECCIÓN DE USUARIOS CANÓNICOS ITNN
        // =====================================================================
        // Provisionar de forma idempotente (INSERT IGNORE) las 2 cuentas institucionales
        // faltantes del catálogo de 9 perfiles (DIR_ITNN y SUB_ACAD) sin tocar ninguna existente.
        $PerfilesFaltantesItnn = [
            [
                'curp' => 'DITN010101HNNDIR01',
                'nombre' => 'DIRECCIÓN GENERAL',
                'primer_apellido' => 'ITNN',
                'segundo_apellido' => 'TECNM',
                'email' => 'direccion@nortenayarit.tecnm.mx',
                'rol' => 'DIR_ITNN',
                'password' => 'DirectorITNN#2027',
            ],
            [
                'curp' => 'SUBA010101HNNSUB01',
                'nombre' => 'SUBDIRECCIÓN ACADÉMICA',
                'primer_apellido' => 'ITNN',
                'segundo_apellido' => 'TECNM',
                'email' => 'subdireccion.academica@nortenayarit.tecnm.mx',
                'rol' => 'SUB_ACAD',
                'password' => 'SubAcadITNN#2027',
            ],
        ];

        foreach ($PerfilesFaltantesItnn as $p) {
            $existePersona = DB::selectOne("SELECT curp FROM personas WHERE curp = ? LIMIT 1", [$p['curp']]);
            if (!$existePersona) {
                DB::statement("
                    INSERT IGNORE INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico, telefono)
                    VALUES (?, ?, ?, ?, ?, '3192320001')
                ", [$p['curp'], $p['nombre'], $p['primer_apellido'], $p['segundo_apellido'], $p['email']]);
            }

            $existeCuenta = DB::selectOne("SELECT curp FROM cuentas_acceso WHERE curp = ? OR correo_acceso = ? LIMIT 1", [$p['curp'], $p['email']]);
            if (!$existeCuenta) {
                DB::statement("
                    INSERT IGNORE INTO cuentas_acceso (curp, correo_acceso, contrasena_hash, codigo_rol, rol_activo, es_canonico, cuenta_confirmada, activo, ultimo_acceso)
                    VALUES (?, ?, ?, ?, ?, 1, 1, 1, NOW())
                ", [
                    $p['curp'],
                    $p['email'],
                    Hash::make($p['password']),
                    $p['rol'],
                    $p['rol'],
                ]);
            }
        }

        // Identificar y marcar como canónicas las cuentas institucionales existentes del ITNN
        $curpsCanonicos = [
            'ADMI010101HNNSXX01',
            'DITN010101HNNDIR01',
            'SUBA010101HNNSUB01',
            'VINC010101HNNVNC01',
            'PLAN010101HNNPLN01',
            'ACAD010101HNNACD01',
            'DIRE010101HNNEEE01',
            'DOCE800101MNNRXX01',
            'ALUM080808HNNPRT01',
        ];

        $placeholders = implode(',', array_fill(0, count($curpsCanonicos), '?'));
        DB::statement("
            UPDATE cuentas_acceso
            SET es_canonico = 1,
                rol_activo = COALESCE(rol_activo, codigo_rol)
            WHERE curp IN ($placeholders)
               OR correo_acceso LIKE '%@nortenayarit.tecnm.mx'
        ", $curpsCanonicos);

        DB::statement("
            UPDATE cuentas_acceso
            SET rol_activo = COALESCE(rol_activo, codigo_rol)
            WHERE rol_activo IS NULL
        ");

        // Sincronizar todas las cuentas existentes hacia usuario_roles sin pérdida de información
        DB::statement("
            INSERT INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
            SELECT
                c.curp,
                c.codigo_rol,
                1 AS es_principal,
                c.es_canonico,
                1 AS activo,
                'ADMI010101HNNSXX01' AS asignado_por_curp,
                NOW()
            FROM cuentas_acceso c
            INNER JOIN cat_roles r ON r.codigo_rol = c.codigo_rol
            ON DUPLICATE KEY UPDATE
                es_canonico = VALUES(es_canonico),
                activo = 1
        ");

        // Mapear equivalencias oficiales (ADM <-> SUPER_ADMIN, DIR_PLANT <-> DIR_EMS)
        DB::statement("
            INSERT INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
            SELECT curp, 'SUPER_ADMIN', 0, es_canonico, 1, 'ADMI010101HNNSXX01', NOW()
            FROM cuentas_acceso
            WHERE codigo_rol = 'ADM'
            ON DUPLICATE KEY UPDATE es_canonico = VALUES(es_canonico), activo = 1
        ");

        DB::statement("
            INSERT INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
            SELECT curp, 'DIR_EMS', 0, es_canonico, 1, 'ADMI010101HNNSXX01', NOW()
            FROM cuentas_acceso
            WHERE codigo_rol = 'DIR_PLANT'
            ON DUPLICATE KEY UPDATE es_canonico = VALUES(es_canonico), activo = 1
        ");

        // Otorgar al Super Admin canónico (ADMI010101HNNSXX01) los perfiles oficiales como secundarios
        // para permitir conmutación de perfil activo además del modo simulación aislado
        foreach (['DIR_ITNN', 'DIR_EMS', 'DOC_EVAL', 'ALUM', 'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD', 'SUB_ACAD'] as $rolSecundario) {
            DB::statement("
                INSERT IGNORE INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
                SELECT 'ADMI010101HNNSXX01', ?, 0, 1, 1, 'ADMI010101HNNSXX01', NOW()
                FROM cuentas_acceso
                WHERE curp = 'ADMI010101HNNSXX01'
            ", [$rolSecundario]);
        }

        // Sincronizar asignaciones de planteles hacia usuario_planteles desde tablas existentes
        if (Schema::hasTable('historial_directores_plantel')) {
            DB::statement("
                INSERT IGNORE INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                SELECT curp, clave_plantel, 1, 1, 'ADMI010101HNNSXX01', NOW()
                FROM historial_directores_plantel
                WHERE fecha_fin IS NULL AND clave_plantel IS NOT NULL
            ");
        }

        if (Schema::hasTable('docentes')) {
            DB::statement("
                INSERT IGNORE INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                SELECT curp, clave_plantel_adscripcion, 1, 1, 'ADMI010101HNNSXX01', NOW()
                FROM docentes
                WHERE clave_plantel_adscripcion IS NOT NULL
            ");
        }

        if (Schema::hasTable('historial_alumnos_plantel')) {
            DB::statement("
                INSERT IGNORE INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                SELECT curp, clave_plantel, 1, 1, 'ADMI010101HNNSXX01', NOW()
                FROM historial_alumnos_plantel
                WHERE fecha_fin IS NULL AND clave_plantel IS NOT NULL
            ");
        }

        // Asegurar adscripción de sede ITNN (18DIT0005W) a cuentas departamentales y directivas ITNN
        DB::statement("
            INSERT IGNORE INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
            SELECT curp, '18DIT0005W', 1, 1, 'ADMI010101HNNSXX01', NOW()
            FROM cuentas_acceso
            WHERE codigo_rol IN ('ADM', 'SUPER_ADMIN', 'DIR_ITNN', 'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD', 'SUB_ACAD')
        ");

        // Asegurar plantel por defecto a directores EMS que no tengan fila en usuario_planteles
        DB::statement("
            INSERT IGNORE INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
            SELECT c.curp,
                   COALESCE((SELECT p.clave_plantel FROM plantel_ems p WHERE p.activo = 1 ORDER BY p.clave_plantel ASC LIMIT 1), '18DTA0001Z'),
                   1, 1, 'ADMI010101HNNSXX01', NOW()
            FROM cuentas_acceso c
            LEFT JOIN usuario_planteles up ON up.curp = c.curp
            WHERE c.codigo_rol IN ('DIR_PLANT', 'DIR_EMS') AND up.curp IS NULL
        ");

        // Sincronizar ejes asignados a evaluadores en usuario_ejes
        DB::statement("
            INSERT IGNORE INTO usuario_ejes (curp, codigo_eje, activo, asignado_por_curp, fecha_asignacion)
            SELECT c.curp, e.codigo_eje, 1, 'ADMI010101HNNSXX01', NOW()
            FROM cuentas_acceso c
            INNER JOIN cat_ejes_conocimiento e ON e.codigo_eje IN ('MAT', 'FIS')
            WHERE c.codigo_rol = 'DOC_EVAL'
        ");

        // =====================================================================
        // 6. VISTAS 5NF PARA LECTURA EXCLUSIVA DESDE BACKEND (vw_rbac_*)
        // =====================================================================
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_rbac_ambitos_acceso AS
            SELECT codigo_ambito, nombre, descripcion, nivel_aislamiento, activo
            FROM cat_ambitos_acceso;

            CREATE OR REPLACE VIEW vw_rbac_roles AS
            SELECT
                r.codigo_rol,
                r.nombre,
                r.descripcion,
                r.codigo_ambito,
                a.nombre AS nombre_ambito,
                a.nivel_aislamiento,
                r.jerarquia,
                r.es_sistema,
                r.activo
            FROM cat_roles r
            LEFT JOIN cat_ambitos_acceso a ON a.codigo_ambito = r.codigo_ambito;

            CREATE OR REPLACE VIEW vw_rbac_permisos AS
            SELECT
                p.codigo_permiso,
                p.nombre,
                p.modulo,
                p.codigo_ambito,
                p.descripcion,
                p.activo
            FROM cat_permisos p;

            CREATE OR REPLACE VIEW vw_rbac_rol_permisos AS
            SELECT
                rp.codigo_rol,
                r.nombre AS nombre_rol,
                r.jerarquia,
                rp.codigo_permiso,
                p.nombre AS nombre_permiso,
                p.modulo,
                rp.codigo_ambito_efectivo,
                rp.activo
            FROM rol_permisos rp
            INNER JOIN cat_roles r ON r.codigo_rol = rp.codigo_rol
            INNER JOIN cat_permisos p ON p.codigo_permiso = rp.codigo_permiso
            WHERE rp.activo = 1 AND p.activo = 1;

            CREATE OR REPLACE VIEW vw_rbac_usuario_roles AS
            SELECT
                ur.curp,
                COALESCE(TRIM(CONCAT_WS(' ', pe.nombre, pe.primer_apellido, pe.segundo_apellido)), ur.curp) AS nombre_usuario,
                c.correo_acceso AS email,
                c.codigo_rol AS rol_cuenta_primario,
                COALESCE(c.rol_activo, c.codigo_rol) AS rol_activo_cuenta,
                c.es_canonico AS cuenta_es_canonica,
                ur.codigo_rol,
                r.nombre AS nombre_rol,
                r.codigo_ambito,
                r.jerarquia,
                ur.es_principal,
                ur.es_canonico AS rol_es_canonico,
                ur.activo,
                ur.asignado_por_curp,
                ur.fecha_asignacion
            FROM usuario_roles ur
            INNER JOIN cuentas_acceso c ON c.curp = ur.curp
            LEFT JOIN personas pe ON pe.curp = ur.curp
            INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol
            WHERE ur.activo = 1;

            CREATE OR REPLACE VIEW vw_rbac_usuario_permisos_efectivos AS
            SELECT DISTINCT
                ur.curp,
                ur.codigo_rol,
                r.jerarquia,
                rp.codigo_permiso,
                p.nombre AS nombre_permiso,
                p.modulo,
                rp.codigo_ambito_efectivo
            FROM usuario_roles ur
            INNER JOIN cat_roles r ON r.codigo_rol = ur.codigo_rol AND r.activo = 1
            INNER JOIN rol_permisos rp ON rp.codigo_rol = ur.codigo_rol AND rp.activo = 1
            INNER JOIN cat_permisos p ON p.codigo_permiso = rp.codigo_permiso AND p.activo = 1
            WHERE ur.activo = 1;

            CREATE OR REPLACE VIEW vw_rbac_usuario_planteles AS
            SELECT
                up.curp,
                up.clave_plantel,
                pl.nombre AS nombre_plantel,
                pl.nombre_corto,
                pl.codigo_subsistema,
                up.es_principal,
                up.activo,
                up.asignado_por_curp,
                up.fecha_asignacion
            FROM usuario_planteles up
            LEFT JOIN plantel_ems pl ON pl.clave_plantel = up.clave_plantel
            WHERE up.activo = 1;

            CREATE OR REPLACE VIEW vw_rbac_usuario_ejes AS
            SELECT
                ue.curp,
                ue.codigo_eje,
                e.nombre AS nombre_eje,
                e.descripcion AS descripcion_eje,
                ue.activo,
                ue.asignado_por_curp,
                ue.fecha_asignacion
            FROM usuario_ejes ue
            INNER JOIN cat_ejes_conocimiento e ON e.codigo_eje = ue.codigo_eje
            WHERE ue.activo = 1;

            CREATE OR REPLACE VIEW vw_rbac_usuarios_canonicos_itnn AS
            SELECT
                c.curp,
                COALESCE(TRIM(CONCAT_WS(' ', pe.nombre, pe.primer_apellido, pe.segundo_apellido)), c.curp) AS nombre_titular,
                c.correo_acceso AS email,
                c.codigo_rol,
                COALESCE(c.rol_activo, c.codigo_rol) AS rol_activo,
                r.nombre AS nombre_rol,
                r.codigo_ambito,
                r.jerarquia,
                c.es_canonico,
                CASE WHEN c.activo = 1 THEN 'ACTIVA' ELSE 'INACTIVA' END AS codigo_estado_cuenta,
                (SELECT up.clave_plantel FROM usuario_planteles up WHERE up.curp = c.curp AND up.activo = 1 ORDER BY up.es_principal DESC LIMIT 1) AS clave_plantel_asignada
            FROM cuentas_acceso c
            LEFT JOIN personas pe ON pe.curp = c.curp
            LEFT JOIN cat_roles r ON r.codigo_rol = COALESCE(c.rol_activo, c.codigo_rol)
            WHERE c.es_canonico = 1;

            CREATE OR REPLACE VIEW vw_rbac_bitacora_auditoria AS
            SELECT
                folio_evento_rbac,
                curp_actor,
                rol_activo,
                rol_simulado,
                modulo,
                accion,
                recurso_afectado,
                resultado_operacion,
                motivo,
                direccion_ip,
                agente_usuario,
                fecha_evento
            FROM bitacora_auditoria_rbac;
        ");

        // =====================================================================
        // 7. PROCEDIMIENTOS ALMACENADOS Y TRIGGERS DE SEGURIDAD RBAC (sp_rbac_*)
        // =====================================================================
        DB::unprepared("
            DROP TRIGGER IF EXISTS trg_cuentas_acceso_proteger_canonicos_del;
            CREATE TRIGGER trg_cuentas_acceso_proteger_canonicos_del
            BEFORE DELETE ON cuentas_acceso
            FOR EACH ROW
            BEGIN
                IF OLD.es_canonico = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Operación bloqueada: Las cuentas canónicas institucionales del ITNN están protegidas contra eliminación.';
                END IF;
            END;

            DROP PROCEDURE IF EXISTS sp_seguridad_obtener_permisos_usuario;
            CREATE PROCEDURE sp_seguridad_obtener_permisos_usuario(IN p_curp CHAR(18))
            BEGIN
                SELECT
                    c.curp,
                    c.codigo_rol AS rol_asignado,
                    COALESCE(c.rol_activo, c.codigo_rol) AS rol_activo,
                    c.es_canonico,
                    r.codigo_ambito,
                    r.jerarquia,
                    GROUP_CONCAT(DISTINCT rp.codigo_permiso ORDER BY rp.codigo_permiso SEPARATOR ',') AS permisos_csv
                FROM cuentas_acceso c
                LEFT JOIN cat_roles r ON r.codigo_rol = COALESCE(c.rol_activo, c.codigo_rol)
                LEFT JOIN usuario_roles ur ON ur.curp = c.curp AND ur.activo = 1
                LEFT JOIN rol_permisos rp ON rp.codigo_rol = ur.codigo_rol AND rp.activo = 1
                WHERE c.curp = p_curp
                GROUP BY c.curp, c.codigo_rol, c.rol_activo, c.es_canonico, r.codigo_ambito, r.jerarquia;
            END;

            DROP PROCEDURE IF EXISTS sp_rbac_asignar_rol_usuario;
            CREATE PROCEDURE sp_rbac_asignar_rol_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_rol VARCHAR(20),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                DECLARE v_rol_actor VARCHAR(20);
                DECLARE v_jerarquia_actor INT DEFAULT 0;
                DECLARE v_jerarquia_rol_nuevo INT DEFAULT 0;
                DECLARE v_es_canonico_objetivo TINYINT(1) DEFAULT 0;

                SELECT COALESCE(c.rol_activo, c.codigo_rol), COALESCE(r.jerarquia, 0)
                INTO v_rol_actor, v_jerarquia_actor
                FROM cuentas_acceso c
                LEFT JOIN cat_roles r ON r.codigo_rol = COALESCE(c.rol_activo, c.codigo_rol)
                WHERE c.curp = p_curp_actor
                LIMIT 1;

                SELECT COALESCE(jerarquia, 0) INTO v_jerarquia_rol_nuevo
                FROM cat_roles
                WHERE codigo_rol = p_codigo_rol
                LIMIT 1;

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico_objetivo
                FROM cuentas_acceso
                WHERE curp = p_curp_objetivo
                LIMIT 1;

                IF p_curp_actor = p_curp_objetivo AND v_rol_actor NOT IN ('SUPER_ADMIN', 'ADM') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Violación de seguridad RBAC: Ningún usuario puede autoasignarse permisos ni elevar su propio rol.';
                END IF;

                IF v_jerarquia_rol_nuevo > v_jerarquia_actor THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Violación de jerarquía RBAC: No puede asignar un rol con privilegios superiores a los propios.';
                END IF;

                IF v_es_canonico_objetivo = 1 AND v_rol_actor NOT IN ('SUPER_ADMIN', 'ADM') THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Operación bloqueada: Solo el Super Administrador puede gestionar roles de cuentas canónicas ITNN.';
                END IF;

                IF p_es_principal = 1 AND v_es_canonico_objetivo = 0 THEN
                    UPDATE usuario_roles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                    UPDATE cuentas_acceso SET codigo_rol = p_codigo_rol, rol_activo = p_codigo_rol WHERE curp = p_curp_objetivo;
                END IF;

                INSERT INTO usuario_roles (curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp_objetivo, p_codigo_rol, p_es_principal, v_es_canonico_objetivo, 1, p_curp_actor, NOW())
                ON DUPLICATE KEY UPDATE
                    activo = 1,
                    asignado_por_curp = p_curp_actor,
                    fecha_asignacion = NOW();

                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_codigo_rol AS codigo_rol;
            END;

            DROP PROCEDURE IF EXISTS sp_rbac_revocar_rol_usuario;
            CREATE PROCEDURE sp_rbac_revocar_rol_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_rol VARCHAR(20)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;
                DECLARE v_es_principal TINYINT(1) DEFAULT 0;

                IF p_curp_actor = p_curp_objetivo THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Violación de seguridad RBAC: No se permite modificar ni revocar los propios privilegios.';
                END IF;

                SELECT COALESCE(es_canonico, 0), COALESCE(es_principal, 0)
                INTO v_es_canonico, v_es_principal
                FROM usuario_roles
                WHERE curp = p_curp_objetivo AND codigo_rol = p_codigo_rol
                LIMIT 1;

                IF v_es_canonico = 1 AND v_es_principal = 1 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Operación bloqueada: No se permite eliminar ni degradar el rol institucional principal de un usuario canónico del ITNN.';
                END IF;

                UPDATE usuario_roles
                SET activo = 0
                WHERE curp = p_curp_objetivo AND codigo_rol = p_codigo_rol;

                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_codigo_rol AS codigo_rol_revocado;
            END;

            DROP PROCEDURE IF EXISTS sp_rbac_cambiar_perfil_activo;
            CREATE PROCEDURE sp_rbac_cambiar_perfil_activo(
                IN p_curp CHAR(18),
                IN p_codigo_rol VARCHAR(20)
            )
            BEGIN
                DECLARE v_tiene_rol INT DEFAULT 0;

                SELECT COUNT(*) INTO v_tiene_rol
                FROM usuario_roles
                WHERE curp = p_curp
                  AND codigo_rol = p_codigo_rol
                  AND activo = 1;

                IF v_tiene_rol = 0 THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Acceso denegado: El usuario no tiene asignado el perfil institucional solicitado.';
                END IF;

                UPDATE cuentas_acceso
                SET rol_activo = p_codigo_rol
                WHERE curp = p_curp;

                SELECT
                    c.curp,
                    c.codigo_rol AS rol_primario,
                    c.rol_activo,
                    r.nombre AS nombre_rol_activo,
                    r.codigo_ambito
                FROM cuentas_acceso c
                LEFT JOIN cat_roles r ON r.codigo_rol = c.rol_activo
                WHERE c.curp = p_curp
                LIMIT 1;
            END;

            DROP PROCEDURE IF EXISTS sp_rbac_asignar_plantel_usuario;
            CREATE PROCEDURE sp_rbac_asignar_plantel_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_es_principal TINYINT(1)
            )
            BEGIN
                IF p_es_principal = 1 THEN
                    UPDATE usuario_planteles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                END IF;

                INSERT INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp_objetivo, p_clave_plantel, p_es_principal, 1, p_curp_actor, NOW())
                ON DUPLICATE KEY UPDATE
                    es_principal = VALUES(es_principal),
                    activo = 1,
                    asignado_por_curp = p_curp_actor,
                    fecha_asignacion = NOW();

                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_clave_plantel AS clave_plantel;
            END;

            DROP PROCEDURE IF EXISTS sp_rbac_asignar_eje_usuario;
            CREATE PROCEDURE sp_rbac_asignar_eje_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_codigo_eje VARCHAR(20)
            )
            BEGIN
                INSERT INTO usuario_ejes (curp, codigo_eje, activo, asignado_por_curp, fecha_asignacion)
                VALUES (p_curp_objetivo, p_codigo_eje, 1, p_curp_actor, NOW())
                ON DUPLICATE KEY UPDATE
                    activo = 1,
                    asignado_por_curp = p_curp_actor,
                    fecha_asignacion = NOW();

                SELECT 'OK' AS estatus, p_curp_objetivo AS curp, p_codigo_eje AS codigo_eje;
            END;

            DROP PROCEDURE IF EXISTS sp_rbac_registrar_auditoria;
            CREATE PROCEDURE sp_rbac_registrar_auditoria(
                IN p_folio VARCHAR(40),
                IN p_curp_actor CHAR(18),
                IN p_rol_activo VARCHAR(20),
                IN p_rol_simulado VARCHAR(20),
                IN p_modulo VARCHAR(60),
                IN p_accion VARCHAR(80),
                IN p_recurso VARCHAR(120),
                IN p_resultado VARCHAR(20),
                IN p_motivo VARCHAR(255),
                IN p_ip VARCHAR(45),
                IN p_ua VARCHAR(255)
            )
            BEGIN
                INSERT INTO bitacora_auditoria_rbac (
                    folio_evento_rbac, curp_actor, rol_activo, rol_simulado,
                    modulo, accion, recurso_afectado, resultado_operacion,
                    motivo, direccion_ip, agente_usuario, fecha_evento
                ) VALUES (
                    p_folio, p_curp_actor, p_rol_activo, p_rol_simulado,
                    p_modulo, p_accion, p_recurso, p_resultado,
                    p_motivo, p_ip, p_ua, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    fecha_evento = NOW();
            END;
        ");
    }

    public function down(): void
    {
        DB::unprepared("
            DROP TRIGGER IF EXISTS trg_cuentas_acceso_proteger_canonicos_del;
            DROP PROCEDURE IF EXISTS sp_rbac_registrar_auditoria;
            DROP PROCEDURE IF EXISTS sp_rbac_asignar_eje_usuario;
            DROP PROCEDURE IF EXISTS sp_rbac_asignar_plantel_usuario;
            DROP PROCEDURE IF EXISTS sp_rbac_cambiar_perfil_activo;
            DROP PROCEDURE IF EXISTS sp_rbac_revocar_rol_usuario;
            DROP PROCEDURE IF EXISTS sp_rbac_asignar_rol_usuario;
            DROP VIEW IF EXISTS vw_rbac_bitacora_auditoria;
            DROP VIEW IF EXISTS vw_rbac_usuarios_canonicos_itnn;
            DROP VIEW IF EXISTS vw_rbac_usuario_ejes;
            DROP VIEW IF EXISTS vw_rbac_usuario_planteles;
            DROP VIEW IF EXISTS vw_rbac_usuario_permisos_efectivos;
            DROP VIEW IF EXISTS vw_rbac_usuario_roles;
            DROP VIEW IF EXISTS vw_rbac_rol_permisos;
            DROP VIEW IF EXISTS vw_rbac_permisos;
            DROP VIEW IF EXISTS vw_rbac_roles;
            DROP VIEW IF EXISTS vw_rbac_ambitos_acceso;
            DROP TABLE IF EXISTS bitacora_auditoria_rbac;
            DROP TABLE IF EXISTS usuario_ejes;
            DROP TABLE IF EXISTS usuario_planteles;
            DROP TABLE IF EXISTS usuario_roles;
            DROP TABLE IF EXISTS rol_permisos;
            DROP TABLE IF EXISTS cat_permisos;
            DROP TABLE IF EXISTS cat_ambitos_acceso;
        ");
    }
};
