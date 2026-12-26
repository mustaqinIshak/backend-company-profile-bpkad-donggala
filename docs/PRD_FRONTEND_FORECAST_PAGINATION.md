# PRD — Integrasi Forecast Pagination & Perbaikan Forecast di Frontend (React + Vite + TypeScript)

## 1. Informasi Dokumen

| Item | Nilai |
|---|---|
| Tanggal | 26 Desember 2026 |
| Repositori target | Repositori frontend React + Vite + TypeScript (SPA) |
| Backend acuan | `backend-company-profile-bpkad-donggala` (Laravel) |
| Endpoint baru backend | `GET /api/dashboard/forecast-paginated` |
| Status | Siap dieksekusi |
| Target eksekutor | Junior programmer / AI coding agent |
| Estimasi | 1–2 jam |
| Cakupan | Frontend saja (React, TypeScript, Tailwind, React Query / Axios yang sudah ada) |
| Perubahan backend | Tidak ada (backend sudah selesai; pastikan sudah ter-deploy) |

Dokumen ini adalah sumber kebenaran untuk implementasi frontend. Eksekutor **tidak boleh** menambah atau mengubah perilaku di luar yang tertulis di sini tanpa persetujuan reviewer.

### Referensi backend (sudah diterapkan)

Perubahan backend yang menjadi kontrak PRD ini:

1. `app/Services/ForecastingService.php`
   - Perbaikan rumus forecast `non_kumulatif` (tidak lagi selalu 0 saat realisasi kosong/bernilai 0).
   - Proyeksi TW3/TW4 memakai nilai TW aktual bila ada; jika belum ada realisasi bernilai > 0, memakai proyeksi linear dari target (TW3 = 75% target, TW4 = 100% target).
   - `calculateAggregateStats()` sekarang mengembalikan `perlu_perhatian_count` dan `berisiko_count`.
2. `app/Services/DashboardMonitoringService.php`
   - `transformForecastData()` untuk `non_kumulatif`: `realisasi_kinerja_hingga_tw2` memakai nilai TW terakhir (TW2, fallback TW1), bukan penjumlahan TW1 + TW2.
   - Method baru `getForecastPaginated()` (query pagination, filter, summary seluruh data terfilter).
3. `app/Http/Controllers/Api/DashboardController.php`
   - Action baru `forecastPaginated()`.
4. `routes/api.php`
   - Route baru `GET /api/dashboard/forecast-paginated` di dalam group `auth:sanctum` + permission `view_dashboard_analytics`.

> **PENTING:** Repositori backend ini hanya berisi hasil build SPA di `public/spa/assets/index-D8CpnzFm.js`. **JANGAN mengedit file minified tersebut.** Semua perubahan dikerjakan di source repo frontend React + Vite + TypeScript, lalu build/deploy dengan alur yang sudah ada.

---

## 2. Latar Belakang & Masalah

### Kondisi frontend saat ini

Halaman Dashboard Kinerja saat ini mengambil seluruh data dashboard lewat satu request:

```http
GET /api/dashboard/complete?tahun=2026&bidang_id=...
```

Response-nya berisi `ringkasan` dan `forecast.data` (seluruh `KerangkaKinerja`, di server contoh ada 73 baris). Frontend lalu:

1. Menghitung kartu **"Ringkasan Status Risiko"** langsung dari `forecast.data` (menghitung `On Track`, `Perlu Perhatian`, `Berisiko Tidak Tercapai` dari seluruh array).
2. Merender seluruh `forecast.data` di tabel **"Detail Proyeksi Capaian TW 3-4"** tanpa pagination.

Selain itu, sebelumnya rumus forecast `non_kumulatif` di backend salah/terbatas sehingga baris non-kumulatif yang belum punya realisasi selalu tampil `0%`. Backend sudah memperbaiki rumus dan menambahkan endpoint pagination.

### Masalah yang harus diselesaikan di frontend

1. Tabel forecast merender semua baris sekaligus. Dengan puluhan/ratusan kerangka, DOM dan perhitungan summary menjadi berat.
2. Kartu ringkasan risiko dihitung dari data yang dimuat; setelah pagination, menghitung dari `data` halaman aktif akan **salah** (hanya menghitung 10 baris, bukan total).
3. Frontend perlu memanfaatkan endpoint `GET /api/dashboard/forecast-paginated` yang mendukung `page`, `per_page`, `search`, dan `sifat_indikator`.
4. Frontend perlu bisa meminta jumlah data per request (`per_page`) dan menampilkan kontrol pagination.

### Tujuan

- Tabel forecast memakai endpoint paginated, menampilkan hanya data halaman aktif.
- Pengguna bisa memilih `per_page` (10/25/50/100), pindah halaman, mencari, dan memfilter sifat indikator.
- Kartu "Ringkasan Status Risiko" memakai `summary` dari backend (agregat seluruh data terfilter, bukan hanya halaman aktif).
- Halaman Dashboard tetap memuat `ringkasan` (KPI, tren, perbandingan bidang, realisasi menunggu verifikasi) seperti sebelumnya.
- Endpoint lama `/api/dashboard/complete` tetap kompatibel dan tidak diubah.

---

## 3. Kontrak API Backend (Tidak Boleh Diubah)

### 3.1 Endpoint baru: paginated forecast

```http
GET /api/dashboard/forecast-paginated
```

Auth: cookie session Sanctum (request wajib lewat HTTP client yang sudah memakai `withCredentials: true`). Permission: `view_dashboard_analytics`.

#### Query parameters

| Parameter | Tipe | Wajib | Default | Keterangan |
|---|---|---|---|---|
| `tahun` | integer | tidak (disarankan selalu dikirim) | tahun berjalan server | Tahun anggaran |
| `bidang_id` | integer | tidak | semua bidang | Filter bidang; **jangan kirim** jika "Semua Bidang" |
| `page` | integer | tidak | `1` | Halaman, minimal 1 |
| `per_page` | integer | tidak | `10` | Jumlah data per halaman, rentang 1–100 (backend clamp) |
| `search` | string | tidak | - | Cari nama indikator / program / kegiatan / sub kegiatan. Kirim hanya jika tidak kosong |
| `sifat_indikator` | string enum | tidak | semua | `kumulatif` atau `non_kumulatif`. Kirim hanya jika dipilih |

Contoh request:

```http
GET /api/dashboard/forecast-paginated?tahun=2026&page=1&per_page=10
GET /api/dashboard/forecast-paginated?tahun=2026&bidang_id=3&page=2&per_page=25&search=persentase&sifat_indikator=non_kumulatif
```

#### Response sukses (HTTP 200)

