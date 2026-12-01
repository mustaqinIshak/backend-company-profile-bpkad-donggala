# 🌐 Kerangka Kinerja SelectDropdown APIs

## Status: ✅ IMPLEMENTED & READY

API endpoints khusus untuk membuat Kerangka Kinerja dengan data master ter-filter berdasarkan bidang user.

---

## 📋 API Endpoints

### 1️⃣ GET /api/kerangka-kinerja/bidangs
**Get bidangs for current user (dengan metadata)**

```bash
# Request
GET /api/kerangka-kinerja/bidangs
Authorization: Bearer TOKEN
Accept: application/json

# Response (User dengan 1 bidang - User Bidang)
HTTP/1.1 200 OK
{
  "success": true,
  "message": "Data Bidang untuk Kerangka Kinerja berhasil dimuat",
  "data": [
    {
      "id": 1,
      "name": "Bidang Perencanaan",
      "is_primary": true,
      "can_select": false          ← Read-only (single bidang user)
    }
  ]
}

# Response (Super Admin atau user dengan 2+ bidang)
HTTP/1.1 200 OK
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Bidang Perencanaan",
      "is_primary": true,
      "can_select": true          ← Can select other bidang
    },
    {
      "id": 2,
      "name": "Bidang Keuangan",
      "is_primary": false,
      "can_select": true
    }
  ]
}
```

**Use Case**: 
- Load bidang options at form init
- If single bidang → auto-select & disable
- If multiple bidangs → show dropdown

---

### 2️⃣ GET /api/kerangka-kinerja/programs
**Get programs filtered by bidang_id**

```bash
# Request
GET /api/kerangka-kinerja/programs?bidang_id=1&search=strategis
Authorization: Bearer TOKEN

# Response
HTTP/1.1 200 OK
{
  "success": true,
  "message": "Data Program untuk Kerangka Kinerja berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "01 - Program Strategis Nasional",
      "bidang_id": 1
    },
    {
      "value": 2,
      "label": "02 - Program Operasional",
      "bidang_id": 1
    }
  ]
}

# Error: User tidak punya akses bidang ini
HTTP/1.1 403 Forbidden
{
  "success": false,
  "message": "Anda tidak memiliki akses ke bidang ini"
}
```

**Security**: 
- Backend validates: `user.canAccessBidang(bidang_id)`
- 403 Forbidden jika user tidak punya akses

**Use Case**:
- When bidang field changes (or on form init)
- Fetch programs for selected bidang
- Populate program dropdown

---

### 3️⃣ GET /api/kerangka-kinerja/kegiatan
**Get kegiatan filtered by program_id**

```bash
# Request
GET /api/kerangka-kinerja/kegiatan?program_id=1&search=
Authorization: Bearer TOKEN

# Response
HTTP/1.1 200 OK
{
  "success": true,
  "message": "Data Kegiatan untuk Kerangka Kinerja berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "01 - Kegiatan Penyusunan Strategi",
      "program_id": 1
    },
    {
      "value": 2,
      "label": "02 - Kegiatan Monitoring",
      "program_id": 1
    }
  ]
}
```

**Use Case**:
- When program field changes
- Fetch kegiatan for selected program
- Populate kegiatan dropdown

---

### 4️⃣ GET /api/kerangka-kinerja/subkegiatan
**Get subkegiatan filtered by program_id**

```bash
# Request
GET /api/kerangka-kinerja/subkegiatan?program_id=1&search=
Authorization: Bearer TOKEN

# Response
HTTP/1.1 200 OK
{
  "success": true,
  "message": "Data Subkegiatan untuk Kerangka Kinerja berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "01 - Sub Kegiatan Analisis Situasi",
      "program_id": 1
    },
    {
      "value": 2,
      "label": "02 - Sub Kegiatan Perencanaan",
      "program_id": 1
    }
  ]
}
```

**Note**: Filter by program_id (sama seperti kegiatan)

**Use Case**:
- When program field changes
- Fetch subkegiatan for selected program
- Populate subkegiatan dropdown

---

### 5️⃣ GET /api/kerangka-kinerja/indikator
**Get all indikator (universal, no bidang filter)**

