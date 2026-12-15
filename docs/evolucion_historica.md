# Evolución Histórica de la Plataforma y Base de Datos - Reto Iguana ITNN

Este documento registra la trayectoria cronológica y arquitectónica del sistema de información del certamen **Reto Iguana** (Olimpiada del Conocimiento del Instituto Tecnológico del Norte de Nayarit).

---

## Cronología de Eras Arquitectónicas

```mermaid
timeline
    title Evolución Histórica Reto Iguana ITNN
    Era 1 : Prototipo Inicial (Legacy) : PHP/Laravel con JWT : Tablas en inglés y AUTO_INCREMENT : plain_password y JSON relacional
    Era 2 : Institucionalización : Reglas maestras Reto Iguana : Catálogo de 10 Agentes Técnicos : Eliminación de InnovaTec
    Era 3 : Normalización Relacional : Identidad central CURP : Claves naturales y eliminación de ENUMs : Histórico de afiliación
    Era 4 : Nomenclaturas Cortas e Integración Postal : Estandarización de códigos descriptivos : Integración de cod_post (SEPOMEX) : Vista de consulta por código postal
```

---

## 1. Era 1: Prototipo Inicial (Legacy `/api`)

### Contexto y Características
El sistema original nació como un backend API básico para gestionar un concurso de ciencias básicas escolar:
* **Stack**: Laravel 11/12, MySQL, `tymon/jwt-auth`, Blade + JavaScript Vanilla.
* **Modelo de Datos**: Tablas con nombres en inglés (`users`, `roles`, `categories`, `questions`, `options`, `exams`, `student_answers`, `image_justifications`).
* **Identificadores**: Todas las tablas utilizaban `$table->id()` (`BIGINT AUTO_INCREMENT`).

### Deudas Técnicas y Brechas Detectadas
1. **Inseguridad Criptográfica**: Incorporación de columna `plain_password` en la tabla `users` mediante la migración `2026_05_19_232201_add_plain_password_to_users_table.php`, exponiendo credenciales en texto plano.
2. **Desnormalización Relacional en JSON**: Migración `2026_05_14_175537_add_questions_data_to_exams_table.php` que persistía los exámenes como un array JSON dentro de `exams.questions_data`.
3. **Ausencia de Identidad por CURP**: Los alumnos y docentes se gestionaban como usuarios genéricos sin unicidad por CURP ni historial institucional.
4. **Vulnerabilidad de Equidad**: No existía registro de la autoría de reactivos (`clave_plantel_autor`), permitiendo potencialmente que un alumno contestara preguntas diseñadas por sus propios profesores.

---

## 2. Era 2: Institucionalización y Reglas Maestras (Reto Iguana)

### Contexto y Características
A partir de la emisión de la convocatoria oficial y los documentos rectores (`retoiguana.txt` y `Estrategia Dual _InnovaTec_ y _Reto Iguana.pdf`), se fijaron las políticas operativas del certamen:
* **Delimitación de Alcance**: Se estableció enfocar el desarrollo exclusivamente en **Reto Iguana** (olimpiada del conocimiento individual), excluyendo el módulo InnovaTec (proyectos y prototipos) en esta etapa.
* **Alineación Vocacional STEM**: Los exámenes se dividieron en tres tracks vinculados directamente a la oferta de carreras del ITNN:
  * **Lógica y Ciencias Exactas** $\rightarrow$ Ingeniería en Tecnologías de la Información y Comunicaciones (TIC).
  * **Económico-Administrativo** $\rightarrow$ Ingeniería en Gestión Empresarial (IGE).
  * **Ciencias Naturales y Entorno** $\rightarrow$ Ingeniería en Desarrollo Comunitario (IDC).
* **Fases del Certamen**: Fase 1 (Eliminatoria asíncrona en laboratorios escolares de origen) y Fase 2 (Desafío presencial en los laboratorios del ITNN).
* **Catálogo de Agentes**: Creación de los 10 agentes técnicos de dominio y del **Agente Orquestador** para coordinar la integración técnica y asegurar el Definition of Done (DoD).

---

## 3. Era 3: Normalización Relacional y Claves Naturales

