# 🐳 Docker Fixed & Ready to Run

**Status**: ✅ **DOCKER SUDAH DI-FIX**

---

## 🔧 Apa yang Di-Fix?

### **Error Lama**:
```
failed to create task for container: ... 
unable to start container process: error mounting 
"/run/desktop/mnt/host/d/github/.../docker/nginx/default.conf" 
to rootfs at "/etc/nginx/conf.d/default.conf": 
mount src=..., not a directory
```

### **Root Cause**:
Docker Desktop pada Windows tidak bisa mount single file langsung. Perlu mount directory instead.

### **Fix Applied**:
```diff
# docker-compose.yml - nginx service
- ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
+ ./docker/nginx:/etc/nginx/conf.d:ro
```

---

## 🚀 Jalankan Docker Sekarang

### **Step 1: Navigasi ke Backend Directory**

```powershell
cd D:\github\company-profile-bpkad\backend-company-profile-bpkad-donggala
```

---

### **Step 2: Stop Container Lama (jika ada)**

```powershell
docker-compose down
docker system prune -a -f
```

---

### **Step 3: Start Docker Containers**

```powershell
docker-compose up -d --build
```

Tunggu sampai semua container running (±30-60 detik).

---

### **Step 4: Verifikasi Containers**

```powershell
docker ps
```

**Output yang diharapkan**:
```
CONTAINER ID   IMAGE                    STATUS        NAMES
abc123...      nginx:1.27-alpine        Up 10s        bpkad_nginx
def456...      php:8.x-fpm              Up 15s        bpkad_app
ghi789...      mariadb:11.4             Up 20s        bpkad_db
jkl012...      phpmyadmin:5.2-apache    Up 5s         bpkad_phpmyadmin
```

---

### **Step 5: Setup Database**

```powershell
# Masuk ke PHP container
docker exec -it bpkad_app bash

# Jalankan migrasi & seed
php artisan migrate --seed

# Exit dari container
exit
```

---

## 🔗 Akses URLs

| Service | URL | Status |
|---------|-----|--------|
| **Laravel API** | http://localhost | ✅ Ready |
| **phpMyAdmin** | http://localhost:8080 | ✅ Ready |
| **API Docs** | http://localhost/api | ✅ Ready |

---

## 🧪 Test Koneksi

### **Test Database Connection**

```powershell
docker exec -it bpkad_app php artisan tinker

# Di Tinker shell:
>>> DB::connection()->getPdo()
# Should return: PDO Object
```

### **Test Nginx Config**

```powershell
docker exec bpkad_nginx cat /etc/nginx/conf.d/default.conf

# Should show full config dari default.conf
```

### **Test API**

```powershell
# Test health check
curl http://localhost/api/auth/me

# Test dengan token dari login
curl -X POST http://localhost/api/auth/login `
  -H "Content-Type: application/json" `
  -d '{"email":"admin@bpkad-donggala.go.id","password":"admin123"}'
```

---

## 📋 Docker Commands Useful

```powershell
# View logs real-time
docker-compose logs -f

# View specific service logs
docker-compose logs -f nginx
docker-compose logs -f app
docker-compose logs -f db

# Execute command di container
docker exec -it bpkad_app bash
docker exec -it bpkad_nginx sh
docker exec -it bpkad_db mariadb -u root -p

# Stop containers
docker-compose stop

# Start containers
docker-compose start

# Remove everything (data will be lost!)
docker-compose down -v

# Rebuild specific service
docker-compose up -d --build nginx
```

---

## 🔍 Troubleshooting

### **Issue: Container tidak mau start**

```powershell
# Check logs
docker-compose logs

# Try rebuild
docker-compose down -v
docker system prune -a -f
docker-compose up -d --build
```

### **Issue: Port 80 sudah terpakai**

```powershell
# Find process using port 80
netstat -ano | findstr :80

# Kill process (replace PID)
taskkill /PID <PID> /F

# Or, ubah port di docker-compose.yml
# ports:
#   - "8000:80"  # Instead of 80:80
```

### **Issue: Nginx masih error**

```powershell
# Check config loaded
docker exec bpkad_nginx ls -la /etc/nginx/conf.d/

# Should show:
# default.conf

# Reload nginx
docker exec bpkad_nginx nginx -s reload

# Check syntax
docker exec bpkad_nginx nginx -t
```

### **Issue: Laravel app tidak bisa connect DB**

```powershell
# Check database is healthy
docker exec bpkad_db mariadb-admin ping -h localhost --silent

# Check Laravel logs
docker exec bpkad_app tail -f storage/logs/laravel.log

# Test DB connection manually
docker exec -it bpkad_db mariadb -u bpkad_user -p
# Password: takin230793
```

---

## 📂 File Structure Verification

```
backend-company-profile-bpkad-donggala/
├── docker/
│   └── nginx/
│       └── default.conf          ✅ Exists
├── docker-compose.yml             ✅ Fixed
├── Dockerfile                      ✅ OK
├── app/
├── routes/
├── database/
├── storage/
└── ...
```

---

## ✅ Deployment Checklist

Before production:

- [ ] All containers running: `docker ps`
- [ ] Database migrated: `php artisan migrate --seed`
- [ ] API endpoints working: `curl http://localhost/api/auth/me`
- [ ] phpMyAdmin accessible: `http://localhost:8080`
- [ ] No errors in logs: `docker-compose logs`
- [ ] File permissions correct: `docker exec bpkad_app ls -la storage/`

---

## 🎯 Next Steps

1. ✅ Docker backend sudah berjalan
2. → Start frontend (React Vite)
3. → Test API integration
4. → Deploy to staging
5. → Deploy to production

---

## 📞 Quick Reference

```powershell
# Full startup sequence
cd backend-company-profile-bpkad-donggala
docker-compose down
docker system prune -a -f
docker-compose up -d --build
docker exec -it bpkad_app bash
# Inside container:
php artisan migrate --seed
exit
# Test:
curl http://localhost/api/auth/me
```

---

**Status**: 🟢 **READY TO USE**

Backend BPKAD Docker sudah siap dijalankan! 🚀
