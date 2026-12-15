# Auth HTTP Controllers (`App\Infrastructure\Adapters\Inbound\Http\Controllers\Auth`)

## Overview
Adaptador de entrada HTTP para el flujo OAuth 2.0 / OpenID Connect de inicio de sesión institucional con Google Workspace SSO.

## Interface
- `[GoogleSsoController.php:GoogleSsoController]` (`final class`)
  - `redirect(Request $request): RedirectResponse`: Genera el estado CSRF de OAuth y redirige a la pantalla de autorización de Google (`https://accounts.google.com/o/oauth2/v2/auth`).
  - `callback(Request $request, AuthenticateWithGoogleSsoUseCase $ssoUseCase): RedirectResponse`: Verifica el estado OAuth, intercambia el código de autorización por un token, consulta el perfil de usuario, ejecuta `AuthenticateWithGoogleSsoUseCase` e inicia la sesión en Laravel.

## Invariants
- `[GoogleSsoController.php:redirect]`: Si `config('services.google.client_id')` está vacío, redirige a la ruta `login` con el mensaje flash `error_login`.
- `[GoogleSsoController.php:callback]`: Verifica que el parámetro `state` coincida con `session('google_oauth_state')` cuando este último existe, y que `code` no esté vacío; en caso de discrepancia redirige a `login` con `error_login`.
- `[GoogleSsoController.php:callback]`: Autentica al usuario envolviendo el `AuthenticatedPrincipal` en `LaravelSessionUserAdapter` sin acoplarse a modelos Eloquent.

## Side Effects
- `[GoogleSsoController.php:redirect]`: Escribe `google_oauth_state` y `google_oauth_redirect_uri` en la sesión HTTP.
- `[GoogleSsoController.php:callback]`: Realiza peticiones HTTP salientes a `https://oauth2.googleapis.com/token` (POST) y `https://www.googleapis.com/oauth2/v3/userinfo` (GET).
- `[GoogleSsoController.php:callback]`: Invoca `Auth::login(...)`, `$request->session()->regenerate()`, y escribe advertencias/errores en `Log::warning` / `Log::error`.

## Verification
- Run: `cd api && php artisan test`
