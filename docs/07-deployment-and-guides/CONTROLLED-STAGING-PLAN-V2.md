# BLOOMÉ — Controlled Staging Plan V2

## Executive summary

This is a read-only staging audit of the post-remediation working tree. No source, configuration, database, or runtime file was changed for this audit. The only file created is this report.

**Verdict: NOT READY FOR STAGING.**

The upload extension remediation is present and the application changes pass the checks listed below. However, the current `HEAD` still contains 10 tracked Laravel session files and 2 tracked cache files. They are also present in `origin/main`, so the review branch does not newly introduce them, and none is part of the current working-tree diff. Nevertheless, prior redacted review identified authentication markers in the tracked runtime snapshot, and current validity/deployment exposure has not been established. The three new nested `.gitignore` files do not untrack those files. Do not stage or publish the branch until the runtime-data exposure is assessed and any required session invalidation is completed.

The group commands below are a proposed plan only and have not been executed. A separate index-only runtime-file removal was authorized after the initial audit; it is recorded below.

## Authorized follow-up after the initial audit

After reviewing the HIGH finding, the user explicitly authorized removing only the tracked runtime files from the Git index while preserving their local copies. The operation removed 10 session entries and 2 cache entries from the index. Verification confirmed:

- All 12 local runtime files remain present.
- None of the 12 entries remains tracked in the current index.
- Exactly those 12 deletions are staged; no other paths are staged.
- No commit, push, merge, or history rewrite was performed.

This changes the current working snapshot on a future commit but does not erase the existing blobs from `HEAD`, shared history, `origin/main`, or other refs. Session validity has not been checked or invalidated. Therefore the publish/staging blocker remains until the owner assesses any active sessions and the historical exposure.

## Repository state

State captured before creating this report:

| Item | Result |
|---|---|
| Repository | `Elfend11/buketbunga` |
| Branch | `chore/post-merge-local-review` |
| HEAD | `1af9d332d0e0490195febc1f51b4b0bea1807a1f` |
| Branch tracking ref | `origin/chore/post-merge-local-review` at the same HEAD |
| Local `main` | `471b4c191d8efa6036441f26881604028c3ab076` |
| `origin/main` | `fc504a9a4f909a5ce8106d4341e917e6131b3dc7` |
| `main...HEAD` | 0 behind, 5 ahead |
| `origin/main...HEAD` | 0 behind, 1 ahead |
| Working tree | 28 modified tracked files; 11 untracked files |
| Index | 0 staged files |
| Working-tree diff | 28 files; 967 insertions, 185 deletions |
| `.env` / `.env.example` status | No changes reported |

Recent history:

```text
1af9d33 chore: complete baseline cleanup and database verification
fc504a9 Merge pull request #3 from Elfend11/fix/foundation-repair
1f690a9 chore: integrate
00e0ae2 Merge pull request #2 from Elfend11/fix/foundation-repair
016ce41 fix: repair BLOOME application foundation
```

### Branch comparison

The branch is one commit ahead of `origin/main`; it is five commits ahead of local `main`. The local `main` ref is older than `origin/main`. The branch-only comparison contains 201 changed paths (1,019 insertions and 9,124 deletions); 138 of those are compiled-view deletions under `storage/framework/views/`. There is no branch-only migration change and no migration or route file in the working-tree diff.

The 12 tracked session/cache files are present in both `HEAD` and `origin/main`; they are not additions from the review branch. The current branch-only storage diff consists of the 138 compiled-view deletions, not session/cache payload changes.

## Runtime-file assessment

Runtime names and payloads are intentionally withheld.

| Current snapshot / working tree | Count | Assessment |
|---|---:|---|
| Tracked session files in `HEAD` | 10 | Runtime data; authentication-marker concern was recorded in the earlier redacted security review. Validity is unverified. |
| Tracked cache data files in `HEAD` | 2 | Runtime-generated data; not appropriate as source-controlled files. |
| Runtime entries still tracked in current index | 0 | The 10 session and 2 cache entries are staged for deletion by the authorized follow-up. |
| Tracked compiled views in `HEAD` | 0 | The branch-only commit removed 138 tracked compiled views. |
| Ignored local session files | 1 | Remains local and is not included in the proposed staging groups. |
| Ignored local compiled views | 18 | Remain local and are not included in the proposed staging groups. |
| Newly tracked runtime files in current working diff | 0 | No runtime payload is proposed for staging. |

