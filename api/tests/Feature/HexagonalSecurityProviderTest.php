<?php

namespace Tests\Feature;

use App\Application\Ports\Outbound\SecurityRepositoryPort;
use App\Domain\Entities\Security\AuthenticatedPrincipal;
use App\Domain\ValueObjects\UserIdentityKey;
use App\Infrastructure\Adapters\Outbound\Security\LaravelSessionUserAdapter;
use App\Infrastructure\Adapters\Outbound\Security\StoredProcedureUserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class HexagonalSecurityProviderTest extends TestCase
{
    public function test_security_repository_finds_admin_principal_via_sp(): void
    {
        /** @var SecurityRepositoryPort $repo */
        $repo = app(SecurityRepositoryPort::class);

        $principal = $repo->findByIdentifier('admin_service@nortenayarit.tecnm.mx');

        $this->assertNotNull($principal);
        $this->assertSame('ADMI010101HNNSXX01', $principal->curp);
        $this->assertSame('ADM', $principal->primaryRole);
        $this->assertTrue($principal->isSuperAdmin());
    }

    public function test_stored_procedure_user_provider_authenticates_session_user(): void
    {
        /** @var StoredProcedureUserProvider $provider */
        $provider = app('auth')->createUserProvider('sp_hexagonal');

        $user = $provider->retrieveById('ADMI010101HNNSXX01');

        $this->assertInstanceOf(LaravelSessionUserAdapter::class, $user);
        $this->assertSame('ADMI010101HNNSXX01', $user->getAuthIdentifier());
        $this->assertSame('admin_service@nortenayarit.tecnm.mx', $user->email);

        Auth::login($user);

        $this->assertTrue(Auth::check());
        $this->assertSame('ADMI010101HNNSXX01', Auth::user()->getAuthIdentifier());
        $this->assertTrue(Gate::allows('gestionar_planteles'));
    }

    public function test_google_sso_sp_authenticates_and_hydrates_principal(): void
    {
        /** @var SecurityRepositoryPort $repo */
        $repo = app(SecurityRepositoryPort::class);

        $principal = $repo->verifyAndFetchPrincipalByGoogleSso(
            'admin_service@nortenayarit.tecnm.mx',
            'sub_google_test_999'
        );

        $this->assertNotNull($principal);
        $this->assertSame('ADMI010101HNNSXX01', $principal->curp);
        $this->assertTrue($principal->isActive);
    }
}
