# 📊 Master Data API - Quick Reference

**All Master Data Endpoints with Pagination & Relationships**

---

## 🎯 Endpoint Summary Table

| Controller | Endpoint | Method | Pagination | Eager Load | Response Size |
|-----------|----------|--------|-----------|-----------|----------------|
| **Program** | `/api/program?page=1&per_page=10` | GET | ✅ | program, bidangs | Variable |
| **Kegiatan** | `/api/kegiatan?page=1&per_page=10` | GET | ✅ | program, subkegiatans, indikators | Variable |
| **Subkegiatan** | `/api/subkegiatan?page=1&per_page=10` | GET | ✅ | kegiatan, indikators | Variable |
| **Indikator** | `/api/indikator?page=1&per_page=10` | GET | ✅ | None | Small |
| **Satuan** | `/api/satuan?page=1&per_page=10` | GET | ✅ | None | Small |
| **Bidang** | `/api/bidang` | GET | ❌ | None | Small |

---

## 📡 Query Parameters (All Paginated Endpoints)

```
?page=1              # Page number (default: 1)
?per_page=10         # Items per page (default: 10)
?page=2&per_page=20  # Combine both parameters
```

**Recommended page sizes:**
- Desktop: 15-20 items
- Tablet: 10-15 items
- Mobile: 5-10 items

---

## 🎯 Response Structure Template

All paginated responses follow this structure:

```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "last_page": 3,
    "total": 25,
    "per_page": 10,
    "from": 1,
    "to": 10,
    "first_page_url": "http://localhost/api/kegiatan?page=1",
    "last_page_url": "http://localhost/api/kegiatan?page=3",
    "next_page_url": "http://localhost/api/kegiatan?page=2",
    "prev_page_url": null,
    "links": [
      { "url": null, "label": "Previous", "active": false },
      { "url": "http://localhost/api/kegiatan?page=1", "label": "1", "active": true },
      { "url": "http://localhost/api/kegiatan?page=2", "label": "2", "active": false },
      { "url": "http://localhost/api/kegiatan?page=3", "label": "3", "active": false },
      { "url": "http://localhost/api/kegiatan?page=2", "label": "Next", "active": false }
    ],
    "data": [
      {
        "id": 1,
        "kode": "...",
        "nama": "...",
        "program": { ... },        // If eager loaded
        "subkegiatans": [ ... ],   // If eager loaded
        "indikators": [ ... ],     // If eager loaded
        "created_at": "...",
        "updated_at": "..."
      }
    ]
  }
}
```

---

## 📋 Eager Loading Details

### Program (Bidang → Program)
```
Relationships: bidangs[]
Type: M:M relationship
Included: Yes
```

### Kegiatan (Program → Kegiatan)
```
Relationships:
  - program (1:1)
  - subkegiatans[] (1:M)
  - indikators[] (M:M)
Type: Hierarchy
Included: Yes
Query Optimization: 4 queries
```

### Subkegiatan (Kegiatan → Subkegiatan)
```
Relationships:
  - kegiatan (1:1)
  - indikators[] (M:M)
Type: Hierarchy
Included: Yes
Query Optimization: 3 queries
```

### Indikator
```
Relationships: None
Type: Lookup table
Included: No
```

### Satuan
```
Relationships: None
Type: Lookup table
Included: No
```

---

## 🚀 Frontend Implementation Examples

### React Hook for Pagination

```typescript
const [page, setPage] = useState(1);
const [perPage, setPerPage] = useState(10);
const [items, setItems] = useState([]);
const [pagination, setPagination] = useState(null);

useEffect(() => {
  fetch(`/api/kegiatan?page=${page}&per_page=${perPage}`, {
    headers: { 'Authorization': `Bearer ${token}` }
  })
  .then(r => r.json())
  .then(result => {
    setItems(result.data.data);
    setPagination(result.data);
  });
}, [page, perPage]);
```

### Pagination Buttons

```jsx
<button onClick={() => setPage(page - 1)} disabled={!pagination?.prev_page_url}>
  Previous
</button>

<span>
  Page {pagination?.current_page} of {pagination?.last_page}
  ({pagination?.total} total)
</span>

<button onClick={() => setPage(page + 1)} disabled={!pagination?.next_page_url}>
  Next
</button>
```

### Items Per Page Selector

```jsx
<select value={perPage} onChange={(e) => setPerPage(Number(e.target.value))}>
  <option value="5">5 items</option>
  <option value="10">10 items (default)</option>
  <option value="20">20 items</option>
  <option value="50">50 items</option>
</select>
```

