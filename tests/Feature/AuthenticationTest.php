<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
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

    public function test_guest_is_redirected_to_login_from_private_dashboard(): void
    {
        $this->get(route('ups.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'login' => 'usuario-inexistente@example.test',
                'password' => 'clave-sintetica-invalida',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_valid_user_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->create([
            'nombre_usuario' => 'qa-01-user',
            'password' => 'clave-sintetica-qa-01',
        ]);
        $user->assignRole('auxiliar_ups');

        $this->post(route('login.attempt'), [
            'login' => 'qa-01-user',
            'password' => 'clave-sintetica-qa-01',
        ])
            ->assertRedirect(route('ups.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('ups.dashboard'))
            ->assertOk()
            ->assertSee($user->nombre_completo);
    }
}
