<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pelanggan', function (Blueprint $table) {
            $table->id('id_pelanggan');
            $table->unsignedBigInteger('id_pengguna')->nullable()->unique();
            $table->string('nama_pelanggan', 100);
            $table->string('nomor_telepon', 20);
            $table->unsignedSmallInteger('jumlah_tidak_hadir')->default(0);
            $table->boolean('sering_tidak_hadir')->default(false);
            $table->text('catatan')->nullable();

            $table->foreign('id_pengguna', 'fk_pelanggan_pengguna')
                ->references('id_pengguna')
                ->on('pengguna')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggan');
    }
};
