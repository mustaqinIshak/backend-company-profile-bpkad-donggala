# 🎯 Program API - Quick Reference Card

**Print this or bookmark for quick lookup!**

---

## 📡 All Program Endpoints

| Method | Endpoint | Purpose | Auth | Body |
|--------|----------|---------|------|------|
| GET | `/api/program?page=1&per_page=10` | List programs (paginated, with bidangs) | Bearer | - |
| GET | `/api/program/{id}` | Get single program with bidangs | Bearer | - |
| POST | `/api/program` | Create new program | Bearer | kode, nama |
| PUT | `/api/program/{id}` | Update program | Bearer | kode, nama |
| DELETE | `/api/program/{id}` | Delete program | Bearer | - |
| POST | `/api/program/{id}/attach-bidang` | Add bidang to program | Bearer | bidang_id |
| POST | `/api/program/{id}/detach-bidang` | Remove bidang from program | Bearer | bidang_id |

---

## 🔐 Authentication

```bash
# All endpoints require Bearer token in Authorization header
Authorization: Bearer {token}

# To get token: POST /api/auth/login
{
  "email": "admin@example.com",
  "password": "password"
}
```

---

## 📋 Response Structure

### Success (200)
```json
{
  "success": true,
  "message": "...",
  "data": { ... }
}
```

### Error (401, 403, 422, 500)
```json
{
  "success": false,
  "message": "Error description",
  "data": null
}
```

---

## 🔄 Pagination

### Request
```bash
GET /api/program?page=1&per_page=10
```

### Response `data` object
```json
{
  "current_page": 1,
  "last_page": 5,
  "total": 47,
  "per_page": 10,
  "from": 1,
  "to": 10,
  "first_page_url": "http://localhost/api/program?page=1",
  "last_page_url": "http://localhost/api/program?page=5",
  "next_page_url": "http://localhost/api/program?page=2",
  "prev_page_url": null,
  "data": [ { ... }, { ... } ],
  "links": [ ... ]
}
```

---

## 📊 Program Object

```json
{
  "id": 1,
  "kode": "PRG-001",
  "nama": "Program Kesejahteraan",
  "bidangs": [
    {
      "id": 1,
      "nama": "Bidang Perencanaan",
      "pivot": {
        "created_at": "2026-11-22T...",
        "updated_at": "2026-11-22T..."
      }
    }
  ],
  "created_at": "2026-11-22T...",
  "updated_at": "2026-11-22T..."
}
```

---

## 🚀 API Calls (JavaScript)

### Create Program
```javascript
const result = await fetch('/api/program', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    kode: 'PRG-001',
    nama: 'Program Baru'
  })
});
const { data: program } = await result.json();
```

### Fetch Programs (Page 1, 10 items)
```javascript
const result = await fetch('/api/program?page=1&per_page=10', {
  headers: { 'Authorization': `Bearer ${token}` }
});
const { data: { data: programs, ...pagination } } = await result.json();
```

### Get Single Program
```javascript
const result = await fetch('/api/program/1', {
  headers: { 'Authorization': `Bearer ${token}` }
});
const { data: program } = await result.json();
// program.bidangs is included!
```

### Update Program
```javascript
const result = await fetch('/api/program/1', {
  method: 'PUT',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    kode: 'PRG-001-UPD',
    nama: 'Program Updated'
  })
});
```

### Attach Bidang
```javascript
const result = await fetch('/api/program/1/attach-bidang', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({ bidang_id: 2 })
});
```

### Detach Bidang
```javascript
const result = await fetch('/api/program/1/detach-bidang', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({ bidang_id: 2 })
});
```

### Delete Program
```javascript
const result = await fetch('/api/program/1', {
  method: 'DELETE',
  headers: { 'Authorization': `Bearer ${token}` }
});
```

---

## ⚡ Common Patterns

### Get Next Page
```javascript
// From current pagination response:
const nextUrl = pagination.next_page_url;
if (nextUrl) {
  const result = await fetch(nextUrl, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
}
```

### Filter Programs by Bidang (Client-side)
```javascript
const programsByBidang = programs.filter(p =>
  p.bidangs.some(b => b.id === targetBidangId)
);
```

