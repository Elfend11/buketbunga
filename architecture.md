# SYSTEM ARCHITECTURE DOCUMENT (SAD) (v1.1)
# BLOOMÉ — Flowers & Stories

> **Scope amendment (v1.2):** Retain this document as the original architecture baseline. The current system also includes the Laravel-backed chat/order workflow and Vue 3 alongside Blade/Vite. The [v1.2 amendment](docs/PROJECT-SCOPE-AND-BASELINE-AMENDMENT-v1.2.md) supersedes v1.1 statements that customer/order persistence is excluded. It also governs server-side catalog estimation and the removal of active customer/admin Add-on selectors; legacy Add-on tables remain.
>
> **Order-operations amendment (v1.3):** The application layer now includes report aggregation, accept/reject decisions, final-price revision auditing, location capture, and the `Sedang Dibuat` status. See section 17 and [DOC-022](docs/02-requirements/DOC-022-order-recap-location-decisions-v1.3.md).

## 1. Document Information

- **Nama Dokumen:** System Architecture Document (SAD)
- **Nama Produk / Sistem:** BLOOMÉ — Flowers & Stories
- **Nama Proyek:** Perancangan Sistem Informasi Pemesanan dan Personalisasi Buket Bunga Berbasis Web
- **Project Sponsor / Owner:** Nabila Febriyani (Pemilik Usaha BLOOMÉ)
- **Lokasi Usaha:** Jalan Cipto Mangunkusumo, Simpang Tiga, Loa Janan Ilir, Kota Samarinda, Kalimantan Timur
- **Lead System Architect & DBA:** Elsa Futri
- **System Analyst & Project Manager:** Jayanti Firdasari
- **Frontend Architect & UI/UX Lead:** Riya Monika
- **Versi Dokumen:** 1.1 (Refined Architecture Baseline — Interactive Catalog & Personalization with WhatsApp Ordering)
- **Tanggal Efektif:** 20 November 2026
- **Status Dokumen:** Approved Baseline

> **Current implementation note:** Laravel routes, middleware, controllers, Eloquent models, and services implement both the shared catalog and the customer conversation/order workflow. Blade renders the catalog and admin; Vue 3 powers chat/admin interactions; Vite builds the existing entry points. Catalog estimates are validated and calculated on the server. Chat drafts, quote snapshots, customer approval/revision, and status history use the existing database schema. Payment settlement remains manual/out of scope; no Add-on UI is active.

---

## 2. Architecture Overview

Dokumen **System Architecture Document (SAD) v1.1** ini menetapkan cetak biru arsitektur teknis (*technical architecture blueprint*) untuk sistem informasi **BLOOMÉ — Flowers & Stories**.

Berdasarkan kesepakatan final proses bisnis, **sistem web BLOOMÉ dirancang secara spesifik sebagai platform katalog interaktif dan media konfigurasi personalisasi buket bunga, sedangkan proses transaksi pemesanan, konfirmasi ketersediaan, pembayaran, dan koordinasi pengiriman diteruskan secara langsung melalui WhatsApp.**

Sistem dibangun menggunakan pendekatan **Monolithic Modern** berbasis framework **Laravel (PHP)** dan basis data relasional **MySQL**, dengan menerapkan pola **Three-Layer Architecture** (Presentation Layer, Application Layer, Data Layer). Dengan mengeliminasi modul penyimpanan transaksi dan modul pelacakan status pesanan di web, arsitektur sistem menjadi jauh lebih ramping, cepat, aman, dan mudah dipelihara.

---

## 3. Project Context & Stack

| Parameter Arsitektur | Ketetapan Teknis |
|---|---|
| **Metodologi Pengembangan** | Waterfall (Analisis -> Desain -> Implementasi -> Pengujian -> Deployment). |
| **Pola Arsitektur** | Three-Layer Architecture (Presentation, Application, Data Layer). |
| **Backend Framework** | Laravel 13.43.0 (PHP 8.5.5; constraint Composer `^8.3`). |
| **Frontend Stack** | Laravel Blade Templates, Tailwind CSS / Vanilla CSS, JavaScript, Vite Asset Bundler. |
| **Database Management** | MySQL 8.0+ (Storage Engine: InnoDB, Charset: `utf8mb4_unicode_ci`). |
| **Object-Relational Mapping** | Eloquent ORM & Laravel Database Migrations. |
| **File Storage** | Local Disk Storage (`storage/app/public/products`) dengan symbolic link publik. |
| **Aktor Sistem** | **Customer** (*Guest User*, tanpa login/registrasi) dan **Admin** (1 akun tunggal pemilik toko). |

