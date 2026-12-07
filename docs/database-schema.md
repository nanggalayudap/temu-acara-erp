# Skema Database — Temu Acara ERP

Target database: **PostgreSQL (Supabase)** dengan primary key **UUID** pada seluruh entitas bisnis dan tipe `decimal(15,2)` (`numeric(15,2)`) untuk seluruh kolom moneter.

## Ringkasan Tabel Utama

- **Identity**: `users` (ditambah `phone`, `is_active`), `roles`, `permissions`, `model_has_roles`, `model_has_permissions` (Spatie).
- **Catalog**: `service_categories`, `service_items`, `service_packages`, `package_items`.
- **Orders**: `orders` (`order_number` unique), `order_status_histories`.
- **Quotations**: `quotations` (`quotation_number` unique, unique `order_id + version`), `quotation_items`, `quotation_comments`.
- **Agreements**: `agreements` (`agreement_number` unique, `order_id` unique, `quotation_id` unique), `agreement_amendments` (`amendment_number` unique).
- **Projects & Tasks**: `projects` (`project_number` unique, `agreement_id` unique), `project_members`, `tasks` (self-referencing `parent_task_id` dan `depends_on_task_id`), `task_updates`.
- **Vendors**: `vendors`, `vendor_services`.
- **Finance**: `invoices` (`invoice_number` unique), `payments` (`payment_number` unique, `payment_reference` unique).
- **Reviews, Attachments & Audit**: `reviews` (`project_id` unique), `attachments`, `audit_logs`, `notifications`.
