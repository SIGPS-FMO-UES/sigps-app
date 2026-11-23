<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\HistorialFaseProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class Project50PercentProgressTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create([
            'name' => 'auxiliar_ups',
            'guard_name' => 'web',
        ]);
    }

    public function test_project_only_advances_to_fifty_percent_after_a_valid_phase_document_is_registered(): void
    {
        Storage::fake('expedientes_ups');
        $fechaBase = Carbon::parse('2026-11-29 10:00:00');
        $this->travelTo($fechaBase);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-11']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9111,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fechaBase->toDateString(),
            'titulo' => 'Proyecto sintético QA-11',
            'tutor' => 'Tutor sintético QA-11',
            'subcoordinador' => 'Subcoordinador sintético QA-11',
            'ubicacion' => 'Ubicación sintética QA-11',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'anteproyecto',
            'estado_anteproyecto' => 'aprobado',
            'estado_expediente' => 'en_tramite',
        ]);

        $this->actingAs($auxiliar)
            ->get(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertOk()
            ->assertSee('Adjunta el PDF de Avance 50% para poder continuar.');
        $this->get(route('ups.bandeja.index'))
            ->assertOk()
            ->assertSee('Falta PDF de Avance 50%');

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertStatus(422);

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyecto->id_proyecto,
            'fase_actual' => 'anteproyecto',
            'estado_anteproyecto' => 'aprobado',
        ]);
        $this->assertDatabaseCount('historial_fases_proyecto', 0);

        $rutaExpediente = route('ups.proyectos.documentos', $proyecto->id_proyecto);
        $this->from($rutaExpediente)
            ->post(route('ups.proyectos.documentos.store', $proyecto->id_proyecto), [
                'fase' => 'avance_50',
                'archivo' => UploadedFile::fake()->create('avance-50-qa11.txt', 10, 'text/plain'),
            ])
            ->assertRedirect($rutaExpediente)
            ->assertSessionHasErrors('archivo');
        $this->assertDatabaseCount('documentos_proyecto', 0);

        $this->post(route('ups.proyectos.documentos.store', $proyecto->id_proyecto), [
            'fase' => 'avance_50',
            'archivo' => UploadedFile::fake()->create('avance-50-qa11.pdf', 10, 'application/pdf'),
        ])->assertRedirect()
            ->assertSessionHas('success', 'El documento quedó guardado en el expediente privado.');

        $this->get(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertOk()
            ->assertSee('Avanzar a Avance 50%');

        $documento = $proyecto->documentos()->firstOrFail();
        $this->assertDatabaseHas('documentos_proyecto', [
            'id_documento_proyecto' => $documento->id_documento_proyecto,
            'fase' => 'avance_50',
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('expedientes_ups')->assertExists($documento->ruta);

        $fechaTransicion = $fechaBase->copy()->addHours(2);
        $this->travelTo($fechaTransicion);

        $this->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertRedirect()
            ->assertSessionHas('success', 'La fase fue admitida y quedó registrada en el historial del expediente.');

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyecto->id_proyecto,
            'fase_actual' => 'avance_50',
            'estado_anteproyecto' => 'aprobado',
        ]);

        $historial = HistorialFaseProyecto::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->firstOrFail();
        $this->assertSame('anteproyecto', $historial->fase);
        $this->assertSame('fase_admitida', $historial->evento);
        $this->assertSame($auxiliar->id_usuario, $historial->usuario_id);
        $this->assertSame($fechaTransicion->toDateTimeString(), $historial->created_at->toDateTimeString());
    }
}
