# 📋 Panduan Update Backend di Docker Production Server

Dokumen ini menjelaskan prosedur lengkap untuk mengupdate backend aplikasi BPKAD yang sudah berjalan di server production dengan menggunakan Docker.

---

untuk update backend code saja:
docker compose -f docker-compose.prod.yml stop app
docker rm bpkad_app
docker compose -f docker-compose.prod.yml up -d --build app
sleep 15
# 1. Clear semua cache
docker exec -it bpkad_app php artisan cache:clear
docker exec -it bpkad_app php artisan config:clear
docker exec -it bpkad_app php artisan route:clear

# 2. Rebuild cache
docker exec -it bpkad_app php artisan config:cache
docker exec -it bpkad_app php artisan route:cache

# 3. Verify routes ada
docker exec -it bpkad_app php artisan route:list | grep login

# 4. Restart app container
docker compose -f docker-compose.prod.yml restart app

# 5. Wait & test lagi
sleep 10

# Access tinker (database testing)
docker exec -it bpkad_app php artisan tinker

# Test 1: Check database connection
DB::connection()->getPdo();

# Test 2: Count rows di table
DB::table('admins')->count();
DB::table('permissions')->count();
DB::table('roles')->count();

# Test 3: List some data
DB::table('bidangs')->get();

# Test 4: Check new table structure (dari migration baru)
Schema::getColumns('kegiatans');
Schema::getColumns('subkegiatans');

# Test 5: Exit tinker
exit

untuk migrate dan seeder baru ingin di jalankan di server

# 1. Stop & remove old container
docker compose -f docker-compose.prod.yml stop app
docker rm bpkad_app

# 2. Build & start dengan --build (force rebuild)
docker compose -f docker-compose.prod.yml up -d --build app

# 3. Wait & verify
sleep 15
docker ps | grep bpkad_app | grep -v bpkad_app_2

# 4. Check volumes (apakah ada yang override files terbaru?)
docker inspect bpkad_app | grep -A 20 "Mounts"

# Lihat full docker-compose.prod.yml volumes section
cat docker-compose.prod.yml | grep -A 30 "volumes:"

# STEP 5.3: Run MIGRATION (dengan code terbaru)
docker exec -it bpkad_app php artisan migrate --force

# STEP 5.4: Run SEEDER
docker exec -it bpkad_app php artisan db:seed --force



## 🎯 Ringkasan

Untuk update backend di production server:
1. **SSH ke server production**
2. **Navigasi ke project directory**
3. **Pull latest code dari git**
4. **Update environment jika diperlukan**
5. **Rebuild & restart containers**
6. **Jalankan database migrations (jika ada)**
7. **Verifikasi aplikasi berjalan normal**

---

## 📋 Prasyarat

- SSH access ke production server
- Git installed di server
- Docker & Docker Compose installed
- User dengan sudo privileges (atau user yang sudah dalam docker group)
- .env file sudah di-configure dengan production settings

---

## 🔄 Prosedur Langkah Demi Langkah

### **Step 1: SSH ke Server Production**

```bash
# Dari local machine
ssh user@production-server-ip

# Contoh:
ssh root@185.xxx.xxx.xxx
# atau
ssh ubuntu@api.bpkad-donggala.go.id
```

---

### **Step 2: Navigasi ke Project Directory**

```bash
# Pindah ke direktori project (sesuaikan dengan lokasi di server Anda)
cd /opt/bpkad-api
# atau
cd /var/www/bpkad-api
# atau lokasi lain yang sudah dikonfigurasi

# Verifikasi lokasi dengan melihat struktur project
ls -la
# Output: Dockerfile, docker-compose.yml, docker-compose.prod.yml, app/, routes/, etc.
```

---

### **Step 3: Backup Database (REKOMENDASI SEBELUM UPDATE)**

Sangat DISARANKAN backup database sebelum melakukan update, terutama jika ada database migrations:

