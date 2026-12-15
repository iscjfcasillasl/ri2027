// ============================================================================
// RETO IGUANA ITNN (2027) — PRUEBA DE CARGA k6 PARA 1,090 VUs CONCURRENTES
// Ruta destino repo: api/tests/load/reto_iguana_1090.js
// Ejecución:
//   TARGET_URL="http://127.0.0.1:8000" k6 run --out json=k6_1090_metrics.json api/tests/load/reto_iguana_1090.js
// ============================================================================
import http from 'k6/http';
import { check, sleep } from 'k6';
import { SharedArray } from 'k6/data';
import { Counter, Rate, Trend } from 'k6/metrics';

const BASE_URL = __ENV.TARGET_URL || 'http://127.0.0.1:8000';

const students = new SharedArray('sandbox_1090_students', function () {
  try {
    return JSON.parse(open('./sandbox_1090_students.json'));
  } catch (e) {
    // Fallback sintético si aún no se ejecutó SandboxLoad1090Seeder
    const fallback = [];
    for (let i = 1; i <= 1090; i++) {
      fallback.push({
        email: `sandbox.alumno.${String(i).padStart(4, '0')}@sandbox.itnn.edu.mx`,
        password: 'SandboxPassword2027!',
        clave_plantel: `18EMS${String((i % 20) + 1).padStart(4, '0')}Z`
      });
    }
    return fallback;
  }
});

const csrfOr5xxErrors = new Counter('errors_419_or_5xx');
const conflict409Count = new Counter('session_conflict_409');
const answerLatency = new Trend('answer_submit_duration_ms');
const idempotencySuccess = new Rate('idempotency_ok_rate');

export const options = {
  scenarios: {
    rampa_evaluacion_1090: {
      executor: 'ramping-vus',
      startVUs: 0,
      stages: [
        { duration: '1m', target: 250 },
        { duration: '2m', target: 600 },
        { duration: '2m', target: 1090 },
        { duration: '6m', target: 1090 },
        { duration: '1m', target: 0 }
      ],
      gracefulRampDown: '30s'
    }
  },
  thresholds: {
    errors_419_or_5xx: ['count==0'],
    http_req_failed: ['rate<0.001'],
    answer_submit_duration_ms: ['p(95)<450', 'p(99)<900'],
    idempotency_ok_rate: ['rate>0.99']
  }
};

export default function () {
  const idx = (__VU - 1) % students.length;
  const user = students[idx];

  // 1. Login bajo NAT escolar simulado (IP compartida por plantel en X-Forwarded-For)
  const schoolNatIp = `10.42.${(idx % 20) + 1}.10`;
  const loginHeaders = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Forwarded-For': schoolNatIp
  };

  const loginRes = http.post(
    `${BASE_URL}/api/v1/auth/sandbox-login`,
    JSON.stringify({
      email: user.email,
      password: user.password,
      clave_plantel: user.clave_plantel || 'NAT'
    }),
    { headers: loginHeaders }
  );

  if (loginRes.status === 419 || loginRes.status >= 500) {
    csrfOr5xxErrors.add(1);
    return;
  }
  if (loginRes.status === 409) {
    conflict409Count.add(1);
    return;
  }

  const loginOk = check(loginRes, { 'login 200 OK': (r) => r.status === 200 });
  if (!loginOk) return;

  const token = loginRes.json('token');
  const authHeaders = {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Forwarded-For': schoolNatIp
  };

  // 2. Iniciar o reanudar intento de examen 1x1
  const startRes = http.post(
    `${BASE_URL}/api/v1/examen/iniciar`,
    JSON.stringify({ is_sandbox: true }),
    { headers: authHeaders }
  );
  if (startRes.status === 419 || startRes.status >= 500) {
    csrfOr5xxErrors.add(1);
    return;
  }
  check(startRes, { 'examen iniciado': (r) => r.status === 200 || r.status === 201 });

  const intentoId = startRes.json('intento_id');
  const reactivos = startRes.json('reactivos') || [];

  // 3. Responder reactivos uno por pantalla con X-Idempotency-Key + simulación de reintento (USR-01)
  for (let i = 0; i < Math.min(reactivos.length, 10); i++) {
    const reactivo = reactivos[i];
    const opcionId = reactivo.opciones && reactivo.opciones[0] ? reactivo.opciones[0].id : null;
    if (!opcionId) continue;

    const idemKey = `${intentoId}-${reactivo.id}-attempt1`;
    const payload = JSON.stringify({
      intento_id: intentoId,
      reactivo_id: reactivo.id,
      opcion_id: opcionId,
      tiempo_respuesta_ms: Math.floor(Math.random() * 12000) + 3000
    });

    const ansHeaders = Object.assign({}, authHeaders, { 'X-Idempotency-Key': idemKey });
    const res1 = http.post(`${BASE_URL}/api/v1/examen/responder`, payload, { headers: ansHeaders });
    answerLatency.add(res1.timings.duration);

    if (res1.status === 419 || res1.status >= 500) {
      csrfOr5xxErrors.add(1);
    }

    // 10% de usuarios reenvían exactamente la misma petición con X-Idempotency-Key
    if (Math.random() < 0.10) {
      const resDup = http.post(`${BASE_URL}/api/v1/examen/responder`, payload, { headers: ansHeaders });
      idempotencySuccess.add(resDup.status === 200 || resDup.status === 201);
    }

    sleep(Math.random() * 2 + 1);
  }

  // 4. Cierre de examen (activa bloqueo inmutable USR-06)
  const closeRes = http.post(
    `${BASE_URL}/api/v1/examen/finalizar`,
    JSON.stringify({ intento_id: intentoId }),
    { headers: authHeaders }
  );
  if (closeRes.status === 419 || closeRes.status >= 500) {
    csrfOr5xxErrors.add(1);
  }
  check(closeRes, { 'cierre exitoso': (r) => r.status === 200 });
}
