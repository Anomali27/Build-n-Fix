# Build n Fix

Aplikasi web e-commerce penjualan bahan bangunan dan manajemen inventori multi-cabang berbasis **Laravel 13**, **Eloquent ORM (MySQL)**, dan **Tailwind CSS v4**. Dikembangkan oleh tim **PT Structon** sebagai proyek Sumatif Akhir Semester – Pemrograman Lanjutan.

---

## 📌 Deskripsi Aplikasi

**Build n Fix** adalah platform web terintegrasi untuk penjualan, distribusi, dan pengelolaan stok material bahan bangunan pada jaringan toko multi-cabang. Aplikasi ini menghubungkan pelanggan (*Customer*), staf operasional cabang (*Admin*), dan pemilik bisnis (*Owner*) dalam satu ekosistem berbasis *Role-Based Access Control (RBAC)*:

- **Customer** dapat menjelajahi katalog material bangunan, memeriksa harga dan ketersediaan stok aktual di setiap cabang, berbelanja multi-cabang dalam satu keranjang, memilih metode pemenuhan pesanan (*Pickup* di toko atau *Delivery* ke lokasi proyek), melakukan simulasi pembayaran instan, serta memantau progres pesanan secara *real-time*.
- **Admin Cabang** mengelola operasional harian toko (katalog produk, kategori, mitra pemasok, verifikasi pembayaran, pembaruan tahapan status pesanan pelanggan, serta pengajuan *Restock Request* ke Owner saat stok gudang menipis).
- **Owner** memiliki akses eksekutif lintas cabang untuk memantau performa penjualan, analisis laba bersih & Harga Pokok Penjualan (HPP / COGS), menyetujui atau menolak *Restock Request* dari Admin, melakukan pembelian pengadaan barang langsung ke Supplier (*Direct Purchase Order*), melakukan penyesuaian stok manual (*Stock Adjustment*), serta mengawasi buku besar riwayat mutasi stok (*Stock Movement Ledger*).

---

## ✨ Fitur Utama

Fitur pada **Build n Fix** dikelompokkan berdasarkan hak akses pengguna (*Role-Based Access Control*):

### 🛒 1. Customer
- **Landing Page & Informasi Lokasi Cabang**: Halaman beranda modern dengan katalog unggulan, navigasi kategori populer, testimoni pelanggan, serta halaman direktori lokasi cabang lengkap.
- **Katalog & Pencarian Produk**: Menjelajahi ragam material bangunan dengan fitur pencarian cepat (nama produk, merek, SKU, kategori), filter multi-merek, filter kategori, pengurutan harga/popularitas, serta mode tampilan *Grid* dan *List*.
- **Detail Produk & Transparansi Stok per Cabang**: Menampilkan spesifikasi lengkap produk, rincian harga, serta status ketersediaan stok aktual (*Tersedia*, *Stok Menipis*, *Stok Habis*) di setiap cabang.
- **Multi-Branch Shopping Cart**: Keranjang belanja persisten berbasis database yang mengelompokkan item secara otomatis berdasarkan cabang pilihan, dilengkapi validasi batas stok aktual dan pilihan metode pemenuhan (*Pickup* / *Delivery*) per cabang.
- **Checkout Multi-Metode & Multi-Cabang**: Mendukung checkout seluruh keranjang sekaligus maupun per cabang, kalkulasi ongkos kirim otomatis untuk metode *Delivery* (`Rp 15.000` per cabang pengirim), dan validasi alamat pengiriman.
- **Simulasi Pembayaran Multi-Kanal (Mock Payment)**: Simulasi pembayaran instan melalui *Virtual Account* (BCA, Mandiri, BRI, BNI), *E-Wallet / QRIS* (GoPay, OVO, DANA, ShopeePay), atau *Kartu Kredit/Debit*, lengkap dengan pembuatan kode transaksi otomatis (`PAY-YYYYMMDD-XXX`) dan pemotongan stok atomik menggunakan transaksi database (`DB::transaction` & `lockForUpdate`).
- **Order Center & Real-Time Order Tracking**: Riwayat transaksi terstruktur berdasarkan tab (*Semua*, *Pembayaran Berhasil*, *Lacak Pesanan*, *Selesai*) disertai halaman detail pesanan dan *timeline* pelacakan status interaktif secara *real-time* (mendukung *polling* JSON endpoint `/orders/{order}/status`).
- **Manajemen Profil & Keamanan Akun**: Pengaturan nama profil, informasi akun, serta pembaruan kata sandi terenkripsi.

