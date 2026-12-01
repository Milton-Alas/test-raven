<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * B.6 — Corrige la norma de los resultados ya existentes.
 *
 * La migración inicial agregó `test_results.norm_group` con default `montevideo`
 * cuando se aplicó en desarrollo. El equipo confirmó que no hay resultados
 * históricos calculados con el baremo de Montevideo, así que los registros
 * existentes se etiquetan con la norma vigente (UES 2026) y la columna pasa a
 * tener ese default. No se edita la migración ya aplicada: se corrige aquí.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('test_results')
            ->where('norm_group', 'montevideo')
            ->update(['norm_group' => 'ues_2026']);

        Schema::table('test_results', function (Blueprint $table): void {
            $table->string('norm_group')->default('ues_2026')->change();
        });
    }

    public function down(): void
    {
        Schema::table('test_results', function (Blueprint $table): void {
            $table->string('norm_group')->default('montevideo')->change();
        });
    }
};
