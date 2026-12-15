# Plan de Acción PLA-021: Refactorización 5NF, Claves Naturales, Imágenes CID, Folios Compactos y Filament RelationManagers

## 1. Contexto
En el marco de la evolución técnica de la plataforma Reto Iguana ITNN, se identificó la necesidad de erradicar anomalías de actualización y dependencias transitivas en `planteles_medio_superior`, eliminar folios excesivamente extensos que desbordan los contenedores visuales, estandarizar la incrustación MIME Content-ID (`cid:`) para logotipos institucionales en correos electrónicos evitando enlaces rotos, y descomponer la convocatoria en entidades granulares bajo 5ta Forma Normal (5NF) administrables desde Filament PHP con claves naturales y cascada.

## 2. Objetivo
Refactorizar y expandir la arquitectura relacional y de componentes hacia un modelo estricto de 5ta Forma Normal (5NF) con claves naturales, integridad referencial con `ON UPDATE CASCADE`, borrado lógico (`deleted_at`), vista consolidada de planteles (`vw_planteles_medio_superior_detalle`), generador de folios compactos Base32 de 9 caracteres (`RI27-XXXX`), incrustación CID nativa de Symfony Mailer para `logo_itnn.png` y RelationManagers en Filament Admin.

## 3. Metas
1. Migrar y disponibilizar el logotipo oficial en `public/images/logos/logo_itnn.png` y `storage/app/public/logos/logo_itnn.png`.
2. Implementar incrustación CID en todas las plantillas Blade de correo (`NotificacionPreRegistroMailable`, `NotificacionCodigoMfaMailable`, `NotificacionRecuperacionMailable`) con dimensiones fijas (`width="180"` `height="54"`), fallback Base64 y cero enlaces rotos.
3. Generar folios compactos e inmutables de 9 caracteres (`RI27-XXXX`) libres de caracteres ambiguos (`0`, `O`, `1`, `I`), encapsulados en badges responsivos `font-mono whitespace-nowrap`.
4. Refactorizar `planteles_medio_superior` eliminando redundancias de `municipio`, `localidad` y `entidad`, normalizar catálogo `cat_subsistemas` y crear la vista SQL optimizada `vw_planteles_medio_superior_detalle`.
5. Modelar relacionalmente la convocatoria en 5NF (`convocatoria_objetivos_especificos`, `cat_reglas_lineamientos`, `convocatoria_reglas`, `cat_tipos_actividad`, `convocatoria_cronograma` con check `fecha_fin >= fecha_inicio` y `deleted_at`).
6. Implementar los 3 RelationManagers en Filament Admin (`ObjetivosEspecificosRelationManager`, `ReglasRelationManager`, `CronogramaRelationManager`).
7. Desarrollar suite de pruebas automatizadas con 100% de aserciones pasando.

## 4. Alcance
- Base de datos MySQL 8+ (`retoIguana`), modelos Eloquent, servicios PHP (`RegistroParticipanteService`, `CatalogoPostalService`), componentes Livewire (`RegistroAspirante`), vistas Blade de correo, DDL SQL, y panel administrativo Filament.

## 5. Fuera de Alcance
- Módulos de InnovaTec, rúbricas de prototipos o ferias de proyectos.

## 6. Reglas Aplicables
- Cero claves autoincrementales (`AUTO_INCREMENT`).
- Cero `ENUM` en base de datos.
- Dominio 100% en español.
- Cero contraseñas en texto plano.
- Borrado lógico (`deleted_at`) en todas las entidades del dominio.
- Propagación en cascada (`ON UPDATE CASCADE`).
- Identidad central `personas.curp`.

## 7. Entregables
1. Script DDL SQL en `api/database/sql/ddl_5nf_convocatorias_planteles_vistas_procedimientos.sql` y migración `2026_01_01_000021_refactorizacion_5nf_convocatorias_planteles_y_folios.php`.
2. Archivos de logotipo migrados y plantillas Blade de correo con incrustación `$message->embed()` y badge de folio compacto.
3. Modelos Eloquent 5NF (`CatSubsistema`, `ConvocatoriaObjetivoEspecifico`, `CatReglaLineamiento`, `ConvocatoriaRegla`, `CatTipoActividad`, `ConvocatoriaCronograma`) y 3 `RelationManagers` en Filament Admin.
4. Pruebas automatizadas en `tests/Feature/Arquitectura5nfConvocatoriasPlantelesFoliosTest.php`.

## 8. Estado
**Completado** (100% verificado y validado con suite de pruebas y navegador).
