# USER FLOW & NAVIGATION ARCHITECTURE SPECIFICATION (v1.1)
# BLOOMÉ — Flowers & Stories

> **Scope amendment (v1.2):** The WhatsApp-only order flows below describe the original baseline. The current extended customer journey is authenticated chat → persisted draft → owner review/offer → customer approval or revision → permitted order status progression. Product-specific personalization is reviewed in order context; Add-on selectors and management screens are not active, while historical structures are retained. See the [v1.2 amendment](docs/PROJECT-SCOPE-AND-BASELINE-AMENDMENT-v1.2.md) for workflow boundaries and status distinctions.
>
> **Order-operations amendment (v1.3):** The owner dashboard and order workspace now include location/period recap, best sellers, accept/reject decisions, final-price setting with revision history, and the `Sedang Dibuat` production stage. Customer location is captured from draft confirmation or chat. See section 10 and [DOC-022](docs/02-requirements/DOC-022-order-recap-location-decisions-v1.3.md).

## 1. Document Information

- **Nama Dokumen:** User Flow & Navigation Architecture Specification
- **Nama Produk:** BLOOMÉ — Flowers & Stories
- **Nama Proyek:** Perancangan Sistem Informasi Pemesanan dan Personalisasi Buket Bunga Berbasis Web
- **Lead UI/UX Designer & Frontend Developer:** Riya Monika
- **Lead System Analyst & Project Manager:** Jayanti Firdasari
- **Backend Developer & Database Administrator:** Elsa Futri
- **Project Sponsor / Owner:** Nabila Febriyani
- **Lokasi Usaha:** Jalan Cipto Mangunkusumo, Simpang Tiga, Loa Janan Ilir, Samarinda
- **Versi Dokumen:** 1.1 (Refined Flow Baseline — Interactive Catalog & Personalization with WhatsApp Ordering)
- **Tanggal Efektif:** 20 November 2026
- **Status Dokumen:** Approved Baseline

> **Current-flow authority:** Use the v1.2 amendment's order workflow for implemented behavior. Catalog and custom submissions require customer authentication and persist a draft associated with the customer's conversation. The owner reviews the snapshot and sends an offer; the customer approves that offer or requests revision. Payment and delivery coordination remain separate. Existing v1.1 diagrams below are historical baseline flows where they show direct transaction hand-off, Add-on selection, or no order persistence.

---

## 2. Overview & Navigation Objectives

Dokumen **User Flow & Navigation Architecture v1.1** ini mendefinisikan struktur informasi, alur navigasi pengguna (*user interaction journeys*), logika percabangan, serta penanganan kondisi khusus (*edge cases*) pada sistem informasi **BLOOMÉ — Flowers & Stories**.

Berdasarkan kesepakatan terbaru proses bisnis, alur pemesanan difokuskan pada:
1. **Seamless Catalog Browsing:** Pengunjung dapat mengeksplorasi etalase digital buket secara leluasa sebagai pengguna tamu (*guest*) tanpa kewajiban registrasi akun.
2. **Interactive Personalization & Real-Time Estimation:** Pengunjung dapat mengonfigurasikan pilihan warna kertas wrapping, pita satin, memilih item add-on (kartu ucapan, boneka, topper, lampu LED), menuliskan catatan khusus, dan memantau estimasi total biaya secara interaktif di halaman detail produk.
3. **Automated WhatsApp Order Dispatch:** Seluruh rincian buket dan personalisasi dikompilasi secara otomatis ke dalam format teks terstruktur yang langsung mengarahkan pelanggan ke obrolan WhatsApp resmi toko (`https://wa.me/...`).
4. **Off-Web Transaction & Delivery Coordination:** Seluruh kesepakatan jadwal pengerjaan, konfirmasi harga final, pembayaran DP 50%, verifikasi bukti transfer, dan jadwal pengantaran di Samarinda berlangsung melalui WhatsApp.
5. **Admin Content Autonomy:** Pemilik usaha dapat secara mandiri mengelola etalase buket, variasi warna, item add-on, ketersediaan stok, dan kontak WhatsApp toko melalui panel dashboard admin yang aman.

---

## 3. Sitemap & Information Architecture

Struktur hierarki halaman sistem dibagi menjadi Ranah Publik dan Ranah Admin:

