# 📋 BIDANG PAGINATION IMPLEMENTATION GUIDE
**For Frontend AI Agent - Frontend Team Handoff**

---

## 🎯 QUICK START

**Endpoint:** `GET /api/bidang?page=1&per_page=10`

**What's New:**
- ✅ Pagination support with `?page` and `?per_page` parameters
- ✅ Pagination metadata in response (current_page, last_page, total)
- ✅ Ready-to-use pagination URLs (next_page_url, prev_page_url)
- ✅ Links array for rendering pagination buttons
- ✅ **Total pages included** in response as `last_page`

---

## 📊 RESPONSE FORMAT

### Complete Response Structure

```json
{
  "success": true,
  "message": null,
  "data": {
    "current_page": 1,
    "last_page": 3,
    "total": 25,
    "per_page": 10,
    "data": [
      {
        "id": 1,
        "nama": "Bidang Perekonomian",
        "created_at": "2026-11-22T10:30:00.000000Z",
        "updated_at": "2026-11-22T10:30:00.000000Z"
      },
      {
        "id": 2,
        "nama": "Bidang Kesehatan",
        "created_at": "2026-11-22T10:35:00.000000Z",
        "updated_at": "2026-11-22T10:35:00.000000Z"
      }
    ],
    "next_page_url": "http://localhost:8000/api/bidang?page=2&per_page=10",
    "prev_page_url": null,
    "links": [
      {
        "url": null,
        "label": "&laquo; Sebelumnya",
        "active": false
      },
      {
        "url": "http://localhost:8000/api/bidang?page=1&per_page=10",
        "label": "1",
        "active": true
      },
      {
        "url": "http://localhost:8000/api/bidang?page=2&per_page=10",
        "label": "2",
        "active": false
      },
      {
        "url": "http://localhost:8000/api/bidang?page=3&per_page=10",
        "label": "3",
        "active": false
      },
      {
        "url": "http://localhost:8000/api/bidang?page=2&per_page=10",
        "label": "Berikutnya &raquo;",
        "active": false
      }
    ]
  }
}
```

### Response Fields Explained

| Field | Type | Description |
|-------|------|-------------|
| `current_page` | Integer | Halaman saat ini (dimulai dari 1) |
| `last_page` | Integer | **Total halaman** (gunakan untuk frontend) |
| `total` | Integer | Total jumlah bidang di database |
| `per_page` | Integer | Jumlah bidang per halaman |
| `data` | Array | Array berisi data bidang |
| `next_page_url` | String\|Null | URL halaman berikutnya (null jika halaman terakhir) |
| `prev_page_url` | String\|Null | URL halaman sebelumnya (null jika halaman pertama) |
| `links` | Array | Array untuk render pagination buttons |

---

## 🔗 PAGINATION URLS

### How to Use Next/Previous URLs

```javascript
// Get next page directly
if (response.data.next_page_url) {
  const nextPageResponse = await fetch(response.data.next_page_url, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
}

// Get previous page directly
if (response.data.prev_page_url) {
  const prevPageResponse = await fetch(response.data.prev_page_url, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
}
```

### Manual Pagination with Query Parameters

```javascript
// Go to specific page
const page = 2;
const perPage = 10;
const url = `http://localhost:8000/api/bidang?page=${page}&per_page=${perPage}`;

const response = await fetch(url, {
  method: 'GET',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  }
});

const data = await response.json();
console.log(`Showing page ${data.data.current_page} of ${data.data.last_page}`);
console.log(`Total bidang: ${data.data.total}`);
```

---

## 🎛️ QUERY PARAMETERS

### Supported Parameters

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `page` | Integer | 1 | Halaman yang diinginkan |
| `per_page` | Integer | 10 | Jumlah data per halaman |

### Example URLs

```
GET /api/bidang
  → Page 1, 10 items per page

GET /api/bidang?page=2
  → Page 2, 10 items per page

GET /api/bidang?per_page=20
  → Page 1, 20 items per page

GET /api/bidang?page=3&per_page=15
  → Page 3, 15 items per page

GET /api/bidang?page=1&per_page=50
  → Page 1, 50 items per page (untuk load semua)
