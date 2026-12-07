# Kontrak Backend → Frontend — Fase 2 Dokumen Control (BOM + SPK/MSP)

Dokumen ini adalah **kontrak nyata** hasil implementasi backend fase 2 (card `t_a8a62329`).
Semua nama prop, route name, field, dan status code di bawah **diverifikasi** lewat:

- 28 test Pest baru (`tests/Unit/BomCalculatorTest.php` 9, `tests/Feature/Admin/DokumenControl/BomTest.php` 21−9… lihat bagian 7)
- probe HTTP nyata ke app live `http://127.0.0.1:8080` (MySQL `ai_erp`, login Super Admin)

Stack: Laravel 13 / Inertia 3 / React 19 / Vite 8. Semua halaman memakai
`BaseAdminController::renderAdminPage($component, $props)`.

---

## 1. Route name (wayfinder sudah digenerate ulang)

| Dokumen | Prefix route name | Path | Param route | Wayfinder helper |
|---|---|---|---|---|
| BOM | `admin.bom` | `/admin/bom` | `{bom}` | `resources/js/routes/admin/bom/index.ts` |
| SPK / MSP | `admin.spk-msp` | `/admin/spk-msp` | `{spk_msp}` | `resources/js/routes/admin/spk-msp/index.ts` |
| Preview hitung SPK | `admin.spk-msp.preview` | `POST /admin/spk-msp/preview` | — | `preview.post()` |

Aksi: `index`, `create`, `store`, `show`, `edit`, `update` (PUT/PATCH), `destroy`,
plus `spk-msp.preview` (POST, JSON).

Controller actions wayfinder:
`resources/js/actions/App/Http/Controllers/Admin/BomController.ts` dan
`SpkMspController.ts`.

> **PENTING**: route `produksi.spks` (SPK produksi lama) TIDAK berubah dan TIDAK
> dipakai di sini. Jangan menyamakan `SpkMsp` dengan `Spk`.

Permission middleware: `bom.{aksi}` dan `spk-msp.{aksi}` (mis. `bom.index`,
`spk-msp.store`). Menu induk butuh `manage-dokumen-control`.

---

## 2. Komponen Inertia yang di-resolve backend

- `Admin/Boms/{Index,Create,Edit,Show}.tsx`
- `Admin/SpkMsp/{Index,Create,Edit,Show}.tsx`

Belum ada di repo — **card frontend `t_f85c90bf` yang membuatnya**. Backend sudah
mengembalikan HTTP 200 dengan payload Inertia lengkap; yang kurang hanya file .tsx.

---

## 3. Props — BOM

### 3.1 `Admin/Boms/Index`

| Prop | Tipe | Keterangan |
|---|---|---|
| `boms` | LengthAwarePaginator (15/halaman, `withQueryString()`) | tiap baris: `id, bom_no, date, revision, status, notes, brand_id, fg_item_id, lines_count, brand {id,code,name}, fg_item {id,item_code,description}` |
| `brands` | `{id, code, name}[]` | untuk filter |
| `filters` | `{search: string\|null, brand_id: int\|null, status: string\|null}` | |

Query string didukung: `?search=` (bom_no / revision / kode+deskripsi FG),
`?brand_id=`, `?status=` (`draft|active|obsolete`).

### 3.2 `Admin/Boms/Create` (dan `Edit` + prop `bom`)

| Prop | Tipe | Keterangan |
|---|---|---|
| `brands` | `{id, code, name, size_runs: {id, size_name, order}[]}[]` | **size_runs per brand** — pakai ini untuk multi-select range |
| `fg_items` | `{id, item_code, description, category_code, unit_code}[]` | hanya item kategori **FG** |
| `material_items` | `{id, item_code, description, category_code, unit_code}[]` | hanya item kategori **MAT** dan **HFG** |
| `departments` | `{id, code, name}[]` | kolom Departement |
| `bom` (Edit/Show saja) | objek, lihat 3.3 | |