```bash
# Backup database ke file
docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD $DB_DATABASE > backup_$(date +%Y%m%d_%H%M%S).sql

# Simpan backup di local atau cloud storage untuk keamanan
# Contoh: scp backup_*.sql local_machine:/backup/
```

---

### **Step 4: Pull Latest Code dari Repository**

```bash
# Jangan lupa cek branch mana yang digunakan
git branch
# Jika perlu, switch ke branch production
git checkout main  # atau branch production Anda

# Pull latest changes
git pull origin main

# Verifikasi changelog
git log --oneline -5
```

**Output yang diharapkan:**
```
abc1234 (HEAD -> main) Fitur baru: upload file support
def5678 Fix: Permission issue on staff API
ghi9012 Chore: Update dependencies
...
```

---

### **Step 5: Verifikasi Environment & Build Files**

```bash
# Pastikan .env file ada dan sudah di-setup dengan production values
cat .env | grep APP_ENV
# Output: APP_ENV=production

cat .env | grep DB_
# Output: DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD sudah diset

# Verifikasi Dockerfile ada
ls -la Dockerfile

# Verifikasi docker-compose files ada
ls -la docker-compose.yml docker-compose.prod.yml
```

---

### **Step 6: Hentikan & Bersihkan Container Lama**

```bash
# Hentikan semua container
docker-compose -f docker-compose.yml -f docker-compose.prod.yml down

# (Opsional) Hapus unused images untuk menghemat space
docker system prune -a -f

# Verifikasi container sudah stop
docker ps
# Output: harus kosong atau tidak ada container bpkad_*
```

**⚠️ PENTING:** 
- Data di volumes (`db_data`, `storage_public`, dll) **TIDAK akan dihapus** oleh perintah `down` (hanya container yang dihapus)
- File di storage tetap aman

---

### **Step 7: Build & Start Containers Baru**

```bash
# Build image baru & jalankan containers dengan production config
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build

# Tunggu ~30-60 detik sampai semua services ready
sleep 30

# Verifikasi semua containers running
docker ps
```

**Output yang diharapkan:**
```
CONTAINER ID   IMAGE              COMMAND                  STATUS         NAMES
abc123...      bpkad:latest       "php-fpm"                Up 10s         bpkad_app
def456...      nginx:1.27-alpine  "nginx -g daemon off"    Up 15s         bpkad_nginx
ghi789...      mariadb:11.4       "mariadb"                Up 20s         bpkad_db
jkl012...      cloudflare/...     "tunnel run"             Up 5s          bpkad_cloudflared
```

---

### **Step 8: Cek Logs untuk Memastikan Tidak Ada Error**

```bash
# Lihat logs real-time (tekan Ctrl+C untuk keluar)
docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs -f

# Atau lihat logs spesifik per service
docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs app
docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs nginx
docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs db
```

**Hal yang harus dipastikan:**
- ✅ Tidak ada error dalam PHP app logs
- ✅ Tidak ada error dalam Nginx logs
- ✅ Database sudah healthy (mariadb health check passed)
- ⚠️ Warning tentang permissions bisa diabaikan

---

### **Step 9: Jalankan Database Migrations (Jika Ada)**

Jika ada database schema changes (ada file migration baru):

```bash
# Masuk ke container PHP
docker exec -it bpkad_app bash

# Di dalam container, jalankan migrations
php artisan migrate

# (Opsional) Jika ada seeders baru, jalankan juga
php artisan db:seed

# Clear cache untuk memastikan config terbaru dimuat
php artisan config:clear
php artisan route:clear
php artisan cache:clear

# Exit dari container
exit
```

**Output yang diharapkan:**
```
Migrating: 2024_12_01_000000_create_new_table
Migrated:  2024_12_01_000000_create_new_table (XXms)
Database seeding completed successfully.
```

---

### **Step 10: Verifikasi Aplikasi Berjalan Normal**

#### **A. Cek Health Check API**

