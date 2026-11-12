<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\HistorialFaseProyecto;
use App\Models\ProcesoExtraordinario;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentWithdrawalHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_withdrawal_requires_a_reason_and_preserves_auditable_project_history(): void
    {
        $fechaEvento = Carbon::parse('2026-11-29 14:12:07');
        $this->travelTo($fechaEvento);

        $jefe = User::factory()->create(['nombre_completo' => 'Jefe sintético QA-14']);
        $jefe->assignRole('jefe_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-14']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9014,
            'creado_por' => $jefe->id_usuario,
            'fecha_inicio' => $fechaEvento->toDateString(),
            'titulo' => 'Proyecto sintético QA-14',
            'tutor' => 'Tutor sintético QA-14',
            'subcoordinador' => 'Subcoordinador sintético QA-14',
            'ubicacion' => 'Ubicación sintética QA-14',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'anteproyecto',
            'estado_expediente' => 'en_tramite',
        ]);
        $estudianteRetirado = Estudiante::create([
            'due' => 'QA140001',
            'nombre_completo' => 'Estudiante sintético QA-14',
        ]);
        $estudianteActivo = Estudiante::create([
            'due' => 'QA140002',
            'nombre_completo' => 'Estudiante que permanece QA-14',
        ]);
        $proyecto->estudiantes()->attach([
            $estudianteRetirado->id_estudiante,
            $estudianteActivo->id_estudiante,
        ]);
        $historialPrevio = HistorialFaseProyecto::create([
            'proyecto_id' => $proyecto->id_proyecto,
            'fase' => 'inscripcion',
            'evento' => 'fase_admitida',
            'observaciones' => 'Inscripción revisada antes del retiro.',
            'usuario_id' => $jefe->id_usuario,
        ]);

        $rutaProyecto = route('ups.proyectos.show', $proyecto->id_proyecto);
        $this->actingAs($jefe)
            ->from($rutaProyecto)
            ->post(route('ups.proyectos.retirar', $proyecto->id_proyecto), [
                'estudiante_id' => $estudianteRetirado->id_estudiante,
            ])
            ->assertRedirect($rutaProyecto)
            ->assertSessionHasErrors('motivo');

        $this->assertDatabaseCount('procesos_extraordinarios', 0);
        $this->assertDatabaseCount('historial_fases_proyecto', 1);
        $this->assertDatabaseHas('historial_fases_proyecto', [
            'id_historial_fase' => $historialPrevio->id_historial_fase,
            'observaciones' => 'Inscripción revisada antes del retiro.',
        ]);
        $this->assertDatabaseHas('proyectos_estudiantes', [
            'id_proyecto' => $proyecto->id_proyecto,
            'id_estudiante' => $estudianteRetirado->id_estudiante,
        ]);

        $motivo = 'Retiro solicitado por el estudiante y autorizado por jefatura.';
        $this->post(route('ups.proyectos.retirar', $proyecto->id_proyecto), [
            'estudiante_id' => $estudianteRetirado->id_estudiante,
            'motivo' => $motivo,
        ])
            ->assertRedirect($rutaProyecto)
            ->assertSessionHas('success', 'El estudiante fue retirado y el motivo quedó en el historial.');

        $this->assertDatabaseMissing('proyectos_estudiantes', [
            'id_proyecto' => $proyecto->id_proyecto,
            'id_estudiante' => $estudianteRetirado->id_estudiante,
        ]);
        $this->assertDatabaseHas('proyectos_estudiantes', [
            'id_proyecto' => $proyecto->id_proyecto,
            'id_estudiante' => $estudianteActivo->id_estudiante,
        ]);
        $this->assertDatabaseHas('procesos_extraordinarios', [
            'proyecto_id' => $proyecto->id_proyecto,
            'estudiante_id' => $estudianteRetirado->id_estudiante,
            'tipo' => 'retiro_estudiante',
            'motivo' => $motivo,
            'estado' => 'registrado',
            'registrado_por' => $jefe->id_usuario,
            'resuelto_por' => $jefe->id_usuario,
        ]);
        $procesoRetiro = ProcesoExtraordinario::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->where('tipo', 'retiro_estudiante')
            ->firstOrFail();
        $this->assertSame($fechaEvento->toDateTimeString(), $procesoRetiro->resuelto_at->toDateTimeString());
        $this->assertDatabaseHas('historial_fases_proyecto', [
            'id_historial_fase' => $historialPrevio->id_historial_fase,
            'observaciones' => 'Inscripción revisada antes del retiro.',
        ]);

        $movimientoRetiro = HistorialFaseProyecto::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->where('evento', 'estudiante_retirado')
            ->firstOrFail();
        $this->assertSame('anteproyecto', $movimientoRetiro->fase);
        $this->assertSame($motivo, $movimientoRetiro->observaciones);
        $this->assertSame($jefe->id_usuario, $movimientoRetiro->usuario_id);
        $this->assertSame($fechaEvento->toDateTimeString(), $movimientoRetiro->created_at->toDateTimeString());

        $this->get(route('ups.proyectos.historial', $proyecto->id_proyecto))
            ->assertOk()
            ->assertSee('Inscripción revisada antes del retiro.')
            ->assertSee('Retiro de estudiante')
            ->assertSee('Estudiante sintético QA-14')
            ->assertSee($motivo)
            ->assertSee('Jefe sintético QA-14')
            ->assertSee('29/11/2026 14:12');
    }
}
