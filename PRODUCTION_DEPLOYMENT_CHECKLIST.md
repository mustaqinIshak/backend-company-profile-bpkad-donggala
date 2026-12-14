# ✅ Production Deployment Checklist

**Untuk setup backend BPKAD production dengan Docker di SSD Armbian server**

---

## 🎯 Pre-Deployment Requirements

### Hardware & Infrastructure
- [ ] Server is Armbian with sufficient disk space
- [ ] SSD mounted at `/mnt/ssd` with minimum 120GB free space
  ```bash
  df -h /mnt/ssd
  # Expected: /dev/xxx size > 120G
  ```
- [ ] Network connectivity from server to Cloudflare Tunnel
- [ ] SSH access to server as root or with sudo privileges

### Software Prerequisites
- [ ] Docker v24+ installed
  ```bash
  docker --version
  # Expected: Docker version 24.x or higher
  ```
- [ ] Docker Compose installed
  ```bash
  docker compose version
  # Expected: Docker Compose version 2.x or higher
  ```
- [ ] Git installed
  ```bash
  git --version
  ```

### Configuration Files Ready
- [ ] `setup-production.sh` present and executable
  ```bash
  ls -la setup-production.sh
  chmod +x setup-production.sh
  ```
- [ ] `docker-daemon-config.json` present
  ```bash
  ls -la docker-daemon-config.json
  ```
- [ ] `containerd-config.toml` present
  ```bash
  ls -la containerd-config.toml
  ```
- [ ] `docker-compose.yml` present
  ```bash
  ls -la docker-compose.yml
  ```
- [ ] `docker-compose.prod.yml` present
  ```bash
  ls -la docker-compose.prod.yml
  ```
- [ ] `.env.production` or `.env` template ready
  ```bash
  ls -la .env.production
  # or
  ls -la .env
  ```

---

## 🚀 Initial Setup Steps

### Step 1: Connect to Server
```bash
[ ] SSH to server
    ssh root@server-ip
    # or
    ssh user@server-ip && sudo -i

[ ] Navigate to project directory
    cd /opt/backend-bpkad-donggala
    # or your repository path

[ ] Verify all configuration files present
    ls -la setup-production.sh docker-daemon-config.json containerd-config.toml
```

### Step 2: Run Setup Script (First Time Only)
```bash
[ ] Make script executable
    chmod +x setup-production.sh

[ ] Run the setup script
    ./setup-production.sh
    
[ ] Script will:
    ✅ Verify Docker & Docker Compose
    ✅ Backup existing /etc/docker/daemon.json
    ✅ Copy docker-daemon-config.json to /etc/docker/daemon.json
    ✅ Copy containerd-config.toml to /etc/containerd/config.toml
    ✅ Create /mnt/ssd/docker directory
    ✅ Create /mnt/ssd/containerd directory
    ✅ Restart Docker & Containerd services
    ✅ Verify configuration

[ ] Wait for script to complete (should take 2-3 minutes)
```

### Step 3: Verify Setup Script Results
```bash
[ ] Verify Docker root directory
    docker info | grep "Docker Root Dir"
    # Expected output: Docker Root Dir: /mnt/ssd/docker

[ ] Verify storage driver
    docker info | grep "Storage Driver"
    # Expected output: Storage Driver: overlay2

[ ] Verify containerd config
    sudo cat /etc/containerd/config.toml | grep "root ="
    # Expected output: root = "/mnt/ssd/containerd"

[ ] Verify disk space
    df -h /mnt/ssd
    # Expected: Enough free space (at least 50GB+)

[ ] Verify Docker service running
    sudo systemctl status docker
    # Expected: active (running)

[ ] Verify Containerd service running
    sudo systemctl status containerd
    # Expected: active (running)

[ ] Check Docker version compatibility
    docker version
    # Expected: Client & Server both present and compatible
```

---

## 🔧 Environment Configuration