```json
{
  "success": true,
  "data": [
    {
      "kerangka_id": 12,
      "kerangka_nama": "Persentase Kepatuhan Pengelolaan Keuangan",
      "sifat_indikator": "non_kumulatif",
      "target_capaian": "100",
      "pagu_akhir": "1000",
      "realisasi_kinerja_hingga_tw2": "20",
      "avg_capaian_per_tw": "10",
      "proyeksi_capaian_tw3": "30",
      "proyeksi_capaian_tw4": "40",
      "capaian_projected_pct": "40%",
      "realisasi_anggaran_hingga_tw2": "300",
      "burn_rate": "60",
      "proyeksi_anggaran_tw3": "450",
      "proyeksi_anggaran_tw4": "600",
      "serapan_projected_pct": "60%",
      "risk_status": "Perlu Perhatian",
      "risk_color": "yellow",
      "tahun_anggaran": 2026
    }
  ],
  "pagination": {
    "current_page": 1,
    "per_page": 10,
    "total": 73,
    "last_page": 8,
    "from": 1,
    "to": 10,
    "has_more_pages": true
  },
  "summary": {
    "total_kerangka": 73,
    "on_track_count": 3,
    "on_track_percentage": 4.11,
    "perlu_perhatian_count": 70,
    "berisiko_count": 0,
    "avg_kinerja_projection": 24.58,
    "avg_anggaran_projection_percentage": 3192644821.64
  },
  "tahun_anggaran": 2026,
  "bidang_id": null
}
```

> Nilai contoh di atas ilustratif; angka aktual mengikuti data server.

#### Catatan kontrak penting

1. **Hampir semua field item bertipe string**, termasuk `target_capaian`, `realisasi_kinerja_hingga_tw2`, `proyeksi_capaian_tw4`, dan `pagu_akhir`. Jangan memanggil method angka langsung pada string; jika butuh angka gunakan `Number(...)`/`parseFloat(...)`. Untuk tabel saat ini cukup render apa adanya.
2. `capaian_projected_pct` dan `serapan_projected_pct` **sudah berakhiran `%`** (contoh `"40%"`). Jangan menambahkan `%` lagi saat render.
3. `pagination.from` dan `pagination.to` bisa bernilai `null` saat `total = 0`.
4. **`summary` bisa berupa array kosong `[]`** (bukan objek) ketika tidak ada data sama sekali, karena backend mengembalikan `[]` untuk statistik kosong. Frontend wajib menormalkannya menjadi objek dengan nilai 0 (lihat R2).
5. `summary` dihitung dari **seluruh data yang cocok dengan filter**, bukan hanya halaman aktif. `summary.total_kerangka` akan sama dengan `pagination.total` untuk filter yang sama.
6. `berisiko_count` tetap disediakan backend; tampilkan nilainya apa adanya, jangan hitung ulang di frontend.
7. Urutan data sudah ditentukan backend (`jenis_level`, lalu `id`). Jangan mengurutkan ulang di frontend.
8. `search` hanya mencari nama indikator/program/kegiatan/sub kegiatan. Jangan mengklaim pencarian berdasarkan ID/kode.
9. `avg_anggaran_projection_percentage` adalah field lama backend dengan nama menyesatkan (nilainya rata-rata proyeksi anggaran, bukan persen). **Jangan menampilkannya di UI pada PR ini.**

#### Response error

```json
{
  "success": false,
  "message": "Pesan error"
}
```

Status yang mungkin: `401` (belum login), `403` (tanpa permission `view_dashboard_analytics`), `500` (error server). Tangani `401/403` dengan mekanisme interceptor yang sudah ada; untuk `500`/network error tampilkan error state di section forecast (lihat R6).

### 3.2 Endpoint ringkasan (sudah ada)

```http
GET /api/dashboard/ringkasan-kinerja?tahun={tahun}&bidang_id={bidang_id}
```

Response:

```json
{
  "success": true,
  "data": {
    "tahun_anggaran": 2026,
    "bidang_id": null,
    "kpi_cards": [],
    "trend_per_triwulan": [],
    "perbandingan_bidang": [],
    "realisasi_menunggu_verifikasi": [],
    "generated_at": "2026-12-26T00:00:00+00:00"
  }
}
```

Objek pada `data` ini **identik dengan objek `ringkasan`** yang selama ini diterima dari `/api/dashboard/complete`. Semua komponen ringkasan non-forecast (KPI cards, tren, perbandingan bidang, realisasi menunggu verifikasi) tidak boleh diubah tampilannya.

### 3.3 Endpoint lama (tetap ada, tidak diubah)

| Endpoint | Status | Keterangan |
|---|---|---|
| `GET /api/dashboard/complete` | Tetap kompatibel | Mengembalikan `ringkasan` + seluruh `forecast.data`. **Tidak boleh dipakai lagi oleh halaman Dashboard setelah PR ini.** |
| `GET /api/dashboard/forecast` | Tetap | Forecast report lengkap (tanpa transform UI) |
| `GET /api/dashboard/forecast/{kerangkaKinerjaId}` | Tetap | Forecast satu kerangka |
| `GET /api/dashboard/ringkasan-kinerja` | Tetap | Dipakai halaman Dashboard untuk ringkasan |

---

## 4. Ruang Lingkup

### In scope

- Menambah tipe TypeScript untuk response paginated forecast.
- Menambah fungsi API client untuk `GET /api/dashboard/forecast-paginated` dan `GET /api/dashboard/ringkasan-kinerja`.
- Menambah hook React Query `useForecastPaginated` (dan hook ringkasan jika belum ada), termasuk normalisasi `summary` kosong.
- Mengubah halaman Dashboard agar memanggil dua endpoint (ringkasan + forecast paginated) dan **tidak lagi** memanggil `/api/dashboard/complete`.
- Mengubah komponen "Ringkasan Status Risiko" agar memakai `summary` backend.
- Menambahkan toolbar filter (search debounce 400 ms, filter sifat indikator, pilihan `per_page`) dan kontrol pagination pada section forecast.
- Menangani state loading, error, empty, dan edge case halaman di luar `last_page`.
- Verifikasi build/typecheck dan pengujian manual sesuai Bagian 9.

### Out of scope (JANGAN dikerjakan)

- Tidak mengubah backend, route backend, middleware, atau rumus forecast.
- Tidak mengedit `public/spa/assets/index-D8CpnzFm.js`, `index.html`, atau aset build minified lainnya di repo backend.
- Tidak mengubah tampilan/kolom tabel forecast yang sudah ada (kolom tetap: Indikator + sifat, Target, Realisasi s/d TW2, Proyeksi TW4, % Proyeksi, Status). Jangan menambah kolom TW3/anggaran/detail baru.
- Tidak mengubah komponen ringkasan non-forecast (KPI cards, grafik tren, perbandingan bidang, realisasi menunggu verifikasi).
- Tidak mengubah endpoint/hook lama yang masih dipakai halaman lain; cukup pastikan halaman Dashboard tidak lagi memakai `/api/dashboard/complete`.
- Tidak menambah dependency npm baru (tidak perlu library debounce/pagination tambahan; semua bisa ditulis dengan React/TypeScript yang ada).
- Tidak menambah fitur sorting, export, modal detail, URL query sync, atau caching persistensi.
- Tidak melakukan refactor besar di luar file yang relevan dengan forecast/dashboard.

---

## 5. Requirement Teknis

> **Cara menemukan file di repo frontend:** cari dengan grep string berikut:
> `dashboard/complete`, `Forecasting TW 3-4`, `Ringkasan Status Risiko`, `Detail Proyeksi Capaian TW 3-4`, `realisasi_kinerja_hingga_tw2`, `capaian_projected_pct`.
> Di build minified saat ini, halaman dashboard menggunakan hook `dashboardComplete`, komponen ringkasan risiko `wQ`, dan komponen tabel `CQ` (nama minified ini hanya petunjuk; cari nama asli di source). Struktur file di bawah adalah **contoh target**; sesuaikan dengan struktur repo frontend yang ada.

