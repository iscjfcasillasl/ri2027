/**
 * Prueba de Carga K6 — Reto Iguana ITNN (Objetivo: 1,000 usuarios simultáneos)
 * Escenarios: Portal público, Login, Examen Fase 1 y Verificación QR de reconocimientos.
 *
 * Ejecución ejemplo:
 *   BASE_URL=https://retoiguana.itnn.edu.mx \
 *   VERIFY_CODE=DEMO-QR-0001 \
 *   k6 run deploy/produccion-nativo-1k/k6/prueba_carga_1000_usuarios.js
 */

import http from 'k6/http';
import { check, group, sleep } from 'k6';
import { Rate, Trend } from 'k6/metrics';

const BASE_URL = (__ENV.BASE_URL || 'http://127.0.0.1').replace(/\/+$/, '');
const VERIFY_CODE = __ENV.VERIFY_CODE || 'VERIFICACION-DEMO';
const EXAM_PATH = __ENV.EXAM_PATH || '/examen';
const LOGIN_PATH = __ENV.LOGIN_PATH || '/login';

const errorRate = new Rate('retoiguana_errores');
const portalLatency = new Trend('latencia_portal_ms');
const loginLatency = new Trend('latencia_login_ms');
const examenLatency = new Trend('latencia_examen_fase1_ms');
const qrLatency = new Trend('latencia_verificacion_qr_ms');

export const options = {
  stages: [
    { duration: '1m', target: 200 },   // Calentamiento inicial
    { duration: '2m', target: 500 },   // Carga media (arranque de bloque)
    { duration: '3m', target: 1000 },  // Rampa hasta 1,000 VUs simultáneos
    { duration: '4m', target: 1000 },  // Meseta sostenida de 1,000 VUs
    { duration: '1m', target: 0 },     // Enfriamiento controlado
  ],
  thresholds: {
    http_req_duration: ['p(95)<800', 'p(99)<1500'],
    http_req_failed: ['rate<0.01'],
    retoiguana_errores: ['rate<0.01'],
    latencia_portal_ms: ['p(95)<600'],
    latencia_login_ms: ['p(95)<800'],
    latencia_examen_fase1_ms: ['p(95)<800'],
    latencia_verificacion_qr_ms: ['p(95)<600'],
  },
  noConnectionReuse: false,
  userAgent: 'RetoIguana-K6-LoadTest/1.0',
};

export default function () {
  const roll = Math.random();

  // 1. Portal público (25% del tráfico)
  if (roll < 0.25) {
    group('Portal Público', () => {
      const res = http.get(`${BASE_URL}/`, {
        tags: { endpoint: 'portal' },
      });
      portalLatency.add(res.timings.duration);
      const ok = check(res, {
        'portal HTTP 200': (r) => r.status === 200,
        'portal sin error servidor': (r) => r.status < 500,
      });
      errorRate.add(!ok);
    });
    sleep(1 + Math.random() * 2);
    return;
  }

  // 2. Acceso / Login institucional (20% del tráfico)
  if (roll < 0.45) {
    group('Login Institucional', () => {
      const res = http.get(`${BASE_URL}${LOGIN_PATH}`, {
        tags: { endpoint: 'login' },
      });
      loginLatency.add(res.timings.duration);
      const ok = check(res, {
        'login HTTP 200': (r) => r.status === 200,
        'login contiene formulario': (r) => r.body && r.body.includes('csrf'),
      });
      errorRate.add(!ok);
    });
    sleep(1 + Math.random() * 2);
    return;
  }

  // 3. Flujo Examen Fase 1 (40% del tráfico — carga crítica)
  if (roll < 0.85) {
    group('Examen Fase 1', () => {
      const res = http.get(`${BASE_URL}${EXAM_PATH}`, {
        redirects: 2,
        tags: { endpoint: 'examen_fase1' },
      });
      examenLatency.add(res.timings.duration);
      const ok = check(res, {
        'examen responde sin 5xx': (r) => r.status >= 200 && r.status < 400,
      });
      errorRate.add(!ok);
    });
    sleep(2 + Math.random() * 3);
    return;
  }

  // 4. Verificación pública QR de reconocimientos (15% del tráfico)
  group('Verificación QR', () => {
    const res = http.get(`${BASE_URL}/verificar/${encodeURIComponent(VERIFY_CODE)}`, {
      tags: { endpoint: 'verificacion_qr' },
    });
    qrLatency.add(res.timings.duration);
    const ok = check(res, {
      'verificacion QR responde controlado (200/404)': (r) =>
        r.status === 200 || r.status === 404,
      'verificacion QR sin 5xx': (r) => r.status < 500,
    });
    errorRate.add(!ok);
  });
  sleep(1 + Math.random() * 2);
}