### Step 4: Prepare .env File
```bash
[ ] Copy environment template to .env
    cp .env.production .env
    # or
    cp .env.example .env

[ ] Edit .env file with production values
    nano .env
    # or your preferred editor

[ ] Required variables in .env:
    
    APPLICATION:
    [ ] APP_ENV=production
    [ ] APP_DEBUG=false
    [ ] APP_URL=https://api.bpkad-donggala.go.id
    
    DATABASE:
    [ ] DB_CONNECTION=mysql
    [ ] DB_HOST=db
    [ ] DB_PORT=3306
    [ ] DB_DATABASE=bpkad_donggala
    [ ] DB_USERNAME=bpkad_user
    [ ] DB_PASSWORD=strong_password_123
    [ ] DB_ROOT_PASSWORD=root_password_123
    
    DEFAULT ADMIN:
    [ ] ADMIN_EMAIL=admin@bpkad-donggala.go.id
    [ ] ADMIN_PASSWORD=admin_password_123
    
    CLOUDFLARE TUNNEL:
    [ ] CLOUDFLARE_TUNNEL_TOKEN=xxxxx_your_token_here_xxxxx
    
    CORS/FRONTEND:
    [ ] SANCTUM_STATEFUL_DOMAINS=api.bpkad-donggala.go.id
    [ ] APP_URL_FRONTEND=https://bpkad-donggala.go.id

[ ] Generate application key (Laravel)
    docker run --rm -v $(pwd):/app php:8.2-cli bash -c "cd /app && php -r \"echo base64_encode(random_bytes(32));\""
    # Copy output and set: APP_KEY=base64:xxxxx

[ ] Save .env file and verify
    # Make sure all required variables are set
    grep -E "^APP_ENV|^DB_|^CLOUDFLARE_|^APP_URL" .env
```

### Step 5: Obtain Cloudflare Tunnel Token
```bash
[ ] Go to Cloudflare Dashboard
    https://dash.cloudflare.com/

[ ] Navigate to: Tunnels (Zero Trust)
    
[ ] Create new tunnel or select existing one
    Name: bpkad-donggala-prod
    
[ ] Copy the tunnel token
    
[ ] Add to .env file
    CLOUDFLARE_TUNNEL_TOKEN=xxxxx

[ ] Verify token is set
    grep CLOUDFLARE_TUNNEL_TOKEN .env
    # Should show: CLOUDFLARE_TUNNEL_TOKEN=xxxxx
```

---

## 🐳 Docker Deployment

### Step 6: Build & Start Containers
```bash
[ ] Verify docker-compose files syntax
    docker-compose -f docker-compose.yml -f docker-compose.prod.yml config
    # Should output valid YAML without errors

[ ] Build images and start containers
    docker-compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
    
[ ] Wait for containers to start (30-60 seconds)
    sleep 60

[ ] Verify all containers are running
    docker ps
    # Expected: 4 containers listed (app, nginx, db, cloudflared)
    # All should have status "Up" and green checkmarks
```

### Step 7: Check Container Logs
```bash
[ ] View application container logs
    docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs app
    # Look for: "Laravel starting" or "listening on" messages
    # No "ERROR" or "CRITICAL" messages expected

[ ] View nginx logs
    docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs nginx
    # Should be mostly empty or showing connection logs

[ ] View database logs
    docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs db
    # Should show mariadb started successfully

[ ] View cloudflare tunnel logs
    docker-compose -f docker-compose.yml -f docker-compose.prod.yml logs cloudflared
    # Should show tunnel connected and ready
```

---

## 🗄️ Database Setup

### Step 8: Run Database Migrations
```bash
[ ] Run Laravel migrations
    docker exec bpkad_app php artisan migrate --force
    # Expected: "Migration table created successfully"
    # Then: "Migrated: xxxxx" for each migration

[ ] (Optional) Seed database with initial data
    docker exec bpkad_app php artisan db:seed
    # This creates default admin user and master data

[ ] Verify migrations completed
    docker exec bpkad_app php artisan migrate:status
    # All migrations should show "Ran" status
```

### Step 9: Verify Database Health
```bash
[ ] Check database container health
    docker exec bpkad_db healthcheck.sh --connect --innodb_initialized
    # Expected output: "healthy" with no errors

[ ] Test database connection from app
    docker exec bpkad_app php artisan tinker
    # At the prompt, type:
    >>> DB::connection()->getPdo()
    # Should return: PDO Object
    # Type: exit to exit tinker

[ ] Check database tables created
    docker exec bpkad_db mariadb -u root -p$DB_ROOT_PASSWORD $DB_DATABASE -e "SHOW TABLES;"
    # Should list all tables from migrations
```

---

## 🌐 Network & API Verification

