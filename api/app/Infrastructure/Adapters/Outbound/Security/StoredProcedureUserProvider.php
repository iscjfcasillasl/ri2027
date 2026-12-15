<?php

namespace App\Infrastructure\Adapters\Outbound\Security;

use App\Application\Ports\Outbound\SecurityRepositoryPort;
use App\Infrastructure\Adapters\Outbound\Persistence\Concerns\HandlesStoredProcedureCalls;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Support\Facades\Hash;

class StoredProcedureUserProvider implements UserProvider
{
    use HandlesStoredProcedureCalls;

    public function __construct(
        protected SecurityRepositoryPort $securityRepository
    ) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        if (empty($identifier)) {
            return null;
        }

        $principal = $this->securityRepository->findByIdentifier((string) $identifier);

        return $principal ? new LaravelSessionUserAdapter($principal) : null;
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        return $this->retrieveById($identifier);
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
        $user->setRememberToken($token);
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $identifier = $credentials['curp'] 
            ?? $credentials['email'] 
            ?? $credentials['correo'] 
            ?? $credentials['correo_acceso'] 
            ?? $credentials['identificador'] 
            ?? null;

        if (empty($identifier)) {
            return null;
        }

        $principal = $this->securityRepository->findByIdentifier((string) $identifier);

        return $principal ? new LaravelSessionUserAdapter($principal) : null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $plainPassword = $credentials['password'] ?? null;
        if (empty($plainPassword)) {
            return false;
        }

        $curp = $user->getAuthIdentifier();
        $rows = $this->executeReadSp('sp_buscar_usuario_por_identificador', [$curp]);

        if (empty($rows)) {
            return false;
        }

        $storedHash = (string) ($rows[0]->contrasena_hash ?? '');

        return Hash::check($plainPassword, $storedHash);
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        // Rehash no aplicable directamente en provider SP
    }
}
