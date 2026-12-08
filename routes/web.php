<?php

use App\Http\Controllers\Admin\AkunController;
use App\Http\Controllers\Admin\DashboardAdminController;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Admin\WilayahController as AdminWilayahController;
use App\Http\Controllers\Api\PenerimaPersetujuanController;
use App\Http\Controllers\Api\PenyaluranController;
use App\Http\Controllers\Api\PenyaluranTambahController;
use App\Http\Controllers\Api\PeriodeController;
use App\Http\Controllers\CekStatusBantuanController;
use App\Http\Controllers\Dashboard\AuditTrailController;
use App\Http\Controllers\Dashboard\FaqController as DashboardFaqController;
use App\Http\Controllers\Dashboard\KepalaDesaPengaduanController;
use App\Http\Controllers\Dashboard\LaporanPenyaluranController;
use App\Http\Controllers\Dashboard\PengaduanController as DashboardPengaduanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JenisBantuanController;
use App\Http\Controllers\PenerimaController;
use App\Http\Controllers\PengaduanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicDashboardController;
use App\Http\Controllers\PublicFaqController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

// =====================================================
// HALAMAN PUBLIK
// =====================================================

Route::get('/pengaduan', [PengaduanController::class, 'create'])
    ->name('pengaduan.create');

Route::post('/pengaduan', [PengaduanController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('pengaduan.store');

Route::get('/pengaduan/cari', [PengaduanController::class, 'cari'])
    ->middleware('throttle:30,1')
    ->name('pengaduan.cari');

Route::get('/', [PublicDashboardController::class, 'index'])
    ->name('transparansi');

Route::get('/faq', [PublicFaqController::class, 'index'])
    ->name('faq.index');

Route::post('/faq/pertanyaan', [PublicFaqController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('faq.requests.store');

Route::get('/cek-status-bantuan', [CekStatusBantuanController::class, 'index'])
    ->name('cek-status-bantuan.index');

Route::post('/cek-status-bantuan/cari', [CekStatusBantuanController::class, 'cari'])
    ->middleware('throttle:10,1')
    ->name('cek-status-bantuan.cari');

Route::get('/pengaduan/sukses/{kode}', [PengaduanController::class, 'sukses'])
    ->name('pengaduan.sukses');

// =====================================================
// DASHBOARD
// =====================================================

Route::group([
    'prefix' => 'dashboard',
    'middleware' => ['auth', 'verified'],
], function () {

    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard');

    // ADMIN: dashboard akun dan hak akses.
    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.dashboard.')
        ->group(function () {
            Route::get('/akun/{user}', [
                DashboardAdminController::class,
                'show',
            ])->whereNumber('user')->name('accounts.show');

            Route::get('/hak-akses', [
                DashboardAdminController::class,
                'access',
            ])->name('access');
        });

    Route::middleware('role:admin')
        ->prefix('admin/faq')
        ->name('admin.dashboard.faq.')
        ->group(function () {
            Route::get('/', [AdminFaqController::class, 'index'])
                ->name('index');

            Route::post('/', [AdminFaqController::class, 'store'])
                ->name('store');

            Route::put('/{faq}', [AdminFaqController::class, 'update'])
                ->whereNumber('faq')
                ->name('update');

            Route::patch('/{faq}/publish', [AdminFaqController::class, 'publish'])
                ->whereNumber('faq')
                ->name('publish');

            Route::patch('/{faq}/return', [AdminFaqController::class, 'returnForRevision'])
                ->whereNumber('faq')
                ->name('return');
        });

    Route::middleware('role:petugas,kepala_desa')
        ->prefix('faq')
        ->name('dashboard.faq.')
        ->group(function () {
            Route::get('/', [DashboardFaqController::class, 'index'])
                ->name('index');

            Route::post('/', [DashboardFaqController::class, 'store'])
                ->name('store');

            Route::put('/{faq}', [DashboardFaqController::class, 'update'])
                ->whereNumber('faq')
                ->name('update');

            Route::post('/{faq}/submit', [DashboardFaqController::class, 'submit'])
                ->whereNumber('faq')
                ->name('submit');

            Route::patch('/{faq}/answer', [DashboardFaqController::class, 'answer'])
                ->whereNumber('faq')
                ->name('answer');

            Route::post('/{faq}/merge', [DashboardFaqController::class, 'merge'])
                ->whereNumber('faq')
                ->name('merge');
        });

    // KEPALA DESA: audit trail.
    Route::middleware('role:kepala_desa')
        ->prefix('audit-trail')
        ->name('audit-trail.')
        ->group(function () {
            Route::get('/', [AuditTrailController::class, 'index'])
                ->name('index');

            Route::get('/{auditTrail}', [AuditTrailController::class, 'show'])
                ->whereNumber('auditTrail')
                ->name('show');
        });

    // SCRUM-251 dan SCRUM-252: ekspor laporan PDF dan Excel.
    Route::middleware('role:kepala_desa')->group(function () {
        Route::get('/laporan-penyaluran/pdf', [
            LaporanPenyaluranController::class,
            'download',
        ])->name('laporan-penyaluran.pdf');

        Route::get('/laporan-penyaluran/excel', [
            LaporanPenyaluranController::class,
            'exportExcel',
        ])->name('laporan-penyaluran.excel');
    });

    // ADMIN: pengelolaan akun.
    Route::middleware('role:admin')
        ->prefix('akun')
        ->name('akun.')
        ->group(function () {
            Route::get('/', [AkunController::class, 'index'])
                ->name('index');

            Route::get('/tambah', [AkunController::class, 'create'])
                ->name('create');

            Route::post('/', [AkunController::class, 'store'])
                ->name('store');

            Route::get('/{user}/edit', [AkunController::class, 'edit'])
                ->whereNumber('user')
                ->name('edit');

            Route::put('/{user}', [AkunController::class, 'update'])
                ->whereNumber('user')
                ->name('update');

            Route::patch('/{user}/status', [AkunController::class, 'ubahStatus'])
                ->whereNumber('user')
                ->name('status');
        });

    Route::middleware('role:admin')
        ->resource('wilayah', AdminWilayahController::class)
        ->except(['show']);

    // PETUGAS.
    Route::middleware('role:petugas')->group(function () {
        Route::resource('penerima', PenerimaController::class)
            ->except(['show']);

        // SCRUM-267: halaman daftar penyaluran bantuan.
        Route::get('/penyaluran', function () {
            return view('pages.penyaluran.index');
        })->name('penyaluran.page');

        Route::get('/periode', function () {
            return view('pages.periode.index');
        })->name('periode.page');

        Route::get('/penyaluran/{id}', function (int $id) {
            return view('pages.penyaluran.index', [
                'penyaluranId' => $id,
            ]);
        })->whereNumber('id')->name('penyaluran.detail');

        Route::get('/pengaduan', [
            DashboardPengaduanController::class,
            'index',
        ])->name('dashboard.pengaduan.index');

        Route::get('/pengaduan/{pengaduan}', [
            DashboardPengaduanController::class,
            'show',
        ])->name('dashboard.pengaduan.show');

        Route::post('/pengaduan/{pengaduan}/tanggapan', [
            DashboardPengaduanController::class,
            'store',
        ])->middleware('throttle:20,1')
            ->name('dashboard.pengaduan.tanggapan');
    });

    // KEPALA DESA: arahan pengaduan.
    Route::middleware('role:kepala_desa')
        ->prefix('arahan-pengaduan')
        ->name('kades.pengaduan.')
        ->group(function () {
            Route::get('/', [KepalaDesaPengaduanController::class, 'index'])
                ->name('index');

            Route::get('/{pengaduan}', [KepalaDesaPengaduanController::class, 'show'])
                ->whereNumber('pengaduan')
                ->name('show');

            Route::post('/{pengaduan}', [KepalaDesaPengaduanController::class, 'store'])
                ->whereNumber('pengaduan')
                ->middleware('throttle:20,1')
                ->name('arahan');
        });
});

// =====================================================
// PROFILE
// =====================================================

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

// =====================================================
// KEPALA DESA: PERSETUJUAN PENERIMA
// =====================================================

Route::get('/dashboard/persetujuan-penerima', function () {
    return view('pages.persetujuan.index');
})->middleware(['auth', 'verified', 'role:kepala_desa'])
    ->name('persetujuan-penerima.page');

// =====================================================
// JENIS BANTUAN
// =====================================================

Route::middleware('auth')
    ->prefix('dashboard')
    ->group(function () {
        Route::resource('jenis-bantuan', JenisBantuanController::class)
            ->except(['show']);
    });

// =====================================================
// API
// =====================================================

Route::middleware('auth')
    ->prefix('api')
    ->name('api.')
    ->group(function () {

        // KEPALA DESA: persetujuan penerima.
        Route::middleware('role:kepala_desa')
            ->prefix('persetujuan-penerima')
            ->name('persetujuan.')
            ->group(function () {
                Route::get('/', [PenerimaPersetujuanController::class, 'index'])
                    ->name('index');

                Route::patch('/setujui-massal', [
                    PenerimaPersetujuanController::class,
                    'setujuiMassal',
                ])->name('setujui-massal');

                Route::get('/{id}', [PenerimaPersetujuanController::class, 'show'])
                    ->name('show');

                Route::patch('/{id}/setujui', [
                    PenerimaPersetujuanController::class,
                    'setujui',
                ])->name('setujui');

                Route::patch('/{id}/tolak', [
                    PenerimaPersetujuanController::class,
                    'tolak',
                ])->name('tolak');
            });

        // PETUGAS: pengelolaan periode.
        Route::middleware('role:petugas')->group(function () {
            Route::get('periode', [PeriodeController::class, 'index'])
                ->name('periode.index');

            Route::post('periode', [PeriodeController::class, 'store'])
                ->name('periode.store');

            Route::put('periode/{periode}', [PeriodeController::class, 'update'])
                ->name('periode.update');

            Route::delete('periode/{periode}', [PeriodeController::class, 'destroy'])
                ->name('periode.destroy');
        });

        // PETUGAS: daftar penyaluran dan ubah status.
        Route::middleware('role:petugas')
            ->prefix('penyaluran')
            ->name('penyaluran.')
            ->group(function () {
                Route::get('/', [PenyaluranController::class, 'index'])
                    ->name('index');

                Route::get('/pilihan', [PenyaluranTambahController::class, 'pilihan'])
                    ->name('pilihan');

                Route::post('/', [PenyaluranTambahController::class, 'store'])
                    ->name('store');

                Route::get('/{id}/riwayat', [PenyaluranController::class, 'riwayat'])
                    ->name('riwayat');

                Route::get('/{id}', [PenyaluranController::class, 'show'])
                    ->name('show');

                Route::patch('/{id}/status', [PenyaluranController::class, 'ubahStatus'])
                    ->name('status');
            });
    });

require __DIR__.'/auth.php';
