<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * QA-INT-01: valida autenticación y acceso al dashboard de UPS.
 * Ejecución pendiente; registrar resultado y evidencia por cada versión probada.
 */
final class QAInt01AuthenticationTest extends TestCase
{
    use DatabaseTransactions;

    private User $jefatura;

    private string $password;

    protected function setUp(): void
    {
        parent::setUp();

        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', DB::connection()->getDriverName());
        self::assertSame('walter_qa', DB::connection()->getDatabaseName());
        self::assertSame('postgres', config('database.connections.pgsql.host'));

        $this->seed(RoleAndPermissionSeeder::class);
        $this->password = Str::random(28);
        $this->jefatura = User::create([
            'nombre_usuario' => 'qa_jefatura',
            'nombre_completo' => 'Cuenta Sintética QA jefatura',
            'email' => 'jefatura@example.test',
            'password' => $this->password,
            'activo' => true,
        ]);
        $this->jefatura->assignRole('jefe_ups');
    }

    #[Test]
    public function qa_int_01_autenticacion(): void
    {
        $this->get('/ups/dashboard')->assertRedirect('/login');

        $this->from('/login')->post('/login', [
            'login' => $this->jefatura->nombre_usuario,
            'password' => Str::random(28),
        ])->assertRedirect('/login')->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->post('/login', [
            'login' => $this->jefatura->nombre_usuario,
            'password' => $this->password,
        ])->assertRedirect('/ups/dashboard');
        $this->assertAuthenticatedAs($this->jefatura);
        $this->get('/ups/dashboard')->assertOk();
    }
}
