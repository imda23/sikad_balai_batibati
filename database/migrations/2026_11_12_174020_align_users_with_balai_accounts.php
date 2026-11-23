<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('users')->exists()) {
            throw new RuntimeException('Existing accounts require a separate reviewed conversion before this migration.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('username', 30)->charset('ascii')->collation('ascii_bin')->unique();
            $table->foreignId('kader_id')->nullable()->unique()->constrained('kader');
            $table->enum('role', ['admin', 'kader'])->default('kader');
            $table->boolean('status_aktif')->default(false);
            $table->boolean('wajib_ganti_password')->default(true);
        });
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_kader_check
            CHECK ((role = 'admin' AND kader_id IS NULL) OR (role = 'kader' AND kader_id IS NOT NULL))");
    }

    public function down(): void
    {
        if (DB::table('users')->exists()) {
            throw new RuntimeException('Rollback with existing accounts requires a separate reviewed recovery.');
        }

        DB::statement('ALTER TABLE users DROP CHECK users_role_kader_check');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['kader_id']);
            $table->dropUnique(['kader_id']);
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'kader_id', 'role', 'status_aktif', 'wajib_ganti_password']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
