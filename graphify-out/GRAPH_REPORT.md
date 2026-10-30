# Graph Report - sigps-app  (2026-11-29)

## Corpus Check
- 147 files · ~67,360 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 886 nodes · 1666 edges · 108 communities (61 shown, 47 thin omitted)
- Extraction: 98% EXTRACTED · 2% INFERRED · 0% AMBIGUOUS · INFERRED: 38 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `ff6797ce`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- composer.json
- scripts
- App\Http\Controllers\Ups\EstadisticasController
- Illuminate\Database\Schema\Blueprint
- ProyectoApiController.php
- package.json
- App\Http\Controllers\Ups\UpsDashboardController
- Illuminate\View\View
- Illuminate\Http\Request
- AppServiceProvider
- Illuminate\Database\Eloquent\Relations\BelongsTo
- CarreraApiController.php
- logging.php
- App\Http\Controllers\Ups\EstudianteController
- console.php
- dev/entrypoint.sh
- docker/entrypoint.sh
- artisan
- EstudianteApiController.php
- ExpedienteRecibidoNotification
- PlantillaController.php
- App\Http\Controllers\Admin\UsuarioController
- ProyectoController
- api.php
- Illuminate\Database\Eloquent\Relations\HasMany
- CertificacionApiController.php
- bootstrap/app.php
- Controller
- App\Models\Proyecto
- EstadisticasExportService.php
- Memoria
- Illuminate\Http\JsonResponse
- Illuminate\Http\Resources\Json\JsonResource
- Illuminate\Http\Resources\Json\AnonymousResourceCollection
- require-dev
- Illuminate\Http\RedirectResponse
- Illuminate\Support\Facades\Schema
- catalogos/index.blade.php
- Carrera
- Illuminate\Database\Migrations\Migration
- EstadisticasController
- UserFactory.php
- FormatoApiController.php
- GestionProrrogasController.php
- App\Http\Controllers\Ups\MemoriaController
- config
- require
- Illuminate\Database\Eloquent\Model
- areas/index.blade.php
- auditoria/index.blade.php
- plantillas/index.blade.php
- usuarios/create.blade.php
- usuarios/edit.blade.php
- usuarios/index.blade.php
- TestCase
- bandeja/index.blade.php
- ProyectoApiController
- estudiantes/create.blade.php
- estudiantes/edit.blade.php
- estudiantes/show.blade.php
- memorias/index.blade.php
- memorias/show.blade.php
- plazos/index.blade.php
- remision.blade.php
- prorrogas/index.blade.php
- expediente.blade.php
- historial.blade.php
- portal.blade.php
- LogAccion
- dashboard.blade.php
- Illuminate\Support\Facades\DB
- App\Http\Controllers\Admin\BitacoraAuditoriaController
- LoginRequest
- 0001_01_01_000002_create_jobs_table.php
- Proyecto
- ProcesoExtraordinario
- 2026_10_14_000005_create_proyectos_tables.php
- Illuminate\Database\Seeder
- psr-4
- 0001_01_01_000001_create_cache_table.php
- 2026_10_14_000002_create_departamentos_and_carreras_tables.php
- sanctum.php
- 2026_10_14_000003_create_estudiantes_tables.php
- 2026_10_14_000006_create_memorias_table.php
- 2026_10_14_000008_create_plantillas_tables.php
- 2026_10_21_000005_create_project_documents_and_extraordinary_processes.php
- 2026_10_21_224046_create_certificaciones_table.php
- autoload-dev
- extra
- {closure#47}

## God Nodes (most connected - your core abstractions)
1. `Controller` - 57 edges
2. `Proyecto` - 44 edges
3. `LogAccion` - 27 edges
4. `ProcesoExtraordinario` - 23 edges
5. `EstadoMemoria` - 19 edges
6. `Estudiante` - 18 edges
7. `Memoria` - 18 edges
8. `MemoriaController` - 17 edges
9. `Carrera` - 16 edges
10. `ProyectoController` - 15 edges

## Surprising Connections (you probably didn't know these)
- `{closure#3}()` --references--> `Estudiante`  [EXTRACTED]
  database/seeders/ProyectoSeeder.php → app/Models/Estudiante.php
- `{closure#5}()` --references--> `Certificacion`  [EXTRACTED]
  app/Http/Controllers/Api/V1/CertificacionApiController.php → app/Models/Certificacion.php
- `{closure#1}()` --references--> `Proyecto`  [EXTRACTED]
  app/Http/Controllers/Api/V1/PlazoApiController.php → app/Models/Proyecto.php
- `{closure#8}()` --references--> `Proyecto`  [EXTRACTED]
  app/Http/Controllers/Api/V1/ProyectoApiController.php → app/Models/Proyecto.php
- `{closure#1}()` --references--> `Proyecto`  [EXTRACTED]
  app/Http/Controllers/Ups/ControlPlazosController.php → app/Models/Proyecto.php

## Import Cycles
- None detected.

## Communities (108 total, 47 thin omitted)

### Community 0 - "composer.json"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 1 - "scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 3 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.21
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}() (+1 more)

