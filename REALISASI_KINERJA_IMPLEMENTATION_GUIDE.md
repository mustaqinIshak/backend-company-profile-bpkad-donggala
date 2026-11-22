# 📈 DOKUMENTASI REALISASI KINERJA API

## Overview
Realisasi Kinerja adalah sistem tracking pencapaian target fisik dan anggaran per triwulan. Setiap Sub Kegiatan + Indikator dapat memiliki realisasi untuk TW 1, 2, 3, dan 4.

**Alur Utama:**
```
1. Kerangka Kinerja sudah setup dengan target & pagu
2. Per triwulan, input realisasi fisik (capaian) & anggaran
3. Sistem otomatis hitung persentase capaian & serapan
4. Generate laporan konsolidasi akhir tahun (TW 1-4 aggregated)
```

---

## 1. REALISASI KINERJA (Quarterly Achievement Input)

### Konsep
Realisasi Kinerja menyimpan data input realisasi fisik dan anggaran per triwulan untuk setiap Kerangka Kinerja.

**Sifat Indikator:**
- **Kumulatif:** Total realisasi = SUM(TW1 + TW2 + TW3 + TW4)
- **Non-Kumulatif:** Total realisasi = Ambil nilai TW terakhir yang ada data

**Triwulan:** 1 (Jan-Mar), 2 (Apr-Jun), 3 (Jul-Sep), 4 (Oct-Dec)

### Schema
```json
{
  "id": "integer (auto-increment)",
  "kerangka_kinerja_id": "integer (FK -> kerangka_kinerjas.id, required)",
  "triwulan": "tiny integer (1-4, required)",
  "realisasi_capaian": "decimal(15,2, default: 0)",
  "realisasi_anggaran": "decimal(18,2, default: 0)",
  "keterangan": "text (nullable)",
  "persentase_capaian": "decimal(5,2, calculated)",
  "deleted_at": "timestamp (soft delete)",
  "created_at": "timestamp",
  "updated_at": "timestamp"
}
```

**Unique Constraint:**
```sql
UNIQUE('kerangka_kinerja_id', 'triwulan')
```

**Calculated Fields:**
```
persentase_capaian = (realisasi_capaian / target_capaian) × 100
```

### API Endpoints

#### CREATE or UPDATE (Upsert)
```bash
POST /api/realisasi-kinerja
Content-Type: application/json
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin,input_realisasi

{
  "kerangka_kinerja_id": 10,
  "triwulan": 1,
  "realisasi_capaian": 25,
  "realisasi_anggaran": 12500000,
  "keterangan": "Realisasi TW1 berjalan lancar sesuai rencana"
}
```

**Response (201/200):**
```json
{
  "success": true,
  "message": "Realisasi Kinerja berhasil disimpan",
  "data": {
    "id": 1,
    "kerangka_kinerja_id": 10,
    "triwulan": 1,
    "realisasi_capaian": "25.00",
    "realisasi_anggaran": "12500000.00",
    "keterangan": "Realisasi TW1 berjalan lancar sesuai rencana",
    "persentase_capaian": "25.00",
    "kerangka_kinerja": {
      "id": 10,
      "target_capaian": "100.00",
      "pagu_indikatif": "50000000.00",
      "satuan": "orang",
      "sifat_indikator": "kumulatif",
      "sub_kegiatan_nama": "Sub Kegiatan Analisis"
    },
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

**Note:** Jika realisasi untuk triwulan tersebut sudah ada, akan di-update (tidak duplicate).

#### READ LIST (By Kerangka)
```bash
GET /api/realisasi-kinerja?kerangka_kinerja_id=10
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "kerangka_kinerja_id": 10,
      "triwulan": 1,
      "realisasi_capaian": "25.00",
      "realisasi_anggaran": "12500000.00",
      "keterangan": "Realisasi TW1 berjalan lancar",
      "persentase_capaian": "25.00",
      "created_at": "2026-11-21T17:40:38Z"
    },
    {
      "id": 2,
      "kerangka_kinerja_id": 10,
      "triwulan": 2,
      "realisasi_capaian": "50.00",
      "realisasi_anggaran": "25000000.00",
      "keterangan": "Realisasi TW2 sudah terserap 50%",
      "persentase_capaian": "50.00",
      "created_at": "2026-11-21T17:40:38Z"
    }
  ]
}
```

#### READ DETAIL
```bash
GET /api/realisasi-kinerja/{id}
Authorization: Bearer {token}
```

**Response (200):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "kerangka_kinerja_id": 10,
    "triwulan": 1,
    "realisasi_capaian": "25.00",
    "realisasi_anggaran": "12500000.00",
    "keterangan": "Realisasi TW1 berjalan lancar",
    "persentase_capaian": "25.00",
    "kerangka_kinerja": {
      "id": 10,
      "tahun_anggaran": 2026,
      "bidang_id": 1,
      "program_id": 1,
      "kegiatan_id": 1,
      "sub_kegiatan_id": 1,
      "jenis_level": "sub_kegiatan",
      "indikator_id": 5,
      "target_capaian": "100.00",
      "pagu_indikatif": "50000000.00",
      "satuan": "orang",
      "sifat_indikator": "kumulatif",
      "sub_kegiatan_nama": "Sub Kegiatan Analisis"
    },
    "created_at": "2026-11-21T17:40:38Z",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### UPDATE
```bash
PUT /api/realisasi-kinerja/{id}
Content-Type: application/json
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin,input_realisasi

