<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentProjectAssociationTest extends TestCase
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

    public function test_student_is_associated_once_and_duplicate_submission_is_rejected(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');

        $area = AreaConocimiento::create([
            'nombre' => 'Área sintética QA-06',
        ]);
        $estudiante = Estudiante::create([
            'due' => 'QA06-001',
            'nombre_completo' => 'Estudiante sintético QA-06',
        ]);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 6006,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-11',
            'titulo' => 'Proyecto sintético QA-06',
            'tutor' => 'Tutor sintético QA-06',
            'subcoordinador' => 'Subcoordinador sintético QA-06',
            'ubicacion' => 'Ubicación sintética QA-06',
            'area_de_conocimiento' => $area->id_area_conocimiento,
        ]);

        $datosProyecto = [
            'numero_proyecto' => 6006,
            'titulo' => 'Proyecto sintético QA-06',
            'fecha_inicio' => '2026-11-11',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'tutor' => 'Tutor sintético QA-06',
            'subcoordinador' => 'Subcoordinador sintético QA-06',
            'ubicacion' => 'Ubicación sintética QA-06',
            'estudiantes' => [$estudiante->id_estudiante],
        ];

        $this->actingAs($auxiliar)
            ->put(route('ups.proyectos.update', $proyecto->id_proyecto), $datosProyecto)
            ->assertRedirect(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertSessionHas('success', 'Se actualizaron los datos del proyecto.');

        $this->assertDatabaseHas('proyectos_estudiantes', [
            'id_proyecto' => $proyecto->id_proyecto,
            'id_estudiante' => $estudiante->id_estudiante,
        ]);
        $this->assertDatabaseCount('proyectos_estudiantes', 1);

        $this->from(route('ups.proyectos.edit', $proyecto->id_proyecto))
            ->put(route('ups.proyectos.update', $proyecto->id_proyecto), [
                ...$datosProyecto,
                'estudiantes' => [$estudiante->id_estudiante, $estudiante->id_estudiante],
            ])
            ->assertRedirect(route('ups.proyectos.edit', $proyecto->id_proyecto))
            ->assertSessionHasErrors('estudiantes.1');

        $this->assertDatabaseCount('proyectos_estudiantes', 1);
    }
}
