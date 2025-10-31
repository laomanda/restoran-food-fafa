1) Ringkasan Proyek

Food Fafa adalah sistem restoran berbasis Laravel dengan role terpisah:
Admin: master data, QR meja & reservasi, pengaturan, audit, transaksi (read).
Waiter: lantai (floor), pesanan (orders), KDS, laporan waiter ringan, kelola menu.
Kasir (POS): dashboard POS, daftar order & tutup tagihan (close bill), riwayat transaksi & struk (print), laporan kasir.
Owner: dashboard owner, laporan pemilik, status toko, ringkasan penjualan.

Teknologi front-end TailwindCSS, Alpine.js, ApexCharts, Font Awesome, SweetAlert2, build via Vite. QR code memakai simple-qrcode (SimpleSoftwareIO\QrCode).

2) Stack & Paket
Framework: Laravel 12
DB: MySQL.
Auth/Role: 1 kolom role di tabel users dengan nilai: administrator|waiter|kasir|owner.
Frontend: Tailwind, Alpine.js, ApexCharts, Font Awesome, SweetAlert2.
QR: simple-qrcode
Instal: composer require simplesoftwareio/simple-qrcode
Build: Vite (@vite(['resources/css/app.css','resources/js/app.js']))

3) Setup: Instalasi & Konfigurasi
Clone & install deps
composer install
npm install
cp .env.example .env
php artisan key:generate
.env minimum

APP_NAME="Food Fafa"
APP_URL=http://localhost
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

# Lokasi storage (untuk foto menu)
FILESYSTEM_DISK=public

Migrate & seeding
php artisan migrate
php artisan storage:link

Build front-end

npm run dev   # dev
npm run build # production

4) Skema Data (kolom penting)

Catatan: Kita buat semua query toleran terhadap perbedaan nama kolom; tetapi rekomendasi kolom di bawah akan memberi pengalaman feature lengkap tanpa fallback.

4.1 Tabel users
id, name, email, password, role (administrator|waiter|kasir|owner), timestamps

4.2 Tabel tables (meja)
id, code (unik), name (opsional), status (available|occupied|cleaning|...), timestamps

4.3 Tabel menus
id, name, price, category (opsional), photo_path (opsional), timestamps

4.4 Tabel orders
id, order_no (unik opsional), table_id, waiter_id, status (draft|in_progress|ready|paid|canceled)
ordered_at (opsional; fallback created_at), customer_id (opsional)
service_percent (opsional), tax_percent (opsional)
timestamps

4.5 Tabel order_items
id, order_id, menu_id, qty, price, note (opsional),
modifier_total (opsional; default 0) → penambahan / topping
timestamps

4.6 Tabel transactions
Wajib minimal: id, order_id, paid_at, payment_method atau method, cashier_id (opsional), timestamps
Disarankan: fleksibel – semua query sudah fallback:
subtotal (default 0), discount_total (default 0), service_total (default 0), tax_total (default 0)
total atau grand_total (salah satu cukup, keduanya boleh)
paid_amount (opsional), change_amount (opsional)
status (pending|paid) (opsional, default paid)
note (opsional)

Jika ada kolom yang belum ada, query kita cek pakai Schema::hasColumn() & COALESCE(...) untuk aman.

4.7 Tabel promos & promo_usages (opsional tapi didukung)
promos: id, code, name, type (percentage|nominal), value, min_amount (opsional),
max_uses (opsional), used_count (default 0), is_active (bool), starts_at|ends_at (opsional), show_on_landing (bool), priority (int)
promo_usages: id, promo_id, order_id, discount_amount, timestamps

4.8 Tabel qr_table_tokens
id, table_id, token (random), expires_at (nullable → permanen), timestamps

4.9 Tabel store_settings
id, is_open (bool), closed_reason (nullable), timestamps
Digunakan untuk badge status toko di header semua role.

4.A KDS (opsional)
kds_events: id, status (queued|cooking|done|recalled), dll.

