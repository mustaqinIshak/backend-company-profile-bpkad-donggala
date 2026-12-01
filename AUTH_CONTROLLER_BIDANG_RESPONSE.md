# 🔐 AuthController - User Bidang di Login Response

## 📝 Summary
Updated AuthController untuk menampilkan bidang yang melekat dengan user ketika login dan get current user (/me).

---

## 🔄 Perubahan

### File: `app/Http/Controllers/Api/AuthController.php`

#### 1. **login() Method - Line 32-33**
```php
// BEFORE
$admin->load('roles');

// AFTER
$admin->load('roles', 'bidangs');
```
✓ Tambah eager load `bidangs` relationship

#### 2. **login() Response - Line 48-55**
```php
return $this->success([
    'admin' => [
        'id'          => $admin->id,
        'name'        => $admin->name,
        'email'       => $admin->email,
        'roles'       => $admin->roles->map(fn($r) => [...]),
        
        // 🆕 NEW: Bidang info
        'bidangs'     => $admin->bidangs->map(fn($b) => [
            'id'         => $b->id,
            'name'       => $b->name,
            'is_primary' => (bool) $b->pivot->is_primary,
        ]),
        'primary_bidang' => $admin->primaryBidang()?->only(['id', 'name']),
        'bidang_count'   => $admin->bidangs->count(),
        
        'permissions' => $admin->getPermissions()->all(),
    ],
], 'Login berhasil.')->cookie($cookie);
```

#### 3. **me() Method - Line 72-85**
```php
public function me(Request $request)
{
    // BEFORE
    $user = $request->user()->load('roles:id,name,display_name');
    
    // AFTER
    $user = $request->user()->load('roles:id,name,display_name', 'bidangs');
    
    return $this->success([
        'id'             => $user->id,
        'name'           => $user->name,
        'email'          => $user->email,
        'roles'          => $user->roles,
        
        // 🆕 NEW: Bidang info
        'bidangs'        => $user->bidangs->map(fn($b) => [
            'id'         => $b->id,
            'name'       => $b->name,
            'is_primary' => (bool) $b->pivot->is_primary,
        ]),
        'primary_bidang' => $user->primaryBidang()?->only(['id', 'name']),
        'bidang_count'   => $user->bidangs->count(),
        
        'permissions' => $user->getPermissions()->all(),
    ]);
}
```

---

## 📡 Response Examples

### 1. **POST /api/login** - Single Bidang User
```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "admin": {
      "id": 1,
      "name": "Admin Bidang Anggaran",
      "email": "admin.anggaran@example.com",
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
          "name": "Bidang Anggaran",
          "is_primary": true
        }
      ],
      "primary_bidang": {
        "id": 1,
        "name": "Bidang Anggaran"
      },
      "bidang_count": 1,
      "permissions": [
        "kerangka-kinerja:create",
        "kerangka-kinerja:edit",
        "realisasi-kinerja:create",
        "realisasi-kinerja:edit"
      ]
    }
  }
}
```

### 2. **POST /api/login** - Multi Bidang User (Super Admin)
```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "admin": {
      "id": 1,
      "name": "Super Admin",
      "email": "superadmin@example.com",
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
          "name": "Bidang Anggaran",
          "is_primary": true
        },
        {
          "id": 2,
          "name": "Bidang Kinerja",
          "is_primary": false
        },
        {
          "id": 3,
          "name": "Bidang Pemerintahan",
          "is_primary": false
        }
      ],
      "primary_bidang": {
        "id": 1,
        "name": "Bidang Anggaran"
      },
      "bidang_count": 3,
      "permissions": [
        "user:*",
        "kerangka-kinerja:*",
        "realisasi-kinerja:*"
      ]
    }
  }
}
```

### 3. **GET /api/me** - Current User Info
```json
{
  "success": true,
  "message": null,
  "data": {
    "id": 1,
    "name": "Admin Bidang Anggaran",
    "email": "admin.anggaran@example.com",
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
        "name": "Bidang Anggaran",
        "is_primary": true
      }
    ],
    "primary_bidang": {
      "id": 1,
      "name": "Bidang Anggaran"
    },
    "bidang_count": 1,
    "permissions": [
      "kerangka-kinerja:create",
      "kerangka-kinerja:edit",
      "realisasi-kinerja:create",
      "realisasi-kinerja:edit"
    ]
  }
}
```

### 4. **POST /api/login** - User dengan 0 Bidang
```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "admin": {
      "id": 5,
      "name": "New User",
      "email": "newuser@example.com",
      "roles": [
        {
          "id": 2,
          "name": "admin_bidang",
          "display_name": "Admin Bidang"
        }
      ],
      "bidangs": [],
      "primary_bidang": null,
      "bidang_count": 0,
      "permissions": []
    }
  }
}
```

---

## 🎯 Frontend Implementation Pattern

### 1. **Store User State (Redux/Zustand)**
```typescript
interface AuthState {
  user: {
    id: number;
    name: string;
    email: string;
    roles: Role[];
    bidangs: Bidang[];
    primary_bidang: { id: number; name: string } | null;
    bidang_count: number;
    permissions: string[];
  } | null;
}

// Set saat login
const handleLogin = async (email, password) => {
  const response = await axios.post('/api/login', { email, password });
  store.setUser(response.data.data.admin);
};
```

