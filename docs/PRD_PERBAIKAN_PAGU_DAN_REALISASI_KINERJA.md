# PRD — Perbaikan Konsistensi Pagu Akhir, Target Akhir, dan `created_by_id` Realisasi Kinerja

## 1. Informasi Dokumen

| Item | Nilai |
|---|---|
| Tanggal | 23 Desember 2026 |
| Repositori | `backend-company-profile-bpkad-donggala` |
| Commit acuan | `71042d5` (`fix: enforce unique triwulan per tahun_anggaran in TahapanAnggaranController`) |
| Status | Siap dieksekusi |
| Target eksekutor | Junior programmer / AI coding agent |
| Estimasi | 1–2 jam |
| Cakupan | Backend Laravel (PHP 8.2+, Laravel 11) |
| Perubahan frontend | Tidak ada |

Dokumen ini adalah sumber kebenaran untuk implementasi. Eksekutor **tidak boleh** menambah atau mengubah perilaku di luar yang tertulis di sini tanpa persetujuan reviewer.

---

## 2. Latar Belakang & Alur Bisnis yang Benar

Arsitektur bisnis yang sudah benar dan **tidak boleh diubah**:

1. **`TahapanAnggaran`** mencatat siklus perubahan pagu/target per tahun anggaran.
   - `urutan = 1` berarti tahapan **Murni**.
   - `urutan` lebih besar (mis. 2, 3) berarti **Pergeseran / Perubahan**.
   - Kolom `urutan` adalah satu-satunya penentu urutan tahapan.
2. **`RiwayatPaguKinerja`** mencatat snapshot `target_capaian` dan `pagu_anggaran` untuk setiap `KerangkaKinerja` pada setiap `TahapanAnggaran`.
   - Unique constraint: satu baris per kombinasi `(kerangka_kinerja_id, tahapan_anggaran_id)`.
3. **`RealisasiKinerja`** mencatat capaian fisik (`realisasi_capaian`) dan serapan anggaran (`realisasi_anggaran`) per triwulan (TW 1–4) pada `KerangkaKinerja`.
4. **Laporan tahunan** mempertemukan keduanya:
   - **Pagu Murni** = `pagu_anggaran` dari riwayat yang tahapannya ber-`urutan = 1`.
   - **Pagu Akhir** = `pagu_anggaran` dari riwayat yang tahapannya memiliki **`urutan` tertinggi**.
   - **Target Akhir** = `target_capaian` dari riwayat yang sama dengan Pagu Akhir.
   - Realisasi TW 1–4 diambil dari `RealisasiKinerja`.
   - Total capaian: `kumulatif` = jumlah semua TW; `non_kumulatif` = nilai TW tertinggi.
   - Total realisasi anggaran = jumlah semua TW.
5. **`created_by_id`** pada `RealisasiKinerja` mencatat admin yang pertama kali membuat data realisasi tersebut.

### Aturan kunci yang harus dijaga

> **Urutan baris di database (ID/insert order) TIDAK boleh dipakai untuk menentukan Pagu Akhir.**
> Selalu pilih riwayat dengan `tahapanAnggaran.urutan` tertinggi.

---

## 3. Daftar Defect yang Harus Diperbaiki

| ID | Severity | Lokasi | Masalah | Requirement |
|---|---|---|---|---|
| D1 | P0 | `app/Services/KerangkaKinerjaService.php` — `getLaporanTahunan()` | Menghitung persentase memakai `$kerangka->target_akhir`, padahal properti tersebut tidak ada di model `KerangkaKinerja`. Nilainya selalu `null`, sehingga `persentase_capaian` selalu `0`. | R1 |
| D2 | P0 | `KerangkaKinerjaService::getLaporanTahunan()`, `RealisasiKinerjaService::formatDetailResponse()`, `RealisasiKinerjaService::getValidationWarnings()` | Pagu akhir diambil dengan `$riwayatPagu->last()` / `$kerangka->riwayatPaguKinerjas?->last()` tanpa pengurutan berdasarkan `tahapanAnggaran.urutan`. Jika urutan baris di DB tidak sama dengan urutan tahapan (akibat restore/input tidak berurutan), pagu akhir yang dipakai bisa salah. | R2 |
| D3 | P1 | `app/Http/Controllers/Api/RealisasiKinerjaController.php` — `store()`, `app/Models/RealisasiKinerja.php` (`$fillable`), migration `realisasi_kinerjas` | Kolom `created_by_id` belum ada di tabel, tidak ada di `$fillable`, dan tidak diisi saat `store()`. Akibatnya relasi `creator()` selalu `null` dan `created_by` di response detail selalu `null`. | R3 |

