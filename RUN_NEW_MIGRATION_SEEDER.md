# 🚀 Cara Run Migration & Seeder Baru di Docker - SIMPLE GUIDE

## 📋 FILE BARU yang Ada di Repo Anda

### Migration Files BARU (5 file terbaru - belum di-run di server):

```
2026_11_22_add_kegiatan_id_to_subkegiatans.php          (Nov 22)
2026_11_22_fix_subkegiatans_kegiatan_id.php              (Nov 22)
2026_11_23_143528_add_program_id_to_kegiatans_table.php  (Nov 23)
2026_11_26_000000_make_kegiatan_id_nullable.php          (Nov 26)
2026_12_01_000000_add_unique_constraint_tahapan_anggaran.php  (Dec 1 - TERBARU!)
```

### Seeder Files BARU (1 file terbaru - belum di-run):

```
PermissionSeeder.php  (Dec 1 - TERBARU!)
```

---

## 🎯 CARA RUN DI DOCKER SERVER - SIMPLE

### STEP 1: Pull Code Terbaru (dengan migration & seeder baru)

```bash
cd /path/ke/repo/backend-company-profile-bpkad-donggala

git pull origin main
# Ini akan download migration & seeder file baru ke repo
```

### STEP 2: Build Image Baru

```bash
docker build -t backend-app:latest .
```

### STEP 3: Stop Set 1

```bash
cd /opt/bpkad-api
docker-compose -f docker-compose.prod.yml stop
sleep 10
```

### STEP 4: Verify .env.production

```bash
ls -la .env.production
grep DB_DATABASE .env.production
```

### STEP 5: Start Database

```bash
docker-compose -f docker-compose.prod.yml up -d bpkad_db
sleep 15
```

### **STEP 6: RUN SEMUA MIGRATION (TERMASUK YANG BARU)**

Jangan khawatir, Laravel tahu migration file mana yang sudah di-run dan mana yang belum!

```bash
# Run migration baru (5 file terbaru akan di-detect & di-run otomatis)
docker exec -it bpkad_app php artisan migrate --force

# Verify: Lihat status migration (harus semua "Ran", tidak ada "Pending")
docker exec -it bpkad_app php artisan migrate:status
```

**Expected Output**:
```
Migration name                                                      Batch
2024_01_01_000001_create_admins_table                                1
2024_01_01_000002_create_personal_access_tokens_table                1
...
2026_11_22_add_kegiatan_id_to_subkegiatans.php                        3  ← BARU! Batch 3
2026_11_22_fix_subkegiatans_kegiatan_id.php                           3  ← BARU!
2026_11_23_143528_add_program_id_to_kegiatans_table.php               3  ← BARU!
2026_11_26_000000_make_kegiatan_id_nullable.php                       3  ← BARU!
2026_12_01_000000_add_unique_constraint_tahapan_anggaran.php          3  ← BARU! (TERBARU)
```

**Jika ada "Pending"** = Ada migration yang gagal, check logs:
```bash
docker logs bpkad_app | grep -i error
```

### **STEP 7: RUN SEMUA SEEDER (TERMASUK YANG BARU)**

```bash
# Run seeder baru (PermissionSeeder akan di-detect & di-run)
docker exec -it bpkad_app php artisan db:seed --force

# Expected Output:
# Seeding: Database\Seeders\DatabaseSeeder
# Seeding: Database\Seeders\BidangSeeder
# ...
# Seeding: Database\Seeders\PermissionSeeder   ← BARU!
# Database seeding completed successfully.
```

### STEP 8: Verify Data Ada

```bash
# Check table permissions ada data (dari PermissionSeeder baru)
docker exec bpkad_db mysql -u root -pACTUAL_PASSWORD \
  actual_database_name -e "SELECT COUNT(*) FROM permissions;"

# Expected: Beberapa rows (bukan 0)
```

### STEP 9: Start Set 1 Containers dengan Image Baru

```bash
# Update docker-compose.prod.yml: image: backend-app:latest (jika belum)

docker-compose -f docker-compose.prod.yml up -d
sleep 15
```

### STEP 10: Verify Update OK

```bash
docker ps | grep bpkad_ | grep -v bpkad_2
docker logs bpkad_app | tail -20
curl http://localhost:9000/api/health
```

---

## ✅ KEY POINTS

**Jangan run migration/seeder file satu-satu!**