```mermaid
graph TD
    subgraph Public_Domain ["Ranah Publik (Customer - Guest / No Login)"]
        Home["1. Beranda (Home)"]
        Catalog["2. Katalog Produk (Grid & Filter)"]
        Detail["3. Detail Produk & Konfigurator Personalisasi"]
        CustomPage["4. Halaman Konsultasi Buket Custom"]
        About["5. Tentang Kami (About Us)"]
        Contact["6. Kontak & Lokasi Toko Samarinda"]

        Home --> Catalog
        Home --> CustomPage
        Home --> About
        Home --> Contact
        Catalog --> Detail
        Detail -->|Pesan via WhatsApp| WAEks["Aplikasi WhatsApp Toko"]
        CustomPage -->|Konsultasi via WhatsApp| WAEks
    end

    subgraph Admin_Domain ["Ranah Admin (Protected: auth:admin)"]
        Login["A. Login Admin"]
        Dashboard["B. Dashboard Utama (Katalog Overview)"]
        CatMgmt["C. Manajemen Kategori Buket"]
        ProdMgmt["D. Manajemen Produk & Ketersediaan"]
        GalleryMgmt["E. Manajemen Galeri Multi-Foto Produk"]
        PersoMgmt["F. Manajemen Opsi & Variasi Personalisasi"]
        AddonMgmt["G. Manajemen Item Add-on & Harga"]
        SettingsMgmt["H. Pengaturan Kontak & WhatsApp Toko"]

        Login --> Dashboard
        Dashboard --> CatMgmt
        Dashboard --> ProdMgmt
        ProdMgmt --> GalleryMgmt
        Dashboard --> PersoMgmt
        Dashboard --> AddonMgmt
        Dashboard --> SettingsMgmt
    end
```

---

## 4. User Flow 1: Eksplorasi Katalog, Personalisasi Buket, dan Pemesanan WhatsApp

Alur utama interaksi pelanggan dalam memilih produk buket, memodifikasi preferensi personalisasi, dan mengalihkan pesanan ke WhatsApp:

```mermaid
flowchart TD
    Start([Pelanggan Mengakses Website]) --> Home[Buka Beranda BLOOMÉ]
    Home --> BrowseCat[Buka Menu Katalog Produk]
    BrowseCat --> FilterCat{Gunakan Filter Kategori?}
    FilterCat -- Ya --> FilteredView[Tampilkan Buket Kategori Terpilih]
    FilterCat -- Tidak --> AllView[Tampilkan Semua Koleksi Buket]
    FilteredView --> SelectProduct[Pilih Kartu Produk Buket]
    AllView --> SelectProduct
    SelectProduct --> ViewDetail[Buka Halaman Detail Produk]
    
    ViewDetail --> CheckAvail{Status Ketersediaan?}
    CheckAvail -- Habis / Slot Penuh --> DisabledOrder[Badge 'Stok Habis' & Tombol Pesan Dinonaktifkan]
    CheckAvail -- Tersedia --> ConfigOptions[Pilih Variasi Personalisasi: Warna Wrapping, Warna Pita]
    
    ConfigOptions --> SelectAddOns[Pilih Item Add-on: Kartu Ucapan, Boneka Wisuda, Lampu LED, Topper]
    SelectAddOns --> FillNotes[Tulis Catatan Khusus / Pesan Kartu Ucapan]
    FillNotes --> LiveCalc[Sistem Menghitung Ulang Estimasi Total Biaya di Browser]
    LiveCalc --> ReviewSummary[Pelanggan Memeriksa Kartu Ringkasan Pilihan & Estimasi Total]
    
    ReviewSummary --> ClickWA[Klik Tombol 'Pesan via WhatsApp']
    ClickWA --> CompileMsg[Sistem Menyusun Draf Pesan & Melakukan URL Encoding]
    CompileMsg --> RedirectWA[Browser Membuka URL: https://wa.me/{no_wa}?text={encoded_text}]
    RedirectWA --> OpenApp[Aplikasi WhatsApp Terbuka di Perangkat Pelanggan]
    OpenApp --> SendManual[Pelanggan Menekan Tombol Kirim Pesan Manual]
    SendManual --> ChatDone([Rincian Pesanan Masuk ke Chat WhatsApp Pemilik Toko])
```

