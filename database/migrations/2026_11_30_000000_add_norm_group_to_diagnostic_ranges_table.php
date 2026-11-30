<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diagnostic_ranges', function (Blueprint $table): void {
            $table->string('norm_group')->default('montevideo')->after('id');
            $table->index(['norm_group', 'percentile_min', 'percentile_max']);
        });
    }

    public function down(): void
    {
        Schema::table('diagnostic_ranges', function (Blueprint $table): void {
            $table->dropIndex(['norm_group', 'percentile_min', 'percentile_max']);
            $table->dropColumn('norm_group');
        });
    }
};
