# 📊 Master Data Pagination & Eager Loading Guide

**Updated:** 2026-11-22  
**Version:** 1.0  
**Status:** ✅ Ready for Frontend

---

## 🎯 Summary of Changes

All master data index endpoints now support **pagination** with automatic metadata and **pagination URLs**.

### Controllers Updated:

| Controller | Changes | Eager Load |
|-----------|---------|-----------|
| **Kegiatan** | ✅ Pagination + URLs | ✅ program, subkegiatans, indikators |
| **Subkegiatan** | ✅ Pagination + URLs | ✅ kegiatan, indikators |
| **Indikator** | ✅ Pagination + URLs | ❌ None |
| **Satuan** | ✅ Pagination + URLs | ❌ None |

---

## 📡 API Endpoints & Query Parameters

### Kegiatan (Program → Kegiatan)

```bash
# List kegiatan (paginated with relationships)
GET /api/kegiatan?page=1&per_page=10

# List kegiatan for specific program
GET /api/kegiatan?program_id=1&page=1&per_page=10

# Single kegiatan (with relationships)
GET /api/kegiatan/{id}
```

**Relationships Included:**
- `program` - Parent Program object
- `subkegiatans` - Array of related Sub Kegiatan
- `indikators` - Array of related Indikators

### Subkegiatan (Kegiatan → Subkegiatan)

```bash
# List subkegiatan (paginated with relationships)
GET /api/subkegiatan?page=1&per_page=10

# List subkegiatan for specific kegiatan
GET /api/subkegiatan?kegiatan_id=1&page=1&per_page=10

# Single subkegiatan (with relationships)
GET /api/subkegiatan/{id}
```

**Relationships Included:**
- `kegiatan` - Parent Kegiatan object
- `indikators` - Array of related Indikators

### Indikator

```bash
# List indikator (paginated)
GET /api/indikator?page=1&per_page=10

# List indikator for specific entity
GET /api/indikator?kegiatan_id=1&page=1&per_page=10

# Single indikator
GET /api/indikator/{id}
```

**Relationships:** None (lookup table)

### Satuan

```bash
# List satuan (paginated)
GET /api/satuan?page=1&per_page=10

# Single satuan
GET /api/satuan/{id}
```

**Relationships:** None (lookup table)

---

## 📋 Response Format

### Kegiatan Index Response (Paginated with Relationships)

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "last_page": 3,
    "total": 25,
    "per_page": 10,
    "data": [
      {
        "id": 1,
        "program_id": 1,
        "kode": "KEG-001",
        "nama": "Kegiatan Pemberdayaan",
        "program": {
          "id": 1,
          "kode": "PRG-001",
          "nama": "Program Kesejahteraan"
        },
        "subkegiatans": [
          {
            "id": 1,
            "kegiatan_id": 1,
            "kode": "SUB-001",
            "nama": "Sub Kegiatan A"
          },
          {
            "id": 2,
            "kegiatan_id": 1,
            "kode": "SUB-002",
            "nama": "Sub Kegiatan B"
          }
        ],
        "indikators": [
          {
            "id": 1,
            "nama": "Jumlah Penerima Manfaat",
            "satuan": "orang"
          },
          {
            "id": 2,
            "nama": "Tingkat Kepuasan",
            "satuan": "%"
          }
        ],
        "created_at": "2026-11-22T...",
        "updated_at": "2026-11-22T..."
      }
    ],
    "first_page_url": "http://localhost/api/kegiatan?page=1&per_page=10",
    "last_page_url": "http://localhost/api/kegiatan?page=3&per_page=10",
    "next_page_url": "http://localhost/api/kegiatan?page=2&per_page=10",
    "prev_page_url": null,
    "links": [ ... ]
  }
}
```

### Subkegiatan Index Response (Paginated with Relationships)

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "last_page": 2,
    "total": 15,
    "per_page": 10,
    "data": [
      {
        "id": 1,
        "kegiatan_id": 1,
        "kode": "SUB-001",
        "nama": "Sub Kegiatan A",
        "kegiatan": {
          "id": 1,
          "kode": "KEG-001",
          "nama": "Kegiatan Pemberdayaan"
        },
        "indikators": [
          {
            "id": 1,
            "nama": "Partisipan Laki-laki",
            "satuan": "orang"
          },
          {
            "id": 2,
            "nama": "Partisipan Perempuan",
            "satuan": "orang"
          }
        ],
        "created_at": "2026-11-22T...",
        "updated_at": "2026-11-22T..."
      }
    ],
    "first_page_url": "http://localhost/api/subkegiatan?page=1",
    "last_page_url": "http://localhost/api/subkegiatan?page=2",
    "next_page_url": "http://localhost/api/subkegiatan?page=2",
    "prev_page_url": null,
    "links": [ ... ]
  }
}
```

