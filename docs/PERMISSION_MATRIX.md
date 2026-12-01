# Permission Matrix - Tahapan Anggaran Management

## Overview
Tahapan Anggaran (Budget Staging) adalah data kritis dalam sistem manajemen kinerja dan anggaran. Akses untuk membuat, mengubah, menghapus, dan menduplikasi tahapan anggaran dibatasi ketat hanya untuk pengguna dengan role administratif.

## Current Authorization Model

### Role-Based Access Control (RBAC)

#### Super Admin (`super_admin`)
- ✅ Membuat tahapan anggaran baru
- ✅ Mengubah tahapan anggaran yang ada
- ✅ Menghapus tahapan anggaran
- ✅ Menduplikasi/clone tahapan anggaran dari tahun sebelumnya
- ✅ Melihat semua tahapan anggaran di semua tahun

#### Admin (`admin`)
- ✅ Membuat tahapan anggaran baru
- ✅ Mengubah tahapan anggaran yang ada
- ✅ Menghapus tahapan anggaran
- ✅ Menduplikasi/clone tahapan anggaran dari tahun sebelumnya
- ✅ Melihat semua tahapan anggaran di semua tahun

#### Kepala Bidang (`kepala_bidang`) - *Future Implementation*
- ❌ Membuat tahapan anggaran baru
- ❌ Mengubah tahapan anggaran yang ada
- ❌ Menghapus tahapan anggaran
- ❌ Menduplikasi/clone tahapan anggaran
- ✅ Melihat tahapan anggaran untuk bidangnya saja

#### Staff (`staff`)
- ❌ Membuat tahapan anggaran baru
- ❌ Mengubah tahapan anggaran yang ada
- ❌ Menghapus tahapan anggaran
- ❌ Menduplikasi/clone tahapan anggaran
- ✅ Melihat tahapan anggaran untuk bidangnya saja

## Implementation Details

### Backend (Laravel)
- **Route Protection**: Route group di `routes/api.php` dengan middleware `role:admin,super_admin`
- **Controller-Level Validation**: Method `store()`, `update()`, `destroy()`, `cloneFromPrevious()` di `TahapanAnggaranController` memiliki explicit authorization check menggunakan `hasAnyRole(['admin', 'super_admin'])`
- **Error Response**: Ketika user tidak memiliki akses, endpoint mengembalikan HTTP 403 Forbidden dengan pesan error yang deskriptif

**Example Error Response:**
```json
{
  "success": false,
  "message": "Anda tidak memiliki izin untuk membuat tahapan anggaran. Hanya admin dan super admin yang dapat membuat tahapan anggaran.",
  "data": null,
  "errors": null
}
```

### Frontend (React)
- **Role Check**: Komponen `KerangkaKinerjaPage` menggunakan hook `useAuth()` untuk mendapatkan user role
- **Conditional Rendering**: Tombol "Buat Tahapan" hanya ditampilkan jika user memiliki role `admin` atau `super_admin`
- **Action Buttons**: Tombol Edit, Clone, dan Delete dalam tabel juga hanya tersedia untuk user dengan role yang tepat
- **User Feedback**: Jika user tidak memiliki akses, pesan informatif ditampilkan: "Anda tidak memiliki akses untuk membuat tahapan anggaran."

## Validation Rules

### Tahapan Anggaran Creation
1. `tahun_anggaran`: Integer, range 2020-2099
2. `nama_tahapan`: String, max 255 characters
3. `urutan`: Integer, 1-5
4. **`berlaku_mulai_triwulan`**: Integer 1-4, **UNIQUE** per `tahun_anggaran` - Mencegah duplikasi triwulan di tahun yang sama

### Authorization Checks
1. **Route-Level**: Middleware `role:admin,super_admin` di `routes/api.php`
2. **Controller-Level**: Explicit check di setiap method CRUD menggunakan `auth()->user()->hasAnyRole(['admin', 'super_admin'])`

## Future Enhancements

### 1. Kepala Bidang Permission Structure
Ketika role "kepala_bidang" akan diimplementasikan di masa depan:
- Tambahkan policy authorization di Laravel untuk membatasi akses per-bidang
- Update method dengan check: `if ($user->role === 'kepala_bidang' && $tahapan->bidang_id !== $user->bidang_id)`
- Update frontend untuk hide buttons jika user adalah kepala_bidang tanpa bidang matching

### 2. Audit Logging
Tambahkan middleware untuk log setiap create/update/delete operation:
```php
// In TahapanAnggaranController
Log::info('Tahapan Anggaran created', [
    'user_id' => auth()->id(),
    'user_name' => auth()->user()->name,
    'tahapan_id' => $tahapan->id,
    'tahun_anggaran' => $tahapan->tahun_anggaran,
    'ip_address' => request()->ip(),
]);
```

### 3. Activity Tracking
Implementasi Laravel Activity Log atau similar untuk track semua perubahan tahapan anggaran dan siapa yang melakukannya.

## Testing

### Backend Testing
```bash
# Test with super_admin role - should succeed (200)
POST /api/tahapan-anggaran
Authorization: Bearer <super_admin_token>

# Test with kepala_bidang role - should fail (403)
POST /api/tahapan-anggaran
Authorization: Bearer <kepala_bidang_token>
```

### Frontend Testing
1. Login sebagai super_admin/admin → tombol "Buat Tahapan" harus visible
2. Login sebagai kepala_bidang/staff → tombol "Buat Tahapan" harus hidden
3. Manual API call tanpa authorization → endpoint returns 403 dengan pesan

## Migration Path

### Phase 1 (Current Implementation)
- ✅ Route-level authorization dengan middleware
- ✅ Controller-level authorization checks
- ✅ Frontend role-based conditional rendering
- ✅ Proper error messages

### Phase 2 (Planned)
- [ ] Kebijakan berbasis bidang untuk role kepala_bidang
- [ ] Audit logging untuk semua operasi CRUD
- [ ] Permission management di UI admin panel

### Phase 3 (Optional)
- [ ] API permission scopes untuk third-party integrations
- [ ] Approval workflow untuk tahapan anggaran baru
- [ ] Email notifications untuk super_admin saat tahapan dimodifikasi
