# IMPLEMENTASI AI ERP — Audit Fase 0 & Rencana Implementasi Teknis

> Dokumen ini adalah hasil **audit repo** `/root/projects/ai-erp-lvl-app` sebelum tim menyentuh kode fitur.
> Isinya faktual (bukan asumsi): setiap klaim dikutip dari file/perintah yang dijalankan pada **7 Desember 2026**.
> Branch kerja: `ai-erp/master-data-dokumen-control` (dibuat dari `main` @ `02800d4`, branch deployed).
> Card Kanban: `t_bc4841b5` (web-backend). Parent PRD: `t_f1f6460a`.

---

## 0. Ringkasan fakta kunci (baca dulu)

| # | Fakta | Bukti |
|---|---|---|
| 1 | **Engine DB live = MySQL 8.4.13**, database `ai_erp`, bukan SQLite. | `.env`: `DB_CONNECTION=mysql`; `php artisan about` → `Database .. mysql`; koneksi live = `mysql` |
| 2 | File `database/database.sqlite` (446 KB, 50 tabel) **tersisa instalasi, tidak dipakai aplikasi live**. | `artisan about` tidak membacanya; schema-nya identik tiruan MySQL |
| 3 | Test suite berjalan di **SQLite `:memory:`** (`phpunit.xml`), produksi di MySQL → **migration wajib portabel dua arah**. | `phpunit.xml` baris 26–27 |
| 4 | Stack = **Laravel 13.44.1 + PHP 8.5.13 + Inertia 3 + React 19 + TypeScript + Vite 8**. UI **bukan** Blade murni. | `composer.json`, `package.json`, `php artisan about` |
| 5 | Package yang diminta **sudah terpasang**: `barryvdh/laravel-dompdf ^3.1`, `maatwebsite/excel ^4.0`, `spatie/laravel-permission ^8.3`, `inertiajs/inertia-laravel ^3.0`. **Tidak ada** Livewire. | `composer.json` |
| 5b | Namun **dompdf belum pernah dipakai** di kode (0 pemanggilan `Pdf::`); print existing memakai halaman React + `react-to-print`/browser print. | grep `Dompdf` = 0 hasil |
| 6 | Menu & sidebar **DB-driven** (tabel `menus` + `sub_menus`), bukan hardcode. Menambah submenu = menambah baris DB + permission. | `app-sidebar.tsx`, `BaseAdminController`, `menus` (10 baris) / `sub_menus` (23 baris) |
| 7 | Master **`brands` + `size_runs` sudah ada dan berisi data nyata** (4 brand sepatu: ARIAT, WAHANA, ROSSI, BLACKSTONE; 80 size run 6D–14D). | `SELECT` di MySQL |
| 8 | **Sudah ada modul SPK existing** (`spks`, `spk_details`, `spk_batches`) = Surat Perintah Kerja produksi + scan. Ini **bukan** SPK/MSP yang diminta PRD. | `app/Models/Spk.php`, `routes/web.php` |
| 9 | Belum ada tabel: items, kategori item, unit, customer, supplier, currency, warehouse, stok, BOM, PO, GR, activity log. | daftar 50 tabel MySQL |
| 10 | **Tidak ada soft delete** di model manapun (hanya `teams.deleted_at` bawaan starter kit). | grep `SoftDeletes` = 0 |
| 11 | Otorisasi memakai **spatie `permission:` middleware**, bukan Gate/Policy ( hanya `TeamPolicy` bawaan starter kit). | `bootstrap/app.php`, `routes/web.php` |
| 12 | Flash message memakai session `success`/`error` → prop Inertia `flashToast` → Sonner. | `HandleInertiaRequests.php` |

---

## 1. Environment & engine database (jawaban pertanyaan user)

**Pertanyaan:** "Sebelumnya di servernya MySQL, sekarang apa?"

**Jawaban: tetap MySQL.** Aplikasi live berjalan di **MySQL 8.4.13-0ubuntu0.26.04.2**, database `ai_erp` (127.0.0.1:3306), semua tabel InnoDB, total **3,48 MB** data.

Bukti yang dijalankan:

```
$ grep ^DB_ .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ai_erp

$ php artisan about
 Laravel Version .. 13.44.1
 PHP Version .. 8.5.13
 Database .. mysql

# probe koneksi live (bootstrap Laravel):
default_connection = mysql
live_driver        = mysql        ← koneksi nyata yang dipakai aplikasi
mysql_database     = ai_erp
```

Konteks tambahan:

- `config/database.php` default fallback `sqlite` **hanya jika `DB_CONNECTION` kosong** — di server ini env terisi `mysql`, jadi fallback tidak pernah terpakai.
- File `database/database.sqlite` (446 KB) berisi 50 tabel yang **sama persis** dengan MySQL → itu salinan lama, bukan DB aktif. Tanggal modifikasi terakhir 3 Des 2026.
- `phpunit.xml` memaksa `DB_CONNECTION=sqlite` + `DB_DATABASE=:memory:` untuk test. Inilah sumber kebingungan "SQLite": SQLite hanya dipakai **saat test**, bukan produksi.
- Service `ai-erp-app.service` aktif (`php artisan serve --host=0.0.0.0 --port=8080`).

**Konsekuensi untuk keputusan leader "DB tetap SQLite untuk batch ini":** tidak dapat dijalankan tanpa memindahkan data produksi. Lihat bagian **15. Usulan revisi keputusan**.

---

## 2. Stack, package, dan cara build aset frontend

### 2.1 Backend

