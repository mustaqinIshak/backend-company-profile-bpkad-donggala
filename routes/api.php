<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BeritaController;
use App\Http\Controllers\Api\BidangController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DisposisiController;
use App\Http\Controllers\Api\IndikatorController;
use App\Http\Controllers\Api\JabatanController;
use App\Http\Controllers\Api\JumbotronController;
use App\Http\Controllers\Api\KerangkaKinerjaController;
use App\Http\Controllers\Api\KegiatanController;
use App\Http\Controllers\Api\KontakController;
use App\Http\Controllers\Api\LaporanRealisasiController;
use App\Http\Controllers\Api\LayananController;
use App\Http\Controllers\Api\OrganisasiController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Controllers\Api\RealisasiController;
use App\Http\Controllers\Api\RealisasiKinerjaController;
use App\Http\Controllers\Api\SatuanController;
use App\Http\Controllers\Api\SelectSearchDropdownController;
use App\Http\Controllers\Api\SubkegiatanController;
use App\Http\Controllers\Api\SuratKeluarController;
use App\Http\Controllers\Api\SuratMasukController;
use App\Http\Controllers\Api\TahapanAnggaranController;
use App\Http\Controllers\Api\TamuController;
use App\Http\Controllers\Api\UserBidangController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes – BPKAD Kabupaten Donggala
|--------------------------------------------------------------------------
*/

// ── Public routes ──────────────────────────────────────────────────────

// Auth – rate limited: 5 attempts per minute per IP (server-side brute-force protection)
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

// Profile (read-only public)
Route::get('/profile', [ProfileController::class, 'show']);

// Jumbotron (active only)
Route::get('/jumbotron', [JumbotronController::class, 'index']);
Route::get('/jumbotron/{jumbotron}', [JumbotronController::class, 'show']);

// Organisasi (read-only public)
Route::get('/organisasi', [OrganisasiController::class, 'index']);
Route::get('/organisasi/bidang/{bidang}', [OrganisasiController::class, 'showByBidang']);
Route::get('/organisasi/{organisasi}', [OrganisasiController::class, 'show']);
Route::get('/organisasi/{organisasi}/jabatan', [JabatanController::class, 'index']);
Route::get('/organisasi/{organisasi}/jabatan/{jabatan}', [JabatanController::class, 'show']);

// Berita (read-only public)
Route::get('/berita', [BeritaController::class, 'index']);
Route::get('/berita/slug/{slug}', [BeritaController::class, 'showBySlug']);
Route::get('/berita/{berita}', [BeritaController::class, 'show']);

// Layanan (read-only public)
Route::get('/layanan', [LayananController::class, 'index']);
Route::get('/layanan/{layanan}', [LayananController::class, 'show']);

// Kontak – public submit
Route::post('/kontak', [KontakController::class, 'store']);

// Tamu – public registration (loby)
Route::post('/tamu', [TamuController::class, 'register']);

// ── Master Data Target Kinerja (Read-only public) ───────────────────────
Route::get('/bidang', [BidangController::class, 'index']);
Route::get('/bidang/{bidang}', [BidangController::class, 'show']);
Route::get('/program', [ProgramController::class, 'index']);
Route::get('/program/{program}', [ProgramController::class, 'show']);
Route::get('/kegiatan', [KegiatanController::class, 'index']);
Route::get('/kegiatan/{kegiatan}', [KegiatanController::class, 'show']);
Route::get('/subkegiatan', [SubkegiatanController::class, 'index']);
Route::get('/subkegiatan/{subkegiatan}', [SubkegiatanController::class, 'show']);
Route::get('/indikator', [IndikatorController::class, 'index']);
Route::get('/indikator/{indikator}', [IndikatorController::class, 'show']);
Route::get('/satuan', [SatuanController::class, 'index']);
Route::get('/satuan/{satuan}', [SatuanController::class, 'show']);

// ── SelectSearchDropdown API (for form dropdowns - public read-only) ────
Route::get('/select-search-dropdown/bidang', [SelectSearchDropdownController::class, 'bidang']);
Route::get('/select-search-dropdown/program', [SelectSearchDropdownController::class, 'program']);
Route::get('/select-search-dropdown/kegiatan', [SelectSearchDropdownController::class, 'kegiatan']);
Route::get('/select-search-dropdown/subkegiatan', [SelectSearchDropdownController::class, 'subkegiatan']);
Route::get('/select-search-dropdown/indikator', [SelectSearchDropdownController::class, 'indikator']);
Route::get('/select-search-dropdown/satuan', [SelectSearchDropdownController::class, 'satuan']);

