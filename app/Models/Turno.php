<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Turno extends Model
{
    use HasFactory;

    protected $fillable = [
        'codigo',
        'user_id',
        'usuario_nombre',
        'fecha',
        'hora_apertura',
        'hora_cierre',
        'estado', // 'abierto', 'cerrado'
        'total_ventas',
        'numero_ordenes',
        'monto_apertura',
        'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'hora_apertura' => 'datetime',
        'hora_cierre' => 'datetime',
        'total_ventas' => 'decimal:4',
        'monto_apertura' => 'decimal:4',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ordens(): HasMany
    {
        return $this->hasMany(Orden::class);
    }

    /**
     * Verificar si el turno está abierto
     */
    public function isAbierto(): bool
    {
        return $this->estado === 'abierto';
    }

    /**
     * Verificar si el turno está cerrado
     */
    public function isCerrado(): bool
    {
        return $this->estado === 'cerrado';
    }

    /**
     * Generar código del turno
     */
    public static function generarCodigo(User $user): string
    {
        $fecha = now()->format('d/m/Y');
        $nombreUsuario = strtoupper($user->nombre.' '.$user->apellido);
        $numeroSecuencia = now()->format('His'); // Hora minuto segundo para unicidad

        return "TURNO {$nombreUsuario} - {$fecha} - {$numeroSecuencia}";
    }

    /**
     * Cerrar turno y calcular totales
     */
    public function cerrar(): void
    {
        $this->estado = 'cerrado';
        $this->hora_cierre = now();
        $this->total_ventas = $this->totalVentasUsd();
        $this->numero_ordenes = $this->ordens()->where('estado', 'cerrada')->sinCredito()->count();
        $this->save();
    }

    /**
     * Total del turno en USD: ventas cerradas (sin crédito) más los abonos a deudas a crédito
     * cobrados durante el turno. Es el monto que debe estar en caja y en el libro contable.
     */
    public function totalVentasUsd(): float
    {
        $ventas = (float) $this->ordens()->where('estado', 'cerrada')->sinCredito()->sum('total');

        return round($ventas + (float) AbonoCredito::where('turno_id', $this->id)->sum('monto'), 2);
    }

    /**
     * Total del turno en bolívares: cada venta se convierte con su propia tasa (la vigente cuando se
     * vendió) y cada abono con la tasa con la que se cobró. Incluye los abonos, igual que totalVentasUsd().
     */
    public function totalVentasBs(): float
    {
        $tasaActual = (float) Configuracion::getTasaCambio();

        $ventasBs = $this->ordens()->where('estado', 'cerrada')->sinCredito()->get()->sum(function ($orden) use ($tasaActual) {
            $tasa = (float) $orden->tasa_cambio > 0 ? (float) $orden->tasa_cambio : $tasaActual;

            return (float) $orden->total * $tasa;
        });

        $abonosBs = AbonoCredito::where('turno_id', $this->id)->get()->sum(function ($abono) use ($tasaActual) {
            $tasa = (float) $abono->tasa_cambio > 0 ? (float) $abono->tasa_cambio : $tasaActual;

            return (float) $abono->monto * $tasa;
        });

        return round($ventasBs + $abonosBs, 2);
    }

    /**
     * Resumen del turno para el reporte impreso al cerrar: totales y recaudación por método de pago
     * (USD y Bs; cada orden se convierte con su propia tasa).
     */
    public function resumenCierre(): array
    {
        $tasaActual = (float) Configuracion::getTasaCambio();
        $metodos = [];
        $totalUsd = 0.0;
        $totalBs = 0.0;
        $cantidad = 0;

        foreach ($this->ordens()->where('estado', 'cerrada')->sinCredito()->get() as $orden) {
            $tasa = (float) $orden->tasa_cambio > 0 ? (float) $orden->tasa_cambio : $tasaActual;
            $usd = (float) $orden->total;
            $metodo = $orden->metodo_pago ?: 'sin_metodo';

            $metodos[$metodo] ??= ['metodo' => $metodo, 'ordenes' => 0, 'total_usd' => 0.0, 'total_bs' => 0.0];
            $metodos[$metodo]['ordenes']++;
            $metodos[$metodo]['total_usd'] += $usd;
            $metodos[$metodo]['total_bs'] += $usd * $tasa;

            $totalUsd += $usd;
            $totalBs += $usd * $tasa;
            $cantidad++;
        }

        // Cobros de deudas a crédito hechos durante este turno: entran a caja con su forma de pago
        foreach (AbonoCredito::where('turno_id', $this->id)->get() as $abono) {
            $tasa = (float) $abono->tasa_cambio > 0 ? (float) $abono->tasa_cambio : $tasaActual;
            $usd = (float) $abono->monto;
            $metodo = $abono->forma_pago ?: 'sin_metodo';

            $metodos[$metodo] ??= ['metodo' => $metodo, 'ordenes' => 0, 'total_usd' => 0.0, 'total_bs' => 0.0];
            $metodos[$metodo]['total_usd'] += $usd;
            $metodos[$metodo]['total_bs'] += $usd * $tasa;

            $totalUsd += $usd;
            $totalBs += $usd * $tasa;
        }

        return [
            'turno_id' => $this->id,
            'codigo' => $this->codigo,
            'usuario' => $this->usuario_nombre,
            'hora_apertura' => $this->hora_apertura?->toIso8601String(),
            'hora_cierre' => $this->hora_cierre?->toIso8601String(),
            'numero_ordenes' => $cantidad,
            'total_usd' => round($totalUsd, 2),
            'total_bs' => round($totalBs, 2),
            'metodos' => array_values(array_map(fn ($m) => [
                'metodo' => $m['metodo'],
                'ordenes' => $m['ordenes'],
                'total_usd' => round($m['total_usd'], 2),
                'total_bs' => round($m['total_bs'], 2),
            ], $metodos)),
        ];
    }

    /**
     * Busca el turno al que pertenece una venta hecha sin conexión: el del mismo usuario que estaba
     * abierto en el momento de la venta; si no hay, el turno abierto actual del usuario.
     */
    public static function paraVentaSincronizada(int $userId, \DateTimeInterface|string $fechaHora): ?self
    {
        // Se normaliza a la zona horaria de la app: comparar el texto ISO (con 'T' y desfase)
        // contra las fechas de la base de datos daba resultados erróneos.
        $momento = \Illuminate\Support\Carbon::parse($fechaHora)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');

        return static::where('user_id', $userId)
            ->where('hora_apertura', '<=', $momento)
            ->where(fn ($q) => $q->whereNull('hora_cierre')->orWhere('hora_cierre', '>=', $momento))
            ->orderByDesc('hora_apertura')
            ->first()
            ?? static::where('user_id', $userId)->where('estado', 'abierto')->first();
    }

    /**
     * Asocia al turno una venta sincronizada tarde. Si el turno ya estaba cerrado, actualiza sus
     * totales y asienta la diferencia en el libro contable (el cierre original no la incluía).
     */
    public function incorporarVentaTardia(Orden $orden, ?int $userId): void
    {
        Orden::whereKey($orden->getKey())->update(['turno_id' => $this->id]);

        if (! $this->isCerrado() || $orden->estado !== 'cerrada' || $orden->tipo !== 'venta') {
            return;
        }

        $this->total_ventas = $this->totalVentasUsd();
        $this->numero_ordenes = $this->ordens()->where('estado', 'cerrada')->sinCredito()->count();
        $this->save();

        $tasa = (float) $orden->tasa_cambio > 0 ? (float) $orden->tasa_cambio : (float) Configuracion::getTasaCambio();
        $montoBs = round((float) $orden->total * $tasa, 2);
        if ($montoBs <= 0) {
            return;
        }

        app(\App\Services\LibroContableService::class)->registrar([
            'fecha' => now()->toDateString(),
            'tipo_movimiento' => 'entrada',
            'monto' => $montoBs,
            'descripcion' => $this->getDescripcionContable().' · venta sincronizada tarde, recibo '.$orden->numero_recibo.' (USD '.number_format((float) $orden->total, 2).')',
            'referencia' => 'turno_'.$this->id.'_tardia_'.$orden->numero_recibo,
            'categoria_id' => CategoriaLibroContable::where('nombre', 'Ventas')->value('id'),
        ], $userId);
    }

    /**
     * Generar descripción para libro contable
     */
    public function getDescripcionContable(): string
    {
        $nombreUsuario = strtoupper($this->usuario_nombre);

        return "TURNO {$nombreUsuario}";
    }
}
