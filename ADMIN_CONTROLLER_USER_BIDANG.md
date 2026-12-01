# 📋 Admin Controller - User Bidang Integration

## Updated Methods dengan User Bidang Data

Semua endpoint di AdminController sekarang menampilkan bidang yang dimiliki oleh setiap admin.

---

## 🔄 Updated Endpoints

### 1. GET /api/admin/admins - List All Admins

**Endpoint**
```bash
GET /api/admin/admins?page=1&per_page=15&search=&role=
```

**Response Format (UPDATED)**
```json
{
  "success": true,
  "data": {
    "data": [
      {
        "id": 1,
        "name": "Admin Master",
        "email": "admin@bpkad.local",
        "created_at": "2026-01-01T00:00:00Z",
        "roles": [
          {
            "id": 1,
            "name": "super_admin",
            "display_name": "Super Admin"
          }
        ],
        "bidangs": [],
        "primary_bidang": null,
        "bidang_count": 0
      },
      {
        "id": 2,
        "name": "Admin Bidang Perencanaan",
        "email": "admin.perencanaan@bpkad.local",
        "created_at": "2026-11-24T00:00:00Z",
        "roles": [
          {
            "id": 2,
            "name": "admin_bidang",
            "display_name": "Admin Bidang"
          }
        ],
        "bidangs": [
          {
            "id": 1,
            "name": "Bidang Perencanaan",
            "pivot": {
              "user_id": 2,
              "bidang_id": 1,
              "is_primary": true,
              "created_at": "2026-11-24T10:30:00Z",
              "updated_at": "2026-11-24T10:30:00Z"
            }
          },
          {
            "id": 2,
            "name": "Bidang Keuangan",
            "pivot": {
              "user_id": 2,
              "bidang_id": 2,
              "is_primary": false,
              "created_at": "2026-11-24T10:31:00Z",
              "updated_at": "2026-11-24T10:31:00Z"
            }
          }
        ],
        "primary_bidang": {
          "id": 1,
          "name": "Bidang Perencanaan"
        },
        "bidang_count": 2
      }
    ],
    "pagination": {
      "current_page": 1,
      "per_page": 15,
      "total": 2,
      "last_page": 1
    }
  }
}
```

**Response Fields Explanation**

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Admin user ID |
| `name` | string | Admin user name |
| `email` | string | Admin email |
| `roles` | array | Roles assigned to admin (relationships) |
| `bidangs` | array | List of bidangs assigned to admin **[NEW]** |
| `bidangs[].id` | integer | Bidang ID |
| `bidangs[].name` | string | Bidang name |
| `bidangs[].pivot` | object | Pivot table data (user_bidangs) **[NEW]** |
| `bidangs[].pivot.is_primary` | boolean | Whether this is primary bidang |
| `primary_bidang` | object | The primary bidang for this admin **[NEW]** |
| `bidang_count` | integer | Total number of bidangs assigned **[NEW]** |

---

### 2. GET /api/admin/admins/{id} - Get Single Admin

**Endpoint**
```bash
GET /api/admin/admins/2
```

**Response Format (UPDATED)**
```json
{
  "success": true,
  "data": {
    "id": 2,
    "name": "Admin Bidang Perencanaan",
    "email": "admin.perencanaan@bpkad.local",
    "created_at": "2026-11-24T00:00:00Z",
    "roles": [
      {
        "id": 2,
        "name": "admin_bidang",
        "display_name": "Admin Bidang"
      }
    ],
    "bidangs": [
      {
        "id": 1,
        "name": "Bidang Perencanaan",
        "pivot": {
          "user_id": 2,
          "bidang_id": 1,
          "is_primary": true,
          "created_at": "2026-11-24T10:30:00Z",
          "updated_at": "2026-11-24T10:30:00Z"
        }
      },
      {
        "id": 2,
        "name": "Bidang Keuangan",
        "pivot": {
          "user_id": 2,
          "bidang_id": 2,
          "is_primary": false
        }
      }
    ],
    "primary_bidang": {
      "id": 1,
      "name": "Bidang Perencanaan"
    },
    "bidang_count": 2
  }
}
```

---

### 3. POST /api/admin/admins - Create New Admin

**Request**
```json
{
  "name": "Admin Bidang Baru",
  "email": "admin.baru@bpkad.local",
  "password": "SecurePassword123!",
  "roles": [2]
}
```

**Response Format (UPDATED)**
```json
{
  "success": true,
  "message": "Admin berhasil dibuat.",
  "data": {
    "id": 3,
    "name": "Admin Bidang Baru",
    "email": "admin.baru@bpkad.local",
    "created_at": "2026-11-24T18:05:00Z",
    "roles": [
      {
        "id": 2,
        "name": "admin_bidang",
        "display_name": "Admin Bidang"
      }
    ],
    "bidangs": [],
    "primary_bidang": null
  }
}
```

---

### 4. POST /api/admin/admins/{id} - Update Admin

