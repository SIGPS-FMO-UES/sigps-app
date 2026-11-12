<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\HistorialFaseProyecto;
use App\Models\ProcesoExtraordinario;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectCancellationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_only_jefatura_can_cancel_a_project_and_the_reason_is_audited(): void
    {
        $fechaEvento = Carbon::parse('2026-11-29 16:00:00');
        $this->travelTo($fechaEvento);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-15']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9015,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fechaEvento->toDateString(),
            'titulo' => 'Proyecto sintético QA-15',
            'tutor' => 'Tutor sintético QA-15',
            'subcoordinador' => 'Subcoordinador sintético QA-15',
            'ubicacion' => 'Ubicación sintética QA-15',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'anteproyecto',
            'estado_expediente' => 'en_tramite',
        ]);
        $motivo = 'Cancelación solicitada por incumplimiento del plan aprobado.';
        $rutaCancelacion = route('ups.proyectos.cancelar', $proyecto->id_proyecto);

        $this->actingAs($auxiliar)
            ->post($rutaCancelacion, ['motivo' => $motivo])
            ->assertForbidden();

        $this->assertSame('en_tramite', $proyecto->fresh()->estado_expediente);
        $this->assertDatabaseCount('procesos_extraordinarios', 0);
        $this->assertDatabaseCount('historial_fases_proyecto', 0);

        $this->actingAs($jefe)
            ->post($rutaCancelacion, ['motivo' => $motivo])
            ->assertRedirect(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertSessionHas('success', 'El proyecto fue cancelado; el motivo quedó registrado.');

        $proyectoCancelado = $proyecto->fresh();
        $this->assertSame('cancelado', $proyectoCancelado->estado_expediente);
        $this->assertSame($fechaEvento->toDateTimeString(), $proyectoCancelado->fecha_finalizacion->toDateTimeString());
        $this->assertDatabaseHas('procesos_extraordinarios', [
            'proyecto_id' => $proyecto->id_proyecto,
            'tipo' => 'cancelacion',
            'motivo' => $motivo,
            'estado' => 'registrado',
            'registrado_por' => $jefe->id_usuario,
            'resuelto_por' => $jefe->id_usuario,
        ]);

        $proceso = ProcesoExtraordinario::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->where('tipo', 'cancelacion')
            ->firstOrFail();
        $this->assertSame($fechaEvento->toDateTimeString(), $proceso->resuelto_at->toDateTimeString());
        $this->assertDatabaseHas('historial_fases_proyecto', [
            'proyecto_id' => $proyecto->id_proyecto,
            'fase' => 'anteproyecto',
            'evento' => 'proyecto_cancelado',
            'observaciones' => $motivo,
            'usuario_id' => $jefe->id_usuario,
        ]);

        $historial = HistorialFaseProyecto::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->where('evento', 'proyecto_cancelado')
            ->firstOrFail();
        $this->assertSame($fechaEvento->toDateTimeString(), $historial->created_at->toDateTimeString());
    }
}
