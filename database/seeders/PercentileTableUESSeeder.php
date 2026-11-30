<?php

namespace Database\Seeders;

use App\Models\PercentileTable;
use Illuminate\Database\Seeder;

class PercentileTableUESSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DiagnosticRangeUESSeeder::class);

        $ageGroups = [
            ['min' => 12, 'max' => 12],
            ['min' => 13, 'max' => 14],
            ['min' => 15, 'max' => 16],
            ['min' => 17, 'max' => 21],
            ['min' => 22, 'max' => 35],
            ['min' => 36, 'max' => 45],
            ['min' => 46, 'max' => 55],
            ['min' => 56, 'max' => 65],
        ];
        // Orden de grupos: 12, 13-14, 15-16, 17-21, 22-35, 36-45, 46-55, 56-65
        //Modificación de la tabla de baremos proporcionada por la UES
        $baremo = [
            95 => [52, 54, 56, 57, 57, 55, 53, 50],
            90 => [49, 51, 54, 55, 55, 53, 50, 47],
            75 => [44, 47, 50, 52, 52, 49, 46, 42],
            50 => [38, 41, 44, 47, 47, 43, 40, 36],
            25 => [31, 34, 37, 40, 40, 36, 32, 28],
            10 => [25, 28, 31, 33, 33, 29, 25, 21],
            5  => [21, 23, 26, 28, null, null, null, null],
        ];

        foreach ($ageGroups as $groupIndex => $group) {
            foreach ($baremo as $percentile => $scores) {
                // La tabla fuente no proporciona P5 para los grupos de 22 años en adelante.
                if ($scores[$groupIndex] === null) {
                    continue;
                }
                // El baremo forma parte del historial psicométrico: no sobrescribir
                // registros que ya pudieron usarse para calcular resultados.
                PercentileTable::firstOrCreate(
                    [
                        'age_min' => $group['min'],
                        'age_max' => $group['max'],
                        'raw_score' => $scores[$groupIndex],
                        'norm_group' => 'ues_2026', 
                    ],
                    [
                        'percentile' => $percentile,
                        'norm_year' => 2026,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
