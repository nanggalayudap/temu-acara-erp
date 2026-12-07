# Temu Acara — Event Organizer ERP

**Temu Acara** adalah aplikasi web ERP Event Organizer berbasis **Laravel 13 (PHP 8.4)**, **PostgreSQL (Supabase)**, **Blade**, **Tailwind CSS**, dan **Alpine.js** dengan arsitektur **Modular Monolith**.

## Ringkasan Masalah & Solusi

Operasional Event Organizer sering terpecah antara spreadsheet penawaran, chat negosiasi, kontrak manual, pelacakan vendor, dan rekonsiliasi pembayaran DP/termin. **Temu Acara** menyatukan seluruh siklus hidup acara ke dalam satu sistem terintegrasi dengan kontrol akses per record (anti-IDOR), state machine yang ketat, dan immutability pada dokumen final.

## Alur Bisnis Utama

```text
Service Package -> Order -> Quotation (Versioned) -> Agreement (PDF + Amendments) -> Project -> Tasks -> Review
```

Dilengkapi dengan:
- **Finance**: Invoice berbasis termin (`draft`, `issued`, `partially_paid`, `paid`, `overdue`, `void`) & verifikasi pembayaran idempoten pada `payment_reference`.
- **Vendor Management**: Isolasi tugas vendor serta penyembunyian margin dan biaya internal perusahaan.
- **Notifications, Attachments & Audit Trail**: Notifikasi in-app dan email melalui Laravel Queue, lampiran privat via Signed URL, serta pencatatan `audit_logs`.

---

## Akun Default (Demo)

Setelah menjalankan `php artisan migrate:fresh --seed`, akun berikut otomatis tersedia dengan kata sandi **`password`** untuk semua akun:

| Role | Nama | Email | Kata Sandi |
| :--- | :--- | :--- | :--- |
| `super_admin` | Raka Pratama (Super Admin) | `admin@temuacara.test` | `password` |
| `admin_sales` | Nadia Kusuma (Sales) | `sales@temuacara.test` | `password` |
| `operations_manager` | Bima Santoso (Ops Manager) | `ops@temuacara.test` | `password` |
| `finance` | Sinta Wijaya (Finance) | `finance@temuacara.test` | `password` |
| `project_staff` | Dimas Putra (Project Staff) | `staff@temuacara.test` | `password` |
| `vendor` | Harmoni Audio Visual | `vendor@temuacara.test` | `password` |
| `customer` | PT Nusantara Digital | `customer@temuacara.test` | `password` |

> **Catatan:** Data demo juga sudah mencakup kategori layanan, item, paket, profil vendor, serta 1 contoh transaksi lengkap (`Order` -> `Quotation` -> `Agreement` -> `Project` -> `Tasks` -> `Invoice DP`).

---

## Panduan Penggunaan Aplikasi & Alur Setiap Role

### 1. Customer (`customer@temuacara.test`)
1. **Masuk / Daftar**: Login melalui `/login` atau daftar akun pelanggan baru di `/register`.
2. **Eksplorasi Katalog & Buat Order**: Buka menu **Katalog Layanan**, pilih paket (atau buat order kustom di **Orders -> + Order**), isi nama acara, tanggal, lokasi, estimasi tamu, anggaran, dan kebutuhan teknis.
3. **Tinjau & Negosiasi Quotation**: Saat status order menjadi `Quoted`, buka detail quotation untuk melihat rincian harga. Pelanggan dapat:
   - Mengirim komentar negosiasi.
   - Memilih **Minta Revisi** (dengan alasan) agar tim Sales membuat versi baru (`v2`, `v3`, dst.).
   - Memilih **Setujui & Buat Perjanjian** untuk mengunci kesepakatan secara atomik.
4. **Agreement & Pembayaran**: Setelah disetujui, sistem otomatis membuat **Agreement** (dapat diunduh sebagai **PDF**), **Project** berstatus `Planned`, dan **Invoice DP**. Buka **Finance & Invoices**, pilih invoice terkait, lalu unggah/catat bukti pembayaran menggunakan nomor referensi unik.
5. **Pantau Proyek & Beri Ulasan**: Pantau progres proyek di menu **Projects**. Setelah proyek berstatus `Completed`, isi rating dan ulasan pelanggan pada halaman detail proyek.

### 2. Admin / Sales (`sales@temuacara.test`)
1. **Kelola Katalog**: Tambah/kelola kategori, item layanan, dan paket pada menu **Katalog Layanan** (perubahan harga katalog tidak mengubah transaksi lama).
2. **Tinjau Order**: Buka **Orders**, periksa peringatan bentrok jadwal (`Bentrok`) jika ada acara lain di tanggal yang sama, lalu ubah status order (`Under Review` / `Waiting Customer`).
3. **Buat & Kirim Quotation**: Klik **+ Buat Quotation** dari halaman detail order. Tambahkan baris item, diskon, dan PPN. Jika diskon > 10% atau total ≥ Rp 100.000.000, sistem menandai quotation memerlukan approval Operations Manager sebelum bisa dikirim ke pelanggan.
4. **Revisi Penawaran**: Jika pelanggan meminta revisi (`Revision Requested`), buat versi quotation baru tanpa mengubah versi sebelumnya.
5. **Adendum Perjanjian**: Jika ada perubahan lingkup setelah perjanjian aktif, ajukan adendum dari halaman detail **Agreement**.

