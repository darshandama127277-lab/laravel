<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TrainerController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Main portal page
Route::get('/', [TrainerController::class, 'index'])->name('trainers.index');

// API routes for trainers (JSON)
Route::prefix('api/trainers')->group(function () {
    Route::get('/',      [TrainerController::class, 'apiList'])->name('api.trainers.index');
    Route::post('/',     [TrainerController::class, 'apiStore'])->name('api.trainers.store');
    Route::get('/{id}',  [TrainerController::class, 'apiShow'])->name('api.trainers.show');
    Route::put('/{id}',  [TrainerController::class, 'apiUpdate'])->name('api.trainers.update');
    Route::delete('/{id}', [TrainerController::class, 'apiDestroy'])->name('api.trainers.destroy');
});
