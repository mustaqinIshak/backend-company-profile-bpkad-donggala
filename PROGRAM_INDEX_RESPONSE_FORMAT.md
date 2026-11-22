# Program Index API - Response Format & Pagination Guide

**Updated:** 2026-11-22  
**Version:** 1.0  
**Status:** ✅ Ready for Frontend Integration

---

## 📡 Endpoint

```
GET /api/program
GET /api/program?page=1&per_page=15
```

**Parameters:**
- `page` (optional, default: 1) - Halaman yang diinginkan
- `per_page` (optional, default: 10) - Jumlah item per halaman

**Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

---

## 📋 Response Format

### Success Response (200 OK)

```json
{
  "success": true,
  "message": null,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "kode": "PRG-001",
        "nama": "Program Kesejahteraan Masyarakat",
        "bidangs": [
          {
            "id": 1,
            "nama": "Bidang Perencanaan",
            "pivot": {
              "created_at": "2026-11-22T12:00:00.000000Z",
              "updated_at": "2026-11-22T12:00:00.000000Z"
            }
          },
          {
            "id": 2,
            "nama": "Bidang Kesejahteraan",
            "pivot": {
              "created_at": "2026-11-22T12:00:00.000000Z",
              "updated_at": "2026-11-22T12:00:00.000000Z"
            }
          }
        ],
        "created_at": "2026-11-22T10:30:00.000000Z",
        "updated_at": "2026-11-22T10:30:00.000000Z"
      },
      {
        "id": 2,
        "kode": "PRG-002",
        "nama": "Program Pembangunan Infrastruktur",
        "bidangs": [
          {
            "id": 3,
            "nama": "Bidang Pekerjaan Umum",
            "pivot": {
              "created_at": "2026-11-22T11:00:00.000000Z",
              "updated_at": "2026-11-22T11:00:00.000000Z"
            }
          }
        ],
        "created_at": "2026-11-22T11:00:00.000000Z",
        "updated_at": "2026-11-22T11:00:00.000000Z"
      }
    ],
    "first_page_url": "http://localhost/api/program?page=1",
    "from": 1,
    "last_page": 3,
    "last_page_url": "http://localhost/api/program?page=3",
    "links": [
      {
        "url": null,
        "label": "&laquo; Previous",
        "active": false
      },
      {
        "url": "http://localhost/api/program?page=1",
        "label": "1",
        "active": true
      },
      {
        "url": "http://localhost/api/program?page=2",
        "label": "2",
        "active": false
      },
      {
        "url": "http://localhost/api/program?page=3",
        "label": "3",
        "active": false
      },
      {
        "url": "http://localhost/api/program?page=2",
        "label": "Next &raquo;",
        "active": false
      }
    ],
    "next_page_url": "http://localhost/api/program?page=2",
    "path": "http://localhost/api/program",
    "per_page": 10,
    "prev_page_url": null,
    "to": 10,
    "total": 25
  }
}
```

---

## 🎯 Key Response Fields

### Top Level
| Field | Type | Description |
|-------|------|-------------|
| `success` | boolean | Status request (true = berhasil) |
| `message` | string/null | Pesan tambahan (biasanya null untuk index) |
| `data` | object | Data pagination & programs |

### Pagination Metadata (dalam `data`)
| Field | Type | Description |
|-------|------|-------------|
| `current_page` | number | Halaman saat ini |
| `first_page_url` | string | URL ke halaman pertama |
| `from` | number | Nomor urut item pertama di halaman ini |
| `last_page` | number | Total halaman |
| `last_page_url` | string | URL ke halaman terakhir |
| `next_page_url` | string/null | URL ke halaman berikutnya (null jika di halaman terakhir) |
| `prev_page_url` | string/null | URL ke halaman sebelumnya (null jika di halaman pertama) |
| `path` | string | Base URL endpoint |
| `per_page` | number | Jumlah item per halaman |
| `to` | number | Nomor urut item terakhir di halaman ini |
| `total` | number | Total semua items |
| `links` | array | Array tombol pagination untuk rendering UI |

