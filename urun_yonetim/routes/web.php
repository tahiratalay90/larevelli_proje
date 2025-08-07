<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Services\MenuService;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Ana sayfa - menü sistemi ile
Route::get('/', function () {
    return view('pages.anasayfa');
});

// Dashboard - login gerekli
Route::get('/dashboard', function () {
    return view('pages.anasayfa');
})->middleware(['auth', 'verified'])->name('dashboard');

// Profile routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Otomatik menü sistemi için dinamik route'lar
Route::get('/{page}', function ($page) {
    $viewPath = 'pages.' . $page;
    
    if (view()->exists($viewPath)) {
        return view($viewPath);
    }
    
    abort(404);
})->where('page', '[a-zA-Z0-9\-_]+');

Route::get('/{category}/{page}', function ($category, $page) {
    $viewPath = 'pages.' . $category . '.' . $page;
    
    if (view()->exists($viewPath)) {
        return view($viewPath);
    }
    
    abort(404);
})->where(['category' => '[a-zA-Z0-9\-_]+', 'page' => '[a-zA-Z0-9\-_]+']);

require __DIR__.'/auth.php';