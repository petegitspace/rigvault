<?php

use App\Http\Controllers\MinerController;
use App\Http\Controllers\MinerPoolController;
use App\Http\Controllers\ProfileAvatarController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->middleware('cache.headers:private;no_store');

Route::middleware(['auth', 'cache.headers:private;no_store'])->group(function () {
    Route::view('/dashboard', 'account.dashboard')->name('dashboard');
    Route::view('/account/security', 'account.security')
        ->middleware('password.confirm')
        ->name('account.security');

    Route::view('/account/profile', 'account.profile')->name('account.profile');
    Route::get('/account/avatar', [ProfileAvatarController::class, 'show'])->name('account.avatar.show');
    Route::put('/account/avatar', [ProfileAvatarController::class, 'update'])->name('account.avatar.update');
    Route::delete('/account/avatar', [ProfileAvatarController::class, 'destroy'])->name('account.avatar.destroy');

    Route::get('/miners', [MinerController::class, 'index'])->name('miners.index');
    Route::get('/miners/create', [MinerController::class, 'create'])->name('miners.create');
    Route::post('/miners', [MinerController::class, 'store'])->name('miners.store');
    Route::get('/miners/{miner}', [MinerController::class, 'show'])->whereNumber('miner')->name('miners.show');
    Route::patch('/miners/{miner}/pool', [MinerPoolController::class, 'update'])
        ->whereNumber('miner')
        ->middleware('throttle:miner-pool')
        ->name('miners.pool.update');
});
