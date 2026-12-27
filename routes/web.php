<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PekerjaController;
use App\Http\Controllers\PekerjaanController;
use App\Http\Controllers\UpahHarianController;
use App\Http\Controllers\PembayaranUpahController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\JenisPekerjaanController;
use App\Http\Controllers\BlokKebunController;

Route::redirect('/', '/dashboard');
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::get('/pekerja',[PekerjaController::class,'index'])->name('pekerja.index');
Route::get('/pekerja/{pekerja}',[PekerjaController::class,'show'])->name('pekerja.show');
Route::post('/pekerja/{pekerja}/tarif',[PekerjaController::class,'updateTarif'])->name('pekerja.tarif');
Route::post('/pekerja/tarif-massal',[PekerjaController::class,'tarifMassal'])->name('pekerja.tarif-massal');
Route::resource('jenis-pekerjaan', JenisPekerjaanController::class)->parameters(['jenis-pekerjaan'=>'jenis_pekerjaan']);
Route::get('/blok-kebun',[BlokKebunController::class,'index'])->name('blok.index');
Route::get('/blok-kebun/{blok}',[BlokKebunController::class,'show'])->name('blok.show');
Route::resource('pekerjaan', PekerjaanController::class);
Route::get('/upah-harian',[UpahHarianController::class,'index'])->name('upah.index');
Route::post('/upah-harian/{upah}/adjust',[UpahHarianController::class,'adjust'])->name('upah.adjust');
Route::get('/pembayaran',[PembayaranUpahController::class,'index'])->name('pembayaran.index');
Route::post('/pembayaran',[PembayaranUpahController::class,'store'])->name('pembayaran.store');
Route::post('/pembayaran/pay-all',[PembayaranUpahController::class,'pay-all'])->name('pembayaran.pay-all');
Route::get('/laporan',[ReportController::class,'index'])->name('laporan.index');
