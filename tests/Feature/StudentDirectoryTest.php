<?php

namespace Tests\Feature;

use App\Models\Estudiante;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentDirectoryTest extends TestCase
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

    public function test_student_list_detail_search_and_empty_results(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');

        $estudiante = Estudiante::create([
            'due' => 'E-001',
            'nombre_completo' => 'Estudiante Sintético E-001',
        ]);
        Estudiante::create([
            'due' => 'E-002',
            'nombre_completo' => 'Estudiante Sintético E-002',
        ]);

        $this->actingAs($auxiliar)
            ->get(route('ups.estudiantes.index'))
            ->assertOk()
            ->assertSeeText('E-001')
            ->assertSeeText('Estudiante Sintético E-001')
            ->assertSeeText('E-002');

        $this->get(route('ups.estudiantes.index', ['search' => 'E-001']))
            ->assertOk()
            ->assertSeeText('E-001')
            ->assertSeeText('Estudiante Sintético E-001')
            ->assertDontSeeText('Estudiante Sintético E-002');

        $this->get(route('ups.estudiantes.show', $estudiante->id_estudiante))
            ->assertOk()
            ->assertSeeText('Estudiante Sintético E-001')
            ->assertSeeText('Carnet E-001');

        $this->get(route('ups.estudiantes.index', ['search' => 'NO-EXISTE']))
            ->assertOk()
            ->assertSeeText('No se encontraron estudiantes')
            ->assertSeeText('No hay resultados que coincidan con los criterios de búsqueda')
            ->assertDontSeeText('Estudiante Sintético E-001');
    }
}
