<?php

namespace App\Support;

/**
 * Grupos normativos (baremos) que el sistema puede mostrar en el panel.
 *
 * El baremo vigente es el de la UES 2026: es el que cargan los seeders y el que
 * usa `ResultCalculatorService` para calcular percentiles y rangos. El de
 * Montevideo se conserva para historial/comparación y sigue disponible en las
 * pantallas de consulta, pero no es el que se muestra por defecto.
 */
final class NormGroup
{
    public const UES_2026 = 'ues_2026';

    public const MONTEVIDEO = 'montevideo';

    /**
     * Baremo que se muestra por defecto en el panel.
     */
    public static function default(): string
    {
        return self::UES_2026;
    }

    /**
     * Opciones para selects y filtros del panel: valor => etiqueta legible.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::UES_2026 => 'Baremo UES 2026',
            self::MONTEVIDEO => 'Baremo Montevideo',
        ];
    }

    public static function label(string $normGroup): string
    {
        return self::options()[$normGroup] ?? $normGroup;
    }
}
