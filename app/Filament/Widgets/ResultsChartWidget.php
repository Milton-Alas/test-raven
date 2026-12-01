<?php

namespace App\Filament\Widgets;

use App\Models\TestResult;
use App\Models\DiagnosticRange;
use App\Support\NormGroup;
use Filament\Widgets\ChartWidget;

class ResultsChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'md';

    protected ?string $heading = 'Distribución de Resultados por Rango Diagnóstico';

    protected ?string $maxHeight = '300px';

    public function mount(): void
    {
        // Baremo vigente por defecto; el filtro permite consultar el de Montevideo.
        $this->filter ??= NormGroup::default();

        parent::mount();
    }

    protected function getFilters(): ?array
    {
        return NormGroup::options();
    }

    protected function getData(): array
    {
        $normGroup = $this->normGroup();

        // B.6: cada rango del baremo (incluidos los sub-rangos II+/II, IV+/IV-)
        // se cuenta por su intervalo de percentil dentro de la MISMA norma.
        $ranges = DiagnosticRange::forNormGroup($normGroup)
            ->orderBy('percentile_min', 'desc')
            ->get();

        $data = [];
        $labels = [];
        
        // Paleta de colores técnica para psicometría
        $colorPalette = [
            '#10B981', // Verde (Superior)
            '#3B82F6', // Azul (Medio Superior)
            '#F59E0B', // Amarillo (Medio)
            '#F97316', // Naranja (Medio Inferior)
            '#EF4444', // Rojo (Deficiente/Inferior)
            '#8B5CF6',
            '#EC4899',
            '#14B8A6',
            '#6366F1',
        ];

        foreach ($ranges as $index => $range) {
            // Solo los resultados válidos de la misma norma y con percentil
            // dentro del intervalo del rango.
            $count = TestResult::where('is_valid', true)
                ->where('norm_group', $normGroup)
                ->whereNotNull('percentile')
                ->whereBetween('percentile', [$range->percentile_min, $range->percentile_max])
                ->count();

            $labels[] = "Rango {$range->range_label} ({$range->diagnostic_label})";
            $data[] = $count;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Candidatos',
                    'data' => $data,
                    'backgroundColor' => array_slice($colorPalette, 0, count($data)),
                    'borderRadius' => 4, // Bordes redondeados para un look moderno
                ],
            ],
            'labels' => $labels,
        ];
    }

    private function normGroup(): string
    {
        return $this->filter ?: NormGroup::default();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => false,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'stepSize' => 1,
                        'precision' => 0,
                    ],
                ],
            ],
        ];
    }
}