### 👨‍💼 2. Admin Cabang
- **Admin Operational Dashboard**: Ringkasan metrik operasional (total produk aktif, pesanan masuk, mitra pemasok, peringatan produk dengan stok menipis `<= 10`, dan daftar pesanan terbaru).
- **Manajemen Produk (Full CRUD)**: Penambahan produk baru dengan pembuatan SKU (`PRD-XXX`) & *slug* unik otomatis, pengaturan harga jual serta stok awal per cabang, pemetaan pemasok, pembaruan spesifikasi produk, dan penghapusan produk.
- **Manajemen Kategori (Full CRUD)**: Pengelolaan klasifikasi kategori material konstruksi beserta urutan popularitas dan jumlah produk aktif.
- **Manajemen Mitra Supplier (Full CRUD & Product Assignment)**: Pendataan mitra pemasok (`SUP-XXX`), informasi PIC, kota, rating, serta penugasan produk dan harga pasok (*supply price*) ke masing-masing supplier.
- **Manajemen Pesanan & Riwayat Status (Order Processing)**: Pembaruan status pemrosesan pesanan pelanggan sesuai aturan metode pemenuhan (*Pickup* vs *Delivery*) yang secara otomatis mencatat riwayat audit perubahan status (*Order Status History*).
- **Manajemen & Verifikasi Pembayaran**: Pemantauan seluruh transaksi pembayaran pelanggan, filter berdasarkan cabang/status, serta pembaruan status verifikasi pembayaran.
- **Pengajuan Restock Cabang (Restock Request)**: Mengajukan permohonan pengadaan stok baru (`REQ-YYYYMMDD-XXX`) kepada Owner ketika stok produk di cabang menipis.
- **Monitoring Kartu Stok & Mutasi Stok**: Melihat matriks posisi stok seluruh cabang dan riwayat keluar-masuk barang (*Stock Movements*).

### 👑 3. Owner
- **Owner Executive Dashboard**: Panel komprehensif lintas cabang yang menampilkan ringkasan pendapatan, peringatan stok kritis, daftar *Pending Restock Requests* dari Admin, dan tren performa bisnis.
- **Approval Restock Request & Pengadaan Supplier**: Meninjau permohonan restock dari Admin cabang dengan opsi **Approve** (memilih supplier, menentukan kuantitas disetujui & harga beli/modal aktual, yang otomatis menambah stok cabang, memperbarui HPP produk, serta mencatat log mutasi masuk) atau **Reject** beserta catatan Owner.
- **Direct Purchase Order ke Supplier**: Melakukan pembelian stok langsung dari halaman Supplier (`PO-YYYYMMDD-XXX`) ke cabang tujuan tertentu yang secara otomatis menyelesaikan permintaan restock tertunda untuk produk dan cabang terkait.
- **Manual Stock Adjustment**: Wewenang khusus Owner untuk melakukan penyesuaian stok fisik secara langsung (*Tambah Stok*, *Kurangi Stok*, atau *Set Nilai Stok Baru*) lengkap dengan pencatatan jurnal mutasi (`MOV-YYYY-XXX`).
- **Laporan Analitik Penjualan & Profitabilitas (Sales & Profit Report)**:
  - Analisis **Pendapatan Kotor (Gross Revenue)**, **Total HPP / Modal (COGS)**, **Laba Bersih (Net Profit)**, **Margin Keuntungan (%)**, serta **Total Pengeluaran Belanja Supplier**.
  - Grafik interaktif tren pendapatan bulanan dan harian per cabang.
  - Tabel rincian profitabilitas per produk (jumlah terjual, rata-rata harga jual, rata-rata HPP, total pendapatan, total modal, laba bersih, dan persentase margin).
  - Filter laporan dinamis berdasarkan wilayah cabang (*Semua Cabang*, *Serdam*, *Gajahmada*, *Kota Baru*) dan periode waktu (*Tahun Ini*, *Bulan Ini*, *Bulan Lalu*).

---

## 🛠️ Teknologi yang Digunakan (Technology Stack)

