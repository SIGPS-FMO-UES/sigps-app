<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentSearchFiltersTest extends TestCase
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

    public function test_student_directory_filters_individually_and_in_combination(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');

        $areaObjetivo = AreaConocimiento::create([
            'nombre' => 'Área sintética QA-04 objetivo',
        ]);
        $areaAlterna = AreaConocimiento::create([
            'nombre' => 'Área sintética QA-04 alterna',
        ]);

        $crearEstudiante = static function (string $due, string $nombre, string $fecha): Estudiante {
            $estudiante = Estudiante::create([
                'due' => $due,
                'nombre_completo' => $nombre,
            ]);
            $estudiante->forceFill([
                'created_at' => Carbon::parse($fecha),
            ])->save();

            return $estudiante;
        };

        $estudianteObjetivo = $crearEstudiante('QA04-001', 'Ana QA04 Objetivo', '2026-11-11 09:00:00');
        $estudianteOtraFecha = $crearEstudiante('QA04-002', 'Ana QA04 Otra fecha', '2026-11-12 09:00:00');
        $estudianteOtraArea = $crearEstudiante('QA04-003', 'Ana QA04 Otra área', '2026-11-11 09:00:00');
        $crearEstudiante('QA04-004', 'Beatriz QA04 Sin coincidencia', '2026-11-13 09:00:00');

        $proyectoObjetivo = Proyecto::create([
            'numero_proyecto' => 4001,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-01',
            'titulo' => 'Proyecto sintético QA-04 objetivo',
            'tutor' => 'Tutor sintético QA-04',
            'subcoordinador' => 'Subcoordinador sintético QA-04',
            'ubicacion' => 'Ubicación sintética QA-04',
            'area_de_conocimiento' => $areaObjetivo->id_area_conocimiento,
        ]);
        $proyectoAlterno = Proyecto::create([
            'numero_proyecto' => 4002,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-01',
            'titulo' => 'Proyecto sintético QA-04 alterno',
            'tutor' => 'Tutor sintético QA-04',
            'subcoordinador' => 'Subcoordinador sintético QA-04',
            'ubicacion' => 'Ubicación sintética QA-04',
            'area_de_conocimiento' => $areaAlterna->id_area_conocimiento,
        ]);

        $estudianteObjetivo->proyectos()->attach($proyectoObjetivo->id_proyecto);
        $estudianteOtraFecha->proyectos()->attach($proyectoObjetivo->id_proyecto);
        $estudianteOtraArea->proyectos()->attach($proyectoAlterno->id_proyecto);

        $this->actingAs($auxiliar)
            ->get(route('ups.estudiantes.index', ['search' => 'QA04-001']))
            ->assertOk()
            ->assertSeeText('Ana QA04 Objetivo')
            ->assertDontSeeText('Ana QA04 Otra fecha');

        $this->get(route('ups.estudiantes.index', ['search' => 'Ana QA04 Objetivo']))
            ->assertOk()
            ->assertSeeText('QA04-001')
            ->assertDontSeeText('QA04-002');

        $this->get(route('ups.estudiantes.index', ['fecha' => '2026-11-11']))
            ->assertOk()
            ->assertSeeText('QA04-001')
            ->assertSeeText('QA04-003')
            ->assertDontSeeText('QA04-002');

        $this->get(route('ups.estudiantes.index', ['area_id' => $areaObjetivo->id_area_conocimiento]))
            ->assertOk()
            ->assertSeeText('QA04-001')
            ->assertSeeText('QA04-002')
            ->assertDontSeeText('QA04-003');

        $this->get(route('ups.estudiantes.index', [
            'search' => 'QA04-001',
            'fecha' => '2026-11-11',
            'area_id' => $areaObjetivo->id_area_conocimiento,
        ]))
            ->assertOk()
            ->assertSeeText('Ana QA04 Objetivo')
            ->assertDontSeeText('QA04-002')
            ->assertDontSeeText('QA04-003');

        $this->get(route('ups.estudiantes.index', [
            'search' => 'QA04-001',
            'fecha' => '2026-11-12',
            'area_id' => $areaObjetivo->id_area_conocimiento,
        ]))
            ->assertOk()
            ->assertSeeText('No se encontraron estudiantes')
            ->assertSeeText('No hay resultados que coincidan con los criterios de búsqueda')
            ->assertDontSeeText('Ana QA04 Objetivo');
    }
}
