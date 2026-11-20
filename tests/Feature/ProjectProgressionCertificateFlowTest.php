<?php

namespace Tests\Feature;

use App\Enums\EstadoMemoria;
use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\HistorialFaseProyecto;
use App\Models\Memoria;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectProgressionCertificateFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_project_cannot_skip_phase_requirements_before_certification(): void
    {
        Storage::fake('expedientes_ups');
        $fecha = Carbon::parse('2026-11-29 12:00:00');
        $this->travelTo($fecha);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-69']);
        $estudiante = Estudiante::create([
            'due' => 'QA69-001',
            'nombre_completo' => 'Estudiante sintético QA-69',
        ]);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 96901,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => $fecha->toDateString(),
            'titulo' => 'Proyecto sintético QA-69',
            'tutor' => 'Tutor sintético QA-69',
            'subcoordinador' => 'Subcoordinador sintético QA-69',
            'ubicacion' => 'Ubicación sintética QA-69',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'inscripcion',
            'estado_anteproyecto' => 'pendiente',
            'estado_expediente' => 'en_tramite',
        ]);
        $proyecto->estudiantes()->attach($estudiante->id_estudiante);

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertStatus(422);
        $this->assertSame('inscripcion', $proyecto->fresh()->fase_actual);
        $this->assertDatabaseCount('historial_fases_proyecto', 0);

        $this->post(route('ups.proyectos.documentos.store', $proyecto->id_proyecto), [
            'fase' => 'inscripcion',
            'archivo' => UploadedFile::fake()->create('inscripcion-qa69.pdf', 12, 'application/pdf'),
        ])->assertRedirect()
            ->assertSessionHas('success', 'El documento quedó guardado en el expediente privado.');

        $this->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertRedirect()
            ->assertSessionHas('success', 'La fase fue admitida y quedó registrada en el historial del expediente.');
        $this->assertSame('anteproyecto', $proyecto->fresh()->fase_actual);

        $this->actingAs($jefe)
            ->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto), ['decision' => 'aprobar'])
            ->assertRedirect()
            ->assertSessionHas('success', 'El anteproyecto fue aprobado. La fase podrá avanzar cuando se complete el siguiente paso.');
        $this->assertSame('aprobado', $proyecto->fresh()->estado_anteproyecto);

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertStatus(422);
        $this->assertSame('anteproyecto', $proyecto->fresh()->fase_actual);
        $this->assertSame(2, HistorialFaseProyecto::query()->where('proyecto_id', $proyecto->id_proyecto)->count());

        $this->post(route('ups.proyectos.documentos.store', $proyecto->id_proyecto), [
            'fase' => 'avance_50',
            'archivo' => UploadedFile::fake()->create('avance-50-qa69.pdf', 12, 'application/pdf'),
        ])->assertRedirect()
            ->assertSessionHas('success', 'El documento quedó guardado en el expediente privado.');

        $this->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertRedirect()
            ->assertSessionHas('success', 'La fase fue admitida y quedó registrada en el historial del expediente.');
        $this->assertSame('avance_50', $proyecto->fresh()->fase_actual);

        $this->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertRedirect()
            ->assertSessionHas('success', 'La fase fue admitida y quedó registrada en el historial del expediente.');
        $this->assertSame('memoria_final', $proyecto->fresh()->fase_actual);

        $this->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertStatus(422);
        $this->assertSame('memoria_final', $proyecto->fresh()->fase_actual);

        $this->post(route('ups.proyectos.memoria.recibir', $proyecto->id_proyecto), [
            'fecha_recibimiento' => $fecha->toDateString(),
            'archivo' => UploadedFile::fake()->create('memoria-final-qa69.pdf', 12, 'application/pdf'),
        ])->assertRedirect()
            ->assertSessionHas('success', 'La recepción de la memoria final quedó registrada en el expediente.');

        $memoria = Memoria::query()->where('numero_proyecto', $proyecto->numero_proyecto)->firstOrFail();
        $this->assertSame(EstadoMemoria::Recibido, $memoria->estado);
        $this->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertStatus(422);
        $this->assertSame('memoria_final', $proyecto->fresh()->fase_actual);

        $this->actingAs($jefe)
            ->post(route('ups.memorias.aprobar', $memoria->id_memoria))
            ->assertRedirect()
            ->assertSessionHas('success', 'La memoria fue aprobada exitosamente.');
        $this->assertSame(EstadoMemoria::Aprobada, $memoria->fresh()->estado);

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.admitirFase', $proyecto->id_proyecto))
            ->assertRedirect()
            ->assertSessionHas('success', 'La fase fue admitida y quedó registrada en el historial del expediente.');
        $this->assertSame('finalizacion', $proyecto->fresh()->fase_actual);
        $this->assertDatabaseHas('historial_fases_proyecto', [
            'proyecto_id' => $proyecto->id_proyecto,
            'fase' => 'memoria_final',
            'evento' => 'fase_admitida',
        ]);

        Sanctum::actingAs($auxiliar);
        $this->postJson('/api/v1/ups/certificaciones', [
            'proyecto_id' => $proyecto->id_proyecto,
            'estudiante_id' => $estudiante->id_estudiante,
            'folio' => 'QA-69-96902',
        ])->assertForbidden();
        $this->assertDatabaseCount('certificaciones', 0);

        Sanctum::actingAs($jefe);
        $this->postJson('/api/v1/ups/certificaciones', [
            'proyecto_id' => $proyecto->id_proyecto,
            'estudiante_id' => $estudiante->id_estudiante,
            'folio' => 'QA-69-96901',
        ])
            ->assertCreated()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('message', 'Certificación oficial emitida exitosamente.');

        $this->assertDatabaseHas('certificaciones', [
            'proyecto_id' => $proyecto->id_proyecto,
            'estudiante_id' => $estudiante->id_estudiante,
            'folio' => 'QA-69-96901',
            'emitida_por' => $jefe->id_usuario,
        ]);
    }

    public function test_certificate_cannot_be_issued_before_the_project_reaches_finalization(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área temprana QA-69']);
        $estudiante = Estudiante::create([
            'due' => 'QA69-002',
            'nombre_completo' => 'Estudiante temprano QA-69',
        ]);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 96902,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-29',
            'titulo' => 'Proyecto temprano QA-69',
            'tutor' => 'Tutor sintético QA-69',
            'subcoordinador' => 'Subcoordinador sintético QA-69',
            'ubicacion' => 'Ubicación sintética QA-69',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'inscripcion',
            'estado_expediente' => 'en_tramite',
        ]);
        $proyecto->estudiantes()->attach($estudiante->id_estudiante);

        Sanctum::actingAs($jefe);
        $this->postJson('/api/v1/ups/certificaciones', [
            'proyecto_id' => $proyecto->id_proyecto,
            'estudiante_id' => $estudiante->id_estudiante,
            'folio' => 'QA-69-96902',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('certificaciones', 0);
    }
}