### Display List with Relationships

```jsx
<table>
  <tbody>
    {items.map(item => (
      <tr key={item.id}>
        <td>{item.kode}</td>
        <td>{item.nama}</td>
        {/* Relationships (if included) */}
        <td>{item.program?.nama}</td>
        <td>{item.subkegiatans?.length} sub kegiatan</td>
        <td>{item.indikators?.length} indikator</td>
      </tr>
    ))}
  </tbody>
</table>
```

---

## 🎨 Pagination UI Patterns

### Pattern 1: Simple Previous/Next

```
[Previous] Page 2 of 5 (Total: 47) [Next]
```

### Pattern 2: Numbered Pages

```
[Prev] [1] [2] [3*] [4] [5] [Next]
       (* current page)
```

### Pattern 3: Items Per Page

```
[Previous] Page 2 of 5 [Next]
Show: [10▼] items per page
```

### Pattern 4: Full Info

```
Showing 11-20 of 47 total items
[Previous] Page 2 of 5 [Next]
```

---

## 🔗 API Hierarchy Cheat Sheet

```
Bidang
├─ Program (many) + bidangs array
│  └─ Kegiatan (many) + program, subkegiatans[], indikators[]
│     └─ Subkegiatan (many) + kegiatan, indikators[]
│        └─ Indikator (many)
│           └─ Satuan (1) reference

Access examples:
- program.bidangs[0].nama
- kegiatan.program.nama
- kegiatan.subkegiatans[0].nama
- subkegiatan.kegiatan.program.nama
```

---

## ⚡ Performance Best Practices

1. **Always use pagination in list views**
   ```js
   // ✅ Good
   fetch('/api/kegiatan?page=1&per_page=10')
   
   // ❌ Bad
   fetch('/api/kegiatan')  // Returns all items!
   ```

2. **Use next_page_url directly**
   ```js
   // ✅ Good
   fetch(pagination.next_page_url)
   
   // ❌ Bad
   fetch(`/api/kegiatan?page=${page + 1}`)  // Recalculates
   ```

3. **Cache relationships from list**
   ```js
   // ✅ Good - relationships included in list
   kegiatan.program.nama  // Already have it
   
   // ❌ Bad - separate API call
   fetch(`/api/program/${kegiatan.program_id}`)
   ```

4. **Prefetch next page on idle**
   ```js
   // On idle time, prefetch next page
   if (pagination.next_page_url) {
     fetch(pagination.next_page_url)  // Cache it
   }
   ```

---

## 🧪 Testing URLs

```bash
# Test pagination
curl -H "Authorization: Bearer TOKEN" \
  "http://localhost/api/kegiatan?page=1&per_page=10"

# Test relationships
curl -H "Authorization: Bearer TOKEN" \
  "http://localhost/api/kegiatan"

# Test different sizes
curl -H "Authorization: Bearer TOKEN" \
  "http://localhost/api/subkegiatan?page=1&per_page=5"
curl -H "Authorization: Bearer TOKEN" \
  "http://localhost/api/subkegiatan?page=1&per_page=50"

# Test last page
curl -H "Authorization: Bearer TOKEN" \
  "http://localhost/api/indikator?page=999"
```

---

## 📌 Important Notes

1. All endpoints support pagination (even if data is small)
2. Relationships are ALWAYS included where applicable
3. next_page_url is null on last page
4. prev_page_url is null on first page
5. Default page size is 10 items
6. No breaking changes from old API
7. Use Bearer token for authentication
8. All responses include pagination metadata

---

## 🎯 Checklist for Frontend

```markdown
Implementation:
[ ] Fetch with pagination support
[ ] Parse pagination metadata
[ ] Display current page info
[ ] Implement Previous button (disabled on first page)
[ ] Implement Next button (disabled on last page)
[ ] Show relationships in list (program, kegiatan, etc)
[ ] Handle error responses
[ ] Show loading states
[ ] Handle empty results

Testing:
[ ] Navigate all pages
[ ] Test different per_page values
[ ] Test relationships display
[ ] Test on mobile (5-10 items)
[ ] Test on desktop (15-20 items)
[ ] Verify total count
[ ] Check pagination URLs
[ ] Test error handling
```

---

**Version:** 1.0  
**Updated:** 2026-11-22 22:40 UTC+8  
**Status:** ✅ Ready for Implementation
