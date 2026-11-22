# 📊 DOKUMENTASI KERANGKA KINERJA API

## Overview
Kerangka Kinerja adalah sistem versioning dan tracking target kinerja & anggaran yang mendukung multiple tahapan (Murni, Pergeseran, Perubahan APBD). Setiap tahapan dapat memiliki target dan pagu yang berbeda.

**Alur Utama:**
```
1. Buat Tahapan Anggaran (Tahun 2026)
2. Input Kerangka Kinerja (hierarki struktur + target + pagu)
3. Riwayat Pagu otomatis tersimpan per tahapan
4. Update tahapan ke status aktif
5. Input Realisasi Triwulan (tracking progress)
6. Generate Laporan Akhir Tahun
```

---

## 1. TAHAPAN ANGGARAN (Budget Versioning)

### Konsep
Tahapan Anggaran mengelola siklus perubahan pagu dalam satu tahun anggaran:
- **Murni (Urutan 1):** Pagu awal tahun
- **Pergeseran (Urutan 2):** Perubahan karena alokasi ulang
- **Perubahan APBD (Urutan 3):** Perubahan atas dasar keputusan APBD

Hanya **1 tahapan yang aktif** per tahun anggaran.

### Schema
```json
{
  "id": "integer (auto-increment)",
  "tahun_anggaran": "year (required, indexed)",
  "nama_tahapan": "string (required, max 255)",
  "urutan": "tiny integer (1-3, default: 1)",
  "berlaku_mulai_triwulan": "tiny integer (1-4, default: 1)",
  "is_active": "boolean (default: false)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

### API Endpoints

#### CREATE
```bash
POST /api/tahapan-anggaran
Content-Type: application/json
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin

