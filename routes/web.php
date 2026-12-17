<?php

use App\Http\Controllers\AnalisisCplController;
use App\Http\Controllers\BkController;
use App\Http\Controllers\BkMkController;
use App\Http\Controllers\CplBkController;
use App\Http\Controllers\CplBkMkController;
use App\Http\Controllers\CplController;
use App\Http\Controllers\CplMkController;
use App\Http\Controllers\CplPlController;
use App\Http\Controllers\CpmkController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DosenController;
use App\Http\Controllers\EvaluasiCpmkController;
use App\Http\Controllers\FakultasController;
use App\Http\Controllers\KetercapaianCplController;
use App\Http\Controllers\KrsController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MataKuliahController;
use App\Http\Controllers\MetodePenilaianController;
use App\Http\Controllers\PenilaianController;
use App\Http\Controllers\PlController;
use App\Http\Controllers\PortofolioController;
use App\Http\Controllers\ProdiController;
use App\Http\Controllers\RelasiCapaianController;
use App\Http\Controllers\RpsPdfController;
use App\Http\Controllers\SubCpmkController;
use App\Http\Controllers\TutorialController;
use App\Http\Controllers\VisitorPageAuthController;
use App\Livewire\EvaluasiCpmkManager;
use App\Livewire\KurikulumManager;
use App\Livewire\PublicKurikulumManager;
use App\Livewire\RpsList;
use App\Livewire\RpsManager;
use App\Livewire\SessionManager;
use App\Livewire\SiteSettingManager;
use App\Livewire\VisiMisiManager;
use App\Livewire\VisitorLogViewer;
use Illuminate\Support\Facades\Route;

// Rute Publik (Tanpa Login)
Route::get('/', function () {
    return view('welcome');
});
Route::get('/informasi-kurikulum', PublicKurikulumManager::class)->name('public.kurikulum');
Route::get('/panduan', [TutorialController::class, 'index'])->name('tutorial.index');
Route::get('/panduan/download', [TutorialController::class, 'downloadPdf'])->name('tutorial.pdf');
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    Route::get('/rps/{id}/pdf', [RpsPdfController::class, 'generate'])->name('rps.pdf');
    Route::get('/rps/{id}/manual', [RpsPdfController::class, 'generateManual'])->name('rps.manual');
});
Route::get('/lihat/pengunjung', VisitorLogViewer::class)
    ->middleware('visitor.password')
    ->name('visitors.index');
Route::post('/lihat/pengunjung', [VisitorPageAuthController::class, 'store'])
    ->name('visitors.authenticate');
Route::post('/lihat/pengunjung/lock', [VisitorPageAuthController::class, 'destroy'])
    ->name('visitors.lock');

