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

class MemoryFinalExpedientTraceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_each_final_memory_is_recovered_from_its_own_project_expedient(): void
    {
        Storage::fake('expedientes_ups');
        $fecha = Carbon::parse('2026-11-29 17:00:00');
        $this->travelTo($fecha);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-70']);
        $datosProyecto = [
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fecha->toDateString(),
            'tutor' => 'Tutor sintético QA-70',
            'subcoordinador' => 'Subcoordinador sintético QA-70',
            'ubicacion' => 'Ubicación sintética QA-70',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'memoria_final',
            'estado_expediente' => 'en_tramite',
        ];
        $proyectoOrigen = Proyecto::create([...$datosProyecto,
            'numero_proyecto' => 97001,
            'titulo' => 'Proyecto origen QA-70',
        ]);
        $proyectoDestino = Proyecto::create([...$datosProyecto,
            'numero_proyecto' => 97002,
            'titulo' => 'Proyecto destino QA-70',
        ]);
        $contenidoOrigen = "%PDF-1.4\nMemoria de P-001 QA-70\n%%EOF";
        $contenidoDestino = "%PDF-1.4\nMemoria de P-002 QA-70\n%%EOF";

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.memoria.recibir', $proyectoOrigen->id_proyecto), [
                'fecha_recibimiento' => $fecha->toDateString(),
                'archivo' => UploadedFile::fake()->createWithContent('memoria-p001-qa70.pdf', $contenidoOrigen),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'La recepción de la memoria final quedó registrada en el expediente.');

        $this->post(route('ups.proyectos.memoria.recibir', $proyectoDestino->id_proyecto), [
            'fecha_recibimiento' => $fecha->toDateString(),
            'archivo' => UploadedFile::fake()->createWithContent('memoria-p002-qa70.pdf', $contenidoDestino),
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'La recepción de la memoria final quedó registrada en el expediente.');

        $memoriaOrigen = Memoria::query()->where('numero_proyecto', $proyectoOrigen->numero_proyecto)->firstOrFail();
        $memoriaDestino = Memoria::query()->where('numero_proyecto', $proyectoDestino->numero_proyecto)->firstOrFail();

        $this->assertSame($proyectoOrigen->id_proyecto, $memoriaOrigen->proyecto->id_proyecto);
        $this->assertSame($proyectoDestino->id_proyecto, $memoriaDestino->proyecto->id_proyecto);
        $this->assertSame($contenidoOrigen, Storage::disk('expedientes_ups')->get($memoriaOrigen->documento));
        $this->assertSame($contenidoDestino, Storage::disk('expedientes_ups')->get($memoriaDestino->documento));
        $this->assertNotSame($memoriaOrigen->documento, $memoriaDestino->documento);

        $this->get(route('ups.proyectos.show', $proyectoOrigen->id_proyecto))
            ->assertOk()
            ->assertSeeText('Proyecto origen QA-70')
            ->assertSee('memoria-p001-qa70.pdf', false)
            ->assertSee(route('ups.memorias.show', $memoriaOrigen->id_memoria), false)
            ->assertDontSee('memoria-p002-qa70.pdf', false)
            ->assertDontSee(route('ups.memorias.show', $memoriaDestino->id_memoria), false);

        $this->get(route('ups.proyectos.show', $proyectoDestino->id_proyecto))
            ->assertOk()
            ->assertSeeText('Proyecto destino QA-70')
            ->assertSee('memoria-p002-qa70.pdf', false)
            ->assertSee(route('ups.memorias.show', $memoriaDestino->id_memoria), false)
            ->assertDontSee('memoria-p001-qa70.pdf', false)
            ->assertDontSee(route('ups.memorias.show', $memoriaOrigen->id_memoria), false);

        $this->get(route('ups.memorias.documento', $memoriaOrigen->id_memoria))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');
        $this->get(route('ups.memorias.documento', $memoriaDestino->id_memoria))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');
    }
}
