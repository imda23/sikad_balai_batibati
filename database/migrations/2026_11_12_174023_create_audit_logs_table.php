<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('actor_username_snapshot', 100);
            $table->string('aksi', 100);
            $table->string('nama_entitas', 100);
            $table->string('id_entitas', 100);
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->text('alasan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('created_at');
            $table->index(['user_id', 'created_at']);
            $table->index(['nama_entitas', 'id_entitas']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