```bash
# Test endpoint yang tidak memerlukan auth
curl http://localhost/api/auth/me -v

# Jika error 401 (Unauthorized) = OK (expected karena tidak ada token)
# Jika error 500 (Internal Server Error) = Ada masalah
```

#### **B. Test Login Endpoint**

```bash
# Test login dengan credentials default
curl -X POST http://localhost/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@bpkad-donggala.go.id","password":"admin123"}'

# Jika berhasil akan return token
# Jika error 401 = credentials salah atau user tidak ada
# Jika error 500 = error di backend
```

#### **C. Cek Database Connection**

```bash
# Verifikasi database sudah healthy
docker exec bpkad_db healthcheck.sh --connect --innodb_initialized

# Output: healthy = OK
```

#### **D. Lihat Logs untuk Pesan Error**

```bash
# Cek Laravel application logs
docker exec bpkad_app tail -f storage/logs/laravel.log

# Press Ctrl+C untuk keluar
```

---

## ⚠️ Troubleshooting Update Backend

### **Issue 1: Error 500 "No application encryption key has been specified"**

**Penyebab:** Laravel cache masih mencatat kunci lama yang tidak valid

**Solusi:**
```bash
docker exec bpkad_app php artisan config:clear
docker exec bpkad_app php artisan config:cache

# Jika masih error, restart container app
docker-compose restart app
```

---

### **Issue 2: Error 405 Method Not Allowed / 429 Too Many Requests**

**Penyebab:** Redirect loop antara Cloudflare & Nginx (HTTPS/HTTP mismatch)

**Solusi:**
1. **Verifikasi SSL di Cloudflare Dashboard:**
   - Buka SSL/TLS → Overview
   - Pastikan mode: **Full** atau **Full (strict)** (bukan Flexible)

2. **Pastikan .env sudah benar:**
   ```bash
   # Di .env file
   APP_URL=https://api.bpkad-donggala.go.id
   SANCTUM_STATEFUL_DOMAINS=api.bpkad-donggala.go.id
   ```

3. **Pastikan AppServiceProvider sudah force HTTPS:**
   ```php
   // app/Providers/AppServiceProvider.php
   use Illuminate\Support\Facades\URL;

   if (env('APP_ENV') === 'production') {
       URL::forceScheme('https');
   }
   ```

4. **Reload cache:**
   ```bash
   docker exec bpkad_app php artisan config:clear
   docker exec bpkad_app php artisan route:clear
   docker exec bpkad_app php artisan cache:clear
   ```

---

### **Issue 3: Container Error Saat Start: "port 80 already in use"**

**Penyebab:** Ada proses lain yang menggunakan port 80

**Solusi:**
```bash
# Cari proses yang pakai port 80
lsof -i :80  # Jika lsof tersedia
# atau
ss -tlnp | grep :80

# Kill proses tersebut (ganti PID sesuai output)
kill -9 <PID>

# Atau ubah port di docker-compose.yml
# ports:
#   - "8000:80"  # Gunakan port 8000 instead
```

---

### **Issue 4: Database Healthcheck Timeout**

**Penyebab:** Database masih booting atau corrupt

**Solusi:**
```bash
# Lihat logs database
docker logs bpkad_db

# Cek status database
docker exec bpkad_db mariadb-admin ping -h localhost

# Jika error, coba rebuild volume
# ⚠️ HATI-HATI: Ini akan menghapus data!
docker-compose down -v
docker-compose up -d --build
# Kemudian jalankan migrate & seed kembali
```

---

### **Issue 5: Nginx Config Error**

**Penyebab:** Ada perubahan di nginx config file

**Solusi:**
```bash
# Verifikasi config file di mount
docker exec bpkad_nginx cat /etc/nginx/conf.d/default.conf

# Test syntax
docker exec bpkad_nginx nginx -t

# Reload nginx
docker exec bpkad_nginx nginx -s reload

# Atau restart container
docker-compose restart nginx
```

