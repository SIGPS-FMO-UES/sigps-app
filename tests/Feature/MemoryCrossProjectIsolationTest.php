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

class MemoryCrossProjectIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_detail_does_not_expose_another_projects_memory_or_download_link(): void
    {
        Storage::fake('expedientes_ups');
        $fecha = Carbon::parse('2026-11-29 17:00:00');
        $this->travelTo($fecha);

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-27']);
        $datosProyecto = [
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fecha->toDateString(),
            'tutor' => 'Tutor sintético QA-27',
            'subcoordinador' => 'Subcoordinador sintético QA-27',
            'ubicacion' => 'Ubicación sintética QA-27',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'memoria_final',
            'estado_expediente' => 'en_tramite',
        ];
        $proyectoOrigen = Proyecto::create([...$datosProyecto,
            'numero_proyecto' => 902701,
            'titulo' => 'Proyecto origen QA-27',
        ]);
        $proyectoDestino = Proyecto::create([...$datosProyecto,
            'numero_proyecto' => 902702,
            'titulo' => 'Proyecto destino QA-27',
        ]);

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.memoria.recibir', $proyectoOrigen->id_proyecto), [
                'fecha_recibimiento' => $fecha->toDateString(),
                'archivo' => UploadedFile::fake()->create('memoria-p001-qa27.pdf', 12, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'La recepción de la memoria final quedó registrada en el expediente.');

        $memoriaOrigen = Memoria::query()->where('numero_proyecto', $proyectoOrigen->numero_proyecto)->firstOrFail();
        $paginaOrigen = $this->get(route('ups.proyectos.show', $proyectoOrigen->id_proyecto));
        $paginaDestino = $this->get(route('ups.proyectos.show', $proyectoDestino->id_proyecto));

        $paginaOrigen->assertSee('memoria-p001-qa27.pdf');
        $paginaDestino
            ->assertSee('Proyecto destino QA-27')
            ->assertDontSee('memoria-p001-qa27.pdf')
            ->assertDontSee(route('ups.memorias.documento', $memoriaOrigen->id_memoria));
        $this->assertNull($proyectoDestino->fresh()->memoria);
    }
}
