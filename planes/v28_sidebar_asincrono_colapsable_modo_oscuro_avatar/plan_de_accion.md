# Plan de Acción PLA-028
## Versión: v1.0
## Agentes: orquestador, arquitecto-datos, backend-laravel, frontend-livewire-filament, disenador-ui-ux, seguridad, qa-tester
## Fecha: 2026-10-19

---

### 1. Contexto
La plataforma Reto Iguana ITNN requiere una evolución integral de su interfaz de navegación y experiencia de usuario en el dashboard. Actualmente, las vistas de dashboard (`admin`, `evaluador`, `examen`) utilizan una barra lateral estática con iconografía mixta, sin soporte de colapso con botón centralizado flotante, sin modo oscuro, sin sistema de avatar diferenciado por género con fallback a iniciales, y sin una arquitectura asíncrona unificada para la navegación entre los módulos institucionales.

---

### 2. Objetivo
Diseñar e implementar el menú sidebar institucional, colapsable, accesible y reactivo de la plataforma Reto Iguana / InnovaTec del ITNN, con botón central exterior flotante, iconografía oficial Heroicons, tooltips en estado colapsado, submenús tipo acordeón auto-desplegables por ruta activa, sistema de tema claro/oscuro persistente sin flash, componente avatar inteligente con diferenciación de género ('M'/'F') y fallback a iniciales del nombre (`getUserInitials`), navegación asíncrona tipo SPA en el contenedor principal `#mainContent` con skeleton loaders y retención de estado, y esquema de persistencia en base de datos 5NF sin claves autoincrementales ni ENUMs.

---

### 3. Metas y Entregables
1. **Esquema de Base de Datos 5NF y Zero ENUMs (`2026_01_01_000025_crear_preferencias_usuario_y_auditoria_perfil.php`)**:
   - `cat_modos_tema`: Catálogo de temas (`light`, `dark`, `system`).
   - `cat_estilos_avatar`: Catálogo de avatares (`auto`, `genero`, `iniciales`, `imagen`).
   - `preferencias_usuario`: Clave primaria natural `curp` (CHAR 18), `codigo_modo_tema`, `sidebar_colapsado`, `codigo_estilo_avatar`, `secciones_abiertas`, `ultimo_modulo`, `fecha_creacion`, `fecha_actualizacion`.
   - `auditoria_perfil_usuario`: Auditoría con UUID `id_auditoria` CHAR(36), trazabilidad de cambios de perfil y preferencias.
   - Vistas: `user_preferences` (compatibilidad) y `vw_preferencias_usuario_detalle`.
   - Stored Procedures: `sp_guardar_preferencias_usuario` y `sp_obtener_preferencias_usuario`.
2. **Modelos Eloquent y Lógica de Negocio**:
   - `PreferenciaUsuario`, `CatModoTema`, `CatEstiloAvatar`, `AuditoriaPerfilUsuario`.
   - Actualización de `User`: relación `preferencias()`, accesores `gender`, `initials`, `theme_mode`, `sidebar_collapsed` y serialización automática en `$appends`.
   - Controlador `PreferenciaUsuarioController` con endpoints RESTful para consulta, actualización asíncrona de preferencias y carga modular.
3. **Componentes y Plantilla Maestra del Dashboard (`layouts/dashboard.blade.php`)**:
   - Integración de tokens CSS institucionales para Modo Claro y Modo Oscuro con clases automáticas sin parpadeo (anti-FOUC script en `<head>`).
   - Botón conmutador flotante en el centro vertical exacto (50% Y) del borde exterior derecho del sidebar con chevrons direccionales y tooltips accesibles.
   - Sidebar colapsable con transición fluida (260px expandido, 68px colapsado).
   - Iconos oficiales Heroicons (versión Outline en estado normal, Solid en activo).
   - Tooltips flotantes legibles a la derecha en modo colapsado con atributos ARIA.
   - Submenús tipo acordeón con rotación de chevrons y apertura automática si la ruta o sección activa pertenece al grupo.
   - Mapeo de navegación por roles: Admin (`ADM`), Coordinator (`COORD`), Evaluator (`DOC_EVAL`), Student (`ALUM`).
   - Navegación asíncrona mediante History API y fetch dinámico con skeleton loader y estado de error con reintento.
4. **Componente Avatar Dinámico y Menú de Usuario**:
   - Renderizado SVG vectorial masculino para género 'M'.
   - Renderizado SVG vectorial femenino para género 'F'.
   - Generación de iniciales con `getUserInitials(name)` cuando no existe especificación de género.
   - Menú desplegable accesible con atajo de teclado Escape, selector de tema claro/oscuro/sistema, enlaces de perfil y cierre de sesión seguro.
5. **Pruebas Automatizadas**:
   - Suite `tests/Feature/SidebarColapsableModoOscuroYAvatarTest.php` validando DDL, SPs, vistas, endpoints de preferencias, cálculo de iniciales, diferenciación de avatares, botón central flotante y accesibilidad.
