<?php

namespace Tests\Feature;

use App\Filament\Widgets\DiagnosticDistributionWidget;
use App\Filament\Widgets\ResultsChartWidget;
use App\Support\NormGroup;
use Database\Seeders\DiagnosticRangeSeeder;
use Database\Seeders\DiagnosticRangeUESSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * El panel muestra el baremo vigente (UES 2026) por defecto y permite cambiar
 * al de Montevideo para consulta/comparación.
 */
class NormGroupPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_baremo_ues_es_el_valor_por_defecto_y_el_primero_del_menu(): void
    {
        $opciones = NormGroup::options();

        $this->assertSame(NormGroup::UES_2026, NormGroup::default());
        $this->assertSame('Baremo UES 2026', $opciones[NormGroup::UES_2026]);
        $this->assertSame('Baremo Montevideo', $opciones[NormGroup::MONTEVIDEO]);
        $this->assertSame(
            [NormGroup::UES_2026, NormGroup::MONTEVIDEO],
            array_keys($opciones),
            'La UES debe aparecer primero en el selector.'
        );
    }

    public function test_los_widgets_abren_con_el_baremo_ues_y_permiten_cambiarlo(): void
    {
        $this->seed(DiagnosticRangeUESSeeder::class);
        $this->seed(DiagnosticRangeSeeder::class);

        foreach ([DiagnosticDistributionWidget::class, ResultsChartWidget::class] as $widget) {
            Livewire::test($widget)
                ->assertSet('filter', NormGroup::UES_2026)
                // Etiqueta exclusiva del baremo UES: el de Montevideo dice "Deficiente".
                ->assertSee('Deficiente mental')
                ->assertDontSee('Rango V (Deficiente)')
                ->set('filter', NormGroup::MONTEVIDEO)
                ->assertSet('filter', NormGroup::MONTEVIDEO)
                ->assertSee('Rango V (Deficiente)')
                ->assertDontSee('Deficiente mental');
        }
    }
}