{
  "tahun_anggaran": 2026,
  "nama_tahapan": "Rancangan Awal / Murni",
  "urutan": 1,
  "berlaku_mulai_triwulan": 1,
  "is_active": true
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "Tahapan Anggaran berhasil dibuat",
  "data": {
    "id": 1,
    "tahun_anggaran": 2026,
    "nama_tahapan": "Rancangan Awal / Murni",
    "urutan": 1,
    "berlaku_mulai_triwulan": 1,
    "is_active": true,
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

**Note:** Jika `is_active: true`, semua tahapan lain dalam tahun yang sama akan otomatis `is_active: false`.

#### READ LIST
```bash
GET /api/tahapan-anggaran?tahun=2026&page=1&per_page=10
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "tahun_anggaran": 2026,
      "nama_tahapan": "Rancangan Awal / Murni",
      "urutan": 1,
      "berlaku_mulai_triwulan": 1,
      "is_active": true,
      "created_at": "2026-11-21T17:40:38Z",
      "updated_at": "2026-11-21T17:40:38Z"
    },
    {
      "id": 2,
      "tahun_anggaran": 2026,
      "nama_tahapan": "Pergeseran",
      "urutan": 2,
      "berlaku_mulai_triwulan": 2,
      "is_active": false,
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
GET /api/tahapan-anggaran/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "tahun_anggaran": 2026,
    "nama_tahapan": "Rancangan Awal / Murni",
    "urutan": 1,
    "berlaku_mulai_triwulan": 1,
    "is_active": true,
    "kerangka_kinerjas_count": 150,
    "riwayat_pagu_kinerjas_count": 150,
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### UPDATE (Activate/Deactivate)
```bash
PUT /api/tahapan-anggaran/{id}
Content-Type: application/json
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin

{
  "tahun_anggaran": 2026,
  "nama_tahapan": "Pergeseran (Updated)",
  "urutan": 2,
  "berlaku_mulai_triwulan": 2,
  "is_active": true
}
```

**Response (200):**
```json
{
  "success": true,
  "message": "Tahapan Anggaran berhasil diperbarui",
  "data": {
    "id": 2,
    "tahun_anggaran": 2026,
    "nama_tahapan": "Pergeseran (Updated)",
    "urutan": 2,
    "berlaku_mulai_triwulan": 2,
    "is_active": true,
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### CLONE FROM PREVIOUS TAHAPAN
```bash
POST /api/tahapan-anggaran/{targetTahapanId}/clone-from/{sourceTahapanId}
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin
```

**Usage Scenario:**
- Target: Pergeseran Tahapan (ID 2)
- Source: Murni Tahapan (ID 1)
- Result: Semua data target & pagu dari Murni dicopy ke Pergeseran

**Response (200):**
```json
{
  "success": true,
  "message": "Data pagu dari tahapan source berhasil dicopy",
  "data": {
    "cloned_records": 150,
    "source_tahapan_id": 1,
    "target_tahapan_id": 2
  }
}
```

#### DELETE
```bash
DELETE /api/tahapan-anggaran/{id}
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin
```

---

## 2. KERANGKA KINERJA (Framework Hierarchy + Target + Pagu)

### Konsep
Kerangka Kinerja menyimpan struktur hierarki dengan kombinasi:
- Bidang + Program + Kegiatan + Sub Kegiatan
- Indikator kinerja untuk setiap level
- Target capaian & Pagu anggaran
- Cache nilai aktif terbaru

**Jenis Level:**
- `program` - Level Program dalam Bidang
- `kegiatan` - Level Kegiatan dalam Program
- `sub_kegiatan` - Level Sub Kegiatan dalam Kegiatan

### Schema
```json
{
  "id": "integer (auto-increment)",
  "tahun_anggaran": "year (required, indexed)",
  "bidang_id": "integer (FK -> bidangs.id, required)",
  "program_id": "integer (FK -> programs.id, required)",
  "kegiatan_id": "integer (FK -> kegiatans.id, nullable)",
  "sub_kegiatan_id": "integer (FK -> sub_kegiatans.id, nullable)",
  "jenis_level": "enum ('program', 'kegiatan', 'sub_kegiatan')",
  "indikator_id": "integer (FK -> indikators.id, nullable)",
  "sifat_indikator": "enum ('kumulatif', 'non_kumulatif', default: 'kumulatif')",
  "target_capaian": "decimal(15,2)",
  "satuan": "string (max 255)",
  "pagu_indikatif": "decimal(18,2, default: 0)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

**Unique Constraint:**
```sql
UNIQUE('tahun_anggaran', 'bidang_id', 'program_id', 'kegiatan_id', 'sub_kegiatan_id', 'indikator_id')
```

### API Endpoints

#### CREATE
```bash
POST /api/kerangka-kinerja
Content-Type: application/json
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin

{
  "tahun_anggaran": 2026,
  "bidang_id": 1,
  "program_id": 1,
  "kegiatan_id": 1,
  "sub_kegiatan_id": 1,
  "jenis_level": "sub_kegiatan",
  "indikator_id": 5,
  "sifat_indikator": "kumulatif",
  "target_capaian": 100,
  "satuan": "orang",
  "pagu_indikatif": 50000000
}
```

**Response (201):**
```json
{
  "success": true,
  "message": "Kerangka Kinerja berhasil dibuat",
  "data": {
    "id": 10,
    "tahun_anggaran": 2026,
    "bidang_id": 1,
    "program_id": 1,
    "kegiatan_id": 1,
    "sub_kegiatan_id": 1,
    "jenis_level": "sub_kegiatan",
    "indikator_id": 5,
    "sifat_indikator": "kumulatif",
    "target_capaian": "100.00",
    "satuan": "orang",
    "pagu_indikatif": "50000000.00",
    "bidang": {
      "id": 1,
      "nama": "Bidang Perencanaan"
    },
    "program": {
      "id": 1,
      "nama": "Program Strategis"
    },
    "kegiatan": {
      "id": 1,
      "nama": "Kegiatan Penyusunan"
    },
    "sub_kegiatan": {
      "id": 1,
      "nama": "Sub Kegiatan Analisis"
    },
    "indikator": {
      "id": 5,
      "nama": "Jumlah laporan analisis"
    },
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

**Important:** Pagu otomatis agregasi ke parent (Kegiatan, Program) jika tahapan aktif.

#### READ LIST (Hierarki Terstruktur)
```bash
GET /api/kerangka-kinerja?tahun=2026&bidang_id=1&page=1&per_page=50
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "tahun_anggaran": 2026,
      "bidang_id": 1,
      "program_id": 1,
      "kegiatan_id": null,
      "sub_kegiatan_id": null,
      "jenis_level": "program",
      "indikator_id": 1,
      "target_capaian": "100.00",
      "satuan": "dokumen",
      "pagu_indikatif": "150000000.00",
      "program_nama": "Program Strategis",
      "indikator_nama": "Jumlah dokumen strategi"
    },
    {
      "id": 2,
      "tahun_anggaran": 2026,
      "bidang_id": 1,
      "program_id": 1,
      "kegiatan_id": 1,
      "sub_kegiatan_id": null,
      "jenis_level": "kegiatan",
      "indikator_id": 2,
      "target_capaian": "80.00",
      "satuan": "%",
      "pagu_indikatif": "100000000.00",
      "kegiatan_nama": "Kegiatan Penyusunan",
      "indikator_nama": "Tingkat penyelesaian"
    },
    {
      "id": 3,
      "tahun_anggaran": 2026,
      "bidang_id": 1,
      "program_id": 1,
      "kegiatan_id": 1,
      "sub_kegiatan_id": 1,
      "jenis_level": "sub_kegiatan",
      "indikator_id": 3,
      "target_capaian": "50.00",
      "satuan": "orang",
      "pagu_indikatif": "50000000.00",
      "sub_kegiatan_nama": "Sub Kegiatan Analisis",
      "indikator_nama": "Jumlah peserta"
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
GET /api/kerangka-kinerja/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 10,
    "tahun_anggaran": 2026,
    "bidang_id": 1,
    "program_id": 1,
    "kegiatan_id": 1,
    "sub_kegiatan_id": 1,
    "jenis_level": "sub_kegiatan",
    "indikator_id": 5,
    "sifat_indikator": "kumulatif",
    "target_capaian": "100.00",
    "satuan": "orang",
    "pagu_indikatif": "50000000.00",
    "bidang": {
      "id": 1,
      "nama": "Bidang Perencanaan"
    },
    "program": {
      "id": 1,
      "nama": "Program Strategis"
    },
    "kegiatan": {
      "id": 1,
      "nama": "Kegiatan Penyusunan"
    },
    "sub_kegiatan": {
      "id": 1,
      "nama": "Sub Kegiatan Analisis"
    },
    "indikator": {
      "id": 5,
      "nama": "Jumlah laporan analisis"
    },
    "riwayat_pagu_kinerjas": [
      {
        "id": 10,
        "tahapan_anggaran_id": 1,
        "tahapan_nama": "Rancangan Awal / Murni",
        "target_capaian": "100.00",
        "pagu_anggaran": "50000000.00",
        "dasar_perubahan": null
      },
      {
        "id": 11,
        "tahapan_anggaran_id": 2,
        "tahapan_nama": "Pergeseran",
        "target_capaian": "100.00",
        "pagu_anggaran": "45000000.00",
        "dasar_perubahan": "Alokasi ulang per surat keputusan"
      }
    ],
    "realisasi_kinerjas": [
      {
        "id": 1,
        "triwulan": 1,
        "realisasi_capaian": "25.00",
        "realisasi_anggaran": "12500000.00"
      },
      {
        "id": 2,
        "triwulan": 2,
        "realisasi_capaian": "50.00",
        "realisasi_anggaran": "25000000.00"
      }
    ],
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### UPDATE
```bash
PUT /api/kerangka-kinerja/{id}
Content-Type: application/json
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin

{
  "tahun_anggaran": 2026,
  "bidang_id": 1,
  "program_id": 1,
  "kegiatan_id": 1,
  "sub_kegiatan_id": 1,
  "jenis_level": "sub_kegiatan",
  "indikator_id": 5,
  "sifat_indikator": "kumulatif",
  "target_capaian": 120,
  "satuan": "orang",
  "pagu_indikatif": 55000000
}
```

**Response (200):**
```json
{
  "success": true,
  "message": "Kerangka Kinerja berhasil diperbarui & pagu parent otomatis diagregasi",
  "data": {
    "id": 10,
    "target_capaian": "120.00",
    "pagu_indikatif": "55000000.00",
    "aggregation_summary": {
      "parent_kegiatan_updated": true,
      "parent_kegiatan_new_pagu": "185000000.00",
      "parent_program_updated": true,
      "parent_program_new_pagu": "235000000.00"
    }
  }
}
```

#### DELETE
```bash
DELETE /api/kerangka-kinerja/{id}
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin
```

---

## 3. RIWAYAT PAGU KINERJA (Historical Snapshots)

### Konsep
Riwayat Pagu menyimpan snapshot target & pagu untuk setiap tahapan sehingga perubahan pagu dapat dilacak.

### Schema
```json
{
  "id": "integer (auto-increment)",
  "kerangka_kinerja_id": "integer (FK -> kerangka_kinerjas.id, required)",
  "tahapan_anggaran_id": "integer (FK -> tahapan_anggarans.id, required)",
  "target_capaian": "decimal(15,2)",
  "pagu_anggaran": "decimal(18,2, default: 0)",
  "dasar_perubahan": "string (nullable)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

**Unique Constraint:**
```sql
UNIQUE('kerangka_kinerja_id', 'tahapan_anggaran_id')
```

### API Endpoints

#### READ (Included in Kerangka Kinerja Detail)
```bash
GET /api/kerangka-kinerja/{id}
# Response includes:
# "riwayat_pagu_kinerjas": [...]
```

#### READ LIST BY KERANGKA
```bash
GET /api/kerangka-kinerja/{id}/riwayat
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 10,
      "kerangka_kinerja_id": 10,
      "tahapan_anggaran_id": 1,
      "tahapan_nama": "Rancangan Awal / Murni",
      "target_capaian": "100.00",
      "pagu_anggaran": "50000000.00",
      "dasar_perubahan": null,
      "created_at": "2026-11-21T17:40:38Z"
    },
    {
      "id": 11,
      "kerangka_kinerja_id": 10,
      "tahapan_anggaran_id": 2,
      "tahapan_nama": "Pergeseran",
      "target_capaian": "100.00",
      "pagu_anggaran": "45000000.00",
      "dasar_perubahan": "Alokasi ulang per surat keputusan",
      "created_at": "2026-11-21T17:40:38Z"
    }
  ]
}
```

---

## Workflow - Agregasi Otomatis (Bottom-Up)

### Scenario
Ketika Anda input Sub Kegiatan dengan pagu 50M, sistem otomatis:

```
1. Update Kegiatan pagu = SUM(semua Sub Kegiatan)
2. Update Program pagu = SUM(semua Kegiatan)
3. Update Bidang metadata (jika diperlukan)
```

### Contoh
```bash
# Input Sub Kegiatan 1
POST /api/kerangka-kinerja
{
  "sub_kegiatan_id": 1,
  "pagu_indikatif": 50000000
}
# System: Kegiatan pagu += 50M

# Input Sub Kegiatan 2
POST /api/kerangka-kinerja
{
  "sub_kegiatan_id": 1,
  "pagu_indikatif": 30000000
}
# System: Kegiatan pagu = 80M (50M + 30M)
```

---

## Workflow - Versioning & Clone Tahapan

### Scenario 1: Setup Tahapan Baru (Pergeseran)
```bash
# Step 1: Create Pergeseran Tahapan
POST /api/tahapan-anggaran
{
  "tahun_anggaran": 2026,
  "nama_tahapan": "Pergeseran",
  "urutan": 2,
  "berlaku_mulai_triwulan": 2,
  "is_active": false
}
# Response: tahapan_id = 2

# Step 2: Clone data dari Murni ke Pergeseran
POST /api/tahapan-anggaran/2/clone-from/1
# Result: Semua target & pagu dari tahapan 1 dicopy ke tahapan 2

# Step 3: Activate Pergeseran (Murni auto-deactivate)
PUT /api/tahapan-anggaran/2
{
  "is_active": true
}
```

### Result dalam Database
```
Kerangka Kinerja ID 10:
├── Riwayat Tahapan 1 (Murni): target=100, pagu=50M
└── Riwayat Tahapan 2 (Pergeseran): target=100, pagu=50M

# User hanya perlu edit Sub Kegiatan yang berubah pagunya
# Contoh: Sub Kegiatan 1 Pergeseran pagu jadi 45M
PUT /api/kerangka-kinerja/10
{
  "pagu_indikatif": 45000000
}
# Riwayat Tahapan 2: pagu = 45M (updated)
```

---

## Implementation Guidelines for AI Agent (Frontend)

### 1. Data Loading Strategy
```javascript
// Optimal sequence untuk minimize API calls:
1. GET /api/tahapan-anggaran?tahun=2026
   // Show active tahapan + available tahapan for selection
   
2. GET /api/bidangs
   // Cache all Bidang

3. GET /api/kerangka-kinerja?tahun=2026&bidang_id={selected}
   // Show hierarki terstruktur (Program -> Kegiatan -> Sub Kegiatan)

4. For detail editing:
   GET /api/kerangka-kinerja/{id}
   // Shows riwayat_pagu_kinerjas + realisasi_kinerjas
```

### 2. Validation Rules
```javascript
Create/Update Kerangka Kinerja:
  - tahun_anggaran (required, year)
  - bidang_id (required)
  - program_id (required)
  - kegiatan_id (required if jenis_level != 'program')
  - sub_kegiatan_id (required if jenis_level == 'sub_kegiatan')
  - indikator_id (nullable)
  - jenis_level (required, enum: program|kegiatan|sub_kegiatan)
  - sifat_indikator (required, enum: kumulatif|non_kumulatif)
  - target_capaian (required, decimal)
  - satuan (required, string)
  - pagu_indikatif (required, decimal >= 0)
```

### 3. UI Flow Pattern
```
┌─ Select Tahun Anggaran
├─ Show Active Tahapan & Create New Tahapan Option
├─ If Create: Clone from previous tahapan?
│  ├─ No: Input kerangka manual
│  └─ Yes: Select source tahapan → Clone → Edit changes
├─ Select Bidang
├─ View Program list (hierarki terstruktur)
├─ Drill-down: Program → Kegiatan → Sub Kegiatan
├─ For each level:
│  ├─ View & Edit Indikator
│  ├─ View & Edit Pagu
│  └─ View Riwayat Pagu (previous tahapan)
└─ Save & View aggregation result
```

### 4. Caching & State Management
- **Cache Tahapan Anggaran:** 10 minutes
- **Cache Bidang/Program/Kegiatan/Sub Kegiatan:** 15 minutes
- **Cache Kerangka Kinerja List:** 5 minutes (frequently changes)
- **Invalidate on:** POST/PUT/DELETE operations, tahapan switch

### 5. Error Handling
```javascript
Unique Constraint Violation (422):
{
  "success": false,
  "message": "Kombinasi tahun, bidang, program, kegiatan, subkegiatan, indikator sudah ada",
  "action": "Show: 'Data sudah ada. Update data yang sudah ada?' → Allow PUT instead"
}

FK Constraint Violation (422):
{
  "success": false,
  "message": "Bidang/Program/Kegiatan/Sub Kegiatan tidak ditemukan",
  "action": "Show: 'Silakan refresh data master & pilih ulang'"
}
```

### 6. Performance Optimization
- Use pagination (per_page=50) untuk Kerangka Kinerja list
- Lazy load riwayat_pagu & realisasi (only on detail view)
- Implement infinite scroll atau "load more"
- Cache HTTP responses dengan React Query or SWR
- Debounce search indikator autocomplete

---

## Common Patterns untuk AI Agent

### Pattern 1: Setup Tahun Baru
```
Agent: Mari setup tahun anggaran 2026
Agent: Tahapan Murni sudah ada, ingin lanjut input data?
User: Ya, mari input Program Strategis
Agent: [GET /api/bidangs] Bidang mana?
User: Bidang Perencanaan
Agent: [POST /api/kerangka-kinerja] Input 5 Program dengan indikator masing-masing
User: [5 kerangka kinerja entries created]
Agent: Pagu Program total sudah tercalculate. Lanjut ke Kegiatan?
```

### Pattern 2: Revisi Pagu (Pergeseran)
```
Agent: Tahapan Pergeseran sudah ready
Agent: Clone dari Murni? 
User: Ya
Agent: [POST /clone-from/1] Data dicopy (150 entries)
Agent: Sub Kegiatan mana yang pagunya berubah?
User: Sub Kegiatan 1 & 2
Agent: [PUT kerangka] Update pagu untuk SKT 1 & 2
Agent: Pagu parent otomatis diperbaharui ✓
```

### Pattern 3: Monitor Realisasi
```
Agent: Lihat progress realisasi untuk tahun ini?
User: Ya
Agent: [GET laporan] Data yang diinput:
  - Program 1: Target 100, Realisasi TW1 25, TW2 50
  - Persentase capaian sampai TW2: 75% ✓
```

---

## Notes
- All endpoints require `Authorization: Bearer {token}`
- Admin/Super Admin roles required untuk POST/PUT/DELETE
- Use DB::transaction untuk multi-step operations
- Implement retry logic untuk network failures
- Show loading states saat aggregation running
