# DOKUMENTASI API: KERANGKA KINERJA & REALISASI TRIWULAN

## Overview
Sistem Kerangka Kinerja mengelola struktur hierarki kinerja (Bidang → Program → Kegiatan → Sub Kegiatan) dengan dukungan untuk versioning pagu (Murni, Pergeseran, Perubahan) dan input realisasi per triwulan.

---

## 1. Tahapan Anggaran (Budget Stages)

### GET /api/tahapan-anggaran
Daftar semua tahapan anggaran dalam tahun tertentu
```bash
curl -X GET "http://localhost/api/tahapan-anggaran?tahun=2026" \
  -H "Authorization: Bearer {token}"
```
**Response:**
```json
{
  "message": "Tahapan anggaran retrieved successfully",
  "data": [
    {
      "id": 1,
      "tahun_anggaran": 2026,
      "nama_tahapan": "Rancangan Awal / Murni",
      "urutan": 1,
      "berlaku_mulai_triwulan": 1,
      "is_active": true,
      "created_at": "2026-11-21T...",
      "updated_at": "2026-11-21T..."
    },
    {
      "id": 2,
      "tahun_anggaran": 2026,
      "nama_tahapan": "Pergeseran",
      "urutan": 2,
      "berlaku_mulai_triwulan": 2,
      "is_active": false,
      "created_at": "2026-11-21T...",
      "updated_at": "2026-11-21T..."
    }
  ]
}
```

### POST /api/tahapan-anggaran
Buat tahapan anggaran baru
```bash
curl -X POST "http://localhost/api/tahapan-anggaran" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "tahun_anggaran": 2026,
    "nama_tahapan": "Rancangan Awal / Murni",
    "urutan": 1,
    "berlaku_mulai_triwulan": 1
  }'
```

### PUT /api/tahapan-anggaran/{id}
Update tahapan anggaran (termasuk aktivasi)
```bash
curl -X PUT "http://localhost/api/tahapan-anggaran/1" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "is_active": true
  }'
```
**Catatan:** Mengaktifkan satu tahapan akan otomatis menonaktifkan tahapan lain di tahun yang sama.

### POST /api/tahapan-anggaran/{targetTahapanId}/clone-from/{sourceTahapanId}
Clone semua pagu dari tahapan sumber ke tahapan target
```bash
curl -X POST "http://localhost/api/tahapan-anggaran/2/clone-from/1" \
  -H "Authorization: Bearer {token}"
```
**Response:**
```json
{
  "message": "Tahapan anggaran cloned successfully"
}
```
**Use Case:** Ketika membuat tahapan "Pergeseran" atau "Perubahan APBD", copy semua data dari tahapan sebelumnya, lalu edit hanya yang berubah.

---

## 2. Kerangka Kinerja (Performance Framework)

### GET /api/kerangka-kinerja
Daftar kerangka kinerja per tahun dan bidang
```bash
curl -X GET "http://localhost/api/kerangka-kinerja?tahun=2026&bidang_id=1" \
  -H "Authorization: Bearer {token}"
```

**Parameter Query:**
- `tahun` (required): Tahun anggaran
- `bidang_id` (optional): Filter per bidang

**Response:**
```json
{
  "message": "Kerangka kinerja retrieved successfully",
  "data": [
    {
      "id": 1,
      "tahun_anggaran": 2026,
      "jenis_level": "program",
      "bidang": {
        "id": 1,
        "nama": "Sekretariat"
      },
      "program": {
        "id": 1,
        "nama": "Program A"
      },
      "kegiatan": null,
      "sub_kegiatan": null,
      "indikator": null,
      "sifat_indikator": "kumulatif",
      "target_capaian": 0,
      "satuan": null,
      "pagu_indikatif": 150000000,
      "riwayat_pagu_kinerjas": [
        {
          "id": 1,
          "tahapan_anggaran_id": 1,
          "target_capaian": 100,
          "pagu_anggaran": 150000000,
          "dasar_perubahan": null
        }
      ],
      "realisasi_kinerjas": []
    }
  ],
  "pagination": {
    "total": 100,
    "per_page": 50,
    "current_page": 1,
    "last_page": 2
  }
}
```

### POST /api/kerangka-kinerja
Simpan atau update kerangka kinerja
```bash
curl -X POST "http://localhost/api/kerangka-kinerja" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "tahun_anggaran": 2026,
    "bidang_id": 1,
    "program_id": 1,
    "kegiatan_id": 1,
    "sub_kegiatan_id": 1,
    "jenis_level": "sub_kegiatan",
    "indikator_id": 1,
    "sifat_indikator": "kumulatif",
    "target_capaian": 100,
    "satuan": "orang",
    "pagu_anggaran": 50000000,
    "dasar_perubahan": "Peningkatan dari tahapan murni"
  }'
```

