<?php

namespace Tests\Feature;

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

class MemoryExpedientAssociationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_received_memory_is_retrievable_from_its_project_without_duplicates_or_broken_file_links(): void
    {
        Storage::fake('expedientes_ups');
        $fechaEvento = Carbon::parse('2026-11-29 17:00:00');
        $this->travelTo($fechaEvento);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-19']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9019,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fechaEvento->toDateString(),
            'titulo' => 'Proyecto sintético QA-19',
            'tutor' => 'Tutor sintético QA-19',
            'subcoordinador' => 'Subcoordinador sintético QA-19',
            'ubicacion' => 'Ubicación sintética QA-19',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'memoria_final',
            'estado_expediente' => 'en_tramite',
        ]);
        $rutaRecepcion = route('ups.proyectos.memoria.recibir', $proyecto->id_proyecto);

        $this->actingAs($auxiliar)
            ->post($rutaRecepcion, [
                'fecha_recibimiento' => $fechaEvento->toDateString(),
                'archivo' => UploadedFile::fake()->create('memoria-qa19.pdf', 12, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'La recepción de la memoria final quedó registrada en el expediente.');

        $memoria = Memoria::query()->where('numero_proyecto', $proyecto->numero_proyecto)->firstOrFail();
        $rutaDocumento = $memoria->documento;

        $this->assertSame($proyecto->id_proyecto, $memoria->proyecto->id_proyecto);
        $this->assertSame(1, Memoria::query()->where('numero_proyecto', $proyecto->numero_proyecto)->count());
        $this->assertDatabaseHas('documentos_proyecto', [
            'proyecto_id' => $proyecto->id_proyecto,
            'fase' => 'memoria_final',
            'nombre_original' => 'memoria-qa19.pdf',
            'mime_type' => 'application/pdf',
            'usuario_id' => $auxiliar->id_usuario,
        ]);
        Storage::disk('expedientes_ups')->assertExists($rutaDocumento);

        $this->get(route('ups.memorias.show', $memoria->id_memoria))
            ->assertOk()
            ->assertSee('Proyecto sintético QA-19')
            ->assertSee('Descargar PDF');

        $this->get(route('ups.memorias.documento', $memoria->id_memoria))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');

        $this->post($rutaRecepcion, [
            'fecha_recibimiento' => $fechaEvento->toDateString(),
        ])->assertRedirect();

        $this->assertSame($memoria->id_memoria, $proyecto->fresh()->memoria->id_memoria);
        $this->assertSame($rutaDocumento, $memoria->fresh()->documento);
        $this->assertSame(1, Memoria::query()->where('numero_proyecto', $proyecto->numero_proyecto)->count());

        Storage::disk('expedientes_ups')->delete($rutaDocumento);

        $this->get(route('ups.memorias.show', $memoria->id_memoria))
            ->assertOk()
            ->assertSee('Documento no disponible')
            ->assertDontSee('Descargar PDF');

        $this->get(route('ups.memorias.documento', $memoria->id_memoria))
            ->assertNotFound();
    }
}