### 3. Operations Manager (`ops@temuacara.test`)
1. **Approval Quotation & Adendum**: Setujui quotation bernilai besar/diskon khusus pada halaman detail quotation, serta setujui pengajuan adendum pada halaman detail agreement.
2. **Manajemen Proyek & Tim**: Buka **Projects**, tetapkan **Project Manager** dan anggota tim proyek.
3. **Prasyarat DP & Aktivasi Proyek**: Proyek berstatus `Planned` tidak dapat diubah ke `Ongoing` sebelum DP diverifikasi oleh Finance, kecuali Operations Manager mencentang **Pengecualian DP** dan mengisi alasan resmi (`dp_bypass_reason`).
4. **Task & Dependency**: Buat task/subtask untuk staff internal maupun vendor eksternal. Sistem otomatis menolak self-dependency atau siklus dependency (`A -> B -> A`).
5. **Kelola Vendor & Evaluasi Proyek**: Daftarkan vendor beserta layanannya di menu **Vendors**, serta isi evaluasi internal tim setelah proyek selesai.

### 4. Finance (`finance@temuacara.test`)
1. **Terbitkan Invoice**: Buka **Finance & Invoices** untuk membuat invoice termin (DP, Progress, atau Pelunasan) dari perjanjian aktif, lalu terbitkan (`Issued`).
2. **Prosedur Void Resmi**: Invoice yang sudah diterbitkan tidak dapat diedit langsung; gunakan form **Void Invoice** dengan alasan resmi (hanya jika belum ada pembayaran terverifikasi).
3. **Verifikasi Pembayaran**: Buka detail invoice, periksa catatan pembayaran berstatus `Pending Verification`, lalu klik **Verifikasi** (atau tolak). Saat invoice DP berstatus `Paid`, sistem otomatis menandai `dp_verified = true` pada proyek terkait.

### 5. Project Staff (`staff@temuacara.test`)
1. **Pantau Penugasan**: Buka menu **Projects** atau **Tasks** untuk melihat proyek dan task yang ditugaskan.
2. **Update Progres**: Perbarui status task (`To Do`, `In Progress`, `Blocked`, `Completed`), persentase progres (`0-100%`), dan catatan progres. Progres proyek otomatis dihitung ulang dari rata-rata progres task.

### 6. Vendor (`vendor@temuacara.test`)
1. **Akses Terisolasi**: Vendor hanya melihat proyek dan task yang ditugaskan ke profil vendornya. Data biaya internal (`estimated_cost`) dan margin perusahaan disembunyikan.
2. **Update Progres Task**: Perbarui status dan catatan progres pada task yang menjadi tanggung jawab vendor.

### 7. Super Admin (`admin@temuacara.test`)
- Memiliki akses penuh ke seluruh modul, ditambah menu **Administrasi -> Manajemen Akun** (tambah pengguna, ubah role, aktif/nonaktifkan akun) dan **Audit Trail** (riwayat aktor, aksi, entitas, perubahan nilai, dan IP address).

---

## Aturan Keamanan & Immutability Penting

- **Akun Nonaktif Diblokir**: Pengguna dengan `is_active = false` ditolak saat login dan otomatis dikeluarkan oleh middleware `EnsureUserIsActive`.
- **Anti-IDOR**: Setiap akses ke Order, Quotation, Agreement, Project, Task, Vendor, Invoice, dan Payment diperiksa melalui Laravel Policies per record.
- **Dokumen Final Read-Only**: Quotation `accepted`, Agreement aktif, dan Invoice `issued`/`paid`/`void` tidak dapat dimodifikasi langsung.
- **Lampiran Privat**: File diunggah dengan validasi tipe MIME dan ukuran (maks. 10 MB) dan hanya dapat diunduh melalui Signed URL yang terotorisasi.

---

## Arsitektur Modular Monolith

- `app/Modules/` — 12 modul domain (`Identity`, `Catalog`, `Orders`, `Quotations`, `Agreements`, `Projects`, `Tasks`, `Vendors`, `Finance`, `Reviews`, `Notifications`, `Dashboard`), masing-masing berisi `Actions/`, `Controllers/`, `Models/`, dan `Policies/`.
- `app/Shared/` — `Enums/`, `Exceptions/`, dan `Support/` (`Money`, `DocumentNumberGenerator`, `AuditLogger`, `HasUuidPrimaryKey`).

---

## Setup Lokal

1. Clone repository dan instal dependensi:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```
2. Konfigurasikan koneksi PostgreSQL (Supabase) pada `.env` (`DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`).
3. Jalankan migrasi dan seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Jalankan server lokal dan queue worker:
   ```bash
   php artisan serve
   php artisan queue:work
   ```
5. Jalankan linter & pengujian:
   ```bash
   ./vendor/bin/pint --test
   php artisan test
   ```

## Dokumentasi Teknis

- [Blueprint Sistem](docs/blueprint.md)
- [Arsitektur, State Machine & Immutability](docs/architecture.md)
- [Skema Database](docs/database-schema.md)

---

## Developer

- **Nama**: Nanggala Yuda Pratama
- **Instagram**: [@anggaayudapp](https://www.instagram.com/anggaayudapp)
- **WhatsApp**: [+62 812-3254-1973](https://wa.me/6281232541973)
- **GitHub**: [nanggalayudap](https://github.com/nanggalayudap)
