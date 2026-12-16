<?php

declare(strict_types=1);

namespace App\Livewire\Paginas;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Comunicado Oficial — Reto Iguana | ITNN')]
class NoticiaEditorial extends Component
{
    public string $codigo;
    public ?object $noticia = null;
    public array $bloquesEditorial = [];
    public array $metaEditorial = [];
    public bool $esPublicacionV34 = false;
    public string $nombreCertamenVigente = '';
    public int $minutosLectura = 1;
    public array $comentarios = [];
    public array $relacionadas = [];
    public int $totalReacciones = 0;
    public bool $usuarioHaReaccionado = false;
    public string $nuevoComentario = '';
    public string $mensajeEstado = '';
    public string $tipoMensaje = 'info';

    public function mount(string $codigo): void
    {
        $this->codigo = trim($codigo);
        $this->cargarDatos();
    }

    public function cargarDatos(): void
    {
        $this->noticia = DB::table('vw_noticias_comunicados_vigentes')
            ->where('codigo_noticia', $this->codigo)
            ->first();

        // SPEC-025: Si no existe en catálogo legado, resolver desde `vw_pub_publicaciones_gestion` (por ID o meta.slug)
        if (! $this->noticia) {
            $slugSeguro = str_replace(['%', '_', '"', '\\'], '', $this->codigo);
            $haySesion = (bool) (auth('web')->check() || auth('api')->check());
            $pubQuery = DB::table('vw_pub_publicaciones_gestion')
                ->where('estado_cod', 'PUBLICADA')
                ->where(function ($q) use ($slugSeguro) {
                    $q->where('id', $this->codigo)
                      ->orWhere('content_schema_json', 'like', '%"slug":"' . $slugSeguro . '"%');
                });
            if (! $haySesion) {
                $pubQuery->where('audiencia_cod', 'TODOS_PUBLICO');
            }
            $pub = $pubQuery->first();

            if ($pub) {
                $schema = is_string($pub->content_schema_json ?? null)
                    ? json_decode((string) $pub->content_schema_json, true)
                    : (is_array($pub->content_schema_json ?? null) ? $pub->content_schema_json : []);
                $meta = is_array($schema['meta'] ?? null) ? $schema['meta'] : [];
                $bloques = is_array($schema['bloques'] ?? null) ? $schema['bloques'] : [];
                $perfilBd = DB::table('vw_perfil_institucional_completo')->first();
                $directorBd = DB::table('vw_historial_directores_itnn')->where('vigente', 'S')->orderByDesc('fecha_inicio')->first();

                $this->esPublicacionV34 = true;
                $this->metaEditorial = [
                    'slug'                  => (string) ($meta['slug'] ?? $pub->id),
                    'portada_url'           => (string) ($meta['portada_url'] ?? '/images/logos/logo-reto-iguana.png'),
                    'aplicar_marco_oficial' => array_key_exists('aplicar_marco_oficial', $meta) ? (bool) $meta['aplicar_marco_oficial'] : true,
                    'marco_oficial_url'     => (string) ($meta['marco_oficial_url'] ?? '/images/marcos/marco_oficial_publicacion.svg'),
                ];
                $this->bloquesEditorial = $bloques;

                $this->noticia = (object) [
                    'codigo_noticia'      => (string) $pub->id,
                    'titulo'              => (string) ($pub->titulo ?? 'Comunicado Oficial'),
                    'resumen'             => (string) ($pub->resumen_corto ?? $pub->subtitulo ?? ''),
                    'contenido'           => '',
                    'imagen_portada'      => ltrim($this->metaEditorial['portada_url'], '/'),
                    'nombre_departamento' => (string) ($pub->departamento_emisor_nombre ?? $perfilBd?->nombre_oficial ?? $pub->departamento_emisor_cod ?? ''),
                    'nombre_autor'        => trim((string) ($directorBd?->nombre_director ?? $perfilBd?->director_nombre ?? $perfilBd?->nombre_oficial ?? '')),
                    'fecha_publicacion'   => (string) ($pub->publicado_at ?? $pub->updated_at ?? now()->toDateTimeString()),
                    'total_reacciones'    => 0,
                ];
            }
        }

        if (!$this->noticia) {
            abort(404, 'El comunicado o publicación solicitada no existe o no se encuentra disponible.');
        }

        $convActiva = DB::table('vw_convocatorias_catalogo')->where('activo', 1)->orderByDesc('anio')->first();
        $this->nombreCertamenVigente = trim((string) ($convActiva?->nombre ?? 'Reto Iguana'));

        // Calcular tiempo de lectura real a 200 palabras/min
        $textoPlano = trim((string) ($this->noticia->contenido ?? '') . ' ' . (string) ($this->noticia->resumen ?? ''));
        foreach ($this->bloquesEditorial as $b) {
            $textoPlano .= ' ' . strip_tags((string) ($b['html'] ?? $b['texto'] ?? ''));
            if (is_array($b['items'] ?? null)) {
                $textoPlano .= ' ' . implode(' ', $b['items']);
            }
        }
        $palabras = str_word_count(trim($textoPlano));
        $this->minutosLectura = max(1, (int) ceil($palabras / 200));

        $this->totalReacciones = (int) ($this->noticia->total_reacciones ?? 0);

        // Verificar si el usuario autenticado ya reaccionó
        $curp = auth('web')->user()?->curp ?? auth('api')->user()?->curp;
        if ($curp) {
            $this->usuarioHaReaccionado = DB::table('vw_noticias_reacciones')
                ->where('codigo_noticia', $this->codigo)
                ->where('curp_usuario', $curp)
                ->exists();
        }

        // Cargar comentarios vigentes
        $this->comentarios = DB::table('vw_noticias_comentarios_vigentes')
            ->where('codigo_noticia', $this->codigo)
            ->get()
            ->toArray();

        // Cargar comunicados relacionados
        $this->relacionadas = DB::table('vw_noticias_comunicados_vigentes')
            ->where('codigo_noticia', '!=', $this->codigo)
            ->limit(3)
            ->get()
            ->toArray();
    }