```

---

## ⚛️ REACT/TYPESCRIPT IMPLEMENTATION

### 1. Custom Hook untuk Bidang Pagination

```typescript
import { useState, useEffect } from 'react';

interface Bidang {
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
  next_page_url: string | null;
  prev_page_url: string | null;
  links: Array<{
    url: string | null;
    label: string;
    active: boolean;
  }>;
}

interface BidangResponse {
  success: boolean;
  data: {
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    data: Bidang[];
    next_page_url: string | null;
    prev_page_url: string | null;
    links: Array<{
      url: string | null;
      label: string;
      active: boolean;
    }>;
  };
}

export const useBidangPagination = () => {
  const [bidangs, setBidangs] = useState<Bidang[]>([]);
  const [pagination, setPagination] = useState<PaginationMeta>({
    current_page: 1,
    last_page: 1,
    total: 0,
    per_page: 10,
    next_page_url: null,
    prev_page_url: null,
    links: []
  });
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const fetchBidangs = async (page: number = 1, perPage: number = 10) => {
    setLoading(true);
    setError(null);
    try {
      const token = localStorage.getItem('token');
      const response = await fetch(
        `http://localhost:8000/api/bidang?page=${page}&per_page=${perPage}`,
        {
          method: 'GET',
          headers: {
            'Authorization': `Bearer ${token}`,
            'Content-Type': 'application/json'
          }
        }
      );

      if (!response.ok) {
        throw new Error(`Failed to fetch bidangs: ${response.statusText}`);
      }

      const result: BidangResponse = await response.json();
      setBidangs(result.data.data);
      setPagination({
        current_page: result.data.current_page,
        last_page: result.data.last_page,
        total: result.data.total,
        per_page: result.data.per_page,
        next_page_url: result.data.next_page_url,
        prev_page_url: result.data.prev_page_url,
        links: result.data.links
      });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unknown error');
      setBidangs([]);
    } finally {
      setLoading(false);
    }
  };

  const goToPage = (page: number, perPage: number = 10) => {
    fetchBidangs(page, perPage);
  };

  const goToNextPage = async () => {
    if (pagination.next_page_url) {
      setLoading(true);
      setError(null);
      try {
        const token = localStorage.getItem('token');
        const response = await fetch(pagination.next_page_url, {
          method: 'GET',
          headers: {
            'Authorization': `Bearer ${token}`,
            'Content-Type': 'application/json'
          }
        });

        if (!response.ok) {
          throw new Error('Failed to fetch next page');
        }

        const result: BidangResponse = await response.json();
        setBidangs(result.data.data);
        setPagination({
          current_page: result.data.current_page,
          last_page: result.data.last_page,
          total: result.data.total,
          per_page: result.data.per_page,
          next_page_url: result.data.next_page_url,
          prev_page_url: result.data.prev_page_url,
          links: result.data.links
        });
      } catch (err) {
        setError(err instanceof Error ? err.message : 'Unknown error');
      } finally {
        setLoading(false);
      }
    }
  };

  const goToPrevPage = async () => {
    if (pagination.prev_page_url) {
      setLoading(true);
      setError(null);
      try {
        const token = localStorage.getItem('token');
        const response = await fetch(pagination.prev_page_url, {
          method: 'GET',
          headers: {
            'Authorization': `Bearer ${token}`,
            'Content-Type': 'application/json'
          }
        });

        if (!response.ok) {
          throw new Error('Failed to fetch previous page');
        }

        const result: BidangResponse = await response.json();
        setBidangs(result.data.data);
        setPagination({
          current_page: result.data.current_page,
          last_page: result.data.last_page,
          total: result.data.total,
          per_page: result.data.per_page,
          next_page_url: result.data.next_page_url,
          prev_page_url: result.data.prev_page_url,
          links: result.data.links
        });
      } catch (err) {
        setError(err instanceof Error ? err.message : 'Unknown error');
      } finally {
        setLoading(false);
      }
    }
  };

  return {
    bidangs,
    pagination,
    loading,
    error,
    fetchBidangs,
    goToPage,
    goToNextPage,
    goToPrevPage
  };
};
```

### 2. Bidang List Component dengan Pagination

```typescript
import React, { useEffect, useState } from 'react';
import { useBidangPagination } from './useBidangPagination';