### 3.3 Shape objek `bom` (Show & Edit)

```jsonc
{
  "id": 1,
  "bom_no": "BOM/2612/0001",
  "date": "2026-12-07",
  "brand_id": 6,
  "brand": {"id": 6, "code": "F2TEST", "name": "Fase2 Uji"},
  "fg_item_id": 7,
  "fg_item": {"id": 7, "item_code": "F2-FG-001", "description": "Kaos Polo Pria",
              "unit_code": "PCS", "category_code": "FG"},
  "revision": "R1",
  "status": "active",
  "notes": "BOM uji PRD 5.2",
  "created_by": 290,
  "created_by_name": "Super Admin",
  "size_runs": [{"id": 111, "size_name": "S", "order": 1}, {"id": 112, "size_name": "M", "order": 2}],
  "lines": [
    {
      "id": 1,
      "item_id": 8,
      "item_code": "F2-MAT-001",
      "item_description": "Fabric Utama",
      "unit_code": "YD",
      "category_code": "MAT",
      "qty_spk": "1.200",          // decimal(15,3) → string
      "qty_msp": "1.100",
      "lost_pct": "5.00",          // decimal(5,2) → string
      "bsj_hfg": null,             // D3: tampil apa adanya, TIDAK masuk rumus
      "note": null,
      "department_id": null,
      "department_name": null,
      "line_type": "normal",       // normal | sizerun_khusus
      "size_range_ids": [],
      "size_range_names": []
    }
    // baris sizerun_khusus:
    // "line_type": "sizerun_khusus", "size_range_ids": [112,113], "size_range_names": ["M","L"]
  ]
}
```

---

## 4. Payload create/update BOM (POST `admin.bom.store`, PUT `admin.bom.update`)

```json
{
  "date": "2026-12-07",
  "brand_id": 6,
  "fg_item_id": 7,
  "revision": "R1",
  "status": "active",
  "notes": "BOM uji PRD 5.2",
  "lines": [
    {"item_id": 8, "qty_spk": 1.2, "qty_msp": 1.1, "lost_pct": 5, "line_type": "normal"},
    {"item_id": 9, "qty_spk": 0.1, "qty_msp": 0.09, "lost_pct": 3, "line_type": "normal"},
    {"item_id": 10, "qty_spk": 0.05, "qty_msp": 0.045, "lost_pct": 0, "line_type": "normal", "bsj_hfg": 12.5},
    {"item_id": 11, "qty_spk": 1, "qty_msp": 1, "lost_pct": 0, "line_type": "sizerun_khusus",
     "size_range_ids": [112, 113]},
    {"item_id": 12, "qty_spk": 2, "qty_msp": 1.8, "lost_pct": 2, "line_type": "sizerun_khusus",
     "size_range_ids": [113, 114]}
  ]
}
```

Validasi server (pesan Bahasa Indonesia otomatis via `lang/id`):

- `date` required, `brand_id` required exists brands, `fg_item_id` **harus kategori FG**.
- `lines` min 1; `lines.*.item_id` **harus kategori MAT atau HFG**; `qty_spk`, `qty_msp` ≥ 0;
  `lost_pct` 0–100; `line_type` ∈ {normal, sizerun_khusus}.
- `line_type=sizerun_khusus` → `size_range_ids` wajib ≥1 dan **semua size_run harus milik
  brand BOM** (`brand_id`); kalau tidak → error di `lines.{i}.size_range_ids`.
- `bom_no` **tidak** dikirim client — dibuat server (`BOM/YYMM/####`).
- Sukses: **302** redirect ke `admin.bom.show` + `session('success')`.

---

## 5. Props — SPK / MSP

### 5.1 `Admin/SpkMsp/Index`

| Prop | Tipe |
|---|---|
| `spk_msps` | paginator 15; baris: `id, spk_msp_no, date, status, total_size_run, bom_id, brand_id, fg_item_id, lines_count, brand {id,code,name}, fg_item {id,item_code,description}, bom {id,bom_no,revision}` |
| `brands` | `{id, code, name}[]` |
| `filters` | `{search, brand_id, status}` |

