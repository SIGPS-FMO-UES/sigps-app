<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\HistorialFaseProyecto;
use App\Models\ProcesoExtraordinario;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectExtensionAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        $jefeRole = Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
        $permiso = Permission::create(['name' => 'prorrogas.resolver', 'guard_name' => 'web']);
        $jefeRole->givePermissionTo($permiso);
    }

    public function test_extension_requires_permission_and_authorization_before_changing_project_deadline(): void
    {
        $fechaEvento = Carbon::parse('2026-11-29 17:17:40');
        $this->travelTo($fechaEvento);

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-17']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9017,
            'creado_por' => $jefe->id_usuario,
            'fecha_inicio' => '2026-01-01',
            'fecha_final' => '2026-12-01',
            'titulo' => 'Proyecto sintético QA-17',
            'tutor' => 'Tutor sintético QA-17',
            'subcoordinador' => 'Subcoordinador sintético QA-17',
            'ubicacion' => 'Ubicación sintética QA-17',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'anteproyecto',
            'estado_expediente' => 'en_tramite',
        ]);
        $rutaProyecto = route('ups.proyectos.show', $proyecto->id_proyecto);
        $rutaProrroga = route('ups.proyectos.prorroga.store', $proyecto->id_proyecto);

        $this->actingAs($auxiliar)
            ->post($rutaProrroga, [
                'fecha_nueva' => '2027-01-15',
                'autorizacion' => 'RES-UPS-QA17-2026-001',
            ])
            ->assertForbidden();

        $this->assertSame('2026-12-01', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseCount('procesos_extraordinarios', 0);
        $this->assertDatabaseCount('historial_fases_proyecto', 0);

        $this->actingAs($jefe)
            ->from($rutaProyecto)
            ->post($rutaProrroga, [
                'fecha_nueva' => '2027-01-15',
                'autorizacion' => '',
            ])
            ->assertRedirect($rutaProyecto)
            ->assertSessionHasErrors('autorizacion');

        $this->assertSame('2026-12-01', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseCount('procesos_extraordinarios', 0);

        $autorizacion = 'RES-UPS-QA17-2026-001';
        $this->post($rutaProrroga, [
            'fecha_nueva' => '2027-01-15',
            'autorizacion' => $autorizacion,
            'motivo' => 'Prórroga autorizada para concluir las actividades del proyecto.',
        ])
            ->assertRedirect($rutaProyecto)
            ->assertSessionHas('success', 'La prórroga y su autorización quedaron registradas.');

        $this->assertSame('2027-01-15', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseHas('procesos_extraordinarios', [
            'proyecto_id' => $proyecto->id_proyecto,
            'tipo' => 'prorroga',
            'autorizacion' => $autorizacion,
            'estado' => 'aprobada',
            'registrado_por' => $jefe->id_usuario,
            'resuelto_por' => $jefe->id_usuario,
        ]);

        $proceso = ProcesoExtraordinario::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->where('tipo', 'prorroga')
            ->firstOrFail();
        $this->assertSame('2026-12-01', $proceso->fecha_anterior->toDateString());
        $this->assertSame('2027-01-15', $proceso->fecha_nueva->toDateString());
        $this->assertSame($autorizacion, $proceso->resolucion);
        $this->assertSame($fechaEvento->toDateTimeString(), $proceso->resuelto_at->toDateTimeString());
        $this->assertDatabaseHas('historial_fases_proyecto', [
            'proyecto_id' => $proyecto->id_proyecto,
            'fase' => 'anteproyecto',
            'evento' => 'prorroga_registrada',
            'observaciones' => "Nueva fecha: 2027-01-15. Autorización: {$autorizacion}",
            'usuario_id' => $jefe->id_usuario,
        ]);

        $historial = HistorialFaseProyecto::query()
            ->where('proyecto_id', $proyecto->id_proyecto)
            ->where('evento', 'prorroga_registrada')
            ->firstOrFail();
        $this->assertSame($fechaEvento->toDateTimeString(), $historial->created_at->toDateTimeString());
    }
}
