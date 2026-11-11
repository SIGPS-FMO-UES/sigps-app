<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    public function test_auxiliar_cannot_access_user_administration(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');

        $this->actingAs($auxiliar)
            ->get(route('admin.usuarios.index'))
            ->assertForbidden();
    }

    public function test_jefatura_can_manage_accounts_and_disabled_users_cannot_sign_in(): void
    {
        $jefatura = User::factory()->create();
        $jefatura->assignRole('jefe_ups');

        $this->actingAs($jefatura)
            ->post(route('admin.usuarios.store'), [
                'nombre_usuario' => 'qa-02-auxiliar',
                'nombre_completo' => 'Auxiliar sintético QA-02',
                'email' => 'qa-02-auxiliar@example.test',
                'password' => 'clave-sintetica-qa-02',
                'password_confirmation' => 'clave-sintetica-qa-02',
                'rol' => 'auxiliar_ups',
                'activo' => true,
            ])
            ->assertRedirect(route('admin.usuarios.index'));

        $usuario = User::query()->where('nombre_usuario', 'qa-02-auxiliar')->firstOrFail();
        $this->assertTrue($usuario->hasRole('auxiliar_ups'));

        $this->get(route('admin.usuarios.edit', $usuario->id_usuario))
            ->assertOk()
            ->assertSee('Auxiliar sintético QA-02');

        $this->put(route('admin.usuarios.update', $usuario->id_usuario), [
            'nombre_usuario' => 'qa-02-auxiliar',
            'nombre_completo' => 'Auxiliar actualizado QA-02',
            'email' => 'qa-02-auxiliar@example.test',
            'password' => '',
            'password_confirmation' => '',
            'rol' => 'auxiliar_ups',
            'activo' => true,
        ])
            ->assertRedirect(route('admin.usuarios.index'));

        $this->assertDatabaseHas('usuarios', [
            'id_usuario' => $usuario->id_usuario,
            'nombre_completo' => 'Auxiliar actualizado QA-02',
            'activo' => true,
        ]);

        $this->put(route('admin.usuarios.cambiarEstado', $usuario->id_usuario), [
            'activo' => false,
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('usuarios', [
            'id_usuario' => $usuario->id_usuario,
            'activo' => false,
        ]);

        $this->post(route('logout'));
        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'login' => 'qa-02-auxiliar',
                'password' => 'clave-sintetica-qa-02',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }
}