### 5.2 `Admin/SpkMsp/Create`

| Prop | Tipe | Keterangan |
|---|---|---|
| `boms` | `{id, bom_no, date, revision, status, brand_id, brand_name, fg_item_id, fg_item_code, fg_item_description, lines_count}[]` | dropdown pilih BOM |
| `selected_bom_id` | int\|null | dari `?bom_id=` |
| `selected_bom` | objek\|null — `{id, bom_no, date, revision, status, brand_id, brand_name, fg_item_id, fg_item_code, fg_item_description, size_runs[], lines[]}` | `lines` berisi `qty_spk_bom`/`qty_msp_bom`/`lost_pct`/`bsj_hfg`/`line_type`/`size_range_ids`/`size_range_names` (**belum** dihitung; hitung lewat preview) |

### 5.3 `Admin/SpkMsp/Show` (dan `Edit` + `boms`)

```jsonc
{
  "id": 1,
  "spk_msp_no": "SPK/2612/0001",
  "date": "2026-12-07",
  "status": "draft",                 // draft | approved
  "notes": "SPK uji PRD 5.2",
  "total_size_run": "45.000",
  "bom_id": 2,
  "bom_no": "BOM/2612/0002",
  "bom_revision": "R1",
  "brand_id": 6,
  "brand": {"id": 6, "code": "F2TEST", "name": "Fase2 Uji"},
  "fg_item_id": 7,
  "fg_item": {"id": 7, "item_code": "F2-FG-001", "description": "Kaos Polo Pria", "unit_code": "PCS"},
  "created_by_name": "Super Admin",
  "size_runs": [{"id": 111, "size_name": "S", "order": 1}],
  "sizes": [{"id": 1, "size_run_id": 111, "size_name": "S", "qty": "10.000"}],
  "lines": [
    {
      "id": 1, "item_id": 8, "item_code": "F2-MAT-001", "item_description": "Fabric Utama",
      "unit_code": "YD", "department_id": null, "department_name": null,
      "line_type": "normal",
      "qty_spk_bom": "1.200",   // snapshot dari BOM (freeze)
      "qty_msp_bom": "1.100",
      "lost_pct": "5.00",
      "bsj_hfg": null,
      "note": null,
      "size_range_ids": [], "size_range_names": [],
      "total_spk": "54.000", "total_msp": "49.500",
      "kebutuhan_spk": "56.700", "kebutuhan_msp": "51.975"
    }
  ]
}
```

**Frontend hanya menampilkan angka** `total_spk`, `total_msp`, `kebutuhan_spk`,
`kebutuhan_msp` dari backend — jangan hitung ulang (D2).

### 5.4 Payload create SPK (POST `admin.spk-msp.store`) — terverifikasi nyata

```json
{
  "bom_id": 2,
  "date": "2026-12-07",
  "status": "draft",
  "notes": "SPK uji PRD 5.2",
  "sizes": [
    {"size_run_id": 111, "qty": 10},
    {"size_run_id": 112, "qty": 15},
    {"size_run_id": 113, "qty": 12},
    {"size_run_id": 114, "qty": 8}
  ]
}
```

- `total_size_run` **tidak** dikirim client; dihitung server (Σ qty = 45).
- `spk_msp_no` dibuat server (`SPK/YYMM/####`).
- `sizes.*.size_run_id` harus milik brand BOM → kalau tidak, error di `sizes`.
- Sukses: **302** redirect ke `admin.spk-msp.show` + `session('success')`.
- Update (`PUT`) memakai payload sama; server **menghitung ulang dari nilai snapshot**
  yang tersimpan (bukan dari BOM terbaru), jadi edit BOM tidak bocor ke SPK.

---

## 6. Endpoint preview (dipakai untuk tabel kebutuhan real-time)