### Step 10: Test API Endpoints
```bash
[ ] Test health check endpoint (no auth required)
    curl -v http://localhost/api/health
    # Expected: 200 OK response

[ ] Test login endpoint
    curl -X POST http://localhost/api/auth/login \
      -H "Content-Type: application/json" \
      -d '{"email":"admin@bpkad-donggala.go.id","password":"admin_password_123"}'
    # Expected: 200 OK with token in response

[ ] Test authenticated endpoint (using token from above)
    TOKEN=$(curl -s -X POST http://localhost/api/auth/login \
      -H "Content-Type: application/json" \
      -d '{"email":"admin@bpkad-donggala.go.id","password":"admin_password_123"}' \
      | jq -r '.data.token')
    curl -H "Authorization: Bearer $TOKEN" http://localhost/api/auth/me
    # Expected: 200 OK with current user data

[ ] Verify no 500 errors
    docker-compose logs app | grep -i error
    # Should show no CRITICAL or ERROR messages
```

### Step 11: Verify Cloudflare Tunnel
```bash
[ ] Check tunnel is connected
    docker logs bpkad_cloudflared
    # Should show: "Tunnel connected successfully"

[ ] Verify tunnel routing
    # From your Cloudflare dashboard:
    # Navigate to: Tunnels → Your Tunnel → Public Hostname
    # Should see routing to localhost:80

[ ] Test through Cloudflare domain
    curl -H "Host: api.bpkad-donggala.go.id" http://localhost/
    # or access through actual domain if DNS configured
```

---

## 📊 Storage & Volume Verification

### Step 12: Verify Volumes
```bash
[ ] List all volumes
    docker volume ls | grep bpkad
    # Expected output: 4 volumes listed
    # - bpkad_db_data
    # - bpkad_storage_public
    # - bpkad_storage_logs
    # - bpkad_storage_framework

[ ] Check database volume size
    du -sh /mnt/ssd/docker/volumes/bpkad_db_data/_data
    # Should show actual database size

[ ] Check storage volume
    du -sh /mnt/ssd/docker/volumes/bpkad_storage_public/_data
    # Should be accessible for file uploads

[ ] Verify log volume
    du -sh /mnt/ssd/docker/volumes/bpkad_storage_logs/_data
    # Should contain application logs

[ ] Check permissions on volumes
    ls -la /mnt/ssd/docker/volumes/bpkad_*/
    # Owned by root with appropriate permissions
```

### Step 13: Verify Storage Accessibility
```bash
[ ] Check app can write to storage
    docker exec bpkad_app touch /var/www/html/storage/test.txt
    # Should complete without permission error

[ ] Verify storage is accessible from web
    # Test file upload endpoint
    curl -X POST http://localhost/api/upload \
      -F "file=@test.pdf" \
      -H "Authorization: Bearer $TOKEN"
    # Should succeed (or give appropriate error, not permission denied)

[ ] Check storage link
    docker exec bpkad_app ls -la /var/www/html/storage/app/public
    # Should list properly
```

---

## 🔐 Security Verification

### Step 14: Security Checks
```bash
[ ] Verify .env is not exposed
    curl http://localhost/.env
    # Should return: 403 Forbidden or 404 Not Found

[ ] Verify .git is not exposed
    curl http://localhost/.git
    # Should return: 403 Forbidden or 404 Not Found

[ ] Check APP_DEBUG is false
    docker exec bpkad_app grep "APP_DEBUG" .env
    # Should output: APP_DEBUG=false

[ ] Verify HTTPS enforcement (if behind SSL)
    # Check if APP_URL uses https://

[ ] Check CORS configuration
    # API should only accept requests from allowed origins

[ ] Verify no default credentials exposed
    # Admin email & password in .env, not in code
```

### Step 15: Backup Verification
```bash
[ ] Verify backup directory exists
    ls -la /mnt/ssd/backups
    # or your configured backup path

[ ] Test manual backup
    docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD $DB_DATABASE \
      | gzip > /mnt/ssd/backups/test_backup_$(date +%Y%m%d).sql.gz
    # Should complete successfully

[ ] Verify backup file size
    du -h /mnt/ssd/backups/*.sql.gz
    # Should show reasonable size (not 0 bytes)
```

---

## 📈 Performance Verification

