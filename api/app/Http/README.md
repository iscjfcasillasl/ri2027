# HTTP Layer

## Overview

Organizes the HTTP transport layer for the Reto Iguana platform, separating request controllers from authentication, authorization, and single-session enforcement middleware.

## Architecture

- **[`./Controllers`](./Controllers/README.md)**: Web and REST API controllers for authentication, Google OAuth MFA, question banks, timed exams, evaluator grading, EMS campus workflows, institutional profiles, and reporting exports.
- **[`./Middleware`](./Middleware/README.md)**: Request middleware enforcing RBAC role alias resolution (`RoleMiddleware`) and single-active-session concurrency checks (`VerificarSesionUnica`).

## Cross-Cutting Invariants

- Protected routes authenticate principals via the `web` or `api` guards, enforce role-scoped permissions and campus-level ABAC (`clave_plantel_asignada`), and reject concurrent sessions when `token_sesion_activa` diverges from the session store.