**Request**
```json
{
  "name": "Admin Bidang Perencanaan Updated",
  "email": "admin.perencanaan.updated@bpkad.local"
}
```

**Response Format (UPDATED)**
```json
{
  "success": true,
  "message": "Data admin diperbarui.",
  "data": {
    "id": 2,
    "name": "Admin Bidang Perencanaan Updated",
    "email": "admin.perencanaan.updated@bpkad.local",
    "created_at": "2026-11-24T00:00:00Z",
    "roles": [
      {
        "id": 2,
        "name": "admin_bidang",
        "display_name": "Admin Bidang"
      }
    ],
    "bidangs": [
      {
        "id": 1,
        "name": "Bidang Perencanaan",
        "pivot": {
          "user_id": 2,
          "bidang_id": 1,
          "is_primary": true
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

### 5. PUT /api/admin/admins/{id}/roles - Sync Admin Roles

**Request**
```json
{
  "roles": [2, 3]
}
```

**Response Format (UPDATED)**
```json
{
  "success": true,
  "message": "Role admin diperbarui.",
  "data": {
    "id": 2,
    "name": "Admin Bidang Perencanaan",
    "email": "admin.perencanaan@bpkad.local",
    "created_at": "2026-11-24T00:00:00Z",
    "roles": [
      {
        "id": 2,
        "name": "admin_bidang",
        "display_name": "Admin Bidang"
      },
      {
        "id": 3,
        "name": "admin_budget",
        "display_name": "Admin Anggaran"
      }
    ],
    "bidangs": [
      {
        "id": 1,
        "name": "Bidang Perencanaan",
        "pivot": {
          "user_id": 2,
          "bidang_id": 1,
          "is_primary": true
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

## 🔧 Implementation Details

### Code Changes

**AdminController.php**
- Updated `index()` - Added `'bidangs:id,name'` to with() clause
- Updated `show()` - Added bidangs relationship
- Updated `store()` - Load and return bidangs in response
- Updated `update()` - Load and return bidangs in response
- Updated `syncRoles()` - Load and return bidangs in response

**Data Transformation**
```php
$admin->load([
    'roles:id,name,display_name',
    'bidangs:id,name',  // ← NEW
]);

$response = [
    'id' => $admin->id,
    'name' => $admin->name,
    'email' => $admin->email,
    'created_at' => $admin->created_at,
    'roles' => $admin->roles,
    'bidangs' => $admin->bidangs,                      // ← NEW
    'primary_bidang' => $admin->primaryBidang(),       // ← NEW
    'bidang_count' => $admin->bidangs->count(),        // ← NEW
];
```

---

## 📡 Frontend Usage

### Display Admin with Bidangs

```typescript
// Get list of admins with bidangs
const response = await api.get('/admin/admins');

response.data.forEach(admin => {
  console.log(`${admin.name}`);
  console.log(`  - Roles: ${admin.roles.map(r => r.display_name).join(', ')}`);
  console.log(`  - Bidangs: ${admin.bidangs.map(b => b.name).join(', ')}`);
  console.log(`  - Primary Bidang: ${admin.primary_bidang?.name || 'None'}`);
});

// Output:
// Admin Master
//   - Roles: Super Admin
//   - Bidangs: 
//   - Primary Bidang: None
// Admin Bidang Perencanaan
//   - Roles: Admin Bidang
//   - Bidangs: Bidang Perencanaan, Bidang Keuangan
//   - Primary Bidang: Bidang Perencanaan
```

---

## 🎯 Key Features

- ✅ **User Bidang Data Included** - Admin response now includes bidangs
- ✅ **Pivot Information** - Full user_bidangs pivot data visible
- ✅ **Primary Bidang Highlighted** - Easy to identify primary bidang
- ✅ **Bidang Count** - Quick access to bidang count
- ✅ **Eager Loading** - Optimized with with() to prevent N+1 queries
- ✅ **Paginated Response** - List endpoint still supports pagination

---

## 🔐 Authorization

All admin endpoints require:
- `Authorization: Bearer token`
- User must have `super_admin` role

---

## 📚 Related Endpoints

| Endpoint | Method | Purpose |
|----------|--------|---------|
| `/api/users/{userId}/bidangs` | GET | List bidangs for user |
| `/api/users/{userId}/bidangs` | POST | Assign bidang to user |
| `/api/users/{userId}/bidangs/{bidangId}/set-primary` | PATCH | Set primary bidang |
| `/api/users/{userId}/bidangs/{bidangId}` | DELETE | Remove bidang from user |

---

## ✅ Benefits

1. **Admin Management Dashboard** - See which bidangs each admin manages
2. **User Assignment** - Quickly identify which bidangs are assigned
3. **Audit Trail** - Pivot data shows when bidang was assigned
4. **Frontend Enhancement** - Display bidang info in admin list UI
5. **Data Completeness** - All related data in single response

---

**Updated at: 2026-11-24 18:05**
**File: app/Http/Controllers/Api/AdminController.php**
