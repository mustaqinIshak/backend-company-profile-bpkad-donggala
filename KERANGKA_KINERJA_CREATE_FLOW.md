# 📋 Kerangka Kinerja - Create Flow dengan User Bidang Filtering

## 🎯 Overview

Dokumentasi lengkap untuk **membuat kerangka kinerja** dengan data master yang ter-filter berdasarkan **bidang user** yang login.

---

## 🔄 Alur Pembuatan Kerangka Kinerja

```
┌─────────────────────────────────────────────────────────────┐
│ User Login (Admin Bidang: Bidang 1, 2)                      │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
┌─────────────────────────────────────────────────────────────┐
│ Open "Create Kerangka Kinerja" Form                          │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
         ┌───────────────────────────────┐
         │ Bidang Field (Read-only)      │
         ├───────────────────────────────┤
         │ ✓ Auto-filled: Bidang 1       │ ← Primary bidang
         │   (gray, disabled)            │
         │                               │
         │ Or if multi-bidang:           │
         │ [ Bidang 1 ]  [Bidang 2 ]    │ ← Dropdown pilih
         └────────┬──────────────────────┘
                  │
                  ▼
     ┌────────────────────────────────┐
     │ API: Get Programs by Bidang    │
     │ GET /api/kerangka/programs     │
     │ ?bidang_id=1                   │
     └────┬──────────────────────────┘
          │ Response: Program list
          ▼
     ┌────────────────────────┐
     │ Program Dropdown       │
     │ [Pilih Program]        │
     │ - 01 Program A         │
     │ - 02 Program B         │
     └────────┬───────────────┘
              │ User select Program
              ▼
     ┌────────────────────────────────┐
     │ API: Get Kegiatan by Program   │
     │ GET /api/kerangka/kegiatan     │
     │ ?program_id=1                  │
     └────┬──────────────────────────┘
          │ Response: Kegiatan list
          ▼
     ┌────────────────────────┐
     │ Kegiatan Dropdown      │
     │ [Pilih Kegiatan]       │
     │ - 01 Kegiatan A        │
     │ - 02 Kegiatan B        │
     └────────┬───────────────┘
              │ User select Kegiatan
              ▼
     ┌────────────────────────────────┐
     │ API: Get Subkegiatan by Prog   │
     │ GET /api/kerangka/subkegiatan  │
     │ ?program_id=1                  │
     └────┬──────────────────────────┘
          │ Response: Subkegiatan list
          ▼
     ┌──────────────────────────┐
     │ Subkegiatan Dropdown     │
     │ [Pilih Subkegiatan]      │
     │ - 01 Subkegiatan A       │
     │ - 02 Subkegiatan B       │
     └────────┬─────────────────┘
              │ User select Subkegiatan
              ▼
     ┌────────────────────────┐
     │ Indikator (Pilih)      │
     │ [Multiple Select]      │
     │ ✓ Indikator 1          │
     │ ✓ Indikator 2          │
     └────────┬───────────────┘
              │
              ▼
        ┌────────────────┐
        │ SAVE/SUBMIT    │
        │ POST /api/     │
        │ kerangka-      │
        │ kinerja        │
        └────────────────┘
              │
              ▼
        ┌──────────────┐
        │ Validation   │
        │ in Backend   │
        └────────┬─────┘
                 │
        ┌────────▼─────────────┐
        │ User can access      │
        │ bidang_id?           │
        └────────┬──────┬──────┘
                 │      │
            YES  │      │ NO
                 ▼      ▼
            ┌────┐   ┌────────────┐
            │ ✓  │   │ 403 Forbidden
            │Save│   │ Reject      │
            └────┘   └────────────┘
```

---

## 🌐 API Endpoints untuk Kerangka Kinerja

### 1️⃣ GET /api/kerangka-kinerja/bidangs
**Get bidangs for current user**

```bash
# Request
GET /api/kerangka-kinerja/bidangs
Headers:
  Authorization: Bearer TOKEN
  Accept: application/json

# Response (User dengan 1 bidang - User Bidang)
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Bidang Perencanaan",
      "is_primary": true,
      "can_select": false  // ← Read-only, sudah ter-assign
    }
  ]
}

# Response (Super Admin atau user dengan 2+ bidang)
{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Bidang Perencanaan",
      "is_primary": true,
      "can_select": true  // ← User bisa select bidang lain
    },
    {
      "id": 2,
      "name": "Bidang Keuangan",
      "is_primary": false,
      "can_select": true
    }
  ]
}
```

