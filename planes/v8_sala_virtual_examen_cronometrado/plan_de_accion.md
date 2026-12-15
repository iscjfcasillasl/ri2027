# Plan de Acción - PLA-008: Sala Virtual de Examen Cronometrado en Vivo con Recuperación de Avance y Aleatorización

**Identificador**: PLA-008  
**Versión**: v1.0  
**Fecha**: 2026-10-15  
**Agente Responsable**: `orquestador`  
**Agentes de Apoyo**: `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `seguridad`  
**Estado**: Completado  

---

## 1. Contexto
En `PLA-007` se consolidó el motor de asignación de exámenes con la regla de exclusión estricta por plantel (`clave_plantel_autor != clave_plantel_alumno`) y segmentación por subsistema escolar. Para la aplicación del concurso en vivo, se requiere la sala virtual del estudiante, donde presentará su examen de ciencias básicas bajo condiciones formales de competencia académica.

---

## 2. Objetivo
Desarrollar la interfaz reactiva y los servicios backend para la **Sala Virtual de Examen Cronometrado en Vivo**:
1. Temporizador sincronizado por servidor/Redis inmune a manipulaciones del reloj del cliente o recargas de navegador.
2. Navegación paginada fluida entre reactivos con guardado automático reactivo de respuestas.
3. Mecanismo de persistencia y recuperación de avance en caso de desconexión, caída de red o salida justificada por necesidades fisiológicas.
4. Doble capa de aleatorización: orden aleatorio de preguntas por examen y orden aleatorio de opciones de respuesta por reactivo, reconociendo con precisión matemática la respuesta correcta original.
5. Cierre y auto-envío automático al expirar el tiempo reglamentario (`EXPI`), con cálculo de calificación y actualización de métricas psicométricas de reactivos.

---

## 3. Metas
* **Meta 1 (Servicio de Examen Cronometrado)**: Crear `ExamenCronometradoService` en Laravel/PHP 8.2+ con control de sesión, cálculo del tiempo remanente en servidor/Redis y guardado reactivo en `respuestas_alumnos`.
* **Meta 2 (Doble Aleatorización con Mapeo Fidedigno)**: Implementar orden aleatorio determinista por sesión de examen para preguntas y barajado de opciones (A, B, C, D), asociando unívocamente la selección del aspirante a la clave de respuesta correcta.
* **Meta 3 (Resiliencia y Recuperación de Avance)**: En caso de cierre o recarga de la pestaña, restaurar al 100% las respuestas previamente guardadas y calcular el tiempo restante real consumido desde `fecha_inicio`, sin pausas locales fraudulentas.
* **Meta 4 (Interfaz UI/UX Livewire + Alpine.js)**: Construir `SalaExamen` con navegación paginada, cuadrícula de estado de preguntas (contestadas, pendientes, activa), temporizador visual con alertas de tiempo crítico y diseño institucional ITNN (Teal y Ámbar).
* **Meta 5 (Certificación de Calidad)**: Diseñar pruebas automatizadas que certifiquen el temporizador, la recuperación de avance, el barajado de opciones y la autocalificación.

---

## 4. Alcance
* Servicio `App\Services\ExamenCronometradoService`.
* Componente Livewire `App\Livewire\SalaExamen` y vista Blade correspondiente.
* Ruta protegida `/examen/{folio}` en `routes/web.php`.
* Gestión de estados de examen (`INIC`, `ENTR`, `EXPI`, `EVAL`) según el catálogo normalizado `estados_examen`.
* Actualización de métricas de reactivos en `metricas_reactivos`.
* Suite de pruebas `tests/Feature/SalaExamenCronometradoTest.php`.

---

## 5. Fuera de Alcance
* Grabación de video por webcam o monitoreo biométrico (previsto en versiones posteriores).
* Módulos de InnovaTec (proyectos y prototipos).

---

## 6. Reglas Aplicables
1. **Cero claves autoincrementales**: Uso exclusivo de claves primarias naturales y compuestas (`['folio_examen', 'clave_reactivo']`).
2. **Cero ENUMs**: Catálogo `estados_examen` (`PROG`, `INIC`, `ENTR`, `EVAL`, `EXPI`).
3. **Cero JSON relacional**: Registros directos y atómicos en `respuestas_alumnos`.
4. **Dominio 100% en Español**: Atributos, métodos y modelos en español.
5. **Inviolabilidad del Temporizador**: El tiempo se calcula contra `fecha_inicio` en el servidor y/o Redis; recargar o pausar la computadora no detiene el transcurso del tiempo del examen.
6. **Mapeo Riguroso de Reactivos**: Barajar las opciones no altera la validación de `opciones_respuesta.es_correcta`.

---

## 7. Entregables
1. [MetricaReactivo.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Models/MetricaReactivo.php): Modelo Eloquent mapeado a `metricas_reactivos`.
2. [ExamenCronometradoService.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Services/ExamenCronometradoService.php): Servicio central de sesión, temporizador servidor/Redis, barajado determinista por SHA-256, guardado atómico y recálculo psicométrico.
3. [SalaExamen.php](file:///c:/xampp/htdocs/ciencias-basicas/api/app/Livewire/SalaExamen.php): Componente reactivo Livewire 3 con navegación paginada, cuadrícula de reactivos y control de estados.
4. [sala-examen.blade.php](file:///c:/xampp/htdocs/ciencias-basicas/api/resources/views/livewire/sala-examen.blade.php): Vista con temporizador Alpine.js sincronizado, diseño institucional ITNN (Teal y Ámbar), barra de avance y modal de confirmación.
5. [web.php](file:///c:/xampp/htdocs/ciencias-basicas/api/routes/web.php): Ruta `/examen/{folio}` vinculada al componente reactivo.
6. [SalaExamenCronometradoTest.php](file:///c:/xampp/htdocs/ciencias-basicas/api/tests/Feature/SalaExamenCronometradoTest.php): Suite de 6 pruebas automatizadas aprobadas al 100% (52 aserciones).

---

## 8. Implementación
1. **Temporizador Inviolable**: El servidor calcula `$tiempoLimite = $fecha_inicio + $duracion_minutos`. Recargar el navegador o pausar la computadora no detiene el reloj del servidor. Se sincroniza con Redis/Cache y cuenta con verificación periódica cada 30 segundos.
2. **Resiliencia y Recuperación de Avance**: Cada respuesta se persiste de forma atómica en `respuestas_alumnos`. Al desconectarse o regresar de un receso, `iniciarOSincronizarSesion` recupera todas las respuestas y posiciona al alumno en su avance actual.
3. **Doble Aleatorización con Reconocimiento Matemático**:
   - Preguntas ordenadas por secuencia asignada determinista.
   - Opciones barajadas determinísticamente por SHA-256 (`$folio . '_opcion_' . $reactivo . '_' . $letra`), impidiendo la copia visual entre aspirantes.
   - El payload al cliente omite `es_correcta` por seguridad.
   - El backend valida la opción seleccionada contra `opciones_respuesta` con precisión matemática.
4. **Auto-Envío y Métricas Psicométricas**:
   - Al expirar el tiempo reglamentario, el examen pasa a `EXPI` y se autocalifica.
   - Cada reactivo actualiza `metricas_reactivos` (`total_aplicaciones`, `total_aciertos`, `total_errores`, `tasa_error`, `es_critico`).

---

## 9. Pruebas
- Suite: `tests/Feature/SalaExamenCronometradoTest.php` (6 pruebas, 52 aserciones, 0 fallos).
- Suite Integral: 27 pruebas en toda la aplicación (211 aserciones, 0 fallos).

