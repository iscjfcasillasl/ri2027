# Plan de Acción - PLA-018: Pre-Registro Oficial Reto Iguana en Wizard Livewire, Identidad Institucional en Caché, DDL MySQL con Triggers y Carga Ágil

## 1. Identificación y Metadatos
* **Identificador**: PLA-018
* **Versión**: v1.0
* **Fecha de Planificación y Ejecución**: 2026-10-16
* **Agentes Responsables**: `orquestador` (Coordinación), `arquitecto-datos` (DDL MySQL, triggers, índices y claves naturales), `backend-laravel` (Servicios, caché, validaciones RFC/RENAPO), `frontend-livewire-filament` (Wizard Livewire compacto a ancho completo, footer con logos optimizados), `seguridad` (Auditoría, validación estricta y unicidad), `qa-tester` (Pruebas unitarias y de integración).

---

## 2. Contexto
El pre-registro de aspirantes a la Olimpiada del Conocimiento Reto Iguana requería una evolución integral hacia un **Wizard responsivo paso a paso** embebido en el contenedor principal a ancho completo (`w-full max-w-none px-4 sm:px-6 lg:px-10`), erradicando bloqueos por peticiones reactivas constantes (`wire:model.live`), eliminando consultas SQL repetitivas en cada render mediante caché permanente (`Cache::rememberForever`), blindando la integridad referencial en MySQL (InnoDB) con propagación `ON UPDATE CASCADE`, triggers de normalización y auditoría inmutable, y previniendo saltos visuales (*CLS*) en el footer mediante dimensiones fijas y carga diferida (`loading="lazy"`).

---

## 3. Objetivos Fundamentales
1. **Persistencia y Caché de Identidad Institucional**: Crear tabla `identidad_institucional` en MySQL, con `IdentidadInstitucionalService` inyectando metadatos en memoria (`Cache::rememberForever`) para encabezado y pie.
2. **Footer Optimizado contra CLS**: Actualizar `footer-institucional.blade.php` con logotipos ITNN y Reto Iguana en SVG/WebP, dimensiones explícitas (`width`/`height`), `loading="lazy"` y compatibilidad `wire:navigate`.
3. **Wizard de Pre-Registro Compacto**: Implementar wizard de 3 pasos en `RegistroAspirante`:
   - **Paso 1**: Identidad y Datos Personales (CURP 18 caracteres, Teléfono 10 dígitos con máscara `x-mask`, Correo RFC, Género, Fecha Nacimiento).
   - **Paso 2**: Procedencia Académica y Categoría (Estado, Municipio, Plantel en cascada y Selección Multi-Eje).
   - **Paso 3**: Domicilio Geográfico y Confirmación (Localidad/CP, Calle, Números, Términos y Confirmación).
4. **Carga Ágil y Reactividad Eficiente**: Validar exclusivamente el paso activo antes de transicionar, usar `wire:model.blur` para evitar roundtrips HTTP en cada tecla, e indicadores visuales de `wire:loading`.
5. **Integridad Relacional y Triggers en MySQL**:
   - `ON UPDATE CASCADE ON DELETE RESTRICT` en llaves foráneas.
   - Índice único compuesto `(codigo_convocatoria, curp_alumno)` en `inscripciones` para impedir duplicados en la misma edición.
   - Triggers `BEFORE INSERT / BEFORE UPDATE` en `personas` para forzar mayúsculas en CURP y minúsculas en correo.
   - Tabla inmutable `bitacora_cambios_catalogos` con trigger `AFTER UPDATE` para auditar modificaciones de claves primarias.
6. **Script DDL Exportable y Migraciones**: Generar migración Laravel 20 y archivo SQL nativo en `database/sql/`.

---

## 4. Paleta y Diseño
Se utiliza la paleta oficial de la Convocatoria 2027:
* Azul Rey (`#1A4FD6`), Azul Marino (`#11244D`), Amarillo Oro (`#FFC81F`), Verde Iguana (`#5BB12A`), Naranja Acento (`#F7650F`).
* Rejilla responsiva multi-columna: `grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4`.

---

## 5. Reglas Técnicas y DoD
* Cero claves autoincrementales: códigos descriptivos cortos (`ITNN`, `RETO_IGUANA`, folios naturales).
* Cero tipos ENUM: estados y catálogos resueltos por tablas normalizadas.
* Dominio 100% en español.
* Suite de pruebas automatizadas en verde.

---

## 6. Resultados de Validación y Estado
* **Migración y Esquema MySQL**: Migración `2026_01_01_000020_crear_identidad_institucional_y_bitacora_catalogos.php` ejecutada exitosamente.
* **Script DDL Oficial**: Generado en `database/sql/ddl_identidad_auditoria_triggers.sql`.
* **Suite de Pruebas Automatizadas**: `tests/Feature/PreRegistroWizardIdentidadCacheTest.php` ejecutada exitosamente con **8 tests y 47 aserciones (100% OK)** en 0.9 segundos.
* **Tiempos de Respuesta HTTP (Apache)**: `/registro` respondiendo en **456 ms** con ancho completo y Wizard en 3 pasos.
* **Estado Final**: **Completado y Verificado**.

