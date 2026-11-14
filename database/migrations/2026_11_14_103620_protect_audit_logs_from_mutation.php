<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['UPDATE' => 'update', 'DELETE' => 'delete'] as $event => $suffix) {
            DB::unprepared("CREATE TRIGGER audit_logs_deny_{$suffix} BEFORE {$event} ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit history is immutable.'");
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_deny_update');
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_deny_delete');
    }
};