---

## 4. Ruang Lingkup

### In scope

- R1: Perbaikan perhitungan `target_akhir` / `persentase_capaian` di `KerangkaKinerjaService::getLaporanTahunan()`.
- R2: Satu mekanisme konsisten untuk mengambil riwayat pagu terakhir berdasarkan `tahapanAnggaran.urutan` di seluruh service/model yang relevan, plus eager loading relasi agar tidak N+1.
- R3: Menambah kolom `created_by_id` (migration baru), mendaftarkannya di `$fillable`, mengisinya saat `store()`, dan memastikan update/upsert tidak menimpa pembuat pertama.
- Verifikasi statis dan fungsional sesuai Bagian 8.

### Out of scope (JANGAN dikerjakan)

- Tidak mengubah rumus laporan lain yang sudah ada, termasuk `LaporanRealisasiService` yang masih memakai `$kerangka->target_capaian` untuk `persentase_capaian_kinerja`. Itu keputusan bisnis terpisah.
- Tidak menambah kolom/aksesor `target_akhir` ke model `KerangkaKinerja` atau `$appends`.
- Tidak melakukan backfill `created_by_id` untuk data lama. Data lama boleh tetap `null`.
- Tidak mengubah route, middleware, permission, nama key response, atau kontrak API lainnya.
- Tidak memperbaiki bug soft-delete + unique constraint pada `realisasi_kinerjas` (di luar cakupan).
- Tidak menambah guard division-by-zero untuk kasus `target_capaian = 0` / `paguAkhir = 0` di `getValidationWarnings()` (di luar cakupan; catat sebagai temuan terpisah bila ditemukan).
- Tidak mengubah atau menghapus migration yang sudah ada.

---

## 5. Requirement Teknis

### R1 — Perbaiki `target_akhir` di `KerangkaKinerjaService::getLaporanTahunan()`

**File:** `app/Services/KerangkaKinerjaService.php`  
**Method:** `getLaporanTahunan(int $tahunAnggaran, ?int $bidangId = null)`  
**Baris acuan (commit `71042d5`):** 170–226, khususnya 209 dan 220–222.

**Kode saat ini (bermasalah):**

```php
$paguMurni = $riwayatPagu->first(fn($r) => $r->tahapanAnggaran->urutan === 1);
$paguAkhir = $riwayatPagu->last();
...
'target_akhir' => $paguAkhir?->target_capaian ?? 0,
...
'persentase_capaian' => $kerangka->target_akhir > 0
    ? ($totalRealisasiCapaian / $kerangka->target_akhir) * 100
    : 0,
```

**Perubahan wajib:**

1. Ambil `$paguAkhir` dengan helper terurut dari R2 (`$kerangka->latestRiwayatPagu()`).
2. Buat variabel lokal `$targetAkhir = $paguAkhir?->target_capaian ?? 0;`.
3. Gunakan `$targetAkhir` untuk key `'target_akhir'` **dan** untuk pembagi di `'persentase_capaian'`.
4. Jangan pernah mengakses `$kerangka->target_akhir`.
5. Gunakan null-safe operator pada pencarian pagu murni: `$r->tahapanAnggaran?->urutan === 1` agar tidak error bila tahapan sudah di-soft-delete.

**Contoh hasil akhir yang diharapkan:**

```php
$paguMurni = $riwayatPagu->first(fn ($r) => $r->tahapanAnggaran?->urutan === 1);
$paguAkhir = $kerangka->latestRiwayatPagu();
$targetAkhir = $paguAkhir?->target_capaian ?? 0;

$totalRealisasiCapaian = $kerangka->sifat_indikator === 'kumulatif'
    ? $realisasi->sum('realisasi_capaian')
    : $realisasi->sortByDesc('triwulan')->first()?->realisasi_capaian ?? 0;

$totalRealisasiAnggaran = $realisasi->sum('realisasi_anggaran');
$paguAkhirAmount = $paguAkhir?->pagu_anggaran ?? 0;
$persentaseSerapan = $paguAkhirAmount > 0 ? ($totalRealisasiAnggaran / $paguAkhirAmount) * 100 : 0;

return [
    // ... field lain tetap sama ...
    'target_akhir' => $targetAkhir,
    // ... field lain tetap sama ...
    'persentase_capaian' => $targetAkhir > 0
        ? ($totalRealisasiCapaian / $targetAkhir) * 100
        : 0,
];
```