    public function conmutarReaccion(): void
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (!$user) {
            $this->mensajeEstado = 'Debes iniciar sesión con tu cuenta institucional para reaccionar a esta publicación.';
            $this->tipoMensaje = 'warning';
            return;
        }

        try {
            $filas = DB::select('CALL sp_conmutar_reaccion_noticia(?, ?)', [
                $this->codigo,
                $user->curp
            ]);
            $res = $filas[0] ?? null;

            $this->usuarioHaReaccionado = ((int) ($res?->estado_reaccion ?? 0) === 1);
            $this->totalReacciones = (int) ($res?->total_reacciones ?? 0);
            $this->mensajeEstado = $this->usuarioHaReaccionado 
                ? '¡Gracias por tu reacción a este comunicado!' 
                : 'Reacción retirada.';
            $this->tipoMensaje = 'info';
        } catch (\Throwable $e) {
            $this->mensajeEstado = 'No fue posible registrar tu reacción: ' . $e->getMessage();
            $this->tipoMensaje = 'error';
        }
    }

    public function publicarComentario(): void
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (!$user) {
            $this->mensajeEstado = 'Debes iniciar sesión con tu cuenta oficial para comentar.';
            $this->tipoMensaje = 'warning';
            return;
        }

        $texto = trim($this->nuevoComentario);
        if (strlen($texto) < 5) {
            $this->mensajeEstado = 'El comentario debe contener al menos 5 caracteres.';
            $this->tipoMensaje = 'warning';
            return;
        }

        if (strlen($texto) > 1000) {
            $this->mensajeEstado = 'El comentario no debe exceder los 1,000 caracteres.';
            $this->tipoMensaje = 'warning';
            return;
        }

        $codigoComentario = 'COM-' . strtoupper(Str::random(12));

        try {
            DB::statement('CALL sp_insertar_comentario_estudiante(?, ?, ?, ?)', [
                $codigoComentario,
                $this->codigo,
                $user->curp,
                $texto,
            ]);

            $this->nuevoComentario = '';
            $this->mensajeEstado = 'Tu comentario ha sido publicado en el foro oficial de la comunidad.';
            $this->tipoMensaje = 'success';
            $this->cargarDatos();
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (str_contains($msg, 'Participación restringida')) {
                $this->mensajeEstado = 'Acceso restringido: Solo los estudiantes formalmente confirmados pueden comentar en los comunicados.';
                $this->tipoMensaje = 'error';
            } else {
                $this->mensajeEstado = 'Error al publicar el comentario: ' . $msg;
                $this->tipoMensaje = 'error';
            }
        }
    }

    public function render()
    {
        return view('livewire.paginas.noticia-editorial', [
            'noticia' => $this->noticia,
            'comentarios' => $this->comentarios,
            'relacionadas' => $this->relacionadas,
            'totalReacciones' => $this->totalReacciones,
            'usuarioHaReaccionado' => $this->usuarioHaReaccionado,
        ]);
    }
}