---

## 4. Architecture Objectives

1. **Modularity & Clean Separation of Concerns:** Memisahkan lapisan tampilan, logika bisnis perakit pesan WhatsApp, dan akses data master produk secara bersih.
2. **Interactive Client-Side Calculation:** Memfasilitasi kalkulasi estimasi total harga dan konfigurasi variasi buket secara instan di sisi browser pelanggan.
3. **Seamless WhatsApp Integration:** Mengompilasi parameter buket pilihan menjadi URL skema WhatsApp baku (`wa.me`) tanpa ketergantungan API pihak ketiga berbayar.
4. **Zero Database Bloat:** Menghilangkan beban penyimpanan transaksi pesanan, pembayaran, dan histori status pesanan di basis data web.
5. **Robust Security & Data Integrity:** Mengamankan dashboard admin melalui enkripsi kata sandi (Bcrypt), proteksi CSRF, sanitasi input XSS, dan validasi berkas foto di sisi server.
6. **Sub-Second Page Load:** Menjamin waktu respon katalog ≤ 1-2 detik pada koneksi internet seluler standar 4G.

---

## 5. Architectural Style: Three-Layer Architecture

Arsitektur aplikasi membagi tanggung jawab komputasi ke dalam tiga lapisan terstruktur:

```mermaid
graph TD
    subgraph Layer1 ["1. Presentation Layer (Antarmuka & Pengalaman Pengguna)"]
        Blade["Blade Views (Catalog, Detail, Personalization, Summary, Admin CRUD)"]
        CSS["Custom CSS / Tailwind Styling (Floral Boutique Theme)"]
        JS["JavaScript Engine (Live Price Estimator & WhatsApp URL Encoder)"]
        Vite["Vite Asset Bundler & Minifier"]
    end

    subgraph Layer2 ["2. Application Layer (Logika Bisnis & Kendali Alur)"]
        Router["HTTP Routing (web.php)"]
        Middleware["Auth Middleware (auth:admin) & CSRF Guard"]
        Requests["Form Request Validators (Product, Category, Options, Add-on)"]
        Controllers["HTTP Controllers (Catalog, Product, Personalization, Settings)"]
        Services["Domain Services (WhatsAppUrlBuilderService, ImageUploadService)"]
    end

    subgraph Layer3 ["3. Data Layer (Persistensi Data & Media)"]
        Models["Eloquent ORM Models (Product, Category, AddOn, Personalization)"]
        MySQL[("MySQL Relational Database (10 Tables)")]
        Storage["Local Disk Storage (Product Images)"]
    end

    Blade --> Router
    Router --> Middleware
    Middleware --> Requests
    Requests --> Controllers
    Controllers --> Services
    Services --> Models
    Models --> MySQL
    Services --> Storage
```

1. **Presentation Layer (Lapisan Presentasi):**
   - Merender halaman etalase publik dan antarmuka manajemen admin menggunakan template Blade.
   - Menyediakan antarmuka interaktif pemilihan personalisasi (swatch warna wrapping, pilihan pita) dan add-on.
   - Menghitung estimasi harga total secara *real-time* via JavaScript di browser.
   - Mengarahkan pelanggan ke WhatsApp dengan URL yang telah di-*encode*.
2. **Application Layer (Lapisan Aplikasi & Bisnis):**
   - Mengendalikan perutean HTTP (*routing*) dan proteksi akses rute admin melalui middleware otentikasi.
   - Memvalidasi seluruh formulir input admin (*Form Request Validation*).
   - Menjalankan logika bisnis penyusunan format teks pesan WhatsApp (`WhatsAppUrlBuilderService`).
   - Mengatur proses unggah, kompresi, dan sanitasi berkas foto produk (`ImageUploadService`).
3. **Data Layer (Lapisan Data):**
   - Mengelola persistensi data master etalase, kategori, opsi personalisasi, add-on, dan konfigurasi toko melalui Eloquent ORM.
   - Menjaga integritas referensial antar tabel menggunakan *foreign key constraints* InnoDB.
   - Menyimpan berkas fisik foto produk pada direktori storage lokal yang aman.

---

## 6. High-Level System Architecture Diagram

