# BLOOME - Controlled Staging Plan

> **Superseded:** This snapshot predates the branch-hygiene remediation. Its file counts and staging commands are no longer current; do not use them. See `BRANCH-HYGIENE-SECURITY-REMEDIATION-REPORT.md` and regenerate a controlled staging plan only after all blockers are resolved.

## 1. Executive Summary

Rencana staging ini mencakup hanya perubahan working tree saat ini: 24 file aplikasi/test dan lima file dokumentasi setelah laporan ini dibuat.

Pembagian tiga commit awal tidak ideal pada level file. CSS, JavaScript, controller, view, dan regression tests memiliki dependency silang. Rekomendasi yang lebih aman adalah dua commit:

1. Satu commit aplikasi terintegrasi berisi seluruh 24 file source/UI/test.
2. Satu commit dokumentasi berisi lima laporan.

**JANGAN menjalankan command staging pada bagian bawah sebelum blocker keamanan di bagian 12 ditinjau.** Tidak ada file yang di-stage oleh audit ini.

## 2. Repository State

Status yang diverifikasi:

- Branch: `chore/post-merge-local-review`
- HEAD: `1af9d332d0e0490195febc1f51b4b0bea1807a1f`
- Tracking branch: `origin/chore/post-merge-local-review`, berada pada HEAD yang sama.
- Local `main`: `471b4c191d8efa6036441f26881604028c3ab076`
- `origin/main`: `fc504a9a4f909a5ce8106d4341e917e6131b3dc7`
- Staged files: 0.
- Modified working files: 24.
- Untracked files sebelum laporan ini dibuat: 4 laporan dan 8 runtime artifacts (1 session file, 7 compiled Blade views).
- Untracked files sesudah laporan ini dibuat: 5 laporan dan 8 runtime artifacts; total 13 untracked.
- `.env`: tidak modified, tidak staged, dan ter-ignore.
- Tidak ada commit, push, merge, switch, fetch, rebase, reset, atau database operation yang dilakukan.

## 3. Branch Comparison

Semua hasil menggunakan refs lokal yang sudah tersedia; tidak ada fetch:

| Perbandingan | Behind | Ahead | Hasil |
|---|---:|---:|---|
| Local `main...chore/post-merge-local-review` | 0 | 5 | Branch review lima commit di depan local main. |
| `origin/main...chore/post-merge-local-review` | 0 | 1 | Branch review satu commit di depan remote-tracking main. |
| `local main...origin/main` | 0 | 4 | Local main tertinggal empat commit dari ref `origin/main`. |

Karena local `main` tertinggal, `origin/main` lebih representatif sebagai titik pembanding yang tersedia. Commit branch-only `1af9d33` mengandung perubahan baseline yang sudah di-commit sebelumnya, termasuk perubahan dokumentasi/source, penghapusan 138 compiled Blade views yang tracked, dan migrasi alignment. Koreksi hasil perbandingan: 12 file cache/session pada `HEAD` sudah ada pada `origin/main` dan tidak ditambahkan oleh branch review; file-file tersebut berasal dari commit bersama `1f690a9`. Jadi file tersebut tetap ada pada snapshot target, tetapi bukan penambahan branch-only.

Working-tree staging plan ini tidak mencakup perubahan branch-only tersebut.

## 4. Per-File Classification

