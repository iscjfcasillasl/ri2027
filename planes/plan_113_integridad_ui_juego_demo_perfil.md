# Plan de Acción PLA-113: Coherencia Integral DB-UI, Desbloqueo Misión Instinto, Fondo Blanco, Imparcialidad y Saneamiento Demo

- **Código**: `PLA-113`
- **Fecha**: `2026-11-10`
- **Estado**: Completado y verificado (`508 passed, 7319 assertions`)

## 1. Hallazgos Diagnósticos y Causas Raíz
1. **Pantalla de Juego en Blanco (`Misión Instinto`)**: `renderTekWithAura` invocaba `ctx.drawImage()` con sprites no verificados (`naturalWidth === 0` o rutas PNG con acentos/espacios sin fallback `.webp`), detonando `InvalidStateError` cada cuadro tras dibujar el óvalo verde. Además, `N1_NODO1` mostraba `focus` (`ITIC/IGEM/IDCO`) y `trait` sesgando al alumno; `this.scores` iniciaba desbalanceado (`TECH: 20` vs `10`); `N2` dejaba avanzar sin calibrar barras; `N3` usaba dos `Math.random()` distintos para color/etiqueta de paquetes; y `N1_NODO3`/`FINAL` abrían el pase en nueva ventana (`window.open(..., '_blank')`).
2. **Test Vocacional e IQ**: `PreferenciaUsuarioController` cargaba la vista sin crear folio cuando no había registro previo en `evaluaciones_aspirantes`, produciendo `validation.required` al faltar `lang/es/validation.php`. Además, las 4 opciones Likert se mostraban en 2x2 en lugar de 1 fila horizontal, las píldoras sin responder conservaban estilos azules, y se exponían códigos internos (`VOC_S_01`, `Dimensión:`).
3. **Demo Contaminado y Contraseña Expuesta**: `DirectorEmsDocentesAlumnosYPostalTest` dejó a `DEMO010101HNNSAL01` renombrado como `'JUAN CARLOS MODIFICADO'`; `sp_sanear_cuentas_demo` fallaba por referenciar columnas obsoletas (`er.curp_alumno`, `eh.calificacion`) y no purgaba progreso del juego ni psicométricos. `login_plataforma.blade.php` mostraba `P@55word&2027` y `brightness-0 invert` convertía `logo-itnn.webp` en cuadro blanco sólido.
4. **Fondo Oscuro y Coherencia de Registro por Plantel**: Portada `/` y `/login` usaban fondos oscuros en lugar de blancos limpios con texto oscuro; el módulo de perfil (`seccion_perfil.blade.php`) solo dejaba editar a alumnos y `perfil-usuario.js` no creaba `<img>` si el usuario partía de monograma o SVG.

## 2. Entregables Implementados
1. **Migración `2026_11_10_000108_saneamiento_demo_y_perfil_completo_pla113.php`**: registro de módulo `mi-pase`, afiliación histórica de `DEMO010101HNNSAL01` a `18DCT0100F`, corrección UTF-8 en `vw_mision_instinto_pase_oficial`, reparación y ampliación completa de `sp_sanear_cuentas_demo()`, y creación de `sp_actualizar_perfil_usuario_permitido`.
2. **Motor y UI de Misión Instinto**: `engine.js` con sprites `.webp` + fallback seguro (`naturalWidth > 0`), puntajes neutrales (`10` en todas las áreas), bloqueo dinámico de confort en `N5`, validación real en `N2`/`N3`, cero sesgos ni jerga técnica, stepper dinámico y modal/vista de pase integrada dentro del mismo dashboard (`seccion_mi_pase.blade.php`).
3. **Evaluaciones Psicométricas y Traducciones**: `api/lang/es/validation.php`, auto-inicialización de folio en `PsicometricoEstudianteController`, opciones Likert en 1 fila (`sm:grid-cols-4`), píldoras con `data-respondida`, y retiro de códigos técnicos visibles.
4. **Portada, Login y Perfil**: `app.blade.php`, `inicio.blade.php` y `login_plataforma.blade.php` con fondo blanco y letras oscuras, logotipos a color sin cuadro blanco, copia alineada con inscripción coordinada por Plantel EMS, reset automático Demo al iniciar sesión y formulario general de perfil + sincronización de avatar en vivo.
5. **Pruebas Automatizadas**: `ValidacionIntegralPlataformaPla113Test.php` + restauración Demo en `DirectorEmsDocentesAlumnosYPostalTest.php`.