5) Middleware & Akses
Semua route dalam group Route::middleware('auth').

Per role:
administrator: prefix admin → master data, QR & reservasi, setting, audit, dll.

waiter: prefix waiter → dashboard, floor, orders, kelola menu (ditambahkan), KDS, laporan waiter.

kasir: prefix pos → dashboard POS, orders, close bill, transactions, receipt print, reports.

owner: prefix owner → dashboard owner, laporan owner.

Kita menggunakan middleware custom role:<daftar> (sudah tertera di route file).

6) Peta Route Inti
6.1 Publik

GET /public/store-status → JSON { is_open, closed_reason }

GET /public/promos → JSON daftar promo aktif

GET /public/menu-popular?days=&limit= → JSON menu populer

6.2 Admin (contoh penting)

GET admin/qr-tokens/{qrTableToken}/svg → render SVG QR untuk token

Penting: nama parameter route {qrTableToken} agar cocok dengan svg(\App\Models\QrTableToken $qrTableToken)

POST admin/qr-tokens/{id}/regenerate

resource admin/qr-tokens (index, create, store, destroy)

6.3 Waiter

Dashboard, Floor, Orders (index/store/edit), tambah Kelola Menu (resource menus dibuka untuk waiter,administrator)

Global search GET /waiter/search?q= (orders & tables)

Laporan waiter (ringan)

6.4 POS / Kasir (utama)

Dashboard
GET pos/dashboard + feeds:

pos/dashboard/today-hourly

pos/dashboard/methods-pie

pos/dashboard/top-menus-today

pos/dashboard/category-bar-today

pos/dashboard/last-transactions

pos/dashboard/cash-drawer-summary (ops flow kas)

pos/dashboard/category-revenue-split

Orders

GET pos/orders → daftar + filter + cari

GET pos/orders/{order} → detail

GET pos/orders/{order}/summary → ringkasan + Close Bill

PATCH pos/orders/{order}/status → ubah status order (di index/show)

POST pos/orders/{order}/apply-promo → terapkan promo

POST pos/orders/{order}/close-bill → buat transaksi & redirect ke print struk

Transactions

GET pos/transactions → riwayat transaksi

GET pos/transactions/{transaction}/receipt → struk HTML (siap print)

GET pos/transactions/{transaction}/receipt.pdf → PDF (opsional jika disiapkan)

POST pos/transactions/{transaction}/status → ubah status transaksi (jika kolom status ada)

Reports (kasir)

GET pos/reports → halaman laporan + filter tanggal

GET pos/reports/print → print-only laporan periode

6.5 Owner

owner/dashboard, feeds pendapatan & ringkasan