{
  "kerangka_kinerja_id": 10,
  "triwulan": 1,
  "realisasi_capaian": 30,
  "realisasi_anggaran": 15000000,
  "keterangan": "Updated: Realisasi TW1 menjadi 30 orang"
}
```

**Response (200):**
```json
{
  "success": true,
  "message": "Realisasi Kinerja berhasil diperbarui",
  "data": {
    "id": 1,
    "realisasi_capaian": "30.00",
    "realisasi_anggaran": "15000000.00",
    "persentase_capaian": "30.00",
    "updated_at": "2026-11-21T17:40:38Z"
  }
}
```

#### DELETE
```bash
DELETE /api/realisasi-kinerja/{id}
Authorization: Bearer {token}
X-Requires-Role: admin,super_admin
```

---

## 2. LAPORAN REALISASI TAHUNAN (Annual Consolidation Report)

### Konsep
Laporan Realisasi Tahunan mengagregasi data realisasi dari TW 1-4 dengan logika bisnis:
- **Target Capaian:** Dari Kerangka Kinerja (tidak berubah)
- **Pagu Murni:** Dari Riwayat Pagu tahapan pertama (urutan=1)
- **Pagu Akhir:** Dari Riwayat Pagu tahapan aktif terakhir
- **Total Realisasi Capaian:**
  - Jika kumulatif: SUM(TW1 + TW2 + TW3 + TW4)
  - Jika non-kumulatif: Ambil TW terakhir yang ada data
- **Total Realisasi Anggaran:** Selalu SUM(TW1 + TW2 + TW3 + TW4)
- **Persentase Capaian Kinerja:** (Total Realisasi Capaian / Target) × 100
- **Persentase Serapan Anggaran:** (Total Realisasi Anggaran / Pagu Akhir) × 100

### API Endpoints

#### READ LAPORAN TAHUNAN
```bash
GET /api/laporan-realisasi-tahunan?tahun=2026&bidang_id=1
Authorization: Bearer {token}
```

**Query Parameters:**
- `tahun` (required, year): Tahun anggaran
- `bidang_id` (optional): Filter by bidang (jika kosong = semua bidang)
- `page` (optional): Pagination (default: 1)
- `per_page` (optional): Items per page (default: 50)

**Response (200):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "tahun_anggaran": 2026,
      "jenis_level": "program",
      "bidang_nama": "Bidang Perencanaan",
      "program_kode": "PRG-001",
      "program_nama": "Program Strategis",
      "kegiatan_kode": null,
      "kegiatan_nama": null,
      "sub_kegiatan_kode": null,
      "sub_kegiatan_nama": null,
      "indikator_nama": "Jumlah dokumen strategi",
      "satuan": "dokumen",
      "sifat_indikator": "kumulatif",
      "target_capaian": "100.00",
      "pagu_murni": "150000000.00",
      "pagu_akhir": "150000000.00",
      "realisasi_tw1_kinerja": "25.00",
      "realisasi_tw1_anggaran": "37500000.00",
      "realisasi_tw2_kinerja": "25.00",
      "realisasi_tw2_anggaran": "37500000.00",
      "realisasi_tw3_kinerja": "25.00",
      "realisasi_tw3_anggaran": "37500000.00",
      "realisasi_tw4_kinerja": "25.00",
      "realisasi_tw4_anggaran": "37500000.00",
      "total_realisasi_kinerja": "100.00",
      "total_realisasi_anggaran": "150000000.00",
      "persentase_capaian_kinerja": "100.00",
      "persentase_serapan_anggaran": "100.00"
    },
    {
      "id": 2,
      "tahun_anggaran": 2026,
      "jenis_level": "kegiatan",
      "bidang_nama": "Bidang Perencanaan",
      "program_kode": "PRG-001",
      "program_nama": "Program Strategis",
      "kegiatan_kode": "KGT-001",
      "kegiatan_nama": "Kegiatan Penyusunan",
      "sub_kegiatan_kode": null,
      "sub_kegiatan_nama": null,
      "indikator_nama": "Tingkat penyelesaian",
      "satuan": "%",
      "sifat_indikator": "non_kumulatif",
      "target_capaian": "80.00",
      "pagu_murni": "100000000.00",
      "pagu_akhir": "95000000.00",
      "realisasi_tw1_kinerja": "0.00",
      "realisasi_tw1_anggaran": "0.00",
      "realisasi_tw2_kinerja": "40.00",
      "realisasi_tw2_anggaran": "47500000.00",
      "realisasi_tw3_kinerja": "80.00",
      "realisasi_tw3_anggaran": "47500000.00",
      "realisasi_tw4_kinerja": "0.00",
      "realisasi_tw4_anggaran": "0.00",
      "total_realisasi_kinerja": "80.00",
      "total_realisasi_anggaran": "95000000.00",
      "persentase_capaian_kinerja": "100.00",
      "persentase_serapan_anggaran": "100.00"
    },
    {
      "id": 3,
      "tahun_anggaran": 2026,
      "jenis_level": "sub_kegiatan",
      "bidang_nama": "Bidang Perencanaan",
      "program_kode": "PRG-001",
      "program_nama": "Program Strategis",
      "kegiatan_kode": "KGT-001",
      "kegiatan_nama": "Kegiatan Penyusunan",
      "sub_kegiatan_kode": "SKT-001",
      "sub_kegiatan_nama": "Sub Kegiatan Analisis",
      "indikator_nama": "Jumlah laporan analisis",
      "satuan": "laporan",
      "sifat_indikator": "kumulatif",
      "target_capaian": "50.00",
      "pagu_murni": "50000000.00",
      "pagu_akhir": "45000000.00",
      "realisasi_tw1_kinerja": "12.00",
      "realisasi_tw1_anggaran": "11250000.00",
      "realisasi_tw2_kinerja": "13.00",
      "realisasi_tw2_anggaran": "11250000.00",
      "realisasi_tw3_kinerja": "13.00",
      "realisasi_tw3_anggaran": "11250000.00",
      "realisasi_tw4_kinerja": "12.00",
      "realisasi_tw4_anggaran": "11250000.00",
      "total_realisasi_kinerja": "50.00",
      "total_realisasi_anggaran": "45000000.00",
      "persentase_capaian_kinerja": "100.00",
      "persentase_serapan_anggaran": "100.00"
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 50,
    "total": 3,
    "last_page": 1
  },
  "summary": {
    "tahun_anggaran": 2026,
    "bidang_nama": "Bidang Perencanaan",
    "total_pagu_murni": "300000000.00",
    "total_pagu_akhir": "290000000.00",
    "total_realisasi_anggaran": "290000000.00",
    "persentase_serapan_total": "100.00",
    "data_completeness": {
      "total_kerangka": 3,
      "kerangka_dengan_realisasi": 3,
      "persentase_input": "100.00"
    }
  }
}
```

