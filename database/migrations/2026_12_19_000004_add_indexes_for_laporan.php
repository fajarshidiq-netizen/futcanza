<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservasi', function (Blueprint $table) {
            $table->index(['tanggal_main', 'status_reservasi', 'id_lapangan'], 'idx_reservasi_laporan_tanggal');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->index(['status_verifikasi', 'waktu_verifikasi'], 'idx_pembayaran_laporan_verifikasi');
            $table->index(['status_verifikasi', 'waktu_bayar'], 'idx_pembayaran_laporan_bayar');
        });

        Schema::table('rincian_reservasi', function (Blueprint $table) {
            $table->index('jam_mulai', 'idx_rincian_jam_mulai');
        });

        Schema::table('pengajuan_perubahan', function (Blueprint $table) {
            $table->index('status', 'idx_pengajuan_status');
        });
    }

    public function down(): void
    {
        Schema::table('pengajuan_perubahan', function (Blueprint $table) {
            $table->dropIndex('idx_pengajuan_status');
        });

        Schema::table('rincian_reservasi', function (Blueprint $table) {
            $table->dropIndex('idx_rincian_jam_mulai');
        });

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropIndex('idx_pembayaran_laporan_verifikasi');
            $table->dropIndex('idx_pembayaran_laporan_bayar');
        });

        Schema::table('reservasi', function (Blueprint $table) {
            $table->dropIndex('idx_reservasi_laporan_tanggal');
        });
    }
};