### Community 5 - "package.json"
Cohesion: 0.10
Nodes (20): devDependencies, concurrently, laravel-vite-plugin, tailwindcss, @tailwindcss/vite, vite, optionalDependencies, @laravel/multiplex (+12 more)

### Community 7 - "Illuminate\View\View"
Cohesion: 0.15
Nodes (6): App\Http\Controllers\Ups\ControlPlazosController, {closure#1}(), ControlPlazosController, EstudianteController, UpsDashboardController, Illuminate\View\View

### Community 12 - "logging.php"
Cohesion: 0.40
Nodes (4): Monolog\Handler\NullHandler, Monolog\Handler\StreamHandler, Monolog\Handler\SyslogUdpHandler, Monolog\Processor\PsrLogMessageProcessor

### Community 13 - "App\Http\Controllers\Ups\EstudianteController"
Cohesion: 0.12
Nodes (7): App\Http\Controllers\Ups\EstudianteController, {closure#10}(), {closure#11}(), {closure#7}(), {closure#9}(), Estudiante, Illuminate\Database\Eloquent\Relations\BelongsToMany

### Community 28 - "ExpedienteRecibidoNotification"
Cohesion: 0.32
Nodes (4): {closure#2}(), ExpedienteRecibidoNotification, Illuminate\Bus\Queueable, Illuminate\Notifications\Notification

### Community 29 - "PlantillaController.php"
Cohesion: 0.20
Nodes (7): TipoPlantilla, ArchivoEjemplo, Autorellenable, App\Http\Controllers\Admin\PlantillaController, {closure#2}(), {closure#3}(), PlantillaController

### Community 31 - "App\Http\Controllers\Admin\UsuarioController"
Cohesion: 0.14
Nodes (4): App\Http\Controllers\Admin\UsuarioController, {closure#6}(), UsuarioController, User

### Community 32 - "ProyectoController"
Cohesion: 0.23
Nodes (4): ProyectoController, AreaConocimiento, Illuminate\Http\UploadedFile, Proyecto

### Community 33 - "api.php"
Cohesion: 0.20
Nodes (3): IntegracionApiController, ProrrogaApiController, Illuminate\Support\Facades\Route

### Community 34 - "Illuminate\Database\Eloquent\Relations\HasMany"
Cohesion: 0.18
Nodes (7): Usuario, Illuminate\Database\Eloquent\Attributes\Hidden, Illuminate\Database\Eloquent\Relations\HasMany, Illuminate\Foundation\Auth\User, Illuminate\Notifications\Notifiable, Laravel\Sanctum\HasApiTokens, Spatie\Permission\Traits\HasRoles

### Community 35 - "CertificacionApiController.php"
Cohesion: 0.14
Nodes (3): CertificacionApiController, {closure#5}(), CertificacionResource

### Community 36 - "bootstrap/app.php"
Cohesion: 0.15
Nodes (12): EnsureCarreraServiceToken, {closure#1}(), {closure#3}(), {closure#4}(), Closure, Illuminate\Foundation\Application, Illuminate\Foundation\Configuration\Exceptions, Illuminate\Foundation\Configuration\Middleware (+4 more)

### Community 37 - "Controller"
Cohesion: 0.14
Nodes (10): App\Http\Controllers\Admin\CarreraDepartamentoController, AuditoriaApiController, App\Http\Controllers\Auth\LoginController, LoginController, App\Http\Controllers\Auth\ProfileController, ProfileController, Controller, App\Http\Controllers\Ups\NotificacionController (+2 more)

### Community 38 - "App\Models\Proyecto"
Cohesion: 0.20
Nodes (7): Plantilla, App\Models\Proyecto, {closure#1}(), {closure#2}(), Illuminate\Database\Eloquent\Relations\HasOne, Illuminate\Database\Eloquent\SoftDeletes, Illuminate\Support\Carbon

### Community 39 - "EstadisticasExportService.php"
Cohesion: 0.06
Nodes (9): EstadisticasExportService, Illuminate\Support\Collection, PhpOffice\PhpSpreadsheet\IOFactory, PhpOffice\PhpSpreadsheet\Style\Alignment, PhpOffice\PhpSpreadsheet\Style\Border, PhpOffice\PhpSpreadsheet\Worksheet\Worksheet, PhpOffice\PhpSpreadsheet\Writer\Xlsx, RuntimeException (+1 more)

### Community 40 - "Memoria"
Cohesion: 0.20
Nodes (3): {closure#1}(), Memoria, RevisionMemoria

### Community 41 - "Illuminate\Http\JsonResponse"
Cohesion: 0.13
Nodes (7): AuthApiController, EstadisticaApiController, {closure#1}(), PlazoApiController, Illuminate\Http\JsonResponse, Illuminate\Support\Facades\Hash, Illuminate\Validation\ValidationException

### Community 42 - "Illuminate\Http\Resources\Json\JsonResource"
Cohesion: 0.22
Nodes (3): CarreraResource, FormatoResource, Illuminate\Http\Resources\Json\JsonResource

### Community 43 - "Illuminate\Http\Resources\Json\AnonymousResourceCollection"
Cohesion: 0.25
Nodes (3): DepartamentoApiController, DepartamentoResource, Illuminate\Http\Resources\Json\AnonymousResourceCollection

### Community 44 - "require-dev"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 45 - "Illuminate\Http\RedirectResponse"
Cohesion: 0.22
Nodes (5): App\Http\Controllers\Admin\AreaConocimientoController, AreaConocimientoController, {closure#1}(), CarreraDepartamentoController, Illuminate\Http\RedirectResponse

### Community 46 - "Illuminate\Support\Facades\Schema"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#1}(), Illuminate\Support\Facades\Schema

### Community 49 - "Illuminate\Database\Migrations\Migration"
Cohesion: 0.22
Nodes (3): {closure#1}(), {closure#1}(), Illuminate\Database\Migrations\Migration

### Community 50 - "EstadisticasController"
Cohesion: 0.29
Nodes (4): {closure#46}(), {closure#48}(), EstadisticasController, Illuminate\Database\Eloquent\Builder

### Community 51 - "UserFactory.php"
Cohesion: 0.20
Nodes (5): UserFactory, Illuminate\Database\Eloquent\Factories\Factory, Illuminate\Support\Str, Pdo\Mysql, static

### Community 55 - "App\Http\Controllers\Ups\MemoriaController"
Cohesion: 0.06
Nodes (20): App\Enums\EstadoMemoria, EstadoMemoria, Aprobada, Aprovada, EnRevision, Entregada, EsperandoFirmas, Lista (+12 more)

### Community 56 - "config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 57 - "require"
Cohesion: 0.29
Nodes (7): require, laravel/framework, laravel/sanctum, laravel/tinker, php, phpoffice/phpspreadsheet, spatie/laravel-permission

### Community 58 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.26
Nodes (11): App\Models\AreaConocimiento, App\Models\Carrera, Departamento, App\Models\Estudiante, App\Models\LogAccion, App\Models\Memoria, App\Models\ProcesoExtraordinario, VersionPlantilla (+3 more)

### Community 65 - "TestCase"
Cohesion: 0.47
Nodes (3): Illuminate\Foundation\Testing\TestCase, ExampleTest, TestCase

### Community 85 - "LogAccion"
Cohesion: 0.24
Nodes (8): App\Http\Controllers\Controller, BandejaExpedientesController, App\Http\Controllers\Ups\ProcesosExtraordinariosController, ProcesosExtraordinariosController, App\Models\HistorialFaseProyecto, HistorialFaseProyecto, LogAccion, Illuminate\Validation\Rule

### Community 87 - "Illuminate\Support\Facades\DB"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#1}(), DocumentoProyecto, Illuminate\Support\Facades\DB

### Community 89 - "LoginRequest"
Cohesion: 0.13
Nodes (5): RecepcionExpedienteAvaladoRequest, LoginRequest, UpdateProfileRequest, Illuminate\Contracts\Validation\ValidationRule, Illuminate\Foundation\Http\FormRequest

### Community 90 - "0001_01_01_000002_create_jobs_table.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 93 - "2026_10_14_000005_create_proyectos_tables.php"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 94 - "Illuminate\Database\Seeder"
Cohesion: 0.09
Nodes (14): AdminSeeder, DashboardDemoSeeder, DatabaseSeeder, EstudianteSeeder, JefaturaSeeder, {closure#3}(), ProyectoSeeder, RoleAndPermissionSeeder (+6 more)

### Community 96 - "psr-4"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 99 - "sanctum.php"
Cohesion: 0.40
Nodes (4): Illuminate\Cookie\Middleware\EncryptCookies, Illuminate\Foundation\Http\Middleware\ValidateCsrfToken, Laravel\Sanctum\Http\Middleware\AuthenticateSession, Laravel\Sanctum\Sanctum

### Community 107 - "autoload-dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 108 - "extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

## Knowledge Gaps
- **89 isolated node(s):** `layouts.partials.sidebar-styles`, `layouts.partials.sidebar`, `layouts.partials.sidebar-styles`, `layouts.partials.sidebar`, `description` (+84 more)
  These have ≤1 connection - possible missing edges or undocumented components.
- **47 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Controller` connect `Controller` to `App\Http\Controllers\Ups\EstadisticasController`, `ProyectoApiController.php`, `App\Http\Controllers\Ups\UpsDashboardController`, `Illuminate\View\View`, `Illuminate\Http\Request`, `CarreraApiController.php`, `App\Http\Controllers\Ups\EstudianteController`, `EstudianteApiController.php`, `PlantillaController.php`, `App\Http\Controllers\Admin\UsuarioController`, `api.php`, `CertificacionApiController.php`, `Memoria`, `Illuminate\Http\JsonResponse`, `Illuminate\Http\Resources\Json\AnonymousResourceCollection`, `Illuminate\Http\RedirectResponse`, `EstadisticasController`, `FormatoApiController.php`, `GestionProrrogasController.php`, `App\Http\Controllers\Ups\MemoriaController`, `ProyectoApiController`, `LogAccion`, `Illuminate\Support\Facades\DB`, `App\Http\Controllers\Admin\BitacoraAuditoriaController`?**
  _High betweenness centrality (0.074) - this node is a cross-community bridge._
- **Why does `Proyecto` connect `Proyecto` to `App\Http\Controllers\Ups\EstadisticasController`, `CertificacionApiController.php`, `ProyectoApiController.php`, `Illuminate\Database\Eloquent\Relations\HasMany`, `App\Http\Controllers\Ups\UpsDashboardController`, `Illuminate\View\View`, `App\Models\Proyecto`, `Illuminate\Http\JsonResponse`, `App\Http\Controllers\Ups\EstudianteController`, `App\Http\Controllers\Ups\MemoriaController`, `LogAccion`, `Illuminate\Support\Facades\DB`, `Illuminate\Database\Eloquent\Model`, `ProcesoExtraordinario`, `Illuminate\Database\Seeder`?**
  _High betweenness centrality (0.053) - this node is a cross-community bridge._
- **Why does `User` connect `App\Http\Controllers\Admin\UsuarioController` to `Illuminate\Database\Eloquent\Relations\HasMany`, `Illuminate\Http\JsonResponse`, `UserFactory.php`, `Illuminate\Support\Facades\DB`, `ExpedienteRecibidoNotification`, `Illuminate\Database\Seeder`?**
  _High betweenness centrality (0.023) - this node is a cross-community bridge._
- **What connects `layouts.partials.sidebar-styles`, `layouts.partials.sidebar`, `layouts.partials.sidebar-styles` to the rest of the system?**
  _89 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `App\Http\Controllers\Ups\EstadisticasController` be split into smaller, more focused modules?**
  _Cohesion score 0.043478260869565216 - nodes in this community are weakly interconnected._
- **Should `package.json` be split into smaller, more focused modules?**
  _Cohesion score 0.09956709956709957 - nodes in this community are weakly interconnected._
- **Should `App\Http\Controllers\Ups\EstudianteController` be split into smaller, more focused modules?**
  _Cohesion score 0.12105263157894737 - nodes in this community are weakly interconnected._