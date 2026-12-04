@extends('layouts.sidebar')

@section('title', 'Dashboard - SaveCoin POS')

@section('content')
<!-- INICIO: saludo, resumen del día, deudas y accesos rápidos -->
<section class="sc-inicio mb-5">
    <div class="sc-saludo mb-4">
        <p class="sc-fecha mb-1">{{ now()->locale('es')->translatedFormat('l, d \d\e F Y') }}</p>
        <h1 class="sc-titulo mb-1">{{ $inicio['saludo'] }}{{ $inicio['nombre'] ? ', '.$inicio['nombre'] : '' }}</h1>
        <p class="text-muted mb-0">Este es el resumen de hoy.</p>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6 col-xl-3">
            <div class="card sc-metrica h-100">
                <div class="card-body">
                    <span class="sc-etiqueta"><i class="bi bi-cart-check me-1"></i>Ventas totales de hoy</span>
                    <div class="sc-cifra">${{ number_format($inicio['ventas_hoy_usd'], 2) }}</div>
                    <small class="text-muted d-block">Bs {{ number_format($inicio['ventas_hoy_bs'], 2) }} · {{ $inicio['ventas_hoy_count'] }} {{ $inicio['ventas_hoy_count'] === 1 ? 'venta' : 'ventas' }}</small>
                    <small class="d-block mt-2"><strong>Ingreso neto:</strong> ${{ number_format($inicio['ingreso_neto_usd'], 2) }} (Bs {{ number_format($inicio['ingreso_neto_bs'], 2) }})</small>
                    <small class="text-muted d-block">Por cobrar (crédito): ${{ number_format($inicio['ventas_credito_usd'], 2) }}</small>
                    <small class="text-muted d-block">Cobros de deudas hoy: ${{ number_format($inicio['cobros_hoy_usd'], 2) }}</small>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card sc-metrica h-100">
                <div class="card-body">
                    <span class="sc-etiqueta"><i class="bi bi-receipt-cutoff me-1"></i>Tickets abiertos</span>
                    <div class="sc-cifra">${{ number_format($inicio['tickets_abiertos_usd'], 2) }}</div>
                    <small class="text-muted">{{ $inicio['tickets_abiertos_count'] }} {{ $inicio['tickets_abiertos_count'] === 1 ? 'ticket' : 'tickets' }} por cobrar</small>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card sc-metrica sc-metrica-deuda h-100">
                <div class="card-body">
                    <span class="sc-etiqueta"><i class="bi bi-wallet2 me-1"></i>Deuda total</span>
                    <div class="sc-cifra">${{ number_format($inicio['deuda_total_usd'], 2) }}</div>
                    <small>Bs {{ number_format($inicio['deuda_total_bs'], 2) }} · {{ $inicio['clientes_con_deuda'] }} {{ $inicio['clientes_con_deuda'] === 1 ? 'cliente' : 'clientes' }}</small>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="card sc-metrica h-100">
                <div class="card-body">
                    <span class="sc-etiqueta"><i class="bi bi-box-seam me-1"></i>Stock bajo</span>
                    <div class="sc-cifra">{{ $stockAlerts['stock_bajo'] }}</div>
                    <small class="text-muted">de {{ $stockAlerts['total_insumos'] }} insumos{{ $stockAlerts['stock_critico'] > 0 ? ' · '.$stockAlerts['stock_critico'].' críticos' : '' }}</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Deudas: total y clientes con más deuda -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-wallet2 me-2"></i>Deudas por cliente</span>
                    <a href="{{ route('clientes.index', ['con_deuda' => 1]) }}" class="small text-decoration-none">Ver todos</a>
                </div>
                <div class="card-body">
                    @forelse($inicio['deudores']->take(6) as $deudor)
                    <a href="{{ route('clientes.index', ['con_deuda' => 1, 'buscar' => $deudor->nombre]) }}" class="sc-fila-deuda">
                        <span class="sc-avatar-deuda">{{ mb_strtoupper(mb_substr($deudor->nombre, 0, 1)) }}</span>
                        <span class="flex-grow-1 min-w-0">
                            <strong class="d-block text-truncate">{{ $deudor->nombre }}</strong>
                            <small class="text-muted">
                                @if($deudor->tickets > 0) Tickets ${{ number_format($deudor->tickets, 2) }} @endif
                                @if($deudor->tickets > 0 && $deudor->credito > 0) · @endif
                                @if($deudor->credito > 0) Crédito ${{ number_format($deudor->credito, 2) }} @endif
                            </small>
                        </span>
                        <span class="fw-bold text-nowrap">${{ number_format($deudor->deuda, 2) }}</span>
                    </a>
                    @empty
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-check2-circle fs-3 d-block mb-2 text-success"></i>
                        No hay deudas pendientes.
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Accesos rápidos -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-lightning-charge me-2"></i>Accesos rápidos</div>
                <div class="card-body">
                    <div class="sc-accesos">
                        <a href="{{ route('clientes.index') }}" class="sc-acceso"><i class="bi bi-people"></i>Clientes</a>
                        <a href="{{ route('recibos.index') }}" class="sc-acceso"><i class="bi bi-receipt"></i>Recibos</a>
                        <a href="{{ route('productos.index') }}" class="sc-acceso"><i class="bi bi-basket"></i>Productos</a>
                        <a href="{{ route('inventario.index') }}" class="sc-acceso"><i class="bi bi-box-seam"></i>Inventario</a>
                        <a href="{{ route('libro-contable.index') }}" class="sc-acceso"><i class="bi bi-book"></i>Libro</a>
                        <a href="{{ route('cuentas-por-pagar.index') }}" class="sc-acceso"><i class="bi bi-wallet"></i>Por pagar</a>
                        <a href="{{ route('reportes.ventas-productos') }}" class="sc-acceso"><i class="bi bi-bar-chart-line"></i>Reportes</a>
                        <a href="{{ route('configuracion.index') }}" class="sc-acceso"><i class="bi bi-gear"></i>Ajustes</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="sc-divisor mb-4"><span>Análisis financiero</span></div>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="h4 mb-3"><i class="bi bi-speedometer2 me-2"></i>Dashboard financiero</h2>

        <!-- Filtros -->
        <div class="card mb-4">
            <div class="card-body">
                <form action="{{ route('dashboard.index') }}" method="GET" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Fecha Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control"
                               value="{{ $fechaInicio->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Fecha Fin</label>
                        <input type="date" name="fecha_fin" class="form-control"
                               value="{{ $fechaFin->format('Y-m-d') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Turno</label>
                        <select name="turno" class="form-select">
                            <option value="">Todos</option>
                            <option value="mañana" {{ $turno === 'mañana' ? 'selected' : '' }}>Mañana</option>
                            <option value="tarde" {{ $turno === 'tarde' ? 'selected' : '' }}>Tarde</option>
                            <option value="noche" {{ $turno === 'noche' ? 'selected' : '' }}>Noche</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Colaborador</label>
                        <select name="colaborador_id" class="form-select" id="colaboradorSelect">
                            <option value="">Todos</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button type="submit" class="btn btn-primary flex-grow-1">
                            <i class="bi bi-funnel me-1"></i>Filtrar
                        </button>
                        <a href="{{ route('dashboard.pdf', request()->query()) }}" class="btn btn-success" target="_blank">
                            <i class="bi bi-file-earmark-pdf"></i>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- KPIs -->
