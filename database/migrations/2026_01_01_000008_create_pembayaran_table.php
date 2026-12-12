<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id('id_pembayaran');
            $table->unsignedBigInteger('id_reservasi');
            $table->enum('jenis', ['dp', 'pelunasan']);
            $table->enum('metode', ['transfer', 'tunai']);
            $table->decimal('jumlah', 12, 2);
            $table->string('bukti_pembayaran', 255)->nullable();
            $table->enum('status_verifikasi', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->text('alasan_penolakan')->nullable();
            $table->unsignedBigInteger('id_pemverifikasi')->nullable();
            $table->dateTime('waktu_bayar')->useCurrent();
            $table->dateTime('waktu_verifikasi')->nullable();

            $table->foreign('id_reservasi', 'fk_pembayaran_reservasi')
                ->references('id_reservasi')
                ->on('reservasi')
                ->onDelete('restrict')
                ->onUpdate('cascade');

            $table->foreign('id_pemverifikasi', 'fk_pembayaran_pemverifikasi')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE pembayaran ADD CONSTRAINT chk_pembayaran_jumlah CHECK (jumlah > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
