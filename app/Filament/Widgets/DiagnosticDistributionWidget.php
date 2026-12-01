<?php

namespace App\Filament\Widgets;

use App\Models\TestResult;
use App\Models\DiagnosticRange;
use App\Support\NormGroup;
use Filament\Widgets\ChartWidget;

class DiagnosticDistributionWidget extends ChartWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'md'; 

    protected ?string $heading = 'Distribución por Diagnóstico (%)';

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

        // El denominador son los resultados válidos de la misma norma.
        $totalResults = TestResult::where('is_valid', true)
            ->where('norm_group', $normGroup)
            ->count();

        $data = [];
        $labels = [];
        
        $colorPalette = [
            '#10B981', // Verde - Superior
            '#3B82F6', // Azul - Medio Superior
            '#F59E0B', // Amarillo - Medio
            '#F97316', // Naranja - Medio Inferior
            '#EF4444', // Rojo - Inferior
            '#8B5CF6',
            '#EC4899',
            '#14B8A6',
            '#6366F1',
        ];

        foreach ($ranges as $index => $range) {
            $count = TestResult::where('is_valid', true)
                ->where('norm_group', $normGroup)
                ->whereNotNull('percentile')
                ->whereBetween('percentile', [$range->percentile_min, $range->percentile_max])
                ->count();

            $percentage = $totalResults > 0
                ? round(($count / $totalResults) * 100, 1)
                : 0;

            $labels[] = "Rango {$range->range_label} ({$range->diagnostic_label}) — {$percentage}%";
            $data[] = $count;
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => array_slice($colorPalette, 0, count($data)),
                    'hoverOffset' => 15, 
                    'borderColor' => '#FFFFFF',
                    'borderWidth' => 2,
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
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'right',
                    'labels' => [
                        'usePointStyle' => true,
                        'pointStyle' => 'circle',
                        'padding' => 20,
                    ],
                ],
            ],
            'cutout' => '65%', 
            'radius' => '90%',
        ];
    }
}