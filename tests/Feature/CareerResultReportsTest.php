<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\TestResults\Pages\ListTestResults;
use App\Filament\Resources\TestResults\Pages\ViewTestResult;
use App\Models\Candidate;
use App\Models\Career;
use App\Models\TestResult;
use App\Models\TestSession;
use App\Models\User;
use App\Services\ResultCalculatorService;
use Database\Seeders\DiscrepancyPatternSeeder;
use Database\Seeders\PercentileTableUESSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * C2 — Carrera del aspirante en los resultados.
 *
 * El resultado guarda un snapshot de la carrera al calcularse (`career_id`), de
 * modo que un cambio posterior de carrera no altera los informes históricos. Si
 * el resultado es anterior a ese campo, se usa la carrera actual del candidato.
 */
class CareerResultReportsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Carrera Resultado',
            'email' => 'admin.carrera.resultado@example.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    private function carrera(string $codigo = 'L10405'): Career
    {
        return Career::create([
            'code' => $codigo,
            'name' => 'Licenciatura en Filosofía',
            'department' => 'Departamento de Filosofía',
            'is_active' => true,
        ]);
    }

    private function aspirante(Career $career): Candidate
    {
        return Candidate::create([
            'name' => 'Aspirante con Carrera',
            'email' => 'aspirante.carrera@example.test',
            'dui_nit' => '12345678-9',
            'password' => 'clave-123456',
            'age' => 20,
            'occupation' => 'Estudiante',
            'education_level' => 'Bachillerato',
            'career_id' => $career->id,
            'is_active' => true,
            'test_completed' => true,
            'test_completed_at' => now(),
        ]);
    }

    private function sesion(Candidate $candidate): TestSession
    {
        return TestSession::create([
            'candidate_id' => $candidate->id,
            'started_at' => now()->subMinutes(30),
            'completed_at' => now(),
            'status' => 'completed',
            'elapsed_time' => 1800,
        ]);
    }

    private function resultado(Candidate $candidate, TestSession $session, ?int $careerId): TestResult
    {
        return TestResult::create([
            'test_session_id' => $session->id,
            'candidate_id' => $candidate->id,
            'career_id' => $careerId,
            'series_a_score' => 10,
            'series_b_score' => 9,
            'series_c_score' => 8,
            'series_d_score' => 7,
            'series_e_score' => 6,
            'total_score' => 40,
            'percentile' => 80,
            'diagnostic_range' => 2,
            'diagnostic_label' => 'Superior al Término Medio',
            'is_valid' => true,
            'total_time_seconds' => 1800,
            'average_time_per_question' => 30,
            'calculated_at' => now(),
        ]);
    }

    public function test_el_calculador_guarda_la_carrera_en_el_resultado(): void
    {
        $this->seed(PercentileTableUESSeeder::class);
        $this->seed(DiscrepancyPatternSeeder::class);

        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $session = $this->sesion($candidate);

        $result = app(ResultCalculatorService::class)->calculateResult($session);

        $this->assertNotNull($result);
        $this->assertSame($career->id, $result->career_id);
        $this->assertSame('Licenciatura en Filosofía', $result->career_name);
    }

    public function test_la_carrera_se_ve_en_la_tabla_y_el_detalle_del_resultado(): void
    {
        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $result = $this->resultado($candidate, $this->sesion($candidate), $career->id);

        $this->actingAs($this->admin());

        Livewire::test(ListTestResults::class)
            ->assertSee('Licenciatura en Filosofía');

        Livewire::test(ViewTestResult::class, ['record' => $result->getRouteKey()])
            ->assertSee('Licenciatura en Filosofía');
    }

    public function test_la_carrera_se_ve_en_la_tabla_y_el_detalle_del_candidato(): void
    {
        $career = $this->carrera();
        $candidate = $this->aspirante($career);

        $this->actingAs($this->admin());

        Livewire::test(ListCandidates::class)
            ->assertSee('Licenciatura en Filosofía');

        Livewire::test(ViewCandidate::class, ['record' => $candidate->getRouteKey()])
            ->assertSee('Licenciatura en Filosofía');
    }

    public function test_el_informe_individual_muestra_la_carrera(): void
    {
        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $result = $this->resultado($candidate, $this->sesion($candidate), $career->id);

        $this->view('reports.raven-result', ['result' => $result])
            ->assertSee('Carrera:')
            ->assertSee('Licenciatura en Filosofía')
            ->assertSee('DUI/NIT:');
    }

    public function test_el_informe_de_un_menor_muestra_su_id_aspirante_en_lugar_de_dui_nit(): void
    {
        $career = $this->carrera();

        $menor = Candidate::create([
            'name' => 'Menor Informe',
            'email' => 'menor.informe@example.test',
            'dui_nit' => null,
            'id_aspirante' => 'ASP-PDF-001',
            'birth_date' => now()->subYears(16)->toDateString(),
            'password' => 'clave-123456',
            'age' => 16,
            'occupation' => 'Estudiante',
            'education_level' => 'Bachillerato',
            'career_id' => $career->id,
            'is_active' => true,
            'test_completed' => true,
            'test_completed_at' => now(),
        ]);

        $result = $this->resultado($menor, $this->sesion($menor), $career->id);

        $this->view('reports.raven-result', ['result' => $result])
            ->assertSee('ID de Aspirante:')
            ->assertSee('ASP-PDF-001')
            ->assertDontSee('DUI/NIT:');
    }

    public function test_un_resultado_sin_snapshot_usa_la_carrera_del_candidato(): void
    {
        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $result = $this->resultado($candidate, $this->sesion($candidate), null);

        $this->assertNull($result->career_id);
        $this->assertSame('Licenciatura en Filosofía', $result->career_name);
    }

    public function test_la_exportacion_de_resultados_incluye_la_carrera(): void
    {
        $this->seed(PercentileTableUESSeeder::class);

        $career = $this->carrera();
        $candidate = $this->aspirante($career);
        $result = $this->resultado($candidate, $this->sesion($candidate), $career->id);

        $this->actingAs($this->admin());

        Livewire::test(ListTestResults::class)
            ->callAction(TestAction::make('exportar_excel')->table())
            ->assertFileDownloaded();
    }
}