| File | Status Git | Klasifikasi / Commit | Fungsi dan dependensi | Risiko | Aman masuk staging? |
|---|---|---|---|---|---|
| `app/Http/Controllers/Admin/AdminCategoryController.php` | M | COMMIT 1 — APPLICATION | Menyimpan status aktif; berpasangan dengan category admin view dan tests. | Rendah | Ya, setelah blocker selesai. |
| `app/Http/Controllers/Admin/AdminProductController.php` | M | COMMIT 1 — APPLICATION | Memperbaiki availability dan penggantian foto; terkait product views dan tests. | Sedang: upload service existing perlu ditinjau. | Tahan sampai blocker selesai. |
| `app/Http/Controllers/CatalogController.php` | M | COMMIT 1 — APPLICATION | Filter kategori/produk aktif, estimasi produk tersedia, normalisasi personalisasi. Bergantung pada detail view dan JS. | Rendah | Ya, setelah blocker selesai. |
| `app/Http/Controllers/HomeController.php` | M | COMMIT 1 — APPLICATION | Menghitung produk tersedia pada kategori aktif; kontrak data diperlukan home view. | Rendah | Ya, setelah blocker selesai. |
| `app/Services/WhatsAppLinkGeneratorService.php` | M | COMMIT 1 — APPLICATION | Mengubah copy inquiry agar tidak menyiratkan order internal. | Rendah | Ya, setelah blocker selesai. |
| `resources/css/app.css` | M | SHARED → COMMIT 1 | Seluruh halaman customer/admin dan state komponen memakai stylesheet ini; tidak dapat dipisahkan aman per path. | Rendah | Ya, satu paket. |
| `resources/js/app.js` | M | SHARED → COMMIT 1 | Mobile nav dan estimator; nama field radio bergantung pada detail view dan backend. | Sedang: coupling fungsional/UI. | Ya, satu paket. |
| `resources/views/admin/addons/index.blade.php` | M | COMMIT 1 — APPLICATION/UI | Header konsisten dengan admin UI; menggunakan CSS global. | Rendah | Ya, satu paket. |
| `resources/views/admin/auth/login.blade.php` | M | COMMIT 1 — APPLICATION/UI | Panel login admin; menggunakan CSS global. | Rendah | Ya, satu paket. |
| `resources/views/admin/categories/index.blade.php` | M | COMMIT 1 — SHARED | Menambahkan edit dan checkbox status yang harus cocok dengan `AdminCategoryController`. | Rendah | Ya, wajib bersama controller. |
| `resources/views/admin/dashboard/index.blade.php` | M | COMMIT 1 — UI | Presentasi statistik dashboard. | Rendah | Ya, satu paket. |
| `resources/views/admin/personalization/index.blade.php` | M | COMMIT 1 — UI | Hierarki admin personalisasi; memakai CSS global. | Rendah | Ya, satu paket. |
| `resources/views/admin/products/create.blade.php` | M | COMMIT 1 — UI | Header halaman produk; memakai CSS global. | Rendah | Ya, satu paket. |
| `resources/views/admin/products/edit.blade.php` | M | COMMIT 1 — UI | Header halaman edit dan gallery; memakai CSS global. | Rendah | Ya, satu paket. |
| `resources/views/admin/products/index.blade.php` | M | COMMIT 1 — UI | Filter, status, edit/toggle/delete; bergantung pada route/controller yang sudah ada. | Rendah | Ya, satu paket. |
| `resources/views/admin/settings/index.blade.php` | M | COMMIT 1 — UI | Header halaman settings; memakai CSS global. | Rendah | Ya, satu paket. |
| `resources/views/customer/catalog/index.blade.php` | M | COMMIT 1 — UI | Filter/sort dan kartu katalog; terhubung dengan controller. | Rendah | Ya, satu paket. |
| `resources/views/customer/catalog/show.blade.php` | M | COMMIT 1 — SHARED | Markup radio per option, gallery, estimate dan WhatsApp; harus bersama controller, JS, dan CSS. | Sedang: contract lintas layer. | Ya, wajib bersama dependencies. |
| `resources/views/customer/custom/create.blade.php` | M | COMMIT 1 — UI | Konsultasi WhatsApp dan layout responsif. | Rendah | Ya, satu paket. |
| `resources/views/customer/home.blade.php` | M | COMMIT 1 — SHARED | Memakai `available_products_count` dari `HomeController` serta layout/CSS. | Sedang: contract data. | Ya, wajib bersama controller. |
| `resources/views/customer/static/about.blade.php` | M | COMMIT 1 — UI | Perbaikan hierarchy dan layout halaman about. | Rendah | Ya, satu paket. |
| `resources/views/customer/static/contact.blade.php` | M | COMMIT 1 — UI | Layout informasi kontak dan empty state. | Rendah | Ya, satu paket. |
| `resources/views/layouts/app.blade.php` | M | COMMIT 1 — SHARED | Header/nav mobile, footer, dan asset CSS/JS adalah dependency seluruh public pages. | Sedang: dependency lintas halaman. | Ya, wajib bersama CSS/JS. |
| `tests/Feature/FoundationRepairTest.php` | M | COMMIT 1 — TEST | Regression test category/product availability, nested options dan rendering admin. | Rendah | Ya, wajib bersama perbaikannya. |
| `docs/07-deployment-and-guides/FINAL-ACCEPTANCE-REVIEW.md` | ?? | COMMIT 2 — DOCUMENTATION | Bukti acceptance dan limitation. Dibuat setelah implementasi diverifikasi. | Rendah | Ya, setelah aplikasi commit. |
| `docs/07-deployment-and-guides/FINAL-BASELINE-ALIGNMENT-REVIEW.md` | ?? | COMMIT 2 — DOCUMENTATION | Ringkasan baseline dan alignment. | Rendah | Ya, setelah aplikasi commit. |
| `docs/07-deployment-and-guides/PRE-COMMIT-AUDIT-REPORT.md` | ?? | COMMIT 2 — DOCUMENTATION | Snapshot audit sebelumnya; jumlah untracked pada dokumen itu tidak menghitung file report itu sendiri dan perlu dipahami sebagai snapshot historis. | Rendah | Ya, sebagai snapshot. |
| `docs/07-deployment-and-guides/SECOND-PASS-REFINEMENT-REPORT.md` | ?? | COMMIT 2 — DOCUMENTATION | Hasil refinement pass kedua. | Rendah | Ya, setelah aplikasi commit. |
| `docs/07-deployment-and-guides/CONTROLLED-STAGING-PLAN.md` | ?? | COMMIT 2 — DOCUMENTATION | Rencana staging ini; merekam blocker dan commands usulan. | Rendah | Ya, setelah keputusan review. |

