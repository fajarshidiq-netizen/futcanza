<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservasi', function (Blueprint $table) {
            $table->id('id_reservasi');
            $table->string('kode_reservasi', 20)->unique();
            $table->unsignedBigInteger('id_pelanggan');
            $table->unsignedBigInteger('id_lapangan');
            $table->date('tanggal_main');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->unsignedTinyInteger('lama_sewa');
            $table->decimal('total_biaya', 12, 2);
            $table->decimal('nominal_dp', 12, 2);
            $table->dateTime('batas_waktu_bayar');
            $table->enum('status_reservasi', [
                'menunggu_pembayaran',
                'menunggu_verifikasi',
                'dikonfirmasi',
                'dibatalkan',
                'selesai',
                'tidak_hadir',
            ])->default('menunggu_pembayaran');
            $table->unsignedBigInteger('id_pembuat');
            $table->dateTime('waktu_dibuat')->useCurrent();

            $table->index(['id_lapangan', 'tanggal_main', 'jam_mulai'], 'idx_reservasi_cek_bentrok');

            $table->foreign('id_pelanggan', 'fk_reservasi_pelanggan')
                ->references('id_pelanggan')
                ->on('pelanggan')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_lapangan', 'fk_reservasi_lapangan')
                ->references('id_lapangan')
                ->on('lapangan')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_pembuat', 'fk_reservasi_pembuat')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE reservasi ADD CONSTRAINT chk_reservasi_waktu CHECK (jam_selesai > jam_mulai)');
        DB::statement('ALTER TABLE reservasi ADD CONSTRAINT chk_reservasi_lama_sewa CHECK (lama_sewa > 0)');
        DB::statement('ALTER TABLE reservasi ADD CONSTRAINT chk_reservasi_total_biaya CHECK (total_biaya >= 0)');
        DB::statement('ALTER TABLE reservasi ADD CONSTRAINT chk_reservasi_nominal_dp CHECK (nominal_dp >= 0 AND nominal_dp <= total_biaya)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi');
    }
};
