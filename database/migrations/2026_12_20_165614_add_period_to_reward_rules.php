<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reward_rules', function (Blueprint $table) {
            $table->date('valid_from')->nullable()->after('notes');
            $table->date('valid_until')->nullable()->after('valid_from');
            $table->boolean('until_stock_out')->default(false)->after('valid_until');
            $table->string('until_stock_out_by_name', 150)->nullable()->after('until_stock_out');
            $table->timestamp('until_stock_out_at')->nullable()->after('until_stock_out_by_name');
        });

        // Hadiah yang tadinya nonaktif: semua ketentuannya dibuat berakhir kemarin,
        // supaya perilaku Cek Hadiah tetap sama seperti sebelumnya.
        DB::table('reward_rules')
            ->whereIn('reward_id', DB::table('rewards')->where('is_active', false)->select('id'))
            ->update(['valid_until' => today()->subDay()->toDateString()]);

        Schema::table('rewards', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('rewards', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('min_stock');
        });

        Schema::table('reward_rules', function (Blueprint $table) {
            $table->dropColumn([
                'valid_from', 'valid_until', 'until_stock_out',
                'until_stock_out_by_name', 'until_stock_out_at',
            ]);
        });
    }
};