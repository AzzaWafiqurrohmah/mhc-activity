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
        Schema::create('reward_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reward_id')->constrained('rewards')->cascadeOnDelete();
            $table->string('type', 30);                              // App\RewardRuleType

            // type = min_purchase
            $table->unsignedBigInteger('min_amount')->nullable();
            $table->boolean('is_multiple')->default(false);
            $table->unsignedInteger('max_qty')->nullable();          // null = no limit

            // type = specific_product
            $table->string('product_note')->nullable();
            $table->unsignedInteger('min_qty')->nullable();          // null = any amount

            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reward_rules');
    }
};