export const BidangListPage: React.FC = () => {
  const { bidangs, pagination, loading, error, fetchBidangs, goToPage, goToNextPage, goToPrevPage } = useBidangPagination();
  const [perPage, setPerPage] = useState(10);

  useEffect(() => {
    fetchBidangs(1, perPage);
  }, []);

  const handlePerPageChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    const newPerPage = parseInt(e.target.value);
    setPerPage(newPerPage);
    fetchBidangs(1, newPerPage);
  };

  const handlePageClick = (page: number) => {
    goToPage(page, perPage);
  };

  if (error) {
    return <div className="alert alert-danger">Error: {error}</div>;
  }

  return (
    <div className="container mt-5">
      <h1>Daftar Bidang</h1>

      {/* Per Page Selector */}
      <div className="mb-3">
        <label htmlFor="perPage" className="form-label">Items per page:</label>
        <select
          id="perPage"
          className="form-select w-auto"
          value={perPage}
          onChange={handlePerPageChange}
          disabled={loading}
        >
          <option value="5">5</option>
          <option value="10">10</option>
          <option value="20">20</option>
          <option value="50">50</option>
        </select>
      </div>

      {/* Total Info */}
      <div className="alert alert-info">
        Total: <strong>{pagination.total}</strong> bidang | 
        Halaman: <strong>{pagination.current_page}</strong> dari <strong>{pagination.last_page}</strong>
      </div>

      {/* Loading State */}
      {loading && <div className="spinner-border" role="status"><span className="visually-hidden">Loading...</span></div>}

      {/* Table */}
      {!loading && bidangs.length > 0 && (
        <table className="table table-striped">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nama Bidang</th>
              <th>Dibuat</th>
              <th>Diperbarui</th>
            </tr>
          </thead>
          <tbody>
            {bidangs.map(bidang => (
              <tr key={bidang.id}>
                <td>{bidang.id}</td>
                <td>{bidang.nama}</td>
                <td>{new Date(bidang.created_at).toLocaleDateString('id-ID')}</td>
                <td>{new Date(bidang.updated_at).toLocaleDateString('id-ID')}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}

      {/* Empty State */}
      {!loading && bidangs.length === 0 && (
        <div className="alert alert-warning">Tidak ada bidang ditemukan</div>
      )}

      {/* Pagination Controls */}
      <nav aria-label="Page navigation" className="mt-4">
        <ul className="pagination">
          <li className={`page-item ${!pagination.prev_page_url ? 'disabled' : ''}`}>
            <button
              className="page-link"
              onClick={goToPrevPage}
              disabled={!pagination.prev_page_url || loading}
            >
              Sebelumnya
            </button>
          </li>

          {/* Page Numbers from links array */}
          {pagination.links
            .filter(link => link.label !== '&laquo; Sebelumnya' && link.label !== 'Berikutnya &raquo;')
            .map((link, index) => (
              <li key={index} className={`page-item ${link.active ? 'active' : ''}`}>
                <button
                  className="page-link"
                  onClick={() => {
                    if (link.url) {
                      const pageNum = new URLSearchParams(new URL(link.url).search).get('page');
                      if (pageNum) handlePageClick(parseInt(pageNum));
                    }
                  }}
                  disabled={!link.url || loading}
                >
                  {link.label}
                </button>
              </li>
            ))}

          <li className={`page-item ${!pagination.next_page_url ? 'disabled' : ''}`}>
            <button
              className="page-link"
              onClick={goToNextPage}
              disabled={!pagination.next_page_url || loading}
            >
              Berikutnya
            </button>
          </li>
        </ul>
      </nav>

      {/* Info */}
      <small className="text-muted mt-3 d-block">
        Menampilkan {bidangs.length} dari {pagination.total} bidang
      </small>
    </div>
  );
};
```

---

## 🚀 CURL TESTING

### Test Pagination

```bash
# Get first page (default 10 items)
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://localhost:8000/api/bidang

# Get first page with 5 items
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://localhost:8000/api/bidang?per_page=5

# Get page 2 with 10 items
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://localhost:8000/api/bidang?page=2&per_page=10

# Get page 3 with 20 items
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://localhost:8000/api/bidang?page=3&per_page=20
```

---

## ✅ FRONTEND IMPLEMENTATION CHECKLIST

- [ ] **1. Create Custom Hook**
  - [ ] Import types (Bidang, PaginationMeta, BidangResponse)
  - [ ] Implement useBidangPagination hook
  - [ ] Test hook with mock data

- [ ] **2. Build List Component**
  - [ ] Create BidangListPage component
  - [ ] Add table to display bidang data
  - [ ] Implement loading state UI

- [ ] **3. Add Pagination UI**
  - [ ] Create pagination controls (Previous/Next buttons)
  - [ ] Render page numbers from links array
  - [ ] Add per_page selector dropdown
  - [ ] Show total and current page info

- [ ] **4. Implement Navigation**
  - [ ] Handle previous page click → goToPrevPage()
  - [ ] Handle next page click → goToNextPage()
  - [ ] Handle page number click → goToPage(pageNum)
  - [ ] Handle per_page change → fetchBidangs(1, perPage)

- [ ] **5. Error Handling**
  - [ ] Catch and display API errors
  - [ ] Show error message to user
  - [ ] Provide retry mechanism

- [ ] **6. Testing**
  - [ ] Test pagination with different per_page values
  - [ ] Test navigation between pages
  - [ ] Test edge cases (first page, last page)
  - [ ] Verify total and current_page display
  - [ ] Test error handling with invalid token

- [ ] **7. Performance**
  - [ ] Disable buttons during loading
  - [ ] Show loading spinner
  - [ ] Prevent multiple simultaneous requests

---

## 🔐 AUTHENTICATION

All requests require Bearer token in Authorization header:

```
Authorization: Bearer YOUR_JWT_TOKEN
```

If token is missing or invalid, you'll receive:
```json
{
  "success": false,
  "message": "Unauthorized"
}
```

Store token from login response:
```javascript
const token = localStorage.getItem('token');
```

---

## 📌 KEY POINTS FOR FRONTEND

1. **Use `last_page` for total pages** - Don't calculate manually
2. **Use `next_page_url` and `prev_page_url`** - Directly fetch these URLs
3. **Use `links` array for page numbers** - Ready-to-use pagination buttons
4. **Handle null values** - prev_page_url is null on first page, next_page_url is null on last page
5. **Customizable per_page** - User can change items per page
6. **Total bidang available** - Use `total` to show "X of Y" info

---

## 📝 EXAMPLE: Display Pagination Info

```typescript
// Show current page info
console.log(`Page ${pagination.current_page} of ${pagination.last_page}`);
console.log(`Showing ${bidangs.length} items`);
console.log(`Total bidang: ${pagination.total}`);

// Output:
// Page 2 of 5
// Showing 10 items
// Total bidang: 45
```

---

## 🎯 WHAT'S DIFFERENT FROM BEFORE

**BEFORE (No Pagination):**
```json
{
  "success": true,
  "data": [
    {"id": 1, "nama": "Bidang A"},
    {"id": 2, "nama": "Bidang B"}
  ]
}
```

**AFTER (With Pagination):**
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "last_page": 3,
    "total": 25,
    "per_page": 10,
    "data": [
      {"id": 1, "nama": "Bidang A"},
      {"id": 2, "nama": "Bidang B"}
    ],
    "next_page_url": "...",
    "prev_page_url": null,
    "links": [...]
  }
}
```

**Breaking Change:** Yes - Response structure changed. You must update your code to access `data.data` instead of `data`.

---

## ❓ FAQ

**Q: How do I get total pages?**
A: Use `pagination.last_page` - it's the total number of pages.

**Q: How do I go to the next page?**
A: Either call `goToNextPage()` or fetch the `next_page_url` directly.

**Q: What if I'm on the last page?**
A: `next_page_url` will be `null`, so the Next button should be disabled.

**Q: Can I fetch all bidangs at once?**
A: Yes, use `?per_page=1000` or higher, but this may impact performance.

**Q: How do I render pagination buttons?**
A: Use the `links` array - it has url, label, and active status for each button.

---

**Version:** 1.0  
**Last Updated:** 2026-11-22  
**Backend Commit:** 4fbde40
