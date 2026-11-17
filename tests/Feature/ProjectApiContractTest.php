<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectApiContractTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_project_creation_returns_401_without_a_token(): void
    {
        $this->postJson('/api/v1/ups/proyectos', [])->assertUnauthorized();
        $this->assertDatabaseCount('proyectos', 0);
    }

    public function test_project_creation_returns_403_for_a_user_without_an_ups_role(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ups/proyectos', [])->assertForbidden();
        $this->assertDatabaseCount('proyectos', 0);
    }

    public function test_project_creation_returns_422_for_missing_required_fields(): void
    {
        $auxiliar = $this->createAuxiliar();
        Sanctum::actingAs($auxiliar);

        $this->postJson('/api/v1/ups/proyectos', ['numero_proyecto' => 93403])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'titulo',
                'area_de_conocimiento',
                'tutor',
                'subcoordinador',
                'ubicacion',
                'fecha_inicio',
                'estudiantes',
            ]);

        $this->assertDatabaseCount('proyectos', 0);
    }

    public function test_valid_payload_creates_project_association_and_audit_records(): void
    {
        $auxiliar = $this->createAuxiliar();
        Sanctum::actingAs($auxiliar);
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-34']);
        $estudiante = Estudiante::create([
            'due' => 'QA34-EST',
            'nombre_completo' => 'Estudiante sintético QA-34',
        ]);

        $this->postJson('/api/v1/ups/proyectos', [
            'numero_proyecto' => 93404,
            'titulo' => 'Proyecto sintético QA-34',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'tutor' => 'Tutor sintético QA-34',
            'subcoordinador' => 'Subcoordinador sintético QA-34',
            'ubicacion' => 'Ubicación sintética QA-34',
            'fecha_inicio' => '2026-11-17',
            'estudiantes' => [$estudiante->id_estudiante],
        ])
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.numero_proyecto', 93404)
            ->assertJsonPath('data.estudiantes.0.id_estudiante', $estudiante->id_estudiante);

        $proyecto = Proyecto::query()->where('numero_proyecto', 93404)->firstOrFail();
        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyecto->id_proyecto,
            'creado_por' => $auxiliar->id_usuario,
            'fase_actual' => 'inscripcion',
            'estado_expediente' => 'en_tramite',
        ]);
        $this->assertDatabaseHas('proyectos_estudiantes', [
            'id_proyecto' => $proyecto->id_proyecto,
            'id_estudiante' => $estudiante->id_estudiante,
        ]);
        $this->assertDatabaseHas('historial_fases_proyecto', [
            'proyecto_id' => $proyecto->id_proyecto,
            'evento' => 'apertura_institucional',
            'usuario_id' => $auxiliar->id_usuario,
        ]);
        $this->assertDatabaseHas('logs_acciones', [
            'usuario' => $auxiliar->id_usuario,
            'accion' => "API: Apertura de proyecto #93404 (ID #{$proyecto->id_proyecto}) 'Proyecto sintético QA-34'.",
        ]);
    }

    private function createAuxiliar(): User
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');

        return $auxiliar;
    }
}
