<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectUpdateAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create([
            'name' => 'auxiliar_ups',
            'guard_name' => 'web',
        ]);
    }

    public function test_project_update_saves_allowed_changes_preserves_restricted_phase_and_logs_action(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $creador = User::factory()->create();

        $area = AreaConocimiento::create([
            'nombre' => 'Área sintética QA-07',
        ]);
        $estudiante = Estudiante::create([
            'due' => 'QA07-001',
            'nombre_completo' => 'Estudiante sintético QA-07',
        ]);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 7007,
            'creado_por' => $creador->id_usuario,
            'fecha_inicio' => '2026-11-11',
            'titulo' => 'Proyecto QA-07 antes del cambio',
            'tutor' => 'Tutor sintético QA-07',
            'subcoordinador' => 'Subcoordinador sintético QA-07',
            'ubicacion' => 'Ubicación sintética QA-07',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'inscripcion',
        ]);

        $this->actingAs($auxiliar)
            ->put(route('ups.proyectos.update', $proyecto->id_proyecto), [
                'numero_proyecto' => 7007,
                'titulo' => 'Proyecto QA-07 actualizado',
                'fecha_inicio' => '2026-11-11',
                'area_de_conocimiento' => $area->id_area_conocimiento,
                'tutor' => 'Tutor sintético QA-07',
                'subcoordinador' => 'Subcoordinador sintético QA-07',
                'ubicacion' => 'Ubicación sintética QA-07',
                'estudiantes' => [$estudiante->id_estudiante],
                'fase_actual' => 'memoria_final',
            ])
            ->assertRedirect(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertSessionHas('success', 'Se actualizaron los datos del proyecto.');

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyecto->id_proyecto,
            'titulo' => 'Proyecto QA-07 actualizado',
            'fase_actual' => 'inscripcion',
        ]);
        $this->assertDatabaseHas('logs_acciones', [
            'accion' => 'Actualización de datos autorizados del proyecto #7007 (ID #'.$proyecto->id_proyecto.'): Proyecto QA-07 actualizado',
            'usuario' => $auxiliar->id_usuario,
        ]);
    }
}
