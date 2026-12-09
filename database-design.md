# DATABASE DESIGN SPECIFICATION & DATA DICTIONARY (v1.1)
# BLOOMÉ — Flowers & Stories

> **Scope amendment (v1.2):** The 10-entity catalog design below is the original baseline. The current root migration set also contains users, conversations, conversation messages, orders, order items, and order status histories. See the [v1.2 amendment](docs/PROJECT-SCOPE-AND-BASELINE-AMENDMENT-v1.2.md); do not treat the v1.1 statement that orders/customer accounts are absent as current, and do not infer production migration state from these files. Add-on tables and pivots remain for compatibility/history, but Add-on selection and management are excluded from active UI.
>
> **Order-recap amendment (v1.3):** Orders now also store `delivery_city`, `owner_rejected_at`, `rejection_reason`, and `final_price_confirmed_at`. A new `order_price_revisions` audit table records final-price changes. See section 9 and [DOC-022](docs/02-requirements/DOC-022-order-recap-location-decisions-v1.3.md).

## 1. Document Information

- **Nama Dokumen:** Database Design Specification & Data Dictionary
- **Nama Sistem:** BLOOMÉ — Flowers & Stories
- **Nama Proyek:** Perancangan Sistem Informasi Pemesanan dan Personalisasi Buket Bunga Berbasis Web
- **Lead Database Administrator & Backend Architect:** Elsa Futri
- **Lead System Analyst & Project Manager:** Jayanti Firdasari
- **Frontend Developer & UI/UX Designer:** Riya Monika
- **Project Sponsor / Owner:** Nabila Febriyani
- **Lokasi Usaha:** Jl. Cipto Mangunkusumo, Simpang Tiga, Loa Janan Ilir, Samarinda
- **Database Engine:** MySQL 8.0+ (Storage Engine: InnoDB)
- **Character Set / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`
- **Versi Dokumen:** 1.1 (Refined Catalog & Personalization Baseline — Pemesanan via WhatsApp)
- **Tanggal Efektif:** 20 November 2026
- **Status Dokumen:** Approved Baseline

> **Current implementation note:** Root migrations define the persistent customer/chat/order workflow in addition to the v1.1 catalog tables. Order and quote snapshots preserve the agreed item, personalization, and price details. Add-on records are not available in the local database audited on 7 December 2026; retaining their schema does not imply active support in current ordering UI.

---

## 2. Database Overview & Design Principles (Revisi v1.1)

Berdasarkan kesepakatan final proses bisnis proyek, **website BLOOMÉ berfungsi sebagai katalog interaktif dan media konfigurasi personalisasi buket bunga, sedangkan pencatatan pesanan resmi, verifikasi pembayaran, negosiasi harga, dan koordinasi pengiriman dilakukan secara langsung melalui WhatsApp.**

Dengan demikian, arsitektur basis data difokuskan sepenuhnya untuk mendukung pengelolaan konten etalase, variasi personalisasi dinamis, add-on tambahan, galeri foto, serta parameter konfigurasi toko. **Tabel transaksi, pembayaran, riwayat status pesanan, dan akun pelanggan tidak disimpan di basis data web.**

### 2.1 Prinsip Perancangan Basis Data
1. **Normalisasi Hingga Bentuk Ketiga (3NF):** Struktur tabel dinormalisasi secara ketat guna mengeliminasi redundansi data tanpa mengorbankan performa kueri katalog publik.
2. **Fleksibilitas Relasi Personalisasi & Add-on (Many-to-Many):** Pilihan personalisasi (seperti warna wrapping dan variasi pita) serta add-on (seperti kartu ucapan, topper, dan boneka) direlasikan secara modular melalui tabel pivot, sehingga admin dapat mengaitkan opsi yang relevan ke produk tertentu secara dinamis.
3. **Integritas Relasional Penuh (*Referential Integrity*):** Memanfaatkan *Foreign Key Constraints* mesin InnoDB dengan aturan penghapusan berjenjang (`CASCADE` untuk galeri/pivot dan `RESTRICT` untuk kategori utama) guna menjaga konsistensi data.
4. **Performa Tinggi & Zero-Bloat:** Karena tidak menyimpan transaksi yang terjadi di WhatsApp, basis data tetap sangat ringan, cepat diakses (*sub-second response time*), dan mudah dicadangkan (*backup & restore*).

---

## 3. Entity Relationship Diagram (ERD)

Skema relasional mencakup **10 Entitas Terpadu**:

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

## 4. Kamus Data Lengkap (Detailed Data Dictionary)

### 4.1 Tabel: `admins`
Menyimpan data otentikasi administrator tunggal (pemilik usaha / Nabila Febriyani).
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key akun admin. |
| `name` | VARCHAR(100) | NO | - | - | Nama lengkap pemilik usaha (Nabila Febriyani). |
| `email` | VARCHAR(150) | NO | UK | - | Alamat email resmi untuk login (unik). |
| `password` | VARCHAR(255) | NO | - | - | Hash kata sandi terenkripsi (Bcrypt / Argon2id). |
| `remember_token` | VARCHAR(100) | YES | - | NULL | Token sesi login persisten bawaan Laravel. |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu pembuatan akun. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu pembaruan akun. |

---

### 4.2 Tabel: `categories`
Menyimpan kelompok kategori produk buket bunga (contoh: Buket Bunga, Buket Uang, Buket Snack, Buket Boneka).
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key kelompok kategori. |
| `name` | VARCHAR(100) | NO | UK | - | Nama kategori unik (e.g. *Buket Bunga*, *Buket Uang*). |
| `slug` | VARCHAR(120) | NO | UK | - | URL-friendly slug unik (e.g. `buket-bunga`). |
| `description` | TEXT | YES | - | NULL | Penjelasan singkat kelompok produk kategori. |
| `is_active` | BOOLEAN | NO | INDEX | 1 | Status aktif kategori (1 = Tampil di web, 0 = Nonaktif). |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu kategori ditambahkan. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu kategori terakhir diubah. |

---

### 4.3 Tabel: `products`
Menyimpan katalog master produk buket yang dipublikasikan pada etalase web.
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key produk buket. |
| `category_id` | BIGINT UNSIGNED | NO | FK | - | Relasi ke `categories.id` (`ON DELETE RESTRICT`). |
| `name` | VARCHAR(150) | NO | - | - | Nama produk buket (e.g. *Rose Romance Deluxe*). |
| `slug` | VARCHAR(180) | NO | UK | - | Slug URL unik produk buket. |
| `base_price` | DECIMAL(12,2) | NO | - | - | Harga dasar produk buket dalam Rupiah **[Perlu Konfirmasi Owner]**. |
| `description` | TEXT | YES | - | NULL | Deskripsi detail bunga, bahan, dimensi, dan catatan pengerjaan. |
| `main_image` | VARCHAR(255) | YES | - | NULL | Path berkas foto utama etalase produk pada storage lokal. |
| `is_available` | BOOLEAN | NO | INDEX | 1 | Ketersediaan slot pembuatan (1 = Tersedia, 0 = Penuh/Kosong). |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu produk ditambahkan. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu produk terakhir diperbarui. |

---

### 4.4 Tabel: `product_images`
Menyimpan galeri foto tambahan untuk memberikan gambaran detail multi-sudut buket kepada pelanggan.
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key galeri gambar. |
| `product_id` | BIGINT UNSIGNED | NO | FK | - | Relasi ke `products.id` (`ON DELETE CASCADE`). |
| `image_path` | VARCHAR(255) | NO | - | - | Path berkas gambar tersimpan di storage lokal. |
| `sort_order` | INT UNSIGNED | NO | - | 0 | Urutan tampilan foto pada slider galeri halaman detail. |
| `is_primary` | BOOLEAN | NO | - | 0 | Penanda apakah foto berfungsi sebagai thumbnail utama. |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu gambar diunggah. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu gambar diperbarui. |

---

### 4.5 Tabel: `personalization_options`
Menyimpan kelompok opsi personalisasi buket (contoh: *Warna Wrapping Paper, Warna Pita Satin, Nuansa Warna Isian*).
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key kelompok opsi personalisasi. |
| `name` | VARCHAR(100) | NO | - | - | Nama opsi personalisasi (e.g. *Warna Kertas Wrapping*). |
| `type` | VARCHAR(50) | NO | - | 'select' | Tipe antarmuka UI (`select`, `radio`, `color_swatch`). |
| `is_required` | BOOLEAN | NO | - | 0 | Wajib dipilih oleh pelanggan atau opsional. |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu opsi dibuat. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu opsi diperbarui. |

---

### 4.6 Tabel: `personalization_values`
Menyimpan variasi nilai spesifik dari setiap kelompok opsi personalisasi.
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key nilai variasi personalisasi. |
| `option_id` | BIGINT UNSIGNED | NO | FK | - | Relasi ke `personalization_options.id` (`ON DELETE CASCADE`). |
| `value_name` | VARCHAR(100) | NO | - | - | Nama nilai variasi (e.g. *Blush Pink, Sage Green, Champagne*). |
| `additional_price` | DECIMAL(12,2) | NO | - | 0.00 | Biaya tambahan jika variasi ini dipilih **[Perlu Konfirmasi Owner]**. |
| `color_hex` | VARCHAR(20) | YES | - | NULL | Kode warna hex untuk swatch UI (e.g. `#E99AAF`, `#A8B5A0`). |
| `is_available` | BOOLEAN | NO | INDEX | 1 | Status stok variasi (1 = Tersedia, 0 = Kosong). |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu variasi dibuat. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu variasi diubah. |

