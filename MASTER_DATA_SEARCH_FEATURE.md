# Master Data Search Feature Documentation

## Overview

Search functionality has been added to all Master Data index endpoints. Users can now search across multiple fields using the `?search=` query parameter combined with pagination.

---

## 🔍 Search Implementation Details

### Supported Endpoints

| Endpoint | Search Fields | Example |
|----------|---------------|---------|
| **GET /api/bidang** | `nama` | `/api/bidang?search=Sekretariat` |
| **GET /api/program** | `kode`, `nama` | `/api/program?search=5.02.01` |
| **GET /api/kegiatan** | `kode`, `nama` | `/api/kegiatan?search=Perencanaan` |
| **GET /api/subkegiatan** | `kode`, `nama` | `/api/subkegiatan?search=5.02.01.2` |
| **GET /api/indikator** | `nama` | `/api/indikator?search=Daya` |
| **GET /api/satuan** | `nama` | `/api/satuan?search=Tahun` |

---

## 📋 Query Parameters

### Standard Parameters:
```
?page=1              # Current page (default: 1)
&per_page=10         # Items per page (default: 10)
&search=KEYWORD      # Search keyword (optional)
```

### Search Behavior:
- **Case-insensitive**: "program" matches "Program", "PROGRAM"
- **Partial matching**: "Peren" matches "Perencanaan", "Perencanaaan"
- **Multiple fields**: Searches across all specified fields using OR logic
- **Empty string**: Ignored (returns all results)

---

## 🎯 Examples for Each Master Data

### 1. Program Search

**Search by Kode:**
```
GET /api/program?search=5.02.01&page=1&per_page=10
```

**Search by Nama:**
```
GET /api/program?search=Program&page=1&per_page=10
```

**Response:**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "kode": "5.02.01",
        "nama": "Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota",
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null,
        "bidangs": [
          {
            "id": 1,
            "nama": "Sekretariat",
            "pivot": {
              "program_id": 1,
              "bidang_id": 1,
              "created_at": "2026-11-22T15:16:30.000000Z",
              "updated_at": "2026-11-22T15:16:30.000000Z"
            }
          }
        ]
      }
    ],
    "total": 1,
    "last_page": 1,
    "current_page": 1,
    "per_page": 10,
    "next_page_url": null,
    "prev_page_url": null
  }
}
```

---

### 2. Bidang Search

**Search by Nama:**
```
GET /api/bidang?search=Sekretariat&page=1&per_page=10
```

**Response:**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "current_page": 1,
    "last_page": 1,
    "total": 1,
    "per_page": 10,
    "data": [
      {
        "id": 1,
        "nama": "Sekretariat",
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null
      }
    ],
    "next_page_url": null,
    "prev_page_url": null,
    "links": [ ... ]
  }
}
```

---

### 3. Kegiatan Search

**Search by Kode:**
```
GET /api/kegiatan?search=5.02.01.2&page=1&per_page=10
```

**Search by Nama:**
```
GET /api/kegiatan?search=Perencanaan&page=1&per_page=10
```

**Response includes relationships:**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "program_id": 1,
        "kode": "5.02.01.2.01",
        "nama": "Perencanaan, Penganggaran, dan Evaluasi Kinerja Perangkat Daerah",
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null,
        "program": {
          "id": 1,
          "kode": "5.02.01",
          "nama": "Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota"
        },
        "subkegiatans": [ ... ],
        "indikators": [ ... ]
      }
    ],
    "total": 5,
    "last_page": 1,
    "current_page": 1,
    "per_page": 10
  }
}
```

---

### 4. Subkegiatan Search

**Search by Kode:**
```
GET /api/subkegiatan?search=5.02.01.2.01&page=1&per_page=10
```

**Search by Nama:**
```
GET /api/subkegiatan?search=Perencanaan&page=1&per_page=10
```

**Response includes relationships:**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "kegiatan_id": 1,
        "kode": "5.02.01.2.01.001",
        "nama": "Perencanaan Strategis",
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null,
        "kegiatan": {
          "id": 1,
          "kode": "5.02.01.2.01",
          "nama": "Perencanaan, Penganggaran, dan Evaluasi Kinerja Perangkat Daerah"
        },
        "indikators": [ ... ]
      }
    ],
    "total": 2,
    "last_page": 1
  }
}
```

---

### 5. Indikator Search

**Search by Nama:**
```
GET /api/indikator?search=Daya&page=1&per_page=10
```