### Display Bidang List
```javascript
program.bidangs.map(b => b.nama).join(', ')
// Output: "Bidang Perencanaan, Bidang Kesejahteraan"
```

### Add Multiple Bidangs
```javascript
const bidangIds = [1, 2, 3];
for (const bidangId of bidangIds) {
  await fetch(`/api/program/${programId}/attach-bidang`, {
    method: 'POST',
    headers: { 'Authorization': `Bearer ${token}` },
    body: JSON.stringify({ bidang_id: bidangId })
  });
}
```

---

## 🎨 Pagination UI

### Previous/Next Buttons
```jsx
<button 
  onClick={goToPage(pagination.current_page - 1)}
  disabled={!pagination.prev_page_url}
>
  ← Previous
</button>

<span>
  Page {pagination.current_page} of {pagination.last_page}
</span>

<button 
  onClick={goToPage(pagination.current_page + 1)}
  disabled={!pagination.next_page_url}
>
  Next →
</button>
```

### Direct Page Links
```jsx
{pagination.links.map((link, i) => (
  <button
    key={i}
    onClick={() => goToPage(link.url)}
    disabled={!link.url}
    className={link.active ? 'active' : ''}
  >
    {link.label}
  </button>
))}
```

### Items Per Page Selector
```jsx
<select value={perPage} onChange={(e) => setPerPage(e.target.value)}>
  <option value="5">5 items</option>
  <option value="10">10 items</option>
  <option value="20">20 items</option>
  <option value="50">50 items</option>
</select>
```

---

## ❌ Common Errors

| Status | Message | Solution |
|--------|---------|----------|
| 401 | Unauthenticated | Add token to Authorization header |
| 403 | This action is unauthorized | User needs admin/super_admin role |
| 404 | Resource not found | Program ID doesn't exist |
| 422 | Validation failed | Check required fields (kode, nama) |
| 422 | bidang_id must exist | Bidang ID doesn't exist |
| 500 | Server error | Check server logs |

---

## 🔗 Related Endpoints

```bash
# Bidang (master data)
GET /api/bidang

# Kegiatan (under Program)
GET /api/kegiatan?program_id=1

# Indikator (under Program)
GET /api/indikator?program_id=1

# Auth
POST /api/auth/login
```

---

## 📝 Validation Rules

| Field | Rules |
|-------|-------|
| `kode` | Required, string, unique, max 20 chars |
| `nama` | Required, string, max 255 chars |
| `bidang_id` | Required (for attach/detach), must exist in bidangs table |

---

## 🧪 Test Request Examples

### cURL
```bash
# List programs
curl -H "Authorization: Bearer TOKEN" \
  http://localhost/api/program?page=1&per_page=10

# Create program
curl -X POST http://localhost/api/program \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"kode":"PRG-001","nama":"Program"}'

# Attach bidang
curl -X POST http://localhost/api/program/1/attach-bidang \
  -H "Authorization: Bearer TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"bidang_id":1}'
```

### Postman
1. Set Authorization tab → Type: Bearer Token → paste token
2. Create request with method & URL
3. For POST/PUT, go to Body → Raw → JSON → paste data
4. Click Send

---

## 📚 More Info

- **Full Response Format:** `PROGRAM_INDEX_RESPONSE_FORMAT.md`
- **Code Examples:** `PROGRAM_API_INTEGRATION_EXAMPLES.md`
- **Implementation Guide:** `PROGRAM_FRONTEND_IMPLEMENTATION_GUIDE.md`
- **Full API Docs:** `PROGRAM_API_DOCUMENTATION_M2M.md`

---

## ✅ Checklist Before Launch

```markdown
[ ] Token generation working
[ ] Can create program
[ ] Can fetch program list (with pagination)
[ ] Can fetch single program (bidangs included)
[ ] Can update program
[ ] Can attach bidang
[ ] Can detach bidang
[ ] Can delete program
[ ] Pagination Previous/Next working
[ ] Error messages displayed correctly
```

---

**Bookmark This! 🔖**  
**Version:** 1.0 | **Updated:** 2026-11-22 | **Status:** ✅ Ready