```mermaid
flowchart LR
    CustomerBrowser["Customer Device<br>(Mobile / Desktop)"]
    AdminBrowser["Admin Device<br>(Laptop / Mobile)"]
    WhatsAppApp["Aplikasi WhatsApp<br>(Ponsel Pelanggan)"]
    OwnerWhatsApp["WhatsApp Pemilik Usaha<br>(Nabila Febriyani)"]

    subgraph WebServer ["Web Server Environment (Apache / Nginx + PHP 8.5.5)"]
        Router["HTTP Router & Middleware"]
        
        subgraph LaravelApp ["Aplikasi Laravel BLOOMÉ"]
            CatalogMod["Katalog & Filter Modul"]
            ConfigMod["Konfigurator Personalisasi & Add-on"]
            WALinkMod["WhatsApp URL Generator Service"]
            AdminMod["Admin Content Management Modul"]
        end
        
        LocalStorage["Local Storage Disk<br>(storage/app/public/products)"]
    end

    subgraph DBServer ["Database Server"]
        MySQL[("MySQL Database<br>10 Master Tables")]
    end

    CustomerBrowser -->|1. Akses Web & Konfigurasi| Router
    Router --> CatalogMod & ConfigMod
    CatalogMod & ConfigMod --> MySQL
    ConfigMod -->|2. Generate URL wa.me| WALinkMod
    WALinkMod -->|3. Redirect Link Teks Pesan| CustomerBrowser
    CustomerBrowser -->|4. Buka WhatsApp & Kirim Pesan Manual| WhatsAppApp
    WhatsAppApp -->|5. Chat Rincian Pesan Terkirim| OwnerWhatsApp

    AdminBrowser -->|Akses Admin Panel & Kelola Data| Router
    Router --> AdminMod
    AdminMod --> MySQL
    AdminMod -->|Unggah Foto Produk| LocalStorage
```

---

## 7. Application Component Diagram

Sistem terdiri dari komponen modular berikut:

```mermaid
component
    package "Public Catalog Domain" {
        [Catalog Showcase Component]
        [Product Detail View Component]
        [Personalization Selector Component]
        [Add-on Selector Component]
        [Price Estimation Engine (Client JS)]
        [WhatsApp Link Dispatcher]
    }

    package "Admin Management Domain" {
        [Admin Auth Component]
        [Category Management Component]
        [Product Management Component]
        [Gallery Upload Component]
        [Personalization Management Component]
        [Add-on Management Component]
        [Business Settings Component]
    }

    package "Shared Core Services" {
        [WhatsApp URL Builder Service]
        [Image Upload Service]
        [Database Query Service]
    }

    [Product Detail View Component] --> [Personalization Selector Component]
    [Product Detail View Component] --> [Add-on Selector Component]
    [Personalization Selector Component] --> [Price Estimation Engine (Client JS)]
    [Add-on Selector Component] --> [Price Estimation Engine (Client JS)]
    [Price Estimation Engine (Client JS)] --> [WhatsApp Link Dispatcher]
    [WhatsApp Link Dispatcher] --> [WhatsApp URL Builder Service]

    [Product Management Component] --> [Image Upload Service]
    [Product Management Component] --> [Database Query Service]
    [Gallery Upload Component] --> [Image Upload Service]
    [Business Settings Component] --> [Database Query Service]
```

---

## 8. Request & Interaction Data Flow (Sequence Diagrams)

### 8.1 Alur Pelanggan: Katalog, Personalisasi, dan Pengalihan WhatsApp
```mermaid
sequenceDiagram
    autonumber
    actor C as Pelanggan (Customer)
    participant V as Blade View (catalog.show)
    participant JS as Client Script (personalization.js)
    participant WA as Aplikasi WhatsApp
    actor O as Pemilik Usaha (Nabila Febriyani)

    C->>V: Membuka Halaman Detail Produk Buket
    V-->>C: Render Foto, Deskripsi, Opsi Wrapping, Pilihan Pita & Add-on
    C->>JS: Memilih Warna Wrapping & Jenis Pita
    C->>JS: Memilih Add-on (Kartu Ucapan, Boneka) & Menuliskan Catatan
    JS->>JS: Hitung Ulang Estimasi Total Harga secara Real-Time
    JS-->>C: Tampilkan Rincian Estimasi Total Biaya
    C->>JS: Klik Tombol "Pesan via WhatsApp"
    JS->>JS: Susun Template Teks & Encode URL ke https://wa.me/{no_wa}?text={encoded}
    JS-->>C: Buka Tautan WhatsApp
    C->>WA: Aplikasi WhatsApp Terbuka dengan Teks Terisi
    C->>O: Pelanggan Menekan Tombol Kirim Pesan Manual
    Note over C,O: Transaksi, Negosiasi, Pembayaran DP & Delivery dikoordinasikan via WhatsApp
```

