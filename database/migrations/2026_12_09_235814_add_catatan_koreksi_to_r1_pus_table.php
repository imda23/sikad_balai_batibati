<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('r1_pus', function (Blueprint $table): void {
            $table->string('catatan_koreksi', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('r1_pus', function (Blueprint $table): void {
            $table->dropColumn('catatan_koreksi');
        });
    }
};