---

### **Issue 6: Permission Denied di Storage**

**Penyebab:** File permissions tidak sesuai dengan user container

**Solusi:**
```bash
# Fix file permissions
docker exec bpkad_app chown -R 1000:1000 /var/www/html/storage
docker exec bpkad_app chmod -R 775 /var/www/html/storage

# Verify
docker exec bpkad_app ls -la /var/www/html/storage
```

---

## 🔄 Rollback ke Versi Lama (Jika Update Gagal)

Jika update menyebabkan aplikasi tidak berjalan normal:

```bash
# Lihat git history
git log --oneline -10

# Kembali ke commit sebelumnya
git reset --hard <commit-hash>
# Contoh: git reset --hard abc1234

# Atau kembali ke branch sebelumnya
git checkout origin/main~1

# Rebuild & restart containers
docker-compose -f docker-compose.yml -f docker-compose.prod.yml down
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build

# Jalankan migrations rollback jika diperlukan
docker exec bpkad_app php artisan migrate:rollback

# Verifikasi aplikasi berjalan normal
curl http://localhost/api/auth/me
```

---

## 📊 Monitoring Aplikasi Setelah Update

### **A. Real-time Logs Monitoring**

```bash
# Monitor semua containers
docker-compose logs -f

# Monitor hanya app container
docker-compose logs -f app

# Monitor hanya nginx
docker-compose logs -f nginx

# Monitor hanya database
docker-compose logs -f db

# Stop monitoring: Ctrl+C
```

---

### **B. Check Container Health**

```bash
# Lihat status semua containers
docker ps

# Lihat container yang error
docker ps -a

# Lihat stats (CPU, memory usage)
docker stats
```

---

### **C. Check Database Connection**

```bash
# Test database connection
docker exec bpkad_db mariadb -u root -p$DB_ROOT_PASSWORD -e "SELECT 1"

# Lihat list tables
docker exec bpkad_db mariadb -u root -p$DB_ROOT_PASSWORD $DB_DATABASE -e "SHOW TABLES"
```

---

### **D. Monitor File Storage**

```bash
# Lihat ukuran storage
docker exec bpkad_app du -sh /var/www/html/storage/*

# Lihat recent logs
docker exec bpkad_app tail -n 100 storage/logs/laravel.log

# Lihat recent uploads
docker exec bpkad_app ls -lah storage/app/public/
```

---

## ✅ Verification Checklist Setelah Update

Pastikan semua poin ini OK sebelum mendeklarasikan update sukses:

- [ ] Semua containers running: `docker ps` menunjukkan 4 containers (app, nginx, db, cloudflared)
- [ ] Database healthy: `docker exec bpkad_db healthcheck.sh` return healthy
- [ ] API accessible: `curl http://localhost/api/auth/me` return 401 (OK, karena no token)
- [ ] Login works: Test login dengan valid credentials
- [ ] Nginx working: `docker exec bpkad_nginx nginx -t` show "test successful"
- [ ] Logs clean: `docker-compose logs` tidak menunjukkan error critical
- [ ] Storage writable: `docker exec bpkad_app touch /var/www/html/storage/test.txt` berhasil
- [ ] No permission errors: Check `storage/logs/laravel.log` tidak ada permission denied
- [ ] Database accessible: `docker exec bpkad_db mariadb -u root -p$DB_ROOT_PASSWORD -e "SELECT 1"` works
- [ ] All migrations ran: `docker exec bpkad_app php artisan migrate:status` show all As/Y
- [ ] Cloudflare tunnel connected: Check tunnel logs `docker logs bpkad_cloudflared`

---

## 🚀 Automated Update Script (Optional)

Jika Anda melakukan update berkali-kali, berikut adalah script automation:

**Buat file:** `/opt/update_backend.sh`