Contoh struktur target (sesuaikan path/alias):

```text
src/
  api/dashboard.ts                      # tambah getForecastPaginated, getRingkasanKinerja
  types/dashboard.ts                    # tambah tipe forecast
  hooks/useForecast.ts                  # useForecastPaginated + normalisasi summary
  components/dashboard/
    ForecastSection.tsx                 # baru: toolbar + summary + tabel + pagination + state
    ForecastRiskSummary.tsx             # komponen "Ringkasan Status Risiko"
    ForecastDetailTable.tsx             # komponen "Detail Proyeksi Capaian TW 3-4"
    ForecastPagination.tsx              # baru: kontrol pagination + per_page
  pages/DashboardPage.tsx               # halaman yang memuat teks "Forecasting TW 3-4"
```

---

### R1 — Tipe data & API client forecast paginated

#### R1.1 Tambahkan tipe TypeScript

**Lokasi:** file tipe dashboard yang sudah ada (mis. `src/types/dashboard.ts`). Jangan memakai `any`.

```ts
export type SifatIndikator = 'kumulatif' | 'non_kumulatif';

export type RiskStatus =
  | 'On Track'
  | 'Perlu Perhatian'
  | 'Berisiko Tidak Tercapai';

export interface ForecastItem {
  kerangka_id: number;
  kerangka_nama: string;
  sifat_indikator: SifatIndikator;
  target_capaian: string;
  pagu_akhir: string;

  // Kinerja forecast
  realisasi_kinerja_hingga_tw2: string;
  avg_capaian_per_tw: string;
  proyeksi_capaian_tw3: string;
  proyeksi_capaian_tw4: string;
  /** Sudah termasuk karakter '%', contoh: "40%" */
  capaian_projected_pct: string;

  // Anggaran forecast
  realisasi_anggaran_hingga_tw2: string;
  burn_rate: string;
  proyeksi_anggaran_tw3: string;
  proyeksi_anggaran_tw4: string;
  /** Sudah termasuk karakter '%', contoh: "60%" */
  serapan_projected_pct: string;

  // Risk status
  risk_status: RiskStatus;
  risk_color: string;

  // Metadata
  tahun_anggaran: number;
}

export interface ForecastSummary {
  total_kerangka: number;
  on_track_count: number;
  on_track_percentage: number;
  perlu_perhatian_count: number;
  berisiko_count: number;
  avg_kinerja_projection: number | null;
  avg_anggaran_projection_percentage: number | null;
}

export interface ForecastPagination {
  current_page: number;
  per_page: number;
  total: number;
  last_page: number;
  from: number | null;
  to: number | null;
  has_more_pages: boolean;
}

/** Bentuk mentah response API (summary bisa [] saat data kosong) */
export interface ForecastPaginatedPayload {
  success: boolean;
  data: ForecastItem[];
  pagination: ForecastPagination;
  summary: ForecastSummary | [];
  tahun_anggaran: number;
  bidang_id: number | null;
}

export interface ForecastQueryParams {
  tahun: number;
  bidang_id?: number;
  page?: number;
  per_page?: number;
  search?: string;
  sifat_indikator?: SifatIndikator;
}
```

**Acceptance criteria R1.1:**
- [ ] Tipe di atas (atau ekuivalennya) tersedia dan dipakai oleh API client/hook/komponen forecast.
- [ ] Tidak ada `any` baru untuk data forecast.
- [ ] Komentar bahwa field persen sudah berakhiran `%` dipertahankan/dipahami.

#### R1.2 Tambahkan fungsi API client

**Lokasi:** modul API dashboard yang sudah ada (yang saat ini memanggil `dashboard/complete`).

Gunakan instance Axios/HTTP client yang sudah ada (yang sudah memiliki `withCredentials: true` dan interceptor auth). **Jangan membuat instance axios baru.** Ikuti konvensi prefix path yang ada:

- Jika instance sudah memakai baseURL berisi `/api`, path cukup `/dashboard/forecast-paginated`.
- Jika pemanggilan lama memakai prefix `/api` manual (seperti `api.get('/api/dashboard/complete?...')`), pakai prefix yang sama.
- **Pastikan URL akhir di Network tab adalah `/api/dashboard/forecast-paginated` (bukan `/api/api/...`).**

Contoh (sesuaikan nama instance & prefix):

```ts
import api from '@/lib/axios'; // sesuaikan dengan HTTP client yang ada
import type {
  ForecastPaginatedPayload,
  ForecastQueryParams,
} from '@/types/dashboard';

const API_PREFIX = '/api'; // sesuaikan dengan konvensi file yang ada

export async function getForecastPaginated(params: ForecastQueryParams) {
  const response = await api.get<ForecastPaginatedPayload>(
    `${API_PREFIX}/dashboard/forecast-paginated`,
    { params },
  );
  return response.data;
}
```

Untuk ringkasan:

```ts
export async function getRingkasanKinerja(tahun: number, bidangId?: number) {
  const params: Record<string, number> = { tahun };
  if (bidangId) params.bidang_id = bidangId;

  const response = await api.get(`${API_PREFIX}/dashboard/ringkasan-kinerja`, {
    params,
  });
  return response.data.data;
}
```

**Acceptance criteria R1.2:**
- [ ] `getForecastPaginated` mengirim query param yang hanya berisi field yang relevan (lihat R5.1 untuk aturan pengiriman).
- [ ] `bidang_id` tidak dikirim saat "Semua Bidang" (`undefined`/kosong).
- [ ] Request memakai HTTP client yang sama dengan endpoint dashboard lama (cookie auth terkirim).
- [ ] Tidak ada perubahan pada fungsi API lama yang masih dipakai halaman lain.

---

### R2 — Hook `useForecastPaginated`, normalisasi summary, dan hook ringkasan

#### R2.1 Hook `useForecastPaginated`

**Lokasi:** file hooks dashboard/forecast (baru atau yang sudah ada). Gunakan library React Query yang sudah dipakai repo (di build saat ini terlihat pola `useQuery({ queryKey, queryFn, enabled, staleTime })`).

Buat tipe hasil yang sudah dinormalkan:

```ts
export interface ForecastPaginatedResult {
  items: ForecastItem[];
  pagination: ForecastPagination;
  summary: ForecastSummary;
}

export const EMPTY_FORECAST_SUMMARY: ForecastSummary = {
  total_kerangka: 0,
  on_track_count: 0,
  on_track_percentage: 0,
  perlu_perhatian_count: 0,
  berisiko_count: 0,
  avg_kinerja_projection: 0,
  avg_anggaran_projection_percentage: 0,
};

export function normalizeForecastSummary(summary: unknown): ForecastSummary {
  // Backend mengembalikan [] (array) saat tidak ada data.
  if (!summary || Array.isArray(summary) || typeof summary !== 'object') {
    return { ...EMPTY_FORECAST_SUMMARY };
  }

  const raw = summary as Partial<ForecastSummary>;

  return {
    total_kerangka: Number(raw.total_kerangka ?? 0),
    on_track_count: Number(raw.on_track_count ?? 0),
    on_track_percentage: Number(raw.on_track_percentage ?? 0),
    perlu_perhatian_count: Number(raw.perlu_perhatian_count ?? 0),
    berisiko_count: Number(raw.berisiko_count ?? 0),
    avg_kinerja_projection:
      raw.avg_kinerja_projection == null
        ? 0
        : Number(raw.avg_kinerja_projection),
    avg_anggaran_projection_percentage:
      raw.avg_anggaran_projection_percentage == null
        ? 0
        : Number(raw.avg_anggaran_projection_percentage),
  };
}
```

