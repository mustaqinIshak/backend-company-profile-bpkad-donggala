# 🔧 MIGRATION FIX GUIDE - Run Migrations to Fix Kegiatan Error

**Issue:** `Unknown column 'subkegiatans.kegiatan_id'`  
**Status:** Database migration not run yet  
**Solution:** Run pending migrations

---

## ⚡ QUICK FIX

**Copy and run this command on your server:**

```bash
php artisan migrate
```

---

## 🎯 WHERE TO RUN

**Run command in this directory:**
```
/var/www/html
```

---

## 🐳 DOCKER USERS

If you're using Docker Compose:

```bash
docker-compose exec -T app php artisan migrate
```

---

## 📋 WHAT WILL HAPPEN

When you run the migration, it will:

1. ✅ Create missing columns in existing tables
2. ✅ Add `kegiatan_id` column to `subkegiatans` table
3. ✅ Create foreign key constraint
4. ✅ Create any new tables needed

**Key migration for this fix:**
- `2026_11_19_144946_create_subkegiatans_table.php`

---

## 🔍 HOW TO RUN MIGRATIONS

### Option 1: Using SSH (Most Common)

```bash
# Connect to server
ssh user@your-domain.com

# Navigate to project
cd /var/www/html

# Run migration
php artisan migrate

# See output like:
# ✓ 2026_11_19_144946_create_subkegiatans_table
# ✓ [other migrations]
# [OK] All migrations completed successfully
```

### Option 2: Using Docker Compose

```bash
# From your local machine (if Docker is set up)
docker-compose exec -T app php artisan migrate

# Or with TTY
docker-compose exec app php artisan migrate
```

### Option 3: Using cPanel/Hosting Panel

1. Login to your hosting control panel (cPanel, Plesk, etc)
2. Find "Terminal" or "SSH Terminal"
3. Connect
4. Run:
   ```bash
   cd /var/www/html
   php artisan migrate
   ```

### Option 4: Using File Manager + Custom Commands

Some hosting panels allow running artisan commands:
1. Go to your control panel
2. Find "Execute PHP/Artisan Command"
3. Enter: `migrate`
4. Run

---

## ✅ VERIFY MIGRATION WORKED

After running migration, check status:

```bash
php artisan migrate:status
```

**Expected output:**
```
+------+-------------------------------------+-------+
| Ran? | Migration                           | Batch |
+------+-------------------------------------+-------+
| Yes  | 2026_11_19_144946_create_...        | 1     |
| Yes  | [other migrations]                  | [...]  |
+------+-------------------------------------+-------+
```

All should show "Yes" in first column.

---

## 🔧 IF MIGRATION FAILS

### Error: "table already exists"

This means the table exists but might be missing the `kegiatan_id` column.

**Manual fix:**

```sql
-- Connect to MySQL
mysql -u bpkad_user -p bpkad_donggala

-- Check current columns
DESCRIBE subkegiatans;

-- If kegiatan_id missing, add it:
ALTER TABLE subkegiatans 
ADD COLUMN kegiatan_id BIGINT UNSIGNED NOT NULL;

ALTER TABLE subkegiatans 
ADD FOREIGN KEY (kegiatan_id) 
REFERENCES kegiatans(id) ON DELETE CASCADE;
```

---

### Error: "foreign key constraint fails"

The `kegiatans` table doesn't exist or is missing.

**Solution:**
1. Check if kegiatans table exists:
   ```sql
   SHOW TABLES LIKE 'kegiatans';
   ```

2. If not, run migrations in order:
   ```bash
   php artisan migrate --step
   ```

---

### Error: "database connection fails"

Check your database credentials in `.env`:

```bash
# Check .env file
cat .env | grep DB_

# Should show:
# DB_HOST=localhost (or your DB host)
# DB_PORT=3306
# DB_DATABASE=bpkad_donggala
# DB_USERNAME=bpkad_user
# DB_PASSWORD=your_password
```

If wrong, update `.env` and try again.

---

## 🧪 TEST AFTER MIGRATION

After successful migration, test the API:

```bash
# Get Kegiatan with pagination
curl -X GET "http://localhost:8000/api/kegiatan?page=1&per_page=10" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json"
```

**Should return:**
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "last_page": 1,
    "total": 2,
    "per_page": 10,
    "data": [
      {
        "id": 1,
        "program_id": 1,
        "kode": "KEG-001",
        "nama": "Kegiatan 1",
        "program": { ... },
        "subkegiatans": [ ... ],
        "indikators": [ ... ]
      }
    ],
    "next_page_url": null,
    "prev_page_url": null,
    "links": [ ... ]
  }
}
```

✅ **If you see this response, migration worked!**

---

## 📝 TROUBLESHOOTING CHECKLIST

- [ ] Can access server via SSH/terminal
- [ ] Am in correct directory: `/var/www/html`
- [ ] PHP is installed and version ≥ 8.0
- [ ] Database credentials in `.env` are correct
- [ ] Database server is running
- [ ] Can connect to database: `mysql -u bpkad_user -p bpkad_donggala`
- [ ] Run: `php artisan migrate`
- [ ] Check status: `php artisan migrate:status`
- [ ] All migrations show "Yes"
- [ ] Test API endpoint
- [ ] Get successful response with relationships

---

## 🆘 IF STILL NOT WORKING

**Get detailed error info:**

```bash
# See detailed migration log
php artisan migrate --verbose

# Or rollback and try again
php artisan migrate:rollback
php artisan migrate
```

**Get table structure:**

```bash
# MySQL
DESCRIBE subkegiatans;

# Shows all columns including kegiatan_id
```

---

## 📌 IMPORTANT NOTES

1. **Run only once** - Each migration runs only once
2. **No production data lost** - Migrations are designed to be safe
3. **Can rollback** - If needed: `php artisan migrate:rollback`
4. **Check permissions** - Your user needs permission to run artisan commands

---

## ✅ WHAT GETS FIXED

After migration:

| Item | Before | After |
|------|--------|-------|
| `subkegiatans.kegiatan_id` | ❌ Missing | ✅ Exists |
| Foreign key constraint | ❌ No | ✅ Yes |
| Kegiatan eager loading | ❌ Error | ✅ Works |
| Pagination on Kegiatan | ❌ Error | ✅ Works |
| Subkegiatan relationships | ❌ Error | ✅ Works |

---

## 🎉 SUCCESS INDICATORS

✅ Command runs without error  
✅ See message: "Migration table created successfully"  
✅ See migration names with checkmarks  
✅ `migrate:status` shows all "Yes"  
✅ API endpoint returns data with relationships  

---

**Next Step:** After migration succeeds, test the Kegiatan API!

---

**Version:** 1.0  
**Date:** 2026-11-22  
**Issue:** Kegiatan index with pagination error  
**Status:** Ready to fix