**Catatan:**
- Jangan mengubah tipe/format output key lain.
- Jangan membungkus `persentase_capaian` dengan `number_format()`; pertahankan bentuk numerik seperti kode saat ini.
- Method ini saat ini belum dipanggil langsung oleh route (route laporan memakai `LaporanRealisasiService`), tetapi tetap merupakan kontrak publik service dan **wajib diperbaiki**, bukan dihapus.

**Acceptance criteria R1:**
- [ ] Tidak ada lagi referensi `$kerangka->target_akhir` di seluruh kode.
- [ ] `target_akhir` yang dikembalikan sama dengan `target_capaian` riwayat pada tahapan ber-`urutan` tertinggi.
- [ ] `persentase_capaian` dihitung dari `total_realisasi_capaian / target_akhir * 100` dan bernilai `0` bila `target_akhir <= 0`.
- [ ] Bila `tahapanAnggaran` dari salah satu riwayat `null`/soft-deleted, tidak terjadi error.

---

### R2 — Selalu pilih riwayat pagu terakhir berdasarkan `tahapanAnggaran.urutan`

#### R2.1 Tambahkan helper di model `KerangkaKinerja`

**File:** `app/Models/KerangkaKinerja.php`

Tambahkan method publik berikut (nama wajib `latestRiwayatPagu` agar konsisten di semua pemanggil):

```php
/**
 * Riwayat pagu dari tahapan anggaran dengan urutan tertinggi.
 * Tidak bergantung pada urutan insert/ID baris di database.
 */
public function latestRiwayatPagu(): ?RiwayatPaguKinerja
{
    return $this->riwayatPaguKinerjas
        ->sortBy(fn ($r) => $r->tahapanAnggaran?->urutan ?? 0)
        ->last();
}
```

Lalu ubah accessor `getPaguAkhirAttribute()` agar memakai helper tersebut:

```php
public function getPaguAkhirAttribute()
{
    return $this->latestRiwayatPagu()?->pagu_anggaran ?? $this->pagu_indikatif;
}
```

**Catatan:**
- Riwayat dengan `tahapanAnggaran` null (mis. tahapannya sudah soft-delete) dianggap ber-`urutan` 0 sehingga tidak akan mengalahkan tahapan valid.
- Jangan menambah relasi/kolom baru; cukup gunakan relasi `riwayatPaguKinerjas` dan `tahapanAnggaran` yang sudah ada.

#### R2.2 Ganti semua pengambilan pagu akhir ke helper

| No | File | Method | Perubahan wajib |
|---|---|---|---|
| 1 | `app/Services/KerangkaKinerjaService.php` | `getLaporanTahunan()` | `$paguAkhir = $kerangka->latestRiwayatPagu();` menggantikan `$riwayatPagu->last()` (sekaligus bagian dari R1) |
| 2 | `app/Services/RealisasiKinerjaService.php` | `formatDetailResponse()` | `$paguAkhir = $kerangka->latestRiwayatPagu()?->pagu_anggaran ?? $kerangka->pagu_indikatif;` menggantikan `$kerangka->riwayatPaguKinerjas?->last()?->pagu_anggaran ?? $kerangka->pagu_indikatif;` |
| 3 | `app/Services/RealisasiKinerjaService.php` | `getValidationWarnings()` | Sama seperti no. 2 |
| 4 | `app/Services/LaporanRealisasiService.php` | `formatLaporanItem()` | `$paguAkhir = $kerangka->latestRiwayatPagu();` menggantikan `$riwayatPagu->sortBy(fn($r) => $r->tahapanAnggaran?->urutan)->last();` |
| 5 | `app/Services/LaporanRealisasiService.php` | `generateSummary()` | Sama seperti no. 4 |
| 6 | `app/Models/KerangkaKinerja.php` | `getPaguAkhirAttribute()` | Lihat R2.1 |

