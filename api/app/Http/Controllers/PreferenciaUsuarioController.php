<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuditoriaAtomicaService;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PreferenciaUsuarioController extends Controller
{
    /**
     * Obtiene las preferencias del usuario actual (o por CURP autorizada).
     */
    public function obtener(Request $request): JsonResponse
    {
        try {
            $user = $this->resolverUsuario($request);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Usuario no autenticado o no encontrado.',
                ], 401);
            }

            // Lectura exclusiva por vistas/procedimientos (5FN Fase 1).
            $resultado = DB::select('CALL sp_obtener_preferencias_usuario(?)', [$user->curp]);
            $pref = $resultado[0] ?? null;

            $secciones = $this->obtenerSeccionesAtomicas((string) $user->curp);
            $openSections = $pref->secciones_abiertas ?? ($secciones !== [] ? implode(',', $secciones) : null);

            return response()->json([
                'success' => true,
                'preferencias' => [
                    'theme_mode'        => $pref->codigo_modo_tema ?? $user->theme_mode ?? 'system',
                    'sidebar_collapsed' => (bool) ($pref->sidebar_colapsado ?? $user->sidebar_collapsed ?? false),
                    'avatar_style'      => $pref->codigo_estilo_avatar ?? $user->avatar_style ?? 'auto',
                    'open_sections'     => $openSections,
                    'secciones'         => $secciones,
                    'last_module'       => $pref->ultimo_modulo ?? 'dashboard',
                ],
                'user' => [
                    'curp'              => $user->curp,
                    'name'              => $user->name,
                    'email'             => $user->email,
                    'gender'            => $user->gender,
                    'initials'          => $user->initials,
                    'role'              => $user->codigo_rol,
                    'role_label'        => $user->rol_etiqueta,
                    'avatar_url'        => $user->avatar_url,
                    'foto_personal_url' => $user->foto_personal_url,
                    'avatar_efectivo'   => $user->avatar_efectivo,
                    'tipo_avatar'       => $user->tipo_avatar_efectivo,
                    'origen_etiqueta'   => $user->origen_avatar_etiqueta,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al obtener preferencias de usuario: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al consultar las preferencias.',
            ], 500);
        }
    }

    /**
     * Guarda o actualiza de forma asíncrona las preferencias de tema y sidebar.
     */
    public function guardar(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'theme_mode'        => ['nullable', 'string', 'in:light,dark,system'],
            'sidebar_collapsed' => ['nullable', 'boolean'],
            'avatar_style'      => ['nullable', 'string', 'in:auto,genero,iniciales,imagen,teki,google'],
            'open_sections'     => ['nullable', 'string', 'max:255'],
            'secciones'         => ['nullable', 'array', 'max:30'],
            'secciones.*'       => ['string', 'max:60'],
            'last_module'       => ['nullable', 'string', 'max:60'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = $this->resolverUsuario($request);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado para actualizar preferencias.',
                ], 401);
            }

            // Lectura exclusiva por SP (5FN Fase 1): nada de Eloquent directo.
            $current = DB::select('CALL sp_obtener_preferencias_usuario(?)', [$user->curp]);
            $currentPref = $current[0] ?? null;
            $oldTheme = $currentPref->codigo_modo_tema ?? 'system';
            $oldAvatarStyle = $currentPref->codigo_estilo_avatar ?? 'auto';

            $newTheme = $request->input('theme_mode', $oldTheme);
            $newCollapsed = $request->has('sidebar_collapsed')
                ? ($request->boolean('sidebar_collapsed') ? 1 : 0)
                : (int) ($currentPref->sidebar_colapsado ?? 0);

            // Las secciones viajan como arreglo atómico (`secciones`) o como CSV
            // compatible (`open_sections`). El SP reemplaza las filas hijas.
            $seccionesRecibidas = $request->input('secciones');
            if (is_array($seccionesRecibidas)) {
                $newSections = implode(',', array_values(array_unique(array_filter(
                    array_map(static fn ($seccion): string => trim((string) $seccion), $seccionesRecibidas),
                    static fn (string $seccion): bool => $seccion !== ''
                ))));
            } elseif ($request->has('open_sections')) {
                $newSections = (string) $request->input('open_sections', '');
            } else {
                $newSections = (string) ($currentPref->secciones_abiertas ?? '');
            }

            $newModule = $request->input('last_module', $currentPref->ultimo_modulo ?? 'dashboard');
            $newAvatarStyle = $request->has('avatar_style')
                ? (string) $request->input('avatar_style', $oldAvatarStyle)
                : $oldAvatarStyle;

            // Llamada al Stored Procedure principal
            $res = DB::select('CALL sp_guardar_preferencias_usuario(?, ?, ?, ?, ?)', [
                $user->curp,
                $newTheme,
                $newCollapsed,
                $newSections,
                $newModule,
            ]);

            $saved = $res[0] ?? null;
            if ($request->has('avatar_style')) {
                $resAvatar = DB::select('CALL sp_actualizar_estilo_avatar_usuario(?, ?)', [
                    $user->curp,
                    $newAvatarStyle,
                ]);
                $saved = $resAvatar[0] ?? $saved;
            }

            if (method_exists($user, 'unsetRelation')) {
                $user->unsetRelation('preferencias');
            }

            // Capa atómica 5FN (Fase 4b): sustituye la auditoría legacy del modelo.
            app(AuditoriaAtomicaService::class)->registrarCambios(
                'preferencias_usuario',
                'UPDATE',
                (string) $user->curp,
                (string) $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                'Cambio de preferencias de usuario',
                [
                    'codigo_modo_tema'     => $oldTheme,
                    'sidebar_colapsado'    => (int) ($currentPref->sidebar_colapsado ?? 0),
                    'codigo_estilo_avatar' => $oldAvatarStyle,
                    'secciones_abiertas'   => (string) ($currentPref->secciones_abiertas ?? ''),
                    'ultimo_modulo'        => (string) ($currentPref->ultimo_modulo ?? 'dashboard'),
                ],
                [
                    'codigo_modo_tema'     => $newTheme,
                    'sidebar_colapsado'    => $newCollapsed,
                    'codigo_estilo_avatar' => $saved->codigo_estilo_avatar ?? $newAvatarStyle,
                    'secciones_abiertas'   => $newSections,
                    'ultimo_modulo'        => $newModule,
                ]
            );

            $seccionesGuardadas = $this->obtenerSeccionesAtomicas((string) $user->curp);
            $avatarEfectivoGuardado = $saved->avatar_efectivo ?? null;
            $urlAvatarEfectivo = $avatarEfectivoGuardado
                ? (str_starts_with((string) $avatarEfectivoGuardado, 'http') ? (string) $avatarEfectivoGuardado : asset((string) $avatarEfectivoGuardado))
                : null;

            return response()->json([
                'success' => true,
                'message' => 'Preferencias actualizadas correctamente.',
                'preferencias' => [
                    'theme_mode'        => $saved->codigo_modo_tema ?? $newTheme,
                    'sidebar_collapsed' => (bool) ($saved->sidebar_colapsado ?? $newCollapsed),
                    'avatar_style'      => $saved->codigo_estilo_avatar ?? $newAvatarStyle,
                    'avatar_efectivo'   => $urlAvatarEfectivo,
                    'tipo_avatar'       => $saved->tipo_avatar_efectivo ?? 'iniciales',
                    'origen_etiqueta'   => $saved->origen_avatar_etiqueta ?? 'Monograma Institucional',
                    'open_sections'     => $saved->secciones_abiertas ?? ($seccionesGuardadas !== [] ? implode(',', $seccionesGuardadas) : null),
                    'secciones'         => $seccionesGuardadas,
                    'last_module'       => $saved->ultimo_modulo ?? $newModule,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al guardar preferencias de usuario: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible guardar las preferencias.',
            ], 500);
        }
    }

    /**
     * Sube y persiste una fotografía personalizada de perfil para el usuario.
     * La imagen subida se convierte en el avatar predeterminado (Prioridad 1).
     */
    public function subirAvatar(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'foto' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'foto.required' => 'Es necesario seleccionar una imagen para subir.',
            'foto.image'    => 'El archivo seleccionado debe ser una imagen válida.',
            'foto.mimes'    => 'Formatos permitidos: JPEG, PNG, JPG o WEBP.',
            'foto.max'      => 'El tamaño máximo permitido de la imagen es de 2 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $user = $this->resolverUsuario($request);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado para actualizar el avatar.',
                ], 401);
            }

            $archivo = $request->file('foto');
            $extension = strtolower($archivo->getClientOriginalExtension() ?: 'jpg');
            $nombreArchivo = 'avatar_' . strtolower((string) $user->curp) . '_' . time() . '.' . $extension;
            $rutaDisco = 'avatares/' . $nombreArchivo;
            $rutaRelativa = 'storage/' . $rutaDisco;

            $binario = (string) file_get_contents((string) $archivo->getRealPath());
            \Illuminate\Support\Facades\Storage::disk('public')->put($rutaDisco, $binario);

            $directorioPublic = public_path('storage/avatares');
            if (!is_link(public_path('storage')) && (is_dir($directorioPublic) || @mkdir($directorioPublic, 0755, true)) && is_writable($directorioPublic)) {
                @file_put_contents($directorioPublic . DIRECTORY_SEPARATOR . $nombreArchivo, $binario);
            }

            // Limpieza segura de fotografía personalizada anterior (solo dentro del directorio permitido)
            $fotoAnterior = $user->getRawOriginal('foto_personal_url');
            if (!empty($fotoAnterior) && str_starts_with((string) $fotoAnterior, 'storage/avatares/')) {
                $archivoSeguro = basename((string) $fotoAnterior);
                \Illuminate\Support\Facades\Storage::disk('public')->delete('avatares/' . $archivoSeguro);
                $archivoPrevioPublic = $directorioPublic . DIRECTORY_SEPARATOR . $archivoSeguro;
                if (is_file($archivoPrevioPublic)) {
                    @unlink($archivoPrevioPublic);
                }
            }

            // Persistencia Zero-Trust vía Stored Procedure exclusivo (PLA-059/PLA-071)
            $resultado = DB::select('CALL sp_actualizar_avatar_personal(?, ?)', [
                $user->curp,
                $rutaRelativa,
            ]);
            DB::select('CALL sp_actualizar_estilo_avatar_usuario(?, ?)', [
                $user->curp,
                'imagen',
            ]);
            if (method_exists($user, 'unsetRelation')) {
                $user->unsetRelation('preferencias');
            }

            // Auditoría atómica inmutable
            app(AuditoriaAtomicaService::class)->registrarCambios(
                'cuentas_acceso',
                'UPDATE',
                (string) $user->curp,
                (string) $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                'Actualización de fotografía personal como avatar predeterminado',
                ['foto_personal_url' => $fotoAnterior],
                ['foto_personal_url' => $rutaRelativa]
            );

            $urlEfectiva = asset($rutaRelativa);

            return response()->json([
                'success'           => true,
                'message'           => 'Fotografía de perfil actualizada con éxito. Ahora es tu avatar predeterminado.',
                'foto_personal_url' => $urlEfectiva,
                'avatar_efectivo'   => $urlEfectiva,
                'tipo_avatar'       => 'personal',
                'origen_etiqueta'   => 'Fotografía Personal (Predeterminada)',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al subir fotografía de avatar: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al procesar y almacenar la imagen. Intenta nuevamente.',
            ], 500);
        }
    }

    /**
     * Elimina la fotografía personalizada y revierte al avatar automático.
     */
    public function eliminarAvatar(Request $request): JsonResponse
    {
        try {
            $user = $this->resolverUsuario($request);
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado para eliminar el avatar.',
                ], 401);
            }

            $fotoAnterior = $user->getRawOriginal('foto_personal_url');

            if (!empty($fotoAnterior) && str_starts_with((string) $fotoAnterior, 'storage/avatares/')) {
                $archivoSeguro = basename((string) $fotoAnterior);
                \Illuminate\Support\Facades\Storage::disk('public')->delete('avatares/' . $archivoSeguro);
                $archivoPrevioPublic = public_path('storage/avatares' . DIRECTORY_SEPARATOR . $archivoSeguro);
                if (is_file($archivoPrevioPublic)) {
                    @unlink($archivoPrevioPublic);
                }
            }

            // Llamada exclusiva por Stored Procedure (Zero-Trust SP-Only)
            $resultado = DB::select('CALL sp_eliminar_avatar_personal(?)', [$user->curp]);
            if ($user->avatar_style === 'imagen') {
                $resultado = DB::select('CALL sp_actualizar_estilo_avatar_usuario(?, ?)', [$user->curp, 'auto']);
            }
            if (method_exists($user, 'unsetRelation')) {
                $user->unsetRelation('preferencias');
            }

            app(AuditoriaAtomicaService::class)->registrarCambios(
                'cuentas_acceso',
                'UPDATE',
                (string) $user->curp,
                (string) $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                'Eliminación de fotografía personal de avatar',
                ['foto_personal_url' => $fotoAnterior],
                ['foto_personal_url' => null]
            );

            $detalle = $resultado[0] ?? null;
            $nuevoAvatarEfectivo = $detalle?->avatar_efectivo;
            $nuevoTipo = $detalle?->tipo_avatar_efectivo ?? 'iniciales';
            $nuevoOrigen = $detalle?->origen_avatar_etiqueta ?? 'Monograma Institucional';

            return response()->json([
                'success'           => true,
                'message'           => 'Fotografía personalizada eliminada. El avatar vuelve a su resolución automática.',
                'avatar_efectivo'   => $nuevoAvatarEfectivo ? (str_starts_with($nuevoAvatarEfectivo, 'http') ? $nuevoAvatarEfectivo : asset($nuevoAvatarEfectivo)) : null,
                'tipo_avatar'       => $nuevoTipo,
                'origen_etiqueta'   => $nuevoOrigen,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al eliminar fotografía de avatar: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al eliminar el avatar personalizado.',
            ], 500);
        }
    }

    /**
     * Retorna el contenido asíncrono de un módulo para su inyección en #mainContent.
     */
    /**
     * Actualiza los datos personales y de contacto permitidos según el rol del usuario autenticado (SP-Only).
     */
    public function actualizarPerfilGeneral(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autorizada.'], 401);
        }

        $rol = strtoupper((string) ($user->codigo_rol ?? 'ALUM'));
        $esAlumno = in_array($rol, ['ALUM', 'ALUMNO', 'STUDENT'], true);

        $rules = [
            'telefono'           => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
            'correo_electronico' => ['required', 'email:rfc', 'max:150'],
            'calle'              => ['nullable', 'string', 'max:150'],
            'numero_exterior'    => ['nullable', 'string', 'max:20'],
            'numero_interior'    => ['nullable', 'string', 'max:20'],
            'codigo_postal'      => ['nullable', 'string', 'max:5'],
            'id_asentamiento'    => ['nullable', 'string', 'max:5'],
            'codigo_genero'      => ['nullable', 'string', 'in:M,F,H'],
            'fecha_nacimiento'   => ['nullable', 'date'],
        ];

        if (!$esAlumno) {
            $rules['nombre']           = ['required', 'string', 'min:2', 'max:100'];
            $rules['primer_apellido']  = ['required', 'string', 'min:2', 'max:100'];
            $rules['segundo_apellido'] = ['nullable', 'string', 'max:100'];
        }

        $validated = $request->validate($rules, [
            'telefono.regex'              => 'El teléfono debe contener exactamente 10 dígitos numéricos.',
            'correo_electronico.required' => 'El correo electrónico de contacto es obligatorio.',
            'correo_electronico.email'    => 'Ingresa un correo electrónico válido.',
            'nombre.required'             => 'El nombre es obligatorio.',
            'primer_apellido.required'    => 'El primer apellido es obligatorio.',
        ]);

        try {
            $personaActual = $user->persona;
            $nombreFinal = $esAlumno
                ? (string) ($personaActual?->nombre ?? $user->name ?? '')
                : mb_strtoupper(trim((string) $validated['nombre']), 'UTF-8');
            $primerApFinal = $esAlumno
                ? (string) ($personaActual?->primer_apellido ?? '')
                : mb_strtoupper(trim((string) $validated['primer_apellido']), 'UTF-8');
            $segundoApFinal = $esAlumno
                ? ($personaActual?->segundo_apellido ?? null)
                : (!empty($validated['segundo_apellido']) ? mb_strtoupper(trim((string) $validated['segundo_apellido']), 'UTF-8') : null);
            $telefonoFinal = !empty($validated['telefono']) ? trim((string) $validated['telefono']) : null;
            $correoFinal = strtolower(trim((string) $validated['correo_electronico']));

            $rows = DB::select('CALL sp_actualizar_perfil_usuario_permitido(?, ?, ?, ?, ?, ?)', [
                (string) $user->curp,
                $nombreFinal,
                $primerApFinal,
                $segundoApFinal,
                $telefonoFinal,
                $correoFinal,
            ]);

            // Actualizar domicilio, género y fecha de nacimiento si fueron capturados (PLA-142 / PLA-143 / PLA-144)
            $calle = !empty($validated['calle']) ? mb_strtoupper(trim((string) $validated['calle']), 'UTF-8') : ($personaActual?->calle ?? null);
            $numExt = !empty($validated['numero_exterior']) ? trim((string) $validated['numero_exterior']) : ($personaActual?->numero_exterior ?? null);
            $numInt = array_key_exists('numero_interior', $validated)
                ? (trim((string) ($validated['numero_interior'] ?? '')) !== '' ? trim((string) $validated['numero_interior']) : null)
                : ($personaActual?->numero_interior ?? null);
            $cp = !empty($validated['codigo_postal']) ? trim((string) $validated['codigo_postal']) : ($personaActual?->codigo_postal ?? null);
            $idAsent = !empty($validated['id_asentamiento']) ? trim((string) $validated['id_asentamiento']) : ($personaActual?->id_asentamiento ?? null);
            $generoFinal = !empty($validated['codigo_genero']) ? strtoupper(trim((string) $validated['codigo_genero'])) : ($personaActual?->codigo_genero ?? null);
            if ($generoFinal === 'H') {
                $generoFinal = 'M';
            }
            $fechaNacFinal = !empty($validated['fecha_nacimiento']) ? trim((string) $validated['fecha_nacimiento']) : ($personaActual?->fecha_nacimiento ? substr((string) $personaActual->fecha_nacimiento, 0, 10) : null);

            if ($calle !== null || $numExt !== null || $numInt !== null || $cp !== null || $idAsent !== null || $generoFinal !== null || $fechaNacFinal !== null) {
                DB::statement('CALL sp_actualizar_domicilio_y_foto_participante(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    (string) $user->curp,
                    $generoFinal,
                    $fechaNacFinal,
                    $cp,
                    $idAsent !== '' ? $idAsent : null,
                    $calle,
                    $numExt,
                    $numInt,
                    null,
                ]);
            }

            $user->unsetRelation('persona');
            $actualizado = $rows[0] ?? null;

            return response()->json([
                'success' => true,
                'message' => 'Tu información de perfil permitida se actualizó correctamente.',
                'datos'   => [
                    'nombre_completo'    => $actualizado?->nombre_completo ?? trim("{$nombreFinal} {$primerApFinal} {$segundoApFinal}"),
                    'telefono'           => $telefonoFinal,
                    'correo_electronico' => $correoFinal,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al actualizar perfil permitido del usuario: ' . $e->getMessage(), [
                'curp' => $user->curp,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible guardar los cambios en tu perfil. Intenta nuevamente.',
            ], 500);
        }
    }

    /**
     * Actualiza los datos escolares del alumno (número de control y semestre) (PLA-099).
     */
    public function actualizarDatosEstudiante(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rol = strtoupper((string) ($user->codigo_rol ?? 'ALUM'));

        // Regla estricta PLA-101: El alumno participante no puede modificar su matrícula institucional
        if ($rol === 'ALUM' || in_array($rol, ['ALUM', 'ESTUDIANTE'], true)) {
            $datosActuales = DB::table('vw_alumnos_perfil')->where('curp', $user->curp)->first();
            $matriculaExistente = $datosActuales?->numero_control_ems;
            $matriculaEnviada = trim((string) $request->input('numero_control_ems'));

            if (!empty($matriculaExistente) && $matriculaEnviada !== '' && $matriculaEnviada !== $matriculaExistente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Restricción de seguridad institucional: Los estudiantes no tienen autorización para modificar su matrícula o número de control escolar. Esta acción es exclusiva del Director EMS o Coordinador de tu plantel.',
                ], 422);
            }
        }

        $validated = $request->validate([
            'numero_control_ems' => ['required', 'string', 'min:3', 'max:50'],
            'semestre'           => ['required', 'integer', 'between:1,6'],
            'telefono'           => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
        ], [
            'numero_control_ems.required' => 'El número de identificación o control escolar es obligatorio.',
            'semestre.required'           => 'Debes indicar el semestre en el que te encuentras inscrito.',
            'semestre.between'            => 'El semestre debe estar comprendido entre 1 y 6.',
            'telefono.regex'              => 'El teléfono debe contener exactamente 10 dígitos numéricos.',
        ]);

        try {
            DB::statement('CALL sp_actualizar_datos_escolares_alumno(?, ?, ?, ?)', [
                $user->curp,
                trim((string) $validated['numero_control_ems']),
                (int) $validated['semestre'],
                !empty($validated['telefono']) ? trim((string) $validated['telefono']) : null,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Tus datos escolares y número de identificación han sido actualizados exitosamente.',
                'datos'   => [
                    'numero_control_ems' => trim((string) $validated['numero_control_ems']),
                    'semestre'           => (int) $validated['semestre'],
                    'telefono'           => !empty($validated['telefono']) ? trim((string) $validated['telefono']) : null,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al actualizar datos escolares de alumno: ' . $e->getMessage(), [
                'curp' => $user->curp,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al actualizar los datos escolares en la base de datos.',
            ], 500);
        }
    }

    public function cargarModulo(Request $request, string $modulo)
    {
        if ($modulo === 'convocatorias') {
            $modulo = 'fases-convocatoria';
        }

        if ($modulo === 'firmas-oficiales') {
            $modulo = 'perfil-institucional';
        }

        $user = $this->resolverUsuario($request);
        $rbacAuthService = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbacAuthService->obtenerRolEfectivo($user);

        $moduloValido = DB::table('vw_cat_modulos_activos')
            ->where('codigo_modulo', $modulo)
            ->where('activo', 1)
            ->exists();

        if (! $moduloValido) {
            return response()->json([
                'success' => false,
                'message' => 'Módulo no encontrado.',
            ], 404);
        }

        // Protección RBAC integral por perfil/rol efectivo en backend (PLA-115 / PLA-120)
        if (! $rbacAuthService->puedeAccederModulo($user, $modulo)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso restringido (403): tu perfil activo no cuenta con autorización para abrir este módulo.',
            ], 403);
        }

        $estadoProgresoMision = [];
        $paseOficialMision = null;
        $consentimientoMision = null;
        if ($modulo === 'mision-instinto') {
            $curpMision = $user?->curp ?? 'DEMO010101HNNSAL01';
            try {
                $estadoProgresoMision = DB::select('CALL sp_mision_obtener_estado_alumno(?)', [$curpMision]);
            } catch (\Throwable) {
                $estadoProgresoMision = [];
            }
            $paseOficialMision = DB::table('vw_mision_instinto_pase_oficial')->where('curp', $curpMision)->first();
            $consentimientoMision = DB::table('vw_mision_consentimientos')->where('curp_alumno', $curpMision)->first();
        }

        // Consultar datos reales estrictamente delimitados al módulo y rol (optimización contra consultas innecesarias)
        $esAlumno = ($rol === 'ALUM');
        $service = app(\App\Services\ResultadosInstitucionalesService::class);
        $resultados = in_array($modulo, ['resultados', 'resultados-fase1', 'rankings', 'finalistas'], true)
            ? $service->obtenerResultadosExamen($user)
            : [];
        $perfilIntegralAlumno = null;
        $evaluacionesAlumnoResumen = collect();
        $paseMisionAlumno = null;
        if ($esAlumno && in_array($modulo, ['dashboard', 'resultados', 'resultados-fase1', 'perfil'], true) && !empty($user?->curp)) {
            try {
                $curpAlumnoVista = (string) $user->curp;
                $perfilIntegralAlumno = app(\App\Services\PerfilPsicometricoIntegralService::class)
                    ->calcularPerfilIntegral($curpAlumnoVista);
                $evaluacionesAlumnoResumen = DB::table('vw_evaluaciones_aspirantes')
                    ->where('curp_alumno', $curpAlumnoVista)
                    ->orderByDesc('fecha_inicio')
                    ->get();
                $paseMisionAlumno = DB::table('vw_mision_instinto_pase_oficial')
                    ->where('curp', $curpAlumnoVista)
                    ->first();
            } catch (\Throwable) {
                $perfilIntegralAlumno = null;
            }
        }
        $evaluaciones = in_array($modulo, ['psicometrico-vocacional', 'mi-iq-vocacional', 'iq-vocacional-alumnos', 'reportes'], true)
            ? $service->obtenerEvaluacionesIqVocacional($user)
            : [];
        $docentes = in_array($modulo, ['docentes-plantel', 'coordinadores'], true)
            ? $service->obtenerDocentesEvaluadoresPlantel($user)
            : [];
        $alumnos = in_array($modulo, ['estudiantes', 'mis-alumnos', 'registro'], true)
            ? $service->obtenerAlumnosInscritos($user)
            : [];
        $tiposUsuario = in_array($modulo, ['tipos-usuario', 'roles'], true)
            ? $service->obtenerCatalogoTiposUsuario()
            : [];
        $rolesGestion = [];
        $matrizPermisos = [];
        $permisosFilas = [];
        $usuariosAsignacion = [];
        $ejesCatalogo = [];
        if (in_array($modulo, ['tipos-usuario', 'roles', 'usuarios', 'usuarios-gestion', 'docentes-plantel', 'coordinadores'], true)) {
            $rbacService = app(\App\Services\Rbac\RbacAutorizacionService::class);
            $rolesGestion = $rbacService->obtenerRolesGestion();
            if (in_array($modulo, ['tipos-usuario', 'roles'], true)) {
                $matrizPermisos = $rbacService->obtenerMatrizPermisosPorModulo();
                $permisosFilas = $rbacService->obtenerPermisosCatalogoFilas();
            }
            if (in_array($modulo, ['usuarios', 'usuarios-gestion'], true)) {
                $usuariosAsignacion = array_slice($rbacService->obtenerUsuariosAsignacionRoles(), 0, 50);
            }
            $ejesCatalogo = app(\App\Services\CacheInstitucionalService::class)->remember(
                'cat_ejes_conocimiento_activos_v1',
                600,
                static fn () => DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre')->get(['codigo_eje', 'nombre'])->toArray(),
                [\App\Services\CacheInstitucionalService::NS_CATALOGOS]
            );
        }
        $modulosMetricas = ['reportes', 'metricas', 'metricas-planeacion', 'reactivos-criticos', 'reporte-pedagogico', 'aprobacion-resultados', 'conversion', 'subsistemas', 'participacion', 'cobertura-ems', 'cobertura-convenios'];
        $metricasDepto = [];
        if (in_array($modulo, $modulosMetricas, true) || ($modulo === 'dashboard' && !$esAlumno)) {
            $metricasDepto = $service->obtenerMetricasDepartamentoItnn($rol);
            if ($metricasDepto === []) {
                $metricasDepto = $service->obtenerAnaliticaConsolidada();
            }
        }
        $clavePlantelFiltro = in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'DOC_EMS'], true) ? $user?->clave_plantel_asignada : null;
        $reactivosCriticos = $modulo === 'reactivos-criticos'
            ? $service->obtenerReactivosCriticosDetalle($clavePlantelFiltro, null, 0.0)
            : [];
        $reactivosMayorAcierto = $modulo === 'reactivos-criticos'
            ? $service->obtenerReactivosMayorAcierto($clavePlantelFiltro, 25)
            : [];
        $reportePedagogico = $modulo === 'reporte-pedagogico'
            ? $service->obtenerReportePedagogicoDiferenciado($clavePlantelFiltro)
            : [];
        $esActorDemoMod = str_starts_with(strtoupper((string) ($user?->curp ?? '')), 'DEMO')
            || str_starts_with(strtoupper((string) ($user?->curp ?? '')), 'SBX');
        $usuariosLista = in_array($modulo, ['usuarios', 'usuarios-gestion'], true)
            ? DB::table('vw_usuarios_seguridad_principal')
                ->when(!$esActorDemoMod, static function ($q): void {
                    $q->where('curp', 'not like', 'DEMO%')
                        ->where('curp', 'not like', 'SBX%');
                })
                ->limit(50)
                ->get()
            : [];
        // Carga ligera de planteles: solo sede ITNN + participantes activos reales (excluyendo DEMO · PLA-140)
        $plantelesCatalogo = in_array($modulo, ['usuarios', 'usuarios-gestion', 'docentes-plantel', 'coordinadores', 'ventanas-plantel', 'reprogramaciones', 'horarios', 'examenes'], true)
            ? app(\App\Services\CacheInstitucionalService::class)->remember(
                'planteles_catalogo_ligero_v4_' . ($esActorDemoMod ? 'demo' : 'real'),
                300,
                static fn () => DB::table('vw_planteles_busqueda_completa')
                    ->whereNull('deleted_at')
                    ->where('activo', 1)
                    ->when(!$esActorDemoMod, static function ($q): void {
                        $q->where('clave_plantel', 'not like', '18DEMO%')
                            ->where('clave_plantel', 'not like', 'DEMO%');
                    })
                    ->where(static function ($q): void {
                        $q->where('clave_plantel', '18DIT0005W')
                            ->orWhereIn('clave_plantel', static function ($sub): void {
                                $sub->select('clave_plantel')->from('vw_convocatoria_planteles_participantes');
                            });
                    })
                    ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 ELSE 1 END")
                    ->orderBy('nombre')
                    ->limit(60)
                    ->get(['clave_plantel', 'nombre', 'codigo_subsistema', 'siglas_subsistema', 'municipio', 'codigo_postal']),
                [\App\Services\CacheInstitucionalService::NS_PLANTELES]
            )
            : [];

        $ctxConv = in_array($modulo, ['bases-oficiales', 'convocatoria', 'cronograma', 'cronograma-hitos', 'comunicados', 'boletines-directores', 'fases-convocatoria'], true)
            ? app(\App\Services\ConvocatoriaPublicadaService::class)->obtenerContextoOficial()
            : [];
        $codigoConvActivaMod = (string) ($ctxConv['convocatoria']->codigo_convocatoria ?? (DB::table('vw_convocatorias_activas')->value('codigo_convocatoria') ?? 'CONV2027'));

        $esSandboxMod = app(\App\Services\SandboxGuardService::class)->esSandboxActivo($request, $user);

        $fasesConvocatoriaActiva = in_array($modulo, ['ventanas-plantel', 'reprogramaciones', 'horarios', 'examenes'], true)
            ? DB::table('vw_fases_convocatoria')
                ->where('codigo_convocatoria', $codigoConvActivaMod)
                ->where('es_fase_examen', 1)
                ->orderBy('numero_fase')
                ->get()
            : collect();

        $orientadorDatos = [];
        if ($modulo === 'orientador') {
            $integralSrv = app(\App\Services\PerfilPsicometricoIntegralService::class);
            $rbacAuthSrv = app(\App\Services\Rbac\RbacAutorizacionService::class);
            $clavePl = in_array($rol, ['DIR_EMS', 'COORD_EMS', 'DOC_ORIENT'], true) ? $rbacAuthSrv->obtenerPlantelAutorizado($user) : null;
            $qPerfiles = DB::table('vw_orientador_arquetipos')
                ->where('es_sandbox', $esSandboxMod ? 1 : 0);
            if (! empty($clavePl)) {
                $qPerfiles->where('clave_plantel', $clavePl);
            }
            $orientadorDatos = [
                'grupo'    => $integralSrv->obtenerAnaliticaGrupoOrientador($clavePl, $esSandboxMod),
                'perfiles' => $qPerfiles->limit(50)->get(),
            ];
        }

        $esAmbitoEscolarReprog = in_array(strtoupper((string) $rol), ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_EMS'], true);
        $plantelScopeReprog = $esAmbitoEscolarReprog ? trim((string) ($user?->clave_plantel_asignada ?? '')) : '';

        $ventanasPlantel = [];
        if (in_array($modulo, ['ventanas-plantel', 'reprogramaciones', 'horarios'], true)) {
            $qVen = DB::table('vw_plantel_ventanas_eje');
            if ($esAmbitoEscolarReprog) {
                $qVen->where(function ($w) use ($plantelScopeReprog) {
                    $w->where('clave_plantel', $plantelScopeReprog)->orWhere('clave_plantel', 'GLOBAL');
                });
            }
            $ventanasPlantel = $qVen->limit(150)->get();
        }
        $reprogramacionesLista = [];
        $tiposContingenciaCatalogo = collect();
        $evidenciasReprogramacion = collect();
        if (in_array($modulo, ['reprogramaciones', 'ventanas-plantel'], true)) {
            $qRep = DB::table('vw_reprogramaciones_ventana')
                ->where('es_sandbox', $esSandboxMod ? 1 : 0);
            if ($esAmbitoEscolarReprog) {
                if ($plantelScopeReprog === '') {
                    $reprogramacionesLista = collect();
                } else {
                    $reprogramacionesLista = $qRep->where('clave_plantel', $plantelScopeReprog)->limit(150)->get();
                }
            } else {
                $reprogramacionesLista = $qRep->limit(150)->get();
            }

            $tiposContingenciaCatalogo = DB::table('vw_cat_tipos_contingencia')
                ->orderBy('orden')
                ->get(['codigo_tipo_contingencia', 'nombre', 'descripcion']);

            $codigosReprogLista = collect($reprogramacionesLista)
                ->pluck('codigo_reprogramacion')
                ->filter()
                ->unique()
                ->values()
                ->all();
            if ($codigosReprogLista !== []) {
                $evidenciasReprogramacion = DB::table('vw_reprogramacion_evidencias')
                    ->whereIn('codigo_reprogramacion', $codigosReprogLista)
                    ->get();
            }
        }
        $firmasVigentes = in_array($modulo, ['firmas-oficiales', 'plantillas-documentos', 'reprogramaciones'], true)
            ? DB::table('vw_firmas_autografas_vigentes')->get()
            : [];
        $egresadosLista = $modulo === 'egresados'
            ? DB::table('vw_seguimiento_egresados')->limit(200)->get()
            : [];

        $estadoSituacional = [];
        if (in_array($modulo, ['estado-situacional', 'situacion-plantel'], true)) {
            $estadoSituacional = $service->obtenerEstadoSituacionalPlantel(
                $user,
                $request->query('plantel'),
                $request->query('modo'),
                $request->query('subsistema'),
                [
                    'sub_a'     => $request->query('sub_a'),
                    'sub_b'     => $request->query('sub_b'),
                    'plantel_a' => $request->query('plantel_a'),
                    'plantel_b' => $request->query('plantel_b'),
                ]
            );
        }

        $auditoriaEventos = $modulo === 'auditoria'
            ? DB::table('vw_auditoria_eventos')->orderByDesc('fecha_micro')->limit(60)->get()
            : collect();

        $horariosVentanas = in_array($modulo, ['horarios', 'examenes'], true)
            ? DB::table('vw_horarios_ventanas_resumen')->orderBy('fecha_apertura')->limit(150)->get()
            : collect();
        $ejesTodos = in_array($modulo, ['horarios', 'examenes'], true)
            ? DB::table('vw_cat_ejes_conocimiento_todos')->orderBy('nombre')->get()
            : collect();
        $convocatoriasCat = in_array($modulo, ['horarios', 'examenes'], true)
            ? DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->get()
            : collect();

        $analiticaConsolidada = in_array($modulo, ['participacion', 'cobertura-convenios', 'cobertura-ems', 'rep-participacion', 'conversion', 'rep-conversion', 'subsistemas', 'rep-subsistemas'], true)
            ? [
                'resumen'        => DB::table('vw_analitica_institucional_resumen')->first(),
                'subsistemas'    => DB::table('vw_analitica_por_subsistema')->orderByDesc('alumnos_inscritos')->get(),
                'ejes'           => DB::table('vw_analitica_por_eje')->orderByDesc('total_inscritos')->get(),
                'macroAreas'     => DB::table('vw_estado_situacional_macroareas_plantel')
                    ->select('clave_macro_area', 'nombre_macro_area', 'color_hex', DB::raw('SUM(total_estudiantes) as total_estudiantes'))
                    ->groupBy('clave_macro_area', 'nombre_macro_area', 'color_hex')
                    ->orderByDesc('total_estudiantes')
                    ->get(),
                'plantelesTotal' => DB::table('vw_convocatoria_planteles_participantes')->count(),
            ]
            : [];

        // Examen oficial o simulación exclusivamente para la Sala Virtual (con soporte multi-eje PLA-141)
        $examenSesion = null;
        $ejesExamenAlumno = [];
        if (in_array($modulo, ['aplicacion-fase1', 'mi-sala-examen', 'simulacros'], true)) {
            try {
                $curpAlumno = $user?->curp;
                $folioSesion = session('folio_examen_activo');
                $examenModel = null;

                if (!empty($folioSesion) && !empty($curpAlumno)) {
                    $examenModel = \App\Models\Examen::where('folio_examen', $folioSesion)
                        ->where('curp_alumno', $curpAlumno)
                        ->first();
                }

                if (!$examenModel && !empty($curpAlumno)) {
                    $examenModel = \App\Models\Examen::where('curp_alumno', $curpAlumno)
                        ->orderByDesc('fecha_programada')
                        ->first();
                }

                if (!$examenModel && !empty($curpAlumno)) {
                    $folioRow = DB::table('vw_examenes_asignados')
                        ->where('curp_alumno', $curpAlumno)
                        ->orderByDesc('fecha_programada')
                        ->first();
                    if ($folioRow) {
                        $examenModel = \App\Models\Examen::where('folio_examen', $folioRow->folio_examen)->first();
                    }
                }

                // Fallback defensivo SOLO si el usuario es demo: buscar examen de este alumno demo
                if (!$examenModel && !empty($curpAlumno) && str_starts_with((string) $curpAlumno, 'DEMO')) {
                    $examenModel = \App\Models\Examen::where('curp_alumno', $curpAlumno)->first();
                }

                if ($examenModel) {
                    $cronometro = app(\App\Services\ExamenCronometradoService::class);
                    $examenSesion = $cronometro->obtenerOSincronizarSesion($examenModel->folio_examen, false);
                }

                // Cargar todos los ejes activos del certamen y vincular los exámenes del alumno por eje
                $ejesActivos = DB::table('vw_cat_ejes_conocimiento_activos')
                    ->orderBy('nombre')
                    ->get();
                $examenesPorEje = !empty($curpAlumno)
                    ? DB::table('vw_examenes_asignados')
                        ->where('curp_alumno', $curpAlumno)
                        ->orderByDesc('fecha_programada')
                        ->get()
                        ->keyBy(fn ($r) => strtoupper((string) $r->codigo_eje))
                    : collect();

                $nombresCortosEjes = [
                    'MAT' => 'Matemáticas',
                    'MATEMATICAS' => 'Ciencias Exactas',
                    'FIS' => 'Física',
                    'FISICA' => 'Física',
                    'QUI' => 'Química',
                    'QUIMICA' => 'Química',
                    'BIO' => 'Biología',
                    'BIOLOGIA' => 'Biología',
                    'ADM' => 'Administración',
                    'ECO' => 'Economía',
                ];

                $codigoEjeActivo = strtoupper((string) ($examenSesion['codigo_eje'] ?? $examenSesion['alumno']['codigo_eje'] ?? $examenModel?->codigo_eje ?? ''));
                foreach ($ejesActivos as $ejeRow) {
                    $cod = strtoupper((string) $ejeRow->codigo_eje);
                    $exRow = $examenesPorEje->get($cod);
                    $ejesExamenAlumno[] = [
                        'codigo_eje'       => $cod,
                        'nombre'           => (string) ($ejeRow->nombre ?? $cod),
                        'nombre_corto'     => $nombresCortosEjes[$cod] ?? (string) ($ejeRow->nombre ?? $cod),
                        'folio_examen'     => $exRow?->folio_examen,
                        'codigo_estado'    => $exRow?->codigo_estado ?? 'DISP',
                        'total_reactivos'  => (int) ($exRow?->total_reactivos ?? 0),
                        'duracion_minutos' => (int) ($exRow?->duracion_minutos ?? 90),
                        'activo_en_sala'   => $cod !== '' && $cod === $codigoEjeActivo,
                    ];
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning("Error preparando examenSesion para modulo {$modulo}: " . $e->getMessage());
            }
        }

        // Renderizado del HTML del módulo con datos reales
        try {
            $vista = view('dashboard.modulos.modulo_dinamico', [
                'modulo'             => $modulo,
                'user'               => $user,
                'rol'                => $rol,
                'resultados'         => $resultados,
                'perfilIntegralAlumno' => $perfilIntegralAlumno,
                'evaluacionesAlumnoResumen' => $evaluacionesAlumnoResumen,
                'paseMisionAlumno'   => $paseMisionAlumno,
                'evaluaciones'       => $evaluaciones,
                'docentes'           => $docentes,
                'alumnos'            => $alumnos,
                'tiposUsuario'       => $tiposUsuario,
                'rolesGestion'       => $rolesGestion,
                'matrizPermisos'     => $matrizPermisos,
                'permisosFilas'      => $permisosFilas,
                'usuariosAsignacion' => $usuariosAsignacion,
                'ejesCatalogo'       => $ejesCatalogo,
                'metricasDepto'      => $metricasDepto,
                'reactivosCriticos'  => $reactivosCriticos,
                'reactivosMayorAcierto' => $reactivosMayorAcierto,
                'reportePedagogico'  => $reportePedagogico,
                'usuariosLista'      => $usuariosLista,
                'plantelesCatalogo'  => $plantelesCatalogo,
                'examenSesion'       => $examenSesion,
                'ejesExamenAlumno'   => $ejesExamenAlumno,
                'curp'               => $user?->curp ?? 'DEMO010101HNNSAL01',
                'estadoProgreso'     => $estadoProgresoMision,
                'paseOficial'        => $paseOficialMision,
                'consentimientoMision' => $consentimientoMision,
                'orientadorDatos'    => $orientadorDatos,
                'ventanasPlantel'    => $ventanasPlantel,
                'reprogramacionesLista' => $reprogramacionesLista,
                'tiposContingenciaCatalogo' => $tiposContingenciaCatalogo,
                'evidenciasReprogramacion' => $evidenciasReprogramacion,
                'firmasVigentes'     => $firmasVigentes,
                'egresadosLista'     => $egresadosLista,
                'estadoSituacional'  => $estadoSituacional,
                'auditoriaEventos'   => $auditoriaEventos,
                'horariosVentanas'   => $horariosVentanas,
                'ejesTodos'          => $ejesTodos,
                'convocatoriasCat'   => $convocatoriasCat,
                'fasesConvocatoriaActiva' => $fasesConvocatoriaActiva,
                'analiticaConsolidada' => $analiticaConsolidada,
            ])->render();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error al renderizar módulo '{$modulo}': " . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user' => $user?->curp,
            ]);

            return response()->json([
                'success' => false,
                'modulo'  => $modulo,
                'message' => "No fue posible cargar el módulo {$modulo}. Verifique sus permisos institucionales o recargue la página.",
            ], 500);
        }

        if ($request->wantsJson() || $request->ajax() || $request->isXmlHttpRequest() || $request->header('X-Requested-With') === 'XMLHttpRequest' || str_contains($request->header('Accept', ''), 'json')) {
            return response()->json([
                'success' => true,
                'modulo'  => $modulo,
                'html'    => $vista,
            ]);
        }

        return response($vista);
    }

    /**
     * Devuelve los códigos de módulos expandidos del usuario mediante el SP
     * atómico de la Fase 1 5FN (sin leer tablas hijas directamente).
     *
     * @return array<int, string>
     */
    protected function obtenerSeccionesAtomicas(string $curp): array
    {
        $filas = DB::select('CALL sp_obtener_secciones_usuario(?)', [$curp]);

        return array_values(array_map(
            static fn (object $fila): string => (string) $fila->codigo_modulo,
            $filas
        ));
    }

    /**
     * Resuelve el usuario autenticado exclusivamente mediante sesión web o JWT firmado.
     */
    protected function resolverUsuario(Request $request): ?User
    {
        if (Auth::guard('web')->check()) {
            return Auth::guard('web')->user();
        }

        try {
            if ($jwtUser = auth('api')->user()) {
                return $jwtUser;
            }
        } catch (\Throwable $e) {}

        return null;
    }

    /**
     * Selecciona o ensambla automáticamente el examen de un eje temático para el estudiante autenticado (PLA-141).
     */
    public function seleccionarEjeExamen(Request $request)
    {
        $user = $this->resolverUsuario($request);
        if (! $user || empty($user->curp)) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $validated = $request->validate([
            'codigo_eje' => ['required', 'string', 'max:20'],
        ]);

        $codigoEje = strtoupper(trim((string) $validated['codigo_eje']));
        $curp = strtoupper(trim((string) $user->curp));

        try {
            $ejeValido = DB::table('vw_cat_ejes_conocimiento_activos')
                ->whereRaw('UPPER(codigo_eje) = ?', [$codigoEje])
                ->first();
            if (! $ejeValido) {
                return response()->json(['success' => false, 'message' => 'El eje temático seleccionado no está activo en la convocatoria vigente.'], 404);
            }

            $examenExistente = DB::table('vw_examenes_asignados')
                ->where('curp_alumno', $curp)
                ->whereRaw('UPPER(codigo_eje) = ?', [$codigoEje])
                ->orderByDesc('fecha_programada')
                ->first();

            $folioExamen = $examenExistente?->folio_examen;

            if (empty($folioExamen)) {
                $inscripcion = \App\Models\Inscripcion::where('curp_alumno', $curp)
                    ->orderByDesc('fecha_inscripcion')
                    ->first();

                if (! $inscripcion) {
                    return response()->json([
                        'success' => false,
                        'pendiente_banco' => true,
                        'codigo_eje' => $codigoEje,
                        'message' => 'No cuentas aún con una inscripción activa registrada para ensamblar el examen de este eje.',
                    ], 200);
                }

                $asignador = app(\App\Services\AsignadorExamenService::class);
                $examenGenerado = $asignador->asignarExamenParaInscripcion($inscripcion->folio_inscripcion, $codigoEje);
                $folioExamen = $examenGenerado->folio_examen;
            }

            session(['folio_examen_activo' => $folioExamen]);

            $cronometro = app(\App\Services\ExamenCronometradoService::class);
            $datos = $cronometro->obtenerOSincronizarSesion((string) $folioExamen, false);

            return response()->json([
                'success'    => true,
                'codigo_eje' => $codigoEje,
                'nombre_eje' => (string) ($ejeValido->nombre ?? $codigoEje),
                'examen'     => $datos,
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success'         => false,
                'pendiente_banco' => true,
                'codigo_eje'      => $codigoEje,
                'message'         => $e->getMessage(),
            ], 200);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("Error seleccionando eje {$codigoEje} para {$curp}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'No fue posible abrir el examen de este eje temático en este momento.',
            ], 500);
        }
    }

    /**
     * Inicia formalmente la sesión de examen cronometrado desde la Sala Virtual nativa del dashboard.
     */
    public function iniciarExamenSesion(Request $request)
    {
        $user = $this->resolverUsuario($request);
        $folio = $request->input('folio_examen');

        if (empty($folio)) {
            $curp = $user?->curp;
            $exam = $curp ? \App\Models\Examen::where('curp_alumno', $curp)->orderByDesc('fecha_programada')->first() : null;
            if (!$exam && $curp && str_starts_with($curp, 'DEMO')) {
                $exam = \App\Models\Examen::where('folio_examen', 'EX-SIM-DEMO-01')->first();
            }
            $folio = $exam?->folio_examen;
        }

        try {
            $guard = app(\App\Services\SandboxGuardService::class);
            if ($guard->esSandboxActivo($request, $user) && ! $guard->esExamenSandbox((string) $folio)) {
                return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes iniciar exámenes vinculados a cuentas Demo.');
            }
            if ($user && !in_array(strtoupper((string) $user->codigo_rol), ['ADM', 'SUPER_ADMIN', 'DIR_ITNN', 'DOC_EVAL'], true) && !str_starts_with((string) $folio, 'EX-SIM-DEMO')) {
                $ownerCurp = \App\Models\Examen::where('folio_examen', $folio)->value('curp_alumno');
                if ($ownerCurp && $ownerCurp !== $user->curp && !str_starts_with((string) $ownerCurp, 'DEMO')) {
                    return response()->json(['success' => false, 'message' => 'No tienes autorización para acceder a este examen.'], 403);
                }
            }
            $servicio = app(\App\Services\ExamenCronometradoService::class);
            $datos = $servicio->iniciarOSincronizarSesion($folio);

            return response()->json([
                'success' => true,
                'message' => 'Sesión de examen iniciada correctamente.',
                'examen'  => $datos,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error iniciando examen {$folio}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'No fue posible iniciar o sincronizar la sesión de examen en este momento.',
            ], 500);
        }
    }

    /**
     * Guarda la respuesta de forma reactiva y atómica desde la Sala Virtual del dashboard.
     */
    public function guardarRespuestaExamen(Request $request)
    {
        $user = $this->resolverUsuario($request);
        $request->validate([
            'folio_examen'   => 'required|string',
            'clave_reactivo' => 'required|string',
            'letra_opcion'   => 'required|string|max:1',
        ]);

        $folio = $request->input('folio_examen');
        $clave = $request->input('clave_reactivo');
        $opcion = strtoupper((string) $request->input('letra_opcion'));
        $tiempo = (int) $request->input('tiempo_segundos', 0);

        try {
            $guard = app(\App\Services\SandboxGuardService::class);
            if ($guard->esSandboxActivo($request, $user) && ! $guard->esExamenSandbox((string) $folio)) {
                return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes iniciar exámenes vinculados a cuentas Demo.');
            }
            // Titularidad estricta OWN (SPEC-002): ningún administrador ni evaluador puede responder por un sustentante real.
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
            }
            if (! str_starts_with((string) $folio, 'EX-SIM-DEMO')) {
                $ownerCurp = \Illuminate\Support\Facades\DB::table('vw_examenes_asignados')->where('folio_examen', $folio)->value('curp_alumno');
                $esCuentaDemo = str_starts_with(strtoupper((string) $ownerCurp), 'DEMO') || str_starts_with(strtoupper((string) $ownerCurp), 'SBX');
                if ($ownerCurp && strtoupper((string) $ownerCurp) !== strtoupper((string) $user->curp) && ! ($esCuentaDemo && $guard->esSandboxActivo($request, $user))) {
                    return response()->json(['success' => false, 'message' => 'Titularidad estricta: solo el estudiante titular puede registrar respuestas en su examen.'], 403);
                }
            }
            $servicio = app(\App\Services\ExamenCronometradoService::class);
            $resultado = $servicio->guardarRespuesta($folio, $clave, $opcion, $tiempo);
            unset($resultado['es_correcta']);

            return response()->json([
                'success'   => true,
                'message'   => 'Respuesta registrada correctamente.',
                'resultado' => $resultado,
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error guardando respuesta examen {$folio}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'No fue posible registrar tu respuesta. Por favor intenta de nuevo.',
            ], 500);
        }
    }

    /**
     * Registra evidencia manuscrita/archivo (JPG/PNG/WebP/PDF) con sello SHA-256
     * para reactivos marcados con requiere_evidencia = 1 desde la Sala Virtual (SPEC-035).
     */
    public function subirEvidenciaExamen(Request $request)
    {
        $user = $this->resolverUsuario($request);
        $request->validate([
            'folio_examen'   => 'required|string|max:32',
            'clave_reactivo' => 'required|string|max:25',
            'evidencia'      => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $folio = (string) $request->input('folio_examen');
        $clave = (string) $request->input('clave_reactivo');

        try {
            $guard = app(\App\Services\SandboxGuardService::class);
            if ($guard->esSandboxActivo($request, $user) && ! $guard->esExamenSandbox($folio)) {
                return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes subir evidencias de exámenes Demo.');
            }
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
            }
            if (! str_starts_with($folio, 'EX-SIM-DEMO')) {
                $ownerCurp = \Illuminate\Support\Facades\DB::table('vw_examenes_asignados')->where('folio_examen', $folio)->value('curp_alumno');
                $esCuentaDemo = str_starts_with(strtoupper((string) $ownerCurp), 'DEMO') || str_starts_with(strtoupper((string) $ownerCurp), 'SBX');
                $rolUsuario = strtoupper((string) ($user->codigo_rol ?? ''));
                $esAdminSimulador = in_array($rolUsuario, ['SUPER_ADMIN', 'ADM'], true) && $esCuentaDemo && $guard->esSandboxActivo($request, $user);
                if ($ownerCurp && strtoupper((string) $ownerCurp) !== strtoupper((string) $user->curp) && ! $esAdminSimulador) {
                    return response()->json(['success' => false, 'message' => 'Titularidad estricta: solo el estudiante titular puede cargar evidencias de su examen.'], 403);
                }
            }

            $archivo = $request->file('evidencia');
            $hashSha256 = hash_file('sha256', (string) $archivo->getRealPath());
            $ext = strtolower((string) $archivo->getClientOriginalExtension() ?: 'png');
            $dirRel = 'evidencias_examen/' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $folio);
            $fileName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $clave) . '_' . substr((string) $hashSha256, 0, 10) . '.' . $ext;
            $rutaRel = \Illuminate\Support\Facades\Storage::disk('public')->putFileAs($dirRel, $archivo, $fileName);

            // Espejo físico XAMPP Windows cuando public/storage no es symlink
            $mirrorDest = public_path('storage/' . ltrim((string) $rutaRel, '/'));
            if (! is_link(public_path('storage'))) {
                @mkdir(dirname($mirrorDest), 0775, true);
                @copy(\Illuminate\Support\Facades\Storage::disk('public')->path((string) $rutaRel), $mirrorDest);
            }

            $servicio = app(\App\Services\ExamenCronometradoService::class);
            $ev = $servicio->guardarEvidencia($folio, $clave, (string) $rutaRel, (string) $hashSha256);

            return response()->json([
                'success'   => true,
                'message'   => 'Evidencia recibida y sellada criptográficamente (SHA-256).',
                'evidencia' => $ev,
            ]);
        } catch (\DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error subiendo evidencia examen {$folio}/{$clave}: " . $e->getMessage());

            return response()->json(['success' => false, 'message' => 'No fue posible cargar la evidencia en este momento.'], 500);
        }
    }

    /**
     * Concluye y califica formalmente el examen desde la Sala Virtual del dashboard.
     */
    public function finalizarExamenSesion(Request $request)
    {
        $user = $this->resolverUsuario($request);
        $request->validate([
            'folio_examen' => 'required|string',
        ]);

        $folio = $request->input('folio_examen');

        try {
            $guard = app(\App\Services\SandboxGuardService::class);
            if ($guard->esSandboxActivo($request, $user) && ! $guard->esExamenSandbox((string) $folio)) {
                return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes iniciar exámenes vinculados a cuentas Demo.');
            }
            // Titularidad estricta OWN (SPEC-002): ningún administrador ni evaluador puede finalizar el examen de un sustentante real.
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
            }
            if (! str_starts_with((string) $folio, 'EX-SIM-DEMO')) {
                $ownerCurp = \Illuminate\Support\Facades\DB::table('vw_examenes_asignados')->where('folio_examen', $folio)->value('curp_alumno');
                $esCuentaDemo = str_starts_with(strtoupper((string) $ownerCurp), 'DEMO') || str_starts_with(strtoupper((string) $ownerCurp), 'SBX');
                if ($ownerCurp && strtoupper((string) $ownerCurp) !== strtoupper((string) $user->curp) && ! ($esCuentaDemo && $guard->esSandboxActivo($request, $user))) {
                    return response()->json(['success' => false, 'message' => 'Titularidad estricta: solo el estudiante titular puede finalizar su examen.'], 403);
                }
            }
            $servicio = app(\App\Services\ExamenCronometradoService::class);
            $porExpiracion = false;
            if ($request->boolean('por_expiracion')) {
                $exMeta = \App\Models\Examen::where('folio_examen', $folio)->first();
                if ($exMeta && $exMeta->fecha_inicio) {
                    $limite = $exMeta->fecha_inicio->copy()->addMinutes((int) ($exMeta->duracion_minutos ?: 90));
                    $porExpiracion = now()->greaterThanOrEqualTo($limite);
                }
            }
            $servicio->finalizarExamen($folio, $porExpiracion);
            $datos = $servicio->obtenerOSincronizarSesion($folio, false);

            return response()->json([
                'success' => true,
                'message' => 'Examen concluido y enviado satisfactoriamente.',
                'examen'  => $datos,
            ]);
        } catch (\DomainException $e) {
            return response()->json([
                'success'               => false,
                'evidencias_pendientes' => true,
                'message'               => $e->getMessage(),
            ], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error("Error finalizando examen {$folio}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'No fue posible concluir el examen en este momento.',
            ], 500);
        }
    }

    /**
     * Purga y resetea todos los registros de simulación generados por las cuentas demo (PLA-108).
     * Privilegio exclusivo de SUPER_ADMIN / ADM.
     */
    public function ejecutarSaneamientoDemos(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        $rol = strtoupper((string) ($user?->codigo_rol ?? ''));

        if (!in_array($rol, ['SUPER_ADMIN', 'ADM'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso restringido: El saneamiento de registros demo es facultad exclusiva de la administración central.',
            ], 403);
        }

        try {
            $servicio = app(\App\Services\SaneamientoCuentasDemoService::class);
            $resultado = $servicio->ejecutarSaneamientoDemos();

            return response()->json($resultado);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'PreferenciaUsuarioController::ejecutarSaneamientoDemos', 'No fue posible ejecutar el saneamiento de registros demo en este momento.');
        }
    }
}
