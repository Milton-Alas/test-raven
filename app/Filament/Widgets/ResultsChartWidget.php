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

        $data = [];
        $labels = [];
        
        // Paleta de colores técnica para psicometría
        $colorPalette = [
            '#10B981', // Verde (Superior)
            '#3B82F6', // Azul (Medio Superior)
            '#F59E0B', // Amarillo (Medio)
            '#F97316', // Naranja (Medio Inferior)
            '#EF4444', // Rojo (Deficiente/Inferior)
        ];

        foreach ($ranges as $index => $range) {
            // Contamos los resultados válidos que caen en este rango específico
            $count = TestResult::where('is_valid', true)
                ->where('diagnostic_range', $range->range_number)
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