The runtime files in `HEAD` are already shared with `origin/main`, but are still part of the current snapshot and repository history. That distinction means this working-tree changeset does not add them, but staging the unrelated changes would not remove their exposure either.

The nested markers at `storage/framework/cache/data/.gitignore`, `storage/framework/sessions/.gitignore`, and `storage/framework/views/.gitignore` ignore generated contents while preserving each marker. They do **not** untrack files already in Git, remove runtime data, or clean history.

Before any later staging/publishing decision:

1. Establish whether the tracked session payloads originated from a live environment and whether any corresponding sessions could still be active. Do not disclose raw payloads or identifiers.
2. If live sessions may be represented, invalidate them through the application's supported operational process. Do not claim this has happened.
3. Preserve any local runtime data needed by the running application before a separate, approved repository cleanup. Do not delete the local ignored session or compiled-view files as part of this plan.
4. If sensitive material is confirmed in shared Git history, assess rotation/invalidation and history remediation separately with repository owners and collaborators. No history rewrite is proposed or performed here.

## Changeset overview and per-file classification

Groups:

- **Commit 1 — functional and upload-safety fixes**: related controllers, services, upload configuration, and regression tests.
- **Commit 2 — UI/UX refinement**: public/admin Blade views and their CSS/JavaScript behavior.
- **Commit 3 — runtime ignore markers**: prevents future generated runtime contents from being newly added.
- **Commit 4 — documentation**: deployment/storage guidance and this current staging plan.
- **Exclude / review**: historical reports whose snapshots are stale or superseded.