### Indikator Index Response (Paginated)

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "last_page": 2,
    "total": 15,
    "per_page": 10,
    "data": [
      {
        "id": 1,
        "nama": "Jumlah Penerima Manfaat",
        "satuan": "orang",
        "created_at": "2026-11-22T...",
        "updated_at": "2026-11-22T..."
      },
      {
        "id": 2,
        "nama": "Tingkat Kepuasan",
        "satuan": "%",
        "created_at": "2026-11-22T...",
        "updated_at": "2026-11-22T..."
      }
    ],
    "first_page_url": "http://localhost/api/indikator?page=1",
    "last_page_url": "http://localhost/api/indikator?page=2",
    "next_page_url": "http://localhost/api/indikator?page=2",
    "prev_page_url": null,
    "links": [ ... ]
  }
}
```

### Satuan Index Response (Paginated)

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "last_page": 1,
    "total": 8,
    "per_page": 10,
    "data": [
      {
        "id": 1,
        "nama": "orang",
        "created_at": "2026-11-22T...",
        "updated_at": "2026-11-22T..."
      },
      {
        "id": 2,
        "nama": "%",
        "created_at": "2026-11-22T...",
        "updated_at": "2026-11-22T..."
      }
    ],
    "first_page_url": "http://localhost/api/satuan?page=1",
    "last_page_url": "http://localhost/api/satuan?page=1",
    "next_page_url": null,
    "prev_page_url": null,
    "links": [ ... ]
  }
}
```

---

## 🔄 Pagination Metadata

All paginated responses include:

| Field | Type | Description |
|-------|------|-------------|
| `current_page` | number | Current page number |
| `last_page` | number | Total number of pages |
| `total` | number | Total items across all pages |
| `per_page` | number | Items per page (default: 10) |
| `from` | number | First item number on this page |
| `to` | number | Last item number on this page |
| `first_page_url` | string | URL to first page |
| `last_page_url` | string | URL to last page |
| `next_page_url` | string/null | URL to next page (null if last) |
| `prev_page_url` | string/null | URL to previous page (null if first) |
| `links` | array | Array of pagination button links |
| `data` | array | Array of items for this page |

---

## 🚀 Usage Examples

### JavaScript - Fetch Kegiatan with Relationships

```javascript
const fetchKegiatan = async (page = 1, perPage = 10) => {
  const response = await fetch(
    `/api/kegiatan?page=${page}&per_page=${perPage}`,
    {
      headers: { 'Authorization': `Bearer ${token}` }
    }
  );
  
  const result = await response.json();
  const { data: kegiatans, pagination } = result.data;
  
  return {
    kegiatans, // Array with program, subkegiatans, indikators included
    pagination // Pagination metadata
  };
};
```

### React Hook - Kegiatan List with Pagination