### 8.2 Alur Buket Custom via WhatsApp
```mermaid
sequenceDiagram
    autonumber
    actor C as Pelanggan
    participant V as Blade View (custom-bouquet.blade.php)
    participant WA as Aplikasi WhatsApp
    actor O as Pemilik Usaha

    C->>V: Membuka Halaman Custom Bouquet
    V-->>C: Menampilkan Informasi Layanan Custom & Panduan Pemesanan
    C->>V: Klik Tombol "Konsultasi Desain Custom via WhatsApp"
    V-->>C: Buka URL wa.me dengan Template Konsultasi Custom
    C->>WA: WhatsApp Terbuka
    C->>O: Kirim Pesan & Foto Referensi Desain Bebas via Chat
    Note over C,O: Pemilik meninjau bahan dan menaksir harga langsung di WhatsApp
```

### 8.3 Alur Pengelolaan Master Data oleh Admin
```mermaid
sequenceDiagram
    autonumber
    actor A as Admin
    participant V as Admin Dashboard Blade
    participant Ctrl as ProductController
    participant Svc as ImageUploadService
    participant DB as MySQL Database

    A->>V: Input Data Produk Baru & Unggah Foto
    V->>Ctrl: POST /admin/products (Form Request Validated)
    Ctrl->>Svc: Unggah & Kompres Foto Produk ke Storage
    Svc-->>Ctrl: Path Berkas Foto Disimpan
    Ctrl->>DB: Insert Data Produk Baru ke Tabel products
    DB-->>Ctrl: Berhasil Disimpan
    Ctrl-->>V: Redirect dengan Flash Message Sukses
```

---

## 9. Database Architecture (10 Relational Entities)

Basis data sistem dirancang secara efisien menggunakan 10 tabel relasional yang dinormalisasi:

```mermaid
erDiagram
    CATEGORIES ||--o{ PRODUCTS : contains
    PRODUCTS ||--o{ PRODUCT_IMAGES : displays
    PRODUCTS ||--o{ PRODUCT_PERSONALIZATION_OPTIONS : configures
    PERSONALIZATION_OPTIONS ||--|{ PERSONALIZATION_VALUES : defines
    PERSONALIZATION_OPTIONS ||--o{ PRODUCT_PERSONALIZATION_OPTIONS : assigns
    PRODUCTS ||--o{ PRODUCT_ADD_ONS : offers
    ADD_ONS ||--o{ PRODUCT_ADD_ONS : links
    ADMINS ||--o{ BUSINESS_SETTINGS : manages

    ADMINS {
        bigint id PK
        string name
        string email UK
        string password
        string remember_token
        timestamps created_at
    }

    CATEGORIES {
        bigint id PK
        string name UK
        string slug UK
        text description
        boolean is_active
        timestamps created_at
    }

    PRODUCTS {
        bigint id PK
        bigint category_id FK
        string name
        string slug UK
        decimal base_price
        text description
        string main_image
        boolean is_available
        timestamps created_at
    }

    PRODUCT_IMAGES {
        bigint id PK
        bigint product_id FK
        string image_path
        int sort_order
        boolean is_primary
        timestamps created_at
    }

    PERSONALIZATION_OPTIONS {
        bigint id PK
        string name
        string type
        boolean is_required
        timestamps created_at
    }

    PERSONALIZATION_VALUES {
        bigint id PK
        bigint option_id FK
        string value_name
        decimal additional_price
        string color_hex
        boolean is_available
        timestamps created_at
    }

    PRODUCT_PERSONALIZATION_OPTIONS {
        bigint id PK
        bigint product_id FK
        bigint option_id FK
        timestamps created_at
    }

    ADD_ONS {
        bigint id PK
        string name
        decimal price
        text description
        string image_path
        boolean is_available
        timestamps created_at
    }

    PRODUCT_ADD_ONS {
        bigint id PK
        bigint product_id FK
        bigint add_on_id FK
        timestamps created_at
    }

    BUSINESS_SETTINGS {
        bigint id PK
        string key UK
        text value
        string group
        timestamps created_at
    }
```