| Lapisan | Teknologi / Package | Keterangan |
|---|---|---|
| **Backend Framework** | **Laravel 13** (PHP `^8.3` / `8.5`) | Arsitektur MVC, Routing, Form Requests, Middleware, Eloquent ORM |
| **Database** | **MySQL / MariaDB** | Penyimpanan relasional dengan transaksi atomik & *row-level locking* |
| **Frontend Templating** | **Laravel Blade** | Modular layouts, reusable components, dan server-side rendering |
| **Styling & UI** | **Tailwind CSS v4** (`@tailwindcss/vite`) | Utility-first CSS framework dengan desain *Modern Industrial* & responsif |
| **Interaktivitas & Grafik** | **Alpine.js & Chart.js** | Modal interaktif, *real-time status polling*, dan visualisasi grafik laporan |
| **Build Tool** | **Vite 8** (`laravel-vite-plugin`) | Bundling aset CSS dan JavaScript berkecepatan tinggi |
| **Code Quality** | **Laravel Pint** | Standarisasi format kode PHP sesuai PSR-12 |
| **Development Environment** | **Laragon, Git & GitHub, Figma** | Server lokal Windows, kolaborasi *version control*, dan desain UI/UX |

---

## 🏗️ Arsitektur & Struktur Kode

Aplikasi ini dibangun mengikuti konvensi standar **Laravel 13** dengan pemisahan tanggung jawab (*Separation of Concerns*) yang ketat:

```mermaid
flowchart LR
    A["HTTP Request"] --> B["Routes (web.php)"]
    B --> C["Middleware (auth, role, branch)"]
    C --> D["Form Request Validation"]
    D --> E["Controller (PascalCase)"]
    E --> F["Eloquent Models & DB Transaction"]
    F --> G["MySQL Database"]
    E --> H["Blade Views & Reusable Components"]
```

### Konvensi Penamaan (Naming Conventions)
Seluruh kode proyek mematuhi standar penamaan resmi Laravel:
- **Routing**: Menggunakan format *kebab-case* untuk URI (`/stock-movements`, `/stock/request-restock`) dan notasi titik (*dot notation*) untuk penamaan rute (`products.index`, `orders.status-json`, `stock.process-request`).
- **Controllers**: Menggunakan *PascalCase* tunggal diakhiri kata `Controller` (`ProductController`, `OrderController`, `StockMovementController`).
- **Form Requests**: Menggunakan *PascalCase* deskriptif di dalam namespace modul (`App\Http\Requests\Order\UpdateOrderStatusRequest`, `App\Http\Requests\Stock\ProcessRestockRequest`).
- **Models**: Menggunakan *PascalCase* bentuk tunggal (`Product`, `BranchStock`, `OrderStatusHistory`, `StockProcurement`) dengan PHP 8 Attributes (`#[Fillable([...])]`, `#[Hidden([...])]`), *type-hinted relations*, *query scopes*, dan *Eloquent casts*.
- **Variabel & Method**: Menggunakan *camelCase* yang deskriptif (`$branchStocks`, `$pendingRequestCount`, `buildSalesReport()`, `trackingTimeline()`).
- **Database (Tabel & Kolom)**: Menggunakan *snake_case* bentuk jamak untuk tabel (`branch_stocks`, `order_status_histories`, `stock_procurements`) dan *snake_case* untuk kolom (`fulfillment_method`, `requested_qty`, `cost_price`).

### Skema Relasi Database (Entity-Relationship)
Basis data aplikasi terdiri dari **13 tabel utama** yang saling berelasi secara utuh:
1. `users` — Menyimpan akun pengguna beserta atribut `role` (`customer`, `admin`, `owner`) dan `branch`.
2. `branches` — Menyimpan data 3 cabang fisik (*Serdam*, *Gajahmada*, *Kota Baru*).
3. `categories` — Menyimpan 18 kategori material konstruksi (`1:N` ke `products`).
4. `products` — Menyimpan master produk material bangunan termasuk `price` dan `cost_price` / HPP (`N:1` ke `categories`).
5. `branch_stocks` — Menyimpan stok dan harga spesifik produk di masing-masing cabang (`N:1` ke `products` dan `branches`).
6. `suppliers` — Menyimpan data mitra pemasok material.
7. `product_supplier` — Tabel *pivot* (*Many-to-Many*) antara `products` dan `suppliers` beserta `supply_price`.
8. `cart_items` — Menyimpan item keranjang belanja pelanggan per cabang beserta pilihan `fulfillment_method`.
9. `orders` — Menyimpan transaksi pesanan pelanggan (`N:1` ke `users` dan `branches`).
10. `order_items` — Menyimpan rincian item produk pada setiap pesanan beserta *snapshot* `unit_price` dan `unit_cost` (`N:1` ke `orders` dan `products`).
11. `payments` — Menyimpan data pembayaran pesanan (`N:1` ke `orders`, `users`, dan `branches`).
12. `order_status_histories` — Menyimpan log audit riwayat perubahan status pesanan (`N:1` ke `orders` dan `users`).
13. `stock_procurements` — Menyimpan transaksi *Restock Request* Admin dan *Direct Purchase Order* Owner ke Supplier.
14. `stock_movements` — Buku besar (*ledger*) seluruh mutasi stok masuk (`in`), keluar (`out`), dan penyesuaian (`adjustment`).