| Komponen | Versi / Status | Keterangan |
|---|---|---|
| Laravel Framework | `^13.17` (terpasang **13.44.1**) | |
| PHP | `^8.3` (runtime **8.5.13**) | |
| `barryvdh/laravel-dompdf` | `^3.1` **terpasang, belum dipakai** | siap untuk PDF server-side |
| `maatwebsite/excel` | `^4.0` **terpasang & aktif dipakai** | `app/Exports/*`, `app/Imports/*` |
| `spatie/laravel-permission` | `^8.3` **terpasang & aktif** | tabel `roles`, `permissions`, dst. |
| `inertiajs/inertia-laravel` | `^3.0` **terpasang** | seluruh halaman admin |
| Livewire | **tidak ada** | jangan dipakai |
| snappy | **tidak ada** | |
| `laravel/wayfinder` + `@laravel/vite-plugin-wayfinder` | terpasang | route typed helpers; **wajib regenerate setelah tambah route** (`npm run build`/`vp build`) |
| `tightenco/ziggy` | `^2.6` terpasang | alternatif route JS |
| Pest + Larastan + Pint | dev | test 220 passed |

### 2.2 Frontend

| Komponen | Keterangan |
|---|---|
| React `^19.2` + TypeScript + Inertia `^3` | halaman di `resources/js/pages/**/*.tsx` (88 file) |
| Vite `^8` via **vite-plus** (`vp build`, `vp check`) | build aset; `npm run build` = `vp build` |
| Tailwind CSS `^4`, Radix UI, lucide-react, shadcn-style `components/ui` | komponen UI existing |
| Print existing: `react-to-print`, `jspdf`, `jspdf-autotable`, `html2pdf.js` | cetak via browser/React |
| Barcode: `react-barcode` | sudah ada (dipakai `Produksi/Spk/PrintBarcode`) |
| Aset hasil build: `public/build/` | **ada ~230 file modifikasi/deleted belum ter-commit** (akibat `vp check --fix` yang lama). Jangan ikut commit; `vite.config.ts` sudah ignore `public/**`. |

---

## 3. Struktur route & menu yang SUDAH ADA

### 3.1 File route

- `routes/web.php` (161 baris) — seluruh route aplikasi; 3 grup: `admin.*` (prefix `/admin`), `produksi.*` (prefix `/produksi`), dan settings.
- `routes/settings.php` — profil/keamanan (starter kit).
- `routes/api.php`, `routes/console.php` — minim.

Total **213 route terdaftar** (`php artisan route:list`).

Konvensi penamaan route: `admin.{resource}.{action}` untuk resource, kebab-case (`defect-categories`, `leave-requests`), custom action suffix (`payroll.approve`, `spks.update-status`).

### 3.2 Menu & sidebar (DB-driven)

Sumber menu = tabel `menus` + `sub_menus`, di-load `BaseAdminController::renderAdminPage()`, difilter berdasarkan `permission_name` vs permission user (super-admin bypass), lalu dikirim sebagai prop Inertia `menus` → dirender `resources/js/components/app-sidebar.tsx` (membaca `menu.sub_menus`).

Perhatian: frontend membaca **`menu.sub_menus` (snake_case)** — hasil serialisasi relasi Eloquent, konsisten dengan `Menu::with('subMenus')`.

**Isi menu saat ini (10 menu, 23 submenu):**

| Menu (id) | Route | Permission | Submenu |
|---|---|---|---|
| Data Pengguna (10) | `/admin/users` | manage-users | Tambah Pengguna, Daftar Pengguna |
| Profil Saya (2) | `/settings/profile` | view-profile | — |
| **MASTER DATA (7)** | — | manage-master-data | **Data Permissions (6)**, **Data Brands (14)**, **Data Defect (17)** |
| Data Peran (11) | `/admin/roles` | manage-roles | — |
| Data Menu (12) | `/admin/menus` | manage-menus | — |
| Data Submenu (13) | `/admin/submenus` | manage-submenus | — |
| Inventaris Aset (14) | `/admin/assets` | manage-assets | Daftar Aset, Kategori & Lokasi, Laporan & Penyusutan |
| Penggajian (15) | `/admin/payroll` | manage-payroll | — |
| HRIS (8) | — | manage-hris | Data Karyawan, Input Absensi, Laporan Absensi, Data Lembur, Data Libur, Form Izin, Jadwal Lembur Harian, Rekap Absensi Finger, Koneksi Finger |
| Produksi (9) | — | manage-produksi | SPK, Produksi Scan, Daily Defect, PPS (Schedule), Report QC, Monitor QC |

**Catatan penting:** ada pasangan tabel **`navigation_menus` / `navigation_sub_menus`** (migrasi 2 Des 2026 + `NavigationMenuSeeder`) yang **kosong (0 baris) dan belum dipakai sidebar**. Jangan menaruh submenu baru ke sana — menu aktif tetap `menus`/`sub_menus`. (Lihat risiko R6.)

---

## 4. Skema existing yang relevan + bentrok dengan usulan PRD

### 4.1 Tabel yang sudah ada

**`brands`** (migrasi `2026_10_26_091602`)

| Kolom | Tipe | Index |
|---|---|---|
| id | bigint unsigned PK | |
| name | varchar(255) NOT NULL | UNIQUE |
| code | varchar(255) NULL | UNIQUE (dibuat nullable oleh `2026_11_25_033722`) |
| description | text NULL | |
| created_at / updated_at | timestamp | |

**`size_runs`** (migrasi `2026_10_26_091604`) — *inilah "sizes" yang dimaksud user*

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| brand_id | bigint FK → brands (cascade) | |
| size_name | varchar(255) | mis. `6D`, `7.5D`, `14D` (data sepatu) |
| order | int default 0 | urutan tampil |

**`spks`** (SPK produksi existing — JANGAN disamakan dengan SPK/MSP baru)

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| po_number | varchar(255) NOT NULL, **bukan unique** (unique dihapus `2026_11_11_000000`) | nomor PO customer |
| xfd_date, start_date | date | |
| brand_id | bigint FK → brands | |
| art_color | varchar(255) | |
| image_path | varchar(255) NULL | |
| status | **enum('create','active','finished','closed')** | |
| department | varchar(255) NULL | **string, bukan FK departemen** |

