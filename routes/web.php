<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Staff\DailyLogController;
use App\Http\Controllers\Sm\LogController;
use App\Http\Controllers\Sm\TodayController;
use App\Http\Controllers\Sm\RecapController;
use App\Http\Controllers\Admin\TaskController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\PinController;
use App\Http\Controllers\Staff\Cs\ComplaintController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Staff\Cs\MemberController;
use App\Http\Controllers\Staff\Cs\OnlineSaleController;
use App\Http\Controllers\Staff\Cs\ProductReturnController;
use App\Http\Controllers\Staff\Cs\RewardCheckController;
use App\Http\Controllers\Staff\Cs\RewardController;
use App\Http\Controllers\Staff\Cs\RewardRuleController;
use App\Http\Controllers\Staff\Cs\RewardStockInController;
use App\Http\Controllers\Staff\Cs\RewardStockOutController;
use App\Http\Controllers\Staff\Cs\ServiceAnalysisController;
use App\Http\Controllers\Staff\Cs\ServiceJobController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route(auth()->user()->role->homeRoute()));
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::put('/pin', [PinController::class, 'update'])->middleware('throttle:5,1')->name('pin.update');

});

Route::middleware(['auth', 'role:staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [DailyLogController::class, 'index'])->name('dashboard');
    Route::get('/riwayat', [DailyLogController::class, 'history'])->name('history');
    Route::post('/log', [DailyLogController::class, 'store'])->name('logs.store');
    Route::put('/log', [DailyLogController::class, 'update'])->name('logs.update');
});