---

### 4.7 Tabel: `product_personalization_options` (Pivot Table)
Menghubungkan opsi personalisasi mana saja yang diaktifkan untuk suatu produk buket tertentu.
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key relasi. |
| `product_id` | BIGINT UNSIGNED | NO | FK | - | Relasi ke `products.id` (`ON DELETE CASCADE`). |
| `option_id` | BIGINT UNSIGNED | NO | FK | - | Relasi ke `personalization_options.id` (`ON DELETE CASCADE`). |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu relasi dikonfigurasi. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu relasi diperbarui. |

---

### 4.8 Tabel: `add_ons`
Menyimpan master data item tambahan pelengkap buket (contoh: *Kartu Ucapan Custom, Topper Wisuda Akrilik, Boneka Wisuda Mini, Lampu LED String, Paper Bag Premium*).
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key add-on. |
| `name` | VARCHAR(100) | NO | - | - | Nama item add-on (e.g. *Lampu LED String Fairy Lights*). |
| `price` | DECIMAL(12,2) | NO | - | 0.00 | Harga satuan add-on dalam Rupiah **[Perlu Konfirmasi Owner]**. |
| `description` | TEXT | YES | - | NULL | Deskripsi singkat item tambahan. |
| `image_path` | VARCHAR(255) | YES | - | NULL | Path foto thumbnail item add-on. |
| `is_available` | BOOLEAN | NO | INDEX | 1 | Status ketersediaan item (1 = Tersedia, 0 = Habis). |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu add-on dibuat. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu add-on diperbarui. |