---

### 2️⃣ GET /api/kerangka-kinerja/programs
**Get programs by bidang (filtered)**

```bash
# Request
GET /api/kerangka-kinerja/programs?bidang_id=1&search=strategis
Headers:
  Authorization: Bearer TOKEN

# Response
{
  "success": true,
  "data": [
    {
      "value": 1,
      "label": "01 - Program Strategis Nasional",
      "bidang_id": 1,
      "bidang_name": "Bidang Perencanaan"
    },
    {
      "value": 2,
      "label": "02 - Program Operasional",
      "bidang_id": 1,
      "bidang_name": "Bidang Perencanaan"
    }
  ]
}

# Note: Hanya program yang milik bidang user
```

---

### 3️⃣ GET /api/kerangka-kinerja/kegiatan
**Get kegiatan by program**

```bash
# Request
GET /api/kerangka-kinerja/kegiatan?program_id=1&search=
Headers:
  Authorization: Bearer TOKEN

# Response
{
  "success": true,
  "data": [
    {
      "value": 1,
      "label": "01 - Kegiatan Penyusunan Strategi",
      "program_id": 1,
      "bidang_id": 1
    },
    {
      "value": 2,
      "label": "02 - Kegiatan Monitoring",
      "program_id": 1,
      "bidang_id": 1
    }
  ]
}

# Note: Filter by program, cascade dari program filter
```

---

### 4️⃣ GET /api/kerangka-kinerja/subkegiatan
**Get subkegiatan by program**

```bash
# Request
GET /api/kerangka-kinerja/subkegiatan?program_id=1&search=
Headers:
  Authorization: Bearer TOKEN

# Response
{
  "success": true,
  "data": [
    {
      "value": 1,
      "label": "01 - Sub Kegiatan Analisis Situasi",
      "program_id": 1,
      "bidang_id": 1
    },
    {
      "value": 2,
      "label": "02 - Sub Kegiatan Perencanaan",
      "program_id": 1,
      "bidang_id": 1
    }
  ]
}

# Note: Filter by program, sama seperti kegiatan
```

---

### 5️⃣ GET /api/kerangka-kinerja/indikator
**Get all indikator (no filter)**

```bash
# Request
GET /api/kerangka-kinerja/indikator?search=jumlah
Headers:
  Authorization: Bearer TOKEN

# Response
{
  "success": true,
  "data": [
    {
      "value": 1,
      "label": "Jumlah laporan analisis",
      "satuan_id": 2
    },
    {
      "value": 2,
      "label": "Jumlah peserta",
      "satuan_id": 1
    }
  ]
}

# Note: Indikator bersifat universal, tidak ada filter bidang
```

---

### 6️⃣ POST /api/kerangka-kinerja
**Create Kerangka Kinerja**

```bash
# Request
POST /api/kerangka-kinerja
Headers:
  Authorization: Bearer TOKEN
  Content-Type: application/json

Body:
{
  "bidang_id": 1,
  "program_id": 1,
  "kegiatan_id": 1,
  "subkegiatan_id": 1,
  "target": "100",
  "satuan_id": 1,
  "indikators": [1, 2, 3]  // Multiple indikator
}

# Response (200 Created)
{
  "success": true,
  "message": "Kerangka kinerja berhasil dibuat",
  "data": {
    "id": 1,
    "bidang_id": 1,
    "bidang_name": "Bidang Perencanaan",
    "program_id": 1,
    "program_name": "01 - Program Strategis",
    "kegiatan_id": 1,
    "kegiatan_name": "01 - Kegiatan Penyusunan",
    "subkegiatan_id": 1,
    "subkegiatan_name": "01 - Sub Kegiatan Analisis",
    "target": "100",
    "satuan_id": 1,
    "satuan_name": "orang",
    "indikators": [
      { "id": 1, "name": "Jumlah laporan analisis" },
      { "id": 2, "name": "Jumlah peserta" },
      { "id": 3, "name": "Tingkat kepuasan" }
    ],
    "created_at": "2026-11-24T18:26:00Z"
  }
}

# Backend akan validate:
# 1. User.canAccessBidang(bidang_id)?  → 403 jika tidak
# 2. Program milik bidang terpilih?    → 400 jika tidak
# 3. Kegiatan milik program?           → 400 jika tidak
# 4. Subkegiatan milik program?        → 400 jika tidak
```

