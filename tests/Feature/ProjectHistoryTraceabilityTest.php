<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\HistorialFaseProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectHistoryTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_auxiliary_phase_transition_is_recorded_and_displayed_in_project_history(): void
    {
        $fechaEvento = Carbon::parse('2026-11-29 13:15:42');
        $this->travelTo($fechaEvento);

        $auxiliar = User::factory()->create(['nombre_completo' => 'Auxiliar sintético QA-13']);
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-13']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9013,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fechaEvento->toDateString(),
            'titulo' => 'Proyecto sintético QA-13',
            'tutor' => 'Tutor sintético QA-13',
            'subcoordinador' => 'Subcoordinador sintético QA-13',
            'ubicacion' => 'Ubicación sintética QA-13',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'avance_50',
            'estado_expediente' => 'en_tramite',
        ]);

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertRedirect()
            ->assertSessionHas('success', 'La fase fue admitida y quedó registrada en el historial del expediente.');

        $proyectoActualizado = $proyecto->fresh();
        $this->assertSame('avance_50', $proyecto->fase_actual);
        $this->assertSame('memoria_final', $proyectoActualizado->fase_actual);

        $historial = HistorialFaseProyecto::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->firstOrFail();

        $this->assertSame('avance_50', $historial->fase);
        $this->assertSame('fase_admitida', $historial->evento);
        $this->assertSame($auxiliar->id_usuario, $historial->usuario_id);
        $this->assertSame($fechaEvento->toDateTimeString(), $historial->created_at->toDateTimeString());

        $this->get(route('ups.proyectos.historial', $proyecto->id_proyecto))
            ->assertOk()
            ->assertSee('29/11/2026 13:15')
            ->assertSee('Fase admitida')
            ->assertSee('Avance 50')
            ->assertSee('Auxiliar sintético QA-13');
    }
}
