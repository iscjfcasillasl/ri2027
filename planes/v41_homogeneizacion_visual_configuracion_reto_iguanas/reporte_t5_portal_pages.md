# T5 — Homogeneización visual de páginas públicas, registro y sala de examen (PLA-041)

- **Fecha:** 2026-10-22
- **Agente:** `frontend-livewire-filament` → rol `ui-portal-pages`
- **Shared task:** `task-4` (revisión 2, en progreso → completada)
- **Documento normativo:** [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)
- **Fuentes de tema (solo lectura, no editadas):** `api/resources/css/tokens.css`,
  `api/resources/css/themes/theme-default.css`, `api/public/css/theme-default.css`
  (generado), `api/resources/css/app.css`.

---

## 1. Archivos modificados (13)

| Archivo | Antes | Después |
|---|---|---|
| `api/resources/views/livewire/paginas/inicio.blade.php` | 26 335 B | 23 401 B |
| `api/resources/views/livewire/paginas/convocatorias.blade.php` | 8 520 B | 7 906 B |
| `api/resources/views/livewire/paginas/categorias.blade.php` | 8 852 B | 8 037 B |
| `api/resources/views/livewire/paginas/cronograma.blade.php` | 9 205 B | 7 389 B |
| `api/resources/views/livewire/paginas/premiacion.blade.php` | 9 636 B | 8 810 B |
| `api/resources/views/livewire/paginas/resultados.blade.php` | 5 905 B | 5 000 B |
| `api/resources/views/livewire/paginas/contacto.blade.php` | 6 581 B | 6 819 B |
| `api/resources/views/livewire/paginas/privacidad.blade.php` | 4 211 B | 3 843 B |
| `api/resources/views/livewire/paginas/terminos.blade.php` | 3 098 B | 2 760 B |
| `api/resources/views/livewire/paginas/verificar-documento.blade.php` | 9 559 B | 8 449 B |
| `api/resources/views/livewire/registro-aspirante.blade.php` | 42 654 B | 36 125 B |
| `api/resources/views/livewire/evaluacion-psicometrica-aspirante.blade.php` | 19 567 B | 19 459 B |
| `api/resources/views/livewire/sala-examen.blade.php` | 31 513 B | 31 452 B |

**Ningún archivo fuera del scope de `task-4` fue tocado**: no se editó CSS, layouts,
partials, auth, dashboard, Filament, emails, exports, `.env`, BD ni bitácora.

---

## 2. Mapeo aplicado (legado → sistema PLA-041)

| Legado | Reemplazo aplicado |
|---|---|
| `<style>` cromáticos y `style="background: linear-gradient(#11244d … #0f766e)"` | `ri-page-header` (gradiente por tokens) / `bg-[var(--ri-*)]` |
| `style="color:#fff !important"` | clases del tema (`ri-page-title`, `ri-page-subtitle`, `ri-page-kicker`) |
| Hex ad-hoc `#11244d`, `#142340`, `#1a3a6c`, `#0f766e`, `#1b396a`, `#152e55`, `#facc15`… | `var(--ri-primary)`, `var(--ri-accent)`, `var(--ri-gold)`, `var(--ri-marino-*)`, `var(--ri-oro-*)` |
| `bg-gradient-to-r from-amber-400 …` (botones) | `ri-btn ri-btn-primary` / `ri-btn ri-btn-gold` / `ri-btn ri-btn-secondary` / `ri-btn ri-btn-outline` |
| Tarjetas `bg-white rounded-2xl border shadow-*` | `ri-card` / `ri-card-flat` / `ri-card-header` / `ri-card-body` |
| Tablas ad-hoc (`bg-rey-700`, `divide-y`) | `ri-table` (thead/tbody por el tema) |
| Pills de estado (`bg-amber-100`, `bg-blue-100`, …) | `ri-badge` + `ri-badge-primary/gold/accent/muted` |
| Alertas/notas (`bg-slate-50 border…`) | `ri-alert ri-alert-info` (notas), `ri-alert-danger` (error en sala) |
| Métricas (calificación, aciertos, efectividad, fechas) | `ri-stat-card`, `ri-stat-value`, `ri-stat-label` |
| Filtros de resultados (botones) | `ri-tabs` + `ri-tab` + `.is-active` |
| Inputs con clases sueltas + `dark:*` | `ri-label`, `ri-input`, `ri-select`, `ri-error`, `ri-help` |
| `rounded-3xl`, `shadow-xl` ad-hoc en secciones | radios/sombras del tema (`ri-card`, `ri-page-header`, `ri-empty`) |
| Kicker/título de sección (`text-[10px] uppercase`, `text-3xl text-rey-900`) | `ri-page-kicker` / `ri-page-title` / `ri-section-kicker` / `ri-section-title` |
| Paleta secundaria `rey-*`, `naranja-*`, `iguana-*` en UI | `var(--ri-primary/amber/accent/…)` y variantes de badge |
| Emojis/FA de estatus | conservados (son contenido, no color) |

