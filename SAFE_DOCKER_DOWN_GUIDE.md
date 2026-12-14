# 🛡️ SAFE Docker-Compose Down Guide - Dual Container Environment

**Status**: Production Environment with 2 Separate Docker Container Sets  
**Created**: December 2024  
**Risk Level**: ⚠️ HIGH (database loss possible if wrong procedure)

---

## 📋 Situasi Anda Saat Ini

Anda memiliki **2 set Docker containers yang berjalan bersamaan**:

### 📍 SET 1 (Original - 6 minggu lalu) - LIKELY OBSOLETE
```
Container Name          Image                    Status              Ports
─────────────────────────────────────────────────────────────────────────
bpkad_app               bpkad-api-app            Up 5 days           9000/tcp
bpkad_db                mariadb:11.4             Up 5 days           3306/tcp ✓ HEALTHY
bpkad_nginx             nginx:1.27-alpine        Up 5 days           0.0.0.0:80→80
bpkad_cloudflared       cloudflare/cloudflared   Up 5 days           
```

**Analysis**:
- Created 6 weeks ago, running 5 days → Probably not needed anymore
- **SAFE to down** (tapi jangan lupa backup!)

---

### 📍 SET 2 (Production - 42 jam lalu) - ACTIVE & CURRENT
```
Container Name          Image                    Status              Ports
─────────────────────────────────────────────────────────────────────────
bpkad_app_2             backend-app              Up 40 hours         9000/tcp
bpkad_mysql_2           mysql:8.0                Up 42 hours         3306/tcp ✓ HEALTHY
bpkad_nginx_2           nginx:1.27-alpine        Up 42 hours         0.0.0.0:8081→80
bpkad_cloudflared_2     cloudflare/cloudflared   Up 42 hours         
bpkad_redis_2           redis:7-alpine           Up 42 hours         6379/tcp ✓ HEALTHY
bpkad_adminer_2         adminer:latest           Up 5 days           0.0.0.0:8082→8080
```

**Analysis**:
- Created 42 hours ago (BARU!) → This is your PRODUCTION environment
- More services (redis, adminer) → More comprehensive setup
- **⚠️ CAREFUL** if you want to down this (uptime impact!)

---

## ❓ Apakah Aman Jalankan `docker-compose down`?

### JAWAB: **TERGANTUNG!** Hati-hati dengan ini:

#### ⚠️ RISK 1: Bisa down yang SALAH
- Jika working directory berbeda, bisa hapus Set 2 instead of Set 1!
- **Verifikasi dulu** mana containers yang akan di-down

#### ⚠️ RISK 2: Data Bisa HILANG
- Jika pakai flag `-v` → **VOLUMES DIHAPUS!** DATABASE HILANG!
- **JANGAN PERNAH** pakai `docker-compose down -v`

#### ⚠️ RISK 3: Production Downtime
- Set 2 sedang ACTIVE melayani traffic
- Jika down saat ada traffic → **Users dapat error 503**
- **Schedule di low-traffic time**

#### ✅ SAFE jika:
- ✅ Sudah **BACKUP database dulu**
- ✅ **Verifikasi persis** mana containers yang akan di-down
- ✅ **Downtime planned** & users informed
- ✅ **JANGAN pakai** flag `-v`
- ✅ **Monitor** setelah containers stop

---

## 🎯 QUICK DECISION TREE

```
START HERE
   │
   ├─ Ingin DOWN SET 1 (original, 6 minggu lalu)?
   │  │
   │  ├─ YA  → Lanjut ke STEP 1A (SAFE)
   │  └─ TIDAK
   │
   └─ Ingin DOWN SET 2 (production, 42 jam lalu)?
      │
      ├─ YA  → Lanjut ke STEP 1B (CAREFUL! Backup WAJIB!)
      └─ TIDAK → End (Jangan jalankan down)

STEP 1A/1B: BACKUP DATABASE (WAJIB!)
   │
   ├─ Backup sukses? (file ada, size > 0)
   │  │
   │  ├─ YA  → Lanjut ke STEP 2 (VERIFY)
   │  └─ TIDAK → Fix backup, jangan lanjut!

STEP 2: VERIFY CONTAINERS
   │
   ├─ Container list sesuai dengan yang ingin di-down?
   │  │
   │  ├─ YA  → Lanjut ke STEP 3 (STOP)
   │  └─ TIDAK → Cancel! Jangan lanjut!

STEP 3: STOP CONTAINERS
   │
   ├─ Containers berhasil stop?
   │  │
   │  ├─ YA  → Lanjut ke STEP 4 (DOWN)
   │  └─ TIDAK → Fix issues, jangan lanjut!

STEP 4: DOWN CONTAINERS
   │
   ├─ DOWN sukses? (containers fully removed, volumes tetap)
   │  │
   │  ├─ YA  → SUCCESS! Containers removed, data aman!
   │  └─ TIDAK → RESTORE dari backup (see STEP 5)

STEP 5: IF SOMETHING WRONG
   │
   └─ Bring containers back up & restore from backup
```