---

## 🔐 Authorization Flow

### Backend Validation (KerangkaKinerjaController)

```php
public function store(Request $request)
{
    $data = $request->validate([
        'bidang_id' => 'required|exists:bidangs,id',
        'program_id' => 'required|exists:programs,id',
        'kegiatan_id' => 'required|exists:kegiatans,id',
        'subkegiatan_id' => 'required|exists:subkegiatans,id',
        'target' => 'required|numeric|min:0',
        'satuan_id' => 'required|exists:satuans,id',
        'indikators' => 'required|array|min:1',
        'indikators.*' => 'exists:indikators,id',
    ]);

    $user = auth()->user();

    // 1. Check: User dapat access bidang ini?
    if (!$user->canAccessBidang($data['bidang_id'])) {
        return response()->json(['error' => 'Unauthorized'], 403);
    }

    // 2. Check: Program milik bidang terpilih?
    if (!Program::where('id', $data['program_id'])
                ->where('bidang_id', $data['bidang_id'])
                ->exists()) {
        return response()->json(['error' => 'Program tidak sesuai bidang'], 400);
    }

    // 3. Check: Kegiatan milik program?
    if (!Kegiatan::where('id', $data['kegiatan_id'])
               ->where('program_id', $data['program_id'])
               ->exists()) {
        return response()->json(['error' => 'Kegiatan tidak sesuai program'], 400);
    }

    // 4. Check: Subkegiatan milik program?
    if (!Subkegiatan::where('id', $data['subkegiatan_id'])
                   ->where('program_id', $data['program_id'])
                   ->exists()) {
        return response()->json(['error' => 'Subkegiatan tidak sesuai program'], 400);
    }

    // ✓ All validation passed, create kerangka
    $kerangka = KerangkaKinerja::create($data);
    $kerangka->indikators()->sync($data['indikators']);

    return response()->json($kerangka->load('indikators'), 201);
}
```

---

## 📱 Frontend Implementation

### 1. TypeScript Types

```typescript
interface KerangkaKinerjaForm {
  bidang_id: number | null;
  program_id: number | null;
  kegiatan_id: number | null;
  subkegiatan_id: number | null;
  target: string;
  satuan_id: number | null;
  indikators: number[];  // array of indikator IDs
}

interface SelectOption {
  value: number;
  label: string;
  bidang_id?: number;
  bidang_name?: string;
  program_id?: number;
}

interface BidangOption {
  id: number;
  name: string;
  is_primary: boolean;
  can_select: boolean;
}
```

---

### 2. React Component Example