### Rincian Interaksi Alur Katalog & Personalisasi:
1. **Layar Antarmuka:** `resources/views/catalog/show.blade.php`.
2. **Dinamika JavaScript:** Setiap kali pelanggan memilih nilai opsi personalisasi (radio button / swatch warna) atau mencentang add-on (checkbox), script `personalization.js` menjumlahkan harga dasar produk dengan biaya tambahan dan memperbarui label estimasi harga secara instan tanpa reload halaman.
3. **Penyusunan Teks Pesan WhatsApp:** Tombol memicu fungsi perakit URL yang mengambil teks produk, rincian variasi warna yang dipilih, rincian add-on, catatan ucapan, dan nominal estimasi harga menjadi teks rapi.
4. **Batas Proses Web:** Web tidak mencatat baris transaksi pesanan di database. Pelanggan tetap memegang kendali penuh untuk menekan tombol kirim di WhatsApp.

---

## 5. User Flow 2: Konsultasi Pemesanan Buket Custom via WhatsApp

Alur konsultasi buket khusus (*custom bouquet*) yang dirangkai sesuai bujet dan foto referensi unik pelanggan di luar etalase katalog:

```mermaid
flowchart TD
    Start([Pelanggan Butuh Buket Khusus]) --> OpenCustomPage[Buka Halaman Custom Bouquet]
    OpenCustomPage --> ReadGuide[Membaca Panduan Layanan Custom & Tips Konsultasi]
    ReadGuide --> ClickCustomCTA[Klik Tombol 'Konsultasi Desain Custom via WhatsApp']
    ClickCustomCTA --> OpenWACustom[Membuka WhatsApp dengan Template Pesan Konsultasi]
    OpenWACustom --> SendCustomMsg[Pelanggan Mengirim Pesan Awal ke Toko]
    SendCustomMsg --> AttachRef[Pelanggan Mengirimkan Foto Referensi & Request Khusus di Chat WA]
    AttachRef --> OwnerReviews[Pemilik Toko Meninjau Ketersediaan Bunga & Menaksir Harga]
    OwnerReviews --> ChatDeal([Kesepakatan Desain & Harga Tercapai di WhatsApp])
```

---

## 6. User Flow 3: Alur Transaksi, Pembayaran, dan Pengantaran (Off-Web Process)

Alur kelanjutan transaksi setelah pesan pemesanan diterima oleh pemilik toko di WhatsApp:

```mermaid
flowchart TD
    Start([Pemilik Menerima Pesan Pesanan di WhatsApp]) --> CheckSlot{Slot & Bahan Tersedia?}
    CheckSlot -- Penuh / Tidak Tersedia --> NegotiateDate[Tawarkan Jadwal Pengantaran Lain / Alternatif Warna]
    NegotiateDate --> CustomerAgree{Pelanggan Setuju?}
    CustomerAgree -- Batal --> OrderCancelled([Pemesanan Tidak Dilanjutkan])
    
    CheckSlot -- Tersedia --> ConfirmTotal[Pemilik Konfirmasi Total Harga Final + Ongkos Kirim Samarinda]
    CustomerAgree -- Setuju --> ConfirmTotal
    
    ConfirmTotal --> SharePaymentInfo[Pemilik Mengirimkan Nomor Rekening Bank BCA/BRI atau E-Wallet Toko]
    SharePaymentInfo --> CustomerPay[Pelanggan Mentransfer Pembayaran DP 50% atau Lunas]
    CustomerPay --> SendProof[Pelanggan Mengirimkan Foto Bukti Transfer di Chat WA]
    SendProof --> OwnerCheckMutation[Pemilik Memeriksa Mutasi Dana di Aplikasi M-Banking Toko]
    
    OwnerCheckMutation --> MutationValid{Dana Masuk & Sesuai?}
    MutationValid -- Belum Masuk --> Recheck[Minta Pelanggan Menunggu / Periksa Mutasi Ulang]
    Recheck --> SendProof
    
    MutationValid -- Sah (Valid) --> CraftBouquet[Pemilik Mengonfirmasi & Merangkai Buket Fisik]
    CraftBouquet --> DeliveryCoord[Koordinasi Jadwal & Titik Pengantaran Kurir di Samarinda]
    DeliveryCoord --> BuketReceived([Buket Diterima Penerima - Pemesanan Selesai])
```

---

## 7. User Flow 4: Pengelolaan Konten & Katalog oleh Administrator

