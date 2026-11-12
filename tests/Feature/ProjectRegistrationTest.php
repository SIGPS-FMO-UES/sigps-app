<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectRegistrationTest extends TestCase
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

    public function test_project_registration_validates_required_fields_saves_once_and_rejects_duplicate_number(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');

        $area = AreaConocimiento::create([
            'nombre' => 'Área sintética QA-05',
        ]);
        $estudiante = Estudiante::create([
            'due' => 'QA05-001',
            'nombre_completo' => 'Estudiante sintético QA-05',
        ]);

        $datosProyecto = [
            'numero_proyecto' => 5005,
            'titulo' => 'Proyecto sintético QA-05',
            'fecha_inicio' => '2026-11-11',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'tutor' => 'Tutor sintético QA-05',
            'subcoordinador' => 'Subcoordinador sintético QA-05',
            'ubicacion' => 'Ubicación sintética QA-05',
            'estudiantes' => [$estudiante->id_estudiante],
        ];

        $this->actingAs($auxiliar)
            ->from(route('ups.proyectos.create'))
            ->post(route('ups.proyectos.store'), [
                'numero_proyecto' => $datosProyecto['numero_proyecto'],
                'area_de_conocimiento' => $datosProyecto['area_de_conocimiento'],
                'estudiantes' => $datosProyecto['estudiantes'],
            ])
            ->assertRedirect(route('ups.proyectos.create'))
            ->assertSessionHasErrors(['titulo', 'fecha_inicio', 'tutor', 'subcoordinador', 'ubicacion']);

        $this->assertDatabaseCount('proyectos', 0);

        $respuestaAlta = $this->post(route('ups.proyectos.store'), $datosProyecto);

        $proyecto = Proyecto::query()->where('numero_proyecto', 5005)->firstOrFail();

        $respuestaAlta
            ->assertRedirect(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertSessionHas('success', 'El proyecto y sus participantes quedaron registrados.');

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyecto->id_proyecto,
            'numero_proyecto' => 5005,
            'titulo' => 'Proyecto sintético QA-05',
        ]);
        $this->assertDatabaseHas('proyectos_estudiantes', [
            'id_proyecto' => $proyecto->id_proyecto,
            'id_estudiante' => $estudiante->id_estudiante,
        ]);

        $this->from(route('ups.proyectos.create'))
            ->post(route('ups.proyectos.store'), $datosProyecto)
            ->assertRedirect(route('ups.proyectos.create'))
            ->assertSessionHasErrors('numero_proyecto');

        $this->assertDatabaseCount('proyectos', 1);
    }
}
