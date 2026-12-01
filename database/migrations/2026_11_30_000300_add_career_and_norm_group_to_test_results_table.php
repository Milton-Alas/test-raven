<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('test_results', function (Blueprint $table): void {
            // Los resultados previos al baremo UES fueron calculados con Montevideo.
            $table->string('norm_group')->default('montevideo')->index();

            // Snapshot de la carrera aplicada: cambios posteriores en el candidato
            // no alteran la carrera reportada para este resultado histórico.
            $table->foreignId('career_id')
                ->nullable()
                ->constrained('careers')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('test_results', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('career_id');
            $table->dropIndex(['norm_group']);
            $table->dropColumn('norm_group');
        });
    }
};
