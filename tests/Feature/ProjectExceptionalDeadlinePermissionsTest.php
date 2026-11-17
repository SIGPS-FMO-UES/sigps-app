<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProjectExceptionalDeadlinePermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_auxiliar_cannot_request_extension_or_change_deadline(): void
    {
        $jefe = User::factory()->create();
        $proyecto = $this->createProject($jefe);
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');

        $this->actingAs($auxiliar)
            ->post(route('ups.proyectos.ampliar', $proyecto->id_proyecto), [
                'fecha_nueva' => '2027-01-15',
                'motivo' => 'Se solicita ampliar el plazo del proyecto.',
            ])
            ->assertForbidden();

        $this->assertSame('2026-12-01', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseCount('procesos_extraordinarios', 0);
    }

    #[DataProvider('invalidNewDates')]
    public function test_extension_rejects_a_date_not_after_the_current_deadline(string $fechaNueva): void
    {
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $proyecto = $this->createProject($jefe);
        $rutaProyecto = route('ups.proyectos.show', $proyecto->id_proyecto);

        $this->actingAs($jefe)
            ->from($rutaProyecto)
            ->post(route('ups.proyectos.ampliar', $proyecto->id_proyecto), [
                'fecha_nueva' => $fechaNueva,
                'motivo' => 'Se solicita ampliar el plazo del proyecto.',
            ])
            ->assertRedirect($rutaProyecto)
            ->assertSessionHasErrors('fecha_nueva');

        $this->assertSame('2026-12-01', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseCount('procesos_extraordinarios', 0);
    }

    public static function invalidNewDates(): array
    {
        return [
            'same as current deadline' => ['2026-12-01'],
            'before current deadline' => ['2026-11-30'],
        ];
    }

    public function test_closed_project_rejects_extension_without_recording_a_request(): void
    {
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $proyecto = $this->createProject($jefe, 'cancelado');

        $this->actingAs($jefe)
            ->post(route('ups.proyectos.ampliar', $proyecto->id_proyecto), [
                'fecha_nueva' => '2027-01-15',
                'motivo' => 'Se solicita ampliar el plazo del proyecto.',
            ])
            ->assertStatus(409);

        $this->assertSame('2026-12-01', $proyecto->fresh()->fecha_final->toDateString());
        $this->assertDatabaseCount('procesos_extraordinarios', 0);
    }

    private function createProject(User $creador, string $estado = 'en_tramite'): Proyecto
    {
        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-29']);

        return Proyecto::create([
            'numero_proyecto' => 9029,
            'creado_por' => $creador->id_usuario,
            'fecha_inicio' => '2026-01-01',
            'fecha_final' => '2026-12-01',
            'titulo' => 'Proyecto sintético QA-29',
            'tutor' => 'Tutor sintético QA-29',
            'subcoordinador' => 'Subcoordinador sintético QA-29',
            'ubicacion' => 'Ubicación sintética QA-29',
            'area_de_conocimiento' => $area->id_area_conocimiento,
            'fase_actual' => 'anteproyecto',
            'estado_expediente' => $estado,
        ]);
    }
}
