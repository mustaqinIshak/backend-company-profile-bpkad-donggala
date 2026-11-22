# 🎯 Program Frontend Implementation Guide (Many-to-Many)

**Quick Reference for AI Agent & Frontend Development**

---

## 📋 Summary of Changes

### Old Flow (One-to-Many) ❌
```
Create Program Form
  └─ Kode, Nama, Bidang (single select dropdown)
  └─ POST /api/programs with bidang_id
  └─ Done
```

### New Flow (Many-to-Many) ✅
```
Create Program Form
  └─ Step 1: Kode, Nama only
  └─ Step 2: Select Multiple Bidang (checkboxes)
  
  └─ POST /api/program → Get Program ID
  └─ For each Bidang: POST /api/program/{id}/attach-bidang
  └─ Done
```

---

## 🔄 CRUD Operations Map

### CREATE
```javascript
// BEFORE (Old)
POST /api/programs
{ "kode": "...", "nama": "...", "bidang_id": 1 }

// AFTER (New)
Step 1: POST /api/program
        { "kode": "...", "nama": "..." }
        
Step 2: POST /api/program/{id}/attach-bidang (for each selected bidang)
        { "bidang_id": 1 }
        POST /api/program/{id}/attach-bidang
        { "bidang_id": 2 }
```

### READ
```javascript
// BEFORE (Old)
GET /api/programs/{id}
Response: { id, kode, nama, bidang_id, bidang: {...} }

// AFTER (New)
GET /api/program/{id}
Response: { id, kode, nama, bidangs: [{...}, {...}] }
          // bidangs is ARRAY, not object
```

### UPDATE
```javascript
// BEFORE (Old)
PUT /api/programs/{id}
{ "kode": "...", "nama": "...", "bidang_id": 1 }

// AFTER (New)
PUT /api/program/{id}
{ "kode": "...", "nama": "..." }
// Update Bidang separately via attach/detach
```

### DELETE
```javascript
// BEFORE (Old)
DELETE /api/programs/{id}

// AFTER (New)
DELETE /api/program/{id}
// Same endpoint, cascade delete handled automatically
```

---

## 🎨 UI Component Changes

### Form Component Changes

#### Before: Single Bidang Select
```jsx
<select name="bidang_id" required>
  <option value="">-- Pilih Bidang --</option>
  <option value="1">Bidang Perencanaan</option>
  <option value="2">Bidang Kesejahteraan</option>
</select>
```

#### After: Multiple Bidang Checkboxes
```jsx
{/* Bidang Selection */}
<fieldset>
  <legend>Pilih Bidang *</legend>
  {bidangs.map(bidang => (
    <label key={bidang.id}>
      <input 
        type="checkbox" 
        name="bidangs" 
        value={bidang.id}
        checked={selectedBidangIds.includes(bidang.id)}
        onChange={(e) => handleBidangChange(e)}
        required={selectedBidangIds.length === 0}
      />
      {bidang.nama}
    </label>
  ))}
</fieldset>
```

### List Component Changes

#### Before: Show single Bidang
```jsx
{program.bidang && (
  <span>{program.bidang.nama}</span>
)}
```

#### After: Show multiple Bidang
```jsx
{program.bidangs && program.bidangs.length > 0 ? (
  <ul>
    {program.bidangs.map(b => (
      <li key={b.id}>{b.nama}</li>
    ))}
  </ul>
) : (
  <span className="text-muted">Belum ada Bidang</span>
)}
```

---

## 📡 API Call Patterns

### Pattern 1: Create Program with Bidang

