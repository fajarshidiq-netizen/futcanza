<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('midtrans_order_id', 64)->nullable()->unique()->after('bukti_pembayaran');
            $table->string('midtrans_token', 255)->nullable()->after('midtrans_order_id');
            $table->text('midtrans_redirect_url')->nullable()->after('midtrans_token');
        });

        DB::statement("ALTER TABLE pembayaran MODIFY COLUMN jenis ENUM('dp', 'pelunasan', 'lunas') NOT NULL");
        DB::statement("ALTER TABLE pembayaran MODIFY COLUMN metode ENUM('transfer', 'tunai', 'qris') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE pembayaran MODIFY COLUMN jenis ENUM('dp', 'pelunasan') NOT NULL");
        DB::statement("ALTER TABLE pembayaran MODIFY COLUMN metode ENUM('transfer', 'tunai') NOT NULL");

        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropUnique(['midtrans_order_id']);
            $table->dropColumn(['midtrans_order_id', 'midtrans_token', 'midtrans_redirect_url']);
        });
    }
};
