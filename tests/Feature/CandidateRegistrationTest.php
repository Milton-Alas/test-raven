<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Models\Candidate;
use App\Models\Career;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * A1 — Selección de carrera en el registro del aspirante.
 *
 * El formulario carga las carreras activas desde la base de datos y el registro
 * guarda la elegida. Una carrera inactiva o inexistente se rechaza: las inactivas
 * se conservan solo para el historial de resultados.
 */
class CandidateRegistrationTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-de-pruebas';

    private Career $career;

    protected function setUp(): void
    {
        parent::setUp();

        $this->career = Career::create([
            'code' => 'L10405',
            'name' => 'Licenciatura en Filosofía',
            'department' => 'Departamento de Filosofía',
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function datos(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Aspirante A1',
            'email' => 'a1@example.test',
            'dui_nit' => '12345678-9',
            'password' => 'clave-segura-123',
            'password_confirmation' => 'clave-segura-123',
            'birth_date' => now()->subYears(20)->toDateString(),
            'occupation' => 'Estudiante',
            'education_level' => 'Bachillerato',
            'career_id' => $this->career->id,
            '_token' => self::TOKEN,
        ], $overrides);
    }

    private function registrar(array $datos)
    {
        // El registro autentica al candidato; sin cerrar la sesión, `guest:candidate`
        // redirige la siguiente petición sin llegar al controlador.
        auth('candidate')->logout();

        return $this->withSession(['_token' => self::TOKEN])
            ->from('/register')
            ->post('/register', $datos);
    }

    public function test_el_formulario_lista_solo_las_carreras_activas(): void
    {
        $inactiva = Career::create([
            'code' => 'L99999',
            'name' => 'Carrera Retirada',
            'department' => 'Departamento de Prueba',
            'is_active' => false,
        ]);

        $respuesta = $this->get('/register');

        $respuesta->assertOk();
        $respuesta->assertSee('Carrera a la que aplicas');
        $respuesta->assertSee($this->career->name);
        $respuesta->assertDontSee($inactiva->name);
    }

    public function test_el_registro_guarda_la_carrera_elegida(): void
    {
        $this->registrar($this->datos())
            ->assertRedirect('/instrucciones');

        $candidate = Candidate::where('email', 'a1@example.test')->firstOrFail();

        $this->assertSame($this->career->id, $candidate->career_id);
    }

    public function test_el_registro_exige_elegir_una_carrera(): void
    {
        $datos = $this->datos();
        unset($datos['career_id']);

        $this->registrar($datos)
            ->assertRedirect('/register')
            ->assertSessionHasErrors('career_id');

        $this->assertDatabaseMissing('candidates', ['email' => 'a1@example.test']);
    }

    public function test_el_registro_rechaza_una_carrera_inactiva(): void
    {
        $inactiva = Career::create([
            'code' => 'L99999',
            'name' => 'Carrera Retirada',
            'department' => 'Departamento de Prueba',
            'is_active' => false,
        ]);

        $this->registrar($this->datos(['career_id' => $inactiva->id]))
            ->assertRedirect('/register')
            ->assertSessionHasErrors('career_id');

        $this->assertDatabaseMissing('candidates', ['email' => 'a1@example.test']);
    }

    public function test_el_registro_rechaza_una_carrera_inexistente(): void
    {
        $this->registrar($this->datos(['career_id' => 999999]))
            ->assertRedirect('/register')
            ->assertSessionHasErrors('career_id');
    }

    // ------------------------------------------------- A2 menores de edad

    public function test_un_menor_se_registra_sin_dui_nit_usando_id_aspirante(): void
    {
        $this->registrar($this->datos([
            'email' => 'menor@example.test',
            'dui_nit' => null,
            'id_aspirante' => 'ASP-2026-001',
            'birth_date' => now()->subYears(16)->toDateString(),
        ]))->assertRedirect('/instrucciones');

        $candidate = Candidate::where('email', 'menor@example.test')->firstOrFail();

        $this->assertSame('ASP-2026-001', $candidate->id_aspirante);
        $this->assertNull($candidate->dui_nit);
        $this->assertSame(16, $candidate->age);
        $this->assertTrue($candidate->isMinor());
    }

    public function test_un_menor_sin_id_aspirante_es_rechazado(): void
    {
        $this->registrar($this->datos([
            'email' => 'menor@example.test',
            'dui_nit' => null,
            'birth_date' => now()->subYears(16)->toDateString(),
        ]))->assertSessionHasErrors('id_aspirante');

        $this->assertDatabaseMissing('candidates', ['email' => 'menor@example.test']);
    }

    public function test_un_mayor_sin_dui_nit_es_rechazado(): void
    {
        $this->registrar($this->datos([
            'dui_nit' => null,
            'id_aspirante' => 'ASP-2026-002',
        ]))->assertSessionHasErrors('dui_nit');

        $this->assertDatabaseMissing('candidates', ['email' => 'a1@example.test']);
    }

    public function test_el_id_aspirante_duplicado_se_rechaza(): void
    {
        Candidate::create([
            'name' => 'Menor Existente',
            'email' => 'existente@example.test',
            'dui_nit' => null,
            'id_aspirante' => 'ASP-2026-003',
            'birth_date' => now()->subYears(15)->toDateString(),
            'password' => 'clave-123456',
            'age' => 15,
            'is_active' => true,
        ]);

        $this->registrar($this->datos([
            'email' => 'otro-menor@example.test',
            'dui_nit' => null,
            'id_aspirante' => 'ASP-2026-003',
            'birth_date' => now()->subYears(16)->toDateString(),
        ]))->assertSessionHasErrors('id_aspirante');

        $this->assertSame(1, Candidate::count());
    }

    public function test_la_fecha_de_nacimiento_fuera_de_rango_es_rechazada(): void
    {
        $this->registrar($this->datos([
            'birth_date' => now()->addYear()->toDateString(),
        ]))->assertSessionHasErrors('birth_date');
    }

    public function test_un_menor_puede_iniciar_sesion_con_su_id_aspirante(): void
    {
        $menor = Candidate::create([
            'name' => 'Menor Login',
            'email' => 'login-menor@example.test',
            'dui_nit' => null,
            'id_aspirante' => 'ASP-2026-004',
            'birth_date' => now()->subYears(16)->toDateString(),
            'password' => 'clave-123456',
            'age' => 16,
            'is_active' => true,
        ]);

        auth('candidate')->logout();

        $this->withSession(['_token' => self::TOKEN])
            ->from('/login')
            ->post('/login', [
                'login' => 'ASP-2026-004',
                'password' => 'clave-123456',
                '_token' => self::TOKEN,
            ])->assertRedirect('/instrucciones');

        $this->assertAuthenticatedAs($menor, 'candidate');
    }

    public function test_el_id_aspirante_se_guarda_normalizado_sin_espacios(): void
    {
        $this->registrar($this->datos([
            'email' => 'espacios@example.test',
            'dui_nit' => null,
            'id_aspirante' => '  ASP-2026-005  ',
            'birth_date' => now()->subYears(16)->toDateString(),
        ]))->assertRedirect('/instrucciones');

        $this->assertDatabaseHas('candidates', [
            'email' => 'espacios@example.test',
            'id_aspirante' => 'ASP-2026-005',
        ]);
    }

    public function test_el_id_aspirante_del_menor_se_ve_en_el_panel_de_candidatos(): void
    {
        $admin = User::create([
            'name' => 'Admin Menores',
            'email' => 'admin.menores@example.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $menor = Candidate::create([
            'name' => 'Menor Panel',
            'email' => 'panel-menor@example.test',
            'dui_nit' => null,
            'id_aspirante' => 'ASP-PANEL-001',
            'birth_date' => now()->subYears(16)->toDateString(),
            'password' => 'clave-123456',
            'age' => 16,
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListCandidates::class)
            ->assertSee('ASP-PANEL-001');

        Livewire::test(ViewCandidate::class, ['record' => $menor->getRouteKey()])
            ->assertSee('ASP-PANEL-001');
    }
}