**Response Explanation:**

| Field | Description |
|-------|-------------|
| `jenis_level` | Program / Kegiatan / Sub Kegiatan |
| `target_capaian` | Target awal dari Kerangka Kinerja |
| `pagu_murni` | Anggaran awal (tahapan urutan 1) |
| `pagu_akhir` | Anggaran akhir (tahapan aktif) |
| `realisasi_tw{n}_kinerja` | Input realisasi fisik TW {n} |
| `realisasi_tw{n}_anggaran` | Input realisasi anggaran TW {n} |
| `total_realisasi_kinerja` | Dihitung berdasarkan `sifat_indikator` |
| `total_realisasi_anggaran` | SUM(TW1-4) anggaran |
| `persentase_capaian_kinerja` | (Total Realisasi Kinerja / Target) × 100 |
| `persentase_serapan_anggaran` | (Total Realisasi Anggaran / Pagu Akhir) × 100 |

#### DOWNLOAD LAPORAN AS EXCEL
```bash
GET /api/laporan-realisasi-tahunan/export-excel?tahun=2026&bidang_id=1
Authorization: Bearer {token}
```

**Response:**
- Content-Type: `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`
- Filename: `Laporan_Realisasi_Kinerja_{Bidang}_{Tahun}.xlsx`
- File ready to download