Hook wajib:

- Query key memuat seluruh parameter yang memengaruhi hasil, sehingga cache terpisah per kombinasi. Gunakan nilai primitif agar stabil:

```ts
export function useForecastPaginated(params: ForecastQueryParams) {
  return useQuery({
    queryKey: [
      'dashboard-forecast-paginated',
      params.tahun,
      params.bidang_id ?? null,
      params.page ?? 1,
      params.per_page ?? 10,
      params.search ?? '',
      params.sifat_indikator ?? null,
    ],
    queryFn: async (): Promise<ForecastPaginatedResult> => {
      const payload = await getForecastPaginated(params);

      const pagination: ForecastPagination = payload.pagination ?? {
        current_page: params.page ?? 1,
        per_page: params.per_page ?? 10,
        total: 0,
        last_page: 1,
        from: null,
        to: null,
        has_more_pages: false,
      };

      return {
        items: Array.isArray(payload.data) ? payload.data : [],
        pagination,
        summary: normalizeForecastSummary(payload.summary),
      };
    },
    enabled: Boolean(params.tahun),
    staleTime: 5 * 60 * 1000,
  });
}
```

Catatan implementasi:
- Jangan menambahkan `placeholderData`/`keepPreviousData` jika belum yakin dengan versi React Query repo; itu opsional dan bukan syarat acceptance. Jika dipakai dan versinya v5, import `keepPreviousData` dari `@tanstack/react-query`; jika v4, gunakan `keepPreviousData: true`. Kalau ragu, **jangan pakai**.
- Jangan memakai `useEffect` + `fetch` manual untuk mengambil forecast; gunakan React Query seperti hook lain di repo.

**Acceptance criteria R2.1:**
- [ ] `useForecastPaginated` mengembalikan `items`, `pagination`, dan `summary` yang sudah dinormalkan.
- [ ] Saat backend mengembalikan `summary: []`, hook mengembalikan objek summary berisi 0 semua (tidak `undefined`/array).
- [ ] Query key berubah ketika `tahun`, `bidang_id`, `page`, `per_page`, `search`, atau `sifat_indikator` berubah.
- [ ] Tidak ada request saat `tahun` falsy.

#### R2.2 Hook ringkasan kinerja

Buat hook `useRingkasanKinerja(tahun, bidangId?)` yang memanggil `getRingkasanKinerja` dan mengembalikan `response.data.data` (bentuknya sama dengan `ringkasan` lama). Jika repo sudah memiliki hook serupa, pakai yang ada.

Contoh:

```ts
export function useRingkasanKinerja(tahun: number, bidangId?: number) {
  return useQuery({
    queryKey: ['dashboard-ringkasan-kinerja', tahun, bidangId ?? null],
    queryFn: () => getRingkasanKinerja(tahun, bidangId),
    enabled: Boolean(tahun),
    staleTime: 5 * 60 * 1000,
  });
}
```

**Acceptance criteria R2.2:**
- [ ] Hook ringkasan mengembalikan objek `ringkasan` (bukan wrapper `{ data }`).
- [ ] Tipe data yang dipakai komponen ringkasan tetap sama seperti sebelumnya (jika ada tipe `DashboardRingkasan`, gunakan itu).

---

### R3 — Pisahkan pengambilan data Dashboard

**Lokasi:** halaman Dashboard (yang saat ini memakai hook `dashboardComplete` / endpoint `/api/dashboard/complete`).

Perubahan wajib:

1. Hapus pemakaian hook `dashboardComplete` di halaman Dashboard.
2. Panggil `useRingkasanKinerja(tahun, bidangId)` untuk seluruh bagian ringkasan.
3. Render `ForecastSection` yang di dalamnya memanggil `useForecastPaginated` dengan `tahun` dan `bidangId` yang sama.
4. Reset seluruh state filter forecast saat `tahun` atau `bidangId` berubah (lihat R5.6).
5. Full-page loading hanya ditentukan oleh query ringkasan (agar tabel forecast punya loading state sendiri):

```tsx
const ringkasanQuery = useRingkasanKinerja(tahun, bidangId);

// Rules of Hooks: panggil semua hook sebelum early return.
// ForecastSection adalah komponen terpisah yang memanggil useForecastPaginated.

if (ringkasanQuery.isLoading) {
  // pertahankan tampilan loading halaman yang sudah ada
}

if (ringkasanQuery.isError) {
  // pertahankan tampilan error halaman yang sudah ada
}

const ringkasan = ringkasanQuery.data;
if (!ringkasan) {
  // pertahankan tampilan "Tidak ada data tersedia" yang sudah ada
}
```

Lalu di JSX:

```tsx
<ForecastSection
  key={`${tahun}-${bidangId ?? 'all'}`}
  tahun={tahun}
  bidangId={bidangId}
/>
```

`key` di atas memaksa seluruh state internal forecast (page, perPage, search, sifat) kembali ke default saat tahun/bidang berubah.

**Acceptance criteria R3:**
- [ ] Halaman Dashboard tidak lagi memanggil `/api/dashboard/complete`.
- [ ] Saat halaman dibuka, Network tab menampilkan `GET /api/dashboard/ringkasan-kinerja?tahun=...` dan `GET /api/dashboard/forecast-paginated?tahun=...&page=1&per_page=10` (plus `bidang_id` bila dipilih).
- [ ] Seluruh bagian ringkasan non-forecast tetap tampil dengan data dan layout yang sama seperti sebelumnya.
- [ ] Loading/error halaman ringkasan tetap berfungsi.
- [ ] Jika hook/fungsi lama `useDashboardComplete` masih dipakai halaman lain, biarkan; jangan hapus jika masih ada pemakai. Jika tidak ada pemakai lain, boleh dibiarkan atau dihapus.

---

### R4 — "Ringkasan Status Risiko" memakai `summary` backend

**Lokasi:** komponen yang saat ini merender judul `Ringkasan Status Risiko` (di build minified: `wQ`).

Sebelumnya komponen menerima `data: ForecastItem[]` lalu menghitung:

```ts
// LAMA — JANGAN DIPAKAI LAGI UNTUK KARTU RINGKASAN
total = data.length;
onTrack = data.filter((d) => d.risk_status === 'On Track').length;
perluPerhatian = data.filter((d) => d.risk_status === 'Perlu Perhatian').length;
berisiko = data.filter((d) => d.risk_status === 'Berisiko Tidak Tercapai').length;
```

**Perubahan wajib:**

- Ubah props menjadi `{ summary: ForecastSummary; title?: string }`.
- Ambil nilai dari:
  - Total Kerangka → `summary.total_kerangka`
  - On Track → `summary.on_track_count`
  - Perlu Perhatian → `summary.perlu_perhatian_count`
  - Berisiko → `summary.berisiko_count`
