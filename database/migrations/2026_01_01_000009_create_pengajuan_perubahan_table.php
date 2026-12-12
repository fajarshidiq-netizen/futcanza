<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_perubahan', function (Blueprint $table) {
            $table->id('id_pengajuan');
            $table->unsignedBigInteger('id_reservasi');
            $table->enum('jenis', ['pembatalan', 'perubahan_jadwal']);
            $table->date('tanggal_baru')->nullable();
            $table->time('jam_mulai_baru')->nullable();
            $table->time('jam_selesai_baru')->nullable();
            $table->text('alasan');
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->unsignedBigInteger('id_pemroses')->nullable();
            $table->dateTime('waktu_pengajuan')->useCurrent();
            $table->dateTime('waktu_diproses')->nullable();

            $table->foreign('id_reservasi', 'fk_pengajuan_reservasi')
                ->references('id_reservasi')
                ->on('reservasi')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('id_pemroses', 'fk_pengajuan_pemroses')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_perubahan');
    }
};
