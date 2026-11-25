<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('online_sales', function (Blueprint $table) {
        $table->id();
        $table->date('sold_on')->index();
        $table->string('receipt_no', 50)->unique();
        $table->string('customer_name', 150);
        $table->string('customer_phone', 30);
        $table->string('phone_search', 30)->nullable()->index();
        $table->string('customer_address', 500)->nullable();
        $table->unsignedBigInteger('total');
        $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $table->string('created_by_name', 150);
        $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        $table->timestamps();
    });

    Schema::create('online_sale_items', function (Blueprint $table) {
        $table->id();
        $table->foreignId('online_sale_id')->constrained('online_sales')->cascadeOnDelete();
        $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
        $table->string('product_barcode', 50)->index();
        $table->string('product_name', 150);
        $table->unsignedInteger('quantity');
        $table->unsignedBigInteger('price');   // total harga untuk qty ini (sudah dikali qty)
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('online_sale_items');
        Schema::dropIfExists('online_sales');
    }
};