- Jika `summary.total_kerangka === 0`, kembalikan `null` (sama seperti perilaku lama yang menyembunyikan kartu saat data kosong).
- **Pertahankan struktur HTML, class Tailwind, warna, dan label yang sudah ada** (grid 4 kolom, total `text-gray-900`, On Track `text-green-600`, Perlu Perhatian `text-yellow-600`, Berisiko `text-red-600`, label `Total Kerangka`, `On Track`, `Perlu Perhatian`, `Berisiko`).
- Jangan menghitung ulang angka dari `items` halaman aktif.

Contoh perubahan komponen:

```tsx
interface ForecastRiskSummaryProps {
  summary: ForecastSummary;
  title?: string;
}

export function ForecastRiskSummary({ summary, title }: ForecastRiskSummaryProps) {
  if (summary.total_kerangka === 0) return null;

  return (
    // ... struktur JSX lama dipertahankan ...
    // Total Kerangka: {summary.total_kerangka}
    // On Track: {summary.on_track_count}
    // Perlu Perhatian: {summary.perlu_perhatian_count}
    // Berisiko: {summary.berisiko_count}
  );
}
```

**Acceptance criteria R4:**
- [ ] Komponen ringkasan risiko tidak lagi menerima/menghitung dari array `data` halaman.
- [ ] Angka kartu sama dengan `summary.*` dari response backend.
- [ ] Saat filter/search diterapkan, total kartu mengikuti total data terfilter (sama dengan `pagination.total`), bukan jumlah baris halaman.
- [ ] Saat data kosong (`summary.total_kerangka === 0`), kartu tidak dirender dan tidak error.
- [ ] Tampilan kartu (class, warna, label, layout) tidak berubah.

---

### R5 — Toolbar filter, tabel halaman aktif, dan pagination

**Lokasi:** komponen baru `ForecastSection` (atau penggabungan ke halaman Dashboard) + komponen tabel detail yang sudah ada.

#### R5.1 Aturan pengiriman parameter

Di `ForecastSection`:

- Selalu kirim `tahun`, `page`, `per_page`.
- Kirim `bidang_id` hanya jika `bidangId` bernilai truthy.
- Kirim `search` hanya jika hasil trim tidak kosong.
- Kirim `sifat_indikator` hanya jika dipilih (`kumulatif`/`non_kumulatif`), jangan kirim string kosong.

Contoh builder:

```ts
const params: ForecastQueryParams = {
  tahun,
  page,
  per_page: perPage,
};

if (bidangId) params.bidang_id = bidangId;
if (appliedSearch) params.search = appliedSearch;
if (sifat) params.sifat_indikator = sifat;
```

#### R5.2 State & kontrol toolbar

State minimal di `ForecastSection`:

| State | Default | Keterangan |
|---|---|---|
| `page` | `1` | Halaman aktif |
| `perPage` | `10` | Jumlah baris per request/halaman |
| `searchInput` | `''` | Nilai mentah input pencarian (terikat ke input) |
| `appliedSearch` | `''` | `searchInput.trim()` setelah debounce 400 ms (dipakai di query) |
| `sifat` | `''` | `''` (semua) atau `SifatIndikator` |

Kontrol toolbar (letakkan di atas tabel "Detail Proyeksi Capaian TW 3-4"; boleh dalam card terpisah atau bagian atas card tabel, dengan gaya Tailwind yang konsisten):

1. **Input pencarian**
   - Label/placeholder: `Cari indikator, program, kegiatan, atau sub kegiatan...`
   - Ketikan pengguna **tidak boleh** langsung memicu request per karakter.
   - Gunakan debounce **400 ms**. Setelah debounce selesai, kirim `search` (sudah di-trim) dan reset `page` ke 1.
   - Saat input dikosongkan, parameter `search` tidak dikirim dan `page` kembali ke 1.
2. **Filter sifat indikator**
   - Label: `Sifat Indikator`
   - Options:
     - `Semua` → value `''`
     - `Kumulatif` → value `kumulatif`
     - `Non-Kumulatif` → value `non_kumulatif`
   - Perubahan filter langsung reset `page` ke 1.
3. **Pilihan jumlah data per halaman**
   - Label: `Baris per halaman`
   - Options: `10`, `25`, `50`, `100` (number). Default `10`.
   - Perubahan langsung reset `page` ke 1 dan memicu request dengan `per_page` baru.
   - Jangan menawarkan nilai > 100 (backend membatasi maksimal 100).

Implementasi debounce yang disarankan (tidak perlu library tambahan):

```tsx
const [page, setPage] = useState(1);
const [perPage, setPerPage] = useState(10);
const [sifat, setSifat] = useState<'' | SifatIndikator>('');
const [searchInput, setSearchInput] = useState('');
const [appliedSearch, setAppliedSearch] = useState('');

// Input search: onChange HANYA mengubah searchInput.
// Setelah 400 ms tanpa ketikan, appliedSearch dan page di-update bersamaan.
useEffect(() => {
  const timer = setTimeout(() => {
    setAppliedSearch(searchInput.trim());
    setPage(1);
  }, 400);

  return () => clearTimeout(timer);
}, [searchInput]);

const handleSifatChange = (value: '' | SifatIndikator) => {
  setSifat(value);
  setPage(1);
};

const handlePerPageChange = (value: number) => {
  setPerPage(value);
  setPage(1);
};
```

Di JSX:

```tsx
<input
  type="text"
  value={searchInput}
  onChange={(event) => setSearchInput(event.target.value)}
  placeholder="Cari indikator, program, kegiatan, atau sub kegiatan..."
  aria-label="Cari forecast"
  className="..."
/>
```

> Catatan: Dengan pola ini, mengetik di input tidak langsung mengubah query key, sehingga tidak ada request per karakter. Setelah 400 ms idle, `appliedSearch` dan `page` berubah dalam satu batch (React 18+ membatch update di dalam `setTimeout`) sehingga hanya satu request baru dengan `page=1&search=...`. Jika repo memakai React < 18, gabungkan `appliedSearch` dan `page` dalam satu objek state agar update tetap satu render.

#### R5.3 Tabel Detail Proyeksi Capaian TW 3-4

**Lokasi:** komponen yang sudah ada (di build minified: `CQ`).

- Props tetap kompatibel: `{ data: ForecastItem[]; title?: string; compact?: boolean }` (jika saat ini typed dengan tipe lain, ganti ke `ForecastItem[]`).
- Komponen hanya menerima `items` halaman aktif dari hook (`query.data?.items`).
- **Jangan** melakukan `slice`, filter, atau sorting di client; semua sudah dipaginasi backend.
- Pertahankan kolom dan tampilan yang ada:
  - Indikator: `kerangka_nama` (fallback `Kerangka ${kerangka_id}`) + label sifat (`Kumulatif` / `Non-Kumulatif`)
  - Target: `target_capaian`
  - Realisasi s/d TW2: `realisasi_kinerja_hingga_tw2`
  - Proyeksi TW4: `proyeksi_capaian_tw4`
  - % Proyeksi: `capaian_projected_pct || '0%'` (jangan tambah `%` lagi)
  - Status: badge `risk_status` dengan mapping warna yang sudah ada (`On Track` hijau, `Perlu Perhatian` kuning, `Berisiko Tidak Tercapai` merah, lainnya abu-abu)
  - Prop `compact` tetap menyembunyikan kolom Realisasi s/d TW2 dan Proyeksi TW4 seperti sebelumnya.
