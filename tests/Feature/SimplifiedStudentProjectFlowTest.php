<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SimplifiedStudentProjectFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_student_registration_search_project_creation_and_linked_details(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $this->actingAs($auxiliar);
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-28']);

        $this->get(route('ups.estudiantes.index'))
            ->assertOk()
            ->assertSeeText('Añadir estudiante')
            ->assertSee('Buscar por nombre o carnet', false)
            ->assertSeeText('Más filtros y orden');

        $this->get(route('ups.estudiantes.create'))
            ->assertOk()
            ->assertSeeText('Datos del estudiante')
            ->assertSeeText('Guardar estudiante');

        $this->post(route('ups.estudiantes.store'), [
            'due' => 'QA28-001',
            'nombre_completo' => 'Estudiante sintético QA-28',
        ])
            ->assertRedirect(route('ups.estudiantes.show', Estudiante::query()->where('due', 'QA28-001')->value('id_estudiante')))
            ->assertSessionHas('success', 'El estudiante fue registrado.');

        $estudiante = Estudiante::query()->where('due', 'QA28-001')->firstOrFail();

        $this->get(route('ups.proyectos.create'))
            ->assertOk()
            ->assertSeeText('Información del Proyecto')
            ->assertSeeText('Estudiantes Participantes')
            ->assertSeeText('Revisión y Confirmación');

        $this->post(route('ups.proyectos.store'), [
            'numero_proyecto' => 92801,
            'titulo' => 'Proyecto sintético QA-28',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'tutor' => 'Tutor sintético QA-28',
            'subcoordinador' => 'Subcoordinador sintético QA-28',
            'ubicacion' => 'Ubicación sintética QA-28',
            'fecha_inicio' => '2026-11-29',
            'estudiantes' => [$estudiante->id_estudiante],
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'El proyecto y sus participantes quedaron registrados.');

        $proyecto = Proyecto::query()->where('numero_proyecto', 92801)->firstOrFail();

        $this->assertDatabaseHas('proyectos_estudiantes', [
            'id_proyecto' => $proyecto->id_proyecto,
            'id_estudiante' => $estudiante->id_estudiante,
        ]);

        $this->get(route('ups.estudiantes.index', ['search' => 'QA28-001']))
            ->assertOk()
            ->assertSeeText('Estudiante sintético QA-28')
            ->assertSee(route('ups.estudiantes.show', $estudiante->id_estudiante), false)
            ->assertSee('value="QA28-001"', false);

        $this->get(route('ups.estudiantes.show', $estudiante->id_estudiante))
            ->assertOk()
            ->assertSeeText('Proyecto sintético QA-28')
            ->assertSee(route('ups.proyectos.show', $proyecto->id_proyecto), false);

        $this->get(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertOk()
            ->assertSeeText('Estudiante sintético QA-28')
            ->assertSee(route('ups.estudiantes.show', $estudiante->id_estudiante), false);

        $this->assertDatabaseHas('logs_acciones', [
            'usuario' => $auxiliar->id_usuario,
            'accion' => 'Apertura del expediente del proyecto #92801 (ID #'.$proyecto->id_proyecto.'): Proyecto sintético QA-28',
        ]);
    }

    public function test_project_form_uses_same_origin_urls_for_student_ajax(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');

        $this->actingAs($auxiliar)
            ->get(route('ups.proyectos.create'))
            ->assertOk()
            ->assertSee('fetch(`/ups/estudiantes/buscar?q=${encodeURIComponent(query)}`, {', false)
            ->assertSee('fetch(`/ups/estudiantes/rapido`, {', false);
    }
}