**Penting:** Pertahankan perilaku fallback yang sudah ada di masing-masing method. PRD ini hanya mengubah **cara memilih riwayat terakhir** (berdasarkan `urutan`), bukan nilai fallback ketika riwayat kosong.

- `RealisasiKinerjaService` tetap fallback ke `$kerangka->pagu_indikatif` bila tidak ada riwayat.
- `KerangkaKinerjaService` dan `LaporanRealisasiService` tetap memakai `0` bila tidak ada riwayat.
- `LaporanRealisasiService` tidak boleh berubah hasilnya untuk data yang sudah benar; refactor ke helper hanya menyamakan sumber logika.

#### R2.3 Eager loading relasi agar tidak N+1

Semua query yang hasilnya memakai `latestRiwayatPagu()` / accessor `pagu_akhir` harus memuat relasi bertingkat `riwayatPaguKinerjas.tahapanAnggaran`.

Ganti setiap kemunculan `'riwayatPaguKinerjas'` di daftar `with()` / `load()` berikut menjadi `'riwayatPaguKinerjas.tahapanAnggaran'`:

| File | Method / lokasi |
|---|---|
| `app/Services/KerangkaKinerjaService.php` | `getLaporanTahunan()` — query `KerangkaKinerja::...->with([...])` |
| `app/Services/LaporanRealisasiService.php` | `generateLaporanTahunan()` — query `KerangkaKinerja::...->with([...])` |
| `app/Http/Controllers/Api/KerangkaKinerjaController.php` | `index()`, `store()` (`$kerangka->load([...])`), `show()`, `update()` (`$kerangka->load([...])`) |
| `app/Http/Controllers/Api/RealisasiKinerjaController.php` | `show()` — ubah `with(['kerangkaKinerja', 'creator'])` menjadi `with(['kerangkaKinerja.riwayatPaguKinerjas.tahapanAnggaran', 'creator'])` |
| `app/Services/RealisasiKinerjaService.php` | `updateRealisasi()` — ubah `return $realisasi->fresh()->load('kerangkaKinerja');` menjadi `return $realisasi->fresh()->load('kerangkaKinerja.riwayatPaguKinerjas.tahapanAnggaran');` agar response `formatDetailResponse()` tidak lazy-load berulang |

Contoh bentuk yang benar:

```php
->with([
    'bidang',
    'program',
    'kegiatan',
    'subKegiatan',
    'indikator',
    'riwayatPaguKinerjas.tahapanAnggaran',
    'realisasiKinerjas',
])
```

**Acceptance criteria R2:**
- [ ] Method `latestRiwayatPagu()` ada di `KerangkaKinerja` dan mengurutkan berdasarkan `tahapanAnggaran.urutan`.
- [ ] Tidak ada lagi pengambilan `->last()` langsung dari `$riwayatPagu` / `riwayatPaguKinerjas` yang belum diurutkan di mana pun; hasil `grep -rn "riwayatPagu.*last()" app` kosong.
- [ ] Semua lokasi pada tabel R2.2 memakai `latestRiwayatPagu()`.
- [ ] Semua query pada tabel R2.3 memuat `riwayatPaguKinerjas.tahapanAnggaran`.
- [ ] Bila riwayat disimpan dengan urutan insert terbalik (tahapan urutan 3 disimpan lebih dulu daripada urutan 1), Pagu Akhir tetap diambil dari tahapan urutan 3 di seluruh method terkait.

---

### R3 — Simpan `created_by_id` saat `store()` realisasi kinerja

#### R3.1 Tambahkan migration baru

**File baru:** `database/migrations/2026_12_23_000000_add_created_by_id_to_realisasi_kinerjas_table.php`

**Jangan mengedit migration lama** `2026_11_21_140003_create_realisasi_kinerjas_table.php`. Buat migration baru:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('realisasi_kinerjas', function (Blueprint $table) {
            $table->foreignId('created_by_id')
                ->nullable()
                ->after('keterangan')
                ->constrained('admins')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('realisasi_kinerjas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_id');
        });
    }
};
```

**Ketentuan:**
- Kolom harus **nullable** karena data lama tidak punya pembuat dan tidak di-backfill.
- Foreign key mengarah ke tabel `admins`, `nullOnDelete()` agar penghapusan admin tidak merusak data realisasi.
- Jalankan `php artisan migrate` setelah migration dibuat.

#### R3.2 Daftarkan di `$fillable` model

**File:** `app/Models/RealisasiKinerja.php`

```php
protected $fillable = [
    'kerangka_kinerja_id',
    'triwulan',
    'realisasi_capaian',
    'realisasi_anggaran',
    'keterangan',
    'created_by_id',
];
```

Relasi `creator()` yang sudah ada (`belongsTo(Admin::class, 'created_by_id')`) **tidak perlu diubah**.

#### R3.3 Isi `created_by_id` di controller saat store

**File:** `app/Http/Controllers/Api/RealisasiKinerjaController.php`  
**Method:** `store()`

Setelah validasi dan pengecekan authorization selesai, sebelum memanggil service:

```php
$validated['created_by_id'] = $user->id;