```bash
#!/bin/bash

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Directory
PROJECT_DIR="/opt/bpkad-api"

echo -e "${YELLOW}=== Backend Update Script ===${NC}"

# Step 1: Navigate to project
cd $PROJECT_DIR || { echo "Project directory not found!"; exit 1; }

# Step 2: Pull latest code
echo -e "${YELLOW}[1/7] Pulling latest code...${NC}"
git pull origin main || { echo "Git pull failed!"; exit 1; }

# Step 3: Stop containers
echo -e "${YELLOW}[2/7] Stopping containers...${NC}"
docker-compose -f docker-compose.yml -f docker-compose.prod.yml down

# Step 4: Build & start
echo -e "${YELLOW}[3/7] Building & starting containers...${NC}"
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build

# Step 5: Wait for services
echo -e "${YELLOW}[4/7] Waiting for services to be ready...${NC}"
sleep 30

# Step 6: Run migrations
echo -e "${YELLOW}[5/7] Running migrations...${NC}"
docker exec bpkad_app php artisan migrate || true

# Step 7: Clear cache
echo -e "${YELLOW}[6/7] Clearing cache...${NC}"
docker exec bpkad_app php artisan config:clear
docker exec bpkad_app php artisan route:clear
docker exec bpkad_app php artisan cache:clear

# Step 8: Verify
echo -e "${YELLOW}[7/7] Verifying...${NC}"
if [ "$(docker ps --filter name=bpkad_app -q)" ]; then
    echo -e "${GREEN}✓ Update completed successfully!${NC}"
    echo -e "${GREEN}✓ All containers running${NC}"
else
    echo -e "${RED}✗ Update failed! Check logs with: docker-compose logs${NC}"
    exit 1
fi
```

**Jalankan script:**
```bash
chmod +x /opt/update_backend.sh
./update_backend.sh
```

---

## 📞 Quick Reference Commands

```bash
# Navigate to project
cd /opt/bpkad-api

# View logs
docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs -f

# View specific service logs
docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs app

# Execute command in container
docker exec -it bpkad_app bash

# Run migrations
docker exec bpkad_app php artisan migrate

# Clear cache
docker exec bpkad_app php artisan config:clear
docker exec bpkad_app php artisan route:clear
docker exec bpkad_app php artisan cache:clear

# Restart containers
docker-compose restart

# Stop containers
docker-compose -f docker-compose.yml -f docker-compose.prod.yml down

# Start containers
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d

# Backup database
docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD $DB_DATABASE > backup_$(date +%Y%m%d_%H%M%S).sql

# Check container status
docker ps

# Check container logs
docker logs bpkad_app

# View volume data
docker volume ls
docker volume inspect bpkad_db_data
```

---

## 📖 Referensi Lainnya

- [DEPLOYMENT_VIA_DOCKER.md](./DEPLOYMENT_VIA_DOCKER.md) - Setup awal Docker di production
- [DOCKER_COMPOSE_ANALYSIS.md](./DOCKER_COMPOSE_ANALYSIS.md) - Detail konfigurasi docker-compose
- [DEPLOYMENT.md](./DEPLOYMENT.md) - Deployment tanpa Docker (traditional setup)
- [DOCKER_RUN_INSTRUCTIONS.md](./DOCKER_RUN_INSTRUCTIONS.md) - Cara menjalankan Docker locally
- [docker-compose.prod.yml](./docker-compose.prod.yml) - Production Docker config

---

## 🎯 Kesimpulan

Update backend di production sudah relatif straightforward dengan Docker:

1. ✅ Pull latest code
2. ✅ Stop old containers
3. ✅ Build & start new containers
4. ✅ Run migrations jika ada
5. ✅ Verify aplikasi berjalan normal

Pastikan selalu backup database sebelum update dan monitoring logs setelah update untuk memastikan tidak ada error.

**Happy updating! 🚀**

---

**Last Updated:** 2024-12-02
**Author:** Copilot
**Repository:** mustaqinIshak/backend-company-profile-bpkad-donggala