**`spk_details`**: spk_id FK, size_name, qty int, barcode.
Tabel produksi lain: `spk_batches`, `spk_batch_tracks`, `production_scans`, `production_defects`, `defect_categories`, `production_dailies`.
Tabel lain: HRIS (`employees`, `attendances`, `overtimes`, `holidays`, `leave_requests`, `finger_logs`, `zkteco_*`), aset (`assets`, `asset_*`), payroll (`payroll_*`), auth (`users`, `teams`, `passkeys`, `sessions`, `jobs`, `cache`), spatie (`roles`, `permissions`, `model_has_*`, `role_has_permissions`), menu (`menus`, `sub_menus`, `navigation_*`).

### 4.2 Tabel PRD yang BELUM ada (semua net-new)

`item_categories`, `units`, `items`, `customers`, `suppliers`, `currencies`, `currency_rates`, `purchase_types`, `departments`, `boms`, `bom_lines`, `spk_msp`, `spk_msp_sizes`, `spk_msp_lines`, `purchase_orders`, `po_lines`, `po_line_photos`, `goods_receipts`, `goods_receipt_lines`, `stocks`, `stock_movements`, `warehouses`, `activity_logs`, `unit_conversions`.

### 4.3 Matriks bentrok nama/tabel

| Usulan PRD | Kondisi di repo | Keputusan |
|---|---|---|
| `brands` | **Sudah ada** + data nyata (4 brand) | **REUSE**. Jangan buat tabel baru. Tambah `is_active` + `deleted_at` lewat migrasi ALTER kecil (opsional, lihat M26). |
| `sizes` (master global) | Tidak ada; yang ada `size_runs` per brand dengan `size_name` string | **REUSE `size_runs`** sesuai keputusan leader ("brand & ukuran memakai master existing"). FK sizerun khusus BOM menunjuk `size_runs.id`, bukan tabel `sizes` baru. |
| `brand_size_ranges` | Fungsinya sudah == `size_runs` (brand_id + size_name + order) | **TIDAK perlu dibuat.** |
| `spk_msp` | Belum ada. Nama berbeda dari `spks` existing → **aman**, tidak bentrok. | Buat baru. Label menu harus **"SPK / MSP"**, route `admin.spk-msp`, agar tidak tertukar dengan menu "SPK" existing di grup Produksi. |
| `departments` | Belum ada; `spks.department` masih varchar | Buat baru; jangan ubah `spks.department` (di luar scope). |
| `purchase_orders.po_no` | Tidak bentrok; tapi `spks.po_number` sudah ada (varchar, non-unique) | Penomoran baru `PO/YYMM/####` disimpan di tabel baru, **jangan** memakai `spks.po_number`. |
| `currency_rates` | Belum ada | Buat baru. |
| `activity_logs` / audit | Belum ada | Buat baru (`activity_logs` sesuai keputusan leader). |

---

## 5. Pola CRUD existing yang layak dipakai ulang (contoh nyata)

Contoh paling lengkap dan mirip kebutuhan baru = **Brand + SizeRun** (master dengan anak).

| Lapisan | Path | Pola |
|---|---|---|
| Controller | `app/Http/Controllers/Admin/BrandController.php` | `index` → `Model::withCount(...)->latest()->paginate(10)`; `create`/`edit` → render form; `store`/`update` → `$request->validate([...])` inline + `DB::transaction`; `destroy` → delete + redirect flash |
| Base controller | `app/Http/Controllers/Admin/BaseAdminController.php` | `renderAdminPage('Admin/Brands/Index', $props)` → Inertia render + injeksi `auth` (user, roles, permissions) + `menus` terfilter |
| Model | `app/Models/Brand.php`, `app/Models/SizeRun.php` | `$guarded = ['id']`, relasi `hasMany(...)->orderBy('order')`, tanpa SoftDeletes |
| View index | `resources/js/pages/Admin/Brands/Index.tsx` | tabel HTML + `Link` create/edit/delete (`method="delete" as="button"`), aksi Lihat/Ubah/Hapus |
| View form | `resources/js/pages/Admin/Brands/Create.tsx`, `Edit.tsx` | form React + validasi server-side |
| View detail | `resources/js/pages/Admin/Brands/Show.tsx` | |
| Pagination | `->paginate(10)` | prop `brands.data` + link pagination |
| Flash message | `redirect()->route(...)->with('success', '...')` | diteruskan `HandleInertiaRequests` sebagai `flashToast` → Sonner toast |
| Validasi | **inline di controller** (`$request->validate`) | FormRequest hanya dipakai modul Settings/Teams (`app/Http/Requests/...`). Untuk dokumen kompleks (BOM/SPK/PO) **boleh** pakai FormRequest, tapi konsisten saja. |
| Route | `routes/web.php` | `Route::resource('brands', BrandController::class)->middleware('permission:manage-brands')` di grup `admin.` |
| Export Excel | `app/Exports/PayrollExport.php`, `app/Exports/AttendanceSummaryExport.php`, `app/Imports/*` | `Excel::download(new XlsxExport(...), $filename)` — pattern siap pakai |
| Cetak | `resources/js/pages/Admin/Overtimes/Print.tsx` (layout `null` di `app.tsx`), `Produksi/Spk/PrintBarcode.tsx` | halaman React full-page + `react-to-print`; layout dibuat `null` via `switch` di `resources/js/app.tsx` |

---

## 6. Otorisasi, validasi, dan bahasa UI

- **Otorisasi**: `spatie/laravel-permission`. Middleware alias didaftarkan di `bootstrap/app.php`:
  - `permission` → `PermissionMiddleware` (dipakai di seluruh route admin/produksi)
  - `role`, `role_or_permission` juga tersedia.
  - Role existing: `super-admin`, `Operator`, `HR`, `Produksi`, `WAREHOUSE`, `QC FINISHING`.
  - Permission existing: 28, antara lain `manage-brands`, `manage-spk`, `manage-assets`, `manage-master-data`, `manage-produksi`, `manage-hris`.
  - **Tidak ada Gate/Policy** untuk modul bisnis (hanya `app/Policies/TeamPolicy.php` dari starter kit).