## 5. Dependency Analysis dan Commit Grouping

Tiga commit awal tidak disarankan:

- `CatalogController`, detail Blade, `app.js`, dan CSS saling berkontrak untuk nested radio option dan estimasi.
- `HomeController` mengubah alias count yang dipakai langsung oleh homepage.
- `AdminCategoryController` memproses status aktif yang sekarang dikirim category view.
- CSS global melayani perubahan pada banyak public/admin Blade views dan tidak bisa dibagi aman tanpa partial staging yang rentan salah.
- Regression tests harus bersama functional changes yang dibuktikannya.

Pembagian dua commit lebih menjaga histori konsisten:

### Commit 1 — Application integration

24 path aplikasi, UI, dan test; daftar path persis ada di bagian 9.

Recommended message:

`feat: align BLOOMÉ catalog and admin with approved baseline`

### Commit 2 — Documentation

Lima laporan; daftar path persis ada di bagian 10.

Recommended message:

`docs: add BLOOMÉ acceptance and staging reviews`

Jangan buat commit terpisah yang memisahkan controller dari view/test yang bergantung padanya.

## 6. Security & File Hygiene

- `.env` tidak berubah dan tidak termasuk changeset.
- `.env.example` tidak memiliki nilai credential non-placeholder yang terdeteksi pada pemeriksaan aman; nilai tidak dicetak.
- Tidak ditemukan `.sql`, dump database, private key, backup, screenshot, atau debug script pada working-tree changes.
- `public/build`, `vendor`, dan `node_modules` tidak termasuk working-tree diff.
- Tidak ada `dd`, `dump`, `var_dump`, `print_r`, debug route, atau credential literal pada diff working-tree.
- `.gitignore` tidak mengabaikan `storage/framework/cache` maupun `storage/framework/sessions`.
- Working tree juga memiliki 1 untracked file di `storage/framework/sessions/` dan 7 untracked compiled views di `storage/framework/views/`. File-file ini tidak termasuk daftar stage commands; jangan stage atau hapus sebagai bagian dari tugas ini.

**Blocker snapshot-level:** `HEAD` dan `origin/main` sama-sama memiliki 12 tracked runtime files di `storage/framework`: dua cache dan sepuluh session files. Semuanya pertama kali ditambahkan dan terakhir dimodifikasi pada commit bersama `1f690a9` (2026-11-25); tidak ada perbedaan atas 12 file itu antara `HEAD` dan `origin/main`. Pemeriksaan redacted menemukan marker token/CSRF pada sebagian session dan marker login/auth pada dua session. Isi dan nilai sensitif tidak dibuka atau dicantumkan. File-file itu bukan delta branch review, tetapi tetap berada dalam snapshot repository/target dan perlu ditangani sebagai risiko repository yang sudah ada.

