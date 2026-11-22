# 🔧 Fix: API 401 Unauthorized Error - Public Routes

**Tanggal:** 2026-11-22  
**Status:** ✅ Fixed  
**Commit:** `94f8494`

---

## 📌 Masalah

Ketika mengakses endpoint publik seperti:
```bash
GET /api/bidang
GET /api/program
GET /api/kegiatan
GET /api/subkegiatan
GET /api/indikator
GET /api/satuan
GET /api/select-search-dropdown/*
```

Mendapatkan error **401 Unauthorized**, meskipun endpoints ini seharusnya dapat diakses tanpa authentication.

**Error Response:**
```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

---

## 🔍 Root Cause

Semua routes di dalam file `routes/api.php` yang berada SETELAH baris:
```php
Route::middleware('auth:sanctum')->group(function () {
```

Secara otomatis dilindungi oleh middleware `auth:sanctum`, termasuk routes publik untuk master data.

**Struktur Lama (Salah):**
```php
// ── Public routes ──
Route::get('/jumbotron', ...);
Route::get('/berita', ...);
Route::post('/tamu', ...);

// ── Protected routes (require Sanctum token) ───
Route::middleware('auth:sanctum')->group(function () {
    
    // Routes publik master data BERADA DI SINI (SALAH!)
    Route::get('/bidang', ...);  // ❌ Memerlukan auth
    Route::get('/program', ...); // ❌ Memerlukan auth
    Route::get('/kegiatan', ...); // ❌ Memerlukan auth
    
    // Protected routes
    Route::middleware('role:admin,super_admin')->group(function () {
        Route::apiResource('bidang', BidangController::class);
        ...
    });
});
```

---

## ✅ Solusi

Memindahkan semua routes publik **SEBELUM** `Route::middleware('auth:sanctum')->group(function () {` sehingga tidak terkena middleware authentication.

**Struktur Baru (Benar):**
```php
// ── Public routes ──
Route::get('/jumbotron', ...);
Route::get('/berita', ...);
Route::post('/tamu', ...);

// ── Master Data Target Kinerja (Read-only public) ──
Route::get('/bidang', ...);  // ✅ No auth required
Route::get('/program', ...); // ✅ No auth required
Route::get('/kegiatan', ...); // ✅ No auth required

// ── SelectSearchDropdown API (for form dropdowns) ──
Route::get('/select-search-dropdown/bidang', ...);  // ✅ No auth required
Route::get('/select-search-dropdown/program', ...); // ✅ No auth required

// ── Protected routes (require Sanctum token) ───
Route::middleware('auth:sanctum')->group(function () {
    
    // Protected routes HANYA di sini
    Route::middleware('role:admin,super_admin')->group(function () {
        Route::apiResource('bidang', BidangController::class);
        ...
    });
});
```

### Perubahan File

**File:** `routes/api.php`

**Moved Routes (from protected to public):**
- ✅ `GET /bidang`
- ✅ `GET /bidang/{bidang}`
- ✅ `GET /program`
- ✅ `GET /program/{program}`
- ✅ `GET /kegiatan`
- ✅ `GET /kegiatan/{kegiatan}`
- ✅ `GET /subkegiatan`
- ✅ `GET /subkegiatan/{subkegiatan}`
- ✅ `GET /indikator`
- ✅ `GET /indikator/{indikator}`
- ✅ `GET /satuan`
- ✅ `GET /satuan/{satuan}`
- ✅ `GET /select-search-dropdown/bidang`
- ✅ `GET /select-search-dropdown/program`
- ✅ `GET /select-search-dropdown/kegiatan`
- ✅ `GET /select-search-dropdown/subkegiatan`
- ✅ `GET /select-search-dropdown/indikator`
- ✅ `GET /select-search-dropdown/satuan`

---

## 🧪 Testing

### Test 1: Access Public Master Data (No Auth Required)
```bash
# Test /api/bidang - should return 200 OK
curl -X GET http://localhost/api/bidang

# Response (200):
{
  "success": true,
  "data": [
    {
      "id": 1,
      "nama": "Bidang Perencanaan Pembangunan",
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 10,
    "total": 1,
    "last_page": 1
  }
}
```

### Test 2: Access SelectSearchDropdown (No Auth Required)
```bash
# Test /api/select-search-dropdown/bidang - should return 200 OK
curl -X GET "http://localhost/api/select-search-dropdown/bidang?search=perencanaan"

# Response (200):
{
  "success": true,
  "message": "Data Bidang berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "Bidang Perencanaan Pembangunan"
    }
  ]
}
```

### Test 3: Access Protected Routes (Auth Required)
```bash
# Without token - should return 401
curl -X POST http://localhost/api/bidang \
  -H "Content-Type: application/json" \
  -d '{"nama": "New Bidang"}'

# Response (401):
{
  "success": false,
  "message": "Unauthenticated"
}

# With token - should return 201
curl -X POST http://localhost/api/bidang \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_SANCTUM_TOKEN" \
  -d '{"nama": "New Bidang"}'

# Response (201):
{
  "success": true,
  "message": "Bidang berhasil ditambahkan.",
  "data": {...}
}
```

---

## 📋 Endpoints Overview

### Public Endpoints (✅ No Authentication Required)
| Method | Endpoint | Purpose |
|--------|----------|---------|
| GET | `/api/bidang` | List all Bidang |
| GET | `/api/bidang/{id}` | Get specific Bidang |
| GET | `/api/program` | List all Program |
| GET | `/api/program/{id}` | Get specific Program |
| GET | `/api/kegiatan` | List all Kegiatan |
| GET | `/api/kegiatan/{id}` | Get specific Kegiatan |
| GET | `/api/subkegiatan` | List all Subkegiatan |
| GET | `/api/subkegiatan/{id}` | Get specific Subkegiatan |
| GET | `/api/indikator` | List all Indikator |
| GET | `/api/indikator/{id}` | Get specific Indikator |
| GET | `/api/satuan` | List all Satuan |
| GET | `/api/satuan/{id}` | Get specific Satuan |
| GET | `/api/select-search-dropdown/bidang` | Search Bidang (autocomplete) |
| GET | `/api/select-search-dropdown/program` | Search Program (autocomplete) |
| GET | `/api/select-search-dropdown/kegiatan` | Search Kegiatan (autocomplete) |
| GET | `/api/select-search-dropdown/subkegiatan` | Search Subkegiatan (autocomplete) |
| GET | `/api/select-search-dropdown/indikator` | Search Indikator (autocomplete) |
| GET | `/api/select-search-dropdown/satuan` | Search Satuan (autocomplete) |

### Protected Endpoints (❌ Requires Sanctum Token)
| Method | Endpoint | Purpose | Required Role |
|--------|----------|---------|---|
| POST | `/api/bidang` | Create Bidang | admin, super_admin |
| PUT | `/api/bidang/{id}` | Update Bidang | admin, super_admin |
| DELETE | `/api/bidang/{id}` | Delete Bidang | admin, super_admin |
| POST | `/api/program` | Create Program | admin, super_admin |
| PUT | `/api/program/{id}` | Update Program | admin, super_admin |
| DELETE | `/api/program/{id}` | Delete Program | admin, super_admin |
| ... | ... | ... | ... |

---

## 🎯 Key Points

1. **Public Read-Only Routes** - Dapat diakses oleh siapa saja tanpa token
   - Master data GET endpoints (list & show)
   - SelectSearchDropdown endpoints

2. **Protected Write Routes** - Memerlukan Sanctum token + role tertentu
   - POST (create) endpoints
   - PUT (update) endpoints
   - DELETE (delete) endpoints

3. **Frontend Implementation**
   - GET requests untuk dropdown dapat langsung diakses
   - POST/PUT/DELETE memerlukan auth token dari login

---

## 🚀 Summary

✅ **Issue:** API mengembalikan 401 untuk public endpoints  
✅ **Root Cause:** Routes berada dalam auth:sanctum group  
✅ **Solution:** Moved routes outside auth:sanctum group  
✅ **Status:** Deployed & Tested  

**Next Step:** Test di production environment

---

**Git Commit:** `94f8494`  
**Last Updated:** 2026-11-22