---

### 4.9 Tabel: `product_add_ons` (Pivot Table)
Menghubungkan item add-on yang diizinkan untuk produk buket tertentu.
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key relasi add-on produk. |
| `product_id` | BIGINT UNSIGNED | NO | FK | - | Relasi ke `products.id` (`ON DELETE CASCADE`). |
| `add_on_id` | BIGINT UNSIGNED | NO | FK | - | Relasi ke `add_ons.id` (`ON DELETE CASCADE`). |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu relasi dibuat. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu relasi diperbarui. |

---

### 4.10 Tabel: `business_settings`
Menyimpan parameter konfigurasi dinamis toko yang dapat diubah admin tanpa memodifikasi kode sumber.
| Nama Kolom | Tipe Data | Nullable | Kunci | Default | Deskripsi & Aturan Bisnis |
|---|---|:---:|:---:|:---:|---|
| `id` | BIGINT UNSIGNED | NO | PK | Auto-inc | Primary key pengaturan bisnis. |
| `key` | VARCHAR(100) | NO | UK | - | Kunci konfigurasi unik (e.g. `whatsapp_number`, `shop_address`). |
| `value` | TEXT | YES | - | NULL | Nilai konfigurasi toko. |
| `group` | VARCHAR(50) | NO | INDEX | 'general' | Grup pengaturan (`general`, `contact`, `social`). |
| `created_at` | TIMESTAMP | YES | - | NULL | Waktu pengaturan disimpan. |
| `updated_at` | TIMESTAMP | YES | - | NULL | Waktu pengaturan diperbarui. |

*Contoh data `business_settings`:*
- `whatsapp_number`: Nomor tujuan pemesanan WhatsApp resmi toko **[Perlu Konfirmasi Owner]**.
- `shop_address`: `Jl. Cipto Mangunkusumo, Simpang Tiga, Loa Janan Ilir, Samarinda`.
- `operational_hours`: Jam operasional layanan penerimaan pesanan dan pengiriman.
- `instagram_url` / `tiktok_url`: Tautan profil media sosial resmi toko **[Perlu Konfirmasi Owner]**.

---

