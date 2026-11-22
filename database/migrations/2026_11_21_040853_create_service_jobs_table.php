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
        // create_service_jobs_table
        Schema::create('service_jobs', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id')->index();   // barang yang diinput bersamaan berbagi kode ini
            $table->string('receipt_no', 50)->nullable()->index();
            $table->string('member_no', 50)->nullable()->index();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_barcode', 50);
            $table->string('product_name', 150);
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->string('division_name', 100)->nullable();

            $table->dateTime('started_at')->index();
            $table->dateTime('finished_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();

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
        Schema::dropIfExists('service_jobs');
    }
};
