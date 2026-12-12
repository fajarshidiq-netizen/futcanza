<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif', function (Blueprint $table) {
            $table->id('id_tarif');
            $table->unsignedBigInteger('id_lapangan');
            $table->enum('kategori_jam', ['biasa', 'sibuk']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->decimal('tarif_per_jam', 12, 2);

            $table->foreign('id_lapangan', 'fk_tarif_lapangan')
                ->references('id_lapangan')
                ->on('lapangan')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        DB::statement('ALTER TABLE tarif ADD CONSTRAINT chk_tarif_waktu CHECK (jam_selesai > jam_mulai)');
        DB::statement('ALTER TABLE tarif ADD CONSTRAINT chk_tarif_nominal CHECK (tarif_per_jam >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif');
    }
};