// Rute yang Memerlukan Autentikasi (Jetstream & Verified)
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {

    Route::middleware(['auth:sanctum', 'verified'])->get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Route untuk Session Manager (Hanya untuk Level 1)
    Route::get('/sessions', SessionManager::class)
        ->middleware('role:admin')
        ->name('session.index');

    // Kelompok Menu Kurikulum OBE
    Route::prefix('kurikulum-obe')->group(function () {
        // Tabel 1 - Tabel 5: Profil & CPL
        Route::resource('pl', PlController::class)->names('pl');
        Route::resource('cpl', CplController::class)->names('cpl');
        Route::resource('cpl-pl', CplPlController::class)->names('cpl-pl');

        // Tabel 6 - Tabel 7: Bahan Kajian
        Route::resource('bk', BkController::class)->only(['index'])->names('bk');
        Route::resource('cpl-bk', CplBkController::class)->only(['index'])->names('cpl-bk');

        // Tabel 8 - Tabel 12: Mata Kuliah & Pemetaan
        Route::resource('mata-kuliah', MataKuliahController::class)->names('mata-kuliah');
        Route::resource('bk-mk', BkMkController::class)->only(['index'])->names('bk-mk');
        Route::resource('cpl-mk', CplMkController::class)->only(['index'])->names('cpl-mk');
        Route::resource('cplbk-mk', CplBkMkController::class)->only(['index'])->names('cplbk-mk');

        // Tabel 13 - Tabel 16: CPMK, Sub-CPMK & Penilaian
        Route::resource('cpmk', CpmkController::class)->names('cpmk');
        Route::resource('sub-cpmk', SubCpmkController::class)->names('sub-cpmk');
        Route::resource('relasi', RelasiCapaianController::class)->only(['index'])->names('relasi');
        Route::resource('metodepenilaian', MetodePenilaianController::class)->only(['index'])->names('metodepenilaian');

        // Tambahan: Ringkasan Kurikulum
        Route::get('kurikulum', KurikulumManager::class)->name('kurikulum.index');
    });

    // Group Penilaian OBE
    Route::prefix('penilaian-obe')->group(function () {
        // Master Data Mahasiswa
        Route::resource('mahasiswa', MahasiswaController::class)->only(['index']);

        // KRS (Kartu Rencana Studi)
        Route::resource('krs', KrsController::class)
            ->only(['index'])
            ->middleware('role:admin,kaprodi_or_setara');

        // Proses Nilai & Import (diproses melalui Livewire NilaiManager / OpenSpout)
        Route::get('/import-nilai', [PenilaianController::class, 'importForm'])->name('penilaian.import');

        // Evaluasi & Laporan
        Route::get('/evaluasi-cpmk', [EvaluasiCpmkController::class, 'index'])->name('penilaian.evaluasi_cpmk');
        // Route baru untuk hasil evaluasi
        Route::get('/evaluasi-cpmk/hasil', EvaluasiCpmkManager::class)->name('penilaian.evaluasi_cpmk_hasil');
    });
    // Pastikan bagian ->name(...) sesuai dengan yang dipanggil di view
    Route::get('/penilaian-obe/portofolio', [PortofolioController::class, 'index'])
        ->name('portofolio.index');
    Route::post('/portofolio/update-koordinator', [PortofolioController::class, 'updateKoordinator'])
        ->name('portofolio.update_koordinator');
    Route::post('/portofolio/verify', [PortofolioController::class, 'verify'])
        ->name('portofolio.verify');
    Route::get('/portofolio/history/{kode_mk}/{angkatan}', [PortofolioController::class, 'history'])
        ->name('portofolio.history');

    // Route untuk download (menggunakan kode_mk dan angkatan)
    Route::match(['get', 'post'], '/portofolio/download/{kode_mk}/{angkatan}', [PortofolioController::class, 'download'])
        ->name('portofolio.download');
    Route::middleware('role:admin,kaprodi_or_setara')->group(function () {
        Route::get('/users/dosen', [DosenController::class, 'index'])->name('users.dosen');

        Route::get('/ketercapaian-cpl', [KetercapaianCplController::class, 'index'])->name('cpl.ketercapaian');
        Route::get('/ketercapaian-cpl/download', [KetercapaianCplController::class, 'downloadPdf'])->name('cpl.ketercapaian.pdf');
        Route::get('/analisis-cpl', [AnalisisCplController::class, 'index'])->name('cpl.analisis');
        Route::get('/analisis-cpl/download', [AnalisisCplController::class, 'downloadPdf'])->name('cpl.analisis.pdf');
        Route::get('/fakultas', [FakultasController::class, 'index'])->name('fakultas.index');
        Route::get('/prodi', [ProdiController::class, 'index'])->name('prodi.index');

        // Route Visi Misi
        Route::get('/visi-misi', VisiMisiManager::class)->name('visi-misi.index');

        // Route Site Settings
        Route::get('/site-settings', SiteSettingManager::class)->name('site-settings.index');
    });

    // Route RPS (Rencana Program Semester)
    Route::get('/rps', RpsList::class)->name('rps.index');
    Route::get('/rps/create', RpsManager::class)->name('rps.create');
    Route::get('/rps/{id}/edit', RpsManager::class)->name('rps.edit');
    Route::get('/rps/{id}/docx', [RpsPdfController::class, 'generateDocx'])->name('rps.docx');
    Route::get('/rps/{id}/docx-original', [RpsPdfController::class, 'downloadOriginalDocx'])->name('rps.docx-original');
    Route::get('/rps/{id}/mbz', [RpsPdfController::class, 'generateMbz'])->name('rps.mbz');
    Route::get('/rps/{id}/excel-nilai-panjang', [RpsPdfController::class, 'generateExcelNilaiPanjang'])->name('rps.excel-nilai-panjang');
    Route::get('/rps/{id}/kelengkapan-pdf', [RpsPdfController::class, 'generateKelengkapanPdf'])->name('rps.kelengkapan-pdf');

});
