# 📖 Program API Documentation - Many-to-Many Implementation

**Version:** 2.0 (Many-to-Many)  
**Date:** 2026-11-22  
**Status:** ✅ Implemented & Migration Completed

---

## 1. Overview

Program API telah direfactor dari **One-to-Many** menjadi **Many-to-Many** relationship dengan Bidang (Organisasi). Ini memungkinkan satu Program untuk dilayani oleh **multiple Bidang** dan satu Bidang dapat memiliki **multiple Program**.

### Hierarchy
```
Bidang (Many) ◄────────────► (Many) Program
       ↑                           ↑
       └─────── bidang_program ───┘
              (Pivot Table)
```

---

## 2. API Endpoints

### 2.1 CREATE Program

**Endpoint:**
```bash
POST /api/program
Content-Type: application/json
Authorization: Bearer {token}
```

**Request Body:**
```json
{
  "kode": "PRG-001",
  "nama": "Program Perencanaan Strategis"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Program berhasil dibuat",
  "data": {
    "id": 1,
    "kode": "PRG-001",
    "nama": "Program Perencanaan Strategis",
    "created_at": "2026-11-22T19:40:00Z",
    "updated_at": "2026-11-22T19:40:00Z"
  }
}
```

**Validation Rules:**
- `kode`: Required, Unique, Max 20 characters
- `nama`: Required, Max 255 characters

---

### 2.2 READ - List All Programs

**Endpoint:**
```bash
GET /api/program?page=1&per_page=10
Authorization: Bearer {token}
```

**Query Parameters:**
- `page` (optional): Page number, default 1
- `per_page` (optional): Items per page, default 10

**Response (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "kode": "PRG-001",
      "nama": "Program Perencanaan Strategis",
      "created_at": "2026-11-22T19:40:00Z",
      "updated_at": "2026-11-22T19:40:00Z"
    },
    {
      "id": 2,
      "kode": "PRG-002",
      "nama": "Program Pemberdayaan Masyarakat",
      "created_at": "2026-11-22T19:41:00Z",
      "updated_at": "2026-11-22T19:41:00Z"
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 10,
    "total": 2,
    "last_page": 1
  }
}
```

---

### 2.3 READ - Get Program Detail

**Endpoint:**
```bash
GET /api/program/{id}
Authorization: Bearer {token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "kode": "PRG-001",
    "nama": "Program Perencanaan Strategis",
    "bidangs": [
      {
        "id": 1,
        "nama": "Bidang Perencanaan Pembangunan",
        "pivot": {
          "created_at": "2026-11-22T19:40:00Z",
          "updated_at": "2026-11-22T19:40:00Z"
        }
      },
      {
        "id": 2,
        "nama": "Bidang Kesejahteraan",
        "pivot": {
          "created_at": "2026-11-22T19:41:00Z",
          "updated_at": "2026-11-22T19:41:00Z"
        }
      }
    ],
    "kegiatans": [
      {
        "id": 1,
        "kode": "KGT-001",
        "nama": "Kegiatan Penyusunan Strategi",
        "program_id": 1
      }
    ],
    "indikators": [
      {
        "id": 1,
        "nama": "Jumlah dokumen strategi yang tersusun",
        "satuan": "dokumen"
      }
    ],
    "created_at": "2026-11-22T19:40:00Z",
    "updated_at": "2026-11-22T19:40:00Z"
  }
}
```

**Key Points:**
- `bidangs` array contains all associated Bidang
- Each Bidang includes `pivot` data (timestamps from pivot table)
- `kegiatans` array contains Activities under this Program
- `indikators` array contains Performance Indicators

---

### 2.4 UPDATE Program

**Endpoint:**
```bash
PUT /api/program/{id}
Content-Type: application/json
Authorization: Bearer {token}
```

**Request Body:**
```json
{
  "kode": "PRG-001",
  "nama": "Program Perencanaan Strategis Berkelanjutan"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Program berhasil diperbarui",
  "data": {
    "id": 1,
    "kode": "PRG-001",
    "nama": "Program Perencanaan Strategis Berkelanjutan",
    "created_at": "2026-11-22T19:40:00Z",
    "updated_at": "2026-11-22T19:50:00Z"
  }
}
```

**Notes:**
- Cannot update bidang associations via PUT (use attach/detach endpoints)
- Only kode and nama can be updated

---

### 2.5 DELETE Program

**Endpoint:**
```bash
DELETE /api/program/{id}
Authorization: Bearer {token}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Program berhasil dihapus"
}
```

**Important:**
- Soft delete enabled
- Associated Bidang links in pivot table are removed (cascade)
- Program record remains in database with deleted_at timestamp

---

### 2.6 ATTACH Bidang to Program

**Endpoint:**
```bash
POST /api/program/{id}/attach-bidang
Content-Type: application/json
Authorization: Bearer {token}
```

**Request Body:**
```json
{
  "bidang_id": 1
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Bidang berhasil ditambahkan ke Program",
  "data": {
    "id": 1,
    "kode": "PRG-001",
    "nama": "Program Perencanaan Strategis",
    "bidangs": [
      {
        "id": 1,
        "nama": "Bidang Perencanaan Pembangunan",
        "pivot": {
          "created_at": "2026-11-22T19:40:00Z",
          "updated_at": "2026-11-22T19:40:00Z"
        }
      }
    ],
    "created_at": "2026-11-22T19:40:00Z",
    "updated_at": "2026-11-22T19:40:00Z"
  }
}
```

**Validation:**
- `bidang_id` must exist in bidangs table
- Prevents duplicate Program-Bidang associations (unique constraint)

**Error Response (422):**
```json
{
  "success": false,
  "message": "Validation error",
  "errors": {
    "bidang_id": ["The bidang_id field is required."]
  }
}
```

---

### 2.7 DETACH Bidang from Program

**Endpoint:**
```bash
POST /api/program/{id}/detach-bidang
Content-Type: application/json
Authorization: Bearer {token}
```

**Request Body:**
```json
{
  "bidang_id": 1
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Bidang berhasil dihapus dari Program",
  "data": {
    "id": 1,
    "kode": "PRG-001",
    "nama": "Program Perencanaan Strategis",
    "bidangs": [],
    "created_at": "2026-11-22T19:40:00Z",
    "updated_at": "2026-11-22T19:40:00Z"
  }
}
```

**Notes:**
- Removes the association record from pivot table
- Does not delete Program or Bidang records
- Returns updated Program with remaining Bidang associations

---

## 3. Frontend Implementation Workflow

### 3.1 Create Program with Bidang Assignment

**Step 1: Create Program (without Bidang initially)**
```javascript
// Create the program
const programResponse = await fetch('/api/program', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Authorization': `Bearer ${token}`
  },
  body: JSON.stringify({
    kode: 'PRG-001',
    nama: 'Program Perencanaan Strategis'
  })
});