// TEST ROUTE
Route::get('/test-auth', function () {
    return response()->json(['message' => 'Auth middleware works!']);
});

// ── Protected routes (require Sanctum token) ───────────────────────────
// First, extract auth token from httpOnly cookie if present;
// then authenticate with Sanctum (cookie-based auth transparent to frontend)
Route::middleware([\App\Http\Middleware\SetTokenFromCookie::class, 'auth:sanctum'])->group(function () {

    // Auth
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // ── Kerangka Kinerja SelectDropdown (requires auth) ────────────────────
    Route::get('/kerangka-kinerja/bidangs', [SelectSearchDropdownController::class, 'kerangkaKinerjaBidangs']);
    Route::get('/kerangka-kinerja/programs', [SelectSearchDropdownController::class, 'kerangkaKinerjaProgram']);
    Route::get('/kerangka-kinerja/kegiatan', [SelectSearchDropdownController::class, 'kerangkaKinerjaKegiatan']);
    Route::get('/kerangka-kinerja/subkegiatan', [SelectSearchDropdownController::class, 'kerangkaKinerjaSubkegiatan']);
    Route::get('/kerangka-kinerja/indikator', [SelectSearchDropdownController::class, 'kerangkaKinerjaIndikator']);

    // ── Admin management (super_admin only) ────────────────────────────
    Route::middleware('role:super_admin')->group(function () {
        // Role management
        Route::get('/admin/permissions', [AdminController::class, 'permissions']);
        Route::get('/admin/roles', [AdminController::class, 'roles']);
        Route::post('/admin/roles', [AdminController::class, 'storeRole']);
        Route::get('/admin/roles/{role}', [AdminController::class, 'showRole']);
        Route::put('/admin/roles/{role}', [AdminController::class, 'updateRole']);
        Route::delete('/admin/roles/{role}', [AdminController::class, 'destroyRole']);

        // Admin user management
        Route::get('/admin/admins', [AdminController::class, 'index']);
        Route::post('/admin/admins', [AdminController::class, 'store']);
        Route::get('/admin/admins/{admin}', [AdminController::class, 'show']);
        Route::post('/admin/admins/{admin}', [AdminController::class, 'update']);
        Route::put('/admin/admins/{admin}/roles', [AdminController::class, 'syncRoles']);
        Route::delete('/admin/admins/{admin}', [AdminController::class, 'destroy']);

        // User Bidang Management (assign bidang to user)
        Route::get('/users/{user}/bidangs', [UserBidangController::class, 'index']);
        Route::post('/users/{user}/bidangs', [UserBidangController::class, 'store']);
        Route::get('/users/{user}/bidangs/{userBidang}', [UserBidangController::class, 'show']);
        Route::put('/users/{user}/bidangs/{bidangId}', [UserBidangController::class, 'update']);
        Route::patch('/users/{user}/bidangs/{bidangId}/set-primary', [UserBidangController::class, 'setPrimary']);
        Route::delete('/users/{user}/bidangs/{bidangId}', [UserBidangController::class, 'destroy']);
    });

    // ── Content management (admin, super_admin) ─────────────────────────
    Route::middleware('role:admin,super_admin')->group(function () {

        // Profile management
        Route::post('/admin/profile', [ProfileController::class, 'update']);

        // Jumbotron management
        Route::post('/admin/jumbotron', [JumbotronController::class, 'store']);
        Route::post('/admin/jumbotron/{jumbotron}', [JumbotronController::class, 'update']);
        Route::delete('/admin/jumbotron/{jumbotron}', [JumbotronController::class, 'destroy']);
        Route::patch('/admin/jumbotron/{jumbotron}/toggle', [JumbotronController::class, 'toggleActive']);

        // Organisasi management
        Route::put('/admin/organisasi/bidang/{bidang}', [OrganisasiController::class, 'storeOrUpdate']);

        // Jabatan management
        Route::post('/admin/organisasi/{organisasi}/jabatan', [JabatanController::class, 'store']);
        Route::post('/admin/organisasi/{organisasi}/jabatan/{jabatan}', [JabatanController::class, 'update']);
        Route::delete('/admin/organisasi/{organisasi}/jabatan/{jabatan}', [JabatanController::class, 'destroy']);

        // Berita management
        Route::post('/admin/berita', [BeritaController::class, 'store']);
        Route::post('/admin/berita/{berita}', [BeritaController::class, 'update']);
        Route::delete('/admin/berita/{berita}', [BeritaController::class, 'destroy']);

        // Layanan management
        Route::post('/admin/layanan', [LayananController::class, 'store']);
        Route::post('/admin/layanan/{layanan}', [LayananController::class, 'update']);
        Route::delete('/admin/layanan/{layanan}', [LayananController::class, 'destroy']);
    });

    // ── Kontak inbox (admin, super_admin, resepsionis) ──────────────────
    Route::middleware('role:admin,super_admin,resepsionis')->group(function () {
        Route::get('/admin/kontak', [KontakController::class, 'index']);
        Route::get('/admin/kontak/{kontak}', [KontakController::class, 'show']);
        Route::patch('/admin/kontak/{kontak}/status', [KontakController::class, 'updateStatus']);
        Route::delete('/admin/kontak/{kontak}', [KontakController::class, 'destroy']);
    });

    // ── Tamu management (resepsionis, admin, super_admin) ───────────────
    Route::middleware('role:resepsionis,admin,super_admin')->group(function () {
        Route::get('/admin/tamu', [TamuController::class, 'index']);
        Route::get('/admin/tamu/{tamu}', [TamuController::class, 'show']);
        Route::patch('/admin/tamu/{tamu}/status', [TamuController::class, 'updateStatus']);
        Route::patch('/admin/tamu/{tamu}/checkout', [TamuController::class, 'checkout']);
        Route::delete('/admin/tamu/{tamu}', [TamuController::class, 'destroy']);
    });

    // ── Surat Masuk (petugas_surat, admin, super_admin) ─────────────────
    Route::middleware('role:petugas_surat,admin,super_admin')->group(function () {
        Route::get('/admin/surat-masuk', [SuratMasukController::class, 'index']);
        Route::post('/admin/surat-masuk', [SuratMasukController::class, 'store']);
        Route::get('/admin/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'show']);
        Route::post('/admin/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'update']);
        Route::patch('/admin/surat-masuk/{suratMasuk}/status', [SuratMasukController::class, 'updateStatus']);
        Route::delete('/admin/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'destroy']);
    });

    // ── Disposisi (petugas_surat, pimpinan, admin, super_admin) ─────────
    Route::middleware('role:petugas_surat,pimpinan,admin,super_admin')->group(function () {
        Route::get('/admin/surat-masuk/{suratMasuk}/disposisi', [DisposisiController::class, 'index']);
        Route::post('/admin/surat-masuk/{suratMasuk}/disposisi', [DisposisiController::class, 'store']);
        Route::get('/admin/surat-masuk/{suratMasuk}/disposisi/{disposisi}', [DisposisiController::class, 'show']);
        Route::patch('/admin/surat-masuk/{suratMasuk}/disposisi/{disposisi}/status', [DisposisiController::class, 'updateStatus']);
        Route::patch('/admin/surat-masuk/{suratMasuk}/disposisi/{disposisi}/balas', [DisposisiController::class, 'balas']);
        Route::delete('/admin/surat-masuk/{suratMasuk}/disposisi/{disposisi}', [DisposisiController::class, 'destroy']);
    });

    // ── Surat Keluar ─────────────────────────────────────────────────────
    // CRUD & kirim: petugas_surat, admin, super_admin
    Route::middleware('role:petugas_surat,admin,super_admin')->group(function () {
        Route::get('/admin/surat-keluar', [SuratKeluarController::class, 'index']);
        Route::post('/admin/surat-keluar', [SuratKeluarController::class, 'store']);
        Route::get('/admin/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'show']);
        Route::post('/admin/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'update']);
        Route::patch('/admin/surat-keluar/{suratKeluar}/ajukan', [SuratKeluarController::class, 'ajukan']);
        Route::patch('/admin/surat-keluar/{suratKeluar}/kirim', [SuratKeluarController::class, 'kirim']);
        Route::patch('/admin/surat-keluar/{suratKeluar}/arsip', [SuratKeluarController::class, 'arsip']);
        Route::delete('/admin/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'destroy']);
    });

    // Setujui surat keluar: pimpinan, super_admin
    Route::middleware('role:pimpinan,super_admin')->group(function () {
        Route::patch('/admin/surat-keluar/{suratKeluar}/setujui', [SuratKeluarController::class, 'setujui']);
        // Pimpinan juga dapat melihat surat keluar
        Route::get('/admin/surat-keluar-pimpinan', [SuratKeluarController::class, 'index']);
    });

    // ── Kerangka Kinerja & Realisasi (admin, super_admin) ────────────────────
    Route::middleware('role:admin,super_admin')->group(function () {
        // Tahapan Anggaran Management
        Route::get('/tahapan-anggaran', [TahapanAnggaranController::class, 'index']);
        Route::post('/tahapan-anggaran', [TahapanAnggaranController::class, 'store']);
        Route::get('/tahapan-anggaran/{id}', [TahapanAnggaranController::class, 'show']);
        Route::put('/tahapan-anggaran/{id}', [TahapanAnggaranController::class, 'update']);
        Route::delete('/tahapan-anggaran/{id}', [TahapanAnggaranController::class, 'destroy']);
        Route::post('/tahapan-anggaran/{targetTahapanId}/clone-from/{sourceTahapanId}', [TahapanAnggaranController::class, 'cloneFromPrevious']);

        // Kerangka Kinerja Management
        Route::get('/kerangka-kinerja', [KerangkaKinerjaController::class, 'index']);
        Route::post('/kerangka-kinerja', [KerangkaKinerjaController::class, 'store']);
        Route::get('/kerangka-kinerja/{id}', [KerangkaKinerjaController::class, 'show']);
        Route::put('/kerangka-kinerja/{id}', [KerangkaKinerjaController::class, 'update']);
        Route::delete('/kerangka-kinerja/{id}', [KerangkaKinerjaController::class, 'destroy']);

        // Realisasi Kinerja Input (Quarterly)
        Route::get('/realisasi-kinerja', [RealisasiKinerjaController::class, 'index']);
        Route::post('/realisasi-kinerja', [RealisasiKinerjaController::class, 'store']);
        Route::get('/realisasi-kinerja/{id}', [RealisasiKinerjaController::class, 'show']);
        Route::put('/realisasi-kinerja/{id}', [RealisasiKinerjaController::class, 'update']);
        Route::delete('/realisasi-kinerja/{id}', [RealisasiKinerjaController::class, 'destroy']);
        Route::get('/realisasi-kinerja/kerangka/{kerangkaKinerjaId}', [RealisasiKinerjaController::class, 'getByKerangka']);

        // Laporan Realisasi Tahunan
        Route::get('/laporan-realisasi-tahunan', [LaporanRealisasiController::class, 'getLaporanTahunan']);
        Route::get('/laporan-realisasi-tahunan/export-excel', [LaporanRealisasiController::class, 'exportExcel']);

        // Dashboard & Forecasting Analytics
        Route::get('/dashboard/ringkasan-kinerja', [DashboardController::class, 'ringkasanKinerja']);
        Route::get('/dashboard/forecast', [DashboardController::class, 'forecast']);
        Route::get('/dashboard/forecast/{kerangkaKinerjaId}', [DashboardController::class, 'forecastSingle']);
        Route::get('/dashboard/complete', [DashboardController::class, 'dashboardComplete']);
    });

    // ── Master Data Target Kinerja ────────────────────────────────────────
    // All CRUD operations for master data: admin, super_admin
    Route::middleware('role:admin,super_admin')->group(function () {
        // Bidang
        Route::apiResource('bidang', BidangController::class);
        
        // Program
        Route::apiResource('program', ProgramController::class);
        Route::post('/program/{program}/attach-bidang', [ProgramController::class, 'attachBidang']);
        Route::post('/program/{program}/detach-bidang', [ProgramController::class, 'detachBidang']);
        
        // Kegiatan
        Route::apiResource('kegiatan', KegiatanController::class);
        
        // Subkegiatan
        Route::apiResource('subkegiatan', SubkegiatanController::class);
        
        // Indikator
        Route::apiResource('indikator', IndikatorController::class);
        
        // Satuan
        Route::apiResource('satuan', SatuanController::class);

        // Realisasi
        Route::apiResource('realisasi', RealisasiController::class);
        Route::get('/realisasi/subkegiatan/{subkegiatanId}', [RealisasiController::class, 'getBySubkegiatan']);
        Route::get('/realisasi/hierarchy/{bidangId}', [RealisasiController::class, 'getHierarchy']);
    });
});

