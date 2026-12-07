# MIGRASI-MYSQL — Status Engine Database & Catatan Kompatibilitas

> Dokumen ini dibuat sebagai bagian dari audit Fase 0 (card `t_bc4841b5`).
> Rencana awal card: "DB tetap SQLite untuk batch ini; skema portabel MySQL 8 + tulis
> `docs/MIGRASI-MYSQL.md` sebagai rencana (jangan eksekusi)."
>
> **Hasil audit menemukan bahwa migrasi ke MySQL sudah terjadi sebelumnya** — aplikasi
> live sudah berjalan di MySQL. Karena itu dokumen ini berisi (1) status engine yang
> terverifikasi, (2) mengapa anggapan "SQLite" muncul, dan (3) aturan kompatibilitas
> yang wajib dipatuhi semua migration baru. **Tidak ada eksekusi migrasi engine dalam
> dokumen ini.**

---

## 1. Status terverifikasi (7 Desember 2026)

| Item | Nilai | Bukti |
|---|---|---|
| Engine live | **MySQL 8.4.13-0ubuntu0.26.04.2** | `SELECT VERSION();` |
| Database | `ai_erp` @ 127.0.0.1:3306 | `.env` `DB_CONNECTION=mysql` |
| Driver aktif aplikasi | `mysql` | `php artisan about` → `Database .. mysql` |
| Storage engine | InnoDB (semua tabel) | `information_schema.tables` |
| sql_mode | `ONLY_FULL_GROUP_BY, STRICT_TRANS_TABLES, NO_ZERO_IN_DATE, NO_ZERO_DATE, ERROR_FOR_DIVISION_BY_ZERO, NO_ENGINE_SUBSTITUTION` | `SELECT @@sql_mode` |
| Ukuran data | 3,48 MB, 50 tabel | `information_schema` |
| Tabel terbesar | `overtime_employees` (448 KB), `finger_logs` (432 KB) | |
| File SQLite | `database/database.sqlite` (446 KB, 50 tabel) — **sisa instalasi, tidak dipakai live** | `artisan about` tidak memakainya |
| Engine test suite | SQLite `:memory:` | `phpunit.xml` |

## 2. Mengapa muncul anggapan "SQLite"

1. Starter kit Laravel otomatis membuat `database/database.sqlite` dan `config/database.php`
   ber-default `sqlite` (fallback bila `DB_CONNECTION` kosong).
2. `phpunit.xml` memaksa `DB_CONNECTION=sqlite` + `:memory:` untuk seluruh 220 test —
   jadi setiap kali test dijalankan, yang "aktif" memang SQLite.
3. Proyek lain di server yang sama (`skm-ekp-app`) memakai MySQL `skm_ekp`; keduanya
   pernah dibahas bersama sehingga ingatan stack antar-aplikasi mudah tertukar.

## 3. Keputusan engine untuk batch fitur baru

- **Produksi tetap MySQL `ai_erp`** (sudah terlanjur berisi data operasional nyata:
  373 user, 310 employee, 4 brand, 83 spk detail, dll.).
- **Test tetap SQLite `:memory:`** (cepat, memudahkan CI).
- Konsekuensi: **setiap migration baru wajib lulus di kedua engine.** Ini sudah
  dibuktikan pada audit: 25 tabel rencana dieksekusi sukses di MySQL 8.4 (db throwaway
  `ai_erp_audit_probe`) dan SQLite (file throwaway) memakai Schema Builder Laravel.

## 4. Aturan kompatibilitas migration baru (WAJIB)

| Aturan | Alasan |
|---|---|
| Status/kategori = `string(n)` + validasi aplikasi, **bukan `enum()`** | enum tidak ada di SQLite; existing `spks.status` enum adalah warisan lama, jangan ditiru |
| Data JSON = kolom `text` | `json()` tidak berlaku baik di SQLite lama; Laravel tetap bisa cast `array` |
| Tidak memakai `WITHOUT ROWID`, tipe SQLite-only, atau `AUTOINCREMENT` manual | Schema Builder `increments/id()` sudah portabel |
| Angka = `decimal(presisi eksplisit)` (`18,4` qty, `18,2` uang, `18,8` kurs) | int terlalu sempit untuk qty pecahan & kurs |
| Default tanggal eksplisit aman strict mode; hindari `0000-00-00` | MySQL strict mode `NO_ZERO_DATE` |
| FK memakai `foreignId()->constrained()` + `nullOnDelete/restrictOnDelete/cascadeOnDelete` eksplisit | perilaku konsisten di InnoDB & SQLite (Laravel menjalankan `PRAGMA foreign_keys=ON` otomatis, `config/database.php` `foreign_key_constraints => true`) |
| Unique composite via `$table->unique([...])` | didukung dua engine |
| Bila perlu raw SQL, pisahkan per-driver dengan `Schema::getConnection()->getDriverName()` | jaga satu file migration tetap portabel |

## 5. Bila suatu saat benar-benar harus pindah engine (rencana darurat, JANGAN dieksekusi tanpa persetujuan user)

1. Freeze aplikasi (maintenance mode) → backup MySQL: `mysqldump --single-transaction ai_erp`.
2. Ekspor data per tabel ke SQLite via script Eloquent (bukan dump SQL langsung — tipe data
   harus dinormalkan: enum → string, zero-date → NULL, charset → UTF-8).
3. Jalankan `php artisan migrate` pada SQLite tujuan, lalu impor data dengan
   `PRAGMA foreign_keys=OFF` + transaksi per tabel, `PRAGMA foreign_keys=ON` kembali.
4. Verifikasi jumlah baris per tabel sumber vs tujuan.
5. Ganti `DB_CONNECTION` di `.env`, jalankan `php artisan about` + smoke test.
6. Rollback = kembalikan `.env` ke `mysql` (data MySQL tidak dihapus).

Backup yang tersedia saat ini (dibuat 2026-12-07, sebelum pekerjaan apa pun):

```
/root/backups/ai-erp-pre-fitur-20261207.sqlite.gz   # salinan file database.sqlite lama
/root/backups/ai-erp-pre-fitur-mysql-20261207.sql.gz # dump penuh MySQL ai_erp (live)
```

---

*Dokumen terkait: `docs/IMPLEMENTASI-AI-ERP.md` (audit lengkap + daftar migration).*
