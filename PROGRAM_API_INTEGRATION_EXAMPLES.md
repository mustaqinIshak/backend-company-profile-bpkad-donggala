# 💻 Program API Integration Examples

**Ready-to-use code snippets for frontend implementation**

---

## 🔧 Setup & Configuration

### Environment Variables
```javascript
// .env.local
REACT_APP_API_URL=http://localhost
REACT_APP_API_TOKEN=stored_in_localStorage
```

### API Client Setup
```javascript
// src/services/api.js
const API_URL = process.env.REACT_APP_API_URL || 'http://localhost';

const apiCall = async (endpoint, options = {}) => {
  const token = localStorage.getItem('token');
  const defaultHeaders = {
    'Content-Type': 'application/json',
    ...(token && { 'Authorization': `Bearer ${token}` })
  };

  const response = await fetch(`${API_URL}/api${endpoint}`, {
    ...options,
    headers: {
      ...defaultHeaders,
      ...options.headers
    }
  });

  if (!response.ok) {
    const error = await response.json();
    throw error;
  }

  return response.json();
};

export default apiCall;
```

---

## 📝 Form Implementation Examples

### React Hook Form + TypeScript

```typescript
// src/components/ProgramForm.tsx
import { useForm, Controller } from 'react-hook-form';
import apiCall from '../services/api';

interface ProgramFormData {
  kode: string;
  nama: string;
  bidangIds: number[];
}

interface Bidang {
  id: number;
  nama: string;
}

export function ProgramForm({ initialData = null, onSuccess }) {
  const [bidangs, setBidangs] = useState<Bidang[]>([]);
  const [loading, setLoading] = useState(false);
  const { control, handleSubmit, reset, formState: { errors } } = useForm<ProgramFormData>({
    defaultValues: {
      kode: initialData?.kode || '',
      nama: initialData?.nama || '',
      bidangIds: initialData?.bidangs?.map(b => b.id) || []
    }
  });

  // Load available bidang on mount
  useEffect(() => {
    const loadBidang = async () => {
      try {
        const { data } = await apiCall('/bidang?per_page=100');
        setBidangs(data);
      } catch (error) {
        console.error('Error loading bidang:', error);
      }
    };
    loadBidang();
  }, []);

  const onSubmit = async (data: ProgramFormData) => {
    setLoading(true);
    try {
      if (initialData) {
        // Update existing program
        await updateProgram(initialData.id, data);
      } else {
        // Create new program
        await createProgram(data);
      }
      onSuccess?.();
      reset();
    } catch (error) {
      console.error('Error:', error);
      alert(error.message || 'Terjadi kesalahan');
    } finally {
      setLoading(false);
    }
  };

  const createProgram = async (data: ProgramFormData) => {
    // Step 1: Create program
    const { data: program } = await apiCall('/program', {
      method: 'POST',
      body: JSON.stringify({
        kode: data.kode,
        nama: data.nama
      })
    });

    // Step 2: Attach bidangs
    const attachPromises = data.bidangIds.map(bidangId =>
      apiCall(`/program/${program.id}/attach-bidang`, {
        method: 'POST',
        body: JSON.stringify({ bidang_id: bidangId })
      })
    );

    await Promise.all(attachPromises);
  };

  const updateProgram = async (programId: number, data: ProgramFormData) => {
    // Step 1: Update program info
    await apiCall(`/program/${programId}`, {
      method: 'PUT',
      body: JSON.stringify({
        kode: data.kode,
        nama: data.nama
      })
    });

    // Step 2: Update bidang associations
    const { data: current } = await apiCall(`/program/${programId}`);
    const currentIds = current.bidangs.map(b => b.id);
    const newIds = data.bidangIds;

    // Detach removed
    const toRemove = currentIds.filter(id => !newIds.includes(id));
    const detachPromises = toRemove.map(bidangId =>
      apiCall(`/program/${programId}/detach-bidang`, {
        method: 'POST',
        body: JSON.stringify({ bidang_id: bidangId })
      })
    );

    // Attach new
    const toAdd = newIds.filter(id => !currentIds.includes(id));
    const attachPromises = toAdd.map(bidangId =>
      apiCall(`/program/${programId}/attach-bidang`, {
        method: 'POST',
        body: JSON.stringify({ bidang_id: bidangId })
      })
    );

    await Promise.all([...detachPromises, ...attachPromises]);
  };

  return (
    <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
      {/* Kode Input */}
      <div>
        <label htmlFor="kode">Kode Program *</label>
        <Controller
          name="kode"
          control={control}
          rules={{ 
            required: 'Kode wajib diisi',
            maxLength: { value: 20, message: 'Maksimal 20 karakter' }
          }}
          render={({ field }) => (
            <input
              {...field}
              id="kode"
              type="text"
              placeholder="Contoh: PRG-001"
              className="w-full px-3 py-2 border rounded"
            />
          )}
        />
        {errors.kode && <p className="text-red-500 text-sm">{errors.kode.message}</p>}
      </div>

      {/* Nama Input */}
      <div>
        <label htmlFor="nama">Nama Program *</label>
        <Controller
          name="nama"
          control={control}
          rules={{ 
            required: 'Nama wajib diisi',
            maxLength: { value: 255, message: 'Maksimal 255 karakter' }
          }}
          render={({ field }) => (
            <input
              {...field}
              id="nama"
              type="text"
              placeholder="Masukkan nama program"
              className="w-full px-3 py-2 border rounded"
            />
          )}
        />
        {errors.nama && <p className="text-red-500 text-sm">{errors.nama.message}</p>}
      </div>

      {/* Bidang Selection */}
      <div>
        <label>Pilih Bidang *</label>
        <div className="space-y-2 mt-2 border p-3 rounded">
          <Controller
            name="bidangIds"
            control={control}
            rules={{ 
              validate: (value) => value.length > 0 || 'Pilih minimal 1 Bidang'
            }}
            render={({ field }) => (
              <>
                {bidangs.map(bidang => (
                  <label key={bidang.id} className="flex items-center">
                    <input
                      type="checkbox"
                      value={bidang.id}
                      checked={field.value.includes(bidang.id)}
                      onChange={(e) => {
                        const newValue = e.target.checked
                          ? [...field.value, bidang.id]
                          : field.value.filter(id => id !== bidang.id);
                        field.onChange(newValue);
                      }}
                      className="mr-2"
                    />
                    <span>{bidang.nama}</span>
                  </label>
                ))}
              </>
            )}
          />
        </div>
        {errors.bidangIds && <p className="text-red-500 text-sm">{errors.bidangIds.message}</p>}
      </div>

      {/* Submit Button */}
      <div className="flex gap-2 pt-4">
        <button
          type="submit"
          disabled={loading}
          className="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 disabled:opacity-50"
        >
          {loading ? 'Menyimpan...' : initialData ? 'Perbarui' : 'Buat Program'}
        </button>
        <button
          type="reset"
          className="px-4 py-2 border rounded hover:bg-gray-100"
        >
          Bersihkan
        </button>
      </div>
    </form>
  );
}
```