```typescript
import React, { useState, useEffect } from 'react';
import axios from 'axios';

export function CreateKerangkaKinerja() {
  const [form, setForm] = useState<KerangkaKinerjaForm>({
    bidang_id: null,
    program_id: null,
    kegiatan_id: null,
    subkegiatan_id: null,
    target: '',
    satuan_id: null,
    indikators: [],
  });

  const [bidangs, setBidangs] = useState<BidangOption[]>([]);
  const [programs, setPrograms] = useState<SelectOption[]>([]);
  const [kegiatans, setKegiatans] = useState<SelectOption[]>([]);
  const [subkegiatans, setSubkegiatans] = useState<SelectOption[]>([]);
  const [indikators, setIndikators] = useState<SelectOption[]>([]);
  const [loading, setLoading] = useState(false);

  // Load bidangs on mount
  useEffect(() => {
    loadBidangs();
  }, []);

  // Load programs when bidang changes
  useEffect(() => {
    if (form.bidang_id) {
      loadPrograms(form.bidang_id);
    }
  }, [form.bidang_id]);

  // Load kegiatan when program changes
  useEffect(() => {
    if (form.program_id) {
      loadKegiatan(form.program_id);
    }
  }, [form.program_id]);

  // Load subkegiatan when program changes
  useEffect(() => {
    if (form.program_id) {
      loadSubkegiatan(form.program_id);
    }
  }, [form.program_id]);

  // Load indikators on mount
  useEffect(() => {
    loadIndikators();
  }, []);

  const loadBidangs = async () => {
    try {
      const response = await axios.get('/api/kerangka-kinerja/bidangs');
      setBidangs(response.data.data);
      
      // Auto-select primary bidang if only one available
      if (response.data.data.length === 1) {
        setForm(prev => ({ ...prev, bidang_id: response.data.data[0].id }));
      }
    } catch (error) {
      console.error('Error loading bidangs:', error);
    }
  };

  const loadPrograms = async (bidang_id: number) => {
    try {
      setLoading(true);
      const response = await axios.get('/api/kerangka-kinerja/programs', {
        params: { bidang_id }
      });
      setPrograms(response.data.data);
      setForm(prev => ({ ...prev, program_id: null })); // Reset
    } finally {
      setLoading(false);
    }
  };

  const loadKegiatan = async (program_id: number) => {
    try {
      const response = await axios.get('/api/kerangka-kinerja/kegiatan', {
        params: { program_id }
      });
      setKegiatans(response.data.data);
      setForm(prev => ({ ...prev, kegiatan_id: null })); // Reset
    } catch (error) {
      console.error('Error loading kegiatan:', error);
    }
  };

  const loadSubkegiatan = async (program_id: number) => {
    try {
      const response = await axios.get('/api/kerangka-kinerja/subkegiatan', {
        params: { program_id }
      });
      setSubkegiatans(response.data.data);
      setForm(prev => ({ ...prev, subkegiatan_id: null })); // Reset
    } catch (error) {
      console.error('Error loading subkegiatan:', error);
    }
  };

  const loadIndikators = async () => {
    try {
      const response = await axios.get('/api/kerangka-kinerja/indikator');
      setIndikators(response.data.data);
    } catch (error) {
      console.error('Error loading indikators:', error);
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    try {
      setLoading(true);
      const response = await axios.post('/api/kerangka-kinerja', form);
      
      alert('Kerangka kinerja berhasil dibuat!');
      // Reset form or redirect
      setForm({
        bidang_id: null,
        program_id: null,
        kegiatan_id: null,
        subkegiatan_id: null,
        target: '',
        satuan_id: null,
        indikators: [],
      });
    } catch (error) {
      if (error.response?.status === 403) {
        alert('Anda tidak memiliki akses ke bidang ini');
      } else {
        alert('Error: ' + (error.response?.data?.message || error.message));
      }
    } finally {
      setLoading(false);
    }
  };

  const primaryBidang = bidangs.find(b => b.is_primary);
  const canSelectMultipleBidangs = bidangs.length > 1;

  return (
    <form onSubmit={handleSubmit} className="kerangka-form">
      <h2>Buat Kerangka Kinerja</h2>

      {/* Bidang Field */}
      <div className="form-group">
        <label>Bidang *</label>
        {canSelectMultipleBidangs ? (
          <select
            value={form.bidang_id || ''}
            onChange={(e) => setForm({ ...form, bidang_id: parseInt(e.target.value) })}
            disabled={loading}
          >
            <option value="">Pilih Bidang</option>
            {bidangs.map(b => (
              <option key={b.id} value={b.id}>
                {b.name} {b.is_primary ? '(Primary)' : ''}
              </option>
            ))}
          </select>
        ) : (
          <input
            type="text"
            value={primaryBidang?.name || ''}
            disabled
            style={{ backgroundColor: '#f0f0f0' }}
          />
        )}
      </div>

      {/* Program Field */}
      <div className="form-group">
        <label>Program *</label>
        <select
          value={form.program_id || ''}
          onChange={(e) => setForm({ ...form, program_id: parseInt(e.target.value) })}
          disabled={!form.bidang_id || loading}
        >
          <option value="">Pilih Program</option>
          {programs.map(p => (
            <option key={p.value} value={p.value}>{p.label}</option>
          ))}
        </select>
      </div>

      {/* Kegiatan Field */}
      <div className="form-group">
        <label>Kegiatan *</label>
        <select
          value={form.kegiatan_id || ''}
          onChange={(e) => setForm({ ...form, kegiatan_id: parseInt(e.target.value) })}
          disabled={!form.program_id || loading}
        >
          <option value="">Pilih Kegiatan</option>
          {kegiatans.map(k => (
            <option key={k.value} value={k.value}>{k.label}</option>
          ))}
        </select>
      </div>

      {/* Subkegiatan Field */}
      <div className="form-group">
        <label>Subkegiatan *</label>
        <select
          value={form.subkegiatan_id || ''}
          onChange={(e) => setForm({ ...form, subkegiatan_id: parseInt(e.target.value) })}
          disabled={!form.program_id || loading}
        >
          <option value="">Pilih Subkegiatan</option>
          {subkegiatans.map(s => (
            <option key={s.value} value={s.value}>{s.label}</option>
          ))}
        </select>
      </div>

      {/* Target & Satuan */}
      <div className="form-row">
        <div className="form-group">
          <label>Target *</label>
          <input
            type="number"
            value={form.target}
            onChange={(e) => setForm({ ...form, target: e.target.value })}
            min="0"
          />
        </div>

        <div className="form-group">
          <label>Satuan *</label>
          <select
            value={form.satuan_id || ''}
            onChange={(e) => setForm({ ...form, satuan_id: parseInt(e.target.value) })}
          >
            <option value="">Pilih Satuan</option>
            <option value="1">Orang</option>
            <option value="2">Dokumen</option>
            <option value="3">%</option>
          </select>
        </div>
      </div>

      {/* Indikators (Multi-select) */}
      <div className="form-group">
        <label>Indikator *</label>
        <div className="indikator-list">
          {indikators.map(ind => (
            <label key={ind.value} className="checkbox">
              <input
                type="checkbox"
                checked={form.indikators.includes(ind.value)}
                onChange={(e) => {
                  if (e.target.checked) {
                    setForm(prev => ({
                      ...prev,
                      indikators: [...prev.indikators, ind.value]
                    }));
                  } else {
                    setForm(prev => ({
                      ...prev,
                      indikators: prev.indikators.filter(id => id !== ind.value)
                    }));
                  }
                }}
              />
              <span>{ind.label}</span>
            </label>
          ))}
        </div>
      </div>

      {/* Submit Button */}
      <button type="submit" disabled={loading} className="btn-submit">
        {loading ? 'Loading...' : 'Buat Kerangka Kinerja'}
      </button>
    </form>
  );
}
```