### 2. **Use in Kerangka Kinerja Form**
```typescript
const KerangkaKinerjaForm = () => {
  const { user } = useAuthStore();
  
  // Single bidang user → auto-select
  const selectedBidang = user.bidang_count === 1 
    ? user.bidangs[0].id 
    : null;
    
  return (
    <form>
      {user.bidang_count > 1 ? (
        // Show dropdown
        <select value={selectedBidang}>
          {user.bidangs.map(b => (
            <option key={b.id} value={b.id}>
              {b.name}
              {b.is_primary ? " (Primary)" : ""}
            </option>
          ))}
        </select>
      ) : (
        // Show read-only field
        <input 
          type="text" 
          value={user.bidangs[0]?.name || ''} 
          disabled 
        />
      )}
    </form>
  );
};
```

### 3. **Display User Bidang Info**
```typescript
const UserBidangDisplay = () => {
  const { user } = useAuthStore();
  
  return (
    <div className="user-info">
      <h3>{user.name}</h3>
      <p>Email: {user.email}</p>
      
      {/* Bidang Info */}
      {user.bidang_count > 0 && (
        <div className="bidang-info">
          <strong>Bidang yang Dimiliki ({user.bidang_count}):</strong>
          <ul>
            {user.bidangs.map(b => (
              <li key={b.id}>
                {b.name}
                {b.is_primary && <span className="badge">Primary</span>}
              </li>
            ))}
          </ul>
          {user.primary_bidang && (
            <p>Default: <strong>{user.primary_bidang.name}</strong></p>
          )}
        </div>
      )}
      
      {/* No Bidang Warning */}
      {user.bidang_count === 0 && (
        <div className="alert alert-warning">
          ⚠️ User belum memiliki akses ke bidang apapun.
          Hubungi admin untuk assign bidang.
        </div>
      )}
    </div>
  );
};
```

---

## ✨ New Response Fields Explained

| Field | Type | Description |
|-------|------|-------------|
| `bidangs` | Array | Semua bidang yang dimiliki user |
| `bidangs[].id` | number | ID bidang |
| `bidangs[].name` | string | Nama bidang |
| `bidangs[].is_primary` | boolean | Apakah bidang ini primary? |
| `primary_bidang` | object\|null | Bidang primary (single value) |
| `primary_bidang.id` | number | ID primary bidang |
| `primary_bidang.name` | string | Nama primary bidang |
| `bidang_count` | number | Jumlah bidang yang dimiliki user |

---

## 🔐 Authorization Notes

- **Single Bidang User**: Frontend auto-select & disable field, ga perlu pilih
- **Multi Bidang User**: Frontend show dropdown, user bisa pilih bidang
- **Super Admin**: User bisa akses semua bidang (via API filtering)
- **No Bidang User**: Show warning, disable form submission

---

## 🧪 Postman Testing

### 1. Test Login dengan Single Bidang User
```
POST http://localhost/api/login
Content-Type: application/json

{
  "email": "admin.anggaran@example.com",
  "password": "password123"
}

Expected Response:
{
  "data": {
    "admin": {
      "bidangs": [
        {
          "id": 1,
          "name": "Bidang Anggaran",
          "is_primary": true
        }
      ],
      "bidang_count": 1,
      "primary_bidang": {
        "id": 1,
        "name": "Bidang Anggaran"
      }
    }
  }
}
```

### 2. Test Login dengan Multi Bidang User
```
POST http://localhost/api/login
Content-Type: application/json

{
  "email": "superadmin@example.com",
  "password": "password123"
}

Expected Response:
{
  "data": {
    "admin": {
      "bidangs": [
        {
          "id": 1,
          "name": "Bidang Anggaran",
          "is_primary": true
        },
        {
          "id": 2,
          "name": "Bidang Kinerja",
          "is_primary": false
        }
      ],
      "bidang_count": 2,
      "primary_bidang": {
        "id": 1,
        "name": "Bidang Anggaran"
      }
    }
  }
}
```

### 3. Test GET /api/me
```
GET http://localhost/api/me
Authorization: Bearer <token>

Expected: Same structure as login response
```

---

## 🎓 Key Takeaways

✅ Bidang info now returned dalam login response  
✅ Primary bidang highlighted dalam response  
✅ Bidang count membantu frontend decide dropdown vs auto-select  
✅ Frontend can use bidang info untuk gate UI access  
✅ /me endpoint also updated untuk consistency  
✅ Null safety dengan optional chaining (`?->`) untuk primary_bidang  

---

## 📋 Checklist

- [x] Update login() method untuk load bidangs
- [x] Update login() response untuk include bidang info
- [x] Update me() method untuk load bidangs
- [x] Update me() response untuk include bidang info
- [x] Document response format
- [x] Provide frontend implementation examples
- [ ] Test dengan Postman (next step)
- [ ] Update frontend store (user implementation)
- [ ] Update kerangka kinerja form logic (user implementation)

---

**Last Updated:** 2026-11-24 18:51  
**Status:** ✅ Implementation Complete  
**Ready for:** Frontend Integration Testing