### Struktur Direktori Utama
```text
Build-n-Fix/
├── app/
│   ├── Http/
│   │   ├── Controllers/         # 14 Resource & Action Controllers
│   │   ├── Middleware/          # RoleMiddleware & BranchMiddleware
│   │   └── Requests/            # 21 Form Request Validation classes
│   ├── Models/                  # 13 Eloquent Models dengan relasi & scopes
│   └── Providers/               # AppServiceProvider
├── bootstrap/
│   └── app.php                  # Konfigurasi routing & alias middleware
├── database/
│   ├── factories/               # UserFactory untuk data seeding
│   ├── migrations/              # 16 file migrasi skema database
│   └── seeders/                 # 8 Seeder komprehensif (Branch, Category, Product, Order, dll.)
├── public/                      # Aset publik & gambar katalog produk/kategori/lokasi
├── resources/
│   ├── css/                     # Konfigurasi Tailwind CSS v4
│   ├── js/                      # Script interaktivitas frontend
│   └── views/
│       ├── layouts/             # Master layout reusable (app, auth, dll.)
│       ├── components/          # Komponen Blade modular (navbar, sidebar, cards, badges)
│       ├── auth/                # Halaman Login & Register
│       ├── home/                # Landing page Customer
│       ├── locations/           # Direktori lokasi cabang
│       ├── products/            # Katalog, detail, & form CRUD produk
│       ├── categories/          # Manajemen kategori
│       ├── cart/                # Keranjang belanja multi-cabang
│       ├── checkout/            # Alur checkout & simulasi pembayaran
│       ├── orders/              # Order center, detail pesanan, & real-time tracking
│       ├── payments/            # Monitoring & verifikasi pembayaran
│       ├── stock/               # Kartu stok cabang, restock request, & stock adjustment
│       ├── stock-movements/     # Buku besar riwayat mutasi stok
│       ├── suppliers/           # Manajemen supplier & direct purchase order
│       ├── dashboard/           # Multi-role dashboard (Admin & Owner)
│       ├── reports/             # Laporan analitik penjualan & laba bersih
│       └── profile/             # Pengaturan profil & kata sandi
└── routes/
    └── web.php                  # Definisi seluruh rute web aplikasi
```

---

## ⚙️ Panduan Instalasi & Konfigurasi

Ikuti langkah-langkah berikut untuk menjalankan aplikasi **Build n Fix** di lingkungan lokal Anda:

### Prasyarat Sistem
- **PHP** >= 8.3 (direkomendasikan PHP 8.4 / 8.5) beserta ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`.
- **Composer** >= 2.x
- **Node.js** >= 20.x & **NPM**
- **MySQL / MariaDB** (atau menggunakan **Laragon** / XAMPP)

### Langkah Instalasi

1. **Clone Repositori**
   ```bash
   git clone https://github.com/Anomali27/Build-n-Fix.git
   cd Build-n-Fix
   ```

2. **Instal Dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi Environment (`.env`)**
   Salin file `.env.example` menjadi `.env` dan buat *application key*:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database di dalam file `.env` (buat database bernama `build-n-fix` di MySQL/Laragon Anda):
   ```env
   APP_NAME="Build n Fix"
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=build-n-fix
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Jalankan Migrasi & Database Seeder**
   Perintah ini akan membuat seluruh tabel beserta data awal (3 cabang, 18 kategori, katalog produk lengkap, stok per cabang, 7 mitra supplier, akun pengguna tiap role, sampel pesanan, dan riwayat mutasi stok):
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Build Aset Frontend & Jalankan Server**
   ```bash
   npm run build
   php artisan serve
   ```
   Atau jalankan server development secara bersamaan dengan Vite:
   ```bash
   composer run dev
   ```
   Akses aplikasi melalui browser di `http://localhost:8000` (atau melalui virtual host Laragon `http://build-n-fix.test`).

---

## 🔐 Panduan Penggunaan & Akun Demo

