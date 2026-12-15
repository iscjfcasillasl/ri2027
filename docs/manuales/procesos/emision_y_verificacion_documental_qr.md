# Manual de Procesos — Emisión Documental y Verificación Pública por Folio/QR

> **Última actualización:** `[2026-12-15 | SPEC-002 / SPEC-006]`

## 1. Actores y Prerrequisitos
- **Actores:** Administrador Institucional (`SUPER_ADMIN` / `DIR_ITNN`), Diseñador/Coordinador con permisos granulares de plantillas, y Público / Validador Externo (consulta QR sin inicio de sesión).
- **Prerrequisitos:** Contar con convocatoria activa, perfil institucional del ITNN con logotipos vigentes y firma autógrafa autorizada.

## 2. Flujo Operativo Paso a Paso
1. **Ingreso al Estudio:** El usuario autorizado accede a `/dashboard/modulo/plantillas-documentos` y selecciona el tipo de documento (reconocimiento, constancia, oficio, kárdex o **Verificador Oficial QR**).
2. **Diseño o Clonación:** Puede crear una plantilla nueva, editar un borrador o clonar una versión existente dentro del cuerpo principal de la plataforma. Si intenta salir con cambios pendientes, el sistema solicita confirmación.
3. **Configuración del Verificador Oficial:** En la pestaña **Verificador Oficial QR**, el usuario con permiso de edición configura el título institucional, mensaje de autenticidad, pie oficial y sello visible para la consulta pública.
4. **Publicación y Congelación:** El usuario con permiso de publicación aprueba la versión oficial. Una vez vinculada a una convocatoria y emitida, la versión histórica queda congelada para preservar la integridad del Libro Maestro.
5. **Verificación Pública (`/verificar-documento/{folio}`):** Cualquier persona que escanee el código QR o ingrese el folio accede a la ficha oficial de vigencia (Vigente, Rectificado o Revocado) y puede descargar la constancia de validación (`/constancia`) sin exponer datos privados sensibles (CURP ni claves DRM).

## 3. Reglas de Negocio y Auditoría
- Ningún estudiante ni usuario sin permiso administrativo puede modificar, publicar o eliminar plantillas (`403 Forbidden`).
- Cada publicación, rectificación, emisión en lote o consulta de documento queda registrada en la bitácora institucional y en el Libro Maestro (25 registros por hoja).
