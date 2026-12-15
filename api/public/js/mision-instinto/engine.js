/**
 * Misión Instinto: Videojuego Interactivo
 * Motor HTML5 Canvas 2D · 5 Niveles Evolutivos · 2 Microjuegos por Nivel · Escenarios Ciegos y No Predictivos
 */
(function () {
    'use strict';

    const V_WIDTH = 960;
    const V_HEIGHT = 540;
    const DIALOG_SAFE_ZONE = Object.freeze({
        minXPct: 0.28,
        maxXPct: 0.94,
        minYPct: 0.18,
        maxYPct: 0.85,
        minX: Math.round(V_WIDTH * 0.28),   // 269 px
        maxX: Math.round(V_WIDTH * 0.94),   // 902 px
        minY: Math.round(V_HEIGHT * 0.18),  // 97 px
        maxY: Math.round(V_HEIGHT * 0.85),  // 459 px
        width: Math.round(V_WIDTH * (0.94 - 0.28)),  // 633 px
        height: Math.round(V_HEIGHT * (0.85 - 0.18)) // 362 px
    });
    const MAX_TELEMETRY_STEPS = 200;
    const BASE_URL = (typeof window !== 'undefined' && window.BASE_URL ? String(window.BASE_URL) : '').replace(/\/+$/, '');
    const assetUrl = (path) => `${BASE_URL}/${String(path || '').replace(/^\/+/, '')}`;

    // =========================================================================
    // 1. SECTORES PROFESIONALES IMPARCIALES Y CONFIGURACIÓN INTERNA SILENCIOSA
    // =========================================================================
    const AREA_TO_SECTOR = {
        MED: 'SALUD', BIO: 'SALUD', VET: 'SALUD',
        TIERRA: 'NATURALEZA', AGRO: 'NATURALEZA',
        TECH: 'TECNOLOGIA', CIEN_EX: 'TECNOLOGIA',
        DER: 'HUMANIDADES', EDU: 'HUMANIDADES',
        ARTE: 'DISENO', DIS: 'DISENO', COM: 'DISENO',
        NEG: 'GESTION', IND: 'GESTION', LOG: 'GESTION'
    };

    const SECTORES_PROFESIONALES = {
        SALUD: {
            nombre: 'Ciencias de la Salud y Bienestar',
            color: '#10b981',
            fortaleza: 'Cuidado integral, observación precisa y servicio a las personas.',
            campos: 'Medicina, Biología, Biotecnología, Nutrición, Ciencias Veterinarias.'
        },
        NATURALEZA: {
            nombre: 'Medio Ambiente, Tierra y Agroindustria',
            color: '#22c55e',
            fortaleza: 'Manejo sustentable de ecosistemas, agua y recursos naturales.',
            campos: 'Agronomía, Ecología, Energías Renovables, Geociencias.'
        },
        TECNOLOGIA: {
            nombre: 'Tecnología, Sistemas y Ciencias Exactas',
            color: '#38bdf8',
            fortaleza: 'Pensamiento lógico, análisis técnico y solución de fallas complejas.',
            campos: 'Ingeniería de Software, Electrónica, Matemáticas, Ciencia de Datos.'
        },
        HUMANIDADES: {
            nombre: 'Humanidades, Educación y Sociedad',
            color: '#a855f7',
            fortaleza: 'Mediación de conflictos, liderazgo comunitario y comunicación empática.',
            campos: 'Derecho, Pedagogía, Psicología, Ciencias Políticas y Sociales.'
        },
        DISENO: {
            nombre: 'Arte, Diseño y Comunicación Visual',
            color: '#ec4899',
            fortaleza: 'Creatividad divergente, diseño de alternativas e innovación expresiva.',
            campos: 'Arquitectura, Diseño Industrial, Comunicación Digital, Multimedia.'
        },
        GESTION: {
            nombre: 'Gestión, Industria y Operaciones',
            color: '#f59e0b',
            fortaleza: 'Pragmatismo resolutivo, planeación logística y optimización de recursos.',
            campos: 'Administración, Ingeniería Industrial, Finanzas, Cadena de Suministro.'
        }
    };

    // Mapeo interno silencioso hacia las 15 Macro-Áreas Universales (cero sesgo institucional)
    const MAPA_CANONICO_MACRO_AREA = {
        TECH: 'ING',
        CIEN_EX: 'CIENCIA',
        DIS: 'ARTE',
        LOG: 'IND',
        MED: 'MED',
        BIO: 'BIO',
        TIERRA: 'TIERRA',
        VET: 'VET',
        AGRO: 'AGRO',
        DER: 'DER',
        NEG: 'NEG',
        EDU: 'EDU',
        IND: 'IND',
        COM: 'COM',
        ARTE: 'ARTE',
        ING: 'ING',
        CIENCIA: 'CIENCIA',
        PSI: 'PSI',
        SALUD_PUB: 'SALUD_PUB'
    };

    const CREAR_SCORES_NEUTRALES = () => ({
        TECH: 10, CIEN_EX: 10, DER: 10, IND: 10, MED: 10, BIO: 10,
        TIERRA: 10, AGRO: 10, ARTE: 10, NEG: 10, EDU: 10, COM: 10, DIS: 10, VET: 10, LOG: 10
    });

    const NIVELES_CONFIG = {
        N1: { id: 'N1', nombre: 'La Cría', titulo: 'El Patrón Oculto', color: '#10b981', insignia: 'INS-EXPLORADOR' },
        N2: { id: 'N2', nombre: 'El Escamoso', titulo: 'El Taller en Marcha', color: '#059669', insignia: 'INS-ARTESANO' },
        N3: { id: 'N3', nombre: 'La Cresta de Fuego', titulo: 'El Equipo Bajo Presión', color: '#0ea5e9', insignia: 'INS-MEDIADOR' },
        N4: { id: 'N4', nombre: 'El Dragón de la Selva', titulo: 'La Creación Regional', color: '#f59e0b', insignia: 'INS-CREADOR' },
        N5: { id: 'N5', nombre: 'La Iguana Alfa', titulo: 'El Imprevisto Final', color: '#e11d48', insignia: 'INS-IGUANA-ALFA' }
    };

    // Temas narrativos oficiales de las 5 Rondas + Modo Infinito (Reto Iguana Misión Instinto)
    const TEMAS_RONDA = [
        { ronda: 1, codigo: 'R1_CAFETERIA', nombre: 'Cafetería y Fuga de Agua', briefing: 'Ronda 1 · Emergencia en la cafetería escolar: decide qué atender primero sin perder el ritmo.' },
        { ronda: 2, codigo: 'R2_APAGON', nombre: 'Apagón en el Taller', briefing: 'Ronda 2 · Corte eléctrico en laboratorio técnico: reorganiza prioridades bajo reloj más estricto.' },
        { ronda: 3, codigo: 'R3_RIO_SAN_PEDRO', nombre: 'Río San Pedro y Entorno', briefing: 'Ronda 3 · Contingencia hídrica comunitaria: equilibra salud, campo, datos y organización.' },
        { ronda: 4, codigo: 'R4_ECOSISTEMA_VIVO', nombre: 'Integración Ecosistema Regional', briefing: 'Ronda 4 · Diseño interdisciplinario multisectorial con restricción severa de presupuesto.' },
        { ronda: 5, codigo: 'R5_MEGACRISIS', nombre: 'Megacrisis Simultánea Nayarit', briefing: 'Ronda 5 · Escenario maestro: tu zona cómoda está restringida y el margen de error es mínimo.' }
    ];

    // =========================================================================
    // 1B. ESCENARIOS VISUALES BASE, VESTUARIOS DE TEKÍ Y CATÁLOGO DE 40 MICROJUEGOS
    // =========================================================================
    const ESCENARIOS_VISUALES = Object.freeze({
        N1: {
            codigo: 'N1',
            nombre: 'Laboratorio Holográfico',
            vestuario: 'TEKI_AR',
            primario: '#0284c7',
            secundario: '#0b192c',
            acento: '#6d28d9',
            panelBg: '#ffffff',
            panelBorder: '#bae6fd',
            textura: 'vidrio_circuito',
            accesorioLabel: 'Etapa 1 · La Cría'
        },
        N2: {
            codigo: 'N2',
            nombre: 'Taller e Invernadero',
            vestuario: 'TEKI_TALLER',
            primario: '#15803d',
            secundario: '#c2410c',
            acento: '#92400e',
            panelBg: '#ffffff',
            panelBorder: '#bbf7d0',
            textura: 'madera_led',
            accesorioLabel: 'Etapa 2 · El Escamoso'
        },
        N3: {
            codigo: 'N3',
            nombre: 'Patio Escolar',
            vestuario: 'TEKI_MEDIADOR',
            primario: '#0369a1',
            secundario: '#0f766e',
            acento: '#0284c7',
            panelBg: '#ffffff',
            panelBorder: '#cbd5e1',
            textura: 'libreta_diurna',
            accesorioLabel: 'Etapa 3 · Cresta Fuego'
        },
        N4: {
            codigo: 'N4',
            nombre: 'La Creación · Ecosistema',
            vestuario: 'TEKI_LAB',
            primario: '#b45309',
            secundario: '#7e22ce',
            acento: '#9333ea',
            panelBg: '#ffffff',
            panelBorder: '#fde68a',
            textura: 'nodos_lavanda',
            accesorioLabel: 'Etapa 4 · Dragón Selva'
        },
        N5: {
            codigo: 'N5',
            nombre: 'Campus en Crisis',
            vestuario: 'TEKI_CRISIS',
            primario: '#dc2626',
            secundario: '#ea580c',
            acento: '#374151',
            panelBg: '#ffffff',
            panelBorder: '#fecaca',
            textura: 'alarma_humo',
            accesorioLabel: 'Etapa 5 · Iguana Alfa'
        }
    });

    const UNIVERSAL_ENGINES = Object.freeze({
        GRID_ENGINE: { codigo: 'GRID_ENGINE', nombre: 'Motor de Tablero y Rejilla' },
        CARD_ENGINE: { codigo: 'CARD_ENGINE', nombre: 'Motor de Cartas y Reflejo' },
        GRAPH_ENGINE: { codigo: 'GRAPH_ENGINE', nombre: 'Motor de Grafos y Rutas' },
        NARRATIVE_ENGINE: { codigo: 'NARRATIVE_ENGINE', nombre: 'Motor Narrativo y Escena' },
        HYBRID_ENGINE: { codigo: 'HYBRID_ENGINE', nombre: 'Motor Híbrido Dual (Máx. 2 Mecánicas)' }
    });

    const crearMicrojuego = (num, codigo, nivel, nombre, motor, esHibrido, mec1, mec2, visual, aporte, modo1, modo2 = null) => Object.freeze({
        numero_catalogo: num,
        codigo_microjuego: codigo,
        codigo_nivel: nivel,
        nombre,
        tipo_motor: motor,
        es_hibrido: esHibrido ? 1 : 0,
        mecanica_primaria: mec1,
        mecanica_secundaria: mec2,
        diseno_visual: visual,
        aporte_psicometrico: aporte,
        nivel_maximo: 15,
        modoPrimario: modo1,
        modoSecundario: modo2
    });

    const MICROGAME_CATALOG = Object.freeze([
        // N1 (1-8)
        crearMicrojuego(1, 'MJ01_BLITZ_DOKU', 'N1', 'Blitz-Doku', 'HYBRID_ENGINE', true, 'Doku Grid 9x9', 'Blitz Card <2s', 'Tekí con lentes AR, tablero luz y cartas holográficas', 'Deducción espacial, reflejos visuales, resistencia a interrupción', 'grid_doku', 'card_blitz_flash'),
        crearMicrojuego(2, 'MJ02_CODE_SIMON', 'N1', 'Code-Simon', 'GRID_ENGINE', false, 'Simon Secuencia 3-7 luces', 'Mastermind Tablero', 'Consola central, Tekí refleja luces en sus lentes', 'Memoria de trabajo, planificación secuencial, control de impulsos', 'grid_simon'),
        crearMicrojuego(3, 'MJ03_SET_SPOT', 'N1', 'Set-Spot', 'HYBRID_ENGINE', true, 'Trío SET 12 cartas (<10s)', 'Dobble Símbolo Idéntico (<1.5s)', 'Cartas flotantes, Tekí señala coincidencias', 'Flexibilidad cognitiva, procesamiento visual, agudeza', 'card_set_trio', 'card_blitz_flash'),
        crearMicrojuego(4, 'MJ04_BINGO_MEMORY', 'N1', 'Bingo-Memory', 'CARD_ENGINE', false, 'Bingo 9 íconos 3s', 'Memoria Orden Secuencial', 'Cartón iluminado por Tekí sobre fondo oscuro', 'Memoria visual a corto plazo, retención espacial', 'card_bingo_seq'),
        crearMicrojuego(5, 'MJ05_LABERINTO_RAPIDO', 'N1', 'Laberinto Rápido', 'HYBRID_ENGINE', true, 'Path Tracking 5x5 a 10x10', 'Speed Cups 2-4 botones (<1.5s)', 'Laberinto de circuitos, Tekí al final esperando', 'Planificación visoespacial, coordinación ojo-mano, velocidad motora', 'graph_path', 'grid_cups'),
        crearMicrojuego(6, 'MJ06_CORTEX_REFLEX', 'N1', 'Cortex Reflex', 'CARD_ENGINE', false, 'Reto Visual Color', 'Control Inhibitorio Jungle Speed', 'Tekí en alerta, fondo cambia de color drásticamente', 'Control inhibitorio, atención dividida, decisión rápida', 'card_cortex_reflex'),
        crearMicrojuego(7, 'MJ07_TACTICO_PUZZLE', 'N1', 'Táctico-Puzzle', 'HYBRID_ENGINE', true, 'Damas 4x4', 'Rompecabezas lateral 3x3', 'Tablero de engranajes, Tekí observando', 'Razonamiento lógico, rotación mental, anticipación', 'graph_connect', 'grid_sliding'),
        crearMicrojuego(8, 'MJ08_DOT_EYE', 'N1', 'Dot-Eye', 'GRAPH_ENGINE', false, 'Búsqueda Puntos Brillantes', 'Filtrado Visual Caótico', 'Laboratorio desordenado con puntos flotantes', 'Agudeza visual, búsqueda organizada, discriminación', 'graph_dot_eye'),
        // N2 (9-16)
        crearMicrojuego(9, 'MJ09_RESCATE_GEOMETRICO', 'N2', 'Rescate Geométrico', 'HYBRID_ENGINE', true, 'Rush Hour Deslizar Bloques', 'Tangram Silueta', 'Tablero de madera, Tekí atrapado al centro', 'Planificación secuencial, resolución espacial', 'grid_rush', 'graph_tangram'),
        crearMicrojuego(10, 'MJ10_PRIME_CUPS', 'N2', 'Prime Cups', 'HYBRID_ENGINE', true, 'Cálculo Mental Rápido', 'Speed Cups Cubetas', 'Tekí con pizarra, botones tipo cubeta de pintura', 'Cálculo mental, planificación motora, velocidad', 'card_dice_math', 'grid_cups'),
        crearMicrojuego(11, 'MJ11_DOMINO_QWIRKLE', 'N2', 'Dominó Qwirkle', 'GRID_ENGINE', false, 'Qwirkle Color/Forma', 'Emparejamiento Extremos Dominó', 'Tablero rústico, Tekí animando con regadera', 'Patrones visuales, estrategia a largo plazo', 'grid_qwirkle'),
        crearMicrojuego(12, 'MJ12_DETECTIVE_DADOS', 'N2', 'Detective Dados', 'CARD_ENGINE', false, 'Yahtzee 3 Dados Virtuales', 'Ecuación Matemática Objetivo', 'Mesa de taller, Tekí con lupa y dados de madera', 'Cálculo mental, gestión de probabilidad', 'card_dice_math'),
        crearMicrojuego(13, 'MJ13_TWISTER_LOGICO', 'N2', 'Twister Lógico', 'GRAPH_ENGINE', false, 'Instrucción Espacial Cruzada', 'Arrastrar y Soltar Secuencial', 'Tapete digital, Tekí en movimiento', 'Coordinación motora, percepción espacial', 'graph_connect'),
        crearMicrojuego(14, 'MJ14_SUM_RUMMY', 'N2', 'Sum-Rummy', 'HYBRID_ENGINE', true, 'Secuencias Rummykub', 'Sumas y Restas Sum Swamp', 'Tablero numérico sobre terreno de taller', 'Funciones ejecutivas, cálculo, anticipación', 'card_rummy_seq', 'card_dice_math'),
        crearMicrojuego(15, 'MJ15_TETRIS_PUZZLE', 'N2', 'Tetris-Puzzle', 'GRID_ENGINE', false, 'Encaje Tetris 10x20', 'Silueta Oculta de Tekí', 'Fondo de taller, piezas metálicas y de madera', 'Rotación mental, planificación motora, persistencia', 'grid_tetris'),
        crearMicrojuego(16, 'MJ16_LABERINTO_MEMORIA', 'N2', 'Laberinto Memoria', 'GRAPH_ENGINE', false, 'Observación Ruta 3s', 'Path Tracking Sin Guía', 'Jardín del taller, Tekí recorre la ruta', 'Memoria de trabajo visual, planificación', 'graph_path'),
        // N3 (17-24)
        crearMicrojuego(17, 'MJ17_EL_CULPABLE', 'N3', 'El Culpable', 'CARD_ENGINE', false, 'Pistas Visuales Similo', 'Descarte Condicional Cluedo', 'Patio escolar, Tekí señala sospechosos', 'Razonamiento deductivo, inferencia social', 'card_similo_cluedo'),
        crearMicrojuego(18, 'MJ18_HISTORIA_RAPIDA', 'N3', 'Historia Rápida', 'HYBRID_ENGINE', true, 'Boggle Sopa de Letras', 'Redacción Resolutiva', 'Tekí con libreta y letras flotantes', 'Fluidez verbal, creatividad narrativa', 'grid_words', 'narrative_dilema'),
        crearMicrojuego(19, 'MJ19_LOST_VALLEY_DILEMA', 'N3', 'Lost Valley Dilema', 'NARRATIVE_ENGINE', false, 'Lectura Límite Typewriter', 'Mediación Ética 3 Vías', 'Conflicto simulado, Tekí narra la escena', 'Comprensión lectora, razonamiento moral', 'narrative_dilema'),
        crearMicrojuego(20, 'MJ20_BANANAGRAMS_VIRUS', 'N3', 'Bananagrams Virus', 'GRID_ENGINE', false, 'Formación Rápida de Palabras', 'Contención de Avance cada 5s', 'Tekí con efecto glitch, letras cayendo', 'Fluidez léxica, velocidad bajo presión', 'grid_words'),
        crearMicrojuego(21, 'MJ21_SCRABBLE_UNO', 'N3', 'Scrabble Uno', 'HYBRID_ENGINE', true, 'Fichas de Letras', 'Regla Color/Valor Cartas Uno', 'Tablero escolar, cartas de colores', 'Flexibilidad cognitiva, vocabulario, estrategia', 'grid_words', 'card_match_fast'),
        crearMicrojuego(22, 'MJ22_BRAIN_BOX_SIMILO', 'N3', 'Brain Box Similo', 'NARRATIVE_ENGINE', false, 'Observación Escena 5s', 'Pista Inferencial Similo', 'Escena del patio, Tekí señala respuesta', 'Memoria visual, inferencia, atención selectiva', 'narrative_brain_box'),
        crearMicrojuego(23, 'MJ23_STORY_CLUEDO', 'N3', 'Story Cluedo', 'NARRATIVE_ENGINE', false, 'Dados Narrativos Story Cubes', 'Argumentación Lógica Cluedo', 'Patio escolar, Tekí con dados en mano', 'Creatividad, razonamiento asociativo', 'narrative_story_cubes'),
        crearMicrojuego(24, 'MJ24_ZANIMATCH_ESCALERAS', 'N3', 'Zanimatch Escaleras', 'CARD_ENGINE', false, 'Coincidencia Rápida Cartas', 'Tablero Serpientes y Escaleras', 'Tablero colorido, Tekí sube o baja', 'Atención sostenida, tolerancia a frustración', 'card_match_fast'),
        // N4 (25-32)
        crearMicrojuego(25, 'MJ25_OJO_DE_HALCON', 'N4', 'Ojo de Halcón', 'HYBRID_ENGINE', true, 'Memory Pares Dinámicos', 'Camuflaje Visual Pictureka', 'Escenario ordenado/caótico, Tekí con lupa gigante', 'Memoria de trabajo, agudeza visual', 'card_memory_dynamic', 'graph_dot_eye'),
        crearMicrojuego(26, 'MJ26_RED_LOGICA', 'N4', 'Red Lógica', 'GRAPH_ENGINE', false, 'Conexión Nodos Connect', 'Regla Color/Forma Qwirkle', 'Nodos de energía, Tekí al centro con bata', 'Pensamiento sistémico, visión holística', 'graph_connect'),
        crearMicrojuego(27, 'MJ27_TANGRAM_LOGICO', 'N4', 'Tangram Lógico', 'HYBRID_ENGINE', true, 'Silueta Polígonos 2D', 'Agrupación Atributos SET', 'Piezas holográficas, Tekí con plano', 'Rotación mental, flexibilidad cognitiva', 'graph_tangram', 'card_set_trio'),
        crearMicrojuego(28, 'MJ28_CONSTRUCTOR_HISTORIAS', 'N4', 'Constructor Historias', 'HYBRID_ENGINE', true, 'Apilado Secuencial de Bloques', 'Coherencia Narrativa Sistémica', 'Torre de bloques, Tekí observa con tableta', 'Razonamiento abstracto, planificación', 'grid_stack', 'narrative_dilema'),
        crearMicrojuego(29, 'MJ29_PUZZLE_A_CIEGAS', 'N4', 'Puzzle a Ciegas', 'GRID_ENGINE', false, 'Memorización Imagen 10s', 'Sliding Puzzle 3x3 sin guía', 'Tekí con ojos vendados, piezas flotantes', 'Memoria fotográfica, visoespacialidad', 'grid_sliding'),
        crearMicrojuego(30, 'MJ30_CORTEX_QWIRKLE', 'N4', 'Cortex Qwirkle', 'HYBRID_ENGINE', true, 'Tablero Qwirkle', 'Micro-Reto Cortex cada 3 turnos', 'Tablero técnico, Tekí con cronómetro', 'Flexibilidad atencional, velocidad de respuesta', 'grid_qwirkle', 'card_cortex_reflex'),
        crearMicrojuego(31, 'MJ31_BUSQUEDA_PATRONES', 'N4', 'Búsqueda Patrones', 'GRAPH_ENGINE', false, 'Búsqueda en Desorden Visual', 'Secuencia Matemática Rummykub', 'Números esparcidos, Tekí con libreta', 'Reconocimiento de patrones, agudeza', 'graph_dot_eye'),
        crearMicrojuego(32, 'MJ32_LABERINTO_MENTAL', 'N4', 'Laberinto Mental', 'GRAPH_ENGINE', false, 'Laberinto Paredes Ocultas', 'Memoria Visoespacial', 'Laberinto oscuro, Tekí con linterna', 'Memoria visoespacial, persistencia', 'graph_path'),
        // N5 (33-40)
        crearMicrojuego(33, 'MJ33_CAOS_TOTAL', 'N5', 'Caos Total', 'HYBRID_ENGINE', true, 'Reto Cortex Veloz', 'Inhibición Jungle Speed', 'Escenario en alerta, palanca de emergencia central', 'Control inhibitorio, reflejos bajo estrés', 'card_cortex_reflex', 'card_blitz_flash'),
        crearMicrojuego(34, 'MJ34_CONTEO_SECRETO', 'N5', 'Conteo Secreto', 'HYBRID_ENGINE', true, 'Código Mastermind', 'Conteo Estímulos Halli Galli', 'Tekí con casco, elementos de recursos', 'Cálculo bajo estrés, deducción', 'grid_mastermind', 'card_halli_galli'),
        crearMicrojuego(35, 'MJ35_ALARMA_EMERGENCIA', 'N5', 'Alarma Emergencia', 'HYBRID_ENGINE', true, 'Secuencia Simon', 'Evitación Panel Trampa Blitz', 'Tekí con alarma, paneles de emergencia', 'Memoria de trabajo, control inhibitorio', 'grid_simon', 'card_blitz_flash'),
        crearMicrojuego(36, 'MJ36_ESCAPE_RAPIDO', 'N5', 'Escape Rápido', 'CARD_ENGINE', false, 'Secuencia Rápida Ligretto', 'Liberación Rush Hour', 'Tekí corriendo, cartas-llave de acceso', 'Planificación bajo presión, velocidad', 'card_match_fast'),
        crearMicrojuego(37, 'MJ37_PACIENTE_CERO', 'N5', 'Paciente Cero', 'CARD_ENGINE', false, 'Deducción Cluedo', 'Trazado Analítico de Fallas', 'Tekí en prevención, nodos en cuarentena', 'Razonamiento deductivo, inferencia', 'card_similo_cluedo'),
        crearMicrojuego(38, 'MJ38_DECISION_MILISEGUNDOS', 'N5', 'Decisión Milisegundos', 'NARRATIVE_ENGINE', false, 'Lectura Veloz <2s', 'Cambio Cromático Inhibitorio', 'Megáfono en mano, dilema en pantalla', 'Velocidad de lectura, razonamiento moral', 'narrative_dilema'),
        crearMicrojuego(39, 'MJ39_CODIGO_FISICO', 'N5', 'Código Físico', 'GRID_ENGINE', false, 'Botones Speed Cups', 'Deducción Exacta Mastermind', 'Panel de control, botones de emergencia', 'Memoria de trabajo, coordinación motora', 'grid_cups'),
        crearMicrojuego(40, 'MJ40_SUPERVIVENCIA', 'N5', 'Supervivencia', 'HYBRID_ENGINE', true, 'Retos Cortex Rápidos', 'Tablero Avance/Retroceso', 'Tabla de supervivencia, escombros distractores', 'Flexibilidad cognitiva, resiliencia', 'card_cortex_reflex', 'graph_board_race')
    ]);

    const STORY_VARIANT_POOLS = Object.freeze({
        N1_MICRO1: ['MJ02_CODE_SIMON', 'MJ01_BLITZ_DOKU', 'MJ04_BINGO_MEMORY'],
        N1_MICRO2: ['BALANCE_CARGA', 'MJ06_CORTEX_REFLEX', 'MJ03_SET_SPOT'],
        N2_MICRO1: ['CALIBRACION_TALLER', 'MJ10_PRIME_CUPS', 'MJ12_DETECTIVE_DADOS'],
        N2_MICRO2: ['CIRCUITO_3X3', 'MJ09_RESCATE_GEOMETRICO', 'MJ11_DOMINO_QWIRKLE'],
        N3_MICRO1: ['MJ20_BANANAGRAMS_VIRUS', 'MJ17_EL_CULPABLE', 'MJ24_ZANIMATCH_ESCALERAS'],
        N3_MICRO2: ['SINCRONIZACION_4C', 'MJ22_BRAIN_BOX_SIMILO', 'MJ19_LOST_VALLEY_DILEMA'],
        N4_MICRO1: ['MJ26_RED_LOGICA', 'MJ27_TANGRAM_LOGICO', 'MJ30_CORTEX_QWIRKLE'],
        N4_MICRO2: ['MJ25_OJO_DE_HALCON', 'MJ29_PUZZLE_A_CIEGAS', 'MJ32_LABERINTO_MENTAL'],
        N5_MICRO1: ['MJ33_CAOS_TOTAL', 'MJ34_CONTEO_SECRETO', 'MJ40_SUPERVIVENCIA'],
        N5_MICRO2: ['MJ39_CODIGO_FISICO', 'MJ35_ALARMA_EMERGENCIA', 'MJ36_ESCAPE_RAPIDO']
    });

    if (typeof window !== 'undefined') {
        window.MICROGAME_CATALOG = MICROGAME_CATALOG;
        window.ESCENARIOS_VISUALES = ESCENARIOS_VISUALES;
    }

    // Pool ciego de 18 iniciativas para N4 (12 infraestructura real Living Lab + 6 neutrales externas, sin etiquetas)
    const MODULOS_N4_POOL = [
        { id: 'M01', name: 'Invernadero Aeropónico', cost: 25, area: 'AGRO', scope: 'LOCAL', sub: 'Cultivo eficiente vertical' },
        { id: 'M02', name: 'Intercambiador Geotérmico', cost: 30, area: 'TIERRA', scope: 'TECNICO', sub: 'Regulación térmica subterránea' },
        { id: 'M03', name: 'Sensores IoT de Campo', cost: 25, area: 'TECH', scope: 'TECNICO', sub: 'Telemetría continua' },
        { id: 'M04', name: 'Sistema de Acuaponía', cost: 25, area: 'BIO', scope: 'LOCAL', sub: 'Ciclo peces y plantas' },
        { id: 'M05', name: 'Huerto Multifrutal Vivo', cost: 20, area: 'AGRO', scope: 'LOCAL', sub: 'Policultivo y aves' },
        { id: 'M06', name: 'Barrera Tres Bolillo', cost: 15, area: 'TIERRA', scope: 'LOCAL', sub: 'Contención natural suelo' },
        { id: 'M07', name: 'Brigada Drones Aéreos', cost: 30, area: 'TECH', scope: 'TECNICO', sub: 'Mapeo y vigilancia' },
        { id: 'M08', name: 'Lab. Química Aplicada', cost: 25, area: 'CIEN_EX', scope: 'TECNICO', sub: 'Análisis de muestras' },
        { id: 'M09', name: 'Taller Construcción Civil', cost: 25, area: 'IND', scope: 'TECNICO', sub: 'Infraestructura segura' },
        { id: 'M10', name: 'Centro de Cómputo', cost: 30, area: 'TECH', scope: 'TECNICO', sub: 'Modelado y redes' },
        { id: 'M11', name: 'Biblioteca Comunitaria', cost: 15, area: 'EDU', scope: 'SOCIAL', sub: 'Acceso al conocimiento' },
        { id: 'M12', name: 'Sala Magna de Acuerdos', cost: 20, area: 'DER', scope: 'SOCIAL', sub: 'Coordinación y diálogo' },
        { id: 'M13', name: 'Clínica Dental Móvil', cost: 25, area: 'MED', scope: 'SOCIAL', sub: 'Atención preventiva' },
        { id: 'M14', name: 'Archivo y Radio Cultural', cost: 15, area: 'COM', scope: 'SOCIAL', sub: 'Difusión y memoria' },
        { id: 'M15', name: 'Taller de Cerámica Regional', cost: 15, area: 'ARTE', scope: 'SOCIAL', sub: 'Oficio y expresión' },
        { id: 'M16', name: 'Cooperativa de Diseño', cost: 20, area: 'DIS', scope: 'TECNICO', sub: 'Prototipado funcional' },
        { id: 'M17', name: 'Red Transporte Solidario', cost: 20, area: 'LOG', scope: 'SOCIAL', sub: 'Movilidad regional' },
        { id: 'M18', name: 'Brigada Salud Animal', cost: 20, area: 'VET', scope: 'LOCAL', sub: 'Cuidado pecuario' }
    ];

    const PROVOCACIONES_TEKI = [
        'Tekí: "¿Seguro ya te vas en Ronda 1? Afuera te espera un taller sin luz para probar otro lado de ti."',
        'Tekí: "Tu pase ya está guardado. Si sigues evolucionando, desbloqueas retos donde no vale lo obvio."',
        'Tekí: "¿Crees que siempre decides igual bajo presión? La siguiente ronda bloquea tu carta favorita."',
        'Tekí: "Lo fácil ya pasó. Los niveles altos ponen a prueba cómo reaccionas cuando el plan A se rompe."',
        'Tekí: "Cada ronda extra afina tus fortalezas reales sin etiquetas ni preguntas memorizadas."'
    ];

    const FRACASOS_TEKI = [
        'Tekí: "Ey, respira. Tropezar en crisis alta también mide temple: nadie resuelve todo a la primera."',
        'Tekí: "Se cayó una línea, pero sigues en juego. ¿Lo reintentas de frente o ajustas la estrategia?"',
        'Tekí: "El margen era rudo. La resiliencia vale tanto como el primer acierto."',
        'Tekí: "Los proyectos reales fallan antes de funcionar. Lo clave es qué decides justo después."',
        'Tekí: "No hay penalización escolar aquí: decide si vuelves a entrar al reto o tomas otra ruta."',
        'Tekí: "Tu reacción tras un imprevisto cuenta más que cien aciertos en calma."'
    ];

    // Banco rotativo de escenarios iniciales NO predictivos (4 variantes ciegas fieles a Misión Instinto)
    const ESCENARIOS_INICIALES = [
        {
            id: 'CAFETERIA',
            bgKey: 'bgEstacion',
            titulo: 'ALERTA EN LA CAFETERÍA ESCOLAR',
            relato: [
                '¡Qué onda! Qué bueno que llegaste justo ahorita.',
                'Antes del receso, el agua de los bebederos empezó a salir turbia y el refrigerador central marcó una falla rara en el tablero.',
                'La fila sigue creciendo y nadie quiere cancelar la jornada. ¿Cuál es tu primer movimiento?'
            ],
            pregunta: 'EL PATRÓN OCULTO: ¿POR DÓNDE EMPIEZAS A RESOLVERLO?',
            opciones: [
                { id: 'A', title: 'Revisar filtro y presión de tubería', desc: 'Medir el flujo en la toma principal y ubicar dónde entra el sedimento.', area: 'TIERRA', icon: '💧', color: '#38bdf8' },
                { id: 'B', title: 'Tomar muestra y comparar olor/color', desc: 'Analizar rápidamente si el cambio viene del tinaco o la red externa.', area: 'BIO', icon: '🔬', color: '#10b981' },
                { id: 'C', title: 'Organizar puntos alternos de agua', desc: 'Señalizar garrafones limpios y avisar con calma a los grupos presentes.', area: 'EDU', icon: '🤝', color: '#f59e0b' },
                { id: 'D', title: 'Revisar consumos y proveedor de filtro', desc: 'Calcular la reserva disponible y qué repuestos alcanzan para hoy.', area: 'NEG', icon: '📋', color: '#ec4899' }
            ],
            giro: {
                A: 'Buen ojo: ubicaste la válvula dañada, aunque la bomba auxiliar bloqueó su secuencia digital.',
                B: 'Aislaste el punto contaminado, pero el panel eléctrico disparó una protección de respaldo.',
                C: 'La fila ya está tranquila y cubierta; ahora toca destrabar el tablero principal sin perder energía.',
                D: 'Las reservas alcanzan para el turno; solo falta reactivar la consola de control bloqueada.'
            }
        },
        {
            id: 'APAGON',
            bgKey: 'bgApagon',
            titulo: 'EMERGENCIA EN EL CENTRO ESCOLAR',
            relato: [
                '¡Ey, llegaste en el segundo exacto!',
                'Justo antes de abrir los talleres, todo el edificio se quedó sin luz. El tablero parpadea en rojo y hay varios grupos esperando.',
                'En frío y sin rodeos: ¿qué decides hacer primero?'
            ],
            pregunta: 'ANTE EL APAGÓN REPENTINO, ¿CUÁL ES TU PRIMER PASO?',
            opciones: [
                { id: 'A', title: 'Revisar el tablero e instrumentos', desc: 'Medir corriente en líneas principales y revisar fusibles.', area: 'TECH', icon: '⚡', color: '#38bdf8' },
                { id: 'B', title: 'Consultar el protocolo escrito', desc: 'Analizar paso a paso el diagrama de fallas del recinto.', area: 'CIEN_EX', icon: '📘', color: '#a855f7' },
                { id: 'C', title: 'Organizar al grupo presente', desc: 'Calmar a los presentes y repartir revisiones por zona.', area: 'EDU', icon: '🤝', color: '#f59e0b' },
                { id: 'D', title: 'Asegurar materiales y accesos', desc: 'Desconectar equipo sensible y habilitar una ruta alterna.', area: 'LOG', icon: '🧰', color: '#10b981' }
            ],
            giro: {
                A: 'Detectaste la línea caída, pero el voltaje volvió con ruido y desconfiguró el acceso.',
                B: 'Ubicaste el error en el manual, aunque el interruptor principal quedó trabado.',
                C: 'Tu grupo despejó el área, pero una línea externa siguió enviando chispas al tablero.',
                D: 'Protegiste los materiales a tiempo; ahora el tablero pide reactivar su código central.'
            }
        },
        {
            id: 'ESTACION',
            bgKey: 'bgEstacion',
            titulo: 'TORMENTA EN LA ESTACIÓN DEL RÍO',
            relato: [
                '¡Mira cómo sube el agua allá afuera!',
                'La lluvia intensa mojó la estación comunitaria y los sensores dejaron de transmitir hacia la comunidad.',
                'Antes de perder por completo el enlace, ¿cómo arrancas?'
            ],
            pregunta: 'ANTE LA CRECIDA DEL RÍO, ¿CÓMO ACTÚAS PRIMERO?',
            opciones: [
                { id: 'A', title: 'Evaluar daños y proteger la flora local', desc: 'Mover muestras biológicas e inventariar el impacto natural.', area: 'BIO', icon: '🌿', color: '#10b981' },
                { id: 'B', title: 'Sellar la antena y reconectar cables', desc: 'Secar conexiones de radio y restablecer telemetría.', area: 'TECH', icon: '📡', color: '#38bdf8' },
                { id: 'C', title: 'Avisar a las familias de la ribera', desc: 'Confirmar rutas de resguardo y coordinar apoyo vecinal.', area: 'DER', icon: '📢', color: '#f59e0b' },
                { id: 'D', title: 'Contabilizar víveres e impermeables', desc: 'Distribuir bolsas, agua potable y lámparas de reserva.', area: 'NEG', icon: '📦', color: '#ec4899' }
            ],
            giro: {
                A: 'Resguardaste las muestras a salvo, pero la corriente cortó la línea de respaldo.',
                B: 'La antena quedó sellada, pero falta reordenar los canales del panel digital.',
                C: 'Las familias están prevenidas, pero la señal local cayó por completo.',
                D: 'Los víveres quedaron en zona seca; ahora hay que reactivar los controles de energía.'
            }
        },
        {
            id: 'FERIA',
            bgKey: 'bgFeria',
            titulo: 'CONTRATIEMPO ANTES DE LA EXPOSICIÓN',
            relato: [
                '¡Faltan minutos para abrir puertas y el viento tiró medio montaje!',
                'Se mezclaron piezas de tres mesas distintas y el audio de bienvenida dejó de sonar.',
                'Con la gente ya acercándose, ¿de qué te encargas primero?'
            ],
            pregunta: 'CON EL RELOJ EN CONTRA, ¿QUÉ TAREA ELIGES PRIMERO?',
            opciones: [
                { id: 'A', title: 'Rediseñar la disposición visual', desc: 'Improvisar una nueva estructura estética estable para los carteles.', area: 'DIS', icon: '🎨', color: '#ec4899' },
                { id: 'B', title: 'Verificar la consola de audio', desc: 'Probar canales y detectar cuál cable produce la intermitencia.', area: 'COM', icon: '🎙️', color: '#38bdf8' },
                { id: 'C', title: 'Atender a un participante lesionado', desc: 'Revisar que nadie haya sufrido raspones ni golpe de calor.', area: 'MED', icon: '🩺', color: '#10b981' },
                { id: 'D', title: 'Reordenar turnos e inventario', desc: 'Clasificar cajas restantes y ajustar el horario de entrada.', area: 'IND', icon: '📋', color: '#f59e0b' }
            ],
            giro: {
                A: 'El montaje luce sólido y seguro, pero el tablero central bloqueó sus pines de acceso.',
                B: 'Aislaste el cable defectuoso, aunque el sistema de seguridad exige validar la secuencia.',
                C: 'Todos están bien y tranquilos; ahora toca reanudar la consola bloqueada.',
                D: 'El inventario quedó ordenado; falta desbloquear la terminal de arranque general.'
            }
        }
    ];

    function mezclarLista(arr) {
        const copia = arr.map(item => ({ ...item }));
        for (let i = copia.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [copia[i], copia[j]] = [copia[j], copia[i]];
        }
        return copia;
    }

    // =========================================================================
    // 2. SINTETIZADOR WEB AUDIO API NATIVO (SFX RETRO CHIPTUNE + MUTE TOGGLE)
    // =========================================================================
    class SoundFX {
        constructor() {
            this.ctx = null;
            this.enabled = localStorage.getItem('ri_sfx_enabled') !== 'false';
            this.bgmTimer = null;
            this.bgmStep = 0;
        }

        toggle() {
            this.enabled = !this.enabled;
            localStorage.setItem('ri_sfx_enabled', this.enabled ? 'true' : 'false');
            if (this.enabled) {
                this.init();
                this.beep();
                this.startBgm();
            } else {
                this.stopBgm();
            }
            return this.enabled;
        }

        init() {
            if (!this.ctx) {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (AudioCtx) this.ctx = new AudioCtx();
            }
            if (this.ctx && this.ctx.state === 'suspended' && typeof this.ctx.resume === 'function') {
                try { this.ctx.resume(); } catch (e) {}
            }
            if (this.enabled && !this.bgmTimer) {
                this.startBgm();
            }
        }

        startBgm() {
            if (!this.enabled || !this.ctx || this.bgmTimer) return;
            const melodia = [293.66, 369.99, 440.00, 493.88, 440.00, 369.99, 329.63, 293.66];
            const bajos = [146.83, 146.83, 196.00, 196.00, 220.00, 196.00, 164.81, 146.83];
            const tocarPaso = () => {
                if (!this.enabled || !this.ctx) return;
                try {
                    if (this.ctx.state === 'suspended') this.ctx.resume();
                    const idx = this.bgmStep % melodia.length;
                    this.playTone(melodia[idx], 'sine', 0.48, 0, 0.026);
                    if (idx % 2 === 0) {
                        this.playTone(bajos[idx], 'triangle', 0.62, 0, 0.018);
                    }
                    this.bgmStep++;
                } catch (e) {}
            };
            tocarPaso();
            this.bgmTimer = setInterval(tocarPaso, 720);
        }

        stopBgm() {
            if (this.bgmTimer) {
                clearInterval(this.bgmTimer);
                this.bgmTimer = null;
            }
        }

        close() {
            this.stopBgm();
            if (this.ctx && typeof this.ctx.close === 'function') {
                try { this.ctx.close(); } catch (e) {}
            }
            this.ctx = null;
        }

        playTone(freq, type = 'sine', duration = 0.1, delay = 0, vol = 0.14) {
            if (!this.enabled || !this.ctx) return;
            try {
                const now = this.ctx.currentTime + delay;
                const osc = this.ctx.createOscillator();
                const gain = this.ctx.createGain();
                osc.type = type;
                osc.frequency.setValueAtTime(freq, now);
                gain.gain.setValueAtTime(vol, now);
                gain.gain.exponentialRampToValueAtTime(0.001, now + duration);
                osc.connect(gain);
                gain.connect(this.ctx.destination);
                osc.start(now);
                osc.stop(now + duration);
            } catch (e) {}
        }

        beep() { this.playTone(520, 'sine', 0.08); }
        click() { this.playTone(720, 'triangle', 0.05); }
        select() { this.playTone(520, 'sine', 0.09); this.playTone(680, 'sine', 0.14, 0.05); }
        correct() {
            this.playTone(523.25, 'triangle', 0.09, 0);
            this.playTone(659.25, 'triangle', 0.11, 0.08);
            this.playTone(783.99, 'triangle', 0.22, 0.16);
        }
        glitch() {
            this.playTone(170, 'sawtooth', 0.12, 0, 0.22);
            this.playTone(115, 'square', 0.15, 0.06, 0.25);
        }
        fanfare() {
            [440, 554.37, 659.25, 880].forEach((f, i) => this.playTone(f, 'triangle', 0.26, i * 0.11, 0.16));
        }
    }

    // =========================================================================
    // 3. MOTOR DEL JUEGO (MÁQUINA DE ESTADOS CON VARIANTES Y 5 MOTORES)
    // =========================================================================
    class MisionInstintoEngine {
        constructor() {
            this.canvas = document.getElementById('misionInstintoCanvas');
            if (!this.canvas) return;
            this.ctx = this.canvas.getContext('2d');

            this.sfx = new SoundFX();
            this.curp = window.MISION_CURP || 'DEMO010101HNNSAL01';
            this.paseUrl = window.MISION_PASE_URL || assetUrl(`/mision-instinto/pase/${this.curp}`);

            this.codigoSesion = null;
            this.rondaNumero = 1;
            this.modoInfinito = false;
            this.fallosEnRonda = 0;
            this.latenciasDecision = [];
            this.microJuegosSinError = true;
            this.n4CreacionSeleccion = [];
            this.fracasoContexto = null;
            this.telemetryQueue = [];
            this.telemetrySentCount = 0;
            this.telemetryFlushTimer = null;
            this.telemetryFlushing = false;
            this.gameTime = 0;
            this.particles = [];
            this._activeTimers = new Set();
            this.jugadosEnSesion = new Set();
            this.varianteMicrojuego = {};
            this.arcadeSession = null;
            this.tekiAnimo = 'analisis';
            this.tekiAnimoTimer = 0;
            this.transicionRetoTimer = 0;
            this.transicionRetoTexto = '';
            this.ambientDots = [];
            for (let i = 0; i < 36; i++) {
                this.ambientDots.push({
                    x: Math.random() * V_WIDTH,
                    y: Math.random() * V_HEIGHT,
                    r: Math.random() * 2 + 0.8,
                    speed: Math.random() * 14 + 8,
                    alpha: Math.random() * 0.4 + 0.15
                });
            }

            this.images = {};
            this.loadAssets();

            this.mousePos = { x: 0, y: 0 };
            this.initListeners();
            this.reiniciarEstado('TITLE');

            this.lastFrameTime = performance.now();
            this.animationFrameId = requestAnimationFrame((t) => this.gameLoop(t));
            this.iniciarSesionEnBackend();
            this.hidratarProgresoDesdeBackend();
        }

        async hidratarProgresoDesdeBackend() {
            try {
                const res = await fetch(`${this.baseUrl}/api/mision-instinto/estado`, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data?.success) return;

                if (typeof data.consentimiento_otorgado === 'boolean') {
                    window.MISION_CONSENTIMIENTO_OTORGADO = data.consentimiento_otorgado;
                    document.getElementById('consentAvisoObligatorio')?.classList.toggle('hidden', data.consentimiento_otorgado);
                }
                if (Array.isArray(data.niveles_completados)) {
                    this.nivelesCompletadosBackend = data.niveles_completados;
                    window.MISION_NIVELES_COMPLETADOS = data.niveles_completados;
                    data.niveles_completados.forEach((n) => this.actualizarStepperFasesDom(n));
                }
                if (data.siguiente_nivel && data.siguiente_nivel !== 'COMPLETO') {
                    this.nivelActual = data.siguiente_nivel;
                } else if (data.siguiente_nivel === 'COMPLETO') {
                    this.nivelActual = 'N5';
                }
                this.puntajeAcumuladoBackend = Number(data.puntaje_acumulado || 0);
            } catch (e) {}
        }

        entrarAMisionConConsentimiento() {
            if (!window.MISION_CONSENTIMIENTO_OTORGADO) {
                window.abrirModalConsentimiento?.();
                return;
            }
            this.sfx.select();
            this.spawnParticles(V_WIDTH / 2, 445, 25, '#10b981');
            const sig = String(this.nivelActual || 'N1').toUpperCase();
            if (sig === 'N2') this.state = 'N2_NODO';
            else if (sig === 'N3') this.state = 'N3_NODO';
            else if (sig === 'N4') this.state = 'N4_NODO';
            else if (sig === 'N5') this.state = 'N5_NODO';
            else this.state = 'N1_ONBOARD';
            this.latenciaNodoInicio = performance.now();
            this.registrarEvento('START_GAME', `RESUME_${sig}`);
        }

        agendarTimer(fn, ms) {
            const id = setTimeout(() => {
                this._activeTimers.delete(id);
                if (!this._destroyed) fn();
            }, ms);
            this._activeTimers.add(id);
            return id;
        }

        limpiarTimersActivos() {
            this._activeTimers.forEach((id) => clearTimeout(id));
            this._activeTimers.clear();
        }

        setTekiAnimo(animo = 'analisis', duracion = 1.8) {
            this.tekiAnimo = animo;
            this.tekiAnimoTimer = animo === 'analisis' ? 0 : duracion;
        }

        getCatalogoMicrojuegos() {
            return MICROGAME_CATALOG;
        }

        getMicrojuegoInfo(codigo) {
            return MICROGAME_CATALOG.find((m) => m.codigo_microjuego === codigo) || null;
        }

        destroy() {
            this._destroyed = true;
            this.limpiarTimersActivos();
            if (this.animationFrameId) {
                cancelAnimationFrame(this.animationFrameId);
                this.animationFrameId = null;
            }
            if (this.telemetryFlushTimer) {
                clearInterval(this.telemetryFlushTimer);
                this.telemetryFlushTimer = null;
            }
            if (this.canvas) {
                if (this._onMouseMove) this.canvas.removeEventListener('mousemove', this._onMouseMove);
                if (this._onClick) this.canvas.removeEventListener('click', this._onClick);
                if (this._onTouchStart) this.canvas.removeEventListener('touchstart', this._onTouchStart);
            }
            if (this._onPageHide) window.removeEventListener('pagehide', this._onPageHide);
            if (this._onBeforeUnload) window.removeEventListener('beforeunload', this._onBeforeUnload);
            if (this._onKeyDown) window.removeEventListener('keydown', this._onKeyDown);
            if (this.sfx && typeof this.sfx.close === 'function') {
                try { this.sfx.close(); } catch (e) {}
            }
        }

        // Factor de dificultad creciente por ronda evolutiva
        getDiffFactor() {
            return 1 + (this.rondaNumero - 1) * 0.22;
        }

        getTekiNivelNumero(nivelCode = this.nivelActual) {
            const match = String(nivelCode || this.nivelActual || 'N1').match(/\d+/);
            const base = match ? parseInt(match[0], 10) : 1;
            const bonusRonda = Math.max(0, (this.rondaNumero || 1) - 1);
            return Math.max(1, Math.min(5, Math.max(base, 1 + Math.min(4, bonusRonda))));
        }

        getTekiSpritePorNivel(nivelCode = this.nivelActual) {
            const num = this.getTekiNivelNumero(nivelCode);
            if (num === 5 && this.images.tekiAgente && this.images.tekiAgente.complete && this.images.tekiAgente.naturalWidth > 0) {
                return this.images.tekiAgente;
            }
            const spriteNivel = this.images[`tekiN${num}`];
            if (spriteNivel && spriteNivel.complete && spriteNivel.naturalWidth > 0) {
                return spriteNivel;
            }
            return this.images.tekiAgente || this.images.tekiN1;
        }

        loadAssets() {
            const assets = {
                tekiAgente: { primary: assetUrl('/images/mision-instinto/teki-agente-secreto-itnn.webp'), fallback: assetUrl('/images/mision-instinto/teki-agente-secreto-itnn.png') },
                tekiN1: { primary: assetUrl('/images/optimized/teki-idco.webp'), fallback: assetUrl('/images/logos/logo-iguana.webp') },
                tekiN2: { primary: assetUrl('/images/optimized/teki-idco.webp'), fallback: assetUrl('/images/mision-instinto/bg-escenario-taller.webp') },
                tekiN3: { primary: assetUrl('/images/optimized/teki-itic.webp'), fallback: assetUrl('/images/mision-instinto/teki-agente-secreto-itnn.webp') },
                tekiN4: { primary: assetUrl('/images/optimized/teki-igem.webp'), fallback: assetUrl('/images/mision-instinto/teki-agente-secreto-itnn.webp') },
                tekiN5: { primary: assetUrl('/images/mision-instinto/teki-agente-secreto-itnn.webp'), fallback: assetUrl('/images/mision-instinto/teki-agente-secreto-itnn.png') },
                bgTitle: { primary: assetUrl('/images/mision-instinto/bg-title.png'), fallback: assetUrl('/images/mision-instinto/bg-title.svg') },
                bgApagon: { primary: assetUrl('/images/mision-instinto/bg-escenario-apagon.webp'), fallback: assetUrl('/images/mision-instinto/bg-escenario-apagon.png') },
                bgEstacion: { primary: assetUrl('/images/mision-instinto/bg-escenario-estacion.webp'), fallback: assetUrl('/images/mision-instinto/bg-escenario-estacion.png') },
                bgFeria: { primary: assetUrl('/images/mision-instinto/bg-escenario-ecosistema.webp'), fallback: assetUrl('/images/mision-instinto/bg-escenario-ecosistema.png') },
                bgTaller: { primary: assetUrl('/images/mision-instinto/bg-escenario-taller.webp'), fallback: assetUrl('/images/mision-instinto/bg-escenario-taller.png') },
                bgRed: { primary: assetUrl('/images/mision-instinto/bg-escenario-red.webp'), fallback: assetUrl('/images/mision-instinto/bg-escenario-red.png') },
                bgEcosistema: { primary: assetUrl('/images/mision-instinto/bg-escenario-ecosistema.webp'), fallback: assetUrl('/images/mision-instinto/bg-escenario-ecosistema.png') },
                bgCrisis: { primary: assetUrl('/images/mision-instinto/bg-escenario-crisis.webp'), fallback: assetUrl('/images/mision-instinto/bg-escenario-crisis.png') }
            };

            for (const [key, cfg] of Object.entries(assets)) {
                const img = new Image();
                img._fallbackUsed = false;
                img.onerror = () => {
                    if (!img._fallbackUsed && cfg.fallback) {
                        img._fallbackUsed = true;
                        img.src = cfg.fallback;
                    }
                };
                img.src = cfg.primary;
                this.images[key] = img;
            }
        }

        seleccionarVarianteMicrojuego(estado, evitarActual = null) {
            const pool = STORY_VARIANT_POOLS[estado] || [];
            if (pool.length === 0) return estado;
            const noJugados = pool.filter((v) => !this.jugadosEnSesion.has(v) && v !== evitarActual);
            if (noJugados.length > 0) {
                return noJugados[0];
            }
            const distintos = pool.filter((v) => v !== evitarActual);
            if (distintos.length > 0) {
                return distintos[Math.floor(Math.random() * distintos.length)];
            }
            return pool[0];
        }

        reiniciarEstado(estadoInicial = 'TITLE') {
            this.limpiarTimersActivos();
            this.state = estadoInicial;
            this.nivelActual = 'N1';
            this.arcadeSession = null;
            this.setTekiAnimo('analisis');
            this.transicionRetoTimer = 0;
            this.transicionRetoTexto = '';
            if (estadoInicial === 'TITLE') {
                this.rondaNumero = 1;
                this.serverResultado = null;
                this.jugadosEnSesion.clear();
            }
            this.modoInfinito = this.rondaNumero > 5;
            this.temaRonda = TEMAS_RONDA[(this.rondaNumero - 1) % TEMAS_RONDA.length];
            this.fallosEnRonda = 0;
            this.latenciasDecision = [];
            this.microJuegosSinError = true;
            this.n4CreacionSeleccion = [];
            this.fracasoContexto = null;
            this.scores = CREAR_SCORES_NEUTRALES();

            Object.keys(STORY_VARIANT_POOLS).forEach((estado) => {
                this.varianteMicrojuego[estado] = this.seleccionarVarianteMicrojuego(estado);
            });

            // Selección no predictiva del escenario inicial + tarjetas barajadas
            const idxEsc = this.rondaNumero === 1 ? 0 : Math.floor(Math.random() * ESCENARIOS_INICIALES.length);
            this.escenarioInicial = ESCENARIOS_INICIALES[idxEsc];
            const cardSlots = [
                { x: 60, y: 120, w: 400, h: 155 },
                { x: 500, y: 120, w: 400, h: 155 },
                { x: 60, y: 300, w: 400, h: 155 },
                { x: 500, y: 300, w: 400, h: 155 }
            ];
            this.n1Cards = mezclarLista(this.escenarioInicial.opciones).map((op, i) => ({ ...op, ...cardSlots[i] }));

            const giroOps = [
                { id: 'A', title: 'Rastrear la falla con método', desc: 'Analizar paso a paso dónde se originó el bloqueo.', area: 'CIEN_EX', icon: '🔍', color: '#38bdf8' },
                { id: 'B', title: 'Probar una vía creativa distinta', desc: 'Reemplazar piezas o adaptar recursos a mano.', area: 'ARTE', icon: '✨', color: '#ec4899' },
                { id: 'C', title: 'Pedir apoyo y dividir tareas', desc: 'Organizar relevos rápidos con quienes te rodean.', area: 'COM', icon: '🗣️', color: '#f59e0b' },
                { id: 'D', title: 'Activar un plan de respaldo', desc: 'Priorizar lo esencial y contener el impacto primero.', area: 'NEG', icon: '🛡️', color: '#10b981' }
            ];
            const n2Slots = [
                { x: 272, y: 202, w: 306, h: 120 },
                { x: 594, y: 202, w: 306, h: 120 },
                { x: 272, y: 334, w: 306, h: 120 },
                { x: 594, y: 334, w: 306, h: 120 }
            ];
            this.n1GiroCards = mezclarLista(giroOps).map((op, i) => ({ ...op, ...n2Slots[i] }));

            this.n1Decision1 = null;
            this.n1Decision2 = null;
            this.microFeedback = '';
            this.microTimer = 0;

            this.prepararN1Micro1();
            this.prepararN1Micro2();
            this.prepararN2();
            this.prepararN3();
            this.prepararN4();
            this.prepararN5();
            this.latenciaNodoInicio = performance.now();
        }

        // --- Preparadores de cada par de microjuegos (con variantes dinámicas y dificultad escalonada) ---
        prepararN1Micro1() {
            const len = Math.min(6, 4 + Math.floor((this.rondaNumero - 1) / 1));
            this.n1m1Pattern = [];
            for (let i = 0; i < len; i++) {
                this.n1m1Pattern.push(Math.floor(Math.random() * 4));
            }
            this.n1m1Input = [];
            this.n1m1Showing = true;
            this.n1m1Step = -1;
            this.n1m1StepTimer = 0;
            this.n1m1FlashNode = -1;
            this.n1m1VariantChallenge = null;
            const v = this.varianteMicrojuego.N1_MICRO1 || 'MJ02_CODE_SIMON';
            if (v !== 'MJ02_CODE_SIMON') {
                const info = this.getMicrojuegoInfo(v);
                this.n1m1VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, this.rondaNumero * 2));
                this.microFeedback = `${info?.nombre || v}: ${this.n1m1VariantChallenge.instruccion}`;
            } else {
                this.microFeedback = 'Memoriza el orden en que parpadean los 4 nodos.';
            }
        }

        prepararN1Micro2() {
            const valoresPool = [10, 15, 20, 25, 30, 35];
            this.n1m2Values = mezclarLista(valoresPool.map((v) => ({ v }))).map((o) => o.v);
            const idxComb = [0, 1, 2, 3, 4, 5].sort(() => Math.random() - 0.5).slice(0, 3);
            this.n1m2Target = idxComb.reduce((s, i) => s + this.n1m2Values[i], 0);
            this.n1m2Switches = [false, false, false, false, false, false];
            this.n1m2Glitch = false;
            this.n1m2TimeLeft = Math.max(18, 28 - (this.rondaNumero - 1) * 3);
            this.n1m2VariantChallenge = null;
            const v = this.varianteMicrojuego.N1_MICRO2 || 'BALANCE_CARGA';
            if (v !== 'BALANCE_CARGA') {
                const info = this.getMicrojuegoInfo(v);
                this.n1m2VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, this.rondaNumero * 2));
                this.microFeedback = `${info?.nombre || v}: ${this.n1m2VariantChallenge.instruccion}`;
            }
        }

        prepararN2() {
            this.n2Sliders = [20, 85, 30];
            this.n2Targets = [
                35 + Math.floor(Math.random() * 4) * 10,
                25 + Math.floor(Math.random() * 5) * 10,
                55 + Math.floor(Math.random() * 4) * 10
            ];
            this.n2m1TimeLeft = Math.max(20, 32 - (this.rondaNumero - 1) * 3);
            this.n2m1VariantChallenge = null;
            const v1 = this.varianteMicrojuego.N2_MICRO1 || 'CALIBRACION_TALLER';
            if (v1 !== 'CALIBRACION_TALLER') {
                const info = this.getMicrojuegoInfo(v1);
                this.n2m1VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, 2 + this.rondaNumero * 2));
            }

            // N2 Micro 2: Circuito 3x3 rotatorio garantizado por ruta BFS de izquierda (1,0 W) a derecha (1,2 E)
            this.n2m2Grid = [
                [{ type: 'ES', rot: ((this.rondaNumero % 3) + 1) }, { type: 'SW', rot: 2 }, { type: 'ES', rot: 0 }],
                [{ type: 'SW', rot: 2 }, { type: 'NE', rot: 3 }, { type: 'EW', rot: 1 }],
                [{ type: 'NE', rot: 1 }, { type: 'EW', rot: 0 }, { type: 'NW', rot: 2 }]
            ];
            this.n2m2TimeLeft = Math.max(22, 35 - (this.rondaNumero - 1) * 4);
            this.n2m2VariantChallenge = null;
            const v2 = this.varianteMicrojuego.N2_MICRO2 || 'CIRCUITO_3X3';
            if (v2 !== 'CIRCUITO_3X3') {
                const info = this.getMicrojuegoInfo(v2);
                this.n2m2VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, 2 + this.rondaNumero * 2));
            }
        }

        prepararN3() {
            this.n3m1Packets = [];
            this.n3m1Score = 0;
            this.n3m1Mistakes = 0;
            this.n3m1Goal = 7 + (this.rondaNumero - 1) * 2;
            this.n3m1TimeLeft = Math.max(20, 30 - (this.rondaNumero - 1) * 2);
            this.n3m1VariantChallenge = null;
            const v1 = this.varianteMicrojuego.N3_MICRO1 || 'MJ20_BANANAGRAMS_VIRUS';
            if (v1 !== 'MJ20_BANANAGRAMS_VIRUS') {
                const info = this.getMicrojuegoInfo(v1);
                this.n3m1VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, 3 + this.rondaNumero * 2));
            }

            // N3 Micro 2: Sincronización de 4 canales en zona verde estrecha
            this.n3m2Channels = [
                { pos: 0.2, speed: 1.05 * this.getDiffFactor(), locked: false, val: 0 },
                { pos: 0.7, speed: 1.25 * this.getDiffFactor(), locked: false, val: 0 },
                { pos: 0.4, speed: 1.45 * this.getDiffFactor(), locked: false, val: 0 },
                { pos: 0.9, speed: 1.65 * this.getDiffFactor(), locked: false, val: 0 }
            ];
            this.n3m2ZoneMin = 0.40;
            this.n3m2ZoneMax = 0.60;
            this.n3m2TimeLeft = Math.max(22, 34 - (this.rondaNumero - 1) * 3);
            this.n3m2VariantChallenge = null;
            const v2 = this.varianteMicrojuego.N3_MICRO2 || 'SINCRONIZACION_4C';
            if (v2 !== 'SINCRONIZACION_4C') {
                const info = this.getMicrojuegoInfo(v2);
                this.n3m2VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, 3 + this.rondaNumero * 2));
            }
        }

        prepararN4() {
            this.n4Selected = [];
            this.n4BudgetMax = Math.max(85, 100 - (this.rondaNumero - 1) * 5);
            this.n4Modules = mezclarLista(MODULOS_N4_POOL);
            this.n4m1VariantChallenge = null;
            const v1 = this.varianteMicrojuego.N4_MICRO1 || 'MJ26_RED_LOGICA';
            if (v1 !== 'MJ26_RED_LOGICA') {
                const info = this.getMicrojuegoInfo(v1);
                this.n4m1VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, 4 + this.rondaNumero * 2));
            }

            // N4 Micro 2: Ojo de Halcón (en rondas >= 2 incluye distractores y permutación Glitch dinámica)
            const simbolos = ['🌋', '🧭', '🌿', '🔭'];
            let mazo = [...simbolos, ...simbolos].map((s, idx) => ({ id: idx, sym: s, flipped: false, matched: false, decoy: false }));
            if (this.rondaNumero >= 2) {
                mazo.push({ id: 8, sym: '⚡', flipped: false, matched: false, decoy: true });
                mazo.push({ id: 9, sym: '🧪', flipped: false, matched: false, decoy: true });
            }
            for (let i = mazo.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [mazo[i], mazo[j]] = [mazo[j], mazo[i]];
            }
            this.n4m2Cards = mazo;
            this.n4m2Open = [];
            this.n4m2Lock = false;
            this.n4m2Elapsed = 0;
            this.n4m2Mistakes = 0;
            this.n4m2TimeLeft = Math.max(22, 34 - (this.rondaNumero - 1) * 4);
            this.n4m2VariantChallenge = null;
            const v2 = this.varianteMicrojuego.N4_MICRO2 || 'MJ25_OJO_DE_HALCON';
            if (v2 !== 'MJ25_OJO_DE_HALCON') {
                const info = this.getMicrojuegoInfo(v2);
                this.n4m2VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, 4 + this.rondaNumero * 2));
            }
        }

        prepararN5() {
            // N5 Micro 1: Estabilidad simultánea + alerta visual inhibitoria (!)
            this.n5m1Bars = [72, 68, 75];
            this.n5m1SurviveLeft = 11 + (this.rondaNumero - 1) * 2;
            this.n5m1Lost = false;
            this.n5m1InhibicionTimer = 0;
            this.n5m1NextInhibicion = 3.2;
            this.n5m1VariantChallenge = null;
            const v1 = this.varianteMicrojuego.N5_MICRO1 || 'MJ33_CAOS_TOTAL';
            if (v1 !== 'MJ33_CAOS_TOTAL') {
                const info = this.getMicrojuegoInfo(v1);
                this.n5m1VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, 6 + this.rondaNumero * 2));
            }

            // N5 Micro 2: Descifrado de combinación de 4 símbolos + Variante rápida
            const pool = ['▲', '●', '■', '◆', '★'];
            this.n5m2Pool = pool;
            this.n5m2Secret = Array.from({ length: 4 }, () => Math.floor(Math.random() * pool.length));
            this.n5m2Guess = [0, 1, 2, 3];
            this.n5m2History = [];
            this.n5m2MaxTries = 6;
            this.n5m2Won = false;
            this.n5m2VariantChallenge = null;
            const v2 = this.varianteMicrojuego.N5_MICRO2 || 'MJ39_CODIGO_FISICO';
            if (v2 !== 'MJ39_CODIGO_FISICO') {
                const info = this.getMicrojuegoInfo(v2);
                this.n5m2VariantChallenge = this.crearInstanciaMotorMicrojuego(info, Math.min(15, 6 + this.rondaNumero * 2));
            }
        }

        manejarFalloMicrojuego(estado, motivo = 'FALLO_RETO') {
            const varianteFallida = this.varianteMicrojuego[estado] || estado;
            const nivelCode = estado.substring(0, 2);
            this.microJuegosSinError = false;
            this.setTekiAnimo('alerta', 2.2);

            this.enviarTelemetriaUnificada({
                microjuego_id: varianteFallida,
                accion: 'MICRO_FAIL',
                nivel_actual: Math.min(15, Math.max(1, this.rondaNumero)),
                tiempo_delta_ms: Math.round(performance.now() - (this.latenciaNodoInicio || performance.now())),
                dato: `${estado}|${motivo}`
            });

            this.jugadosEnSesion.add(varianteFallida);
            const nuevaVariante = this.seleccionarVarianteMicrojuego(estado, varianteFallida);
            this.varianteMicrojuego[estado] = nuevaVariante;

            const infoNuevo = this.getMicrojuegoInfo(nuevaVariante);
            const nombreNuevo = infoNuevo?.nombre || nuevaVariante;
            this.transicionRetoTimer = 1.8;
            this.transicionRetoTexto = `Cambio de reto sin repetición → ${nombreNuevo}`;

            if (estado === 'N1_MICRO1') this.prepararN1Micro1();
            else if (estado === 'N1_MICRO2') this.prepararN1Micro2();
            else if (estado === 'N2_MICRO1' || estado === 'N2_MICRO2') this.prepararN2();
            else if (estado === 'N3_MICRO1' || estado === 'N3_MICRO2') this.prepararN3();
            else if (estado === 'N4_MICRO1' || estado === 'N4_MICRO2') this.prepararN4();
            else if (estado === 'N5_MICRO1' || estado === 'N5_MICRO2') this.prepararN5();

            this.microFeedback = `Reto rotado a ${nombreNuevo} (${nivelCode}). ¡Nuevo enfoque, sin repetir el anterior!`;
            this.latenciaNodoInicio = performance.now();
        }

        // =====================================================================
        // 4. INTERACCIÓN Y API (SP-ONLY SILENCIOSO)
        // =====================================================================
        initListeners() {
            const getCoords = (e) => {
                const r = this.canvas.getBoundingClientRect();
                return {
                    x: (e.clientX - r.left) * (V_WIDTH / r.width),
                    y: (e.clientY - r.top) * (V_HEIGHT / r.height)
                };
            };
            this._onMouseMove = (e) => { this.mousePos = getCoords(e); };
            this._onClick = (e) => {
                this.sfx.init();
                const p = getCoords(e);
                this.mousePos = p;
                this.handleClick(p.x, p.y);
            };
            this._onTouchStart = (e) => {
                this.sfx.init();
                if (e.touches.length > 0) {
                    const p = getCoords(e.touches[0]);
                    this.mousePos = p;
                    this.handleClick(p.x, p.y);
                }
            };
            this._onKeyDown = (e) => {
                this.sfx.init();
                if (e.key === ' ' || e.key === 'Enter') {
                    if (this.state === 'N1_ONBOARD') {
                        e.preventDefault();
                        this.sfx.click();
                        this.state = 'N1_PREMISA';
                    } else if (this.state === 'N1_PREMISA') {
                        e.preventDefault();
                        this.sfx.click();
                        this.state = 'N1_NODO1';
                        this.latenciaNodoInicio = performance.now();
                    }
                }
            };
            this._onPageHide = () => this.flushTelemetry(true);
            this._onBeforeUnload = () => this.flushTelemetry(true);

            this.canvas.addEventListener('mousemove', this._onMouseMove);
            this.canvas.addEventListener('click', this._onClick);
            this.canvas.addEventListener('touchstart', this._onTouchStart, { passive: true });
            window.addEventListener('keydown', this._onKeyDown);
            window.addEventListener('pagehide', this._onPageHide);
            window.addEventListener('beforeunload', this._onBeforeUnload);
        }

        spawnParticles(x, y, count = 18, color = '#10b981') {
            for (let i = 0; i < count; i++) {
                const a = Math.random() * Math.PI * 2;
                const sp = Math.random() * 140 + 50;
                this.particles.push({ x, y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp, r: Math.random() * 3 + 1.5, color, life: 0.55, maxLife: 0.55 });
            }
        }

        async iniciarSesionEnBackend() {
            try {
                const res = await fetch(assetUrl('/api/mision-instinto/iniciar'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify({ curp: this.curp })
                });
                const data = await res.json();
                if (data.success && data.codigo_sesion) {
                    this.codigoSesion = data.codigo_sesion;
                    if (this.telemetryQueue.length > 0) {
                        this.flushTelemetry(false);
                    }
                }
            } catch (e) {
                this.codigoSesion = `SES-LOCAL-${Date.now()}`;
            }

            if (!this.telemetryFlushTimer && !this._destroyed) {
                this.telemetryFlushTimer = setInterval(() => this.flushTelemetry(false), 6000);
            }
        }

        async registrarEvento(tipo, nodo, dato = '') {
            if (this.telemetrySentCount + this.telemetryQueue.length >= MAX_TELEMETRY_STEPS) {
                return;
            }
            const delta = Math.max(0, Math.round(performance.now() - (this.latenciaNodoInicio || performance.now())));
            this.telemetryQueue.push({
                tipo_evento: String(tipo || 'CLICK').substring(0, 40),
                nodo: String(nodo || 'PANTALLA_PRINCIPAL').substring(0, 50),
                tiempo_delta_ms: delta,
                x: Math.round(this.mousePos.x || 0),
                y: Math.round(this.mousePos.y || 0),
                dato: String(dato || '').substring(0, 255)
            });

            if (this.codigoSesion && this.telemetryQueue.length >= 8) {
                await this.flushTelemetry(false);
            }
        }

        enviarTelemetriaUnificada(payload = {}) {
            try {
                const body = {
                    microjuego_id: payload.microjuego_id || null,
                    accion: String(payload.accion || 'CLIC').substring(0, 30),
                    nivel_actual: Math.max(1, Math.min(15, Number(payload.nivel_actual || 1))),
                    tiempo_delta_ms: Math.max(0, Math.round(payload.tiempo_delta_ms || 0)),
                    cambio_mecanica_ms: payload.cambio_mecanica_ms != null ? Math.max(0, Math.round(payload.cambio_mecanica_ms)) : null,
                    dato: String(payload.dato || '').substring(0, 220)
                };
                if (this.codigoSesion && !String(this.codigoSesion).startsWith('SES-LOCAL-')) {
                    body.codigo_sesion = this.codigoSesion;
                }
                fetch(assetUrl('/api/telemetria'), {
                    method: 'POST',
                    keepalive: true,
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify(body)
                }).catch(() => {});
            } catch (e) {}
        }

        async registrarResultadoArcade(payload) {
            try {
                const res = await fetch(assetUrl('/api/mision-instinto/arcade/registrar'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify(payload)
                });
                if (res.ok) {
                    const data = await res.json();
                    if (this.arcadeSession) {
                        this.arcadeSession.guardado = Boolean(data.success);
                    }
                }
            } catch (e) {}
        }

        iniciarMicrojuegoArcade(codigoMicrojuego, nivel = 1) {
            const info = this.getMicrojuegoInfo(codigoMicrojuego) || MICROGAME_CATALOG[0];
            const lvl = Math.max(1, Math.min(15, Number(nivel || 1)));
            this.limpiarTimersActivos();
            this.nivelActual = info.codigo_nivel || 'N1';
            this.state = 'ARCADE_PLAY';
            this.microFeedback = '';
            this.setTekiAnimo('analisis');

            const instancia = this.crearInstanciaMotorMicrojuego(info, lvl);
            const tiempoLimite = Math.max(10, Math.round((30 - lvl * 1.2) * 10) / 10);
            this.arcadeSession = {
                microjuego: info,
                nivel: lvl,
                motor: info.tipo_motor,
                esHibrido: Boolean(info.es_hibrido),
                faseHibrida: 1,
                tiempoLimite,
                tiempoRestante: tiempoLimite,
                tiempoInicioMs: performance.now(),
                tiempoTotalMs: 0,
                aciertos: 0,
                errores: 0,
                precision: 100,
                cambioMecanicaInicioMs: null,
                cambioMecanicaMs: null,
                glitchActivado: false,
                glitchBannerTimer: 0,
                inhibicionTimer: 0,
                estadoFin: null, // null | 'VICTORIA' | 'DERROTA'
                guardado: false,
                instancia
            };
            this.latenciaNodoInicio = performance.now();
            this.enviarTelemetriaUnificada({
                microjuego_id: info.codigo_microjuego,
                accion: 'START_GAME',
                nivel_actual: lvl,
                tiempo_delta_ms: 0,
                dato: `ARCADE|${info.tipo_motor}`
            });
            this.registrarEvento('ARCADE_START', info.codigo_microjuego, `nivel=${lvl}|motor=${info.tipo_motor}`);
            this.sfx.select();
        }

        salirModoArcade() {
            this.arcadeSession = null;
            this.reiniciarEstado('TITLE');
        }

        async flushTelemetry(useKeepalive = false) {
            if (!this.codigoSesion || this.telemetryQueue.length === 0 || (this.telemetryFlushing && !useKeepalive)) {
                return;
            }
            if (String(this.codigoSesion).startsWith('SES-LOCAL-')) {
                return;
            }

            const maxChunk = useKeepalive ? 24 : 50;
            const chunk = this.telemetryQueue.splice(0, maxChunk);
            this.telemetryFlushing = true;

            try {
                const res = await fetch(assetUrl('/api/mision-instinto/eventos-lote'), {
                    method: 'POST',
                    keepalive: Boolean(useKeepalive),
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify({
                        codigo_sesion: this.codigoSesion,
                        eventos: chunk
                    })
                });
                if (res.ok) {
                    this.telemetrySentCount += chunk.length;
                } else if (!useKeepalive && chunk.length > 0) {
                    const primero = chunk[0];
                    await fetch(assetUrl('/api/mision-instinto/evento'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                        body: JSON.stringify({ codigo_sesion: this.codigoSesion, ...primero })
                    }).catch(() => {});
                }
            } catch (e) {
                if (!useKeepalive) {
                    this.telemetryQueue.unshift(...chunk.slice(0, 20));
                }
            } finally {
                this.telemetryFlushing = false;
            }
        }

        async guardarProgresoNivel(nivel, puntaje, tiempoSeg, completado = 1) {
            await this.flushTelemetry(false);
            try {
                await fetch(assetUrl('/api/mision-instinto/guardar-progreso'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify({ curp: this.curp, codigo_nivel: nivel, puntaje, tiempo_segundos: tiempoSeg, completado })
                });
                this.actualizarStepperFasesDom(nivel, completado === 1);
            } catch (e) {}
        }

        actualizarStepperFasesDom(nivelCompletado, completado) {
            if (!completado || typeof document === 'undefined') return;
            const orden = ['N1', 'N2', 'N3', 'N4', 'N5'];
            const idx = orden.indexOf(nivelCompletado);
            const nodeDone = document.querySelector(`[data-fase-nodo="${nivelCompletado}"]`);
            if (nodeDone) nodeDone.classList.add('completed');
            const nextNivel = orden[idx + 1] || null;
            if (nextNivel) {
                const nodeNext = document.querySelector(`[data-fase-nodo="${nextNivel}"]`);
                if (nodeNext) nodeNext.classList.add('unlocked', 'active');
            }
            const statusText = document.getElementById('estadoFaseMisionText');
            if (statusText) {
                statusText.textContent = nextNivel
                    ? `Fase ${nivelCompletado} superada · Nivel ${nextNivel} activo`
                    : '¡Las 5 fases completadas con éxito!';
            }
        }

        abrirPaseEnDashboard() {
            if (typeof window.mostrarPaseModalEnDashboard === 'function') {
                window.mostrarPaseModalEnDashboard();
                return;
            }
            document.getElementById('btnAbrirPaseEnDashboard')?.click();
        }

        async asignarInsignia(codigoInsignia) {
            try {
                await fetch(assetUrl('/api/mision-instinto/asignar-insignia'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify({ curp: this.curp, codigo_insignia: codigoInsignia })
                });
            } catch (e) {}
        }

        registrarDecisionPonderada(area, basePts, tipo, nodo, dato = '') {
            const deltaMs = Math.max(0, Math.round(performance.now() - (this.latenciaNodoInicio || performance.now())));
            const factorLatencia = deltaMs < 4000 ? 1.5 : (deltaMs > 10000 ? 0.5 : 1.0);
            const puntos = Math.round(basePts * factorLatencia);
            this.scores[area] = (this.scores[area] || 10) + puntos;
            this.latenciasDecision.push(deltaMs);
            this.latenciaNodoInicio = performance.now();
            this.registrarEvento(tipo, nodo, `${dato}|lat=${deltaMs}ms|fx=${factorLatencia}`);
        }

        async persistirCreacionN4() {
            const seleccionados = this.n4Selected
                .map((id) => this.n4Modules.find((m) => m.id === id))
                .filter(Boolean);
            this.n4CreacionSeleccion = seleccionados;
            if (!this.codigoSesion || String(this.codigoSesion).startsWith('SES-LOCAL-')) return;
            const totalCosto = seleccionados.reduce((s, m) => s + (m.cost || 0), 0);
            const balanceEnergia = Math.max(10, Math.min(100, 110 - totalCosto));
            const scopesUnicos = new Set(seleccionados.map((m) => m.scope)).size;
            const impactoComunitario = Math.min(100, scopesUnicos * 30 + seleccionados.length * 10);
            try {
                await fetch(assetUrl('/api/mision-instinto/creacion-n4'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify({
                        codigo_sesion: this.codigoSesion,
                        modulos: seleccionados.map((m) => m.name),
                        balance_energia: balanceEnergia,
                        impacto_comunitario: impactoComunitario
                    })
                });
            } catch (e) {}
        }

        async persistirCrisisN5(estrategia, superada = 1, tiempoMs = 0) {
            if (!this.codigoSesion || String(this.codigoSesion).startsWith('SES-LOCAL-')) return;
            try {
                await fetch(assetUrl('/api/mision-instinto/crisis-n5'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify({
                        codigo_sesion: this.codigoSesion,
                        superada: superada ? 1 : 0,
                        tiempo_ms: Math.max(0, Math.round(tiempoMs)),
                        estrategia: String(estrategia || 'ADAPTATIVA').substring(0, 120)
                    })
                });
            } catch (e) {}
        }

        async registrarFracasoControlado(nivel, microjuego, motivo) {
            this.fallosEnRonda++;
            this.microJuegosSinError = false;
            const frase = FRACASOS_TEKI[(this.fallosEnRonda - 1) % FRACASOS_TEKI.length];
            this.fracasoContexto = { nivel, microjuego, motivo, frase };
            if (this.codigoSesion && !String(this.codigoSesion).startsWith('SES-LOCAL-')) {
                try {
                    await fetch(assetUrl('/api/mision-instinto/fracaso'), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                        body: JSON.stringify({
                            codigo_sesion: this.codigoSesion,
                            codigo_nivel: nivel,
                            codigo_microjuego: microjuego,
                            motivo_fallo: String(motivo || 'TIEMPO_O_LIMITE').substring(0, 120),
                            tiempo_segundos: Math.round(this.gameTime || 0),
                            intentos_previos: this.fallosEnRonda
                        })
                    });
                } catch (e) {}
            }
        }

        evaluarInsigniasFinales() {
            const promLatencia = this.latenciasDecision.length > 0
                ? this.latenciasDecision.reduce((a, b) => a + b, 0) / this.latenciasDecision.length
                : 5500;
            const sectoresTot = { SALUD: 0, NATURALEZA: 0, TECNOLOGIA: 0, HUMANIDADES: 0, DISENO: 0, GESTION: 0 };
            for (const [a, p] of Object.entries(this.scores)) {
                const sec = AREA_TO_SECTOR[a];
                if (sec) sectoresTot[sec] += p;
            }
            const ordenSec = Object.values(sectoresTot).sort((a, b) => b - a);
            const brechaTop = (ordenSec[0] || 1) - (ordenSec[1] || 0);

            if (this.fallosEnRonda > 0) this.asignarInsignia('INS-PERSISTENTE');
            if (promLatencia > 7000) this.asignarInsignia('INS-ANALITICO');
            if (promLatencia > 0 && promLatencia < 4000) this.asignarInsignia('INS-VELOCISTA');
            if (this.n4Selected.length === 4) this.asignarInsignia('INS-ESTRATEGA');
            if (this.rondaNumero >= 5) this.asignarInsignia('INS-MAESTRO');
            if (this.n5m1Bars.every((v) => v >= 50)) this.asignarInsignia('INS-IMPERTURBABLE');
            if ((ordenSec[0] || 0) > 0 && (brechaTop / ordenSec[0]) < 0.15) this.asignarInsignia('INS-HIBRIDO');
            if (this.microJuegosSinError) this.asignarInsignia('INS-PERFECCIONISTA');
        }

        async finalizarSesionEstimacion() {
            this.evaluarInsigniasFinales();
            await this.flushTelemetry(false);
            let topArea = 'TECH';
            let maxP = -1;
            for (const [a, p] of Object.entries(this.scores)) {
                if (p > maxP) { maxP = p; topArea = a; }
            }
            const carrera = 'NEUTRO';
            const dbMacroArea = MAPA_CANONICO_MACRO_AREA[topArea] || 'CIENCIA';
            const sectorKey = AREA_TO_SECTOR[topArea] || 'GESTION';
            const sector = SECTORES_PROFESIONALES[sectorKey];

            try {
                const res = await fetch(assetUrl('/api/mision-instinto/finalizar'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.getCsrfToken() },
                    body: JSON.stringify({
                        codigo_sesion: this.codigoSesion,
                        curp: this.curp,
                        ronda_numero: this.rondaNumero,
                        macro_area: dbMacroArea,
                        carrera,
                        analisis: `Recorrido completado en ${this.rondaNumero} ronda(s) (dificultad x${this.getDiffFactor().toFixed(2)}). Mayor afinidad natural observada en el sector: ${sector?.nombre || 'Exploración General'}.`
                    })
                });
                if (res.ok) {
                    this.serverResultado = await res.json();
                }
            } catch (e) {}
        }

        getCsrfToken() {
            return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        }

        // =====================================================================
        // 5. GAME LOOP Y ACTUALIZACIÓN EN TIEMPO REAL
        // =====================================================================
        gameLoop(time) {
            if (this._destroyed) return;
            const dt = Math.min((time - this.lastFrameTime) / 1000, 0.1);
            this.lastFrameTime = time;
            this.gameTime += dt;
            this.update(dt);
            this.render();
            if (!this._destroyed) {
                this.animationFrameId = requestAnimationFrame((t) => this.gameLoop(t));
            }
        }

        update(dt) {
            for (let i = this.particles.length - 1; i >= 0; i--) {
                const p = this.particles[i];
                p.x += p.vx * dt;
                p.y += p.vy * dt;
                p.vy += 80 * dt;
                p.life -= dt;
                if (p.life <= 0) this.particles.splice(i, 1);
            }

            if (this.tekiAnimoTimer > 0) {
                this.tekiAnimoTimer = Math.max(0, this.tekiAnimoTimer - dt);
                if (this.tekiAnimoTimer === 0) {
                    this.tekiAnimo = 'analisis';
                }
            }
            if (this.transicionRetoTimer > 0) {
                this.transicionRetoTimer = Math.max(0, this.transicionRetoTimer - dt);
            }

            this.ambientDots.forEach(d => {
                d.y -= d.speed * dt;
                if (d.y < -10) { d.y = V_HEIGHT + 10; d.x = Math.random() * V_WIDTH; }
            });

            if (this.state === 'ARCADE_PLAY') {
                this.updateArcade(dt);
                return;
            }

            // N1 Micro 1: Code-Simon o Variante de Pool
            if (this.state === 'N1_MICRO1') {
                if (this.n1m1VariantChallenge) {
                    this.updateMotorInstancia(this.n1m1VariantChallenge, dt, () => {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N1_MICRO1', 'TIEMPO_O_LIMITE');
                    });
                } else if (this.n1m1Showing) {
                    this.n1m1StepTimer += dt;
                    const dur = Math.max(0.32, 0.56 - (this.rondaNumero - 1) * 0.06);
                    if (this.n1m1StepTimer >= dur) {
                        this.n1m1StepTimer = 0;
                        this.n1m1Step++;
                        if (this.n1m1Step < this.n1m1Pattern.length) {
                            this.n1m1FlashNode = this.n1m1Pattern[this.n1m1Step];
                            this.sfx.playTone(360 + this.n1m1FlashNode * 110, 'triangle', 0.14);
                        } else {
                            this.n1m1FlashNode = -1;
                            this.n1m1Showing = false;
                            this.microFeedback = 'Ahora repite la secuencia exactamente en el mismo orden.';
                        }
                    }
                }
            }

            // N1 Micro 2: Balance de Carga o Cortex Reflex
            if (this.state === 'N1_MICRO2') {
                if (this.n1m2VariantChallenge) {
                    this.updateMotorInstancia(this.n1m2VariantChallenge, dt, () => {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N1_MICRO2', 'TIEMPO_AGOTADO');
                    });
                } else {
                    this.n1m2TimeLeft = Math.max(0, this.n1m2TimeLeft - dt);
                    if (this.n1m2TimeLeft <= 0) {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N1_MICRO2', 'TIEMPO_VOLTAJE');
                    }
                }
            }

            // N2 Micro 1 y Micro 2: Temporizadores + variantes híbridas
            if (this.state === 'N2_MICRO1') {
                if (this.n2m1VariantChallenge) {
                    this.updateMotorInstancia(this.n2m1VariantChallenge, dt, () => {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N2_MICRO1', 'TIEMPO_AGOTADO');
                    });
                } else {
                    this.n2m1TimeLeft = Math.max(0, this.n2m1TimeLeft - dt);
                    if (this.n2m1TimeLeft <= 0) {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N2_MICRO1', 'TIEMPO_CALIBRACION');
                    }
                }
            }
            if (this.state === 'N2_MICRO2') {
                if (this.n2m2VariantChallenge) {
                    this.updateMotorInstancia(this.n2m2VariantChallenge, dt, () => {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N2_MICRO2', 'TIEMPO_AGOTADO');
                    });
                } else {
                    this.n2m2TimeLeft = Math.max(0, this.n2m2TimeLeft - dt);
                    if (this.n2m2TimeLeft <= 0) {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N2_MICRO2', 'TIEMPO_CIRCUITO');
                    }
                }
            }

            // N3 Micro 1: Señales móviles / El Culpable
            if (this.state === 'N3_MICRO1') {
                if (this.n3m1VariantChallenge) {
                    this.updateMotorInstancia(this.n3m1VariantChallenge, dt, () => {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N3_MICRO1', 'TIEMPO_AGOTADO');
                    });
                } else {
                    this.n3m1TimeLeft = Math.max(0, this.n3m1TimeLeft - dt);
                    if (Math.random() < 0.055 * this.getDiffFactor() && this.n3m1Packets.length < 8) {
                        const esFalla = Math.random() < 0.48;
                        this.n3m1Packets.push({
                            id: Date.now() + Math.random(),
                            x: Math.random() * (V_WIDTH - 200) + 100,
                            y: -30,
                            vx: (Math.random() - 0.5) * 75 * this.getDiffFactor(),
                            speed: (Math.random() * 85 + 85) * this.getDiffFactor(),
                            glitch: esFalla,
                            label: esFalla ? 'ALERTA' : 'VALIDO'
                        });
                    }
                    this.n3m1Packets.forEach(p => {
                        p.y += p.speed * dt;
                        p.x = Math.max(65, Math.min(V_WIDTH - 65, p.x + p.vx * dt));
                    });
                    this.n3m1Packets = this.n3m1Packets.filter(p => p.y < V_HEIGHT + 40);

                    if (this.n3m1TimeLeft <= 0 && this.n3m1Score < this.n3m1Goal) {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N3_MICRO1', 'UMBRAL_ALERTAS');
                    }
                }
            }

            // N3 Micro 2: Barras oscilantes / Brain Box Similo
            if (this.state === 'N3_MICRO2') {
                if (this.n3m2VariantChallenge) {
                    this.updateMotorInstancia(this.n3m2VariantChallenge, dt, () => {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N3_MICRO2', 'TIEMPO_AGOTADO');
                    });
                } else {
                    this.n3m2TimeLeft = Math.max(0, (this.n3m2TimeLeft || 25) - dt);
                    this.n3m2Channels.forEach(c => {
                        if (!c.locked) {
                            c.pos += c.speed * dt;
                            if (c.pos > 1 || c.pos < 0) {
                                c.speed = -c.speed;
                                c.pos = Math.max(0, Math.min(1, c.pos));
                            }
                        }
                    });
                    if (this.n3m2TimeLeft <= 0 && !this.n3m2Channels.every(c => c.locked)) {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N3_MICRO2', 'TIEMPO_SINCRONIZACION');
                    }
                }
            }

            if (this.state === 'N4_MICRO1' && this.n4m1VariantChallenge) {
                this.updateMotorInstancia(this.n4m1VariantChallenge, dt, () => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N4_MICRO1', 'TIEMPO_AGOTADO');
                });
            }

            // N4 Micro 2: Ojo de Halcón con intercambio dinámico ante glitch/ronda >= 2
            if (this.state === 'N4_MICRO2') {
                if (this.n4m2VariantChallenge) {
                    this.updateMotorInstancia(this.n4m2VariantChallenge, dt, () => {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N4_MICRO2', 'TIEMPO_AGOTADO');
                    });
                } else {
                    this.n4m2Elapsed = (this.n4m2Elapsed || 0) + dt;
                    this.n4m2TimeLeft = Math.max(0, (this.n4m2TimeLeft || 30) - dt);
                    if (this.n4m2TimeLeft <= 0) {
                        this.sfx.glitch();
                        this.manejarFalloMicrojuego('N4_MICRO2', 'TIEMPO_MEMORIA');
                    }
                }
            }

            // N5 Micro 1: Decaimiento constante + Alerta Visual Inhibitoria (!) de 1.5s
            if (this.state === 'N5_MICRO1') {
                if (this.n5m1VariantChallenge) {
                    this.updateMotorInstancia(this.n5m1VariantChallenge, dt, () => {
                        this.sfx.glitch();
                        if (this.rondaNumero >= 2) {
                            this.registrarFracasoControlado('N5', 'N5_MICRO1', 'CRISIS_VARIANTE_N5');
                            this.manejarFalloMicrojuego('N5_MICRO1', 'CRISIS_VARIANTE_N5');
                            this.state = 'FRACASO_CONTROLADO';
                        } else {
                            this.manejarFalloMicrojuego('N5_MICRO1', 'CRISIS_VARIANTE_N5');
                        }
                    });
                } else {
                    if (this.n5m1InhibicionTimer > 0) {
                        this.n5m1InhibicionTimer = Math.max(0, this.n5m1InhibicionTimer - dt);
                    } else {
                        this.n5m1NextInhibicion = (this.n5m1NextInhibicion || 3.2) - dt;
                        if (this.n5m1NextInhibicion <= 0) {
                            this.n5m1InhibicionTimer = 1.5;
                            this.n5m1NextInhibicion = 4.2 + Math.random() * 2.0;
                            this.setTekiAnimo('alerta', 1.6);
                            this.sfx.glitch();
                        }
                    }

                    const drain = (7.2 + (this.rondaNumero - 1) * 1.8) * dt;
                    this.n5m1Bars = this.n5m1Bars.map(v => Math.max(0, v - drain));
                    if (this.n5m1Bars.some(v => v < 35)) {
                        this.sfx.glitch();
                        this.microJuegosSinError = false;
                        if (this.rondaNumero >= 2) {
                            this.registrarFracasoControlado('N5', 'N5_MICRO1', 'CRISIS_ESTABILIDAD_MENOR_35');
                            this.manejarFalloMicrojuego('N5_MICRO1', 'CRISIS_ESTABILIDAD_MENOR_35');
                            this.state = 'FRACASO_CONTROLADO';
                            this.microFeedback = '';
                        } else {
                            this.manejarFalloMicrojuego('N5_MICRO1', 'CRISIS_ESTABILIDAD_MENOR_35');
                        }
                    } else {
                        this.n5m1SurviveLeft = Math.max(0, this.n5m1SurviveLeft - dt);
                        if (this.n5m1SurviveLeft <= 0) {
                            this.sfx.correct();
                            this.setTekiAnimo('celebracion', 2.0);
                            this.persistirCrisisN5(this.n5EstrategiaElegida || 'ESTABILIDAD_N5', 1, (11 + (this.rondaNumero - 1) * 2) * 1000);
                            this.spawnParticles(V_WIDTH / 2, 270, 35, '#10b981');
                            this.state = 'N5_MICRO2';
                            this.microFeedback = '';
                        }
                    }
                }
            }

            if (this.state === 'N5_MICRO2' && this.n5m2VariantChallenge) {
                this.updateMotorInstancia(this.n5m2VariantChallenge, dt, () => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N5_MICRO2', 'LIMITE_TIEMPO_N5');
                });
            }
        }

        // =====================================================================
        // 6. RENDERIZADO VISUAL CON 5 ESCENARIOS BASE, VESTUARIOS Y OBSERVER TEKÍ
        // =====================================================================
        getNivelVisualActivo() {
            if (this.state === 'ARCADE_PLAY' && this.arcadeSession?.microjuego?.codigo_nivel) {
                return this.arcadeSession.microjuego.codigo_nivel;
            }
            if (this.state.startsWith('N1') || this.state.startsWith('N2') || this.state.startsWith('N3') || this.state.startsWith('N4') || this.state.startsWith('N5')) {
                return this.state.substring(0, 2);
            }
            return this.nivelActual || 'N1';
        }

        drawBackdropImage(key, tint = 'rgba(255, 255, 255, 0.05)') {
            const ctx = this.ctx;
            const img = this.images[key];
            if (img && img.complete && img.naturalWidth > 0) {
                try {
                    const scale = Math.max(V_WIDTH / img.naturalWidth, V_HEIGHT / img.naturalHeight);
                    const dw = img.naturalWidth * scale;
                    const dh = img.naturalHeight * scale;
                    const dx = (V_WIDTH - dw) / 2 + Math.sin(this.gameTime * 0.25) * 6;
                    const dy = (V_HEIGHT - dh) / 2 + Math.cos(this.gameTime * 0.2) * 3;
                    ctx.save();
                    // Escenas luminosas y vibrantes (PLA-141)
                    ctx.filter = 'brightness(1.16) contrast(1.04) saturate(1.08)';
                    ctx.drawImage(img, dx, dy, dw, dh);
                    ctx.restore();
                } catch (e) {}
            } else {
                const grad = ctx.createLinearGradient(0, 0, V_WIDTH, V_HEIGHT);
                grad.addColorStop(0, '#0f3d57');
                grad.addColorStop(0.55, '#146b7c');
                grad.addColorStop(1, '#0d4e5a');
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, V_WIDTH, V_HEIGHT);
            }

            ctx.fillStyle = tint;
            ctx.fillRect(0, 0, V_WIDTH, V_HEIGHT);

            // Realce suave de luz diurna sin oscurecer el escenario
            const halo = ctx.createRadialGradient(V_WIDTH * 0.5, V_HEIGHT * 0.32, 30, V_WIDTH * 0.5, V_HEIGHT * 0.5, V_WIDTH * 0.72);
            halo.addColorStop(0, 'rgba(255, 255, 255, 0.14)');
            halo.addColorStop(0.7, 'rgba(255, 255, 255, 0.02)');
            halo.addColorStop(1, 'rgba(13, 27, 51, 0.18)');
            ctx.fillStyle = halo;
            ctx.fillRect(0, 0, V_WIDTH, V_HEIGHT);
        }

        drawEscenarioVisualOverlay(nivelCode) {
            const ctx = this.ctx;
            const esc = ESCENARIOS_VISUALES[nivelCode] || ESCENARIOS_VISUALES.N1;
            ctx.save();

            if (nivelCode === 'N1') {
                // N1 Laboratorio Holográfico: Vidrio templado + hilos de circuito cian/violeta
                ctx.strokeStyle = 'rgba(0, 242, 254, 0.16)';
                ctx.lineWidth = 1.2;
                for (let gx = 40; gx < V_WIDTH; gx += 110) {
                    ctx.beginPath();
                    ctx.moveTo(gx, 46);
                    ctx.lineTo(gx, 86);
                    ctx.lineTo(gx + 28, 114);
                    ctx.stroke();
                    ctx.fillStyle = 'rgba(0, 242, 254, 0.45)';
                    ctx.beginPath();
                    ctx.arc(gx + 28, 114, 2.5, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.strokeStyle = 'rgba(109, 40, 217, 0.35)';
                ctx.lineWidth = 2;
                this.roundRect(14, 52, V_WIDTH - 28, V_HEIGHT - 64, 18, false);
                ctx.stroke();
            } else if (nivelCode === 'N2') {
                // N2 Taller e Invernadero: Guirnaldas LED cálidas arriba + vetas de madera cálida
                ctx.strokeStyle = 'rgba(194, 65, 12, 0.35)';
                ctx.lineWidth = 2;
                ctx.beginPath();
                ctx.moveTo(0, 52);
                ctx.quadraticCurveTo(V_WIDTH * 0.25, 76, V_WIDTH * 0.5, 56);
                ctx.quadraticCurveTo(V_WIDTH * 0.75, 76, V_WIDTH, 52);
                ctx.stroke();
                for (let lx = 55; lx < V_WIDTH - 40; lx += 75) {
                    const waveY = 58 + Math.sin((lx / V_WIDTH) * Math.PI * 2) * 10;
                    const pulse = 0.65 + Math.sin(this.gameTime * 3 + lx) * 0.3;
                    ctx.fillStyle = `rgba(253, 224, 71, ${pulse})`;
                    ctx.beginPath();
                    ctx.arc(lx, waveY, 4.5, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.strokeStyle = 'rgba(146, 64, 14, 0.16)';
                ctx.lineWidth = 1;
                for (let wy = 90; wy < V_HEIGHT; wy += 48) {
                    ctx.beginPath();
                    ctx.moveTo(24, wy);
                    ctx.lineTo(V_WIDTH - 24, wy);
                    ctx.stroke();
                }
            } else if (nivelCode === 'N3') {
                // N3 Patio Escolar: Luz diurna limpia + libreta escolar de esquinas redondeadas
                ctx.fillStyle = 'rgba(56, 189, 248, 0.08)';
                this.roundRect(24, 54, V_WIDTH - 48, V_HEIGHT - 68, 22, true);
                ctx.strokeStyle = 'rgba(34, 197, 94, 0.35)';
                ctx.lineWidth = 2;
                ctx.stroke();
                ctx.strokeStyle = 'rgba(125, 211, 252, 0.12)';
                ctx.lineWidth = 1;
                for (let ny = 100; ny < V_HEIGHT - 28; ny += 34) {
                    ctx.beginPath();
                    ctx.moveTo(42, ny);
                    ctx.lineTo(V_WIDTH - 42, ny);
                    ctx.stroke();
                }
            } else if (nivelCode === 'N4') {
                // N4 La Creación Ecosistema: Nodos lavanda conectados por líneas vectoriales + marco blanco/lavanda
                const pts = [[70, 92], [190, 68], [760, 74], [890, 108], [88, 490], [872, 488]];
                ctx.strokeStyle = 'rgba(192, 132, 252, 0.25)';
                ctx.lineWidth = 1.5;
                ctx.beginPath();
                ctx.moveTo(pts[0][0], pts[0][1]);
                ctx.lineTo(pts[1][0], pts[1][1]);
                ctx.moveTo(pts[2][0], pts[2][1]);
                ctx.lineTo(pts[3][0], pts[3][1]);
                ctx.stroke();
                pts.forEach(([px, py]) => {
                    ctx.fillStyle = 'rgba(245, 158, 11, 0.55)';
                    ctx.beginPath();
                    ctx.arc(px, py, 4, 0, Math.PI * 2);
                    ctx.fill();
                });
                ctx.strokeStyle = 'rgba(248, 250, 252, 0.26)';
                ctx.lineWidth = 2;
                this.roundRect(16, 52, V_WIDTH - 32, V_HEIGHT - 64, 18, false);
                ctx.stroke();
            } else if (nivelCode === 'N5') {
                // N5 Campus en Crisis: Sirenas rojas intermitentes + humo parallax + franjas industriales
                const sirenAlpha = 0.2 + Math.abs(Math.sin(this.gameTime * 5.2)) * 0.45;
                const leftGrad = ctx.createRadialGradient(42, 62, 4, 42, 62, 110);
                leftGrad.addColorStop(0, `rgba(239, 68, 68, ${sirenAlpha})`);
                leftGrad.addColorStop(1, 'rgba(239, 68, 68, 0)');
                ctx.fillStyle = leftGrad;
                ctx.fillRect(0, 44, 160, 160);

                const rightGrad = ctx.createRadialGradient(V_WIDTH - 42, 62, 4, V_WIDTH - 42, 62, 110);
                rightGrad.addColorStop(0, `rgba(249, 115, 22, ${sirenAlpha})`);
                rightGrad.addColorStop(1, 'rgba(249, 115, 22, 0)');
                ctx.fillStyle = rightGrad;
                ctx.fillRect(V_WIDTH - 160, 44, 160, 160);

                // Humo Parallax
                for (let s = 0; s < 4; s++) {
                    const sx = ((this.gameTime * (18 + s * 6) + s * 240) % (V_WIDTH + 180)) - 90;
                    const sy = 445 + Math.sin(this.gameTime + s) * 12;
                    ctx.fillStyle = 'rgba(75, 85, 99, 0.16)';
                    ctx.beginPath();
                    ctx.ellipse(sx, sy, 85, 26, 0, 0, Math.PI * 2);
                    ctx.fill();
                }

                // Borde industrial de advertencia
                ctx.strokeStyle = esc.panelBorder;
                ctx.lineWidth = 2;
                this.roundRect(14, 50, V_WIDTH - 28, V_HEIGHT - 60, 10, false);
                ctx.stroke();
            }
            ctx.restore();
        }

        drawTekiVestuarioOverlay(x, y, w, h, vestuarioKey, animo = 'analisis') {
            // Vestuario integrado en ilustraciones oficiales; sin recuadros ni antifaces sobre el rostro.
            const mapaVestuario = {
                TEKI_AR: 1,
                TEKI_TALLER: 2,
                TEKI_MEDIADOR: 3,
                TEKI_LAB: 4,
                TEKI_CRISIS: 5
            };
            const rango = mapaVestuario[vestuarioKey] || 1;
            const ctx = this.ctx;
            ctx.save();
            if (animo === 'celebracion') {
                ctx.fillStyle = '#facc15';
                ctx.font = 'bold 14px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('★'.repeat(Math.min(5, rango)), x + w / 2, y + h - 8);
            } else if (animo === 'alerta') {
                ctx.fillStyle = '#ef4444';
                ctx.font = 'bold 15px Montserrat, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('!', x + w - 12, y + 20);
            }
            ctx.restore();
        }

        drawTekiCardEmblem(x, y, size = 22, animo = 'analisis', accent = '#10b981') {
            const ctx = this.ctx;
            ctx.save();
            const r = size / 2;
            ctx.beginPath();
            ctx.arc(x, y, r, 0, Math.PI * 2);
            ctx.fillStyle = animo === 'alerta' ? 'rgba(239, 68, 68, 0.25)' : (animo === 'celebracion' ? 'rgba(250, 204, 21, 0.25)' : 'rgba(15, 23, 42, 0.85)');
            ctx.fill();
            ctx.lineWidth = 1.6;
            ctx.strokeStyle = animo === 'alerta' ? '#ef4444' : (animo === 'celebracion' ? '#facc15' : accent);
            ctx.stroke();

            // Silueta vectorial de cabecita de Tekí
            ctx.fillStyle = '#10b981';
            ctx.beginPath();
            ctx.arc(x, y + 1, r * 0.55, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = '#0f172a';
            ctx.beginPath();
            ctx.arc(x - 2.5, y - 0.5, 1.5, 0, Math.PI * 2);
            ctx.arc(x + 2.5, y - 0.5, 1.5, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        }

        renderTekiObservadorEsquina(nivelCode) {
            const ctx = this.ctx;
            const esc = ESCENARIOS_VISUALES[nivelCode] || ESCENARIOS_VISUALES.N1;
            const animo = this.tekiAnimo || 'analisis';
            const label = animo === 'celebracion' ? '¡GENIAL!' : (animo === 'alerta' ? '¡ATENCIÓN!' : 'CONCENTRADO');
            const badgeColor = animo === 'celebracion' ? '#047857' : (animo === 'alerta' ? '#dc2626' : esc.primario);
            const nivelNum = this.getTekiNivelNumero(nivelCode);
            const tekiSprite = this.getTekiSpritePorNivel(nivelCode);
            const estrellas = '★'.repeat(nivelNum);

            ctx.save();
            const bx = V_WIDTH - 196, by = 52, bw = 182, bh = 46;
            ctx.fillStyle = '#f8fafc';
            this.roundRect(bx, by, bw, bh, 12, true);
            ctx.strokeStyle = badgeColor;
            ctx.lineWidth = 1.6;
            ctx.stroke();

            if (tekiSprite && tekiSprite.complete && tekiSprite.naturalWidth > 0) {
                ctx.save();
                ctx.beginPath();
                ctx.arc(bx + 23, by + 23, 17, 0, Math.PI * 2);
                ctx.clip();
                ctx.drawImage(tekiSprite, bx + 6, by + 6, 34, 34);
                ctx.restore();
            } else {
                this.drawTekiCardEmblem(bx + 23, by + 23, 26, animo, badgeColor);
            }
            ctx.textAlign = 'left';
            ctx.font = 'bold 10px Montserrat, sans-serif';
            ctx.fillStyle = badgeColor;
            ctx.fillText(`TEKÍ ${estrellas}`, bx + 46, by + 19);
            ctx.font = 'bold 9.5px Inter, sans-serif';
            ctx.fillStyle = '#334155';
            ctx.fillText(label, bx + 46, by + 34);
            ctx.restore();
        }

        getBackdropForState() {
            if (this.state === 'TITLE') return 'bgTitle';
            if (this.state === 'FINAL') return 'bgEcosistema';
            if (this.state === 'ARCADE_PLAY') {
                const n = this.arcadeSession?.microjuego?.codigo_nivel || 'N1';
                return ({ N1: 'bgApagon', N2: 'bgTaller', N3: 'bgEstacion', N4: 'bgRed', N5: 'bgCrisis' })[n] || 'bgApagon';
            }
            if (this.state.startsWith('N1')) return this.escenarioInicial?.bgKey || 'bgApagon';
            if (this.state.startsWith('N2')) return 'bgTaller';
            if (this.state.startsWith('N3')) return 'bgEstacion';
            if (this.state.startsWith('N4')) return 'bgRed';
            if (this.state.startsWith('N5') || this.state === 'FRACASO_CONTROLADO') return 'bgCrisis';
            return 'bgTitle';
        }

        render() {
            const esMicro = this.state.includes('MICRO') || this.state === 'ARCADE_PLAY';
            this.ctx.clearRect(0, 0, V_WIDTH, V_HEIGHT);

            if (esMicro) {
                this.ctx.fillStyle = '#ffffff';
                this.ctx.fillRect(0, 0, V_WIDTH, V_HEIGHT);
            } else {
                this.drawBackdropImage(this.getBackdropForState());
                const nivelVisBackdrop = this.getNivelVisualActivo();
                if (this.state !== 'TITLE') {
                    this.drawEscenarioVisualOverlay(nivelVisBackdrop);
                }
                this.renderAmbientDots();
            }

            const nivelVis = this.getNivelVisualActivo();

            switch (this.state) {
                case 'TITLE': this.renderTitleScreen(); break;
                case 'ARCADE_PLAY': this.renderArcade(); break;
                case 'N1_ONBOARD': this.renderN1Onboarding(); break;
                case 'N1_PREMISA': this.renderN1Premisa(); break;
                case 'N1_NODO1': this.renderN1Nodo1(); break;
                case 'N1_MICRO1': this.renderN1Micro1(); break;
                case 'N1_NODO2': this.renderN1Nodo2(); break;
                case 'N1_MICRO2': this.renderN1Micro2(); break;
                case 'N1_NODO3': this.renderN1Nodo3(); break;
                case 'N2_NODO': this.renderN2Nodo(); break;
                case 'N2_MICRO1': this.renderN2Micro1(); break;
                case 'N2_MICRO2': this.renderN2Micro2(); break;
                case 'N3_NODO': this.renderN3Nodo(); break;
                case 'N3_MICRO1': this.renderN3Micro1(); break;
                case 'N3_MICRO2': this.renderN3Micro2(); break;
                case 'N4_NODO': this.renderN4Nodo(); break;
                case 'N4_MICRO1': this.renderN4Micro1(); break;
                case 'N4_MICRO2': this.renderN4Micro2(); break;
                case 'N5_NODO': this.renderN5Nodo(); break;
                case 'N5_MICRO1': this.renderN5Micro1(); break;
                case 'N5_MICRO2': this.renderN5Micro2(); break;
                case 'FRACASO_CONTROLADO': this.renderFracasoControlado(); break;
                case 'FINAL': this.renderFinalReport(); break;
            }

            if (esMicro) {
                this.renderTekiObservadorEsquina(nivelVis);
            }
            if (this.transicionRetoTimer > 0 && this.transicionRetoTexto) {
                this.ctx.save();
                this.ctx.fillStyle = 'rgba(245, 158, 11, 0.95)';
                this.roundRect(V_WIDTH / 2 - 270, 50, 540, 34, 10, true);
                this.ctx.fillStyle = '#030914';
                this.ctx.font = 'bold 12px Montserrat, sans-serif';
                this.ctx.textAlign = 'center';
                this.ctx.fillText(this.transicionRetoTexto, V_WIDTH / 2, 71);
                this.ctx.restore();
            }

            this.renderParticles();
            if (this.state !== 'TITLE') this.renderHUD();
        }

        renderAmbientDots() {
            this.ctx.save();
            this.ambientDots.forEach(d => {
                this.ctx.beginPath();
                this.ctx.arc(d.x, d.y, d.r, 0, Math.PI * 2);
                this.ctx.fillStyle = `rgba(148, 226, 255, ${d.alpha})`;
                this.ctx.fill();
            });
            this.ctx.restore();
        }

        renderParticles() {
            this.ctx.save();
            this.particles.forEach(p => {
                this.ctx.beginPath();
                this.ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                this.ctx.fillStyle = p.color;
                this.ctx.globalAlpha = Math.max(0, p.life / p.maxLife);
                this.ctx.fill();
            });
            this.ctx.restore();
        }

        renderHUD() {
            this.ctx.save();
            this.ctx.fillStyle = 'rgba(13, 27, 51, 0.58)';
            this.ctx.fillRect(0, 0, V_WIDTH, 44);
            this.ctx.strokeStyle = 'rgba(255, 255, 255, 0.25)';
            this.ctx.strokeRect(0, 0, V_WIDTH, 44);

            if (this.state === 'ARCADE_PLAY' && this.arcadeSession) {
                const s = this.arcadeSession;
                const mj = s.microjuego;
                const motorNombre = UNIVERSAL_ENGINES[s.motor]?.nombre || 'Desafío Práctico';
                const arcTxt = `ARCADE #${String(mj.numero_catalogo).padStart(2, '0')} · ${mj.nombre.toUpperCase()}`;
                this.ctx.font = 'bold 12px Montserrat, sans-serif';
                this.ctx.fillStyle = '#38bdf8';
                this.ctx.textAlign = 'left';
                this.ctx.fillText(arcTxt, 20, 26);

                const w = this.ctx.measureText(arcTxt).width;
                this.ctx.fillStyle = '#facc15';
                this.ctx.font = 'bold 11px Inter, sans-serif';
                this.ctx.fillText(`  ·  Nivel ${s.nivel}/15  ·  ${motorNombre}  ·  Precisión ${s.precision}%`, 20 + w + 4, 26);
            } else {
                const cfg = NIVELES_CONFIG[this.nivelActual] || NIVELES_CONFIG.N1;
                const faseTxt = `ETAPA ${cfg.id}: ${cfg.nombre.toUpperCase()}`;
                this.ctx.font = 'bold 12px Montserrat, sans-serif';
                this.ctx.fillStyle = '#facc15';
                this.ctx.textAlign = 'left';
                this.ctx.fillText(faseTxt, 20, 26);

                const faseWidth = this.ctx.measureText(faseTxt).width;
                this.ctx.fillStyle = '#cbd5e1';
                this.ctx.font = '11px Inter, sans-serif';
                const etiquetaModo = this.modoInfinito
                    ? `Modo Infinito (Ronda ${this.rondaNumero})`
                    : `Ronda ${this.rondaNumero}/5 · ${this.temaRonda?.nombre || 'Misión'}`;
                this.ctx.fillText(` ·  ${cfg.titulo}  ·  ${etiquetaModo}`, 20 + faseWidth + 6, 26);
            }

            // Botón de Pantalla Completa integrado en HUD
            const fsBtnHover = this.isHover(V_WIDTH - 270, 8, 116, 28);
            const esFullNow = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
            this.ctx.fillStyle = fsBtnHover ? 'rgba(255,255,255,0.24)' : 'rgba(15, 23, 42, 0.52)';
            this.roundRect(V_WIDTH - 270, 8, 116, 28, 6, true);
            this.ctx.strokeStyle = '#facc15';
            this.ctx.stroke();
            this.ctx.font = 'bold 10px Inter, sans-serif';
            this.ctx.fillStyle = '#fde68a';
            this.ctx.textAlign = 'center';
            this.ctx.fillText(esFullNow ? '⛶ SALIR FULL' : '⛶ COMPLETA', V_WIDTH - 212, 26);

            // Control de audio
            const audioBtnHover = this.isHover(V_WIDTH - 145, 8, 125, 28);
            this.ctx.fillStyle = audioBtnHover ? 'rgba(255,255,255,0.22)' : 'rgba(15, 23, 42, 0.52)';
            this.roundRect(V_WIDTH - 145, 8, 125, 28, 6, true);
            this.ctx.strokeStyle = this.sfx.enabled ? '#10b981' : '#64748b';
            this.ctx.stroke();

            this.ctx.font = 'bold 10px Inter, sans-serif';
            this.ctx.fillStyle = this.sfx.enabled ? '#38bdf8' : '#e2e8f0';
            this.ctx.textAlign = 'center';
            this.ctx.fillText(this.sfx.enabled ? '🔊 SONIDO: SÍ' : '🔇 SONIDO: NO', V_WIDTH - 82, 26);
            this.ctx.restore();
        }

        renderTekWithAura(img, x, y, w, h, auraColor = 'rgba(16, 185, 129, 0.3)') {
            const floatY = Math.sin(this.gameTime * 2.4) * 4;
            this.ctx.save();
            // Sombra de contacto realista sobre el piso de la escena
            this.ctx.beginPath();
            this.ctx.ellipse(x + w / 2, y + h - 6, w * 0.40, 14, 0, 0, Math.PI * 2);
            this.ctx.fillStyle = 'rgba(2, 8, 18, 0.45)';
            this.ctx.fill();

            // Halo ambiental suave detrás del personaje
            const halo = this.ctx.createRadialGradient(x + w / 2, y + h * 0.45 + floatY, 12, x + w / 2, y + h * 0.45 + floatY, Math.max(w, h) * 0.62);
            halo.addColorStop(0, auraColor);
            halo.addColorStop(1, 'rgba(16, 185, 129, 0)');
            this.ctx.fillStyle = halo;
            this.ctx.fillRect(x - 24, y - 24 + floatY, w + 48, h + 48);

            if (img && img.complete && img.naturalWidth > 0) {
                try {
                    const ratio = Math.min(w / img.naturalWidth, h / img.naturalHeight);
                    const rw = img.naturalWidth * ratio;
                    const rh = img.naturalHeight * ratio;
                    const rx = x + (w - rw) / 2;
                    const ry = y + (h - rh) / 2 + floatY;
                    this.ctx.save();
                    this.ctx.drawImage(img, rx, ry, rw, rh);
                    this.ctx.restore();
                } catch (e) {
                    this.drawTekPlaceholder(x, y + floatY, w, h);
                }
            } else {
                this.drawTekPlaceholder(x, y + floatY, w, h);
            }

            const nivelVis = this.getNivelVisualActivo();
            const esc = ESCENARIOS_VISUALES[nivelVis] || ESCENARIOS_VISUALES.N1;
            this.drawTekiVestuarioOverlay(x, y + floatY, w, h, esc.vestuario, this.tekiAnimo);
            this.ctx.restore();
        }

        drawTekPlaceholder(x, y, w, h) {
            const cx = x + w / 2, cy = y + h / 2, rad = Math.min(w, h) * 0.35;
            this.ctx.beginPath();
            this.ctx.arc(cx, cy, rad, 0, Math.PI * 2);
            this.ctx.fillStyle = 'rgba(15, 118, 110, 0.35)';
            this.ctx.fill();
            this.ctx.lineWidth = 3;
            this.ctx.strokeStyle = '#10b981';
            this.ctx.stroke();
            this.ctx.fillStyle = '#ffffff';
            this.ctx.font = '900 18px Montserrat, sans-serif';
            this.ctx.textAlign = 'center';
            this.ctx.fillText('TEKÍ', cx, cy + 6);
        }

        // =====================================================================
        // 7. PANTALLAS DE HISTORIA Y 10 MICROJUEGOS (CIEGOS E IMPARCIALES)
        // =====================================================================
        renderTitleScreen() {
            this.ctx.save();
            const nivelNum = this.getTekiNivelNumero(this.nivelActual);
            const tekiSprite = this.getTekiSpritePorNivel(this.nivelActual);

            // Botón de Pantalla Completa accesible desde portada
            const fsBtnHover = this.isHover(V_WIDTH - 270, 8, 116, 28);
            const esFullNow = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
            this.ctx.fillStyle = fsBtnHover ? 'rgba(255,255,255,0.24)' : 'rgba(15, 23, 42, 0.52)';
            this.roundRect(V_WIDTH - 270, 8, 116, 28, 6, true);
            this.ctx.strokeStyle = '#facc15';
            this.ctx.stroke();
            this.ctx.font = 'bold 10px Inter, sans-serif';
            this.ctx.fillStyle = '#fde68a';
            this.ctx.textAlign = 'center';
            this.ctx.fillText(esFullNow ? '⛶ SALIR FULL' : '⛶ COMPLETA', V_WIDTH - 212, 26);

            // Control de audio accesible desde portada
            const audioBtnHover = this.isHover(V_WIDTH - 145, 8, 125, 28);
            this.ctx.fillStyle = audioBtnHover ? 'rgba(255,255,255,0.22)' : 'rgba(15, 23, 42, 0.52)';
            this.roundRect(V_WIDTH - 145, 8, 125, 28, 6, true);
            this.ctx.strokeStyle = this.sfx.enabled ? '#10b981' : '#64748b';
            this.ctx.stroke();
            this.ctx.font = 'bold 10px Inter, sans-serif';
            this.ctx.fillStyle = this.sfx.enabled ? '#38bdf8' : '#e2e8f0';
            this.ctx.textAlign = 'center';
            this.ctx.fillText(this.sfx.enabled ? '🔊 SONIDO: SÍ' : '🔇 SONIDO: NO', V_WIDTH - 82, 26);

            this.renderTekWithAura(tekiSprite, V_WIDTH / 2 - 95, 52, 190, 235, 'rgba(16, 185, 129, 0.35)');
            if (nivelNum > 1) {
                this.ctx.font = 'bold 11px Montserrat, sans-serif';
                this.ctx.fillStyle = '#facc15';
                this.ctx.fillText(`EVOLUCIÓN NIVEL ${nivelNum} · ${'★'.repeat(nivelNum)}`, V_WIDTH / 2, 298);
            }

            this.ctx.font = '900 34px Montserrat, sans-serif';
            this.ctx.shadowColor = 'rgba(0, 0, 0, 0.55)';
            this.ctx.shadowBlur = 10;
            this.ctx.fillStyle = '#ffffff';
            this.ctx.fillText('MISIÓN INSTINTO', V_WIDTH / 2, 326);

            this.ctx.font = 'bold 13px Inter, sans-serif';
            this.ctx.fillStyle = '#facc15';
            this.ctx.fillText('AGENTE SECRETO TEKÍ · ITNN RETO IGUANA 2027', V_WIDTH / 2, 352);

            // Franja translúcida para legibilidad de subtítulo sobre fondo iluminado
            this.ctx.shadowBlur = 0;
            this.ctx.fillStyle = 'rgba(13, 27, 51, 0.42)';
            this.roundRect(V_WIDTH / 2 - 365, 366, 730, 34, 10, true);
            this.ctx.strokeStyle = 'rgba(255, 255, 255, 0.28)';
            this.ctx.lineWidth = 1;
            this.ctx.stroke();
            this.ctx.font = '600 12.5px Inter, sans-serif';
            this.ctx.fillStyle = '#ffffff';
            const subtituloPortada = window.MISION_CONSENTIMIENTO_OTORGADO
                ? 'Acompaña al Agente Tekí en 5 etapas interactivas. Tu avance y ranking quedan guardados automáticamente.'
                : 'Antes de iniciar, confirma tu Consentimiento Informado para guardar tu avance oficial y ranking.';
            this.ctx.fillText(subtituloPortada, V_WIDTH / 2, 387);

            const btnHover = this.isHover(V_WIDTH / 2 - 155, 418, 310, 50);
            const completadasN = Array.isArray(window.MISION_NIVELES_COMPLETADOS) ? window.MISION_NIVELES_COMPLETADOS.length : 0;
            const textoBtnInicio = !window.MISION_CONSENTIMIENTO_OTORGADO
                ? 'ACEPTAR CONSENTIMIENTO Y JUGAR'
                : (completadasN > 0 && completadasN < 5 ? `CONTINUAR MISIÓN (ETAPA ${this.nivelActual})` : '¡ENTRAR A LA MISIÓN!');
            this.drawButton(V_WIDTH / 2 - 155, 418, 310, 50, textoBtnInicio, btnHover, window.MISION_CONSENTIMIENTO_OTORGADO ? '#10b981' : '#facc15', '#030914');
            this.ctx.restore();
        }

        renderN1Onboarding() {
            this.ctx.save();
            const b = this.drawComicBubble(274, 98, 626, 354, 'TEKÍ DICE · NIVEL 1: LA CRÍA');
            this.ctx.fillStyle = '#f8fafc';
            this.ctx.font = '14px Inter, sans-serif';
            this.ctx.textAlign = 'left';
            const parrafos = [
                '¡Qué onda! Soy Tekí. Qué chido que ya estés dentro de la misión.',
                'Antes de clavarte con guías o libros, vamos a resolver retos reales juntos. En este recorrido no hay exámenes que reprueben ni respuestas trampa.',
                'Cada decisión dice más de tu instinto que cien preguntas de memoria. Al superar el primer reto podrás descargar tu Pase Oficial en el panel.'
            ];
            let y = b.y + 56;
            parrafos.forEach(p => {
                y = this.wrapText(p, b.x + 26, y, b.w - 52, 21) + 12;
            });
            const btnY = b.y + b.h - 64;
            this.drawButton(b.x + 26, btnY, 235, 44, '¡ÓRALE, VAMOS!', this.isHover(b.x + 26, btnY, 235, 44), '#facc15', '#0f172a');
            this.ctx.restore();
        }

        renderN1Premisa() {
            this.ctx.save();
            const temaLabel = this.modoInfinito
                ? `MODO INFINITO (RONDA ${this.rondaNumero})`
                : (this.temaRonda?.nombre?.toUpperCase() || this.escenarioInicial.titulo);
            const b = this.drawComicBubble(274, 98, 626, 354, `TEKÍ · ${temaLabel}`);
            this.ctx.fillStyle = '#f8fafc';
            this.ctx.font = '14px Inter, sans-serif';
            this.ctx.textAlign = 'left';
            let y = b.y + 56;
            if (this.temaRonda?.briefing) {
                this.ctx.font = 'bold 12px Inter, sans-serif';
                this.ctx.fillStyle = '#facc15';
                y = this.wrapText(this.temaRonda.briefing, b.x + 26, y, b.w - 52, 18) + 8;
                this.ctx.font = '14px Inter, sans-serif';
                this.ctx.fillStyle = '#f8fafc';
            }
            this.escenarioInicial.relato.forEach(p => {
                y = this.wrapText(p, b.x + 26, y, b.w - 52, 21) + 12;
            });
            const btnY = b.y + b.h - 64;
            this.drawButton(b.x + 26, btnY, 250, 44, 'VER MIS OPCIONES ➔', this.isHover(b.x + 26, btnY, 250, 44), '#10b981', '#030914');
            this.ctx.restore();
        }

        drawTitleBanner(titulo, subtitulo = '', y = 78) {
            this.ctx.save();
            this.ctx.font = 'bold 17px Montserrat, sans-serif';
            const w1 = this.ctx.measureText(titulo).width;
            this.ctx.font = '12px Inter, sans-serif';
            const w2 = subtitulo ? this.ctx.measureText(subtitulo).width : 0;
            const w = Math.min(V_WIDTH - 80, Math.max(w1, w2) + 52);
            const h = subtitulo ? 52 : 36;
            const x = (V_WIDTH - w) / 2;
            const topY = y - 22;

            this.ctx.fillStyle = 'rgba(10, 22, 40, 0.78)';
            this.roundRect(x, topY, w, h, 14, true);
            this.ctx.strokeStyle = 'rgba(255, 255, 255, 0.28)';
            this.ctx.lineWidth = 1.2;
            this.ctx.stroke();

            this.ctx.textAlign = 'center';
            this.ctx.shadowColor = 'rgba(0, 0, 0, 0.95)';
            this.ctx.shadowBlur = 6;
            this.ctx.fillStyle = '#fde047';
            this.ctx.font = 'bold 16.5px Montserrat, sans-serif';
            this.ctx.fillText(titulo, V_WIDTH / 2, y);

            if (subtitulo) {
                this.ctx.font = '12px Inter, sans-serif';
                this.ctx.fillStyle = '#f8fafc';
                this.ctx.fillText(subtitulo, V_WIDTH / 2, y + 20);
            }
            this.ctx.restore();
        }

        // --- N1 DECISIÓN 1: COMPLETAMENTE CIEGA (CERO PISTAS) ---
        renderN1Nodo1() {
            this.ctx.save();
            this.drawTitleBanner(this.escenarioInicial.pregunta, 'Elige la acción que tomarías primero en esta situación.');
            this.n1Cards.forEach(c => this.drawBlindCardOption(c, this.isHover(c.x, c.y, c.w, c.h)));
            this.ctx.restore();
        }

        // --- N1 MICROJUEGO 1: MEMORIA DE SECUENCIA ---
        renderN1Micro1() {
            if (this.n1m1VariantChallenge) {
                this.renderMotorInstancia(this.n1m1VariantChallenge, 'RETO 1A');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#0369a1';
            this.ctx.fillText('RETO 1A: MEMORIA DE SECUENCIA DE LUCES', V_WIDTH / 2 - 45, 76);

            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#334155';
            this.ctx.fillText(this.microFeedback || 'Observa qué botones se iluminan y luego tócalos exactamente en ese mismo orden.', V_WIDTH / 2 - 45, 100);

            const nodes = [
                { id: 0, label: 'NORTE', x: 185, y: 265, r: 54, color: '#0284c7' },
                { id: 1, label: 'ESTE',  x: 380, y: 265, r: 54, color: '#059669' },
                { id: 2, label: 'SUR',   x: 575, y: 265, r: 54, color: '#d97706' },
                { id: 3, label: 'OESTE', x: 770, y: 265, r: 54, color: '#7c3aed' }
            ];

            nodes.forEach(n => {
                const isLit = this.n1m1Showing
                    ? (this.n1m1FlashNode === n.id)
                    : this.n1m1Input.includes(n.id);
                const hover = !this.n1m1Showing && Math.hypot(this.mousePos.x - n.x, this.mousePos.y - n.y) <= n.r;
                this.ctx.beginPath();
                this.ctx.arc(n.x, n.y, n.r, 0, Math.PI * 2);
                this.ctx.fillStyle = isLit ? n.color : (hover ? '#e2e8f0' : '#f8fafc');
                this.ctx.fill();
                this.ctx.lineWidth = isLit ? 5 : 2.5;
                this.ctx.strokeStyle = n.color;
                this.ctx.stroke();

                this.ctx.font = 'bold 13px Montserrat, sans-serif';
                this.ctx.fillStyle = isLit ? '#ffffff' : '#0f172a';
                this.ctx.fillText(n.label, n.x, n.y + 5);
            });

            this.ctx.font = 'bold 14px Inter, sans-serif';
            this.ctx.fillStyle = '#0f766e';
            this.ctx.fillText(
                this.n1m1Showing
                    ? `Memoriza el paso (${Math.max(0, this.n1m1Step + 1)} / ${this.n1m1Pattern.length})...`
                    : `Tu turno: ${this.n1m1Input.length} de ${this.n1m1Pattern.length} pasos`,
                V_WIDTH / 2, 395
            );
            this.ctx.restore();
        }

        // --- N1 DECISIÓN 2: CAMBIO DE CONTEXTO SIN PISTAS ---
        renderN1Nodo2() {
            this.ctx.save();
            const feedTek = this.escenarioInicial.giro[this.n1Decision1] || 'Surgió un giro inesperado en el panorama.';
            const b = this.drawComicBubble(272, 97, 628, 92, 'TEKÍ ALERTA · NUEVO IMPREVISTO');
            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#f8fafc';
            this.ctx.textAlign = 'left';
            this.wrapText(`${feedTek} ¿Cuál es tu siguiente jugada?`, b.x + 24, b.y + 49, b.w - 48, 19);

            this.n1GiroCards.forEach(c => this.drawBlindCardOption(c, this.isHover(c.x, c.y, c.w, c.h)));
            this.ctx.restore();
        }

        // --- N1 MICROJUEGO 2: BALANCE DE CARGA ---
        renderN1Micro2() {
            if (this.n1m2VariantChallenge) {
                this.renderMotorInstancia(this.n1m2VariantChallenge, 'RETO 1B');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#b45309';
            this.ctx.fillText(`RETO 1B: SUMA EXACTAMENTE ${this.n1m2Target} PUNTOS DE CARGA`, V_WIDTH / 2 - 45, 76);

            const sumaActual = this.n1m2Switches.reduce((s, on, idx) => s + (on ? this.n1m2Values[idx] : 0), 0);
            this.ctx.font = 'bold 13px Inter, sans-serif';
            this.ctx.fillStyle = sumaActual === this.n1m2Target ? '#047857' : '#334155';
            this.ctx.fillText(
                `Enciende los interruptores necesarios · Suma actual: ${sumaActual} / Meta: ${this.n1m2Target} · Tiempo: ${Math.ceil(this.n1m2TimeLeft)}s`,
                V_WIDTH / 2 - 45, 100
            );

            for (let i = 0; i < 6; i++) {
                const x = 105 + i * 130, y = 205, w = 104, h = 138;
                const isOn = this.n1m2Switches[i];
                const hover = this.isHover(x, y, w, h);

                this.ctx.fillStyle = isOn ? '#ecfdf5' : (hover ? '#f1f5f9' : '#f8fafc');
                this.roundRect(x, y, w, h, 12, true);
                this.ctx.strokeStyle = isOn ? '#059669' : (hover ? '#0284c7' : '#cbd5e1');
                this.ctx.lineWidth = hover || isOn ? 2.5 : 1.5;
                this.ctx.stroke();

                this.drawTekiCardEmblem(x + w - 16, y + 16, 18, isOn ? 'celebracion' : this.tekiAnimo, '#0f766e');

                this.ctx.font = 'bold 24px Montserrat, sans-serif';
                this.ctx.fillStyle = isOn ? '#047857' : '#0f172a';
                this.ctx.fillText(`+${this.n1m2Values[i]}`, x + w / 2, y + 66);

                this.ctx.font = 'bold 11px Inter, sans-serif';
                this.ctx.fillStyle = isOn ? '#065f46' : '#64748b';
                this.ctx.fillText(isOn ? 'ACTIVO ✓' : 'APAGADO', x + w / 2, y + 108);
            }

            if (this.microFeedback) {
                this.ctx.font = 'bold 12.5px Inter, sans-serif';
                this.ctx.fillStyle = '#b91c1c';
                this.ctx.fillText(this.microFeedback, V_WIDTH / 2, 386);
            }
            const listo = sumaActual === this.n1m2Target;
            this.drawButton(V_WIDTH / 2 - 140, 425, 280, 46, listo ? 'CONFIRMAR Y ACREDITAR PASE' : 'APLICAR CARGA', this.isHover(V_WIDTH / 2 - 140, 425, 280, 46), listo ? '#10b981' : '#f59e0b', '#030914');
            this.ctx.restore();
        }

        // --- N1 RESULTADO Y PASE DENTRO DEL PANEL ---
        renderN1Nodo3() {
            this.ctx.save();
            const b = this.drawComicBubble(272, 97, 628, 146, 'TEKÍ CELEBRA · ¡PRIMER INSTINTO SUPERADO!');
            this.ctx.font = '13.5px Inter, sans-serif';
            this.ctx.fillStyle = '#f8fafc';
            this.ctx.textAlign = 'left';
            let ty = b.y + 52;
            ty = this.wrapText('¡Eso estuvo increíble! Resolviste la primera bronca sin perder la cabeza. Ya evolucionaste más allá de La Cría.', b.x + 24, ty, b.w - 48, 20) + 8;
            const provTxt = PROVOCACIONES_TEKI[(this.rondaNumero - 1) % PROVOCACIONES_TEKI.length];
            this.wrapText(provTxt, b.x + 24, ty, b.w - 48, 19);

            this.ctx.fillStyle = 'rgba(15, 118, 110, 0.25)';
            this.roundRect(272, 256, 628, 94, 12, true);
            this.ctx.strokeStyle = '#facc15';
            this.ctx.lineWidth = 1.5;
            this.ctx.stroke();

            this.ctx.font = 'bold 14px Montserrat, sans-serif';
            this.ctx.fillStyle = '#facc15';
            this.ctx.fillText('PASE OFICIAL DE PARTICIPANTE - FASE 1 DESBLOQUEADA', 296, 290);
            this.ctx.font = '12px monospace';
            this.ctx.fillStyle = '#e2e8f0';
            this.ctx.fillText(`FOLIO: RI2027-PASE-${this.curp.substring(0, 8)} · LISTO EN TU PANEL`, 296, 320);

            this.drawButton(272, 372, 298, 46, 'VER MI PASE EN EL PANEL', this.isHover(272, 372, 298, 46), '#38bdf8', '#030914');
            this.drawButton(586, 372, 314, 46, 'EVOLUCIONAR A EL ESCAMOSO ➔', this.isHover(586, 372, 314, 46), '#10b981', '#030914');
            this.ctx.restore();
        }

        // --- NIVEL 2: DECISIÓN + 2 MICROJUEGOS (EL TALLER · EL ESCAMOSO) ---
        renderN2Nodo() {
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 17px Montserrat, sans-serif';
            this.ctx.fillStyle = '#34d399';
            this.ctx.fillText('EL ESCAMOSO · EL TALLER: EL GENERADOR EMPEZÓ A VIBRAR', V_WIDTH / 2, 78);
            this.ctx.font = '12.5px Inter, sans-serif';
            this.ctx.fillStyle = '#cbd5e1';
            this.ctx.fillText('Tekí: "Ahora sí sube el pulso. Antes de calibrar las líneas, ¿qué aseguras primero?"', V_WIDTH / 2, 100);

            const cards = [
                { id: 'A', title: 'Revisar presión y válvulas', desc: 'Asegurar el flujo mecánico de las fuentes de energía.', area: 'IND', icon: '🔧', color: '#10b981', x: 60, y: 125, w: 400, h: 155 },
                { id: 'B', title: 'Proteger los cultivos cercanos', desc: 'Cuidar que la temperatura no afecte el invernadero.', area: 'AGRO', icon: '🌱', color: '#22c55e', x: 500, y: 125, w: 400, h: 155 },
                { id: 'C', title: 'Revisar costos de suministro', desc: 'Calcular consumo diario y combustible disponible.', area: 'NEG', icon: '📊', color: '#f59e0b', x: 60, y: 305, w: 400, h: 155 },
                { id: 'D', title: 'Ajustar la interfaz visual', desc: 'Ordenar alertas e indicadores para quien opere la sala.', area: 'DIS', icon: '🖥️', color: '#38bdf8', x: 500, y: 305, w: 400, h: 155 }
            ];
            cards.forEach(c => this.drawBlindCardOption(c, this.isHover(c.x, c.y, c.w, c.h)));
            this.ctx.restore();
        }

        renderN2Micro1() {
            if (this.n2m1VariantChallenge) {
                this.renderMotorInstancia(this.n2m1VariantChallenge, 'RETO 2A');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#15803d';
            this.ctx.fillText('RETO 2A: CALIBRA CADA CANAL AL NIVEL EXACTO (±5%)', V_WIDTH / 2 - 45, 76);

            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#334155';
            this.ctx.fillText(`Pulsa -5 y +5 hasta alinear las barras con la línea roja meta · Tiempo: ${Math.ceil(this.n2m1TimeLeft)}s`, V_WIDTH / 2 - 45, 99);

            const labels = ['Panel Solar', 'Turbina Eólica', 'Batería de Respaldo'];
            const sliderY = [165, 250, 335];
            sliderY.forEach((sy, idx) => {
                this.ctx.textAlign = 'left';
                this.ctx.fillStyle = '#0f172a';
                this.ctx.font = 'bold 13.5px Inter, sans-serif';
                this.ctx.fillText(labels[idx], 130, sy - 14);

                this.ctx.fillStyle = this.isHover(130, sy, 42, 30) ? '#cbd5e1' : '#e2e8f0';
                this.roundRect(130, sy, 42, 30, 6, true);
                this.ctx.strokeStyle = '#94a3b8';
                this.ctx.lineWidth = 1;
                this.ctx.stroke();
                this.ctx.fillStyle = '#0f172a';
                this.ctx.font = 'bold 14px Inter, sans-serif';
                this.ctx.textAlign = 'center';
                this.ctx.fillText('-5', 151, sy + 20);

                this.ctx.fillStyle = '#e2e8f0';
                this.roundRect(184, sy + 7, 420, 16, 8, true);

                const val = this.n2Sliders[idx], target = this.n2Targets[idx];
                const close = Math.abs(val - target) <= 5;
                this.ctx.fillStyle = close ? '#059669' : '#d97706';
                this.roundRect(184, sy + 7, (val / 100) * 420, 16, 8, true);

                this.ctx.fillStyle = '#dc2626';
                this.ctx.fillRect(184 + (target / 100) * 420 - 2, sy + 2, 4, 26);

                this.ctx.fillStyle = this.isHover(616, sy, 42, 30) ? '#cbd5e1' : '#e2e8f0';
                this.roundRect(616, sy, 42, 30, 6, true);
                this.ctx.strokeStyle = '#94a3b8';
                this.ctx.lineWidth = 1;
                this.ctx.stroke();
                this.ctx.fillStyle = '#0f172a';
                this.ctx.fillText('+5', 637, sy + 20);

                this.ctx.textAlign = 'right';
                this.ctx.fillStyle = close ? '#047857' : '#334155';
                this.ctx.font = 'bold 13px monospace';
                this.ctx.fillText(`${val}% (Meta: ${target}%)`, 845, sy + 20);
            });

            const ok = this.n2Sliders.every((v, i) => Math.abs(v - this.n2Targets[i]) <= 5);
            if (this.microFeedback) {
                this.ctx.textAlign = 'center';
                this.ctx.font = 'bold 12.5px Inter, sans-serif';
                this.ctx.fillStyle = ok ? '#047857' : '#b91c1c';
                this.ctx.fillText(this.microFeedback, V_WIDTH / 2, 402);
            }
            this.drawButton(V_WIDTH / 2 - 140, 430, 280, 46, ok ? '¡CALIBRADO! IR AL RETO 2B' : 'VERIFICAR CALIBRACIÓN', this.isHover(V_WIDTH / 2 - 140, 430, 280, 46), ok ? '#10b981' : '#f59e0b', '#030914');
            this.ctx.restore();
        }

        // Helpers para N2 Micro 2 (Circuito rotatorio)
        getTilePorts(tile) {
            const base = {
                EW: [false, true, false, true],
                NE: [true, true, false, false],
                ES: [false, true, true, false],
                SW: [false, false, true, true],
                NW: [true, false, false, true]
            }[tile.type] || [false, true, false, true];
            const r = tile.rot % 4;
            const out = [false, false, false, false];
            for (let i = 0; i < 4; i++) out[(i + r) % 4] = base[i];
            return out; // [N, E, S, W]
        }

        getN2CircuitStatus() {
            const visited = Array.from({ length: 3 }, () => [false, false, false]);
            const pStart = this.getTilePorts(this.n2m2Grid[1][0]);
            if (!pStart[3]) return { solved: false, visited };
            const q = [[1, 0]];
            visited[1][0] = true;
            let solved = false;
            const dirs = [[-1, 0, 0, 2], [0, 1, 1, 3], [1, 0, 2, 0], [0, -1, 3, 1]];
            while (q.length) {
                const [r, c] = q.shift();
                const ports = this.getTilePorts(this.n2m2Grid[r][c]);
                if (r === 1 && c === 2 && ports[1]) solved = true;
                for (const [dr, dc, myDir, oppDir] of dirs) {
                    const nr = r + dr, nc = c + dc;
                    if (nr >= 0 && nr < 3 && nc >= 0 && nc < 3 && !visited[nr][nc] && ports[myDir]) {
                        const nPorts = this.getTilePorts(this.n2m2Grid[nr][nc]);
                        if (nPorts[oppDir]) { visited[nr][nc] = true; q.push([nr, nc]); }
                    }
                }
            }
            return { solved, visited };
        }

        isN2CircuitSolved() {
            return this.getN2CircuitStatus().solved;
        }

        renderN2Micro2() {
            if (this.n2m2VariantChallenge) {
                this.renderMotorInstancia(this.n2m2VariantChallenge, 'RETO 2B');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#0369a1';
            this.ctx.fillText('RETO 2B: CONECTA EL CIRCUITO (ENTRADA IZQ. ➔ SALIDA DER.)', V_WIDTH / 2 - 45, 76);

            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#334155';
            this.ctx.fillText(`Toca cada cuadro para girarlo 90° hasta llevar energía a la salida · Tiempo: ${Math.ceil(this.n2m2TimeLeft)}s`, V_WIDTH / 2 - 45, 99);

            const cellSize = 96, gap = 10, startX = V_WIDTH / 2 - (3 * cellSize + 2 * gap) / 2, startY = 130;
            const { solved, visited } = this.getN2CircuitStatus();

            this.ctx.fillStyle = '#b45309';
            this.ctx.font = 'bold 12px Inter, sans-serif';
            this.ctx.fillText('⚡ ENTRADA ➔', startX - 54, startY + cellSize + gap + cellSize / 2 + 4);
            this.ctx.fillStyle = solved ? '#047857' : '#475569';
            this.ctx.fillText('➔ SALIDA 💡', startX + 3 * cellSize + 2 * gap + 54, startY + cellSize + gap + cellSize / 2 + 4);

            for (let r = 0; r < 3; r++) {
                for (let c = 0; c < 3; c++) {
                    const x = startX + c * (cellSize + gap), y = startY + r * (cellSize + gap);
                    const hover = this.isHover(x, y, cellSize, cellSize);
                    const energized = visited[r][c];
                    this.ctx.fillStyle = solved ? '#ecfdf5' : (energized ? '#e0f2fe' : (hover ? '#f1f5f9' : '#f8fafc'));
                    this.roundRect(x, y, cellSize, cellSize, 12, true);
                    this.ctx.strokeStyle = solved ? '#059669' : (energized ? '#0284c7' : (hover ? '#b45309' : '#cbd5e1'));
                    this.ctx.lineWidth = hover || energized ? 2.5 : 1.5;
                    this.ctx.stroke();

                    const ports = this.getTilePorts(this.n2m2Grid[r][c]);
                    const cx = x + cellSize / 2, cy = y + cellSize / 2;
                    this.ctx.strokeStyle = solved ? '#059669' : (energized ? '#0284c7' : '#64748b');
                    this.ctx.lineWidth = 10;
                    this.ctx.lineCap = 'round';
                    this.ctx.beginPath();
                    if (ports[0]) { this.ctx.moveTo(cx, cy); this.ctx.lineTo(cx, y + 6); }
                    if (ports[1]) { this.ctx.moveTo(cx, cy); this.ctx.lineTo(x + cellSize - 6, cy); }
                    if (ports[2]) { this.ctx.moveTo(cx, cy); this.ctx.lineTo(cx, y + cellSize - 6); }
                    if (ports[3]) { this.ctx.moveTo(cx, cy); this.ctx.lineTo(x + 6, cy); }
                    this.ctx.stroke();
                    this.ctx.beginPath();
                    this.ctx.arc(cx, cy, 8, 0, Math.PI * 2);
                    this.ctx.fillStyle = energized ? '#f59e0b' : '#94a3b8';
                    this.ctx.fill();
                }
            }

            if (solved) {
                this.drawButton(V_WIDTH / 2 - 140, 458, 280, 44, '¡CIRCUITO CONECTADO! IR A ETAPA 3', this.isHover(V_WIDTH / 2 - 140, 458, 280, 44), '#10b981', '#030914');
            }
            this.ctx.restore();
        }

        // --- NIVEL 3: DECISIÓN + 2 MICROJUEGOS (EL EQUIPO · LA CRESTA DE FUEGO) ---
        renderN3Nodo() {
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 17px Montserrat, sans-serif';
            this.ctx.fillStyle = '#38bdf8';
            this.ctx.fillText('LA CRESTA DE FUEGO · EL EQUIPO BAJO PRESIÓN', V_WIDTH / 2, 78);
            this.ctx.font = '12.5px Inter, sans-serif';
            this.ctx.fillStyle = '#cbd5e1';
            this.ctx.fillText('Tekí: "Las señales se cruzan y cada quien jala por su lado. ¿Cómo tomas la batuta?"', V_WIDTH / 2, 100);

            const cards = [
                { id: 'A', title: 'Filtrar señales defectuosas', desc: 'Monitorear alertas y aislar tráfico con fallas.', area: 'TECH', icon: '🛡️', color: '#38bdf8', x: 60, y: 125, w: 400, h: 155 },
                { id: 'B', title: 'Redactar mensaje claro de apoyo', desc: 'Mantener informados a todos con calma y precisión.', area: 'COM', icon: '✉️', color: '#ec4899', x: 500, y: 125, w: 400, h: 155 },
                { id: 'C', title: 'Cuidar el bienestar del grupo', desc: 'Detectar cansancio o estrés para rotar tareas.', area: 'MED', icon: '💚', color: '#10b981', x: 60, y: 305, w: 400, h: 155 },
                { id: 'D', title: 'Establecer metas por minuto', desc: 'Dividir prioridades y medir avances por bloque.', area: 'LOG', icon: '⏱️', color: '#f59e0b', x: 500, y: 305, w: 400, h: 155 }
            ];
            cards.forEach(c => this.drawBlindCardOption(c, this.isHover(c.x, c.y, c.w, c.h)));
            this.ctx.restore();
        }

        renderN3Micro1() {
            if (this.n3m1VariantChallenge) {
                this.renderMotorInstancia(this.n3m1VariantChallenge, 'RETO 3A');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#0369a1';
            this.ctx.fillText(`RETO 3A: ATRAPA SOLO LAS ALERTAS ROJAS (${this.n3m1Score} / ${this.n3m1Goal})`, V_WIDTH / 2 - 45, 76);

            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#334155';
            this.ctx.fillText(`Haz clic en las tarjetas ROJAS antes de que salgan. Evita las AZULES (${Math.ceil(this.n3m1TimeLeft)}s).`, V_WIDTH / 2 - 45, 99);

            this.n3m1Packets.forEach(p => {
                this.ctx.fillStyle = p.glitch ? '#dc2626' : '#0284c7';
                this.roundRect(p.x - 48, p.y - 19, 96, 38, 9, true);
                this.ctx.strokeStyle = p.glitch ? '#991b1b' : '#0369a1';
                this.ctx.lineWidth = 2;
                this.ctx.stroke();
                this.ctx.font = 'bold 11.5px Inter, sans-serif';
                this.ctx.fillStyle = '#ffffff';
                this.ctx.fillText(p.label, p.x, p.y + 4);
            });

            if (this.microFeedback) {
                this.ctx.fillStyle = '#b91c1c';
                this.ctx.font = 'bold 12.5px Inter, sans-serif';
                this.ctx.fillText(this.microFeedback, V_WIDTH / 2, V_HEIGHT - 30);
            }

            if (this.n3m1Score >= this.n3m1Goal) {
                this.drawButton(V_WIDTH / 2 - 140, 235, 280, 50, '¡SEÑALES FILTRADAS! IR AL RETO 3B', this.isHover(V_WIDTH / 2 - 140, 235, 280, 50), '#10b981', '#030914');
            }
            this.ctx.restore();
        }

        renderN3Micro2() {
            if (this.n3m2VariantChallenge) {
                this.renderMotorInstancia(this.n3m2VariantChallenge, 'RETO 3B');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#15803d';
            this.ctx.fillText('RETO 3B: SINCRONIZA LOS 4 CANALES EN LA ZONA VERDE', V_WIDTH / 2 - 45, 76);

            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#334155';
            this.ctx.fillText(`Pulsa "FIJAR" justo cuando la barra móvil pase por la franja verde · Tiempo: ${Math.ceil(this.n3m2TimeLeft || 0)}s`, V_WIDTH / 2 - 45, 99);

            const names = ['Canal Norte', 'Canal Centro', 'Canal Valle', 'Canal Costa'];
            this.n3m2Channels.forEach((ch, idx) => {
                const y = 155 + idx * 72;
                this.ctx.textAlign = 'left';
                this.ctx.font = 'bold 13px Inter, sans-serif';
                this.ctx.fillStyle = '#0f172a';
                this.ctx.fillText(names[idx], 110, y + 18);

                const bx = 240, bw = 460;
                this.ctx.fillStyle = '#e2e8f0';
                this.roundRect(bx, y + 4, bw, 20, 10, true);

                const zx = bx + this.n3m2ZoneMin * bw;
                const zw = (this.n3m2ZoneMax - this.n3m2ZoneMin) * bw;
                this.ctx.fillStyle = '#86efac';
                this.ctx.fillRect(zx, y, zw, 28);

                const mx = bx + ch.pos * bw;
                this.ctx.fillStyle = ch.locked ? '#047857' : '#0f172a';
                this.ctx.fillRect(mx - 5, y - 4, 10, 36);

                this.drawButton(735, y - 2, 115, 32, ch.locked ? 'FIJADO ✓' : 'FIJAR', !ch.locked && this.isHover(735, y - 2, 115, 32), ch.locked ? '#10b981' : '#0284c7', '#ffffff');
            });

            if (this.microFeedback) {
                this.ctx.fillStyle = '#b91c1c';
                this.ctx.font = 'bold 12.5px Inter, sans-serif';
                this.ctx.fillText(this.microFeedback, V_WIDTH / 2, 465);
            }
            this.ctx.restore();
        }

        // --- NIVEL 4: DECISIÓN + 2 MICROJUEGOS (LA CREACIÓN · EL DRAGÓN DE LA SELVA) ---
        renderN4Nodo() {
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 17px Montserrat, sans-serif';
            this.ctx.fillStyle = '#f59e0b';
            this.ctx.fillText('EL DRAGÓN DE LA SELVA · LA CREACIÓN REGIONAL', V_WIDTH / 2, 78);
            this.ctx.font = '12.5px Inter, sans-serif';
            this.ctx.fillStyle = '#cbd5e1';
            this.ctx.fillText('Tekí: "Toca armar una solución real en el campus del futuro. ¿Qué impacto pones al frente?"', V_WIDTH / 2, 100);

            const cards = [
                { id: 'A', title: 'Cuidado ambiental y campo sano', desc: 'Proteger ríos, flora, suelos y bienestar animal.', area: 'TIERRA', icon: '🌎', color: '#10b981', x: 60, y: 125, w: 400, h: 155 },
                { id: 'B', title: 'Soluciones tecnológicas prácticas', desc: 'Automatización, software y medición inteligente.', area: 'TECH', icon: '💻', color: '#38bdf8', x: 500, y: 125, w: 400, h: 155 },
                { id: 'C', title: 'Salud, aprendizaje y cultura', desc: 'Centros comunitarios, artes y prevención social.', area: 'EDU', icon: '🎨', color: '#ec4899', x: 60, y: 305, w: 400, h: 155 },
                { id: 'D', title: 'Producción y economía solidaria', desc: 'Comercio justo, logística y administración local.', area: 'NEG', icon: '🏗️', color: '#f59e0b', x: 500, y: 305, w: 400, h: 155 }
            ];
            cards.forEach(c => this.drawBlindCardOption(c, this.isHover(c.x, c.y, c.w, c.h)));
            this.ctx.restore();
        }

        getN4Spent() {
            return this.n4Selected.reduce((s, id) => {
                const m = this.n4Modules.find(x => x.id === id);
                return s + (m ? m.cost : 0);
            }, 0);
        }

        renderN4Micro1() {
            if (this.n4m1VariantChallenge) {
                this.renderMotorInstancia(this.n4m1VariantChallenge, 'RETO 4A');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            const spent = this.getN4Spent();
            const overBudget = spent > this.n4BudgetMax;

            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#b45309';
            this.ctx.fillText(`RETO 4A: ARMA TU RED DE 4 INICIATIVAS (${this.n4Selected.length}/4)`, V_WIDTH / 2 - 45, 72);

            this.ctx.font = 'bold 12.5px Inter, sans-serif';
            this.ctx.fillStyle = overBudget ? '#dc2626' : '#334155';
            this.ctx.fillText(`Elige 4 tarjetas sin pasarte de ${this.n4BudgetMax} pts (llevas ${spent} pts) e incluye al menos 2 áreas distintas.`, V_WIDTH / 2 - 45, 95);

            const cols = 6, cardW = 140, cardH = 92, gapX = 10, gapY = 10, startX = 35, startY = 114;
            const selectedCenters = [];
            this.n4Modules.forEach((m, idx) => {
                if (this.n4Selected.includes(m.id)) {
                    const cx = startX + (idx % cols) * (cardW + gapX) + cardW / 2;
                    const cy = startY + Math.floor(idx / cols) * (cardH + gapY) + cardH / 2;
                    selectedCenters.push({ cx, cy });
                }
            });
            if (selectedCenters.length >= 2) {
                this.ctx.save();
                this.ctx.strokeStyle = 'rgba(126, 34, 206, 0.72)';
                this.ctx.lineWidth = 3;
                this.ctx.setLineDash([6, 4]);
                this.ctx.beginPath();
                this.ctx.moveTo(selectedCenters[0].cx, selectedCenters[0].cy);
                for (let k = 1; k < selectedCenters.length; k++) {
                    this.ctx.lineTo(selectedCenters[k].cx, selectedCenters[k].cy);
                }
                this.ctx.stroke();
                this.ctx.restore();
            }

            this.n4Modules.forEach((m, idx) => {
                const x = startX + (idx % cols) * (cardW + gapX);
                const y = startY + Math.floor(idx / cols) * (cardH + gapY);
                const selected = this.n4Selected.includes(m.id);
                const hover = this.isHover(x, y, cardW, cardH);

                this.ctx.fillStyle = selected ? '#fef3c7' : (hover ? '#f1f5f9' : '#f8fafc');
                this.roundRect(x, y, cardW, cardH, 10, true);
                this.ctx.strokeStyle = selected ? '#d97706' : (hover ? '#7c3aed' : '#cbd5e1');
                this.ctx.lineWidth = selected ? 2.5 : 1.2;
                this.ctx.stroke();

                if (selected) {
                    this.drawTekiCardEmblem(x + cardW - 14, y + 14, 16, 'celebracion', '#d97706');
                }

                this.ctx.textAlign = 'left';
                this.ctx.font = 'bold 10.5px Montserrat, sans-serif';
                this.ctx.fillStyle = selected ? '#92400e' : '#0f172a';
                this.wrapText(m.name, x + 8, y + 20, cardW - 22, 13);

                this.ctx.font = '9.5px Inter, sans-serif';
                this.ctx.fillStyle = '#475569';
                this.wrapText(m.sub, x + 8, y + 52, cardW - 16, 12);

                this.ctx.font = 'bold 9.5px monospace';
                this.ctx.fillStyle = '#7e22ce';
                this.ctx.fillText(`Costo: ${m.cost} pts`, x + 8, y + 81);
            });

            const scopes = new Set(this.n4Selected.map(id => this.n4Modules.find(m => m.id === id)?.scope));
            const valido = this.n4Selected.length === 4 && !overBudget && scopes.size >= 2;
            if (this.n4Selected.length === 4) {
                if (valido) {
                    this.drawButton(V_WIDTH / 2 - 150, 442, 300, 44, 'CONFIRMAR RED ➔ RETO 4B', this.isHover(V_WIDTH / 2 - 150, 442, 300, 44), '#10b981', '#030914');
                } else {
                    this.ctx.textAlign = 'center';
                    this.ctx.font = 'bold 12.5px Inter, sans-serif';
                    this.ctx.fillStyle = '#b91c1c';
                    this.ctx.fillText(overBudget ? 'Ajusta tu selección: superaste el presupuesto.' : 'Incluye iniciativas de al menos dos áreas distintas.', V_WIDTH / 2, 466);
                }
            }
            this.ctx.restore();
        }

        renderN4Micro2() {
            if (this.n4m2VariantChallenge) {
                this.renderMotorInstancia(this.n4m2VariantChallenge, 'RETO 4B');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#b45309';
            this.ctx.fillText('RETO 4B: MEMORAMA DE SÍMBOLOS · ENCUENTRA LAS 4 PAREJAS', V_WIDTH / 2 - 45, 76);

            const matchedCount = this.n4m2Cards.filter(c => !c.decoy && c.matched).length / 2;
            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#334155';
            this.ctx.fillText(`Parejas: ${matchedCount} / 4  ·  Tiempo: ${Math.ceil(this.n4m2TimeLeft || 0)}s${this.rondaNumero >= 2 ? ' (Con distractores)' : ''}`, V_WIDTH / 2 - 45, 99);

            const cols = this.n4m2Cards.length > 8 ? 5 : 4;
            const w = cols === 5 ? 124 : 140, h = 135, gap = 18;
            const startX = V_WIDTH / 2 - (cols * w + (cols - 1) * gap) / 2, startY = 138;
            this.n4m2Cards.forEach((c, idx) => {
                const x = startX + (idx % cols) * (w + gap);
                const y = startY + Math.floor(idx / cols) * (h + gap);
                const hover = !c.matched && !c.flipped && this.isHover(x, y, w, h);

                this.ctx.fillStyle = c.matched ? '#dcfce7' : (c.flipped ? '#f3e8ff' : (hover ? '#f1f5f9' : '#f8fafc'));
                this.roundRect(x, y, w, h, 14, true);
                this.ctx.strokeStyle = c.matched ? '#059669' : (c.flipped ? '#7e22ce' : (hover ? '#d97706' : '#cbd5e1'));
                this.ctx.lineWidth = 2;
                this.ctx.stroke();

                this.drawTekiCardEmblem(x + w - 16, y + 16, 16, c.matched ? 'celebracion' : this.tekiAnimo, '#7e22ce');

                this.ctx.font = c.flipped || c.matched ? '38px sans-serif' : 'bold 26px Montserrat, sans-serif';
                this.ctx.fillStyle = '#0f172a';
                this.ctx.fillText(c.flipped || c.matched ? c.sym : '?', x + w / 2, y + h / 2 + 12);
            });

            if (this.microFeedback) {
                this.ctx.font = 'bold 12.5px Inter, sans-serif';
                this.ctx.fillStyle = '#b45309';
                this.ctx.fillText(this.microFeedback, V_WIDTH / 2, 468);
            }
            this.ctx.restore();
        }

        // --- NIVEL 5: CRISIS DINÁMICA IMPARCIAL + 2 MICROJUEGOS EXTREMOS ---
        getN5CrisisOptions() {
            const ordenadas = Object.entries(this.scores).sort((a, b) => b[1] - a[1]).map(([a]) => a);
            const n4Nombre = this.n4CreacionSeleccion?.[0]?.name || 'tu iniciativa regional de N4';
            const base = [
                { id: 'A', title: 'Análisis Técnico y Datos', desc: `Auditar la telemetría de ${n4Nombre} bajo falla crítica.`, area: 'TECH', grupo: ['TECH', 'CIEN_EX', 'DIS'], x: 60, y: 125, w: 400, h: 150 },
                { id: 'B', title: 'Acción Ecológica y Salud', desc: `Contener el impacto ambiental sobre ${n4Nombre} en terreno.`, area: 'BIO', grupo: ['MED', 'BIO', 'TIERRA', 'VET', 'AGRO'], x: 500, y: 125, w: 400, h: 150 },
                { id: 'C', title: 'Diálogo y Organización Social', desc: `Coordinar brigadas para sostener la operación de ${n4Nombre}.`, area: 'DER', grupo: ['DER', 'EDU', 'COM', 'ARTE'], x: 60, y: 295, w: 400, h: 150 },
                { id: 'D', title: 'Gestión Rápida de Recursos', desc: `Reasignar suministros críticos vinculados a ${n4Nombre}.`, area: 'NEG', grupo: ['NEG', 'IND', 'LOG'], x: 500, y: 295, w: 400, h: 150 }
            ];
            const lockedCount = this.rondaNumero <= 1 ? 1 : (this.rondaNumero <= 3 ? 2 : 3);
            const blockedIdx = [];
            for (const area of ordenadas) {
                if (blockedIdx.length >= lockedCount) break;
                const found = base.findIndex((o, idx) => !blockedIdx.includes(idx) && o.grupo.includes(area));
                if (found >= 0) blockedIdx.push(found);
            }
            while (blockedIdx.length < lockedCount && blockedIdx.length < base.length - 1) {
                const next = base.findIndex((_, idx) => !blockedIdx.includes(idx));
                if (next < 0) break;
                blockedIdx.push(next);
            }
            return base.map((o, idx) => ({
                ...o,
                blocked: blockedIdx.includes(idx),
                desc: blockedIdx.includes(idx) ? 'Candado adaptativo: tu ruta habitual quedó inhabilitada.' : o.desc
            }));
        }

        renderN5Nodo() {
            this.ctx.save();
            this.drawTitleBanner('LA IGUANA ALFA · EL IMPREVISTO FUERA DE TU ZONA CÓMODA', 'Tekí: "¡Aguas! Tu diseño de N4 entró en crisis y tus rutas favoritas cayeron. ¿Cómo respondes?"', 74);

            this.getN5CrisisOptions().forEach(opt => {
                const hover = this.isHover(opt.x, opt.y, opt.w, opt.h);
                if (opt.blocked) {
                    this.ctx.fillStyle = 'rgba(239, 68, 68, 0.14)';
                    this.roundRect(opt.x, opt.y, opt.w, opt.h, 12, true);
                    this.ctx.strokeStyle = '#ef4444';
                    this.ctx.lineWidth = 2;
                    this.ctx.stroke();

                    this.ctx.textAlign = 'left';
                    this.ctx.font = 'bold 14px Montserrat, sans-serif';
                    this.ctx.fillStyle = '#fca5a5';
                    const lockedLabel = `🔒 ${opt.title}`;
                    this.ctx.fillText(lockedLabel, opt.x + 20, opt.y + 42);
                    const lw = this.ctx.measureText(lockedLabel).width;
                    this.ctx.strokeStyle = '#ef4444';
                    this.ctx.lineWidth = 1.8;
                    this.ctx.beginPath();
                    this.ctx.moveTo(opt.x + 20, opt.y + 37);
                    this.ctx.lineTo(opt.x + 20 + Math.min(lw, opt.w - 40), opt.y + 37);
                    this.ctx.stroke();

                    this.ctx.font = '12px Inter, sans-serif';
                    this.ctx.fillStyle = '#cbd5e1';
                    this.wrapText(opt.desc + ' Tekí: "Toca probar algo diferente."', opt.x + 20, opt.y + 72, opt.w - 40, 18);
                } else {
                    this.drawBlindCardOption(opt, hover);
                }
            });
            this.ctx.restore();
        }

        renderFracasoControlado() {
            const ctxF = this.fracasoContexto || {
                nivel: 'N5',
                microjuego: 'N5_MICRO1',
                frase: FRACASOS_TEKI[0]
            };
            this.ctx.save();
            const b = this.drawComicBubble(272, 102, 628, 260, 'TEKÍ CONTIENE · TROPIEZO DE ALTA PRESIÓN');
            this.ctx.textAlign = 'left';
            this.ctx.font = 'bold 14px Inter, sans-serif';
            this.ctx.fillStyle = '#facc15';
            this.wrapText(ctxF.frase, b.x + 24, b.y + 58, b.w - 48, 21);

            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#e2e8f0';
            this.wrapText(
                'Tu respuesta ante la adversidad también cuenta para medir temple y resiliencia. Elige si deseas reintentar el reto o pivotar hacia la evaluación final.',
                b.x + 24, b.y + 132, b.w - 48, 20
            );

            this.drawButton(272, 392, 294, 46, 'REINTENTAR ESTE RETO', this.isHover(272, 392, 294, 46), '#f59e0b', '#030914');
            this.drawButton(582, 392, 318, 46, 'CONTINUAR POR OTRA VÍA ➔', this.isHover(582, 392, 318, 46), '#10b981', '#030914');
            this.ctx.restore();
        }

        renderN5Micro1() {
            if (this.n5m1VariantChallenge) {
                this.renderMotorInstancia(this.n5m1VariantChallenge, 'RETO 5A');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#dc2626';
            this.ctx.fillText(`RETO 5A: SOSTÉN LOS 3 SISTEMAS SOBRE LA MARCA AMARILLA (${Math.ceil(this.n5m1SurviveLeft)}s)`, V_WIDTH / 2 - 45, 76);

            if (this.n5m1InhibicionTimer > 0) {
                this.ctx.fillStyle = '#dc2626';
                this.roundRect(140, 96, 620, 34, 8, true);
                this.ctx.fillStyle = '#ffffff';
                this.ctx.font = 'bold 13px Montserrat, sans-serif';
                this.ctx.fillText(`¡ALTO! ESPERA UN INSTANTE (${this.n5m1InhibicionTimer.toFixed(1)}s) — NO PULSES IMPULSAR`, 450, 118);
            } else {
                this.ctx.font = '13px Inter, sans-serif';
                this.ctx.fillStyle = '#334155';
                this.ctx.fillText(this.microFeedback || 'Pulsa "+ IMPULSAR" para subir las barras. Si aparece alerta roja, espera sin tocar.', V_WIDTH / 2 - 45, 102);
            }

            const names = ['Energía Central', 'Enlace Móvil', 'Reserva Vital'];
            this.n5m1Bars.forEach((val, idx) => {
                const y = 165 + idx * 92;
                this.ctx.textAlign = 'left';
                this.ctx.font = 'bold 13.5px Inter, sans-serif';
                this.ctx.fillStyle = '#0f172a';
                this.ctx.fillText(`${names[idx]} (${Math.round(val)}%)`, 110, y - 10);

                this.ctx.fillStyle = '#e2e8f0';
                this.roundRect(110, y, 560, 26, 8, true);

                this.ctx.fillStyle = val < 48 ? '#dc2626' : '#059669';
                this.roundRect(110, y, (val / 100) * 560, 26, 8, true);
                this.ctx.fillStyle = '#d97706';
                this.ctx.fillRect(110 + 0.35 * 560, y - 4, 4, 34);

                const btnCol = this.n5m1InhibicionTimer > 0 ? '#dc2626' : '#0284c7';
                this.drawButton(700, y - 4, 150, 34, this.n5m1InhibicionTimer > 0 ? '¡ESPERA!' : '+ IMPULSAR', this.isHover(700, y - 4, 150, 34), btnCol, '#ffffff');
            });
            this.ctx.restore();
        }

        renderN5Micro2() {
            if (this.n5m2VariantChallenge) {
                this.renderMotorInstancia(this.n5m2VariantChallenge, 'RETO 5B');
                return;
            }
            this.ctx.save();
            this.ctx.textAlign = 'center';
            this.ctx.font = 'bold 18px Montserrat, sans-serif';
            this.ctx.fillStyle = '#b45309';
            this.ctx.fillText(`RETO 5B: DESCIFRA EL CÓDIGO DE 4 SÍMBOLOS (INTENTO ${this.n5m2History.length}/${this.n5m2MaxTries})`, V_WIDTH / 2 - 45, 76);

            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#334155';
            this.ctx.fillText('Toca cada recuadro para cambiar su símbolo y pulsa PROBAR. ● = posición exacta · ○ = está en otro lugar.', V_WIDTH / 2 - 45, 99);

            const slotW = 84, gap = 22, sx = V_WIDTH / 2 - (4 * slotW + 3 * gap) / 2;
            this.n5m2Guess.forEach((symIdx, pos) => {
                const x = sx + pos * (slotW + gap), y = 128;
                const hover = this.isHover(x, y, slotW, 84);
                this.ctx.fillStyle = hover ? '#fef3c7' : '#f8fafc';
                this.roundRect(x, y, slotW, 84, 14, true);
                this.ctx.strokeStyle = hover ? '#d97706' : '#94a3b8';
                this.ctx.lineWidth = 2;
                this.ctx.stroke();

                this.ctx.font = 'bold 34px sans-serif';
                this.ctx.fillStyle = '#0f172a';
                this.ctx.fillText(this.n5m2Pool[symIdx], x + slotW / 2, y + 53);
            });

            this.drawButton(V_WIDTH / 2 - 120, 228, 240, 42, 'PROBAR COMBINACIÓN', this.isHover(V_WIDTH / 2 - 120, 228, 240, 42), '#10b981', '#030914');

            let hy = 298;
            this.n5m2History.slice(-5).forEach((h, i) => {
                this.ctx.fillStyle = '#f1f5f9';
                this.roundRect(220, hy, 520, 32, 8, true);
                this.ctx.strokeStyle = '#cbd5e1';
                this.ctx.lineWidth = 1;
                this.ctx.stroke();
                this.ctx.textAlign = 'left';
                this.ctx.font = 'bold 14px sans-serif';
                this.ctx.fillStyle = '#0f172a';
                const symbolsStr = h.guess.map(g => this.n5m2Pool[g]).join('   ');
                this.ctx.fillText(`#${i + 1}:  ${symbolsStr}`, 245, hy + 21);

                this.ctx.textAlign = 'right';
                this.ctx.fillStyle = '#0f766e';
                this.ctx.fillText(`● Exactos: ${h.exact}   ○ Otro lugar: ${h.near}`, 715, hy + 21);
                hy += 38;
            });
            this.ctx.restore();
        }

        // --- PANTALLA FINAL: ORIENTACIÓN IMPARCIAL A SECTORES PROFESIONALES ---
        renderFinalReport() {
            this.ctx.save();

            // Cabecera dentro de DIALOG_SAFE_ZONE (x: 272..900, y: 97..149)
            const hdr = this.drawComicBubble(272, 97, 628, 52, '');
            this.ctx.textAlign = 'left';
            this.ctx.font = '900 16.5px Montserrat, sans-serif';
            this.ctx.fillStyle = '#facc15';
            const tituloFinal = this.rondaNumero >= 5
                ? `¡MODO INFINITO DESBLOQUEADO · RONDA ${this.rondaNumero}! TUS SECTORES AFINES`
                : '¡IGUANA ALFA COMPLETADA! TUS SECTORES MÁS AFINES';
            this.ctx.fillText(tituloFinal, hdr.x + 20, hdr.y + 23);
            this.ctx.font = '11.5px Inter, sans-serif';
            this.ctx.fillStyle = '#e2e8f0';
            this.ctx.fillText('Tekí: "Así actuó tu instinto real bajo presión (resguardado de forma confidencial):"', hdr.x + 20, hdr.y + 41);

            // Agregar puntajes por Sector Profesional amplio (sin sesgar hacia carreras propias)
            const sectorTotals = { SALUD: 0, NATURALEZA: 0, TECNOLOGIA: 0, HUMANIDADES: 0, DISENO: 0, GESTION: 0 };
            for (const [area, pts] of Object.entries(this.scores)) {
                const sec = AREA_TO_SECTOR[area];
                if (sec) sectorTotals[sec] += pts;
            }
            const topSectores = Object.entries(sectorTotals)
                .sort((a, b) => b[1] - a[1])
                .slice(0, 3)
                .map(([key, pts]) => ({ key, pts, ...SECTORES_PROFESIONALES[key] }));

            const maxSectorPts = Math.max(1, topSectores[0]?.pts || 1);

            this.ctx.fillStyle = 'rgba(15, 23, 42, 0.92)';
            this.roundRect(272, 158, 628, 236, 14, true);
            this.ctx.strokeStyle = 'rgba(16, 185, 129, 0.45)';
            this.ctx.lineWidth = 1.5;
            this.ctx.stroke();

            let sy = 186;
            topSectores.forEach((sec, idx) => {
                const ratio = Math.min(1, Math.max(0.45, sec.pts / maxSectorPts));
                this.ctx.textAlign = 'left';
                this.ctx.font = 'bold 13px Montserrat, sans-serif';
                this.ctx.fillStyle = sec.color;
                this.ctx.fillText(`${idx + 1}. ${sec.nombre}`, 292, sy);

                // Barra limpia de afinidad observada
                this.ctx.fillStyle = 'rgba(255,255,255,0.1)';
                this.roundRect(292, sy + 8, 588, 7, 4, true);
                this.ctx.fillStyle = sec.color;
                this.roundRect(292, sy + 8, Math.round(588 * ratio), 7, 4, true);

                this.ctx.font = '11px Inter, sans-serif';
                this.ctx.fillStyle = '#e2e8f0';
                this.ctx.fillText(`Fortaleza: ${sec.fortaleza}`, 292, sy + 30);
                this.ctx.fillStyle = '#94a3b8';
                this.wrapText(`Campos afines: ${sec.campos}`, 292, sy + 46, 588, 15);
                sy += 74;
            });

            this.drawButton(272, 408, 294, 46, 'VER MI PASE EN EL PANEL', this.isHover(272, 408, 294, 46), '#38bdf8', '#030914');
            this.drawButton(582, 408, 318, 46, `RONDA ${this.rondaNumero + 1} (SUBIR DIFICULTAD)`, this.isHover(582, 408, 318, 46), '#10b981', '#030914');
            this.ctx.restore();
        }

        // =====================================================================
        // 8. CONTROLADOR DE CLICS EN CADA ESTADO Y TRANSICIONES
        // =====================================================================
        handleClick(x, y) {
            if (this.isHover(V_WIDTH - 270, 8, 116, 28)) {
                window.togglePantallaCompleta?.();
                return;
            }
            if (this.isHover(V_WIDTH - 145, 8, 125, 28)) {
                const active = this.sfx.toggle();
                this.spawnParticles(V_WIDTH - 82, 22, 12, active ? '#38bdf8' : '#ef4444');
                return;
            }

            switch (this.state) {
                case 'TITLE':
                    if (this.isHover(V_WIDTH / 2 - 155, 418, 310, 50)) {
                        this.entrarAMisionConConsentimiento();
                    }
                    break;
                case 'ARCADE_PLAY':
                    this.handleArcadeClick(x, y);
                    break;
                case 'N1_ONBOARD':
                    if (this.isHover(300, 388, 235, 44) || this.isHover(274, 98, 626, 354) || (y >= 300 && y <= 450 && x >= 270 && x <= 900)) {
                        this.sfx.click();
                        this.state = 'N1_PREMISA';
                    }
                    break;
                case 'N1_PREMISA':
                    if (this.isHover(300, 388, 250, 44) || this.isHover(274, 98, 626, 354) || (y >= 300 && y <= 450 && x >= 270 && x <= 900)) {
                        this.sfx.click();
                        this.state = 'N1_NODO1';
                        this.latenciaNodoInicio = performance.now();
                    }
                    break;
                case 'N1_NODO1':
                    for (const c of this.n1Cards) {
                        if (this.isHover(c.x, c.y, c.w, c.h)) {
                            this.sfx.select();
                            this.spawnParticles(x, y, 20, c.color);
                            this.n1Decision1 = c.id;
                            this.registrarDecisionPonderada(c.area, 20, 'CHOICE_NODO1', this.escenarioInicial.id, `${c.id}|${c.area}`);
                            this.prepararN1Micro1();
                            this.state = 'N1_MICRO1';
                            break;
                        }
                    }
                    break;
                case 'N1_MICRO1':
                    this.handleN1Micro1Click(x, y);
                    break;
                case 'N1_NODO2':
                    for (const c of this.n1GiroCards) {
                        if (this.isHover(c.x, c.y, c.w, c.h)) {
                            this.sfx.select();
                            this.spawnParticles(x, y, 20, c.color);
                            this.n1Decision2 = c.id;
                            this.registrarDecisionPonderada(c.area, 20, 'CHOICE_NODO2', 'N1_GIRO', `${c.id}|${c.area}`);
                            this.prepararN1Micro2();
                            this.microFeedback = '';
                            this.state = 'N1_MICRO2';
                            break;
                        }
                    }
                    break;
                case 'N1_MICRO2':
                    this.handleN1Micro2Click(x, y);
                    break;
                case 'N1_NODO3':
                    if (this.isHover(272, 372, 298, 46)) {
                        this.sfx.click();
                        this.abrirPaseEnDashboard();
                    } else if (this.isHover(586, 372, 314, 46)) {
                        this.sfx.select();
                        this.nivelActual = 'N2';
                        this.state = 'N2_NODO';
                        this.microFeedback = '';
                    }
                    break;
                case 'N2_NODO':
                    [
                        { x: 60, y: 125, w: 400, h: 155, area: 'IND', id: 'A' },
                        { x: 500, y: 125, w: 400, h: 155, area: 'AGRO', id: 'B' },
                        { x: 60, y: 305, w: 400, h: 155, area: 'NEG', id: 'C' },
                        { x: 500, y: 305, w: 400, h: 155, area: 'DIS', id: 'D' }
                    ].forEach(c => {
                        if (this.isHover(c.x, c.y, c.w, c.h)) {
                            this.sfx.select();
                            this.registrarDecisionPonderada(c.area, 20, 'CHOICE_N2', 'N2_TALLER', `${c.id}|${c.area}`);
                            this.state = 'N2_MICRO1';
                            this.microFeedback = '';
                        }
                    });
                    break;
                case 'N2_MICRO1':
                    this.handleN2Micro1Click(x, y);
                    break;
                case 'N2_MICRO2':
                    this.handleN2Micro2Click(x, y);
                    break;
                case 'N3_NODO':
                    [
                        { x: 60, y: 125, w: 400, h: 155, area: 'TECH', id: 'A' },
                        { x: 500, y: 125, w: 400, h: 155, area: 'COM', id: 'B' },
                        { x: 60, y: 305, w: 400, h: 155, area: 'MED', id: 'C' },
                        { x: 500, y: 305, w: 400, h: 155, area: 'LOG', id: 'D' }
                    ].forEach(c => {
                        if (this.isHover(c.x, c.y, c.w, c.h)) {
                            this.sfx.select();
                            this.registrarDecisionPonderada(c.area, 20, 'CHOICE_N3', 'N3_EQUIPO', `${c.id}|${c.area}`);
                            this.state = 'N3_MICRO1';
                            this.microFeedback = '';
                        }
                    });
                    break;
                case 'N3_MICRO1':
                    this.handleN3Micro1Click(x, y);
                    break;
                case 'N3_MICRO2':
                    this.handleN3Micro2Click(x, y);
                    break;
                case 'N4_NODO':
                    [
                        { x: 60, y: 125, w: 400, h: 155, area: 'TIERRA', id: 'A' },
                        { x: 500, y: 125, w: 400, h: 155, area: 'TECH', id: 'B' },
                        { x: 60, y: 305, w: 400, h: 155, area: 'EDU', id: 'C' },
                        { x: 500, y: 305, w: 400, h: 155, area: 'NEG', id: 'D' }
                    ].forEach(c => {
                        if (this.isHover(c.x, c.y, c.w, c.h)) {
                            this.sfx.select();
                            this.registrarDecisionPonderada(c.area, 20, 'CHOICE_N4', 'N4_CREACION', `${c.id}|${c.area}`);
                            this.state = 'N4_MICRO1';
                            this.microFeedback = '';
                        }
                    });
                    break;
                case 'N4_MICRO1':
                    this.handleN4Micro1Click(x, y);
                    break;
                case 'N4_MICRO2':
                    this.handleN4Micro2Click(x, y);
                    break;
                case 'N5_NODO':
                    for (const opt of this.getN5CrisisOptions()) {
                        if (!opt.blocked && this.isHover(opt.x, opt.y, opt.w, opt.h)) {
                            this.sfx.select();
                            this.n5EstrategiaElegida = `${opt.id}_${opt.area}`;
                            this.registrarDecisionPonderada(opt.area, 25, 'CHOICE_N5', 'N5_CRISIS', `${opt.id}|${opt.area}`);
                            this.state = 'N5_MICRO1';
                            this.microFeedback = '';
                            break;
                        }
                    }
                    break;
                case 'N5_MICRO1':
                    this.handleN5Micro1Click(x, y);
                    break;
                case 'N5_MICRO2':
                    this.handleN5Micro2Click(x, y);
                    break;
                case 'FRACASO_CONTROLADO':
                    if (this.isHover(272, 392, 294, 46)) {
                        this.sfx.select();
                        const volverA = this.fracasoContexto?.microjuego === 'N5_MICRO2' ? 'N5_MICRO2' : 'N5_MICRO1';
                        this.prepararN5();
                        this.state = volverA;
                        this.microFeedback = '';
                    } else if (this.isHover(582, 392, 318, 46)) {
                        this.sfx.click();
                        this.persistirCrisisN5((this.n5EstrategiaElegida || 'PIVOT_RESILIENTE') + '_RESILIENTE', 0, Math.round(this.gameTime * 1000));
                        this.guardarProgresoNivel('N5', 160, 45, 1);
                        this.asignarInsignia('INS-PERSISTENTE');
                        this.finalizarSesionEstimacion();
                        this.state = 'FINAL';
                    }
                    break;
                case 'FINAL':
                    if (this.isHover(272, 408, 294, 46)) {
                        this.sfx.click();
                        this.abrirPaseEnDashboard();
                    } else if (this.isHover(582, 408, 318, 46)) {
                        this.sfx.fanfare();
                        this.rondaNumero++;
                        this.reiniciarEstado('N1_PREMISA');
                    }
                    break;
            }
        }

        handleN1Micro1Click(x, y) {
            if (this.n1m1VariantChallenge) {
                this.handleMotorInstanciaClick(this.n1m1VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.8);
                    this.state = 'N1_NODO2';
                    this.microFeedback = '';
                    this.latenciaNodoInicio = performance.now();
                }, (motivo) => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N1_MICRO1', motivo);
                });
                return;
            }
            if (this.n1m1Showing) return;
            const nodes = [
                { id: 0, x: 185, y: 255, r: 52 },
                { id: 1, x: 380, y: 255, r: 52 },
                { id: 2, x: 575, y: 255, r: 52 },
                { id: 3, x: 770, y: 255, r: 52 }
            ];
            for (const n of nodes) {
                if (Math.hypot(x - n.x, y - n.y) <= n.r) {
                    const posActual = this.n1m1Input.length;
                    this.n1m1Input.push(n.id);
                    if (n.id !== this.n1m1Pattern[posActual]) {
                        this.sfx.glitch();
                        this.spawnParticles(n.x, n.y, 18, '#ef4444');
                        this.registrarEvento('MICRO1_RETRY', 'N1_MEMORIA', this.n1m1Input.join('-'));
                        this.manejarFalloMicrojuego('N1_MICRO1', 'PATRON_INCORRECTO');
                        return;
                    }
                    this.sfx.beep();
                    this.spawnParticles(n.x, n.y, 14, '#10b981');
                    this.setTekiAnimo('celebracion', 0.9);
                    if (this.n1m1Input.length === this.n1m1Pattern.length) {
                        this.sfx.correct();
                        this.microFeedback = '¡Secuencia lograda!';
                        this.agendarTimer(() => {
                            this.state = 'N1_NODO2';
                            this.microFeedback = '';
                            this.latenciaNodoInicio = performance.now();
                        }, 420);
                    }
                    break;
                }
            }
        }

        handleN1Micro2Click(x, y) {
            if (this.n1m2VariantChallenge) {
                this.handleMotorInstanciaClick(this.n1m2VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.8);
                    this.guardarProgresoNivel('N1', 100, 45, 1);
                    this.asignarInsignia('INS-EXPLORADOR');
                    this.state = 'N1_NODO3';
                    this.microFeedback = '';
                }, (motivo) => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N1_MICRO2', motivo);
                });
                return;
            }
            for (let i = 0; i < 6; i++) {
                if (this.isHover(105 + i * 130, 210, 104, 135)) {
                    this.sfx.click();
                    this.n1m2Switches[i] = !this.n1m2Switches[i];
                    this.microFeedback = '';
                    return;
                }
            }
            if (this.isHover(V_WIDTH / 2 - 140, 425, 280, 46)) {
                const suma = this.n1m2Switches.reduce((s, on, idx) => s + (on ? this.n1m2Values[idx] : 0), 0);
                if (suma !== this.n1m2Target) {
                    this.sfx.glitch();
                    this.n1m2Fails = (this.n1m2Fails || 0) + 1;
                    if (this.n1m2Fails >= 2) {
                        this.n1m2Fails = 0;
                        this.manejarFalloMicrojuego('N1_MICRO2', 'SUMA_INCORRECTA');
                    } else {
                        this.setTekiAnimo('alerta', 1.5);
                        this.microFeedback = `La suma actual es ${suma}; debe ser exactamente ${this.n1m2Target}.`;
                    }
                    return;
                }
                this.sfx.correct();
                this.setTekiAnimo('celebracion', 1.8);
                this.spawnParticles(V_WIDTH / 2, 425, 35, '#10b981');
                this.guardarProgresoNivel('N1', 100, 45, 1);
                this.asignarInsignia('INS-EXPLORADOR');
                this.state = 'N1_NODO3';
                this.microFeedback = '';
            }
        }

        handleN2Micro1Click(x, y) {
            if (this.n2m1VariantChallenge) {
                this.handleMotorInstanciaClick(this.n2m1VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.5);
                    this.state = 'N2_MICRO2';
                    this.microFeedback = '';
                }, (motivo) => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N2_MICRO1', motivo);
                });
                return;
            }
            [165, 250, 335].forEach((sy, idx) => {
                if (this.isHover(130, sy, 42, 30)) {
                    this.sfx.click();
                    this.n2Sliders[idx] = Math.max(0, this.n2Sliders[idx] - 5);
                    if (idx < 2) this.n2Sliders[idx + 1] = Math.min(100, this.n2Sliders[idx + 1] + 5);
                    this.microFeedback = '';
                }
                if (this.isHover(616, sy, 42, 30)) {
                    this.sfx.click();
                    this.n2Sliders[idx] = Math.min(100, this.n2Sliders[idx] + 5);
                    if (idx < 2) this.n2Sliders[idx + 1] = Math.max(0, this.n2Sliders[idx + 1] - 5);
                    this.microFeedback = '';
                }
            });
            if (this.isHover(V_WIDTH / 2 - 140, 430, 280, 46)) {
                const allClose = this.n2Sliders.every((v, i) => Math.abs(v - this.n2Targets[i]) <= 5);
                if (!allClose) {
                    this.sfx.glitch();
                    this.n2m1Fails = (this.n2m1Fails || 0) + 1;
                    if (this.n2m1Fails >= 2) {
                        this.n2m1Fails = 0;
                        this.manejarFalloMicrojuego('N2_MICRO1', 'CALIBRACION_IMPRECISA');
                    } else {
                        this.setTekiAnimo('alerta', 1.4);
                        this.microFeedback = 'Aproxima las tres barras a ±5% de sus marcas rojas.';
                    }
                    return;
                }
                this.sfx.correct();
                this.setTekiAnimo('celebracion', 1.5);
                this.state = 'N2_MICRO2';
                this.microFeedback = '';
            }
        }

        handleN2Micro2Click(x, y) {
            if (this.n2m2VariantChallenge) {
                this.handleMotorInstanciaClick(this.n2m2VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.8);
                    this.guardarProgresoNivel('N2', 120, 40, 1);
                    this.asignarInsignia('INS-ARTESANO');
                    this.nivelActual = 'N3';
                    this.state = 'N3_NODO';
                    this.microFeedback = '';
                }, (motivo) => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N2_MICRO2', motivo);
                });
                return;
            }
            const cellSize = 96, gap = 10, startX = V_WIDTH / 2 - (3 * cellSize + 2 * gap) / 2, startY = 130;
            for (let r = 0; r < 3; r++) {
                for (let c = 0; c < 3; c++) {
                    const cx = startX + c * (cellSize + gap), cy = startY + r * (cellSize + gap);
                    if (this.isHover(cx, cy, cellSize, cellSize)) {
                        this.sfx.click();
                        this.n2m2Grid[r][c].rot = (this.n2m2Grid[r][c].rot + 1) % 4;
                        return;
                    }
                }
            }
            if (this.isN2CircuitSolved() && this.isHover(V_WIDTH / 2 - 140, 458, 280, 44)) {
                this.sfx.correct();
                this.setTekiAnimo('celebracion', 1.8);
                this.guardarProgresoNivel('N2', 120, 40, 1);
                this.asignarInsignia('INS-ARTESANO');
                this.nivelActual = 'N3';
                this.state = 'N3_NODO';
                this.microFeedback = '';
            }
        }

        handleN3Micro1Click(x, y) {
            if (this.n3m1VariantChallenge) {
                this.handleMotorInstanciaClick(this.n3m1VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.5);
                    this.state = 'N3_MICRO2';
                    this.microFeedback = '';
                }, (motivo) => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N3_MICRO1', motivo);
                });
                return;
            }
            if (this.n3m1Score >= this.n3m1Goal && this.isHover(V_WIDTH / 2 - 140, 235, 280, 50)) {
                this.sfx.correct();
                this.setTekiAnimo('celebracion', 1.5);
                this.state = 'N3_MICRO2';
                this.microFeedback = '';
                return;
            }
            for (let i = this.n3m1Packets.length - 1; i >= 0; i--) {
                const p = this.n3m1Packets[i];
                if (x >= p.x - 52 && x <= p.x + 52 && y >= p.y - 24 && y <= p.y + 24) {
                    if (p.glitch) {
                        this.sfx.correct();
                        this.setTekiAnimo('celebracion', 0.8);
                        this.spawnParticles(p.x, p.y, 18, '#38bdf8');
                        this.n3m1Score++;
                        this.microFeedback = '';
                    } else {
                        this.sfx.glitch();
                        this.setTekiAnimo('alerta', 1.2);
                        this.spawnParticles(p.x, p.y, 12, '#ef4444');
                        this.n3m1Mistakes++;
                        this.n3m1Score = Math.max(0, this.n3m1Score - 1);
                        if (this.n3m1Mistakes >= 3) {
                            this.manejarFalloMicrojuego('N3_MICRO1', 'FALSAS_ALARMAS');
                            return;
                        }
                        this.microFeedback = 'Tocaste una señal válida (-1). ¡Solo detén las alertas ROJAS!';
                    }
                    this.n3m1Packets.splice(i, 1);
                    break;
                }
            }
        }

        handleN3Micro2Click(x, y) {
            if (this.n3m2VariantChallenge) {
                this.handleMotorInstanciaClick(this.n3m2VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.8);
                    this.guardarProgresoNivel('N3', 150, 40, 1);
                    this.asignarInsignia('INS-MEDIADOR');
                    this.nivelActual = 'N4';
                    this.state = 'N4_NODO';
                    this.microFeedback = '';
                }, (motivo) => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N3_MICRO2', motivo);
                });
                return;
            }
            let anyClick = false;
            this.n3m2Channels.forEach((ch, idx) => {
                const cy = 155 + idx * 72;
                if (!ch.locked && this.isHover(735, cy - 2, 115, 32)) {
                    anyClick = true;
                    if (ch.pos >= this.n3m2ZoneMin && ch.pos <= this.n3m2ZoneMax) {
                        ch.locked = true;
                        this.sfx.correct();
                        this.setTekiAnimo('celebracion', 0.9);
                        this.microFeedback = '';
                    } else {
                        this.sfx.glitch();
                        this.setTekiAnimo('alerta', 1.2);
                        this.n3m2Mistakes = (this.n3m2Mistakes || 0) + 1;
                        if (this.n3m2Mistakes >= 3) {
                            this.n3m2Mistakes = 0;
                            this.manejarFalloMicrojuego('N3_MICRO2', 'DESINCRONIZACION');
                            return;
                        }
                        this.microFeedback = 'Fuera de zona verde. Espera el instante justo y presiona FIJAR.';
                    }
                }
            });
            if (anyClick && this.n3m2Channels.every(c => c.locked)) {
                this.guardarProgresoNivel('N3', 150, 40, 1);
                this.asignarInsignia('INS-MEDIADOR');
                this.nivelActual = 'N4';
                this.state = 'N4_NODO';
                this.microFeedback = '';
            }
        }

        handleN4Micro1Click(x, y) {
            if (this.n4m1VariantChallenge) {
                this.handleMotorInstanciaClick(this.n4m1VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.5);
                    this.state = 'N4_MICRO2';
                    this.microFeedback = '';
                }, (motivo) => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N4_MICRO1', motivo);
                });
                return;
            }
            const cols = 6, cardW = 140, cardH = 92, gapX = 10, gapY = 10, startX = 35, startY = 112;
            this.n4Modules.forEach((m, idx) => {
                const mx = startX + (idx % cols) * (cardW + gapX);
                const my = startY + Math.floor(idx / cols) * (cardH + gapY);
                if (this.isHover(mx, my, cardW, cardH)) {
                    this.sfx.click();
                    if (this.n4Selected.includes(m.id)) {
                        this.n4Selected = this.n4Selected.filter(id => id !== m.id);
                    } else if (this.n4Selected.length < 4) {
                        this.n4Selected.push(m.id);
                        this.scores[m.area] = (this.scores[m.area] || 10) + 15;
                    }
                }
            });
            const scopes = new Set(this.n4Selected.map(id => this.n4Modules.find(m => m.id === id)?.scope));
            if (this.n4Selected.length === 4 && this.getN4Spent() <= this.n4BudgetMax && scopes.size >= 2 && this.isHover(V_WIDTH / 2 - 150, 442, 300, 44)) {
                this.sfx.correct();
                this.setTekiAnimo('celebracion', 1.5);
                this.persistirCreacionN4();
                this.state = 'N4_MICRO2';
                this.microFeedback = '';
            }
        }

        handleN4Micro2Click(x, y) {
            if (this.n4m2VariantChallenge) {
                this.handleMotorInstanciaClick(this.n4m2VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.8);
                    this.guardarProgresoNivel('N4', 180, 50, 1);
                    this.asignarInsignia('INS-CREADOR');
                    this.nivelActual = 'N5';
                    this.state = 'N5_NODO';
                    this.microFeedback = '';
                }, (motivo) => {
                    this.sfx.glitch();
                    this.manejarFalloMicrojuego('N4_MICRO2', motivo);
                });
                return;
            }
            if (this.n4m2Lock) return;
            const cols = this.n4m2Cards.length > 8 ? 5 : 4;
            const w = cols === 5 ? 124 : 140, h = 135, gap = 18;
            const startX = V_WIDTH / 2 - (cols * w + (cols - 1) * gap) / 2, startY = 138;
            for (let idx = 0; idx < this.n4m2Cards.length; idx++) {
                const c = this.n4m2Cards[idx];
                const cx = startX + (idx % cols) * (w + gap);
                const cy = startY + Math.floor(idx / cols) * (h + gap);
                if (!c.matched && !c.flipped && this.isHover(cx, cy, w, h)) {
                    this.sfx.click();
                    c.flipped = true;
                    this.n4m2Open.push(idx);
                    if (this.n4m2Open.length === 2) {
                        const [i1, i2] = this.n4m2Open;
                        if (this.n4m2Cards[i1].sym === this.n4m2Cards[i2].sym && !this.n4m2Cards[i1].decoy) {
                            this.n4m2Cards[i1].matched = true;
                            this.n4m2Cards[i2].matched = true;
                            this.n4m2Open = [];
                            this.sfx.correct();
                            this.setTekiAnimo('celebracion', 1.0);
                            if (this.n4m2Cards.every(card => card.decoy || card.matched)) {
                                this.agendarTimer(() => {
                                    this.guardarProgresoNivel('N4', 180, 50, 1);
                                    this.asignarInsignia('INS-CREADOR');
                                    this.nivelActual = 'N5';
                                    this.state = 'N5_NODO';
                                    this.microFeedback = '';
                                }, 420);
                            }
                        } else {
                            this.n4m2Lock = true;
                            this.n4m2Mistakes = (this.n4m2Mistakes || 0) + 1;
                            this.setTekiAnimo('alerta', 1.2);
                            this.agendarTimer(() => {
                                this.n4m2Cards[i1].flipped = false;
                                this.n4m2Cards[i2].flipped = false;
                                this.n4m2Open = [];
                                this.n4m2Lock = false;
                                // Glitch dinámico: intercambia cartas no emparejadas en rondas avanzadas o tras 2 fallos
                                if (this.rondaNumero >= 2 || this.n4m2Mistakes >= 2) {
                                    const libres = this.n4m2Cards
                                        .map((card, pos) => ({ card, pos }))
                                        .filter((item) => !item.card.matched && !item.card.flipped);
                                    if (libres.length >= 2) {
                                        const a = libres[Math.floor(Math.random() * libres.length)].pos;
                                        let b = libres[Math.floor(Math.random() * libres.length)].pos;
                                        if (a === b) b = libres[(libres.findIndex((x) => x.pos === a) + 1) % libres.length].pos;
                                        [this.n4m2Cards[a], this.n4m2Cards[b]] = [this.n4m2Cards[b], this.n4m2Cards[a]];
                                        this.sfx.glitch();
                                        this.microFeedback = '⚡ Glitch: ¡dos cartas ocultas cambiaron de posición!';
                                        this.enviarTelemetriaUnificada({ microjuego_id: 'MJ25_OJO_DE_HALCON', accion: 'GLITCH', nivel_actual: Math.min(15, this.rondaNumero * 2), tiempo_delta_ms: Math.round((this.n4m2Elapsed || 1) * 1000), dato: 'SWAP_CARDS' });
                                    }
                                }
                            }, 550);
                        }
                    }
                    break;
                }
            }
        }

        handleN5Micro1Click(x, y) {
            if (this.n5m1VariantChallenge) {
                this.handleMotorInstanciaClick(this.n5m1VariantChallenge, x, y, () => {
                    this.sfx.correct();
                    this.setTekiAnimo('celebracion', 1.8);
                    this.persistirCrisisN5(this.n5EstrategiaElegida || 'ESTABILIDAD_N5', 1, 10000);
                    this.state = 'N5_MICRO2';
                    this.microFeedback = '';
                }, (motivo) => {
                    this.sfx.glitch();
                    if (this.rondaNumero >= 2) {
                        this.registrarFracasoControlado('N5', 'N5_MICRO1', motivo);
                        this.manejarFalloMicrojuego('N5_MICRO1', motivo);
                        this.state = 'FRACASO_CONTROLADO';
                    } else {
                        this.manejarFalloMicrojuego('N5_MICRO1', motivo);
                    }
                });
                return;
            }
            this.n5m1Bars.forEach((_, idx) => {
                const by = 165 + idx * 92;
                if (this.isHover(700, by - 4, 150, 34)) {
                    if (this.n5m1InhibicionTimer > 0) {
                        this.sfx.glitch();
                        this.setTekiAnimo('alerta', 1.6);
                        this.n5m1Bars[idx] = Math.max(20, this.n5m1Bars[idx] - 12);
                        this.spawnParticles(775, by + 12, 14, '#ef4444');
                        this.microFeedback = '¡Tocaste durante alerta roja (!)! Espera a que termine.';
                        this.enviarTelemetriaUnificada({ microjuego_id: 'MJ33_CAOS_TOTAL', accion: 'ERROR', nivel_actual: Math.min(15, 5 + this.rondaNumero), tiempo_delta_ms: 0, dato: 'INHIBICION_VIOLADA' });
                        return;
                    }
                    this.sfx.click();
                    this.setTekiAnimo('celebracion', 0.8);
                    this.n5m1Bars[idx] = Math.min(100, this.n5m1Bars[idx] + 22);
                    this.spawnParticles(775, by + 12, 10, '#38bdf8');
                }
            });
        }

        handleN5Micro2Click(x, y) {
            if (this.n5m2VariantChallenge) {
                this.handleMotorInstanciaClick(this.n5m2VariantChallenge, x, y, () => {
                    this.sfx.fanfare();
                    this.setTekiAnimo('celebracion', 2.0);
                    this.guardarProgresoNivel('N5', 220, 40, 1);
                    this.asignarInsignia('INS-IGUANA-ALFA');
                    this.finalizarSesionEstimacion();
                    this.state = 'FINAL';
                }, (motivo) => {
                    this.sfx.glitch();
                    this.registrarFracasoControlado('N5', 'N5_MICRO2', motivo);
                    this.manejarFalloMicrojuego('N5_MICRO2', motivo);
                    this.state = this.rondaNumero >= 2 ? 'FRACASO_CONTROLADO' : 'N5_MICRO2';
                });
                return;
            }
            const slotW = 84, gap = 22, sx = V_WIDTH / 2 - (4 * slotW + 3 * gap) / 2;
            for (let pos = 0; pos < 4; pos++) {
                if (this.isHover(sx + pos * (slotW + gap), 128, slotW, 84)) {
                    this.sfx.click();
                    this.n5m2Guess[pos] = (this.n5m2Guess[pos] + 1) % this.n5m2Pool.length;
                    return;
                }
            }
            if (this.isHover(V_WIDTH / 2 - 120, 228, 240, 42)) {
                let exact = 0, near = 0;
                const sUsed = [false, false, false, false], gUsed = [false, false, false, false];
                for (let i = 0; i < 4; i++) {
                    if (this.n5m2Guess[i] === this.n5m2Secret[i]) { exact++; sUsed[i] = true; gUsed[i] = true; }
                }
                for (let i = 0; i < 4; i++) {
                    if (gUsed[i]) continue;
                    for (let j = 0; j < 4; j++) {
                        if (!sUsed[j] && this.n5m2Guess[i] === this.n5m2Secret[j]) { near++; sUsed[j] = true; break; }
                    }
                }
                this.n5m2History.push({ guess: [...this.n5m2Guess], exact, near });
                if (exact === 4 || this.n5m2History.length >= this.n5m2MaxTries) {
                    if (exact === 4) {
                        this.sfx.fanfare();
                        this.setTekiAnimo('celebracion', 2.0);
                        this.guardarProgresoNivel('N5', 220, 40, 1);
                        this.asignarInsignia('INS-IGUANA-ALFA');
                        this.finalizarSesionEstimacion();
                        this.state = 'FINAL';
                    } else {
                        this.sfx.glitch();
                        this.registrarEvento('INTENTO_FALLIDO', 'N5_MICRO2', `ronda=${this.rondaNumero}|intentos=${this.n5m2History.length}`);
                        this.registrarFracasoControlado('N5', 'N5_MICRO2', 'LIMITE_INTENTOS_SECUENCIA');
                        this.manejarFalloMicrojuego('N5_MICRO2', 'LIMITE_INTENTOS_SECUENCIA');
                        this.state = this.rondaNumero >= 2 ? 'FRACASO_CONTROLADO' : 'N5_MICRO2';
                    }
                } else {
                    this.sfx.beep();
                }
            }
        }

        // =====================================================================
        // 9. AUXILIARES GRÁFICOS
        // =====================================================================
        isHover(x, y, w, h) {
            return this.mousePos.x >= x && this.mousePos.x <= x + w && this.mousePos.y >= y && this.mousePos.y <= y + h;
        }

        drawButton(x, y, w, h, text, isHover, bgColor = '#facc15', textColor = '#030914') {
            this.ctx.fillStyle = bgColor;
            this.roundRect(x, y, w, h, 10, true);
            if (isHover) {
                this.ctx.fillStyle = 'rgba(255, 255, 255, 0.22)';
                this.roundRect(x, y, w, h, 10, true);
                this.ctx.strokeStyle = '#0f172a';
                this.ctx.lineWidth = 2.4;
                this.ctx.stroke();
            } else {
                this.ctx.strokeStyle = 'rgba(15, 23, 42, 0.18)';
                this.ctx.lineWidth = 1.2;
                this.ctx.stroke();
            }
            this.ctx.fillStyle = textColor;
            this.ctx.font = 'bold 13px Montserrat, sans-serif';
            this.ctx.textAlign = 'center';
            this.ctx.fillText(text, x + w / 2, y + h / 2 + 5);
        }

        drawBlindCardOption(c, hover) {
            this.ctx.fillStyle = hover ? 'rgba(15, 23, 42, 0.94)' : 'rgba(15, 23, 42, 0.82)';
            this.roundRect(c.x, c.y, c.w, c.h, 14, true);
            this.ctx.strokeStyle = hover ? (c.color || '#facc15') : 'rgba(255, 255, 255, 0.22)';
            this.ctx.lineWidth = hover ? 2.5 : 1.2;
            this.ctx.stroke();

            this.drawTekiCardEmblem(c.x + c.w - 20, c.y + 20, 18, hover ? 'celebracion' : this.tekiAnimo, c.color || '#38bdf8');

            this.ctx.save();
            this.ctx.shadowColor = 'rgba(0, 0, 0, 0.95)';
            this.ctx.shadowBlur = 5;

            this.ctx.textAlign = 'left';
            this.ctx.font = 'bold 15px Montserrat, sans-serif';
            this.ctx.fillStyle = c.color || '#38bdf8';
            const iconTxt = c.icon ? `${c.icon}  ` : '';
            this.ctx.fillText(`${iconTxt}${c.title || c.tool || c.name}`, c.x + 22, c.y + 42);

            this.ctx.font = '13px Inter, sans-serif';
            this.ctx.fillStyle = '#f8fafc';
            this.wrapText(c.desc, c.x + 22, c.y + 78, c.w - 44, 20);
            this.ctx.restore();
        }

        clampDialogBox(x, y, w, h) {
            const cw = Math.min(w, DIALOG_SAFE_ZONE.width);
            const ch = Math.min(h, DIALOG_SAFE_ZONE.height);
            const cx = Math.max(DIALOG_SAFE_ZONE.minX, Math.min(x, DIALOG_SAFE_ZONE.maxX - cw));
            const cy = Math.max(DIALOG_SAFE_ZONE.minY, Math.min(y, DIALOG_SAFE_ZONE.maxY - ch));
            return { x: cx, y: cy, w: cw, h: ch };
        }

        drawComicBubble(x, y, w, h, header = '') {
            const box = this.clampDialogBox(x, y, w, h);
            const ctx = this.ctx;
            ctx.save();
            // Fondo transparente estilo cristal translúcido que deja lucir la escena iluminada (PLA-141 / PLA-142)
            const glassGrad = ctx.createLinearGradient(box.x, box.y, box.x, box.y + box.h);
            glassGrad.addColorStop(0, 'rgba(13, 27, 51, 0.44)');
            glassGrad.addColorStop(1, 'rgba(15, 23, 42, 0.48)');
            ctx.fillStyle = glassGrad;
            this.roundRect(box.x, box.y, box.w, box.h, 18, true);

            // Borde luminoso translúcido
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.45)';
            ctx.lineWidth = 1.6;
            ctx.stroke();

            if (header) {
                ctx.shadowColor = 'rgba(0, 0, 0, 0.95)';
                ctx.shadowBlur = 6;
                ctx.fillStyle = '#fde047';
                ctx.font = 'bold 13px Montserrat, sans-serif';
                ctx.textAlign = 'left';
                ctx.fillText(header, box.x + 24, box.y + 28);
            }
            ctx.restore();
            // Sombra robusta de texto para máxima legibilidad contra cualquier fondo
            ctx.shadowColor = 'rgba(0, 0, 0, 0.95)';
            ctx.shadowBlur = 6;
            return box;
        }

        wrapText(text, x, y, maxWidth, lineHeight) {
            const words = String(text || '').split(' ');
            let line = '';
            for (let n = 0; n < words.length; n++) {
                const testLine = line + words[n] + ' ';
                if (this.ctx.measureText(testLine).width > maxWidth && n > 0) {
                    this.ctx.fillText(line.trimEnd(), x, y);
                    line = words[n] + ' ';
                    y += lineHeight;
                } else {
                    line = testLine;
                }
            }
            if (line.trim().length > 0) {
                this.ctx.fillText(line.trimEnd(), x, y);
            }
            return y + lineHeight;
        }

        roundRect(x, y, w, h, r, fill = true) {
            this.ctx.beginPath();
            this.ctx.moveTo(x + r, y);
            this.ctx.lineTo(x + w - r, y);
            this.ctx.quadraticCurveTo(x + w, y, x + w, y + r);
            this.ctx.lineTo(x + w, y + h - r);
            this.ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
            this.ctx.lineTo(x + r, y + h);
            this.ctx.quadraticCurveTo(x, y + h, x, y + h - r);
            this.ctx.lineTo(x, y + r);
            this.ctx.quadraticCurveTo(x, y, x + r, y);
            this.ctx.closePath();
            if (fill) this.ctx.fill();
        }

        // =====================================================================
        // 10. MOTORES UNIVERSALES (5 MOTORES) Y MODO ARCADE (40 JUEGOS · 15 NIV.)
        // =====================================================================
        crearInstanciaMotorMicrojuego(info, nivel = 1) {
            const mj = info || MICROGAME_CATALOG[0];
            const lvl = Math.max(1, Math.min(15, Number(nivel || 1)));
            const tiempoLimite = Math.max(10, Math.round((30 - lvl * 1.15) * 10) / 10);
            const esHibrido = Boolean(mj.es_hibrido && mj.modoSecundario);
            const contextoHibrido = { lastMathResult: 3 };
            const estadoPrimario = this.crearModoEstado(mj.modoPrimario || 'grid_simon', lvl, false, mj, contextoHibrido);
            const estadoSecundario = esHibrido ? this.crearModoEstado(mj.modoSecundario, lvl, true, mj, contextoHibrido) : null;
            return {
                info: mj,
                nivel: lvl,
                motor: mj.tipo_motor,
                esHibrido,
                fase: 1,
                estadoPrimario,
                estadoSecundario,
                switchStartMs: null,
                cambioMecanicaMs: null,
                aciertos: 0,
                errores: 0,
                timeLimit: tiempoLimite,
                timeLeft: tiempoLimite,
                glitchDone: false,
                inhibicionTimer: 0,
                instruccion: estadoPrimario.instruccion || mj.mecanica_primaria
            };
        }

        crearModoEstado(modo, nivel = 1, esSecundario = false, info = null, contextoHibrido = null) {
            const diff = 1 + (nivel - 1) * 0.14;
            const distractores = Math.floor(nivel / 2);

            if (modo === 'grid_doku') {
                const base = [
                    [1, 2, 3, 4],
                    [3, 4, 1, 2],
                    [2, 1, 4, 3],
                    [4, 3, 2, 1]
                ];
                const cells = [];
                const empties = [];
                for (let r = 0; r < 4; r++) {
                    for (let c = 0; c < 4; c++) {
                        cells.push({ r, c, sol: base[r][c], val: base[r][c], fixed: true });
                    }
                }
                const indices = [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15].sort(() => Math.random() - 0.5).slice(0, 3);
                indices.forEach((idx) => {
                    cells[idx].val = 0;
                    cells[idx].fixed = false;
                    empties.push(idx);
                });
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, cells, selectedIdx: empties[0], hits: 0, goal: 3, resuelto: false, instruccion: 'Completa 3 casillas 4x4 sin repetir número por fila/región.' };
            }

            if (modo === 'grid_simon') {
                const len = Math.min(7, 3 + Math.floor((nivel + 1) / 3));
                const pattern = Array.from({ length: len }, () => Math.floor(Math.random() * 4));
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, pattern, input: [], showing: true, step: -1, stepTimer: 0, flashNode: -1, dur: Math.max(0.24, 0.52 - nivel * 0.02), resuelto: false, instruccion: `Memoriza y repite la secuencia de ${len} luces.` };
            }

            if (modo === 'grid_qwirkle') {
                const shapes = ['▲', '●', '■', '◆'];
                const colors = ['#00f2fe', '#10b981', '#f59e0b', '#ec4899'];
                const anchor = { s: shapes[Math.floor(Math.random() * 4)], c: colors[Math.floor(Math.random() * 4)] };
                const valid = { s: anchor.s, c: colors[(colors.indexOf(anchor.c) + 1) % 4], ok: true };
                const decoys = Array.from({ length: 3 }, (_, i) => ({
                    s: shapes[(shapes.indexOf(anchor.s) + i + 1) % 4],
                    c: colors[(colors.indexOf(anchor.c) + i + 1) % 4],
                    ok: false
                }));
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, anchor, tiles: [valid, ...decoys].sort(() => Math.random() - 0.5), hits: 0, goal: Math.min(4, 2 + Math.floor(nivel / 5)), resuelto: false, instruccion: 'Elige la ficha que comparte forma o color con el tablero.' };
            }

            if (modo === 'grid_tetris') {
                const pieces = [
                    { id: 'L', label: 'Pieza L', ok: true, rot: Math.floor(Math.random() * 3) + 1 },
                    { id: 'T', label: 'Pieza T', ok: false, rot: 0 },
                    { id: 'Z', label: 'Pieza Z', ok: false, rot: 1 }
                ].sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, targetRot: 0, pieces, resuelto: false, instruccion: 'Gira la Pieza L a 0° y encájala en la silueta de Tekí.' };
            }

            if (modo === 'grid_words') {
                const words = ['SOL', 'AGUA', 'RED', 'DATO', 'VIDA', 'NODO', 'TEKI', 'ECOS', 'CLIMA'];
                const word = words[(nivel + Math.floor(Math.random() * words.length)) % words.length];
                const extra = 'AEIOURLMNSTPC'.split('');
                const letters = word.split('');
                while (letters.length < Math.min(10, word.length + 3 + Math.min(3, distractores))) {
                    letters.push(extra[Math.floor(Math.random() * extra.length)]);
                }
                const tiles = letters.sort(() => Math.random() - 0.5).map((ch, idx) => ({ id: idx, ch, used: false }));
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, word, progress: 0, tiles, virusPct: 0, resuelto: false, instruccion: `Forma la palabra "${word}" antes de que avance el virus.` };
            }

            if (modo === 'grid_sliding') {
                const board = [1, 2, 3, 4, 5, 6, 7, 8, 0];
                let blank = 8, prev = -1;
                const steps = Math.min(12, 4 + Math.floor(nivel / 2));
                const adj = [[1, 3], [0, 2, 4], [1, 5], [0, 4, 6], [1, 3, 5, 7], [2, 4, 8], [3, 7], [4, 6, 8], [5, 7]];
                for (let s = 0; s < steps; s++) {
                    const opts = adj[blank].filter((n) => n !== prev);
                    const pick = opts[Math.floor(Math.random() * opts.length)];
                    [board[blank], board[pick]] = [board[pick], board[blank]];
                    prev = blank;
                    blank = pick;
                }
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, board, previewTimer: info?.codigo_microjuego === 'MJ29_PUZZLE_A_CIEGAS' ? Math.max(1.8, 3.6 - nivel * 0.1) : 0, resuelto: false, instruccion: 'Desliza piezas junto al hueco para ordenar del 1 al 8.' };
            }

            if (modo === 'grid_cups') {
                const cups = [
                    { id: 0, nombre: 'ROJO', color: '#ef4444' },
                    { id: 1, nombre: 'AZUL', color: '#38bdf8' },
                    { id: 2, nombre: 'VERDE', color: '#10b981' },
                    { id: 3, nombre: 'ORO', color: '#facc15' }
                ];
                const isCount = info?.codigo_microjuego === 'MJ10_PRIME_CUPS';
                const targetCount = isCount ? Math.min(5, Math.max(2, (contextoHibrido?.lastMathResult || 3))) : Math.min(5, 3 + Math.floor(nivel / 4));
                const seq = Array.from({ length: targetCount }, () => Math.floor(Math.random() * 4));
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, cups, seq, step: 0, isCount, targetCount, taps: 0, resuelto: false, instruccion: isCount ? `Presiona las cubetas exactamente ${targetCount} veces.` : 'Toca las cubetas en el orden de color indicado arriba.' };
            }

            if (modo === 'grid_rush') {
                return {
                    modo,
                    engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo,
                    blocks: [
                        { id: 'B1', row: 0, col: 2, dir: 'V', len: 2, color: '#f59e0b' },
                        { id: 'B2', row: 1, col: 3, dir: 'V', len: 2, color: '#38bdf8' }
                    ],
                    tekiCol: 0,
                    resuelto: false,
                    instruccion: 'Desliza los bloques que obstruyen la fila central y saca a Tekí a la derecha.'
                };
            }

            if (modo === 'grid_stack') {
                const total = Math.min(6, 4 + Math.floor(nivel / 5));
                const items = Array.from({ length: total }, (_, i) => ({ val: i + 1, placed: false })).sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, items, nextVal: 1, total, resuelto: false, instruccion: `Apila los bloques en orden ascendente del 1 al ${total}.` };
            }

            if (modo === 'grid_mastermind') {
                const pool = ['▲', '●', '■', '◆', '★'];
                const secret = Array.from({ length: 4 }, () => Math.floor(Math.random() * pool.length));
                return { modo, engine: UNIVERSAL_ENGINES.GRID_ENGINE.codigo, pool, secret, guess: [0, 1, 2, 3], history: [], maxTries: 6, resuelto: false, instruccion: 'Descifra el código de 4 símbolos.' };
            }

            if (modo === 'card_blitz_flash') {
                const syms = ['⚡', '🔬', '🧭', '🌿', '⚙️', '🔭', '💧', '🛡️'];
                const barajados = [...syms].sort(() => Math.random() - 0.5);
                const shown = barajados.slice(0, 4);
                const noMostrados = barajados.slice(4, 7);
                const target = shown[Math.floor(Math.random() * shown.length)];
                const options = [target, ...noMostrados].sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, shown, target, options, flashTimer: 2.8, resuelto: false, instruccion: 'Memoriza los 4 símbolos y elige cuál SÍ apareció en el destello.' };
            }

            if (modo === 'card_set_trio') {
                const trio = [
                    { sym: '▲', col: '#0284c7', n: 1, inSet: true },
                    { sym: '●', col: '#b45309', n: 2, inSet: true },
                    { sym: '■', col: '#047857', n: 3, inSet: true }
                ];
                const decoys = [
                    { sym: '▲', col: '#be185d', n: 2, inSet: false },
                    { sym: '●', col: '#0284c7', n: 3, inSet: false },
                    { sym: '■', col: '#b45309', n: 1, inSet: false }
                ];
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, cards: [...trio, ...decoys].sort(() => Math.random() - 0.5).map((c, idx) => ({ ...c, id: idx, selected: false })), resuelto: false, instruccion: 'Elige las 3 cartas donde símbolo, color y cantidad son todos distintos.' };
            }

            if (modo === 'card_bingo_seq') {
                const icons = ['💧', '🌱', '⚡', '🧭', '🔬', '🛡️', '🌿', '🔭', '🎯'];
                const order = [0, 1, 2, 3, 4, 5, 6, 7, 8].sort(() => Math.random() - 0.5).slice(0, 4);
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, icons, order, step: 0, previewTimer: Math.max(1.8, 3.0 - nivel * 0.08), resuelto: false, instruccion: 'Memoriza el orden 1→4 en el cartón y tócalos tras ocultarse.' };
            }

            if (modo === 'card_cortex_reflex') {
                const palette = [
                    { name: 'AZUL', hex: '#0284c7' },
                    { name: 'VERDE', hex: '#047857' },
                    { name: 'AMBAR', hex: '#b45309' },
                    { name: 'MAGENTA', hex: '#be185d' }
                ];
                const wordIdx = Math.floor(Math.random() * 4);
                const inkIdx = (wordIdx + 1 + Math.floor(Math.random() * 3)) % 4;
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, palette, word: palette[wordIdx].name, targetInk: palette[inkIdx], hits: 0, goal: Math.min(5, 3 + Math.floor(nivel / 4)), redTrapTimer: nivel >= 3 ? 1.5 : 0, nextTrapIn: 2.5, resuelto: false, instruccion: 'Pulsa el botón del COLOR DE TINTA con que está escrita la palabra (no toques en ROJO).' };
            }

            if (modo === 'card_dice_math') {
                const d1 = 1 + Math.floor(Math.random() * 6);
                const d2 = 1 + Math.floor(Math.random() * 6);
                const d3 = 1 + Math.floor(Math.random() * 4);
                const target = Math.max(2, Math.min(6, (d1 + d2) % 4 + 2));
                if (contextoHibrido) contextoHibrido.lastMathResult = target;
                const opts = [target, target + 1, Math.max(1, target - 1), target + 2].sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, dice: [d1, d2, d3], shownExpr: `${d1} + ${d2} - ${Math.max(1, d1 + d2 - target)}`, target, opts, resuelto: false, instruccion: 'Calcula el resultado de los dados y selecciona la tarjeta correcta.' };
            }

            if (modo === 'card_similo_cluedo') {
                const suspects = [
                    { id: 0, icon: '🔬', role: 'Lab', color: '#0284c7', hat: false, culprit: false, elim: false },
                    { id: 1, icon: '🌿', role: 'Campo', color: '#047857', hat: true, culprit: false, elim: false },
                    { id: 2, icon: '⚡', role: 'Redes', color: '#b45309', hat: true, culprit: true, elim: false },
                    { id: 3, icon: '📐', role: 'Taller', color: '#7e22ce', hat: false, culprit: false, elim: false },
                    { id: 4, icon: '🩺', role: 'Salud', color: '#be185d', hat: false, culprit: false, elim: false },
                    { id: 5, icon: '🧭', role: 'Campo', color: '#0369a1', hat: true, culprit: false, elim: false }
                ];
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, suspects, clue: 'PISTA: Tiene gorra/casco y su ícono es de energía (⚡). Descarta a los demás.', resuelto: false, instruccion: 'Toca y descarta a quienes NO cumplen la pista hasta dejar al responsable.' };
            }

            if (modo === 'card_match_fast') {
                const shapes = ['★', '▲', '●', '■'];
                const colors = ['#0284c7', '#047857', '#b45309', '#be185d'];
                const center = { s: shapes[Math.floor(Math.random() * 4)], c: colors[Math.floor(Math.random() * 4)] };
                const hand = [
                    { s: center.s, c: colors[(colors.indexOf(center.c) + 1) % 4], ok: true },
                    { s: shapes[(shapes.indexOf(center.s) + 1) % 4], c: colors[(colors.indexOf(center.c) + 2) % 4], ok: false },
                    { s: shapes[(shapes.indexOf(center.s) + 2) % 4], c: colors[(colors.indexOf(center.c) + 3) % 4], ok: false },
                    { s: shapes[(shapes.indexOf(center.s) + 3) % 4], c: colors[(colors.indexOf(center.c) + 2) % 4], ok: false }
                ].sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, center, hand, step: 0, goal: Math.min(5, 3 + Math.floor(nivel / 5)), resuelto: false, instruccion: 'Toca la carta de abajo que coincida en color o símbolo con la central.' };
            }

            if (modo === 'card_memory_dynamic') {
                const syms = ['🌋', '🧭', '🌿', '🔭'];
                const cards = [...syms, ...syms].map((s, idx) => ({ id: idx, sym: s, flipped: false, matched: false, decoy: false }));
                if (nivel >= 4) {
                    cards.push({ id: 8, sym: '⚡', flipped: false, matched: false, decoy: true });
                    cards.push({ id: 9, sym: '🧪', flipped: false, matched: false, decoy: true });
                }
                cards.sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, cards, open: [], lock: false, resuelto: false, instruccion: 'Empareja los 4 símbolos del ecosistema evitando distractores.' };
            }

            if (modo === 'card_halli_galli') {
                const counts = [1, 2, 1, 2].map((v) => v + (Math.random() < 0.4 ? 1 : 0));
                const total = counts.reduce((a, b) => a + b, 0);
                const opts = [total, total + 1, Math.max(2, total - 1), total + 2].sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, counts, total, opts, resuelto: false, instruccion: 'Cuenta rápidamente todos los íconos ★ y toca la suma exacta.' };
            }

            if (modo === 'card_rummy_seq') {
                const start = 2 + Math.floor(Math.random() * 4);
                const valid = [start, start + 1, start + 2];
                const hand = [...valid, start + 4, start + 6, Math.max(1, start - 2)].sort(() => Math.random() - 0.5).map((v, idx) => ({ id: idx, v, selected: false }));
                return { modo, engine: UNIVERSAL_ENGINES.CARD_ENGINE.codigo, hand, valid, resuelto: false, instruccion: 'Selecciona 3 fichas que formen una escalera numérica consecutiva.' };
            }

            if (modo === 'graph_dot_eye') {
                const goal = Math.min(6, 3 + Math.floor(nivel / 4));
                const dots = [];
                for (let i = 1; i <= goal; i++) {
                    dots.push({ id: i, num: i, target: true, hit: false, x: 120 + Math.random() * 680, y: 150 + Math.random() * 270, color: '#0284c7' });
                }
                for (let d = 0; d < 4 + distractores; d++) {
                    dots.push({ id: 100 + d, num: '·', target: false, hit: false, x: 120 + Math.random() * 680, y: 150 + Math.random() * 270, color: '#64748b' });
                }
                return { modo, engine: UNIVERSAL_ENGINES.GRAPH_ENGINE.codigo, dots, nextNum: 1, goal, resuelto: false, instruccion: `Ubica y toca los puntos luminosos en orden 1 → ${goal}.` };
            }

            if (modo === 'graph_path') {
                const path = [{ r: 1, c: 0 }, { r: 1, c: 1 }, { r: 0, c: 1 }, { r: 0, c: 2 }, { r: 1, c: 2 }, { r: 1, c: 3 }];
                return { modo, engine: UNIVERSAL_ENGINES.GRAPH_ENGINE.codigo, rows: 3, cols: 4, path, step: 0, previewTimer: Math.max(1.5, 2.8 - nivel * 0.08), resuelto: false, instruccion: 'Observa la ruta segura hacia Tekí y recórrela en orden.' };
            }

            if (modo === 'graph_connect') {
                const count = Math.min(6, 4 + Math.floor(nivel / 6));
                const nodes = Array.from({ length: count }, (_, i) => ({
                    id: i + 1,
                    x: 160 + i * (620 / Math.max(1, count - 1)),
                    y: 230 + (i % 2 === 0 ? -55 : 55),
                    connected: false
                }));
                return { modo, engine: UNIVERSAL_ENGINES.GRAPH_ENGINE.codigo, nodes, nextId: 1, total: count, resuelto: false, instruccion: `Conecta los nodos de red en secuencia 1 → ${count}.` };
            }

            if (modo === 'graph_tangram') {
                const pieces = [
                    { id: 0, sym: '▲', label: 'Triángulo', rot: 90, placed: false },
                    { id: 1, sym: '◆', label: 'Rombo', rot: 180, placed: false },
                    { id: 2, sym: '⬟', label: 'Polígono', rot: 270, placed: false }
                ];
                return { modo, engine: UNIVERSAL_ENGINES.GRAPH_ENGINE.codigo, pieces, resuelto: false, instruccion: 'Haz clic para rotar cada polígono hasta 0° y encajarlo.' };
            }

            if (modo === 'graph_board_race') {
                return { modo, engine: UNIVERSAL_ENGINES.GRAPH_ENGINE.codigo, pos: 0, goal: 5, activeCol: '#10b981', resuelto: false, instruccion: 'Pulsa el nodo iluminado en verde para avanzar hacia la meta.' };
            }

            if (modo === 'narrative_brain_box') {
                const items = [
                    { label: 'Reloj', value: '10:30' },
                    { label: 'Bandera', value: 'Verde' },
                    { label: 'Objeto Tekí', value: 'Lupa' },
                    { label: 'Árboles', value: '3' }
                ];
                const pick = items[Math.floor(Math.random() * items.length)];
                const opts = [
                    { text: `${pick.label}: ${pick.value}`, ok: true },
                    { text: `${pick.label}: Ninguno`, ok: false },
                    { text: `${pick.label}: Color Rojo`, ok: false }
                ].sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.NARRATIVE_ENGINE.codigo, items, question: `¿Qué detalle observaste sobre "${pick.label}"?`, opts, observeTimer: Math.max(3.6, 5.5 - nivel * 0.12), resuelto: false, instruccion: 'Observa la escena del patio y recuerda sus detalles.' };
            }

            if (modo === 'narrative_story_cubes') {
                const cubes = ['🌧️', '⚡', '🤝'];
                const opts = [
                    { text: 'Organizar brigada solidaria tras falla eléctrica por lluvia', ok: true },
                    { text: 'Ignorar la tormenta y apagar los sensores sin avisar', ok: false },
                    { text: 'Esperar sin coordinar comunicación comunitaria', ok: false }
                ].sort(() => Math.random() - 0.5);
                return { modo, engine: UNIVERSAL_ENGINES.NARRATIVE_ENGINE.codigo, cubes, opts, resuelto: false, instruccion: 'Conecta los 3 dados narrativos con la deducción más coherente.' };
            }

            // Default NARRATIVE_ENGINE: narrative_dilema
            const dilemaOpts = [
                { text: 'Mediar escuchando a ambas partes y repartir apoyo equitativo', ok: true },
                { text: 'Imponer sanción inmediata sin verificar los hechos', ok: false },
                { text: 'Abandonar la coordinación del grupo bajo presión', ok: false }
            ].sort(() => Math.random() - 0.5);
            const hasInhib = info?.codigo_microjuego === 'MJ38_DECISION_MILISEGUNDOS' || nivel >= 5;
            return { modo: 'narrative_dilema', engine: UNIVERSAL_ENGINES.NARRATIVE_ENGINE.codigo, texto: 'El equipo está dividido y falta poco para entregar el prototipo comunitario. ¿Cómo actúas?', opts: dilemaOpts, charPos: 0, redAlertTimer: hasInhib ? 1.4 : 0, resuelto: false, instruccion: 'Lee el dilema y elige la mediación ética (no toques durante alerta roja).' };
        }

        updateMotorInstancia(inst, dt, onFail) {
            if (!inst || inst.completado || inst.fallido) return;
            inst.timeLeft = Math.max(0, inst.timeLeft - dt);
            if (inst.timeLeft <= 0) {
                inst.fallido = true;
                if (typeof onFail === 'function') onFail('TIEMPO_AGOTADO');
                return;
            }
            if (inst.inhibicionTimer > 0) {
                inst.inhibicionTimer = Math.max(0, inst.inhibicionTimer - dt);
            }
            const sub = inst.fase === 2 && inst.estadoSecundario ? inst.estadoSecundario : inst.estadoPrimario;
            this.updateSubModo(sub, dt, inst.nivel);
        }

        updateSubModo(sub, dt, nivel) {
            if (!sub) return;
            if (sub.modo === 'grid_simon' && sub.showing) {
                sub.stepTimer += dt;
                if (sub.stepTimer >= sub.dur) {
                    sub.stepTimer = 0;
                    sub.step++;
                    if (sub.step < sub.pattern.length) {
                        sub.flashNode = sub.pattern[sub.step];
                        this.sfx.playTone(360 + sub.flashNode * 105, 'triangle', 0.12);
                    } else {
                        sub.flashNode = -1;
                        sub.showing = false;
                    }
                }
            }
            if (sub.modo === 'grid_words') {
                sub.virusPct = Math.min(100, sub.virusPct + dt * (6 + nivel * 0.8));
            }
            if (sub.modo === 'grid_sliding' && sub.previewTimer > 0) {
                sub.previewTimer = Math.max(0, sub.previewTimer - dt);
            }
            if (sub.modo === 'card_blitz_flash' && sub.flashTimer > 0) {
                sub.flashTimer = Math.max(0, sub.flashTimer - dt);
            }
            if (sub.modo === 'card_bingo_seq' && sub.previewTimer > 0) {
                sub.previewTimer = Math.max(0, sub.previewTimer - dt);
            }
            if (sub.modo === 'card_cortex_reflex') {
                if (sub.redTrapTimer > 0) {
                    sub.redTrapTimer = Math.max(0, sub.redTrapTimer - dt);
                } else if (nivel >= 3) {
                    sub.nextTrapIn = (sub.nextTrapIn || 3) - dt;
                    if (sub.nextTrapIn <= 0) {
                        sub.redTrapTimer = 1.5;
                        sub.nextTrapIn = 3.8;
                    }
                }
            }
            if (sub.modo === 'graph_path' && sub.previewTimer > 0) {
                sub.previewTimer = Math.max(0, sub.previewTimer - dt);
            }
            if (sub.modo === 'narrative_brain_box' && sub.observeTimer > 0) {
                sub.observeTimer = Math.max(0, sub.observeTimer - dt);
            }
            if (sub.modo === 'narrative_dilema') {
                sub.charPos = Math.min(200, (sub.charPos || 0) + dt * 65);
                if (sub.redAlertTimer > 0) sub.redAlertTimer = Math.max(0, sub.redAlertTimer - dt);
            }
        }

        renderMotorInstancia(inst, prefijo = 'RETO') {
            if (!inst) return;
            const ctx = this.ctx;
            const mj = inst.info;
            const esc = ESCENARIOS_VISUALES[mj.codigo_nivel] || ESCENARIOS_VISUALES.N1;
            const sub = inst.fase === 2 && inst.estadoSecundario ? inst.estadoSecundario : inst.estadoPrimario;

            ctx.save();
            ctx.textAlign = 'center';
            ctx.font = 'bold 17px Montserrat, sans-serif';
            ctx.fillStyle = esc.primario;
            const faseBadge = inst.esHibrido ? ` · ETAPA ${inst.fase} DE 2` : '';
            ctx.fillText(`${prefijo}: ${mj.nombre.toUpperCase()}${faseBadge}`, V_WIDTH / 2 - 45, 72);

            // Franja clara de instrucción legible sobre blanco
            ctx.fillStyle = '#f0fdfa';
            this.roundRect(56, 82, 696, 28, 8, true);
            ctx.strokeStyle = '#99f6e4';
            ctx.lineWidth = 1;
            ctx.stroke();

            ctx.font = 'bold 12px Inter, sans-serif';
            ctx.fillStyle = '#0f172a';
            ctx.fillText(`${sub.instruccion} · Tiempo: ${Math.ceil(inst.timeLeft)}s`, 404, 100);

            // Panel contenedor del tablero sobre fondo blanco puro
            ctx.fillStyle = '#ffffff';
            this.roundRect(56, 116, 848, 366, 16, true);
            ctx.strokeStyle = inst.inhibicionTimer > 0 ? '#dc2626' : '#cbd5e1';
            ctx.lineWidth = inst.inhibicionTimer > 0 ? 3.5 : 1.6;
            ctx.stroke();

            this.renderSubModo(sub, esc);

            if (inst.inhibicionTimer > 0) {
                ctx.fillStyle = '#dc2626';
                this.roundRect(220, 122, 520, 32, 8, true);
                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 12px Montserrat, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText(`¡PAUSA DE ALERTA (${inst.inhibicionTimer.toFixed(1)}s) — ESPERA UN INSTANTE!`, 480, 143);
            }

            if (this.microFeedback) {
                ctx.font = 'bold 12.5px Inter, sans-serif';
                ctx.fillStyle = '#b91c1c';
                ctx.textAlign = 'center';
                ctx.fillText(this.microFeedback, V_WIDTH / 2, 506);
            }
            ctx.restore();
        }

        renderSubModo(sub, esc) {
            const ctx = this.ctx;
            ctx.textAlign = 'center';

            if (sub.modo === 'grid_doku') {
                const cs = 58, sx = 230, sy = 140;
                sub.cells.forEach((cell, idx) => {
                    const x = sx + cell.c * cs + (cell.c >= 2 ? 8 : 0);
                    const y = sy + cell.r * cs + (cell.r >= 2 ? 8 : 0);
                    const sel = sub.selectedIdx === idx;
                    ctx.fillStyle = cell.fixed ? '#e2e8f0' : (sel ? '#dbeafe' : '#f8fafc');
                    this.roundRect(x, y, cs - 4, cs - 4, 8, true);
                    ctx.strokeStyle = sel ? '#d97706' : (cell.fixed ? '#94a3b8' : '#0284c7');
                    ctx.lineWidth = sel ? 2.5 : 1.4;
                    ctx.stroke();
                    ctx.font = 'bold 20px Montserrat, sans-serif';
                    ctx.fillStyle = cell.fixed ? '#475569' : '#0f172a';
                    ctx.fillText(cell.val ? String(cell.val) : '?', x + (cs - 4) / 2, y + 35);
                });
                [1, 2, 3, 4].forEach((num, i) => {
                    const bx = 560, by = 150 + i * 60;
                    this.drawButton(bx, by, 140, 44, `Colocar ${num}`, this.isHover(bx, by, 140, 44), '#0284c7', '#ffffff');
                });
                return;
            }

            if (sub.modo === 'grid_simon') {
                const cols = ['#0284c7', '#059669', '#d97706', '#7c3aed'];
                const labels = ['N', 'E', 'S', 'O'];
                for (let i = 0; i < 4; i++) {
                    const cx = 220 + i * 170, cy = 285, r = 52;
                    const lit = sub.showing ? sub.flashNode === i : sub.input.includes(i);
                    ctx.beginPath();
                    ctx.arc(cx, cy, r, 0, Math.PI * 2);
                    ctx.fillStyle = lit ? cols[i] : '#f8fafc';
                    ctx.fill();
                    ctx.lineWidth = lit ? 4 : 2.5;
                    ctx.strokeStyle = cols[i];
                    ctx.stroke();
                    ctx.fillStyle = lit ? '#ffffff' : '#0f172a';
                    ctx.font = 'bold 16px Montserrat, sans-serif';
                    ctx.fillText(labels[i], cx, cy + 6);
                }
                return;
            }

            if (sub.modo === 'grid_qwirkle') {
                ctx.fillStyle = '#f8fafc';
                this.roundRect(410, 146, 140, 90, 12, true);
                ctx.strokeStyle = sub.anchor.c;
                ctx.lineWidth = 3;
                ctx.stroke();
                ctx.font = 'bold 34px sans-serif';
                ctx.fillStyle = sub.anchor.c;
                ctx.fillText(sub.anchor.s, 480, 202);
                sub.tiles.forEach((t, i) => {
                    const x = 150 + i * 175, y = 285;
                    ctx.fillStyle = this.isHover(x, y, 135, 110) ? '#f1f5f9' : '#f8fafc';
                    this.roundRect(x, y, 135, 110, 12, true);
                    ctx.strokeStyle = this.isHover(x, y, 135, 110) ? '#d97706' : t.c;
                    ctx.lineWidth = 2.2;
                    ctx.stroke();
                    ctx.font = 'bold 34px sans-serif';
                    ctx.fillStyle = t.c;
                    ctx.fillText(t.s, x + 67, y + 66);
                    this.drawTekiCardEmblem(x + 115, y + 20, 16, this.tekiAnimo, t.c);
                });
                return;
            }

            if (sub.modo === 'grid_tetris') {
                const rotarMatriz = (coords, rot) => {
                    let cur = coords.map(([r, c]) => [r, c]);
                    for (let k = 0; k < (rot % 4); k++) {
                        cur = cur.map(([r, c]) => [c, 2 - r]);
                    }
                    return cur;
                };
                const figuras = {
                    L: [[0, 0], [1, 0], [2, 0], [2, 1]],
                    T: [[0, 0], [0, 1], [0, 2], [1, 1]],
                    Z: [[0, 0], [0, 1], [1, 1], [1, 2]]
                };
                ctx.fillStyle = '#ecfdf5';
                this.roundRect(355, 134, 250, 96, 12, true);
                ctx.strokeStyle = '#059669';
                ctx.lineWidth = 1.6;
                ctx.stroke();
                ctx.fillStyle = '#065f46';
                ctx.font = 'bold 12px Montserrat, sans-serif';
                ctx.fillText('SILUETA META: PIEZA L (0°)', 480, 154);
                figuras.L.forEach(([r, c]) => {
                    ctx.fillStyle = '#059669';
                    this.roundRect(452 + c * 18, 165 + r * 18, 16, 16, 4, true);
                });
                sub.pieces.forEach((p, i) => {
                    const x = 160 + i * 225, y = 264;
                    ctx.fillStyle = this.isHover(x, y, 185, 130) ? '#f1f5f9' : '#f8fafc';
                    this.roundRect(x, y, 185, 130, 12, true);
                    ctx.strokeStyle = this.isHover(x, y, 185, 130) ? '#d97706' : esc.primario;
                    ctx.stroke();
                    const forma = rotarMatriz(figuras[p.id] || figuras.L, p.rot);
                    forma.forEach(([r, c]) => {
                        ctx.fillStyle = p.ok ? '#0284c7' : '#d97706';
                        this.roundRect(x + 65 + c * 18, y + 20 + r * 18, 16, 16, 4, true);
                    });
                    ctx.fillStyle = '#0f172a';
                    ctx.font = 'bold 13px Montserrat, sans-serif';
                    ctx.fillText(`${p.label} · ${p.rot * 90}°`, x + 92, y + 96);
                    ctx.font = '11px Inter, sans-serif';
                    ctx.fillStyle = '#475569';
                    ctx.fillText('Toca para girar y encajar', x + 92, y + 116);
                });
                return;
            }

            if (sub.modo === 'grid_words') {
                ctx.font = 'bold 20px Montserrat, sans-serif';
                ctx.fillStyle = '#b45309';
                ctx.fillText(`PALABRA: ${sub.word.substring(0, sub.progress)}${'_'.repeat(sub.word.length - sub.progress)}`, 480, 162);
                ctx.fillStyle = '#e2e8f0';
                this.roundRect(240, 182, 480, 12, 6, true);
                ctx.fillStyle = '#dc2626';
                this.roundRect(240, 182, Math.min(480, (sub.virusPct / 100) * 480), 12, 6, true);
                const cols = Math.min(5, sub.tiles.length);
                sub.tiles.forEach((t, i) => {
                    const x = 480 - (cols * 76) / 2 + (i % cols) * 76;
                    const y = 230 + Math.floor(i / cols) * 86;
                    ctx.fillStyle = t.used ? '#dcfce7' : (this.isHover(x, y, 64, 68) ? '#f1f5f9' : '#f8fafc');
                    this.roundRect(x, y, 64, 68, 10, true);
                    ctx.strokeStyle = t.used ? '#059669' : (this.isHover(x, y, 64, 68) ? '#d97706' : '#0284c7');
                    ctx.stroke();
                    ctx.fillStyle = t.used ? '#065f46' : '#0f172a';
                    ctx.font = 'bold 24px Montserrat, sans-serif';
                    ctx.fillText(t.ch, x + 32, y + 43);
                });
                return;
            }

            if (sub.modo === 'grid_sliding') {
                const cs = 84, sx = 354, sy = 152;
                sub.board.forEach((val, idx) => {
                    const x = sx + (idx % 3) * (cs + 6), y = sy + Math.floor(idx / 3) * (cs + 6);
                    const enSuLugar = val !== 0 && val === idx + 1;
                    ctx.fillStyle = val === 0 ? '#e2e8f0' : (enSuLugar ? '#dcfce7' : '#f8fafc');
                    this.roundRect(x, y, cs, cs, 10, true);
                    ctx.strokeStyle = val === 0 ? '#cbd5e1' : (this.isHover(x, y, cs, cs) ? '#d97706' : (enSuLugar ? '#059669' : esc.primario));
                    ctx.stroke();
                    if (val !== 0) {
                        ctx.fillStyle = '#0f172a';
                        ctx.font = 'bold 26px Montserrat, sans-serif';
                        ctx.fillText(String(val), x + cs / 2, y + 51);
                    }
                });
                return;
            }

            if (sub.modo === 'grid_cups') {
                ctx.font = 'bold 14px Montserrat, sans-serif';
                ctx.fillStyle = '#0f172a';
                if (sub.isCount) {
                    ctx.fillText(`Toques realizados: ${sub.taps} / ${sub.targetCount}`, 480, 175);
                } else {
                    const seqNames = sub.seq.map((id, idx) => (idx < sub.step ? '✓' : sub.cups[id].nombre)).join('  →  ');
                    ctx.fillText(`Secuencia: ${seqNames}`, 480, 175);
                }
                sub.cups.forEach((c, i) => {
                    const x = 135 + i * 180, y = 235;
                    ctx.fillStyle = c.color;
                    this.roundRect(x, y, 140, 130, 14, true);
                    ctx.strokeStyle = this.isHover(x, y, 140, 130) ? '#0f172a' : 'rgba(15,23,42,0.28)';
                    ctx.lineWidth = this.isHover(x, y, 140, 130) ? 3 : 1.6;
                    ctx.stroke();
                    ctx.fillStyle = '#0f172a';
                    ctx.font = 'bold 16px Montserrat, sans-serif';
                    ctx.fillText(c.nombre, x + 70, y + 72);
                });
                return;
            }

            if (sub.modo === 'grid_rush') {
                const cs = 72, sx = 336, sy = 148;
                for (let r = 0; r < 4; r++) {
                    for (let c = 0; c < 4; c++) {
                        ctx.fillStyle = r === 1 ? '#dcfce7' : '#f1f5f9';
                        this.roundRect(sx + c * cs, sy + r * cs, cs - 4, cs - 4, 8, true);
                        ctx.strokeStyle = '#cbd5e1';
                        ctx.lineWidth = 1;
                        ctx.stroke();
                    }
                }
                ctx.fillStyle = '#047857';
                ctx.font = 'bold 11px Montserrat, sans-serif';
                ctx.fillText('SALIDA →', sx + 4 * cs + 36, sy + cs * 1.5 + 4);
                // Bloque de Tekí en fila 1
                const tx = sx + sub.tekiCol * cs;
                ctx.fillStyle = '#10b981';
                this.roundRect(tx + 4, sy + cs + 4, cs - 12, cs - 12, 10, true);
                ctx.fillStyle = '#030914';
                ctx.font = 'bold 12px Montserrat, sans-serif';
                ctx.fillText('TEKÍ →', tx + cs / 2 - 2, sy + cs * 1.5 + 3);
                // Bloques obstáculos con indicador vertical
                sub.blocks.forEach((b) => {
                    const bx = sx + b.col * cs, by = sy + b.row * cs;
                    ctx.fillStyle = b.color;
                    this.roundRect(bx + 4, by + 4, cs - 12, cs * b.len - 12, 10, true);
                    ctx.fillStyle = '#030914';
                    ctx.font = 'bold 11px Inter, sans-serif';
                    ctx.fillText('↕ MOVER', bx + cs / 2 - 2, by + cs);
                });
                return;
            }

            if (sub.modo === 'grid_stack') {
                ctx.font = 'bold 14px Montserrat, sans-serif';
                ctx.fillStyle = '#0369a1';
                ctx.fillText(`Siguiente bloque requerido: #${sub.nextVal}`, 480, 168);
                sub.items.forEach((it, i) => {
                    const x = 120 + i * 124, y = 245;
                    ctx.fillStyle = it.placed ? '#dcfce7' : (this.isHover(x, y, 104, 110) ? '#f1f5f9' : '#f8fafc');
                    this.roundRect(x, y, 104, 110, 12, true);
                    ctx.strokeStyle = it.placed ? '#059669' : (this.isHover(x, y, 104, 110) ? '#d97706' : esc.primario);
                    ctx.stroke();
                    ctx.fillStyle = it.placed ? '#065f46' : '#0f172a';
                    ctx.font = 'bold 26px Montserrat, sans-serif';
                    ctx.fillText(String(it.val), x + 52, y + 64);
                });
                return;
            }

            if (sub.modo === 'grid_mastermind') {
                const slotW = 76, gap = 18, sx = V_WIDTH / 2 - (4 * slotW + 3 * gap) / 2;
                sub.guess.forEach((symIdx, pos) => {
                    const x = sx + pos * (slotW + gap), y = 148;
                    ctx.fillStyle = this.isHover(x, y, slotW, 74) ? '#fef3c7' : '#f8fafc';
                    this.roundRect(x, y, slotW, 74, 12, true);
                    ctx.strokeStyle = this.isHover(x, y, slotW, 74) ? '#d97706' : esc.primario;
                    ctx.stroke();
                    ctx.font = 'bold 30px sans-serif';
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(sub.pool[symIdx], x + slotW / 2, y + 48);
                });
                this.drawButton(V_WIDTH / 2 - 110, 238, 220, 38, 'PROBAR CÓDIGO', this.isHover(V_WIDTH / 2 - 110, 238, 220, 38), '#10b981', '#030914');
                sub.history.slice(-3).forEach((h, i) => {
                    const hy = 294 + i * 36;
                    ctx.fillStyle = '#f1f5f9';
                    this.roundRect(250, hy, 460, 28, 6, true);
                    ctx.fillStyle = '#0f172a';
                    ctx.font = 'bold 12px Inter, sans-serif';
                    ctx.fillText(`${h.guess.map((g) => sub.pool[g]).join(' ')}  ·  Exactos: ${h.exact}  ·  Otro lugar: ${h.near}`, 480, hy + 19);
                });
                return;
            }

            if (sub.modo === 'card_blitz_flash') {
                if (sub.flashTimer > 0) {
                    ctx.fillStyle = '#b45309';
                    ctx.font = 'bold 15px Montserrat, sans-serif';
                    ctx.fillText(`MEMORIZA ESTAS 4 CARTAS (${sub.flashTimer.toFixed(1)}s)`, 480, 178);
                    sub.shown.forEach((sym, i) => {
                        const x = 175 + i * 160, y = 225;
                        ctx.fillStyle = '#e0f2fe';
                        this.roundRect(x, y, 120, 140, 14, true);
                        ctx.strokeStyle = '#0284c7';
                        ctx.stroke();
                        ctx.font = '44px sans-serif';
                        ctx.fillStyle = '#0f172a';
                        ctx.fillText(sym, x + 60, y + 86);
                    });
                } else {
                    ctx.fillStyle = '#0369a1';
                    ctx.font = 'bold 16px Montserrat, sans-serif';
                    ctx.fillText('¿CUÁL DE ESTOS SÍMBOLOS SÍ ESTUVO EN EL DESTELLO?', 480, 178);
                    sub.options.forEach((sym, i) => {
                        const x = 175 + i * 160, y = 225;
                        ctx.fillStyle = this.isHover(x, y, 120, 140) ? '#f1f5f9' : '#f8fafc';
                        this.roundRect(x, y, 120, 140, 14, true);
                        ctx.strokeStyle = this.isHover(x, y, 120, 140) ? '#d97706' : '#0284c7';
                        ctx.stroke();
                        ctx.font = '44px sans-serif';
                        ctx.fillStyle = '#0f172a';
                        ctx.fillText(sym, x + 60, y + 86);
                    });
                }
                return;
            }

            if (sub.modo === 'card_set_trio') {
                sub.cards.forEach((c, i) => {
                    const x = 190 + (i % 3) * 200, y = 152 + Math.floor(i / 3) * 150;
                    ctx.fillStyle = c.selected ? '#fef3c7' : (this.isHover(x, y, 170, 124) ? '#f1f5f9' : '#f8fafc');
                    this.roundRect(x, y, 170, 124, 12, true);
                    ctx.strokeStyle = c.selected ? '#d97706' : c.col;
                    ctx.lineWidth = c.selected ? 3 : 1.8;
                    ctx.stroke();
                    ctx.fillStyle = c.col;
                    ctx.font = 'bold 26px sans-serif';
                    ctx.fillText(c.sym.repeat(c.n), x + 85, y + 74);
                    this.drawTekiCardEmblem(x + 150, y + 20, 16, c.selected ? 'celebracion' : this.tekiAnimo, c.col);
                });
                return;
            }

            if (sub.modo === 'card_bingo_seq') {
                for (let i = 0; i < 9; i++) {
                    const x = 315 + (i % 3) * 114, y = 140 + Math.floor(i / 3) * 108;
                    const ordIdx = sub.order.indexOf(i);
                    const done = ordIdx >= 0 && ordIdx < sub.step;
                    ctx.fillStyle = done ? '#dcfce7' : (this.isHover(x, y, 100, 94) ? '#f1f5f9' : '#f8fafc');
                    this.roundRect(x, y, 100, 94, 12, true);
                    ctx.strokeStyle = done ? '#059669' : (this.isHover(x, y, 100, 94) ? '#d97706' : esc.primario);
                    ctx.stroke();
                    ctx.font = '30px sans-serif';
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(sub.icons[i], x + 50, y + 54);
                    if (sub.previewTimer > 0 && ordIdx >= 0) {
                        ctx.font = 'bold 14px Montserrat, sans-serif';
                        ctx.fillStyle = '#b45309';
                        ctx.fillText(`#${ordIdx + 1}`, x + 50, y + 82);
                    }
                }
                return;
            }

            if (sub.modo === 'card_cortex_reflex') {
                if (sub.redTrapTimer > 0) {
                    ctx.fillStyle = '#fee2e2';
                    this.roundRect(70, 126, 820, 340, 14, true);
                    ctx.strokeStyle = '#dc2626';
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.fillStyle = '#991b1b';
                    ctx.font = 'bold 24px Montserrat, sans-serif';
                    ctx.fillText(`¡FONDO ROJO! NO TOQUES NADA (${sub.redTrapTimer.toFixed(1)}s)`, 480, 220);
                } else {
                    ctx.font = 'bold 42px Montserrat, sans-serif';
                    ctx.fillStyle = sub.targetInk.hex;
                    ctx.fillText(sub.word, 480, 215);
                    ctx.font = 'bold 12.5px Inter, sans-serif';
                    ctx.fillStyle = '#334155';
                    ctx.fillText(`Aciertos: ${sub.hits} / ${sub.goal}`, 480, 248);
                }
                sub.palette.forEach((p, i) => {
                    const x = 140 + i * 175, y = 295;
                    this.drawButton(x, y, 145, 56, p.name, this.isHover(x, y, 145, 56), p.hex, '#ffffff');
                });
                return;
            }

            if (sub.modo === 'card_dice_math') {
                ctx.fillStyle = '#0f172a';
                ctx.font = 'bold 26px Montserrat, sans-serif';
                ctx.fillText(`OPERACIÓN: ${sub.shownExpr} = ?`, 480, 200);
                sub.opts.forEach((v, i) => {
                    const x = 160 + i * 165, y = 280;
                    this.drawButton(x, y, 130, 74, String(v), this.isHover(x, y, 130, 74), '#0284c7', '#ffffff');
                });
                return;
            }

            if (sub.modo === 'card_similo_cluedo') {
                ctx.fillStyle = '#b45309';
                ctx.font = 'bold 14px Montserrat, sans-serif';
                ctx.fillText(sub.clue, 480, 155);
                sub.suspects.forEach((s, i) => {
                    const x = 100 + i * 130, y = 205;
                    ctx.fillStyle = s.elim ? '#fee2e2' : (this.isHover(x, y, 112, 165) ? '#f1f5f9' : '#f8fafc');
                    this.roundRect(x, y, 112, 165, 12, true);
                    ctx.strokeStyle = s.elim ? '#dc2626' : s.color;
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.font = '34px sans-serif';
                    ctx.fillStyle = s.elim ? '#dc2626' : '#0f172a';
                    ctx.fillText(s.elim ? '✖' : s.icon, x + 56, y + 72);
                    ctx.font = 'bold 12px Inter, sans-serif';
                    ctx.fillStyle = s.color;
                    ctx.fillText(s.role, x + 56, y + 114);
                    ctx.font = '10.5px Inter, sans-serif';
                    ctx.fillStyle = '#475569';
                    ctx.fillText(s.hat ? 'Con casco' : 'Sin casco', x + 56, y + 138);
                });
                return;
            }

            if (sub.modo === 'card_match_fast') {
                ctx.fillStyle = '#f8fafc';
                this.roundRect(415, 145, 130, 100, 12, true);
                ctx.strokeStyle = sub.center.c;
                ctx.lineWidth = 3;
                ctx.stroke();
                ctx.font = '38px sans-serif';
                ctx.fillStyle = sub.center.c;
                ctx.fillText(sub.center.s, 480, 208);
                ctx.font = 'bold 12.5px Inter, sans-serif';
                ctx.fillStyle = '#334155';
                ctx.fillText(`Avance: ${sub.step} / ${sub.goal}`, 480, 266);
                sub.hand.forEach((c, i) => {
                    const x = 150 + i * 175, y = 290;
                    ctx.fillStyle = this.isHover(x, y, 135, 110) ? '#f1f5f9' : '#f8fafc';
                    this.roundRect(x, y, 135, 110, 12, true);
                    ctx.strokeStyle = c.c;
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.font = '34px sans-serif';
                    ctx.fillStyle = c.c;
                    ctx.fillText(c.s, x + 67, y + 66);
                });
                return;
            }

            if (sub.modo === 'card_memory_dynamic') {
                const cols = sub.cards.length > 8 ? 5 : 4;
                const w = cols === 5 ? 116 : 132, h = 120, gap = 16;
                const sx = V_WIDTH / 2 - (cols * w + (cols - 1) * gap) / 2, sy = 152;
                sub.cards.forEach((c, idx) => {
                    const x = sx + (idx % cols) * (w + gap), y = sy + Math.floor(idx / cols) * (h + gap);
                    ctx.fillStyle = c.matched ? '#dcfce7' : (c.flipped ? '#f3e8ff' : '#f8fafc');
                    this.roundRect(x, y, w, h, 12, true);
                    ctx.strokeStyle = c.matched ? '#059669' : (c.flipped ? '#7e22ce' : esc.primario);
                    ctx.stroke();
                    ctx.font = c.flipped || c.matched ? '34px sans-serif' : 'bold 22px Montserrat, sans-serif';
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(c.flipped || c.matched ? c.sym : '?', x + w / 2, y + h / 2 + 12);
                });
                return;
            }

            if (sub.modo === 'card_halli_galli') {
                sub.counts.forEach((cnt, i) => {
                    const x = 155 + i * 170, y = 165;
                    ctx.fillStyle = '#f8fafc';
                    this.roundRect(x, y, 135, 110, 12, true);
                    ctx.strokeStyle = '#d97706';
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.fillStyle = '#b45309';
                    ctx.font = '28px sans-serif';
                    ctx.fillText('★'.repeat(cnt), x + 67, y + 66);
                });
                sub.opts.forEach((v, i) => {
                    const x = 160 + i * 165, y = 325;
                    this.drawButton(x, y, 130, 56, `Total: ${v}`, this.isHover(x, y, 130, 56), '#dc2626', '#ffffff');
                });
                return;
            }

            if (sub.modo === 'card_rummy_seq') {
                sub.hand.forEach((t, i) => {
                    const x = 140 + i * 116, y = 240;
                    ctx.fillStyle = t.selected ? '#dcfce7' : (this.isHover(x, y, 96, 110) ? '#f1f5f9' : '#f8fafc');
                    this.roundRect(x, y, 96, 110, 12, true);
                    ctx.strokeStyle = t.selected ? '#059669' : '#d97706';
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.fillStyle = '#0f172a';
                    ctx.font = 'bold 28px Montserrat, sans-serif';
                    ctx.fillText(String(t.v), x + 48, y + 66);
                });
                return;
            }

            if (sub.modo === 'graph_dot_eye') {
                sub.dots.forEach((d) => {
                    if (d.hit) return;
                    ctx.beginPath();
                    ctx.arc(d.x, d.y, d.target ? 22 : 16, 0, Math.PI * 2);
                    ctx.fillStyle = d.target ? '#e0f2fe' : '#e2e8f0';
                    ctx.fill();
                    ctx.strokeStyle = d.color;
                    ctx.lineWidth = 2.4;
                    ctx.stroke();
                    ctx.fillStyle = '#0f172a';
                    ctx.font = 'bold 14px Montserrat, sans-serif';
                    ctx.fillText(String(d.num), d.x, d.y + 5);
                });
                return;
            }

            if (sub.modo === 'graph_path') {
                const cs = 84, sx = 305, sy = 165;
                for (let r = 0; r < sub.rows; r++) {
                    for (let c = 0; c < sub.cols; c++) {
                        const x = sx + c * (cs + 8), y = sy + r * (cs + 8);
                        const pIdx = sub.path.findIndex((p) => p.r === r && p.c === c);
                        const visited = pIdx >= 0 && pIdx < sub.step;
                        const reveal = sub.previewTimer > 0 && pIdx >= 0;
                        ctx.fillStyle = visited ? '#dcfce7' : (reveal ? '#e0f2fe' : '#f8fafc');
                        this.roundRect(x, y, cs, cs, 10, true);
                        ctx.strokeStyle = visited || reveal ? '#059669' : '#cbd5e1';
                        ctx.lineWidth = 1.6;
                        ctx.stroke();
                        if (r === 1 && c === 3) {
                            ctx.fillStyle = '#b45309';
                            ctx.font = 'bold 12px Montserrat, sans-serif';
                            ctx.fillText('TEKÍ', x + cs / 2, y + cs / 2 + 4);
                        }
                    }
                }
                return;
            }

            if (sub.modo === 'graph_connect') {
                const conn = sub.nodes.filter((n) => n.connected);
                if (conn.length >= 2) {
                    ctx.strokeStyle = '#7e22ce';
                    ctx.lineWidth = 4;
                    ctx.beginPath();
                    ctx.moveTo(conn[0].x, conn[0].y);
                    for (let k = 1; k < conn.length; k++) ctx.lineTo(conn[k].x, conn[k].y);
                    ctx.stroke();
                }
                sub.nodes.forEach((n) => {
                    ctx.beginPath();
                    ctx.arc(n.x, n.y, 34, 0, Math.PI * 2);
                    ctx.fillStyle = n.connected ? '#059669' : '#f8fafc';
                    ctx.fill();
                    ctx.strokeStyle = n.connected ? '#d97706' : esc.primario;
                    ctx.lineWidth = 2.5;
                    ctx.stroke();
                    ctx.fillStyle = n.connected ? '#ffffff' : '#0f172a';
                    ctx.font = 'bold 18px Montserrat, sans-serif';
                    ctx.fillText(String(n.id), n.x, n.y + 6);
                });
                return;
            }

            if (sub.modo === 'graph_tangram') {
                sub.pieces.forEach((p, i) => {
                    const x = 185 + i * 210, y = 215;
                    ctx.fillStyle = p.placed ? '#dcfce7' : (this.isHover(x, y, 165, 165) ? '#f1f5f9' : '#f8fafc');
                    this.roundRect(x, y, 165, 165, 14, true);
                    ctx.strokeStyle = p.placed ? '#059669' : (p.rot === 0 ? '#d97706' : esc.primario);
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.fillStyle = '#0f172a';
                    ctx.font = '40px sans-serif';
                    ctx.fillText(p.sym, x + 82, y + 72);
                    ctx.font = 'bold 13px Inter, sans-serif';
                    ctx.fillStyle = p.placed ? '#065f46' : '#b45309';
                    ctx.fillText(p.placed ? 'ENCAJADA ✓' : `${p.label} (${p.rot}°)`, x + 82, y + 124);
                });
                return;
            }

            if (sub.modo === 'graph_board_race') {
                for (let s = 0; s <= sub.goal; s++) {
                    const x = 145 + s * 130, y = 240;
                    ctx.beginPath();
                    ctx.arc(x, y, 28, 0, Math.PI * 2);
                    ctx.fillStyle = s <= sub.pos ? '#059669' : '#f8fafc';
                    ctx.fill();
                    ctx.strokeStyle = '#d97706';
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.fillStyle = s <= sub.pos ? '#ffffff' : '#0f172a';
                    ctx.font = 'bold 14px Montserrat, sans-serif';
                    ctx.fillText(s === sub.goal ? 'META' : String(s), x, y + 5);
                }
                this.drawButton(380, 340, 200, 54, '⚡ IMPULSO VERDE', this.isHover(380, 340, 200, 54), '#10b981', '#030914');
                return;
            }

            if (sub.modo === 'narrative_brain_box') {
                if (sub.observeTimer > 0) {
                    ctx.fillStyle = '#b45309';
                    ctx.font = 'bold 15px Montserrat, sans-serif';
                    ctx.fillText(`OBSERVA LA ESCENA (${sub.observeTimer.toFixed(1)}s)`, 480, 168);
                    sub.items.forEach((it, i) => {
                        const x = 135 + i * 180, y = 215;
                        ctx.fillStyle = '#f8fafc';
                        this.roundRect(x, y, 155, 110, 12, true);
                        ctx.strokeStyle = '#0284c7';
                        ctx.lineWidth = 2;
                        ctx.stroke();
                        ctx.fillStyle = '#475569';
                        ctx.font = 'bold 12px Inter, sans-serif';
                        ctx.fillText(it.label, x + 77, y + 42);
                        ctx.fillStyle = '#0f172a';
                        ctx.font = 'bold 18px Montserrat, sans-serif';
                        ctx.fillText(it.value, x + 77, y + 76);
                    });
                } else {
                    ctx.fillStyle = '#0369a1';
                    ctx.font = 'bold 16px Montserrat, sans-serif';
                    ctx.fillText(sub.question, 480, 175);
                    sub.opts.forEach((o, i) => {
                        const x = 180, y = 215 + i * 74;
                        this.drawButton(x, y, 600, 54, o.text, this.isHover(x, y, 600, 54), '#22c55e', '#030914');
                    });
                }
                return;
            }

            if (sub.modo === 'narrative_story_cubes') {
                ctx.fillStyle = '#b45309';
                ctx.font = 'bold 15px Montserrat, sans-serif';
                ctx.fillText('DADOS NARRATIVOS:', 480, 160);
                sub.cubes.forEach((ic, i) => {
                    const x = 320 + i * 120, y = 178;
                    ctx.fillStyle = '#f8fafc';
                    this.roundRect(x, y, 86, 70, 12, true);
                    ctx.strokeStyle = '#0284c7';
                    ctx.lineWidth = 2;
                    ctx.stroke();
                    ctx.font = '32px sans-serif';
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(ic, x + 43, y + 48);
                });
                sub.opts.forEach((o, i) => {
                    const x = 140, y = 272 + i * 64;
                    this.drawButton(x, y, 680, 48, o.text, this.isHover(x, y, 680, 48), '#0284c7', '#ffffff');
                });
                return;
            }

            // narrative_dilema
            const visibleTxt = sub.texto.substring(0, Math.floor(sub.charPos || sub.texto.length));
            ctx.fillStyle = sub.redAlertTimer > 0 ? '#dc2626' : '#0f172a';
            ctx.font = 'bold 14.5px Inter, sans-serif';
            this.wrapText(visibleTxt, 120, 170, 720, 22);
            if (sub.redAlertTimer > 0) {
                ctx.fillStyle = '#dc2626';
                ctx.font = 'bold 13px Montserrat, sans-serif';
                ctx.fillText(`! ALERTA DE PAUSA (${sub.redAlertTimer.toFixed(1)}s) — ESPERA !`, 480, 232);
            }
            sub.opts.forEach((o, i) => {
                const x = 140, y = 255 + i * 68;
                this.drawButton(x, y, 680, 50, o.text, this.isHover(x, y, 680, 50), sub.redAlertTimer > 0 ? '#dc2626' : '#facc15', sub.redAlertTimer > 0 ? '#ffffff' : '#030914');
            });
        }

        handleMotorInstanciaClick(inst, x, y, onWin, onFail) {
            if (!inst || inst.completado || inst.fallido) return;
            const sub = inst.fase === 2 && inst.estadoSecundario ? inst.estadoSecundario : inst.estadoPrimario;

            if (inst.fase === 2 && inst.esHibrido && inst.switchStartMs && inst.cambioMecanicaMs === null) {
                inst.cambioMecanicaMs = Math.max(1, Math.round(performance.now() - inst.switchStartMs));
                if (this.arcadeSession) {
                    this.arcadeSession.cambioMecanicaMs = inst.cambioMecanicaMs;
                }
                this.enviarTelemetriaUnificada({
                    microjuego_id: inst.info.codigo_microjuego,
                    accion: 'CAMBIO_MECANICA',
                    nivel_actual: inst.nivel,
                    tiempo_delta_ms: inst.cambioMecanicaMs,
                    cambio_mecanica_ms: inst.cambioMecanicaMs,
                    dato: `${inst.info.mecanica_primaria}->${inst.info.mecanica_secundaria}`
                });
            }

            if (inst.inhibicionTimer > 0) {
                inst.errores++;
                this.sfx.glitch();
                this.setTekiAnimo('alerta', 1.4);
                this.microFeedback = '¡Penalización por tocar durante alerta roja!';
                return;
            }

            const onHit = () => {
                inst.aciertos++;
                this.sfx.beep();
                this.setTekiAnimo('celebracion', 0.9);
            };
            const onMistake = (msg) => {
                inst.errores++;
                this.sfx.glitch();
                this.setTekiAnimo('alerta', 1.3);
                this.microFeedback = msg || 'Error de precisión. ¡Intenta de nuevo!';
                if (inst.errores >= 10 && typeof onFail === 'function') {
                    inst.fallido = true;
                    onFail('LIMITE_ERRORES');
                }
            };
            const onSolved = () => {
                if (inst.esHibrido && inst.fase === 1 && inst.estadoSecundario) {
                    inst.fase = 2;
                    inst.switchStartMs = performance.now();
                    this.transicionRetoTimer = 1.4;
                    this.transicionRetoTexto = `⚡ CAMBIO DE MECÁNICA → ${inst.info.mecanica_secundaria || 'Fase 2'}`;
                    this.microFeedback = `¡Fase 1 lista! Cambiando a ${inst.info.mecanica_secundaria}`;
                    this.sfx.select();
                    if (this.arcadeSession) {
                        this.arcadeSession.faseHibrida = 2;
                        this.arcadeSession.cambioMecanicaInicioMs = inst.switchStartMs;
                    }
                } else {
                    inst.completado = true;
                    if (typeof onWin === 'function') onWin();
                }
            };

            this.handleSubModoClick(sub, x, y, onHit, onMistake, onSolved);
        }

        handleSubModoClick(sub, x, y, onHit, onMistake, onSolved) {
            if (!sub || sub.resuelto) return;

            if (sub.modo === 'grid_doku') {
                const cs = 58, sx = 230, sy = 140;
                sub.cells.forEach((cell, idx) => {
                    const cx = sx + cell.c * cs + (cell.c >= 2 ? 8 : 0);
                    const cy = sy + cell.r * cs + (cell.r >= 2 ? 8 : 0);
                    if (!cell.fixed && this.isHover(cx, cy, cs - 4, cs - 4)) {
                        sub.selectedIdx = idx;
                        this.sfx.click();
                    }
                });
                [1, 2, 3, 4].forEach((num, i) => {
                    const bx = 560, by = 150 + i * 60;
                    if (this.isHover(bx, by, 140, 44)) {
                        const target = sub.cells[sub.selectedIdx];
                        if (target && !target.fixed) {
                            if (num === target.sol) {
                                target.val = num;
                                target.fixed = true;
                                sub.hits++;
                                onHit();
                                const nextEmpty = sub.cells.findIndex((c) => !c.fixed);
                                if (nextEmpty >= 0) sub.selectedIdx = nextEmpty;
                                if (sub.hits >= sub.goal) { sub.resuelto = true; onSolved(); }
                            } else {
                                onMistake('Número repetido en fila o región.');
                            }
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'grid_simon') {
                if (sub.showing) return;
                for (let i = 0; i < 4; i++) {
                    const cx = 220 + i * 170, cy = 285;
                    if (Math.hypot(x - cx, y - cy) <= 52) {
                        const pos = sub.input.length;
                        sub.input.push(i);
                        if (i !== sub.pattern[pos]) {
                            sub.input = [];
                            sub.showing = true;
                            sub.step = -1;
                            onMistake('Secuencia incorrecta. Observa de nuevo.');
                            return;
                        }
                        onHit();
                        if (sub.input.length === sub.pattern.length) { sub.resuelto = true; onSolved(); }
                        return;
                    }
                }
                return;
            }

            if (sub.modo === 'grid_qwirkle') {
                sub.tiles.forEach((t, i) => {
                    if (this.isHover(150 + i * 175, 285, 135, 110)) {
                        if (t.ok) {
                            sub.hits++;
                            onHit();
                            if (sub.hits >= sub.goal) { sub.resuelto = true; onSolved(); }
                            else {
                                const nxt = this.crearModoEstado('grid_qwirkle', 1);
                                sub.anchor = nxt.anchor;
                                sub.tiles = nxt.tiles;
                            }
                        } else {
                            onMistake('La ficha no coincide ni en forma ni en color.');
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'grid_tetris') {
                sub.pieces.forEach((p, i) => {
                    if (this.isHover(160 + i * 225, 264, 185, 130)) {
                        if (!p.ok) { onMistake('Esa pieza no coincide con la silueta L.'); return; }
                        p.rot = (p.rot + 1) % 4;
                        onHit();
                        if (p.rot === 0) { sub.resuelto = true; onSolved(); }
                    }
                });
                return;
            }

            if (sub.modo === 'grid_words') {
                const cols = Math.min(5, sub.tiles.length);
                sub.tiles.forEach((t, i) => {
                    const tx = 480 - (cols * 76) / 2 + (i % cols) * 76;
                    const ty = 230 + Math.floor(i / cols) * 86;
                    if (!t.used && this.isHover(tx, ty, 64, 68)) {
                        if (t.ch === sub.word[sub.progress]) {
                            t.used = true;
                            sub.progress++;
                            onHit();
                            if (sub.progress >= sub.word.length) { sub.resuelto = true; onSolved(); }
                        } else {
                            onMistake(`Se esperaba la letra "${sub.word[sub.progress]}".`);
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'grid_sliding') {
                const cs = 84, sx = 354, sy = 152;
                const blank = sub.board.indexOf(0);
                const br = Math.floor(blank / 3), bc = blank % 3;
                for (let idx = 0; idx < 9; idx++) {
                    const r = Math.floor(idx / 3), c = idx % 3;
                    if (this.isHover(sx + c * (cs + 6), sy + r * (cs + 6), cs, cs)) {
                        if (Math.abs(r - br) + Math.abs(c - bc) === 1) {
                            [sub.board[blank], sub.board[idx]] = [sub.board[idx], sub.board[blank]];
                            onHit();
                            if (sub.board.every((v, k) => k === 8 ? v === 0 : v === k + 1)) {
                                sub.resuelto = true; onSolved();
                            }
                        }
                        return;
                    }
                }
                return;
            }

            if (sub.modo === 'grid_cups') {
                sub.cups.forEach((c, i) => {
                    if (this.isHover(135 + i * 180, 235, 140, 130)) {
                        if (sub.isCount) {
                            sub.taps++;
                            onHit();
                            if (sub.taps >= sub.targetCount) { sub.resuelto = true; onSolved(); }
                        } else if (i === sub.seq[sub.step]) {
                            sub.step++;
                            onHit();
                            if (sub.step >= sub.seq.length) { sub.resuelto = true; onSolved(); }
                        } else {
                            onMistake('Color equivocado en la secuencia Speed Cups.');
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'grid_rush') {
                const cs = 72, sx = 336, sy = 148;
                sub.blocks.forEach((b) => {
                    if (this.isHover(sx + b.col * cs, sy + b.row * cs, cs, cs * b.len)) {
                        b.row = b.row === 0 ? 2 : 0;
                        onHit();
                    }
                });
                if (this.isHover(sx + sub.tekiCol * cs, sy + cs, cs, cs)) {
                    const blocked = sub.blocks.some((b) => b.row <= 1 && b.row + b.len > 1 && b.col > sub.tekiCol);
                    if (!blocked) {
                        sub.tekiCol = 3;
                        onHit();
                        sub.resuelto = true;
                        onSolved();
                    } else {
                        onMistake('Primero mueve los bloques que bloquean la fila central.');
                    }
                }
                return;
            }

            if (sub.modo === 'grid_stack') {
                sub.items.forEach((it, i) => {
                    if (!it.placed && this.isHover(120 + i * 124, 245, 104, 110)) {
                        if (it.val === sub.nextVal) {
                            it.placed = true;
                            sub.nextVal++;
                            onHit();
                            if (sub.nextVal > sub.total) { sub.resuelto = true; onSolved(); }
                        } else {
                            onMistake(`Debes apilar primero el bloque #${sub.nextVal}.`);
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'grid_mastermind') {
                const slotW = 76, gap = 18, sx = V_WIDTH / 2 - (4 * slotW + 3 * gap) / 2;
                for (let pos = 0; pos < 4; pos++) {
                    if (this.isHover(sx + pos * (slotW + gap), 148, slotW, 74)) {
                        sub.guess[pos] = (sub.guess[pos] + 1) % sub.pool.length;
                        this.sfx.click();
                        return;
                    }
                }
                if (this.isHover(V_WIDTH / 2 - 110, 238, 220, 38)) {
                    let exact = 0, near = 0;
                    const su = [false, false, false, false], gu = [false, false, false, false];
                    for (let i = 0; i < 4; i++) if (sub.guess[i] === sub.secret[i]) { exact++; su[i] = true; gu[i] = true; }
                    for (let i = 0; i < 4; i++) {
                        if (gu[i]) continue;
                        for (let j = 0; j < 4; j++) if (!su[j] && sub.guess[i] === sub.secret[j]) { near++; su[j] = true; break; }
                    }
                    sub.history.push({ guess: [...sub.guess], exact, near });
                    if (exact === 4) { onHit(); sub.resuelto = true; onSolved(); }
                    else onMistake(`Exactos: ${exact}, Otro lugar: ${near}`);
                }
                return;
            }

            if (sub.modo === 'card_blitz_flash') {
                if (sub.flashTimer > 0) return;
                sub.options.forEach((sym, i) => {
                    if (this.isHover(175 + i * 160, 225, 120, 140)) {
                        if (sym === sub.target) { onHit(); sub.resuelto = true; onSolved(); }
                        else onMistake('Ese símbolo no correspondía al destello.');
                    }
                });
                return;
            }

            if (sub.modo === 'card_set_trio') {
                sub.cards.forEach((c, i) => {
                    const cx = 190 + (i % 3) * 200, cy = 152 + Math.floor(i / 3) * 150;
                    if (this.isHover(cx, cy, 170, 124)) {
                        c.selected = !c.selected;
                        this.sfx.click();
                        const sel = sub.cards.filter((x) => x.selected);
                        if (sel.length === 3) {
                            if (sel.every((x) => x.inSet)) { onHit(); sub.resuelto = true; onSolved(); }
                            else {
                                sel.forEach((x) => { x.selected = false; });
                                onMistake('Ese trío no cumple la regla SET.');
                            }
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'card_bingo_seq') {
                if (sub.previewTimer > 0) return;
                for (let i = 0; i < 9; i++) {
                    const cx = 315 + (i % 3) * 114, cy = 140 + Math.floor(i / 3) * 108;
                    if (this.isHover(cx, cy, 100, 94)) {
                        if (i === sub.order[sub.step]) {
                            sub.step++;
                            onHit();
                            if (sub.step >= sub.order.length) { sub.resuelto = true; onSolved(); }
                        } else {
                            onMistake('Orden incorrecto del Bingo.');
                        }
                        return;
                    }
                }
                return;
            }

            if (sub.modo === 'card_cortex_reflex') {
                sub.palette.forEach((p, i) => {
                    if (this.isHover(140 + i * 175, 295, 145, 56)) {
                        if (sub.redTrapTimer > 0) {
                            onMistake('¡Trampa Jungle Speed! No toques cuando el fondo es ROJO.');
                            return;
                        }
                        if (p.name === sub.targetInk.name) {
                            sub.hits++;
                            onHit();
                            if (sub.hits >= sub.goal) { sub.resuelto = true; onSolved(); }
                            else {
                                const wIdx = Math.floor(Math.random() * 4);
                                const iIdx = (wIdx + 1 + Math.floor(Math.random() * 3)) % 4;
                                sub.word = sub.palette[wIdx].name;
                                sub.targetInk = sub.palette[iIdx];
                            }
                        } else {
                            onMistake('Elige el color de la tinta, no el texto.');
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'card_dice_math') {
                sub.opts.forEach((v, i) => {
                    if (this.isHover(160 + i * 165, 280, 130, 74)) {
                        if (v === sub.target) { onHit(); sub.resuelto = true; onSolved(); }
                        else onMistake('Revisa el cálculo de la ecuación.');
                    }
                });
                return;
            }

            if (sub.modo === 'card_similo_cluedo') {
                sub.suspects.forEach((s, i) => {
                    if (!s.elim && this.isHover(100 + i * 130, 205, 112, 165)) {
                        if (!s.culprit) {
                            s.elim = true;
                            onHit();
                            if (sub.suspects.filter((x) => !x.elim).length === 1) { sub.resuelto = true; onSolved(); }
                        } else {
                            onMistake('¡Descartaste al sospechoso correcto!');
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'card_match_fast') {
                sub.hand.forEach((c, i) => {
                    if (this.isHover(150 + i * 175, 290, 135, 110)) {
                        if (c.ok) {
                            sub.step++;
                            onHit();
                            if (sub.step >= sub.goal) { sub.resuelto = true; onSolved(); }
                            else {
                                const nxt = this.crearModoEstado('card_match_fast', 1);
                                sub.center = nxt.center;
                                sub.hand = nxt.hand;
                            }
                        } else {
                            onMistake('Esa carta no coincide con el centro.');
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'card_memory_dynamic') {
                if (sub.lock) return;
                const cols = sub.cards.length > 8 ? 5 : 4;
                const w = cols === 5 ? 116 : 132, h = 120, gap = 16;
                const sx = V_WIDTH / 2 - (cols * w + (cols - 1) * gap) / 2, sy = 152;
                for (let idx = 0; idx < sub.cards.length; idx++) {
                    const c = sub.cards[idx];
                    const cx = sx + (idx % cols) * (w + gap), cy = sy + Math.floor(idx / cols) * (h + gap);
                    if (!c.matched && !c.flipped && this.isHover(cx, cy, w, h)) {
                        c.flipped = true;
                        sub.open.push(idx);
                        this.sfx.click();
                        if (sub.open.length === 2) {
                            const [i1, i2] = sub.open;
                            if (sub.cards[i1].sym === sub.cards[i2].sym && !sub.cards[i1].decoy) {
                                sub.cards[i1].matched = true;
                                sub.cards[i2].matched = true;
                                sub.open = [];
                                onHit();
                                if (sub.cards.every((k) => k.decoy || k.matched)) { sub.resuelto = true; onSolved(); }
                            } else {
                                sub.lock = true;
                                onMistake('No coinciden. ¡Atento al intercambio!');
                                this.agendarTimer(() => {
                                    sub.cards[i1].flipped = false;
                                    sub.cards[i2].flipped = false;
                                    sub.open = [];
                                    sub.lock = false;
                                    const libres = sub.cards.map((card, pos) => ({ card, pos })).filter((it) => !it.card.matched && !it.card.flipped);
                                    if (libres.length >= 2) {
                                        const a = libres[Math.floor(Math.random() * libres.length)].pos;
                                        const b = libres[(libres.findIndex((x) => x.pos === a) + 1) % libres.length].pos;
                                        [sub.cards[a], sub.cards[b]] = [sub.cards[b], sub.cards[a]];
                                    }
                                }, 480);
                            }
                        }
                        return;
                    }
                }
                return;
            }

            if (sub.modo === 'card_halli_galli') {
                sub.opts.forEach((v, i) => {
                    if (this.isHover(160 + i * 165, 325, 130, 56)) {
                        if (v === sub.total) { onHit(); sub.resuelto = true; onSolved(); }
                        else onMistake('Conteo incorrecto de estímulos ★.');
                    }
                });
                return;
            }

            if (sub.modo === 'card_rummy_seq') {
                sub.hand.forEach((t, i) => {
                    if (this.isHover(140 + i * 116, 240, 96, 110)) {
                        t.selected = !t.selected;
                        this.sfx.click();
                        const sel = sub.hand.filter((k) => k.selected).map((k) => k.v).sort((a, b) => a - b);
                        if (sel.length === 3) {
                            if (sel[1] === sel[0] + 1 && sel[2] === sel[1] + 1) { onHit(); sub.resuelto = true; onSolved(); }
                            else {
                                sub.hand.forEach((k) => { k.selected = false; });
                                onMistake('Las 3 fichas deben ser consecutivas.');
                            }
                        }
                    }
                });
                return;
            }

            if (sub.modo === 'graph_dot_eye') {
                for (const d of sub.dots) {
                    if (!d.hit && Math.hypot(x - d.x, y - d.y) <= 24) {
                        if (d.target && d.num === sub.nextNum) {
                            d.hit = true;
                            sub.nextNum++;
                            onHit();
                            if (sub.nextNum > sub.goal) { sub.resuelto = true; onSolved(); }
                        } else {
                            onMistake(`Busca el nodo #${sub.nextNum}.`);
                        }
                        return;
                    }
                }
                return;
            }

            if (sub.modo === 'graph_path') {
                if (sub.previewTimer > 0) return;
                const cs = 84, sx = 305, sy = 165;
                for (let r = 0; r < sub.rows; r++) {
                    for (let c = 0; c < sub.cols; c++) {
                        if (this.isHover(sx + c * (cs + 8), sy + r * (cs + 8), cs, cs)) {
                            const expected = sub.path[sub.step];
                            if (expected && expected.r === r && expected.c === c) {
                                sub.step++;
                                onHit();
                                if (sub.step >= sub.path.length) { sub.resuelto = true; onSolved(); }
                            } else {
                                onMistake('Te saliste de la ruta segura.');
                            }
                            return;
                        }
                    }
                }
                return;
            }

            if (sub.modo === 'graph_connect') {
                for (const n of sub.nodes) {
                    if (!n.connected && Math.hypot(x - n.x, y - n.y) <= 36) {
                        if (n.id === sub.nextId) {
                            n.connected = true;
                            sub.nextId++;
                            onHit();
                            if (sub.nextId > sub.total) { sub.resuelto = true; onSolved(); }
                        } else {
                            onMistake(`Conecta primero el nodo ${sub.nextId}.`);
                        }
                        return;
                    }
                }
                return;
            }

            if (sub.modo === 'graph_tangram') {
                sub.pieces.forEach((p, i) => {
                    if (!p.placed && this.isHover(185 + i * 210, 215, 165, 165)) {
                        p.rot = (p.rot + 90) % 360;
                        if (p.rot === 0) p.placed = true;
                        onHit();
                        if (sub.pieces.every((k) => k.placed)) { sub.resuelto = true; onSolved(); }
                    }
                });
                return;
            }

            if (sub.modo === 'graph_board_race') {
                if (this.isHover(380, 340, 200, 54)) {
                    sub.pos++;
                    onHit();
                    if (sub.pos >= sub.goal) { sub.resuelto = true; onSolved(); }
                }
                return;
            }

            if (sub.modo === 'narrative_brain_box') {
                if (sub.observeTimer > 0) return;
                sub.opts.forEach((o, i) => {
                    if (this.isHover(180, 215 + i * 74, 600, 54)) {
                        if (o.ok) { onHit(); sub.resuelto = true; onSolved(); }
                        else onMistake('Detalle incorrecto.');
                    }
                });
                return;
            }

            if (sub.modo === 'narrative_story_cubes') {
                sub.opts.forEach((o, i) => {
                    if (this.isHover(140, 272 + i * 64, 680, 48)) {
                        if (o.ok) { onHit(); sub.resuelto = true; onSolved(); }
                        else onMistake('El argumento no resuelve el conflicto.');
                    }
                });
                return;
            }

            if (sub.modo === 'narrative_dilema') {
                sub.opts.forEach((o, i) => {
                    if (this.isHover(140, 255 + i * 68, 680, 50)) {
                        if (sub.redAlertTimer > 0) { onMistake('¡Alerta cromática activa! Espera un instante.'); return; }
                        if (o.ok) { onHit(); sub.resuelto = true; onSolved(); }
                        else onMistake('Busca una mediación ética colaborativa.');
                    }
                });
            }
        }

        updateArcade(dt) {
            const s = this.arcadeSession;
            if (!s || s.estadoFin) return;
            if (s.glitchBannerTimer > 0) s.glitchBannerTimer = Math.max(0, s.glitchBannerTimer - dt);

            const total = Math.max(1, s.instancia.aciertos + s.instancia.errores);
            s.precision = Math.max(0, Math.min(100, Math.round((s.instancia.aciertos / total) * 10000) / 100));

            // Activación de Glitch a mitad de ronda desde el nivel 4+
            if (s.nivel >= 4 && !s.glitchActivado && s.instancia.timeLeft <= s.tiempoLimite * 0.5) {
                s.glitchActivado = true;
                s.glitchBannerTimer = 2.0;
                s.instancia.inhibicionTimer = 1.5;
                this.sfx.glitch();
                this.setTekiAnimo('alerta', 2.0);
                this.enviarTelemetriaUnificada({
                    microjuego_id: s.microjuego.codigo_microjuego,
                    accion: 'GLITCH',
                    nivel_actual: s.nivel,
                    tiempo_delta_ms: Math.round(performance.now() - s.tiempoInicioMs),
                    dato: `GLITCH_LVL_${s.nivel}`
                });
            }

            this.updateMotorInstancia(s.instancia, dt, () => {
                s.tiempoTotalMs = Math.round(performance.now() - s.tiempoInicioMs);
                s.errores = s.instancia.errores;
                s.estadoFin = 'DERROTA';
                this.sfx.glitch();
                this.setTekiAnimo('alerta', 2.5);
                this.enviarTelemetriaUnificada({
                    microjuego_id: s.microjuego.codigo_microjuego,
                    accion: 'MICRO_FAIL',
                    nivel_actual: s.nivel,
                    tiempo_delta_ms: s.tiempoTotalMs,
                    cambio_mecanica_ms: s.cambioMecanicaMs,
                    dato: `ARCADE_FAIL_LVL_${s.nivel}`
                });
                this.registrarResultadoArcade({
                    codigo_microjuego: s.microjuego.codigo_microjuego,
                    nivel_alcanzado: Math.max(1, s.nivel - 1),
                    tiempo_total_ms: s.tiempoTotalMs,
                    errores_cometidos: s.errores,
                    precision_porcentaje: s.precision,
                    cambio_mecanica_ms: s.cambioMecanicaMs
                });
            });
        }

        renderArcade() {
            const s = this.arcadeSession;
            if (!s) return;
            this.renderMotorInstancia(s.instancia, `NIVEL ${s.nivel}/15`);

            this.ctx.save();
            this.drawButton(20, 52, 118, 30, '← SALIR', this.isHover(20, 52, 118, 30), '#334155', '#ffffff');

            if (s.glitchBannerTimer > 0) {
                this.ctx.fillStyle = 'rgba(245, 158, 11, 0.94)';
                this.roundRect(V_WIDTH / 2 - 220, 492, 440, 30, 8, true);
                this.ctx.fillStyle = '#030914';
                this.ctx.font = 'bold 12px Montserrat, sans-serif';
                this.ctx.textAlign = 'center';
                this.ctx.fillText('⚡ CAMBIO DE RITMO — ¡MANTÉN EL CONTROL!', V_WIDTH / 2, 511);
            }

            if (s.estadoFin) {
                this.ctx.fillStyle = 'rgba(15, 23, 42, 0.45)';
                this.ctx.fillRect(0, 44, V_WIDTH, V_HEIGHT - 44);
                this.ctx.fillStyle = '#ffffff';
                this.roundRect(180, 140, 600, 250, 18, true);
                this.ctx.strokeStyle = s.estadoFin === 'VICTORIA' ? '#059669' : '#dc2626';
                this.ctx.lineWidth = 2.5;
                this.ctx.stroke();

                this.ctx.textAlign = 'center';
                this.ctx.font = '900 22px Montserrat, sans-serif';
                this.ctx.fillStyle = s.estadoFin === 'VICTORIA' ? '#047857' : '#b91c1c';
                this.ctx.fillText(
                    s.estadoFin === 'VICTORIA' ? `¡NIVEL ${s.nivel}/15 SUPERADO!` : `TIEMPO AGOTADO EN NIVEL ${s.nivel}`,
                    V_WIDTH / 2, 192
                );

                this.ctx.font = '13px Inter, sans-serif';
                this.ctx.fillStyle = '#0f172a';
                const cambioStr = s.cambioMecanicaMs != null ? ` · Cambio mecánica: ${s.cambioMecanicaMs} ms` : '';
                this.ctx.fillText(`Tiempo: ${s.tiempoTotalMs} ms · Errores: ${s.errores} · Precisión: ${s.precision}%${cambioStr}`, V_WIDTH / 2, 232);
                this.ctx.fillStyle = '#475569';
                this.ctx.font = '12px Inter, sans-serif';
                this.ctx.fillText('Marca enviada al Ranking Arcade Oficial.', V_WIDTH / 2, 264);

                const nextLabel = s.estadoFin === 'VICTORIA'
                    ? (s.nivel < 15 ? `SIGUIENTE NIVEL (${s.nivel + 1}/15) ➔` : 'REJUGAR NIVEL 15')
                    : 'REINTENTAR NIVEL';
                this.drawButton(205, 315, 260, 46, nextLabel, this.isHover(205, 315, 260, 46), '#10b981', '#030914');
                this.drawButton(495, 315, 260, 46, 'VOLVER A MISIÓN', this.isHover(495, 315, 260, 46), '#38bdf8', '#030914');
            }
            this.ctx.restore();
        }

        handleArcadeClick(x, y) {
            const s = this.arcadeSession;
            if (!s) return;

            if (this.isHover(20, 52, 118, 30)) {
                this.sfx.click();
                this.salirModoArcade();
                return;
            }

            if (s.estadoFin) {
                if (this.isHover(205, 315, 260, 46)) {
                    const nextNivel = s.estadoFin === 'VICTORIA' ? Math.min(15, s.nivel + 1) : s.nivel;
                    this.iniciarMicrojuegoArcade(s.microjuego.codigo_microjuego, nextNivel);
                } else if (this.isHover(495, 315, 260, 46)) {
                    this.sfx.click();
                    this.salirModoArcade();
                }
                return;
            }

            this.handleMotorInstanciaClick(s.instancia, x, y, () => {
                s.tiempoTotalMs = Math.round(performance.now() - s.tiempoInicioMs);
                s.errores = s.instancia.errores;
                const tot = Math.max(1, s.instancia.aciertos + s.instancia.errores);
                s.precision = Math.max(0, Math.min(100, Math.round((s.instancia.aciertos / tot) * 10000) / 100));
                s.estadoFin = 'VICTORIA';
                this.sfx.fanfare();
                this.setTekiAnimo('celebracion', 2.5);
                this.spawnParticles(V_WIDTH / 2, 260, 35, '#10b981');
                this.enviarTelemetriaUnificada({
                    microjuego_id: s.microjuego.codigo_microjuego,
                    accion: 'ACIERTO',
                    nivel_actual: s.nivel,
                    tiempo_delta_ms: s.tiempoTotalMs,
                    cambio_mecanica_ms: s.cambioMecanicaMs,
                    dato: `ARCADE_WIN_LVL_${s.nivel}`
                });
                this.registrarResultadoArcade({
                    codigo_microjuego: s.microjuego.codigo_microjuego,
                    nivel_alcanzado: s.nivel,
                    tiempo_total_ms: s.tiempoTotalMs,
                    errores_cometidos: s.errores,
                    precision_porcentaje: s.precision,
                    cambio_mecanica_ms: s.cambioMecanicaMs
                });
            }, (motivo) => {
                s.tiempoTotalMs = Math.round(performance.now() - s.tiempoInicioMs);
                s.errores = s.instancia.errores;
                s.estadoFin = 'DERROTA';
                this.enviarTelemetriaUnificada({
                    microjuego_id: s.microjuego.codigo_microjuego,
                    accion: 'MICRO_FAIL',
                    nivel_actual: s.nivel,
                    tiempo_delta_ms: s.tiempoTotalMs,
                    cambio_mecanica_ms: s.cambioMecanicaMs,
                    dato: motivo
                });
                this.registrarResultadoArcade({
                    codigo_microjuego: s.microjuego.codigo_microjuego,
                    nivel_alcanzado: Math.max(1, s.nivel - 1),
                    tiempo_total_ms: s.tiempoTotalMs,
                    errores_cometidos: s.errores,
                    precision_porcentaje: s.precision,
                    cambio_mecanica_ms: s.cambioMecanicaMs
                });
            });
        }
    }

    window.inicializarMisionInstinto = function () {
        const canvas = document.getElementById('misionInstintoCanvas');
        if (!canvas) {
            return null;
        }
        if (window.MisionInstintoInstance && window.MisionInstintoInstance.canvas === canvas && !window.MisionInstintoInstance._destroyed) {
            return window.MisionInstintoInstance;
        }
        if (window.MisionInstintoInstance && typeof window.MisionInstintoInstance.destroy === 'function') {
            try { window.MisionInstintoInstance.destroy(); } catch (e) {}
        }
        const instancia = new MisionInstintoEngine();
        window.MisionInstintoInstance = instancia;

        if (window.RetoIguana?.DashboardShell?.registrarCleanup) {
            window.RetoIguana.DashboardShell.registrarCleanup(() => {
                if (window.MisionInstintoInstance === instancia && typeof instancia.destroy === 'function') {
                    try { instancia.destroy(); } catch (e) {}
                    window.MisionInstintoInstance = null;
                }
            });
        }
        return instancia;
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('misionInstintoCanvas')) {
                window.inicializarMisionInstinto();
            }
        }, { once: true });
    } else if (document.getElementById('misionInstintoCanvas')) {
        window.inicializarMisionInstinto();
    }
})();
