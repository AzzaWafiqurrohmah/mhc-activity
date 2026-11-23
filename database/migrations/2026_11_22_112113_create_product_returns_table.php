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
        // create_product_returns_table
        Schema::create('product_returns', function (Blueprint $table) {
            $table->id();
            $table->date('returned_on')->index();
            $table->string('serial_number', 100)->index();

            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_barcode', 50);
            $table->string('product_name', 150);

            $table->unsignedBigInteger('total_price');
            $table->string('reason', 100)->index();
            $table->string('reason_other', 255)->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('created_by_name', 150);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_returs');
    }
};
