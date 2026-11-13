<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\DocumentoProyecto;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectDocumentIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_uploaded_documents_are_listed_and_downloaded_from_their_own_project(): void
    {
        Storage::fake('expedientes_ups');

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-18']);
        $datosBase = [
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-01-01',
            'tutor' => 'Tutor sintético QA-18',
            'subcoordinador' => 'Subcoordinador sintético QA-18',
            'ubicacion' => 'Ubicación sintética QA-18',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'inscripcion',
            'estado_expediente' => 'en_tramite',
        ];
        $proyectoP001 = Proyecto::create(array_merge($datosBase, [
            'numero_proyecto' => 1,
            'titulo' => 'Expediente P-001 QA-18',
        ]));
        $proyectoP002 = Proyecto::create(array_merge($datosBase, [
            'numero_proyecto' => 2,
            'titulo' => 'Expediente P-002 QA-18',
        ]));
        $archivoP001 = UploadedFile::fake()->create('documento-p001-qa18.pdf', 8, 'application/pdf');
        $archivoP002 = UploadedFile::fake()->create('documento-p002-qa18.pdf', 8, 'application/pdf');

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.documentos.store', $proyectoP001->id_proyecto), [
                'fase' => 'inscripcion',
                'archivo' => $archivoP001,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'El documento quedó guardado en el expediente privado.');

        $this->post(route('ups.proyectos.documentos.store', $proyectoP002->id_proyecto), [
            'fase' => 'otro',
            'archivo' => $archivoP002,
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'El documento quedó guardado en el expediente privado.');

        $documentoP001 = DocumentoProyecto::query()
            ->where('proyecto_id', $proyectoP001->id_proyecto)
            ->firstOrFail();
        $documentoP002 = DocumentoProyecto::query()
            ->where('proyecto_id', $proyectoP002->id_proyecto)
            ->firstOrFail();

        $this->assertSame('documento-p001-qa18.pdf', $documentoP001->nombre_original);
        $this->assertSame($auxiliar->id_usuario, $documentoP001->usuario_id);
        $this->assertSame('application/pdf', $documentoP001->mime_type);
        Storage::disk('expedientes_ups')->assertExists($documentoP001->ruta);
        $this->assertSame('documento-p002-qa18.pdf', $documentoP002->nombre_original);
        $this->assertSame($auxiliar->id_usuario, $documentoP002->usuario_id);
        Storage::disk('expedientes_ups')->assertExists($documentoP002->ruta);

        $this->get(route('ups.proyectos.documentos', $proyectoP001->id_proyecto))
            ->assertOk()
            ->assertSee('Expediente P-001 QA-18')
            ->assertSee('documento-p001-qa18.pdf')
            ->assertDontSee('documento-p002-qa18.pdf');

        $this->get(route('ups.proyectos.documentos', $proyectoP002->id_proyecto))
            ->assertOk()
            ->assertSee('Expediente P-002 QA-18')
            ->assertSee('documento-p002-qa18.pdf')
            ->assertDontSee('documento-p001-qa18.pdf');

        $this->get(route('ups.documentos-proyecto.descargar', $documentoP001->id_documento_proyecto))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');

        $this->get(route('ups.documentos-proyecto.descargar', $documentoP002->id_documento_proyecto))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('x-content-type-options', 'nosniff');
    }
}
