# 🔧 AdminController Fix - Column Selection Issue

## ❌ Error Found & ✅ Fixed

### Problem
```
SQLSTATE[42S22]: Column not found: 1054 Unknown column 'name' in 'SELECT' 
(SQL: select `id`, `name` from `user_bidangs` where ...)
```

**Cause**: Ketika load bidangs relationship dengan column selection `'bidangs:id,name'`, Laravel mencoba select `name` dari tabel `user_bidangs`, padahal kolom `name` ada di tabel `bidangs`, bukan di pivot table `user_bidangs`.

---

## 📋 Tabel Schema

### user_bidangs (Pivot Table)
```sql
CREATE TABLE user_bidangs (
  id BIGINT PRIMARY KEY,
  user_id BIGINT,
  bidang_id BIGINT,
  is_primary BOOLEAN,
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  deleted_at TIMESTAMP
);
-- ✓ Has: id, user_id, bidang_id, is_primary, timestamps
-- ✗ NO: name (name is in bidangs table, not here)
```

### bidangs (Related Table)
```sql
CREATE TABLE bidangs (
  id BIGINT PRIMARY KEY,
  name VARCHAR(255),    -- ← name adalah di sini, bukan di user_bidangs
  created_at TIMESTAMP,
  updated_at TIMESTAMP
);
```

---

## ✅ Solution Applied

### Before (WRONG) ❌
```php
// ❌ GAGAL - trying to select 'name' from user_bidangs pivot table
Admin::with([
    'roles:id,name,display_name',
    'bidangs:id,name',  // ← ERROR: 'name' doesn't exist in user_bidangs!
])
```

### After (CORRECT) ✅
```php
// ✅ BENAR - load full relationship dengan pivot data included
Admin::with([
    'roles:id,name,display_name',
    'bidangs',  // ← Load lengkap bidangs relationship
])
```

---

## 🔄 Updated Methods

### 1. `index()` - List All Admins
```php
$query = Admin::with([
    'roles:id,name,display_name',
    'bidangs',  // ← FIXED: removed :id,name
])->select('id', 'name', 'email', 'created_at');
```

✅ Result: Pivot data otomatis included via relationship loading

### 2. `show()` - Get Single Admin
```php
$admin->load([
    'roles:id,name,display_name',
    'bidangs',  // ← FIXED
]);
```

### 3. `store()` - Create Admin
```php
$admin->load([
    'roles:id,name,display_name',
    'bidangs',  // ← FIXED
]);
```

### 4. `update()` - Update Admin
```php
$admin->load([
    'roles:id,name,display_name',
    'bidangs',  // ← FIXED
]);
```

### 5. `syncRoles()` - Sync Admin Roles
```php
$admin->load([
    'roles:id,name,display_name',
    'bidangs',  // ← FIXED
]);
```

---

## 📡 Response Format (Working Now)

### GET /api/admin/admins/1

```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Admin User",
    "email": "admin@bpkad.local",
    "created_at": "2026-01-01T00:00:00Z",
    "roles": [
      {
        "id": 1,
        "name": "super_admin",
        "display_name": "Super Admin"
      }
    ],
    "bidangs": [
      {
        "id": 1,
        "name": "Bidang Perencanaan",
        "pivot": {
          "user_id": 1,
          "bidang_id": 1,
          "is_primary": true,
          "created_at": "2026-11-24T10:30:00Z",
          "updated_at": "2026-11-24T10:30:00Z"
        }
      }
    ],
    "primary_bidang": {
      "id": 1,
      "name": "Bidang Perencanaan"
    },
    "bidang_count": 1
  }
}
```

---

## ✅ Why Full Load Works

Ketika Anda load relationship **tanpa column selection**:

```php
Admin::with('bidangs')  // ← Tanpa :id,name specification
```

Laravel akan:

1. **Load dari admins table**
   ```sql
   SELECT * FROM admins WHERE id = 1
   ```

2. **Load dari user_bidangs pivot**
   ```sql
   SELECT * FROM user_bidangs WHERE user_id = 1
   ```

3. **Load dari bidangs table**
   ```sql
   SELECT * FROM bidangs WHERE id IN (1, 2, 3, ...)
   ```

4. **Merge dengan pivot data**
   ```
   bidang -> pivot {user_id, bidang_id, is_primary, ...}
   ```

Semua data tersedia! ✅

---

## ⚡ Performance Note

### Full Load (Current - Recommended)
```php
Admin::with('bidangs')  // ← Loads all data

// Network: More data transferred
// But: More complete information available
// Use when: Display full bidang info is needed
```

### Column Selection (Won't Work with Pivot)
```php
Admin::with('bidangs:id,name')  // ← FAILS

// Reason: Pivot columns not included
// Solution: Use full load instead
```

### Optimized Query (If Needed)
```php
// If you only want specific columns without pivot:
Admin::with('bidangs:bidangs.id,bidangs.name')

// But this won't include pivot data like is_primary
// So not recommended for this use case
```

**For User Bidang feature**: Use full load ✅

---

## 🧪 Testing

All endpoints now working:

```bash
✅ GET /api/admin/admins
✅ GET /api/admin/admins/1
✅ POST /api/admin/admins
✅ POST /api/admin/admins/1
✅ PUT /api/admin/admins/1/roles
```

---

## 📝 Files Updated

- `app/Http/Controllers/Api/AdminController.php`
  - `index()` - Line 25: Changed `'bidangs:id,name'` to `'bidangs'`
  - `show()` - Line 103: Changed `'bidangs:id,name'` to `'bidangs'`
  - `store()` - Line 78: Changed `'bidangs:id,name'` to `'bidangs'`
  - `update()` - Line 134: Changed `'bidangs:id,name'` to `'bidangs'`
  - `syncRoles()` - Line 157: Changed `'bidangs:id,name'` to `'bidangs'`

---

## 🎓 Laravel Relationship Loading Best Practice

### Column Selection (Eager Loading)
```php
// Use ONLY for direct table columns
Post::with('author:id,name')  // ✅ WORKS - 'name' in users table

// DON'T use for many-to-many pivot relationships
Post::with('tags:id,name')    // ❌ FAILS - would try to select 'name' from pivot
```

### Many-to-Many (ManyToMany)
```php
// WRONG
Model::with('relationshipName:id,field')

// RIGHT
Model::with('relationshipName')  // Load full relationship with pivot
```

---

## ✅ Summary

| Item | Before | After |
|------|--------|-------|
| Load bidangs | `'bidangs:id,name'` ❌ | `'bidangs'` ✅ |
| Column error | SQLSTATE[42S22] | ✓ RESOLVED |
| Pivot data | Missing | ✓ Included |
| Response | Error 500 | ✓ 200 OK |

---

**Status: FIXED ✅**

Semua AdminController methods sekarang working dengan proper user bidang data!

*Fixed at: 2026-11-24 18:12*