```javascript
async function createProgramWithBidang(formData) {
  try {
    // Step 1: Create program
    const programRes = await fetch('/api/program', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${getToken()}`
      },
      body: JSON.stringify({
        kode: formData.kode,
        nama: formData.nama
      })
    });

    if (!programRes.ok) throw new Error('Create program failed');
    const { data: program } = await programRes.json();

    // Step 2: Attach each selected bidang
    const bidangIds = formData.bidangIds || [];
    const attachPromises = bidangIds.map(bidangId =>
      fetch(`/api/program/${program.id}/attach-bidang`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${getToken()}`
        },
        body: JSON.stringify({ bidang_id: bidangId })
      })
    );

    await Promise.all(attachPromises);
    
    return { success: true, data: program };
  } catch (error) {
    console.error('Error:', error);
    return { success: false, error: error.message };
  }
}
```

### Pattern 2: Update Program & Bidang

```javascript
async function updateProgramBidang(programId, kode, nama, newBidangIds) {
  try {
    // Step 1: Update program info
    const updateRes = await fetch(`/api/program/${programId}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${getToken()}`
      },
      body: JSON.stringify({ kode, nama })
    });

    if (!updateRes.ok) throw new Error('Update program failed');

    // Step 2: Get current bidang associations
    const detailRes = await fetch(`/api/program/${programId}`, {
      headers: { 'Authorization': `Bearer ${getToken()}` }
    });
    const { data: program } = await detailRes.json();
    const currentBidangIds = program.bidangs.map(b => b.id);

    // Step 3: Detach removed bidangs
    const toRemove = currentBidangIds.filter(id => !newBidangIds.includes(id));
    const detachPromises = toRemove.map(bidangId =>
      fetch(`/api/program/${programId}/detach-bidang`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${getToken()}`
        },
        body: JSON.stringify({ bidang_id: bidangId })
      })
    );

    // Step 4: Attach new bidangs
    const toAdd = newBidangIds.filter(id => !currentBidangIds.includes(id));
    const attachPromises = toAdd.map(bidangId =>
      fetch(`/api/program/${programId}/attach-bidang`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${getToken()}`
        },
        body: JSON.stringify({ bidang_id: bidangId })
      })
    );

    await Promise.all([...detachPromises, ...attachPromises]);
    
    return { success: true };
  } catch (error) {
    console.error('Error:', error);
    return { success: false, error: error.message };
  }
}
```

### Pattern 3: Get Programs & Filter by Bidang

```javascript
async function getProgramsByBidang(bidangId) {
  try {
    // Get all programs
    const res = await fetch('/api/program?per_page=100', {
      headers: { 'Authorization': `Bearer ${getToken()}` }
    });
    
    const { data: programs } = await res.json();
    
    // Filter programs that have the selected bidang
    const filtered = programs.filter(program =>
      program.bidangs.some(b => b.id === bidangId)
    );
    
    return { success: true, data: filtered };
  } catch (error) {
    console.error('Error:', error);
    return { success: false, error: error.message };
  }
}
```

---

## ⚠️ Important Notes for Frontend

### 1. URL Changes
```
OLD: /api/programs
NEW: /api/program (singular!)
```

### 2. Response Format Changes
```javascript
// OLD Response
{
  "data": {
    "id": 1,
    "bidang_id": 1,
    "bidang": {        // Single object
      "id": 1,
      "nama": "..."
    }
  }
}

// NEW Response
{
  "data": {
    "id": 1,
    "bidangs": [       // Array of objects!
      {
        "id": 1,
        "nama": "...",
        "pivot": {     // Pivot table data
          "created_at": "...",
          "updated_at": "..."
        }
      },
      {
        "id": 2,
        "nama": "...",
        "pivot": { ... }
      }
    ]
  }
}
```

### 3. Validation Changes
```javascript
// Before: bidang_id required in POST body
// After: kode, nama required; bidang_id NOT in POST body

// Error Handling
if (response.status === 422) {
  const errors = await response.json();
  // Errors might include:
  // - "kode already exists"
  // - "nama is required"
  // - "bidang_id must exist" (when attaching)
}
```

### 4. No Direct Bidang_id in Form
```javascript
// ❌ WRONG
const formData = {
  kode: "...",
  nama: "...",
  bidang_id: 1  // This field doesn't exist anymore!
}

// ✅ CORRECT
const formData = {
  kode: "...",
  nama: "..."
}
const bidangIds = [1, 2, 3]  // Separate array
```

---

## 🧪 Testing Checklist

### Form Creation
- [ ] Form has text inputs for Kode & Nama
- [ ] Form has checkboxes/multi-select for Bidang
- [ ] At least one Bidang must be selected
- [ ] Submit creates Program then attaches Bidang
- [ ] Success message shows all assigned Bidang

### Form Update
- [ ] Edit form loads Program data
- [ ] Edit form shows all currently assigned Bidang (checked)
- [ ] Can add new Bidang to existing Program
- [ ] Can remove Bidang from Program
- [ ] Saves correctly without losing data

### List Display
- [ ] Program list shows all Programs
- [ ] Each Program shows all assigned Bidang
- [ ] Can click to view Program detail
- [ ] Shows empty state if no Programs

### Detail View
- [ ] Shows all Program information
- [ ] Shows all associated Bidang with pivot timestamps
- [ ] Shows related Kegiatan count
- [ ] Shows related Indikator count
- [ ] Edit and Delete buttons work

---

## 🔗 API Reference Quick Links

| Operation | Method | Endpoint | Body |
|-----------|--------|----------|------|
| Create | POST | `/api/program` | kode, nama |
| List | GET | `/api/program?page=1&per_page=10` | - |
| Detail | GET | `/api/program/{id}` | - |
| Update | PUT | `/api/program/{id}` | kode, nama |
| Delete | DELETE | `/api/program/{id}` | - |
| Attach Bidang | POST | `/api/program/{id}/attach-bidang` | bidang_id |
| Detach Bidang | POST | `/api/program/{id}/detach-bidang` | bidang_id |

---

## 📊 Data Model Mapping

```javascript
// What the API returns for Program
interface Program {
  id: number
  kode: string
  nama: string
  bidangs: Bidang[]  // ← ARRAY, not single object
  kegiatans: Kegiatan[]
  indikators: Indikator[]
  created_at: string
  updated_at: string
}

interface Bidang {
  id: number
  nama: string
  pivot: {
    created_at: string
    updated_at: string
  }
}

interface Kegiatan {
  id: number
  kode: string
  nama: string
  program_id: number
}

interface Indikator {
  id: number
  nama: string
  satuan: string
}
```

---

## 🚀 Implementation Priority

### Phase 1 (Critical)
1. Update CREATE form for multiple Bidang selection
2. Update API calls to new endpoints
3. Add attach/detach logic after Program creation

### Phase 2 (Important)
4. Update UPDATE form for Bidang management
5. Update LIST view to show multiple Bidang
6. Add Bidang remove buttons in detail/list

### Phase 3 (Nice to Have)
7. Add filter by Bidang to list view
8. Add grouping by Bidang in list
9. Add batch operations for multiple Programs

---

## ❓ Common Questions

**Q: Bagaimana state management untuk selected Bidang?**  
A: Use array state: `const [selectedBidangIds, setSelectedBidangIds] = useState([])` atau `formData.bidang_ids`

**Q: Apakah bisa update Program tanpa ubah Bidang?**  
A: Ya, hanya update kode/nama via PUT, Bidang tetap sama

**Q: Bagaimana jika tidak ada Bidang yang dipilih saat create?**  
A: Validasi di frontend, minimal 1 Bidang harus dipilih. API juga bisa dibuat tanpa Bidang tapi tidak disarankan.

**Q: Bagaimana handle error ketika attach bidang gagal?**  
A: Catch error di attach step, rollback Program creation atau show error message

**Q: Apakah bidangs array bisa kosong?**  
A: Ya, jika Program belum di-assign ke Bidang manapun. Pastikan UI handle ini dengan empty state.

---

## 📞 Backend Support

**Available Endpoints:** ✅ Ready  
**Migration Status:** ✅ Complete  
**Testing Status:** ✅ Verified  

**Contacts:**
- API Documentation: `PROGRAM_API_DOCUMENTATION_M2M.md`
- Database Schema: `database/migrations/2026_11_22_000000_refactor_bidang_program_to_many_to_many.php`
- Code Reference: `app/Http/Controllers/Api/ProgramController.php`

---

**Version:** 2.0 (Many-to-Many)  
**Last Updated:** 2026-11-22 19:40 UTC+8  
**Status:** ✅ Ready for Frontend Implementation