- Gunakan `key={item.kerangka_id}` saat mapping baris (bukan index array).
- Empty state tetap: `Tidak ada data forecasting tersedia` (hanya tampil setelah loading selesai dan data benar-benar kosong).

#### R5.4 Komponen `ForecastPagination` (baru)

Buat komponen pagination dengan props:

```tsx
interface ForecastPaginationProps {
  currentPage: number;
  lastPage: number;
  total: number;
  from: number | null;
  to: number | null;
  perPage: number;
  hasMore?: boolean;        // dari pagination.has_more_pages (opsional)
  disabled?: boolean;       // true saat request sedang berjalan (isFetching)
  onPageChange: (page: number) => void;
  onPerPageChange: (perPage: number) => void;
}
```

Perilaku wajib:

- Info jumlah data:
  - Jika `total === 0` → tampilkan teks `Tidak ada data`.
  - Jika `total > 0` → `Menampilkan {from}–{to} dari {total} data` (gunakan nilai fallback `0` jika `from`/`to` null).
- Tombol `Sebelumnya`:
  - `type="button"`.
  - disabled jika `disabled || currentPage <= 1`.
  - onClick → `onPageChange(currentPage - 1)`.
- Tombol `Berikutnya`:
  - `type="button"`.
  - disabled jika `disabled || currentPage >= lastPage || !hasMore`.
  - onClick → `onPageChange(currentPage + 1)`.
  - Jika `has_more_pages` dari backend tersedia, gunakan juga sebagai syarat disable; jika tidak, cukup `currentPage >= lastPage`.
- Indikator halaman: `Halaman {currentPage} dari {lastPage}`.
- Select `Baris per halaman` (boleh berada di toolbar atau di footer pagination; **hanya boleh ada satu kontrol** agar tidak duplikat). Jika diletakkan di toolbar (seperti pada contoh R6), `perPage`/`onPerPageChange` tidak perlu dirender di footer pagination; jika select diletakkan di `ForecastPagination`, gunakan props tersebut di sana.
- Saat `total === 0`: footer tetap boleh dirender dengan teks `Tidak ada data` dan kedua tombol disabled; jangan sampai menampilkan `Menampilkan null–null`.
- Tombol dan select tidak boleh memicu submit form (gunakan `type="button"`).
- Beri `aria-label` yang jelas pada tombol navigasi (mis. `Halaman sebelumnya`, `Halaman berikutnya`).

Contoh kerangka:

```tsx
<ForecastPagination
  currentPage={pagination.current_page}
  lastPage={pagination.last_page}
  total={pagination.total}
  from={pagination.from}
  to={pagination.to}
  perPage={perPage}
  hasMore={pagination.has_more_pages}
  disabled={query.isFetching}
  onPageChange={(next) => setPage(Math.min(Math.max(1, next), pagination.last_page))}
  onPerPageChange={handlePerPageChange}
/>
```

#### R5.5 Edge case halaman di luar `last_page`

Jika data berkurang saat pengguna berada di halaman tinggi (mis. halaman 5, lalu `last_page` menjadi 3), response bisa memiliki `pagination.current_page > pagination.last_page`. Tangani di `ForecastSection`:

```tsx
useEffect(() => {
  if (pagination && pagination.current_page > pagination.last_page) {
    setPage(pagination.last_page);
  }
}, [pagination?.current_page, pagination?.last_page]);
```

Jangan gunakan objek `pagination` utuh sebagai dependency jika itu menyebabkan effect berjalan berulang tanpa perlu; gunakan `current_page` dan `last_page`.

#### R5.6 Reset state saat tahun/bidang berubah

Saat pengguna mengganti filter `Tahun Anggaran` atau `Bidang` di header Dashboard:

- `page` kembali ke `1`.
- `perPage` kembali ke `10`.
- `searchInput` dan `appliedSearch` kembali ke `''`.
- `sifat` kembali ke `''` (Semua).
- Tidak boleh ada request forecast dengan kombinasi tahun lama + halaman lama.

Implementasi yang disarankan: render `<ForecastSection key={`${tahun}-${bidangId ?? 'all'}`} ... />` sehingga komponen di-remount dan seluruh state internal kembali ke default. Alternatif lain (useEffect reset) diperbolehkan selama perilaku di atas terpenuhi.

**Acceptance criteria R5:**
- [ ] Tabel hanya merender item dari `data` halaman aktif (default 10 baris bila total ≥ 10).
- [ ] Request awal: `GET /api/dashboard/forecast-paginated?tahun=<tahun>&page=1&per_page=10`.
- [ ] Tombol `Berikutnya` meminta `page=2`; tombol `Sebelumnya` meminta `page=1`; tombol disabled di batas halaman.
- [ ] Mengubah `per_page` ke 25/50/100 meminta `page=1&per_page=<nilai>` dan jumlah baris tabel mengikuti.
- [ ] Input pencarian tidak memicu request per keystroke; setelah ±400 ms idle, request membawa `search` dan `page=1`.
- [ ] Filter sifat mengirim `sifat_indikator=kumulatif`/`non_kumulatif` dan reset `page=1`.
- [ ] Mengganti tahun/bidang mereset page, perPage, search, dan sifat ke default.
- [ ] `compact` pada tabel forecast tetap berfungsi (jika dipakai).
- [ ] Tidak ada kolom baru yang ditambahkan ke tabel.

---

### R6 — Loading, error, empty state

**Lokasi:** `ForecastSection`.

Wajib menangani 3 kondisi:

1. **Loading awal** (`query.isLoading` / belum ada data):
   - Tampilkan pesan/placeholder loading di area forecast, mis. `Memuat data forecasting...` dengan styling konsisten.
   - Jangan tampilkan `Tidak ada data forecasting tersedia` saat masih loading.
   - Toolbar pencarian/filter sebaiknya tetap ter-mount agar fokus input tidak hilang saat query berikutnya berjalan (lihat catatan di bawah).
2. **Error** (`query.isError`):
   - Tampilkan kotak error di dalam section forecast (jangan membuat seluruh halaman Dashboard error jika ringkasan berhasil dimuat):
     - Judul: `Gagal memuat data forecasting`
     - Pesan: `(query.error as Error)?.message ?? 'Terjadi kesalahan'`
     - Tombol `Coba Lagi` (`type="button"`) memanggil `query.refetch()`.
   - Komponen ringkasan di atas forecast dan filter tahun/bidang tetap terlihat.
   - `401/403` tetap ditangani mekanisme global/Sanctum yang sudah ada (tidak perlu handling khusus di sini).
3. **Empty** (sukses, `items.length === 0`):
   - Tabel menampilkan `Tidak ada data forecasting tersedia` (existing).
   - Kartu risiko tidak dirender (`summary.total_kerangka === 0`).
   - Pagination menampilkan `Tidak ada data` / tombol disabled.
   - Tidak boleh crash walaupun backend mengirim `summary: []`.

**Struktur render yang disarankan** (agar input pencarian tidak hilang fokus saat fetching):

