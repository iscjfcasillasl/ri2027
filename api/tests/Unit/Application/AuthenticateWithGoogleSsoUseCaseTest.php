<?php

namespace Tests\Unit\Application;

use App\Application\Ports\Outbound\SecurityRepositoryPort;
use App\Application\UseCases\Security\AuthenticateWithGoogleSsoUseCase;
use App\Domain\Entities\Security\AuthenticatedPrincipal;
use App\Domain\Exceptions\UnauthorizedDomainActionException;
use App\Domain\ValueObjects\UserIdentityKey;
use PHPUnit\Framework\TestCase;

class AuthenticateWithGoogleSsoUseCaseTest extends TestCase
{
    public function test_rejects_non_institutional_domain(): void
    {
        $repositoryMock = $this->createMock(SecurityRepositoryPort::class);
        $useCase = new AuthenticateWithGoogleSsoUseCase($repositoryMock);

        $this->expectException(UnauthorizedDomainActionException::class);
        $this->expectExceptionMessage('no pertenece al dominio oficial');

        $useCase->execute('usuario@gmail.com', 'google-sub-123', 'gmail.com');
    }

    public function test_authenticates_valid_institutional_google_user(): void
    {
        $principal = new AuthenticatedPrincipal(
            identityKey: new UserIdentityKey('ADMI010101HNNSXX01'),
            curp: 'ADMI010101HNNSXX01',
            email: 'admin_service@nortenayarit.tecnm.mx',
            fullName: 'ADMINISTRADOR GENERAL ITNN',
            primaryRole: 'ADM',
            roles: ['ADM'],
            permissions: ['gestionar_planteles']
        );

        $repositoryMock = $this->createMock(SecurityRepositoryPort::class);
        $repositoryMock->expects($this->once())
            ->method('verifyAndFetchPrincipalByGoogleSso')
            ->with('admin_service@nortenayarit.tecnm.mx', 'google-sub-123')
            ->willReturn($principal);

        $useCase = new AuthenticateWithGoogleSsoUseCase($repositoryMock);

        $result = $useCase->execute(
            'admin_service@nortenayarit.tecnm.mx',
            'google-sub-123',
            'nortenayarit.tecnm.mx'
        );

        $this->assertSame('ADMI010101HNNSXX01', $result->curp);
        $this->assertTrue($result->hasRole('ADM'));
        $this->assertTrue($result->hasPermission('gestionar_planteles'));
    }
}
