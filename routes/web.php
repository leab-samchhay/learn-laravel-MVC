<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth'])->name('dashboard');

Route::resource('brands', App\Http\Controllers\BrandController::class)->except(['create', 'edit']);
Route::resource('supplier',App\Http\Controllers\SupplierController::class)->except(['crate','edit']);

Route::get('/brand', function () {
    return view('brand');
})->middleware(['brand'])->name('brand');

// Route::get('/supplier',function(){
//     return view('supplier');
// })->middleware(['supplier'])->name('supplier');
