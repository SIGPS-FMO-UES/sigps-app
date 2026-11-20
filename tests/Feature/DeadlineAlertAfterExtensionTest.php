<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DeadlineAlertAfterExtensionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        $jefeRole = Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
        $jefeRole->givePermissionTo(Permission::create([
            'name' => 'prorrogas.resolver',
            'guard_name' => 'web',
        ]));
    }

    public function test_deadline_alert_uses_the_extended_final_date_after_an_authorized_extension(): void
    {
        $ahora = Carbon::parse('2026-11-29 12:00:00');
        $this->travelTo($ahora);

        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-71']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 97101,
            'creado_por' => $jefe->id_usuario,
            'fecha_inicio' => '2025-06-01',
            'fecha_final' => '2026-12-01',
            'titulo' => 'Proyecto sintético QA-71',
            'tutor' => 'Tutor sintético QA-71',
            'subcoordinador' => 'Subcoordinador sintético QA-71',
            'ubicacion' => 'Ubicación sintética QA-71',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'ejecucion',
            'estado_expediente' => 'en_tramite',
        ]);

        Sanctum::actingAs($auxiliar);
        $this->getJson('/api/v1/ups/plazos/alertas')
            ->assertOk()
            ->assertJsonPath('total_alertas', 1)
            ->assertJsonPath('data.0.id_proyecto', $proyecto->id_proyecto)
            ->assertJsonPath('data.0.fecha_vencimiento', '2026-12-01')
            ->assertJsonPath('data.0.nivel_alerta', 'advertencia');

        $this->actingAs($jefe)
            ->post(route('ups.proyectos.prorroga.store', $proyecto->id_proyecto), [
                'fecha_nueva' => '2027-01-15',
                'autorizacion' => 'RES-QA71-2026-001',
                'motivo' => 'Extensión autorizada para completar el proyecto.',
            ])
            ->assertRedirect(route('ups.proyectos.show', $proyecto->id_proyecto))
            ->assertSessionHas('success', 'La prórroga y su autorización quedaron registradas.');

        $this->assertSame('2027-01-15', $proyecto->fresh()->fecha_final->toDateString());

        Sanctum::actingAs($auxiliar);
        $this->getJson('/api/v1/ups/plazos/alertas')
            ->assertOk()
            ->assertJsonPath('total_alertas', 1)
            ->assertJsonPath('data.0.id_proyecto', $proyecto->id_proyecto)
            ->assertJsonPath('data.0.fecha_vencimiento', '2027-01-15')
            ->assertJsonPath('data.0.nivel_alerta', 'advertencia')
            ->assertJsonPath('data.0.dias_para_vencimiento', 46);
    }
}
