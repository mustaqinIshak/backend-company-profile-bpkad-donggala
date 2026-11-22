# Program API - Complete Implementation Guide

## Overview
Program adalah bagian dari Master Data Target Kinerja yang mengelola program-program pemerintah. Setiap program dapat dikaitkan dengan satu atau lebih bidang melalui relasi many-to-many.

---

## 🔐 Authentication & Authorization

**All Program endpoints (except read operations) require:**
- ✅ Sanctum Token (Bearer token in Authorization header)
- ✅ User role: `admin` or `super_admin`

**Read operations (index, show):**
- ✅ Public (no authentication required)

### How to include token in requests:
```
Authorization: Bearer YOUR_SANCTUM_TOKEN
Content-Type: application/json
```

---

## 📋 Endpoints Reference

### 1. LIST ALL PROGRAMS (Paginated) [PUBLIC]

**GET** `/api/program`

#### Query Parameters:
```
?page=1              # Current page (default: 1)
&per_page=10         # Items per page (default: 10)
```

#### Success Response (200):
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
            "created_at": "2026-11-21T06:19:44.000000Z",
            "updated_at": "2026-11-21T06:19:44.000000Z",
            "deleted_at": null,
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
    "first_page_url": "http://localhost/api/program?page=1",
    "from": 1,
    "last_page": 1,
    "last_page_url": "http://localhost/api/program?page=1",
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
        "url": null,
        "label": "Next &raquo;",
        "active": false
      }
    ],
    "next_page_url": null,
    "path": "http://localhost/api/program",
    "per_page": 10,
    "prev_page_url": null,
    "to": 3,
    "total": 3
  }
}
```

**📌 Important Fields:**
- `current_page`: Halaman saat ini
- `last_page`: Total halaman yang tersedia
- `total`: Total record di database
- `per_page`: Jumlah items per halaman
- `next_page_url`: URL untuk halaman berikutnya (null jika tidak ada)
- `prev_page_url`: URL untuk halaman sebelumnya (null jika di halaman pertama)
- `links`: Array berisi semua link halaman untuk pagination button
- `bidangs`: Array berisi bidang-bidang yang terkait dengan program
- `pivot`: Metadata relasi (created_at, updated_at)

---

### 2. GET SINGLE PROGRAM [PUBLIC]

**GET** `/api/program/{id}`

#### URL Parameter:
```
{id}  # Program ID (required)
```

#### Success Response (200):
```json
{
  "success": true,
  "message": "Success",
  "data": {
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
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null,
        "pivot": {
          "program_id": 1,
          "bidang_id": 1,
          "created_at": "2026-11-22T15:16:30.000000Z",
          "updated_at": "2026-11-22T15:16:30.000000Z"
        }
      },
      {
        "id": 2,
        "nama": "Aset",
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null,
        "pivot": {
          "program_id": 1,
          "bidang_id": 2,
          "created_at": "2026-11-22T15:16:30.000000Z",
          "updated_at": "2026-11-22T15:16:30.000000Z"
        }
      }
    ]
  }
}
```

#### Error Response (404):
```json
{
  "success": false,
  "message": "Resource not found."
}
```

---

### 3. CREATE PROGRAM [PROTECTED: admin, super_admin]

**POST** `/api/program`

#### Required Headers:
```
Authorization: Bearer YOUR_SANCTUM_TOKEN
Content-Type: application/json
```

#### Request Body:
```json
{
  "kode": "5.02.04",
  "nama": "Program Baru"
}
```

#### Validation Rules:
- `kode`: Required, string, unique in programs table
- `nama`: Required, string

#### Success Response (201):
```json
{
  "success": true,
  "message": "Program berhasil ditambahkan.",
  "data": {
    "id": 4,
    "kode": "5.02.04",
    "nama": "Program Baru",
    "created_at": "2026-11-22T23:18:36.000000Z",
    "updated_at": "2026-11-22T23:18:36.000000Z",
    "deleted_at": null
  }
}
```

#### Error Response (422):
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "kode": ["The kode has already been taken."],
    "nama": ["The nama field is required."]
  }
}
```