---

## 10. Laravel Project Directory Architecture

Struktur direktori implementasi kode Laravel disusun rapi dan modular:

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── HomeController.php               # Halaman beranda publik, about, contact
│   │   ├── CatalogController.php            # Katalog publik & halaman detail buket
│   │   ├── CustomBouquetController.php      # Halaman informasi & CTA konsultasi custom
│   │   └── Admin/                           # Controller khusus panel admin
│   │       ├── Auth/LoginController.php     # Otentikasi sesi login/logout admin
│   │       ├── DashboardController.php      # Ringkasan metrik konten katalog
│   │       ├── CategoryController.php       # CRUD kategori buket
│   │       ├── ProductController.php        # CRUD produk & toggle ketersediaan
│   │       ├── ProductGalleryController.php # Manajemen galeri multi-foto buket
│   │       ├── PersonalizationController.php# CRUD opsi & variasi personalisasi
│   │       ├── AddOnController.php          # CRUD item tambahan & penetapan harga
│   │       └── BusinessSettingController.php# Kelola nomor WhatsApp & info toko
│   │
│   ├── Middleware/
│   │   ├── AdminAuthenticate.php            # Proteksi akses rute admin
│   │   └── VerifyCsrfToken.php              # Proteksi token CSRF formulir
│   │
│   └── Requests/                            # Validasi request terisolasi
│       ├── AdminLoginRequest.php
│       ├── StoreProductRequest.php
│       ├── UpdateProductRequest.php
│       ├── StoreCategoryRequest.php
│       ├── StorePersonalizationRequest.php
│       ├── StoreAddOnRequest.php
│       └── UpdateBusinessSettingRequest.php
│
├── Models/                                  # Eloquent ORM Models
│   ├── Admin.php
│   ├── Category.php
│   ├── Product.php
│   ├── ProductImage.php
│   ├── PersonalizationOption.php
│   ├── PersonalizationValue.php
│   ├── ProductPersonalizationOption.php
│   ├── AddOn.php
│   ├── ProductAddOn.php
│   └── BusinessSetting.php
│
└── Services/                                # Reusable Domain Business Services
    ├── WhatsAppUrlBuilderService.php        # Logika pembentukan teks draf pesan & URL wa.me
    └── ImageUploadService.php               # Validasi MIME-type, hashing UUID, & resize gambar
```

---

## 11. Routing Architecture

Rute aplikasi pada file `routes/web.php` dibagi ke dalam rute publik dan rute admin terproteksi:

```php
// =========================================================================
// 1. PUBLIC ROUTES (Dapat Diakses Seluruh Pengunjung Tanpa Login)
// =========================================================================
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/custom-bouquet', [CustomBouquetController::class, 'index'])->name('custom.index');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');

