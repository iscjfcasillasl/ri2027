<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PlantelMedioSuperior;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CatalogoPostalService
{
    /**
     * Resuelve en tiempo real los datos geográficos y la lista de asentamientos
     * a partir de un código postal de 5 dígitos.
     */
    public function autocompletarPorCodigoPostal(string $codigoPostal): array
    {
        $cpLimpio = trim($codigoPostal);

        if (strlen($cpLimpio) !== 5 || !ctype_digit($cpLimpio)) {
            return [
                'encontrado' => false,
                'mensaje' => 'El código postal debe contener exactamente 5 dígitos numéricos.',
                'asentamientos' => [],
            ];
        }

        $registros = DB::table('vista_consulta_codigo_postal')
            ->where('codigo_postal', $cpLimpio)
            ->select([
                'codigo_postal',
                'estado',
                'clave_estado',
                'municipio',
                'clave_municipio',
                'ciudad',
                'id_asentamiento',
                'asentamiento',
                'tipo_asentamiento',
                'zona',
            ])
            ->orderBy('asentamiento')
            ->get();

        if ($registros->isEmpty()) {
            return [
                'encontrado' => false,
                'mensaje' => "No se encontraron asentamientos para el código postal {$cpLimpio}.",
                'asentamientos' => [],
            ];
        }

        $primero = $registros->first();

        $asentamientos = $registros->map(function ($r) {
            $nom = mb_strtoupper((string) $r->asentamiento, 'UTF-8');
            $tipo = mb_strtoupper((string) $r->tipo_asentamiento, 'UTF-8');
            return [
                'id_asentamiento' => $r->id_asentamiento,
                'nombre' => $nom,
                'asentamiento' => $nom,
                'tipo' => $tipo,
                'tipo_asentamiento' => $tipo,
                'descripcion' => "{$nom} ({$tipo})",
                'zona' => mb_strtoupper((string) $r->zona, 'UTF-8'),
            ];
        })->values()->all();

        return [
            'encontrado' => true,
            'codigo_postal' => $cpLimpio,
            'estado' => mb_strtoupper((string) $primero->estado, 'UTF-8'),
            'clave_estado' => $primero->clave_estado,
            'municipio' => mb_strtoupper((string) $primero->municipio, 'UTF-8'),
            'clave_municipio' => $primero->clave_municipio,
            'ciudad' => mb_strtoupper((string) ($primero->ciudad ?: $primero->municipio), 'UTF-8'),
            'total_asentamientos' => count($asentamientos),
            'asentamientos' => $asentamientos,
            // Si solo hay un asentamiento, se preselecciona automáticamente
            'id_asentamiento_sugerido' => count($asentamientos) === 1 ? $asentamientos[0]['id_asentamiento'] : null,
        ];
    }

    /**
     * Resuelve los datos geográficos a partir de la clave alfanumérica única de asentamiento [00001 - ZZZZZ].
     */
    public function obtenerDetalleAsentamiento(string $idAsentamiento): ?array
    {
        $idLimpio = trim($idAsentamiento);

        $registro = DB::table('vista_consulta_codigo_postal')
            ->where('id_asentamiento', $idLimpio)
            ->first();

        if (!$registro) {
            return null;
        }

        return [
            'id_asentamiento' => $registro->id_asentamiento,
            'codigo_postal' => $registro->codigo_postal,
            'asentamiento' => mb_strtoupper((string) $registro->asentamiento, 'UTF-8'),
            'tipo_asentamiento' => mb_strtoupper((string) $registro->tipo_asentamiento, 'UTF-8'),
            'municipio' => mb_strtoupper((string) $registro->municipio, 'UTF-8'),
            'clave_municipio' => $registro->clave_municipio,
            'estado' => mb_strtoupper((string) $registro->estado, 'UTF-8'),
            'clave_estado' => $registro->clave_estado,
            'ciudad' => mb_strtoupper((string) ($registro->ciudad ?: $registro->municipio), 'UTF-8'),
            'zona' => mb_strtoupper((string) ($registro->zona ?? ''), 'UTF-8'),
        ];
    }

    /**
     * Filtra los planteles de educación media superior disponibles según la entidad o municipio del aspirante.
     * Consume la vista consolidada vw_planteles_medio_superior_detalle en 5NF.
     */
    public function buscarPlantelesPorUbicacion(?string $entidad = null, ?string $municipio = null, ?string $termino = null): Collection
    {
        $query = DB::table('vw_planteles_medio_superior_detalle')
            ->where('activo', 1)
            ->whereNull('deleted_at')
            ->select([
                'clave_plantel',
                'cve_subsistema',
                'codigo_subsistema',
                'nombre_plantel',
                'nombre',
                'municipio',
                'localidad',
                'estado',
                'entidad',
                'codigo_postal',
                'id_asentamiento',
                'nombre_asentamiento',
                'nombre_subsistema',
                'siglas_subsistema',
            ]);

        if ($entidad) {
            $query->where(function ($q) use ($entidad) {
                $q->where('estado', 'LIKE', "%{$entidad}%")
                  ->orWhere('entidad', 'LIKE', "%{$entidad}%");
            });
        }

        if ($municipio) {
            $query->where(function ($q) use ($municipio) {
                $q->where('municipio', 'LIKE', "%{$municipio}%");
            });
        }

        if ($termino) {
            $query->where(function ($q) use ($termino) {
                $q->where('nombre', 'LIKE', "%{$termino}%")
                  ->orWhere('nombre_plantel', 'LIKE', "%{$termino}%")
                  ->orWhere('clave_plantel', 'LIKE', "%{$termino}%")
                  ->orWhere('codigo_subsistema', 'LIKE', "%{$termino}%")
                  ->orWhere('siglas_subsistema', 'LIKE', "%{$termino}%");
            });
        }

        return $query->orderBy('nombre')->limit(100)->get();
    }

    /**
     * Busca asentamientos de forma unificada aceptando simultáneamente CP, localidad, colonia,
     * municipio y estado sin requerir cambio de modo ni recargas.
     *
     * @return array<int, array<string, mixed>>
     */
    public function buscarUbicacionesUnificadas(
        ?string $termino = null,
        ?string $estado = null,
        ?string $municipio = null,
        int $limite = 40
    ): array {
        $termLimpio = trim((string) $termino);
        $edoLimpio = trim((string) $estado);
        $munLimpio = trim((string) $municipio);
        $limiteSeguro = min(60, max(1, $limite));

        if ($termLimpio === '' && $edoLimpio === '' && $munLimpio === '') {
            return [];
        }

        if ($termLimpio !== '' && mb_strlen($termLimpio, 'UTF-8') < 2 && $edoLimpio === '' && $munLimpio === '') {
            return [];
        }

        $cacheKey = 'postal_unificado_' . md5(
            mb_strtoupper($termLimpio, 'UTF-8') . '|'
            . mb_strtoupper($edoLimpio, 'UTF-8') . '|'
            . mb_strtoupper($munLimpio, 'UTF-8') . '|'
            . $limiteSeguro
        );

        return app(CacheInstitucionalService::class)->remember(
            $cacheKey,
            600,
            static function () use ($termLimpio, $edoLimpio, $munLimpio, $limiteSeguro): array {
                $escaparLike = static fn (string $v): string => str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $v);
                $query = DB::table('vista_consulta_codigo_postal');

                if ($edoLimpio !== '') {
                    $query->where('estado', $edoLimpio);
                }
                if ($munLimpio !== '') {
                    $query->where('municipio', $munLimpio);
                }

                if ($termLimpio !== '') {
                    if (preg_match('/^\d{5}$/', $termLimpio) === 1) {
                        $query->where('codigo_postal', $termLimpio);
                    } elseif (preg_match('/^\d{2,4}$/', $termLimpio) === 1) {
                        $query->where('codigo_postal', 'LIKE', $escaparLike($termLimpio) . '%');
                    } elseif (str_contains($termLimpio, ',')) {
                        // Búsqueda estructurada en un solo input separada por comas (PLA-149):
                        // "Localidad, Municipio" o "Localidad, Municipio, Estado" (admitiendo también C.P.)
                        $segmentos = array_values(array_filter(
                            array_map('trim', explode(',', $termLimpio)),
                            static fn (string $s): bool => $s !== ''
                        ));

                        $aplicarTokensEnColumnas = static function ($q, string $texto, array $columnas) use ($escaparLike): void {
                            $palabras = array_values(array_filter(
                                preg_split('/\s+/', trim($texto)) ?: [],
                                static fn (string $w): bool => mb_strlen($w, 'UTF-8') >= 2
                            ));
                            if (empty($palabras)) {
                                $palabras = [trim($texto)];
                            }
                            foreach ($palabras as $pal) {
                                if (preg_match('/^\d{5}$/', $pal) === 1) {
                                    $q->where('codigo_postal', $pal);
                                    continue;
                                }
                                if (preg_match('/^\d{2,4}$/', $pal) === 1) {
                                    $q->where('codigo_postal', 'LIKE', $escaparLike($pal) . '%');
                                    continue;
                                }
                                $like = '%' . $escaparLike($pal) . '%';
                                $q->where(static function ($sub) use ($columnas, $like): void {
                                    foreach ($columnas as $idx => $col) {
                                        if ($idx === 0) {
                                            $sub->where($col, 'LIKE', $like);
                                        } else {
                                            $sub->orWhere($col, 'LIKE', $like);
                                        }
                                    }
                                });
                            }
                        };

                        if (count($segmentos) === 1) {
                            $aplicarTokensEnColumnas($query, $segmentos[0], ['asentamiento', 'ciudad', 'municipio', 'estado']);
                        } elseif (count($segmentos) === 2) {
                            $aplicarTokensEnColumnas($query, $segmentos[0], ['asentamiento', 'ciudad']);
                            $aplicarTokensEnColumnas($query, $segmentos[1], ['municipio', 'ciudad', 'estado']);
                        } else {
                            $aplicarTokensEnColumnas($query, $segmentos[0], ['asentamiento', 'ciudad']);
                            $aplicarTokensEnColumnas($query, $segmentos[1], ['municipio', 'ciudad']);
                            $aplicarTokensEnColumnas($query, implode(' ', array_slice($segmentos, 2)), ['estado']);
                        }
                    } else {
                        $tokens = array_values(array_filter(
                            preg_split('/[\s;]+/', $termLimpio) ?: [],
                            static fn (string $t): bool => mb_strlen($t, 'UTF-8') >= 2
                        ));
                        if (empty($tokens)) {
                            $tokens = [$termLimpio];
                        }

                        foreach ($tokens as $tok) {
                            if (preg_match('/^\d{5}$/', $tok) === 1) {
                                $query->where('codigo_postal', $tok);
                                continue;
                            }
                            if (preg_match('/^\d{2,4}$/', $tok) === 1) {
                                $query->where('codigo_postal', 'LIKE', $escaparLike($tok) . '%');
                                continue;
                            }
                            $like = '%' . $escaparLike($tok) . '%';
                            $query->where(function ($sub) use ($like): void {
                                $sub->where('asentamiento', 'LIKE', $like)
                                    ->orWhere('municipio', 'LIKE', $like)
                                    ->orWhere('ciudad', 'LIKE', $like)
                                    ->orWhere('estado', 'LIKE', $like);
                            });
                        }
                    }
                }

                $resultados = $query->select([
                    'id_asentamiento',
                    'codigo_postal',
                    'asentamiento',
                    'tipo_asentamiento',
                    'municipio',
                    'estado',
                    'ciudad',
                ])
                    ->orderBy('estado', 'ASC')
                    ->orderBy('municipio', 'ASC')
                    ->orderBy('asentamiento', 'ASC')
                    ->limit($limiteSeguro)
                    ->get();

                return $resultados->map(static function ($r): array {
                    $asenta = mb_strtoupper(trim((string) $r->asentamiento), 'UTF-8');
                    $tipo = mb_strtoupper(trim((string) $r->tipo_asentamiento), 'UTF-8');
                    $mun = mb_strtoupper(trim((string) $r->municipio), 'UTF-8');
                    $edo = mb_strtoupper(trim((string) $r->estado), 'UTF-8');
                    $cd = mb_strtoupper(trim((string) ($r->ciudad ?: $r->municipio)), 'UTF-8');
                    $cp = trim((string) $r->codigo_postal);

                    return [
                        'id_asentamiento'      => $r->id_asentamiento,
                        'codigo_postal'        => $cp,
                        'asentamiento'         => $asenta,
                        'tipo_asentamiento'    => $tipo,
                        'localidad'            => $cd,
                        'ciudad'               => $cd,
                        'municipio'            => $mun,
                        'estado'               => $edo,
                        'descripcion_completa' => "CP {$cp} • {$asenta} ({$tipo}), {$mun}, {$edo}",
                    ];
                })->values()->all();
            },
            [CacheInstitucionalService::NS_POSTAL]
        );
    }

    /**
     * Búsqueda predictiva y reactiva multi-término en una sola línea
     * por código postal, colonia/asentamiento, municipio y/o estado.
     */
    public function buscarAsentamientosPorTermino(string $termino, int $limite = 25): array
    {
        return $this->buscarUbicacionesUnificadas($termino, null, null, $limite);
    }

    /**
     * Obtiene el listado de todos los Estados de México en el catálogo postal nacional (cacheado 24h).
     */
    public function obtenerEstadosPostales(): array
    {
        return app(CacheInstitucionalService::class)->remember(
            'cat_postal_estados_mx_v2',
            86400,
            static fn (): array => DB::table('vista_consulta_codigo_postal')
                ->whereNotNull('estado')
                ->where('estado', '!=', '')
                ->distinct()
                ->orderBy('estado', 'ASC')
                ->pluck('estado')
                ->map(static fn ($e): string => mb_strtoupper((string) $e, 'UTF-8'))
                ->toArray(),
            [CacheInstitucionalService::NS_POSTAL]
        );
    }

    /**
     * Obtiene los Municipios pertenecientes a un Estado en el catálogo postal (cacheado 24h).
     */
    public function obtenerMunicipiosPostalesPorEstado(string $estado): array
    {
        $estadoTrim = trim($estado);
        if ($estadoTrim === '') {
            return [];
        }

        $cacheKey = 'cat_postal_municipios_' . md5(mb_strtoupper($estadoTrim, 'UTF-8'));

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function () use ($estadoTrim): array {
            return DB::table('vista_consulta_codigo_postal')
                ->where('estado', $estadoTrim)
                ->whereNotNull('municipio')
                ->where('municipio', '!=', '')
                ->distinct()
                ->orderBy('municipio', 'ASC')
                ->pluck('municipio')
                ->map(fn ($m) => mb_strtoupper((string) $m, 'UTF-8'))
                ->toArray();
        });
    }

    /**
     * Busca y retorna los asentamientos de un Municipio y Estado específicos,
     * retornando id_asentamiento y codigo_postal en orden alfabético y mayúsculas.
     */
    public function buscarAsentamientosPorEstadoMunicipio(string $estado, string $municipio, ?string $termino = null, int $limite = 100): array
    {
        $query = DB::table('vista_consulta_codigo_postal')
            ->where('estado', trim($estado))
            ->where('municipio', trim($municipio));

        if (!empty($termino)) {
            $t = trim($termino);
            $query->where(function ($q) use ($t) {
                $q->where('asentamiento', 'LIKE', "%{$t}%")
                  ->orWhere('codigo_postal', 'LIKE', "%{$t}%");
            });
        }

        $registros = $query->select([
            'id_asentamiento',
            'codigo_postal',
            'asentamiento',
            'tipo_asentamiento',
            'municipio',
            'estado',
            'ciudad',
        ])
        ->orderBy('asentamiento', 'ASC')
        ->limit($limite)
        ->get();

        return $registros->map(function ($r) {
            $asenta = mb_strtoupper((string) $r->asentamiento, 'UTF-8');
            $tipo = mb_strtoupper((string) $r->tipo_asentamiento, 'UTF-8');
            $mun = mb_strtoupper((string) $r->municipio, 'UTF-8');
            $edo = mb_strtoupper((string) $r->estado, 'UTF-8');
            $cd = mb_strtoupper((string) ($r->ciudad ?: $r->municipio), 'UTF-8');

            return [
                'id_asentamiento' => $r->id_asentamiento,
                'codigo_postal' => $r->codigo_postal,
                'asentamiento' => $asenta,
                'tipo_asentamiento' => $tipo,
                'municipio' => $mun,
                'estado' => $edo,
                'ciudad' => $cd,
                'descripcion_completa' => "CP {$r->codigo_postal} • {$asenta} ({$tipo}), {$mun}, {$edo}",
            ];
        })->toArray();
    }

    /**
     * Obtiene el listado de Estados / Entidades federativas con planteles registrados.
     */
    public function obtenerEstadosPlanteles(): array
    {
        return DB::table('vw_planteles_medio_superior_detalle')
            ->where('activo', 1)
            ->whereNull('deleted_at')
            ->distinct()
            ->orderBy('estado')
            ->pluck('estado')
            ->map(fn ($e) => mb_strtoupper((string) $e, 'UTF-8'))
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Obtiene el listado de Municipios para un Estado seleccionado
     * que cuenten con planteles confirmados y validados en el evento.
     */
    public function obtenerMunicipiosPlanteles(string $entidad): array
    {
        return DB::table('vw_planteles_participantes_postal')
            ->where(function ($q) use ($entidad) {
                $q->where('estado', $entidad)
                  ->orWhereRaw('UPPER(estado) = ?', [strtoupper($entidad)]);
            })
            ->distinct()
            ->orderBy('municipio')
            ->pluck('municipio')
            ->map(fn ($m) => mb_strtoupper((string) $m, 'UTF-8'))
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Obtiene los planteles confirmados y validados para un Estado y Municipio específico.
     */
    public function obtenerPlantelesPorMunicipio(string $entidad, string $municipio): array
    {
        return DB::table('vw_planteles_participantes_postal')
            ->where(function ($q) use ($entidad) {
                $q->where('estado', $entidad)
                  ->orWhereRaw('UPPER(estado) = ?', [strtoupper($entidad)]);
            })
            ->where('municipio', $municipio)
            ->select([
                'clave_plantel',
                'codigo_subsistema',
                'nombre_plantel',
                'nombre',
                'municipio',
                'localidad',
                'estado',
                'siglas_subsistema',
                'nombre_subsistema',
            ])
            ->orderBy('nombre')
            ->get()
            ->map(function ($p) {
                $sigla = $p->siglas_subsistema ?: $p->codigo_subsistema ?: 'EMS';
                return [
                    'clave_plantel' => $p->clave_plantel,
                    'codigo_subsistema' => $p->codigo_subsistema,
                    'cve_subsistema' => $p->codigo_subsistema,
                    'nombre' => $p->nombre,
                    'municipio' => $p->municipio,
                    'descripcion' => "{$p->nombre} [{$sigla}] - {$p->municipio} ({$p->clave_plantel})",
                ];
            })
            ->toArray();
    }

    /**
     * Busca planteles participantes en la olimpiada Reto Iguana por término predictivo
     * (CCT, nombre, municipio, estado o subsistema) garantizando que participa_evento = 1.
     */
    public function buscarPlantelesParticipantesPorTermino(string $termino, int $limite = 15): array
    {
        $termLimpio = trim($termino);
        if (strlen($termLimpio) < 2) {
            return [];
        }

        return DB::table('vw_planteles_participantes_postal')
            ->where(function ($q) use ($termLimpio) {
                $q->where('clave_plantel', 'LIKE', "%{$termLimpio}%")
                  ->orWhere('nombre', 'LIKE', "%{$termLimpio}%")
                  ->orWhere('municipio', 'LIKE', "%{$termLimpio}%")
                  ->orWhere('estado', 'LIKE', "%{$termLimpio}%")
                  ->orWhere('codigo_subsistema', 'LIKE', "%{$termLimpio}%")
                  ->orWhere('nombre_subsistema', 'LIKE', "%{$termLimpio}%")
                  ->orWhere('siglas_subsistema', 'LIKE', "%{$termLimpio}%");
            })
            ->select([
                'clave_plantel',
                'nombre_plantel',
                'municipio',
                'estado',
                'localidad',
                'codigo_postal',
                'id_asentamiento',
                'codigo_subsistema',
                'tipo_sostenimiento',
                'siglas_subsistema',
                'nombre_subsistema',
                'logo_subsistema',
            ])
            ->orderBy('nombre')
            ->limit($limite)
            ->get()
            ->map(function ($row) {
                return (array) $row;
            })
            ->toArray();
    }

    /**
     * Obtiene el detalle completo de un plantel participante por su clave CCT.
     */
    public function obtenerDetallePlantelParticipante(string $clavePlantel): ?array
    {
        $plantel = DB::table('vw_planteles_participantes_postal')
            ->where('clave_plantel', trim($clavePlantel))
            ->select([
                'clave_plantel',
                'nombre_plantel',
                'municipio',
                'estado',
                'localidad',
                'codigo_postal',
                'id_asentamiento',
                'nombre_asentamiento',
                'codigo_subsistema',
                'tipo_sostenimiento',
                'participa_evento',
                'siglas_subsistema',
                'nombre_subsistema',
                'logo_subsistema',
            ])
            ->first();

        return $plantel ? (array) $plantel : null;
    }
}

