# Dokumentasi Fitur Target Kinerja

## 📋 Daftar Isi
1. [Pengenalan](#pengenalan)
2. [Database Schema](#database-schema)
3. [Model & Relationships](#model--relationships)
4. [API Endpoints](#api-endpoints)
5. [Cara Menjalankan Migration & Seeder](#cara-menjalankan-migration--seeder)
6. [Contoh Penggunaan API](#contoh-penggunaan-api)

---

## Pengenalan

Fitur Target Kinerja adalah sistem manajemen master data untuk tracking KPI (Key Performance Indicator) di BPKAD Donggala. Terdiri dari 6 tabel master data:

1. **Bidang** - Departemen/Divisi organisasi
2. **Program** - Program kerja dengan kode unik
3. **Kegiatan** - Kegiatan spesifik dengan kode unik
4. **Subkegiatan** - Detail kegiatan dengan kode unik
5. **Indikator** - Metrik pengukuran kinerja
6. **Satuan** - Satuan pengukuran (orang, persen, unit, dll)

---

## Database Schema

### Table: `bidangs`
```sql
CREATE TABLE bidangs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

**Kolom:**
- `id` - Primary key
- `nama` - Nama bidang (unique)
- `created_at` - Waktu pembuatan
- `updated_at` - Waktu update terakhir
- `deleted_at` - Soft delete timestamp

---

### Table: `programs`
```sql
CREATE TABLE programs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    kode VARCHAR(255) UNIQUE NOT NULL,
    nama VARCHAR(255) NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

**Kolom:**
- `id` - Primary key
- `kode` - Kode program (unique)
- `nama` - Nama program
- `created_at` - Waktu pembuatan
- `updated_at` - Waktu update terakhir
- `deleted_at` - Soft delete timestamp

---

### Table: `kegiatans`
```sql
CREATE TABLE kegiatans (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    kode VARCHAR(255) UNIQUE NOT NULL,
    nama VARCHAR(255) NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

**Kolom:**
- `id` - Primary key
- `kode` - Kode kegiatan (unique)
- `nama` - Nama kegiatan
- `created_at` - Waktu pembuatan
- `updated_at` - Waktu update terakhir
- `deleted_at` - Soft delete timestamp

---

### Table: `subkegiatans`
```sql
CREATE TABLE subkegiatans (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    kode VARCHAR(255) UNIQUE NOT NULL,
    nama VARCHAR(255) NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

**Kolom:**
- `id` - Primary key
- `kode` - Kode subkegiatan (unique)
- `nama` - Nama subkegiatan
- `created_at` - Waktu pembuatan
- `updated_at` - Waktu update terakhir
- `deleted_at` - Soft delete timestamp

---

### Table: `indikators`
```sql
CREATE TABLE indikators (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(255) NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

**Kolom:**
- `id` - Primary key
- `nama` - Nama indikator
- `created_at` - Waktu pembuatan
- `updated_at` - Waktu update terakhir
- `deleted_at` - Soft delete timestamp

---

### Table: `satuans`
```sql
CREATE TABLE satuans (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

**Kolom:**
- `id` - Primary key
- `nama` - Nama satuan (unique)
- `created_at` - Waktu pembuatan
- `updated_at` - Waktu update terakhir
- `deleted_at` - Soft delete timestamp

---

## Model & Relationships

Semua model menggunakan trait `SoftDeletes` untuk mendukung soft delete.

### Model: Bidang
**File:** `app/Models/Bidang.php`
```php
class Bidang extends Model
{
    use SoftDeletes;
    protected $fillable = ['nama'];
}
```

### Model: Program
**File:** `app/Models/Program.php`
```php
class Program extends Model
{
    use SoftDeletes;
    protected $fillable = ['kode', 'nama'];
}
```

### Model: Kegiatan
**File:** `app/Models/Kegiatan.php`
```php
class Kegiatan extends Model
{
    use SoftDeletes;
    protected $fillable = ['kode', 'nama'];
}
```

### Model: Subkegiatan
**File:** `app/Models/Subkegiatan.php`
```php
class Subkegiatan extends Model
{
    use SoftDeletes;
    protected $fillable = ['kode', 'nama'];
}
```

### Model: Indikator
**File:** `app/Models/Indikator.php`
```php
class Indikator extends Model
{
    use SoftDeletes;
    protected $fillable = ['nama'];
}
```

### Model: Satuan
**File:** `app/Models/Satuan.php`
```php
class Satuan extends Model
{
    use SoftDeletes;
    protected $fillable = ['nama'];
}
```

---

## API Endpoints

### Base URL: `/api`

Semua endpoints master data tersedia dalam 2 mode:
- **Public (Read-only)** - Tanpa autentikasi
- **Admin (CRUD)** - Memerlukan token Sanctum + role admin/super_admin

### Bidang Endpoints

#### Public Routes (Read-only)
```
GET  /bidang              - List semua bidang
GET  /bidang/{id}         - Detail bidang
```

#### Admin Routes (CRUD)
```
GET    /admin/bidang      - List bidang
POST   /admin/bidang      - Buat bidang baru
GET    /admin/bidang/{id} - Detail bidang
PUT    /admin/bidang/{id} - Update bidang
DELETE /admin/bidang/{id} - Hapus bidang
```

---

### Program Endpoints

#### Public Routes (Read-only)
```
GET  /program              - List semua program
GET  /program/{id}         - Detail program
```

#### Admin Routes (CRUD)
```
GET    /admin/program      - List program
POST   /admin/program      - Buat program baru
GET    /admin/program/{id} - Detail program
PUT    /admin/program/{id} - Update program
DELETE /admin/program/{id} - Hapus program
```

---

### Kegiatan Endpoints

#### Public Routes (Read-only)
```
GET  /kegiatan              - List semua kegiatan
GET  /kegiatan/{id}         - Detail kegiatan
```

#### Admin Routes (CRUD)
```
GET    /admin/kegiatan      - List kegiatan
POST   /admin/kegiatan      - Buat kegiatan baru
GET    /admin/kegiatan/{id} - Detail kegiatan
PUT    /admin/kegiatan/{id} - Update kegiatan
DELETE /admin/kegiatan/{id} - Hapus kegiatan
```

---

### Subkegiatan Endpoints

#### Public Routes (Read-only)
```
GET  /subkegiatan              - List semua subkegiatan
GET  /subkegiatan/{id}         - Detail subkegiatan
```

#### Admin Routes (CRUD)
```
GET    /admin/subkegiatan      - List subkegiatan
POST   /admin/subkegiatan      - Buat subkegiatan baru
GET    /admin/subkegiatan/{id} - Detail subkegiatan
PUT    /admin/subkegiatan/{id} - Update subkegiatan
DELETE /admin/subkegiatan/{id} - Hapus subkegiatan
```

---

### Indikator Endpoints

#### Public Routes (Read-only)
```
GET  /indikator              - List semua indikator
GET  /indikator/{id}         - Detail indikator
```

#### Admin Routes (CRUD)
```
GET    /admin/indikator      - List indikator
POST   /admin/indikator      - Buat indikator baru
GET    /admin/indikator/{id} - Detail indikator
PUT    /admin/indikator/{id} - Update indikator
DELETE /admin/indikator/{id} - Hapus indikator
```

---

### Satuan Endpoints

#### Public Routes (Read-only)
```
GET  /satuan              - List semua satuan
GET  /satuan/{id}         - Detail satuan
```

#### Admin Routes (CRUD)
```
GET    /admin/satuan      - List satuan
POST   /admin/satuan      - Buat satuan baru
GET    /admin/satuan/{id} - Detail satuan
PUT    /admin/satuan/{id} - Update satuan
DELETE /admin/satuan/{id} - Hapus satuan
```

---

## Cara Menjalankan Migration & Seeder

### Prasyarat
- Docker dan Docker Compose sudah terinstall
- Project sudah di-clone

### Step 1: Jalankan Docker
```bash
docker-compose up -d
```

### Step 2: Jalankan Migration
```bash
# Masuk ke container PHP
docker-compose exec php bash

# Jalankan migration
php artisan migrate
```

### Step 3: Jalankan Seeder
```bash
# Jalankan semua seeder
php artisan db:seed

# Atau jalankan seeder spesifik
php artisan db:seed --class=BidangSeeder
php artisan db:seed --class=ProgramSeeder
php artisan db:seed --class=KegiatanSeeder
php artisan db:seed --class=SubkegiatanSeeder
php artisan db:seed --class=IndikatorSeeder
php artisan db:seed --class=SatuanSeeder
```

### Step 4: Verifikasi
```bash
# Check tabel yang sudah dibuat
php artisan tinker
# Kemudian di tinker:
App\Models\Bidang::all();
App\Models\Program::all();
# dan seterusnya...
```

### Alternative: Fresh Migration & Seeding
```bash
# Jalankan migration fresh + seeding
php artisan migrate:fresh --seed
```

---

## Contoh Penggunaan API

### 1. Tambah Bidang Baru (Admin)

**Request:**
```bash
curl -X POST "http://localhost:8000/api/admin/bidang" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "nama": "Perencanaan"
  }'
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Bidang berhasil ditambahkan.",
  "data": {
    "id": 6,
    "nama": "Perencanaan",
    "created_at": "2026-11-19T14:37:22.000000Z",
    "updated_at": "2026-11-19T14:37:22.000000Z",
    "deleted_at": null
  }
}
```

---

### 2. Ambil Daftar Program (Public)

**Request:**
```bash
curl -X GET "http://localhost:8000/api/program"
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Success",
  "data": [
    {
      "id": 1,
      "kode": "PRG-001",
      "nama": "Program Peningkatan Layanan Publik",
      "created_at": "2026-11-19T14:37:22.000000Z",
      "updated_at": "2026-11-19T14:37:22.000000Z",
      "deleted_at": null
    },
    {
      "id": 2,
      "kode": "PRG-002",
      "nama": "Program Pengembangan Infrastruktur",
      "created_at": "2026-11-19T14:37:22.000000Z",
      "updated_at": "2026-11-19T14:37:22.000000Z",
      "deleted_at": null
    }
  ]
}
```

---

### 3. Update Kegiatan (Admin)

**Request:**
```bash
curl -X PUT "http://localhost:8000/api/admin/kegiatan/1" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "kode": "KEG-001-UPDATED",
    "nama": "Sosialisasi dan Edukasi Publik (Updated)"
  }'
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Kegiatan berhasil diperbarui.",
  "data": {
    "id": 1,
    "kode": "KEG-001-UPDATED",
    "nama": "Sosialisasi dan Edukasi Publik (Updated)",
    "created_at": "2026-11-19T14:37:22.000000Z",
    "updated_at": "2026-11-19T14:37:23.000000Z",
    "deleted_at": null
  }
}
```

---

### 4. Hapus Satuan (Admin - Soft Delete)

**Request:**
```bash
curl -X DELETE "http://localhost:8000/api/admin/satuan/1" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Satuan berhasil dihapus."
}
```

---

### 5. Validasi Error

**Request (Missing Required Field):**
```bash
curl -X POST "http://localhost:8000/api/admin/program" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "nama": "Program Baru"
  }'
```

**Response (422 Unprocessable Entity):**
```json
{
  "message": "The kode field is required.",
  "errors": {
    "kode": ["The kode field is required."]
  }
}
```

---

## File Structure

```
database/
├── migrations/
│   ├── 2026_11_19_144946_create_bidangs_table.php
│   ├── 2026_11_19_144946_create_programs_table.php
│   ├── 2026_11_19_144946_create_kegiatans_table.php
│   ├── 2026_11_19_144946_create_subkegiatans_table.php
│   ├── 2026_11_19_144946_create_indikators_table.php
│   └── 2026_11_19_144946_create_satuans_table.php
└── seeders/
    ├── BidangSeeder.php
    ├── ProgramSeeder.php
    ├── KegiatanSeeder.php
    ├── SubkegiatanSeeder.php
    ├── IndikatorSeeder.php
    ├── SatuanSeeder.php
    └── DatabaseSeeder.php

app/
├── Models/
│   ├── Bidang.php
│   ├── Program.php
│   ├── Kegiatan.php
│   ├── Subkegiatan.php
│   ├── Indikator.php
│   └── Satuan.php
└── Http/Controllers/Api/
    ├── BidangController.php
    ├── ProgramController.php
    ├── KegiatanController.php
    ├── SubkegiatanController.php
    ├── IndikatorController.php
    └── SatuanController.php

routes/
└── api.php (Updated dengan routes baru)
```

---

## Notes

1. **Soft Deletes** - Semua tabel menggunakan soft delete, jadi data yang dihapus tidak benar-benar dihapus dari database.

2. **Validasi Unik** - Kolom `nama` pada Bidang & Satuan, serta kolom `kode` pada Program, Kegiatan, dan Subkegiatan adalah unik.

3. **Response Format** - Semua response menggunakan helper method `$this->success()` dan `$this->error()` yang sudah didefinisikan di Controller base.

4. **Autentikasi** - Admin routes memerlukan token Sanctum yang valid dan role `admin` atau `super_admin`.

5. **Seeder Data** - Data initial sudah disertakan dalam seeder dan akan diisi saat `php artisan db:seed` dijalankan.

---

## Troubleshooting

### Masalah: `SQLSTATE[HY000] [2002] php_network_getaddresses: getaddrinfo for db failed`
**Solusi:** Pastikan Docker container database sudah berjalan dengan `docker-compose ps`

### Masalah: `Illuminate\Database\QueryException - SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry`
**Solusi:** Kemungkinan ada duplikat data saat insert. Gunakan `Bidang::truncate()` atau `Bidang::query()->delete()` untuk membersihkan data sebelum re-seed.

### Masalah: Seeder tidak berjalan
**Solusi:** Pastikan seeder sudah ditambahkan di `DatabaseSeeder.php` dalam method `run()`.

---

## SelectSearchDropdown API untuk Form Component

### Overview
API SelectSearchDropdown menyediakan data master dalam format yang siap digunakan untuk komponen SelectSearch pada frontend. Setiap endpoint mengembalikan data dengan struktur `{ value, label }`.

### Endpoints untuk Target Kinerja Setup

#### Bidang Selection
```bash
GET /api/select-search-dropdown/bidang?search=perencanaan
```

Gunakan untuk user memilih Bidang pada awal setup Target Kinerja.

**Response:**
```json
{
  "success": true,
  "data": [
    { "value": 1, "label": "Bidang Perencanaan Pembangunan" },
    { "value": 2, "label": "Bidang Pemberdayaan Masyarakat" }
  ]
}
```

#### Program Selection (dengan Filter Bidang)
```bash
GET /api/select-search-dropdown/program?search=strategis&bidang_id=1
```

Gunakan untuk user memilih Program setelah memilih Bidang.

**Response:**
```json
{
  "success": true,
  "data": [
    { "value": 1, "label": "PRG-001 - Program Strategis" }
  ]
}
```

#### Kegiatan Selection (dengan Filter Program)
```bash
GET /api/select-search-dropdown/kegiatan?search=&program_id=1
```

Gunakan untuk user memilih Kegiatan setelah memilih Program.

#### Indikator Selection
```bash
GET /api/select-search-dropdown/indikator?search=jumlah
```

Gunakan untuk user memilih Indikator untuk link ke Sub Kegiatan.

#### Satuan Selection
```bash
GET /api/select-search-dropdown/satuan?search=
```

Gunakan untuk user memilih Satuan Pengukuran untuk Indikator.

---

## Author
Generated by: Copilot
Date: 2026-11-19
