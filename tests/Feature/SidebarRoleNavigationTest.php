<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SidebarRoleNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_auxiliar_sees_ups_navigation_but_cannot_open_admin_route(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $this->actingAs($auxiliar);

        $this->get(route('ups.estudiantes.index'))
            ->assertOk()
            ->assertSee('aria-label="Navegación principal"', false)
            ->assertSee('aria-label="Módulos UPS"', false)
            ->assertSee('class="nav-item active"', false)
            ->assertSee(route('ups.estudiantes.index', [], false), false)
            ->assertDontSee(route('admin.usuarios.index', [], false), false)
            ->assertDontSeeText('Administración');

        $this->get(route('admin.usuarios.index'))->assertForbidden();
    }

    public function test_jefe_sees_admin_navigation_and_can_open_user_management(): void
    {
        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $this->actingAs($jefe);

        $this->get(route('ups.estudiantes.index'))
            ->assertOk()
            ->assertSeeText('Administración')
            ->assertSee(route('admin.usuarios.index', [], false), false);

        $this->get(route('admin.usuarios.index'))->assertOk();
    }

    public function test_project_navigation_marks_the_active_item_and_contains_mobile_rules(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $this->actingAs($auxiliar);

        $response = $this->get(route('ups.proyectos.index'));

        $response
            ->assertOk()
            ->assertSee('class="nav-group"', false)
            ->assertSee('class="nav-child active"', false)
            ->assertSee(route('ups.proyectos.index', [], false), false)
            ->assertSee('class="sidebar-toggle"', false)
            ->assertSee('@media (max-width: 650px)', false)
            ->assertSee('.nav-item span', false);

        $this->assertMatchesRegularExpression(
            '/<details\b[^>]*class="nav-group"[^>]*\bopen\b[^>]*>/',
            $response->getContent()
        );

    }
}
