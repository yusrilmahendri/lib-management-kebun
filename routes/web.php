<?php

use App\Http\Controllers\BiayaOperasionalController;
use App\Http\Controllers\BlokKebunController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JenisPekerjaanController;
use App\Http\Controllers\KategoriBiayaController;
use App\Http\Controllers\PekerjaanController;
use App\Http\Controllers\PekerjaController;
use App\Http\Controllers\PembayaranUpahController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UpahHarianController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::get('/pekerja', [PekerjaController::class, 'index'])->name('pekerja.index');
Route::get('/pekerja/{pekerja}', [PekerjaController::class, 'show'])->name('pekerja.show');
Route::put('/pekerja/{pekerja}', [PekerjaController::class, 'update'])->name('pekerja.update');
Route::post('/pekerja/{pekerja}/tarif', [PekerjaController::class, 'updateTarif'])->name('pekerja.tarif');
Route::post('/pekerja/tarif-massal', [PekerjaController::class, 'tarifMassal'])->name('pekerja.tarif-massal');
Route::resource('jenis-pekerjaan', JenisPekerjaanController::class)->parameters(['jenis-pekerjaan' => 'jenis_pekerjaan']);
Route::get('/blok-kebun', [BlokKebunController::class, 'index'])->name('blok.index');
Route::get('/blok-kebun/{blok}', [BlokKebunController::class, 'show'])->name('blok.show');
Route::put('/blok-kebun/{blok}', [BlokKebunController::class, 'update'])->name('blok.update');
Route::resource('pekerjaan', PekerjaanController::class);
Route::get('/upah-harian', [UpahHarianController::class, 'index'])->name('upah.index');
Route::post('/upah-harian/{upah}/adjust', [UpahHarianController::class, 'adjust'])->name('upah.adjust');
Route::get('/pembayaran', [PembayaranUpahController::class, 'index'])->name('pembayaran.index');
Route::get('/pembayaran/{pembayaran}/cetak', [PembayaranUpahController::class, 'printReceipt'])->name('pembayaran.cetak');
Route::post('/pembayaran', [PembayaranUpahController::class, 'store'])->name('pembayaran.store');
Route::post('/pembayaran/pay-all', [PembayaranUpahController::class, 'pay-all'])->name('pembayaran.pay-all');
Route::get('/biaya-operasional/export', [BiayaOperasionalController::class, 'export'])->name('biaya-operasional.export');
Route::get('/biaya-operasional/cetak', [BiayaOperasionalController::class, 'print'])->name('biaya-operasional.print');
Route::get('/biaya-operasional/kategori', [KategoriBiayaController::class, 'index'])->name('biaya-operasional.kategori.index');
Route::post('/biaya-operasional/kategori', [KategoriBiayaController::class, 'store'])->name('biaya-operasional.kategori.store');
Route::put('/biaya-operasional/kategori/{kategoriBiaya}', [KategoriBiayaController::class, 'update'])->name('biaya-operasional.kategori.update');
Route::patch('/biaya-operasional/kategori/{kategoriBiaya}/aktifkan', [KategoriBiayaController::class, 'activate'])->name('biaya-operasional.kategori.activate');
Route::delete('/biaya-operasional/kategori/{kategoriBiaya}', [KategoriBiayaController::class, 'destroy'])->name('biaya-operasional.kategori.destroy');
Route::resource('biaya-operasional', BiayaOperasionalController::class)
    ->parameters(['biaya-operasional' => 'biayaOperasional'])
    ->except('destroy');
Route::delete('/biaya-operasional/{biayaOperasional}', [BiayaOperasionalController::class, 'destroy'])->name('biaya-operasional.destroy');
Route::get('/laporan', [ReportController::class, 'index'])->name('laporan.index');
Route::get('/laporan/harian/cetak', [ReportController::class, 'dailyPrint'])->name('laporan.harian.cetak');