| File | Git status | Classification / commit | Change and purpose | Dependency / separation risk |
|---|---|---|---|---|
| `app/Http/Controllers/Admin/AdminCategoryController.php` | Modified | COMMIT 1 | Category validation and active-status behavior. | Keep with category admin view and regression coverage; new view supplies the active checkbox. |
| `app/Http/Controllers/Admin/AdminProductController.php` | Modified | COMMIT 1 — shared | Product availability and upload/image replacement behavior. | Mixed functional and upload-security changes in one file; do not split the file across commits. Keep with sanitizer and replacement tests. |
| `app/Http/Controllers/CatalogController.php` | Modified | COMMIT 1 | Public filtering and estimator input normalization/validation. | New product-detail form and estimator JS consume this contract; backend accepts the previous flat payload, allowing this commit to precede the UI commit. |
| `app/Http/Controllers/HomeController.php` | Modified | COMMIT 1 | Homepage available-product/category data. | New homepage view uses the controller-provided values; backend-first order is safe. |
| `app/Services/FileUploadSanitizerService.php` | Modified | COMMIT 1 — shared | Server-detected image MIME maps to canonical `.jpg`, `.png`, or `.webp` storage suffix; UUID filenames. | Keep with `AdminProductController` and sanitizer/replacement tests. |
| `app/Services/WhatsAppLinkGeneratorService.php` | Modified | COMMIT 1 | Updates inquiry text generation while retaining external WhatsApp handoff. | Keep with estimator/catalog behavior; does not add internal order persistence. |
| `public/.htaccess` | Modified | COMMIT 1 — shared | Adds Apache defense against executing scripts from public storage. | Deploy-time web-server behavior; pair with upload extension controls and the Nginx instructions. Apache override configuration is environment-dependent. |
| `tests/Feature/FoundationRepairTest.php` | Modified | COMMIT 1 | Regression coverage for catalog/category/product and estimator fixes. | Tests must accompany the behavior they protect. |
| `tests/Feature/AdminProductImageReplacementTest.php` | Untracked | COMMIT 1 | Authenticated product-image replacement regression coverage. | Depends on the controller, sanitizer, and product-image storage contract. |
| `tests/Feature/FileUploadSanitizerServiceTest.php` | Untracked | COMMIT 1 | Verifies canonical extension handling and rejection of unsupported content. | Keep with the sanitizer implementation. |
| `resources/css/app.css` | Modified | COMMIT 2 | Public/admin visual system, responsive layout, and component refinements. | Shared across the revised Blade views; keep as a single UI asset. |
| `resources/js/app.js` | Modified | COMMIT 2 | Mobile navigation and estimator feedback/WhatsApp-link behavior. | Keep with `customer/catalog/show.blade.php` and the estimator response contract. |
| `resources/views/admin/addons/index.blade.php` | Modified | COMMIT 2 | Admin add-on interface refinement. | Depends on existing admin add-on routes and shared CSS. |
| `resources/views/admin/auth/login.blade.php` | Modified | COMMIT 2 | Admin login interface refinement. | Depends on existing authentication routes and shared CSS. |
| `resources/views/admin/categories/index.blade.php` | Modified | COMMIT 2 | Adds category editing/active-status controls and refreshed layout. | Depends on category controller validation and active-status behavior in Commit 1. |
| `resources/views/admin/dashboard/index.blade.php` | Modified | COMMIT 2 | Admin dashboard UI refinement. | Shared layout/CSS only. |
| `resources/views/admin/personalization/index.blade.php` | Modified | COMMIT 2 | Personalization management UI refinement. | Existing admin routes and shared CSS. |
| `resources/views/admin/products/create.blade.php` | Modified | COMMIT 2 | Product creation interface refinement. | Existing product form/controller contract; availability checkbox is included. |
| `resources/views/admin/products/edit.blade.php` | Modified | COMMIT 2 | Product editing/gallery interface refinement. | Depends on Commit 1 image replacement and product availability behavior. |
| `resources/views/admin/products/index.blade.php` | Modified | COMMIT 2 | Product list/status interface refinement. | Depends on product availability behavior and existing routes. |
| `resources/views/admin/settings/index.blade.php` | Modified | COMMIT 2 | Business settings interface refinement. | Existing settings routes and shared CSS. |
| `resources/views/customer/catalog/index.blade.php` | Modified | COMMIT 2 | Public catalog interface and filtering refinement. | Depends on active category/product filtering in Commit 1. |
| `resources/views/customer/catalog/show.blade.php` | Modified | COMMIT 2 — shared | Product detail, personalization, add-ons, estimator and WhatsApp interface. | Must remain with `resources/js/app.js`; depends on estimator/controller contract in Commit 1. |
| `resources/views/customer/custom/create.blade.php` | Modified | COMMIT 2 | Public customization/inquiry presentation. | Shared public layout; remains an external inquiry flow, not an internal ticket. |
| `resources/views/customer/home.blade.php` | Modified | COMMIT 2 | Homepage redesign and available product presentation. | Depends on homepage values supplied by Commit 1. |
| `resources/views/customer/static/about.blade.php` | Modified | COMMIT 2 | Public about-page refinement. | Shared CSS/layout. |
| `resources/views/customer/static/contact.blade.php` | Modified | COMMIT 2 | Public contact-page refinement. | Shared CSS/layout and external contact flow. |
| `resources/views/layouts/app.blade.php` | Modified | COMMIT 2 | Shared public layout and mobile navigation markup. | Keep with CSS/JS navigation behavior. |
| `storage/framework/cache/data/.gitignore` | Untracked | COMMIT 3 | Ignores future generated cache contents while preserving the marker. | Does not untrack the two cache files already in `HEAD`. |
| `storage/framework/sessions/.gitignore` | Untracked | COMMIT 3 | Ignores future generated session contents while preserving the marker. | Does not untrack the ten session files already in `HEAD`; this is not a remediation for the blocker. |
| `storage/framework/views/.gitignore` | Untracked | COMMIT 3 | Ignores future compiled views while preserving the marker. | Complements the existing branch-only compiled-view deletions. |
| `docs/04-technical-and-architecture/ARC-009-file-storage-architecture.md` | Modified | COMMIT 4 | Documents storage execution restrictions and deployment guidance. | Keep with the upload-storage controls; example configuration is not proof of deployed configuration. |
| `docs/07-deployment-and-guides/FIN-007-installation-guide.md` | Modified | COMMIT 4 | Adds Nginx/deployment security guidance. | Keep with the upload-storage controls; live Nginx configuration was not inspected. |
| `docs/07-deployment-and-guides/CONTROLLED-STAGING-PLAN-V2.md` | Created by this audit | COMMIT 4, when approved | Current staging, dependency, and risk record. | Supersedes the earlier staging plan; not staged by this audit. |
| `docs/07-deployment-and-guides/BRANCH-HYGIENE-SECURITY-REMEDIATION-REPORT.md` | Untracked | EXCLUDE / REVIEW | Earlier point-in-time report with counts and a blocked verdict. | Snapshot is superseded by this report; do not stage both as current status. |
| `docs/07-deployment-and-guides/CONTROLLED-STAGING-PLAN.md` | Untracked | EXCLUDE / REVIEW | Earlier plan explicitly superseded by the V2 plan. | Its file counts and commands are stale. |
| `docs/07-deployment-and-guides/FINAL-ACCEPTANCE-REVIEW.md` | Untracked | EXCLUDE / REVIEW | Historical acceptance snapshot. | Pre-remediation and not a current representation of readiness. |
| `docs/07-deployment-and-guides/FINAL-BASELINE-ALIGNMENT-REVIEW.md` | Untracked | EXCLUDE / REVIEW | Historical baseline review. | Pre-remediation snapshot; do not present as current evidence. |
| `docs/07-deployment-and-guides/PRE-COMMIT-AUDIT-REPORT.md` | Untracked | EXCLUDE / REVIEW | Historical pre-commit audit. | File inventory and conclusions predate remediation/current state. |
| `docs/07-deployment-and-guides/SECOND-PASS-REFINEMENT-REPORT.md` | Untracked | EXCLUDE / REVIEW | Historical refinement report. | Earlier test/change snapshot; not needed in the current changeset. |

