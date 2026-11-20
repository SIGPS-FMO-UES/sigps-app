<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\LogAccion;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectIntegratedRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_project_and_participants_are_registered_in_the_inscription_phase_with_audit(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-68']);
        $estudiantes = collect([
            Estudiante::create([
                'due' => 'QA68-001',
                'nombre_completo' => 'Estudiante sintético QA-68-001',
            ]),
            Estudiante::create([
                'due' => 'QA68-002',
                'nombre_completo' => 'Estudiante sintético QA-68-002',
            ]),
        ]);

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.store'), [
                'numero_proyecto' => 96801,
                'titulo' => 'Proyecto sintético QA-68',
                'fecha_inicio' => '2026-11-20',
                'area_de_conocimiento' => $area->id_area_conocimiento,
                'tutor' => 'Tutor sintético QA-68',
                'subcoordinador' => 'Subcoordinador sintético QA-68',
                'ubicacion' => 'Ubicación sintética QA-68',
                'estudiantes' => $estudiantes->pluck('id_estudiante')->all(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'El proyecto y sus participantes quedaron registrados.');

        $proyecto = Proyecto::query()->where('numero_proyecto', 96801)->firstOrFail();

        $this->assertSame('inscripcion', $proyecto->fase_actual);
        $this->assertSame('en_tramite', $proyecto->estado_expediente);
        $this->assertSame($auxiliar->id_usuario, $proyecto->creado_por);
        $this->assertSame(2, $proyecto->estudiantes()->count());

        foreach ($estudiantes as $estudiante) {
            $this->assertDatabaseHas('proyectos_estudiantes', [
                'id_proyecto' => $proyecto->id_proyecto,
                'id_estudiante' => $estudiante->id_estudiante,
            ]);
        }

        $this->assertDatabaseHas('logs_acciones', [
            'usuario' => $auxiliar->id_usuario,
            'accion' => "Apertura del expediente del proyecto #96801 (ID #{$proyecto->id_proyecto}): Proyecto sintético QA-68",
        ]);
        $this->assertSame(1, LogAccion::query()->where('usuario', $auxiliar->id_usuario)->count());

        $this->get(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertOk()
            ->assertSeeText('Proyecto sintético QA-68')
            ->assertSeeText('Estudiante sintético QA-68-001')
            ->assertSeeText('Estudiante sintético QA-68-002');

    }
}
