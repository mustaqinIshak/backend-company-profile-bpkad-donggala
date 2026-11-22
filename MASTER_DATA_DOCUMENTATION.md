# 📚 DOKUMENTASI MASTER DATA API

## Overview
Master Data adalah fondasi sistem Kerangka Kinerja. Terdiri dari 6 entitas utama yang membentuk hierarki organisasi dan indikator kinerja.

**Hierarki Struktur:**
```
Bidang (Organisasi)
├── Program (dalam Bidang)
│   ├── Kegiatan (dalam Program)
│   │   └── Sub Kegiatan (dalam Kegiatan)
│   │       └── Indikator (Kinerja)
├── Satuan (Pengukuran Indikator)
└── Indikator (Shared Library)
```

---

## 1. BIDANG (Organisasi/Unit Kerja)

### Schema
```json
{
  "id": "integer (auto-increment)",
  "nama": "string (required, unique, max 255)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

**Note:** Bidang hanya memiliki `id`, `nama` (unique), dan timestamps. Tidak ada kolom `kode` atau `is_active`.

### API Endpoints

#### CREATE
```bash
POST /api/bidangs
Content-Type: application/json
Authorization: Bearer {token}

{
  "nama": "Bidang Perencanaan Pembangunan"
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "Bidang berhasil dibuat",
  "data": {
    "id": 1,
    "nama": "Bidang Perencanaan Pembangunan",
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### READ LIST
```bash
GET /api/bidangs?page=1&per_page=10
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "nama": "Bidang Perencanaan Pembangunan",
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    },
    {
      "id": 2,
      "nama": "Bidang Pemberdayaan Masyarakat",
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 10,
    "total": 2,
    "last_page": 1
  }
}
```

#### READ DETAIL
```bash
GET /api/bidangs/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "nama": "Bidang Perencanaan Pembangunan",
    "programs": [
      {
        "id": 1,
        "kode": "PRG-001",
        "nama": "Program Perencanaan Strategis",
        "bidang_id": 1
      }
    ],
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### UPDATE
```bash
PUT /api/bidangs/{id}
Content-Type: application/json
Authorization: Bearer {token}

{
  "nama": "Bidang Perencanaan Pembangunan Berkelanjutan"
}
```

#### DELETE (Soft Delete)
```bash
DELETE /api/bidangs/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "message": "Bidang berhasil dihapus"
}
```

---

## 2. PROGRAM

### Schema
```json
{
  "id": "integer (auto-increment)",
  "kode": "string (required, unique, max 20)",
  "nama": "string (required, max 255)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

**Relationship:** Program adalah Many-to-Many dengan Bidang (melalui pivot table `bidang_program`)
- Satu Program bisa untuk banyak Bidang
- Satu Bidang bisa memiliki banyak Program

### API Endpoints

#### CREATE
```bash
POST /api/program
Content-Type: application/json
Authorization: Bearer {token}

{
    "kode": "PRG-001",
  "nama": "Program Perencanaan Strategis"
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "Program berhasil dibuat",
  "data": {
    "id": 1,
        "kode": "PRG-001",
    "nama": "Program Perencanaan Strategis",
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### READ LIST (By Bidang)
```bash
GET /api/program?bidang_id=1&page=1&per_page=10
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
            "kode": "PRG-001",
      "nama": "Program Perencanaan Strategis",
      "bidang": {
        "id": 1,
        "nama": "Bidang Perencanaan Pembangunan"
      },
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

#### READ DETAIL
```bash
GET /api/program/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
        "kode": "PRG-001",
    "nama": "Program Perencanaan Strategis",
    "bidang": {
      "id": 1,
      "nama": "Bidang Perencanaan Pembangunan"
    },
    "kegiatans": [
      {
        "id": 1,
        "kode": "KGT-001",
        "nama": "Kegiatan Penyusunan Strategi",
        "program_id": 1
      }
    ],
    "indikators": [
      {
        "id": 1,
        "nama": "Jumlah dokumen strategi yang tersusun"
      }
    ],
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### UPDATE
```bash
PUT /api/program/{id}
Content-Type: application/json
Authorization: Bearer {token}

{
    "kode": "PRG-001",
  "nama": "Program Perencanaan Strategis Berkelanjutan"
}
```

#### DELETE
```bash
DELETE /api/program/{id}
Authorization: Bearer {token}
```

---

## 3. KEGIATAN

### Schema
```json
{
  "id": "integer (auto-increment)",
  "program_id": "integer (FK -> programs.id, required)",
  "kode": "string (required, unique, max 20)",
  "nama": "string (required, max 255)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

### API Endpoints

#### CREATE
```bash
POST /api/kegiatans
Content-Type: application/json
Authorization: Bearer {token}

{
  "program_id": 1,
  "kode": "KGT-001",
  "nama": "Kegiatan Penyusunan Strategi"
}
```

#### READ LIST (By Program)
```bash
GET /api/kegiatans?program_id=1&page=1&per_page=10
Authorization: Bearer {token}
```

#### READ DETAIL
```bash
GET /api/kegiatans/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "program_id": 1,
    "kode": "KGT-001",
    "nama": "Kegiatan Penyusunan Strategi",
    "program": {
      "id": 1,
      "kode": "PRG-001",
      "nama": "Program Perencanaan Strategis",
      "bidang_id": 1
    },
    "subkegiatans": [
      {
        "id": 1,
        "kode": "SKT-001",
        "nama": "Sub Kegiatan Analisis Situasi",
        "kegiatan_id": 1
      }
    ],
    "indikators": [
      {
        "id": 1,
        "nama": "Tingkat keterlibatan stakeholder (%)"
      }
    ],
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### UPDATE
```bash
PUT /api/kegiatans/{id}
Content-Type: application/json
Authorization: Bearer {token}

{
  "program_id": 1,
  "kode": "KGT-001",
  "nama": "Kegiatan Penyusunan Strategi (Updated)"
}
```

#### DELETE
```bash
DELETE /api/kegiatans/{id}
Authorization: Bearer {token}
```

---

## 4. SUB KEGIATAN

### Schema
```json
{
  "id": "integer (auto-increment)",
  "kegiatan_id": "integer (FK -> kegiatans.id, required)",
  "kode": "string (required, unique, max 20)",
  "nama": "string (required, max 255)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

### API Endpoints

#### CREATE
```bash
POST /api/subkegiatans
Content-Type: application/json
Authorization: Bearer {token}

{
  "kegiatan_id": 1,
  "kode": "SKT-001",
  "nama": "Sub Kegiatan Analisis Situasi"
}
```

#### READ LIST (By Kegiatan)
```bash
GET /api/subkegiatans?kegiatan_id=1&page=1&per_page=10
Authorization: Bearer {token}
```

#### READ DETAIL
```bash
GET /api/subkegiatans/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "kegiatan_id": 1,
    "kode": "SKT-001",
    "nama": "Sub Kegiatan Analisis Situasi",
    "kegiatan": {
      "id": 1,
      "kode": "KGT-001",
      "nama": "Kegiatan Penyusunan Strategi",
      "program_id": 1
    },
    "indikators": [
      {
        "id": 1,
        "nama": "Jumlah laporan analisis yang dihasilkan"
      }
    ],
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### UPDATE
```bash
PUT /api/subkegiatans/{id}
Content-Type: application/json
Authorization: Bearer {token}

{
  "kegiatan_id": 1,
  "kode": "SKT-001",
  "nama": "Sub Kegiatan Analisis Situasi (Updated)"
}
```

#### DELETE
```bash
DELETE /api/subkegiatans/{id}
Authorization: Bearer {token}
```

---

## 5. INDIKATOR (Kinerja)

### Schema
```json
{
  "id": "integer (auto-increment)",
  "nama": "text (required, long text untuk definisi panjang)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

### API Endpoints

#### CREATE
```bash
POST /api/indikators
Content-Type: application/json
Authorization: Bearer {token}

{
  "nama": "Jumlah dokumen strategi yang tersusun dan tersebar ke semua kecamatan"
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "Indikator berhasil dibuat",
  "data": {
    "id": 1,
    "nama": "Jumlah dokumen strategi yang tersusun dan tersebar ke semua kecamatan",
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### READ LIST
```bash
GET /api/indikators?page=1&per_page=50
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "nama": "Jumlah dokumen strategi yang tersusun dan tersebar ke semua kecamatan",
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    },
    {
      "id": 2,
      "nama": "Tingkat kepuasan stakeholder terhadap proses perencanaan (%)",
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 50,
    "total": 2,
    "last_page": 1
  }
}
```

#### READ DETAIL
```bash
GET /api/indikators/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "nama": "Jumlah dokumen strategi yang tersusun dan tersebar ke semua kecamatan",
    "programs": [
      {
        "id": 1,
        "kode": "PRG-001",
        "nama": "Program Perencanaan Strategis"
      }
    ],
    "kegiatans": [
      {
        "id": 1,
        "kode": "KGT-001",
        "nama": "Kegiatan Penyusunan Strategi"
      }
    ],
    "subkegiatans": [
      {
        "id": 1,
        "kode": "SKT-001",
        "nama": "Sub Kegiatan Analisis Situasi"
      }
    ],
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### UPDATE
```bash
PUT /api/indikators/{id}
Content-Type: application/json
Authorization: Bearer {token}

{
  "nama": "Jumlah dokumen strategi yang tersusun dan tersebar (Updated)"
}
```

#### DELETE
```bash
DELETE /api/indikators/{id}
Authorization: Bearer {token}
```

---

## 6. SATUAN (Unit Pengukuran)

### Schema
```json
{
  "id": "integer (auto-increment)",
  "nama": "string (required, unique, max 255)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

### API Endpoints

#### CREATE
```bash
POST /api/satuans
Content-Type: application/json
Authorization: Bearer {token}

{
  "nama": "Orang"
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "Satuan berhasil dibuat",
  "data": {
    "id": 1,
    "nama": "Orang",
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### READ LIST
```bash
GET /api/satuans?page=1&per_page=50
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "nama": "Orang",
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    },
    {
      "id": 2,
      "nama": "Dokumen",
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    },
    {
      "id": 3,
      "nama": "Persen",
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 50,
    "total": 3,
    "last_page": 1
  }
}
```

#### READ DETAIL
```bash
GET /api/satuans/{id}
Authorization: Bearer {token}
```

#### UPDATE
```bash
PUT /api/satuans/{id}
Content-Type: application/json
Authorization: Bearer {token}

{
  "nama": "Orang (Updated)"
}
```

#### DELETE
```bash
DELETE /api/satuans/{id}
Authorization: Bearer {token}
```

---

## Link Indikator ke Hierarki

### Associate Indikator ke Program
```bash
POST /api/program/{id}/indikators
Content-Type: application/json
Authorization: Bearer {token}

{
  "indikator_id": 1
}
```

### Associate Indikator ke Kegiatan
```bash
POST /api/kegiatans/{id}/indikators
Content-Type: application/json
Authorization: Bearer {token}

{
  "indikator_id": 1
}
```

### Associate Indikator ke Sub Kegiatan
```bash
POST /api/subkegiatans/{id}/indikators
Content-Type: application/json
Authorization: Bearer {token}

{
  "indikator_id": 1
}
```

---

## Common Response Formats

### Error Response (400 - Validation Error)
```json
{
  "success": false,
  "message": "Data tidak valid",
  "errors": {
    "nama": ["Nama harus diisi"],
    "bidang_id": ["Bidang harus dipilih"]
  }
}
```

### Error Response (404 - Not Found)
```json
{
  "success": false,
  "message": "Data tidak ditemukan"
}
```

### Error Response (401 - Unauthorized)
```json
{
  "success": false,
  "message": "Tidak diotorisasi untuk mengakses resource ini"
}
```

---

## SelectSearchDropdown API (untuk Form Component)

### Overview
API ini menyediakan data untuk komponen SelectSearchDropdown pada frontend. Setiap endpoint mengembalikan data dalam format `{ value, label }` yang siap digunakan untuk dropdown dengan search/filter capability.

**Fitur:**
- Search by name atau code
- Filter by parent ID (untuk Kegiatan filter by Program, etc)
- Limit 50 items per request
- Support autocomplete & typeahead

### Response Format
```json
{
  "success": true,
  "message": "Data XXX berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "Nama/Kode - Nama"
    },
    {
      "value": 2,
      "label": "Nama/Kode - Nama"
    }
  ]
}
```

### API Endpoints

#### Bidang SelectSearchDropdown
```bash
GET /api/select-search-dropdown/bidang?search=perencanaan
```

**Parameters:**
- `search` (optional) - Cari berdasarkan nama Bidang

**Response (200):**
```json
{
  "success": true,
  "message": "Data Bidang berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "Bidang Perencanaan Pembangunan"
    },
    {
      "value": 2,
      "label": "Bidang Pemberdayaan Masyarakat"
    }
  ]
}
```

#### Program SelectSearchDropdown
```bash
GET /api/select-search-dropdown/program?search=strategis&bidang_id=1
```

**Parameters:**
- `search` (optional) - Cari berdasarkan nama atau kode Program
- `bidang_id` (optional) - Filter by Bidang

**Response (200):**
```json
{
  "success": true,
  "message": "Data Program berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "PRG-001 - Program Perencanaan Strategis"
    },
    {
      "value": 2,
      "label": "PRG-002 - Program Implementasi Strategis"
    }
  ]
}
```

#### Kegiatan SelectSearchDropdown
```bash
GET /api/select-search-dropdown/kegiatan?search=penyusunan&program_id=1
```

**Parameters:**
- `search` (optional) - Cari berdasarkan nama atau kode Kegiatan
- `program_id` (optional) - Filter by Program

**Response (200):**
```json
{
  "success": true,
  "message": "Data Kegiatan berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "KGT-001 - Kegiatan Penyusunan Strategi"
    }
  ]
}
```

#### Subkegiatan SelectSearchDropdown
```bash
GET /api/select-search-dropdown/subkegiatan?search=analisis&kegiatan_id=1
```

**Parameters:**
- `search` (optional) - Cari berdasarkan nama atau kode Subkegiatan
- `kegiatan_id` (optional) - Filter by Kegiatan

**Response (200):**
```json
{
  "success": true,
  "message": "Data Subkegiatan berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "SKT-001 - Subkegiatan Analisis Situasi"
    }
  ]
}
```

#### Indikator SelectSearchDropdown
```bash
GET /api/select-search-dropdown/indikator?search=jumlah
```

**Parameters:**
- `search` (optional) - Cari berdasarkan nama Indikator

**Response (200):**
```json
{
  "success": true,
  "message": "Data Indikator berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "Jumlah laporan analisis yang tersusun"
    },
    {
      "value": 2,
      "label": "Jumlah strategi yang diimplementasikan"
    }
  ]
}
```

#### Satuan SelectSearchDropdown
```bash
GET /api/select-search-dropdown/satuan?search=orang
```

**Parameters:**
- `search` (optional) - Cari berdasarkan nama Satuan

**Response (200):**
```json
{
  "success": true,
  "message": "Data Satuan berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "Orang"
    },
    {
      "value": 2,
      "label": "Unit"
    },
    {
      "value": 3,
      "label": "Persen"
    }
  ]
}
```

---

## Implementation Guidelines for AI Agent (Frontend)

### 1. Data Loading Hierarchy
```javascript
// Urutan optimal loading untuk reduce API calls:
1. GET /api/bidangs              // Load all Bidang
2. GET /api/program?bidang_id=  // Load Programs by selected Bidang
3. GET /api/kegiatans?program_id= // Load Kegiatans by selected Program
4. GET /api/subkegiatans?kegiatan_id= // Load Sub Kegiatans
5. GET /api/indikators          // Cache all Indikators
6. GET /api/satuans             // Cache all Satuans
```

### 2. Caching Strategy
- **Cache Duration:** 15 minutes
- **Cache Invalidation:** On POST, PUT, DELETE operations
- **Full Refresh:** On logout or manual refresh

### 3. Required Fields Validation
```javascript
Bidang:
  - nama (required, unique)

Program:
  - bidang_id (required - must select Bidang first)
  - kode (required, unique)
  - nama (required)

Kegiatan:
  - program_id (required - must select Program first)
  - kode (required, unique)
  - nama (required)

Sub Kegiatan:
  - kegiatan_id (required - must select Kegiatan first)
  - kode (required, unique)
  - nama (required)

Indikator:
  - nama (required)

Satuan:
  - nama (required, unique)
```

### 4. Pagination Parameters
- Default `per_page`: 10-50 items
- Implement infinite scroll or "load more" button
- Use `page` parameter for pagination (1-indexed)

### 5. Response Data Structure
All successful responses follow:
```json
{
  "success": true,
  "message": "...",
  "data": { /* actual data */ },
  "pagination": { /* if applicable */ }
}
```

---

## Contoh Implementasi Workflow Frontend AI Agent

### Step 1: User Input Bidang
```
Agent: Pilih Bidang untuk memulai setup
User: Bidang Perencanaan
Agent: GET /api/bidangs → find bidang_id = 1
Agent: Bidang dipilih ✓
```

### Step 2: User Input Program
```
Agent: Program apa yang ingin ditambahkan ke Bidang Perencanaan?
User: Program Strategis
Agent: POST /api/program 
  {
        "kode": "PRG-001",
    "nama": "Program Strategis"
  }
Agent: Program berhasil ditambahkan ✓
```

### Step 3: User Input Kegiatan
```
Agent: Kegiatan apa untuk Program Strategis?
User: Penyusunan Strategi
Agent: POST /api/kegiatans
  {
    "program_id": 1,
    "kode": "KGT-001",
    "nama": "Penyusunan Strategi"
  }
Agent: Kegiatan berhasil ditambahkan ✓
```

### Step 4: User Input Sub Kegiatan
```
Agent: Sub Kegiatan apa untuk Kegiatan ini?
User: Analisis Situasi
Agent: POST /api/subkegiatans
  {
    "kegiatan_id": 1,
    "kode": "SKT-001",
    "nama": "Analisis Situasi"
  }
Agent: Sub Kegiatan berhasil ditambahkan ✓
```

### Step 5: Assign Indikator
```
Agent: Indikator kinerja apa untuk Sub Kegiatan ini?
User: Jumlah laporan analisis
Agent: GET /api/indikators → search/suggest
Agent: POST /api/subkegiatans/1/indikators
  {
    "indikator_id": 5
  }
Agent: Indikator berhasil ditugaskan ✓
```

---

## Notes untuk AI Agent Development
- Implement debounce pada search/autocomplete indikator
- Validate foreign key constraints sebelum POST/PUT
- Show loading state saat fetching data
- Implement retry logic untuk failed API calls
- Use React Query atau SWR untuk state management
- Validate kode unique sebelum submit (or catch 422 error)
