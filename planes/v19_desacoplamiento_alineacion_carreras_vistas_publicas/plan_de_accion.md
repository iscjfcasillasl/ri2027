# Plan de Acción PLA-019 (v1.0)
## Desacoplamiento de Alineación de Carreras en Vistas Públicas de Tracks (Control Interno ITNN)

---

## 1. Contexto
En las vistas públicas del portal institucional del Reto Iguana (`inicio.blade.php`, `categorias.blade.php`, `premiacion.blade.php` y `login.blade.php`), las tarjetas de áreas disciplinares exponían la vinculación directa de los tracks hacia las ingenierías del ITNN:
- Track 1 (Lógica y Ciencias Exactas) -> Ingeniería en Tecnologías de la Información y Comunicaciones (ITIC).
- Track 2 (Económico - Administrativo) -> Ingeniería en Gestión Empresarial (IGE).
- Track 3 (Ciencias Naturales y Entorno) -> Ingeniería en Desarrollo Comunitario (IDC).

Dicha alineación constituye una estrategia y métrica de control interno del ITNN para prospección vocacional y análisis psicométrico longitudinal, la cual no debe divulgarse públicamente a los aspirantes de educación media superior para evitar sesgos en su participación.

---

## 2. Objetivo
Eliminar la visualización de las carreras alineadas en todas las vistas públicas del portal institucional, manteniendo íntegra la estructura de datos en el backend (`tracks_convocatoria.carrera_alineada`) para fines de control administrativo interno y reportes institucionales.

---

## 3. Metas
1. Sanitizar las tarjetas de áreas disciplinares en `inicio.blade.php`.
2. Sanitizar las tarjetas de categorías en `categorias.blade.php`.
3. Ajustar el texto de premiación en `premiacion.blade.php` a una redacción institucional general sin siglas internas.
4. Ajustar el carrusel de áreas del conocimiento en `login.blade.php`.
5. Incorporar una prueba de regresión automatizada que verifique que ninguna vista pública contenga referencias de alineación.

---

## 4. Alcance
- Vistas Blade públicas: `inicio.blade.php`, `categorias.blade.php`, `premiacion.blade.php`, `login.blade.php`.
- Test de regresión en `PlantillaGlobalNavegacionSpaTest.php`.
- Limpieza de caché de vistas compiladas de Laravel (`php artisan view:clear`).

---

## 5. Fuera de Alcance
- Modificación del esquema de base de datos (`tracks_convocatoria`). La columna `carrera_alineada` se conserva para uso del personal del ITNN.
- Modificación de paneles de Filament (`/admin` y `/director`).

---

## 6. Reglas Aplicables
- Regla 4: Dominio 100% en español.
- Regla 8: Exclusión estricta por plantel.
- Principio de confidencialidad y control interno académico del ITNN.

---

## 7. Entregables
1. `api/resources/views/livewire/paginas/inicio.blade.php`: Retiro de los 3 bloques "Alineado a: Ingeniería...".
2. `api/resources/views/livewire/paginas/categorias.blade.php`: Retiro de los 3 bloques "Carrera Alineada en el ITNN:".
3. `api/resources/views/livewire/paginas/premiacion.blade.php`: Generalización a "oferta educativa oficial del ITNN".
4. `api/resources/views/auth/login.blade.php`: Eliminación de subtítulos y bloques de carreras alineadas.
5. `api/tests/Feature/PlantillaGlobalNavegacionSpaTest.php`: Incorporación del `test_vistas_publicas_no_exponen_alineacion_carreras_tracks`.

---

## 8. Implementación y Resultados
- Todas las menciones de alineación de carreras fueron retiradas exitosamente.
- La estética visual de las tarjetas se mantiene intacta con su tipografía Lilita One, paleta oficial y espaciados flexbox consistentes.
- Verificación en vivo en servidor Apache local confirmó que las 4 rutas retornan `False` al buscar menciones de carreras o alineación.

---

## 9. Pruebas
- `tests/Feature/PlantillaGlobalNavegacionSpaTest.php`: 9 tests, 68 assertions (100% exitoso).
- `tests/Feature/PreRegistroWizardIdentidadCacheTest.php`: 8 tests, 47 assertions (100% exitoso).

---

## 10. Riesgos
- **Riesgo**: Reintroducción involuntaria en futuras ediciones de plantillas.
- **Mitigación**: Protegido mediante aserciones negativas en la suite de pruebas unitarias y de integración (`assertDontSee`).

---

## 11. Siguiente Paso
Monitoreo de retroalimentación de la dirección del ITNN y soporte a la apertura de la convocatoria 2027.