- **Konsekuensi keputusan leader "pakai Gate/Policy"**: repo memakai spatie permission middleware + filter menu di `BaseAdminController`. Rekomendasi: pertahankan pola spatie (`permission:manage-xxx`) untuk route & menu — ini sudah otonom dan konsisten; Gate/Policy bisa ditambah **hanya bila perlu record-level check** (mis. PO hanya bisa diedit pembuatnya). Ditulis di bagian 15 sebagai usulan penyesuaian, bukan pembatalan.
- **Role baru** yang diminta leader (admin, purchasing, gudang, produksi, viewer): belum semua ada. Yang sudah: `super-admin` (≈admin), `Produksi`, `WAREHOUSE` (≈gudang). Perlu buat role `purchasing` dan `viewer` (+ opsi: rename map `WAREHOUSE`→gudang). Lihat bagian 15.
- **Validasi**: pesan default Laravel (bahasa Inggris) — tidak ada file `lang/id`. Flash message di controller berbahasa Indonesia ("Brand berhasil dibuat."). UI label campuran Indonesia/Inggris. **Rekomendasi**: pesan validasi baru ditulis Indonesia via `lang/id/validation.php` atau atribut custom; label UI mengikuti ejaan user ("Departement", "BSJ/HFG").
- **Format angka/tanggal**: Blade PDF existing memakai `Carbon::translatedFormat('d F Y')`; frontend memakai formatter lokal. Konsistenkan saat fase cetak.

---

## 7. Modul print/export existing

| Jenis | Kondisi | Detail |
|---|---|---|
| PDF server-side (dompdf) | **Package terpasang, belum pernah dipakai** | `barryvdh/laravel-dompdf ^3.1` siap; belum ada `config/dompdf.php` (publish saat perlu) |
| Blade PDF existing | `resources/views/admin/overtimes/pdf.blade.php` (280 baris, kop PT. AERROSTAR INDONESIA, FR-HRD-04-03) | **Tidak direferensikan controller manapun** (dead code) — bisa jadi referensi layout kop & tanda tangan |
| Print browser | `Admin/Overtimes/Print.tsx`, `Produksi/Spk/PrintBarcode.tsx` | React page + `react-to-print`; `app.tsx` mengembalikan layout `null` untuk `Admin/Overtimes/Print` |
| Excel | Aktif dipakai | `app/Exports/{PayrollExport,AttendanceSummaryExport,PpsExport,EmployeeTemplateExport,...}`, dipanggil via `Excel::download()`; import via `app/Imports/*` |
| Frontend PDF libs | `jspdf`, `jspdf-autotable`, `html2pdf.js` | tersedia bila cetak client-side dipilih |

**Rekomendasi untuk fase 4:** PDF resmi (BOM/SPK/MSP/PO/GR) = **dompdf + Blade view** (server-side, konsisten, tidak tergantung browser); Excel = maatwebsite (pattern existing); print layar cepat = halaman React + `react-to-print` (pattern existing).

---

## 8. Konvensi penamaan & soft delete

| Aspek | Konvensi repo | Catatan untuk fitur baru |
|---|---|---|
| Route name | `admin.{kebab-resource}.{action}`, custom action dengan suffix (`approve`, `export`) | ikuti; resource baru: `admin.items`, `admin.spk-msp`, dst. |
| URI | kebab-case (`/admin/defect-categories`) | |
| Controller | `App\Http\Controllers\Admin\{Pascal}Controller`, extends `BaseAdminController` | |
| Model | `App\Models\{Pascal}`, `$guarded = ['id']` | tambah `SoftDeletes` untuk master & dokumen baru |
| Kolom | snake_case; PK `id` bigint; FK `{tabel}_id`; timestamp `created_at/updated_at` | |
| Enum | existing memakai `enum()` MySQL (`spks.status`) | **jangan** ikuti untuk tabel baru → pakai `string` (portabel SQLite test) |
| Tipe uang/qty | existing: `int` qty | baru: `decimal(18,4)` qty, `decimal(18,2)` uang, `decimal(18,8)` kurs |
| Soft delete | **tidak dipakai** (kecuali `teams`) | keputusan leader: master & dokumen baru WAJIB `softDeletes()`; `brands` existing perlu ALTER bila mau ikut (M26) |
| JSON | tidak ada kolom JSON existing | simpan JSON sebagai `text` agar portabel (dipakai di `activity_logs`) |
| UI text | Indonesia, istilah user ("Departement", "BSJ/HFG") | |

---

## 9. Peta 11 submenu + tambahan (tabel deliverable)