## Commit grouping and proposed messages

Four groups are clearer than the initial three-group proposal: runtime ignore rules are a small, separately reviewable hygiene change and should not be mixed into UI work.

### Commit 1 — functional and upload-safety fixes

Recommended message:

```text
fix: harden catalog behavior and image uploads
```

Paths:

```text
app/Http/Controllers/Admin/AdminCategoryController.php
app/Http/Controllers/Admin/AdminProductController.php
app/Http/Controllers/CatalogController.php
app/Http/Controllers/HomeController.php
app/Services/FileUploadSanitizerService.php
app/Services/WhatsAppLinkGeneratorService.php
public/.htaccess
tests/Feature/FoundationRepairTest.php
tests/Feature/AdminProductImageReplacementTest.php
tests/Feature/FileUploadSanitizerServiceTest.php
```

### Commit 2 — UI/UX refinement

Recommended message:

```text
refactor: refine BLOOMÉ public and admin interfaces
```

Paths:

```text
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
```

### Commit 3 — runtime ignore markers

Recommended message:

```text
chore: ignore generated Laravel runtime files
```

Paths:

```text
storage/framework/cache/data/.gitignore
storage/framework/sessions/.gitignore
storage/framework/views/.gitignore
```

This commit prevents future accidental additions but does not remediate already-tracked session/cache files.

### Commit 4 — current technical and staging documentation

Recommended message:

```text
docs: document storage hardening and staging review
```

Paths:

```text
docs/04-technical-and-architecture/ARC-009-file-storage-architecture.md
docs/07-deployment-and-guides/FIN-007-installation-guide.md
docs/07-deployment-and-guides/CONTROLLED-STAGING-PLAN-V2.md
```

The six earlier reports listed as **EXCLUDE / REVIEW** are intentionally omitted.

## Dependency analysis

1. Commit 1 keeps the two upload tests with the sanitizer and the mixed-purpose product controller. Splitting that controller by concern is not safe with ordinary path-based staging.
2. The estimator controller accepts and normalizes the previous flat option-ID payload as well as the new UI representation. The backend can therefore precede the revised detail form/JavaScript; the UI still must not be staged without the estimator implementation.
3. The homepage controller supplies data consumed by the refreshed homepage. Commit 1 before Commit 2 gives the view a compatible backend.
4. Category editing in the refreshed admin view depends on the active-status controller behavior. Keep the two commits in the proposed order.
5. The public layout, stylesheet, navigation script, and estimator detail view form one UI contract and belong together.
6. `.htaccess` is grouped with upload handling because it is a server-side defense-in-depth control. The documentation explains the equivalent Nginx setup, but neither proves the live server configuration.
7. The ignore markers do not depend on source changes, but cannot be treated as removal of tracked runtime data.