`POST /admin/spk-msp/preview` (`admin.spk-msp.preview`, middleware `spk-msp.index`)
— JSON, **tidak** menyimpan apa pun:

Request:

```json
{ "bom_id": 2, "sizes": [{"size_run_id": 111, "qty": 10}, {"size_run_id": 112, "qty": 15}] }
```

Response `200`:

```json
{
  "total_size_run": 45,
  "lines": [
    {
      "line_type": "normal", "qty_spk_bom": 1.2, "qty_msp_bom": 1.1, "lost_pct": 5,
      "total_size_run": 45, "basis": 45,
      "total_spk": 54, "total_msp": 49.5, "kebutuhan_spk": 56.7, "kebutuhan_msp": 51.975,
      "item_id": 8, "item_code": "F2-MAT-001", "item_description": "Fabric Utama",
      "unit_code": "YD", "department_id": null, "bsj_hfg": null, "note": null,
      "size_range": []
    },
    {
      "line_type": "sizerun_khusus", "basis": 27, "total_spk": 27, "item_id": 11,
      "item_code": "F2-MAT-004", "size_range": ["M", "L"]
    }
  ]
}
```

`basis` = pengali yang dipakai (45 untuk normal, Σ qty dalam range untuk sizerun khusus)
— berguna untuk tooltip "kenapa angkanya beda".

---

## 7. Rumus yang dipakai backend (D2) — jangan dihitung ulang di FE

| Kasus | Rumus | Contoh PRD 5.2 |
|---|---|---|
| `total_size_run` | Σ qty per size | 10+15+12+8 = **45** |
| Material `normal` | `qty_{spk,msp}_bom × total_size_run` | 1,20 × 45 = **54,00** / 1,10 × 45 = **49,50** |
| Material `sizerun_khusus` | `qty_{spk,msp}_bom × Σ qty size dalam range` | Bordir (M–L) 1 × (15+12) = **27**; Kancing (L–XL) 2 × (12+8) = **40** |
| Lost | `kebutuhan = total × (1 + lost_pct/100)` | 54 × 1,05 = **56,70**; 40 × 1,02 = **40,80** |
| BSJ/HFG | kolom tampilan saja, **tidak** masuk rumus | — |

Semua nilai dibulatkan 3 desimal (identik kolom `decimal(15,3)`).

Test yang mengunci angka ini: `tests/Unit/BomCalculatorTest.php` (9 test, contoh PRD 5.2
per material) dan `tests/Feature/Admin/DokumenControl/SpkMspTest.php` (assert angka DB
nyata + snapshot tidak berubah saat BOM diedit).

---

## 8. Status code terverifikasi (HTTP nyata, app live :8080)

```
GET  /admin/bom              200      POST /admin/bom              302 → /admin/bom/2
GET  /admin/bom/create       200      PUT  /admin/bom/2            302 → /admin/bom/2
GET  /admin/bom/1            200      POST /admin/spk-msp          302 → /admin/spk-msp/1
GET  /admin/bom/1/edit       200      PUT  /admin/spk-msp/1        302 → /admin/spk-msp/1
GET  /admin/spk-msp          200      POST /admin/spk-msp/preview  200 (JSON)
GET  /admin/spk-msp/create   200
GET  /admin/spk-msp/1        200
GET  /admin/spk-msp/1/edit   200
```

---

## 9. Catatan untuk halaman cetak (fase 4, bukan di card ini)

Dua tombol terpisah: **"Cetak Nilai SPK"** (`total_spk`, `kebutuhan_spk`) dan
**"Cetak Nilai MSP"** (`total_msp`, `kebutuhan_msp`). Route cetak belum dibuat di fase 2
— tampilkan tombol disabled/placeholder sampai card cetak fase 4 mendarat.

## 10. Bahasa

Semua label & pesan: **Bahasa Indonesia**. Istilah baku: "BOM", "SPK / MSP",
"BSJ/HFG", "Departement", "sizerun khusus", "kebutuhan".
