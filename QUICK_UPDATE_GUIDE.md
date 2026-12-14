# ⚡ Quick Update Guide - Update Backend Dalam 5 Menit

**Untuk DevOps yang sudah familiar dengan Docker dan hanya butuh quick reference.**

---

## 🎯 Minimal Steps (Standard Update)

```bash
# 1. SSH & Navigate
ssh user@server
cd /opt/bpkad-api

# 2. Backup Database (CRITICAL!)
docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD $DB_DATABASE > backup_$(date +%Y%m%d_%H%M%S).sql

# 3. Pull & Update
git pull origin main
docker-compose -f docker-compose.yml -f docker-compose.prod.yml down
docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build

# 4. Wait & Run Migrations
sleep 30
docker exec bpkad_app php artisan migrate
docker exec bpkad_app php artisan config:clear
docker exec bpkad_app php artisan cache:clear

# 5. Verify
docker ps  # All 4 containers running?
curl http://localhost/api/auth/me  # 401? OK!
docker-compose logs app | head -20  # Any errors?
```

**Time:** 2-5 minutes (depending on build size)

---

## 🆘 If Error

### Quick Checks

```bash
# Check all containers
docker ps -a

# Check logs
docker-compose logs

# Check specific service
docker-compose logs app
docker-compose logs nginx
docker-compose logs db

# Check database health
docker exec bpkad_db healthcheck.sh --connect

# Access container
docker exec -it bpkad_app bash
# Inside: php artisan tinker
# >>> DB::connection()->getPdo()
```

### Common Issues & Fixes

| Issue | Fix |
|-------|-----|
| Error 500 | `docker exec bpkad_app php artisan config:clear` |
| Port conflict | `lsof -i :80; kill -9 <PID>` |
| DB not ready | Wait longer, check: `docker logs bpkad_db` |
| Permission denied | `docker exec -u root bpkad_app chown -R 1000:1000 /var/www/html/storage` |
| OOM (out of memory) | `docker stats` check usage |

### Rollback (If Critical Error)

```bash
# Go back to previous commit
git log --oneline
git reset --hard <commit-hash>

# Restart with old code
docker-compose down
docker-compose up -d --build

# Rollback DB if needed
docker exec bpkad_app php artisan migrate:rollback
```

---

## 📋 Pre-Update Checklist

- [ ] Backup created: `ls -lh backup_*.sql | tail -1`
- [ ] No critical users online (check if applicable)
- [ ] Internet connection stable (SSH not closing)
- [ ] Server disk space OK: `df -h /opt/bpkad-api`
- [ ] Database replicas synced (if applicable)

---

## ✅ Post-Update Checklist

- [ ] All 4 containers running: `docker ps | wc -l` = 5 (header + 4 containers)
- [ ] No crash loops: `docker ps` shows healthy status
- [ ] DB healthy: `docker exec bpkad_db healthcheck.sh --connect` = healthy
- [ ] Migrations complete: `docker exec bpkad_app php artisan migrate:status` = all As
- [ ] Logs clean: `docker-compose logs | grep -i error` = minimal/none
- [ ] API responsive: `curl http://localhost/api/auth/me` = 401 or 200
- [ ] No new error patterns in app log

---

## 🚨 Emergency Commands

```bash
# Full restart everything
docker-compose down -v
docker system prune -a -f
docker-compose up -d --build

# Force rebuild without cache
docker-compose down
docker system prune -a -f
docker-compose up -d --build --no-cache

# View real-time monitoring
watch -n 1 'docker ps; echo "---"; docker stats --no-stream'

# Full reset (WARNING: Loses all data!)
docker-compose down -v
rm -rf /mnt/ssd/docker-data/*  # or /var/lib/docker/*
docker-compose up -d --build
docker exec bpkad_app php artisan migrate --seed
```

---

## 📞 Useful One-Liners

```bash
# Quick health check
docker exec bpkad_app php artisan optimize && echo "✓ OK" || echo "✗ FAILED"

# View app logs last 50 lines
docker logs bpkad_app --tail 50 -f

# Monitor all container logs
docker-compose logs -f --tail 100

# Count containers running
docker ps | wc -l

# Check storage usage
du -sh /var/lib/docker/volumes/*

# Database size
docker exec bpkad_db mysql -u root -p$DB_ROOT_PASSWORD -e "SELECT table_name, ROUND(((data_length + index_length) / 1024 / 1024), 2) MB FROM information_schema.TABLES WHERE table_schema='$DB_DATABASE' ORDER BY MB DESC;"

# API endpoint test with token
TOKEN=$(curl -s -X POST http://localhost/api/auth/login -H "Content-Type: application/json" -d '{"email":"admin@bpkad-donggala.go.id","password":"admin123"}' | jq -r '.data.token')
curl -H "Authorization: Bearer $TOKEN" http://localhost/api/auth/me

# Restart single service
docker-compose restart app

# View environment variables in container
docker exec bpkad_app printenv | grep APP_

# Test PHP artisan
docker exec bpkad_app php artisan --version

# Run test suite
docker exec bpkad_app php artisan test
```

---

## 🔄 Update with Zero-Downtime (Advanced)

If you need to avoid any downtime:

```bash
# 1. Keep old containers running
docker-compose -f docker-compose.yml -f docker-compose.prod.yml ps

# 2. Build new image in background (before stopping)
docker-compose -f docker-compose.yml -f docker-compose.prod.yml build

# 3. Start new containers alongside old ones (need separate ports/names)
# This requires more complex setup - consult UPDATING_BACKEND_PRODUCTION.md

# 4. Switch traffic (via nginx config or DNS)
# This requires load balancer or DNS switching
```

**Note:** Standard update (5-10 minutes downtime) is usually acceptable for internal APIs.

---

## 📊 Monitoring After Update

```bash
# Real-time stats
docker stats

# Container status
watch docker ps

# Log monitoring
docker-compose logs -f app | head -100

# Performance check
docker exec bpkad_app php artisan optimize:clear
docker exec bpkad_app php artisan optimize
```

---

## 💾 Database Backup Commands

```bash
# Simple backup
docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD $DB_DATABASE > backup.sql

# Compressed backup
docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD $DB_DATABASE | gzip > backup_$(date +%Y%m%d).sql.gz

# Restore from backup
docker exec -i bpkad_db mysql -u root -p$DB_ROOT_PASSWORD $DB_DATABASE < backup.sql

# Scheduled backup (crontab)
# 0 2 * * 0 docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD $DB_DATABASE | gzip > /mnt/ssd/backups/backup_$(date +%Y%m%d).sql.gz
```

---

## 🔐 Security Reminders

- ✅ Always backup before major updates
- ✅ Update during low-traffic hours
- ✅ Monitor logs for security errors after update
- ✅ Check .env file not exposed: `curl http://localhost/.env` → should be 403/404
- ✅ Verify HTTPS redirect working: `curl -I http://localhost` → should redirect or return 200

---

## 📚 For More Details

- **Full guide:** [UPDATING_BACKEND_PRODUCTION.md](./UPDATING_BACKEND_PRODUCTION.md)
- **Documentation index:** [DOCUMENTATION_SUMMARY.md](./DOCUMENTATION_SUMMARY.md)
- **Docker analysis:** [DOCKER_COMPOSE_ANALYSIS.md](./DOCKER_COMPOSE_ANALYSIS.md)
- **Initial setup:** [DEPLOYMENT_VIA_DOCKER.md](./DEPLOYMENT_VIA_DOCKER.md)

---

**Last Updated:** 2024-12-02
**Repository:** mustaqinIshak/backend-company-profile-bpkad-donggala
