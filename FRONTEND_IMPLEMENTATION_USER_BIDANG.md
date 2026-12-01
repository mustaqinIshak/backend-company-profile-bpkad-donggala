# 📱 Frontend Implementation: User Bidang + Kerangka Kinerja

## Setup Instructions

### Prerequisites
- Backend migration sudah dijalankan: `php artisan migrate`
- Backend API running di `http://localhost:8000`
- User sudah di-assign bidang via Super Admin panel

---

## 1️⃣ Type Definitions (TypeScript)

Buat file: `src/types/user-bidang.ts`

```typescript
export interface Bidang {
  id: number;
  nama: string;
  created_at?: string;
  updated_at?: string;
}

export interface UserBidang {
  id: number;
  user_id: number;
  bidang_id: number;
  is_primary: boolean;
  bidang: Bidang;
  created_at?: string;
  updated_at?: string;
}

export interface AssignBidangRequest {
  bidang_id: number;
  is_primary?: boolean;
}

export interface GetUserBidangsResponse {
  success: boolean;
  data: UserBidang[];
  pagination: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}
```

---

## 2️⃣ API Service

Buat file: `src/api/services/userBidangApi.ts`

```typescript
import axios, { AxiosInstance } from 'axios';
import { 
  UserBidang, 
  AssignBidangRequest, 
  GetUserBidangsResponse 
} from '../../types/user-bidang';

class UserBidangApi {
  private api: AxiosInstance;

  constructor() {
    this.api = axios.create({
      baseURL: `${process.env.REACT_APP_API_URL}/api`,
      headers: {
        'Content-Type': 'application/json',
      },
    });

    // Add auth token to requests
    this.api.interceptors.request.use((config) => {
      const token = localStorage.getItem('sanctum_token');
      if (token) {
        config.headers.Authorization = `Bearer ${token}`;
      }
      return config;
    });
  }

  /**
   * GET /api/users/{userId}/bidangs
   * List all bidangs assigned to user
   */
  async getByUserId(
    userId: number, 
    perPage: number = 10
  ): Promise<GetUserBidangsResponse> {
    const response = await this.api.get(`/users/${userId}/bidangs`, {
      params: { per_page: perPage },
    });
    return response.data;
  }

  /**
   * POST /api/users/{userId}/bidangs
   * Assign bidang to user
   */
  async assign(
    userId: number, 
    payload: AssignBidangRequest
  ): Promise<{ success: boolean; message: string; data: UserBidang }> {
    const response = await this.api.post(`/users/${userId}/bidangs`, payload);
    return response.data;
  }

  /**
   * PATCH /api/users/{userId}/bidangs/{bidangId}/set-primary
   * Set bidang as primary
   */
  async setPrimary(
    userId: number, 
    bidangId: number
  ): Promise<{ success: boolean; message: string; data: UserBidang }> {
    const response = await this.api.patch(
      `/users/${userId}/bidangs/${bidangId}/set-primary`
    );
    return response.data;
  }

  /**
   * DELETE /api/users/{userId}/bidangs/{bidangId}
   * Revoke bidang access from user
   */
  async revoke(
    userId: number, 
    bidangId: number
  ): Promise<{ success: boolean; message: string }> {
    const response = await this.api.delete(`/users/${userId}/bidangs/${bidangId}`);
    return response.data;
  }
}

export const userBidangApi = new UserBidangApi();
```

---

## 3️⃣ API Service untuk Kerangka Kinerja (Update)

Update file: `src/api/services/kerangkaKinerjaApi.ts`

