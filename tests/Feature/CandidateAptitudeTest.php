<?php

namespace Tests\Feature;

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\TestResults\Pages\ListTestResults;
use App\Filament\Resources\TestResults\Pages\ViewTestResult;
use App\Models\Candidate;
use App\Models\TestResult;
use App\Models\TestSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * C1 — Condición del aspirante: APTO / NO APTO.
 *
 * Criterio definido por el psicólogo encargado: percentil 50 o superior es APTO;
 * cualquier percentil inferior es NO APTO. Si el baremo no arrojó percentil, no
 * hay base para clasificar y se muestra "SIN CLASIFICAR".
 */
class CandidateAptitudeTest extends TestCase
{
    use RefreshDatabase;

    private int $secuencia = 0;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Aptitud',
            'email' => 'admin.aptitud@example.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);
    }

    private function aspirante(): Candidate
    {
        $this->secuencia++;

        return Candidate::create([
            'name' => "Aspirante {$this->secuencia}",
            'email' => "aspirante{$this->secuencia}@example.test",
            'dui_nit' => '12345678-'.$this->secuencia,
            'password' => 'clave-123456',
            'age' => 30,
            'occupation' => 'Docente',
            'education_level' => 'Universitario',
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

    private function resultado(?int $percentile): TestResult
    {
        $candidate = $this->aspirante();
        $session = $this->sesion($candidate);

        return TestResult::create([
            'test_session_id' => $session->id,
            'candidate_id' => $candidate->id,
            'series_a_score' => 10,
            'series_b_score' => 9,
            'series_c_score' => 8,
            'series_d_score' => 7,
            'series_e_score' => 6,
            'total_score' => 40,
            'percentile' => $percentile,
            'diagnostic_range' => $percentile === null ? null : 2,
            'diagnostic_label' => $percentile === null ? null : 'Superior al Término Medio',
            'is_valid' => true,
            'total_time_seconds' => 1800,
            'average_time_per_question' => 30,
            'calculated_at' => now(),
        ]);
    }

    // ------------------------------------------------- criterio y fronteras

    public function test_percentil_50_es_apto_y_49_es_no_apto(): void
    {
        $apto = $this->resultado(TestResult::APTO_DESDE_PERCENTIL);

        $this->assertTrue($apto->is_apto);
        $this->assertSame('APTO', $apto->apto_label);

        $noApto = $this->resultado(TestResult::APTO_DESDE_PERCENTIL - 1);

        $this->assertFalse($noApto->is_apto);
        $this->assertSame('NO APTO', $noApto->apto_label);
    }

    public function test_por_encima_de_50_tambien_es_apto_y_por_debajo_no(): void
    {
        foreach ([51, 75, 90, 100] as $percentil) {
            $resultado = $this->resultado($percentil);

            $this->assertTrue($resultado->is_apto, "El percentil {$percentil} debe ser APTO.");
            $this->assertSame('APTO', $resultado->apto_label);
        }

        foreach ([0, 1, 25, 49] as $percentil) {
            $resultado = $this->resultado($percentil);

            $this->assertFalse($resultado->is_apto, "El percentil {$percentil} debe ser NO APTO.");
            $this->assertSame('NO APTO', $resultado->apto_label);
        }
    }

    public function test_sin_percentil_no_se_clasifica(): void
    {
        $resultado = $this->resultado(null);

        $this->assertNull($resultado->is_apto);
        $this->assertSame('SIN CLASIFICAR', $resultado->apto_label);
    }

    // -------------------------------------------------- visualización panel

    public function test_la_condicion_aparece_en_la_tabla_de_resultados(): void
    {
        $this->actingAs($this->admin());

        $this->resultado(80);

        Livewire::test(ListTestResults::class)
            ->assertSee('APTO');
    }

    public function test_la_condicion_aparece_en_el_detalle_del_resultado(): void
    {
        $this->actingAs($this->admin());

        $resultado = $this->resultado(80);

        Livewire::test(ViewTestResult::class, ['record' => $resultado->getRouteKey()])
            ->assertSee('APTO');
    }

    public function test_la_condicion_aparece_en_la_tabla_y_detalle_del_candidato(): void
    {
        $this->actingAs($this->admin());

        $noApto = $this->resultado(30);

        Livewire::test(ListCandidates::class)
            ->assertSee('NO APTO');

        Livewire::test(ViewCandidate::class, ['record' => $noApto->candidate->getRouteKey()])
            ->assertSee('NO APTO');
    }

    public function test_un_resultado_sin_percentil_aparece_como_sin_clasificar(): void
    {
        $this->actingAs($this->admin());

        $this->resultado(null);

        Livewire::test(ListTestResults::class)
            ->assertSee('SIN CLASIFICAR');
    }
}