---

## 📊 List Component Example

```typescript
// src/components/ProgramList.tsx
import { useState, useEffect } from 'react';
import apiCall from '../services/api';

interface Program {
  id: number;
  kode: string;
  nama: string;
  bidangs: Array<{ id: number; nama: string }>;
  created_at: string;
  updated_at: string;
}

export function ProgramList() {
  const [programs, setPrograms] = useState<Program[]>([]);
  const [loading, setLoading] = useState(true);
  const [page, setPage] = useState(1);
  const [pagination, setPagination] = useState({ total: 0, last_page: 1 });
  const [selectedBidang, setSelectedBidang] = useState<number | null>(null);

  useEffect(() => {
    loadPrograms();
  }, [page]);

  const loadPrograms = async () => {
    setLoading(true);
    try {
      const { data, pagination: pag } = await apiCall(
        `/program?page=${page}&per_page=10`
      );
      setPrograms(data);
      setPagination(pag);
    } catch (error) {
      console.error('Error loading programs:', error);
    } finally {
      setLoading(false);
    }
  };

  const deleteProgram = async (id: number) => {
    if (!window.confirm('Yakin ingin menghapus Program ini?')) return;
    
    try {
      await apiCall(`/program/${id}`, { method: 'DELETE' });
      loadPrograms();
      alert('Program berhasil dihapus');
    } catch (error) {
      alert(error.message || 'Gagal menghapus Program');
    }
  };

  const detachBidang = async (programId: number, bidangId: number) => {
    if (!window.confirm('Yakin ingin menghapus Bidang dari Program ini?')) return;
    
    try {
      await apiCall(`/program/${programId}/detach-bidang`, {
        method: 'POST',
        body: JSON.stringify({ bidang_id: bidangId })
      });
      loadPrograms();
      alert('Bidang berhasil dihapus dari Program');
    } catch (error) {
      alert(error.message || 'Gagal menghapus Bidang');
    }
  };

  if (loading && programs.length === 0) {
    return <div className="text-center py-8">Memuat data...</div>;
  }

  // Filter by selected bidang if any
  const filteredPrograms = selectedBidang
    ? programs.filter(p => p.bidangs.some(b => b.id === selectedBidang))
    : programs;

  return (
    <div className="space-y-4">
      {/* Header */}
      <div className="flex justify-between items-center">
        <h2 className="text-2xl font-bold">Daftar Program</h2>
        <a 
          href="/programs/create"
          className="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600"
        >
          + Buat Program
        </a>
      </div>

      {/* Filter by Bidang */}
      <div className="bg-gray-50 p-4 rounded">
        <label className="block mb-2">Filter by Bidang:</label>
        <select
          value={selectedBidang || ''}
          onChange={(e) => setSelectedBidang(e.target.value ? Number(e.target.value) : null)}
          className="px-3 py-2 border rounded"
        >
          <option value="">Semua Bidang</option>
          {/* Load from API or use unique bidangs from list */}
        </select>
      </div>

      {/* Programs Table */}
      <table className="w-full border-collapse border">
        <thead className="bg-gray-100">
          <tr>
            <th className="border p-2 text-left">Kode</th>
            <th className="border p-2 text-left">Nama</th>
            <th className="border p-2 text-left">Bidang</th>
            <th className="border p-2 text-left">Aksi</th>
          </tr>
        </thead>
        <tbody>
          {filteredPrograms.length === 0 ? (
            <tr>
              <td colSpan={4} className="border p-4 text-center text-gray-500">
                Tidak ada data
              </td>
            </tr>
          ) : (
            filteredPrograms.map(program => (
              <tr key={program.id} className="hover:bg-gray-50">
                <td className="border p-2 font-mono text-sm">{program.kode}</td>
                <td className="border p-2">{program.nama}</td>
                <td className="border p-2">
                  <div className="space-y-1">
                    {program.bidangs.length > 0 ? (
                      program.bidangs.map(bidang => (
                        <div key={bidang.id} className="flex justify-between items-center bg-blue-50 p-2 rounded">
                          <span className="text-sm">{bidang.nama}</span>
                          <button
                            onClick={() => detachBidang(program.id, bidang.id)}
                            className="text-red-500 hover:text-red-700 text-xs"
                            title="Hapus Bidang"
                          >
                            ×
                          </button>
                        </div>
                      ))
                    ) : (
                      <span className="text-gray-400 text-sm">Belum ada Bidang</span>
                    )}
                  </div>
                </td>
                <td className="border p-2 space-x-2">
                  <a
                    href={`/programs/${program.id}`}
                    className="text-blue-500 hover:underline"
                  >
                    Detail
                  </a>
                  <a
                    href={`/programs/${program.id}/edit`}
                    className="text-blue-500 hover:underline"
                  >
                    Edit
                  </a>
                  <button
                    onClick={() => deleteProgram(program.id)}
                    className="text-red-500 hover:text-red-700"
                  >
                    Hapus
                  </button>
                </td>
              </tr>
            ))
          )}
        </tbody>
      </table>

      {/* Pagination */}
      <div className="flex justify-between items-center">
        <span className="text-sm text-gray-600">
          Halaman {page} dari {pagination.last_page}
        </span>
        <div className="space-x-2">
          <button
            onClick={() => setPage(p => Math.max(1, p - 1))}
            disabled={page === 1}
            className="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50"
          >
            ← Sebelumnya
          </button>
          <button
            onClick={() => setPage(p => p + 1)}
            disabled={page >= pagination.last_page}
            className="px-3 py-1 border rounded hover:bg-gray-100 disabled:opacity-50"
          >
            Berikutnya →
          </button>
        </div>
      </div>
    </div>
  );
}
```

