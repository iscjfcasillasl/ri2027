# CHECKLIST — <ID> / <Nombre de funcionalidad>

## Ready (antes de programar)
- [ ] Spec tiene actor, ámbito y finalidad definidos.
- [ ] Requisitos y criterios son verificables.
- [ ] Reglas de negocio y excepciones documentadas.
- [ ] Decisiones P0 resueltas para el flujo.
- [ ] Se inspeccionó el código y esquema real.
- [ ] Componentes y datos existentes identificados.
- [ ] Impacto RBAC/seguridad/privacidad evaluado.
- [ ] Contrato SP/API/eventos definido.
- [ ] Plan de pruebas propuesto.

## Implementación
- [ ] Se reutilizan catálogos/usuarios/relaciones existentes cuando corresponde.
- [ ] Validaciones críticas se ejecutan en backend.
- [ ] La aplicación no elude SP-Only.
- [ ] Respuestas/evidencias selladas conservan inmutabilidad.
- [ ] Logs no exponen secretos ni datos personales innecesarios.
- [ ] Errores y reintentos son controlados e idempotentes.

## Done (antes de aceptar)
- [ ] Pruebas unitarias superadas.
- [ ] Pruebas de integración superadas.
- [ ] Pruebas de autorización positiva y negativa superadas.
- [ ] Pruebas de regresión superadas.
- [ ] Seguridad/accesibilidad/rendimiento evaluados según alcance.
- [ ] Auditoría y manejo de errores verificados.
- [ ] Evidencia de prueba adjunta.
- [ ] Documentación y trazabilidad actualizadas.
- [ ] Revisión de código aprobada.
- [ ] Despliegue y rollback documentados cuando aplique.