// =========================================================================
// 2. ADMIN AUTHENTICATION ROUTES
// =========================================================================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.submit');
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // =====================================================================
    // 3. PROTECTED ADMIN ROUTES (auth:admin)
    // =====================================================================
    Route::middleware(['auth:admin'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        
        // Master Kategori & Produk
        Route::resource('categories', CategoryController::class);
        Route::resource('products', ProductController::class);
        Route::patch('/products/{id}/availability', [ProductController::class, 'toggleAvailability'])
            ->name('products.availability');
        
        // Galeri Foto Produk
        Route::get('/products/{id}/gallery', [ProductGalleryController::class, 'index'])->name('products.gallery');
        Route::post('/products/{id}/gallery', [ProductGalleryController::class, 'store'])->name('products.gallery.store');
        Route::delete('/gallery/{id}', [ProductGalleryController::class, 'destroy'])->name('gallery.destroy');
        
        // Variasi Personalisasi & Add-on
        Route::resource('personalizations', PersonalizationController::class);
        Route::resource('add-ons', AddOnController::class);
        
        // Pengaturan WhatsApp & Informasi Bisnis
        Route::get('/settings', [BusinessSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [BusinessSettingController::class, 'update'])->name('settings.update');
    });
});
```

---

## 12. File Storage Architecture

Penyimpanan berkas foto produk dikelola menggunakan local storage Laravel yang terisolasi:

- **Direktori Berkas:** `storage/app/public/products/`
- **Akses Publik:** Melalui symbolic link bawaan `public/storage/products/` (`php artisan storage:link`).
- **Keamanan Unggahan Berkas (Upload Security):**
  1. Validasi server-side ketat: format hanya boleh `jpg`, `jpeg`, `png`, `webp`.
  2. Batas ukuran berkas foto maksimal **[Perlu Konfirmasi Owner]** (standar: 2-5 MB).
  3. Sanitasi nama berkas: Nama file asli dibuang dan diganti dengan UUID acak (`Str::uuid() . '.' . $extension`).
  4. Non-Executable Storage: Direktori storage dikonfigurasikan agar tidak mengeksekusi script PHP.

---

## 13. Security Architecture

1. **Autentikasi & Hashing:** Otentikasi admin dilindungi enkripsi kata sandi Bcrypt bawaan Laravel.
2. **Session Security:** Regenerasi ID sesi secara otomatis setelah login sukses untuk mencegah serangan *Session Fixation*.
3. **Proteksi CSRF:** Seluruh form HTTP (POST, PATCH, DELETE) wajib menyertakan direktif `@csrf`.
4. **Pencegahan SQL Injection:** Seluruh manipulasi data menggunakan Eloquent ORM atau parameterized query binding.
5. **Pencegahan XSS:** Output data dinamis di-escape otomatis menggunakan sintaks kurung kurawal ganda Blade `{{ $variable }}`.

---

## 14. Architectural Decisions & Trade-Offs (ADR)

| Keputusan Arsitektur | Pilihan yang Diambil | Alternatif yang Ditolak | Justifikasi & Trade-Off |
|---|---|---|---|
| **ADR-01: Alur Pemesanan** | WhatsApp Direct Hand-off | Web Transaction & Checkout DB | Menghilangkan beban integrasi payment gateway, pencatatan transaksi yang rentan tumpang-tindih, dan cocok dengan kebiasaan pelanggan florist boutique di Samarinda yang menghendaki konsultasi ramah via WA. |
| **ADR-02: Gaya Arsitektur** | Monolithic Laravel Modular | Microservices Architecture | Monolitik sangat ideal untuk tim 3 orang dengan tenggat waktu 30 November 2026; meminimalkan latensi dan kerumitan deployment. |
| **ADR-03: Rendering Engine** | Blade Templates (SSR) + JS Interactivity | Single Page Application (Vue/React) | Server-side rendering Blade memberikan kecepatan muat pertama yang optimal, SEO friendly untuk katalog bunga, dan interaktivitas personalisasi tetap mulus dengan JavaScript ringan. |
| **ADR-04: Kalkulasi Estimasi** | Client-Side Real-Time Estimation | AJAX Server-Side Re-calculation | Menghitung estimasi harga di browser membuat antarmuka terasa sangat responsif (*zero latency*) saat pelanggan mencentang opsi variasi dan add-on. |

---

## 15. Parameter Menunggu Konfirmasi (`[Perlu Konfirmasi Owner]`)

1. Nomor WhatsApp bisnis resmi untuk penerimaan pesanan.
2. Batas ukuran maksimal file foto upload produk admin.
3. Rencana domain dan web hosting production.
4. Frekuensi dan prosedur backup database di hosting.

---

## 16. Architectural Validation & Sign-Off

Arsitektur sistem BLOOMÉ v1.1 ini telah divalidasi memenuhi seluruh kebutuhan fungsional dan teknis, selaras dengan `requirement.md`, `prd.md`, dan `database-design.md`.

**Disahkan Oleh:**  
**Elsa Futri** (Backend Developer & Lead System Architect)  
**Jayanti Firdasari** (Project Manager & System Analyst)  
**Riya Monika** (UI/UX Designer & Frontend Developer)  
Tanggal: 20 November 2026

---

# 17. ADDENDUM ARCHITECTURE v1.3 — ORDER RECAP, DECISIONS, AND FINAL PRICING

## 17.1 Layered responsibility

| Layer | v1.3 responsibility |
|---|---|
| Presentation | Blade dashboard/order views with recap filters, location cards, best-seller list, decision form, final-price form, price history, and `Sedang Dibuat` status styling; Vue 3 chat location form accepts `city`. |
| Application | `AdminDashboardController` and `AdminOrderController` validate filters/actions; `AdminOrderReportService` aggregates recap/statistics; `OrderChatService` enforces decisions, transitions, final pricing, quote reuse, and location updates. |
| Data | `orders` gains location/decision/final-price fields; `order_price_revisions` stores append-only price changes; existing order items/status histories/quote snapshots remain authoritative history. |

Controllers do not calculate totals in the browser or trust submitted totals. Server-side validation and model/service rules remain authoritative.

## 17.2 Component flow

```text
Customer confirmation / chat location
        │
        ▼