### Step 16: Performance Baseline
```bash
[ ] Check container resource usage
    docker stats --no-stream
    # Expected:
    # - App: < 50MB memory, < 1% CPU
    # - Nginx: < 20MB memory, < 1% CPU
    # - Database: < 100MB memory (depends on data)

[ ] Check disk I/O performance
    # Run sample query
    docker exec bpkad_app php artisan tinker
    >>> DB::table('users')->count()
    # Should respond quickly (< 100ms)

[ ] Check application response time
    time curl -s http://localhost/api/auth/me > /dev/null
    # Should complete in < 1 second

[ ] Monitor logs for performance warnings
    docker-compose logs app | grep -i "slow\|timeout"
    # Should have no slow query warnings
```

---

## 🔄 Post-Deployment Tasks

### Step 17: Configure Monitoring
```bash
[ ] Setup log rotation
    # Configured in docker-daemon-config.json ✅
    # Check: docker info | grep "log"

[ ] Configure backup automation
    # Setup crontab for daily backups
    sudo crontab -e
    # Add: 0 2 * * * docker exec bpkad_db mysqldump -u root -p$DB_ROOT_PASSWORD $DB_DATABASE | gzip > /mnt/ssd/backups/backup_$(date +\%Y\%m\%d).sql.gz

[ ] Setup health monitoring
    # Monitor docker status regularly
    watch docker ps
```

### Step 18: Documentation & Handover
```bash
[ ] Document deployment details
    - Deployment date & time
    - Deployed version/commit
    - Any issues encountered & resolved
    - Custom configurations applied

[ ] Share credentials securely
    - Admin credentials to authorized personnel only
    - Use secure channel (password manager, encrypted email)
    - Change default password from ADMIN_PASSWORD immediately

[ ] Create runbook for operations team
    - How to restart containers
    - How to backup database
    - How to view logs
    - How to update backend
    - How to handle errors

[ ] Schedule post-deployment review
    - Monitor for 24-48 hours
    - Check for performance issues
    - Verify backups working
    - Gather feedback from users
```

---

## ✅ Final Verification Checklist

Before declaring production deployment COMPLETE:

```bash
✅ All containers running (docker ps shows 4)
✅ Database healthy (healthcheck.sh passes)
✅ API endpoints responding (curl tests pass)
✅ Cloudflare tunnel connected (logs show success)
✅ File uploads working (storage accessible)
✅ Backups configured (test backup succeeds)
✅ Logs clean (no ERROR or CRITICAL messages)
✅ Security verified (.env not exposed, debug=false)
✅ Performance baseline established (response < 1s)
✅ Monitoring setup (logs watched, stats monitored)
✅ Documentation complete (runbook created)
✅ Team trained (operations team aware)
```

---

## 🚨 If Something Goes Wrong

### Troubleshooting Guide

| Issue | Solution | Reference |
|-------|----------|-----------|
| Container won't start | Check logs: `docker logs bpkad_app` | DOCKER_FIXED_INSTRUCTIONS.md |
| Database connection error | Verify healthcheck: `docker exec bpkad_db healthcheck.sh` | UPDATING_BACKEND_PRODUCTION.md Issue 4 |
| Port 80 already in use | Kill process: `lsof -i :80` | QUICK_UPDATE_GUIDE.md |
| Permission denied on storage | Fix permissions: `docker exec bpkad_app chown -R 1000:1000 /var/www/html/storage` | DOCKER_FILE_UPLOAD_GUIDE.md |
| Cloudflare tunnel not connecting | Check token in .env, verify tunnel in CF dashboard | DOCKER_COMPOSE_PROD.YML section |
| 500 Internal Server Error | Clear cache: `docker exec bpkad_app php artisan config:clear` | DEPLOYMENT_VIA_DOCKER.md 6.A |

For more detailed troubleshooting, see: [UPDATING_BACKEND_PRODUCTION.md](./UPDATING_BACKEND_PRODUCTION.md)

---

## 📋 Approval Sign-Off

```
Production Deployment Completed:

Date: ________________
Server: ________________
Version Deployed: ________________
Deployed By: ________________
Verified By: ________________

Comments/Issues:
_____________________________________________________________________________
_____________________________________________________________________________

Approval (to run in production):
Authorized By: ________________     Date: ________________
```

---

**Repository:** mustaqinIshak/backend-company-profile-bpkad-donggala  
**Last Updated:** 2 Desember 2026  
**Version:** 1.0