Setelah menjalankan `php artisan migrate:fresh --seed`, Anda dapat masuk (*Login*) menggunakan akun demo bawaan berikut untuk menguji seluruh fitur berdasarkan perannya:

| Role | Nama Akun | Email | Password | Cakupan Cabang |
|---|---|---|---|---|
| **Customer** | Customer | `customer@gmail.com` | `password` | Seluruh Cabang (Belanja) |
| **Admin** | Admin Serdam | `admin.serdam@gmail.com` | `password` | Cabang Serdam |
| **Admin** | Admin Gajahmada | `admin.gajahmada@gmail.com` | `password` | Cabang Gajahmada |
| **Admin** | Admin Kota Baru | `admin.kotabaru@gmail.com` | `password` | Cabang Kota Baru |
| **Owner** | Owner | `owner@gmail.com` | `password` | Seluruh Cabang (`all`) |

### Skenario Pengujian Alur Utama (End-to-End Workflow)
1. **Alur Belanja Customer**:
   - Login sebagai **Customer** (`customer@gmail.com`) atau daftar akun baru di `/register`.
   - Pilih produk dari katalog (`/products`), pilih cabang toko dan metode pemenuhan (*Pickup* / *Delivery*), lalu tambahkan ke keranjang (`/cart`).
   - Lanjutkan ke halaman Checkout (`/checkout`), lengkapi informasi pengiriman, dan selesaikan simulasi pembayaran di `/checkout/payment`.
   - Pantau tahapan status pesanan secara *real-time* di menu **Pesanan Saya** (`/orders`).
2. **Alur Operasional Admin**:
   - Login sebagai **Admin Cabang** (`admin.serdam@gmail.com`).
   - Buka menu **Orders** (`/orders`) untuk memperbarui tahapan status pesanan pelanggan (misal dari *Menunggu Diproses* -> *Sedang Disiapkan* -> *Siap Diambil* / *Sedang Diantar* -> *Pesanan Selesai*).
   - Buka menu **Stock** (`/stock`), lalu klik **Ajukan Restock ke Owner** pada produk yang stoknya menipis.
3. **Alur Eksekutif & Pengadaan Owner**:
   - Login sebagai **Owner** (`owner@gmail.com`).
   - Buka menu **Stock** (`/stock`) untuk menyetujui (*Approve*) permohonan restock dari Admin atau melakukan pembelian stok langsung di menu **Suppliers** (`/suppliers`).
   - Buka menu **Reports** (`/reports`) untuk melihat laporan pendapatan kotor, HPP, laba bersih, dan margin keuntungan per produk maupun per cabang.

---

## 📍 Daftar Cabang Operasional

Build n Fix beroperasi di 3 lokasi cabang utama di wilayah Pontianak dan Kubu Raya:
1. **Cabang Serdam** — Jl. Sungai Raya Dalam, Komp. Ruko Pesona Serdam No. 05, Kubu Raya.
2. **Cabang Gajahmada** — Jl. Gajah Mada, Komp. Ruko Gajah Mada Square No. 12, Pontianak Selatan.
3. **Cabang Kota Baru** — Jl. Prof. M. Yamin, Komp. Ruko Kota Baru Indah No. 08, Pontianak Selatan.

---

## 🤝 Kontribusi & Alur Kerja Tim (GitHub Workflow)

Pengembangan proyek **Build n Fix** oleh tim **PT Structon** dilakukan secara kolaboratif menggunakan Git & GitHub dengan alur kerja berbasis *feature branch* dan *Pull Request*:

1. Setiap anggota tim bekerja pada *branch* terdedikasi sesuai modul/fitur yang dikerjakan (`admin`, `owner`, `vincent`, `feat/database-migration`).
2. Setiap perubahan dikomit secara berkala dengan pesan komit yang jelas dan terstruktur.
3. Penggabungan kode ke branch utama (`main`) dilakukan melalui mekanisme **Pull Request (PR)** dan peninjauan kode (*code review*) untuk menjaga stabilitas aplikasi serta konsistensi standar kode (Laravel Pint PSR-12).

### Anggota Tim Pengembang (PT Structon)

| Nama | Peran & Kontribusi Utama |
|---|---|
| **Aricks Wijaya** | UI/UX Designer & Frontend Layouting |
| **David Wijaya** | UI/UX Designer & Component Styling |
| **Edward Cornelius** | Full-Stack Developer (Front-End & Back-End Architecture) |
| **Vincent William** | Full-Stack Developer (Front-End & Back-End Integration) |

---