```bash
# Request
GET /api/kerangka-kinerja/indikator?search=jumlah
Authorization: Bearer TOKEN

# Response
HTTP/1.1 200 OK
{
  "success": true,
  "message": "Data Indikator untuk Kerangka Kinerja berhasil dimuat",
  "data": [
    {
      "value": 1,
      "label": "Jumlah laporan analisis"
    },
    {
      "value": 2,
      "label": "Jumlah peserta"
    },
    {
      "value": 3,
      "label": "Tingkat kepuasan"
    }
  ]
}
```

**Note**: Indikator bersifat universal, tidak ada filter bidang

**Use Case**:
- Load indikator list at form init
- Support multi-select (checkbox)
- User bisa select multiple indikators

---

## 🔄 Data Flow

```
User Login
   ↓
Load Kerangka Kinerja Form
   ├─ GET /api/kerangka-kinerja/bidangs
   │  └─ Response: User's bidangs [1, 2]
   │
   ├─ If 1 bidang: Auto-select & disable
   │  └─ auto_bidang_id = 1
   │
   └─ If >1 bidang: Show bidang dropdown
      └─ User select bidang

   ↓

When Bidang Selected
   ├─ GET /api/kerangka-kinerja/programs?bidang_id=1
   │  └─ Response: Programs in bidang 1
   │
   └─ Show program dropdown

   ↓

When Program Selected
   ├─ GET /api/kerangka-kinerja/kegiatan?program_id=1
   │  └─ Response: Kegiatan in program 1
   │
   └─ Show kegiatan dropdown

   ↓

When Kegiatan Selected
   └─ (Optional: show subkegiatan or proceed)

   ↓

Load Indikator List
   ├─ GET /api/kerangka-kinerja/indikator
   │  └─ Response: All indikators
   │
   └─ Show indikator multi-select

   ↓

Submit Form
   └─ POST /api/kerangka-kinerja
      ├─ Validate: user.canAccessBidang(bidang_id)?
      ├─ Validate: program belongs to bidang?
      ├─ Validate: kegiatan belongs to program?
      └─ Create kerangka_kinerja record
```

---

## 🛡️ Authorization & Validation

### Frontend Layer (UX)
- Bidang dropdown auto-filled or restricted to user's bidangs
- Program dropdown only shows programs from selected bidang
- Kegiatan cascade from selected program
- Subkegiatan cascade from selected program

### Backend Layer (Security)
1. **Authentication** (all endpoints require Bearer token)
   ```
   GET /api/kerangka-kinerja/programs
   Authorization: Bearer TOKEN_REQUIRED
   ```

2. **Authorization** (bidang access check)
   ```php
   if (!$user->canAccessBidang($bidang_id)) {
       return 403 Forbidden
   }
   ```

3. **Validation** (data integrity)
   ```
   Program.bidang_id == selected_bidang_id?
   Kegiatan.program_id == selected_program_id?
   Subkegiatan.program_id == selected_program_id?
   ```

---

## 📱 Frontend Implementation Example

### React Hook Implementation

```typescript
function useKerangkaKinerjaForm() {
  const [form, setForm] = useState({
    bidang_id: null,
    program_id: null,
    kegiatan_id: null,
    subkegiatan_id: null,
  });

  const [data, setData] = useState({
    bidangs: [],
    programs: [],
    kegiatans: [],
    subkegiatans: [],
  });

  // 1. Load bidangs on mount
  useEffect(() => {
    axios.get('/api/kerangka-kinerja/bidangs')
      .then(res => {
        setData(prev => ({ ...prev, bidangs: res.data.data }));
        
        // Auto-select if single bidang
        if (res.data.data.length === 1 && !res.data.data[0].can_select) {
          setForm(prev => ({ ...prev, bidang_id: res.data.data[0].id }));
        }
      });
  }, []);

  // 2. Load programs when bidang changes
  useEffect(() => {
    if (!form.bidang_id) return;
    
    axios.get(`/api/kerangka-kinerja/programs?bidang_id=${form.bidang_id}`)
      .then(res => {
        setData(prev => ({ ...prev, programs: res.data.data }));
        setForm(prev => ({ ...prev, program_id: null })); // Reset
      })
      .catch(err => {
        if (err.response?.status === 403) {
          alert('Anda tidak memiliki akses ke bidang ini');
        }
      });
  }, [form.bidang_id]);

  // 3. Load kegiatan when program changes
  useEffect(() => {
    if (!form.program_id) return;
    
    axios.get(`/api/kerangka-kinerja/kegiatan?program_id=${form.program_id}`)
      .then(res => {
        setData(prev => ({ ...prev, kegiatans: res.data.data }));
        setForm(prev => ({ ...prev, kegiatan_id: null })); // Reset
      });
  }, [form.program_id]);

  // 4. Load subkegiatan when program changes
  useEffect(() => {
    if (!form.program_id) return;
    
    axios.get(`/api/kerangka-kinerja/subkegiatan?program_id=${form.program_id}`)
      .then(res => {
        setData(prev => ({ ...prev, subkegiatans: res.data.data }));
        setForm(prev => ({ ...prev, subkegiatan_id: null })); // Reset
      });
  }, [form.program_id]);

  return { form, setForm, data };
}
```

