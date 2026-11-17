<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InvalidMemoryFileRejectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
    }

    public function test_incompatible_and_oversized_memory_files_are_rejected_without_changing_project_state(): void
    {
        Storage::fake('expedientes_ups');
        $fechaPrueba = Carbon::parse('2026-11-29 12:00:00');
        $this->travelTo($fechaPrueba);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-25']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9025,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fechaPrueba->toDateString(),
            'titulo' => 'Proyecto sintético QA-25',
            'tutor' => 'Tutor sintético QA-25',
            'subcoordinador' => 'Subcoordinador sintético QA-25',
            'ubicacion' => 'Ubicación sintética QA-25',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'memoria_final',
            'estado_expediente' => 'en_tramite',
        ]);
        $rutaRecepcion = route('ups.proyectos.memoria.recibir', $proyecto->id_proyecto);
        $estadoInicial = [
            'fase_actual' => $proyecto->fase_actual,
            'estado_expediente' => $proyecto->estado_expediente,
        ];
        $archivosInvalidos = [
            [
                'archivo' => UploadedFile::fake()->create('memoria-invalida-qa25.txt', 12, 'text/plain'),
                'mensaje' => 'pdf',
            ],
            [
                'archivo' => UploadedFile::fake()->create('memoria-grande-qa25.pdf', 15361, 'application/pdf'),
                'mensaje' => '15360',
            ],
        ];

        foreach ($archivosInvalidos as $datos) {
            $respuesta = $this->actingAs($auxiliar)
                ->post($rutaRecepcion, [
                    'fecha_recibimiento' => $fechaPrueba->toDateString(),
                    'archivo' => $datos['archivo'],
                ])
                ->assertRedirect()
                ->assertSessionHasErrors(['archivo']);

            $mensajes = $respuesta->getSession()->get('errors')->get('archivo');
            $this->assertNotEmpty($mensajes);
            $this->assertStringContainsString($datos['mensaje'], $mensajes[0]);

            $this->assertSame($estadoInicial['fase_actual'], $proyecto->fresh()->fase_actual);
            $this->assertSame($estadoInicial['estado_expediente'], $proyecto->fresh()->estado_expediente);
            $this->assertDatabaseCount('memorias', 0);
            $this->assertDatabaseCount('documentos_proyecto', 0);
            $this->assertDatabaseCount('logs_acciones', 0);
            $this->assertSame([], Storage::disk('expedientes_ups')->allFiles());
        }
    }
}
