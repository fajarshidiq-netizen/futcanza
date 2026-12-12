<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rincian_reservasi', function (Blueprint $table) {
            $table->id('id_rincian');
            $table->unsignedBigInteger('id_reservasi');
            $table->time('jam_mulai');
            $table->enum('kategori_jam', ['biasa', 'sibuk']);
            $table->decimal('tarif_diterapkan', 12, 2);

            $table->unique(['id_reservasi', 'jam_mulai'], 'uq_rincian_reservasi_jam');

            $table->foreign('id_reservasi', 'fk_rincian_reservasi')
                ->references('id_reservasi')
                ->on('reservasi')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE rincian_reservasi ADD CONSTRAINT chk_rincian_tarif CHECK (tarif_diterapkan >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_reservasi');
    }
};
