<?php

namespace Tests\Feature;

use App\Models\DiagnosticRange;
use App\Models\PercentileTable;
use Database\Seeders\DiagnosticRangeSeeder;
use Database\Seeders\DiagnosticRangeUESSeeder;
use Database\Seeders\PercentileTableUESSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El baremo UES 2026 —tabla entregada por el Departamento de Psicología de la
 * FMOcc— se carga con seeders dedicados para no mezclarlo con el de Montevideo.
 *
 * Motivo: los rangos diagnósticos de ambos baremos NO coinciden (Montevideo usa
 * III+ 51-74 / III- 26-49 / IV+ 11-25; la UES usa III 50-74 / IV 25-49 / IV- 10-24).
 * Si los rangos se mezclaran, un resultado de la UES podría clasificarse con la
 * tabla equivocada. Por eso `DiagnosticRangeUESSeeder` se invoca en exclusiva
 * desde `PercentileTableUESSeeder` y todo queda etiquetado con norm_group
 * `ues_2026`.
 */
class UesBaremoSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Bandas exactas de la tabla: [percentil_min, percentil_max, n.º, etiqueta, diagnóstico].
     */
    private const RANGOS_UES = [
        [95, 100, 1, 'I', 'Superior'],
        [90, 94, 2, 'II+', 'Superior al término medio'],
        [75, 89, 2, 'II', 'Superior al término medio'],
        [50, 74, 3, 'III', 'Término medio'],
        [25, 49, 4, 'IV', 'Inferior al término medio'],
        [10, 24, 4, 'IV-', 'Inferior al término medio'],
        [0, 9, 5, 'V', 'Deficiente mental'],
    ];

    /**
     * Puntajes directos por percentil y columna de edad de la tabla original.
     * Columnas: 12, 13-14, 15-16, 17-21, 22-35, 36-45, 46-55, 56-65.
     */
    private const BAREMO_UES = [
        95 => [52, 54, 56, 57, 57, 55, 53, 50],
        90 => [49, 51, 54, 55, 55, 53, 50, 47],
        75 => [44, 47, 50, 52, 52, 49, 46, 42],
        50 => [38, 41, 44, 47, 47, 43, 40, 36],
        25 => [31, 34, 37, 40, 40, 36, 32, 28],
        10 => [25, 28, 31, 33, 33, 29, 25, 21],
        5 => [21, 23, 26, 28, null, null, null, null],
    ];

    private const GRUPOS_EDAD = [
        [12, 12],
        [13, 14],
        [15, 16],
        [17, 21],
        [22, 35],
        [36, 45],
        [46, 55],
        [56, 65],
    ];

    public function test_el_seeder_ues_carga_los_siete_rangos_y_no_mezcla_montevideo(): void
    {
        // Se cargan primero los rangos de Montevideo para comprobar la separación.
        $this->seed(DiagnosticRangeSeeder::class);

        $this->seed(DiagnosticRangeUESSeeder::class);

        foreach (self::RANGOS_UES as [$min, $max, $numero, $etiqueta, $diagnostico]) {
            $this->assertDatabaseHas('diagnostic_ranges', [
                'norm_group' => 'ues_2026',
                'percentile_min' => $min,
                'percentile_max' => $max,
                'range_number' => $numero,
                'range_label' => $etiqueta,
                'diagnostic_label' => $diagnostico,
            ]);
        }

        $this->assertSame(7, DiagnosticRange::forNormGroup('ues_2026')->count());
        $this->assertSame(9, DiagnosticRange::forNormGroup('montevideo')->count());
    }

    public function test_cada_percentil_del_baremo_ues_cae_en_el_rango_que_le_corresponde(): void
    {
        $this->seed(DiagnosticRangeUESSeeder::class);

        $esperado = [
            95 => 'I',
            90 => 'II+',
            75 => 'II',
            50 => 'III',
            25 => 'IV',
            10 => 'IV-',
            5 => 'V',
        ];

        foreach ($esperado as $percentil => $etiqueta) {
            $rango = DiagnosticRange::forPercentile($percentil)
                ->forNormGroup('ues_2026')
                ->first();

            $this->assertNotNull($rango, "El percentil {$percentil} debe tener un rango UES.");
            $this->assertSame($etiqueta, $rango->range_label);
        }
    }

    public function test_el_seeder_del_baremo_ues_deja_el_percentil_table_completo(): void
    {
        $this->seed(PercentileTableUESSeeder::class);

        // 7 percentiles × 8 grupos de edad = 56, menos los 4 P5 inexistentes
        // para los grupos de 22 años en adelante.
        $this->assertSame(52, PercentileTable::forNormGroup('ues_2026')->count());

        // El seeder de rangos se ejecuta en el mismo paso.
        $this->assertSame(7, DiagnosticRange::forNormGroup('ues_2026')->count());

        // P5 solo existe para 12, 13-14, 15-16 y 17-21.
        $this->assertSame(
            4,
            PercentileTable::forNormGroup('ues_2026')->where('percentile', 5)->count()
        );
    }

    public function test_el_baremo_ues_coincide_punto_por_punto_con_la_tabla_del_psicologo(): void
    {
        $this->seed(PercentileTableUESSeeder::class);

        foreach (self::BAREMO_UES as $percentil => $puntajes) {
            foreach ($puntajes as $indice => $puntaje) {
                if ($puntaje === null) {
                    continue;
                }

                [$edadMin, $edadMax] = self::GRUPOS_EDAD[$indice];

                $this->assertDatabaseHas('percentile_tables', [
                    'age_min' => $edadMin,
                    'age_max' => $edadMax,
                    'raw_score' => $puntaje,
                    'percentile' => $percentil,
                    'norm_group' => 'ues_2026',
                ]);
            }
        }
    }

    public function test_repetir_el_seeder_no_duplica_el_baremo_ni_los_rangos(): void
    {
        $this->seed(PercentileTableUESSeeder::class);
        $this->seed(PercentileTableUESSeeder::class);

        $this->assertSame(52, PercentileTable::forNormGroup('ues_2026')->count());
        $this->assertSame(7, DiagnosticRange::forNormGroup('ues_2026')->count());
    }
}