---

### 4. UPDATE PROGRAM [PROTECTED: admin, super_admin]

**PUT** `/api/program/{id}`

#### Required Headers:
```
Authorization: Bearer YOUR_SANCTUM_TOKEN
Content-Type: application/json
```

#### URL Parameter:
```
{id}  # Program ID (required)
```

#### Request Body:
```json
{
  "kode": "5.02.04",
  "nama": "Program Baru Updated"
}
```

#### Validation Rules:
- `kode`: Optional, string, unique in programs table (excluding current program)
- `nama`: Optional, string

#### Success Response (200):
```json
{
  "success": true,
  "message": "Program berhasil diperbarui.",
  "data": {
    "id": 4,
    "kode": "5.02.04",
    "nama": "Program Baru Updated",
    "created_at": "2026-11-22T23:18:36.000000Z",
    "updated_at": "2026-11-22T23:20:00.000000Z",
    "deleted_at": null
  }
}
```

#### Error Response (404):
```json
{
  "success": false,
  "message": "Resource not found."
}
```

---

### 5. DELETE PROGRAM [PROTECTED: admin, super_admin]

**DELETE** `/api/program/{id}`

#### Required Headers:
```
Authorization: Bearer YOUR_SANCTUM_TOKEN
```

#### URL Parameter:
```
{id}  # Program ID (required)
```

#### Success Response (200):
```json
{
  "success": true,
  "message": "Program berhasil dihapus.",
  "data": null
}
```

#### Error Response (404):
```json
{
  "success": false,
  "message": "Resource not found."
}
```

---

## 🔗 Program-Bidang Relationship Endpoints

### 6. ATTACH BIDANG TO PROGRAM [PROTECTED: admin, super_admin]

**POST** `/api/program/{id}/attach-bidang`

#### Required Headers:
```
Authorization: Bearer YOUR_SANCTUM_TOKEN
Content-Type: application/json
```

#### URL Parameter:
```
{id}  # Program ID (required)
```

#### Request Body:
```json
{
  "bidang_id": 1
}
```

#### Validation Rules:
- `bidang_id`: Required, exists in bidangs table

#### Success Response (200):
```json
{
  "success": true,
  "message": "Bidang berhasil ditambahkan ke Program.",
  "data": {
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
        "created_at": "2026-11-21T06:19:44.000000Z",
        "updated_at": "2026-11-21T06:19:44.000000Z",
        "deleted_at": null,
        "pivot": {
          "program_id": 1,
          "bidang_id": 1,
          "created_at": "2026-11-22T23:18:36.000000Z",
          "updated_at": "2026-11-22T23:18:36.000000Z"
        }
      }
    ]
  }
}
```

#### Error Response (422):
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "bidang_id": ["The selected bidang_id is invalid."]
  }
}
```

---

### 7. DETACH BIDANG FROM PROGRAM [PROTECTED: admin, super_admin]

**POST** `/api/program/{id}/detach-bidang`

#### Required Headers:
```
Authorization: Bearer YOUR_SANCTUM_TOKEN
Content-Type: application/json
```

#### URL Parameter:
```
{id}  # Program ID (required)
```

#### Request Body:
```json
{
  "bidang_id": 1
}
```

#### Validation Rules:
- `bidang_id`: Required, exists in bidangs table

#### Success Response (200):
```json
{
  "success": true,
  "message": "Bidang berhasil dihapus dari Program.",
  "data": {
    "id": 1,
    "kode": "5.02.01",
    "nama": "Program Penunjang Urusan Pemerintahan Daerah Kabupaten/Kota",
    "created_at": "2026-11-21T06:19:44.000000Z",
    "updated_at": "2026-11-21T06:19:44.000000Z",
    "deleted_at": null,
    "bidangs": []
  }
}
```

#### Error Response (422):
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "bidang_id": ["The selected bidang_id is invalid."]
  }
}
```

#### ⚠️ Common Error - 404 Not Found:
```json
{
  "message": "404 Not Found"
}
```

**Possible causes:**
- ❌ Route cache not cleared (run `php artisan route:clear`)
- ❌ Missing or invalid Sanctum token
- ❌ User doesn't have admin/super_admin role
- ❌ Program ID doesn't exist