OrderChatService / CustomerOrderController
        │ updates delivery_city, address, status
        ▼
orders + order_status_histories + conversation_messages

Owner dashboard ──► AdminOrderReportService ──► orders / order_items
Owner order detail ──► AdminOrderController
        ├── recordOwnerDecision (accept/reject, once)
        ├── updateFinalPriceByOwner (orders.total_amount + order_price_revisions)
        ├── sendQuoteByOwner (saved final total or computed custom fee)
        └── updateStatusByOwner (accepted → processing/crafting → ready → completed)
```

## 17.3 Calculation and data-flow decisions

1. **Recap is query-based, not cached.** The dashboard derives values from current orders/items using active filters. This keeps results consistent with the admin order list but may require query optimization at larger data volumes.
2. **Location is stored, not derived.** `delivery_city` is captured from the customer and snapshotted on the order. The system never infers a city from an account address for recap grouping.
3. **Sales exclusion is centralized.** `Order::SALE_STATUSES` defines the sale set; report queries use it. Rejected/cancelled statuses are outside the set.
4. **Units avoid join multiplication.** `order_items` joins `orders` directly for unit/revenue aggregation; product metadata is not joined into the unit sum.
5. **Decisions are auditable and idempotent.** `owner_accepted_at`/`owner_rejected_at` plus status history provide the audit trail; `hasOwnerDecision()` and status checks prevent repeat decisions.
6. **Final pricing is order-scoped.** `orders.total_amount` changes; `products.price` stays the master catalog price. `order_price_revisions` records the previous/new values and actor.
7. **Quote reuse.** A saved final total is used when sending an offer; if no saved total exists, the server computes base subtotal plus the owner's explicit adjustment. Quote revisions reset the order to owner review and require fresh customer approval.
8. **Status transitions are explicit.** `Order::availableOwnerStatuses()` defines allowed transitions, including `accepted → processing/crafting` and `crafting → ready_for_delivery`. The quote guard prevents production progression before an outstanding quote is approved.
9. **CSRF/auth/authorization remain unchanged.** Admin routes stay behind the admin guard; customer routes remain user-scoped; order policy checks protect customer access.

## 17.4 Performance and indexing

- `orders.delivery_city` is indexed for location filtering/grouping.
- `order_price_revisions(order_id, created_at)` supports per-order history.
- Existing `orders(status, created_at)` and order-item `order_id` indexes support report filters.
- Best-seller and unit queries use direct joins and aggregation; they should be monitored if order volume grows.
- Dashboard report queries are executed per request; a future optimization could cache period aggregates, but no cache is claimed in this increment.

## 17.5 Security and integrity

- Only authenticated admins can set decisions, final prices, or statuses.
- Customers can only confirm/update their own orders and conversations via existing policies/authorization.
- Request validation enforces allowed decision values, positive final totals, date formats, and location length.
- Database constraints (foreign keys, decimal precision, unique order code) protect referential and numeric integrity.
- Price revisions and status histories are append-only audit data; they are not overwritten by later catalog edits.
- No payment gateway, automatic payment verification, or shipping-cost calculation is introduced.

## 17.6 Trade-offs and unresolved items

| Decision | Trade-off |
|---|---|
| Store location as free text | Flexible for any customer location and avoids inventing cities, but values may need normalization later (e.g., "Samarinda" vs "Kota Samarinda"). |
| Compute recap on demand | Always current and simpler, but potentially heavier at large data volume; caching/materialized summaries are future work. |
| Order-level final total | Supports owner pricing without rewriting catalog prices, but requires clear UI communication that catalog price is not the final price. |
| Saved final total reuse | Supports owner pricing workflow, but quote revisions must allow explicit fee changes; the UI shows fee fields during revision. |
| No payment automation | Keeps scope honest; payment/transfer verification remains manual and outside the web system. |

Unresolved operational items: delivery-fee policy, payment/DP verification, refund policy, production deployment/backups, owner UAT, and whether location values should be normalized to a controlled city list.

## 17.7 Verification

Local automated evidence: `php artisan test --compact` passed with 98 tests and 984 assertions, including 6 recap-focused tests and 103 assertions. This addendum documents repository architecture, not production deployment or UAT.
