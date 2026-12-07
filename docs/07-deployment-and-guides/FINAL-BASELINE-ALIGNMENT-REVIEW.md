# BLOOME - Final Baseline Alignment Review

> **Historical review notice:** This review describes the earlier v1.1-only scope and predates the confirmed v1.2 development extension. Its claims that no customer accounts, chats, or persisted orders exist are no longer current. The proposal DOCX was subsequently located and reviewed. See the [current v1.2 scope amendment](../PROJECT-SCOPE-AND-BASELINE-AMENDMENT-v1.2.md); do not use this historical review as the active scope specification.

## 1. Ringkasan Eksekutif

Tinjauan final dilakukan pada branch `chore/post-merge-local-review` dari commit `1af9d33`.

Implementasi telah diselaraskan lebih lanjut dengan Approved Baseline v1.1: katalog publik, detail dan galeri produk, personalisasi, add-on, estimasi harga, konsultasi WhatsApp, serta administrasi master data tetap menjadi ruang lingkup. Checkout, pesanan internal, pembayaran, pelacakan, pembatalan, akun pelanggan, dan tiket pesanan custom tidak diimplementasikan atau tidak terdaftar sebagai rute aktif.

Frontend publik dan admin telah didesain ulang secara menyeluruh menggunakan identitas editorial boutique, dengan navigasi responsif, katalog yang konsisten, halaman detail yang terstruktur, dan dashboard admin yang lebih operasional.

## 2. Ruang Lingkup Tinjauan

Dokumen lokal yang diperiksa meliputi:

- `README.md`
- `requirement.md`
- `prd.md`
- `architecture.md`
- `database-design.md`
- `design-system.md`
- `user-flow.md`
- `implementation-plan.md`
- `testing-plan.md`
- `docs/07-deployment-and-guides/FINAL-POST-BASELINE-REVIEW.md`
- Dokumentasi aktif dan arsip di bawah `docs/`

Tidak ada file proposal `.docx` tambahan yang terverifikasi selama tinjauan ini. Isi approved-baseline pada instruksi tugas, README, dan dokumentasi aktif digunakan sebagai sumber kebenaran.

## 3. Pelurusan Proposal dan Baseline

Pelurusan dilakukan terhadap scope produk dan alur WhatsApp. Dokumen lama atau arsip v1.0 tidak dianggap sebagai spesifikasi aktif apabila bertentangan dengan baseline.

Fitur lama seperti checkout, pesanan internal, pembayaran, pelacakan, pembatalan, dan akun pelanggan tetap di luar scope dan tidak dimunculkan kembali.

## 4. Matriks Kepatuhan

| Area | Status | Bukti / Temuan |
|---|---|---|
| Beranda | COMPLIANT | Identitas, koleksi, produk unggulan, dan konsultasi ditampilkan dengan komposisi editorial. |
| Katalog dan filter | COMPLIANT | Filter kategori, sortasi, paginasi, dan penyaringan produk tidak tersedia. |
| Detail produk | COMPLIANT | Galeri, kategori, deskripsi, harga, personalisasi, add-on, catatan, dan estimasi tersedia. |
| Estimasi harga | COMPLIANT | Perhitungan dilakukan backend dari harga produk dan relasi pilihan yang tersedia. |
| WhatsApp | COMPLIANT | Pesan berisi produk, personalisasi, add-on, catatan, estimasi, dan konfirmasi akhir. |
| Konsultasi custom | COMPLIANT | Tidak menyimpan tiket internal; hanya membuka percakapan WhatsApp bila nomor dikonfigurasi. |
| Admin | COMPLIANT | Autentikasi, dashboard, kategori, produk, galeri, personalisasi, add-on, dan pengaturan dilindungi. |
| Admin frontend | COMPLIANT | Tata letak, tabel, filter, formulir, dan navigasi responsif telah diperbarui. |
| Keamanan | PARTIALLY COMPLIANT | Proteksi route, CSRF, validasi, upload, dan escaping diterapkan; konfigurasi WhatsApp/admin produksi masih perlu nilai resmi. |
| Database live | COMPLIANT | Semua sepuluh tabel baseline ditemukan dan kolom produk telah diselaraskan. |

## 5. Pelanggaran Ruang Lingkup

Tidak ditemukan implementasi aktif untuk fitur transaksi lama.

Terdapat referensi historis pada dokumentasi dan folder `docs/archive/`; dokumen tersebut dipertahankan sebagai arsip dan tidak digunakan sebagai spesifikasi aktif.

## 6. Verifikasi Alur Bisnis

Alur pelanggan:

1. Membuka beranda.
2. Menelusuri kategori dan katalog.
3. Membuka detail produk yang tersedia.
4. Memilih personalisasi dan add-on yang tersedia.
5. Menambahkan catatan.
6. Melihat estimasi harga dari backend.
7. Membuka WhatsApp untuk konfirmasi ketersediaan, harga akhir, pembayaran, dan pengiriman.

Alur admin:

1. Login melalui route admin.
2. Mengelola kategori dan produk.
3. Mengelola galeri foto.
4. Mengelola opsi dan nilai personalisasi beserta relasi produk.
5. Mengelola add-on beserta relasi produk.
6. Mengatur nama, alamat, jam operasional, dan nomor WhatsApp.

## 7. Arsitektur

Implementasi tetap menggunakan Laravel three-layer yang praktis:

- Presentation: Blade dan JavaScript/Vite.
- Application: controller, request validation, middleware, dan route.
- Business logic: `PriceEstimatorService` dan `WhatsAppLinkGeneratorService`.
- Data access: Eloquent model dan relationship.

