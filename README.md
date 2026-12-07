# Temu Acara — Event Organizer ERP

**Temu Acara** adalah aplikasi web ERP Event Organizer berbasis **Laravel (PHP 8.4)**, **PostgreSQL (Supabase)**, **Blade**, **Tailwind CSS**, dan **Alpine.js** dengan arsitektur **Modular Monolith**.

## Ringkasan Masalah & Solusi

Operasional Event Organizer sering terpecah antara spreadsheet penawaran, chat negosiasi, kontrak manual, pelacakan vendor, dan rekonsiliasi pembayaran DP/termin. **Temu Acara** menyatukan seluruh siklus hidup acara ke dalam satu sistem terintegrasi dengan kontrol akses per record (anti-IDOR), state machine yang ketat, dan immutability pada dokumen final.

## Alur Bisnis Utama

```text
Service Package -> Order -> Quotation (Versioned) -> Agreement (PDF + Amendments) -> Project -> Tasks -> Review
```

Dilengkapi dengan:
- **Finance**: Invoice (Draft, Issued, Partially Paid, Paid, Overdue, Void) & Payment Verification (idempoten pada `payment_reference`).
- **Vendor Management**: Isolasi tugas vendor serta penyembunyian margin & biaya internal perusahaan.
- **Notifications, Attachments & Audit Trail**: Antrean notifikasi in-app/email, lampiran privat via Signed URL, dan pencatatan `audit_logs`.

## Arsitektur Modular Monolith

- `app/Modules/` — 12 modul domain (`Identity`, `Catalog`, `Orders`, `Quotations`, `Agreements`, `Projects`, `Tasks`, `Vendors`, `Finance`, `Reviews`, `Notifications`, `Dashboard`), masing-masing memiliki `Actions/`, `Controllers/`, `Models/`, dan `Policies/`.
- `app/Shared/` — `Enums/`, `Exceptions/`, dan `Support/` (`Money`, `DocumentNumberGenerator`, `AuditLogger`, `HasUuidPrimaryKey`).
- Aturan bisnis dan transisi status diisolasi di dalam `Actions` menggunakan `DB::transaction()`.

## Daftar Role & Akun Demo

Password seluruh akun demo: `password`

| Role | Email | Tanggung Jawab Utama |
| :--- | :--- | :--- |
| `super_admin` | `admin@temuacara.test` | Akses penuh sistem, manajemen akun/role, audit trail |
| `admin_sales` | `sales@temuacara.test` | Katalog, review order, pembuatan & negosiasi quotation |
| `operations_manager` | `ops@temuacara.test` | Approval quotation/diskon, adendum, proyek, bypass DP resmi, vendor |
| `finance` | `finance@temuacara.test` | Penerbitan & void invoice, verifikasi pembayaran, trigger DP proyek |
| `project_staff` | `staff@temuacara.test` | Eksekusi & pembaruan progres task proyek |
| `vendor` | `vendor@temuacara.test` | Melihat & memperbarui task yang ditugaskan (tanpa melihat margin internal) |
| `customer` | `customer@temuacara.test` | Katalog, pengajuan order, negosiasi quotation, invoice, review |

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
   php artisan migrate --seed
   ```
4. Jalankan server lokal (dan queue worker bila menggunakan `QUEUE_CONNECTION=database`):
   ```bash
   php artisan serve
   php artisan queue:work
   ```
5. Jalankan pengujian & linter:
   ```bash
   ./vendor/bin/pint --test
   php artisan test
   ```

## Dokumentasi Teknis

- [Blueprint Sistem](docs/blueprint.md)
- [Arsitektur, State Machine & Immutability](docs/architecture.md)
- [Skema Database](docs/database-schema.md)
