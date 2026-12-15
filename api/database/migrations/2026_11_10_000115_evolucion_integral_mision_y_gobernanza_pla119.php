<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // =========================================================================
        // 1. EXTENSIONES DE COLUMNAS EXISTENTES (SIN AUTO_INCREMENT NI ENUM)
        // =========================================================================
        $agregarColumnaSiNoExiste = static function (string $tabla, string $columna, string $definicion): void {
            $existe = DB::selectOne(
                'SELECT 1 AS e FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
                [$tabla, $columna]
            );
            if (! $existe) {
                DB::statement("ALTER TABLE {$tabla} ADD COLUMN {$columna} {$definicion}");
            }
        };

        $crearIndice = static function (string $tabla, string $nombre, string $definicion): void {
            $existe = DB::selectOne(
                'SELECT 1 AS e FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
                [$tabla, $nombre]
            );
            if (! $existe) {
                try {
                    DB::statement("ALTER TABLE {$tabla} ADD INDEX {$nombre} ({$definicion})");
                } catch (\Throwable) {
                    // Omitir si ya existe o no aplica
                }
            }
        };

        $agregarColumnaSiNoExiste('imagenes_justificacion', 'hash_sha256_archivo', 'CHAR(64) NULL AFTER ruta_archivo');
        $agregarColumnaSiNoExiste('reprogramacion_ventana', 'codigo_fase', 'VARCHAR(20) NULL AFTER folio_examen');
        $agregarColumnaSiNoExiste('reprogramacion_ventana', 'folio_telefonico', 'VARCHAR(40) NULL AFTER codigo_fase');
        $agregarColumnaSiNoExiste('respuestas_alumnos', 'ruta_evidencia_imagen', 'VARCHAR(255) NULL');
        $agregarColumnaSiNoExiste('respuestas_alumnos', 'hash_sha256_evidencia', 'CHAR(64) NULL');

        $crearIndice('imagenes_justificacion', 'idx_img_just_hash', 'hash_sha256_archivo');
        $crearIndice('respuestas_alumnos', 'idx_resp_hash_evid', 'hash_sha256_evidencia');

        // =========================================================================
        // 2. NUEVAS TABLAS 5FN DEL PDF RECTOR (PKs NATURALES, CERO ENUM)
        // =========================================================================
        DB::statement("
            CREATE TABLE IF NOT EXISTS plantel_ventana_eje (
                codigo_ventana_eje VARCHAR(50) NOT NULL PRIMARY KEY,
                codigo_convocatoria VARCHAR(20) NOT NULL,
                clave_plantel VARCHAR(30) NOT NULL,
                codigo_eje VARCHAR(20) NOT NULL,
                fecha_apertura DATETIME NOT NULL,
                fecha_cierre DATETIME NOT NULL,
                tolerancia_minutos SMALLINT UNSIGNED NOT NULL DEFAULT 15,
                curp_autorizo CHAR(18) NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_ventana_conv_pl_eje (codigo_convocatoria, clave_plantel, codigo_eje),
                INDEX idx_ventana_plantel_eje (clave_plantel, codigo_eje, activo)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_consentimiento (
                codigo_consentimiento VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                acepta_vinculacion_vocacional TINYINT(1) NOT NULL DEFAULT 0,
                acepta_anonimato_orientador TINYINT(1) NOT NULL DEFAULT 1,
                estado_consentimiento VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
                tipo_asentimiento VARCHAR(30) NOT NULL DEFAULT 'ESTUDIANTE_DIRECTO',
                ip_registro VARCHAR(45) NULL,
                fecha_registro DATETIME NOT NULL,
                fecha_revocacion DATETIME NULL,
                UNIQUE KEY uq_consent_curp (curp_alumno),
                CONSTRAINT fk_consent_persona FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_macro_area_puntaje (
                codigo_puntaje VARCHAR(64) NOT NULL PRIMARY KEY,
                codigo_sesion_juego VARCHAR(50) NOT NULL,
                curp_alumno CHAR(18) NOT NULL,
                clave_macro_area VARCHAR(20) NOT NULL,
                puntaje_ponderado DECIMAL(8,2) NOT NULL DEFAULT 0.00,
                latencia_promedio_ms INT NOT NULL DEFAULT 0,
                z_score_subsistema DECIMAL(6,3) NOT NULL DEFAULT 0.000,
                actualizado_en DATETIME NOT NULL,
                UNIQUE KEY uq_pmap_ses_area (codigo_sesion_juego, clave_macro_area),
                INDEX idx_pmap_curp (curp_alumno),
                CONSTRAINT fk_pmap_persona FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE,
                CONSTRAINT fk_pmap_area FOREIGN KEY (clave_macro_area) REFERENCES cat_macro_area_conocimiento (clave_macro_area)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS perfil_arquetipo (
                codigo_registro_arq VARCHAR(64) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                codigo_sesion_juego VARCHAR(50) NOT NULL,
                arquetipo_1 VARCHAR(45) NOT NULL,
                prob_1 DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                arquetipo_2 VARCHAR(45) NOT NULL,
                prob_2 DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                arquetipo_3 VARCHAR(45) NOT NULL,
                prob_3 DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                nivel_confianza VARCHAR(20) NOT NULL DEFAULT 'BAJO',
                rondas_completadas TINYINT UNSIGNED NOT NULL DEFAULT 1,
                fecha_calculo DATETIME NOT NULL,
                UNIQUE KEY uq_parq_ses (codigo_sesion_juego),
                INDEX idx_parq_curp (curp_alumno),
                CONSTRAINT fk_parq_persona FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS dictamenes_doble_arbitro (
                codigo_asignacion VARCHAR(50) NOT NULL PRIMARY KEY,
                codigo_convocatoria VARCHAR(20) NOT NULL,
                codigo_eje VARCHAR(20) NOT NULL,
                curp_sustentante CHAR(18) NOT NULL,
                clave_plantel_sustentante VARCHAR(30) NOT NULL,
                curp_arbitro_a CHAR(18) NULL,
                curp_arbitro_b CHAR(18) NULL,
                curp_arbitro_c CHAR(18) NULL,
                puntaje_a DECIMAL(5,2) NULL,
                puntaje_b DECIMAL(5,2) NULL,
                puntaje_c DECIMAL(5,2) NULL,
                criterio_contenido_a DECIMAL(4,2) NULL,
                criterio_proc_a DECIMAL(4,2) NULL,
                criterio_claridad_a DECIMAL(4,2) NULL,
                criterio_contenido_b DECIMAL(4,2) NULL,
                criterio_proc_b DECIMAL(4,2) NULL,
                criterio_claridad_b DECIMAL(4,2) NULL,
                puntaje_consenso DECIMAL(5,2) NULL,
                requiere_tercer_arbitro TINYINT(1) NOT NULL DEFAULT 0,
                codigo_estado_dictamen VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
                observaciones_a TEXT NULL,
                observaciones_b TEXT NULL,
                observaciones_c TEXT NULL,
                fecha_asignacion DATETIME NOT NULL,
                fecha_cierre DATETIME NULL,
                INDEX idx_dda_sust (curp_sustentante, codigo_eje),
                INDEX idx_dda_estado (codigo_estado_dictamen, requiere_tercer_arbitro),
                CONSTRAINT fk_dda_sust FOREIGN KEY (curp_sustentante) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        DB::statement("
            CREATE TABLE IF NOT EXISTS seguimiento_egresados (
                codigo_seguimiento VARCHAR(50) NOT NULL PRIMARY KEY,
                curp_alumno CHAR(18) NOT NULL,
                codigo_convocatoria_origen VARCHAR(20) NOT NULL,
                anio_ingreso SMALLINT UNSIGNED NOT NULL,
                institucion_destino VARCHAR(200) NOT NULL,
                carrera_destino VARCHAR(150) NOT NULL,
                estudio_stem_itnn TINYINT(1) NOT NULL DEFAULT 0,
                estatus_academico VARCHAR(30) NOT NULL DEFAULT 'ASPIRANTE_INGRESO',
                observaciones TEXT NULL,
                fecha_registro DATETIME NOT NULL,
                INDEX idx_seg_curp (curp_alumno),
                INDEX idx_seg_conv (codigo_convocatoria_origen, anio_ingreso),
                CONSTRAINT fk_seg_egresado_persona FOREIGN KEY (curp_alumno) REFERENCES personas (curp) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");

        // =========================================================================
        // 3. SEMILLAS COMPLETAS DE CATÁLOGOS VACÍOS (TEMAS, INSIGNIAS, FIRMAS, SECCIONES)
        // =========================================================================
        $temasRonda = [
            ['TEMA-R1', 'N1', 'Crisis de Agua en Cafetería Escolar', 'Una fuga inesperada en la línea principal amenaza el servicio de la cafetería antes del recreo.', 1],
            ['TEMA-R2', 'N2', 'Apagón en el Taller Comunitario', 'Una variación de voltaje dejó fuera de línea los tableros y cultivos del módulo piloto.', 2],
            ['TEMA-R3', 'N3', 'Alerta Ambiental en el Río San Pedro', 'Lecturas anómalas de pH y señales cruzadas requieren filtrar ruido y sincronizar canales.', 3],
            ['TEMA-R4', 'N4', 'Integración Regional ITNN 4.0', 'Tu equipo diseña una propuesta combinando el Laboratorio Vivo del ITNN con impacto comunitario.', 4],
            ['TEMA-R5', 'N5', 'Megacrisis Multi-Sistema en Campus', 'Tus rutas preferidas quedan bloqueadas justo durante la evaluación estatal y debes improvisar.', 5],
        ];
        foreach ($temasRonda as [$cod, $codNivel, $tit, $prem, $ordenTema]) {
            DB::statement(
                'INSERT IGNORE INTO cat_tema_ronda (codigo_tema, codigo_nivel, titulo, narrativa_intro, orden) VALUES (?, ?, ?, ?, ?)',
                [$cod, $codNivel, $tit, $prem, $ordenTema]
            );
        }

        // Conservar las 5 INS-* activas para pruebas existentes y sumar insignias faltantes del PDF Rector
        $insigniasNuevas = [
            ['INS-PERSISTENTE', 'Espíritu Persistente', 'Superaste un imprevisto en modo fracaso controlado y retomaste la ruta sin rendirte.', 'fas fa-shield-heart', 'Recuperarse tras fallo en Ronda 2+'],
            ['INS-ANALITICO', 'Mente Analítica', 'Contrastaste evidencia antes de decidir bajo restricción de tiempo.', 'fas fa-magnifying-glass-chart', 'Consistencia analítica en nodos y circuitos'],
            ['INS-ESTRATEGA', 'Estratega Territorial', 'Balanceaste presupuesto y múltiples ámbitos en la Construcción Regional N4.', 'fas fa-chess', 'Combinar módulos ITNN + externos bajo presupuesto'],
            ['INS-MAESTRO', 'Maestro de Sincronía', 'Superaste microjuegos críticos con precisión de zona verde sin penalizaciones.', 'fas fa-bullseye', 'Calibración y sincronía de precisión'],
            ['INS-VELOCISTA', 'Instinto Velocista', 'Tomaste decisiones firmes con latencia menor a 4 segundos en momentos clave.', 'fas fa-bolt', 'Latencia de decisión < 4000 ms sostenida'],
            ['INS-IMPERTURBABLE', 'Pulso Imperturbable', 'Estabilizaste los 3 indicadores de crisis N5 por debajo de umbral sin colapsar.', 'fas fa-mountain', 'Supervivencia N5 sin alertas rojas'],
            ['INS-HIBRIDO', 'Perfil Híbrido Multidisciplinario', 'Integraste áreas científicas, tecnológicas y sociales en equilibrio.', 'fas fa-dna', 'Balance entre macro-áreas distintas en N4/N5'],
            ['INS-PERFECCIONISTA', 'Ejecuciòn Perfeccionista', 'Completaste las 5 rondas de metamorfosis de La Cría hasta La Iguana Alfa.', 'fas fa-gem', 'Completar ciclo completo 5 rondas'],
        ];
        foreach ($insigniasNuevas as [$cod, $nom, $desc, $ico, $crit]) {
            DB::statement(
                'INSERT IGNORE INTO cat_insignia (codigo_insignia, nombre_insignia, descripcion, icono_asset, criterio_desbloqueo, activo) VALUES (?, ?, ?, ?, ?, 1)',
                [$cod, $nom, $desc, $ico, $crit]
            );
        }

        // Estados de reprogramación
        foreach ([
            ['SOLICITADA', 'Solicitud registrada por contingencia'],
            ['APROBADA', 'Reprogramación aprobada por Subdirección Académica'],
            ['RECHAZADA', 'Solicitud improcedente o fuera de plazo'],
            ['EXPIRADA', 'Ventana de contingencia vencida (más de 3 días hábiles)'],
        ] as [$codEst, $nomEst]) {
            DB::statement(
                'INSERT IGNORE INTO cat_estado_reprogramacion (codigo_estado, nombre, activo) VALUES (?, ?, 1)',
                [$codEst, $nomEst]
            );
        }

        // Semillas de firmantes autorizados y firma autógrafa digital del Director ITNN (obligatorio PDF)
        $curpDirector = DB::table('cuentas_acceso')->where('codigo_rol', 'DIR_ITNN')->value('curp') ?? 'DITN010101HNNDIR01';
        $curpSubAcad = DB::table('cuentas_acceso')->where('codigo_rol', 'SUB_ACAD')->value('curp') ?? 'SUBA010101HNNSUB01';

        if (DB::table('personas')->where('curp', $curpDirector)->exists()) {
            DB::statement(
                'INSERT IGNORE INTO cat_firmante_autorizado (codigo_firmante, curp, cargo_oficial, institucion, vigente_desde, activo) VALUES (?, ?, ?, ?, CURDATE(), 1)',
                ['FIRM-DIR-ITNN-2027', $curpDirector, 'Director General del Instituto Tecnológico del Norte de Nayarit', 'TecNM Campus Norte de Nayarit']
            );
            $hashFirma = hash('sha256', $curpDirector . '|ITNN|FIRMA_AUTOGRAFA_OFICIAL_2027');
            DB::statement(
                'INSERT IGNORE INTO usuario_firma_autografa (codigo_firma, curp, ruta_imagen_firma, hash_sha256_firma, fecha_registro, activo) VALUES (?, ?, ?, ?, NOW(), 1)',
                ['FIRM-AUT-DIR-ITNN-2027', $curpDirector, 'img/firma_director_itnn.png', $hashFirma]
            );
        }
        if (DB::table('personas')->where('curp', $curpSubAcad)->exists()) {
            DB::statement(
                'INSERT IGNORE INTO cat_firmante_autorizado (codigo_firmante, curp, cargo_oficial, institucion, vigente_desde, activo) VALUES (?, ?, ?, ?, CURDATE(), 1)',
                ['FIRM-SUB-ACAD-2027', $curpSubAcad, 'Subdirección Académica — Coordinación General del Evento', 'TecNM Campus Norte de Nayarit']
            );
        }

        // =========================================================================
        // 4. CONVOCATORIA VIVA (16 SECCIONES + BLOQUES + HITOS + PREMIOS + CONTACTO)
        // =========================================================================
        $convRow = DB::table('convocatorias')->where('activo', 1)->orderByDesc('anio')->first()
            ?? DB::table('convocatorias')->orderByDesc('anio')->first();
        $codigoConv = (string) ($convRow->codigo_convocatoria ?? 'CONV2027');

        foreach ([
            ['PROPOSITO', 'Propósito e Identidad Dual STEM'],
            ['DIRIGIDA_A', 'Población Convocada y Requisitos'],
            ['INSCRIPCION', 'Inscripción Institucional por Plantel EMS'],
            ['DISCIPLINAS', 'Ejes Disciplinares y Subtemas'],
            ['VENTANAS', 'Ventanas de Aplicación y Horarios'],
            ['METAMORFOSIS', 'Misión Instinto: De la Cría al Alfa'],
            ['FASES', 'Etapas Clasificatoria y Final Estatal'],
            ['EVALUACION', 'Evaluación Colegiada y Doble Árbitro'],
            ['DESEMPATE', 'Criterios Jerárquicos de Desempate'],
            ['CONTINGENCIAS', 'Reprogramación por Contingencias'],
            ['SEGURIDAD', 'Integridad, Anticolusión y Evidencias'],
            ['PREMIOS', 'Premios, Medallas y Becas ITNN'],
            ['FIRMAS', 'Validación Oficial QR y Firmas'],
            ['PRIVACIDAD', 'Consentimiento LGPDPPSO'],
            ['CRONOGRAMA', 'Calendario Oficial de Hitos'],
            ['CONTACTO', 'Sede Anfitriona y Directorio'],
        ] as [$codTs, $nomTs]) {
            DB::statement('INSERT IGNORE INTO cat_tipo_seccion_convocatoria (codigo_tipo_seccion, nombre, activo) VALUES (?, ?, 1)', [$codTs, $nomTs]);
        }

        foreach ([
            ['PARRAFO', 'Párrafo Descriptivo'],
            ['LISTA', 'Lista Estructurada de Puntos'],
            ['TABLA', 'Tabla Comparativa'],
            ['DESTACADO', 'Aviso o Criterio Normativo'],
        ] as [$codTb, $nomTb]) {
            DB::statement('INSERT IGNORE INTO cat_tipo_bloque_convocatoria (codigo_tipo_bloque, nombre, activo) VALUES (?, ?, 1)', [$codTb, $nomTb]);
        }

        $secciones16 = [
            ['SEC-01-PROPOSITO', 'PROPOSITO', '1. Presentación y Estrategia Dual STEM ITNN', 1, 'El Instituto Tecnológico del Norte de Nayarit (TecNM Campus Ruiz) convoca a la Olimpiada del Conocimiento Reto Iguana 2027 para articular el talento científico de Nivel Medio Superior con la ingeniería y las ciencias aplicadas.'],
            ['SEC-02-POBLACION', 'DIRIGIDA_A', '2. Población Destinataria y Elegibilidad', 2, 'Estudiantes regulares inscritos en cualquier subsistema de Educación Media Superior (DGETI, DGETAyCM, CECyTE, COBAEN, CONALEP, Telebachillerato e incorporadas) en Nayarit y estados limítrofes.'],
            ['SEC-03-INSCRIPCION', 'INSCRIPCION', '3. Registro Directo por Plantel EMS (Cero Auto Pre-Registro)', 3, 'Cada participante debe ser registrado e inscrito exclusivamente por la Dirección o Coordinación de su Plantel EMS de procedencia utilizando CURP oficial verificada y correo institucional activo.'],
            ['SEC-04-EJES', 'DISCIPLINAS', '4. Ejes de Conocimiento Evaluados', 4, 'Matemáticas Aplicadas, Física Experimental, Química y Biología / Desarrollo Regional, con reactivos calibrados por subsistema y comité académico.'],
            ['SEC-05-VENTANAS', 'VENTANAS', '5. Ventanas Diferidas por Plantel y Turno', 5, 'Cada Plantel EMS cuenta con ventana horaria dedicada por eje temático (plantel_ventana_eje) para garantizar concurrencia estable de hasta 1,000 sustentantes simultáneos.'],
            ['SEC-06-TEKI', 'METAMORFOSIS', '6. Experiencia Lúdica: De la Cría a la Iguana Alfa', 6, 'Antes de presentar el examen formal, todo sustentante acompaña a Tekí en Misión Instinto a través de 5 rondas de metamorfosis (La Cría, El Escamoso, La Cresta de Fuego, El Dragón de la Selva y La Iguana Alfa) para obtener su Pase Oficial sin estigmatización numérica.'],
            ['SEC-07-FASES', 'FASES', '7. Estructura Oficial en Dos Fases', 7, 'Fase 1 Virtual Clasificatoria (120 minutos cronometrados en servidor y exclusión estricta de reactivos del plantel origen) y Fase 2 Final Estatal Presencial en Campus Ruiz, Nayarit.'],
            ['SEC-08-EVALUACION', 'EVALUACION', '8. Evaluación Colegiada Doble Árbitro Ciego', 8, 'Los reactivos abiertos con justificación fotográfica y las soluciones de Fase Final son dictaminados por dos árbitros externos de planteles distintos (Árbitro A y Árbitro B). Ante discrepancias >= 20% interviene un tercer árbitro dirimente (Árbitro C).'],
            ['SEC-09-DESEMPATE', 'DESEMPATE', '9. Criterios Jerárquicos de Desempate', 9, '1) Mayor puntaje en reactivos críticos de alto rigor; 2) Menor tiempo neto acumulado en Fase 1; 3) Dictamen colegiado de claridad procedimental.'],
            ['SEC-10-CONTINGENCIA', 'CONTINGENCIAS', '10. Protocolo de Reprogramación por Contingencia', 10, 'Ante fallas de energía o conectividad documentadas vía telefónica, la Subdirección Académica podrá autorizar hasta 1 reprogramación por fase dentro de los 3 días hábiles siguientes a la jornada afectada.'],
            ['SEC-11-INTEGRIDAD', 'SEGURIDAD', '11. Seguridad Criptográfica y Anticolusión', 11, 'Cada fotografía de procedimiento registra huella SHA-256 verificable para prevenir colusión; la sesión destruye tokens JWT y cookies al concluir para garantizar cero reutilización.'],
            ['SEC-12-PREMIOS', 'PREMIOS', '12. Estímulos, Medallas y Becas Académicas', 12, 'Todos los participantes y docentes asesores reciben constancia curricular con firma digital del Director del ITNN y código QR verificable; los primeros lugares reciben medalla estatal y exención de inscripción al ITNN.'],
            ['SEC-13-FIRMAS', 'FIRMAS', '13. Validación de Firmas Autógrafas Oficiales', 13, 'Todo reconocimiento, diploma o constancia incluye obligatoriamente la firma autógrafa certificada de la Dirección General del ITNN y, de forma opcional, del Director del Plantel EMS participante.'],
            ['SEC-14-PRIVACIDAD', 'PRIVACIDAD', '14. Consentimiento Informado y Protección de Datos (LGPDPPSO)', 14, 'La vinculación entre el desempeño académico del certamen y la orientación vocacional es opt-in y revocable en cualquier momento; las comparativas grupales exigen mínimo n >= 10 sustentantes.'],
            ['SEC-15-CRONOGRAMA', 'CRONOGRAMA', '15. Calendario Oficial Reto Iguana 2027', 15, 'Inscripciones institucionales, liberación de Pases N1 Misión Instinto, Jornada Fase 1, Publicación de Finalistas por Subdirección Académica y Gran Final Presencial en Ruiz.'],
            ['SEC-16-CONTACTO', 'CONTACTO', '16. Sede Anfitriona y Canales Oficiales', 16, 'Instituto Tecnológico del Norte de Nayarit · Carretera Internacional KM 5.5, Ruiz, Nayarit · Correo institucional: retoiguana@nortenayarit.tecnm.mx.'],
        ];

        foreach ($secciones16 as [$codSec, $codTipoSec, $titulo, $orden, $texto]) {
            DB::statement(
                'INSERT IGNORE INTO convocatoria_seccion (codigo_seccion, id_convocatoria, codigo_tipo_seccion, titulo, orden, activo) VALUES (?, ?, ?, ?, ?, 1)',
                [$codSec, $codigoConv, $codTipoSec, $titulo, $orden]
            );
            $codBloque = 'BLQ-' . $codSec . '-01';
            DB::statement(
                'INSERT IGNORE INTO convocatoria_bloque (codigo_bloque, codigo_seccion, codigo_tipo_bloque, subtitulo, contenido_texto, orden, activo) VALUES (?, ?, ?, ?, ?, 1, 1)',
                [$codBloque, $codSec, 'PARRAFO', $titulo, $texto]
            );
        }

        // Hitos, premios, criterio de desempate y contacto iniciales si están vacíos
        DB::statement(
            'INSERT IGNORE INTO convocatoria_hito (codigo_hito, id_convocatoria, titulo, descripcion, fecha_inicio, fecha_fin, orden, activo) VALUES
            ("HITO-2027-01", ?, "Apertura de Registro por Planteles EMS", "Registro oficial de sustentantes con CURP por parte de Directores y Coordinadores EMS.", CURDATE(), DATE_ADD(CURDATE(), INTERVAL 15 DAY), 1, 1),
            ("HITO-2027-02", ?, "Misión Instinto & Pases Oficiales", "Acreditación lúdica Gate N1 con Tekí y descarga de Pase Oficial dentro del panel.", DATE_ADD(CURDATE(), INTERVAL 16 DAY), DATE_ADD(CURDATE(), INTERVAL 35 DAY), 2, 1),
            ("HITO-2027-03", ?, "Fase 1 Clasificatoria Virtual", "Examen virtual cronometrado de Ciencias Básicas con ventanas diferidas por plantel.", DATE_ADD(CURDATE(), INTERVAL 36 DAY), DATE_ADD(CURDATE(), INTERVAL 50 DAY), 3, 1),
            ("HITO-2027-04", ?, "Gran Final Estatal en Campus Ruiz", "Etapa presencial de laboratorio, dictamen colegiado doble árbitro y premiación.", DATE_ADD(CURDATE(), INTERVAL 55 DAY), DATE_ADD(CURDATE(), INTERVAL 65 DAY), 4, 1)',
            [$codigoConv, $codigoConv, $codigoConv, $codigoConv]
        );

        DB::statement(
            'INSERT IGNORE INTO convocatoria_premio (codigo_premio, id_convocatoria, posicion_o_rango, descripcion_premio, monto_estimado, patrocinador, orden, activo) VALUES
            ("PREM-2027-01", ?, "1er Lugar Estatal por Eje", "Medalla Oro + Exención del 100% de inscripción a ingenierías ITNN + Reconocimiento Oficial.", 5000.00, "TecNM ITNN", 1, 1),
            ("PREM-2027-02", ?, "2do y 3er Lugar Estatal por Eje", "Medalla Plata/Bronce + Diploma de Honor con validación QR en el Libro Maestro.", 2500.00, "TecNM ITNN", 2, 1)',
            [$codigoConv, $codigoConv]
        );

        DB::statement(
            'INSERT IGNORE INTO convocatoria_criterio_desempate (codigo_criterio, id_convocatoria, orden_prioridad, descripcion, formula_o_regla, activo) VALUES
            ("DES-2027-01", ?, 1, "Desempeño en Reactivos de Alto Rigor", "Mayor porcentaje de acierto en reactivos nivel 3 dentro del mismo eje disciplinar.", 1),
            ("DES-2027-02", ?, 2, "Eficiencia en Tiempo Neto de Resolución", "Menor tiempo total cronometrado por servidor en Fase 1.", 1),
            ("DES-2027-03", ?, 3, "Consenso Doble Árbitro", "Mejor puntaje de claridad procedimental validado por el comité evaluador.", 1)',
            [$codigoConv, $codigoConv, $codigoConv]
        );

        DB::statement(
            'INSERT IGNORE INTO convocatoria_contacto (codigo_contacto, id_convocatoria, departamento_o_rol, nombre_titular, correo_electronico, telefono, orden, activo) VALUES
            ("CONT-2027-SUB", ?, "Subdirección Académica ITNN", "Coordinación General del Certamen", "retoiguana@nortenayarit.tecnm.mx", "(319) 233-0101 Ext. 112", 1, 1)',
            [$codigoConv]
        );

        // =========================================================================
        // 5. REGISTRO DE MÓDULOS Y PERMISOS RBAC PARA ORIENTADOR, REPROGRAMACIÓN, EGRESADOS
        // =========================================================================
        $nuevosModulos = [
            ['orientador', 'Panel Orientador / Coach Vocacional'],
            ['reprogramaciones', 'Reprogramaciones y Ventanas Diferidas'],
            ['ventanas-plantel', 'Ventanas de Aplicación por Plantel'],
            ['egresados', 'Seguimiento de Egresados ITNN'],
            ['firmas-oficiales', 'Firmas Autógrafas Institucionales'],
            ['rubricas-dictamenes', 'Rúbricas y Doble Árbitro'],
        ];
        foreach ($nuevosModulos as [$codM, $nomM]) {
            DB::statement(
                'INSERT IGNORE INTO cat_modulos (codigo_modulo, nombre, activo) VALUES (?, ?, 1)',
                [$codM, $nomM]
            );
        }

        $nuevosPermisos = [
            ['orientador.view', 'Consultar perfil no etiquetador del Orientador/Coach', 'orientador', 'SCHOOL'],
            ['reprogramaciones.approve', 'Aprobar reprogramación por contingencia (SUB_ACAD)', 'reprogramaciones', 'INSTITUTION'],
            ['reprogramaciones.request', 'Solicitar reprogramación por contingencia', 'reprogramaciones', 'SCHOOL'],
            ['ventanas.manage', 'Configurar ventanas diferidas por plantel y eje', 'reprogramaciones', 'INSTITUTION'],
            ['firmas.manage', 'Administrar firmas autógrafas certificadas', 'diplomas', 'INSTITUTION'],
            ['egresados.view', 'Consultar seguimiento longitudinal de egresados', 'reportes', 'AGGREGATE'],
            ['egresados.manage', 'Registrar seguimiento de egresados ITNN', 'reportes', 'INSTITUTION'],
        ];
        foreach ($nuevosPermisos as [$cp, $np, $mp, $ap]) {
            DB::statement(
                'INSERT IGNORE INTO cat_permisos (codigo_permiso, nombre, modulo, codigo_ambito, descripcion, activo) VALUES (?, ?, ?, ?, ?, 1)',
                [$cp, $np, $mp, $ap, $np]
            );
        }

        $asignacionesRolPerm = [
            'SUPER_ADMIN' => ['orientador.view', 'reprogramaciones.approve', 'reprogramaciones.request', 'ventanas.manage', 'firmas.manage', 'egresados.view', 'egresados.manage', 'convocatorias.manage'],
            'ADM'         => ['orientador.view', 'reprogramaciones.approve', 'reprogramaciones.request', 'ventanas.manage', 'firmas.manage', 'egresados.view', 'egresados.manage', 'convocatorias.manage'],
            'SUB_ACAD'    => ['orientador.view', 'reprogramaciones.approve', 'ventanas.manage', 'convocatorias.manage', 'egresados.view', 'egresados.manage'],
            'DIR_ITNN'    => ['orientador.view', 'firmas.manage', 'egresados.view', 'convocatorias.manage'],
            'DPTO_ACAD'   => ['orientador.view', 'ventanas.manage', 'egresados.view'],
            'DPTO_VINC'   => ['orientador.view', 'egresados.view', 'egresados.manage'],
            'DPTO_PLAN'   => ['orientador.view', 'egresados.view'],
            'DIR_EMS'     => ['orientador.view', 'reprogramaciones.request'],
            'COORD_EMS'   => ['orientador.view', 'reprogramaciones.request'],
            'DOC_EVAL'    => ['dictamenes.approve', 'resultados.evaluate'],
        ];
        foreach ($asignacionesRolPerm as $rol => $perms) {
            foreach ($perms as $perm) {
                if (DB::table('cat_roles')->where('codigo_rol', $rol)->exists() && DB::table('cat_permisos')->where('codigo_permiso', $perm)->exists()) {
                    DB::statement('INSERT IGNORE INTO rol_permisos (codigo_rol, codigo_permiso) VALUES (?, ?)', [$rol, $perm]);
                }
            }
        }

        // =========================================================================
        // 6. PROCEDIMIENTOS ALMACENADOS Y VISTAS (SP-ONLY STRICT)
        // =========================================================================
        DB::unprepared(<<<'SQL'
            DROP PROCEDURE IF EXISTS sp_mision_asignar_insignia;
            CREATE PROCEDURE sp_mision_asignar_insignia(
                IN p_curp CHAR(18),
                IN p_codigo_insignia VARCHAR(40)
            )
            BEGIN
                DECLARE v_codigo_real VARCHAR(40);
                DECLARE v_codigo_asignacion VARCHAR(60);

                SET v_codigo_real = CASE UPPER(TRIM(p_codigo_insignia))
                    WHEN 'EXPLORADOR' THEN 'INS-EXPLORADOR'
                    WHEN 'PERSISTENTE' THEN 'INS-PERSISTENTE'
                    WHEN 'ANALITICO' THEN 'INS-ANALITICO'
                    WHEN 'ESTRATEGA' THEN 'INS-ESTRATEGA'
                    WHEN 'MAESTRO' THEN 'INS-MAESTRO'
                    WHEN 'VELOCISTA' THEN 'INS-VELOCISTA'
                    WHEN 'IMPERTURBABLE' THEN 'INS-IMPERTURBABLE'
                    WHEN 'HIBRIDO' THEN 'INS-HIBRIDO'
                    WHEN 'PERFECCIONISTA' THEN 'INS-PERFECCIONISTA'
                    ELSE UPPER(TRIM(p_codigo_insignia))
                END;

                IF EXISTS (SELECT 1 FROM cat_insignia WHERE codigo_insignia = v_codigo_real) THEN
                    SET v_codigo_asignacion = LEFT(CONCAT('INS-', p_curp, '-', v_codigo_real), 50);
                    INSERT IGNORE INTO alumno_insignia (codigo_asignacion, curp_alumno, codigo_insignia, fecha_obtenida)
                    VALUES (v_codigo_asignacion, p_curp, v_codigo_real, NOW());
                END IF;
            END;

            DROP PROCEDURE IF EXISTS sp_mision_guardar_creacion_n4;
            CREATE PROCEDURE sp_mision_guardar_creacion_n4(
                IN p_curp CHAR(18),
                IN p_modulos_elegidos TEXT,
                IN p_balance_energia INT,
                IN p_impacto_comunitario INT
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                SET v_cod = LEFT(CONCAT('CREA-', p_curp, '-', DATE_FORMAT(NOW(6), '%y%m%d%H%i%s%f')), 50);
                INSERT INTO alumno_creacion_n4 (codigo_creacion, curp_alumno, modulos_seleccionados, balance_energia, impacto_comunitario, fecha_creacion)
                VALUES (v_cod, p_curp, p_modulos_elegidos, COALESCE(p_balance_energia, 100), COALESCE(p_impacto_comunitario, 100), NOW());
                SELECT v_cod AS codigo_creacion;
            END;

            DROP PROCEDURE IF EXISTS sp_mision_guardar_crisis_n5;
            CREATE PROCEDURE sp_mision_guardar_crisis_n5(
                IN p_curp CHAR(18),
                IN p_superada TINYINT,
                IN p_tiempo_ms INT,
                IN p_estrategia TEXT
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                SET v_cod = LEFT(CONCAT('CRIS-', p_curp, '-', DATE_FORMAT(NOW(6), '%y%m%d%H%i%s%f')), 50);
                INSERT INTO alumno_crisis_n5 (codigo_crisis, curp_alumno, zona_confort_superada, tiempo_reaccion_ms, estrategia_recuperacion, fecha_registro)
                VALUES (v_cod, p_curp, p_superada, p_tiempo_ms, p_estrategia, NOW());
                SELECT v_cod AS codigo_crisis;
            END;

            DROP PROCEDURE IF EXISTS sp_mision_registrar_fracaso;
            CREATE PROCEDURE sp_mision_registrar_fracaso(
                IN p_curp CHAR(18),
                IN p_codigo_nivel VARCHAR(20),
                IN p_codigo_microjuego VARCHAR(40),
                IN p_motivo_fallo VARCHAR(255),
                IN p_tiempo_seg INT,
                IN p_intentos_previos INT
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                SET v_cod = LEFT(CONCAT('FRAC-', p_curp, '-', DATE_FORMAT(NOW(6), '%y%m%d%H%i%s%f')), 50);
                INSERT INTO alumno_fracaso (codigo_fracaso, curp_alumno, codigo_nivel, codigo_microjuego, motivo_fallo, tiempo_transcurrido_segundos, intentos_previos, fecha_fracaso)
                VALUES (v_cod, p_curp, p_codigo_nivel, NULLIF(p_codigo_microjuego, ''), p_motivo_fallo, p_tiempo_seg, p_intentos_previos, NOW());
                SELECT v_cod AS codigo_fracaso;
            END;

            DROP PROCEDURE IF EXISTS sp_mision_guardar_consentimiento;
            CREATE PROCEDURE sp_mision_guardar_consentimiento(
                IN p_curp CHAR(18),
                IN p_acepta_vinculacion TINYINT,
                IN p_acepta_anonimato TINYINT,
                IN p_estado VARCHAR(20),
                IN p_tipo_asentimiento VARCHAR(30),
                IN p_ip VARCHAR(45)
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                SET v_cod = LEFT(CONCAT('CONS-', p_curp), 50);
                INSERT INTO perfil_consentimiento (
                    codigo_consentimiento, curp_alumno, acepta_vinculacion_vocacional,
                    acepta_anonimato_orientador, estado_consentimiento, tipo_asentimiento,
                    ip_registro, fecha_registro, fecha_revocacion
                )
                VALUES (
                    v_cod, p_curp, p_acepta_vinculacion,
                    p_acepta_anonimato, p_estado, p_tipo_asentimiento,
                    p_ip, NOW(), IF(p_estado = 'REVOCADO', NOW(), NULL)
                )
                ON DUPLICATE KEY UPDATE
                    acepta_vinculacion_vocacional = p_acepta_vinculacion,
                    acepta_anonimato_orientador = p_acepta_anonimato,
                    estado_consentimiento = p_estado,
                    tipo_asentimiento = p_tipo_asentimiento,
                    ip_registro = p_ip,
                    fecha_revocacion = IF(p_estado = 'REVOCADO', NOW(), NULL);
                SELECT v_cod AS codigo_consentimiento;
            END;

            DROP PROCEDURE IF EXISTS sp_mision_guardar_perfil_analitico;
            CREATE PROCEDURE sp_mision_guardar_perfil_analitico(
                IN p_curp CHAR(18),
                IN p_codigo_sesion VARCHAR(50),
                IN p_arq_1 VARCHAR(45),
                IN p_prob_1 DECIMAL(5,2),
                IN p_arq_2 VARCHAR(45),
                IN p_prob_2 DECIMAL(5,2),
                IN p_arq_3 VARCHAR(45),
                IN p_prob_3 DECIMAL(5,2),
                IN p_confianza VARCHAR(20),
                IN p_rondas TINYINT
            )
            BEGIN
                DECLARE v_cod VARCHAR(64);
                SET v_cod = LEFT(CONCAT('ARQ-', p_curp, '-', SUBSTR(MD5(p_codigo_sesion), 1, 10)), 64);
                INSERT INTO perfil_arquetipo (
                    codigo_registro_arq, curp_alumno, codigo_sesion_juego,
                    arquetipo_1, prob_1, arquetipo_2, prob_2, arquetipo_3, prob_3,
                    nivel_confianza, rondas_completadas, fecha_calculo
                )
                VALUES (
                    v_cod, p_curp, p_codigo_sesion,
                    p_arq_1, p_prob_1, p_arq_2, p_prob_2, p_arq_3, p_prob_3,
                    p_confianza, p_rondas, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    arquetipo_1 = p_arq_1, prob_1 = p_prob_1,
                    arquetipo_2 = p_arq_2, prob_2 = p_prob_2,
                    arquetipo_3 = p_arq_3, prob_3 = p_prob_3,
                    nivel_confianza = p_confianza, rondas_completadas = p_rondas,
                    fecha_calculo = NOW();
                SELECT v_cod AS codigo_registro_arq;
            END;

            DROP PROCEDURE IF EXISTS sp_reprogramar_ventana;
            CREATE PROCEDURE sp_reprogramar_ventana(
                IN p_codigo_reprogramacion VARCHAR(50),
                IN p_curp_alumno CHAR(18),
                IN p_folio_examen VARCHAR(40),
                IN p_codigo_fase VARCHAR(20),
                IN p_folio_telefonico VARCHAR(40),
                IN p_motivo TEXT,
                IN p_fecha_nueva DATETIME,
                IN p_curp_aprobador CHAR(18),
                IN p_codigo_estado VARCHAR(20),
                IN p_observaciones TEXT
            )
            BEGIN
                DECLARE v_aprobadas_previas INT DEFAULT 0;
                DECLARE v_codigo_gen VARCHAR(50);

                SET v_codigo_gen = COALESCE(NULLIF(TRIM(p_codigo_reprogramacion), ''), LEFT(CONCAT('REP-', p_curp_alumno, '-', DATE_FORMAT(NOW(6), '%y%m%d%H%i%s')), 50));

                IF p_fecha_nueva IS NOT NULL AND TIMESTAMPDIFF(DAY, NOW(), p_fecha_nueva) > 5 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regla de Contingencia: La nueva fecha debe ubicarse dentro de los próximos 3 días hábiles.';
                END IF;

                IF UPPER(TRIM(p_codigo_estado)) = 'APROBADA' THEN
                    SELECT COUNT(*) INTO v_aprobadas_previas
                    FROM reprogramacion_ventana
                    WHERE curp_alumno = p_curp_alumno
                      AND COALESCE(codigo_fase, 'FASE1') = COALESCE(NULLIF(p_codigo_fase, ''), 'FASE1')
                      AND codigo_estado = 'APROBADA'
                      AND codigo_reprogramacion <> v_codigo_gen;

                    IF v_aprobadas_previas >= 1 THEN
                        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regla de Contingencia: Solo se permite 1 reprogramación aprobada por fase para este sustentante.';
                    END IF;
                END IF;

                INSERT INTO reprogramacion_ventana (
                    codigo_reprogramacion, curp_alumno, folio_examen, codigo_fase,
                    folio_telefonico, motivo_solicitud, codigo_estado, fecha_solicitud,
                    fecha_nueva_asignada, curp_aprobador, observaciones_aprobador
                )
                VALUES (
                    v_codigo_gen, p_curp_alumno, NULLIF(p_folio_examen, ''), COALESCE(NULLIF(p_codigo_fase, ''), 'FASE1'),
                    NULLIF(p_folio_telefonico, ''), p_motivo, COALESCE(NULLIF(p_codigo_estado, ''), 'SOLICITADA'), NOW(),
                    p_fecha_nueva, NULLIF(p_curp_aprobador, ''), p_observaciones
                )
                ON DUPLICATE KEY UPDATE
                    codigo_estado = COALESCE(NULLIF(p_codigo_estado, ''), codigo_estado),
                    fecha_nueva_asignada = COALESCE(p_fecha_nueva, fecha_nueva_asignada),
                    curp_aprobador = COALESCE(NULLIF(p_curp_aprobador, ''), curp_aprobador),
                    observaciones_aprobador = COALESCE(p_observaciones, observaciones_aprobador);

                IF UPPER(TRIM(p_codigo_estado)) = 'APROBADA' AND NULLIF(p_folio_examen, '') IS NOT NULL AND p_fecha_nueva IS NOT NULL THEN
                    UPDATE examenes_hechos
                    SET fecha_programada = p_fecha_nueva
                    WHERE folio_examen = p_folio_examen;
                END IF;

                SELECT v_codigo_gen AS codigo_reprogramacion;
            END;

            DROP PROCEDURE IF EXISTS sp_registrar_ventana_plantel_eje;
            CREATE PROCEDURE sp_registrar_ventana_plantel_eje(
                IN p_codigo_ventana VARCHAR(50),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_clave_plantel VARCHAR(30),
                IN p_codigo_eje VARCHAR(20),
                IN p_fecha_apertura DATETIME,
                IN p_fecha_cierre DATETIME,
                IN p_tolerancia_min SMALLINT,
                IN p_curp_autorizo CHAR(18)
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                IF p_fecha_cierre <= p_fecha_apertura THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fecha de cierre de ventana debe ser posterior a la apertura.';
                END IF;
                SET v_cod = COALESCE(NULLIF(TRIM(p_codigo_ventana), ''), LEFT(CONCAT('VEN-', p_codigo_convocatoria, '-', p_clave_plantel, '-', p_codigo_eje), 50));

                INSERT INTO plantel_ventana_eje (
                    codigo_ventana_eje, codigo_convocatoria, clave_plantel, codigo_eje,
                    fecha_apertura, fecha_cierre, tolerancia_minutos, curp_autorizo, activo
                )
                VALUES (
                    v_cod, p_codigo_convocatoria, p_clave_plantel, p_codigo_eje,
                    p_fecha_apertura, p_fecha_cierre, COALESCE(p_tolerancia_min, 15), p_curp_autorizo, 1
                )
                ON DUPLICATE KEY UPDATE
                    fecha_apertura = p_fecha_apertura,
                    fecha_cierre = p_fecha_cierre,
                    tolerancia_minutos = COALESCE(p_tolerancia_min, 15),
                    curp_autorizo = p_curp_autorizo,
                    activo = 1;

                SELECT v_cod AS codigo_ventana_eje;
            END;

            DROP PROCEDURE IF EXISTS sp_guardar_firma_autografa;
            CREATE PROCEDURE sp_guardar_firma_autografa(
                IN p_codigo_firma VARCHAR(50),
                IN p_curp CHAR(18),
                IN p_ruta_imagen VARCHAR(255),
                IN p_hash_sha256 VARCHAR(64),
                IN p_cargo_oficial VARCHAR(150),
                IN p_institucion VARCHAR(200)
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                DECLARE v_cod_firmante VARCHAR(30);
                SET v_cod = COALESCE(NULLIF(TRIM(p_codigo_firma), ''), LEFT(CONCAT('FIRM-', p_curp), 50));
                SET v_cod_firmante = LEFT(CONCAT('FAUT-', p_curp), 30);

                UPDATE usuario_firma_autografa SET activo = 0 WHERE curp = p_curp;

                INSERT INTO usuario_firma_autografa (codigo_firma, curp, ruta_imagen_firma, hash_sha256_firma, fecha_registro, activo)
                VALUES (v_cod, p_curp, p_ruta_imagen, p_hash_sha256, NOW(), 1)
                ON DUPLICATE KEY UPDATE
                    ruta_imagen_firma = p_ruta_imagen,
                    hash_sha256_firma = p_hash_sha256,
                    fecha_registro = NOW(),
                    activo = 1;

                INSERT INTO cat_firmante_autorizado (codigo_firmante, curp, cargo_oficial, institucion, vigente_desde, activo)
                VALUES (v_cod_firmante, p_curp, p_cargo_oficial, p_institucion, CURDATE(), 1)
                ON DUPLICATE KEY UPDATE
                    cargo_oficial = p_cargo_oficial,
                    institucion = p_institucion,
                    activo = 1;

                SELECT v_cod AS codigo_firma;
            END;

            DROP PROCEDURE IF EXISTS sp_registrar_doble_arbitro_evaluacion;
            CREATE PROCEDURE sp_registrar_doble_arbitro_evaluacion(
                IN p_codigo_asignacion VARCHAR(50),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_codigo_eje VARCHAR(20),
                IN p_curp_sustentante CHAR(18),
                IN p_curp_arbitro CHAR(18),
                IN p_criterio_contenido DECIMAL(4,2),
                IN p_criterio_proc DECIMAL(4,2),
                IN p_criterio_claridad DECIMAL(4,2),
                IN p_observaciones TEXT
            )
            BEGIN
                DECLARE v_plantel_sust VARCHAR(30);
                DECLARE v_plantel_arb VARCHAR(30);
                DECLARE v_puntaje DECIMAL(5,2);
                DECLARE v_cod VARCHAR(50);
                DECLARE v_arb_a CHAR(18);
                DECLARE v_arb_b CHAR(18);
                DECLARE v_pa DECIMAL(5,2);
                DECLARE v_pb DECIMAL(5,2);
                DECLARE v_diff DECIMAL(5,2);

                SELECT clave_plantel_actual INTO v_plantel_sust FROM vw_alumnos_perfil WHERE curp = p_curp_sustentante LIMIT 1;
                SELECT COALESCE(
                    (SELECT clave_plantel FROM historial_docentes_plantel WHERE curp = p_curp_arbitro AND vigente_hdcp = 1 LIMIT 1),
                    (SELECT clave_plantel_adscripcion FROM docentes WHERE curp = p_curp_arbitro LIMIT 1)
                ) INTO v_plantel_arb;

                IF v_plantel_sust IS NOT NULL AND v_plantel_arb IS NOT NULL AND v_plantel_sust = v_plantel_arb THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Conflicto de interés: El árbitro evaluador pertenece al mismo plantel que el sustentante.';
                END IF;

                -- Escala ponderada a 0..100 desde Contenido (0..3) + Procedimiento (0..3) + Claridad (0..2) [Total 8 pts]
                SET v_puntaje = ROUND(((COALESCE(p_criterio_contenido, 0) + COALESCE(p_criterio_proc, 0) + COALESCE(p_criterio_claridad, 0)) / 8.0) * 100.0, 2);
                SET v_cod = COALESCE(NULLIF(TRIM(p_codigo_asignacion), ''), LEFT(CONCAT('DDA-', p_curp_sustentante, '-', p_codigo_eje), 50));

                IF NOT EXISTS (SELECT 1 FROM dictamenes_doble_arbitro WHERE codigo_asignacion = v_cod) THEN
                    INSERT INTO dictamenes_doble_arbitro (
                        codigo_asignacion, codigo_convocatoria, codigo_eje, curp_sustentante, clave_plantel_sustentante,
                        curp_arbitro_a, puntaje_a, criterio_contenido_a, criterio_proc_a, criterio_claridad_a, observaciones_a,
                        codigo_estado_dictamen, fecha_asignacion
                    )
                    VALUES (
                        v_cod, p_codigo_convocatoria, p_codigo_eje, p_curp_sustentante, COALESCE(v_plantel_sust, '18EMS0001Z'),
                        p_curp_arbitro, v_puntaje, p_criterio_contenido, p_criterio_proc, p_criterio_claridad, p_observaciones,
                        'ESPERANDO_PAR', NOW()
                    );
                ELSE
                    SELECT curp_arbitro_a, curp_arbitro_b, puntaje_a, puntaje_b
                    INTO v_arb_a, v_arb_b, v_pa, v_pb
                    FROM dictamenes_doble_arbitro WHERE codigo_asignacion = v_cod LIMIT 1;

                    IF v_arb_a = p_curp_arbitro THEN
                        UPDATE dictamenes_doble_arbitro
                        SET puntaje_a = v_puntaje, criterio_contenido_a = p_criterio_contenido, criterio_proc_a = p_criterio_proc, criterio_claridad_a = p_criterio_claridad, observaciones_a = p_observaciones
                        WHERE codigo_asignacion = v_cod;
                    ELSEIF v_arb_b IS NULL OR v_arb_b = p_curp_arbitro THEN
                        SET v_diff = ABS(COALESCE(v_pa, 0) - v_puntaje);
                        UPDATE dictamenes_doble_arbitro
                        SET curp_arbitro_b = p_curp_arbitro,
                            puntaje_b = v_puntaje,
                            criterio_contenido_b = p_criterio_contenido,
                            criterio_proc_b = p_criterio_proc,
                            criterio_claridad_b = p_criterio_claridad,
                            observaciones_b = p_observaciones,
                            requiere_tercer_arbitro = IF(v_diff >= 20.0, 1, 0),
                            puntaje_consenso = IF(v_diff < 20.0, ROUND((COALESCE(v_pa, 0) + v_puntaje) / 2.0, 2), NULL),
                            codigo_estado_dictamen = IF(v_diff >= 20.0, 'DISCREPANCIA_C', 'CONCILIADO'),
                            fecha_cierre = IF(v_diff < 20.0, NOW(), NULL)
                        WHERE codigo_asignacion = v_cod;
                    ELSE
                        UPDATE dictamenes_doble_arbitro
                        SET curp_arbitro_c = p_curp_arbitro,
                            puntaje_c = v_puntaje,
                            observaciones_c = p_observaciones,
                            puntaje_consenso = v_puntaje,
                            codigo_estado_dictamen = 'DIRIMIDO_C',
                            fecha_cierre = NOW()
                        WHERE codigo_asignacion = v_cod;
                    END IF;
                END IF;

                SELECT * FROM dictamenes_doble_arbitro WHERE codigo_asignacion = v_cod;
            END;

            DROP PROCEDURE IF EXISTS sp_registrar_seguimiento_egresado;
            CREATE PROCEDURE sp_registrar_seguimiento_egresado(
                IN p_codigo_seguimiento VARCHAR(50),
                IN p_curp_alumno CHAR(18),
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_anio_ingreso SMALLINT,
                IN p_institucion_destino VARCHAR(200),
                IN p_carrera_destino VARCHAR(150),
                IN p_estudio_stem_itnn TINYINT,
                IN p_estatus_academico VARCHAR(30),
                IN p_observaciones TEXT
            )
            BEGIN
                DECLARE v_cod VARCHAR(50);
                SET v_cod = COALESCE(NULLIF(TRIM(p_codigo_seguimiento), ''), LEFT(CONCAT('EGR-', p_curp_alumno, '-', p_anio_ingreso), 50));

                INSERT INTO seguimiento_egresados (
                    codigo_seguimiento, curp_alumno, codigo_convocatoria_origen, anio_ingreso,
                    institucion_destino, carrera_destino, estudio_stem_itnn, estatus_academico,
                    observaciones, fecha_registro
                )
                VALUES (
                    v_cod, p_curp_alumno, p_codigo_convocatoria, p_anio_ingreso,
                    p_institucion_destino, p_carrera_destino, p_estudio_stem_itnn,
                    COALESCE(NULLIF(p_estatus_academico, ''), 'ACTIVO'), p_observaciones, NOW()
                )
                ON DUPLICATE KEY UPDATE
                    institucion_destino = p_institucion_destino,
                    carrera_destino = p_carrera_destino,
                    estudio_stem_itnn = p_estudio_stem_itnn,
                    estatus_academico = COALESCE(NULLIF(p_estatus_academico, ''), estatus_academico),
                    observaciones = p_observaciones;

                SELECT v_cod AS codigo_seguimiento;
            END;

            DROP PROCEDURE IF EXISTS sp_guardar_evidencia_respuesta_hash;
            CREATE PROCEDURE sp_guardar_evidencia_respuesta_hash(
                IN p_folio_examen VARCHAR(32),
                IN p_clave_reactivo VARCHAR(25),
                IN p_ruta_evidencia VARCHAR(255),
                IN p_hash_sha256 CHAR(64)
            )
            BEGIN
                UPDATE respuestas_alumnos
                SET ruta_evidencia_imagen = p_ruta_evidencia,
                    hash_sha256_evidencia = p_hash_sha256
                WHERE folio_examen = p_folio_examen
                  AND clave_reactivo = p_clave_reactivo;
            END;
        SQL);

        // Actualizar sp_sanear_cuentas_demo manteniendo TODA limpieza anterior + nuevas tablas
        DB::unprepared(<<<'SQL'
            DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo;
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                DELETE er FROM evaluaciones_respuestas er
                LEFT JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR er.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR er.folio_examen LIKE 'EXMATEAL0%'
                   OR er.folio_examen LIKE 'EXFISIAL0%'
                   OR er.folio_examen LIKE 'EXQUIMAL0%';

                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%';
                DELETE rap FROM respuestas_aspirantes_psi rap INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi WHERE ea.curp_alumno LIKE 'DEMO%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%';

                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%';
                DELETE pf FROM perfil_features pf INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE ev FROM perfil_evento ev INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%';
                DELETE re FROM reprogramacion_evidencia re INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion WHERE rv.curp_alumno LIKE 'DEMO%';
                DELETE FROM reprogramacion_ventana WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%';

                UPDATE personas
                SET nombre = 'JUAN CARLOS',
                    primer_apellido = 'HERNANDEZ',
                    segundo_apellido = 'SALAZAR',
                    codigo_genero = 'M',
                    telefono = '3191234501',
                    correo_electronico = 'demo.alumno@retoiguana.mx'
                WHERE curp = 'DEMO010101HNNSAL01';

                UPDATE alumnos
                SET numero_control_ems = 'DEMO-2027-01',
                    semestre = 4
                WHERE curp = 'DEMO010101HNNSAL01';
            END;
        SQL);

        // Vistas de lectura normalizadas (`vw_*`)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_mision_instinto_temas_ronda AS
            SELECT codigo_tema, codigo_nivel, titulo, narrativa_intro, orden
            FROM cat_tema_ronda
            ORDER BY orden ASC;

            CREATE OR REPLACE VIEW vw_mision_instinto_fracasos AS
            SELECT af.codigo_fracaso, af.curp_alumno, af.codigo_nivel, af.codigo_microjuego,
                   af.motivo_fallo, af.tiempo_transcurrido_segundos, af.intentos_previos, af.fecha_fracaso
            FROM alumno_fracaso af
            ORDER BY af.fecha_fracaso DESC;

            CREATE OR REPLACE VIEW vw_mision_instinto_creaciones_n4 AS
            SELECT ac.codigo_creacion, ac.curp_alumno, ac.modulos_seleccionados, ac.balance_energia,
                   ac.impacto_comunitario, ac.fecha_creacion
            FROM alumno_creacion_n4 ac
            ORDER BY ac.fecha_creacion DESC;

            CREATE OR REPLACE VIEW vw_mision_consentimientos AS
            SELECT pc.codigo_consentimiento, pc.curp_alumno, pc.acepta_vinculacion_vocacional,
                   pc.acepta_anonimato_orientador, pc.estado_consentimiento, pc.tipo_asentimiento,
                   pc.fecha_registro, pc.fecha_revocacion
            FROM perfil_consentimiento pc;

            CREATE OR REPLACE VIEW vw_orientador_arquetipos AS
            SELECT pa.codigo_registro_arq, pa.curp_alumno,
                   CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                   ap.clave_plantel_actual AS clave_plantel, pm.nombre AS nombre_plantel, pm.codigo_subsistema,
                   pa.codigo_sesion_juego, pa.arquetipo_1, pa.prob_1, pa.arquetipo_2, pa.prob_2,
                   pa.arquetipo_3, pa.prob_3, pa.nivel_confianza, pa.rondas_completadas, pa.fecha_calculo
            FROM perfil_arquetipo pa
            JOIN personas p ON p.curp = pa.curp_alumno
            LEFT JOIN vw_alumnos_perfil ap ON ap.curp = pa.curp_alumno
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = ap.clave_plantel_actual
            ORDER BY pa.fecha_calculo DESC;

            CREATE OR REPLACE VIEW vw_plantel_ventanas_eje AS
            SELECT pve.codigo_ventana_eje, pve.codigo_convocatoria, pve.clave_plantel,
                   pm.nombre AS nombre_plantel, pm.codigo_subsistema,
                   pve.codigo_eje, pve.fecha_apertura, pve.fecha_cierre, pve.tolerancia_minutos,
                   pve.curp_autorizo, pve.activo
            FROM plantel_ventana_eje pve
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = pve.clave_plantel
            WHERE pve.activo = 1
            ORDER BY pve.fecha_apertura ASC;

            CREATE OR REPLACE VIEW vw_reprogramaciones_ventana AS
            SELECT rv.codigo_reprogramacion, rv.curp_alumno,
                   CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_alumno,
                   ap.clave_plantel_actual AS clave_plantel, pm.nombre AS nombre_plantel,
                   rv.folio_examen, rv.codigo_fase, rv.folio_telefonico,
                   rv.motivo_solicitud, rv.codigo_estado, ce.nombre AS nombre_estado,
                   rv.fecha_solicitud, rv.fecha_nueva_asignada, rv.curp_aprobador, rv.observaciones_aprobador
            FROM reprogramacion_ventana rv
            JOIN personas p ON p.curp = rv.curp_alumno
            LEFT JOIN vw_alumnos_perfil ap ON ap.curp = rv.curp_alumno
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = ap.clave_plantel_actual
            LEFT JOIN cat_estado_reprogramacion ce ON ce.codigo_estado = rv.codigo_estado
            ORDER BY rv.fecha_solicitud DESC;

            CREATE OR REPLACE VIEW vw_firmas_autografas_vigentes AS
            SELECT ufa.codigo_firma, ufa.curp,
                   CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_firmante,
                   cfa.cargo_oficial, cfa.institucion, ufa.ruta_imagen_firma, ufa.hash_sha256_firma,
                   ufa.fecha_registro, ufa.activo
            FROM usuario_firma_autografa ufa
            JOIN personas p ON p.curp = ufa.curp
            LEFT JOIN cat_firmante_autorizado cfa ON cfa.curp = ufa.curp AND cfa.activo = 1
            WHERE ufa.activo = 1;

            CREATE OR REPLACE VIEW vw_dictamenes_doble_arbitro AS
            SELECT d.codigo_asignacion, d.codigo_convocatoria, d.codigo_eje, d.curp_sustentante,
                   d.clave_plantel_sustentante, d.curp_arbitro_a, d.curp_arbitro_b, d.curp_arbitro_c,
                   d.puntaje_a, d.puntaje_b, d.puntaje_c, d.puntaje_consenso,
                   d.requiere_tercer_arbitro, d.codigo_estado_dictamen, d.fecha_asignacion, d.fecha_cierre
            FROM dictamenes_doble_arbitro d
            ORDER BY d.fecha_asignacion DESC;

            CREATE OR REPLACE VIEW vw_seguimiento_egresados AS
            SELECT se.codigo_seguimiento, se.curp_alumno,
                   CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                   se.codigo_convocatoria_origen, se.anio_ingreso, se.institucion_destino,
                   se.carrera_destino, se.estudio_stem_itnn, se.estatus_academico, se.observaciones, se.fecha_registro
            FROM seguimiento_egresados se
            JOIN personas p ON p.curp = se.curp_alumno
            ORDER BY se.anio_ingreso DESC, se.fecha_registro DESC;

            CREATE OR REPLACE VIEW vw_convocatoria_bloques_detalle AS
            SELECT s.codigo_seccion, s.id_convocatoria, s.codigo_tipo_seccion, s.titulo AS titulo_seccion,
                   s.orden AS orden_seccion, b.codigo_bloque, b.codigo_tipo_bloque, b.subtitulo AS titulo_bloque,
                   b.contenido_texto, b.orden AS orden_bloque
            FROM convocatoria_seccion s
            JOIN convocatoria_bloque b ON b.codigo_seccion = s.codigo_seccion
            WHERE s.activo = 1 AND b.activo = 1
            ORDER BY s.orden ASC, b.orden ASC;

            CREATE OR REPLACE VIEW vw_evidencias_hash_colusion AS
            SELECT ra.hash_sha256_evidencia,
                   COUNT(DISTINCT eh.curp) AS sustentantes_distintos,
                   GROUP_CONCAT(DISTINCT eh.curp ORDER BY eh.curp SEPARATOR ',') AS curps_involucradas,
                   MAX(ra.ruta_evidencia_imagen) AS ruta_ejemplo
            FROM respuestas_alumnos ra
            JOIN examenes_hechos eh ON eh.folio_examen = ra.folio_examen
            WHERE ra.hash_sha256_evidencia IS NOT NULL AND ra.hash_sha256_evidencia <> ''
            GROUP BY ra.hash_sha256_evidencia
            HAVING COUNT(DISTINCT eh.curp) > 1;
        SQL);
    }

    public function down(): void
    {
        // Reversible de forma segura sin eliminar datos institucionales en producción
    }
};