**Response:**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "nama": "Jumlah Laporan Penyediaan Jasa Komunikasi, Sumber Daya Air dan Listrik yang Disediakan",
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null
      }
    ],
    "total": 1,
    "last_page": 1
  }
}
```

---

### 6. Satuan Search

**Search by Nama:**
```
GET /api/satuan?search=Tahun&page=1&per_page=10
```

**Response:**
```json
{
  "success": true,
  "message": "Success",
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "nama": "Tahun Anggaran",
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null
      }
    ],
    "total": 1,
    "last_page": 1
  }
}
```

---

## 💻 Frontend Implementation

### TypeScript Hook for Search

```typescript
import { useState, useCallback } from 'react';

interface UseSearchOptions {
  perPage?: number;
  initialSearch?: string;
}

function useSearchAPI<T>(endpoint: string, options: UseSearchOptions = {}) {
  const { perPage = 10, initialSearch = '' } = options;
  
  const [data, setData] = useState<T[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [currentPage, setCurrentPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [searchQuery, setSearchQuery] = useState(initialSearch);
  
  const search = useCallback(async (query: string = '', page: number = 1) => {
    try {
      setLoading(true);
      setError(null);
      
      const params = new URLSearchParams();
      params.append('page', page.toString());
      params.append('per_page', perPage.toString());
      if (query) {
        params.append('search', query);
      }
      
      const response = await fetch(
        `http://localhost/api${endpoint}?${params.toString()}`
      );
      const result = await response.json();
      
      if (result.success) {
        setData(result.data.data);
        setCurrentPage(result.data.current_page);
        setTotalPages(result.data.last_page);
        setSearchQuery(query);
      } else {
        setError(result.message || 'Failed to fetch data');
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'An error occurred');
    } finally {
      setLoading(false);
    }
  }, [endpoint, perPage]);
  
  return {
    data,
    loading,
    error,
    currentPage,
    totalPages,
    searchQuery,
    search,
  };
}

export default useSearchAPI;
```

### React Component Example

```typescript
import { useState, useEffect } from 'react';
import useSearchAPI from './hooks/useSearchAPI';

export function ProgramSearchComponent() {
  const { data, loading, error, search, currentPage, totalPages } = 
    useSearchAPI('/program');
  
  const [searchInput, setSearchInput] = useState('');
  
  useEffect(() => {
    // Initial load
    search('', 1);
  }, []);
  
  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    search(searchInput, 1);
  };
  
  const handlePageChange = (page: number) => {
    search(searchInput, page);
  };
  
  return (
    <div className="search-container">
      {/* Search Form */}
      <form onSubmit={handleSearch} className="search-form">
        <input
          type="text"
          value={searchInput}
          onChange={(e) => setSearchInput(e.target.value)}
          placeholder="Cari berdasarkan kode atau nama..."
          className="search-input"
        />
        <button type="submit" className="search-button">
          Cari
        </button>
      </form>
      
      {/* Error Display */}
      {error && <div className="error-message">{error}</div>}
      
      {/* Loading State */}
      {loading && <div className="loading">Loading...</div>}
      
      {/* Results */}
      {!loading && data.length > 0 && (
        <>
          <div className="results-count">
            Ditemukan {data.length} hasil
          </div>
          
          <table className="results-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Bidangs</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              {data.map((program) => (
                <tr key={program.id}>
                  <td>{program.kode}</td>
                  <td>{program.nama}</td>
                  <td>
                    {program.bidangs?.length || 0} bidang(s)
                  </td>
                  <td>
                    <button onClick={() => handleEdit(program)}>
                      Edit
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
          
          {/* Pagination */}
          {totalPages > 1 && (
            <div className="pagination">
              {Array.from({ length: totalPages }, (_, i) => i + 1).map((page) => (
                <button
                  key={page}
                  onClick={() => handlePageChange(page)}
                  className={currentPage === page ? 'active' : ''}
                >
                  {page}
                </button>
              ))}
            </div>
          )}
        </>
      )}
      
      {/* No Results */}
      {!loading && data.length === 0 && (
        <div className="no-results">
          Tidak ada hasil yang ditemukan
        </div>
      )}
    </div>
  );
}
```

---

## 🔧 Backend Implementation

### How Search Works

The search is implemented using Laravel's `when()` conditional clause:

```php
$search = $request->get('search', '');

$programs = Program::with('bidangs')
    ->when($search, function ($query) use ($search) {
        return $query->where('kode', 'like', "%{$search}%")
                     ->orWhere('nama', 'like', "%{$search}%");
    })
    ->paginate($perPage);
```

**How it works:**
1. Get `search` parameter from request (default: empty string)
2. If search is provided, add WHERE clause with LIKE operator
3. Use `orWhere` to search across multiple fields
4. Percentage signs (`%`) enable partial matching
5. Paginate results using configured page size

---

## ⚡ Performance Considerations

### Database Indexing

For better search performance, ensure these columns are indexed:

```sql
-- Program
ALTER TABLE programs ADD INDEX idx_kode (kode);
ALTER TABLE programs ADD INDEX idx_nama (nama);

-- Bidang
ALTER TABLE bidangs ADD INDEX idx_nama (nama);

-- Kegiatan
ALTER TABLE kegiatans ADD INDEX idx_kode (kode);
ALTER TABLE kegiatans ADD INDEX idx_nama (nama);

-- Subkegiatan
ALTER TABLE subkegiatans ADD INDEX idx_kode (kode);
ALTER TABLE subkegiatans ADD INDEX idx_nama (nama);

-- Indikator
ALTER TABLE indikators ADD INDEX idx_nama (nama);

-- Satuan
ALTER TABLE satuans ADD INDEX idx_nama (nama);
```

### Query Optimization

- Eager loading with `with()` prevents N+1 queries
- Pagination limits result set size
- Indexes on searchable columns improve query speed

---

## 📊 Search Results Example

**Program Search Results:**
```
Search: "Program"
Results: 3 programs found

1. 5.02.01 - Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota
   Bidangs: 3 (Sekretariat, Aset, Perbendaharaan)

2. 5.02.02 - Program Pengelolaan Keuangan Daerah
   Bidangs: 2 (Keuangan, Transparansi)

3. 5.02.03 - Program Pengelolaan Barang Milik Daerah
   Bidangs: 1 (Aset)
```

---

## 🚀 Usage Tips

### For Frontend Teams

1. **Debounce search input** to avoid excessive API calls:
   ```typescript
   const [searchTimer, setSearchTimer] = useState<NodeJS.Timeout | null>(null);
   
   const handleInputChange = (value: string) => {
     if (searchTimer) clearTimeout(searchTimer);
     setSearchInput(value);
     
     const timer = setTimeout(() => {
       search(value, 1); // Reset to page 1 on new search
     }, 300); // Wait 300ms after user stops typing
     
     setSearchTimer(timer);
   };
   ```

2. **Clear search when navigating away** to prevent state pollution

3. **Show "No results" message** when search returns empty:
   ```typescript
   {!loading && data.length === 0 && searchQuery && (
     <div>Tidak ada hasil untuk "{searchQuery}"</div>
   )}
   ```

4. **Combine search with filters** for more precise results:
   ```
   /api/program?search=5.02&page=1&per_page=10
   ```

---

## 🧪 Testing Search Functionality

### Manual Testing

```bash
# Search programs by code
curl "http://localhost/api/program?search=5.02.01&per_page=10"

# Search bidangs by name
curl "http://localhost/api/bidang?search=Sekretariat&per_page=10"

# Search kegiatan with pagination
curl "http://localhost/api/kegiatan?search=Perencanaan&page=2&per_page=5"

# Search with no results
curl "http://localhost/api/satuan?search=NONEXISTENT&per_page=10"
```

### Expected Behavior
- ✅ Returns matching results when found
- ✅ Returns empty data array when no matches
- ✅ Returns all results when search is empty/omitted
- ✅ Respects pagination parameters
- ✅ Case-insensitive matching
- ✅ Partial string matching

---

## 📝 Updated Controllers

**Modified Files:**
- `app/Http/Controllers/Api/ProgramController.php`
- `app/Http/Controllers/Api/BidangController.php`
- `app/Http/Controllers/Api/KegiatanController.php`
- `app/Http/Controllers/Api/SubkegiatanController.php`
- `app/Http/Controllers/Api/IndikatorController.php`
- `app/Http/Controllers/Api/SatuanController.php`

**All index methods now support:**
- ✅ Pagination with `?page=1&per_page=10`
- ✅ Search with `?search=KEYWORD`
- ✅ Eager loading of relationships
- ✅ Proper response formatting

---

## 🎯 Next Steps for Frontend

1. Implement search input component
2. Add debouncing to search
3. Display search results with pagination
4. Add "no results" handling
5. Consider adding advanced filters

---

**Last Updated:** 2026-11-22  
**Status:** ✅ Production Ready  
**All Master Data Endpoints:** 🔍 Search Enabled
