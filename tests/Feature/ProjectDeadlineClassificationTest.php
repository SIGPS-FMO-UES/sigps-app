<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectDeadlineClassificationTest extends TestCase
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

    public function test_projects_due_today_are_not_misclassified_as_overdue(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 12:00:00'));

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-08']);
        $hoy = now()->startOfDay();

        $proyectos = collect([
            'vencido' => $hoy->copy()->subMonths(3)->subDay(),
            'vence_hoy' => $hoy->copy()->subMonths(3),
            'dentro_del_plazo' => $hoy->copy()->subMonths(3)->addDay(),
        ])->map(function (Carbon $fechaInicio, string $caso) use ($auxiliar, $area): Proyecto {
            return Proyecto::create([
                'numero_proyecto' => match ($caso) {
                    'vencido' => 8001,
                    'vence_hoy' => 8002,
                    default => 8003,
                },
                'creado_por' => $auxiliar->id_usuario,
                'fecha_inicio' => $fechaInicio->toDateString(),
                'titulo' => "Proyecto sintético QA-08 {$caso}",
                'tutor' => 'Tutor sintético QA-08',
                'subcoordinador' => 'Subcoordinador sintético QA-08',
                'ubicacion' => 'Ubicación sintética QA-08',
                'area_de_conocimiento' => $area->id_area_conocimiento,
            ]);
        });

        $this->assertSame('urgente', $proyectos['vencido']->semaforoOperativo()['nivel']);
        $this->assertSame('al_dia', $proyectos['vence_hoy']->semaforoOperativo()['nivel']);
        $this->assertSame('Vence hoy', $proyectos['vence_hoy']->semaforoOperativo()['plazo_humano']);
        $this->assertSame('al_dia', $proyectos['dentro_del_plazo']->semaforoOperativo()['nivel']);

        $this->actingAs($auxiliar)
            ->get(route('ups.proyectos.index', ['triaje' => 'urgentes']))
            ->assertOk()
            ->assertViewHas('proyectos', function ($paginador) use ($proyectos): bool {
                $ids = $paginador->getCollection()->modelKeys();

                return in_array($proyectos['vencido']->id_proyecto, $ids, true)
                    && ! in_array($proyectos['vence_hoy']->id_proyecto, $ids, true)
                    && ! in_array($proyectos['dentro_del_plazo']->id_proyecto, $ids, true);
            });

        $this->get(route('ups.proyectos.index', ['triaje' => 'al_dia']))
            ->assertOk()
            ->assertViewHas('proyectos', function ($paginador) use ($proyectos): bool {
                $ids = $paginador->getCollection()->modelKeys();

                return ! in_array($proyectos['vencido']->id_proyecto, $ids, true)
                    && in_array($proyectos['vence_hoy']->id_proyecto, $ids, true)
                    && in_array($proyectos['dentro_del_plazo']->id_proyecto, $ids, true);
            });
    }
}
