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
        Schema::table('rewards', function (Blueprint $table) {
            $table->string('source', 10)->default('brand')->after('type')->index();   // brand | store
        });

        Schema::table('reward_stock_outs', function (Blueprint $table) {
            $table->string('approved_by', 10)->nullable()->after('notes');             // mod | sm | rm, null = sesuai ketentuan
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reward_stock_outs', function (Blueprint $table) {
            $table->dropColumn('approved_by');
        });

        Schema::table('rewards', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });
    }
};