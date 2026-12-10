<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesaController;
use App\Http\Controllers\JurusanController;
use App\Http\Controllers\KabupatenController;
use App\Http\Controllers\KecamatanController;
use App\Http\Controllers\KelurahanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PejabatController;
use App\Http\Controllers\PekerjaController;
use App\Http\Controllers\ProfilePasswordController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WilayahApiController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.authenticate');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile/password', [ProfilePasswordController::class, 'edit'])->name('profile.password.edit');
    Route::put('/profile/password', [ProfilePasswordController::class, 'update'])->name('profile.password.update');

    // Data Pencari Kerja & Cetak Kartu AK/I (AJAX POST + RESTful)
    Route::get('/pekerja', [PekerjaController::class, 'index'])->name('pekerja.index');
    Route::post('/pekerja/filter', [PekerjaController::class, 'filter'])->name('pekerja.filter');
    Route::post('/pekerja/detail', [PekerjaController::class, 'detail'])->name('pekerja.detail');
    Route::post('/pekerja/simpan', [PekerjaController::class, 'simpan'])->name('pekerja.simpan');
    Route::post('/pekerja/quick-add-jurusan', [JurusanController::class, 'quickStore'])->name('pekerja.quick-add-jurusan');
    Route::post('/pekerja/hapus', [PekerjaController::class, 'hapus'])->name('pekerja.hapus');
    Route::post('/pekerja', [PekerjaController::class, 'store'])->name('pekerja.store');
    Route::get('/pekerja/{pekerja}', [PekerjaController::class, 'show'])->name('pekerja.show');
    Route::put('/pekerja/{pekerja}', [PekerjaController::class, 'update'])->name('pekerja.update');
    Route::delete('/pekerja/{pekerja}', [PekerjaController::class, 'destroy'])->name('pekerja.destroy');
    Route::get('/pekerja/{pekerja}/cetak-kartu', [PekerjaController::class, 'cetakKartu'])->name('pekerja.cetak-kartu');

    // Cascading Wilayah & Jurusan JSON API
    Route::prefix('api/wilayah')->name('api.wilayah.')->group(function (): void {
        Route::get('/kecamatan', [WilayahApiController::class, 'kecamatans'])->name('kecamatan');
        Route::get('/desa', [WilayahApiController::class, 'desas'])->name('desa');
        Route::get('/kelurahan', [WilayahApiController::class, 'kelurahans'])->name('kelurahan');
        Route::get('/jurusan', [WilayahApiController::class, 'jurusans'])->name('jurusan');
    });

    // Laporan & Ekspor Excel (AJAX POST + GET fallback)
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::post('/laporan/filter', [LaporanController::class, 'filter'])->name('laporan.filter');
    Route::post('/laporan/keterampilan-options', [LaporanController::class, 'keterampilanOptions'])->name('laporan.keterampilan-options');
    Route::post('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.export-excel.post');
    Route::get('/laporan/export-excel', [LaporanController::class, 'exportExcel'])->name('laporan.export-excel');

    // Setup Wilayah, Jurusan & Pejabat
    Route::resource('kabupaten', KabupatenController::class)->except(['create', 'show', 'edit']);
    Route::resource('kecamatan', KecamatanController::class)->except(['create', 'show', 'edit']);
    Route::resource('desa', DesaController::class)->except(['create', 'show', 'edit']);
    Route::resource('kelurahan', KelurahanController::class)->except(['create', 'show', 'edit']);
    Route::resource('jurusan', JurusanController::class)->except(['create', 'show', 'edit']);
    Route::resource('pejabat', PejabatController::class)->except(['create', 'show', 'edit']);

    // Khusus Administrator
    Route::middleware('admin')->prefix('admin')->group(function (): void {
        Route::resource('users', UserController::class)->except(['create', 'show', 'edit']);
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::post('/backup/download', [BackupController::class, 'download'])->name('backup.download');
    });
});