```typescript
import axios, { AxiosInstance } from 'axios';

interface CreateKerangkaRequest {
  tahun_anggaran: number;
  bidang_id: number;
  program_id: number;
  kegiatan_id?: number | null;
  sub_kegiatan_id?: number | null;
  jenis_level: 'program' | 'kegiatan' | 'sub_kegiatan';
  indikator_id?: number | null;
  sifat_indikator?: 'kumulatif' | 'non_kumulatif';
  target_capaian: number;
  satuan: string;
  pagu_anggaran: number;
  dasar_perubahan?: string | null;
}

class KerangkaKinerjaApi {
  private api: AxiosInstance;

  constructor() {
    this.api = axios.create({
      baseURL: `${process.env.REACT_APP_API_URL}/api`,
      headers: {
        'Content-Type': 'application/json',
      },
    });

    this.api.interceptors.request.use((config) => {
      const token = localStorage.getItem('sanctum_token');
      if (token) {
        config.headers.Authorization = `Bearer ${token}`;
      }
      return config;
    });
  }

  /**
   * GET /api/kerangka-kinerja?tahun=2026&bidang_id=1
   * List kerangka kinerja dengan filter bidang (auto-filtered untuk non-super_admin)
   */
  async getList(
    tahun: number = new Date().getFullYear(),
    bidangId?: number,
    perPage: number = 50
  ): Promise<any> {
    const params: any = { tahun, per_page: perPage };
    if (bidangId) {
      params.bidang_id = bidangId;
    }

    const response = await this.api.get('/kerangka-kinerja', { params });
    return response.data;
  }

  /**
   * POST /api/kerangka-kinerja
   * Create kerangka kinerja (dengan bidang authorization check)
   */
  async create(payload: CreateKerangkaRequest): Promise<any> {
    try {
      const response = await this.api.post('/kerangka-kinerja', payload);
      return response.data;
    } catch (error: any) {
      if (error.response?.status === 403) {
        throw new Error('Anda tidak memiliki akses ke bidang ini');
      }
      throw error;
    }
  }

  /**
   * GET /api/kerangka-kinerja/{id}
   * Get kerangka detail (dengan bidang authorization check)
   */
  async getDetail(id: number): Promise<any> {
    try {
      const response = await this.api.get(`/kerangka-kinerja/${id}`);
      return response.data;
    } catch (error: any) {
      if (error.response?.status === 403) {
        throw new Error('Anda tidak memiliki akses ke kerangka kinerja ini');
      }
      throw error;
    }
  }

  /**
   * PUT /api/kerangka-kinerja/{id}
   * Update kerangka kinerja (dengan bidang authorization check)
   */
  async update(id: number, payload: Partial<CreateKerangkaRequest>): Promise<any> {
    try {
      const response = await this.api.put(`/kerangka-kinerja/${id}`, payload);
      return response.data;
    } catch (error: any) {
      if (error.response?.status === 403) {
        throw new Error('Anda tidak memiliki akses ke kerangka kinerja ini');
      }
      throw error;
    }
  }

  /**
   * DELETE /api/kerangka-kinerja/{id}
   * Delete kerangka kinerja (dengan bidang authorization check)
   */
  async delete(id: number): Promise<any> {
    try {
      const response = await this.api.delete(`/kerangka-kinerja/${id}`);
      return response.data;
    } catch (error: any) {
      if (error.response?.status === 403) {
        throw new Error('Anda tidak memiliki akses ke kerangka kinerja ini');
      }
      throw error;
    }
  }
}

export const kerangkaKinerjaApi = new KerangkaKinerjaApi();
```

---

## 4️⃣ Create Form Component

Buat file: `src/pages/kerangka-kinerja/components/CreateKerangkaForm.tsx`