$realisasi = $this->realisasiService->saveRealisasi($validated);
```

Di method ini `$user = auth()->user();` sudah tersedia di awal method.

#### R3.4 Proteksi di service: pembuat pertama tidak boleh tertimpa

**File:** `app/Services/RealisasiKinerjaService.php`  
**Method:** `saveRealisasi(array $data)`

Endpoint `store()` memakai `updateOrCreate` berbasis `(kerangka_kinerja_id, triwulan)`. Jika user menyimpan ulang kombinasi kerangka + triwulan yang sudah ada, nilai realisasi boleh diperbarui, tetapi **`created_by_id` yang sudah terisi tidak boleh diganti**. Ganti `updateOrCreate` dengan pola berikut:

```php
$realisasi = RealisasiKinerja::firstOrNew([
    'kerangka_kinerja_id' => $data['kerangka_kinerja_id'],
    'triwulan' => $data['triwulan'],
]);

$createdBy = $data['created_by_id'] ?? auth()->id();
unset($data['created_by_id']);

$realisasi->fill($data);

if (! $realisasi->exists || $realisasi->created_by_id === null) {
    $realisasi->created_by_id = $createdBy;
}

$realisasi->save();

return $realisasi->fresh()->load('kerangkaKinerja.riwayatPaguKinerjas.tahapanAnggaran');
```

**Method** `updateRealisasi(RealisasiKinerja $realisasi, array $data)`:

- Pastikan `created_by_id` tidak bisa diubah lewat update. Tambahkan `unset($data['created_by_id']);` sebelum `$realisasi->update($data);` sebagai pertahanan berlapis (meskipun validasi controller saat ini sudah tidak menerima field tersebut).
- Response `formatDetailResponse()` sudah mengembalikan `created_by` dari relasi `creator`; tidak perlu mengubah kontrak response.

**Acceptance criteria R3:**
- [ ] Migration baru berhasil dijalankan dan di-rollback di environment lokal/testing.
- [ ] `created_by_id` ada di `$fillable` `RealisasiKinerja`.
- [ ] Setelah `POST /api/realisasi-kinerja`, kolom `realisasi_kinerjas.created_by_id` berisi ID user yang login.
- [ ] `GET /api/realisasi-kinerja/{id}` mengembalikan `created_by` berisi `{ id, name }` untuk data baru.
- [ ] `PUT /api/realisasi-kinerja/{id}` tidak mengubah `created_by_id`.
- [ ] `POST` ulang untuk kombinasi kerangka + triwulan yang sama tidak menimpa `created_by_id` yang sudah terisi.
- [ ] Data lama dengan `created_by_id = null` tetap bisa ditampilkan dengan `created_by: null` tanpa error.

---

## 6. Urutan Eksekusi yang Disarankan

1. Pastikan berada di branch baru, misalnya `fix/konsistensi-pagu-realisasi` (jangan langsung commit ke `main`).
2. Baca file berikut sebelum mengubah:
   - `app/Models/KerangkaKinerja.php`
   - `app/Models/RealisasiKinerja.php`
   - `app/Services/KerangkaKinerjaService.php`
   - `app/Services/RealisasiKinerjaService.php`
   - `app/Services/LaporanRealisasiService.php`
   - `app/Http/Controllers/Api/RealisasiKinerjaController.php`
   - `app/Http/Controllers/Api/KerangkaKinerjaController.php`
   - `database/migrations/2026_11_21_140003_create_realisasi_kinerjas_table.php`
3. Implementasikan **R2.1** (helper `latestRiwayatPagu` + accessor) terlebih dahulu.
4. Implementasikan **R2.2** dan **R2.3** pada semua file di tabel.
5. Implementasikan **R1** (`$targetAkhir` di `KerangkaKinerjaService::getLaporanTahunan`).
6. Implementasikan **R3** (migration → model → controller → service).
7. Jalankan pengecekan statis dan migrasi (Bagian 7.1).
8. Jalankan skenario pengujian fungsional (Bagian 7.2).
9. Periksa `git diff` hanya berisi file yang diizinkan (Bagian 9).

---

## 7. Verifikasi

### 7.1 Pengecekan statis & migrasi

Jalankan dari root repositori. Jika `vendor/` belum ada, jalankan `composer install` terlebih dahulu.

```bash
php -l app/Models/KerangkaKinerja.php
php -l app/Models/RealisasiKinerja.php
php -l app/Services/KerangkaKinerjaService.php
php -l app/Services/RealisasiKinerjaService.php
php -l app/Services/LaporanRealisasiService.php
php -l app/Http/Controllers/Api/RealisasiKinerjaController.php
php -l app/Http/Controllers/Api/KerangkaKinerjaController.php
php -l database/migrations/2026_12_23_000000_add_created_by_id_to_realisasi_kinerjas_table.php
```

Semua perintah `php -l` harus menghasilkan `No syntax errors detected`.

Uji migration **hanya di lokal/testing** (JANGAN jalankan rollback di production):

```bash
php artisan migrate
```

Opsional (hanya bila database lokal/testing mendukung drop foreign key, mis. MySQL/PostgreSQL; SQLite bisa menolak `dropConstrainedForeignId`):

```bash
php artisan migrate:rollback --step=1
php artisan migrate
```

Pengecekan grep:

```bash
# Harus kosong / tidak menemukan akses properti target_akhir pada model
grep -rn "kerangka->target_akhir" app