---

## 🛡️ SAFE PROCEDURE: Langkah-Langkah AMAN

### STEP 1: BACKUP DATABASE (WAJIB!)

#### Jika DOWN SET 1 (mariadb):

```bash
# Create backup
docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD \
  $DB_DATABASE > backup_set1_$(date +%Y%m%d_%H%M%S).sql

# Verify file created with size > 0
ls -lh backup_set1_*.sql
```

**Expected output**:
```
-rw-r--r-- 1 root root 2.3M Dec  2 10:30 backup_set1_20241202_103045.sql
```

#### Jika DOWN SET 2 (mysql):

```bash
# Create backup
docker exec bpkad_mysql_2 mysqldump -u root -p$DB_ROOT_PASSWORD \
  $DB_DATABASE > backup_set2_$(date +%Y%m%d_%H%M%S).sql

# Verify file created with size > 0
ls -lh backup_set2_*.sql
```

**Expected output**:
```
-rw-r--r-- 1 root root 1.8M Dec  2 10:35 backup_set2_20241202_103534.sql
```

**⚠️ JANGAN LANJUT JIKA BACKUP GAGAL!**

---

### STEP 2: VERIFY CONTAINERS YANG AKAN DI-DOWN

#### Navigate ke correct directory:

```bash
# Jika down SET 1 (verify dari /opt/bpkad-api atau directory awal)
cd /opt/bpkad-api

# OR

# Jika down SET 2 (verify dari directory production)
cd /path/ke/docker-compose.prod.yml
```

#### Preview containers yang akan di-down:

```bash
# Check which docker-compose files you have
ls -la docker-compose*.yml

# Preview containers (DON'T ACTUALLY DOWN YET)
docker-compose -f docker-compose.yml -f docker-compose.prod.yml config | \
  grep "container_name:"
```

**Expected output untuk SET 1**:
```
container_name: bpkad_app
container_name: bpkad_nginx
container_name: bpkad_db
container_name: bpkad_cloudflared
```

**Expected output untuk SET 2**:
```
container_name: bpkad_app_2
container_name: bpkad_nginx_2
container_name: bpkad_mysql_2
container_name: bpkad_cloudflared_2
container_name: bpkad_redis_2
container_name: bpkad_adminer_2
```

**✅ VERIFY ini adalah containers yang ingin di-down!**

---

### STEP 3: STOP CONTAINERS (GRACEFULLY)

```bash
# JANGAN langsung "down", stop dulu (graceful shutdown)
docker-compose -f docker-compose.yml -f docker-compose.prod.yml stop

# Wait 10 seconds untuk containers bersih shut down
sleep 10

# Verify containers stopped (tapi belum removed)
docker ps | grep bpkad
# Output: (should be empty - no containers listed)

# Verify volumes still there (data aman!)
docker volume ls | grep bpkad
# Output: 
# DRIVER    VOLUME NAME
# local     bpkad_db_data
# local     bpkad_storage_public
# local     bpkad_storage_logs
# local     bpkad_storage_framework
```

**✅ Jika containers stop & volumes still ada, lanjut ke STEP 4**

---

### STEP 4: DOWN CONTAINERS (REMOVE CONTAINERS ONLY, KEEP VOLUMES)

⚠️ **PENTING**: Jangan pakai flag `-v`! (itu hapus volumes = database hilang!)

```bash
# Down containers (SAFE - keep volumes)
docker-compose -f docker-compose.yml -f docker-compose.prod.yml down

# Output akan seperti:
# Stopping bpkad_app ... done
# Stopping bpkad_nginx ... done
# Stopping bpkad_db ... done
# Stopping bpkad_cloudflared ... done
# Removing bpkad_app ... done
# Removing bpkad_nginx ... done
# Removing bpkad_db ... done
# Removing bpkad_cloudflared ... done
# Removing network bpkad_default
```

#### Verify containers fully removed:

```bash
# Check containers fully removed
docker ps -a | grep bpkad
# Output: (should be empty - no containers)
```

#### CRITICAL: Verify volumes STILL THERE (data aman!):