---

## 🔍 Detail View Component

```typescript
// src/components/ProgramDetail.tsx
import { useParams } from 'react-router-dom';
import { useState, useEffect } from 'react';
import apiCall from '../services/api';

interface Program {
  id: number;
  kode: string;
  nama: string;
  bidangs: Array<{ id: number; nama: string; pivot: { created_at: string } }>;
  kegiatans: Array<{ id: number; kode: string; nama: string }>;
  indikators: Array<{ id: number; nama: string; satuan: string }>;
  created_at: string;
  updated_at: string;
}

export function ProgramDetail() {
  const { id } = useParams();
  const [program, setProgram] = useState<Program | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const loadProgram = async () => {
      try {
        const { data } = await apiCall(`/program/${id}`);
        setProgram(data);
      } catch (error) {
        console.error('Error loading program:', error);
      } finally {
        setLoading(false);
      }
    };
    loadProgram();
  }, [id]);

  if (loading) return <div>Memuat...</div>;
  if (!program) return <div>Program tidak ditemukan</div>;

  return (
    <div className="max-w-4xl mx-auto space-y-6">
      {/* Header */}
      <div className="flex justify-between items-start">
        <div>
          <h1 className="text-3xl font-bold">{program.nama}</h1>
          <p className="text-gray-600">Kode: {program.kode}</p>
        </div>
        <div className="space-x-2">
          <a
            href={`/programs/${program.id}/edit`}
            className="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600"
          >
            Edit
          </a>
        </div>
      </div>

      {/* Bidang Section */}
      <section className="border rounded p-6">
        <h2 className="text-xl font-bold mb-4">Bidang yang Terlibat</h2>
        {program.bidangs.length > 0 ? (
          <ul className="space-y-2">
            {program.bidangs.map(bidang => (
              <li key={bidang.id} className="flex justify-between items-center bg-blue-50 p-3 rounded">
                <div>
                  <p className="font-semibold">{bidang.nama}</p>
                  <p className="text-sm text-gray-600">
                    Sejak {new Date(bidang.pivot.created_at).toLocaleDateString('id-ID')}
                  </p>
                </div>
              </li>
            ))}
          </ul>
        ) : (
          <p className="text-gray-500">Belum ada Bidang yang terlibat</p>
        )}
      </section>

      {/* Kegiatan Section */}
      <section className="border rounded p-6">
        <h2 className="text-xl font-bold mb-4">Kegiatan ({program.kegiatans.length})</h2>
        {program.kegiatans.length > 0 ? (
          <ul className="space-y-2">
            {program.kegiatans.map(kegiatan => (
              <li key={kegiatan.id} className="bg-gray-50 p-3 rounded">
                <p className="font-semibold">{kegiatan.kode}</p>
                <p className="text-gray-700">{kegiatan.nama}</p>
              </li>
            ))}
          </ul>
        ) : (
          <p className="text-gray-500">Belum ada Kegiatan</p>
        )}
      </section>

      {/* Indikator Section */}
      <section className="border rounded p-6">
        <h2 className="text-xl font-bold mb-4">Indikator Kinerja ({program.indikators.length})</h2>
        {program.indikators.length > 0 ? (
          <ul className="space-y-2">
            {program.indikators.map(indikator => (
              <li key={indikator.id} className="bg-gray-50 p-3 rounded">
                <p className="font-semibold">{indikator.nama}</p>
                <p className="text-sm text-gray-600">Satuan: {indikator.satuan}</p>
              </li>
            ))}
          </ul>
        ) : (
          <p className="text-gray-500">Belum ada Indikator</p>
        )}
      </section>

      {/* Timestamps */}
      <div className="bg-gray-50 p-4 rounded text-sm text-gray-600 space-y-1">
        <p>Dibuat: {new Date(program.created_at).toLocaleString('id-ID')}</p>
        <p>Diperbarui: {new Date(program.updated_at).toLocaleString('id-ID')}</p>
      </div>
    </div>
  );
}
```

