<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('slot_terblokir');
    }

    public function down(): void
    {
        Schema::create('slot_terblokir', function (Blueprint $table) {
            $table->id('id_blokir');

            $table->unsignedBigInteger('id_lapangan');
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('alasan', 255);

            $table->unsignedBigInteger('id_pengguna');

            $table->index(['id_lapangan', 'tanggal'], 'idx_slot_terblokir_lapangan_tanggal');

            $table->foreign('id_lapangan', 'fk_slot_terblokir_lapangan')
                ->references('id_lapangan')
                ->on('lapangan')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('id_pengguna', 'fk_slot_terblokir_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('restrict')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE slot_terblokir ADD CONSTRAINT chk_slot_terblokir_waktu CHECK (jam_selesai > jam_mulai)');
    }
};