File runtime tersebut harus ditinjau dan diputuskan oleh maintainer secara terpisah sebelum merge. Jangan mencoba mengatasi dengan menambahkan file tersebut ke staging group ini. Periksa masa berlaku dan kemungkinan session aktif; jika ada kemungkinan aktif, lakukan invalidasi melalui proses operasional yang aman. Jangan menganggap menambah ignore rule saja menghapus file yang telah committed.

**Risiko source terpisah:** `FileUploadSanitizerService` existing menentukan ekstensi tersimpan dari nama file client sesudah MIME check. Karena file ditempatkan pada public disk, tinjau pemilihan ekstensi berbasis MIME dan konfigurasi eksekusi storage sebelum release. File service tersebut bukan working-tree modification dalam staging plan ini.

## 7. Baseline & Scope

Perubahan working tree tetap berada pada katalog, kategori, produk, personalisasi, add-on, estimasi backend, WhatsApp inquiry, UI admin, dan pengujian.

Tidak ada perubahan working-tree untuk checkout, order persistence, payment, tracking, customer account, cancellation, atau internal custom-order ticket.

## 8. Migration & Data Safety

- Tidak ada migration file yang modified/untracked pada working tree saat ini.
- Tidak ada operasi database yang dilakukan untuk staging plan.
- Branch-only commit terhadap `origin/main` menambahkan migration alignment produk; menurut migration status terakhir migration telah ran dan mengubah nama field menjadi `price`/`image_path`.
- Tidak ada migrate, rollback, reset, drop, truncate, atau data change selama audit staging ini.

## 9. Proposed Staging Commands — Commit 1

**Tahan command ini sampai blocker branch-level di bagian 6 diselesaikan.** Ini command contoh untuk peninjauan manual; tidak dijalankan oleh audit.

Files:

```text
app/Http/Controllers/Admin/AdminCategoryController.php
app/Http/Controllers/Admin/AdminProductController.php
app/Http/Controllers/CatalogController.php
app/Http/Controllers/HomeController.php
app/Services/WhatsAppLinkGeneratorService.php
resources/css/app.css
resources/js/app.js
resources/views/admin/addons/index.blade.php
resources/views/admin/auth/login.blade.php
resources/views/admin/categories/index.blade.php
resources/views/admin/dashboard/index.blade.php
resources/views/admin/personalization/index.blade.php
resources/views/admin/products/create.blade.php
resources/views/admin/products/edit.blade.php
resources/views/admin/products/index.blade.php
resources/views/admin/settings/index.blade.php
resources/views/customer/catalog/index.blade.php
resources/views/customer/catalog/show.blade.php
resources/views/customer/custom/create.blade.php
resources/views/customer/home.blade.php
resources/views/customer/static/about.blade.php
resources/views/customer/static/contact.blade.php
resources/views/layouts/app.blade.php
tests/Feature/FoundationRepairTest.php
```

Command usulan:

```powershell
git add app/Http/Controllers/Admin/AdminCategoryController.php app/Http/Controllers/Admin/AdminProductController.php app/Http/Controllers/CatalogController.php app/Http/Controllers/HomeController.php app/Services/WhatsAppLinkGeneratorService.php resources/css/app.css resources/js/app.js resources/views/admin/addons/index.blade.php resources/views/admin/auth/login.blade.php resources/views/admin/categories/index.blade.php resources/views/admin/dashboard/index.blade.php resources/views/admin/personalization/index.blade.php resources/views/admin/products/create.blade.php resources/views/admin/products/edit.blade.php resources/views/admin/products/index.blade.php resources/views/admin/settings/index.blade.php resources/views/customer/catalog/index.blade.php resources/views/customer/catalog/show.blade.php resources/views/customer/custom/create.blade.php resources/views/customer/home.blade.php resources/views/customer/static/about.blade.php resources/views/customer/static/contact.blade.php resources/views/layouts/app.blade.php tests/Feature/FoundationRepairTest.php
git diff --cached --check
git diff --cached --stat
git diff --cached --name-only
git diff --cached
```

Recommended message: `feat: align BLOOMÉ catalog and admin with approved baseline`

Expected staged count: 24 files.

## 10. Proposed Staging Commands — Commit 2

Staging docs disarankan setelah application changes sudah direview/dicommit, agar urutan history konsisten. Jangan jalankan command di bawah sebagai bagian dari audit ini.