owner/reports/* (mirip kasir tapi cakupan lebih luas)

7) Controller Utama & Tanggung Jawab

Berikut controller POS (kasir) – paling banyak dipakai saat operasional:

7.1 Pos\DashboardController

index: hitung KPI harian (total pendapatan, growth vs kemarin, avg ticket, jumlah transaksi) + unpaid orders, antrian dapur.

todayHourly: omzet per jam (hari ini).

methodsPie: komposisi metode bayar (hari ini).

lastTransactions: transaksi terakhir 10.

topMenusToday: top 5 menu per qty dan revenue.

categoryBarToday: pendapatan per kategori.

Query aman FULL_GROUP_BY; kolom method vs payment_method dideteksi via methodColumn().

7.2 Pos\OrderController

index: daftar order (+filter status all|unpaid|paid|specific, range tanggal, search q), summary count.
Menggunakan groupBy lengkap agar aman FULL_GROUP_BY.

show: detail order, items, subtotal, promos, transaksi terkait, status “lunas atau belum”.

summary: ringkasan + form Close Bill (metode bayar, jumlah dibayar, catatan).

setStatus: ubah status order (misal draft→in_progress→ready→paid).

summaryPrint: varian tampilan print-only ringkasan order (opsional).

7.3 Pos\PaymentController

closeBill(orderId):

Cegah duplikasi: kalau transaksi untuk order tsb sudah ada → redirect ke struk yang ada.

Ambil items (qty, price, modifier_total).

Hitung subtotal, discount_total (ambil dari promo_usages dan/atau order_promos bila ada), service_total & tax_total dari persentase di orders (jika ada), lalu grand total.

Tentukan paid_amount dan change_amount.

Insert ke transactions hanya kolom yang ada (cek via Schema::hasColumn): subtotal/discount/service/tax/total/grand_total/paid_amount/change_amount/payment_method or method/cashier_id/note/paid_at.

Update orders.status='paid'.

Set tables.status='available' jika kolom ada.

Redirect ke struk (HTML) + flash success.

7.4 Pos\TransactionController

index: list transaksi + filter tanggal/metode/kasir.

setStatus: ubah status transaksi (mis. pending ↔ paid) jika kolom status tersedia.

7.5 Pos\ReceiptController

showHtml(transaction): render struk HTML siap print.

Tanpa tombol ubah status di struk (supaya murni cetak).

Normalisasi angka: fallback kalau grand_total tidak ada → pakai total.

Items tampil: qty, price, modifier_total dihitung ke baris.

7.6 Pos\ReportsController

index(Request): list transaksi periode + summary (count/amount/avg ticket) + breakdown metode bayar.

print(Request): tampilan print-only dari data yang sama (tanpa sidebar/layout umum).

Penentuan date column otomatis (paid_at atau created_at).

7.7 Controller lain

Admin\QrTableTokenController: index/create/store/destroy/regenerate + endpoint svg() yang merespon image/svg+xml (dengan fallback teks jika generator gagal).

Route svg harus dideklarasi sebelum resource route dan parameter-nya {qrTableToken} (route-model-binding).

Public\LandingController: storeStatus, promos, popularMenus.

8) View & Layout
8.1 Layout Konsisten per Role

resources/views/layouts/admin.blade.php

resources/views/layouts/waiter.blade.php

resources/views/layouts/pos.blade.php

resources/views/layouts/owner.blade.php

Semua:

Header sticky, badge Status Toko (storeBadge() Alpine) → fetch route('public.store.status').

Sidebar partial masing-masing:

layouts/partials/waiter-sidebar.blade.php

layouts/partials/pos-sidebar.blade.php

layouts/partials/owner-sidebar.blade.php

13) UX/CSS & Konsistensi

Semua layout: header transparan + blur ringan, badge status toko konsisten.

Sidebars role: skema warna & tipografi konsisten (kuning-emas untuk highlight → #ECC000).

Print-only view: tidak include layout → body putih, hanya konten cetak.


15) Alur Kerja Harian (Role Kasir – contoh)
Buka POS Dashboard → pantau KPI & chart.
Orders → cari/pilih order unpaid, cek item.
Buka Summary → isi metode bayar + dibayar → Tutup Tagihan.
Sistem buat transaksi, set order paid, meja available, tampilkan struk → cetak.
Transactions → cek riwayat struk.
Reports → filter tanggal → cetak laporan.

17) Catatan Implementasi Penting

Foto menu tidak tampil: pastikan storage:link sudah dibuat dan photo_path tersimpan rel. ke storage/app/public.

Route penentu:
Pastikan mendeklarasikan:

// QR SVG harus duluan
Route::get('qr-tokens/{qrTableToken}/svg', [AdminQrTokens::class, 'svg'])->name('qr-tokens.svg');
Route::resource('qr-tokens', AdminQrTokens::class)->only(['index','create','store','destroy']);


18) Penutup

Dengan struktur di atas:

Kasir bisa lihat order → close bill → cetak struk → cek riwayat → print laporan tanpa error.

Waiter tetap kelola floor/orders + menu.

Admin mengelola master & QR/reservasi.

Owner punya layout konsisten & bisa memantau performa dan status toko.
