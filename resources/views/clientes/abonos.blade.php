@extends('layouts.sidebar')

@section('title', 'Historial de abonos - SaveCoin POS')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h1 class="h3 mb-1"><i class="bi bi-clock-history me-2"></i>Historial de abonos</h1>
        <p class="text-muted mb-0">Cobros de deudas a crédito: quién cobró, cuándo, cómo y con qué referencia.</p>
    </div>
    <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver a clientes
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card sc-metrica h-100">
            <div class="card-body">
                <span class="sc-etiqueta"><i class="bi bi-cash-stack me-1"></i>Total cobrado (USD)</span>
                <div class="sc-cifra">${{ number_format($totalUsd, 2) }}</div>
                <small class="text-muted">Según los filtros aplicados</small>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card sc-metrica h-100">
            <div class="card-body">
                <span class="sc-etiqueta"><i class="bi bi-cash me-1"></i>Total cobrado (Bs)</span>
                <div class="sc-cifra">Bs {{ number_format($totalBs, 2) }}</div>
                <small class="text-muted">Cada abono con la tasa del día que se cobró</small>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <form action="{{ route('clientes.abonos.historial') }}" method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Cliente</label>
                <input type="text" name="buscar" class="form-control" placeholder="Nombre o cédula"
                       value="{{ request('buscar') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Desde</label>
                <input type="date" name="desde" class="form-control" value="{{ request('desde') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Hasta</label>
                <input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label">Forma de pago</label>
                <select name="forma_pago" class="form-select">
                    <option value="">Todas</option>
                    @foreach($formasPago as $forma)
                        <option value="{{ $forma->nombre }}" {{ request('forma_pago') === $forma->nombre ? 'selected' : '' }}>{{ $forma->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Referencia</label>
                <input type="text" name="referencia" class="form-control" placeholder="Nº de referencia"
                       value="{{ request('referencia') }}">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filtrar</button>
                <a href="{{ route('clientes.abonos.historial') }}" class="btn btn-outline-secondary">Limpiar</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha y hora</th>
                        <th>Cliente</th>
                        <th>Recibo</th>
                        <th class="text-end">Monto (USD)</th>
                        <th class="text-end">Tasa</th>
                        <th class="text-end">Monto (Bs)</th>
                        <th>Forma de pago</th>
                        <th>Ref. bancaria</th>
                        <th>Cobrado por</th>
                        <th>Turno</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($abonos as $abono)
                    <tr>
                        <td class="text-nowrap">{{ $abono->created_at?->timezone(config('app.timezone'))->format('d/m/Y h:i a') }}</td>
                        <td>
                            <strong>{{ $abono->ventaCredito?->cliente?->nombre }} {{ $abono->ventaCredito?->cliente?->apellido }}</strong>
                            <div class="small text-muted">C.I: {{ $abono->ventaCredito?->cliente?->cedula ?? '—' }}</div>
                        </td>
                        <td class="text-nowrap">{{ $abono->ventaCredito?->orden?->numero_recibo ?? '—' }}</td>
                        <td class="text-end fw-bold">${{ number_format($abono->monto, 2) }}</td>
                        <td class="text-end text-muted">{{ number_format((float) $abono->tasa_cambio, 2) }}</td>
                        <td class="text-end">Bs {{ number_format((float) $abono->monto * (float) $abono->tasa_cambio, 2) }}</td>
                        <td>{{ $abono->forma_pago ?: '—' }}</td>
                        <td class="font-monospace">{{ $abono->referencia ?: '—' }}</td>
                        <td>{{ $abono->user?->name ?? '—' }}</td>
                        <td class="small text-muted text-nowrap">{{ $abono->turno?->codigo ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">No hay abonos con esos filtros.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <small class="text-muted">{{ $abonos->total() }} {{ $abonos->total() === 1 ? 'abono' : 'abonos' }}</small>
            {{ $abonos->links() }}
        </div>
    </div>
</div>
@endsection