**Excel Sheet Structure:**
```
Baris 1-3: Judul Dokumen
  "LAPORAN EVALUASI HASIL REALISASI KINERJA DAN ANGGARAN (RKPD / RENJA)"
  "BIDANG: {NAMA BIDANG} — TAHUN ANGGARAN {TAHUN}"

Baris 5-6: Header Hierarki
  Kolom A-C: Kode, Nama, Indikator
  Kolom D-E: Target & Pagu Murni
  Kolom F-G: Target & Pagu Akhir
  Kolom H-I: Realisasi TW1 (Kinerja & Anggaran)
  Kolom J-K: Realisasi TW2 (Kinerja & Anggaran)
  Kolom L-M: Realisasi TW3 (Kinerja & Anggaran)
  Kolom N-O: Realisasi TW4 (Kinerja & Anggaran)
  Kolom P-Q: Total Realisasi (Kinerja & Anggaran)
  Kolom R-S: Persentase (Capaian & Serapan)

Styling:
  Program rows: Bold + Blue background (#D9E1F2)
  Kegiatan rows: Bold + Gray background (#F2F2F2)
  Sub Kegiatan rows: Normal + White background
  Number format: #,##0 untuk currency
```

---

## Implementation Guidelines for AI Agent (Frontend)

### 1. Data Input Flow Pattern
```javascript
// Urutan optimal untuk input realisasi:
1. Select Bidang & Tahun
2. GET /api/kerangka-kinerja?tahun={tahun}&bidang_id={bidang}
   // Show hierarki terstruktur (Program/Kegiatan/Sub Kegiatan)
   
3. For each Sub Kegiatan:
   GET /api/realisasi-kinerja?kerangka_kinerja_id={id}
   // Show current realisasi TW 1-4
   
4. Input/Edit realisasi untuk each TW:
   POST /api/realisasi-kinerja
   {
     "kerangka_kinerja_id": {id},
     "triwulan": {1|2|3|4},
     "realisasi_capaian": {value},
     "realisasi_anggaran": {value}
   }
```

### 2. Validation Rules
```javascript
Create/Update Realisasi Kinerja:
  - kerangka_kinerja_id (required, FK)
  - triwulan (required, enum: 1|2|3|4)
  - realisasi_capaian (required, decimal >= 0)
  - realisasi_anggaran (required, decimal >= 0)
  - keterangan (optional, max 1000 chars)

Validasi Bisnis:
  - realisasi_capaian <= target_capaian (warning: persentase > 100%)
  - realisasi_anggaran <= pagu_anggaran (warning: persentase serapan > 100%)
  - Tidak boleh input TW yang lebih besar dari bulan sekarang
```

### 3. UI Components Pattern

#### Input Realisasi Per Triwulan
```
┌─ Select Sub Kegiatan
├─ Show Target: {target} {satuan}
├─ Show Pagu: Rp {pagu:,}
├─ Tabbed interface (TW1 | TW2 | TW3 | TW4)
└─ For each TW:
   ├─ Input Realisasi Capaian: {value} {satuan}
   │  └─ Show persentase: {calculated}%
   ├─ Input Realisasi Anggaran: Rp {value:,}
   │  └─ Show persentase serapan: {calculated}%
   ├─ Textbox Keterangan (optional)
   └─ Buttons: Simpan | Batal
```

