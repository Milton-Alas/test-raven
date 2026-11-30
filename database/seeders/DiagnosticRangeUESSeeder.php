<?php

namespace Database\Seeders;

use App\Models\DiagnosticRange;
use Illuminate\Database\Seeder;

class DiagnosticRangeUESSeeder extends Seeder
{
    public function run(): void
    {
        // Clasificación de la tabla de baremos Raven SPM proporcionada por la UES.
        $ranges = [
            [95, 100, 1, 'I', 'Superior', 'Rango I (Superior). Percentil 95 o superior.'],
            [90, 94, 2, 'II+', 'Superior al término medio', 'Rango II+ (Superior al término medio).'],
            [75, 89, 2, 'II', 'Superior al término medio', 'Rango II (Superior al término medio).'],
            [50, 74, 3, 'III', 'Término medio', 'Rango III (Término medio).'],
            [25, 49, 4, 'IV', 'Inferior al término medio', 'Rango IV (Inferior al término medio).'],
            [10, 24, 4, 'IV-', 'Inferior al término medio', 'Rango IV- (Inferior al término medio).'],
            [0, 9, 5, 'V', 'Deficiente mental', 'Rango V (Deficiente mental).'],
        ];

        foreach ($ranges as [$min, $max, $number, $label, $diagnostic, $interpretation]) {
            DiagnosticRange::firstOrCreate(
                [
                    'norm_group' => 'ues_2026',
                    'percentile_min' => $min,
                    'percentile_max' => $max,
                ],
                [
                    'range_number' => $number,
                    'range_label' => $label,
                    'diagnostic_label' => $diagnostic,
                    'interpretation' => $interpretation,
                ]
            );
        }
    }
}