```tsx
<section className="space-y-4">
  <h2 className="text-xl font-semibold text-gray-900">Forecasting TW 3-4</h2>

  {/* Ringkasan risiko hanya saat data sudah tersedia dan total > 0 */}
  {query.data && (
    <ForecastRiskSummary
      summary={query.data.summary}
      title="Ringkasan Status Risiko"
    />
  )}

  {/* Toolbar selalu ter-mount setelah section tampil */}
  <div className="rounded-lg border bg-white p-4 shadow-sm ...">
    {/* input search, select sifat, select per_page */}
  </div>

  {query.isError ? (
    <div role="alert" className="rounded-lg border border-red-200 bg-red-50 p-6 text-red-700">
      <h3 className="font-semibold">Gagal memuat data forecasting</h3>
      <p className="text-sm">{(query.error as Error)?.message ?? 'Terjadi kesalahan'}</p>
      <button
        type="button"
        onClick={() => query.refetch()}
        className="mt-3 rounded bg-red-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-red-700"
      >
        Coba Lagi
      </button>
    </div>
  ) : query.data ? (
    <>
      <ForecastDetailTable
        data={query.data.items}
        title="Detail Proyeksi Capaian TW 3-4"
      />
      <ForecastPagination
        currentPage={query.data.pagination.current_page}
        lastPage={query.data.pagination.last_page}
        total={query.data.pagination.total}
        from={query.data.pagination.from}
        to={query.data.pagination.to}
        perPage={perPage}
        hasMore={query.data.pagination.has_more_pages}
        disabled={query.isFetching}
        onPageChange={(next) =>
          setPage(Math.min(Math.max(1, next), query.data!.pagination.last_page))
        }
        onPerPageChange={handlePerPageChange}
      />
    </>
  ) : (
    <div className="rounded-lg border bg-white p-6 text-center text-gray-500">
      Memuat data forecasting...
    </div>
  )}
</section>
```

Catatan:
- Judul `Forecasting TW 3-4` **hanya boleh muncul sekali**. Hapus judul lama di halaman Dashboard saat memindahkannya ke `ForecastSection` (atau pertahankan di Dashboard dan jangan taruh di `ForecastSection`).
- Jika memakai `keepPreviousData`, sesuaikan kondisi render: saat `isFetching` dengan data lama, tampilkan data lama dengan `aria-busy`/opacity dan disable navigasi; jangan tampilkan empty state.
- Jangan memanggil hook secara kondisional; semua hook dipanggil di top-level komponen.

**Acceptance criteria R6:**
- [ ] Saat loading awal, tidak ada teks `Tidak ada data forecasting tersedia`.
- [ ] Saat request forecast gagal (mis. 500), error box + tombol `Coba Lagi` tampil; bagian ringkasan lain tetap tampil; tombol retry memicu request ulang.
- [ ] Saat pencarian tidak menemukan hasil, tabel menampilkan empty state, ringkasan risiko hilang, pagination menampilkan `Tidak ada data`, tidak ada error console/TypeError.
- [ ] Saat backend mengembalikan `summary: []`, tidak terjadi `Cannot read properties of ...`/`undefined`.
- [ ] Fokus pada input pencarian tidak hilang saat query fetching berjalan (toolbar tetap ter-mount).

---

### R7 — Verifikasi teknis & pelaporan

1. Jalankan pengecekan TypeScript/build yang tersedia di repo frontend, minimal:
   - `npx tsc --noEmit` (atau script `typecheck` bila ada)
   - `npm run build` (atau package manager yang dipakai: `pnpm build`/`yarn build`)
   - `npm run lint` bila ada script lint.
   Semua harus lolos tanpa error baru.
2. Lakukan pengujian manual sesuai Bagian 9.
3. Jangan commit file build/minified ke repo backend. Jika alur deployment repo frontend menghasilkan bundle untuk `public/spa`, ikuti proses build/deploy yang sudah ada di luar PR kode ini (koordinasikan dengan reviewer).

---

## 6. Ringkasan File yang Boleh Diubah (Repo Frontend)

Nama file mengikuti struktur repo frontend sebenarnya. Secara logis, file yang boleh disentuh hanya:

**Diubah:**

1. Modul API dashboard (tempat `dashboard/complete` didefinisikan) — tambah `getForecastPaginated`, `getRingkasanKinerja`.
2. File tipe dashboard — tambah tipe forecast.
3. File hook dashboard — tambah `useForecastPaginated`, `useRingkasanKinerja`, normalisasi summary.
4. Halaman Dashboard — ganti pemakaian `dashboardComplete` menjadi `useRingkasanKinerja` + `ForecastSection`.
5. Komponen "Ringkasan Status Risiko" — ganti props `data` menjadi `summary` dan tampilkan angka dari `summary`.
6. Komponen "Detail Proyeksi Capaian TW 3-4" — sesuaikan tipe `ForecastItem`, key baris, pastikan `compact` tetap.

**Dibuat baru (sesuai kebutuhan):**

7. `ForecastSection` (toolbar + state + pemanggilan hook + state loading/error, termasuk logika debounce 400 ms).
8. `ForecastPagination`.

**Tidak boleh diubah:**

- Backend Laravel di repo `backend-company-profile-bpkad-donggala`.
- `public/spa/assets/index-D8CpnzFm.js` atau aset build minified lain.
- Komponen ringkasan non-forecast, layout halaman lain, auth/interceptor (kecuali perbaikan bug yang disetujui reviewer), dependency `package.json` (kecuali disetujui).

---

## 7. Urutan Eksekusi yang Disarankan

1. **Lokasi file:** grep `dashboard/complete`, `Forecasting TW 3-4`, `Ringkasan Status Risiko`, `Detail Proyeksi Capaian TW 3-4` di repo frontend; catat file yang akan diubah.
2. **Pastikan backend siap:** cek `GET /api/dashboard/forecast-paginated?tahun=<tahun>&page=1&per_page=10` mengembalikan 200 dengan struktur sesuai Bagian 3.1 (bisa lewat browser DevTools saat login atau Postman dengan cookie). Jika 404, backend belum ter-deploy — laporkan sebagai blocker, jangan membuat mock permanen.
3. **R1:** tambah tipe dan fungsi API.
4. **R2:** tambah hook + normalisasi summary + hook ringkasan.
5. **R4:** ubah komponen ringkasan risiko menjadi berbasis `summary`.
6. **R5:** buat `ForecastSection` + `ForecastPagination`; sesuaikan komponen tabel.
7. **R3:** sambungkan ke halaman Dashboard; hapus pemakaian `dashboard/complete` dari halaman ini; hapus judul duplikat.
8. **R6:** lengkapi state loading/error/empty dan edge cases.
9. **R7:** jalankan typecheck/build/lint dan seluruh test case Bagian 9. Perbaiki sampai lolos.
10. Tulis laporan akhir sesuai Bagian 11.

---

## 8. Acceptance Criteria Global

