<?php

namespace Tests\Feature;

use App\Models\Candidate;
use App\Models\Career;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'age' => 20,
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
}
