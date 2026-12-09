<?php

use App\Http\Controllers\DemandController;
use Illuminate\Support\Facades\Route;

// A raiz leva ao painel; visitantes são redirecionados ao login pelo middleware auth.
Route::redirect('/', '/demandas')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('demandas', [DemandController::class, 'index'])->name('demandas.index');

    // Compatibilidade com os links do starter kit.
    Route::redirect('dashboard', '/demandas')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
