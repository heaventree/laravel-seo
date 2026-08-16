<?php

declare(strict_types=1);

use Heaventree\Seo\Http\Controllers\SeoAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/{type}', [SeoAdminController::class, 'index'])->name('index');
Route::get('/{type}/{id}/edit', [SeoAdminController::class, 'edit'])->name('edit');
Route::put('/{type}/{id}', [SeoAdminController::class, 'update'])->name('update');
Route::delete('/{type}/{id}', [SeoAdminController::class, 'destroy'])->name('destroy');