Rutinitas pemilik toko dalam mengelola etalase digital melalui dashboard web:

```mermaid
flowchart TD
    StartAdmin([Buka URL /admin/login]) --> CheckAuth{Sesi Login Aktif?}
    CheckAuth -- Belum --> ShowLoginForm[Tampil Form Login Admin]
    ShowLoginForm --> SubmitCredentials[Input Email & Password]
    SubmitCredentials --> ValidateCredentials{Kredensial Sah?}
    ValidateCredentials -- Salah --> ShowLoginError[Tampil Pesan Error Kredensial]
    ShowLoginError --> ShowLoginForm
    
    ValidateCredentials -- Benar --> CreateSession[Regenerasi Sesi Otentikasi Aman]
    CheckAuth -- Sudah --> CreateSession
    CreateSession --> ShowDashboard[Tampil Dashboard Utama Overview]
    
    ShowDashboard --> SelectMenu{Pilih Menu Manajemen}
    
    SelectMenu -- Kategori --> CategoryCRUD[Kelola Kategori: Tambah/Edit/Hapus Kategori Buket]
    SelectMenu -- Produk --> ProductCRUD[Kelola Produk: Tambah Buket, Harga, Deskripsi, Foto & Toggle Stok]
    ProductCRUD --> GalleryOps[Kelola Galeri Multi-Foto Tambahan Produk]
    SelectMenu -- Personalisasi --> PersoCRUD[Kelola Opsi Variasi: Warna Wrapping, Pita, Swatch & Relasi Produk]
    SelectMenu -- Add-on --> AddonCRUD[Kelola Item Add-on: Kartu, Boneka, Topper, Harga & Relasi Produk]
    SelectMenu -- Pengaturan Toko --> SettingsCRUD[Perbarui Nomor WhatsApp Pemesanan & Alamat Toko Samarinda]
    
    SelectMenu -- Logout --> TerminateSession[Hancurkan Sesi & Keluar]
    TerminateSession --> ShowLoginForm
```

---

## 8. Penanganan Kasus Batas (*Edge Cases & Exception Flows*)

| Skenario Kasus Batas | Jalur Alternatif & Penanganan Sistem |
|---|---|
| **Aplikasi WhatsApp Tidak Terpasang pada Perangkat** | Tautan menggunakan skema `https://wa.me/...` yang secara otomatis dialihkan ke WhatsApp Web jika diakses via browser desktop, atau meminta konfirmasi instalasi aplikasi pada perangkat mobile. Sistem juga menampilkan tombol salin teks pesan (*copy to clipboard*) sebagai cadangan darurat. |
| **Produk Buket Berstatus Habis (*Out of Stock*)** | Di halaman katalog dan detail produk, kartu ditandai dengan badge "Habis / Slot Penuh". Tombol "Pesan via WhatsApp" dinonaktifkan (*disabled*) dan digantikan dengan tombol alternatif "Tanyakan Ketersediaan Bahan via WhatsApp". |
| **Pelanggan Tidak Memilih Variasi Wajib (*Required Option*)** | Validasi sisi klien pada form personalisasi menampilkan penanda peringatan merah pada opsi wajib (misal: Warna Kertas Wrapping) sebelum tautan WhatsApp dapat dibuat. |
| **Nomor WhatsApp Toko Belum Dikonfigurasi Admin** | Sistem menyediakan nilai fallback default nomor toko dari file `.env` sistem agar tombol pemesanan tidak pernah rusak (*broken link*). |
| **Unggahan Foto Produk Melebihi Batas Ukuran** | Form Request di dashboard admin memvalidasi ukuran berkas maksimal **[Perlu Konfirmasi Owner]** (standar: 5 MB) dan format gambar (JPG/PNG/WebP), serta menampilkan pesan error spesifik jika tidak memenuhi syarat. |
| **Sesi Login Admin Kedaluwarsa** | Middleware `auth:admin` mengarahkan admin kembali ke formulir login dengan pesan: *"Sesi telah berakhir, silakan masuk kembali."* |

---

## 9. Kesimpulan & Pengesahan

Spesifikasi alur pengguna (*User Flow*) v1.1 ini telah diselaraskan 100% dengan konsep katalog interaktif dan pemesanan WhatsApp, mengeliminasi seluruh alur checkout web dan transisi status internal yang tidak relevan.

