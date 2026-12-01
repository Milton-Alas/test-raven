<?php

namespace Tests\Feature;

use App\Filament\Widgets\DiagnosticDistributionWidget;
use App\Filament\Widgets\ResultsChartWidget;
use App\Models\Candidate;
use App\Models\TestResult;
use App\Models\TestSession;
use App\Services\ResultCalculatorService;
use Database\Seeders\DiagnosticRangeSeeder;
use Database\Seeders\DiagnosticRangeUESSeeder;
use Database\Seeders\DiscrepancyPatternSeeder;
use Database\Seeders\PercentileTableUESSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * B.6 — Trazabilidad de la norma en los resultados.
 *
 * Los cálculos nuevos guardan `norm_group = ues_2026`; el PDF interpreta con la
 * norma y el percentil del resultado, y los widgets cuentan solo la norma
 * seleccionada, separando los sub-rangos por intervalo de percentil.
 */
class ResultNormGroupTest extends TestCase
{
    use RefreshDatabase;

    private int $secuencia = 0;

    private function aspirante(): Candidate
    {
        $this->secuencia++;

        return Candidate::create([
            'name' => "Aspirante Norma {$this->secuencia}",
            'email' => "aspirante.norma{$this->secuencia}@example.test",
            'dui_nit' => sprintf('%08d-9', $this->secuencia),
            'password' => 'clave-123456',
            'age' => 20,
            'occupation' => 'Estudiante',
            'education_level' => 'Bachillerato',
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

    /**
     * @param array<string, mixed> $overrides
     */
    private function resultado(array $overrides = []): TestResult
    {
        $candidate = $this->aspirante();

        return TestResult::create(array_merge([
            'test_session_id' => $this->sesion($candidate)->id,
            'candidate_id' => $candidate->id,
            'series_a_score' => 10,
            'series_b_score' => 9,
            'series_c_score' => 8,
            'series_d_score' => 7,
            'series_e_score' => 6,
            'total_score' => 40,
            'percentile' => 80,
            'diagnostic_range' => 2,
            'diagnostic_label' => 'Superior al término medio',
            'norm_group' => 'ues_2026',
            'is_valid' => true,
            'total_time_seconds' => 1800,
            'average_time_per_question' => 30,
            'calculated_at' => now(),
        ], $overrides));
    }

    /**
     * @return array{labels: array<int, string>, values: array<int, int>}
     */
    private function datosWidget(string $claseWidget, string $normGroup): array
    {
        $widget = new $claseWidget();
        $widget->filter = $normGroup;

        $data = (fn (): array => $this->getData())->call($widget);

        return [
            'labels' => $data['labels'],
            'values' => $data['datasets'][0]['data'],
        ];
    }

    public function test_el_calculador_guarda_ues_2026_como_norma_del_resultado(): void
    {
        $this->seed(PercentileTableUESSeeder::class);
        $this->seed(DiscrepancyPatternSeeder::class);

        $candidate = $this->aspirante();
        $session = $this->sesion($candidate);

        $result = app(ResultCalculatorService::class)->calculateResult($session);

        $this->assertNotNull($result);
        $this->assertSame('ues_2026', $result->norm_group);
    }

    public function test_el_default_de_la_base_para_norm_group_es_ues_2026(): void
    {
        $candidate = $this->aspirante();
        $session = $this->sesion($candidate);

        // Sin norma explícita, la columna debe quedar con el default corregido.
        $result = TestResult::create([
            'test_session_id' => $session->id,
            'candidate_id' => $candidate->id,
            'total_score' => 40,
            'total_time_seconds' => 1800,
        ]);

        $this->assertSame('ues_2026', $result->fresh()->norm_group);
    }

    public function test_el_pdf_usa_la_interpretacion_de_la_norma_guardada(): void
    {
        $this->seed(DiagnosticRangeUESSeeder::class);
        $this->seed(DiagnosticRangeSeeder::class);

        $resultadoUes = $this->resultado([
            'norm_group' => 'ues_2026',
            'percentile' => 95,
            'diagnostic_range' => 1,
        ]);

        $this->view('reports.raven-result', ['result' => $resultadoUes])
            ->assertSee('Baremo UES 2026')
            ->assertSee('Rango I (Superior). Percentil 95 o superior.')
            ->assertDontSee('Rango I - Superior: Capacidad intelectual superior');

        $resultadoMontevideo = $this->resultado([
            'norm_group' => 'montevideo',
            'percentile' => 95,
            'diagnostic_range' => 1,
        ]);

        $this->view('reports.raven-result', ['result' => $resultadoMontevideo])
            ->assertSee('Baremo Montevideo')
            ->assertSee('Rango I - Superior: Capacidad intelectual superior')
            ->assertDontSee('Rango I (Superior). Percentil 95 o superior.');
    }

    public function test_los_widgets_cuentan_solo_la_norma_seleccionada_y_separan_subrangos(): void
    {
        $this->seed(DiagnosticRangeUESSeeder::class);
        $this->seed(DiagnosticRangeSeeder::class);

        // UES: percentil 95 (rango I) y 80 (rango II).
        $this->resultado(['norm_group' => 'ues_2026', 'percentile' => 95, 'diagnostic_range' => 1]);
        $this->resultado(['norm_group' => 'ues_2026', 'percentile' => 80, 'diagnostic_range' => 2]);

        // Montevideo: percentil 95 (rango I).
        $this->resultado(['norm_group' => 'montevideo', 'percentile' => 95, 'diagnostic_range' => 1]);

        $ues = $this->datosWidget(ResultsChartWidget::class, 'ues_2026');
        $porLabelUes = array_combine($ues['labels'], $ues['values']);

        $this->assertSame(1, $porLabelUes['Rango I (Superior)']);
        $this->assertSame(0, $porLabelUes['Rango II+ (Superior al término medio)']);
        $this->assertSame(1, $porLabelUes['Rango II (Superior al término medio)']);
        $this->assertArrayNotHasKey('Rango I (Intelectualmente Superior)', $porLabelUes);

        $montevideo = $this->datosWidget(ResultsChartWidget::class, 'montevideo');
        $porLabelMontevideo = array_combine($montevideo['labels'], $montevideo['values']);

        $this->assertSame(1, $porLabelMontevideo['Rango I (Intelectualmente Superior)']);
        $this->assertArrayNotHasKey('Rango I (Superior)', $porLabelMontevideo);
    }

    public function test_el_widget_de_porcentajes_usa_el_denominador_de_la_misma_norma(): void
    {
        $this->seed(DiagnosticRangeUESSeeder::class);
        $this->seed(DiagnosticRangeSeeder::class);

        $this->resultado(['norm_group' => 'ues_2026', 'percentile' => 95, 'diagnostic_range' => 1]);
        $this->resultado(['norm_group' => 'ues_2026', 'percentile' => 80, 'diagnostic_range' => 2]);
        $this->resultado(['norm_group' => 'montevideo', 'percentile' => 95, 'diagnostic_range' => 1]);

        $ues = $this->datosWidget(DiagnosticDistributionWidget::class, 'ues_2026');
        $porLabelUes = array_combine($ues['labels'], $ues['values']);

        // Denominador: los 2 resultados válidos UES, no los 3 totales.
        $this->assertSame(1, $porLabelUes['Rango I (Superior) — 50%']);
        $this->assertSame(1, $porLabelUes['Rango II (Superior al término medio) — 50%']);

        $montevideo = $this->datosWidget(DiagnosticDistributionWidget::class, 'montevideo');
        $porLabelMontevideo = array_combine($montevideo['labels'], $montevideo['values']);

        $this->assertSame(1, $porLabelMontevideo['Rango I (Intelectualmente Superior) — 100%']);
    }
}
