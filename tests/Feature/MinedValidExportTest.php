<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Carrera;
use App\Models\Departamento;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MinedValidExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::create([
            'name' => 'estadisticas.exportar',
            'guard_name' => 'web',
        ]));
    }

    public function test_authorized_export_opens_and_preserves_template_headers_and_source_values(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $departamento = Departamento::create(['nombre' => 'Departamento QA-31']);
        $carrera = Carrera::create([
            'codigo' => 'QA31-INF',
            'nombre' => 'Informática QA-31',
            'departamento' => $departamento->id_departamento,
        ]);
        $area = AreaConocimiento::create(['nombre' => 'Área QA-31']);
        $estudiante = Estudiante::create([
            'due' => 'QA31-EST',
            'nombre_completo' => 'Estudiante sintético QA-31',
        ]);
        $estudiante->carreras()->attach($carrera->id_carrera);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 931001,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-17',
            'titulo' => 'Proyecto sintético QA-31',
            'tutor' => 'Tutor sintético QA-31',
            'subcoordinador' => 'Subcoordinador sintético QA-31',
            'ubicacion' => 'Dirección sintética QA-31',
            'area_de_conocimiento' => $area->id_area_conocimiento,
        ]);
        $proyecto->estudiantes()->attach($estudiante->id_estudiante);

        $response = $this->actingAs($auxiliar)->get(route('ups.estadisticas.exportar', [
            'tipo' => 'alumnos_departamento',
            'departamento_id' => $departamento->id_departamento,
        ]));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $contenido = $response->streamedContent();
        $this->assertStringStartsWith('PK', $contenido);
        $this->assertGreaterThan(0, strlen($contenido));

        $rutaTemporal = tempnam(storage_path('app'), 'qa31-');
        $this->assertNotFalse($rutaTemporal);
        $libro = null;

        try {
            $this->assertSame(strlen($contenido), file_put_contents($rutaTemporal, $contenido));
            $libro = IOFactory::load($rutaTemporal);
            $this->assertSame(1, $libro->getSheetCount());

            $hoja = $libro->getSheet(0);
            $this->assertSame('Departamento QA-31', $hoja->getTitle());
            $this->assertSame(['No', 'Nombre', 'Carrera', 'Correo', 'Nombre proyecto', 'Dirección de proyecto'], [
                $hoja->getCell('A1')->getValue(),
                $hoja->getCell('B1')->getValue(),
                $hoja->getCell('C1')->getValue(),
                $hoja->getCell('D1')->getValue(),
                $hoja->getCell('E1')->getValue(),
                $hoja->getCell('F1')->getValue(),
            ]);
            $this->assertSame([1, 'Estudiante sintético QA-31', 'Informática QA-31', 'qa31-est@ues.edu.sv', 'Proyecto sintético QA-31', 'Dirección sintética QA-31'], [
                $hoja->getCell('A2')->getValue(),
                $hoja->getCell('B2')->getValue(),
                $hoja->getCell('C2')->getValue(),
                $hoja->getCell('D2')->getValue(),
                $hoja->getCell('E2')->getValue(),
                $hoja->getCell('F2')->getValue(),
            ]);
        } finally {
            $libro?->disconnectWorksheets();
            if (is_file($rutaTemporal)) {
                unlink($rutaTemporal);
            }
        }

    }
}
