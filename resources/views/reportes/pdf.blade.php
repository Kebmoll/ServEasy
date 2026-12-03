<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    {{--DejaVu Sans viene con dompdf y soporta acentos y la ñ--}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
        h1 { font-size: 18px; margin-bottom: 2px; }
        h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #999; padding-bottom: 3px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 6px; border-bottom: 1px solid #ddd; text-align: left; }
        th { background: #f0f0f0; }
        .der { text-align: right; }
        .total { font-size: 14px; font-weight: bold; }
        .muted { color: #777; }
    </style>
</head>
<body>
    @php
        $nombresServicio = ['electrico' => 'Eléctrico', 'plomeria' => 'Plomería', 'mecanico' => 'Mecánico'];
    @endphp

    <h1>ServEasy - Reporte</h1>
    <p class="muted">Periodo: {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} · Generado el {{ now()->format('d/m/Y H:i') }}</p>

    <h2>Ingresos del periodo</h2>
    <p class="total">${{ number_format($ingresosTotal, 2) }}</p>
    <table>
        <tr><th>Método</th><th class="der">Monto</th></tr>
        @forelse ($porMetodo as $metodo => $total)
            <tr><td>{{ \App\Models\Pago::METODOS[$metodo] }}</td><td class="der">${{ number_format($total, 2) }}</td></tr>
        @empty
            <tr><td colspan="2" class="muted">Sin pagos en este periodo.</td></tr>
        @endforelse
    </table>

    <h2>Servicios más pedidos</h2>
    <table>
        <tr><th>Servicio</th><th class="der">Citas agendadas</th></tr>
        @forelse ($servicios as $tipo => $total)
            <tr><td>{{ $nombresServicio[$tipo] }}</td><td class="der">{{ $total }}</td></tr>
        @empty
            <tr><td colspan="2" class="muted">Sin citas en este periodo.</td></tr>
        @endforelse
    </table>

    <h2>Por técnico</h2>
    <table>
        <tr><th>Técnico</th><th>Citas agendadas</th><th class="der">Ingresos</th></tr>
        @foreach ($tecnicos as $t)
            <tr><td>{{ $t['nombre'] }}</td><td>{{ $t['servicios'] }}</td><td class="der">${{ number_format($t['ingresos'], 2) }}</td></tr>
        @endforeach
    </table>

    <h2>Clientes con pagos pendientes</h2>
    <p class="total">Total por cobrar: ${{ number_format($deudores->sum('saldo'), 2) }}</p>
    <table>
        <tr><th>Cliente</th><th>Teléfono</th><th>Órdenes</th><th class="der">Saldo</th></tr>
        @forelse ($deudores as $d)
            <tr>
                <td>{{ $d['cliente']->nombre }}</td>
                <td>{{ $d['cliente']->telefono }}</td>
                <td>{{ $d['ordenes'] }}</td>
                <td class="der">${{ number_format($d['saldo'], 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">Ningún cliente tiene saldo pendiente.</td></tr>
        @endforelse
    </table>
</body>
</html>