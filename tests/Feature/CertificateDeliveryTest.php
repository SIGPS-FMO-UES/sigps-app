<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Certificacion;
use App\Models\Estudiante;
use App\Models\LogAccion;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CertificateDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create([
            'name' => 'certificaciones.registrar_entrega',
            'guard_name' => 'web',
        ]));
    }

    public function test_delivery_is_recorded_once_and_repeating_a_different_delivery_is_rejected(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        Sanctum::actingAs($auxiliar);

        $area = AreaConocimiento::create(['nombre' => 'Área sintética QA-22']);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 9022,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-16',
            'titulo' => 'Proyecto sintético QA-22',
            'tutor' => 'Tutor sintético QA-22',
            'subcoordinador' => 'Subcoordinador sintético QA-22',
            'ubicacion' => 'Ubicación sintética QA-22',
            'area_de_conocimiento' => $area->id_area_conocimiento,
        ]);
        $estudiante = Estudiante::create([
            'due' => 'QA-22-EST',
            'nombre_completo' => 'Estudiante sintético QA-22',
        ]);
        $proyecto->estudiantes()->attach($estudiante->id_estudiante);
        $certificacion = Certificacion::create([
            'proyecto_id' => $proyecto->id_proyecto,
            'estudiante_id' => $estudiante->id_estudiante,
            'folio' => 'QA-22-9022',
            'fecha_emision' => '2026-11-16 10:00:00',
            'emitida_por' => $auxiliar->id_usuario,
        ]);
        $rutaEntrega = "/api/v1/ups/certificaciones/{$certificacion->id_certificacion}/entrega";
        $datosEntrega = [
            'fecha_entrega' => '2026-11-29',
            'firma_receptor' => 'Estudiante sintético QA-22',
        ];

        $this->postJson($rutaEntrega, $datosEntrega)
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.fecha_entrega', '2026-11-29')
            ->assertJsonPath('data.firma_receptor', 'Estudiante sintético QA-22');

        $this->assertDatabaseHas('certificaciones', [
            'id_certificacion' => $certificacion->id_certificacion,
            'firma_receptor' => 'Estudiante sintético QA-22',
            'entregada_por' => $auxiliar->id_usuario,
        ]);
        $this->assertSame('2026-11-29', $certificacion->fresh()->fecha_entrega->toDateString());
        $this->assertSame(1, Certificacion::query()->where('proyecto_id', $proyecto->id_proyecto)->count());
        $this->assertSame(1, LogAccion::query()->where('accion', 'like', 'API: Entrega física de certificación%')->count());

        $this->postJson($rutaEntrega, $datosEntrega)
            ->assertOk()
            ->assertJsonPath('data.fecha_entrega', '2026-11-29');

        $this->assertSame(1, Certificacion::query()->where('proyecto_id', $proyecto->id_proyecto)->count());
        $this->assertSame(1, LogAccion::query()->where('accion', 'like', 'API: Entrega física de certificación%')->count());

        $this->postJson($rutaEntrega, [
            'fecha_entrega' => '2026-11-30',
            'firma_receptor' => 'Firma diferente QA-22',
        ])->assertStatus(409);

        $this->assertSame('2026-11-29', $certificacion->fresh()->fecha_entrega->toDateString());
        $this->assertSame('Estudiante sintético QA-22', $certificacion->fresh()->firma_receptor);
        $this->assertSame(1, LogAccion::query()->where('accion', 'like', 'API: Entrega física de certificación%')->count());
    }
}
