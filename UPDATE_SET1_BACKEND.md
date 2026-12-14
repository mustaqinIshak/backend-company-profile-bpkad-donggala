# 📦 UPDATE BACKEND SET 1 (Development/Testing) - Code Update & Migration Guide

**Situasi**:
- **Set 1 (Target)**: bpkad_app, bpkad_db (mariadb), bpkad_nginx, bpkad_cloudflared
- **Set 2 (Production - KEEP SAFE)**: bpkad_app_2, bpkad_mysql_2, etc (sudah backup ✅)
- **Update Scope**: Backend code, database migration, seeder, dan perubahan struktur
- **Status**: Set 1 bukan production, so SAFE to update/test

---

## 📋 OVERVIEW: Update Process

```
STEP 1: Backup Set 1 Database (aman-aman dulu)
   ↓
STEP 2: Pull Latest Code dari Repo
   ↓
STEP 3: Build Image Baru (docker build)
   ↓
STEP 4: Stop Set 1 Containers (graceful)
   ↓
STEP 5: Run Database Migration & Seeder
   ↓
STEP 6: Start Set 1 Containers (dengan image baru)
   ↓
STEP 7: Verify Update (testing)
   ↓
✅ Done! Set 1 updated, Set 2 production tetap safe
```

---

## 🛡️ STEP 1: Backup Set 1 Database (opsional tapi recommended)

Meskipun Set 1 bukan production, backup dulu jika ada data testing penting:

```bash
# Backup Set 1 database (mariadb)
docker exec bpkad_db mysqldump \
  -u root -pACTUAL_PASSWORD \
  actual_database_name > \
  backup_set1_before_update_$(date +%Y%m%d_%H%M%S).sql

# Verify
ls -lh backup_set1_before_update_*.sql
```

**Expected**: File > 1 KB

---

## 📥 STEP 2: Pull Latest Code dari Repo

```bash
# Navigate ke repo directory
cd /path/ke/repo/backend-company-profile-bpkad-donggala

# Verifikasi current branch dan status
git branch -v
git status

# Pull latest code
git pull origin main    # atau branch yang digunakan

# Verify perubahan
git log -5 --oneline
```

**Expected output**:
```
* a1b2c3d (HEAD -> main) [description perubahan baru]
* b2c3d4e Update database migration
* c3d4e5f Add new features
...
```

---

## 🔧 STEP 3: Build Image Baru

Navigate ke directory dengan Dockerfile:

```bash
# Check Dockerfile ada
ls -la Dockerfile

# Build image baru (replace 'backend-app' dengan nama image Anda)
docker build -t backend-app:latest .

# Atau dengan versioning (recommended)
docker build -t backend-app:v$(date +%Y%m%d_%H%M%S) .

# Verify image berhasil dibuat
docker images | grep backend-app
```

**Expected output**:
```
REPOSITORY    TAG                    IMAGE ID       CREATED
backend-app   latest                 a1b2c3d4e5f    2 seconds ago
backend-app   v20261202_153827       a1b2c3d4e5f    2 seconds ago
```

---

## ⏹️ STEP 4: Stop Set 1 Containers (Graceful)

```bash
# Navigate ke Set 1 compose directory
cd /opt/bpkad-api  # atau directory awal Set 1

# Verify Set 1 compose file ada (untuk Set 1, gunakan docker-compose.prod.yml)
ls -la docker-compose.prod.yml

# Stop containers gracefully (gunakan -f docker-compose.prod.yml untuk Set 1)
docker-compose -f docker-compose.prod.yml stop

# Wait 10 seconds
sleep 10

# Verify containers stopped
docker ps | grep bpkad_
```

**Expected output**: Hanya Set 2 containers yang terlihat (bpkad_app_2, bpkad_mysql_2, etc)

---

## 🗄️ STEP 5: Run Database Migration & Seeder

**⚠️ IMPORTANT**: Sebelum jalankan migration, pastikan `.env.production` ter-load dengan benar!

Sekarang jalankan migration dan seeder untuk perubahan struktur database:

### STEP 5.0: Verify .env.production Setup (PENTING!)

