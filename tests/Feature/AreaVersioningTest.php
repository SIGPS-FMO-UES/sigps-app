<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AreaVersioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_area_changes_update_historical_projects_only_when_retroactive_scope_is_selected(): void
    {
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $areaRetroactiva = AreaConocimiento::create([
            'nombre' => 'Área retroactiva original QA-21',
            'detalles' => 'Descripción original retroactiva.',
        ]);
        $areaFutura = AreaConocimiento::create([
            'nombre' => 'Área futura original QA-21',
            'detalles' => 'Descripción original futura.',
        ]);
        $datosProyecto = [
            'creado_por' => $jefe->id_usuario,
            'fecha_inicio' => '2026-01-01',
            'tutor' => 'Tutor sintético QA-21',
            'subcoordinador' => 'Subcoordinador sintético QA-21',
            'ubicacion' => 'Ubicación sintética QA-21',
            'fase_actual' => 'anteproyecto',
            'estado_expediente' => 'en_tramite',
        ];
        $proyectoRetroactivoUno = Proyecto::create($datosProyecto + [
            'numero_proyecto' => 9121,
            'titulo' => 'Proyecto retroactivo uno QA-21',
            'area_de_conocimiento' => $areaRetroactiva->id_area_conocimiento,
        ]);
        $proyectoRetroactivoDos = Proyecto::create($datosProyecto + [
            'numero_proyecto' => 9221,
            'titulo' => 'Proyecto retroactivo dos QA-21',
            'area_de_conocimiento' => $areaRetroactiva->id_area_conocimiento,
        ]);
        $proyectoFuturo = Proyecto::create($datosProyecto + [
            'numero_proyecto' => 9321,
            'titulo' => 'Proyecto histórico QA-21',
            'area_de_conocimiento' => $areaFutura->id_area_conocimiento,
        ]);

        $nombreRetroactivo = 'Área retroactiva actualizada QA-21';
        $this->actingAs($jefe)
            ->put(route('admin.areas.update', $areaRetroactiva->id_area_conocimiento), [
                'nombre' => $nombreRetroactivo,
                'detalles' => 'Descripción actualizada para proyectos existentes.',
                'alcance' => 'retroactivo',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Área actualizada según el alcance seleccionado.');

        $areaRetroactivaActualizada = $areaRetroactiva->fresh();
        $this->assertSame($areaRetroactiva->id_area_conocimiento, $areaRetroactivaActualizada->id_area_conocimiento);
        $this->assertTrue($areaRetroactivaActualizada->activa);
        $this->assertSame($nombreRetroactivo, $proyectoRetroactivoUno->fresh()->areaConocimiento->nombre);
        $this->assertSame($nombreRetroactivo, $proyectoRetroactivoDos->fresh()->areaConocimiento->nombre);
        $this->assertSame($areaRetroactiva->id_area_conocimiento, $proyectoRetroactivoUno->fresh()->area_de_conocimiento);

        $nombreFuturo = 'Área futura renovada QA-21';
        $this->put(route('admin.areas.update', $areaFutura->id_area_conocimiento), [
            'nombre' => $nombreFuturo,
            'detalles' => 'Descripción para proyectos futuros.',
            'alcance' => 'futuro',
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Área actualizada según el alcance seleccionado.');

        $areaFuturaHistorica = $areaFutura->fresh();
        $areaFuturaActiva = AreaConocimiento::query()->where('nombre', $nombreFuturo)->firstOrFail();
        $this->assertFalse($areaFuturaHistorica->activa);
        $this->assertSame('Área futura original QA-21', $areaFuturaHistorica->nombre);
        $this->assertSame('Descripción original futura.', $areaFuturaHistorica->detalles);
        $this->assertTrue($areaFuturaActiva->activa);
        $this->assertNotSame($areaFuturaHistorica->id_area_conocimiento, $areaFuturaActiva->id_area_conocimiento);
        $this->assertSame($areaFuturaHistorica->id_area_conocimiento, $proyectoFuturo->fresh()->area_de_conocimiento);
        $this->assertSame('Área futura original QA-21', $proyectoFuturo->fresh()->areaConocimiento->nombre);

        $this->get(route('ups.proyectos.create'))
            ->assertOk()
            ->assertSee($nombreRetroactivo)
            ->assertSee($nombreFuturo)
            ->assertDontSee('Área futura original QA-21');
    }
}
