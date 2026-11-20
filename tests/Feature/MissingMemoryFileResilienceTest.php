<?php

namespace Tests\Feature;

use App\Enums\EstadoMemoria;
use App\Models\AreaConocimiento;
use App\Models\Memoria;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MissingMemoryFileResilienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        config(['app.debug' => false]);
    }

    public function test_missing_memory_pdf_returns_a_controlled_404_without_changing_the_expedient(): void
    {
        Storage::fake('expedientes_ups');
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-80']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 98001,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-20',
            'titulo' => 'Proyecto sintético QA-80',
            'tutor' => 'Tutor sintético QA-80',
            'subcoordinador' => 'Subcoordinador sintético QA-80',
            'ubicacion' => 'Ubicación sintética QA-80',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'memoria_final',
            'estado_expediente' => 'en_tramite',
        ]);
        $rutaMemoria = 'proyectos/98001/memoria-ausente-qa80.pdf';
        $memoria = Memoria::create([
            'numero_proyecto' => $proyecto->numero_proyecto,
            'registrada_por' => $auxiliar->id_usuario,
            'fecha_recibimiento' => '2026-11-29',
            'estado' => EstadoMemoria::Recibido,
            'documento' => $rutaMemoria,
        ]);

        Storage::disk('expedientes_ups')->assertMissing($rutaMemoria);

        $this->actingAs($auxiliar)
            ->get(route('ups.memorias.show', $memoria->id_memoria))
            ->assertOk()
            ->assertSeeText('Proyecto sintético QA-80')
            ->assertDontSee(route('ups.memorias.documento', $memoria->id_memoria), false);

        $respuesta = $this->get(route('ups.memorias.documento', $memoria->id_memoria));
        $respuesta->assertNotFound()
            ->assertDontSee($rutaMemoria)
            ->assertDontSee('trace')
            ->assertDontSee('/home/');

        $this->assertSame($proyecto->id_proyecto, $memoria->fresh()->proyecto->id_proyecto);
        $this->assertSame(EstadoMemoria::Recibido, $memoria->fresh()->estado);
        $this->assertDatabaseCount('logs_acciones', 0);
    }
}
