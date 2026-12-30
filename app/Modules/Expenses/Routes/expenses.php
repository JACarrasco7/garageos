<?php

use App\Http\Middleware\PreventDuplicateSubmission;
use App\Modules\Expenses\Http\Controllers\ExpenseController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'verified'])->group(function () {
    Route::get('/vehicles/{vehicle}/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/vehicles/{vehicle}/expenses', [ExpenseController::class, 'store'])->name('expenses.store')->middleware(PreventDuplicateSubmission::class);
    Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
});
