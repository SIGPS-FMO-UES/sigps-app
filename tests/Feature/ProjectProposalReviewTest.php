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

class ProjectProposalReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create([
            'name' => 'auxiliar_ups',
            'guard_name' => 'web',
        ]);
        Role::create([
            'name' => 'jefe_ups',
            'guard_name' => 'web',
        ]);
    }

    public function test_proposal_review_records_decisions_and_only_approved_proposals_can_advance(): void
    {
        Storage::fake('expedientes_ups');
        $fechaRevision = Carbon::parse('2026-11-29 12:00:00');
        $this->travelTo($fechaRevision);

        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-10']);
        $proyectoRechazado = $this->crearProyecto($jefe, $area, 9010);

        $this->actingAs($jefe)
            ->get(route('ups.proyectos.show', $proyectoRechazado->id_proyecto))
            ->assertOk()
            ->assertSee('Estado de revisión:')
            ->assertSee('Aprobar anteproyecto')
            ->assertSee('Rechazar anteproyecto');

        $this->actingAs($jefe)
            ->from(route('ups.proyectos.show', $proyectoRechazado->id_proyecto))
            ->post(route('ups.proyectos.admitirFase', $proyectoRechazado->id_proyecto), [
                'decision' => 'rechazar',
            ])
            ->assertSessionHasErrors('observaciones');

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyectoRechazado->id_proyecto,
            'fase_actual' => 'anteproyecto',
            'estado_anteproyecto' => 'pendiente',
        ]);

        $observacionRechazo = 'Ajustar el objetivo general antes de continuar.';
        $this->post(route('ups.proyectos.admitirFase', $proyectoRechazado->id_proyecto), [
            'decision' => 'rechazar',
            'observaciones' => $observacionRechazo,
        ])->assertRedirect()
            ->assertSessionHas('success', 'El anteproyecto fue rechazado y la observación quedó registrada.');

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyectoRechazado->id_proyecto,
            'fase_actual' => 'anteproyecto',
            'estado_anteproyecto' => 'rechazado',
        ]);

        $historialRechazo = HistorialFaseProyecto::query()
            ->where('proyecto_id', $proyectoRechazado->id_proyecto)
            ->firstOrFail();
        $this->assertSame('anteproyecto_rechazado', $historialRechazo->evento);
        $this->assertSame($observacionRechazo, $historialRechazo->observaciones);
        $this->assertSame($jefe->id_usuario, $historialRechazo->usuario_id);
        $this->assertSame($fechaRevision->toDateTimeString(), $historialRechazo->created_at->toDateTimeString());
        $this->get(route('ups.proyectos.show', $proyectoRechazado->id_proyecto))
            ->assertOk()
            ->assertSee('Rechazado');
        $this->get(route('ups.bandeja.index'))
            ->assertOk()
            ->assertSee('Revisión rechazada');

        $this->post(route('ups.proyectos.admitirFase', $proyectoRechazado->id_proyecto))
            ->assertStatus(422);
        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyectoRechazado->id_proyecto,
            'fase_actual' => 'anteproyecto',
            'estado_anteproyecto' => 'rechazado',
        ]);

        $proyectoAprobado = $this->crearProyecto($jefe, $area, 9011);
        $this->post(route('ups.proyectos.admitirFase', $proyectoAprobado->id_proyecto), [
            'decision' => 'aprobar',
        ])->assertRedirect()
            ->assertSessionHas('success', 'El anteproyecto fue aprobado. La fase podrá avanzar cuando se complete el siguiente paso.');

        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyectoAprobado->id_proyecto,
            'fase_actual' => 'anteproyecto',
            'estado_anteproyecto' => 'aprobado',
        ]);
        $this->get(route('ups.proyectos.show', $proyectoAprobado->id_proyecto))
            ->assertOk()
            ->assertSee('Adjunta el PDF de Avance 50% para poder continuar.');
        $this->post(route('ups.proyectos.admitirFase', $proyectoAprobado->id_proyecto), [
            'decision' => 'rechazar',
            'observaciones' => 'Revisión duplicada no permitida.',
        ])->assertStatus(409);
        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyectoAprobado->id_proyecto,
            'fase_actual' => 'anteproyecto',
            'estado_anteproyecto' => 'aprobado',
        ]);

        $this->post(route('ups.proyectos.documentos.store', $proyectoAprobado->id_proyecto), [
            'fase' => 'avance_50',
            'archivo' => UploadedFile::fake()->create('avance-50-qa10.pdf', 10, 'application/pdf'),
        ])->assertRedirect()
            ->assertSessionHas('success', 'El documento quedó guardado en el expediente privado.');

        $this->get(route('ups.proyectos.show', $proyectoAprobado->id_proyecto))
            ->assertOk()
            ->assertSee('Avanzar a Avance 50%');

        $historialAprobacion = HistorialFaseProyecto::query()
            ->where('proyecto_id', $proyectoAprobado->id_proyecto)
            ->firstOrFail();
        $this->assertSame('anteproyecto_aprobado', $historialAprobacion->evento);
        $this->assertSame($jefe->id_usuario, $historialAprobacion->usuario_id);

        $this->post(route('ups.proyectos.admitirFase', $proyectoAprobado->id_proyecto))
            ->assertRedirect()
            ->assertSessionHas('success', 'La fase fue admitida y quedó registrada en el historial del expediente.');
        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyectoAprobado->id_proyecto,
            'fase_actual' => 'avance_50',
            'estado_anteproyecto' => 'aprobado',
        ]);

        $proyectoAuxiliar = $this->crearProyecto($jefe, $area, 9012);
        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.admitirFase', $proyectoAuxiliar->id_proyecto), [
                'decision' => 'aprobar',
            ])
            ->assertForbidden();
        $this->assertDatabaseHas('proyectos', [
            'id_proyecto' => $proyectoAuxiliar->id_proyecto,
            'fase_actual' => 'anteproyecto',
            'estado_anteproyecto' => 'pendiente',
        ]);
    }

    private function crearProyecto(User $creador, AreaConocimiento $area, int $numero): Proyecto
    {
        return Proyecto::create([
            'numero_proyecto' => $numero,
            'creado_por' => $creador->id_usuario,
            'fecha_inicio' => '2026-11-29',
            'titulo' => "Proyecto sintético QA-10 #{$numero}",
            'tutor' => 'Tutor sintético QA-10',
            'subcoordinador' => 'Subcoordinador sintético QA-10',
            'ubicacion' => 'Ubicación sintética QA-10',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'anteproyecto',
            'estado_expediente' => 'en_tramite',
        ]);
    }
}