```bash
# 1. Verify .env.production ada
ls -la .env.production

# 2. Verify key variables ada
grep -E 'DB_PASSWORD|DB_DATABASE' .env.production

# Expected:
# DB_PASSWORD=xxxx
# DB_DATABASE=bpkad_database

# 3. Jika .env.production tidak ada atau kosong → STOP! 
# Lihat ENV_PRODUCTION_SETUP.md untuk setup .env.production
```

### Option A: Dengan Container Baru (Recommended)

```bash
# Start Set 1 database dulu (jangan full compose yet)
# Gunakan -f docker-compose.prod.yml untuk Set 1
docker-compose -f docker-compose.prod.yml up -d bpkad_db

# Wait untuk database siap
sleep 15

# Run migration di container
docker exec -it bpkad_app \
  php artisan migrate --force

# Run seeder
docker exec -it bpkad_app \
  php artisan db:seed --class=YourSeederClass

# Atau run all seeders
docker exec -it bpkad_app \
  php artisan db:seed --force
```

### Option B: Tanpa Container (Direct ke Database)

```bash
# Connect ke mysql container
docker exec -it bpkad_db mysql -u root -ppassword actual_database_name

# Run SQL migrations/changes langsung
# atau

# Gunakan migration file
docker exec -i bpkad_db mysql -u root -ppassword actual_database_name < migration.sql
```

**Verify migration sukses**:
```bash
# Check database structure berubah
docker exec bpkad_db mysql -u root -ppassword actual_database_name \
  -e "SHOW TABLES;" 

# atau
docker exec bpkad_db mysql -u root -ppassword actual_database_name \
  -e "DESCRIBE table_name;"
```

---

## 🚀 STEP 6: Start Set 1 Containers dengan Image Baru

Sekarang update compose file untuk reference image baru:

### Update docker-compose.prod.yml (untuk Set 1)

Buka `docker-compose.prod.yml` di Set 1 directory:

```yaml
# BEFORE
services:
  bpkad_app:
    image: bpkad-api-app:latest
    # ...

# AFTER (reference image baru)
services:
  bpkad_app:
    image: backend-app:latest   # atau backend-app:v20261202_153827
    # ...
```

### Start Containers

```bash
# Start semua Set 1 containers dengan image baru
# Gunakan -f docker-compose.prod.yml untuk Set 1
docker-compose -f docker-compose.prod.yml up -d

# Wait untuk containers ready
sleep 15

# Verify containers running
docker ps | grep bpkad_

# Check logs
docker logs bpkad_app
docker logs bpkad_db
```

**Expected output**:
```
CONTAINER ID   IMAGE                    NAMES              STATUS
...            backend-app:latest       bpkad_app          Up 10 seconds
...            mariadb:11.4             bpkad_db           Up 15 seconds (healthy)
...            nginx:1.27-alpine        bpkad_nginx        Up 10 seconds
...            cloudflare/cloudflared   bpkad_cloudflared  Up 10 seconds
```

---

## ✅ STEP 7: Verify Update

### 7a. Check Containers Health

```bash
# Verify semua containers running
docker ps | grep bpkad_ | grep -v bpkad_2

# Check logs untuk errors
docker logs bpkad_app | tail -20
docker logs bpkad_db  | tail -20
```

### 7b. Test API Endpoints

```bash
# Test health endpoint (ganti port jika beda)
curl -i http://localhost:9000/api/health

# Expected: 200 OK response
```

### 7c. Test Database Connection

```bash
# Exec ke container dan test query
docker exec bpkad_app php artisan tinker

# Di tinker:
> DB::connection()->getPdo();   # test koneksi
> DB::table('table_name')->count();  # test query
```

### 7d. Verify Migration Sukses

```bash
# Check database structure
docker exec bpkad_db mysql -u root -ppassword actual_database_name \
  -e "SHOW TABLES;"

# Verify migration history
docker exec bpkad_app php artisan migrate:status
```

**Expected**: Semua migrations = "Ran" atau ✅

---

## 📊 Comparison: Before & After

| Item | Before (Set 1) | After (Updated) |
|------|---|---|
| Backend Image | `bpkad-api-app` | `backend-app:latest` |
| Database Schema | Old version | Migrated to new version |
| Data | Old testing data | Seeded with new data (if applicable) |
| Performance | Baseline | Should be same/better |