---

## 💻 Frontend Implementation Examples

### TypeScript Types:
```typescript
interface Program {
  id: number;
  kode: string;
  nama: string;
  created_at: string;
  updated_at: string;
  deleted_at: string | null;
  bidangs?: Bidang[];
}

interface Bidang {
  id: number;
  nama: string;
  created_at: string;
  updated_at: string;
  deleted_at: string | null;
  pivot?: {
    program_id: number;
    bidang_id: number;
    created_at: string;
    updated_at: string;
  };
}

interface PaginatedResponse<T> {
  success: boolean;
  message: string;
  data: {
    current_page: number;
    data: T[];
    first_page_url: string;
    from: number;
    last_page: number;
    last_page_url: string;
    links: Array<{
      url: string | null;
      label: string;
      active: boolean;
    }>;
    next_page_url: string | null;
    path: string;
    per_page: number;
    prev_page_url: string | null;
    to: number;
    total: number;
  };
}
```

### React Hook for Program Operations:
```typescript
import { useState } from 'react';

function useProgramAPI() {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const API_BASE = 'http://localhost/api';
  
  const getToken = () => localStorage.getItem('sanctum_token');
  
  const getHeaders = () => ({
    'Authorization': `Bearer ${getToken()}`,
    'Content-Type': 'application/json',
  });

  // List programs with pagination
  const listPrograms = async (page = 1, perPage = 10) => {
    try {
      setLoading(true);
      setError(null);
      const response = await fetch(
        `${API_BASE}/program?page=${page}&per_page=${perPage}`
      );
      return await response.json();
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  // Get single program
  const getProgram = async (id: number) => {
    try {
      setLoading(true);
      setError(null);
      const response = await fetch(`${API_BASE}/program/${id}`);
      return await response.json();
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  // Create program
  const createProgram = async (data: { kode: string; nama: string }) => {
    try {
      setLoading(true);
      setError(null);
      const response = await fetch(`${API_BASE}/program`, {
        method: 'POST',
        headers: getHeaders(),
        body: JSON.stringify(data),
      });
      return await response.json();
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  // Update program
  const updateProgram = async (
    id: number,
    data: Partial<{ kode: string; nama: string }>
  ) => {
    try {
      setLoading(true);
      setError(null);
      const response = await fetch(`${API_BASE}/program/${id}`, {
        method: 'PUT',
        headers: getHeaders(),
        body: JSON.stringify(data),
      });
      return await response.json();
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  // Delete program
  const deleteProgram = async (id: number) => {
    try {
      setLoading(true);
      setError(null);
      const response = await fetch(`${API_BASE}/program/${id}`, {
        method: 'DELETE',
        headers: getHeaders(),
      });
      return await response.json();
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  // Attach bidang to program
  const attachBidang = async (programId: number, bidangId: number) => {
    try {
      setLoading(true);
      setError(null);
      const response = await fetch(
        `${API_BASE}/program/${programId}/attach-bidang`,
        {
          method: 'POST',
          headers: getHeaders(),
          body: JSON.stringify({ bidang_id: bidangId }),
        }
      );
      return await response.json();
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  // Detach bidang from program
  const detachBidang = async (programId: number, bidangId: number) => {
    try {
      setLoading(true);
      setError(null);
      const response = await fetch(
        `${API_BASE}/program/${programId}/detach-bidang`,
        {
          method: 'POST',
          headers: getHeaders(),
          body: JSON.stringify({ bidang_id: bidangId }),
        }
      );
      return await response.json();
    } catch (err) {
      setError(err.message);
      throw err;
    } finally {
      setLoading(false);
    }
  };

  return {
    loading,
    error,
    listPrograms,
    getProgram,
    createProgram,
    updateProgram,
    deleteProgram,
    attachBidang,
    detachBidang,
  };
}

export default useProgramAPI;
```

