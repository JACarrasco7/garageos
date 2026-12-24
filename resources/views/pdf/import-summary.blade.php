<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resumen Importación - GarageOS</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; font-size: 11pt; }
        .header { text-align: center; border-bottom: 2px solid #2563eb; padding-bottom: 15px; margin-bottom: 20px; }
        .header h1 { margin: 0; color: #2563eb; font-size: 22pt; }
        .header p { margin: 5px 0 0; color: #64748b; }
        .section { margin-bottom: 20px; page-break-inside: avoid; }
        .section h2 { color: #2563eb; font-size: 14pt; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 10px; }
        .grid { display: table; width: 100%; }
        .row { display: table-row; }
        .cell { display: table-cell; padding: 4px 8px; border-bottom: 1px solid #f1f5f9; }
        .label { font-weight: bold; width: 180px; color: #334155; }
        .value { color: #0f172a; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 9pt; }
        .badge-ok { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-review { background: #fee2e2; color: #991b1b; }
        .total { font-size: 16pt; font-weight: bold; color: #059669; }
        .margin-pos { color: #059669; }
        .margin-neg { color: #dc2626; }
        .footer { text-align: center; margin-top: 30px; color: #94a3b8; font-size: 9pt; }
    </style>
</head>
<body>
    <div class="header">
        <h1>RESUMEN DE IMPORTACIÓN</h1>
        <p>GarageOS · {{ $import->brand }} {{ $import->model }} ({{ $import->year }})</p>
        <p style="font-size:9pt;">Generado: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <!-- KPIs -->
    <div class="section">
        <h2>KPIs · Coste y Margen</h2>
        <div class="grid">
            <div class="row">
                <div class="cell label">Coste total (mínimo)</div>
                <div class="cell value">{{ number_format($valuation['total_cost'], 2) }}€</div>
            </div>
            <div class="row">
                <div class="cell label">Precio venta estimado</div>
                <div class="cell value">{{ number_format($valuation['sale_price'] ?? 0, 2) }}€</div>
            </div>
            <div class="row">
                <div class="cell label">Margen bruto</div>
                <div class="cell value {{ ($valuation['margin'] ?? 0) >= 0 ? 'margin-pos' : 'margin-neg' }}">
                    {{ number_format($valuation['margin'] ?? 0, 2) }}€
                </div>
            </div>
            <div class="row">
                <div class="cell label">Margen (%)</div>
                <div class="cell value">{{ number_format(($valuation['margin_pct'] ?? 0) * 100, 1) }}%</div>
            </div>
        </div>
    </div>

    <!-- Presupuesto -->
    <div class="section">
        <h2>Presupuesto Detallado</h2>
        <div class="grid">
            <div class="row"><div class="cell label">Precio compra</div><div class="cell value">{{ number_format($valuation['purchase_price'] ?? 0, 2) }}€</div></div>
            <div class="row"><div class="cell label">Logística viaje</div><div class="cell value">{{ number_format($valuation['logistics'] ?? 0, 2) }}€</div></div>
            <div class="row"><div class="cell label">ITV + DGT</div><div class="cell value">{{ number_format($valuation['itv_dgt'] ?? 0, 2) }}€</div></div>
            <div class="row"><div class="cell label">IEDMT</div><div class="cell value">{{ number_format($valuation['taxes']['iedmt'] ?? 0, 2) }}€</div></div>
            <div class="row"><div class="cell label">IVA</div><div class="cell value">{{ number_format($valuation['taxes']['vat'] ?? 0, 2) }}€</div></div>
            <div class="row"><div class="cell label">ITP estimado</div><div class="cell value">{{ number_format($valuation['taxes']['itp_estimate'] ?? 0, 2) }}€</div></div>
            <div class="row" style="border-top: 2px solid #2563eb;">
                <div class="cell label total">TOTAL</div>
                <div class="cell value total">{{ number_format($valuation['total_cost'], 2) }}€</div>
            </div>
        </div>
    </div>

    <!-- Comparables -->
    @if(!empty($comparables))
    <div class="section">
        <h2>Comparables de Mercado</h2>
        <table style="width:100%; border-collapse: collapse; font-size:9pt;">
            <thead>
                <tr style="background:#f8fafc;">
                    <th style="text-align:left; padding:4px;">Portal</th>
                    <th style="text-align:left; padding:4px;">Motor</th>
                    <th style="text-align:center; padding:4px;">Año</th>
                    <th style="text-align:center; padding:4px;">Km</th>
                    <th style="text-align:right; padding:4px;">Precio</th>
                </tr>
            </thead>
            <tbody>
                @foreach($comparables as $c)
                <tr>
                    <td style="padding:4px;">{{ $c['portal'] ?? '' }}</td>
                    <td style="padding:4px;">{{ $c['motor'] ?? '' }}</td>
                    <td style="text-align:center; padding:4px;">{{ $c['year'] ?? '' }}</td>
                    <td style="text-align:center; padding:4px;">{{ number_format($c['km'] ?? 0) }}</td>
                    <td style="text-align:right; padding:4px;">{{ number_format($c['price'] ?? 0) }}€</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <p style="margin-top:8px; font-weight:bold;">
            Precio medio comparables: {{ number_format($comparables_avg, 2) }}€
        </p>
    </div>
    @endif

    <!-- Progreso -->
    <div class="section">
        <h2>Progreso Importación</h2>
        <div class="grid">
            <div class="row">
                <div class="cell label">Paso actual</div>
                <div class="cell value">{{ $import->current_step?->getLabel() ?? 'N/A' }}</div>
            </div>
            <div class="row">
                <div class="cell label">Estado</div>
                <div class="cell value">
                    <span class="badge {{ $import->status === 'completed' ? 'badge-ok' : 'badge-pending' }}">
                        {{ ucfirst($import->status) }}
                    </span>
                </div>
            </div>
            <div class="row">
                <div class="cell label">Documentos verificados</div>
                <div class="cell value">{{ $documents_verified }}/{{ $documents_total }}</div>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>Este resumen es informativo. Verifica siempre la normativa vigente antes de decidir.</p>
        <p>GarageOS · {{ config('app.name') }}</p>
    </div>
</body>
</html>