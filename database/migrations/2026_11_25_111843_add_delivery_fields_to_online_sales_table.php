<?php

// database/migrations/2026_11_25_120000_add_delivery_fields_to_online_sales_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_sales', function (Blueprint $table) {
            // Teks biasa, bukan enum. Nullable supaya transaksi lama tetap valid; wajib diisi lewat validasi form.
            $table->string('delivery_type', 30)->nullable()->index()->after('customer_phone');
            $table->string('kelurahan', 100)->nullable()->after('customer_address');
            $table->string('kecamatan', 100)->nullable()->after('kelurahan');
        });
    }

    public function down(): void
    {
        Schema::table('online_sales', function (Blueprint $table) {
            $table->dropIndex(['delivery_type']);
            $table->dropColumn(['delivery_type', 'kelurahan', 'kecamatan']);
        });
    }
};