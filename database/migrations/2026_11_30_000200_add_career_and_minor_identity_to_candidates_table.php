<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table): void {
            $table->foreignId('career_id')
                ->nullable()
                ->constrained('careers')
                ->restrictOnDelete();
            $table->string('id_aspirante', 100)->nullable()->unique();
            $table->date('birth_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('career_id');
            $table->dropUnique(['id_aspirante']);
            $table->dropColumn(['id_aspirante', 'birth_date']);
        });
    }
};
