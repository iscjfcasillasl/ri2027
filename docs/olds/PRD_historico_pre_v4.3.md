# Product Requirements Document (PRD) — Plataforma Reto Iguana ITNN 2027

## 1. Información General del Producto
- **Nombre Oficial del Certamen:** Olimpiada del Conocimiento Reto Iguana 2027.
- **Institución Convocante:** Tecnológico Nacional de México (TecNM) a través del Instituto Tecnológico del Norte de Nayarit (ITNN), Campus Ruiz, Nayarit.
- **Población Objetivo:** Estudiantes regulares del Nivel Medio Superior (Bachillerato / EMS) de los estados de Nayarit y occidente de México (CBTIS, CBTA, CECYTE, COBAEN, CETIS, Preparatorias UAN y particulares incorporadas).
- **Alcance Activo:** Exclusivamente certamen académico Reto Iguana (evaluación de conocimientos, pruebas psicométricas y orientación vocacional).
- **Fuera de Alcance:** Módulo InnovaTec, feria de prototipos y rúbricas de proyectos (preparado arquitectónicamente para fases posteriores).

---

## 2. Visión y Objetivos Estratégicos
1. **Transparencia y Cero Sesgo:** Garantizar un certamen 100% imparcial mediante reglas estrictas de exclusión por plantel autor y evaluación automatizada en tiempo real.
2. **Identidad Institucional Orgullosamente ITNN:** Reflejar la identidad visual oficial TecNM/ITNN con los colores Verde Iguana/Teal (`#0f766e`), Azul Marino (`#0d1b33`), Oro (`#f59e0b`) y la Mascota Iguana oficial.
3. **Ergonomía Digital y Rendimiento:** Experiencia de usuario fluida, sin desbordamiento horizontal ni vertical (zero-scroll en landing y login), navegación SPA reactiva y resiliencia total ante desconexiones.
4. **Fe Pública Criptográfica:** Certificación de constancias y diplomas mediante el Libro Maestro 2027 con folios duales (alfanumérico estructurado y sello criptográfico SHA-256 de 64 caracteres) validables por código QR público.

---

## 3. Arquitectura del Sistema y Reglas Absolutas
* **Identidad Central Única:** `personas.curp` (CHAR 18) como ancla de identidad. Un solo perfil de alumno o docente por CURP.
* **Modelo Relacional 5FN:** Nombres de entidades y atributos 100% en español. Prohibición estricta de claves autoincrementales (`id AUTO_INCREMENT`), tipos `ENUM` y almacenamiento de relaciones en JSON.
* **Gobierno de Acceso a Datos (SP-Only Guard):** Lectura a través de vistas SQL (`vw_*`) y mutaciones atómicas por procedimientos almacenados (`sp_*`).
* **Seguridad y Cifrado:** Cero contraseñas en texto plano (Bcrypt cost 12 / Argon2), autenticación MFA por correo para cuentas corporativas Google y protección CSRF.
* **Desacoplamiento Frontend:** Tokens CSS nativos (`tokens.css` + `theme-default.css`), JavaScript modular ES6 sin eventos inline (`onclick`), cumplimiento de CSP estricta.

---

## 4. Módulos Funcionales
1. **Portal Público y Landing Home:**
   - Hero visual integrado con pitch de convocatoria, mascotas institucionales y consulta rápida de folios en el Libro Maestro.
   - Navegación desahogada anti-scroll con menú esencial y dropdown "Certamen".
2. **Pre-Registro y Wizard de Aspirantes:**
   - Formulario en 3 pasos con autocompletado postal omnibox SEPOMEX y cascada geográfica estricta.
3. **Sala Virtual de Examen Cronometrado:**
   - Embebida nativamente dentro del Dashboard del Alumno (`modulo=aplicacion-fase1`) con cero fuga de rutas directas.
   - Temporizador dinámico regresivo en servidor, navegación 1x1, cuadrícula interactiva de reactivos, autoguardado AJAX instantáneo y soporte MathJax LaTeX.
4. **Perfil Institucional y Sede ITNN:**
   - Administración centralizada de la identidad de la sede anfitriona (`18DIT0005W`), logotipos con fallback automático, autoridades, ubicación y colores.
5. **Gestión de Usuarios y Entorno Demo:**
   - Padrón general de cuentas, cuentas canónicas y pestaña aislada de "Usuarios y Planteles Demo" para pruebas y simulaciones seguras.
6. **Banco de Reactivos STEM y Psicométricos:**
   - Gestión y edición en caliente de preguntas de conocimientos (Matemáticas, Física, Biología, Química, Algoritmos) y baterías de IQ/RIASEC.
   - Data Grid normativo con paginación institucional (10 filas por defecto, selector y controles de página).
7. **Libro Maestro de Reconocimientos:**
   - Emisión de constancias foliadas con formato carta apaisado (`letter landscape`), firma digital del Director y verificación pública por QR.

---

## 5. Métrica de Calidad y Criterios de Aceptación
* **Suite de Pruebas Automatizadas:** 488 tests en verde (100% PASS).
* **Deuda Técnica 5FN:** 0 accesos directos fuera de vistas autorizadas.
* **Concurrencia:** Arquitectura calibrada para 1,000 sustentantes simultáneos.
