# ERD — Fitur Stock Adjustment Log

## Ringkasan Relasi
- `users (1) ──< (N) stock_adjustments` (setiap penyesuaian dicatat oleh satu pengguna; `ON DELETE RESTRICT` / `CASCADE` sesuai kebutuhan audit)
- `items (1) ──< (N) stock_adjustments` (setiap item memiliki banyak riwayat penyesuaian; `ON DELETE CASCADE`)

## Skema Tabel `stock_adjustments`

| Kolom | Tipe Data | Constraint Basis Data | Keterangan |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | ID unik catatan penyesuaian |
| `item_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> items(id) ON DELETE CASCADE`, `INDEX` | Barang yang disesuaikan stoknya |
| `user_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> users(id) ON DELETE CASCADE`, `INDEX` | Pengguna pencatat penyesuaian |
| `delta` | `INTEGER` | `NOT NULL` | Selisih stok (+ masuk, - keluar, tidak boleh 0) |
| `stock_before` | `INTEGER` | `NOT NULL` | Nilai stok sebelum transaksi |
| `stock_after` | `INTEGER` | `NOT NULL` | Nilai stok sesudah transaksi (>= 0) |
| `reason` | `VARCHAR(255)` | `NULLABLE` | Alasan penyesuaian (wajib >= 10 karakter bila pengurangan > 50%) |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pencatatan |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu pembaruan |