### Contexto y Características
Con base en los documentos `diseño plataforma.docx` y `diseño db.pdf`, se rediseñó la arquitectura de persistencia eliminando vicios estructurales:
* **Identidad Central (`personas.curp`)**: La persona es única e irrepetible. Un alumno y un docente son perfiles vinculados a una persona (`alumnos.curp` $\rightarrow$ `personas.curp`).
* **Preservación Histórica**: Creación de tablas de histórico (`historial_alumnos_plantel`, `historial_docentes_plantel`, `historial_directores_plantel`) con claves compuestas y fechas de vigencia.
* **Erradicación de ENUMs**: Conversión de todos los estados y tipos en entidades catálogo normalizadas (`estados_reactivo`, `estados_examen`, `estados_inscripcion`, `tipos_pregunta`, etc.).
* **Exclusión Estricta por Plantel**: Implementación de la regla de negocio que garantiza que ningún reactivo elaborado por un docente sea presentado a alumnos de su mismo plantel (`clave_plantel_autor != clave_plantel_alumno`).
* **Eliminación de JSON**: Normalización de la relación examen-reactivo a través de `examenes_reactivos` y `respuestas_alumnos`.

---

## 4. Era 4: Nomenclaturas Descriptivas Cortas e Integración Postal

### Contexto y Características
Esta fase consolida la estandarización de códigos primarios y la capacidad de geolocalización postal:
* **Estandarización de Códigos Descriptivos Cortos**: Para evitar códigos excesivamente extensos o ambiguos, se adoptó una nomenclatura uniforme:
  * Roles: `ADM`, `COORD`, `DOC_EVAL`, `DIR_PLANT`, `ALUM`.
  * Subsistemas: `CBTA`, `CECYTE`, `COBAEN`, `CBTIS`, `CONALEP`, `PREPA`.
  * Ejes de Conocimiento: `MAT`, `FIS`, `QUI`, `BIO`, `ADM`.
  * Fases: `FAS_1`, `FAS_2`.
  * Estados de Examen: `PROG`, `INIC`, `ENTR`, `EVAL`, `EXPI`.
  * Tipos de Pregunta: `OPC_UNI`, `OPC_MUL`, `ABI_JUS`.
  * Premios: `PAS_DIR`, `BEC_100`, `BEC_50`, `REC_MER`.
* **Integración del Catálogo Postal (`cod_post`)**:
  * Importación e integración de la base de datos `cod_post` local (`estados`, `municipios`, `ciudades`, `tipos_asentamiento`, `codigos_postales`, `asentamientos`).
  * Enriquecimiento con los municipios y códigos postales clave del norte de Nayarit (Acaponeta, Rosamorada, Ruiz, Tecuala, San Blas, Tuxpan, Tepic).
  * Creación de la vista oficial `vista_consulta_codigo_postal` para autocompletar asentamiento, municipio y estado en los formularios de registro de alumnos, docentes y planteles.

---

## 5. Era 5: Base de Datos retoIguana, Extracción EMS y Cobertura Postal Nacional con Claves [00001 - ZZZZZ]

### Contexto y Características
Esta era consolida la arquitectura oficial e independiente de Reto Iguana y la cobertura total de la República Mexicana:
* **Base de Datos `retoIguana`**: Creación del esquema relacional limpio en MySQL 8.0, desvinculado por completo de `ciencias_basicas`.
* **10 Migraciones Oficiales en Laravel**: Sustitución y resguardo histórico de 28 migraciones heredadas no conformes en `database/migrations_olds/`, habilitando 10 migraciones puras sin `AUTO_INCREMENT` ni `ENUM`.
* **Extracción de Planteles EMS**: Extracción automática de 13,636 planteles de Educación Media Superior desde el catálogo oficial PDF con PyMuPDF, catalogando dinámicamente 36 subsistemas e infiriendo el código postal más próximo por localidad.
* **Población Postal Nacional Completa**: Ingesta masiva desde el catálogo oficial SEPOMEX (`CPdescarga.txt` / `CPdescarga.xls`) integrando los 32 estados, 2,486 municipios, 660 ciudades, 25 tipos de asentamiento, 31,875 códigos postales y 159,363 asentamientos en `retoIguana` y `cod_post`.
* **Claves Consecutivas Alfanuméricas `[00001 - ZZZZZ]`**: Adopción de identificadores alfanuméricos en base 36 de longitud fija (5 caracteres) para cada asentamiento en orden ascendente estricto (`00001` a `03EYR`), eliminando toda dependencia de autoincrementales numéricos.
* **Comandos Artisan Nativos**: `php artisan retoiguana:importar-planteles` y `php artisan retoiguana:poblar-codigos-postales` para administración continua.