### Program Data
| Field | Type | Description |
|-------|------|-------------|
| `id` | number | ID Program |
| `kode` | string | Kode Program (unik) |
| `nama` | string | Nama Program |
| `bidangs` | array | Array Bidang yang terlibat (relasi M:M) |
| `created_at` | ISO8601 string | Timestamp pembuatan |
| `updated_at` | ISO8601 string | Timestamp update terakhir |

### Bidang (dalam array `bidangs`)
| Field | Type | Description |
|-------|------|-------------|
| `id` | number | ID Bidang |
| `nama` | string | Nama Bidang |
| `pivot.created_at` | ISO8601 string | Kapan Program attached ke Bidang |
| `pivot.updated_at` | ISO8601 string | Kapan relasi terakhir diupdate |

---

## 🚀 Usage Examples

### Example 1: Fetch First Page (Default)

```javascript
// JavaScript/Fetch API
const response = await fetch('http://localhost/api/program', {
  headers: {
    'Authorization': 'Bearer token_here',
    'Accept': 'application/json'
  }
});
const result = await response.json();
console.log(result.data.data); // Array programs
console.log(result.data.total); // Total items
console.log(result.data.last_page); // Total pages
```

### Example 2: Fetch Specific Page with Custom Per Page

```javascript
const page = 2;
const perPage = 20;

const response = await fetch(
  `http://localhost/api/program?page=${page}&per_page=${perPage}`,
  {
    headers: {
      'Authorization': 'Bearer token_here',
      'Accept': 'application/json'
    }
  }
);
const result = await response.json();
```

### Example 3: React Hook Implementation

```typescript
import { useState, useEffect } from 'react';

interface Program {
  id: number;
  kode: string;
  nama: string;
  bidangs: Array<{
    id: number;
    nama: string;
    pivot: {
      created_at: string;
      updated_at: string;
    };
  }>;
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
  next_page_url: string | null;
  prev_page_url: string | null;
  links: Array<{
    url: string | null;
    label: string;
    active: boolean;
  }>;
}

export function useProgramPagination() {
  const [programs, setPrograms] = useState<Program[]>([]);
  const [pagination, setPagination] = useState<PaginationMeta | null>(null);
  const [loading, setLoading] = useState(false);
  const [currentPage, setCurrentPage] = useState(1);
  const [perPage, setPerPage] = useState(10);

  useEffect(() => {
    fetchPrograms(currentPage, perPage);
  }, [currentPage, perPage]);

  const fetchPrograms = async (page: number, limit: number) => {
    setLoading(true);
    try {
      const token = localStorage.getItem('token');
      const response = await fetch(
        `http://localhost/api/program?page=${page}&per_page=${limit}`,
        {
          headers: {
            'Authorization': `Bearer ${token}`,
            'Accept': 'application/json'
          }
        }
      );

      if (!response.ok) throw new Error('Failed to fetch');

      const result = await response.json();
      setPrograms(result.data.data);
      setPagination({
        current_page: result.data.current_page,
        last_page: result.data.last_page,
        total: result.data.total,
        per_page: result.data.per_page,
        from: result.data.from,
        to: result.data.to,
        next_page_url: result.data.next_page_url,
        prev_page_url: result.data.prev_page_url,
        links: result.data.links
      });
    } catch (error) {
      console.error('Error fetching programs:', error);
    } finally {
      setLoading(false);
    }
  };

  const goToPage = (page: number) => {
    setCurrentPage(page);
  };

  const nextPage = () => {
    if (pagination?.next_page_url) {
      setCurrentPage(currentPage + 1);
    }
  };

  const prevPage = () => {
    if (pagination?.prev_page_url) {
      setCurrentPage(currentPage - 1);
    }
  };

  return {
    programs,
    pagination,
    loading,
    currentPage,
    perPage,
    setPerPage,
    goToPage,
    nextPage,
    prevPage
  };
}