**Disahkan Oleh:**  
**Riya Monika** (UI/UX Designer & Frontend Developer)  
**Jayanti Firdasari** (Project Manager & System Analyst)  
Tanggal: 20 November 2026

---

# 10. ADDENDUM USER FLOW v1.3 — REKAP LOKASI, KEPUTUSAN, HARGA FINAL, DAN `SEDANG DIBUAT`

## 10.1 Customer: location and order confirmation

1. Customer opens an authenticated chat and creates a catalog or custom draft.
2. On the customer order page or chat location form, the customer enters a city/location (`delivery_city`) and address; the UI may suggest Samarinda/Balikpapan but accepts other values.
3. On `Kirim Draft ke Owner`, the application trims and stores the city/address on the order, then moves the order to `pending_owner_confirmation`.
4. If the customer later uses the chat location form while an active order exists, the city/address/map URL are stored on that order and reflected in the message metadata.
5. Blank location is allowed; the order is grouped as `Lokasi belum ditentukan`, never a fabricated city.

## 10.2 Owner: dashboard recap and best sellers

1. Owner opens `Dashboard`.
2. Owner optionally selects a location and date range.
3. The dashboard shows total orders, status breakdown, sale orders, units sold, item sales value, accepted/rejected/crafting/completed counts, best sellers, and location cards.
4. Location cards show order count, sale count, best seller, and recent orders. A link opens the filtered order list for that location.
5. Rejected/cancelled/non-sale orders are excluded from sale/unit/best-seller metrics.

## 10.3 Owner: accept/reject decision

1. Owner opens an order in `pending_owner_confirmation`.
2. Owner selects `Diterima` or `Ditolak`, optionally adds a note/reason, and submits.
3. `Diterima` → status `accepted`, `owner_accepted_at` set; order can proceed to offer/payment/production.
4. `Ditolak` → status `rejected`, `owner_rejected_at` and `rejection_reason` set; any pending quote snapshot is marked rejected.
5. The decision writes a status-history row and a chat notice. The decision form disappears; a repeat decision is rejected by validation.

## 10.4 Owner: final order price

1. Before an offer is sent, owner opens `Tentukan harga final pesanan`.
2. Owner enters a positive final total and optional note.
3. The application updates the order total and `final_price_confirmed_at`, and appends an `order_price_revisions` row.
4. The catalog product price is unchanged. Changing the final total again appends another revision.
5. When the owner sends the offer, the saved final total is reused. If no saved final total exists, the quote uses catalog base subtotal plus the owner-entered adjustment/custom fee.
6. Customer approval/revision still applies to the quote snapshot.

## 10.5 Production status flow

```text
accepted / awaiting_payment
  └─ processing
       └─ crafting (Sedang Dibuat)
            └─ ready_for_delivery
                 └─ completed
```

- `crafting` displays as `Sedang Dibuat`.
- The owner can move `accepted → processing/crafting`, `processing → crafting`, `crafting → ready_for_delivery`, and `ready_for_delivery → completed`.
- Cancellation remains available on eligible non-terminal stages. Rejected/cancelled orders are closed and excluded from sales.

## 10.6 Edge cases

| Case | Handling |
|---|---|
| Customer leaves location blank | Store `NULL`; recap groups under `Lokasi belum ditentukan`. |
| Owner repeats a decision | Validation error; existing decision/timestamps remain unchanged. |
| Owner sends an offer before customer approves a prior quote | Existing quote guard blocks the transition; customer must approve or request revision. |
| Owner changes final price after an unapproved quote was sent | Validation rejects the price change; owner must use the quote revision flow. |
| Order is rejected/cancelled | Excluded from sale counts, units, revenue, and best sellers. |
| Catalog product price changes later | Order total/quote snapshots and price revisions remain historical; catalog price is not overwritten. |
| No sales in filter/period | Dashboard shows zero/empty states; no fabricated product or location rows. |
| Location filter uses `__unassigned` | Order list/dashboard match `delivery_city` null or empty. |

## 10.7 Verification

Automated coverage includes location/period recap, best-seller and unit exclusion, accept/reject persistence and repeat protection, final-price revision/catalog isolation, `Sedang Dibuat` transitions, and location capture from confirmation/chat. Local result: 98 tests, 984 assertions. See `docs/02-requirements/DOC-022-order-recap-location-decisions-v1.3.md`.