---

## 🎣 Custom Hook Example

```typescript
// src/hooks/useProgram.ts
import { useState } from 'react';
import apiCall from '../services/api';

interface Program {
  id: number;
  kode: string;
  nama: string;
  bidangs: any[];
  created_at: string;
  updated_at: string;
}

export function useProgram() {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const getPrograms = async (page = 1, perPage = 10) => {
    setLoading(true);
    setError(null);
    try {
      const response = await apiCall(`/program?page=${page}&per_page=${perPage}`);
      return response;
    } catch (err: any) {
      setError(err.message || 'Error fetching programs');
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const getProgram = async (id: number) => {
    setLoading(true);
    setError(null);
    try {
      const response = await apiCall(`/program/${id}`);
      return response.data;
    } catch (err: any) {
      setError(err.message || 'Error fetching program');
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const createProgram = async (kode: string, nama: string, bidangIds: number[]) => {
    setLoading(true);
    setError(null);
    try {
      // Create program
      const { data: program } = await apiCall('/program', {
        method: 'POST',
        body: JSON.stringify({ kode, nama })
      });

      // Attach bidangs
      for (const bidangId of bidangIds) {
        await apiCall(`/program/${program.id}/attach-bidang`, {
          method: 'POST',
          body: JSON.stringify({ bidang_id: bidangId })
        });
      }

      return program;
    } catch (err: any) {
      setError(err.message || 'Error creating program');
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const updateProgram = async (id: number, kode: string, nama: string, bidangIds: number[]) => {
    setLoading(true);
    setError(null);
    try {
      // Update program
      await apiCall(`/program/${id}`, {
        method: 'PUT',
        body: JSON.stringify({ kode, nama })
      });

      // Update bidangs
      const current = await getProgram(id);
      const currentIds = current.bidangs.map(b => b.id);

      // Detach removed
      for (const bidangId of currentIds) {
        if (!bidangIds.includes(bidangId)) {
          await apiCall(`/program/${id}/detach-bidang`, {
            method: 'POST',
            body: JSON.stringify({ bidang_id: bidangId })
          });
        }
      }

      // Attach new
      for (const bidangId of bidangIds) {
        if (!currentIds.includes(bidangId)) {
          await apiCall(`/program/${id}/attach-bidang`, {
            method: 'POST',
            body: JSON.stringify({ bidang_id: bidangId })
          });
        }
      }

      return true;
    } catch (err: any) {
      setError(err.message || 'Error updating program');
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const deleteProgram = async (id: number) => {
    setLoading(true);
    setError(null);
    try {
      await apiCall(`/program/${id}`, { method: 'DELETE' });
      return true;
    } catch (err: any) {
      setError(err.message || 'Error deleting program');
      throw err;
    } finally {
      setLoading(false);
    }
  };

  return {
    loading,
    error,
    getPrograms,
    getProgram,
    createProgram,
    updateProgram,
    deleteProgram
  };
}

// Usage:
// const { getPrograms, createProgram, loading } = useProgram();
// const programs = await getPrograms();
```

