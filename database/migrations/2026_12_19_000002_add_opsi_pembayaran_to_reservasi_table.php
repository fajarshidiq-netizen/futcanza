<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->enum('opsi_pembayaran', ['dp', 'lunas'])->default('dp')->after('nominal_dp');
        });

        // Reservasi baru tidak lagi memakai batas waktu bayar. Scheduler tetap
        // berjalan untuk reservasi lama yang masih memiliki nilai batas.
        DB::statement('ALTER TABLE reservasi MODIFY COLUMN batas_waktu_bayar DATETIME NULL');
    }

    public function down(): void
    {
        DB::statement('UPDATE reservasi SET batas_waktu_bayar = waktu_dibuat WHERE batas_waktu_bayar IS NULL');
        DB::statement('ALTER TABLE reservasi MODIFY COLUMN batas_waktu_bayar DATETIME NOT NULL');

        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropColumn('opsi_pembayaran');
        });
    }
};
