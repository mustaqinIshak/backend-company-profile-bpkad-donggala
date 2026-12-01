# 🚀 QUICK START: Setup & Testing Guide

## Waktu Setup: ~15 menit

---

## Fase 1: Backend Setup (5 menit)

### Step 1: Run Migration

```bash
# Option A: Local PHP
cd /path/to/backend-company-profile-bpkad-donggala
php artisan migrate

# Option B: Docker
docker-compose exec app php artisan migrate
```

**Expected Output:**
```
Migrating: 2026_11_24_000000_create_user_bidangs_table
Migrated:  2026_11_24_000000_create_user_bidangs_table (0.75s)
```

### Step 2: Verify Migration

```bash
php artisan migrate:status

# Should show:
# 2026_11_24_000000_create_user_bidangs_table        Yes
```

---

## Fase 2: Testing Backend (5 menit)

### Test 1: Assign Bidang to User

**Using Postman:**

1. **Login**
```
POST http://localhost:8000/api/auth/login
Body:
{
  "email": "admin@bpkad-donggala.go.id",
  "password": "admin123"
}
```

2. **Copy token dari response**

3. **Assign bidang to user 1**
```
POST http://localhost:8000/api/users/1/bidangs
Headers:
  Authorization: Bearer <COPY_TOKEN_HERE>
Body:
{
  "bidang_id": 1,
  "is_primary": true
}
```

**Expected Response (201):**
```json
{
  "success": true,
  "message": "Bidang berhasil di-assign",
  "data": {
    "id": 1,
    "user_id": 1,
    "bidang_id": 1,
    "is_primary": true,
    "bidang": {
      "id": 1,
      "nama": "Bidang Perencanaan"
    }
  }
}
```

### Test 2: List User Bidangs

```
GET http://localhost:8000/api/users/1/bidangs
Headers:
  Authorization: Bearer <TOKEN>
```

**Expected Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "bidang_id": 1,
      "is_primary": true,
      "bidang": { ... }
    }
  ],
  "pagination": { ... }
}
```

### Test 3: Create Kerangka Kinerja (dengan Authorization)

```
POST http://localhost:8000/api/kerangka-kinerja
Headers:
  Authorization: Bearer <TOKEN>
Body:
{
  "tahun_anggaran": 2026,
  "bidang_id": 1,
  "program_id": 1,
  "kegiatan_id": null,
  "sub_kegiatan_id": null,
  "jenis_level": "program",
  "indikator_id": null,
  "sifat_indikator": "kumulatif",
  "target_capaian": 100,
  "satuan": "orang",
  "pagu_anggaran": 50000000
}
```

**Expected Response (201):**
```json
{
  "message": "Kerangka kinerja saved successfully",
  "data": { ... }
}
```

### Test 4: Try to Create Kerangka for Other Bidang (403 Error)

First, assign another bidang:
```
POST http://localhost:8000/api/users/1/bidangs
Body:
{
  "bidang_id": 2,
  "is_primary": false
}
```

Then try to create for bidang 3 (not assigned):
```
POST http://localhost:8000/api/kerangka-kinerja
Body:
{
  "tahun_anggaran": 2026,
  "bidang_id": 3,
  "program_id": 10,
  ...
}
```

**Expected Response (403):**
```json
{
  "success": false,
  "message": "Anda tidak memiliki akses ke bidang ini"
}
```

---

## Fase 3: Verify Models (5 menit)

```bash
php artisan tinker
```

### Test Model Methods

```php
# Test 1: Get user and check methods
$user = \App\Models\Admin::find(1);

# Should return array [1, 2]
$user->getBidangIds();

# Should return boolean
$user->canAccessBidang(1); // true
$user->canAccessBidang(999); // false

# Should return relation
$user->bidangs()->get(); // Collection of UserBidang

# Should return primary bidang
$user->primaryBidang()->first(); // UserBidang or null

# Test 2: Mark as primary
$ub = \App\Models\UserBidang::find(1);
$ub->markAsPrimary();
$ub->is_primary; // Should be true
```

---

## 📋 Troubleshooting

### Error: "php_network_getaddresses: getaddrinfo for db failed"

**Solution:** Database is configured for Docker. Either:
1. Run Docker: `docker-compose up -d`
2. Or change .env to use localhost:
   ```
   DB_HOST=127.0.0.1
   ```

### Error: "UNIQUE constraint failed"

**Solution:** User already has this bidang assigned. Either:
1. Use different bidang_id
2. Or remove first (DELETE endpoint)

### Error: "Foreign key constraint failed"

**Solution:** Bidang doesn't exist. Check:
1. Bidang exists: `SELECT * FROM bidangs;`
2. User exists: `SELECT * FROM admins;`

---

## ✅ Quick Verification Checklist

- [ ] Migration runs successfully
- [ ] `user_bidangs` table created
- [ ] Can assign bidang to user (201 response)
- [ ] Can list user's bidangs
- [ ] Can create kerangka for assigned bidang (201)
- [ ] Cannot create kerangka for other bidang (403)
- [ ] Admin model methods work in Tinker
- [ ] UserBidang relationships work

---

## 🎯 Next: Frontend Setup

Once backend tests pass:

1. Copy TypeScript types from `FRONTEND_IMPLEMENTATION_USER_BIDANG.md`
2. Create API services
3. Update form components
4. Test with multiple users

---

## 📞 Support

If errors occur, check:
1. Database connection in `.env`
2. All migrations ran: `php artisan migrate:status`
3. API token is valid and not expired
4. User exists in database
5. Bidang exists in database

---

**Setup Time: ~15 minutes**
**Next: Frontend Implementation**

*Ready? Let's go! 🚀*