```typescript
import React, { useState, useEffect } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { toast } from 'sonner';
import { useAuth } from '../../../hooks/useAuth';
import { userBidangApi } from '../../../api/services/userBidangApi';
import { kerangkaKinerjaApi } from '../../../api/services/kerangkaKinerjaApi';
import { bidangApi } from '../../../api/services/bidangApi';
import { programApi } from '../../../api/services/programApi';
import { kegiatanApi } from '../../../api/services/kegiatanApi';
import { subkegiatanApi } from '../../../api/services/subkegiatanApi';

const CreateKerangkaForm: React.FC = () => {
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const [formData, setFormData] = useState({
    tahun_anggaran: new Date().getFullYear(),
    bidang_id: null as number | null,
    program_id: null as number | null,
    kegiatan_id: null as number | null,
    sub_kegiatan_id: null as number | null,
    jenis_level: 'sub_kegiatan',
    indikator_id: null as number | null,
    sifat_indikator: 'kumulatif',
    target_capaian: 0,
    satuan: '',
    pagu_anggaran: 0,
    dasar_perubahan: '',
  });

  // ========== Queries ==========

  // 1. Get user's bidangs
  const { data: userBidangsData } = useQuery({
    queryKey: ['user-bidangs', user?.id],
    queryFn: () => userBidangApi.getByUserId(user!.id),
    enabled: !!user?.id,
  });

  const userBidangs = userBidangsData?.data || [];
  const primaryBidang = userBidangs.find(ub => ub.is_primary);

  // Set default bidang_id to primary on mount
  useEffect(() => {
    if (primaryBidang && !formData.bidang_id) {
      setFormData(prev => ({
        ...prev,
        bidang_id: primaryBidang.bidang_id,
      }));
    }
  }, [primaryBidang, formData.bidang_id]);

  // 2. Get programs for selected bidang
  const { data: programsData } = useQuery({
    queryKey: ['programs', formData.bidang_id],
    queryFn: () => programApi.getByBidang(formData.bidang_id!),
    enabled: !!formData.bidang_id,
  });

  const programs = programsData?.data || [];

  // 3. Get kegiatans for selected program
  const { data: kegiatansData } = useQuery({
    queryKey: ['kegiatans', formData.program_id],
    queryFn: () => kegiatanApi.getByProgram(formData.program_id!),
    enabled: !!formData.program_id,
  });

  const kegiatans = kegiatansData?.data || [];

  // 4. Get sub kegiatans for selected kegiatan
  const { data: subkegiatansData } = useQuery({
    queryKey: ['subkegiatans', formData.kegiatan_id],
    queryFn: () => subkegiatanApi.getByKegiatan(formData.kegiatan_id!),
    enabled: !!formData.kegiatan_id,
  });

  const subkegiatans = subkegiatansData?.data || [];

  // ========== Mutations ==========

  const createMutation = useMutation({
    mutationFn: (data: any) => kerangkaKinerjaApi.create(data),
    onSuccess: () => {
      toast.success('Kerangka kinerja berhasil dibuat!');
      queryClient.invalidateQueries({ queryKey: ['kerangka-kinerja'] });
      // Reset form
      setFormData({
        tahun_anggaran: new Date().getFullYear(),
        bidang_id: primaryBidang?.bidang_id || null,
        program_id: null,
        kegiatan_id: null,
        sub_kegiatan_id: null,
        jenis_level: 'sub_kegiatan',
        indikator_id: null,
        sifat_indikator: 'kumulatif',
        target_capaian: 0,
        satuan: '',
        pagu_anggaran: 0,
        dasar_perubahan: '',
      });
    },
    onError: (error: any) => {
      toast.error(
        error.message || 'Gagal membuat kerangka kinerja'
      );
    },
  });

  // ========== Handlers ==========

  const handleInputChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target;
    setFormData(prev => ({
      ...prev,
      [name]: name === 'bidang_id' || name === 'program_id' || name === 'kegiatan_id' || name === 'sub_kegiatan_id' || name === 'indikator_id'
        ? value === '' ? null : Number(value)
        : name === 'target_capaian' || name === 'pagu_anggaran'
        ? Number(value)
        : value,
    }));
  };

  const handleProgramChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    const programId = e.target.value === '' ? null : Number(e.target.value);
    setFormData(prev => ({
      ...prev,
      program_id: programId,
      kegiatan_id: null, // Reset kegiatan
      sub_kegiatan_id: null, // Reset sub kegiatan
    }));
  };

  const handleKegiatanChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    const kegiatanId = e.target.value === '' ? null : Number(e.target.value);
    setFormData(prev => ({
      ...prev,
      kegiatan_id: kegiatanId,
      sub_kegiatan_id: null, // Reset sub kegiatan
    }));
  };

  const handleSubmit = (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    
    if (!formData.bidang_id || !formData.program_id) {
      toast.error('Bidang dan Program harus dipilih');
      return;
    }

    if (formData.jenis_level === 'kegiatan' && !formData.kegiatan_id) {
      toast.error('Kegiatan harus dipilih');
      return;
    }

    if (formData.jenis_level === 'sub_kegiatan' && !formData.sub_kegiatan_id) {
      toast.error('Sub Kegiatan harus dipilih');
      return;
    }

    createMutation.mutate(formData);
  };

  // ========== Render ==========

  return (
    <form onSubmit={handleSubmit} className="space-y-4 p-6 bg-white rounded-lg shadow">
      <div className="grid grid-cols-2 gap-4">
        
        {/* Tahun Anggaran */}
        <div>
          <label className="block text-sm font-medium text-gray-700">
            Tahun Anggaran
          </label>
          <input
            type="number"
            name="tahun_anggaran"
            value={formData.tahun_anggaran}
            onChange={handleInputChange}
            className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
            min={2020}
            max={2050}
          />
        </div>

        {/* Bidang - LOCKED */}
        <div>
          <label className="block text-sm font-medium text-gray-700">
            Bidang <span className="text-red-500">*</span>
            <span className="text-xs text-gray-500 ml-1">🔒 Locked</span>
          </label>
          <input
            type="text"
            value={userBidangs.find(ub => ub.bidang_id === formData.bidang_id)?.bidang.nama || ''}
            disabled
            className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-100 text-gray-500 cursor-not-allowed"
          />
          <p className="text-xs text-gray-500 mt-1">
            ℹ️ Bidang sudah ter-set ke bidang user Anda
          </p>
        </div>

        {/* Program */}
        <div>
          <label className="block text-sm font-medium text-gray-700">
            Program <span className="text-red-500">*</span>
          </label>
          <select
            name="program_id"
            value={formData.program_id || ''}
            onChange={handleProgramChange}
            className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
          >
            <option value="">─ Pilih Program ─</option>
            {programs.map(prog => (
              <option key={prog.id} value={prog.id}>
                {prog.nama}
              </option>
            ))}
          </select>
        </div>

        {/* Jenis Level */}
        <div>
          <label className="block text-sm font-medium text-gray-700">
            Jenis Level <span className="text-red-500">*</span>
          </label>
          <select
            name="jenis_level"
            value={formData.jenis_level}
            onChange={handleInputChange}
            className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
          >
            <option value="program">Program</option>
            <option value="kegiatan">Kegiatan</option>
            <option value="sub_kegiatan">Sub Kegiatan</option>
          </select>
        </div>

        {/* Kegiatan (muncul jika jenis_level = kegiatan atau sub_kegiatan) */}
        {(formData.jenis_level === 'kegiatan' || formData.jenis_level === 'sub_kegiatan') && (
          <div>
            <label className="block text-sm font-medium text-gray-700">
              Kegiatan <span className="text-red-500">*</span>
            </label>
            <select
              name="kegiatan_id"
              value={formData.kegiatan_id || ''}
              onChange={handleKegiatanChange}
              className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
              disabled={!formData.program_id}
            >
              <option value="">
                {!formData.program_id ? '─ Pilih Program terlebih dahulu ─' : '─ Pilih Kegiatan ─'}
              </option>
              {kegiatans.map(kat => (
                <option key={kat.id} value={kat.id}>
                  {kat.nama}
                </option>
              ))}
            </select>
          </div>
        )}

        {/* Sub Kegiatan (muncul jika jenis_level = sub_kegiatan) */}
        {formData.jenis_level === 'sub_kegiatan' && (
          <div>
            <label className="block text-sm font-medium text-gray-700">
              Sub Kegiatan <span className="text-red-500">*</span>
            </label>
            <select
              name="sub_kegiatan_id"
              value={formData.sub_kegiatan_id || ''}
              onChange={handleInputChange}
              className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
              disabled={!formData.kegiatan_id}
            >
              <option value="">
                {!formData.kegiatan_id ? '─ Pilih Kegiatan terlebih dahulu ─' : '─ Pilih Sub Kegiatan ─'}
              </option>
              {subkegiatans.map(skat => (
                <option key={skat.id} value={skat.id}>
                  {skat.nama}
                </option>
              ))}
            </select>
          </div>
        )}

        {/* Target Capaian */}
        <div>
          <label className="block text-sm font-medium text-gray-700">
            Target Capaian <span className="text-red-500">*</span>
          </label>
          <input
            type="number"
            name="target_capaian"
            value={formData.target_capaian}
            onChange={handleInputChange}
            className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
            step="0.01"
            min="0"
          />
        </div>

        {/* Satuan */}
        <div>
          <label className="block text-sm font-medium text-gray-700">
            Satuan <span className="text-red-500">*</span>
          </label>
          <input
            type="text"
            name="satuan"
            value={formData.satuan}
            onChange={handleInputChange}
            placeholder="e.g., orang, dokumen, %"
            className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
          />
        </div>

        {/* Pagu Anggaran */}
        <div>
          <label className="block text-sm font-medium text-gray-700">
            Pagu Anggaran (Rp) <span className="text-red-500">*</span>
          </label>
          <input
            type="number"
            name="pagu_anggaran"
            value={formData.pagu_anggaran}
            onChange={handleInputChange}
            className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
            step="1000"
            min="0"
          />
        </div>

        {/* Sifat Indikator */}
        <div>
          <label className="block text-sm font-medium text-gray-700">
            Sifat Indikator
          </label>
          <select
            name="sifat_indikator"
            value={formData.sifat_indikator}
            onChange={handleInputChange}
            className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
          >
            <option value="kumulatif">Kumulatif</option>
            <option value="non_kumulatif">Non-Kumulatif</option>
          </select>
        </div>
      </div>

      {/* Dasar Perubahan */}
      <div>
        <label className="block text-sm font-medium text-gray-700">
          Dasar Perubahan
        </label>
        <textarea
          name="dasar_perubahan"
          value={formData.dasar_perubahan}
          onChange={handleInputChange}
          rows={3}
          className="mt-1 w-full px-3 py-2 border border-gray-300 rounded-md"
          placeholder="Isi jika ada revisi/perubahan pagu"
        />
      </div>

      {/* Buttons */}
      <div className="flex gap-2 justify-end">
        <button
          type="button"
          className="px-4 py-2 text-gray-700 border border-gray-300 rounded-md hover:bg-gray-50"
        >
          BATAL
        </button>
        <button
          type="submit"
          disabled={createMutation.isPending}
          className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:bg-gray-400"
        >
          {createMutation.isPending ? 'Menyimpan...' : 'SIMPAN ✓'}
        </button>
      </div>
    </form>
  );
};

export default CreateKerangkaForm;
```

