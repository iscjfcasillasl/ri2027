<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * PLA-059 · Fase 4b — Registro de auditoría atómica con cadena SHA-256.
 *
 * La auditoría es obligatoria en los flujos de negocio integrados: si no se
 * obtiene el lock de serialización o falla el SP, se lanza una excepción de
 * dominio en lugar de continuar sin un evento encadenado.
 */
class AuditoriaAtomicaService
{
    public const LOCK_AUDITORIA = 'reto_iguanas_auditoria';

    public const LOCK_TIMEOUT_SEGUNDOS = 5;

    /**
     * Registra un evento atómico y sus campos de detalle dentro de una misma
     * transacción, serializando la cadena con GET_LOCK.
     *
     * @param  array<int, array{nombre_campo: string, valor_anterior?: mixed, valor_nuevo?: mixed}>  $campos
     */
    public function registrarEvento(
        string $entidad,
        string $tipoOperacion,
        string $clavePrimaria,
        ?string $curpActor = null,
        ?string $ip = null,
        ?string $userAgent = null,
        ?string $descripcion = null,
        array $campos = []
    ): string {
        $entidad = trim($entidad);
        $tipoOperacion = strtoupper(trim($tipoOperacion));
        $clavePrimaria = trim($clavePrimaria);
        $curpActor = $curpActor !== null && trim($curpActor) !== '' ? strtoupper(trim($curpActor)) : null;
        $ip = $ip !== null && trim($ip) !== '' ? substr(trim($ip), 0, 45) : null;
        $userAgent = $userAgent !== null && trim($userAgent) !== '' ? substr(trim($userAgent), 0, 255) : null;

        $this->validarEntrada($entidad, $tipoOperacion, $clavePrimaria);

        $idEvento = (string) Str::uuid();

        $lock = DB::selectOne('CALL sp_obtener_lock_auditoria(?, ?)', [
            self::LOCK_AUDITORIA,
            self::LOCK_TIMEOUT_SEGUNDOS,
        ]);

        if ((int) ($lock->bloqueo ?? 0) !== 1) {
            throw new DomainException(
                'No fue posible obtener el lock de la cadena de auditoría; el evento no se registró.'
            );
        }

        try {
            DB::transaction(function () use ($idEvento, $entidad, $tipoOperacion, $clavePrimaria, $curpActor, $ip, $userAgent, $descripcion, $campos): void {
                DB::select('CALL sp_registrar_evento_auditoria(?, ?, ?, ?, ?, ?, ?, ?)', [
                    $idEvento,
                    $entidad,
                    $tipoOperacion,
                    $clavePrimaria,
                    $curpActor,
                    $ip,
                    $userAgent,
                    $descripcion,
                ]);

                foreach ($campos as $campo) {
                    $nombreCampo = trim((string) ($campo['nombre_campo'] ?? ''));

                    if ($nombreCampo === '') {
                        continue;
                    }

                    DB::select('CALL sp_registrar_detalle_auditoria(?, ?, ?, ?)', [
                        $idEvento,
                        substr($nombreCampo, 0, 100),
                        $this->valorTexto($campo['valor_anterior'] ?? null),
                        $this->valorTexto($campo['valor_nuevo'] ?? null),
                    ]);
                }
            });
        } finally {
            $this->liberarLock();
        }

        return $idEvento;
    }

    /**
     * Calcula el diff entre dos estados y registra un único evento atómico.
     *
     * @param  array<string, mixed>  $anteriores
     * @param  array<string, mixed>  $nuevos
     * @return string|null Id del evento o null cuando no hay diferencias.
     */
    public function registrarCambios(
        string $entidad,
        string $tipoOperacion,
        string $clavePrimaria,
        ?string $curpActor,
        ?string $ip,
        ?string $userAgent,
        ?string $descripcion,
        array $anteriores,
        array $nuevos
    ): ?string {
        $campos = [];

        foreach (array_unique(array_merge(array_keys($anteriores), array_keys($nuevos))) as $nombreCampo) {
            $anterior = $anteriores[$nombreCampo] ?? null;
            $nuevo = $nuevos[$nombreCampo] ?? null;

            if ($this->valorTexto($anterior) === $this->valorTexto($nuevo)) {
                continue;
            }

            $campos[] = [
                'nombre_campo' => (string) $nombreCampo,
                'valor_anterior' => $anterior,
                'valor_nuevo' => $nuevo,
            ];
        }

        if ($campos === []) {
            return null;
        }

        return $this->registrarEvento(
            $entidad,
            $tipoOperacion,
            $clavePrimaria,
            $curpActor,
            $ip,
            $userAgent,
            $descripcion,
            $campos
        );
    }

    private function validarEntrada(string $entidad, string $tipoOperacion, string $clavePrimaria): void
    {
        if ($entidad === '') {
            throw new DomainException('La entidad afectada de auditoría es obligatoria.');
        }

        if ($clavePrimaria === '') {
            throw new DomainException('La clave primaria del evento de auditoría es obligatoria.');
        }

        $tipoValido = DB::table('vw_cat_tipos_operacion_auditoria')
            ->where('codigo_tipo_operacion', $tipoOperacion)
            ->where('activo', 1)
            ->exists();

        if (! $tipoValido) {
            throw new DomainException("El tipo de operación de auditoría «{$tipoOperacion}» no existe o está inactivo.");
        }
    }

    private function liberarLock(): void
    {
        try {
            DB::selectOne('CALL sp_liberar_lock_auditoria(?)', [self::LOCK_AUDITORIA]);
        } catch (Throwable) {
            // El lock se libera al cerrar la conexión; nunca debe ocultar el error original.
        }
    }

    private function valorTexto(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (is_bool($valor)) {
            return $valor ? '1' : '0';
        }

        return (string) $valor;
    }
}