## Upload/security review

### Controls verified in source

- Upload endpoints are inside the `auth:admin` route group.
- Request validation accepts JPEG/JPG, PNG, and WebP and limits request uploads to 3 MB; the sanitizer additionally enforces a 5 MB maximum.
- The sanitizer uses server-detected MIME type, allows only JPEG/PNG/WebP, creates a UUID filename, and derives the stored extension from the accepted MIME type. The original filename and extension are not used in the storage name.
- Current call sites supply fixed storage subfolders; user input is not used as a path or filename.
- SVG and other non-allowed MIME types are rejected.
- Apache storage execution protection is present in `public/.htaccess`; Nginx guidance is documented. Actual deployed server configuration and override behavior remain unverified.
- Validation occurs before controller storage calls, so request validation failure does not persist the upload.

### Remaining findings and cautions

1. **Tracked runtime artifacts — HIGH / staging blocker.** Ten session files and two cache files remain in the current snapshot and shared history. Authentication-marker presence was identified in the earlier redacted review; live validity and deployment use are unverified. The current working diff does not add them, but nested ignore markers do not remove them.
2. **Non-atomic replacement/deletion — MEDIUM.** In `AdminProductController`, replacement stores the new image, updates the primary-image row, deletes the old file, and only afterwards updates the product record. A database/storage failure between these operations can leave an inconsistent reference or orphaned file. Gallery/product deletion similarly removes files before confirming database deletion. No fix is made during this audit.
3. **Estimator failure UI state — LOW.** The network-exception branch sets an error message but leaves the link marked `aria-busy` and disabled. A non-422 HTTP error returns without replacing the “calculating” message or re-enabling the link. This is a user-feedback/accessibility issue, not evidence of an exploitable security flaw.
4. **MIME error text — LOW.** The unsupported-format message says only JPG and PNG are allowed although WebP is accepted. This does not bypass validation.
5. **Storage configuration — LOW / deployment check.** The public disk has `throw => false`; a failed `storeAs` can return `false` despite the sanitizer's `string` return type, surfacing as a type error rather than a clear storage exception. Verify error behavior in the target environment.
6. The sanitizer validates MIME and extension but does not decode/re-encode image contents. No executable upload path was demonstrated in the reviewed source; malformed/polyglot image handling and production web-server behavior are residual defense-in-depth considerations.

No evidence was found in the changed files of SQL injection, path traversal through user-controlled storage paths, unsafe original filenames, double-extension storage names, SVG acceptance, new payment/order persistence, or a new unauthenticated upload endpoint.

## Baseline and scope compliance

The changes remain within BLOOMÉ Baseline v1.1: public catalog, category/product management, product images, personalization, add-ons, business settings, price estimation, and WhatsApp inquiry.

No new internal checkout, order persistence/management, payment gateway/status/proof, order tracking, cancellation management, customer accounts, or internal custom-order ticket was found in the changed-file inventory. Routes and migrations are not changed in the working tree. The WhatsApp flow remains external; no order is persisted.

## Migration and data safety

- No migration was created or modified in the working tree.
- `git diff origin/main...HEAD -- database/migrations` is empty.
- `php artisan migrate:status` was run read-only; all 11 listed migrations reported `Ran`.
- No migration, database write, reset, rollback, drop, truncate, or destructive SQL was run.
- No local runtime file was deleted.
- The Vite build generated ignored `public/build` output; it is not in the proposed staging groups.

## Validation results

