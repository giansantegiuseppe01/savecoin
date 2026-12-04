<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El método de pago "credito" se guarda en la orden (antes quedaba vacío y el recibo no
 * mostraba que era a crédito). Las ventas a crédito que ya existen también se marcan.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ordens') || ! Schema::hasColumn('ordens', 'metodo_pago')) {
            return;
        }

        Schema::table('ordens', function (Blueprint $table) {
            $table->enum('metodo_pago', ['efectivo', 'tarjeta', 'transferencia', 'mixto', 'credito'])
                ->nullable()
                ->change();
        });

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

        Schema::table('ordens', function (Blueprint $table) {
            $table->enum('metodo_pago', ['efectivo', 'tarjeta', 'transferencia', 'mixto'])
                ->nullable()
                ->change();
        });
    }
};
