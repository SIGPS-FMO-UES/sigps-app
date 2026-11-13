<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AreaActivationAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_only_jefatura_can_toggle_areas_and_project_forms_list_active_areas(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $areaDesactivable = AreaConocimiento::create(['nombre' => 'Área desactivable QA-20']);
        AreaConocimiento::create(['nombre' => 'Área vigente QA-20']);
        $rutaAdministracion = route('admin.areas.index');
        $rutaEstado = route('admin.areas.estado', $areaDesactivable->id_area_conocimiento);

        $this->actingAs($auxiliar)
            ->get($rutaAdministracion)
            ->assertForbidden();

        $this->patch($rutaEstado)
            ->assertForbidden();

        $this->assertTrue($areaDesactivable->fresh()->activa);

        $this->actingAs($jefe)
            ->patch($rutaEstado)
            ->assertRedirect()
            ->assertSessionHas('success', 'Disponibilidad del área actualizada.');

        $this->assertFalse($areaDesactivable->fresh()->activa);

        $this->get($rutaAdministracion)
            ->assertOk()
            ->assertSee('Área desactivable QA-20')
            ->assertSee('Inactiva / histórica');

        $this->get(route('ups.proyectos.create'))
            ->assertOk()
            ->assertSee('Área vigente QA-20')
            ->assertDontSee('Área desactivable QA-20');

        $this->patch($rutaEstado)
            ->assertRedirect()
            ->assertSessionHas('success', 'Disponibilidad del área actualizada.');

        $this->assertTrue($areaDesactivable->fresh()->activa);

        $this->get(route('ups.proyectos.create'))
            ->assertOk()
            ->assertSee('Área desactivable QA-20')
            ->assertSee('Área vigente QA-20');
    }
}