| Check | Result |
|---|---|
| `php artisan test` | PASS — 22 tests, 75 assertions |
| PHP syntax for all modified/new PHP files | PASS |
| `php artisan route:list --except-vendor` | PASS |
| `composer validate --no-check-publish` | PASS |
| `npm run build` | PASS |
| `php artisan migrate:status` | PASS — read-only; 11 migrations reported `Ran` |
| `git diff --check` | PASS; Git printed line-ending normalization warnings for several files |
| `git diff --cached --check` | PASS; index remains empty |

## Excluded files and staging hygiene

Do not include:

- Any session/cache payload, compiled view, ignored runtime file, local `.env`, credential, key, database dump, backup, or generated `public/build` output.
- The six historical untracked reports identified as **EXCLUDE / REVIEW**. The V2 report supersedes the older staging plan and represents the current audit.
- Any path not explicitly listed in the four staging groups below.

The ignored local session and compiled views were not removed. No secret values or runtime payloads are reproduced in this report.

## Proposed staging commands — NOT EXECUTED

**Do not run these commands while the verdict remains `NOT READY FOR STAGING`.** They are recorded for a future staging session after the runtime-data blocker is resolved. The 12 runtime-file deletions are the only staged paths, as authorized above. Do not stage any of the four planned groups yet. Run one group at a time, inspect the complete cached diff, and commit only after independent approval.

### Group 1

```powershell
git add -- ".\app\Http\Controllers\Admin\AdminCategoryController.php" ".\app\Http\Controllers\Admin\AdminProductController.php" ".\app\Http\Controllers\CatalogController.php" ".\app\Http\Controllers\HomeController.php" ".\app\Services\FileUploadSanitizerService.php" ".\app\Services\WhatsAppLinkGeneratorService.php" ".\public\.htaccess" ".\tests\Feature\FoundationRepairTest.php" ".\tests\Feature\AdminProductImageReplacementTest.php" ".\tests\Feature\FileUploadSanitizerServiceTest.php"
git diff --cached --check
git diff --cached --stat
git diff --cached
```

Recommended commit message: `fix: harden catalog behavior and image uploads`

### Group 2

```powershell
git add -- ".\resources\css\app.css" ".\resources\js\app.js" ".\resources\views\admin\addons\index.blade.php" ".\resources\views\admin\auth\login.blade.php" ".\resources\views\admin\categories\index.blade.php" ".\resources\views\admin\dashboard\index.blade.php" ".\resources\views\admin\personalization\index.blade.php" ".\resources\views\admin\products\create.blade.php" ".\resources\views\admin\products\edit.blade.php" ".\resources\views\admin\products\index.blade.php" ".\resources\views\admin\settings\index.blade.php" ".\resources\views\customer\catalog\index.blade.php" ".\resources\views\customer\catalog\show.blade.php" ".\resources\views\customer\custom\create.blade.php" ".\resources\views\customer\home.blade.php" ".\resources\views\customer\static\about.blade.php" ".\resources\views\customer\static\contact.blade.php" ".\resources\views\layouts\app.blade.php"
git diff --cached --check
git diff --cached --stat
git diff --cached
```

Recommended commit message: `refactor: refine BLOOMÉ public and admin interfaces`

### Group 3

```powershell
git add -- ".\storage\framework\cache\data\.gitignore" ".\storage\framework\sessions\.gitignore" ".\storage\framework\views\.gitignore"
git diff --cached --check
git diff --cached --stat
git diff --cached
```

Recommended commit message: `chore: ignore generated Laravel runtime files`

### Group 4

```powershell
git add -- ".\docs\04-technical-and-architecture\ARC-009-file-storage-architecture.md" ".\docs\07-deployment-and-guides\FIN-007-installation-guide.md" ".\docs\07-deployment-and-guides\CONTROLLED-STAGING-PLAN-V2.md"
git diff --cached --check
git diff --cached --stat
git diff --cached
```

Recommended commit message: `docs: document storage hardening and staging review`

## Final verdict

**NOT READY FOR STAGING.**

The changed source/test/UI files are classifiable into coherent groups, and validations pass. The tracked session/cache entries have been removed from the current index with local copies preserved, but that deletion is not yet committed and does not erase shared history. The prior authentication-marker concern has not been operationally resolved or proven stale. Do not stage the four planned groups, commit, push, merge, or rewrite history until the remaining runtime/session risk is assessed.
