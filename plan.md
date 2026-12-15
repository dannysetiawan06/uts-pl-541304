# Plan Implementasi — Fitur Stock Adjustment Log

Setiap langkah di bawah ini bersifat atomik (dapat diverifikasi selesai/gagal secara mandiri) dan dipetakan tepat satu komit pada riwayat Git:

1. **Langkah 1 — Dokumen Spesifikasi & Kontrak (`PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`)**
   - Selesai jika keempat berkas spesifikasi tersedia di root repositori dan mencakup aturan bisnis, relasi ERD, serta kontrak OpenAPI lengkap.
2. **Langkah 2 — Migrasi Basis Data & Model `StockAdjustment`**
   - Selesai jika migrasi `create_stock_adjustments_table` berjalan bersih (`php artisan migrate`) dan relasi `Item::adjustments()` serta `StockAdjustment::item()`/`user()` terdefinisi.
3. **Langkah 3 — Pengujian Acceptance Criteria Lebih Dulu (TDD Merah)**
   - Selesai jika `tests/Feature/StockAdjustmentApiTest.php` mencakup AC-1 s/d AC-4 dan gagal (merah) saat dijalankan sebelum implementasi controller/route.
4. **Langkah 4 — Implementasi Endpoint `GET` & `POST /api/items/{id}/adjustments` (TDD Hijau)**
   - Selesai jika seluruh tes pada `StockAdjustmentApiTest` berubah menjadi hijau tanpa mengubah berkas tes, menggunakan transaksi atomik + `lockForUpdate()`.
5. **Langkah 5 — Integrasi Frontend Vue 3 (`ItemsView.vue`) & Verifikasi Docker Compose**
   - Selesai jika tombol & modal *Adjust Stok* + riwayat penyesuaian berfungsi di browser melalui Docker Compose (`http://localhost:8080`).
