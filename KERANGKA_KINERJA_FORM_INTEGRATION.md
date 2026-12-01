# 🔗 Kerangka Kinerja Form - Integration Guide

## 📝 Overview
Panduan lengkap untuk mengintegrasikan bidang user dari login response ke dalam Kerangka Kinerja creation form.

---

## 🎯 Alur Komplet

```
1. User Login
   └─ GET user.bidangs dari login response
   
2. User Navigate ke Kerangka Kinerja Form
   └─ Check user.bidang_count
   
3. If bidang_count == 1
   └─ Auto-select bidang
   └─ Disable field (read-only)
   
4. If bidang_count > 1
   └─ Show dropdown
   └─ User select bidang
   
5. User Select Program
   └─ GET /api/kerangka-kinerja/programs?bidang_id=X
   
6. User Select Kegiatan & Subkegiatan
   └─ GET /api/kerangka-kinerja/kegiatan?program_id=X
   └─ GET /api/kerangka-kinerja/subkegiatan?program_id=X
   
7. User Select Indikator
   └─ GET /api/kerangka-kinerja/indikator
   
8. User Submit
   └─ POST /api/kerangka-kinerja
   └─ Backend validate user.canAccessBidang(bidang_id)
```

---

## 💻 React Component Example

### 1. Setup Auth Store (Zustand/Redux)
```typescript
// store/authStore.ts
import create from 'zustand';

interface Bidang {
  id: number;
  name: string;
  is_primary: boolean;
}

interface User {
  id: number;
  name: string;
  email: string;
  roles: Role[];
  bidangs: Bidang[];
  primary_bidang: { id: number; name: string } | null;
  bidang_count: number;
  permissions: string[];
}

interface AuthStore {
  user: User | null;
  token: string | null;
  login: (email: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  setUser: (user: User) => void;
}

export const useAuthStore = create<AuthStore>((set) => ({
  user: null,
  token: null,
  
  login: async (email: string, password: string) => {
    const response = await axios.post('/api/login', { email, password });
    const { admin } = response.data.data;
    
    // 🆕 Now have bidangs info!
    set({
      user: admin,
      token: response.data.token,
    });
  },
  
  logout: async () => {
    await axios.post('/api/logout');
    set({ user: null, token: null });
  },
  
  setUser: (user: User) => set({ user }),
}));
```