---

## ✅ Implementation Checklist

Backend:
- [x] Create endpoint: `GET /api/kerangka-kinerja/bidangs`
- [x] Create endpoint: `GET /api/kerangka-kinerja/programs`
- [x] Create endpoint: `GET /api/kerangka-kinerja/kegiatan`
- [x] Create endpoint: `GET /api/kerangka-kinerja/subkegiatan`
- [x] Create endpoint: `GET /api/kerangka-kinerja/indikator`
- [x] Add routes in `routes/api.php`
- [x] Add authorization checks
- [x] Add validation logic
- [x] Add method in SelectSearchDropdownController

Frontend:
- [ ] Create TypeScript interfaces
- [ ] Create React component for form
- [ ] Implement cascade dropdown logic
- [ ] Handle loading states
- [ ] Handle error states (especially 403)
- [ ] Test with real Postman calls
- [ ] Test with different user types

---

## 🧪 Testing Guide

### Test 1: Single Bidang User

```bash
# Login as user with 1 bidang
# GET /api/kerangka-kinerja/bidangs
# Expected:
# - bidangs[0].can_select = false
# - bidangs.length = 1

# Frontend should:
# - Auto-select bidang_id = 1
# - Disable bidang field (read-only)
```

### Test 2: Multi Bidang User

```bash
# Login as super admin or user with 2+ bidang
# GET /api/kerangka-kinerja/bidangs
# Expected:
# - bidangs[].can_select = true for all
# - bidangs.length > 1

# Frontend should:
# - Show bidang dropdown
# - Allow user to select any bidang
```

### Test 3: Program Filtering

```bash
# Select bidang_id = 1
# GET /api/kerangka-kinerja/programs?bidang_id=1
# Expected:
# - Only programs where program.bidang_id = 1

# Select bidang_id = 2
# GET /api/kerangka-kinerja/programs?bidang_id=2
# Expected:
# - Only programs where program.bidang_id = 2
```

### Test 4: Authorization Check

```bash
# Login as User A (bidang: 1, 2)
# GET /api/kerangka-kinerja/programs?bidang_id=3
# Expected: 403 Forbidden
# Error message: "Anda tidak memiliki akses ke bidang ini"
```

### Test 5: Cascade Logic

```bash
# 1. Select bidang_id = 1
#    └─ Load programs from bidang 1
#
# 2. Select program_id = 5 (from bidang 1)
#    └─ Load kegiatan from program 5
#    └─ Load subkegiatan from program 5
#
# 3. Load indikator (universal)
#    └─ All indikators without filter
```

---

## 📚 Reference

**Files Updated**:
- `app/Http/Controllers/Api/SelectSearchDropdownController.php`
  - Added 5 new methods for kerangka kinerja
  
- `routes/api.php`
  - Added 5 new routes in protected routes group

**Documentation**:
- `KERANGKA_KINERJA_CREATE_FLOW.md` - Complete flow guide
- `ADMIN_CONTROLLER_USER_BIDANG.md` - User bidang data structure
- `SELECTDROPDOWN_BIDANG_FILTERING.md` - Master data filtering

---

## 🚀 Ready for Implementation

Frontend team dapat mulai implement form component dengan cascade dropdown logic menggunakan API endpoints ini!

**All endpoints**: 
- ✅ Implemented
- ✅ Authorized
- ✅ Validated
- ✅ Documented

---

*Last Updated: 2026-11-24 18:26*
*Status: Production Ready*
