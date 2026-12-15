# Plan de Acción PLA-022: Arquitectura de Base de Datos Enterprise, Zero-Trust ORM y Normalización 5NF

## 1. Contexto
En el marco de los requerimientos de misión crítica y seguridad perimetral de datos para la plataforma Reto Iguana ITNN, se identificó la necesidad de implementar una arquitectura de base de datos cerrada (*Zero-Trust Data Layer / Database First*). En este paradigma, el motor de base de datos MySQL 8+ (InnoDB) es el único soberano del estado, transaccionalidad, integridad y reglas de negocio. Queda terminantemente prohibido el acceso directo a tablas físicas desde el ORM (Eloquent), Livewire o Filament. Toda lectura se canaliza por vistas SQL (`vw_*`) consumidas por modelos inmutables `ReadOnlyViewModel`, y toda escritura se ejecuta a través de procedimientos almacenados atómicos (`sp_*`) y funciones determinísticas (`fn_*`), garantizando inmutabilidad, cero borrado desde la plataforma web y trazabilidad forense inmutable con SHA-256.

## 2. Objetivo
Diseñar, compilar y desplegar la arquitectura relacional Enterprise en 5ta Forma Normal (5NF / PJNF) con desacoplamiento total del ORM, modelo de menor privilegio (PoLP), inmutabilidad de lecturas mediante vistas SQL, mutaciones atómicas vía Stored Procedures, funciones determinísticas para folios y CURP, y disparadores de auditoría forense con microsegundos `CURRENT_TIMESTAMP(6)`.

## 3. Metas
1. Normalización estricta a 5NF con reutilización ortogonal de entidades (SEPOMEX desacoplado, identidad central `personas.curp`, planteles, convocatorias).
2. Crear tabla inmutable `bitacora_auditoria_sistema` con clave primaria UUID v4 (`folio_auditoria CHAR(36)`) y hash SHA-256 (`hash_evento CHAR(64)`), registrando eventos de cascada y bajas forzosas exclusivas de DBA.
3. Compilar funciones determinísticas `fn_validar_curp` y `fn_generar_folio_compacto` (Base32 de 9 posiciones sin caracteres ambiguos `0/O/1/I`).
4. Compilar vistas SQL de lectura exclusiva: `vw_convocatorias_resumen`, `vw_planteles_medio_superior_detalle` y `vw_preregistros_detalle`.
5. Compilar procedimientos almacenados transaccionales: `sp_registrar_participante_reto`, `sp_actualizar_plantel_medio_superior` y `sp_consultar_preregistros` con manejo de excepciones `DECLARE EXIT HANDLER FOR SQLEXCEPTION` atómico (`ROLLBACK; RESIGNAL;`).
6. Configurar el desacoplamiento en Laravel 13 / Filament / Livewire mediante `ReadOnlyViewModel` (bloqueo en tiempo de ejecución de `create`, `save`, `update`, `delete`), Action Services (`RegistrarParticipanteAction`, `ActualizarPlantelAction`), y Resources de Filament con `canDelete = false`.
7. Formular la política de seguridad Zero-Trust en MySQL (`usr_web_portal`) con permisos exclusivos de `SELECT` en `vw_*` y `EXECUTE` en `sp_*` / `fn_*`.
8. Desarrollar suite de pruebas automatizadas Pest/PHPUnit verificando el desacoplamiento, inmutabilidad y atomicidad transaccional.

## 4. Alcance
- Motor de base de datos MySQL 8+ (`retoIguana`), DDL, vistas, rutinas almacenadas, disparadores, modelos Eloquent inmutables, Action Services, recursos de Filament y pruebas automatizadas.

## 5. Fuera de Alcance
- Módulos de InnovaTec, rúbricas de prototipos o ferias de proyectos.

## 6. Reglas Aplicables
- Cero claves autoincrementales (`AUTO_INCREMENT`).
- Cero `ENUM` en base de datos.
- Dominio 100% en español.
- Cero contraseñas en texto plano.
- Cero borrado físico o lógico desde la plataforma web (`canDelete = false`).
- Acceso exclusivo a vistas SQL para lecturas y Stored Procedures para escrituras.
- Integridad referencial con `ON UPDATE CASCADE ON DELETE RESTRICT`.
- Identidad central en `personas.curp`.

## 7. Entregables
1. Matriz de Reutilización, Normalización 5NF y Desacoplamiento ORM.
2. Script DDL Enterprise completo en `api/database/sql/ddl_enterprise_zerotrust_5nf.sql`.
3. Modelo base `ReadOnlyViewModel.php` y modelos de vista en `app/Models/Vistas/`.
4. Action Services en `app/Actions/Participantes/` y `app/Actions/Planteles/`.
5. Recurso Filament `PreregistroResource.php` y páginas asociadas con creación delegada a Stored Procedures y supresión de borrado.
6. Especificación de privilegios Zero-Trust (`GRANT`/`REVOKE`) para el usuario de base de datos de la aplicación.
7. Suite de pruebas automatizadas `tests/Feature/ArquitecturaZeroTrustEnterprise5nfTest.php`.

## 8. Estado
**Completado** (100% verificado en motor MySQL 8+, pruebas automatizadas pasando con 36 tests y 205 aserciones sin fallos).