### React Component Example:
```typescript
import { useEffect, useState } from 'react';
import useProgramAPI from './hooks/useProgramAPI';
import { Program, Bidang } from './types';

export function ProgramList() {
  const { loading, error, listPrograms, attachBidang, detachBidang } =
    useProgramAPI();
  const [programs, setPrograms] = useState<Program[]>([]);
  const [currentPage, setCurrentPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);

  useEffect(() => {
    const fetchPrograms = async () => {
      try {
        const result = await listPrograms(currentPage, 10);
        if (result.success) {
          setPrograms(result.data.data);
          setTotalPages(result.data.last_page);
        }
      } catch (err) {
        console.error('Failed to fetch programs:', err);
      }
    };

    fetchPrograms();
  }, [currentPage]);

  const handleAttachBidang = async (
    programId: number,
    bidangId: number
  ) => {
    try {
      const result = await attachBidang(programId, bidangId);
      if (result.success) {
        // Update local state
        setPrograms(
          programs.map((p) =>
            p.id === programId ? result.data : p
          )
        );
      }
    } catch (err) {
      console.error('Failed to attach bidang:', err);
    }
  };

  const handleDetachBidang = async (
    programId: number,
    bidangId: number
  ) => {
    try {
      const result = await detachBidang(programId, bidangId);
      if (result.success) {
        // Update local state
        setPrograms(
          programs.map((p) =>
            p.id === programId ? result.data : p
          )
        );
      }
    } catch (err) {
      console.error('Failed to detach bidang:', err);
    }
  };

  if (loading) return <div>Loading...</div>;
  if (error) return <div>Error: {error}</div>;

  return (
    <div>
      {programs.map((program) => (
        <div key={program.id} className="program-card">
          <h3>{program.nama}</h3>
          <p>Kode: {program.kode}</p>

          <h4>Bidangs:</h4>
          {program.bidangs && program.bidangs.length > 0 ? (
            <ul>
              {program.bidangs.map((bidang) => (
                <li key={bidang.id}>
                  {bidang.nama}
                  <button
                    onClick={() =>
                      handleDetachBidang(program.id, bidang.id)
                    }
                  >
                    Hapus
                  </button>
                </li>
              ))}
            </ul>
          ) : (
            <p>No bidangs attached</p>
          )}
        </div>
      ))}

      {/* Pagination */}
      <div className="pagination">
        {Array.from({ length: totalPages }, (_, i) => i + 1).map((page) => (
          <button
            key={page}
            onClick={() => setCurrentPage(page)}
            className={currentPage === page ? 'active' : ''}
          >
            {page}
          </button>
        ))}
      </div>
    </div>
  );
}
```

---

## 🚀 Troubleshooting

### ❌ Error: 404 Not Found
**Solution:** Clear route cache
```bash
php artisan route:clear
```

### ❌ Error: 401 Unauthorized
**Problem:** Invalid or missing Sanctum token
**Solution:** 
- Ensure token is valid and not expired
- Include `Authorization: Bearer YOUR_TOKEN` header
- Login first to get valid token

### ❌ Error: 403 Forbidden
**Problem:** User doesn't have required role
**Solution:** 
- Ensure user has `admin` or `super_admin` role
- Check user permissions in database

### ❌ Error: 422 Validation Error
**Problem:** Invalid request data
**Solution:** 
- Check validation rules in endpoint documentation
- Ensure all required fields are provided
- Verify data types and format

---

## 📌 Important Notes

1. **Bidangs are eager-loaded** in all Program endpoints for better performance
2. **Pagination includes** `next_page_url` and `prev_page_url` for easy frontend navigation
3. **Pivot table data** includes timestamps of when bidang was attached/detached
4. **Route cache must be cleared** after any changes to routes or middleware
5. **All protected endpoints require** valid Sanctum token + admin/super_admin role

---

## 📚 Related Documentation

- [Bidang API Documentation](./BIDANG_PAGINATION_IMPLEMENTATION.md)
- [Master Data Architecture](./STRUKTUR_ARSITEKTUR.md)
- [Many-to-Many Implementation](./MANY_TO_MANY_IMPLEMENTATION_SUMMARY.md)

---

**Last Updated:** 2026-11-22  
**Status:** ✅ Production Ready
