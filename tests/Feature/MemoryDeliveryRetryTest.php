<?php

namespace Tests\Feature;

use App\Enums\EstadoMemoria;
use App\Models\AreaConocimiento;
use App\Models\HistorialFaseProyecto;
use App\Models\LogAccion;
use App\Models\Memoria;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MemoryDeliveryRetryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_failed_future_dated_delivery_can_be_retried_without_duplicate_finalization_events(): void
    {
        $fechaActual = Carbon::parse('2026-11-29 12:00:00');
        $this->travelTo($fechaActual);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-26']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9026,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fechaActual->toDateString(),
            'titulo' => 'Proyecto sintético QA-26',
            'tutor' => 'Tutor sintético QA-26',
            'subcoordinador' => 'Subcoordinador sintético QA-26',
            'ubicacion' => 'Ubicación sintética QA-26',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'memoria_final',
            'estado_expediente' => 'en_tramite',
        ]);
        $memoria = Memoria::create([
            'numero_proyecto' => $proyecto->numero_proyecto,
            'registrada_por' => $auxiliar->id_usuario,
            'fecha_recibimiento' => '2026-11-25',
            'fecha_aprovado' => '2026-11-26',
            'fecha_listo' => '2026-11-27',
            'estado' => EstadoMemoria::Lista,
            'intento' => 1,
        ]);
        $rutaEntrega = route('ups.memorias.entregar', $memoria->id_memoria);
        $this->actingAs($auxiliar)
            ->get(route('ups.memorias.show', $memoria->id_memoria))
            ->assertOk()
            ->assertSee('Entregar y finalizar');

        $this->post($rutaEntrega, [
            'fecha_entrega' => '2026-11-30',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors(['fecha_entrega'])
            ->assertSessionMissing('success');

        $this->assertSame(EstadoMemoria::Lista, $memoria->fresh()->estado);
        $this->assertNull($memoria->fresh()->fecha_entrega);
        $this->assertSame('memoria_final', $proyecto->fresh()->fase_actual);
        $this->assertSame('en_tramite', $proyecto->fresh()->estado_expediente);
        $this->assertSame(0, HistorialFaseProyecto::query()->where('proyecto_id', $proyecto->id_proyecto)->count());
        $this->assertSame(0, LogAccion::query()->count());

        $this->get(route('ups.memorias.show', $memoria->id_memoria))
            ->assertOk()
            ->assertSee('Entregar y finalizar')
            ->assertDontSee('La memoria fue marcada como entregada y el proyecto quedó finalizado automáticamente.');

        $datosEntrega = [
            'fecha_entrega' => $fechaActual->toDateString(),
            'observaciones' => 'Entrega completada en la prueba QA-26.',
        ];
        $this->post($rutaEntrega, $datosEntrega)
            ->assertRedirect()
            ->assertSessionHas('success', 'La memoria fue marcada como entregada y el proyecto quedó finalizado automáticamente.');

        $this->assertSame(EstadoMemoria::Entregada, $memoria->fresh()->estado);
        $this->assertSame($fechaActual->toDateString(), $memoria->fresh()->fecha_entrega->toDateString());
        $this->assertSame('finalizacion', $proyecto->fresh()->fase_actual);
        $this->assertSame('finalizado', $proyecto->fresh()->estado_expediente);
        $this->assertSame(2, HistorialFaseProyecto::query()->where('proyecto_id', $proyecto->id_proyecto)->count());
        $this->assertSame(1, LogAccion::query()->where('accion', 'like', 'Memoria #% entregada al estudiante%')->count());

        $this->post($rutaEntrega, $datosEntrega)->assertStatus(409);

        $this->assertSame(EstadoMemoria::Entregada, $memoria->fresh()->estado);
        $this->assertSame(2, HistorialFaseProyecto::query()->where('proyecto_id', $proyecto->id_proyecto)->count());
        $this->assertSame(1, LogAccion::query()->where('accion', 'like', 'Memoria #% entregada al estudiante%')->count());
    }
}