## 5. Strategi Indexing & Optimasi Kueri

Untuk menjamin waktu muat halaman katalog dan detail produk ≤ 1 detik:
1. **Primary Key Clustered Index:** Seluruh tabel menggunakan auto-incrementing `BIGINT UNSIGNED id` sebagai clustered index bawaan InnoDB.
2. **Unique Indexes:**
   - `admins(email)`
   - `categories(slug)`
   - `products(slug)`
   - `business_settings(key)`
3. **Foreign Key Indexes:** Seluruh foreign key (`category_id`, `product_id`, `option_id`, `add_on_id`) diindeks untuk mempercepat operasi `JOIN` dan eager loading Eloquent.
4. **Performance Filter Indexes:**
   - `products(is_available, category_id)`: Mempercepat filter produk aktif pada katalog publik.
   - `categories(is_active)`: Mempercepat navigasi kategori aktif di beranda.
   - `personalization_values(option_id, is_available)`: Mempercepat pemanggilan variasi aktif pada antarmuka konfigurasi personalisasi.
   - `add_ons(is_available)`: Mempercepat pemanggilan daftar item add-on aktif.

---

## 6. Urutan Eksekusi Migrasi Tabel (*Migration Execution Order*)

Migrasi Laravel dijalankan berurutan mematuhi dependensi referensial foreign key:
1. `2026_11_13_000001_create_admins_table.php`
2. `2026_11_13_000002_create_categories_table.php`
3. `2026_11_13_000003_create_products_table.php`
4. `2026_11_20_000004_create_product_images_table.php`
5. `2026_11_20_000005_create_personalization_options_table.php`
6. `2026_11_20_000006_create_personalization_values_table.php`
7. `2026_11_20_000007_create_product_personalization_options_table.php`
8. `2026_11_20_000008_create_add_ons_table.php`
9. `2026_11_20_000009_create_product_add_ons_table.php`
10. `2026_11_20_000010_create_business_settings_table.php`

---

## 7. Rencana Database Seeder Awal (*Seeders Plan*)

1. **`AdminSeeder`:** Menginisialisasi akun login pemilik usaha resmi BLOOMÉ:
   - Nama: Nabila Febriyani
   - Email: `admin@bloome.com` (atau email resmi pemilik)
   - Password: Hash Bcrypt aman
2. **`CategorySeeder`:** Menginisialisasi 4 kategori buket awal yang disepakati:
   - *Buket Bunga* (`buket-bunga`)
   - *Buket Uang* (`buket-uang`)
   - *Buket Snack* (`buket-snack`)
   - *Buket Boneka* (`buket-boneka`)
3. **`PersonalizationSeeder`:** Opsi variasi dasar (misal: *Warna Kertas Wrapping*, *Warna Pita*) **[Perlu Konfirmasi Owner]**.
4. **`AddOnSeeder`:** Item pelengkap dasar (misal: *Kartu Ucapan Cetak*, *Topper Akrilik*, *Boneka Wisuda*) **[Perlu Konfirmasi Owner]**.
5. **`BusinessSettingSeeder`:** Inisialisasi nomor WhatsApp bisnis default, alamat Samarinda, dan jam layanan.

---

## 8. Kesimpulan & Pengesahan

Spesifikasi rancangan basis data v1.1 ini telah disesuaikan secara konsisten dengan konsep sistem katalog interaktif, personalisasi buket, dan pengalihan pemesanan via WhatsApp, serta mengeliminasi tabel transaksi yang tidak diperlukan di web.

**Disahkan Oleh:**  
**Elsa Futri** (Backend Developer & Database Administrator)  
**Jayanti Firdasari** (Project Manager & System Analyst)  
Tanggal: 20 November 2026

---

# 9. ADDENDUM DATABASE v1.3 — ORDER RECAP, DECISIONS, AND PRICE HISTORY

## 9.1 Entity relationship additions

```text
users 1──* orders 1──* order_items
              │ 1
              ├──* order_status_histories
              ├──* order_price_revisions
              └──0..1 conversations (existing relationship)
```

`delivery_city` is a denormalized snapshot of the customer's delivery location at order time. It supports fast grouping and avoids inferring location from a mutable user address. `order_price_revisions` is append-only audit data for order-level pricing.

## 9.2 Migration

`2026_12_11_000001_add_order_recap_and_decision_fields.php`

### `orders` — added columns

