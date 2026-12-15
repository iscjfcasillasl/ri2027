# Plan de Acción PLA-020 (v1.0)
## Captura de Información de Input Text en Mayúsculas (UPPERCASE) y Mitigación de Overlay de Error de Livewire

---

## 1. Contexto
Durante la captura del pre-registro oficial de aspirantes (`/registro`), el usuario experimentó una pantalla cubierta por un recuadro oscuro/negro que bloqueaba el formulario. Paralelamente, se solicitó que toda la captura de información en los campos de entrada de texto (`input[type="text"]`) se realice en **mayúsculas** (**uppercase**).

Tras el análisis de diagnóstico profundo de logs en `storage/logs/laravel.log`:
1. **Causa del Recuadro Oscuro**: En peticiones asíncronas de Livewire (`/livewire/update`), el manejador de caché intentó acceder al driver inexistente `sqlite` (`could not find driver (Connection: sqlite)`) debido a un fallback residual de `config/database.php` y `config/cache.php`. Al generarse un error 500, el interceptor de excepciones retornaba una vista HTML (`errors.custom`) en lugar de JSON para Livewire, provocando que el cliente de Livewire inyectara su modal/backdrop oscuro de error en pantalla.
2. **Requerimiento de Mayúsculas**: La captura de nombres, apellidos, calle y números requería forzar la visualización y persistencia en mayúsculas sin depender de que el usuario presione la tecla Bloq Mayús.

---

## 2. Objetivo
1. Eliminar la causa raíz del error 500 y del overlay oscuro de Livewire, blindando las conexiones a MySQL, usando caché por archivos (`CACHE_STORE=file`) y respondiendo en JSON para peticiones de Livewire ante excepciones.
2. Implementar la captura en **mayúsculas (UPPERCASE)** en todos los campos de texto (`input[type="text"]`), tanto de manera instantánea en frontend (CSS `uppercase`, directiva Alpine y listener en captura) como en backend (`mb_strtoupper(..., 'UTF-8')`).

---

## 3. Metas
1. Modificar `config/database.php` para que la conexión predeterminada sea `mysql` (eliminando cualquier referencia residual a `sqlite`).
2. Configurar `CACHE_STORE=file` en `.env` y asegurar `mysql` en `config/cache.php`.
3. Proteger `IdentidadInstitucionalService` con doble bloque try-catch para evitar fallos catastróficos en caso de interrupción de caché.
4. Ajustar `bootstrap/app.php` para responder JSON a solicitudes con encabezado `X-Livewire` en excepciones.
5. Aplicar la directiva Alpine `@input="$el.value = $el.value.toUpperCase()"`, clases `uppercase` y placeholders en mayúsculas a los inputs de texto de `registro-aspirante.blade.php`.
6. Añadir hooks `updatedNombre`, `updatedPrimerApellido`, `updatedSegundoApellido`, `updatedCalle`, `updatedNumeroExterior` y `updatedNumeroInterior` con `mb_strtoupper(trim($valor), 'UTF-8')` en `RegistroAspirante.php`.
7. Crear prueba de regresión automatizada que verifique la captura en mayúsculas preservando acentos y la letra Ñ.

---

## 4. Alcance
* Archivos de configuración: `.env`, `config/database.php`, `config/cache.php`.
* Manejador de excepciones: `bootstrap/app.php`.
* Servicios: `app/Services/IdentidadInstitucionalService.php`.
* Componente y vista Livewire: `app/Livewire/RegistroAspirante.php`, `resources/views/livewire/registro-aspirante.blade.php`.
* Pruebas: `tests/Feature/PreRegistroWizardIdentidadCacheTest.php`.

---

## 5. Fuera de Alcance
* Modificación de campos de tipo `email` (`correo_electronico`), los cuales por estándar RFC deben conservarse y normalizarse en minúsculas.
* Modificación de campos de tipo `password` o `date`.

---

## 6. Reglas Aplicables
* Regla 4: Dominio 100% en español.
* Regla 5: Cero contraseñas en texto plano.
* Estándares institucionales RENAPO / SEPOMEX para nombres georreferenciados en mayúsculas UTF-8.

---

## 7. Entregables
1. `config/database.php` con `'default' => env('DB_CONNECTION', 'mysql')`.
2. `config/cache.php` con conexión `mysql` por defecto en driver de base de datos.
3. `.env` con `CACHE_STORE=file`.
4. `bootstrap/app.php` con respuesta JSON ante excepciones en solicitudes `X-Livewire`.
5. `app/Services/IdentidadInstitucionalService.php` con rescate total ante excepciones de caché.
6. `app/Livewire/RegistroAspirante.php` con hooks reactivos `updated*` y persistencia con `mb_strtoupper(..., 'UTF-8')`.
7. `resources/views/livewire/registro-aspirante.blade.php` con inputs reactivos en mayúsculas y listener JS global.
8. `tests/Feature/PreRegistroWizardIdentidadCacheTest.php` con `test_campos_de_texto_se_capturan_y_normalizan_en_uppercase`.

---

## 8. Implementación y Resultados
- **Cero Overlay Oscuro**: Con la caché en `file` y la conexión fija a `mysql`, se eliminaron todos los errores de driver SQLite. Al responder JSON en peticiones `X-Livewire`, Livewire no abre el modal oscuro iframe.
- **Captura en Mayúsculas en Tiempo Real**: Conforme el sustentante pulsa cualquier tecla, el valor del input se transforma automáticamente en mayúsculas en la pantalla y se almacena en el estado de Livewire con `mb_strtoupper` en UTF-8, garantizando que caracteres como `Á, É, Í, Ó, Ú, Ñ` se conserven fielmente.

---

## 9. Pruebas
- `tests/Feature/PreRegistroWizardIdentidadCacheTest.php`: 9 tests, 53 assertions (100% exitoso en 0.93s).
- `tests/Feature/PlantillaGlobalNavegacionSpaTest.php`: 9 tests, 68 assertions (100% exitoso en 0.85s).

---

## 10. Riesgos
- **Riesgo**: Desfase de cursor al forzar mayúsculas en dispositivos móviles antiguos.
- **Mitigación**: Se preservaron los punteros `selectionStart` y `selectionEnd` en el listener nativo para que el foco no salte al final del campo.

---

## 11. Siguiente Paso
Continuar con la validación de pruebas de extremo a extremo y soporte a sustentantes.
