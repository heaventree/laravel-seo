<?php

declare(strict_types=1);

use Heaventree\Seo\Http\Controllers\RedirectsController;
use Heaventree\Seo\Http\Controllers\SeoAdminController;
use Heaventree\Seo\Http\Controllers\ToolsController;
use Illuminate\Support\Facades\Route;

Route::get('/redirects', [RedirectsController::class, 'index'])->name('redirects.index');
Route::post('/redirects', [RedirectsController::class, 'store'])->name('redirects.store');
Route::post('/redirects/{redirect}/toggle', [RedirectsController::class, 'toggle'])->name('redirects.toggle');
Route::delete('/redirects/{redirect}', [RedirectsController::class, 'destroy'])->name('redirects.destroy');

Route::get('/tools', [ToolsController::class, 'index'])->name('tools.index');

Route::get('/{type}', [SeoAdminController::class, 'index'])->name('index');
Route::get('/{type}/{id}/edit', [SeoAdminController::class, 'edit'])->name('edit');
Route::put('/{type}/{id}', [SeoAdminController::class, 'update'])->name('update');
Route::delete('/{type}/{id}', [SeoAdminController::class, 'destroy'])->name('destroy');
