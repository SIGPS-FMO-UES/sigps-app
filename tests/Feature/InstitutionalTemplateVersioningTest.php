<?php

namespace Tests\Feature;

use App\Models\Plantilla;
use App\Models\User;
use App\Models\VersionPlantilla;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InstitutionalTemplateVersioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::create(['name' => 'auxiliar_ups', 'guard_name' => 'web']);
        Role::create(['name' => 'jefe_ups', 'guard_name' => 'web']);
    }

    public function test_only_jefatura_can_publish_versions_and_public_catalog_serves_only_the_active_version(): void
    {
        Storage::fake('public');

        $auxiliar = User::factory()->create();
        $auxiliar->assignRole('auxiliar_ups');
        $this->actingAs($auxiliar)
            ->get(route('admin.plantillas.index'))
            ->assertForbidden();

        $this->post(route('admin.plantillas.store'), [
            'nombre' => 'Formato sintético QA-24',
            'descripcion' => 'Versión inicial para la prueba.',
            'tipo' => 'archivo_ejemplo',
            'archivo' => UploadedFile::fake()->create('formato-qa24-v1.pdf', 12, 'application/pdf'),
        ])->assertForbidden();

        $this->assertSame(0, Plantilla::query()->count());

        $jefe = User::factory()->create();
        $jefe->assignRole('jefe_ups');
        $this->actingAs($jefe)
            ->post(route('admin.plantillas.store'), [
                'nombre' => 'Formato sintético QA-24',
                'descripcion' => 'Versión inicial para la prueba.',
                'tipo' => 'archivo_ejemplo',
                'archivo' => UploadedFile::fake()->create('formato-qa24-v1.pdf', 12, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Formato oficial publicado.');

        $plantilla = Plantilla::query()->firstOrFail();
        $versionUno = $plantilla->versionPublicada;
        $this->assertSame(1, $versionUno->numero_version);
        $this->assertTrue($versionUno->publicada);
        Storage::disk('public')->assertExists($versionUno->ruta_archivo);

        $this->get(route('formatos.index'))
            ->assertOk()
            ->assertSee('Formato sintético QA-24')
            ->assertSee('Versión 1');

        $this->get(route('plantillas.descargar', $plantilla->id_plantilla))
            ->assertOk()
            ->assertDownload('formato-qa24-v1.pdf');

        $this->put(route('admin.plantillas.update', $plantilla->id_plantilla), [
            'nombre' => 'Formato sintético QA-24 actualizado',
            'descripcion' => 'Versión vigente para la prueba.',
            'tipo' => 'archivo_ejemplo',
            'archivo' => UploadedFile::fake()->create('formato-qa24-v2.pdf', 14, 'application/pdf'),
        ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Plantilla actualizada.');

        $this->assertSame(2, VersionPlantilla::query()->where('id_plantilla', $plantilla->id_plantilla)->count());
        $this->assertFalse($versionUno->fresh()->publicada);
        $versionDos = $plantilla->fresh()->versionPublicada;
        $this->assertSame(2, $versionDos->numero_version);
        $this->assertTrue($versionDos->publicada);
        Storage::disk('public')->assertExists($versionUno->ruta_archivo);
        Storage::disk('public')->assertExists($versionDos->ruta_archivo);

        $this->get(route('formatos.index'))
            ->assertOk()
            ->assertSee('Formato sintético QA-24 actualizado')
            ->assertSee('Versión 2')
            ->assertDontSee('Versión 1');

        $this->get(route('plantillas.descargar', $plantilla->id_plantilla))
            ->assertOk()
            ->assertDownload('formato-qa24-v2.pdf');

        $this->actingAs($jefe)
            ->patch(route('admin.plantillas.estado', $plantilla->id_plantilla))
            ->assertRedirect()
            ->assertSessionHas('success', 'Disponibilidad pública actualizada.');

        $this->assertFalse($plantilla->fresh()->activa);
        $this->get(route('formatos.index'))
            ->assertOk()
            ->assertDontSee('Formato sintético QA-24 actualizado');
        $this->get(route('plantillas.descargar', $plantilla->id_plantilla))
            ->assertNotFound();
    }
}