**Tipografía:** solo Inter (cuerpo) y Montserrat (`font-display`, títulos). Se
verificó con búsqueda que no quedan `Lilita One`, `Nunito`, `Kalam`,
`Plus Jakarta Sans` ni `font-lema` en las 13 vistas. `font-mono` se conserva
únicamente para identificadores (CURP, folios, periodos, hash) por legibilidad;
no es una fuente de marca y ya se usaba antes.

**Sala de examen y evaluación psicométrica (shell oscuro):** superficies en
`var(--ri-marino-950/900/800/700/600)`, texto en blancos/`var(--ri-cielo-100..300)`,
acentos/CTA en `var(--ri-gold)`/`var(--ri-accent)`/`var(--ri-amber)`; temporizador
con estados `gold` (alerta) y `amber` (crítico) con `animate-pulse/bounce`; opciones
A-D con letra sobre `gold` cuando están seleccionadas. Sin hex sueltos.

---

## 3. Elementos estrictamente preservados

### 3.1 `inicio.blade.php` (carrusel Alpine)
- `x-data` completo con `activeSlide`, `slidesCount: 5`, `itemsPerView()`,
  `maxSlide()`, `next()`, `prev()`, `goTo()` y `x-init` con el listener de
  `resize` → **intactos**.
- `:style="'transform: translateX(-' + (activeSlide * (100 / itemsPerView())) + '%);'"`
  → **intacto** (no es color; es el desplazamiento del carrusel).
- `x-for` de los dots, `:class` de estado activo, `:aria-label` → intactos.
- Datos PHP: `$convocatoria->anio/nombre/lema/objetivo_general/periodo/sede_campus`
  y rutas `registro.aspirante`, `convocatoria`, `categorias`, `premiacion`, `login`.

### 3.2 `registro-aspirante.blade.php` (wizard de pre-registro)
- **14** `wire:model.blur` conservados (CURP, género, fecha, nombres, apellidos,
  calle, números, teléfono, correo, semestre, términos, privacidad).
- **12** `id` de formulario intactos (`curp`, `codigo_genero`, `fecha_nacimiento`,
  `nombre`, `primer_apellido`, `segundo_apellido`, `calle`, `numero_exterior`,
  `numero_interior`, `telefono`, `correo_electronico`, `semestre`).
- Acciones Livewire intactas: `irAlPaso(1..3)`, `siguientePaso`, `pasoAnterior`,
  `toggleEje()`, `registrar` (`wire:submit.prevent`), `reiniciar`; `wire:loading*`.
- `x-data` + `@input` de normalización (mayúsculas, solo dígitos CURP/teléfono,
  trim/lower de correo) intactos, y el `<script>` de `forzarMayusculasInputs`.
- Componentes `<x-buscador-codigo-postal>` y `<x-buscador-plantel-procedencia>`
  con todos sus atributos (`:postal-resuelto`, `wire-*`, etc.) intactos.
- Estructura de 3 pasos, validaciones `@error` y textos institucionales sin cambios.
- **Corrección:** la etiqueta `<div class="bg-white … shadow-s            <!-- Stepper…`
  estaba mal cerrada (faltaba `>`); se cerró correctamente. No cambia lógica.
- Logos del banner migrados a rutas oficiales de `docs/sistema-diseno-visual.md`
  (`images/logos/logo_itnn.png`, `images/logos/logo-reto-iguana.png`; ambas
  responden HTTP 200).

### 3.3 `resultados.blade.php`
- `@if ($totalPublicados === 0 || $resultados->isEmpty())`, `@foreach ($ejes …)`,
  `wire:click="cambiarEje('{{ $eje->codigo_eje }}')"`, `$filtroEje`,
  `@foreach ($resultados as $r)` con `posicion_ranking`, `folio_participante`,
  `nombre_alumno`, `nombre_plantel`, `subsistema_siglas`, `calificacion_obtenida`
  → intactos.

