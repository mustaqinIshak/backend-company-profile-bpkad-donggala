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
// NOTE: These are intentionally left here for TRUE public endpoints (no auth required)
// If you need to restrict these to authenticated users only, move them to the
// auth:sanctum group below. Currently, frontend website visitors can read these.
// Staff-specific filtering should happen in the controller if needed.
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

// MOVED BELOW: Bidang routes are now in auth:sanctum group since only authenticated
// users (staff/admin) should access bidang for performance reporting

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

    // ── Bidang (read-only for all authenticated users) ─────────────────────
    // All authenticated users can read bidang data for dropdowns and performance input
    Route::get('/bidang', [BidangController::class, 'index']);
    Route::get('/bidang/{bidang}', [BidangController::class, 'show']);

    // ── Kerangka Kinerja SelectDropdown (requires auth) ────────────────────
    Route::get('/kerangka-kinerja/bidangs', [SelectSearchDropdownController::class, 'kerangkaKinerjaBidangs']);
    Route::get('/kerangka-kinerja/programs', [SelectSearchDropdownController::class, 'kerangkaKinerjaProgram']);
    Route::get('/kerangka-kinerja/kegiatan', [SelectSearchDropdownController::class, 'kerangkaKinerjaKegiatan']);
    Route::get('/kerangka-kinerja/subkegiatan', [SelectSearchDropdownController::class, 'kerangkaKinerjaSubkegiatan']);
    Route::get('/kerangka-kinerja/indikator', [SelectSearchDropdownController::class, 'kerangkaKinerjaIndikator']);

    // ── Master Data GET Routes (view_master_data permission for authenticated users) ────
    Route::middleware('permission:view_master_data')->group(function () {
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
    });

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

    // ── Content management (manage_profile, manage_jumbotron, etc permissions) ──
    Route::middleware('permission:manage_profile')->group(function () {
        Route::post('/admin/profile', [ProfileController::class, 'update']);
    });

    Route::middleware('permission:manage_jumbotron')->group(function () {
        Route::post('/admin/jumbotron', [JumbotronController::class, 'store']);
        Route::post('/admin/jumbotron/{jumbotron}', [JumbotronController::class, 'update']);
        Route::delete('/admin/jumbotron/{jumbotron}', [JumbotronController::class, 'destroy']);
        Route::patch('/admin/jumbotron/{jumbotron}/toggle', [JumbotronController::class, 'toggleActive']);
    });

    Route::middleware('permission:manage_organisasi')->group(function () {
        Route::put('/admin/organisasi/bidang/{bidang}', [OrganisasiController::class, 'storeOrUpdate']);
        Route::post('/admin/organisasi/{organisasi}/jabatan', [JabatanController::class, 'store']);
        Route::post('/admin/organisasi/{organisasi}/jabatan/{jabatan}', [JabatanController::class, 'update']);
        Route::delete('/admin/organisasi/{organisasi}/jabatan/{jabatan}', [JabatanController::class, 'destroy']);
    });

    Route::middleware('permission:manage_berita')->group(function () {
        Route::post('/admin/berita', [BeritaController::class, 'store']);
        Route::post('/admin/berita/{berita}', [BeritaController::class, 'update']);
        Route::delete('/admin/berita/{berita}', [BeritaController::class, 'destroy']);
    });

    Route::middleware('permission:manage_layanan')->group(function () {
        Route::post('/admin/layanan', [LayananController::class, 'store']);
        Route::post('/admin/layanan/{layanan}', [LayananController::class, 'update']);
        Route::delete('/admin/layanan/{layanan}', [LayananController::class, 'destroy']);
    });

    // ── Kontak inbox (view_kontak permission) ──────────────────────────────
    Route::middleware('permission:view_kontak')->group(function () {
        Route::get('/admin/kontak', [KontakController::class, 'index']);
        Route::get('/admin/kontak/{kontak}', [KontakController::class, 'show']);
        Route::patch('/admin/kontak/{kontak}/status', [KontakController::class, 'updateStatus']);
        Route::delete('/admin/kontak/{kontak}', [KontakController::class, 'destroy']);
    });

    // ── Tamu management (view_tamu permission) ──────────────────────────────
    Route::middleware('permission:view_tamu')->group(function () {
        Route::get('/admin/tamu', [TamuController::class, 'index']);
        Route::get('/admin/tamu/{tamu}', [TamuController::class, 'show']);
        Route::patch('/admin/tamu/{tamu}/status', [TamuController::class, 'updateStatus']);
        Route::patch('/admin/tamu/{tamu}/checkout', [TamuController::class, 'checkout']);
        Route::delete('/admin/tamu/{tamu}', [TamuController::class, 'destroy']);
    });

    // ── Surat Masuk (view_surat_masuk permission) ──────────────────────────
    Route::middleware('permission:view_surat_masuk')->group(function () {
        Route::get('/admin/surat-masuk', [SuratMasukController::class, 'index']);
        Route::post('/admin/surat-masuk', [SuratMasukController::class, 'store']);
        Route::get('/admin/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'show']);
        Route::post('/admin/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'update']);
        Route::patch('/admin/surat-masuk/{suratMasuk}/status', [SuratMasukController::class, 'updateStatus']);
        Route::delete('/admin/surat-masuk/{suratMasuk}', [SuratMasukController::class, 'destroy']);
    });

    // ── Disposisi (view_disposisi permission) ───────────────────────────────
    Route::middleware('permission:view_disposisi')->group(function () {
        Route::get('/admin/surat-masuk/{suratMasuk}/disposisi', [DisposisiController::class, 'index']);
        Route::post('/admin/surat-masuk/{suratMasuk}/disposisi', [DisposisiController::class, 'store']);
        Route::get('/admin/surat-masuk/{suratMasuk}/disposisi/{disposisi}', [DisposisiController::class, 'show']);
        Route::patch('/admin/surat-masuk/{suratMasuk}/disposisi/{disposisi}/status', [DisposisiController::class, 'updateStatus']);
        Route::patch('/admin/surat-masuk/{suratMasuk}/disposisi/{disposisi}/balas', [DisposisiController::class, 'balas']);
        Route::delete('/admin/surat-masuk/{suratMasuk}/disposisi/{disposisi}', [DisposisiController::class, 'destroy']);
    });

    // ── Surat Keluar (view_surat_keluar permission) ────────────────────────
    Route::middleware('permission:view_surat_keluar')->group(function () {
        Route::get('/admin/surat-keluar', [SuratKeluarController::class, 'index']);
        Route::post('/admin/surat-keluar', [SuratKeluarController::class, 'store']);
        Route::get('/admin/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'show']);
        Route::post('/admin/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'update']);
        Route::patch('/admin/surat-keluar/{suratKeluar}/ajukan', [SuratKeluarController::class, 'ajukan']);
        Route::patch('/admin/surat-keluar/{suratKeluar}/kirim', [SuratKeluarController::class, 'kirim']);
        Route::patch('/admin/surat-keluar/{suratKeluar}/arsip', [SuratKeluarController::class, 'arsip']);
        Route::delete('/admin/surat-keluar/{suratKeluar}', [SuratKeluarController::class, 'destroy']);
    });

    // Setujui surat keluar: approve_surat_keluar permission only
    Route::middleware('permission:approve_surat_keluar')->group(function () {
        Route::patch('/admin/surat-keluar/{suratKeluar}/setujui', [SuratKeluarController::class, 'setujui']);
        Route::get('/admin/surat-keluar-pimpinan', [SuratKeluarController::class, 'index']);
    });

    // ── Tahapan Anggaran (manage_tahapan_anggaran permission) ────────────────────
    Route::middleware('permission:manage_tahapan_anggaran')->group(function () {
        Route::get('/tahapan-anggaran', [TahapanAnggaranController::class, 'index']);
        Route::post('/tahapan-anggaran', [TahapanAnggaranController::class, 'store']);
        Route::get('/tahapan-anggaran/{id}', [TahapanAnggaranController::class, 'show']);
        Route::put('/tahapan-anggaran/{id}', [TahapanAnggaranController::class, 'update']);
        Route::delete('/tahapan-anggaran/{id}', [TahapanAnggaranController::class, 'destroy']);
        Route::post('/tahapan-anggaran/{targetTahapanId}/clone-from/{sourceTahapanId}', [TahapanAnggaranController::class, 'cloneFromPrevious']);
    });

    // ── Kerangka Kinerja Management (create/edit/delete requires permission) ────
    // Create, Update, Delete - requires permission
    Route::middleware('permission:create_kerangka_kinerja')->group(function () {
        Route::post('/kerangka-kinerja', [KerangkaKinerjaController::class, 'store']);
    });

    Route::middleware('permission:edit_kerangka_kinerja')->group(function () {
        Route::put('/kerangka-kinerja/{id}', [KerangkaKinerjaController::class, 'update']);
    });

    Route::middleware('permission:delete_kerangka_kinerja')->group(function () {
        Route::delete('/kerangka-kinerja/{id}', [KerangkaKinerjaController::class, 'destroy']);
    });

    // Read - requires view permission
    Route::middleware('permission:view_kerangka_kinerja')->group(function () {
        Route::get('/kerangka-kinerja', [KerangkaKinerjaController::class, 'index']);
        Route::get('/kerangka-kinerja/{id}', [KerangkaKinerjaController::class, 'show']);
    });

    // ── Realisasi Kinerja Management ────────────────────────────────────
    // Create, Update, Delete - requires permission (all staff and admin)
    Route::middleware('permission:create_realisasi_kinerja')->group(function () {
        Route::post('/realisasi-kinerja', [RealisasiKinerjaController::class, 'store']);
    });

    Route::middleware('permission:edit_realisasi_kinerja')->group(function () {
        Route::put('/realisasi-kinerja/{id}', [RealisasiKinerjaController::class, 'update']);
    });

    Route::middleware('permission:delete_realisasi_kinerja')->group(function () {
        Route::delete('/realisasi-kinerja/{id}', [RealisasiKinerjaController::class, 'destroy']);
    });

    // Read - requires view permission
    Route::middleware('permission:view_realisasi_kinerja')->group(function () {
        Route::get('/realisasi-kinerja/my-bidang', [RealisasiKinerjaController::class, 'getByMyBidang']);
        Route::get('/realisasi-kinerja', [RealisasiKinerjaController::class, 'index']);
        Route::get('/realisasi-kinerja/{id}', [RealisasiKinerjaController::class, 'show']);
        Route::get('/realisasi-kinerja/kerangka/{kerangkaKinerjaId}', [RealisasiKinerjaController::class, 'getByKerangka']);
    });

    // ── Laporan Realisasi (view_laporan_realisasi permission) ────────────────────
    Route::middleware('permission:view_laporan_realisasi')->group(function () {
        Route::get('/laporan-realisasi-tahunan', [LaporanRealisasiController::class, 'getLaporanTahunan']);
        Route::get('/laporan-realisasi-tahunan/export-excel', [LaporanRealisasiController::class, 'exportExcel']);
    });

    // ── Dashboard & Analytics (view_dashboard_analytics permission) ────────────────────
    Route::middleware('permission:view_dashboard_analytics')->group(function () {
        Route::get('/dashboard/ringkasan-kinerja', [DashboardController::class, 'ringkasanKinerja']);
        Route::get('/dashboard/forecast', [DashboardController::class, 'forecast']);
        Route::get('/dashboard/forecast-paginated', [DashboardController::class, 'forecastPaginated']);
        Route::get('/dashboard/forecast/{kerangkaKinerjaId}', [DashboardController::class, 'forecastSingle']);
        Route::get('/dashboard/complete', [DashboardController::class, 'dashboardComplete']);
    });

    // ── Master Data Target Kinerja ────────────────────────────────────────
    // Bidang (manage_bidang permission)
    Route::middleware('permission:manage_bidang')->group(function () {
        Route::post('/bidang', [BidangController::class, 'store']);
        Route::put('/bidang/{bidang}', [BidangController::class, 'update']);
        Route::delete('/bidang/{bidang}', [BidangController::class, 'destroy']);
    });
    
    // Program (manage_program permission)
    Route::middleware('permission:manage_program')->group(function () {
        Route::post('/program', [ProgramController::class, 'store']);
        Route::put('/program/{program}', [ProgramController::class, 'update']);
        Route::delete('/program/{program}', [ProgramController::class, 'destroy']);
        Route::patch('/program/{program}', [ProgramController::class, 'update']);
        Route::post('/program/{program}/attach-bidang', [ProgramController::class, 'attachBidang']);
        Route::post('/program/{program}/detach-bidang', [ProgramController::class, 'detachBidang']);
    });
    
    // Kegiatan (manage_kegiatan permission)
    Route::middleware('permission:manage_kegiatan')->group(function () {
        Route::post('/kegiatan', [KegiatanController::class, 'store']);
        Route::put('/kegiatan/{kegiatan}', [KegiatanController::class, 'update']);
        Route::patch('/kegiatan/{kegiatan}', [KegiatanController::class, 'update']);
        Route::delete('/kegiatan/{kegiatan}', [KegiatanController::class, 'destroy']);
    });
    
    // Subkegiatan (manage_subkegiatan permission)
    Route::middleware('permission:manage_subkegiatan')->group(function () {
        Route::post('/subkegiatan', [SubkegiatanController::class, 'store']);
        Route::put('/subkegiatan/{subkegiatan}', [SubkegiatanController::class, 'update']);
        Route::patch('/subkegiatan/{subkegiatan}', [SubkegiatanController::class, 'update']);
        Route::delete('/subkegiatan/{subkegiatan}', [SubkegiatanController::class, 'destroy']);
    });
    
    // Indikator (manage_indikator permission)
    Route::middleware('permission:manage_indikator')->group(function () {
        Route::post('/indikator', [IndikatorController::class, 'store']);
        Route::put('/indikator/{indikator}', [IndikatorController::class, 'update']);
        Route::patch('/indikator/{indikator}', [IndikatorController::class, 'update']);
        Route::delete('/indikator/{indikator}', [IndikatorController::class, 'destroy']);
    });
    
    // Satuan (manage_satuan permission)
    Route::middleware('permission:manage_satuan')->group(function () {
        Route::post('/satuan', [SatuanController::class, 'store']);
        Route::put('/satuan/{satuan}', [SatuanController::class, 'update']);
        Route::patch('/satuan/{satuan}', [SatuanController::class, 'update']);
        Route::delete('/satuan/{satuan}', [SatuanController::class, 'destroy']);
    });

    // Realisasi (master data - manage_realisasi - for master configuration)
    Route::middleware('permission:manage_bidang')->group(function () { // Use bidang permission as proxy
        Route::post('/realisasi', [RealisasiController::class, 'store']);
        Route::put('/realisasi/{realisasi}', [RealisasiController::class, 'update']);
        Route::patch('/realisasi/{realisasi}', [RealisasiController::class, 'update']);
        Route::delete('/realisasi/{realisasi}', [RealisasiController::class, 'destroy']);
    });

    // GET Realisasi (read-only - available to all authenticated with view_master_data)
    Route::middleware('permission:view_master_data')->group(function () {
        Route::get('/realisasi', [RealisasiController::class, 'index']);
        Route::get('/realisasi/{realisasi}', [RealisasiController::class, 'show']);
        Route::get('/realisasi/subkegiatan/{subkegiatanId}', [RealisasiController::class, 'getBySubkegiatan']);
        Route::get('/realisasi/hierarchy/{bidangId}', [RealisasiController::class, 'getHierarchy']);
    });
});

