# Kontrak Backend → Frontend — Fase 1 Master Data

Dokumen ini adalah **kontrak nyata** hasil implementasi backend fase 1 (card `t_cee5cb33`).
Semua nama prop, route name, dan flash key di bawah **sudah diverifikasi** lewat test
(`tests/Feature/Admin/MasterData`, 38 test pass) dan probe HTTP nyata ke MySQL live
(index/create = **200**, store = **302**) — jangan menebak, pakai tabel ini.

Stack: Laravel 13.44.1 / Inertia 3 / React 19 / Vite 8. Semua halaman memakai
`BaseAdminController::renderAdminPage($component, $props)`.

## Route name (wayfinder: `admin.*`)

| Entitas | Prefix route name | Path | Param route |
|---|---|---|---|
| Kategori Item | `admin.item-categories` | `/admin/item-categories` | `{item_category}` |
| Unit | `admin.units` | `/admin/units` | `{unit}` |
| Item | `admin.items` | `/admin/items` | `{item}` |
| Customer | `admin.customers` | `/admin/customers` | `{customer}` |
| Supplier | `admin.suppliers` | `/admin/suppliers` | `{supplier}` |
| Currency | `admin.currencies` | `/admin/currencies` | `{currency}` |
| Jenis Pembelian | `admin.purchase-types` | `/admin/purchase-types` | `{purchase_type}` |
| Departemen | `admin.departments` | `/admin/departments` | `{department}` |

Aksi per resource: `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`
(7 nama; `PATCH` dan `PUT` keduanya ke `update`). Permission middleware bernama
`{uri}.{aksi}` — mis. `items.index`, `items.store`, `items.destroy`.

## Komponen Inertia yang di-resolve backend

`Admin/ItemCategories/{Index,Create,Edit,Show}`, `Admin/Units/*`, `Admin/Items/*`,
`Admin/Customers/*`, `Admin/Suppliers/*`, `Admin/Currencies/*`,
`Admin/PurchaseTypes/*`, `Admin/Departments/*`.

> `config/inertia.php` punya `testing.ensure_pages_exist = true`, jadi file komponen
> **wajib ada** walau isinya placeholder — kalau tidak, request 500.

## Props per halaman

### 1. Kategori Item — `Admin/ItemCategories/*`
- **Index**: `itemCategories` (LengthAwarePaginator, 25/halaman, `withQueryString()`), `filters: {search: string|null}`
- **Create**: *(tanpa props)*
- **Edit/Show**: `itemCategory`
- Field model: `id, code, name, description, is_active, created_at, updated_at, deleted_at`

### 2. Unit — `Admin/Units/*`
- **Index**: `units`, `filters: {search}`
- **Edit/Show**: `unit`
- Field: `id, code, name, allow_decimal (bool), is_active, timestamps`

### 3. Item — `Admin/Items/*`
- **Index**: `items` (paginator 25, eager-load `category|unit|currency`),
  `categories` (array `{id, code, name}`), `filters: {search, category_id}`
- **Create/Edit**: `item` (edit saja) + `categories`, `units` (`{id, code, name}`), `currencies` (`{id, code, name, symbol}`)
- **Show**: `item` (+ relasi `category`, `unit`, `currency` ter-load)
- Field: `id, item_code, description, category_id, unit_id, specification, hs_code, price,
  currency_id, color, notes, net_weight, gross_weight, barcode, min_stock, is_active, timestamps`
- **D14**: `barcode` ada di skema tapi **jangan** ditampilkan di UI.

### 4. Customer — `Admin/Customers/*`
- **Index**: `customers`, `filters: {search}`; **Edit/Show**: `customer`
- Field: `id, customer_code, customer_name, address, city, province, postal_code, country,
  phone, email, npwp, contact_person, payment_term, credit_limit, notes, timestamps`

### 5. Supplier — `Admin/Suppliers/*`
- Sama dengan Customer, **plus**: `bank_account`, `lead_time_days` (int).
- Prefix field: `supplier_code`, `supplier_name`. Prop: `suppliers` / `supplier`.

### 6. Currency — `Admin/Currencies/*`
- **Index**: `currencies` (eager-load `rates`), `filters: {search}`
- **Show**: `currency` (+ `rates`); **Edit**: `currency`
- **Create**: *(tanpa props)*
- Field: `id, code, name, symbol, exchange_rate, is_base, effective_date, timestamps`
- `rates` = histori `currency_rates`: `{id, currency_id, rate, effective_date}`.
- Aturan bisnis: hanya **1** `is_base = true` (validasi server, error di key `is_base`);
  hard delete mata uang dasar **ditolak** (flash `error`). Simpan/update membuat baris rate baru.

### 7. Jenis Pembelian — `Admin/PurchaseTypes/*`
- **Index**: `purchaseTypes`, `filters: {search}`; **Edit/Show**: `purchaseType`
- Field: `id, name, notes, timestamps`

### 8. Departemen — `Admin/Departments/*`
- **Index**: `departments`, `filters: {search}`; **Edit/Show**: `department`
- Field: `id, code, name, notes, is_active, timestamps`

## Flash & toast

| Aksi | Session key | Nilai |
|---|---|---|
| store / update / destroy sukses | `success` | string Bahasa Indonesia |
| destroy mata uang dasar / validasi bisnis | `error` | string Bahasa Indonesia |

Keduanya sudah dinormalisasi `HandleInertiaRequests` ke prop `flashToast` → Sonner
(pola yang sama dengan Brands). Redirect setelah store/update: `admin.<resource>.index`.

## Seed data awal (sudah ada di DB live)

- Kategori: `MAT` Material, `MSN` Mesin, `HFG` HFG, `FG` FG
- Unit: `PCS` (allow_decimal=false), `YD` (true), dst.
- Departemen: `CUT` Cutting, `SEW` Sewing, `FIN` Finishing, `QC` QC, `GDG` Gudang
- Currency: `IDR` (base, rate 1.000000), `USD` (16000.000000)
- Jenis Pembelian: `Lokal`, `Import`
- Role baru: `purchasing` (penuh), `viewer` (index/show saja)

## Catatan untuk frontend

1. Halaman placeholder React **sudah ada** (32 file, `components/master-data/master-placeholder.tsx`)
   agar `ensure_pages_exist` tidak error. Ganti isinya dengan UI final — jangan hapus file,
   karena nama komponennya sudah di-resolve controller.
2. Setelah mengubah route TS, wajib `npm run build` (wayfinder).
3. Jangan `git add -A`: ~230 file `public/build/*` belum di-commit dan bukan milik card ini.