**Catatan Penting:**
- **Alur Input:** Sub Kegiatan → Kegiatan → Program (auto-aggregate via service)
- Ketika menyimpan di level `sub_kegiatan` dengan `pagu_anggaran`, sistem otomatis:
  1. Menyimpan ke tabel `riwayat_pagu_kinerjas` untuk tahapan aktif
  2. Mengagregasi ulang pagu parent (Kegiatan dan Program)
  3. Update kolom `pagu_indikatif` di `kerangka_kinerjas`

---

## 3. Realisasi Kinerja (Quarterly Achievement Input)

### POST /api/realisasi-kinerja
Simpan atau update realisasi untuk 1 triwulan
```bash
curl -X POST "http://localhost/api/realisasi-kinerja" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "kerangka_kinerja_id": 10,
    "triwulan": 1,
    "realisasi_capaian": 25,
    "realisasi_anggaran": 12500000,
    "keterangan": "Realisasi triwulan I berjalan lancar"
  }'
```

**Parameter:**
- `kerangka_kinerja_id`: ID kerangka kinerja (tingkat sub kegiatan)
- `triwulan`: 1, 2, 3, atau 4
- `realisasi_capaian`: Nilai capaian fisik/kinerja
- `realisasi_anggaran`: Realisasi pengeluaran anggaran (Rp)
- `keterangan`: Deskripsi atau catatan

**Response:**
```json
{
  "message": "Realisasi kinerja saved successfully",
  "data": {
    "id": 1,
    "kerangka_kinerja_id": 10,
    "triwulan": 1,
    "realisasi_capaian": 25,
    "realisasi_anggaran": 12500000,
    "keterangan": "Realisasi triwulan I berjalan lancar",
    "created_at": "2026-11-21T...",
    "updated_at": "2026-11-21T..."
  }
}
```

### GET /api/realisasi-kinerja/kerangka/{kerangkaKinerjaId}
Ambil semua realisasi (TW 1-4) untuk 1 kerangka kinerja
```bash
curl -X GET "http://localhost/api/realisasi-kinerja/kerangka/10" \
  -H "Authorization: Bearer {token}"
```

**Response:**
```json
{
  "message": "Realisasi kinerja retrieved successfully",
  "data": [
    {
      "id": 1,
      "kerangka_kinerja_id": 10,
      "triwulan": 1,
      "realisasi_capaian": 25,
      "realisasi_anggaran": 12500000,
      "keterangan": "..."
    },
    {
      "id": 2,
      "kerangka_kinerja_id": 10,
      "triwulan": 2,
      "realisasi_capaian": 50,
      "realisasi_anggaran": 25000000,
      "keterangan": "..."
    }
  ]
}
```

---

## 4. Laporan Realisasi Tahunan (Annual Report Consolidation)

### GET /api/laporan-realisasi-tahunan
Ambil laporan evaluasi hasil realisasi kinerja & anggaran akhir tahun
```bash
curl -X GET "http://localhost/api/laporan-realisasi-tahunan?tahun=2026&bidang_id=1" \
  -H "Authorization: Bearer {token}"
```

**Parameter Query:**
- `tahun` (required): Tahun anggaran
- `bidang_id` (optional): Filter per bidang; jika kosong, semua bidang

**Response:**
```json
{
  "message": "Laporan tahunan retrieved successfully",
  "data": [
    {
      "kerangka_id": 10,
      "tahun_anggaran": 2026,
      "bidang": "Sekretariat",
      "program": "Program A",
      "kegiatan": "Kegiatan A.1",
      "sub_kegiatan": "Sub Kegiatan A.1.a",
      "indikator": "Jumlah Peserta",
      "sifat_indikator": "kumulatif",
      "jenis_level": "sub_kegiatan",
      "pagu_murni": 50000000,
      "target_murni": 100,
      "pagu_akhir": 50000000,
      "target_akhir": 100,
      "realisasi_tw1": 25,
      "realisasi_tw2": 25,
      "realisasi_tw3": 25,
      "realisasi_tw4": 25,
      "total_realisasi_capaian": 100,
      "anggaran_tw1": 12500000,
      "anggaran_tw2": 12500000,
      "anggaran_tw3": 12500000,
      "anggaran_tw4": 12500000,
      "total_realisasi_anggaran": 50000000,
      "persentase_capaian": 100.0,
      "persentase_serapan_anggaran": 100.0
    }
  ]
}
```

### Aturan Konsolidasi Laporan:
1. **Pagu Murni:** Ambil dari `riwayat_pagu_kinerjas` dengan `tahapan_anggaran.urutan = 1`
2. **Pagu Akhir:** Ambil dari `riwayat_pagu_kinerjas` tahapan aktif terakhir
3. **Total Realisasi Kinerja:**
   - Jika `sifat_indikator = 'kumulatif'`: `SUM(realisasi_capaian)` TW 1–4
   - Jika `sifat_indikator = 'non_kumulatif'`: Ambil `realisasi_capaian` TW terakhir yang ada
