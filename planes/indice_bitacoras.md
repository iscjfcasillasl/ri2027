# Coordinador Bibliográfico Maestro de Bitácoras — Reto Iguana ITNN

Este documento actúa como el **Índice General y Coordinador Bibliográfico** para la gestión estructurada, inmutable y escalable de todos los Planes de Acción técnicos de la plataforma Reto Iguana (Instituto Tecnológico del Norte de Nayarit).

---

## 1. Política de Organización Bibliográfica

Con el objetivo de preservar la trazabilidad histórica, evitar la saturación de archivos monolíticos y facilitar la auditoría técnica y académica del proyecto, se establece la siguiente norma institucional:

1. **Partición por Tomos Centenarios (Regla de los 100 Planes):**
   - Cada Libro o Tomo de Bitácora agrupa exactamente un bloque de **100 Planes de Acción** consecutivos.
   - Al alcanzar el plan N° 100 de cada ciclo, el tomo correspondiente se **cierra como archivo histórico inmutable**.
   - Inmediatamente se apertura el siguiente tomo consecutivo para los nuevos planes de acción.

2. **Estructura del Repositorio de Bitácoras (`planes/`):**
   - `planes/indice_bitacoras.md`: Coordinador bibliográfico maestro (este archivo).
   - `planes/bitacora.md`: Índice vivo sincronizado y puntero al libro activo.
   - `planes/libros/`: Directorio donde residen los libros completos en formato Markdown.
   - `planes/vXX_.../` o `planes/PLA-XXX_...md`: Planes de acción individuales con sus especificaciones paso a paso.

---

## 2. Índice General de Libros de Bitácoras

| Tomo / Libro | Rango de Planes | Periodo Cubierto | Estado del Libro | Archivo del Tomo | Resumen del Ciclo |
|---|---|---|---|---|---|
| **Libro I** | **PLA-001** al **PLA-100** | 14 de Octubre de 2026 – 05 de Noviembre de 2026 | **Cerrado / Inmutable** | [`planes/libros/libro_1_pla001_pla100.md`](./libros/libro_1_pla001_pla100.md) | Génesis, adopción de reglas absolutas (cero autoincrementales, cero ENUM, dominio en español), normalización 5FN, SEPOMEX nacional, RBAC jerárquico, primer motor de exámenes y suite de 488 tests en verde. |
| **Libro II** | **PLA-101** al **PLA-200** | 05 de Noviembre de 2026 – En curso | **Abierto / Activo** | [`planes/libros/libro_2_pla101_actual.md`](./libros/libro_2_pla101_actual.md) | Maduración institucional, Sala Virtual nativa embebida en dashboard, homologación ergonómica de modales, desahogo del menú superior, persistencia de perfil ITNN y reglas de data grids. |

---

## 3. Registro Rápido del Tomo II (Activo)

A continuación se indexan los planes que componen el libro en desarrollo actual:

* [**PLA-101**](./libros/libro_2_pla101_actual.md#pla-101): Arquitectura RBAC/ABAC Jerárquico M:N, Exclusividad Super-Admin, Matrícula Inmutable de Alumnos, Foliación Libro Maestro 2027 (25 por Hoja), Firma Digital Institucional y Rediseño Landing & Login Home.
* [**PLA-102**](./libros/libro_2_pla101_actual.md#pla-102): Restricción de Visibilidad por Rol en Sidebar y Módulos del Dashboard, Mitigación de Error 500 en Usuarios y Aislamiento de Privilegios Administrativos.
* [**PLA-103**](./libros/libro_2_pla101_actual.md#pla-103): Header Institucional, Telemetría Real de Visitas y Medios del Plantel ITNN.
* [**PLA-104**](./libros/libro_2_pla101_actual.md#pla-104): Paginación Canónica de Data-Grids (10 registros por defecto) y Asignación de Planteles a Usuarios Demo.
* [**PLA-105**](./libros/libro_2_pla101_actual.md#pla-105): Revisión Integral de la Plataforma, Depuración de Suites de Calidad, Homologación de Data-Grids y Adopción Normativa de la Documentación docs/RI.
* [**PLA-106**](./libros/libro_2_pla101_actual.md#pla-106): Rediseño Ergonómico de Modal Coordinadores y Sala Virtual Nativa Embebida en Dashboard del Alumno.
* [**PLA-107**](./libros/libro_2_pla101_actual.md#pla-107): Optimización Integral: Perfil Institucional ITNN, Menú Superior Anti-Scroll, Contador de Visitas Real, Aislamiento Demo en Gestión de Usuarios, Avatar Sin Marco, Data-Grids en Bancos de Reactivos y Sistema Bibliográfico de Bitácoras.
* [**PLA-108**](./libros/libro_2_pla101_actual.md#pla-108): Centro Oficial de Simulación con Cuentas Demo, Bloqueo de Passwords Demo, Saneamiento Atómico en BD, Configuración Dinámica de Convocatoria Activa, Erradicación de Doble Header y Certificación SP-Only 5FN.

---

## 4. Instrucciones para la Apertura de Futuros Tomos

Cuando el Tomo II alcance el plan **PLA-200**:
1. Guardar y congelar `planes/libros/libro_2_pla101_actual.md` renombrándolo a `planes/libros/libro_2_pla101_pla200.md`.
2. Crear `planes/libros/libro_3_pla201_actual.md`.
3. Actualizar la tabla del Punto 2 en este Coordinador Bibliográfico (`planes/indice_bitacoras.md`).
4. Mantener la suite de tests y bitácoras sincronizadas bajo el estándar EGM / Harness².