```typescript
import { useState, useEffect } from 'react';

export function useKegiatanList() {
  const [kegiatans, setKegiatans] = useState([]);
  const [pagination, setPagination] = useState(null);
  const [page, setPage] = useState(1);

  useEffect(() => {
    const loadKegiatan = async () => {
      const res = await fetch(`/api/kegiatan?page=${page}&per_page=10`, {
        headers: { 'Authorization': `Bearer ${token}` }
      });
      const result = await res.json();
      
      setKegiatans(result.data.data);
      setPagination({
        current_page: result.data.current_page,
        last_page: result.data.last_page,
        total: result.data.total,
        next_page_url: result.data.next_page_url,
        prev_page_url: result.data.prev_page_url
      });
    };
    
    loadKegiatan();
  }, [page]);

  return { kegiatans, pagination, page, setPage };
}
```

### React Component - Display Kegiatan with Related Data

```jsx
export function KegiatanListComponent() {
  const { kegiatans, pagination, page, setPage } = useKegiatanList();

  return (
    <div>
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama</th>
            <th>Program</th>
            <th>Sub Kegiatan</th>
            <th>Indikator</th>
          </tr>
        </thead>
        <tbody>
          {kegiatans.map(kegiatan => (
            <tr key={kegiatan.id}>
              <td>{kegiatan.kode}</td>
              <td>{kegiatan.nama}</td>
              <td>{kegiatan.program?.nama}</td>
              <td>
                {kegiatan.subkegiatans.length} items
              </td>
              <td>
                {kegiatan.indikators.length} items
              </td>
            </tr>
          ))}
        </tbody>
      </table>

      {/* Pagination */}
      {pagination && (
        <div className="pagination">
          <button 
            onClick={() => setPage(page - 1)}
            disabled={!pagination.prev_page_url}
          >
            Previous
          </button>
          <span>
            Page {pagination.current_page} of {pagination.last_page}
          </span>
          <button 
            onClick={() => setPage(page + 1)}
            disabled={!pagination.next_page_url}
          >
            Next
          </button>
        </div>
      )}
    </div>
  );
}
```

---

## 🎯 Eager Loading Details

### Kegiatan Eager Loads:
```php
Kegiatan::with(
  'program',           // Parent Program (1:1)
  'subkegiatans',      // Child Sub Kegiatan (1:M)
  'indikators'         // Related Indikator (M:M)
)->paginate(10)
```

**Benefits:**
- Single query for Kegiatan
- One query for all Programs
- One query for all Subkegiatans
- One query for all Indikators
- **Total: 4 queries** (instead of 10+ N+1 queries)

### Subkegiatan Eager Loads:
```php
Subkegiatan::with(
  'kegiatan',          // Parent Kegiatan (1:1)
  'indikators'         // Related Indikator (M:M)
)->paginate(10)
```

**Benefits:**
- Single query for Subkegiatan
- One query for all Kegiatan
- One query for all Indikator
- **Total: 3 queries** (instead of N+1 queries)

### Indikator & Satuan:
- No eager loading (simple lookup tables)
- Pagination only for performance

---

## 📊 Hierarchy Visualization

```
Program (1)
  ↓
Kegiatan (N) [includes: program, subkegiatans[], indikators[]]
  ↓
Subkegiatan (N) [includes: kegiatan, indikators[]]
  ↓
Indikator (M)
  ↓
Satuan (1)
```

---

## 🔗 Related Endpoints Reference

| Endpoint | Purpose | Pagination |
|----------|---------|-----------|
| `GET /api/program` | Programs | ✅ Yes |
| `GET /api/kegiatan` | Kegiatan + relations | ✅ Yes |
| `GET /api/subkegiatan` | Subkegiatan + relations | ✅ Yes |
| `GET /api/indikator` | Indikator | ✅ Yes |
| `GET /api/satuan` | Satuan | ✅ Yes |

---

## 🎨 Frontend Implementation Checklist

```markdown
Kegiatan:
[ ] Fetch with pagination
[ ] Display program name in list
[ ] Display subkegiatan count
[ ] Display indikator count
[ ] Handle pagination Previous/Next

Subkegiatan:
[ ] Fetch with pagination
[ ] Display parent kegiatan name
[ ] Display indikator list
[ ] Handle pagination Previous/Next

Indikator:
[ ] Fetch with pagination
[ ] Display in dropdown/select
[ ] Handle pagination if many items
[ ] Show satuan alongside

Satuan:
[ ] Fetch with pagination
[ ] Display in dropdown/select
[ ] Use when creating indikator
```

