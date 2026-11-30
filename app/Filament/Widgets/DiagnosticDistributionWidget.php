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
        // Un solo registro por número de rango (I–V): el resultado guarda el
        // número, no el sub-rango (II+/II, IV+/IV), así que contar por registro
        // repetiría los mismos candidatos.
        $ranges = DiagnosticRange::forNormGroup($this->normGroup())
            ->orderBy('range_number')
            ->orderByDesc('percentile_min')
            ->get()
            ->unique('range_number')
            ->sortBy('range_number')
            ->values();

        // Usamos where('is_valid', true) para asegurar compatibilidad directa
        $totalResults = TestResult::where('is_valid', true)->count();

        $data = [];
        $labels = [];
        
        $colorPalette = [
            '#10B981', // Verde - Superior
            '#3B82F6', // Azul - Medio Superior
            '#F59E0B', // Amarillo - Medio
            '#F97316', // Naranja - Medio Inferior
            '#EF4444', // Rojo - Inferior
        ];

        foreach ($ranges as $index => $range) {
            $count = TestResult::where('is_valid', true)
                ->where('diagnostic_range', $range->range_number)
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