```bash
# VERY IMPORTANT! Volumes harus masih ada!
docker volume ls | grep bpkad

# Expected output:
# DRIVER    VOLUME NAME
# local     bpkad_db_data
# local     bpkad_storage_public
# local     bpkad_storage_logs
# local     bpkad_storage_framework
```

**✅ SUCCESS! Containers removed, data safe in volumes!**

---

### STEP 5: IF SOMETHING WRONG - RESTORE FROM BACKUP

Jika ada error atau ingin restore data:

#### 1. Bring containers back up:

```bash
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d
```

#### 2. Wait untuk database siap:

```bash
sleep 30

# Verify database running
docker ps | grep mysql
# atau
docker ps | grep mariadb
```

#### 3. Restore dari backup:

```bash
# Jika restore SET 1 (mariadb):
docker exec -i bpkad_db mysql -u root -p$DB_ROOT_PASSWORD \
  $DB_DATABASE < backup_set1_*.sql

# Jika restore SET 2 (mysql):
docker exec -i bpkad_mysql_2 mysql -u root -p$DB_ROOT_PASSWORD \
  $DB_DATABASE < backup_set2_*.sql

# Verify restore sukses
docker logs bpkad_db  # atau bpkad_mysql_2
```

---

## ❌ JANGAN LAKUKAN INI!

### ❌ NEVER: Down tanpa backup
```bash
docker-compose down              # ⚠️ Data bisa hilang!
```

### ❌ NEVER: Down dengan -v flag
```bash
docker-compose down -v           # ⚠️ HAPUS VOLUMES! DATABASE HILANG!
```

### ❌ NEVER: Down tanpa verifikasi containers
```bash
cd /tmp && docker-compose down   # ⚠️ Bisa down yang salah!
```

### ❌ NEVER: Down saat peak hours (production traffic)
```bash
docker-compose down              # ⚠️ Users dapat 503 error!
```

### ❌ NEVER: Down 2 set sekaligus
```bash
cd /opt/bpkad-api && docker-compose down
cd /opt/backend-bpkad-donggala && docker-compose down
# ⚠️ Bisa cascade failure!
```

---

## ✅ UNTUK KASUS ANDA SPESIFIK

### 🎯 Rekomendasi:

#### 1️⃣ SET 1 (original, 6 minggu lalu) - SAFE TO DOWN

**Status**: Probably OBSOLETE (created 6 weeks ago, up 5 days)  
**Risk**: LOW (Set 2 masih jalan)  
**Action**: SAFE untuk di-down

**Procedure**:
```bash
# STEP 1: Backup (aman, tapi jangan lewat)
docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD \
  $DB_DATABASE > backup_set1_archive_$(date +%Y%m%d).sql

# Wait & verify
sleep 5
ls -lh backup_set1_*.sql

# STEP 2: Verify (before down)
docker-compose config | grep "container_name:"

# STEP 3: Stop gracefully
docker-compose stop
sleep 10

# STEP 4: Down (JANGAN PAKE -v!)
docker-compose down

# STEP 5: Verify success
docker ps | grep bpkad
docker volume ls | grep bpkad  # harus ada volumes!
```

**✅ Ini SAFE karena Set 2 masih jalan & melayani traffic**

---

#### 2️⃣ SET 2 (production, 42 hours lalu) - CAREFUL!

**Status**: ACTIVE & PRODUCTION (masih melayani traffic)  
**Risk**: HIGH (kalau salah, users kena downtime)  
**Action**: Hanya down jika maintenance/update diperlukan

**Procedure**:
```bash
# STEP 1: Backup (WAJIB!)
docker exec bpkad_mysql_2 mysqldump -u root \
  -p$DB_ROOT_PASSWORD $DB_DATABASE > \
  backup_set2_production_$(date +%Y%m%d).sql

# Wait & verify
sleep 5
ls -lh backup_set2_*.sql

# STEP 2: Verify (before down)
docker-compose -f docker-compose.yml \
  -f docker-compose.prod.yml config | grep "container_name:"

# STEP 3: Stop gracefully
docker-compose -f docker-compose.yml -f docker-compose.prod.yml stop
sleep 10

# STEP 4: Down (JANGAN PAKE -v!)
docker-compose -f docker-compose.yml -f docker-compose.prod.yml down

# STEP 5: Verify success
docker ps | grep bpkad
docker volume ls | grep bpkad  # harus ada volumes!
```

**⚠️ Hanya lakukan jika downtime OK! Schedule di low-traffic time!**

---

## 📊 PRE-FLIGHT CHECKLIST

Sebelum jalankan `docker-compose down`:

### Database Backup
- [ ] Sudah backup database (file ada & size > 0)
- [ ] Sudah verify backup file readable
- [ ] Sudah test restore (optional, tapi recommended)

