<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectApiErrorContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_private_project_route_returns_401_without_exposing_sensitive_data(): void
    {
        $response = $this->getJson('/api/v1/ups/proyectos/999999');

        $response->assertUnauthorized();
        $this->assertNoSensitiveDetails($response->getContent());
    }

    public function test_user_without_an_ups_role_receives_403_without_project_data(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/ups/proyectos');

        $response->assertForbidden();
        $this->assertNoSensitiveDetails($response->getContent());
        $this->assertDatabaseCount('proyectos', 0);
    }

    public function test_not_found_and_invalid_create_responses_do_not_leak_or_write_partial_records(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        Sanctum::actingAs($auxiliar);
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-72']);
        Proyecto::create([
            'numero_proyecto' => 97201,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-20',
            'titulo' => 'Proyecto ya existente QA-72',
            'tutor' => 'Tutor sintético QA-72',
            'subcoordinador' => 'Subcoordinador sintético QA-72',
            'ubicacion' => 'Ubicación sintética QA-72',
            'area_de_conocimiento' => $area->id_area_conocimiento,
        ]);

        $missing = $this->getJson('/api/v1/ups/proyectos/999999');
        $missing->assertNotFound();
        $this->assertNoSensitiveDetails($missing->getContent());

        $invalid = $this->postJson('/api/v1/ups/proyectos', [
            'numero_proyecto' => 97201,
            'titulo' => 'Proyecto duplicado QA-72',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'tutor' => 'Tutor sintético QA-72',
            'subcoordinador' => 'Subcoordinador sintético QA-72',
            'ubicacion' => 'Ubicación sintética QA-72',
            'fecha_inicio' => '2026-11-20',
            'estudiantes' => [999999],
        ]);

        $invalid
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['numero_proyecto', 'estudiantes.0']);
        $this->assertNoSensitiveDetails($invalid->getContent());
        $this->assertDatabaseCount('proyectos', 1);
        $this->assertDatabaseCount('historial_fases_proyecto', 0);
        $this->assertDatabaseCount('logs_acciones', 0);
    }

    private function assertNoSensitiveDetails(string $contenido): void
    {
        $this->assertStringNotContainsString('password', strtolower($contenido));
        $this->assertStringNotContainsString('token', strtolower($contenido));
        $this->assertStringNotContainsString('trace', strtolower($contenido));
        $this->assertStringNotContainsString('/home/', $contenido);
    }
}
