<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plkb', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');
            $table->id();
            $table->char('nik', 16)->charset('ascii')->collation('ascii_bin')->unique();
            $table->string('nip', 30)->collation('utf8mb4_bin')->nullable()->unique();
            $table->string('nama_lengkap', 150);
            $table->string('jenis_kelamin', 20);
            $table->string('tempat_lahir', 100);
            $table->date('tanggal_lahir');
            $table->text('alamat');
            $table->string('no_hp', 20);
            $table->string('pangkat_golongan', 100)->nullable();
            $table->string('jabatan', 100);
            $table->string('status_kepegawaian', 100);
            $table->string('pendidikan_terakhir', 100)->nullable();
            $table->date('tanggal_mulai_tugas');
            $table->boolean('status_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plkb');
    }
};