### 3.4 `sala-examen.blade.php` (cronometrado)
- `wire:poll.30s="sincronizarEstado"`, `session('error')`.
- `x-data="temporizadorExamen({{ $segundos_restantes }}, {{ $finalizado ? 'true' : 'false' }})"`,
  `x-init="iniciar()"`, `x-text="formateado"`, `esCritico`/`esAlerta` y el `<script>`
  con `@this.tiempoAgotado()` → **intactos**.
- Acciones: `seleccionarRespuesta`, `preguntaAnterior`, `preguntaSiguiente`,
  `abrirModalFinalizar`, `cambiarPregunta({{ $idx }})`,
  `cerrarModalFinalizar`, `finalizarExamen` → intactas.
- Datos: `$folio_examen`, `$alumno[...]`, `$duracion_minutos`, `$totalContestadas`,
  `$total_reactivos`, `$reactivoActual[...]`, `$respuestas`, `$resultados_publicados`,
  `$calificacion`, `$aciertos`, `$codigo_estado`, `$notificacion_guardado`,
  `$mostrar_modal_finalizar` → intactos. Modal de confirmación y auto-envío intactos.

### 3.5 `evaluacion-psicometrica-aspirante.blade.php`
- `$paso_actual` (`VOCACIONAL`, `INVITACION_IQ`, `IQ_TEST`, `RESULTADOS`),
  `$reactivosVocacionales`, `$respuestas_vocacionales`, `$reactivosIQ`,
  `$respuestas_iq`, `$perfil_vocacional`, `$area_primaria_nombre`,
  `$area_secundaria_nombre`, `$clasificacion_iq`, `$ci_percentil`, `$folio_inscripcion`,
  `$inscripcion->alumno?->persona?->nombre_completo` y acciones
  `seleccionarRespuestaVocacional`, `guardarVocacional`, `aceptarTestIQ`,
  `omitirTestIQ`, `seleccionarRespuestaIQ`, `guardarIQ` → intactos.

---

## 4. Validación ejecutada

| Prueba | Comando / método | Resultado |
|---|---|---|
| Compilación Blade | `C:\xampp\php\php.exe artisan view:cache` (en `api/`) | ✅ `Blade templates cached successfully` |
| Limpieza de caché de vistas | `php artisan view:clear` | ✅ ejecutado al cierre |
| Hex sueltos en las 13 vistas | regex `#[0-9a-fA-F]{3,8}` | ✅ **0** coincidencias |
| Bloques `<style>` cromáticos | búsqueda `<style` | ✅ **0** |
| `style="…color/fondo…"` | búsqueda `style="` | ✅ solo quedan 3 usos **no cromáticos** y dinámicos (ver §5) |
| `!important` | búsqueda | ✅ **0** |
| `rgb()/rgba()` inline | búsqueda | ✅ **0** |
| Paleta cromática ad-hoc (`rey-*`, `naranja-*`, `iguana-*`, `teal-*`, `amber-*`, `emerald-*`, `blue-*`, `purple-*`, `rose-*`, `red-*`, `slate-950`…) | regex de utilidades Tailwind | ✅ **0** en las 13 vistas (los neutros `slate-*` se conservan porque equivalen a `--ri-text/--ri-border`) |
| Variantes `dark:*` cromáticas | búsqueda | ✅ **0** |
| Fuentes prohibidas | `Lilita|Nunito|Kalam|Plus Jakarta|font-lema` | ✅ **0** |
| Balance de etiquetas HTML | conteo open/close de 23 etiquetas por archivo | ✅ 13/13 sin desbalances |
| Smoke HTTP de rutas públicas | `Invoke-WebRequest` a `http://localhost/retoiguana/api/public` | ✅ 11/11 con **200** |

Rutas verificadas: `/`, `/convocatoria`, `/categorias`, `/cronograma`, `/premiacion`,
`/resultados`, `/contacto`, `/aviso-de-privacidad`, `/terminos-de-uso`, `/registro`,
`/verificar-documento/ABC123`.

También se verificó en el HTML renderizado:
- `/` conserva `activeSlide: 0`, `slidesCount: 5` y el `translateX` del carrusel;
  `ri-page-header`, `ri-card`, `ri-btn-primary/secondary/gold` presentes y 0 clases
  de paleta heredada.
- `/registro` conserva `wire:model.blur="curp"`, `id="curp"`,
  `wire:submit.prevent="registrar"`, los `ri-label/ri-input/ri-select/ri-badge`.
- Logos oficiales `images/logos/logo_itnn.png` y `logo-reto-iguana.png` → HTTP 200.

---

## 5. Excepciones y deuda justificada