const program = await programResponse.json();
const programId = program.data.id;
```

**Step 2: Assign Bidang to Program**
```javascript
// Attach first bidang
const attach1 = await fetch(`/api/program/${programId}/attach-bidang`, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Authorization': `Bearer ${token}`
  },
  body: JSON.stringify({
    bidang_id: 1
  })
});

// Attach second bidang
const attach2 = await fetch(`/api/program/${programId}/attach-bidang`, {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'Authorization': `Bearer ${token}`
  },
  body: JSON.stringify({
    bidang_id: 2
  })
});
```

**Combined Flow:**
```
1. Submit Program Form → POST /api/program
2. Get Program ID from response
3. For each selected Bidang → POST /api/program/{id}/attach-bidang
4. Show success message with assigned Bidang list
```

---

### 3.2 Edit Program & Manage Bidang

**Get Current Program:**
```bash
GET /api/program/{id}
```

**Update Program Info:**
```bash
PUT /api/program/{id}
{
  "kode": "PRG-001",
  "nama": "Updated Program Name"
}
```

**Update Bidang Associations:**
```javascript
// Get current bidangs
const program = await fetch(`/api/program/${id}`).then(r => r.json());
const currentBidangIds = program.data.bidangs.map(b => b.id);

// New bidangs selected by user
const selectedBidangIds = [1, 3];

