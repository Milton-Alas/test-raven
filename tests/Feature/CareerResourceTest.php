<?php

namespace Tests\Feature;

use App\Filament\Resources\Careers\CareerResource;
use App\Filament\Resources\Careers\Pages\ListCareers;
use App\Models\Candidate;
use App\Models\Career;
use App\Models\User;
use Database\Seeders\CareerSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * B1 — Catálogo de carreras (migración, modelo y CRUD con borrado lógico).
 *
 * La carrera es el dato del que depende el registro del aspirante (A1) y el
 * reporte por carrera (C2/C3), así que se cubre desde el esquema hasta el panel:
 * columnas, relación con el candidato, cálculo de minoría de edad y las reglas
 * del recurso (solo admin, sin borrado físico, desactivar/activar con
 * confirmación).
 */
class CareerResourceTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Carreras',
            'email' => 'admin.carreras@example.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    private function reporter(): User
    {
        return User::create([
            'name' => 'Reportero Carreras',
            'email' => 'reporter.carreras@example.test',
            'password' => 'password',
            'role' => User::ROLE_REPORTER,
            'is_active' => true,
        ]);
    }

    private function evaluador(): User
    {
        return User::create([
            'name' => 'Evaluador Carreras',
            'email' => 'evaluador.carreras@example.test',
            'password' => 'password',
            'role' => User::ROLE_EVALUADOR,
            'is_active' => true,
        ]);
    }

    private function carrera(string $codigo = 'L10499', bool $activa = true): Career
    {
        return Career::create([
            'code' => $codigo,
            'name' => "Carrera {$codigo}",
            'department' => 'Departamento de Prueba',
            'is_active' => $activa,
        ]);
    }

    private function aspirante(array $atributos = []): Candidate
    {
        return Candidate::create(array_merge([
            'name' => 'Aspirante de Prueba',
            'email' => 'aspirante@example.test',
            'dui_nit' => '12345678-9',
            'password' => 'clave-123456',
            'age' => 30,
            'is_active' => true,
        ], $atributos));
    }

    // ------------------------------------------------- A.1 esquema y modelo

    public function test_las_migraciones_agregan_el_catalogo_y_los_datos_de_menores_y_resultados(): void
    {
        $this->assertTrue(Schema::hasColumns('careers', ['code', 'name', 'department', 'is_active']));

        $this->assertTrue(Schema::hasColumns('candidates', ['career_id', 'id_aspirante', 'birth_date']));

        $this->assertTrue(Schema::hasColumns('test_results', ['norm_group', 'career_id']));
    }

    public function test_el_aspirante_se_relaciona_con_su_carrera(): void
    {
        $carrera = $this->carrera();
        $aspirante = $this->aspirante(['career_id' => $carrera->id]);

        $this->assertTrue($aspirante->career->is($carrera));
        $this->assertTrue($carrera->candidates->contains($aspirante));
    }

    public function test_el_scope_active_excluye_las_carreras_inactivas(): void
    {
        $activa = $this->carrera('L10001', true);
        $inactiva = $this->carrera('L10002', false);

        $ids = Career::active()->pluck('id')->all();

        $this->assertContains($activa->id, $ids);
        $this->assertNotContains($inactiva->id, $ids);
    }

    public function test_el_seeder_de_carreras_carga_el_catalogo_oficial_y_es_idempotente(): void
    {
        $this->seed(CareerSeeder::class);

        $this->assertSame(19, Career::count(), 'El catálogo oficial tiene 19 carreras.');
        $this->assertDatabaseHas('careers', ['code' => 'L10405', 'is_active' => true]);

        // Repetir el seeder no duplica ni pisa la carrera.
        $this->seed(CareerSeeder::class);

        $this->assertSame(19, Career::count());
    }

    public function test_un_menor_sin_dui_nit_se_identifica_con_id_aspirante(): void
    {
        $aspirante = $this->aspirante([
            'dui_nit' => null,
            'id_aspirante' => 'ASP-2026-0001',
            'birth_date' => Carbon::today()->subYears(16),
        ]);

        $this->assertDatabaseHas('candidates', [
            'id' => $aspirante->id,
            'id_aspirante' => 'ASP-2026-0001',
        ]);
        $this->assertNull($aspirante->fresh()->dui_nit);
    }

    public function test_el_id_aspirante_es_unico(): void
    {
        $this->aspirante(['email' => 'uno@example.test', 'dui_nit' => null, 'id_aspirante' => 'ASP-0001']);

        $this->expectException(QueryException::class);
        $this->aspirante(['email' => 'dos@example.test', 'dui_nit' => null, 'id_aspirante' => 'ASP-0001']);
    }

    public function test_is_minor_se_calcula_desde_la_fecha_de_nacimiento(): void
    {
        $menor = $this->aspirante([
            'email' => 'menor@example.test',
            'dui_nit' => null,
            'birth_date' => Carbon::today()->subYears(17),
        ]);

        $casiMayor = $this->aspirante([
            'email' => 'casi-mayor@example.test',
            'dui_nit' => null,
            'birth_date' => Carbon::today()->subYears(18)->addDay(),
        ]);

        $mayor = $this->aspirante([
            'email' => 'mayor@example.test',
            'dui_nit' => '87654321-0',
            'birth_date' => Carbon::today()->subYears(18),
        ]);

        $sinFecha = $this->aspirante(['email' => 'sin-fecha@example.test', 'dui_nit' => '11111111-1']);

        $this->assertTrue($menor->isMinor());
        $this->assertTrue($casiMayor->isMinor());
        $this->assertFalse($mayor->isMinor());
        $this->assertNull($sinFecha->isMinor());
    }

    // ------------------------------------------------- A.2 recurso y permisos

    public function test_el_admin_crea_y_corrige_una_carrera_desde_el_panel(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ListCareers::class)
            ->callAction(TestAction::make('create'), [
                'code' => 'L10888',
                'name' => 'Licenciatura de Prueba',
                'department' => 'Departamento de Prueba',
            ])
            ->assertHasNoActionErrors();

        $carrera = Career::where('code', 'L10888')->firstOrFail();

        Livewire::test(ListCareers::class)
            ->callAction(TestAction::make('edit')->table($carrera), [
                'name' => 'Licenciatura de Prueba (Corregida)',
            ])
            ->assertHasNoActionErrors();

        $this->assertSame('Licenciatura de Prueba (Corregida)', $carrera->fresh()->name);
    }

    public function test_desactivar_una_carrera_es_un_borrado_logico(): void
    {
        $carrera = $this->carrera();

        $this->actingAs($this->admin());

        Livewire::test(ListCareers::class)
            ->callAction(TestAction::make('deactivate')->table($carrera))
            ->assertHasNoActionErrors();

        $this->assertFalse($carrera->fresh()->is_active);
        $this->assertDatabaseHas('careers', ['id' => $carrera->id]);
        $this->assertSame(0, Career::active()->whereKey($carrera->id)->count());

        Livewire::test(ListCareers::class)
            ->assertActionVisible(TestAction::make('activate')->table($carrera))
            ->callAction(TestAction::make('activate')->table($carrera))
            ->assertHasNoActionErrors();

        $this->assertTrue($carrera->fresh()->is_active);
    }

    public function test_el_catalogo_no_ofrece_borrado_fisico(): void
    {
        $carrera = $this->carrera();

        $this->actingAs($this->admin());

        $this->assertFalse(CareerResource::canDelete($carrera));
        $this->assertFalse(CareerResource::canDeleteAny());

        Livewire::test(ListCareers::class)
            ->assertActionDoesNotExist(TestAction::make('delete')->table($carrera))
            ->assertActionDoesNotExist(TestAction::make('delete')->table()->bulk());
    }

    public function test_solo_el_admin_gestiona_el_catalogo_de_carreras(): void
    {
        $carrera = $this->carrera();
        $admin = $this->admin();

        $this->actingAs($admin);

        $this->get('/admin/careers')->assertOk();
        $this->assertTrue(CareerResource::canViewAny());
        $this->assertTrue(CareerResource::canCreate());
        $this->assertTrue(CareerResource::canEdit($carrera));

        foreach ([$this->reporter(), $this->evaluador()] as $usuario) {
            $this->actingAs($usuario);
            $this->flushSession();

            $this->get('/admin/careers')->assertForbidden();
            $this->get('/admin/careers/create')->assertForbidden();

            $this->assertFalse(CareerResource::canViewAny());
            $this->assertFalse(CareerResource::canCreate());
            $this->assertFalse(CareerResource::canEdit($carrera));
        }

        Auth::logout();
    }
}
