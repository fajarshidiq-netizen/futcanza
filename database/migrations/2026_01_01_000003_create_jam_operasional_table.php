<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jam_operasional', function (Blueprint $table) {
            $table->id('id_jam_operasional');
            $table->unsignedBigInteger('id_lapangan');
            $table->enum('hari', ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu']);
            $table->time('jam_buka');
            $table->time('jam_tutup');

            $table->unique(['id_lapangan', 'hari'], 'uq_jam_operasional_lapangan_hari');

            $table->foreign('id_lapangan', 'fk_jam_operasional_lapangan')
                ->references('id_lapangan')
                ->on('lapangan')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE jam_operasional ADD CONSTRAINT chk_jam_operasional_waktu CHECK (jam_tutup > jam_buka)');
    }

    public function down(): void
    {
        Schema::dropIfExists('jam_operasional');
    }
};
