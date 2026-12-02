<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Listado de Resultados</title>
    <style>
        @page { margin: 22px 26px; }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1f2937;
            font-size: 10pt;
            margin: 0;
        }

        .header {
            display: table;
            width: 100%;
            border-bottom: 3px solid #0047AB;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }

        .header-left {
            display: table-cell;
            vertical-align: middle;
        }

        .header-right {
            display: table-cell;
            vertical-align: middle;
            text-align: right;
            width: 70px;
        }

        .title {
            font-size: 16pt;
            color: #0047AB;
            margin: 0;
        }

        .subtitle {
            font-size: 8.5pt;
            color: #4b5563;
            margin: 3px 0 0 0;
        }

        .scope {
            margin: 8px 0 12px 0;
            padding: 8px 10px;
            background: #E8F0FF;
            border-left: 4px solid #0047AB;
            font-size: 9.5pt;
        }

        .scope .muted {
            color: #4b5563;
            font-size: 8.5pt;
        }

        .group-title {
            font-size: 11.5pt;
            color: #0047AB;
            margin: 16px 0 6px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #d1d5db;
            page-break-after: avoid;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            page-break-inside: auto;
        }

        thead { display: table-header-group; }

        th {
            background: #0047AB;
            color: #ffffff;
            font-size: 8pt;
            padding: 6px 4px;
            text-align: left;
        }

        td {
            border-bottom: 1px solid #e5e7eb;
            padding: 5px 4px;
            font-size: 8pt;
            vertical-align: top;
        }

        tr:nth-child(even) td { background: #F8FBFF; }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 7.5pt;
            font-weight: bold;
        }

        .apto { background: #D1FAE5; color: #065F46; }
        .no-apto { background: #FEE2E2; color: #991B1B; }
        .sin-clasificar { background: #E5E7EB; color: #374151; }

        .empty {
            color: #6b7280;
            font-size: 9.5pt;
            margin: 18px 0;
        }

        .footer {
            margin-top: 18px;
            font-size: 8pt;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
        }
    </style>
</head>
<body>
    @php
        $grupos = $resultados
            ->groupBy(fn ($resultado) => $resultado->career_name ?? 'Sin carrera')
            ->sortKeys();

        $total = $resultados->count();
        $aptos = $resultados->filter(fn ($resultado) => $resultado->is_apto === true)->count();
        $noAptos = $resultados->filter(fn ($resultado) => $resultado->is_apto === false)->count();
        $sinClasificar = $total - $aptos - $noAptos;
    @endphp

    <div class="header">
        <div class="header-left">
            <h1 class="title">Listado de Resultados</h1>
            <p class="subtitle">Test de Matrices Progresivas de Raven — Baremo UES 2026</p>
            <p class="subtitle">Universidad de El Salvador · Facultad Multidisciplinaria de Occidente</p>
        </div>
        <div class="header-right">
            @if(file_exists(public_path('logo/ues1.png')))
                <img src="{{ public_path('logo/ues1.png') }}" style="width: 60px;" alt="Logo UES">
            @endif
        </div>
    </div>

    <div class="scope">
        @if($career)
            <strong>Carrera:</strong> {{ $career->name }}@if($career->code) ({{ $career->code }})@endif
        @else
            <strong>Consolidado general:</strong> todas las carreras
        @endif
        <br>
        <span class="muted">
            Generado el {{ now()->format('d/m/Y H:i') }} ·
            {{ $total }} resultado(s) ·
            APTO: {{ $aptos }} ·
            NO APTO: {{ $noAptos }}@if($sinClasificar > 0) ·
            Sin clasificar: {{ $sinClasificar }}@endif
        </span>
    </div>

    @forelse($grupos as $carreraNombre => $filas)
        <div class="group-title">{{ $carreraNombre }} ({{ $filas->count() }})</div>

        <table>
            <thead>
                <tr>
                    <th>Candidato</th>
                    <th>Identificación</th>
                    <th>Edad</th>
                    <th>Percentil</th>
                    <th>Rango</th>
                    <th>Clasificación</th>
                    <th>Condición</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                @foreach($filas->sortBy(fn ($resultado) => $resultado->candidate?->name ?? '') as $resultado)
                    @php
                        $candidate = $resultado->candidate;
                        $identificacion = ($candidate && (
                            $candidate->isMinor() === true
                            || ($candidate->dui_nit === null && $candidate->id_aspirante !== null)
                        ))
                            ? $candidate->id_aspirante
                            : $candidate?->dui_nit;
                        $fecha = $resultado->testSession?->started_at ?? $resultado->created_at;
                    @endphp
                    <tr>
                        <td>{{ $candidate?->name ?? 'N/D' }}</td>
                        <td>{{ $identificacion ?? 'N/D' }}</td>
                        <td>{{ $candidate?->age ?? 'N/D' }}</td>
                        <td>{{ $resultado->percentile !== null ? $resultado->percentile.'%' : 'N/D' }}</td>
                        <td>{{ $resultado->diagnostic_range_roman ?: 'N/D' }}</td>
                        <td>{{ $resultado->diagnostic_label ?? 'N/D' }}</td>
                        <td>
                            <span class="badge {{ $resultado->is_apto === true ? 'apto' : ($resultado->is_apto === false ? 'no-apto' : 'sin-clasificar') }}">
                                {{ $resultado->apto_label }}
                            </span>
                        </td>
                        <td>{{ optional($fecha)->format('d/m/Y') ?? 'N/D' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p class="empty">No hay resultados para los filtros seleccionados.</p>
    @endforelse

    <div class="footer">
        <p><strong>Informe generado el {{ now('America/El_Salvador')->format('d/m/Y H:i') }}</strong></p>
        <p>Baremo UES 2026 · Test de Matrices Progresivas de Raven — Escala General.</p>
    </div>
</body>
</html>