4. **Total Realisasi Anggaran:** Selalu `SUM(realisasi_anggaran)` TW 1–4
5. **Persentase Serapan Anggaran:** `(Total Realisasi Anggaran / Pagu Akhir) × 100`

---

## 5. Contoh Workflow Lengkap

### Tahap 1: Buat Tahapan Anggaran (Murni)
```bash
# Buat tahapan "Murni" untuk tahun 2026
POST /api/tahapan-anggaran
{
  "tahun_anggaran": 2026,
  "nama_tahapan": "Rancangan Awal / Murni",
  "urutan": 1,
  "berlaku_mulai_triwulan": 1,
  "is_active": true
}
```

### Tahap 2: Input Kerangka Kinerja (Hierarki)
```bash
# 1. Program
POST /api/kerangka-kinerja
{
  "tahun_anggaran": 2026,
  "bidang_id": 1,
  "program_id": 1,
  "jenis_level": "program"
}

# 2. Kegiatan
POST /api/kerangka-kinerja
{
  "tahun_anggaran": 2026,
  "bidang_id": 1,
  "program_id": 1,
  "kegiatan_id": 1,
  "jenis_level": "kegiatan"
}

# 3. Sub Kegiatan + Target & Pagu
POST /api/kerangka-kinerja
{
  "tahun_anggaran": 2026,
  "bidang_id": 1,
  "program_id": 1,
  "kegiatan_id": 1,
  "sub_kegiatan_id": 1,
  "indikator_id": 1,
  "jenis_level": "sub_kegiatan",
  "sifat_indikator": "kumulatif",
  "target_capaian": 100,
  "satuan": "orang",
  "pagu_anggaran": 50000000
}
```
**Hasil:** Pagu otomatis agregasi ke Kegiatan dan Program.

### Tahap 3: Input Realisasi per Triwulan
```bash
# Realisasi TW 1
POST /api/realisasi-kinerja
{
  "kerangka_kinerja_id": 10,
  "triwulan": 1,
  "realisasi_capaian": 25,
  "realisasi_anggaran": 12500000
}

# Realisasi TW 2
POST /api/realisasi-kinerja
{
  "kerangka_kinerja_id": 10,
  "triwulan": 2,
  "realisasi_capaian": 25,
  "realisasi_anggaran": 12500000
}
# ... lanjut TW 3 dan 4
```

### Tahap 4: Lihat Laporan Akhir Tahun
```bash
GET /api/laporan-realisasi-tahunan?tahun=2026&bidang_id=1
```
Hasil menampilkan: Pagu Murni, Pagu Akhir, Realisasi TW 1-4, Total Capaian, Persentase Serapan Anggaran.

### Tahap 5 (Opsional): Buat Tahapan Pergeseran & Clone
```bash
# 1. Buat tahapan "Pergeseran"
POST /api/tahapan-anggaran
{
  "tahun_anggaran": 2026,
  "nama_tahapan": "Pergeseran",
  "urutan": 2,
  "berlaku_mulai_triwulan": 2
}

# 2. Clone dari tahapan Murni
POST /api/tahapan-anggaran/2/clone-from/1

# 3. Edit pagu yang berubah (Kegiatan A dari 50jt → 60jt)
PUT /api/kerangka-kinerja/10
{
  "pagu_anggaran": 60000000,
  "dasar_perubahan": "Peningkatan alokasi Pergeseran"
}

# 4. Aktifkan tahapan Pergeseran
PUT /api/tahapan-anggaran/2
{
  "is_active": true
}
```

---

## 6. Error Handling

| Status Code | Message | Penyebab |
|----------|---------|---------|
| 400 | Validasi gagal | Parameter tidak sesuai format/required |
| 404 | Not found | Resource tidak ditemukan |
| 500 | Save/Clone failed | Kesalahan database atau transaction |

---

## 7. Fitur Keamanan & Autorisasi

- **Semua endpoint** memerlukan `Authorization: Bearer {token}` (Sanctum)
- **Role:** `admin` atau `super_admin` untuk CRUD kerangka kinerja & realisasi
- **SoftDeletes:** Semua record menggunakan soft delete, tidak benar-benar dihapus

---

## Catatan Teknis

- **Database Transactions:** Semua operasi save/update/clone menggunakan `DB::transaction` untuk menjaga konsistensi data
- **Eager Loading:** Response menggunakan eager loading untuk menghindari N+1 query
- **Decimal Precision:** Pagu & realisasi anggaran: `decimal(18,2)`, Target capaian: `decimal(15,2)`