---

## 5️⃣ Setup dalam Routes

Update file: `src/pages/kerangka-kinerja/pages/CreatePage.tsx`

```typescript
import React from 'react';
import CreateKerangkaForm from '../components/CreateKerangkaForm';

const CreatePage: React.FC = () => {
  return (
    <div className="container mx-auto py-6">
      <h1 className="text-3xl font-bold mb-6">Buat Kerangka Kinerja</h1>
      <CreateKerangkaForm />
    </div>
  );
};

export default CreatePage;
```

---

## 6️⃣ Error Handling

Tambahkan di form component:

```typescript
// Handle 403 Forbidden
if (error.response?.status === 403) {
  toast.error(
    '❌ Anda tidak memiliki akses ke bidang ini. ' +
    'Silakan hubungi super admin untuk mendapatkan akses.'
  );
  // Redirect to home or kerangka list
  navigate('/kerangka-kinerja');
  return;
}

// Handle 422 Unprocessable Entity
if (error.response?.status === 422) {
  const errors = error.response.data.errors;
  Object.keys(errors).forEach(key => {
    toast.error(`${key}: ${errors[key][0]}`);
  });
  return;
}
```

---

## 7️⃣ Realisasi Kinerja Form

Realisasi juga perlu di-filter berdasarkan user's bidangs. Update `RealisasiKinerjaController`:

