<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\ProcesoExtraordinario;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectDeadlineExtensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_extension_requires_a_later_date_and_records_the_pending_request(): void
    {
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-16']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9016,
            'creado_por' => $jefe->id_usuario,
            'fecha_inicio' => '2026-01-01',
            'fecha_final' => '2026-12-01',
            'titulo' => 'Proyecto sintético QA-16',
            'tutor' => 'Tutor sintético QA-16',
            'subcoordinador' => 'Subcoordinador sintético QA-16',
            'ubicacion' => 'Ubicación sintética QA-16',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'anteproyecto',
            'estado_expediente' => 'en_tramite',
        ]);
        $rutaProyecto = route('ups.proyectos.show', $proyecto->id_proyecto);
        $rutaAmpliacion = route('ups.proyectos.ampliar', $proyecto->id_proyecto);

        $this->actingAs($jefe)
            ->from($rutaProyecto)
            ->post($rutaAmpliacion, [
                'fecha_nueva' => '2026-12-01',
                'motivo' => 'Se solicita ampliar el plazo del proyecto.',
            ])
            ->assertRedirect($rutaProyecto)
            ->assertSessionHasErrors('fecha_nueva');

        $this->assertSame('2026-12-01', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseCount('procesos_extraordinarios', 0);

        $motivo = 'Se requiere tiempo adicional para completar las actividades pendientes.';
        $this->post($rutaAmpliacion, [
            'fecha_nueva' => '2027-01-15',
            'motivo' => $motivo,
        ])
            ->assertRedirect(route('ups.prorrogas.index'))
            ->assertSessionHas('success', 'La solicitud de ampliación quedó pendiente de resolución por Jefatura.');

        $this->assertSame('2026-12-01', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseHas('procesos_extraordinarios', [
            'proyecto_id' => $proyecto->id_proyecto,
            'tipo' => 'ampliacion_plazo',
            'motivo' => $motivo,
            'estado' => 'pendiente',
            'registrado_por' => $jefe->id_usuario,
        ]);

        $solicitud = ProcesoExtraordinario::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->where('tipo', 'ampliacion_plazo')
            ->firstOrFail();
        $this->assertSame('2026-12-01', $solicitud->fecha_anterior->toDateString());
        $this->assertSame('2027-01-15', $solicitud->fecha_nueva->toDateString());
    }
}