<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card kpi-card bg-primary">
            <i class="bi bi-cash-stack kpi-icon"></i>
            <h6 class="card-title">Ventas Brutas</h6>
            <div class="kpi-value">Bs {{ number_format($ventasBrutas, 2) }}</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card kpi-card bg-danger">
            <i class="bi bi-arrow-return-left kpi-icon"></i>
            <h6 class="card-title">Reembolsos</h6>
            <div class="kpi-value">Bs {{ number_format($reembolsos, 2) }}</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card kpi-card bg-warning">
            <i class="bi bi-percent kpi-icon"></i>
            <h6 class="card-title">Descuentos</h6>
            <div class="kpi-value">Bs {{ number_format($descuentos, 2) }}</div>
        </div>
    </div>
    <div class="col-md-3 mb-3">
        <div class="card kpi-card bg-success">
            <i class="bi bi-graph-up-arrow kpi-icon"></i>
            <h6 class="card-title">Beneficio Bruto</h6>
            <div class="kpi-value">Bs {{ number_format($beneficioBruto, 2) }}</div>
        </div>
    </div>
</div>

<!-- Alertas de Stock -->
@if($stockAlerts['stock_bajo'] > 0)
<div class="row mb-4">
    <div class="col-12">
        <div class="card bg-white text-dark border border-danger border-2">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Alertas de Stock Bajo
                </h5>
                <p class="card-text mb-2">
                    <strong>{{ $stockAlerts['stock_bajo'] }}</strong> de {{ $stockAlerts['total_insumos'] }} insumos con stock bajo ({{ $stockAlerts['porcentaje_bajo'] }}%)
                    @if($stockAlerts['stock_critico'] > 0)
                        <span class="badge bg-danger text-white ms-2">{{ $stockAlerts['stock_critico'] }} críticos</span>
                    @endif
                </p>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 text-dark">
                        <thead>
                            <tr>
                                <th>Insumo</th>
                                <th>Stock Actual</th>
                                <th>Stock Mínimo</th>
                                <th>Unidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stockBajoItems->take(5) as $insumo)
                            <tr>
                                <td>{{ $insumo->nombre }}</td>
                                <td class="{{ $insumo->stock_actual < 0 ? 'text-danger fw-bold' : 'text-dark' }}">
                                    {{ number_format($insumo->stock_actual, 2) }}
                                </td>
                                <td>{{ number_format($insumo->stock_minimo, 2) }}</td>
                                <td>{{ $insumo->unidad_medida }}</td>
                            </tr>
                            @endforeach
                            @if($stockBajoItems->count() > 5)
                            <tr>
                                <td colspan="4" class="text-center">
                                    <small>... y {{ $stockBajoItems->count() - 5 }} más</small>
                                </td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <a href="{{ route('inventario.index') }}" class="btn btn-sm btn-outline-danger mt-2">
                    <i class="bi bi-box-seam me-1"></i>Ver Inventario
                </a>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Gráfica de Ventas -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-graph-up me-2"></i>Tendencia de Ventas</h5>
            </div>
            <div class="card-body">
                <canvas id="ventasChart" height="100"></canvas>
                @if($desgloseDiario->isEmpty())
                    <p class="text-muted text-center mt-3 mb-0">No hay ventas en el período seleccionado.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Tabla de Desglose Diario -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi bi-table me-2"></i>Desglose Diario de Ventas</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Fecha</th>
                                <th class="text-end">Ventas Brutas (BS)</th>
                                <th class="text-end">Descuentos (BS)</th>
                                <th class="text-end">Ventas Netas (BS)</th>
                                <th class="text-end">Costo Insumos (BS)</th>
                                <th class="text-end">Beneficio (BS)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($desgloseDiario as $dia)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($dia->fecha)->format('d/m/Y') }}</td>
                                <td class="text-end">Bs {{ number_format($dia->bruto, 2) }}</td>
                                <td class="text-end text-danger">Bs {{ number_format($dia->descuento, 2) }}</td>
                                <td class="text-end fw-bold">Bs {{ number_format($dia->neto, 2) }}</td>
                                <td class="text-end">Bs {{ number_format($dia->costo_insumos, 2) }}</td>
                                <td class="text-end fw-bold {{ $dia->beneficio >= 0 ? 'text-success' : 'text-danger' }}">
                                    Bs {{ number_format($dia->beneficio, 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">No hay datos disponibles para el período seleccionado</td>
                            </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="table-dark">
                            <tr>
                                <th class="fw-bold">TOTAL</th>
                                <th class="text-end fw-bold">Bs {{ number_format($desgloseDiario->sum('bruto'), 2) }}</th>
                                <th class="text-end fw-bold">Bs {{ number_format($desgloseDiario->sum('descuento'), 2) }}</th>
                                <th class="text-end fw-bold">Bs {{ number_format($desgloseDiario->sum('neto'), 2) }}</th>
                                <th class="text-end fw-bold">Bs {{ number_format($desgloseDiario->sum('costo_insumos'), 2) }}</th>
                                <th class="text-end fw-bold">Bs {{ number_format($desgloseDiario->sum('beneficio'), 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Cargar colaboradores
    fetch('/api/colaboradores')
        .then(response => response.json())
        .then(data => {
            const select = document.getElementById('colaboradorSelect');
            data.forEach(colaborador => {
                const option = document.createElement('option');
                option.value = colaborador.id;
                option.textContent = colaborador.name;
                if (colaborador.id == '{{ $colaboradorId }}') {
                    option.selected = true;
                }
                select.appendChild(option);
            });
        });

    // Gráfica de ventas
    const ctx = document.getElementById('ventasChart').getContext('2d');
    
    @php
        // Mismos datos que la tabla diaria (ya en Bs). Se convierten a número: PostgreSQL
        // devuelve las sumas como texto y Chart.js no dibuja series de texto.
        $fechas = $desgloseDiario->map(fn ($d) => \Carbon\Carbon::parse($d->fecha)->format('d/m'))->values()->all();
        $netos = $desgloseDiario->map(fn ($d) => round((float) $d->neto, 2))->values()->all();
        $beneficios = $desgloseDiario->map(fn ($d) => round((float) $d->beneficio, 2))->values()->all();
    @endphp

    new Chart(ctx, {
        type: 'line',
        data: {
            labels: {!! json_encode($fechas) !!},
            datasets: [
                {
                    label: 'Ventas Netas',
                    data: {!! json_encode($netos) !!},
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.1)',
                    tension: 0.1,
                    fill: true
                },
                {
                    label: 'Beneficio Bruto',
                    data: {!! json_encode($beneficios) !!},
                    borderColor: 'rgb(108, 117, 125)',
                    backgroundColor: 'rgba(108, 117, 125, 0.1)',
                    tension: 0.1,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.dataset.label + ': Bs ' + context.parsed.y.toLocaleString('es-VE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Bs ' + Number(value).toLocaleString('es-VE', {maximumFractionDigits: 0});
                        }
                    }
                }
            }
        }
    });
});
</script>
@endpush