# Tidak boleh ada pengambilan riwayat pagu dengan last() tanpa helper terurut
grep -rn "riwayatPagu.*last()" app

# Pastikan created_by_id terdaftar
grep -rn "created_by_id" app/Models/RealisasiKinerja.php app/Http/Controllers/Api/RealisasiKinerjaController.php app/Services/RealisasiKinerjaService.php database/migrations/2026_12_23_000000_add_created_by_id_to_realisasi_kinerjas_table.php
```

### 7.2 Skenario pengujian fungsional

Gunakan environment lokal/testing. Untuk menyiapkan data master, boleh gunakan `php artisan migrate:fresh --seed` **hanya di database lokal/testing**. Buat data uji berikut:

**Data uji umum:**

- Tahun anggaran: `2026`.
- Satu `KerangkaKinerja` level `sub_kegiatan` (gunakan bidang/program/kegiatan/subkegiatan/indikator yang tersedia dari seeder) dengan:
  - `sifat_indikator = 'kumulatif'`
  - `target_capaian = 999`
  - `pagu_indikatif = 500000`
- Dua `TahapanAnggaran` tahun 2026:
  - `T1`: `nama_tahapan = 'Pagu Murni'`, `urutan = 1`, `berlaku_mulai_triwulan = 1`, `is_active = false`
  - `T2`: `nama_tahapan = 'Perubahan'`, `urutan = 3`, `berlaku_mulai_triwulan = 3`, `is_active = true`
- Dua `RiwayatPaguKinerja` untuk kerangka tersebut, **sengaja dibuat dengan urutan insert terbalik**:
  1. Buat riwayat untuk `T2` lebih dulu: `target_capaian = 120`, `pagu_anggaran = 1200000`.
  2. Buat riwayat untuk `T1` belakangan: `target_capaian = 100`, `pagu_anggaran = 1000000`.
- Dua `RealisasiKinerja` untuk kerangka tersebut:
  - TW 1: `realisasi_capaian = 50`, `realisasi_anggaran = 400000`.
  - TW 2: `realisasi_capaian = 10`, `realisasi_anggaran = 200000`.

**TC-01 — `KerangkaKinerjaService::getLaporanTahunan()` (R1 + R2)**

Panggil `app(KerangkaKinerjaService::class)->getLaporanTahunan(2026, $bidangId)` dan cari item dengan `kerangka_id` kerangka uji.

Expected (bandingkan secara numerik, bukan string):

| Field | Nilai yang diharapkan |
|---|---|
| `pagu_murni` | 1000000 |
| `pagu_akhir` | 1200000 |
| `target_murni` | 100 |
| `target_akhir` | 120 |
| `total_realisasi_capaian` | 60 |
| `persentase_capaian` | 50.0 |
| `total_realisasi_anggaran` | 600000 |
| `persentase_serapan_anggaran` | 50.0 |

Jika `persentase_capaian` masih `0` atau `target_akhir` masih `0`, R1/R2 belum benar.

**TC-02 — `RealisasiKinerjaService::formatDetailResponse()` (R2)**

Panggil `formatDetailResponse()` untuk realisasi TW 1 (`realisasi_anggaran = 400000`).

Expected:
- `kerangka_kinerja.pagu_akhir` bernilai numerik `1200000` (dari `T2`, bukan `1000000` dari `T1`).
- `persentase_serapan` = `number_format(400000 / 1200000 * 100, 2)` = `"33.33"`.
  - Jika masih memakai `T1`, hasilnya akan `"40.00"` → berarti sorting belum benar.

**TC-03 — `RealisasiKinerjaService::getValidationWarnings()` (R2)**

Siapkan instance `RealisasiKinerja` (boleh `new RealisasiKinerja([...])` dengan relasi `kerangkaKinerja` di-set) dan pastikan relasi `riwayatPaguKinerjas.tahapanAnggaran` dimuat.

1. `realisasi_anggaran = 1100000`, `realisasi_capaian = 10`:
   - Expected: **tidak ada** warning bertipe `over_budget` (1.100.000 ≤ pagu akhir 1.200.000).
   - Jika muncul `over_budget`, berarti kode masih memilih `T1` (pagu 1.000.000).
2. `realisasi_anggaran = 1300000`, `realisasi_capaian = 10`:
   - Expected: ada warning `over_budget`, pesan menyebut pagu akhir `1.200.000` dan serapan `108.33%`.

**TC-04 — `LaporanRealisasiService::generateLaporanTahunan()` (regresi R2)**

Panggil `app(LaporanRealisasiService::class)->generateLaporanTahunan(2026, $bidangId)` dan cari item kerangka uji.

Expected:
- `pagu_murni` = `"1000000.00"` (bandingkan numerik = 1000000).
- `pagu_akhir` = `"1200000.00"` (bandingkan numerik = 1200000).
- `persentase_serapan_anggaran` = `"50.00"`.
- Struktur key response tidak berubah.

**TC-05 — `created_by_id` saat store & show (R3)**

Gunakan admin hasil seeder (atau admin dengan permission `create_realisasi_kinerja` dan `view_realisasi_kinerja`) dan token Sanctum-nya.

1. `POST /api/realisasi-kinerja` dengan payload:

```json
{
  "kerangka_kinerja_id": "<ID kerangka uji>",
  "triwulan": 3,
  "realisasi_capaian": 10,
  "realisasi_anggaran": 100000,
  "keterangan": "uji created_by"
}
```

Expected:
- HTTP `201`, `success: true`.
- Di database, baris baru memiliki `created_by_id` = ID admin yang login.
- `GET /api/realisasi-kinerja/{id}` mengembalikan `data.created_by.id` dan `data.created_by.name` sesuai admin tersebut.

2. `PUT /api/realisasi-kinerja/{id}` ubah `realisasi_capaian` menjadi `15`.

Expected:
- HTTP `200`.
- `created_by_id` di database tidak berubah.

3. `POST` ulang payload yang sama untuk kerangka + triwulan 3, ubah nilai realisasi.

Expected:
- Nilai realisasi terbarui.
- `created_by_id` tetap pembuat pertama (tidak tertimpa).

4. Set `created_by_id = null` pada salah satu baris lama (langsung via DB), lalu `GET /api/realisasi-kinerja/{id}`.

Expected:
- HTTP `200`, `data.created_by` bernilai `null`, tidak ada error.

**TC-06 — Tahapan soft-deleted (edge case R2)**

Soft-delete `T2`, lalu panggil ulang `latestRiwayatPagu()` / `getLaporanTahunan()`.
Expected:
- Tidak ada exception.
- Riwayat milik `T2` diabaikan (dianggap urutan 0), sehingga pagu akhir jatuh ke `T1`.

**TC-07 — Endpoint utama tidak rusak**

- `GET /api/laporan-realisasi-tahunan?tahun=2026` → HTTP `200`, key `data` dan `summary` tetap ada.
- `GET /api/kerangka-kinerja?tahun=2026` → HTTP `200`.
- `GET /api/realisasi-kinerja?kerangka_kinerja_id=<ID>` → HTTP `200`.

---

## 8. Definition of Done

- [ ] R1 selesai: `$kerangka->target_akhir` tidak lagi dipakai; `target_akhir` dan `persentase_capaian` memakai target riwayat tahapan tertinggi.
- [ ] R2 selesai: `latestRiwayatPagu()` ada, dipakai di semua lokasi R2.2, dan eager loading `riwayatPaguKinerjas.tahapanAnggaran` terpasang di semua lokasi R2.3.
- [ ] R3 selesai: migration baru ada, `created_by_id` di `$fillable`, terisi saat `store()`, tidak tertimpa saat update/upsert, dan tampil di `formatDetailResponse()`.
- [ ] Semua file PHP yang diubah lolos `php -l`.
- [ ] `php artisan migrate` berhasil; bila database lokal/testing mendukung drop foreign key, rollback + migrate ulang juga berhasil.
- [ ] Skenario TC-01 s.d. TC-07 lulus.
- [ ] `git diff` hanya menyentuh file pada Bagian 9.
- [ ] Tidak ada file sementara, `.env`, database sqlite, atau `vendor/` yang ikut ter-commit.

---

## 9. Daftar File yang Boleh Diubah

**Diubah:**

1. `app/Models/KerangkaKinerja.php`
2. `app/Models/RealisasiKinerja.php`
3. `app/Services/KerangkaKinerjaService.php`
4. `app/Services/RealisasiKinerjaService.php`
5. `app/Services/LaporanRealisasiService.php`
6. `app/Http/Controllers/Api/RealisasiKinerjaController.php`
7. `app/Http/Controllers/Api/KerangkaKinerjaController.php` (hanya eager loading)

**Dibuat baru:**

8. `database/migrations/2026_12_23_000000_add_created_by_id_to_realisasi_kinerjas_table.php`

**Tidak boleh diubah:** route, middleware, permission seeder, migration lama, frontend, dokumentasi lain di luar PRD ini.

---

## 10. Hal yang Tidak Boleh Dilakukan

- Jangan mengedit migration `2026_11_21_140003_create_realisasi_kinerjas_table.php`.
- Jangan menghapus atau mengganti nama method publik (`getLaporanTahunan`, `formatDetailResponse`, `getValidationWarnings`, `saveRealisasi`, `updateRealisasi`, `getPaguAkhirAttribute`).
- Jangan mengubah bentuk response API (nama key, tipe data key selain nilai `created_by` yang kini terisi).
- Jangan menambah accessor `target_akhir` ke model `KerangkaKinerja`.
- Jangan memakai `->last()` pada `riwayatPaguKinerjas` tanpa helper terurut.
- Jangan menjalankan `migrate:fresh` atau `migrate:rollback` di production.
- Jangan melakukan refactor di luar daftar file dan requirement ini.

---

## 11. Catatan untuk Reviewer

- Perubahan sorting dapat mengubah Pagu Akhir yang tampil pada data yang sebelumnya "beruntung" atau "bermasalah" karena urutan insert berbeda dari `urutan`. Perubahan ini memang yang diinginkan.
- `created_by_id` untuk data lampau tetap `null`; ini disengaja dan bukan bug.
- `LaporanRealisasiService` masih memakai `$kerangka->target_capaian` untuk `persentase_capaian_kinerja`; tidak diubah di PRD ini agar tidak mengubah angka laporan yang sudah dipakai.
- Jika ditemukan masalah pembagian nol atau soft-delete/unique constraint, catat sebagai temuan terpisah, jangan diperbaiki diam-diam di PR ini.

---

## 12. Laporan Akhir Wajib dari Eksekutor

Saat selesai, eksekutor wajib melaporkan:

1. Daftar file yang diubah/dibuat.
2. Ringkasan implementasi per requirement (R1, R2, R3).
3. Output perintah `php -l`, `php artisan migrate`, dan pengecekan grep.
4. Bukti hasil skenario TC-01 s.d. TC-07 (output aktual, bukan asumsi).
5. `git diff --stat`.
6. Kendala/blocker yang ditemukan, bila ada.