---

## ✅ Error Handling Pattern

```typescript
// src/utils/errorHandler.ts
export function getErrorMessage(error: any): string {
  if (typeof error === 'string') {
    return error;
  }

  if (error.message) {
    return error.message;
  }

  if (error.errors) {
    // Handle validation errors
    return Object.values(error.errors)
      .flat()
      .join(', ');
  }

  return 'Terjadi kesalahan. Silakan coba lagi.';
}

// Usage in components:
try {
  await createProgram(data);
} catch (error) {
  const message = getErrorMessage(error);
  toast.error(message);
}
```

---

## 📋 Integration Checklist

```markdown
[ ] Setup API client with token handling
[ ] Create Program form component
[ ] Create Program list component
[ ] Create Program detail component
[ ] Create Program edit component
[ ] Implement attach/detach bidang functionality
[ ] Add error handling and validation
[ ] Add loading states
[ ] Add success/error notifications (toast)
[ ] Implement pagination
[ ] Add filter by bidang (optional)
[ ] Test all CRUD operations
[ ] Test attach/detach workflows
[ ] Handle edge cases (empty lists, etc)
[ ] Style components consistently
[ ] Test on different screen sizes
```

---

**Version:** 1.0  
**Last Updated:** 2026-11-22  
**Status:** Ready for Implementation ✅
