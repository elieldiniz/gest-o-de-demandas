<?php

use App\Http\Controllers\DemandController;
use App\Http\Controllers\ImportController;
use Illuminate\Support\Facades\Route;

// A raiz leva ao painel; visitantes são redirecionados ao login pelo middleware auth.
Route::redirect('/', '/demandas')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('demandas', [DemandController::class, 'index'])->name('demandas.index');
    Route::post('demandas', [DemandController::class, 'store'])->name('demandas.store');
    Route::get('demandas/{demand}', [DemandController::class, 'show'])->name('demandas.show');
    Route::put('demandas/{demand}', [DemandController::class, 'update'])->name('demandas.update');
    Route::delete('demandas/{demand}', [DemandController::class, 'destroy'])->name('demandas.destroy');

    Route::post('importacoes/previa', [ImportController::class, 'preview'])->name('importacoes.preview');
    Route::post('importacoes', [ImportController::class, 'commit'])->name('importacoes.commit');

    // Compatibilidade com os links do starter kit.
    Route::redirect('dashboard', '/demandas')->name('dashboard');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