Perbaikan yang dilakukan meliputi penyaringan produk tidak tersedia pada katalog/detail, pemindahan penetapan tautan WhatsApp ke respons backend, dan penyelarasan respons UI dengan status validasi.

## 8. Database

Database live berhasil diakses dengan pembacaan read-only. Sepuluh tabel baseline terverifikasi: `admins`, `categories`, `products`, `product_images`, `personalization_options`, `personalization_values`, `product_personalization_options`, `add_ons`, `product_add_ons`, dan `business_settings`.

Ditemukan migrasi alignment `2026_11_23_000001_align_products_v11_fields` masih pending karena live database menggunakan `base_price` dan `main_image`, sedangkan aplikasi menggunakan `price` dan `image_path`. Migrasi pemetaan field tersebut telah dijalankan. Migrasi ini bersifat perubahan nama kolom dan mempertahankan nilai data; tidak ada truncate, drop, rollback, atau penghapusan record.

Verifikasi final memastikan kolom live `products.price` dan `products.image_path` tersedia.

## 9. Perbaikan Frontend

Perubahan frontend meliputi:

- Announcement bar, navigasi sticky, menu mobile, dan footer yang konsisten.
- Hero editorial dan storytelling yang tidak menambah informasi bisnis palsu.
- Kartu kategori dan katalog produk baru.
- Halaman katalog dengan filter kategori, jumlah hasil, empty state, dan card responsif.
- Galeri detail, ringkasan estimasi, opsi personalisasi, add-on, catatan, dan CTA WhatsApp.
- Halaman custom dan informasi statis yang konsisten.
- Admin sidebar, dashboard statistik, tabel, toolbar pencarian, status, dan formulir yang lebih mudah digunakan.
- CSS responsif untuk desktop, tablet, dan mobile.

## 10. Admin

Admin mengelola seluruh entitas baseline melalui route terproteksi `auth:admin`. Komponen tampilan dan navigasi telah diperbarui tanpa menambahkan fitur transaksi.

## 11. Keamanan

Temuan dan penanganan:

- Route master data terlindungi oleh middleware `auth:admin`.
- Logout menggunakan POST.
- Estimasi menolak kombinasi yang tidak terkait atau nilai yang tidak tersedia.
- Pilihan wajib diverifikasi backend.
- Total harga tidak menerima harga browser.
- Upload menggunakan MIME/size validation dan UUID filename.
- Blade escaping digunakan untuk data dinamis.
- Pesan custom WhatsApp tidak lagi mengandung emoji sebagai substitusi antarmuka.
- Tidak ada `.env`, credential, atau secret dilaporkan atau ditambahkan ke Git.

## 12. Testing

Hasil aktual:

- `php artisan test`: PASS, 13 tests, 41 assertions.
- `php artisan view:cache`: PASS.
- `php artisan view:clear`: PASS.
- `php artisan route:list --except-vendor`: PASS, 37 route aplikasi.
- PHP syntax checks: PASS.
- `composer validate --no-check-publish`: PASS.
- `npm run build`: PASS.
- `npm audit --omit=dev`: PASS, 0 vulnerabilities.
- `php artisan migrate:status`: PASS; seluruh migrasi baseline dan alignment telah dijalankan.
- Live schema read: PASS untuk sepuluh tabel baseline dan canonical product fields.

## 13. Dokumen yang Diperbarui

- `docs/07-deployment-and-guides/FINAL-BASELINE-ALIGNMENT-REVIEW.md`

Dokumen implementasi aktif lainnya dipertahankan karena sudah secara substansial menyatakan scope baseline.

## 14. Isu yang Belum Selesai

- Nomor WhatsApp resmi produksi belum dikonfirmasi dan dapat tetap kosong sampai pemilik mengatur nilai.
- Akun admin produksi dan credential environment belum dikonfirmasi.
- Alamat dan jam operasional produksi dapat ditampilkan setelah pengaturan admin diisi.
- Uji visual browser nyata belum dijalankan dalam environment; responsivitas diperiksa melalui struktur CSS dan build.

## 15. Git

- Branch aktif: `chore/post-merge-local-review`
- Commit sebelum review: `1af9d33`
- Commit baru: tidak ada
- Push: tidak ada
- Merge: tidak ada
- Branch switch: tidak ada
- `.env`: tidak dimodifikasi atau ditambahkan
- Destructive database operation: tidak ada

Perubahan final meliputi controller katalog, service WhatsApp, JavaScript, CSS, seluruh template customer, beberapa template admin, dan satu test regresi.

## 16. Penilaian Akhir

**ALIGNED WITH THE APPROVED BASELINE**

Sistem setelah review tetap berada dalam scope discovery, personalisasi, estimasi, konsultasi WhatsApp, dan administrasi master data. Database live telah diselaraskan pada field produk kanonik. Frontend publik dan admin telah diperbarui secara substansial, validasi utama lulus, dan tidak ada fitur transaksi di luar baseline yang ditambahkan kembali.

## 17. Tindak Lanjut Second-Pass Refinement

Hasil refinement pass kedua dicatat secara terpisah pada `docs/07-deployment-and-guides/SECOND-PASS-REFINEMENT-REPORT.md`. Pass kedua mengoreksi field grouping radio personalisasi, endpoint estimasi produk habis, fallback visual, sorting katalog, feedback loading estimasi, serta kelengkapan aksi admin kategori dan produk.

## 18. Final Acceptance

Final acceptance review dicatat pada `docs/07-deployment-and-guides/FINAL-ACCEPTANCE-REVIEW.md`.