#### Dashboard Laporan Konsolidasi
```
┌─ Select Tahun & Bidang
├─ Show Summary:
│  ├─ Total Pagu Murni
│  ├─ Total Pagu Akhir
│  ├─ Total Realisasi Anggaran
│  ├─ Persentase Serapan Total
│  └─ Data Completeness (% input)
├─ Hierarki Table:
│  ├─ Kolom: Kode, Nama, Indikator, Target, Pagu (Murni/Akhir)
│  ├─ Kolom: TW1-4 (Kinerja & Anggaran)
│  ├─ Kolom: Total (Kinerja & Anggaran)
│  └─ Kolom: Persentase (Capaian & Serapan)
├─ Rows:
│  ├─ Program (Bold, Blue)
│  ├─ Kegiatan (Bold, Gray)
│  └─ Sub Kegiatan (Normal, White)
└─ Actions:
   ├─ Download Excel
   ├─ Print
   └─ Share Report
```

### 4. Calculation Logic untuk Frontend

#### Persentase Capaian per TW
```javascript
const persentaseCapaian = (realisasiCapaian / targetCapaian) × 100

// Contoh:
// targetCapaian = 100 orang
// realisasiCapaian TW1 = 25 orang
// persentaseCapaian = 25%
```

#### Total Realisasi Capaian (Akhir Tahun)
```javascript
// Jika sifat_indikator = 'kumulatif':
totalRealisasi = realisasi_TW1 + realisasi_TW2 + realisasi_TW3 + realisasi_TW4

// Jika sifat_indikator = 'non_kumulatif':
totalRealisasi = realisasi_TW_terakhir_dengan_data

// Contoh kumulatif:
// TW1: 25, TW2: 25, TW3: 25, TW4: 25
// Total: 100

// Contoh non-kumulatif (capacity/efisiensi):
// TW1: 0, TW2: 40%, TW3: 80%, TW4: 0
// Total: 80% (ambil TW3 terakhir yang ada data)
```

#### Persentase Serapan Anggaran
```javascript
const persentaseSerapan = (totalRealisasiAnggaran / paguAkhir) × 100

// Contoh:
// paguAkhir = Rp 100M
// totalRealisasiAnggaran = Rp 95M (dari TW1-4 aggregated)
// persentaseSerapan = 95%
```

### 5. Caching & State Management
```javascript
// Cache Hierarchy (Bidang/Program/Kegiatan/Sub Kegiatan):
- Duration: 15 minutes
- Invalidate on: bidang/tahun change

// Cache Realisasi:
- Duration: 5 minutes (frequently changes)
- Invalidate on: POST/PUT/DELETE

// Laporan Tahunan:
- Duration: 10 minutes
- Invalidate on: realisasi kinerja changes
```

### 6. Error Handling Khusus
```javascript
Scenario 1: Duplicate Realisasi untuk TW yang sama
{
  "success": false,
  "message": "Realisasi untuk triwulan ini sudah ada",
  "action": "Show: 'Update data yang sudah ada?' → Allow PUT instead"
}

Scenario 2: Realisasi Melebihi Target
{
  "success": true,
  "data": { ... },
  "warning": "Realisasi capaian (120) melebihi target (100). Persentase: 120%"
}

Scenario 3: Realisasi Melebihi Pagu
{
  "success": true,
  "data": { ... },
  "warning": "Realisasi anggaran (Rp 110M) melebihi pagu akhir (Rp 100M). Serapan: 110%"
}
```

### 7. Performance Optimization
- Lazy load realisasi kinerja (hanya saat detail view)
- Use React Query dengan pagination untuk laporan besar
- Implement infinite scroll pada laporan hierarki
- Cache HTTP responses dengan 5-10 min validity
- Debounce save operations (500ms)

---

## SelectSearchDropdown API untuk Input Form Realisasi Kinerja

