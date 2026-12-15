# Plan de Acción - PLA-035: Aplicación de Diseño Sidebar Central, Modo Claro/Oscuro en Tailwind v4, Contrastes WCAG AA, Búsqueda Postal por Estado/Municipio y Tipografía Moderna

## 1. Contexto
En revisiones visuales y pruebas de usabilidad sobre la plataforma Reto Iguana (vistas de administración, módulos del dashboard y formulario de registro):
1. El botón de colapso del sidebar en la línea externa no se mostraba adecuadamente y la conmutación de tema claro/oscuro no aplicaba estilos en utilidades Tailwind v4 por falta del `@custom-variant dark`.
2. Varios módulos presentaban bajo contraste (encabezados de módulos con `bg-gradient-to-r` renderizando sin fondo en Tailwind v4 y generando texto blanco sobre blanco, usuario en topbar con texto oscuro sobre fondo marino).
3. La tipografía presentaba variantes rústicas/cartoonish (`Lilita One` / `Nunito`).
4. El componente de búsqueda de códigos postales `<x-buscador-codigo-postal>` solo permitía búsqueda predictiva por texto, requiriéndose además la opción de búsqueda jerárquica por Estado y Municipio.

---

## 2. Objetivo
Asegurar la aplicación rigurosa del diseño institucional del sidebar con botón central flotante en la línea externa divisoria, habilitar la reactividad total del modo claro/oscuro en Tailwind v4, garantizar contrastes accesibles WCAG AA, modernizar la tipografía institucional (Inter + Montserrat) y dotar al buscador de domicilios de selección por Estado, Municipio y Asentamiento.

---

## 3. Metas
- [x] Configurar `@custom-variant dark (&:where(.dark, .dark *));` en Tailwind CSS v4 para que el tema claro/oscuro aplique a todas las clases `dark:*`.
- [x] Fijar `#sidebarCenterToggle` a 50% vertical en el borde derecho (`top: 50%; transform: translateY(-50%); right: -15px; z-index: 100 !important;`) con `overflow: visible` en el sidebar y breakpoint ajustado a `< 768px`.
- [x] Reemplazar tipografía `Lilita One` y `Nunito` por `Inter` (UI/textos) y `Montserrat` / `Plus Jakarta Sans` (encabezados).
- [x] Homologar contrastes WCAG AA en topbar (`text-white font-bold`, rol `text-amber-400`, íconos amber) y módulos (`bg-gradient-to-r` universal con fondo `#11244d` a `#0f766e` y texto `#ffffff`).
- [x] Implementar búsqueda por Estado y Municipio en `CatalogoPostalService`, `RegistroAspirante` y `<x-buscador-codigo-postal>`.
- [x] Pasar al 100% las pruebas de regresión y nuevas pruebas automatizadas.

---

## 4. Alcance
- `resources/css/app.css` y `resources/css/tokens.css`
- `resources/views/layouts/dashboard.blade.php`
- `resources/views/partials/dashboard-sidebar.blade.php`
- `resources/views/partials/theme-toggle.blade.php`
- `resources/views/partials/user-dropdown-menu.blade.php`
- `resources/views/dashboard/admin.blade.php`
- `resources/views/dashboard/modulos/seccion_banco_reactivos.blade.php`
- `app/Services/CatalogoPostalService.php`
- `app/Livewire/RegistroAspirante.php`
- `resources/views/components/buscador-codigo-postal.blade.php`
- `resources/views/livewire/registro-aspirante.blade.php`
- `tests/Feature/RegistroAspiranteAutocompletadoTest.php`

---

## 5. Fuera de Alcance
- Módulos de InnovaTec y ferias de prototipos (Regla Absoluta #10).
- Alteración de claves primarias naturales o esquemas 5NF.

---

## 6. Reglas Técnicas Aplicadas
- **Cero claves autoincrementales y Cero ENUMs**: Se mantienen claves naturales y catálogos normalizados.
- **Identidad CURP**: `personas.curp` se mantiene como entidad raíz.
- **Resolución Postal**: Toda selección resuelve `id_asentamiento` (CHAR 5) y `codigo_postal` (CHAR 5).
- **Dominio 100% en español**: Métodos y atributos con nomenclatura oficial en español.

---

## 7. Entregables
1. **Reglas CSS Tailwind v4**: Soporte de clase `.dark` e utilidades de gradiente legadas.
2. **Tipografía Oficial Moderna**: Google Fonts `Inter` y `Montserrat` integradas globalmente.
3. **Sidebar Institucional**: Botón central en la línea externa, sin cortes y adaptable a tablets/escritorio.
4. **Buscador Domiciliario Dual**: Pestañas de búsqueda rápida y búsqueda por Estado y Municipio.
5. **Suite de Pruebas**: 8 pruebas unitarias y de integración pasando al 100%.

---

## 8. Verificación de Pruebas
- `RegistroAspiranteAutocompletadoTest`: 8 pruebas pasando (64 aserciones).
- `SidebarFullHeightEIntegridadLoginPortadaTest`: 5 pruebas pasando.
- `PreRegistroWizardIdentidadCacheTest`: 9 pruebas pasando.
- `PlantelesEmsYValidacionesSeguridadTest`: 7 pruebas pasando.
- Compilación de Vite: `npm run build` exitosa en menos de 1 segundo.
