# Guía de Integración: Componente Wizard & Tabs — Versión 2.1

Este documento establece el estándar oficial del proyecto para pestañas (`executive`, `pills` y `tabs`) y formularios por pasos (`wizard`) con soporte nativo para **Modo Oscuro** y **Heroicons**.

---

## 1. Novedades en la Versión 2.1
* **Soporte nativo para Heroicons en pestañas:** Ahora puedes pasar títulos simples (`'Resumen'`) o arreglos con ícono (`['label' => 'Resumen', 'icon' => 'chart-bar']`) o SVG personalizado (`['label' => 'Custom', 'svg' => '<svg ...>']`).
* **Corrección en navegación libre (`:wizard="false"`):** Garantiza que todas las pestañas sean clicables desde el inicio cuando se oculta la barra inferior de controles.
* **Variante predeterminada (`executive`):** Riel segmentado compacto con marcos unidos (`gap-1`) y pestaña activa elevada.

---

## 2. Pasos de Instalación

### Paso 1: Verificar `tailwind.config.js`
```javascript
export default {
  darkMode: 'class',
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
  ],
  theme: {
    extend: {},
  },
  plugins: [],
};
```

### Paso 2: Actualizar Estilos Globales (`resources/css/app.css`)
Reemplaza o agrega el bloque `@layer components` de la **v2.1** en `resources/css/app.css`.

### Paso 3: Registrar Controlador Alpine (`resources/js/app.js`)
Guarda `resources/js/components/wizard-tabs.js` e impórtalo antes de `Alpine.start()`:

```javascript
import './bootstrap';
import './components/wizard-tabs';
import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();
```

### Paso 4: Componentes Blade (`resources/views/components/`)
Verifica que existan los dos archivos:
* `wizard-tabs.blade.php`
* `wizard-step.blade.php`

---

## 3. Catálogo de Heroicons Incluidos

Puedes usar cualquiera de estos nombres en la llave `'icon'` sin escribir etiquetas `<svg>`:

* `'user'` — Perfil / Usuario
* `'building'` — Empresa / Corporativo
* `'map-pin'` — Ubicación / Sucursal
* `'check-circle'` — Confirmación / Validación
* `'chart-bar'` — Resumen / Estadísticas
* `'arrows-right-left'` — Movimientos / Transferencias
* `'shield-check'` — Auditoría / Seguridad
* `'cog'` — Configuración
* `'document-text'` — Documentos / Contratos
* `'credit-card'` — Facturación / Pagos

> **¿Necesitas otro Heroicon?** Puedes agregarlo al objeto `HEROICONS` en `wizard-tabs.js` o pasarlo directamente mediante la llave `'svg'`.

---

## 4. Referencia de Propiedades (`<x-wizard-tabs>`)

| Propiedad | Tipo | Defecto | Descripción |
| :--- | :--- | :--- | :--- |
| `steps` | `array` | `[]` | Lista de strings o arrays `['label' => '...', 'icon' => '...']`. |
| `variant` | `string` | `'executive'` | `'executive'`, `'pills'` o `'tabs'`. |
| `wizard` | `boolean` | `true` | `true` desbloquea pasos secuencialmente; `false` habilita todas las pestañas. |
| `validate` | `boolean` | `false` | `true` valida los campos `required` del paso actual antes de avanzar. |
| `show-controls` | `boolean` | `true` | Muestra los botones inferiores de navegación. |
| `submit-label` | `string` | `'Finalizar'` | Texto del botón de envío en el último paso. |
| `initial-step` | `int` | `1` | Pestaña activa al cargar la página. |

---

## 5. Ejemplos Prácticos

### Ejemplo 1: Wizard Ejecutivo con Heroicons y Validación
```blade
<form action="{{ route('empresas.store') }}" method="POST">
    @csrf

    <x-wizard-tabs
        :steps="[
            ['label' => '1. Identidad', 'icon' => 'building'],
            ['label' => '2. Ubicación', 'icon' => 'map-pin'],
            ['label' => '3. Confirmación', 'icon' => 'check-circle'],
        ]"
        variant="executive"
        :wizard="true"
        :validate="true"
        submit-label="Crear Empresa"
    >
        <x-wizard-step :number="1">
            <!-- Campos del paso 1 -->
        </x-wizard-step>

        <x-wizard-step :number="2">
            <!-- Campos del paso 2 -->
        </x-wizard-step>

        <x-wizard-step :number="3">
            <!-- Resumen final -->
        </x-wizard-step>
    </x-wizard-tabs>
</form>
```

### Ejemplo 2: Navegación Libre con Heroicons (Sin controles de Wizard)
```blade
<x-wizard-tabs
    :steps="[
        ['label' => 'Resumen General', 'icon' => 'chart-bar'],
        ['label' => 'Movimientos', 'icon' => 'arrows-right-left'],
        ['label' => 'Auditoría', 'icon' => 'shield-check'],
    ]"
    variant="executive"
    :wizard="false"
    :show-controls="false"
>
    <x-wizard-step :number="1">Contenido de Resumen...</x-wizard-step>
    <x-wizard-step :number="2">Contenido de Movimientos...</x-wizard-step>
    <x-wizard-step :number="3">Contenido de Auditoría...</x-wizard-step>
</x-wizard-tabs>
```