### 2. Create Kerangka Kinerja Form Component
```typescript
// components/KerangkaKinerjaForm.tsx
import { useEffect, useState } from 'react';
import axios from 'axios';
import { useAuthStore } from '../store/authStore';

interface SelectOption {
  id: number;
  name: string;
}

interface FormData {
  bidang_id: number | null;
  program_id: number | null;
  kegiatan_id: number | null;
  subkegiatan_id: number | null;
  target: string;
  satuan_id: number | null;
  indikators: number[];
}

export const KerangkaKinerjaForm = () => {
  const { user } = useAuthStore();
  
  // Form state
  const [formData, setFormData] = useState<FormData>({
    bidang_id: null,
    program_id: null,
    kegiatan_id: null,
    subkegiatan_id: null,
    target: '',
    satuan_id: null,
    indikators: [],
  });
  
  // Dropdown options
  const [programs, setPrograms] = useState<SelectOption[]>([]);
  const [kegiatan, setKegiatan] = useState<SelectOption[]>([]);
  const [subkegiatan, setSubkegiatan] = useState<SelectOption[]>([]);
  const [indikators, setIndikators] = useState<SelectOption[]>([]);
  
  // Loading states
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  // ========================================
  // 1. INIT: Auto-select single bidang
  // ========================================
  useEffect(() => {
    if (!user) return;
    
    if (user.bidang_count === 1) {
      // Single bidang: auto-select primary
      setFormData(prev => ({
        ...prev,
        bidang_id: user.primary_bidang?.id || null,
      }));
    }
  }, [user]);

  // ========================================
  // 2. LOAD: Programs saat bidang berubah
  // ========================================
  useEffect(() => {
    if (!formData.bidang_id) {
      setPrograms([]);
      setFormData(prev => ({
        ...prev,
        program_id: null,
        kegiatan_id: null,
        subkegiatan_id: null,
      }));
      return;
    }

    const fetchPrograms = async () => {
      try {
        setLoading(true);
        const response = await axios.get('/api/kerangka-kinerja/programs', {
          params: { bidang_id: formData.bidang_id },
        });
        setPrograms(response.data.data);
        setError(null);
      } catch (err: any) {
        if (err.response?.status === 403) {
          setError('Anda tidak memiliki akses ke bidang ini');
        } else {
          setError('Gagal load programs');
        }
        setPrograms([]);
      } finally {
        setLoading(false);
      }
    };

    fetchPrograms();
  }, [formData.bidang_id]);

  // ========================================
  // 3. LOAD: Kegiatan & Subkegiatan saat program berubah
  // ========================================
  useEffect(() => {
    if (!formData.program_id) {
      setKegiatan([]);
      setSubkegiatan([]);
      setFormData(prev => ({
        ...prev,
        kegiatan_id: null,
        subkegiatan_id: null,
      }));
      return;
    }

    const fetchData = async () => {
      try {
        setLoading(true);
        
        // Fetch both kegiatan & subkegiatan in parallel
        const [kegiatanRes, subkegiatanRes, indikatorRes] = await Promise.all([
          axios.get('/api/kerangka-kinerja/kegiatan', {
            params: { program_id: formData.program_id },
          }),
          axios.get('/api/kerangka-kinerja/subkegiatan', {
            params: { program_id: formData.program_id },
          }),
          axios.get('/api/kerangka-kinerja/indikator'),
        ]);
        
        setKegiatan(kegiatanRes.data.data);
        setSubkegiatan(subkegiatanRes.data.data);
        setIndikators(indikatorRes.data.data);
        setError(null);
      } catch (err) {
        setError('Gagal load data');
        setKegiatan([]);
        setSubkegiatan([]);
      } finally {
        setLoading(false);
      }
    };

    fetchData();
  }, [formData.program_id]);

  // ========================================
  // 4. SUBMIT: Create Kerangka Kinerja
  // ========================================
  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    
    if (!formData.bidang_id) {
      setError('Bidang harus dipilih');
      return;
    }
    
    if (!formData.program_id) {
      setError('Program harus dipilih');
      return;
    }

    try {
      setLoading(true);
      await axios.post('/api/kerangka-kinerja', formData);
      
      // Reset form
      setFormData({
        bidang_id: user?.primary_bidang?.id || null,
        program_id: null,
        kegiatan_id: null,
        subkegiatan_id: null,
        target: '',
        satuan_id: null,
        indikators: [],
      });
      
      alert('Kerangka Kinerja berhasil dibuat');
    } catch (err: any) {
      if (err.response?.status === 403) {
        setError('Anda tidak memiliki akses untuk membuat kerangka ini');
      } else if (err.response?.status === 400) {
        setError(err.response.data.message || 'Validasi form gagal');
      } else {
        setError('Gagal membuat kerangka kinerja');
      }
    } finally {
      setLoading(false);
    }
  };

  if (!user) {
    return <div>Silakan login terlebih dahulu</div>;
  }

  // ========================================
  // RENDER: Form
  // ========================================
  return (
    <form onSubmit={handleSubmit} className="kerangka-form">
      <h2>Buat Kerangka Kinerja</h2>

      {error && <div className="alert alert-danger">{error}</div>}

      {/* ===== BIDANG FIELD ===== */}
      <div className="form-group">
        <label>Bidang *</label>
        
        {user.bidang_count === 1 ? (
          // Single bidang: Read-only
          <input
            type="text"
            value={user.bidangs[0]?.name || ''}
            disabled
            className="form-control"
            style={{ backgroundColor: '#f5f5f5', cursor: 'not-allowed' }}
          />
        ) : user.bidang_count > 1 ? (
          // Multi bidang: Dropdown
          <select
            value={formData.bidang_id || ''}
            onChange={(e) => setFormData({ 
              ...formData, 
              bidang_id: e.target.value ? parseInt(e.target.value) : null,
            })}
            className="form-control"
            required
          >
            <option value="">-- Pilih Bidang --</option>
            {user.bidangs.map(b => (
              <option key={b.id} value={b.id}>
                {b.name}
                {b.is_primary ? ' (Primary)' : ''}
              </option>
            ))}
          </select>
        ) : (
          // No bidang: Disabled
          <div className="alert alert-warning">
            ⚠️ Anda belum memiliki akses ke bidang apapun.
            Hubungi admin untuk assign bidang.
          </div>
        )}
      </div>

      {/* ===== PROGRAM FIELD ===== */}
      <div className="form-group">
        <label>Program *</label>
        <select
          value={formData.program_id || ''}
          onChange={(e) => setFormData({ 
            ...formData, 
            program_id: e.target.value ? parseInt(e.target.value) : null,
          })}
          className="form-control"
          required
          disabled={!formData.bidang_id || loading}
        >
          <option value="">-- Pilih Program --</option>
          {programs.map(p => (
            <option key={p.id} value={p.id}>{p.name}</option>
          ))}
        </select>
      </div>

      {/* ===== KEGIATAN FIELD ===== */}
      <div className="form-group">
        <label>Kegiatan *</label>
        <select
          value={formData.kegiatan_id || ''}
          onChange={(e) => setFormData({ 
            ...formData, 
            kegiatan_id: e.target.value ? parseInt(e.target.value) : null,
          })}
          className="form-control"
          required
          disabled={!formData.program_id || loading}
        >
          <option value="">-- Pilih Kegiatan --</option>
          {kegiatan.map(k => (
            <option key={k.id} value={k.id}>{k.name}</option>
          ))}
        </select>
      </div>

      {/* ===== SUBKEGIATAN FIELD ===== */}
      <div className="form-group">
        <label>Sub Kegiatan *</label>
        <select
          value={formData.subkegiatan_id || ''}
          onChange={(e) => setFormData({ 
            ...formData, 
            subkegiatan_id: e.target.value ? parseInt(e.target.value) : null,
          })}
          className="form-control"
          required
          disabled={!formData.program_id || loading}
        >
          <option value="">-- Pilih Sub Kegiatan --</option>
          {subkegiatan.map(sk => (
            <option key={sk.id} value={sk.id}>{sk.name}</option>
          ))}
        </select>
      </div>

      {/* ===== TARGET FIELD ===== */}
      <div className="form-group">
        <label>Target *</label>
        <input
          type="text"
          value={formData.target}
          onChange={(e) => setFormData({ ...formData, target: e.target.value })}
          className="form-control"
          required
        />
      </div>

      {/* ===== INDIKATOR FIELD ===== */}
      <div className="form-group">
        <label>Indikator *</label>
        <div className="indikator-list">
          {indikators.map(ind => (
            <label key={ind.id} className="checkbox">
              <input
                type="checkbox"
                checked={formData.indikators.includes(ind.id)}
                onChange={(e) => {
                  if (e.target.checked) {
                    setFormData({
                      ...formData,
                      indikators: [...formData.indikators, ind.id],
                    });
                  } else {
                    setFormData({
                      ...formData,
                      indikators: formData.indikators.filter(i => i !== ind.id),
                    });
                  }
                }}
              />
              {ind.name}
            </label>
          ))}
        </div>
      </div>

      {/* ===== SUBMIT BUTTON ===== */}
      <button
        type="submit"
        disabled={loading || user.bidang_count === 0}
        className="btn btn-primary"
      >
        {loading ? 'Loading...' : 'Buat Kerangka Kinerja'}
      </button>
    </form>
  );
};
```