// Usage in component
export function ProgramListComponent() {
  const { programs, pagination, loading, currentPage, nextPage, prevPage } = 
    useProgramPagination();

  if (loading) return <div>Loading...</div>;

  return (
    <div>
      {/* Programs Table */}
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama</th>
            <th>Bidang</th>
          </tr>
        </thead>
        <tbody>
          {programs.map(program => (
            <tr key={program.id}>
              <td>{program.kode}</td>
              <td>{program.nama}</td>
              <td>
                {program.bidangs.map(b => b.nama).join(', ')}
              </td>
            </tr>
          ))}
        </tbody>
      </table>

      {/* Pagination Controls */}
      {pagination && (
        <div className="pagination">
          <button 
            onClick={prevPage} 
            disabled={!pagination.prev_page_url}
          >
            ← Previous
          </button>
          
          <span>
            Page {pagination.current_page} of {pagination.last_page}
            ({pagination.total} total)
          </span>
          
          <button 
            onClick={nextPage}
            disabled={!pagination.next_page_url}
          >
            Next →
          </button>
        </div>
      )}
    </div>
  );
}
```

### Example 4: Use Pagination Links

```javascript
// Use the links array from response for button rendering
function PaginationButtons({ links }) {
  return (
    <div className="pagination-buttons">
      {links.map((link, idx) => (
        <button
          key={idx}
          onClick={() => fetchPageFromUrl(link.url)}
          disabled={!link.url}
          className={link.active ? 'active' : ''}
          dangerouslySetInnerHTML={{ __html: link.label }}
        />
      ))}
    </div>
  );
}
```

---

## 📊 Pagination Scenarios

### Scenario 1: First Page
```
?page=1&per_page=10

Response:
- current_page: 1
- from: 1
- to: 10
- prev_page_url: null ← No previous page
- next_page_url: "http://localhost/api/program?page=2"
- links[0].url: null ← Previous button disabled
- links[1].active: true ← Current page highlighted
```

### Scenario 2: Middle Page
```
?page=2&per_page=10

Response:
- current_page: 2
- from: 11
- to: 20
- prev_page_url: "http://localhost/api/program?page=1" ← Can go back
- next_page_url: "http://localhost/api/program?page=3" ← Can go forward
- links[0].url: "http://localhost/api/program?page=1" ← Previous button enabled
- links[2].active: true ← Current page highlighted
```

### Scenario 3: Last Page
```
?page=3&per_page=10 (total=25)

Response:
- current_page: 3
- from: 21
- to: 25
- last_page: 3
- prev_page_url: "http://localhost/api/program?page=2"
- next_page_url: null ← No more pages
- links[last-1].url: null ← Next button disabled
```

---

## ⚠️ Error Cases

### 401 Unauthorized (No Token)
```json
{
  "success": false,
  "message": "Unauthenticated.",
  "data": null
}
```

**Solution:** Add valid Bearer token to Authorization header

### 403 Forbidden (Wrong Role)
```json
{
  "success": false,
  "message": "This action is unauthorized.",
  "data": null
}
```

**Solution:** User must have `admin` or `super_admin` role

---

## 🎨 Frontend Implementation Checklist

```markdown
[ ] Parse pagination metadata from response
[ ] Display programs in table/list format
[ ] Show current page info: "Page X of Y (Z total)"
[ ] Implement Previous/Next buttons
[ ] Disable Previous button on first page
[ ] Disable Next button on last page
[ ] Support ?per_page parameter for changing items per page
[ ] Handle loading state
[ ] Handle error responses
[ ] Show bidangs for each program
[ ] Add direct page number navigation using links array
[ ] Test with different per_page values (5, 10, 15, 20)
[ ] Test navigation between pages
```

---

## 🔄 Query String Examples

```
# Default (first 10 programs)
GET /api/program

# Page 2 with 10 per page
GET /api/program?page=2&per_page=10

# Page 1 with 20 per page
GET /api/program?page=1&per_page=20

# Page 3 with 50 per page
GET /api/program?page=3&per_page=50
```

---

## 📌 Important Notes

1. **Bidangs are included:** Every program now includes its associated bidangs array
2. **Pagination is automatic:** Use Laravel's built-in pagination
3. **Links URL are ready:** Use `next_page_url` and `prev_page_url` directly in fetch requests
4. **Per page is flexible:** Default is 10, but can be customized via query param
5. **Timestamps included:** `pivot.created_at` shows when Program was attached to Bidang

---

**Version:** 1.0  
**Last Updated:** 2026-11-22 22:10 UTC+8  
**Status:** ✅ Ready for Integration