- [ ] Halaman Dashboard tidak lagi memanggil `/api/dashboard/complete`.
- [ ] Request forecast memakai `GET /api/dashboard/forecast-paginated` dengan `tahun`, `page`, `per_page`, dan parameter filter hanya saat diperlukan.
- [ ] Tabel forecast menampilkan data sesuai `per_page` dan dapat dinavigasi Prev/Next.
- [ ] Tersedia pilihan `per_page` 10/25/50/100 (default 10).
- [ ] Pencarian debounce 400 ms dan filter sifat indikator berfungsi serta reset halaman ke 1.
- [ ] Kartu Ringkasan Status Risiko memakai `summary` backend (`total_kerangka`, `on_track_count`, `perlu_perhatian_count`, `berisiko_count`), bukan hitungan dari halaman aktif.
- [ ] `summary: []` dari backend dinormalkan tanpa error.
- [ ] Tahun/bidang berubah → seluruh state filter forecast reset ke default dan request memakai tahun/bidang baru.
- [ ] Loading, error (dengan retry), empty state berfungsi; ringkasan utama tidak ikut rusak saat forecast gagal.
- [ ] Bagian ringkasan non-forecast (KPI, tren, perbandingan bidang, realisasi menunggu verifikasi) tidak berubah perilakunya.
- [ ] Tidak ada perubahan pada backend/aset minified; tidak ada dependency baru.
- [ ] `tsc --noEmit` / build / lint lolos.

---

## 9. Test Plan Manual

Jalankan backend + frontend di lokal atau staging, login dengan user yang punya permission `view_dashboard_analytics`. Buka DevTools → Network (filter `dashboard`).

| ID | Skenario | Langkah | Hasil yang diharapkan |
|---|---|---|---|
| TC-01 | Build & typecheck | Jalankan `npx tsc --noEmit`, `npm run build`, lint (bila ada) | Semua lolos tanpa error baru |
| TC-02 | Pemisahan endpoint | Buka halaman Dashboard | Tidak ada request `dashboard/complete`; ada `GET /api/dashboard/forecast-paginated?tahun=...&page=1&per_page=10` (plus `bidang_id` bila dipilih) dan `GET /api/dashboard/ringkasan-kinerja?tahun=...` |
| TC-03 | Pagination awal | Amati tabel forecast | Baris tabel ≤ 10 (atau semua bila total < 10); info menampilkan `Menampilkan 1–10 dari <total> data`; tombol Sebelumnya disabled; tombol Berikutnya enabled bila `last_page > 1` |
| TC-04 | Navigasi halaman | Klik `Berikutnya`; lalu klik `Sebelumnya` | Request page=2 lalu page=1; isi baris berubah; info rentang berubah (mis. `11–20`); di halaman terakhir tombol Berikutnya disabled |
| TC-05 | `per_page` | Pilih `25`, lalu `50`, lalu `100`, lalu `10` | Setiap perubahan mengirim `page=1&per_page=<nilai>`; jumlah baris tabel sesuai; `last_page` dihitung ulang; jika sebelumnya di halaman >1, kembali ke halaman 1 |
| TC-06 | Search debounce | Di halaman 2, ketik kata kunci (mis. `persentase`) perlahan | Tidak ada request per karakter; setelah ±400 ms idle muncul request dengan `search=...&page=1`; total dan ringkasan risiko ikut berubah; kosongkan search → kembali tanpa parameter `search` |
| TC-07 | Filter sifat | Pilih `Non-Kumulatif`, lalu `Kumulatif`, lalu `Semua` | Request membawa `sifat_indikator=non_kumulatif`/`kumulatif` dan `page=1`; hanya baris sesuai sifat yang tampil; angka kartu Ringkasan Status Risiko sama dengan `summary` dan `summary.total_kerangka = pagination.total` |
| TC-08 | Reset tahun/bidang | Set `per_page=25`, search `persen`, sifat `Non-Kumulatif`, page=2; ganti Tahun atau Bidang | State forecast kembali default (page=1, per_page=10, search kosong, sifat Semua); request forecast memakai tahun/bidang baru; ringkasan kinerja juga ter-refresh |
| TC-09 | Empty state | Ketik search yang tidak mungkin cocok (mis. `zzzz-tidak-ada`) | Tabel menampilkan `Tidak ada data forecasting tersedia`; kartu risiko tidak tampil; pagination menampilkan `Tidak ada data`/tombol disabled; tidak ada error di console (termasuk saat `summary: []`) |
| TC-10 | Error forecast & retry | Blokir sementara endpoint forecast di DevTools (atau buat request gagal) lalu ubah halaman/filter; lalu klik `Coba Lagi` setelah blokir dilepas | Area forecast menampilkan `Gagal memuat data forecasting` + tombol `Coba Lagi`; bagian ringkasan utama tetap tampil; klik retry memicu request ulang dan data muncul kembali |
| TC-11 | Regresi ringkasan | Bandingkan halaman Dashboard sebelum/sesudah perubahan | KPI cards, grafik tren kinerja & anggaran, perbandingan bidang, daftar realisasi menunggu verifikasi tetap sama data/tampilannya |
| TC-12 | Non-kumulatif bukan 0 terus | Pilih tahun/bidang yang memiliki kerangka non-kumulatif (bila tersedia di data) | Baris non-kumulatif menampilkan nilai proyeksi/`capaian_projected_pct` dari backend yang sudah diperbaiki; persen tidak dobel (`40%`, bukan `40%%`) |

Catat hasil aktual setiap test case (lulus/gagal + bukti singkat) di laporan akhir.

---

## 10. Hal yang Tidak Boleh Dilakukan

- Jangan mengedit file backend Laravel atau file minified `public/spa/assets/index-D8CpnzFm.js` / aset build di repo backend.
- Jangan memakai `/api/dashboard/complete` di halaman Dashboard setelah perubahan ini.
- Jangan menghitung kartu Ringkasan Status Risiko dari `data` halaman aktif.
- Jangan melakukan pagination/slice di sisi client; gunakan `page` dan `per_page` dari backend.
- Jangan mengirim `search=''`, `sifat_indikator=''`, atau `bidang_id` kosong/undefined sebagai string kosong.
- Jangan menambahkan `%` pada `capaian_projected_pct` atau `serapan_projected_pct` (sudah termasuk `%`).
- Jangan mengasumsikan `summary` selalu objek; backend mengirim `[]` saat kosong.
- Jangan mengubah nama/tipe key response API atau menambah field baru di backend.
- Jangan mengubah kolom tabel forecast, komponen ringkasan lain, atau menambah dependency baru tanpa persetujuan.
- Jangan menghapus hook/fungsi lama yang masih dipakai halaman lain.
- Jangan melakukan refactor besar atau perubahan di luar cakupan forecast/dashboard.

---

## 11. Laporan Akhir Wajib dari Eksekutor

Saat selesai, eksekutor wajib melaporkan:

1. Daftar file yang diubah/dibuat (path lengkap di repo frontend).
2. Ringkasan implementasi per requirement (R1–R7).
3. Output perintah `tsc --noEmit`, build, dan lint (bila ada) — tempel output aktual, bukan asumsi.
4. Bukti hasil test case TC-01 s.d. TC-12 (status lulus/gagal + catatan singkat; lampirkan screenshot/URL request Network bila memungkinkan).
5. `git diff --stat`.
6. Kendala/blocker yang ditemukan (mis. endpoint backend belum ter-deploy, perbedaan versi React Query, atau ketidaksesuaian nama file).
