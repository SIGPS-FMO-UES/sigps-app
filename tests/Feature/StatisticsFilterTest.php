<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StatisticsFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_statistics_count_projects_by_year_month_day_range_and_area_including_empty_results(): void
    {
        $role = Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create([
            'name' => 'estadisticas.consultar',
            'guard_name' => 'web',
        ]));

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $this->actingAs($auxiliar);
        $hoy = Carbon::parse('2026-11-29 17:00:00');
        $this->travelTo($hoy);

        $areaA = AreaConocimiento::create(['nombre' => 'Área estadística A QA-23']);
        $areaB = AreaConocimiento::create(['nombre' => 'Área estadística B QA-23']);
        $proyectos = [
            ['numero' => 902301, 'fecha' => '2026-11-05', 'area' => $areaA],
            ['numero' => 902302, 'fecha' => '2026-11-29', 'area' => $areaA],
            ['numero' => 902303, 'fecha' => '2025-11-29', 'area' => $areaB],
            ['numero' => 902304, 'fecha' => '2026-12-01', 'area' => $areaB],
        ];

        foreach ($proyectos as $indice => $datos) {
            Proyecto::create([
                'numero_proyecto' => $datos['numero'],
                'creado_por' => $auxiliar->id_usuario,
                'fecha_inicio' => $datos['fecha'],
                'titulo' => 'Proyecto estadístico QA-23 '.($indice + 1),
                'tutor' => 'Tutor sintético QA-23',
                'subcoordinador' => 'Subcoordinador sintético QA-23',
                'ubicacion' => 'Ubicación sintética QA-23',
                'area_de_conocimiento' => $datos['area']->id_area_conocimiento,
                'fase_actual' => 'inscripcion',
                'estado_expediente' => 'en_tramite',
            ]);
        }

        $this->get(route('ups.estadisticas.index', [
            'periodo' => '2026',
            'area_id' => $areaA->id_area_conocimiento,
        ]))
            ->assertOk()
            ->assertViewHas('totalProyectos', 2);

        $this->get(route('ups.estadisticas.index', ['periodo' => '2025']))
            ->assertOk()
            ->assertViewHas('totalProyectos', 1);

        $this->get(route('ups.estadisticas.index', ['periodo' => 'mes_actual']))
            ->assertOk()
            ->assertViewHas('totalProyectos', 2);

        $this->get(route('ups.estadisticas.index', [
            'periodo' => 'personalizado',
            'desde' => '2026-11-29',
            'hasta' => '2026-11-29',
        ]))
            ->assertOk()
            ->assertViewHas('totalProyectos', 1);

        $this->get(route('ups.estadisticas.index', [
            'periodo' => 'personalizado',
            'desde' => '2026-11-01',
            'hasta' => '2026-11-30',
            'area_id' => $areaA->id_area_conocimiento,
        ]))
            ->assertOk()
            ->assertViewHas('totalProyectos', 2);

        $this->get(route('ups.estadisticas.index', [
            'periodo' => 'personalizado',
            'desde' => '2030-01-01',
            'hasta' => '2030-12-31',
        ]))
            ->assertOk()
            ->assertViewHas('totalProyectos', 0)
            ->assertViewHas('fases', [
                'inscripcion' => 0,
                'ejecucion' => 0,
                'memoria' => 0,
                'finalizado' => 0,
            ])
            ->assertViewHas('proyectos', fn ($proyectos) => $proyectos->total() === 0);
    }
}
