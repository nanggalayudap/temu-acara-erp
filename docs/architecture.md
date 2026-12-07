# Arsitektur, State Machine & Immutability

## 1. Pola Modular Monolith
- Setiap modul di `app/Modules/<Module>/` terstruktur menjadi `Models/`, `Actions/`, `Policies/`, dan `Controllers/`.
- Seluruh transisi status dan mutasi lintas-entitas wajib berjalan melalui Action/Service di dalam `DB::transaction()`.
- Perhitungan moneter menggunakan `App\Shared\Support\Money` berbasis integer sen untuk menghindari ketidakakuratan floating-point.

## 2. State Machine

### Order (`OrderStatus`)
- `submitted` -> `under_review` | `rejected` | `cancelled`
- `under_review` -> `waiting_customer` | `quoted` | `rejected` | `cancelled`
- `waiting_customer` -> `under_review` | `quoted` | `cancelled`
- `quoted` -> `accepted` | `under_review` | `rejected` | `cancelled`
- Final states: `accepted`, `rejected`, `cancelled`

### Quotation (`QuotationStatus`)
- `draft` -> `sent` (memerlukan `approved_by` bila `requires_manager_approval = true`)
- `sent` -> `revision_requested` | `accepted` | `rejected` | `expired`
- `revision_requested` -> `expired` (revisi dibuat sebagai versi baru `version + 1`)
- Final states: `accepted`, `rejected`, `expired`

### Project (`ProjectStatus`)
- `planned` -> `ongoing` (wajib `dp_verified = true` atau `dp_bypass_approved_by` + `dp_bypass_reason`) | `on_hold` | `cancelled`
- `ongoing` -> `on_hold` | `completed` | `cancelled`
- `on_hold` -> `ongoing` | `cancelled`

### Invoice (`InvoiceStatus`)
- `draft` -> `issued` -> `partially_paid` -> `paid`
- `void` hanya dapat dilakukan pada invoice yang belum memiliki pembayaran terverifikasi.

## 3. Aturan Immutability & Anti-IDOR
- **Catalog**: Perubahan harga pada `service_items` atau `service_packages` tidak memengaruhi `quotation_items` yang sudah dibuat.
- **Quotation**: Versi yang sudah `accepted` atau `sent` tidak pernah diedit; revisi selalu membuat versi baru.
- **Agreement**: Dokumen perjanjian final bersifat read-only; perubahan nilai/lingkup dicatat melalui `agreement_amendments`.
- **Invoice**: Invoice berstatus selain `draft` tidak dapat diedit langsung dan hanya dapat dibatalkan via `VoidInvoiceAction`.
- **Anti-IDOR**: Setiap akses record diperiksa melalui Laravel Policies (`OrderPolicy`, `QuotationPolicy`, `AgreementPolicy`, `ProjectPolicy`, `TaskPolicy`, `VendorPolicy`, `InvoicePolicy`, `PaymentPolicy`, `ReviewPolicy`).