1. **3 atributos `style="…"` restantes (no cromáticos, dinámicos):**
   - `inicio.blade.php`: `:style="'transform: translateX(…)'"` (binding Alpine del carrusel).
   - `evaluacion-psicometrica-aspirante.blade.php`: `style="width: {{ $ci_percentil }}%"` (barra del percentil).
   - `sala-examen.blade.php`: `style="width: {{ … }}%"` (barra de avance).
   Ninguno define color ni fondo; son datos calculados en tiempo de render.
2. **`ri-prosa`** se usó para Privacidad/Términos (ya existe en `app.css`) en lugar
   de reescribir listas. `padding/rounded` decorativos neutros se mantienen.
3. **`font-mono`** solo para identificadores (CURP, folios, periodos) por
   requerimiento funcional de legibilidad; no es una fuente de marca.
4. **No se creó ninguna clase nueva** en CSS: todo se resolvió con clases del tema
   (`ri-*`) y utilidades que referencian `var(--ri-*)`. Si el diseño requiere una
   clase nueva, queda a cargo del Lead/`disenador-ui-ux` en `theme-default.css`.

---

## 6. Dependencia crítica para el cierre (⚠ requiere acción del Lead/QA)

Las vistas usan utilidades Tailwind con tokens arbitrarios
(`bg-[var(--ri-marino-900)]`, `text-[var(--ri-gold)]`, `border-[var(--ri-marino-700)]`,
`bg-[var(--ri-accent)]`, … = **51 clases únicas**) y varias utilidades de layout
nuevas (`size-14`, `size-16`, `size-20`, `size-72`, `text-[var(--ri-cielo-300)]`, …).

El bundle actual (`api/public/build/assets/app-BrF3V6FP.css`, compilado **antes** de
estas ediciones) **no contiene** esas clases: Tailwind v4 las genera en build. Por
tanto, hasta que se ejecute en `api/`:

```powershell
npm run build
```

las páginas conservarán estructura y las clases del tema ya compiladas
(`ri-*`, que sí están en el bundle), pero **perderán los colores/medidas de las
utilidades nuevas** (fondo del shell de examen, chips de área, botones con token,
círculos numerados, etc.). No se ejecutó `npm run build` por la restricción
explícita de la tarea. **Es imprescindible compilar antes de la revisión visual
final** (plan PLA-041, fase G).

Nota: el shell de examen (`layouts/app.blade.php`, scope de T6) ya usa
`style="background-color: var(--ri-marino-950)"` para garantizar el fondo sin build;
las vistas de examen asumen ese shell ya homologado.

---

## 7. Riesgos y observaciones

| Riesgo | Estado / mitigación |
|---|---|
| Build pendiente → colores/medidas nuevas ausentes hasta `npm run build` | Documentado (§6); acción del Lead/QA. |
| El layout público (T4) envuelve las páginas que no son `inicio`/`registro` en `w-full max-w-7xl mx-auto ri-card p-6 sm:p-8`, por lo que mis `ri-card` internos quedan anidados dentro de otra tarjeta | Visualmente aceptable (borde/sombra sutiles), pero conviene que el Lead decida si T4 debe quitar esa tarjeta contenedora para las páginas de contenido. No modifiqué el layout. |
| Modo oscuro del portal | Las páginas usan tarjetas blancas del tema; el modo oscuro se rige por `html.dark` en el shell (T4) y no fue posible verificarlo visualmente con build pendiente. |
| Contraste WCAG AA | Los pares usados son los canónicos del tema (navy/blanco, teal/blanco, gold/marino-950, guinda/naranja-50). Pendiente de verificación con build final. |
| Otros agentes con scopes disjuntos | Sin solapamiento: no edité layouts, partials, auth, dashboard ni Filament. `view:cache` global compila también sus vistas y pasó. |
| Validaciones/reglas de negocio del wizard y del examen | Sin cambios: solo clases y estructura visual; se auditó cada `wire:model`/`id`/`wire:click`/Alpine. |

---

## 8. Criterios de aceptación

- [x] Coherencia visual: mismas clases/tokens que el resto del portal (`ri-*`, `var(--ri-*)`).
- [x] Funcionalidad Livewire/Alpine intacta (auditada por conteo y smoke de rutas).
- [x] Compilación Blade correcta (`view:cache` OK) y `view:clear` ejecutado.
- [x] Sin hex sueltos, sin `<style>` cromáticos, sin fuentes retiradas.
- [ ] Verificación visual final con `npm run build` (dependencia externa, §6).
