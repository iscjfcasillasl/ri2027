# PLA-136: Homologación de Documentos Oficiales (Reconocimiento, Carta de Aceptación y Pase Directo), Contraste/Progreso de Evaluaciones Psicométricas y Centro de Descarga/Envío por Correo

## 1. Contexto
Durante la revisión integral de entregables de certificación documental y experiencia del sustentante en la **Olimpiada del Conocimiento Reto Iguana 2027 (ITNN)** se atendieron dos bloques complementarios:
1. **Certificación Documental, Folios Hexadecimales, Firmas Autógrafas, QR y Verificación Pública:**
   - Rediseño sobrio en formato Tamaño Carta para Reconocimiento y Certificado Oficial de Admisión y Pase Directo al ITNN (márgenes limpios, logotipos agrupados sin separación excesiva, eliminación de líneas divisorias internas, sección de firmas descendida, pie de página y fondos opcionales en plantillas).
   - Separación funcional entre Reconocimiento Oficial de Participación y Certificado de Pase Directo (`<> PASE_DIRECTO_ITNN`), corrección de ruta de firma autógrafa digital con respaldo en disco, generación de código QR PNG real en la Carta Oficial de Aceptación y Pase — Fase 1 Virtual, y emisión de folios hexadecimales oficiales (`ITNN-2027-RECO-<8HEX>`, `ITNN-2027-PASE-<8HEX>`, `ITNN-2027-ACPT-<8HEX>`, `RI27-<8HEX>`) bajo la convención de **Libro Maestro (`Libro`, `Hoja`, `Reg.`)**.
   - Enriquecimiento del portal público `/verificar-documento/{folio}` con datos de participación del alumno, escuela de procedencia, fase, folios hexadecimales, Libro Maestro y logotipos oficiales del ITNN y del Evento obtenidos desde el perfil institucional y la convocatoria activa.
2. **Contraste de Tests Psicométricos (Vocacional e IQ) y Centro de Descarga / Envío por Correo:**
   - Corrección de raíz de la pérdida de contraste en `app.css` (eliminación de `@utility bg-gradient-to-*` que producían gradientes CSS inválidos en Tailwind v4 dejando texto blanco sobre fondos transparentes), fortalecimiento de tarjetas oscuras (`bg-[#0d1b33]`), barras de progreso `h-3.5` reactivas al instante y tipografía amplia (`text-xl sm:text-2xl`) ergonómica en preguntas y opciones 2x2 sin mostrar conteos totales de reactivos.
   - Incorporación del **Centro de Descarga y Envío de Documentos Oficiales** (`partials/centro-documentos-alumno.blade.php`) en los módulos `reconocimiento`, `mi-pase` y `resultados`, con selector de documento foliado, descarga directa de PDF y envío síncrono por correo electrónico (`POST /estudiante/documento/enviar-correo`) cuyo HTML incluye obligatoriamente los logotipos oficiales del ITNN y del Evento más el PDF adjunto.

## 2. Objetivo
Consolidar la autenticidad visual, criptográfica y registral de los documentos oficiales expedidos al sustentante, garantizar legibilidad y ergonomía total en las evaluaciones Vocacional e IQ tras compilar Tailwind CSS v4, y habilitar la descarga selectiva y envío por correo electrónico con identidad visual institucional dual (ITNN + Reto Iguana).

## 3. Entregables Técnicos
- Migración de base de datos: [`2026_11_18_000135_homologacion_documentos_folios_hex_firmas_verificacion_pla136.php`](file:///c:/xampp/htdocs/retoiguana/api/database/migrations/2026_11_18_000135_homologacion_documentos_folios_hex_firmas_verificacion_pla136.php).
- Controlador, Middleware y Mailable:
  - [`PsicometricoEstudianteController.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Controllers/PsicometricoEstudianteController.php) (`prepararDocumentoPdf`, `descargarPdfCarta`, `enviarDocumentoPorCorreo`)
  - [`BloquearEscrituraSandboxMiddleware.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Http/Middleware/BloquearEscrituraSandboxMiddleware.php) (inclusión de `estudiante/documento/enviar-correo` en `RUTAS_MUTANTES_PERMITIDAS`)
  - [`EnvioDocumentoOficialAlumnoMailable.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Mail/EnvioDocumentoOficialAlumnoMailable.php)
  - [`web.php`](file:///c:/xampp/htdocs/retoiguana/api/routes/web.php) (ruta `POST /estudiante/documento/enviar-correo`)
- Livewire y Vistas Blade / PDF / Correo:
  - [`VerificarDocumento.php`](file:///c:/xampp/htdocs/retoiguana/api/app/Livewire/Paginas/VerificarDocumento.php) y [`verificar-documento.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/verificar-documento.blade.php)
  - [`reconocimiento_carta_pdf.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/reconocimiento_carta_pdf.blade.php)
  - [`seccion_reconocimiento_alumno.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_reconocimiento_alumno.blade.php)
  - [`carta-pase-oficial.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/carta-pase-oficial.blade.php) y [`seccion_mi_pase.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_mi_pase.blade.php)
  - [`seccion_resultados.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_resultados.blade.php)
  - [`centro-documentos-alumno.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/centro-documentos-alumno.blade.php)
  - [`envio_documento_oficial_alumno.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/emails/envio_documento_oficial_alumno.blade.php)
  - [`seccion_plantillas_documentos.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_plantillas_documentos.blade.php), [`previsualizacion_plantilla.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/previsualizacion_plantilla.blade.php) y [`plantillas-documentos.js`](file:///c:/xampp/htdocs/retoiguana/api/public/js/modulos/plantillas-documentos.js)
  - [`seccion_test_vocacional.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_test_vocacional.blade.php), [`seccion_test_iq.blade.php`](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/modulos/seccion_test_iq.blade.php) y [`app.css`](file:///c:/xampp/htdocs/retoiguana/api/resources/css/app.css)
- Suite de pruebas automatizadas:
  - [`Pla136ReconocimientosFoliosHexFirmaQrYVerificacionTest.php`](file:///c:/xampp/htdocs/retoiguana/api/tests/Feature/Pla136ReconocimientosFoliosHexFirmaQrYVerificacionTest.php)

## 4. Verificación Post-Edición
- Migración [`2026_11_18_000135_homologacion_documentos_folios_hex_firmas_verificacion_pla136.php`](file:///c:/xampp/htdocs/retoiguana/api/database/migrations/2026_11_18_000135_homologacion_documentos_folios_hex_firmas_verificacion_pla136.php) aplicada (`DONE`).
- `php artisan retoiguana:publicar-tema` (`public/css/theme-default.css`, 69067 bytes) y `npm run build` (`vite v8.3.7`, `public/build/assets/app-CpFGFb8R.css`, `public/build/assets/app-S2zcLmtu.js`).
- PHPUnit suite verificada tras la edición final: **49 passed (411 assertions), 0 failures** (`Pla136ReconocimientosFoliosHexFirmaQrYVerificacionTest`, `Pla135OptimizacionIntegralVentanasLandingAnalitica1kTest`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`, `PantallasFaltantesTipografiaHeroiconsYRegistroFixTest`, `Pla127PlantillasDatagridYRelacionesPerfilTest`, `Pla128MisionInstintoSalaExamenPlantelesTest`, `RbacJerarquicoLibroMaestroYFirmaTest`, `EvaluacionPsicometricaTest`).