Files:

```text
docs/07-deployment-and-guides/CONTROLLED-STAGING-PLAN.md
docs/07-deployment-and-guides/FINAL-ACCEPTANCE-REVIEW.md
docs/07-deployment-and-guides/FINAL-BASELINE-ALIGNMENT-REVIEW.md
docs/07-deployment-and-guides/PRE-COMMIT-AUDIT-REPORT.md
docs/07-deployment-and-guides/SECOND-PASS-REFINEMENT-REPORT.md
```

Command usulan:

```powershell
git add docs/07-deployment-and-guides/CONTROLLED-STAGING-PLAN.md docs/07-deployment-and-guides/FINAL-ACCEPTANCE-REVIEW.md docs/07-deployment-and-guides/FINAL-BASELINE-ALIGNMENT-REVIEW.md docs/07-deployment-and-guides/PRE-COMMIT-AUDIT-REPORT.md docs/07-deployment-and-guides/SECOND-PASS-REFINEMENT-REPORT.md
git diff --cached --check
git diff --cached --stat
git diff --cached --name-only
git diff --cached
```

Recommended message: `docs: add BLOOMÉ acceptance and staging reviews`

Expected staged count: 5 files.

Tidak ada command commit yang diberikan atau dijalankan.

## 11. Excluded / Needs Manual Review

| Path / set | Status | Tindakan |
|---|---|---|
| `.env` | EXCLUDE | Tidak berubah; jangan pernah stage. |
| `storage/framework/sessions/*` (1 untracked working file) | EXCLUDE / REVIEW | Runtime session file, tidak termasuk changeset yang direkomendasikan; jangan stage. |
| `storage/framework/views/*` (7 untracked working files) | EXCLUDE | Compiled Blade artifacts, tidak termasuk changeset yang direkomendasikan; jangan stage. |
| `storage/framework/sessions/*` dan `storage/framework/cache/*` pada shared history | BLOCKED / REVIEW | Sudah committed pada shared base (`origin/main`); tidak ada di working-tree staging group, tetapi tetap berada di snapshot. Payload session perlu ditinjau dan di-invalidasi jika masih mungkin aktif. |
| `public/build/*`, `vendor/*`, `node_modules/*` | EXCLUDE | Generated/dependency artifacts; tidak ada dalam working diff. |
| Migration alignment | REVIEWED, bukan working change | Sudah committed pada branch sebelumnya; tidak ada migration baru untuk staging. |
| File upload extension selection | REVIEW | Existing source terpisah; tinjau sebelum release, tidak dimodifikasi di changeset ini. |

## 12. Risks, Cautions, and Final Verdict

1. **BLOCKER:** 12 runtime cache/session files ada di `HEAD` dan `origin/main` dari shared commit `1f690a9`; bukan file baru dari branch review, namun tetap ada pada snapshot merge. Beberapa session payload memiliki marker autentikasi/CSRF. Tangani sebagai risiko repository sebelum release/merge. Tidak ada payload atau token yang diungkap dalam dokumen ini.
2. `.gitignore` saat ini tidak mengabaikan folder runtime cache/session tersebut.
3. Ada risiko lama pada ekstensi nama file upload yang perlu ditinjau terpisah.
4. Local `main` tertinggal empat commit dari `origin/main`; comparison terhadap local main bukan representasi terkini dari ref remote yang tersedia. Tidak ada fetch dilakukan.
5. Tidak ada perubahan baru pada migration, package manifest, config, route, atau `.env` di working tree.
6. Quality checks terakhir yang tercatat sebelum staging plan: 19 tests / 60 assertions, route list 37, Composer validation, Vite build, npm audit 0 vulnerabilities, migration status ran, dan `git diff --check` lulus. Tests tidak dijalankan ulang pada tahap staging-plan read-only ini.

### Final Verdict: NOT READY FOR STAGING

Working-tree paths dapat dibagi secara logis menjadi application dan documentation commits, tetapi branch secara keseluruhan belum aman untuk diteruskan ke merge karena membawa session runtime artifacts yang berpotensi sensitif. Selesaikan review branch-only artifacts dan risiko upload secara terpisah. Tidak ada file di-stage, tidak ada commit/push/merge, dan tidak ada perubahan history.
