<?php

namespace App\Infrastructure\Adapters\Outbound\Security;

use App\Domain\Entities\Security\AuthenticatedPrincipal;
use Illuminate\Contracts\Auth\Authenticatable;

class LaravelSessionUserAdapter implements Authenticatable
{
    protected ?string $rememberToken = null;

    public function __construct(
        protected AuthenticatedPrincipal $principal
    ) {}

    public function getPrincipal(): AuthenticatedPrincipal
    {
        return $this->principal;
    }

    public function getAuthIdentifierName(): string
    {
        return 'curp';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->principal->curp;
    }

    public function getAuthPasswordName(): string
    {
        return 'contrasena_hash';
    }

    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberToken(): ?string
    {
        return $this->rememberToken;
    }

    public function setRememberToken($value): void
    {
        $this->rememberToken = $value;
    }

    public function getRememberTokenName(): string
    {
        return 'token_sesion_activa';
    }

    public function hasPermission(string $permission): bool
    {
        return $this->principal->hasPermission($permission);
    }

    public function hasRole(string $role): bool
    {
        return $this->principal->hasRole($role);
    }

    public function __get(string $name): mixed
    {
        return match ($name) {
            'curp'           => $this->principal->curp,
            'name', 'nombre' => $this->principal->fullName,
            'email'          => $this->principal->email,
            'correo_acceso'  => $this->principal->email,
            'codigo_rol'     => $this->principal->primaryRole,
            'rol'            => $this->principal->primaryRole,
            'clave_plantel'  => $this->principal->clavePlantel,
            'avatar_url'     => $this->principal->avatarUrl,
            'activo'         => $this->principal->isActive,
            default          => null,
        };
    }

    public function __isset(string $name): bool
    {
        return in_array($name, [
            'curp', 'name', 'nombre', 'email', 'correo_acceso', 
            'codigo_rol', 'rol', 'clave_plantel', 'avatar_url', 'activo'
        ], true);
    }
}
