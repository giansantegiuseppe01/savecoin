<?php

namespace App\Http\Controllers;

use App\Models\AbonoCredito;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Orden;
use App\Models\VentaCredito;
use App\Services\ReciboPdfService;
use App\Services\StockAlertService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio')
            ? Carbon::parse($request->input('fecha_inicio'))->startOfDay()
            : now()->startOfDay();
        $fechaFin = $request->input('fecha_fin')
            ? Carbon::parse($request->input('fecha_fin'))->endOfDay()
            : now()->endOfDay();
        $turno = $request->input('turno');
        $colaboradorId = $request->input('colaborador_id');

        $query = Orden::whereBetween('fecha_hora', [$fechaInicio, $fechaFin])
            ->whereNotIn('estado', ['anulada', 'abierta']);

        if ($turno) {
            $query->where('turno', $turno);
        }

        if ($colaboradorId) {
            $query->where('user_id', $colaboradorId);
        }

        $ordens = $query->get();

        // Obtener tasa de cambio
        $tasaCambio = Configuracion::getTasaCambio();

        // Alertas de stock
        $stockAlertService = new StockAlertService;
        $stockAlerts = $stockAlertService->getAlertCounters();
        $stockBajoItems = $stockAlertService->getLowStockItems();

        // KPIs (convertidos a BS con la tasa de cada orden, no con la tasa de hoy)
        $enBs = fn ($orden, $campo) => (float) $orden->{$campo}
            * ((float) $orden->tasa_cambio > 0 ? (float) $orden->tasa_cambio : $tasaCambio);

        $ventasBrutas = $ordens->where('tipo', 'venta')->sum(fn ($o) => $enBs($o, 'total'));
        $reembolsos = $ordens->where('tipo', 'reembolso')->sum(fn ($o) => $enBs($o, 'total'));
        $descuentos = $ordens->sum(fn ($o) => $enBs($o, 'descuento'));
        $ventasNetas = $ventasBrutas - $descuentos;
        $costoInsumos = $ordens->sum(fn ($o) => $enBs($o, 'costo_insumos'));
        $beneficioBruto = $ventasNetas - $costoInsumos;

        // Datos para gráfica (ventas por día)
        $ventasPorDia = Orden::whereBetween('fecha_hora', [$fechaInicio, $fechaFin])
            ->whereNotIn('estado', ['anulada', 'abierta'])
            ->where('tipo', 'venta')
            ->select(
                DB::raw('DATE(fecha_hora) as fecha'),
                DB::raw('SUM(total) as bruto'),
                DB::raw('SUM(descuento) as descuento'),
                DB::raw('SUM(total - descuento) as neto'),
                DB::raw('SUM(costo_insumos) as costo_insumos'),
                DB::raw('SUM(total - descuento - costo_insumos) as beneficio')
            )
            ->groupBy('fecha')
            ->orderBy('fecha')
            ->get();

        // Datos para tabla desglose diario
        // (ya en Bs, con la tasa de cada orden)
        $desgloseDiario = $ordens->where('tipo', 'venta')
            ->groupBy(fn ($o) => $o->fecha_hora->toDateString())
            ->sortKeys()
            ->map(function ($grupo, $fecha) use ($enBs) {
                $bruto = $grupo->sum(fn ($o) => $enBs($o, 'total'));
                $descuento = $grupo->sum(fn ($o) => $enBs($o, 'descuento'));
                $costo = $grupo->sum(fn ($o) => $enBs($o, 'costo_insumos'));

                return (object) [
                    'fecha' => $fecha,
                    'bruto' => $bruto,
                    'descuento' => $descuento,
                    'neto' => $bruto - $descuento,
                    'costo_insumos' => $costo,
                    'beneficio' => $bruto - $descuento - $costo,
                ];
            })
            ->values();

        // Guardar filtros para PDF
        $filtros = [
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'turno' => $turno,
            'colaborador_id' => $colaboradorId,
        ];

        $inicio = $this->resumenInicio($tasaCambio);

        return view('dashboard.index', compact(
            'inicio',
            'ventasBrutas',
            'reembolsos',
            'descuentos',
            'ventasNetas',
            'beneficioBruto',
            'ventasPorDia',
            'desgloseDiario',
            'fechaInicio',
            'fechaFin',
            'turno',
            'colaboradorId',
            'tasaCambio',
            'stockAlerts',
            'stockBajoItems',
            'filtros'
        ));
    }

    /**
     * Datos del inicio tipo CRM: saludo, resumen de hoy, deuda total y clientes con más deuda.
     * La deuda de un cliente = tickets abiertos + crédito pendiente (la misma regla de Clientes).
     */
    private function resumenInicio(float $tasaCambio): array
    {
        $hora = now()->hour;
        $saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');
        $nombre = explode(' ', trim((string) Auth::user()?->name))[0] ?? '';

        $vendidasHoy = Orden::where('tipo', 'venta')
            ->whereIn('estado', ['cerrada', 'completada'])
            ->whereBetween('fecha_hora', [now()->startOfDay(), now()->endOfDay()])
            ->get();

        $bsDe = fn ($orden) => (float) $orden->total
            * ((float) $orden->tasa_cambio > 0 ? (float) $orden->tasa_cambio : $tasaCambio);

        $abiertas = Orden::where('tipo', 'venta')->where('estado', 'abierta')->get();
        $ticketsAbiertosUsd = round((float) $abiertas->sum('total'), 2);

        // Deudores: solo las ventas a crédito pendientes (los tickets abiertos no son deuda)
        $deudores = Cliente::query()
            ->withSum(['ventasCredito as credito_pendiente' => fn ($q) => $q->pendientes()], 'saldo')
            ->get()
            ->map(fn ($c) => (object) [
                'id' => $c->id,
                'nombre' => trim($c->nombre.' '.$c->apellido),
                'credito' => round((float) $c->credito_pendiente, 2),
                'deuda' => round((float) $c->credito_pendiente, 2),
            ])
            ->filter(fn ($c) => $c->deuda > 0)
            ->sortByDesc('deuda')
            ->values();

        $creditoUsd = round((float) $deudores->sum('credito'), 2);
        $deudaTotalUsd = $creditoUsd;

        // Ventas de hoy separadas: al contado, a crédito (se cobran después) y cobros de deudas de hoy
        // PostgreSQL devuelve los IDs como texto: se convierten a número para comparar bien
        $idsCredito = VentaCredito::whereIn('orden_id', $vendidasHoy->pluck('id'))
            ->pluck('orden_id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $ventasCredito = $vendidasHoy->filter(fn ($o) => in_array((int) $o->id, $idsCredito, true));
        $ventasContado = $vendidasHoy->reject(fn ($o) => in_array((int) $o->id, $idsCredito, true));

        $cobrosHoy = AbonoCredito::whereBetween('created_at', [now()->startOfDay(), now()->endOfDay()])->get();
        $cobrosHoyBs = $cobrosHoy->sum(fn ($a) => (float) $a->monto
            * ((float) $a->tasa_cambio > 0 ? (float) $a->tasa_cambio : $tasaCambio));

        return [
            'saludo' => $saludo,
            'nombre' => $nombre,
            'ventas_hoy_count' => $vendidasHoy->count(),
            'ventas_hoy_usd' => round((float) $vendidasHoy->sum('total'), 2),
            'ventas_hoy_bs' => round((float) $vendidasHoy->sum($bsDe), 2),
            'ventas_contado_usd' => round((float) $ventasContado->sum('total'), 2),
            'ventas_credito_usd' => round((float) $ventasCredito->sum('total'), 2),
            'cobros_hoy_usd' => round((float) $cobrosHoy->sum('monto'), 2),
            'cobros_hoy_bs' => round((float) $cobrosHoyBs, 2),
            // Ingreso neto: dinero que realmente entró hoy (ventas de contado + cobros de deudas)
            'ingreso_neto_usd' => round((float) $ventasContado->sum('total') + (float) $cobrosHoy->sum('monto'), 2),
            'ingreso_neto_bs' => round((float) $ventasContado->sum($bsDe) + (float) $cobrosHoyBs, 2),
            'tickets_abiertos_count' => $abiertas->count(),
            'tickets_abiertos_usd' => $ticketsAbiertosUsd,
            'credito_usd' => $creditoUsd,
            'deuda_total_usd' => $deudaTotalUsd,
            'deuda_total_bs' => round($deudaTotalUsd * $tasaCambio, 2),
            'clientes_con_deuda' => $deudores->count(),
            'deudores' => $deudores,
        ];
    }

    public function pdf(Request $request)
    {
        $fechaInicio = $request->input('fecha_inicio')
            ? Carbon::parse($request->input('fecha_inicio'))->startOfDay()
            : now()->startOfDay();
        $fechaFin = $request->input('fecha_fin')
            ? Carbon::parse($request->input('fecha_fin'))->endOfDay()
            : now()->endOfDay();
        $turno = $request->input('turno');
        $colaboradorId = $request->input('colaborador_id');

        $query = Orden::whereBetween('fecha_hora', [$fechaInicio, $fechaFin])
            ->whereNotIn('estado', ['anulada', 'abierta']);

        if ($turno) {
            $query->where('turno', $turno);
        }

        if ($colaboradorId) {
            $query->where('user_id', $colaboradorId);
        }

        $ordens = $query->with(['user', 'cliente', 'detalles.producto'])->get();

        if ($ordens->isEmpty()) {
            return back()->with('error', 'No hay ventas en el período seleccionado para generar el PDF.');
        }

        $filtros = [
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'turno' => $turno,
            'colaborador_id' => $colaboradorId,
        ];

        $tasaCambio = Configuracion::getTasaCambio();

        // Calcular totales
        $ventasBrutas = $ordens->where('tipo', 'venta')->sum('total');
        $reembolsos = $ordens->where('tipo', 'reembolso')->sum('total');
        $descuentos = $ordens->sum('descuento');
        $ventasNetas = $ventasBrutas - $descuentos;
        $costoInsumos = $ordens->sum('costo_insumos');
        $beneficioBruto = $ventasNetas - $costoInsumos;

        $pdfService = new ReciboPdfService;

        return $pdfService->generarDashboard($ordens, $filtros, $tasaCambio, [
            'ventasBrutas' => $ventasBrutas,
            'reembolsos' => $reembolsos,
            'descuentos' => $descuentos,
            'ventasNetas' => $ventasNetas,
            'costoInsumos' => $costoInsumos,
            'beneficioBruto' => $beneficioBruto,
        ]);
    }

    public function getColaboradores()
    {
        $colaboradores = DB::table('users')
            ->whereIn('rol', ['empleado', 'admin'])
            ->select('id', 'nombre', 'apellido')
            ->orderBy('nombre')
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => trim($u->nombre.' '.$u->apellido),
            ]);

        return response()->json($colaboradores);
    }
}
