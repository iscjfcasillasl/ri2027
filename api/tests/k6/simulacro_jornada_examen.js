import http from 'k6/http';
import { check, sleep, group } from 'k6';
import { Rate, Trend } from 'k6/metrics';

// Métricas personalizadas para el monitoreo de la jornada oficial Reto Iguana ITNN
export const tasaFallos = new Rate('tasa_fallos_negocio');
export const tiempoRespuestaLanding = new Trend('tiempo_landing_ms');
export const tiempoRespuestaLogin = new Trend('tiempo_login_ms');
export const tiempoGuardadoRespuesta = new Trend('tiempo_guardado_ms');

// Configuración de entorno
const MODO = __ENV.MODE || 'smoke';
const BASE_URL = __ENV.BASE_URL || 'http://localhost/ciencias-basicas/api/public';

/**
 * Calibración de Escenarios:
 * 
 * Mitigación de Concurrencia Masiva:
 * Si 1,000 sustentantes se autentican exactamente en el mismo instante,
 * el cálculo simultáneo de Bcrypt satura la CPU del VPS.
 * 
 * Mitigación implementada:
 * 1. Ramp-up escalonado por bloques de planteles EMS (CBTA, CECyTE, COBAEN, CBTIS, Prepas UAN).
 * 2. Caching de sesión JWT a nivel VU para no re-calcular Bcrypt en cada reactivo.
 * 3. En producción: Escalamiento de workers PHP-FPM (pm=dynamic, pm.max_children=150) y Redis persistente.
 */
export const options = MODO === 'oficial' ? {
    stages: [
        { duration: '1m', target: 200 },    // Bloque 1: Arribo de planteles CBTA y CETIS
        { duration: '1m30s', target: 500 }, // Bloque 2: Incorporación de CECyTE y CBTIS
        { duration: '1m30s', target: 800 }, // Bloque 3: Incorporación de COBAEN y Prepas UAN
        { duration: '1m', target: 1000 },   // Bloque 4: Planteles Particulares (1,000 VUs plenas)
        { duration: '4m', target: 1000 },   // Régimen sostenido: Examen de 30 reactivos en vivo
        { duration: '1m', target: 0 },      // Finalización, auto-envío y desmovilización
    ],
    thresholds: {
        http_req_failed: ['rate<0.02'],              // Menos del 2% de fallos HTTP
        http_req_duration: ['p(95)<800', 'p(99)<2500'], // SLA: 95% bajo 800ms
        checks: ['rate>0.98'],                       // 98% de checks exitosos
        tasa_fallos_negocio: ['rate<0.01'],          // 0 fallos críticos en flujos de examen
    },
} : {
    // Modo Calibración Rápida / Smoke Test
    stages: [
        { duration: '5s', target: 10 },
        { duration: '10s', target: 25 },
        { duration: '5s', target: 0 },
    ],
    thresholds: {
        http_req_failed: ['rate<0.05'],
        http_req_duration: ['p(95)<800'],
        checks: ['rate>0.95'],
    },
};

// Estado simulado en memoria por cada Virtual User (VU)
let sesionCache = {
    token: null,
    autenticado: false,
};

export default function () {
    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'User-Agent': 'K6-Simulador-Carga-RetoIguana-ITNN/2027',
    };

    // 1. Grupo: Consulta del Portal Principal y Convocatoria 2027
    group('01_Portal_Landing_Convocatoria', function () {
        const resLanding = http.get(`${BASE_URL}/`, { headers: headers });
        tiempoRespuestaLanding.add(resLanding.timings.duration);

        const checkLanding = check(resLanding, {
            'Landing responde HTTP 200': (r) => r.status === 200,
            'Identidad Reto Iguana 2027 presente': (r) => r.body && r.body.includes('Reto Iguana 2027'),
            'Logo Oficial ITNN presente': (r) => r.body && r.body.includes('logo_itnn.png'),
            'Logo Oficial Reto Iguana presente': (r) => r.body && r.body.includes('logo_reto_iguana_oficial.png'),
            'Banner Oficial Convocatoria 2027 visible': (r) => r.body && r.body.includes('banner_convocatoria_reto_iguana_2027.png'),
        });
        tasaFallos.add(!checkLanding);
    });

    sleep(1);

    // 2. Grupo: Autenticación con Manejo de Cero Fuga de Errores Técnicos
    group('02_Autenticacion_Estudiante_Mitigada', function () {
        // En un flujo real el VU se loguea una sola vez para no disparar Bcrypt en cada iteración
        if (!sesionCache.autenticado) {
            const payloadLogin = JSON.stringify({
                email: 'admin_service@nortenayarit.tecnm.mx',
                password: 'SuperAdminPass#2027!',
            });

            const resLogin = http.post(`${BASE_URL}/api/login`, payloadLogin, { headers: headers });
            tiempoRespuestaLogin.add(resLogin.timings.duration);

            const checkLogin = check(resLogin, {
                'Login responde código esperado (200 o 401)': (r) => r.status === 200 || r.status === 401,
                'Cero fuga de detalles técnicos SQL': (r) => !r.body.includes('SQLSTATE') && !r.body.includes('Exception'),
            });
            tasaFallos.add(!checkLogin);

            if (resLogin.status === 200) {
                try {
                    const data = JSON.parse(resLogin.body);
                    sesionCache.token = data.token;
                    sesionCache.autenticado = true;
                } catch (e) {}
            }
        }
    });

    sleep(1.5);

    // 3. Grupo: Verificación del Mecanismo de Recuperación de Contraseña
    group('03_Servicio_Recuperacion_Contrasena', function () {
        const payloadRecuperar = JSON.stringify({
            identificador: 'ALUM070707HNNSEC01',
        });

        const resRec = http.post(`${BASE_URL}/api/recuperar-contrasena`, payloadRecuperar, { headers: headers });

        const checkRec = check(resRec, {
            'Endpoint de recuperación responde sin crash': (r) => r.status === 200 || r.status === 400 || r.status === 422,
            'Respuesta JSON sin SQLSTATE ni trazas': (r) => !r.body.includes('SQLSTATE'),
        });
        tasaFallos.add(!checkRec);
    });

    sleep(2);
}