Gunakan command ini untuk run SEMUA (Laravel auto-detect yang baru):

```bash
# RUN SEMUA MIGRATION (termasuk 5 migration file baru)
docker exec -it bpkad_app php artisan migrate --force

# RUN SEMUA SEEDER (termasuk PermissionSeeder baru)
docker exec -it bpkad_app php artisan db:seed --force
```

**Laravel Otomatis Tahu**:
- Mana migration yang sudah di-run (di database migrations table)
- Mana migration yang belum di-run (akan di-run sekarang)
- Mana seeder yang di-define di DatabaseSeeder (akan di-run sekaligus)

---

## 📊 MIGRATION FILE BARU DETAIL

| File | Fungsi | Date |
|------|--------|------|
| `2026_11_22_add_kegiatan_id_to_subkegiatans.php` | Tambah column `kegiatan_id` ke table subkegiatans | Nov 22 |
| `2026_11_22_fix_subkegiatans_kegiatan_id.php` | Fix foreign key kegiatan_id di subkegiatans | Nov 22 |
| `2026_11_23_143528_add_program_id_to_kegiatans_table.php` | Tambah column `program_id` ke table kegiatans | Nov 23 |
| `2026_11_26_000000_make_kegiatan_id_nullable.php` | Make `kegiatan_id` nullable di subkegiatans | Nov 26 |
| `2026_12_01_000000_add_unique_constraint_tahapan_anggaran.php` | Tambah unique constraint ke tahapan_anggaran | Dec 1 |

---

## 🌱 SEEDER FILE BARU DETAIL

| File | Fungsi | Date |
|------|--------|------|
| `PermissionSeeder.php` | Insert permissions data (untuk role-based permissions) | Dec 1 |

---

## 🎯 UNTUK UPDATE SET 1 ANDA

**Run this in order:**

```bash
# 1. Pull code terbaru
cd /repo && git pull origin main

# 2. Build image
docker build -t backend-app:latest .

# 3. Stop Set 1
docker-compose -f docker-compose.prod.yml stop && sleep 10

# 4. Start database
docker-compose -f docker-compose.prod.yml up -d bpkad_db && sleep 15

# 5. RUN MIGRATION BARU (5 files akan di-run)
docker exec -it bpkad_app php artisan migrate --force

# 6. RUN SEEDER BARU (PermissionSeeder akan di-run)
docker exec -it bpkad_app php artisan db:seed --force

# 7. Start Set 1 containers
docker-compose -f docker-compose.prod.yml up -d && sleep 15

# 8. Verify
curl http://localhost:9000/api/health
```

---

## ⚠️ JIKA ADA ERROR

### "Migration file already run" atau "Batch already migrated"

Ini NORMAL! Laravel sudah tau file tersebut sudah di-run sebelumnya. Hanya migration BARU yang akan di-run.

### "Class not found" di seeder

```bash
# Check DatabaseSeeder import yang benar
grep -i permissionseeder database/seeders/DatabaseSeeder.php

# Check seeder file ada
ls -la database/seeders/PermissionSeeder.php
```

### Migration gagal (error saat run)

```bash
# Check error detail
docker logs bpkad_app | grep -i error

# Rollback last migration batch
docker exec -it bpkad_app php artisan migrate:rollback --step=1

# Fix issue, then retry
docker exec -it bpkad_app php artisan migrate --force
```

---

## 📝 SIMPLE CHECKLIST

Before run migration & seeder:

- [ ] Latest code di-pull (`git pull origin main`)
- [ ] Image baru di-build (`docker build -t backend-app:latest .`)
- [ ] Set 1 stopped (`docker-compose -f docker-compose.prod.yml stop`)
- [ ] .env.production ready (`ls -la .env.production`)
- [ ] Database started (`docker-compose -f docker-compose.prod.yml up -d bpkad_db`)

Run migration & seeder:

- [ ] Run migration (`php artisan migrate --force`)
- [ ] Check status (`php artisan migrate:status` - all "Ran")
- [ ] Run seeder (`php artisan db:seed --force`)
- [ ] Verify data (`SELECT COUNT(*) FROM permissions;`)

After update:

- [ ] Start containers (`docker-compose -f docker-compose.prod.yml up -d`)
- [ ] Check health (`curl http://localhost:9000/api/health`)

---

**Last Updated**: December 2, 2026  
**Repository**: mustaqinIshak/backend-company-profile-bpkad-donggala

