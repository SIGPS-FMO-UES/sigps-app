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

class ProjectInscriptionRequirementsTest extends TestCase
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

    public function test_inscription_requires_a_valid_document_and_records_the_admission_date(): void
    {
        Storage::fake('expedientes_ups');
        $fechaBase = Carbon::parse('2026-11-29 10:00:00');
        $this->travelTo($fechaBase);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-09']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9009,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fechaBase->toDateString(),
            'titulo' => 'Proyecto sintético QA-09',
            'tutor' => 'Tutor sintético QA-09',
            'subcoordinador' => 'Subcoordinador sintético QA-09',
            'ubicacion' => 'Ubicación sintética QA-09',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'inscripcion',
            'estado_expediente' => 'en_tramite',
        ]);

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertStatus(422);

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyecto->id_proyecto,
            'fase_actual' => 'inscripcion',
        ]);
        $this->assertDatabaseCount('historial_fases_proyecto', 0);

        $rutaExpediente = route('ups.proyectos.documentos', $proyecto->id_proyecto);
        $this->from($rutaExpediente)
            ->post(route('ups.proyectos.documentos.store', $proyecto->id_proyecto), [
                'fase' => 'inscripcion',
                'archivo' => UploadedFile::fake()->create('constancia-qa09.txt', 10, 'text/plain'),
            ])
            ->assertRedirect($rutaExpediente)
            ->assertSessionHasErrors('archivo');

        $this->assertDatabaseCount('documentos_proyecto', 0);

        $this->post(route('ups.proyectos.documentos.store', $proyecto->id_proyecto), [
            'fase' => 'inscripcion',
            'archivo' => UploadedFile::fake()->create('constancia-qa09.pdf', 10, 'application/pdf'),
        ])->assertRedirect()
            ->assertSessionHas('success', 'El documento quedó guardado en el expediente privado.');

        $documento = $proyecto->documentos()->firstOrFail();
        $this->assertDatabaseHas('documentos_proyecto', [
            'id_documento_proyecto' => $documento->id_documento_proyecto,
            'fase' => 'inscripcion',
            'mime_type' => 'application/pdf',
        ]);
        Storage::disk('expedientes_ups')->assertExists($documento->ruta);

        $fechaAdmision = $fechaBase->copy()->addHours(2);
        $this->travelTo($fechaAdmision);

        $this->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertRedirect()
            ->assertSessionHas('success', 'La fase fue admitida y quedó registrada en el historial del expediente.');

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyecto->id_proyecto,
            'fase_actual' => 'anteproyecto',
        ]);

        $historial = HistorialFaseProyecto::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->firstOrFail();

        $this->assertSame('inscripcion', $historial->fase);
        $this->assertSame('fase_admitida', $historial->evento);
        $this->assertSame($auxiliar->id_usuario, $historial->usuario_id);
        $this->assertSame($fechaAdmision->toDateTimeString(), $historial->created_at->toDateTimeString());
    }
}
