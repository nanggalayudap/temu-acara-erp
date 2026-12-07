# Blueprint Sistem — Temu Acara ERP

## 1. Tujuan Sistem
Temu Acara dirancang sebagai ERP Event Organizer end-to-end dengan satu sumber kebenaran (single source of truth) untuk katalog layanan, pemesanan, negosiasi penawaran berversi, perjanjian legal, eksekusi proyek dan task, koordinasi vendor, serta penagihan keuangan.

## 2. Modul Domain (`app/Modules/`)
1. **Identity**: Autentikasi session Laravel, pemblokiran akun nonaktif (`EnsureUserIsActive`), manajemen akun & role Spatie (`super_admin`, `admin_sales`, `operations_manager`, `finance`, `project_staff`, `vendor`, `customer`).
2. **Catalog**: Kategori layanan, item layanan, paket layanan, dan komposisi `package_items`.
3. **Orders**: Pengajuan order oleh pelanggan, deteksi bentrok jadwal (`conflict_warning`), dan riwayat status (`order_status_histories`).
4. **Quotations**: Penawaran berversi (`order_id + version` unique), snapshot item, komentar negosiasi, serta approval Operations Manager untuk diskon >10% atau nilai >= Rp 100.000.000.
5. **Agreements**: Pembuatan perjanjian atomik saat quotation disetujui, ekspor PDF (DomPDF), dan adendum (`agreement_amendments`).
6. **Projects**: Pembuatan proyek otomatis setelah agreement aktif, prasyarat DP terverifikasi sebelum `ongoing` (atau pengecualian eksplisit Operations Manager).
7. **Tasks**: Task & subtask (`parent_task_id`), dependency antar-task (`depends_on_task_id`) dengan pencegahan self-dependency dan cycle, serta `task_updates`.
8. **Vendors**: Profil vendor, layanan vendor, dan isolasi tampilan vendor agar margin/biaya internal tidak terekspos.
9. **Finance**: Invoice berbasis termin (DP, Progress, Pelunasan), prosedur void resmi, dan pencatatan pembayaran idempoten (`payment_reference` unique).
10. **Reviews**: Rating & ulasan pelanggan pasca-proyek selesai serta evaluasi internal tim.
11. **Notifications**: Notifikasi database & email via Laravel Queue, lampiran privat dengan Signed URL, dan `audit_logs`.
12. **Dashboard**: Ringkasan KPI sesuai role pengguna.