```php
// In RealisasiKinerjaController@store
public function store(Request $request): JsonResponse
{
    $user = auth()->user();
    
    // Get kerangka to check bidang
    $kerangka = KerangkaKinerja::find($request->input('kerangka_kinerja_id'));
    
    if (!$user->hasRole('super_admin')) {
        if (!$user->canAccessBidang($kerangka->bidang_id)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke kerangka kinerja ini',
            ], 403);
        }
    }
    
    // ... continue with store logic
}
```

---

## ✅ Checklist Frontend Implementation

- [ ] TypeScript types created (`src/types/user-bidang.ts`)
- [ ] API services created (`userBidangApi.ts`, updated `kerangkaKinerjaApi.ts`)
- [ ] Create Kerangka form component built
- [ ] Bidang field locked correctly
- [ ] Program dropdown auto-filters by bidang
- [ ] Kegiatan dropdown cascade works
- [ ] Sub Kegiatan dropdown cascade works
- [ ] Error handling 403 Forbidden
- [ ] Error handling 422 Validation
- [ ] Realisasi Kinerja form updated with authorization
- [ ] Testing with multiple users
- [ ] Testing authorization checks
- [ ] UI responsive and user-friendly

---

## 🎯 Testing Scenarios

### Scenario 1: User A (Bidang Perencanaan)
1. Login as User A
2. Create Kerangka → Bidang field shows "Bidang Perencanaan" (LOCKED)
3. Program dropdown only shows programs from Bidang Perencanaan
4. Submit form → Success
5. Try to access User B's kerangka → 403 error

### Scenario 2: User B (Bidang Keuangan, Monev)
1. Login as User B
2. Try to change bidang manually in form → Should use primary bidang
3. If secondary bidang, can select which bidang via dropdown
4. Create kerangka for Bidang Keuangan → Success
5. Create kerangka for Bidang Monev → Success

### Scenario 3: Super Admin
1. Login as Super Admin
2. Can see all kerangka kinerja
3. Can filter by bidang dropdown
4. Can create kerangka for any bidang
5. Can edit/delete any kerangka

---

## 📚 Reference Links

- Backend Documentation: `BACKEND_IMPLEMENTATION_USER_BIDANG_COMPLETE.md`
- Kerangka Kinerja Documentation: `KERANGKA_KINERJA_IMPLEMENTATION_GUIDE.md`
- User Bidang Documentation: `USER_BIDANG_KERANGKA_KINERJA_FLOW.md`

---

**Status: 📝 FRONTEND READY FOR IMPLEMENTATION**

*Last Updated: 2026-11-24*
