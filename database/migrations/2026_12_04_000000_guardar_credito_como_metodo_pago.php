<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El método de pago "credito" se guarda en la orden (antes quedaba vacío y el recibo no
 * mostraba que era a crédito). Las ventas a crédito que ya existen también se marcan.
 *
 * En PostgreSQL el enum es una columna varchar con una restricción CHECK. Laravel no sabe
 * cambiar esa restricción de forma fiable, así que se reemplaza con SQL directo.
 */
return new class extends Migration
{
    private const VALORES_ANTES = ['efectivo', 'tarjeta', 'transferencia', 'mixto'];

    private const VALORES_AHORA = ['efectivo', 'tarjeta', 'transferencia', 'mixto', 'credito'];

    public function up(): void
    {
        if (! Schema::hasTable('ordens') || ! Schema::hasColumn('ordens', 'metodo_pago')) {
            return;
        }

        $this->cambiarValoresPermitidos(self::VALORES_AHORA);

        if (Schema::hasTable('ventas_credito')) {
            DB::table('ordens')
                ->whereNull('metodo_pago')
                ->whereIn('id', DB::table('ventas_credito')->select('orden_id'))
                ->update(['metodo_pago' => 'credito']);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('ordens') || ! Schema::hasColumn('ordens', 'metodo_pago')) {
            return;
        }

        DB::table('ordens')->where('metodo_pago', 'credito')->update(['metodo_pago' => null]);

        $this->cambiarValoresPermitidos(self::VALORES_ANTES);
    }

    private function cambiarValoresPermitidos(array $valores): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            // Otros motores (p. ej. pruebas con SQLite): Laravel sí puede cambiar el enum
            Schema::table('ordens', function (Blueprint $table) use ($valores) {
                $table->enum('metodo_pago', $valores)->nullable()->change();
            });

            return;
        }

        // Quitar las restricciones CHECK que existan sobre metodo_pago (el nombre lo asigna PostgreSQL)
        $restricciones = DB::select(
            "SELECT conname FROM pg_constraint
             WHERE conrelid = 'ordens'::regclass AND contype = 'c'
               AND pg_get_constraintdef(oid) LIKE '%metodo_pago%'"
        );

        foreach ($restricciones as $restriccion) {
            DB::statement('ALTER TABLE ordens DROP CONSTRAINT "'.$restriccion->conname.'"');
        }

        $lista = implode(', ', array_map(fn ($v) => "'".$v."'", $valores));
        DB::statement("ALTER TABLE ordens ADD CONSTRAINT ordens_metodo_pago_check CHECK (metodo_pago IN ({$lista}))");
    }
};
