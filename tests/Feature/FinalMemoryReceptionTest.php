<?php

namespace Tests\Feature;

use App\Enums\EstadoMemoria;
use App\Models\AreaConocimiento;
use App\Models\Memoria;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinalMemoryReceptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_valid_final_memory_pdf_can_be_received_viewed_downloaded_and_approved(): void
    {
        Storage::fake('expedientes_ups');
        $fechaPrueba = Carbon::parse('2026-11-29 12:00:00');
        $this->travelTo($fechaPrueba);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-12']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9012,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fechaPrueba->toDateString(),
            'titulo' => 'Proyecto sintético QA-12',
            'tutor' => 'Tutor sintético QA-12',
            'subcoordinador' => 'Subcoordinador sintético QA-12',
            'ubicacion' => 'Ubicación sintética QA-12',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'memoria_final',
        ]);

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.memoria.recibir', $proyecto->id_proyecto), [
                'fecha_recibimiento' => $fechaPrueba->toDateString(),
                'archivo' => UploadedFile::fake()->create('memoria-final-qa12.pdf', 12, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'La recepción de la memoria final quedó registrada en el expediente.');

        $memoria = Memoria::query()->where('numero_proyecto', $proyecto->numero_proyecto)->firstOrFail();
        $this->assertSame(EstadoMemoria::Recibido, $memoria->estado);
        $this->assertSame($fechaPrueba->toDateString(), $memoria->fecha_recibimiento->toDateString());
        $this->assertDatabaseHas('documentos_proyecto', [
            'proyecto_id' => $proyecto->id_proyecto,
            'fase' => 'memoria_final',
            'nombre_original' => 'memoria-final-qa12.pdf',
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('expedientes_ups')->assertExists($memoria->documento);

        $this->actingAs($jefe)
            ->get(route('ups.memorias.show', $memoria->id_memoria))
            ->assertOk()
            ->assertSee('Proyecto sintético QA-12')
            ->assertSee('Descargar PDF')
            ->assertSee('Aprobar memoria');

        $this->get(route('ups.documentos.descargar', $memoria->id_memoria))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');

        $this->post(route('ups.memorias.aprobar', $memoria->id_memoria))
            ->assertRedirect()
            ->assertSessionHas('success', 'La memoria fue aprobada exitosamente.');

        $this->assertDatabaseHas('memorias', [
            'id_memoria' => $memoria->id_memoria,
            'estado' => EstadoMemoria::Aprobada->value,
        ]);
        $this->assertSame($fechaPrueba->toDateString(), $memoria->fresh()->fecha_aprovado->toDateString());
    }
}
