<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_transaksi', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->unsignedBigInteger('id_reservasi');
            $table->unsignedBigInteger('id_pengguna')->nullable();
            $table->enum('status_sebelum', [
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'dikonfirmasi',
                'dibatalkan',
                'selesai',
                'tidak_hadir',
            ])->nullable();
            $table->enum('status_sesudah', [
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'dikonfirmasi',
                'dibatalkan',
                'selesai',
                'tidak_hadir',
            ]);
            $table->string('keterangan', 255)->nullable();
            $table->dateTime('waktu_perubahan')->useCurrent();

            $table->foreign('id_reservasi', 'fk_riwayat_reservasi')
                ->references('id_reservasi')
                ->on('reservasi')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('id_pengguna', 'fk_riwayat_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_transaksi');
    }
};
