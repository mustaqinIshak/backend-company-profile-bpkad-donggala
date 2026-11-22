# 🚀 BIDANG API - QUICK REFERENCE CARD

**Print this for quick lookup!**

---

## 📌 ENDPOINT

```
GET /api/bidang?page=1&per_page=10
```

**Base URL:** `http://localhost:8000`

---

## 🔐 AUTHENTICATION

```
Authorization: Bearer YOUR_JWT_TOKEN
```

Required on all requests!

---

## 📊 RESPONSE STRUCTURE

```json
{
  "success": true,
  "data": {
    "current_page": 1,          // Current page number
    "last_page": 3,             // ⭐ Total pages
    "total": 25,                // Total items
    "per_page": 10,             // Items per page
    "data": [...],              // ⭐ Bidang array here
    "next_page_url": "...",     // ⭐ Use for next button
    "prev_page_url": null,      // ⭐ Use for prev button
    "links": [...]              // ⭐ For page numbers
  }
}
```

---

## 🎛️ QUERY PARAMETERS

| Parameter | Type | Default | Example |
|-----------|------|---------|---------|
| `page` | int | 1 | `?page=2` |
| `per_page` | int | 10 | `?per_page=20` |

**Examples:**
```
/api/bidang
/api/bidang?page=2
/api/bidang?per_page=20
/api/bidang?page=2&per_page=20
```

---

## ⚡ QUICK API CALLS

### Fetch Page 1 (10 items)
```javascript
const response = await fetch('http://localhost:8000/api/bidang', {
  headers: { 'Authorization': `Bearer ${token}` }
});
const { data } = await response.json();
```

### Fetch Page with Custom Size
```javascript
const response = await fetch(
  `http://localhost:8000/api/bidang?page=2&per_page=20`,
  { headers: { 'Authorization': `Bearer ${token}` } }
);
const { data } = await response.json();
```

### Use Next Page URL
```javascript
if (data.next_page_url) {
  const response = await fetch(data.next_page_url, {
    headers: { 'Authorization': `Bearer ${token}` }
  });
}
```

---

## 🎨 PAGINATION UI PATTERN

```
[◀ Prev] [1] [2] [3*] [4] [5] [Next ▶]
         ↑         ↑              ↑
      use links  current_page  use next_page_url
```

**Links array example:**
```json
[
  { "url": null, "label": "◀ Prev", "active": false },
  { "url": "/api/bidang?page=1", "label": "1", "active": false },
  { "url": "/api/bidang?page=2", "label": "2", "active": false },
  { "url": "/api/bidang?page=3", "label": "3", "active": true },
  { "url": "/api/bidang?page=4", "label": "4", "active": false },
  { "url": "/api/bidang?page=5", "label": "5", "active": false },
  { "url": "/api/bidang?page=4", "label": "Next ▶", "active": false }
]
```

---

## 📋 BIDANG OBJECT

```json
{
  "id": 1,
  "nama": "Bidang Perekonomian",
  "created_at": "2026-11-22T10:30:00.000000Z",
  "updated_at": "2026-11-22T10:30:00.000000Z"
}
```

---

## ✅ IMPLEMENTATION CHECKLIST

- [ ] Create TypeScript interfaces (Bidang, PaginationMeta)
- [ ] Create useBidangPagination hook
- [ ] Create BidangList component
- [ ] Add pagination buttons (Prev/Next)
- [ ] Render page numbers from links array
- [ ] Add per_page dropdown selector
- [ ] Display total and current page info
- [ ] Handle loading state
- [ ] Handle error state
- [ ] Test with different per_page values
- [ ] Test edge cases (first/last page)
- [ ] Disable buttons when appropriate

---

## 🧪 TESTING WITH CURL

```bash
# Page 1, 10 items
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://localhost:8000/api/bidang

# Page 2, 10 items
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://localhost:8000/api/bidang?page=2

# Page 1, 20 items
curl -H "Authorization: Bearer YOUR_TOKEN" \
  http://localhost:8000/api/bidang?per_page=20

# Page 2, 15 items
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "http://localhost:8000/api/bidang?page=2&per_page=15"
```

---

## 🔑 KEY FIELDS TO USE

| Field | Use For | Example |
|-------|---------|---------|
| `data.data` | ⭐ Bidang list | `bidangs.map(...)` |
| `current_page` | Show current page | `Page ${current_page}` |
| `last_page` | ⭐ Total pages | `of ${last_page}` |
| `total` | Show total items | `Total: ${total}` |
| `next_page_url` | Next button URL | `fetch(next_page_url)` |
| `prev_page_url` | Prev button URL | `fetch(prev_page_url)` |
| `links` | Page numbers | Render pagination buttons |

---

## 🎯 COMMON PATTERNS

### Display Total Info
```
Total: 25 Bidang | Page 2 of 3 | Showing 10 items
```

### Disable Previous Button
```javascript
prevButton.disabled = !data.prev_page_url;
```

### Disable Next Button
```javascript
nextButton.disabled = !data.next_page_url;
```

### Render Page Links
```javascript
data.links
  .filter(link => !link.label.includes('«') && !link.label.includes('»'))
  .map(link => ({
    page: link.label,
    url: link.url,
    active: link.active
  }))
```

---

## ⚠️ COMMON MISTAKES

❌ **Wrong:** Accessing bidang directly from response
```javascript
response.data.map(bidang => ...)  // ❌ Wrong! data is now an object
```

✅ **Right:** Access through data.data
```javascript
response.data.data.map(bidang => ...)  // ✅ Correct!
```

---

❌ **Wrong:** Calculating total pages
```javascript
const pages = Math.ceil(total / perPage);  // ❌ Wrong! Use last_page
```

✅ **Right:** Use last_page from response
```javascript
const pages = data.last_page;  // ✅ Correct!
```

---

❌ **Wrong:** Building next page URL manually
```javascript
const nextUrl = `...?page=${page + 1}`;  // ❌ Wrong! URL might be different
```

✅ **Right:** Use next_page_url from response
```javascript
const nextUrl = data.next_page_url;  // ✅ Correct!
```

---

## 📞 SUPPORT

**Documentation:** See `BIDANG_PAGINATION_IMPLEMENTATION.md` for full details  
**Backend Commit:** 4fbde40  
**Last Updated:** 2026-11-22

---

**Made for Frontend Teams** 🚀
