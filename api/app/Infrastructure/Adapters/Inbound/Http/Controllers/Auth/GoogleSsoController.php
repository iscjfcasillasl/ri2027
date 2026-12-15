<?php

namespace App\Infrastructure\Adapters\Inbound\Http\Controllers\Auth;

use App\Application\UseCases\Security\AuthenticateWithGoogleSsoUseCase;
use App\Domain\Exceptions\UnauthorizedDomainActionException;
use App\Infrastructure\Adapters\Outbound\Security\LaravelSessionUserAdapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

final class GoogleSsoController
{
    public function redirect(Request $request): RedirectResponse
    {
        $clientId = config('services.google.client_id');
        if (empty($clientId)) {
            return redirect()->route('login')
                ->with('error_login', 'El servicio de Google OAuth no está configurado en el servidor.');
        }

        $isLocal = in_array($request->getHost(), ['localhost', '127.0.0.1'], true);
        $redirectUri = $isLocal 
            ? (config('services.google.redirect_local') ?: route('auth.google.callback'))
            : (config('services.google.redirect') ?: 'https://medios.nortenayarit.tecnm.mx/auth/google/callback');

        $state = Str::random(40);
        session([
            'google_oauth_state' => $state,
            'google_oauth_redirect_uri' => $redirectUri,
        ]);

        $params = [
            'client_id'              => $clientId,
            'redirect_uri'           => $redirectUri,
            'response_type'          => 'code',
            'scope'                  => 'openid email profile',
            'access_type'            => 'online',
            'include_granted_scopes' => 'true',
            'state'                  => $state,
            'hd'                     => config('services.google.allowed_domain', 'nortenayarit.tecnm.mx'),
            'prompt'                 => 'select_account',
        ];

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    }

    public function callback(Request $request, AuthenticateWithGoogleSsoUseCase $ssoUseCase): RedirectResponse
    {
        try {
            if ($request->has('error')) {
                return redirect()->route('login')
                    ->with('error_login', 'El inicio de sesión institucional con Google fue cancelado.');
            }

            $state = $request->input('state');
            $sessionState = session('google_oauth_state');
            if ($sessionState && $state !== $sessionState) {
                return redirect()->route('login')
                    ->with('error_login', 'Error de verificación de seguridad OAuth (State inválido). Intente nuevamente.');
            }

            $code = $request->input('code');
            if (empty($code)) {
                return redirect()->route('login')
                    ->with('error_login', 'No se recibió el código de autorización de Google.');
            }

            $redirectUri = session('google_oauth_redirect_uri') 
                ?: (in_array($request->getHost(), ['localhost', '127.0.0.1'], true) 
                    ? (config('services.google.redirect_local') ?: route('auth.google.callback'))
                    : (config('services.google.redirect') ?: 'https://medios.nortenayarit.tecnm.mx/auth/google/callback'));

            // Intercambio de código por token de acceso
            $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'client_id'     => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'code'          => $code,
                'grant_type'    => 'authorization_code',
                'redirect_uri'  => $redirectUri,
            ]);

            if (!$tokenResponse->successful()) {
                Log::warning('Error intercambiando código OAuth Google: ' . $tokenResponse->body());
                return redirect()->route('login')
                    ->with('error_login', 'No fue posible validar tus credenciales ante los servidores de Google.');
            }

            $accessToken = $tokenResponse->json('access_token');

            // Obtener perfil institucional
            $userResponse = Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v3/userinfo');
            if (!$userResponse->successful()) {
                return redirect()->route('login')
                    ->with('error_login', 'No fue posible consultar tu perfil institucional de Google.');
            }

            $googleData = $userResponse->json();
            $email = (string) ($googleData['email'] ?? '');
            $googleSub = (string) ($googleData['sub'] ?? '');
            $hostedDomain = $googleData['hd'] ?? null;

            // Ejecución del Caso de Uso Hexagonal
            $principal = $ssoUseCase->execute($email, $googleSub, $hostedDomain);

            // Inicio de sesión desacoplado de Eloquent
            Auth::login(new LaravelSessionUserAdapter($principal));
            $request->session()->regenerate();

            return redirect()->intended('/dashboard');
        } catch (UnauthorizedDomainActionException $e) {
            return redirect()->route('login')->with('error_login', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Excepción en GoogleSsoController: ' . $e->getMessage(), ['exception' => $e]);
            return redirect()->route('login')->with('error_login', 'Ocurrió un error inesperado al procesar la identidad de Google.');
        }
    }
}
