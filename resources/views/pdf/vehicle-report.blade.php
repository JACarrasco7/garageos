<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial de {{ $vehicle->brand }} {{ $vehicle->model }}</title>
    <style>
        @page { margin: 36px 40px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 21px; margin: 0; color: #1F4FBF; }
        h2 { font-size: 14px; margin: 22px 0 8px; color: #1F4FBF; }
        table { width: 100%; border-collapse: collapse; }
        td, th { text-align: left; vertical-align: top; padding: 6px 8px 6px 0; }
        .rows th { border-bottom: 1px solid #1F4FBF; font-size: 10px; }
        .rows td { border-bottom: 1px solid #e5e7eb; }
        .muted { color: #6b7280; }
        .small { font-size: 9px; }
        .label { color: #6b7280; font-size: 9px; }
        .value { font-size: 12px; font-weight: bold; }
        .nowrap { white-space: nowrap; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
@php($km = fn ($value) => number_format($value, 0, ',', '.').' km')
@php($number = fn ($value) => number_format($value, 0, ',', '.'))
<table>
    <tr>
        <td>
            <h1>{{ $vehicle->brand }} {{ $vehicle->model }}</h1>
            <p class="muted">{{ $vehicle->year }} · {{ $plate }} · Informe del {{ now()->format('d/m/Y') }}</p>
        </td>
        <td style="width: 110px; text-align: center; padding-right: 0;">
            <img src="{{ $qr }}" width="96" height="96" alt="">
            <div class="small muted">Historial al día</div>
        </td>
    </tr>
</table>

<h2>El coche</h2>
<table>
    <tr>
        <td><div class="label">Kilómetros</div><div class="value">{{ $km($vehicle->current_km) }}</div></td>
        <td><div class="label">Combustible</div><div class="value">{{ ucfirst($vehicle->fuel_type?->value ?? '—') }}</div></td>
        <td><div class="label">Motor</div><div class="value">{{ $vehicle->specs?->engine_cc ? $number($vehicle->specs->engine_cc).' cc' : '—' }}</div></td>
        <td><div class="label">Potencia</div><div class="value">{{ $vehicle->specs?->power_hp ? $number($vehicle->specs->power_hp).' CV' : '—' }}</div></td>
        @if($itv)
            <td>
                <div class="label">ITV hasta</div>
                <div class="value">
                    {{ $itv['next_date'] ? \Illuminate\Support\Carbon::parse($itv['next_date'])->format('d/m/Y') : '—' }}
                    @if($itv['estimated'])<span class="small muted">Orientativa</span>@endif
                </div>
            </td>
        @endif
    </tr>
</table>

<h2>Qué respalda este historial</h2>
<table class="rows">
    <tr><td>Trabajos apuntados</td><td>{{ $summary['entries'] }}</td></tr>
    <tr><td>Con factura guardada</td><td>{{ $summary['with_invoice'] }}</td></tr>
    <tr><td>Confirmados por el taller</td><td>{{ $summary['confirmed'] }}</td></tr>
    @if($summary['first_date'])
        <tr><td>Periodo</td><td>{{ \Illuminate\Support\Carbon::parse($summary['first_date'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($summary['last_date'])->format('d/m/Y') }}</td></tr>
    @endif
    <tr>
        <td>Kilómetros</td>
        <td>{{ $summary['km_consistent'] ? 'Todas las lecturas ('.$summary['km_readings'].') van en orden' : 'Hay lecturas que no cuadran entre sí' }}</td>
    </tr>
    @if($perYear)
        <tr><td>Uso medio</td><td>{{ $km($perYear) }} al año</td></tr>
    @endif
</table>

<h2>Mantenimiento</h2>
@if($entries->isEmpty())
    <p class="muted">Todavía no hay trabajos apuntados.</p>
@else
    <table class="rows">
        <thead><tr><th>Fecha</th><th>Kilómetros</th><th>Trabajo</th><th>Respaldo</th></tr></thead>
        <tbody>
        @foreach($entries as $entry)
            <tr>
                <td class="nowrap">{{ $entry->service_date->format('d/m/Y') }}</td>
                <td class="nowrap">{{ $entry->km_at_service !== null ? $km($entry->km_at_service) : '—' }}</td>
                <td><strong>{{ $entry->title }}</strong>@if($entry->description)<br><span class="muted">{{ $entry->description }}</span>@endif</td>
                <td>{{ collect([$entry->is_verified && $entry->workshop ? 'Confirmado por '.$entry->workshop->name : null, $entry->hasInvoice() ? 'Con factura' : null])->filter()->join(', ') ?: 'Dicho por el dueño' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

<p class="small muted" style="margin-top: 20px;">
    Los datos los introduce el propietario en GarageOS. Solo están comprobados por un tercero los trabajos que confirma un taller. Pide ver las facturas originales antes de comprar.<br>
    {{ $shareUrl }}
</p>
</body>
</html>
