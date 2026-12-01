# 🐳 Docker Quick Start - BPKAD Backend

**Status**: ✅ Docker sudah di-fix

---

## 🚀 Langkah-Langkah Menjalankan Docker

### **Step 1: Stop Container yang Lama**

```powershell
cd D:\github\company-profile-bpkad\backend-company-profile-bpkad-donggala

# Stop semua container
docker-compose down

# Hapus semua volume (opsional, untuk fresh start)
docker-compose down -v
```

---

### **Step 2: Bersihkan System (Optional tapi Recommended)**

```powershell
# Hapus unused images dan containers
docker system prune -a -f
```

---

### **Step 3: Start Docker Containers**

```powershell
# Buat dan jalankan containers
docker-compose up -d --build
```

---

### **Step 4: Verifikasi Containers Berjalan**

```powershell
# Lihat status semua container
docker ps

# Output yang diharapkan:
# CONTAINER ID   IMAGE              STATUS
# xxx            nginx:1.27-alpine  Up X seconds
# xxx            php:8.x-fpm        Up X seconds
# xxx            mariadb:11.4       Up X seconds
# xxx            phpmyadmin:5.2     Up X seconds
```

---

### **Step 5: Jalankan Migrasi Database**

```powershell
# Masuk ke container PHP
docker exec -it bpkad_app bash

# Di dalam container, jalankan:
php artisan migrate --seed
```

---

## 🔗 Akses URLs

| Service | URL | Credentials |
|---------|-----|-------------|
| **Laravel API** | http://localhost | Sudah berjalan |
| **phpMyAdmin** | http://localhost:8080 | root / `takin230793` |
| **API Health Check** | http://localhost/api/auth/me | Memerlukan token |

---

## 📋 Test Koneksi Database

```powershell
# Check PHP container
docker exec -it bpkad_app php -v

# Test database connection
docker exec -it bpkad_app php artisan tinker

# Di Tinker shell:
>>> DB::connection()->getPdo()
# Jika berhasil akan return object PDO
```

---

## 🔍 Troubleshooting

### **Container tidak jalan**

```powershell
# Lihat error details
docker-compose logs

# Lihat error spesifik per service
docker-compose logs app
docker-compose logs nginx
docker-compose logs db
```

### **Port sudah terpakai**

```powershell
# Cari process yang pakai port 80
netstat -ano | findstr :80

# Kill process (ganti PID sesuai output)
taskkill /PID <PID> /F
```

### **Nginx masih error**

```powershell
# Verify config loaded
docker exec bpkad_nginx cat /etc/nginx/conf.d/default.conf

# Reload nginx
docker exec bpkad_nginx nginx -s reload
```

---

## 📂 Project Structure

```
backend-company-profile-bpkad-donggala/
├── docker/
│   └── nginx/
│       └── default.conf          ✅ Fixed
├── docker-compose.yml             ✅ Fixed
├── Dockerfile                      ✅ OK
├── app/
├── routes/
├── database/
└── ...
```

---

## ✅ Verifikasi Lengkap

```powershell
# 1. Check all containers running
docker ps

# 2. Check logs
docker-compose logs -f

# 3. Test Laravel API
curl http://localhost/api/auth/me

# 4. Check database
docker exec -it bpkad_db mariadb -u root -p
# Password: takin230793

# 5. PhpMyAdmin
# Browser: http://localhost:8080
```

---

## 🎯 Done!

Sekarang backend BPKAD sudah berjalan di Docker! 🚀

**Next Steps**:
1. Test API endpoints
2. Run frontend
3. Deploy to staging/production

---

**Questions?** Lihat DOCKER_FIX_GUIDE.md untuk troubleshooting lebih detail.
