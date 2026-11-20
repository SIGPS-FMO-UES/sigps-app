<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InternalRouteRoleSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_private_web_and_api_routes_reject_missing_or_wrong_role_without_data_leaks(): void
    {
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-77']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 97701,
            'creado_por' => $jefe->id_usuario,
            'fecha_inicio' => '2026-11-20',
            'fecha_final' => '2026-12-20',
            'titulo' => 'Expediente reservado QA-77',
            'tutor' => 'Tutor sintético QA-77',
            'subcoordinador' => 'Subcoordinador sintético QA-77',
            'ubicacion' => 'Ubicación sintética QA-77',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'estado_expediente' => 'en_tramite',
        ]);

        $this->get(route('ups.proyectos.index'))->assertRedirect(route('login'));
        $this->getJson('/api/v1/ups/proyectos')->assertUnauthorized();

        $webDenied = $this->actingAs($auxiliar)->get(route('admin.usuarios.index'));
        $webDenied->assertForbidden()
            ->assertDontSee('Expediente reservado QA-77')
            ->assertDontSee('trace');

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.prorroga.store', $proyecto->id_proyecto), [
                'fecha_nueva' => '2027-01-15',
                'autorizacion' => 'RES-QA77-2026-001',
            ])
            ->assertForbidden();

        Sanctum::actingAs($auxiliar);
        $apiDenied = $this->postJson('/api/v1/ups/certificaciones', [
            'proyecto_id' => $proyecto->id_proyecto,
            'estudiante_id' => 97701,
            'folio' => 'QA-77-DENEGADO',
        ]);
        $apiDenied->assertForbidden()
            ->assertDontSee('Expediente reservado QA-77')
            ->assertDontSee('trace');

        $this->assertSame('2026-12-20', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseCount('certificaciones', 0);
    }
}