### Container Verification
- [ ] Sudah verify mana containers yang akan di-down
- [ ] Sudah confirm ini bukan production yang dipakai sekarang
- [ ] Sudah verify correct docker-compose files

### Team Coordination
- [ ] Sudah inform team bahwa downtime akan terjadi
- [ ] Sudah schedule di low-traffic time (malam/early morning)
- [ ] Sudah prepare rollback plan (restore dari backup)
- [ ] Sudah inform person-on-call

### During Execution
- [ ] Navigate ke **correct directory** sebelum down
- [ ] Jalankan `docker-compose stop` dulu (graceful)
- [ ] Verify containers stopped
- [ ] Jalankan `docker-compose down` (**TANPA -v!**)
- [ ] Verify containers removed tapi volumes masih ada

### After Execution
- [ ] Verify containers fully removed (`docker ps -a`)
- [ ] Verify volumes still there (`docker volume ls`)
- [ ] Check logs untuk errors
- [ ] Monitor Set 2 masih jalan dengan baik
- [ ] Update team bahwa process selesai

---

## 🚨 TROUBLESHOOTING

### Problem: "docker-compose: command not found"
**Solution**: 
```bash
# Check if installed
docker compose version  # (newer version)
# atau
docker-compose --version  # (older version)

# If using new syntax:
docker compose -f docker-compose.yml down
# If using old syntax:
docker-compose -f docker-compose.yml down
```

---

### Problem: "Can't get backup - mysqldump not found"
**Solution**:
```bash
# Try dengan mysql command saja
docker exec bpkad_db mysql -u root -p$DB_ROOT_PASSWORD \
  -e "SELECT VERSION();"

# If error, check container name
docker ps | grep mysql
docker ps | grep mariadb
```

---

### Problem: "volumes tidak ada setelah down"
**Solution**: ⚠️ **BAHAYA! Volumes dihapus!**
```bash
# Check if volumes still exist
docker volume ls | grep bpkad

# If NO volumes listed:
# 1. STOP! Don't do anything else
# 2. Restore dari backup IMMEDIATELY
# 3. Bring containers back up
docker-compose up -d
sleep 30
docker exec -i bpkad_db mysql -u root -p$DB_ROOT_PASSWORD \
  $DB_DATABASE < backup_set1_*.sql
```

---

### Problem: "Down failed - containers still running"
**Solution**:
```bash
# Force stop containers
docker stop bpkad_app bpkad_db bpkad_nginx bpkad_cloudflared

# Wait & verify
sleep 10
docker ps | grep bpkad

# Try down again
docker-compose down
```

---

## 📞 GETTING HELP

Jika masih ragu atau ada error yang tidak jelas:

1. **Stop!** Jangan lanjut jika tidak 100% sure
2. **Backup** database dulu (always first!)
3. **Verify** mana containers yang akan di-down
4. **Ask for help** - better safe than sorry!

**Contact**:
- Team Lead
- DevOps Engineer
- Production Support

---

## 📝 SUMMARY

| Aspect | SET 1 (Original) | SET 2 (Production) |
|--------|------------------|-------------------|
| **Status** | Obsolete (6 weeks old) | Active (42 hours old) |
| **Risk Level** | ✅ LOW | ⚠️ HIGH |
| **Safe to Down?** | ✅ YES (backup first!) | ⚠️ CAREFUL (uptime impact) |
| **Backup Required?** | ✅ YES | ✅ YES (WAJIB!) |
| **Downtime OK?** | ✅ YES (not production) | ⚠️ SCHEDULE (low-traffic) |
| **Procedure Time** | ~5 minutes | ~10 minutes |

---

## 🎯 NEXT STEPS

1. **Decide**: Down SET 1 atau SET 2?
2. **Backup**: Follow STEP 1 (Backup Database)
3. **Verify**: Follow STEP 2 (Verify Containers)
4. **Stop**: Follow STEP 3 (Stop Containers)
5. **Down**: Follow STEP 4 (Down Containers)
6. **Verify**: Follow verification steps
7. **Monitor**: Watch logs & Set 2 (kalau down Set 1)

---

## 📚 Related Documentation

- `docker-compose.prod.yml` - Production compose file
- `setup-production.sh` - Production setup script
- `DOCKER_COMPOSE_COMPATIBILITY_CHECK.md` - Config compatibility
- `DOUBLE_DOCKER_CONTAINERS_ANALYSIS.md` - Detailed analysis

---

**Last Updated**: December 2024  
**Repository**: mustaqinIshak/backend-company-profile-bpkad-donggala  
**Maintainer**: DevOps Team