| Column | Type | Null | Default / index | Description |
|---|---|---:|---|---|
| `delivery_city` | `varchar(100)` | Yes | indexed | Kota/lokasi pengantaran yang dicantumkan pelanggan. Blank = `Lokasi belum ditentukan` in recaps. |
| `owner_rejected_at` | `timestamp` | Yes | — | Waktu keputusan owner menolak pesanan. |
| `rejection_reason` | `text` | Yes | — | Alasan/catatan penolakan owner. |
| `final_price_confirmed_at` | `timestamp` | Yes | — | Waktu terakhir owner menyimpan harga final pesanan. |

Existing decision/quote fields retained: `owner_accepted_at`, `owner_confirmed_at`, `customer_confirmed_at`, `quote_sent_at`, `quote_accepted_at`, `quote_revision_requested_at`, `quote_snapshot`.

### `order_price_revisions` — new table

| Column | Type | Null | Description |
|---|---|---:|---|
| `id` | `bigint unsigned` PK | No | Primary key. |
| `order_id` | `bigint unsigned` FK | No | References `orders.id`; `ON DELETE CASCADE`. |
| `changed_by_type` | `varchar(20)` | Yes | Actor type; currently `admin`. |
| `changed_by_id` | `bigint unsigned` | Yes | Actor id where available. |
| `previous_total` | `decimal(12,2)` | Yes | Total before change; nullable for first recorded value. |
| `new_total` | `decimal(12,2)` | No | Total after change. |
| `note` | `text` | Yes | Owner note/reason for the change. |
| `created_at` | `timestamp` | No | Use-current timestamp. |

Index: `order_price_revisions(order_id, created_at)`.

## 9.3 Data rules and integrity

1. `orders.total_amount` and `orders.subtotal_amount` remain decimal(12,2).
2. `products.price` is the catalog master price. Order-level final pricing must never update `products.price`.
3. `delivery_city` is trimmed; empty strings are stored as `NULL`.
4. A repeat owner decision does not modify `owner_accepted_at`/`owner_rejected_at`; application validation rejects it.
5. Rejection reason is stored on both `orders.rejection_reason` and the status-history note where supplied.
6. An unchanged final total does not create a duplicate revision row.
7. When a quote is rejected, `quote_snapshot.status` becomes `rejected` with a rejection timestamp.
8. Historical order snapshots and price revisions remain readable after catalog changes.

## 9.4 Recap query strategy

- Dashboard/order-list filters use `orders.created_at` and `orders.delivery_city`.
- Location grouping: `COALESCE(NULLIF(orders.delivery_city, ''), '__unassigned')`.
- Sales statuses: `accepted`, `awaiting_payment`, `processing`, `crafting`, `ready_for_delivery`, `completed`.
- Units: `SUM(order_items.quantity)` joined directly to orders; no product join.
- Best sellers: group by `order_items.product_id, order_items.product_name` on sale-status orders; count distinct orders; sum item subtotal.
- The location index supports filtered order lists and recap; date filtering benefits from the existing order/status indexes and can be extended with a dedicated composite index if data volume requires it.

## 9.5 Migration execution order (current root set)

The v1.1 order remains valid through `2026_11_20_000010_create_business_settings_table.php`. The current workflow migrations are:

1. `2026_11_23_000001_align_products_v11_fields.php`
2. `2026_12_06_000001_create_users_table.php`
3. `2026_12_06_000002_create_conversations_table.php`
4. `2026_12_06_000003_create_orders_table.php`
5. `2026_12_06_000004_create_order_items_table.php`
6. `2026_12_06_000005_create_order_status_histories_table.php`
7. `2026_12_06_000006_create_conversation_messages_table.php`
8. `2026_12_07_000001_add_price_confirmation_to_products_table.php`
9. `2026_12_07_000002_add_order_quote_snapshots.php`
10. `2026_12_10_000001_add_owner_accepted_at_to_orders_table.php`
11. `2026_12_11_000001_add_order_recap_and_decision_fields.php`

`database/migrations/legacy_v1.0/` remains archived and is not part of the current root migration count.

## 9.6 Seeders and test data

No production seed is required for the new columns. Feature tests create orders with explicit `delivery_city` and statuses, then assert recap aggregates and price revisions. Existing catalog seeders remain unchanged.

## 9.7 Verification

`php artisan test --compact` passed locally with 98 tests and 984 assertions. The focused recap test file covers location grouping, period filtering, sales exclusion, decision persistence/repeat protection, final-price audit, `Sedang Dibuat`, and location capture. This is local evidence, not production migration verification.