---

## 🔄 Step-by-Step Implementation

### Step 1: Update Auth Store
✅ Add bidangs, primary_bidang, bidang_count to User interface  
✅ Store user info saat login

### Step 2: Create Form Component
✅ Import useAuthStore  
✅ Initialize form with auto-select for single bidang  
✅ Render conditional bidang field (read-only vs dropdown)

### Step 3: Implement Cascade Logic
✅ useEffect untuk load programs saat bidang berubah  
✅ useEffect untuk load kegiatan & subkegiatan saat program berubah  
✅ useEffect untuk load all indikators

### Step 4: Handle Form Submission
✅ Validate all required fields  
✅ POST to /api/kerangka-kinerja  
✅ Handle 403 Forbidden error  
✅ Reset form after success

### Step 5: Error Handling
✅ Display error messages  
✅ Disable form jika no bidang  
✅ Disable dropdowns saat loading  
✅ Show loading state

---

## 🧪 Testing Checklist

| Test Case | Expected | Status |
|-----------|----------|--------|
| Single bidang user opens form | Bidang auto-selected & disabled | ⬜ |
| Multi bidang user opens form | Bidang dropdown shown | ⬜ |
| Select bidang | Programs loaded for that bidang | ⬜ |
| Select program | Kegiatan & Subkegiatan loaded | ⬜ |
| Try unauthorized bidang | 403 error shown, form disabled | ⬜ |
| Submit valid form | Kerangka created, form reset | ⬜ |
| Submit invalid form | Validation error shown | ⬜ |

---

## 🔐 Security Reminders

✅ Always validate bidang_id on backend with `user->canAccessBidang()`  
✅ 403 Forbidden if user tries unauthorized access  
✅ Frontend filters based on user.bidangs  
✅ Backend validates all foreign keys on create

---

**Last Updated:** 2026-11-24  
**Status:** 📋 Ready for Implementation