### Overview
Ketika input realisasi kinerja, frontend membutuhkan dropdown untuk memilih:
- Kerangka Kinerja (dengan search by Sub Kegiatan name/code)
- Indikator (dengan search)

API SelectSearchDropdown memudahkan pencarian data master dengan format `{ value, label }`.

### Integration Pattern untuk Input Realisasi

```
1. User klik "Input Realisasi Triwulan"
2. Frontend call GET /api/select-search-dropdown/kegiatan?search=
3. User ketik cari "Analisis" 
4. Frontend call GET /api/select-search-dropdown/kegiatan?search=Analisis
5. Response: [{ value: 1, label: "SKT-001 - Analisis Situasi" }, ...]
6. User pilih Kegiatan
7. Frontend GET /api/kerangka-kinerja?subkegiatan_id=1 (untuk target & pagu)
8. Frontend call GET /api/select-search-dropdown/indikator untuk assign indikator (jika diperlukan)
```

### SelectSearchDropdown Endpoints untuk Realisasi

#### Cari Kegiatan (untuk Select Target)
```bash
GET /api/select-search-dropdown/kegiatan?search=analisis&program_id=1
```

Gunakan untuk user memilih Sub Kegiatan mana yang mau di-input realisasinya.

#### Cari Indikator (untuk Select Indikator)
```bash
GET /api/select-search-dropdown/indikator?search=jumlah
```

Gunakan jika system memungkinkan user memilih indikator spesifik untuk input.

---

## Common Patterns untuk AI Agent

### Pattern 1: Input Realisasi TW1
```
Agent: Masukkan realisasi fisik & anggaran untuk TW1
Agent: [GET /api/kerangka-kinerja] 
Agent: Ditemukan {N} Sub Kegiatan, mulai dari yang mana?
User: Sub Kegiatan Analisis
Agent: Target: 50 laporan, Pagu: Rp 50M
User: Realisasi: 12 laporan, Rp 11.25M
Agent: [POST /api/realisasi-kinerja] 
Agent: ✓ Tersimpan (Capaian 24%, Serapan 22.5%)
Agent: Sub Kegiatan berikutnya?
```

### Pattern 2: Monitor Progress Bulanan
```
Agent: Lihat progress realisasi sampai bulan ini?
Agent: [GET /api/laporan-realisasi-tahunan]
Agent: TW2 masih berjalan (Jun)
Agent: Progress sampai sekarang:
  - Program 1: Capaian 50%, Serapan 50%
  - Program 2: Capaian 25%, Serapan 48%
Agent: Sub Kegiatan mana yang tertinggal?
User: Kegiatan X terlihat lambat
Agent: [Filter realisasi untuk kegiatan X]
Agent: Proposalnya: input realisasi tambahan?
```

### Pattern 3: Generate Laporan & Export Excel
```
Agent: Buat laporan evaluasi untuk tahun ini?
User: Ya, untuk Bidang Perencanaan
Agent: [GET /api/laporan-realisasi-tahunan]
Agent: Total Serapan Anggaran: 95%, Capaian Kinerja: 92%
Agent: [GET /api/laporan-realisasi-tahunan/export-excel]
Agent: ✓ File ready: Laporan_Realisasi_2026_Perencanaan.xlsx
Agent: Sudah download? Atau butuh cetak?
```

### Pattern 4: Revisi Realisasi
```
Agent: Butuh revisi realisasi yang sudah input?
User: Realisasi TW1 mau diganti
Agent: [GET /api/realisasi-kinerja] 
Agent: Nilai lama: 12, Rp 11.25M
User: Ubah ke: 15, Rp 12M
Agent: [PUT /api/realisasi-kinerja/{id}]
Agent: ✓ Updated (Capaian berubah 24% → 30%, Serapan 22.5% → 24%)
Agent: Perlu update yang lain?
```

---

## Notes
- All endpoints require `Authorization: Bearer {token}`
- Input roles: admin, super_admin, input_realisasi (untuk POST/PUT)
- Read roles: semua authenticated users
- Use DB::transaction untuk multi-step operations
- Implement auto-save dengan debounce (500ms)
- Show loading state saat calculation running
- Implement offline caching untuk read-only data
- Validate TW input berdasarkan current date