---

## 🛠️ Implementation Checklist

Backend:
- [ ] Create/Update endpoint: `GET /api/kerangka-kinerja/bidangs`
- [ ] Create/Update endpoint: `GET /api/kerangka-kinerja/programs`
- [ ] Create/Update endpoint: `GET /api/kerangka-kinerja/kegiatan`
- [ ] Create/Update endpoint: `GET /api/kerangka-kinerja/subkegiatan`
- [ ] Create/Update endpoint: `GET /api/kerangka-kinerja/indikator`
- [ ] Update: `POST /api/kerangka-kinerja` with validation
- [ ] Add authorization checks in controller

Frontend:
- [ ] Create TypeScript interfaces
- [ ] Create React component
- [ ] Implement cascade dropdown logic
- [ ] Add form validation
- [ ] Handle loading/error states
- [ ] Test with Postman first

---

## 📊 Data Relationships

```
User (id, name, email)
  │
  └─→ UserBidang (user_id, bidang_id, is_primary)
      │
      └─→ Bidang (id, name)
          │
          └─→ Program (id, name, bidang_id)
              │
              ├─→ Kegiatan (id, name, program_id)
              │
              └─→ Subkegiatan (id, name, program_id)
                  │
                  └─→ Indikator (many-to-many via kerangka_indikator)
```

---

## 🔒 Security Checks

1. **User Authentication**
   - All endpoints require Bearer token
   - 401 Unauthorized if no valid token

2. **User Authorization**
   - User hanya bisa akses bidang yang di-assign
   - 403 Forbidden jika coba akses bidang lain

3. **Data Validation**
   - Program harus milik bidang terpilih
   - Kegiatan harus milik program terpilih
   - Subkegiatan harus milik program terpilih
   - 400 Bad Request jika validation gagal

---

## 📚 Reference Files

- `SelectSearchDropdownController.php` - Existing endpoints
- `KerangkaKinerjaController.php` - Create/update/delete logic
- `SELECTDROPDOWN_BIDANG_FILTERING.md` - Master data filtering guide
- `ADMIN_CONTROLLER_USER_BIDANG.md` - User bidang data structure

---

**Documentation Status: DRAFT - Ready for Implementation** 📝