Route::middleware(['auth', 'role:staff'])->prefix('staff/cs')->name('staff.cs.')->group(function () {

    $placeholder = fn (string $module) => fn () => view('staff.module-placeholder', [
        'title' => config("modules.{$module}.label"),
    ]);

    Route::get('do',$placeholder('cs_do'))->middleware('module:cs_do')->name('do.index');
    Route::middleware('module:cs_wa')->prefix('wa')->name('wa.')->group(function () {
        Route::get('/', [OnlineSaleController::class, 'index'])->name('index');
        Route::post('/', [OnlineSaleController::class, 'store'])->name('store');
        Route::get('export', [OnlineSaleController::class, 'export'])->name('export');
        Route::get('products/lookup', [OnlineSaleController::class, 'productLookup'])->name('products.lookup');
        Route::get('members/lookup', [OnlineSaleController::class, 'memberLookup'])->name('members.lookup');
        Route::put('{onlineSale}', [OnlineSaleController::class, 'update'])->name('update');
        Route::get('create', [OnlineSaleController::class, 'create'])->name('create');
        Route::get('{onlineSale}/edit', [OnlineSaleController::class, 'edit'])->name('edit');
    });
    Route::middleware('module:cs_member')->group(function () {
        Route::get('member', [MemberController::class, 'index'])->name('member.index');
        Route::post('member', [MemberController::class, 'store'])->name('member.store');
        Route::put('member/{member}', [MemberController::class, 'update'])->name('member.update');
        Route::get('member/export', [MemberController::class, 'export'])->name('member.export');
        Route::get('member/template', [MemberController::class, 'template'])->name('member.template');
        Route::post('member/import', [MemberController::class, 'import'])->name('member.import');
    });
    Route::middleware('module:cs_claim')->prefix('claim')->name('claim.')->group(function () {
        Route::get('/', [ProductReturnController::class, 'index'])->name('index');
        Route::post('/', [ProductReturnController::class, 'store'])->name('store');
        Route::get('export', [ProductReturnController::class, 'export'])->name('export');
        Route::get('products/lookup', [ProductReturnController::class, 'productLookup'])->name('products.lookup');
        Route::put('{productReturn}', [ProductReturnController::class, 'update'])->name('update');
    });
    Route::middleware('module:cs_reward')->prefix('reward')->name('reward.')->group(function () {
        Route::get('/', [RewardController::class, 'index'])->name('index');
        Route::post('/', [RewardController::class, 'store'])->name('store');
        Route::put('{reward}', [RewardController::class, 'update'])->name('update');

        Route::get('stock-ins', [RewardStockInController::class, 'index'])->name('stock-ins.index');
        Route::get('stock-ins/export', [RewardStockInController::class, 'export'])->name('stock-ins.export');
        Route::post('stock-ins', [RewardStockInController::class, 'store'])->name('stock-ins.store');

        Route::get('stock-outs', [RewardStockOutController::class, 'index'])->name('stock-outs.index');
        Route::get('stock-outs/export', [RewardStockOutController::class, 'export'])->name('stock-outs.export');
        Route::post('stock-outs', [RewardStockOutController::class, 'store'])->name('stock-outs.store');
        Route::get('members/lookup', [RewardStockOutController::class, 'memberLookup'])->name('members.lookup');
        Route::get('rules', [RewardRuleController::class, 'index'])->name('rules.index');

        Route::get('rules/check', RewardCheckController::class)->name('rules.check');

        Route::post('rules', [RewardRuleController::class, 'store'])->name('rules.store');

        Route::put('rules/{rule}', [RewardRuleController::class, 'update'])->name('rules.update');
        Route::put('rules/{rule}/continuation', [RewardRuleController::class, 'continuation'])->name('rules.continuation');

        Route::delete('rules/{rule}', [RewardRuleController::class, 'destroy'])->name('rules.destroy');
        Route::put('{reward}/rule-settings', [RewardRuleController::class, 'settings'])->name('rules.settings');
        Route::get('export', [RewardController::class, 'export'])->name('export');
    });
    Route::middleware('module:cs_service')->prefix('service')->name('service.')->group(function () {
        Route::get('/', [ServiceJobController::class, 'index'])->name('index');
        Route::post('/', [ServiceJobController::class, 'store'])->name('store');
        Route::get('export', [ServiceJobController::class, 'export'])->name('export');
        Route::get('products/lookup', [ServiceJobController::class, 'productLookup'])->name('products.lookup');
        Route::get('analysis', [ServiceAnalysisController::class, 'index'])->name('analysis');

        Route::put('{serviceJob}', [ServiceJobController::class, 'update'])->name('update');
        Route::patch('{serviceJob}/finish', [ServiceJobController::class, 'finish'])->name('finish');
    });

    Route::prefix('complaint')->name('complaint.')->group(function () {
        Route::get('/', [ComplaintController::class, 'index'])->name('index');
        Route::get('/analisis', [ComplaintController::class, 'analysis'])->name('analysis');
        Route::get('/produk-lookup', [ComplaintController::class, 'productLookup'])->name('products.lookup');
        Route::post('/', [ComplaintController::class, 'store'])->name('store');
        Route::put('/{complaint}', [ComplaintController::class, 'update'])->name('update');
    });
});


Route::middleware(['auth', 'role:sm'])->prefix('sm')->name('sm.')->group(function () {
    // sementara placeholder, nanti diganti controller sendiri
    Route::get('/', [TodayController::class, 'index'])->name('dashboard');
    Route::get('recap', [RecapController::class, 'index'])->name('recap.index');
    Route::get('recap/{user}', [RecapController::class, 'show'])->name('recap.show');
    Route::get('logs', [LogController::class, 'index'])->name('logs.index');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.divisions.index'))->name('dashboard');

    Route::resource('divisions', DivisionController::class)->only(['index', 'store', 'edit', 'update']);
    Route::patch('divisions/{division}/toggle', [DivisionController::class, 'toggle'])
        ->name('divisions.toggle');

    Route::resource('tasks', TaskController::class)->only(['index', 'store', 'update']);
    Route::patch('tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');

    Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
    Route::patch('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
    Route::patch('users/{user}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');

    Route::resource('products', ProductController::class)->only(['index', 'store', 'update']);
    Route::patch('products/{product}/toggle', [ProductController::class, 'toggle'])->name('products.toggle');
    Route::get('products/export', [ProductController::class, 'export'])->name('products.export');
    Route::get('products/template', [ProductController::class, 'template'])->name('products.template');
    Route::post('products/import', [ProductController::class, 'import'])->name('products.import');
});

// Route::resource('divisions', DivisionController::class)->only(['index', 'store', 'update']);


