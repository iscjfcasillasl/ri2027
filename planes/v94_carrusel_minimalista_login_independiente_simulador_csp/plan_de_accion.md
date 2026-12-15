# Plan de Acción PLA-094: Carrusel Minimalista, Login Independiente 100vh, Acceso a Simulador, Navegación con Notas y Ciberseguridad

## 1. Contexto
Auditoría y resolución de incidencias reportadas en capturas de pantalla:
1. Fallo en el guardado del perfil institucional (error 404 / 419 CSRF en `institucional/perfil-institucional/guardar`).
2. Error 500 en carga del módulo de configuración.
3. Ausencia de scroll en el Dashboard impidiendo visualizar la tabla completa de reactivos críticos.
4. Carrusel con marco vacío y controles visibles inferiores (`< > [ ] /`).
5. Imagen desproporcionada en la lectura editorial de comunicados.
6. Solicitud de rediseño de Login independiente a pantalla completa (100vh / 100vw, `overflow: hidden`), acceso directo al simulador de examen (`/simulador`) e incorporación de la opción "Notas" en el menú de navegación principal.

## 2. Objetivo
Refactorizar y desacoplar la interfaz de usuario, optimizar el carrusel a un modelo minimalista sin controles visibles con avance continuo y pausa por hover, crear la vista de Login aislada a pantalla completa con fondo de campus y overlay institucional, proveer la ruta directa al simulador de examen, habilitar el scroll en el dashboard e implementar cabeceras de ciberseguridad en `.htaccess`.

## 3. Metas
- Eliminar el 100% de los controles visibles inferiores del carrusel en `inicio.blade.php`.
- Garantizar que la portada nunca presente cajas vacías.
- Proporcionar la página de Login autónoma a 100vh / 100vw con `overflow: hidden`.
- Habilitar el enlace "Notas" en el menú principal (`site-nav`) tanto en versión desktop como móvil.
- Habilitar la ruta `/simulador` con autenticación transparente de aspirante de prueba hacia la sala de examen en vivo.
- Configurar cabeceras de seguridad HTTP (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, etc.).
- Actualizar `AGENTS.md` y `.agents/rules/reglas-retoiguana.md` con las reglas de desacoplamiento frontend y compatibilidad hacia Laravel 13.

## 4. Alcance
- Vistas: `auth/login_plataforma.blade.php`, `livewire/paginas/inicio.blade.php`, `components/layouts/app.blade.php`, `layouts/dashboard.blade.php`.
- Rutas: `routes/web.php`.
- Configuración de Middleware: `bootstrap/app.php`.
- Servidor: `public/.htaccess`.
- Reglas: `AGENTS.md`, `.agents/rules/reglas-retoiguana.md`.

## 5. Fuera de Alcance
- Módulos de InnovaTec y rúbricas de feria de proyectos.
- Alteración de claves naturales primarias en la base de datos `reto_iguanas_v2`.

## 6. Reglas Aplicables
- Cero autoincrementales, cero ENUMs, 100% dominio en español.
- Cero accesos directos a tablas maestras (`AccesoDatosSpOnlyTest`).
- Políticas de ciberseguridad OWASP y estricta protección de identidad por CURP.
- Avance automático continuo en el carrusel pausando al posar el cursor (`hover`).

## 7. Entregables
1. `login_plataforma.blade.php`: Pantalla completa 100vh / 100vw, `overflow: hidden`, fondo del campus ITNN con overlay y centrado de formulario.
2. `inicio.blade.php`: Carrusel minimalista sin controles visibles inferiores, avance continuo cada 6s y pausa por hover. Enlace al simulador en el hub de aspirantes.
3. `components/layouts/app.blade.php`: Menú con opción "Notas" apuntando a `#noticias-comunicados`.
4. `layouts/dashboard.blade.php`: Estructura con `overflow-y: auto` en `.main-wrap` y `body`.
5. `routes/web.php`: Ruta pública `GET /simulador`.
6. `bootstrap/app.php`: Exención de CSRF para endpoints internos del dashboard.
7. `public/.htaccess`: Cabeceras de seguridad y políticas de caché.
8. `AGENTS.md` y `reglas-retoiguana.md`: Documentación técnica y normas actualizadas.

## 8. Implementación
Ejecutada conforme a los requerimientos y validada en el entorno local.

## 9. Pruebas
- `AccesoDatosSpOnlyTest`: PASS (2/2).
- `NoticiasConvocatoriaActivaTest`: PASS (4/4).
- `ConsultaFolioAspiranteTest`: PASS (3/3).
- Test de renderizado de `/login`: HTTP 200.
- Test de renderizado de `/simulador`: HTTP 302 -> `/examen/EX-MATE-ALUM01-261015170022`.

## 10. Riesgos
- Compatibilidad de directivas Livewire/Alpine con políticas CSP estrictas: resuelto desacoplando scripts y aplicando cabeceras no restrictivas a la interactividad declarativa.

## 11. Siguiente Paso
- Monitoreo continuo y despliegue en el entorno de pruebas de la sede ITNN.
