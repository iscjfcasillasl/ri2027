<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Suite destructiva SPEC-014 — Blindaje de Seguridad OWASP / RBAC / ABAC:
 * - Cierre de IDOR entre planteles en `descargarKardexEstudiante`.
 * - Bloqueo de PII de directores en `PlantelesEmsController::obtener` para `ALUM`.
 * - Bloqueo de `.svg` en cargas de convocatorias (`FasesYDictamenesController`).
 * - Restricción RBAC en `listarFirmas`, `mostrarEditor` y `listarCombos`.
 * - Defensa en profundidad en `web.php` (`role:` en `/dashboard/rbac/*` y `throttle:30,1` en públicos).
 */
class Spec014BlindajeSeguridadOwaspRbacAbacTest extends TestCase
{
    public function test_kardex_bloquea_idor_de_director_ems_de_otro_plantel_y_roles_no_autorizados(): void
    {
        $alumno = DB::table('vw_alumnos_perfil')->whereNotNull('clave_plantel_actual')->first();
        $this->assertNotNull($alumno);

        // Director EMS de un plantel distinto NO puede descargar el kárdex del alumno
        $dirOtroPlantel = User::factory()->make([
            'curp' => 'DIRO010101HNNXYZ99',
            'codigo_rol' => 'DIR_EMS',
            'clave_plantel_asignada' => '99OTRO9999Z',
        ]);
        $this->actingAs($dirOtroPlantel, 'web')
            ->get('/api/reconocimientos/v34/kardex-estudiante/' . $alumno->curp)
            ->assertStatus(403);

        // Rol no autorizado (ej. INVITADO) -> 403
        $invitado = User::factory()->make([
            'curp' => 'INVI010101HNNXYZ99',
            'codigo_rol' => 'INVITADO',
        ]);
        $this->actingAs($invitado, 'web')
            ->get('/api/reconocimientos/v34/kardex-estudiante/' . $alumno->curp)
            ->assertStatus(403);
    }

    public function test_alumno_no_puede_ver_detalle_privado_plantel_firmas_ni_editor_publicaciones(): void
    {
        $alumno = User::factory()->make([
            'curp' => 'ALUM010101HNNXYZ88',
            'codigo_rol' => 'ALUM',
        ]);

        $this->actingAs($alumno, 'web')
            ->getJson('/dashboard/planteles-ems/18DCT0100F')
            ->assertStatus(403);

        $this->actingAs($alumno, 'web')
            ->getJson('/institucional/firmas')
            ->assertStatus(403);

        $this->actingAs($alumno, 'web')
            ->get('/dashboard/publicaciones')
            ->assertStatus(403);

        $this->actingAs($alumno, 'web')
            ->getJson('/api/v1/publications/combos')
            ->assertStatus(403);

        $this->actingAs($alumno, 'web')
            ->getJson('/dashboard/rbac/permisos')
            ->assertStatus(403);
    }

    public function test_convocatorias_bloquean_svg_y_rutas_publicas_tienen_rate_limit(): void
    {
        $ctrl = File::get(app_path('Http/Controllers/FasesYDictamenesController.php'));
        $this->assertStringNotContainsString('mimes:jpg,jpeg,png,webp,svg', $ctrl);

        $web = File::get(base_path('routes/web.php'));
        $this->assertStringContainsString("->middleware('throttle:30,1')->name('reconocimiento.qr')", $web);
        $this->assertStringContainsString("->middleware('throttle:30,1')->name('reconocimiento.pdf')", $web);
        $this->assertStringContainsString("->middleware('throttle:30,1')->name('public.certificados.consultar')", $web);
        $this->assertStringContainsString("Route::middleware(['auth:web,api', 'role:ADM,SUPER_ADMIN,DIR_ITNN,SUB_ACAD'])->prefix('dashboard/rbac')", $web);
    }
}
