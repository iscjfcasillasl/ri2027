# Plan de Acción - PLA-051
# Recuperación y Restablecimiento de Contraseña con Diseño Login Split-Screen e Identificador Inteligente

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-051`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester`
- **Estado**: Completado

---

## 1. Contexto

La pantalla de recuperación de contraseña mantenía una tarjeta centrada distinta del login home, forzaba mayúsculas incluso cuando el usuario escribía un correo y el icono del campo se superponía al texto. Se solicitó que compartiera el diseño split-screen del login, validar si el identificador es CURP o correo y corregir la superposición.

## 2. Objetivo

Unificar las pantallas de recuperación y restablecimiento con el diseño institucional del login home, mejorar la captura del identificador y eliminar la superposición del icono.

## 3. Metas

1. Split-screen con póster de la convocatoria + panel derecho, sin scroll.
2. Detección CURP/correo en el cliente (tipografía, longitud, teclado e icono).
3. Normalización y validación en servidor (CURP mayúsculas, correo minúsculas).
4. Icono dentro del campo con padding correcto.
5. Pruebas y capturas.

## 4. Alcance

`auth/recuperar_contrasena`, `auth/restablecer_contrasena`, `RecuperacionContrasenaController`, `RecuperacionContrasenaService`, pruebas de homogeneización y capturas.

## 5. Fuera de alcance

Cambios al flujo de correo, política de contraseñas y diseño de otras pantallas públicas.

## 6. Reglas aplicables

Identidad CURP, correo único, token temporal, sin exponer enlaces en pantalla, diseño PLA-041/PLA-043 y no superposición de elementos.

## 7. Entregables

- [Captura recuperación](docs/capturas/recuperacion-contrasena-2027.png)
- [Captura restablecimiento](docs/capturas/restablecer-contrasena-2027.png)
- Vista de recuperación y restablecimiento con `login-shell`, `login-hero`, `login-panel`.
- Validación/normalización CURP-correo.
- Pruebas actualizadas y suite completa.

## 8. Implementación

- **Diseño compartido:** ambas vistas usan `<x-layouts.auth>` y el mismo esqueleto del login (`login-shell`, hero con póster y tarjeta glass, panel derecho sin scroll), con el mismo branding y pie institucional.
- **Identificador inteligente:** JS ajusta `text-transform` (CURP mayúsculas / correo sin transformación), `maxlength` (18 / 150), `inputmode` (`text` / `email`), icono (`id-card` / `envelope`) y un texto de ayuda.
- **Servidor:** el controlador normaliza el identificador, valida CURP de 18 caracteres o correo con `FILTER_VALIDATE_EMAIL` y regresa mensajes claros; el servicio también normaliza para llamadas directas.
- **Icono:** se usa `ri-input--icon-left` (padding de 2.55 rem) y el icono es `pointer-events-none`, evitando la superposición con el texto.
- **Restablecimiento:** misma estructura split-screen con los campos de contraseña, medidor de requisitos y botón de actualización.

## 9. Pruebas

- Homogeneización: login, recuperación y restablecimiento comparten `login-shell`/`login-hero`/`login-panel`; recuperación conserva el texto «Enlace Seguro Enviado».
- API de recuperación: CURP válida existente responde 200; CURP válida inexistente responde 400 sin filtrar detalles técnicos.
- Verificación visual: capturas 1708×960 sin scroll; comportamiento del input comprobado (correo: sin mayúsculas, 150 caracteres, icono sobre; CURP: mayúsculas, 18 caracteres, icono id-card).
- **Suite completa: 283 passed / 0 failed / 0 skipped (2,862 aserciones).**

## 10. Riesgos

| Riesgo | Mitigación |
|---|---|
| Usuarios que escriban un correo con mayúsculas | El servidor normaliza a minúsculas antes de buscar. |
| CURP con espacios | Se eliminan espacios y se convierte a mayúsculas. |
| Enlaces expuestos | Se mantiene la política de no mostrar el enlace en pantalla. |
| Token de prueba generado para captura | Se invalidó (`utilizado=1`) al terminar. |

## 11. Siguiente paso

1. Probar el flujo completo de recuperación con un correo real/servidor SMTP.
2. Validar en móvil la ausencia de scroll y la legibilidad del panel.
3. Extender la misma identidad split-screen a cualquier pantalla de autenticación pendiente.
