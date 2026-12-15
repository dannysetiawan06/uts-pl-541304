# PRD — Fitur Stock Adjustment Log (`uts-pl-541304`)

## 1. Masalah
Saat ini aplikasi inventaris UTS hanya menyediakan pengubahan langsung kolom `stock` melalui `PUT /api/items/{id}` tanpa riwayat perubahan dan tanpa validasi aturan bisnis terhadap pengurangan stok ekstrem. Akibatnya, admin tidak dapat melacak siapa yang mengubah stok, berapa selisihnya, maupun mencegah stok berubah menjadi negatif akibat kesalahan input atau permintaan bersamaan.

## 2. Penggunanya Siapa
- **Admin / Staf Gudang Terautentikasi** (pemegang token Sanctum): mencatat penambahan stok masuk (*restock*) atau pengurangan stok keluar (*outbound/write-off*) serta meninjau riwayat perubahan per barang.

## 3. Out of Scope
- Persetujuan berjenjang (*multi-level approval*) dari manajer.
- Integrasi pemindaian barcode/QR atau ekspor laporan CSV/PDF dari halaman frontend.
- Pengembalian otomatis (*undo/rollback*) catatan penyesuaian yang sudah tersimpan.

## 4. Acceptance Criteria
1. **AC-1 (Penambahan & Pengurangan Valid Tercatat Atomik)**: `POST /api/items/{id}/adjustments` dengan `delta` bilangan bulat bukan nol (mis. `+5` atau `-2` pada stok awal `10`) mengembalikan HTTP `201`, memperbarui `items.stock` secara atomik, dan menyimpan catatan `stock_before`, `stock_after`, `delta`, serta `user_id` pada tabel `stock_adjustments`.
2. **AC-2 (Larangan Stok Negatif)**: Jika `items.stock + delta < 0` (mis. stok `5`, `delta = -6`), endpoint wajib menolak dengan HTTP `422` dan tidak mengubah `items.stock` maupun menambah baris di `stock_adjustments`.
3. **AC-3 (Aturan Bisnis Pengurangan Ekstrem >50%)**: Jika `delta < 0` dan `abs(delta) > 0.5 * items.stock` (pengurangan lebih dari 50% stok saat ini), field `reason` wajib diisi dengan panjang minimal 10 karakter; jika kosong atau kurang dari 10 karakter, endpoint wajib menolak dengan HTTP `422`.
4. **AC-4 (Riwayat & Autentikasi)**: `GET /api/items/{id}/adjustments` mengembalikan daftar penyesuaian terbaru (HTTP `200`) untuk pengguna terautentikasi, dan menolak permintaan tanpa token dengan HTTP `401`.