---

## ⚠️ Jika Ada Error

### Error 1: "Migration failed / Seeder failed"

```bash
# Check error detail
docker logs bpkad_app | grep -i error

# Rollback migration (jika perlu)
docker exec -it bpkad_app \
  php artisan migrate:rollback --step=1

# Fix issue, then run again
docker exec -it bpkad_app \
  php artisan migrate --force
```

### Error 2: "Container tidak mau start"

```bash
# Check container logs
docker logs bpkad_app

# Stop semua Set 1
docker-compose down

# Check docker-compose.yml config
docker-compose config

# Start kembali dengan debug
docker-compose up  # tanpa -d, lihat output langsung
```

### Error 3: "Database connection error"

```bash
# Verify database running
docker ps | grep bpkad_db

# Test koneksi
docker exec bpkad_db mysql -u root -ppassword -e "SELECT 1;"

# Check if database exist
docker exec bpkad_db mysql -u root -ppassword \
  -e "SHOW DATABASES;"
```

---

## 🔄 Rollback Plan (Jika Harus)

Jika update gagal dan perlu kembali ke versi lama:

### Option 1: Restore dari Backup

```bash
# Stop containers
docker-compose down

# Restore database dari backup
docker-compose up -d bpkad_db
sleep 15

docker exec -i bpkad_db mysql -u root -ppassword actual_database_name < \
  backup_set1_before_update_*.sql

# Revert image di docker-compose.yml (kembali ke old image)
# Restart dengan old image
docker-compose up -d
```

### Option 2: Revert Code

```bash
# Revert last commit
git revert HEAD
git pull

# Rebuild image
docker build -t backend-app:latest .

# Restart
docker-compose down
docker-compose up -d
```

---

## 📌 Important Notes

**Set 1 & Set 2 Isolation**:
- Set 1 (target update) menggunakan `container_name` tanpa suffix
- Set 2 (production safe) menggunakan `container_name` dengan suffix `_2`
- **JANGAN** jalankan docker-compose command di Set 2 directory saat update Set 1!

**Database Safety**:
- Set 1 & Set 2 pakai database terpisah (mariadb vs mysql, different volume)
- Jangan khawatir, update Set 1 tidak akan affect Set 2 production
- Tapi backup Set 1 dulu jika ada data testing penting

**Container Image**:
- Pastikan `docker-compose.yml` reference image yang benar
- Build image baru dari Dockerfile di repo
- Jangan pakai image production yang lama

---

## 🚀 Quick Checklist

Before Update:
- [ ] Pull latest code dari repo
- [ ] Review perubahan: `git log`, `git diff`
- [ ] Backup Set 1 database (optional tapi recommended)
- [ ] Verify Set 2 production tetap running (monitor, jangan di-down!)

During Update:
- [ ] Build image baru
- [ ] Stop Set 1 containers
- [ ] Run migration & seeder
- [ ] Start Set 1 containers
- [ ] Verify semua containers running

After Update:
- [ ] Check logs (tidak ada error)
- [ ] Test API endpoints
- [ ] Verify database changes
- [ ] Monitor Set 2 production (tetap stable)

---

## 📞 Commands Summary

```bash
# 1. Backup
docker exec bpkad_db mysqldump -u root -ppassword db > backup.sql

# 2. Pull code
cd /repo && git pull origin main

# 3. Build image
docker build -t backend-app:latest .

# 4. Stop Set 1
docker-compose -f docker-compose.prod.yml stop

# 5. Migration
docker-compose -f docker-compose.prod.yml up -d bpkad_db && sleep 15
docker exec -it bpkad_app php artisan migrate --force
docker exec -it bpkad_app php artisan db:seed --force

# 6. Start Set 1
docker-compose -f docker-compose.prod.yml up -d

# 7. Verify
docker ps | grep bpkad_
curl http://localhost:9000/api/health
```

---

**Last Updated**: December 2, 2026  
**Repository**: mustaqinIshak/backend-company-profile-bpkad-donggala  
**Target**: Set 1 (Development/Testing) Update

