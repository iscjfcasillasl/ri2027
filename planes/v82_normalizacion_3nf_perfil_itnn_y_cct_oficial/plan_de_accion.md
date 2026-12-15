# Plan de Acción PLA-082: Normalización 3NF/BCNF de perfil_institucional_itnn, CCT Oficial 18DIT0005W y Arquitectura Cero JSON

## 1. Contexto
La entidad `perfil_institucional_itnn` y la configuración sede del Instituto Tecnológico del Norte de Nayarit presentaban tres aspectos técnicos críticos que requerían intervención formal:
1. **Redundancia Geográfica y Dependencias Transitivas (Violación 3NF/BCNF)**: Almacenaba columnas físicas `estado`, `municipio` y `colonia_comunidad` junto a la dupla referencial `(id_asentamiento, codigo_postal)`. Toda resolución geográfica debe obtenerse exclusivamente a través de la vista maestra `vista_consulta_codigo_postal`.
2. **Atributos Multivaluados Rígidos (Violación 1NF)**: Almacenaba redes sociales y teléfonos como columnas fijas en la tabla principal, violando la 1NF y limitando la extensibilidad.
3. **Regla Absoluta Cero JSON**: La arquitectura de Reto Iguana prohíbe terminantemente almacenar o empaquetar datos en formato JSON en el motor de base de datos. Toda relación debe modelarse bajo el patrón `maestro -> detalle -> catálogo`.
4. **Homologación de CCT Oficial del ITNN**: La clave de centro de trabajo oficial del ITNN es **`18DIT0005W`** (reemplazando la clave transitoria `18DIT0002Z`).

## 2. Objetivo
Ejecutar la normalización avanzada 3NF/BCNF de `perfil_institucional_itnn`, homologar la clave oficial `18DIT0005W` con propagación en cascada, desacoplar redes sociales y teléfonos en un esquema relacional puro `maestro -> detalle -> catálogo` sin funciones ni objetos JSON, e implementar triggers de auditoría integrados con `bitacora_auditoria_sistema`.

## 3. Metas
- [x] Homologar la clave oficial del ITNN a `18DIT0005W` en `planteles_medio_superior`, `perfil_institucional_itnn`, `planteles_configuracion` y código base.
- [x] Eliminar de `perfil_institucional_itnn` las columnas redundantes `estado`, `municipio` y `colonia_comunidad`.
- [x] Eliminar las columnas fijas de redes y teléfonos, migrando los datos preexistentes a relaciones 1:N.
- [x] Crear los catálogos `cat_redes_sociales` y `cat_tipos_telefono` sin autoincrementales ni ENUMs.
- [x] Crear las tablas detalle `perfil_redes_sociales` y `perfil_telefonos_contacto` con claves compuestas naturales y cascadas `ON UPDATE CASCADE ON DELETE CASCADE`.
- [x] Reconstruir la vista `vw_perfil_institucional_completo` para resolver geografía en tiempo real vía `vista_consulta_codigo_postal`.
- [x] Implementar triggers de auditoría (`AFTER UPDATE`, `AFTER DELETE`) con SHA-256 en texto plano, sin JSON.
- [x] Implementar Stored Procedures Zero-Trust para la manipulación de redes y teléfonos.
- [x] Certificar la suite con 100% de pruebas en verde y 0 deudas en `AccesoDatosSpOnlyTest`.

## 4. Alcance
- **Migración DDL**: `api/database/migrations/2026_10_29_000092_normalizacion_3nf_perfil_itnn_y_cct_oficial.php`.
- **Servicios y Modelos**: `PerfilInstitucionalService.php`, `User.php`, `PlantelConfiguracionResource.php`.
- **Base de Datos**: Tablas `perfil_institucional_itnn`, `cat_redes_sociales`, `perfil_redes_sociales`, `cat_tipos_telefono`, `perfil_telefonos_contacto`, triggers y procedimientos almacenados.
- **Pruebas Automatizadas**: `tests/Feature/NormalizacionPerfilInstitucionalItnnTest.php`.

## 5. Fuera de alcance
- Uso de funciones o columnas JSON (`JSON_OBJECT`, `JSON_ARRAYAGG`, `JSON_EXTRACT`).
- Tablas con claves autoincrementales o tipos `ENUM`.

## 6. Reglas aplicables
- Regla Técnica 1: Cero claves autoincrementales; claves compuestas naturales.
- Regla Técnica 2: Cero tipos ENUM.
- Regla Técnica 3: Cero JSON relacional; arquitectura estricta `maestro -> detalle -> catálogo`.
- Regla Técnica 4: Dominio 100% en español.
- Política Zero-Trust (SP-Only).

## 7. Entregables
1. **Migración Laravel DDL 92**: `2026_10_29_000092_normalizacion_3nf_perfil_itnn_y_cct_oficial.php`.
2. **Catálogos y Tablas Relacionales**:
   - `cat_redes_sociales` y `perfil_redes_sociales` (PK: `clave_plantel`, `codigo_red_social`).
   - `cat_tipos_telefono` y `perfil_telefonos_contacto` (PK: `clave_plantel`, `codigo_tipo_telefono`, `numero`).
3. **Vistas SQL Relacionales Desacopladas**:
   - `vw_perfil_institucional_completo` con `JOIN` a `vista_consulta_codigo_postal`.
   - `vw_perfil_redes_sociales_detalle` y `vw_perfil_telefonos_detalle`.
4. **Triggers de Auditoría**: `trg_perfil_itnn_after_update` y `trg_perfil_itnn_after_delete` registrando en `bitacora_auditoria_sistema`.
5. **Stored Procedures Zero-Trust**:
   - `sp_obtener_redes_sociales_plantel`, `sp_guardar_red_social_plantel`, `sp_eliminar_red_social_plantel`.
   - `sp_obtener_telefonos_plantel`, `sp_guardar_telefono_plantel`, `sp_eliminar_telefono_plantel`.
6. **Suite de Pruebas**: `NormalizacionPerfilInstitucionalItnnTest.php` (7 casos de prueba al 100% verde).

## 8. Implementación
- Se ejecutó la migración 92 en MariaDB/MySQL.
- Se propagó la clave oficial `18DIT0005W` con `ON UPDATE CASCADE` actualizando registros vinculados.
- Se removieron 13 columnas redundantes y fijas de `perfil_institucional_itnn`.
- Se migraron los datos preexistentes hacia las tablas 1:N.
- Se actualizaron las constantes del código en `PerfilInstitucionalService::CLAVE_PLANTEL_ITNN`, `User::getClavePlantelAsignadaAttribute` y `PlantelConfiguracionResource`.

## 9. Pruebas
- `NormalizacionPerfilInstitucionalItnnTest.php`: 7 tests, 24 aserciones, 100% aprobadas.
- `AccesoDatosSpOnlyTest.php`: 2 tests, 8 aserciones, 0 deudas en baseline SP-Only.
- Suite global de planteles (23 tests, 222 aserciones): 100% aprobadas.

## 10. Riesgos
- Código heredado que consulte directamente las columnas eliminadas en `perfil_institucional_itnn`: Mitigado mediante la vista `vw_perfil_institucional_completo` y el procedimiento `sp_obtener_perfil_institucional`, los cuales exponen los alias `estado`, `municipio` y `colonia_comunidad` resueltos en tiempo real desde `vista_consulta_codigo_postal`.

## 11. Siguiente paso
Entrega final y certificación técnica con el usuario.
