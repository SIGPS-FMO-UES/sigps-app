<?php

namespace Tests\Feature;

use App\Models\AreaConocimiento;
use App\Models\Estudiante;
use App\Models\Proyecto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MinedSpecialDataExportTest extends TestCase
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

    public function test_area_export_preserves_special_characters_and_leaves_missing_career_blank(): void
    {
        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $area = AreaConocimiento::create(['nombre' => 'QA-32 Diseño & Gestión']);
        $estudiante = Estudiante::create([
            'due' => 'QA32-Ñ-002',
            'nombre_completo' => 'Estudiante Niño & Niña – QA-32',
        ]);
        $proyecto = Proyecto::create([
            'numero_proyecto' => 932001,
            'creado_por' => $auxiliar->id_usuario,
            'fecha_inicio' => '2026-11-17',
            'titulo' => 'Proyecto "Acción" <QA-32>',
            'tutor' => 'Tutor sintético QA-32',
            'subcoordinador' => 'Subcoordinador sintético QA-32',
            'ubicacion' => 'Calle #5, Barrio "Los Pinos" & Centro',
            'area_de_conocimiento' => $area->id_area_conocimiento,
        ]);
        $proyecto->estudiantes()->attach($estudiante->id_estudiante);

        $response = $this->actingAs($auxiliar)->get(route('ups.estadisticas.exportar', [
            'tipo' => 'alumnos_area',
            'area_id' => $area->id_area_conocimiento,
        ]));

        $response
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $contenido = $response->streamedContent();
        $this->assertStringStartsWith('PK', $contenido);

        $rutaTemporal = tempnam(storage_path('app'), 'qa32-');
        $this->assertNotFalse($rutaTemporal);
        $libro = null;

        try {
            $this->assertSame(strlen($contenido), file_put_contents($rutaTemporal, $contenido));
            $libro = IOFactory::load($rutaTemporal);
            $this->assertSame(1, $libro->getSheetCount());

            $hoja = $libro->getSheet(0);
            $this->assertSame('QA-32 Diseño & Gestión', $hoja->getTitle());
            $this->assertSame([
                1,
                'Estudiante Niño & Niña – QA-32',
                null,
                'qa32-ñ-002@ues.edu.sv',
                'Proyecto "Acción" <QA-32>',
                'Calle #5, Barrio "Los Pinos" & Centro',
            ], [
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