Asumsi penempatan yang diusulkan (mengikuti pola repo): semua halaman baru berada di grup route `admin.` (prefix `/admin`), controller di `App\Http\Controllers\Admin\`, view React di `resources/js/pages/Admin/{Folder}/`. Menu baru **Dokumen Control** dan **Inventory** ditambahkan sebagai menu induk baru di tabel `menus`; submenu master ditambahkan ke menu **MASTER DATA (id 7)** yang sudah ada.

| # | Submenu | Route name (utama) | Controller | View (React) | Migration | Model | Catatan reuse |
|---|---|---|---|---|---|---|---|
| 1 | **Item** (tab Kategori Item + Satuan) | `admin.items` (+ `admin.item-categories`, `admin.units` untuk tab) | `Admin\ItemController` (+ `ItemCategoryController`, `UnitController`) | `Admin/Items/{Index,Create,Edit,Show}.tsx` | M02 item_categories, M03 units, M10 items | `Item`, `ItemCategory`, `Unit` | Pola = BrandController; kategori & satuan bisa digabung sebagai tab (1 submenu, 3 resource) |
| 2 | **Customer** | `admin.customers` | `Admin\CustomerController` | `Admin/Customers/*` | M08 customers | `Customer` | CRUD pola Brand |
| 3 | **Supplier** | `admin.suppliers` | `Admin\SupplierController` | `Admin/Suppliers/*` | M09 suppliers | `Supplier` | CRUD pola Brand |
| 4 | **Currency** (+ histori kurs) | `admin.currencies` (+ `admin.currency-rates.index/store`) | `Admin\CurrencyController` (+ `CurrencyRateController`) | `Admin/Currencies/*` | M05 currencies, M06 currency_rates | `Currency`, `CurrencyRate` | Kurs snapshot PO membaca `currency_rates` per `effective_date` |
| 5 | **Brand & Size** | `admin.brands` | `Admin\BrandController` **(existing)** | `Admin/Brands/*` **(existing)** | existing + M26 (opsional is_active/softdelete) | `Brand`, `SizeRun` **(existing)** | **TIDAK dibuat ulang** — cukup tambah is_active/deleted_at bila disepakati |
| 6 | **Purchase Type** | `admin.purchase-types` | `Admin\PurchaseTypeController` | `Admin/PurchaseTypes/*` | M07 purchase_types | `PurchaseType` | CRUD pola Brand |
| 7 | **Department** ("Departement") | `admin.departments` | `Admin\DepartmentController` | `Admin/Departments/*` | M04 departments | `Department` | CRUD pola Brand |
| 8 | **BOM** | `admin.boms` | `Admin\BomController` | `Admin/Boms/*` | M11 boms, M12 bom_lines | `Bom`, `BomLine` | Dokumen + versi/revisi; soft delete; penomoran `BOM/YYMM/####` |
| 9 | **SPK / MSP** | `admin.spk-msp` | `Admin\SpkMspController` | `Admin/SpkMsp/*` | M13 spk_msp, M14 spk_msp_sizes, M15 spk_msp_lines | `SpkMsp`, `SpkMspSize`, `SpkMspLine` | Snapshot dari `bom_lines`; 2 tombol cetak (SPK & MSP); **jangan bentrok** dengan `produksi.spks` existing |
| 10 | **Purchase Order** | `admin.purchase-orders` | `Admin\PurchaseOrderController` | `Admin/PurchaseOrders/*` | M16 purchase_orders, M17 po_lines, M18 po_line_photos | `PurchaseOrder`, `PoLine`, `PoLinePhoto` | Status draft→…→closed (+rejected); qty dari **nilai MSP**; kurs snapshot; foto per baris |
| 11 | **Stok Barang** (Inventory) | `admin.stocks` | `Admin\StockController` | `Admin/Stocks/*` | M22 stocks (+ M01 warehouses) | `Stock`, `Warehouse` | Default 1 gudang "Gudang Utama" (seeder); min stock/reorder |
| 11b | **Goods Receipt** (Inventory) | `admin.goods-receipts` | `Admin\GoodsReceiptController` | `Admin/GoodsReceipts/*` | M19 goods_receipts, M20 goods_receipt_lines | `GoodsReceipt`, `GoodsReceiptLine` | GR parsial → update status PO + `stock_movements` otomatis |
| 11c | **Riwayat Pergerakan** (Inventory) | `admin.stock-movements` | `Admin\StockMovementController` | `Admin/StockMovements/Index.tsx` | M23 stock_movements | `StockMovement` | Read-only (index + filter); ditulis otomatis oleh GR/penyesuaian |
| T1 | **Currency Rates** (histori; bagian submenu 4) | `admin.currency-rates` | `Admin\CurrencyRateController` | `Admin/Currencies/Rates.tsx` | M06 | `CurrencyRate` | unique (currency_id, effective_date) |
| T2 | **Audit Log** | `admin.activity-logs` | `Admin\ActivityLogController` | `Admin/ActivityLogs/Index.tsx` | M24 activity_logs | `ActivityLog` | Ditulis oleh observer/service master + dokumen; read-only; submenu usulan di MASTER DATA |
| T3 | **Warehouses** (pendukung multi-gudang) | `admin.warehouses` | `Admin\WarehouseController` | `Admin/Warehouses/*` | M01 warehouses | `Warehouse` | UI sederhana; default "Gudang Utama" via seeder |

---

## 10. Daftar migration baru berurutan (parent dulu)

Semua DDL di bawah **sudah diuji nyata** pada database MySQL 8.4 dan SQLite (lihat bagian 14) — 25 tabel berhasil dibuat di kedua engine.

Aturan portabilitas yang dipakai: **tanpa `enum()`** (string + validasi aplikasi), **tanpa `json`** (text), tanpa `WITHOUT ROWID`/tipe SQLite-only, FK memakai `foreignId()->constrained()`.

| No | Nama file migration | Tabel | Kolom kunci (tipe) | Unique | FK |
|---|---|---|---|---|---|
| M01 | `2026_12_08_000001_create_warehouses_table` | warehouses | code(20), name, address?, is_active(bool), deleted_at | code | — |
| M02 | `..._000002_create_item_categories_table` | item_categories | code(20), name, is_active, deleted_at | code | — |
| M03 | `..._000003_create_units_table` | units | code(20), name, is_active, deleted_at | code | — |
| M04 | `..._000004_create_departments_table` | departments | code(20), name, head?, is_active, deleted_at | code | — |
| M05 | `..._000005_create_currencies_table` | currencies | code(3), name, symbol?, exchange_rate(18,8), is_base(bool), effective_date?, is_active, deleted_at | code | — |
| M06 | `..._000006_create_currency_rates_table` | currency_rates | currency_id, rate(18,8), effective_date, note? | (currency_id, effective_date) | currencies |
| M07 | `..._000007_create_purchase_types_table` | purchase_types | code(20), name, description?, is_active, deleted_at | code | — |
| M08 | `..._000008_create_customers_table` | customers | code(20), name, contact?, email?, phone?, address?, currency_id?, payment_terms?, is_active, deleted_at | code | currencies |
| M09 | `..._000009_create_suppliers_table` | suppliers | code(20), name, contact?, email?, phone?, address?, currency_id?, payment_terms?, is_active, deleted_at | code | currencies |
| M10 | `..._000010_create_items_table` | items | code(30), name, item_type(20) default 'material', item_category_id, unit_id, brand_id?, purchase_type_id?, currency_id?, std_cost?(18,2), barcode?(64), photo_path?, is_active, deleted_at | code | item_categories, units, brands, purchase_types, currencies |
| M11 | `..._000011_create_boms_table` | boms | bom_no(20), item_id(FG), brand_id, bom_date, version(uint), status(20), note?, created_by?, deleted_at | bom_no | items, brands, users |
| M12 | `..._000012_create_bom_lines_table` | bom_lines | bom_id, item_id(material), unit_id, qty_spk_bom(18,4), qty_msp_bom(18,4), lost_pct(6,2), use_special_sizerun(bool), size_from_id?, size_to_id?, bsj_hfg?(18,4), department_id?, note? | — | boms, items, units, size_runs, departments |
| M13 | `..._000013_create_spk_msp_table` | spk_msp | doc_no(20), doc_date, brand_id, item_id(FG), bom_id, bom_revision, customer_id?, total_size_run(18,4), status(20), note?, created_by?, deleted_at | doc_no | brands, items, boms, customers, users |
| M14 | `..._000014_create_spk_msp_sizes_table` | spk_msp_sizes | spk_msp_id, size_run_id, qty(18,4) | (spk_msp_id, size_run_id) | spk_msp, size_runs |
| M15 | `..._000015_create_spk_msp_lines_table` | spk_msp_lines | spk_msp_id, item_id, unit_id, qty_spk_bom, qty_msp_bom, lost_pct, use_special_sizerun, size_from_id?, size_to_id?, **total_spk, total_msp, kebutuhan_spk, kebutuhan_msp** (18,4), note? | — | spk_msp, items, units, size_runs |
| M16 | `..._000016_create_purchase_orders_table` | purchase_orders | po_no(20), po_date, supplier_id, currency_id, exchange_rate(18,8), terms_of_payment?, delivery_date?, status(30), subtotal, tax_pct, tax_amount, total, total_idr (18,2), note?, created_by?, approved_by?, approved_at?, deleted_at | po_no | suppliers, currencies, users |
| M17 | `..._000017_create_po_lines_table` | po_lines | purchase_order_id, spk_msp_id?, item_id, unit_id, qty_msp(18,4), price(18,2), subtotal(18,2), delivery_note? | — | purchase_orders, spk_msp, items, units |
| M18 | `..._000018_create_po_line_photos_table` | po_line_photos | po_line_id, file_path, caption? | — | po_lines |
| M19 | `..._000019_create_goods_receipts_table` | goods_receipts | gr_no(20), purchase_order_id, gr_date, warehouse_id?, received_by?, status(20), note?, deleted_at | gr_no | purchase_orders, warehouses, users |
| M20 | `..._000020_create_goods_receipt_lines_table` | goods_receipt_lines | goods_receipt_id, po_line_id, qty_received(18,4), condition?(20), note? | — | goods_receipts, po_lines |
| M21 | `..._000021_create_stocks_table` | stocks | item_id, warehouse_id, qty_on_hand(18,4), qty_reserved, min_stock, reorder_point, avg_cost(18,4) | (item_id, warehouse_id) | items, warehouses |
| M22 | `..._000022_create_stock_movements_table` | stock_movements | item_id, warehouse_id?, movement_type(20) in\|out\|adjust\|transfer, qty(18,4), balance_after(18,4), ref_type?(30), ref_id?, moved_by?, note? | — | items, warehouses, users |
| M23 | `..._000023_create_activity_logs_table` | activity_logs | table_name(64), ref_id?, action(20), old_values?(text JSON), new_values?(text JSON), user_id?, ip_address?(45) | — (index table_name+ref_id) | users |
| M24 | `..._000024_create_document_sequences_table` | document_sequences | doc_type(10), period(4)=YYMM, last_number(uint) | (doc_type, period) | — |
| M25 | `..._000025_create_unit_conversions_table` | unit_conversions | from_unit_id, to_unit_id, item_id?, factor(18,8) | — | units, items |
| M26 (opsional) | `..._000026_add_active_and_softdelete_to_brands_table` | brands (ALTER) | is_active(bool default true), deleted_at? | — | — |

Urutan aman: M01–M09 (master dasar) → M10 (items butuh M02/M03 + brands) → M11/M12 (boms) → M13–M15 (spk_msp) → M16–M18 (PO) → M19/M20 (GR) → M21/M22 (stok) → M23–M25 (pendukung) → M26 (ALTER brands).

**Seeding wajib menyertai migrasi** (data reference, bukan fitur): 1 mata uang base IDR, 1 gudang "Gudang Utama", permission baru, role `purchasing`/`viewer`, submenu menu baru.

---

## 11. Daftar reuse — yang TIDAK perlu dibuat

| Komponen | Status | Tindakan |
|---|---|---|
| Tabel `brands` + `size_runs` | Sudah ada + data nyata | **Reuse penuh**. Tidak membuat `brands`/`sizes`/`brand_size_ranges` baru. |
| `BrandController`, `Admin/Brands/*`, model `Brand`/`SizeRun` | Sudah ada | Reuse; hanya tambah kolom is_active/deleted_at bila disepakati (M26) |
| Menu & sidebar | DB-driven | Tambah baris `menus`/`sub_menus` (bukan `navigation_*`) + permission; sidebar langsung tampil |
| Pola CRUD (controller/model/view/pagination/flash) | `BrandController` dsb. | Jadikan template semua CRUD baru |
| `BaseAdminController::renderAdminPage` | Ada | Semua halaman admin baru wajib memakainya (dapat auth + menus gratis) |
| Otorisasi | spatie permission | Tambah permission + role; **tidak perlu** bangun sistem Gate baru dari nol |
| Excel export/import | maatwebsite + `app/Exports` | Reuse untuk ekspor BOM/SPK/PO/GR/stok |
| PDF | dompdf terpasang | Tinggal buat Blade view + `Pdf::loadView()`; tidak perlu install package baru |
| Print browser | `react-to-print` + pola `Print.tsx` | Reuse untuk cetak cepat |
| `flashToast` + Sonner | Ada | Flash success/error otomatis tampil |
| Service `ai-erp-app.service` di :8080 | Aktif | Tidak perlu setup deploy baru untuk batch ini |

---

## 12. Rencana penomoran dokumen transaksional

Format (keputusan leader): `BOM/YYMM/####`, `SPK/YYMM/####`, `PO/YYMM/####`, `GR/YYMM/####` — `####` = 4 digit zero-padded, counter reset per `doc_type` + `period` (YYMM).

**Skema:** tabel `document_sequences` (M24) — `doc_type`, `period`, `last_number`, unique `(doc_type, period)`. Nomor dokumen disimpan di kolom unique masing-masing tabel (`boms.bom_no`, `spk_msp.doc_no`, `purchase_orders.po_no`, `goods_receipts.gr_no`) sebagai **benteng terakhir**.

**Algoritma aman konkurensi** (8 worker `artisan serve` bisa memproses request paralel):

1. Buka transaksi DB (`DB::transaction`).
2. Lock baris counter:
   - MySQL: `SELECT ... FOR UPDATE` pada `document_sequences` untuk `(doc_type, period)`.
   - SQLite: transaksi + `BEGIN IMMEDIATE` (Laravel otomatis via wrapper); SQLite membatalkan writer lain sampai commit.
3. Jika baris belum ada → insert dengan `last_number = 1`; jika ada → `last_number + 1`.
4. Susun nomor `DOC/YYMM/` + `str_pad($n, 4, '0', STR_PAD_LEFT)`.
5. Simpan dokumen; commit.
6. **Retry**: bila `QueryException` unique-violation pada kolom nomor (race ekstrem), ulangi langkah 1–5 maksimal 3× dengan backoff kecil. Unique index menjamin tidak pernah ada dokumen ganda meski retry terjadi.
7. Alternatif sederhana bila traffic rendah: gunakan `INSERT ... ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)` (MySQL) — namun pola lock + retry lebih portabel untuk SQLite test.

**Catatan SQLite `PRAGMA foreign_keys`:** Laravel **sudah mengaktifkan** `foreign_key_constraints` secara default (`config/database.php` baris 40: `'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true)`), sehingga `PRAGMA foreign_keys=ON` otomatis dijalankan per koneksi. Jika tim membuat koneksi SQLite manual (di luar config), wajib menjalankan `PRAGMA foreign_keys=ON` sendiri. Di MySQL/InnoDB FK selalu aktif.

**Perhatian data existing:** `spks.po_number` (varchar, non-unique) adalah nomor PO **customer** pada modul produksi lama — **jangan** dipakai/dipaksa untuk skema `PO/YYMM/####` baru.

---

## 13. Risiko teknis konkret + mitigasi

| # | Risiko | Dampak | Mitigasi |
|---|---|---|---|
| R1 | **Engine DB live MySQL, bukan SQLite** (keputusan card menyebut SQLite) | Rencana "DB tetap SQLite" gagal bila dijalankan | Sudah di-backup (SQLite + mysqldump). Usulan revisi keputusan → bagian 15. Schema tetap portabel dua engine. |
| R2 | **Bentrok nama SPK**: `spks`/`produksi.spks` existing = SPK produksi; PRD minta SPK/MSP baru | Kebingungan user & kode | Tabel baru `spk_msp`, route `admin.spk-msp`, label menu "SPK / MSP". Modul lama tidak disentuh. |
| R3 | **Ukuran sepatu** (`size_runs` = 6D–14D) vs contoh PRD apparel (S/M/L) | Range sizerun BOM harus pakai size milik brand terkait | `bom_lines.size_from_id/size_to_id` FK ke `size_runs.id` (per brand). Jangan buat tabel `sizes` global terpisah. Validasi: size range harus milik brand BOM yang sama. |
| R4 | **ALTER tabel existing** (`brands` + is_active/deleted_at) | Kecil (4 baris) tapi tetap mengubah skema live | Migrasi terpisah M26, `--pretend` dulu, backup sudah ada. Rollback via `down()`. |
| R5 | **Test di SQLite, prod di MySQL** — perbedaan perilaku (strict mode, enum, collation) | Bug hanya muncul di salah satu engine | Migration tanpa enum/json; jalankan `php artisan test` (SQLite) + uji manual staging MySQL; sudah dibuktikan portabel di probe DDL (bagian 14). |
| R6 | **Dua sistem menu** (`menus` vs `navigation_menus` kosong) | Submenu salah tempat = tidak tampil | Menu baru hanya ke `menus`/`sub_menus`. Usul lead: bersihkan/tandai `navigation_*` sebagai deprecated agar tidak dipakai tim lain. |
| R7 | **~230 file aset build belum ter-commit** (public/build, dampak `vp check --fix` lama) | Commit tidak sengaja membawa perubahan aset | Branch kerja dibuat dari `main`; commit hanya file yang relevan. Jangan `git add -A`. `vite.config.ts` sudah ignore `public/**`. |
| R8 | **Wayfinder/Ziggy**: route baru tidak dikenal TS sampai regenerate | Halaman error saat build | Jalankan `npm run build` (atau `vp build`) setelah menambah route; `npm run types:check` wajib sebelum commit frontend. |
| R9 | **Durasi migrate di DB live** | Tabel 3,48 MB → migrasi cepat (< 1–2 detik), downtime minimal | Backup tersedia; jalankan saat jam sepi; `migrate --pretend --force` dulu. |
| R10 | **Penomoran konkuren** (8 worker) | Nomor ganda | unique index + lock/retry (bagian 12). |
| R11 | **Dompdf belum pernah dipakai** (belum ada config) | PDF gagal saat fase 4 | Publish config dompdf di awal fase 4; uji 1 dokumen dulu. |
| R12 | **`brands.code` nullable** (dibuat nullable 25 Nov) | Kode brand bisa kosong | Validasi form baru tetap wajibkan code; data lama dibiarkan. |
| R13 | **Role/permission baru belum ada** (`purchasing`, `viewer`) | Menu tersembunyi / 403 | Seeder role+permission bersamaan dengan migrasi; tempatkan di `DatabaseSeeder`/seeder tersendiri. |

---

## 14. Verifikasi nyata (output perintah, apa adanya)

Semua dijalankan 7 Desember 2026 di `/root/projects/ai-erp-lvl-app` (branch `ai-erp/master-data-dokumen-control`).

### 14.1 Backup

```
/root/backups/ai-erp-pre-fitur-20261207.sqlite.gz   (14.294 bytes, gzip OK)
/root/backups/ai-erp-pre-fitur-mysql-20261207.sql.gz (218.582 bytes, gzip OK)
```

### 14.2 `php artisan about`

```
Laravel Version .. 13.44.1
PHP Version .. 8.5.13
Database .. mysql
```

### 14.3 `php artisan route:list` (sebelum)

```
213 route terdaftar (GET|HEAD|POST|PUT|PATCH|DELETE)
```

### 14.4 `php artisan migrate:status` + `migrate --pretend --force`

```
47 migration, semua status "Ran" (batch 1–4)
$ php artisan migrate --pretend --force
INFO  Nothing to migrate.
```

### 14.5 `php artisan test`

```
{tool: pest, result: passed, tests: 220, passed: 220, assertions: 1082, duration_ms: 11619, risky: 1}
```

### 14.6 Uji DDL rencana pada salinan DB (bukti portabilitas)

Skrip probe memakai **Laravel Schema Builder** (persis seperti migration nanti) dan menjalankan seluruh 25 tabel rencana pada dua database throwaway:

```
== Applying plan on probe_mysql ==   (MySQL 8.4, db ai_erp_audit_probe)
  created warehouses ... created unit_conversions
OK: 25 tables + 3 preflight tables on probe_mysql

== Applying plan on probe_sqlite == (file _audit_probe.sqlite)
  created warehouses ... created unit_conversions
OK: 25 tables + 3 preflight tables on probe_sqlite

probe mysql db dropped
probe sqlite file removed
AUDIT DDL VALIDATION DONE
```

Probe db & file sengaja dihapus setelah uji; tidak ada perubahan pada `ai_erp` live maupun file repo.

---

## 15. Usulan revisi keputusan (wajib dibaca leader)

Fakta audit berikut **membatalkan/menyesuaikan** beberapa keputusan di card. Tidak ada perubahan yang saya lakukan sendiri — hanya usulan + `kanban_comment` ke `t_9fd7ba7b`.

1. **[MENBATALKAN] "DB tetap SQLite untuk batch ini."**
   Fakta: DB live = MySQL 8.4 (`ai_erp`), file sqlite hanya sisa instalasi. Memindah ke SQLite = memindahkan data produksi 3,48 MB + risiko hilangnya perilaku InnoDB.
   **Usulan:** tetap MySQL sebagai DB live; schema tetap portabel (string, bukan enum; text, bukan json) karena **test suite memang berjalan di SQLite `:memory:`** — jadi portabilitas tetap tercapai tanpa mengubah DB produksi. `docs/MIGRASI-MYSQL.md` diubah fungsi menjadi **catatan status & kompatibilitas** (bukan rencana pindah ke MySQL, karena sudah di MySQL).

2. **[MENYESUAIKAN] "Role/permission per menu memakai Gate/Policy."**
   Fakta: repo memakai **spatie `permission:` middleware** + filter menu di `BaseAdminController`; tidak ada Policy bisnis.
   **Usulan:** pertahankan pola spatie untuk route/menu (sudah jalan dan dikenal tim). Gate/Policy ditambah **hanya bila** perlu otorisasi record-level (mis. PO hanya editable oleh pembuat/approver). Role baru yang perlu dibuat: `purchasing`, `viewer`; `gudang` sudah setara `WAREHOUSE`; `admin` sudah setara `super-admin`; `produksi` sudah ada.

3. **[MENYESUAIKAN] "Brand & ukuran memakai master existing (data brands)."**
   Fakta mendukung, dengan catatan: master ukuran yang ada adalah **`size_runs` per brand** (size_name string, data sepatu 6D–14D), bukan tabel `sizes` global.
   **Usulan:** FK sizerun khusus BOM menunjuk `size_runs.id` (bukan tabel `sizes` baru); tambah validasi size range harus milik brand yang sama; tambah `is_active` + `deleted_at` ke `brands` via M26 agar konsisten dengan kebijakan soft delete.

4. **[KONFIRMASI] "Satu dokumen SPK/MSP: tabel `spk_msp` + `spk_msp_lines`."**
   Nama tabel **aman** (tidak bentrok dengan `spks` existing). Syaratnya: label menu "SPK / MSP", route `admin.spk-msp`, dan dokumentasi frontend agar tidak tertukar dengan menu "SPK" di grup Produksi.

---

*Lampiran terkait: `docs/MIGRASI-MYSQL.md` (status DB & kompatibilitas), PRD `RANGKUMAN-AI-ERP.md` (card t_f1f6460a).*
