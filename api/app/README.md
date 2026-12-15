# Capa de Aplicación, Dominio e Infraestructura (`api/app`)

Núcleo de código fuente PHP/Laravel de la plataforma **Reto Iguana ITNN**, estructurado bajo arquitectura hexagonal (Puertos y Adaptadores), servicios de dominio en 5NF (Quinta Forma Normal), componentes reactivos Livewire y paneles administrativos Filament v5.

## Subdirectories

- [Actions](./Actions/README.md) — Acciones de aplicación para comandos de mutación atómica de participantes y planteles vía procedimientos almacenados.
- [Application](./Application/README.md) — Capa de aplicación hexagonal que agrupa DTOs inmutables, puertos de salida (`Ports\Outbound`) y casos de uso (`UseCases`).
- [Console](./Console/README.md) — Comandos CLI de Artisan para auditoría SP-Only, aprovisionamiento de Super Administrador con MFA, importación de catálogos SEP/SEPOMEX, instantáneas del workspace y publicación del tema CSS.
- [Domain](./Domain/README.md) — Núcleo de dominio con entidades inmutables (`AuthenticatedPrincipal`), excepciones semánticas (`DomainPersistenceException`, `UnauthorizedDomainActionException`) y claves naturales compuestas (`UserIdentityKey`, `PlantelIdentityKey`).
- [Filament](./Filament/README.md) — Paneles administrativos back-office (`Admin` y `Director`) construidos sobre Filament v5 para convocatorias, planteles EMS, docentes evaluadores, validación de aspirantes, publicación colegiada de resultados y expedición de reconocimientos.
- [Http](./Http/README.md) — Capa de transporte HTTP y JSON API (`Controllers` y `Middleware`) para autenticación unificada (sesión, JWT, Google OAuth + MFA), administración RBAC/ABAC, banco de reactivos STEM, sala de examen y reportes institucionales.
- [Infrastructure](./Infrastructure/README.md) — Adaptadores primarios (`Inbound` HTTP/Livewire) y secundarios (`Outbound` repositorios de procedimientos almacenados PDO y proveedores de seguridad de Laravel).
- [Livewire](./Livewire/README.md) — Componentes reactivos con estado para activación de cuentas, asistente de pre-registro de aspirantes, sala de examen cronometrada, evaluaciones psicométricas (RIASEC/IQ), portal público y explorador del workspace.
- [Mail](./Mail/README.md) — Clases `Mailable` encolables para activación Double Opt-In de directores de plantel, entrega de credenciales, códigos MFA por correo, acuses de pre-registro con QR y recuperación de contraseñas.
- [Models](./Models/README.md) — Modelos Eloquent de dominio en español con claves primarias naturales no autoincrementales (`curp`, `clave_plantel`, `codigo_convocatoria`, `folio_inscripcion`, `folio_examen`) y modelos de solo lectura sobre vistas SQL (`Models\Vistas`).
- [Providers](./Providers/README.md) — Proveedores de servicios de Laravel (`AppServiceProvider`, `HexagonalServiceProvider`) y de paneles Filament (`AdminPanelProvider`, `DirectorPanelProvider`).
- [Services](./Services/README.md) — Servicios de negocio y aplicación para ensamble y calificación de exámenes con exclusión por plantel, auditoría atómica 5NF, generación determinista de folios Base32, seguridad MFA/TOTP, concurrencia de sesión única y gestión de planteles EMS.
- [Support](./Support/README.md) — Analizador estático (`AccesoDatosSpOnly`) que audita el directorio `app/` para garantizar cero deuda técnica en la política de acceso a datos mediante procedimientos almacenados (`CALL sp_*`) y vistas de lectura (`vw_*`).