---

## 🔧 Query Examples

### Get Kegiatan for Specific Program

```bash
# Frontend filters client-side
GET /api/kegiatan?page=1&per_page=10

# Then filter:
kegiatans.filter(k => k.program_id === targetProgramId)
```

### Get Subkegiatan for Specific Kegiatan

```bash
# Frontend filters client-side
GET /api/subkegiatan?page=1&per_page=10

# Then filter:
subkegiatans.filter(s => s.kegiatan_id === targetKegiatanId)
```

### Get Indikator for Specific Kegiatan

```bash
# Frontend filters client-side
GET /api/indikator?page=1&per_page=50

# Then filter:
indikators.filter(i => i.kegiatan_id === targetKegiatanId)
```

---

## ⚠️ Performance Tips

1. **Always use pagination** in list views
   - Default: 10 items per page
   - Desktop: 15-20 items per page
   - Mobile: 5-10 items per page

2. **Eager loading prevents N+1 queries**
   - Kegiatan + relationships: 4 queries total
   - Subkegiatan + relationships: 3 queries total

3. **Cache pagination on frontend**
   - Store first page while user browses
   - Prefetch next page on idle

4. **Use next_page_url directly**
   - No need to calculate page numbers
   - Already includes per_page parameter

---

## 📝 TypeScript Interfaces

```typescript
interface Kegiatan {
  id: number;
  program_id: number;
  kode: string;
  nama: string;
  program?: Program;
  subkegiatans?: Subkegiatan[];
  indikators?: Indikator[];
  created_at: string;
  updated_at: string;
}

interface Subkegiatan {
  id: number;
  kegiatan_id: number;
  kode: string;
  nama: string;
  kegiatan?: Kegiatan;
  indikators?: Indikator[];
  created_at: string;
  updated_at: string;
}

interface Indikator {
  id: number;
  nama: string;
  satuan?: string;
  created_at: string;
  updated_at: string;
}

interface Satuan {
  id: number;
  nama: string;
  created_at: string;
  updated_at: string;
}

interface PaginationMeta {
  current_page: number;
  last_page: number;
  total: number;
  per_page: number;
  from: number;
  to: number;
  first_page_url: string;
  last_page_url: string;
  next_page_url: string | null;
  prev_page_url: string | null;
  links: Array<{
    url: string | null;
    label: string;
    active: boolean;
  }>;
}
```

---

## ✅ Testing Checklist

```markdown
Backend:
[ ] Kegiatan index returns paginated data with relationships
[ ] Kegiatan show includes relationships
[ ] Subkegiatan index returns paginated data with relationships
[ ] Subkegiatan show includes relationships
[ ] Indikator index returns paginated data
[ ] Satuan index returns paginated data
[ ] Pagination metadata correct on each page
[ ] next_page_url null on last page
[ ] prev_page_url null on first page

Frontend:
[ ] Kegiatan list displays with program name
[ ] Kegiatan list displays subkegiatan count
[ ] Kegiatan list displays indikator count
[ ] Subkegiatan list displays parent kegiatan
[ ] Subkegiatan list displays indikator details
[ ] Pagination Previous/Next working
[ ] Can navigate all pages
[ ] Different per_page values work (5, 10, 20)
```

---

## 📌 Important Notes

1. **Relationships included automatically** in index responses
   - No need for separate API calls
   - Prevents N+1 query problems

2. **Pagination URLs ready to use**
   - Use `next_page_url` and `prev_page_url` directly
   - Already includes all parameters

3. **Default pagination is 10 items**
   - Customizable via `?per_page=X` parameter
   - Maximum recommended: 50 items

4. **Eager loading on index only**
   - Makes sense for list views
   - Show methods always load relationships

---

**Version:** 1.0  
**Updated:** 2026-11-22 22:30 UTC+8  
**Status:** ✅ Ready for Frontend Implementation