// Remove bidangs that were deselected
const toRemove = currentBidangIds.filter(id => !selectedBidangIds.includes(id));
for (const bidangId of toRemove) {
  await fetch(`/api/program/${id}/detach-bidang`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${token}`
    },
    body: JSON.stringify({ bidang_id: bidangId })
  });
}

// Add bidangs that were newly selected
const toAdd = selectedBidangIds.filter(id => !currentBidangIds.includes(id));
for (const bidangId of toAdd) {
  await fetch(`/api/program/${id}/attach-bidang`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'Authorization': `Bearer ${token}`
    },
    body: JSON.stringify({ bidang_id: bidangId })
  });
}
```

---

### 3.3 List Programs Grouped by Bidang

**Get all Programs:**
```bash
GET /api/program?per_page=100
```

**Frontend grouping logic:**
```javascript
const programs = await fetch('/api/program?per_page=100').then(r => r.json());

// Group by bidang
const groupedByBidang = {};

programs.data.forEach(program => {
  program.bidangs.forEach(bidang => {
    if (!groupedByBidang[bidang.id]) {
      groupedByBidang[bidang.id] = {
        bidang: bidang,
        programs: []
      };
    }
    groupedByBidang[bidang.id].programs.push(program);
  });
});

// Render grouped list
Object.values(groupedByBidang).forEach(group => {
  console.log(`Bidang: ${group.bidang.nama}`);
  group.programs.forEach(prog => {
    console.log(`  - ${prog.kode}: ${prog.nama}`);
  });
});
```

---

## 4. Database Schema Reference

### Programs Table
```sql
CREATE TABLE programs (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  kode VARCHAR(255) UNIQUE NOT NULL,
  nama VARCHAR(255) NOT NULL,
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  deleted_at TIMESTAMP (soft delete)
)
```

**Note:** `bidang_id` column has been REMOVED from programs table.

---

### Bidang_Program Pivot Table
```sql
CREATE TABLE bidang_program (
  id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
  bidang_id BIGINT UNSIGNED NOT NULL,
  program_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP,
  updated_at TIMESTAMP,
  deleted_at TIMESTAMP (soft delete),
  FOREIGN KEY (bidang_id) REFERENCES bidangs(id) ON DELETE CASCADE,
  FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
  UNIQUE KEY (bidang_id, program_id)
)
```

**Key Features:**
- Tracks Program-Bidang relationships
- Soft deletes for audit trail
- Timestamps for creation/update tracking
- Unique constraint prevents duplicate associations

---

## 5. Frontend UI Changes Required

### 5.1 Create Program Form

**Before (Old One-to-Many):**
```
┌─────────────────────────────┐
│ Create Program              │
├─────────────────────────────┤
│ Kode:     [____________]    │
│ Nama:     [____________]    │
│ Bidang:   [Dropdown ▼ ]    │  ← Single select
├─────────────────────────────┤
│ [Cancel] [Create]           │
└─────────────────────────────┘
```

**After (New Many-to-Many):**
```
┌─────────────────────────────┐
│ Create Program              │
├─────────────────────────────┤
│ Kode:     [____________]    │
│ Nama:     [____________]    │
│ Bidang:                     │
│ ☐ Bidang 1 (Planning)      │
│ ☐ Bidang 2 (Welfare)       │
│ ☐ Bidang 3 (Development)   │
├─────────────────────────────┤
│ [Cancel] [Create]           │
└─────────────────────────────┘
```

---

### 5.2 Edit Program Form

Add "Bidang Management" section:

```
┌──────────────────────────────────┐
│ Edit Program: PRG-001            │
├──────────────────────────────────┤
│ Kode: PRG-001                    │
│ Nama: [Program Name        ]     │
│                                  │
│ Assigned Bidang:                 │
│ ✓ Bidang 1 (Planning)      [×]  │
│ ✓ Bidang 2 (Welfare)       [×]  │
│                                  │
│ Available Bidang to Add:         │
│ ☐ Bidang 3 (Development)        │
│ ☐ Bidang 4 (Infrastructure)     │
├──────────────────────────────────┤
│ [Cancel] [Save Changes]          │
└──────────────────────────────────┘
```

---

### 5.3 Program List/Detail View

Display all associated Bidang:

```
Program: PRG-001
─────────────────────────────
Kode: PRG-001
Nama: Program Perencanaan Strategis
Status: Active

Assigned to Bidang:
  • Bidang Perencanaan Pembangunan (since 2026-11-22)
  • Bidang Kesejahteraan (since 2026-11-22)

Related Data:
  Kegiatan: 5
  Sub Kegiatan: 12
  Indicators: 8
```

---

## 6. Error Handling

### 6.1 Common Error Responses

**404 Not Found - Program doesn't exist**
```json
{
  "success": false,
  "message": "Program tidak ditemukan"
}
```

**422 Validation Error**
```json
{
  "success": false,
  "message": "Validation error",
  "errors": {
    "kode": ["The kode field is required."],
    "nama": ["The nama field must not exceed 255 characters."]
  }
}
```

**422 Duplicate Bidang Association**
```json
{
  "success": false,
  "message": "Validation error",
  "errors": {
    "bidang_id": ["Bidang sudah ditambahkan ke Program ini."]
  }
}
```

**401 Unauthorized**
```json
{
  "success": false,
  "message": "Unauthenticated"
}
```

---

## 7. Implementation Checklist for Frontend

### CRUD Operations
- [ ] **CREATE** Program
  - [ ] Form with Kode & Nama fields
  - [ ] Multiple Bidang selection (checkboxes/multi-select)
  - [ ] Submit creates Program then attaches each selected Bidang
  - [ ] Show success/error messages

- [ ] **READ** Programs List
  - [ ] Display all Programs with pagination
  - [ ] Show associated Bidang for each Program
  - [ ] Add filter by Bidang (optional enhancement)

- [ ] **READ** Program Detail
  - [ ] Show all program information
  - [ ] Display all associated Bidang
  - [ ] Show related Kegiatan and Indikators
  - [ ] Show pivot table timestamps

- [ ] **UPDATE** Program
  - [ ] Edit Kode & Nama
  - [ ] Add/Remove Bidang associations
  - [ ] Validate unique Kode across system
  - [ ] Show success/error messages

- [ ] **DELETE** Program
  - [ ] Confirm dialog before deletion
  - [ ] Handle cascade delete of Bidang associations
  - [ ] Update list after deletion

### Bidang Management (New)
- [ ] **ATTACH** Bidang to Program
  - [ ] Show available Bidang to add
  - [ ] Prevent duplicate assignments
  - [ ] Show success message

- [ ] **DETACH** Bidang from Program
  - [ ] Show "Remove" button for each assigned Bidang
  - [ ] Confirm before removal
  - [ ] Update list after removal

---

## 8. API Integration Example (React)

```javascript
// Hook untuk Program CRUD
const useProgram = () => {
  const [programs, setPrograms] = useState([]);
  const [loading, setLoading] = useState(false);
  const token = localStorage.getItem('token');

  // List Programs
  const getPrograms = async (page = 1) => {
    setLoading(true);
    try {
      const res = await fetch(`/api/program?page=${page}&per_page=10`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      const data = await res.json();
      setPrograms(data.data);
      return data;
    } catch (error) {
      console.error('Error fetching programs:', error);
    } finally {
      setLoading(false);
    }
  };

  // Get Program Detail
  const getProgramDetail = async (id) => {
    try {
      const res = await fetch(`/api/program/${id}`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      return await res.json();
    } catch (error) {
      console.error('Error fetching program detail:', error);
    }
  };

  // Create Program
  const createProgram = async (kode, nama, bidangIds) => {
    try {
      // 1. Create program
      const createRes = await fetch('/api/program', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify({ kode, nama })
      });
      const program = await createRes.json();
      const programId = program.data.id;

      // 2. Attach bidangs
      for (const bidangId of bidangIds) {
        await fetch(`/api/program/${programId}/attach-bidang`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
          },
          body: JSON.stringify({ bidang_id: bidangId })
        });
      }

      return program;
    } catch (error) {
      console.error('Error creating program:', error);
      throw error;
    }
  };

  // Update Program & Bidang
  const updateProgram = async (id, kode, nama, bidangIds) => {
    try {
      // 1. Update program info
      await fetch(`/api/program/${id}`, {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify({ kode, nama })
      });

      // 2. Get current bidangs
      const detail = await getProgramDetail(id);
      const currentBidangIds = detail.data.bidangs.map(b => b.id);

      // 3. Remove deselected bidangs
      const toRemove = currentBidangIds.filter(id => !bidangIds.includes(id));
      for (const bidangId of toRemove) {
        await fetch(`/api/program/${id}/detach-bidang`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
          },
          body: JSON.stringify({ bidang_id: bidangId })
        });
      }

      // 4. Add newly selected bidangs
      const toAdd = bidangIds.filter(id => !currentBidangIds.includes(id));
      for (const bidangId of toAdd) {
        await fetch(`/api/program/${id}/attach-bidang`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
          },
          body: JSON.stringify({ bidang_id: bidangId })
        });
      }

      return { success: true };
    } catch (error) {
      console.error('Error updating program:', error);
      throw error;
    }
  };

  // Delete Program
  const deleteProgram = async (id) => {
    try {
      const res = await fetch(`/api/program/${id}`, {
        method: 'DELETE',
        headers: { 'Authorization': `Bearer ${token}` }
      });
      return await res.json();
    } catch (error) {
      console.error('Error deleting program:', error);
      throw error;
    }
  };

  return {
    programs,
    loading,
    getPrograms,
    getProgramDetail,
    createProgram,
    updateProgram,
    deleteProgram
  };
};

export default useProgram;
```

---

## 9. Key Differences from Old Implementation

| Aspect | Old (1:M) | New (M:M) |
|--------|-----------|-----------|
| **Relationship** | Program.bidang_id FK | Pivot Table (bidang_program) |
| **Program → Bidang** | One | Many ✓ |
| **Bidang → Program** | Many | Many ✓ |
| **Bidang Selection** | Single dropdown | Multiple checkboxes |
| **Column in Programs** | `bidang_id` column | ❌ REMOVED |
| **Create Workflow** | One step | Two steps (create + attach) |
| **Edit Bidang** | PUT request | Separate attach/detach calls |
| **Data Model** | Direct FK | Via pivot table with timestamps |

---

## 10. Migration Status

✅ **Migration Complete:**
- Pivot table created: `bidang_program`
- Column removed: `programs.bidang_id`
- Foreign keys configured
- Soft deletes enabled
- Unique constraint applied

**Migration File:**
```
database/migrations/2026_11_22_000000_refactor_bidang_program_to_many_to_many.php
```

**Run Status:** ✅ DONE on 2026-11-22 19:40

---

## 11. Testing Endpoints (Postman/Insomnia)

### Create Program + Attach Bidang
```bash
# 1. Create Program
POST http://localhost/api/program
Authorization: Bearer {token}
Content-Type: application/json

{
  "kode": "PRG-001",
  "nama": "Program Perencanaan Strategis"
}

# 2. Attach Bidang 1
POST http://localhost/api/program/1/attach-bidang
Authorization: Bearer {token}
Content-Type: application/json

{
  "bidang_id": 1
}

# 3. Attach Bidang 2
POST http://localhost/api/program/1/attach-bidang
Authorization: Bearer {token}
Content-Type: application/json

{
  "bidang_id": 2
}

# 4. Get Program Detail
GET http://localhost/api/program/1
Authorization: Bearer {token}
```

---

## 12. Support & Troubleshooting

**Q: Bagaimana cara menampilkan Program berdasarkan Bidang tertentu?**  
A: Ambil data Program, filter client-side berdasarkan `bidangs` array. Backend filtering akan ditambahkan di versi berikutnya.

**Q: Apakah bidang_id masih ada di Programs table?**  
A: Tidak, sudah dihapus. Gunakan pivot table `bidang_program` untuk relationship.

**Q: Bagaimana jika Program tidak memiliki Bidang?**  
A: Program bisa dibuat tanpa Bidang, lalu di-assign kemudian via attach-bidang endpoint.

**Q: Apakah soft delete mempengaruhi Program-Bidang relationship?**  
A: Ya, cascade delete otomatis menghapus pivot records ketika Program atau Bidang dihapus.

---

## 13. Contact & References

**Related Documentation:**
- Database Schema: `database/migrations/2026_11_22_000000_refactor_bidang_program_to_many_to_many.php`
- Models: `app/Models/Program.php`, `app/Models/Bidang.php`
- Controller: `app/Http/Controllers/Api/ProgramController.php`
- Routes: `routes/api.php`

**Git Commits:**
- `060ca5d` - Refactor Bidang-Program relationship to Many-to-Many
- `1a2c7a4` - Fix migration: handle existing bidang_id column state

**Last Updated:** 2026-11-22 19:40 UTC+8

---

**📝 Note for Frontend Team:** 
Gunakan dokumentasi ini sebagai reference untuk update CRUD operations. API sudah siap dan tested. Fokus pada UI/UX untuk multiple Bidang selection dan management.
