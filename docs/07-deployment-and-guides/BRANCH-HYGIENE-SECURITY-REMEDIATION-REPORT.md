# BLOOME - Branch Hygiene & Security Remediation Report

Audit date: 2026-12-01

## Executive Summary

**Final verdict: BLOCKED — SECURITY REMEDIATION REQUIRED**

Remediation performed in the working tree:

- The upload sanitizer now derives its stored extension from the verified MIME type rather than the client filename.
- Added tests for a valid raster image named with a `.php` suffix and for rejecting non-image content.
- Added an admin replacement-upload regression test and persisted the product's replacement `image_path`.
- Added storage-scoped script-denial rules to Apache and the documented Nginx server block; aligned the storage architecture example.
- Added narrow ignore markers for Laravel runtime cache, session and compiled-view directories. They do not delete local files.
- Corrected the earlier controlled-staging report: the 12 cache/session files are part of shared `origin/main` history, not a branch-only addition.

The blocker remains: the shared repository snapshot still contains nine session records and one runtime marker under `storage/framework/sessions/`. Redacted inspection found authentication markers in two records and CSRF markers in nine. Whether any session is still valid cannot be established from Git history, and no session was invalidated or revoked. These files are already in the shared base, so the review branch does not newly introduce them, but they remain in the merge snapshot. The actual deployed web-server configuration is also not available for verification.

No staging, commit, push, merge, history rewrite, database change, or runtime-file deletion was performed.

## Repository State

| Item | Verified state |
|---|---|
| Branch / HEAD | `chore/post-merge-local-review` / `1af9d332d0e0490195febc1f51b4b0bea1807a1f` |
| Local `main` | `471b4c191d8efa6036441f26881604028c3ab076` |
| `origin/main` | `fc504a9a4f909a5ce8106d4341e917e6131b3dc7` |
| Divergence | Branch is 5 commits ahead of local `main`, 1 ahead of `origin/main`; local `main` is 4 behind `origin/main`. |
| Remote tracking | `origin/chore/post-merge-local-review` exists locally at the same HEAD. No fetch was performed, so current server state and collaborator activity are unverified. |
| Index | 0 staged paths. |
| Working tree | 28 modified paths and 10 untracked paths before this report is added. A further report file will be untracked. |
| Local runtime files | 1 untracked session file and 18 compiled views remain on disk, now ignored by the new rules. No runtime file was deleted or read for its payload. |

The previous [controlled staging plan](./CONTROLLED-STAGING-PLAN.md) is marked superseded because this remediation changed the changeset and its file counts.

## Runtime File Inventory

File basenames that can act as session identifiers or cache keys are redacted. First-added and last-modified below mean Git commit history, not filesystem modification time.

| Redacted path | Type | First added | Last modified | Redacted content assessment |
|---|---|---|---|---|
| `storage/framework/cache/data/<redacted-cache-key-01>` | Cache data | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | No auth, CSRF, or cookie-key marker in the bounded scan. Payload not reproduced. |
| `storage/framework/cache/data/<redacted-cache-key-02>` | Cache data | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | No auth, CSRF, or cookie-key marker in the bounded scan. Payload not reproduced. |
| `storage/framework/sessions/<redacted-session-id-01>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token marker present; no login marker detected. |
| `storage/framework/sessions/<redacted-session-id-02>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token marker present; no login marker detected. |
| `storage/framework/sessions/<redacted-session-id-03>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token and login/auth marker present. |
| `storage/framework/sessions/<redacted-session-id-04>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token marker present; no login marker detected. |
| `storage/framework/sessions/<redacted-session-id-05>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token and login/auth marker present. |
| `storage/framework/sessions/<redacted-session-id-06>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token marker present; no login marker detected. |
| `storage/framework/sessions/<redacted-session-id-07>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token marker present; no login marker detected. |
| `storage/framework/sessions/<redacted-session-id-08>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token marker present; no login marker detected. |
| `storage/framework/sessions/<redacted-session-id-09>` | Session | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | CSRF/token marker present; no login marker detected. |
| `storage/framework/sessions/runtime-prerequisite-write-check.txt` | Runtime marker in session directory | `1f690a9` — 2026-11-25 12:43 +08 | Same commit | No auth, CSRF, or cookie-key marker detected. |

The scan checked field-name patterns only. No raw session payload, key, value, cookie, password, or token was printed. A marker scan cannot prove the absence of other sensitive data or establish whether a session is live.

## Current Snapshot vs. History

| View | Result |
|---|---|
| Current `HEAD` | Tracks 12 runtime files: 2 cache files and 10 files in the session directory. |
| `origin/main` | Tracks the same 12 files with identical content; `HEAD` has no cache/session diff against it. |
| Branch-only history | The review commit `1af9d33` removes 138 compiled Blade-view artifacts from the snapshot. It does not add the 12 cache/session files. |
| Current working tree | Has 1 additional untracked session file and 18 untracked compiled views. The new ignore markers hide them from ordinary untracked status, but all 19 files remain on disk. |
| Merge snapshot | Retains the 12 shared cache/session files inherited from `origin/main`; contains no compiled views from the removed 138-file set. The eight local untracked runtime files do not enter a merge snapshot. |
| Repository history | The 12 tracked runtime files were first added and last modified by shared commit `1f690a9`; they are already in the history of `origin/main`. The compiled views remain available in prior history even though the review snapshot deletes them. |

## Runtime Exposure Assessment

- Nine session records contain a CSRF/token marker; two also contain a login/auth marker. One additional file is a write-check marker, not a session-ID-named record.
- No explicit cookie/session-ID key name or password key was detected by the redacted marker scan. This is not a comprehensive content proof.
- The Git commit date does not establish session expiry. The deployed session driver, lifetime, active server-side session store, and cookie-encryption state were not inspected.
- Treat the session records as potentially sensitive until the application owner confirms they are expired or invalidated. Invalidate affected sessions on any deployment that may use them. Credential or application-key rotation is not established as necessary by the evidence here; do it only if incident review finds those secrets were exposed.
- No session was accessed for use, no session was revoked, and no credential was rotated.

## Git History Analysis and Recommendation

The remote-tracking ref `origin/chore/post-merge-local-review` points to the current HEAD, and the session/cache files were committed in history shared with `origin/main`. This is evidence that the branch has a remote counterpart; collaborator use and the current remote state cannot be confirmed without querying the server.

A follow-up deletion from the repository snapshot is sufficient to stop these files being present in future checkouts after that deletion is merged. It does **not** remove old blobs from Git history. Before such a changeset:

1. Confirm which local/runtime files must remain available and back up any data that must be retained.
2. Invalidate potentially active sessions through the owning application/deployment process.
3. Remove runtime files from the index in a separately authorized changeset, using an approach that preserves the local working copies; do not delete the working files as part of this audit.
4. Verify deployment behavior, since a deployment that applies repository deletions may remove old session files and intentionally log users out.

History rewrite is not recommended as an uncoordinated branch-only action: the files are in the shared `origin/main` ancestry, and the review branch has a matching remote-tracking ref. Purging history would require repository-wide coordination across main, remote branches, clones, backup refs, and collaborators. Rewriting history would not revoke an active session; invalidation is required regardless. No reset, rebase, filter-repo, amend, force push, or other history rewrite was performed.

## Upload Sanitizer Audit

| Area | Evidence and result |
|---|---|
| Callers | The only sanitizer caller is `AdminProductController`: product create, product update/replacement, gallery upload, and image deletion. Upload subfolders are fixed (`products` and `products/gallery`), not request-controlled. |
| Validation and sizes | Store/update request rules and gallery validation allow JPEG/JPG/PNG/WebP with a 3 MB request limit. The service independently caps at 5 MB and checks detected MIME against JPEG/PNG/WebP. |
| MIME and extension | Previously, the service stored the client-supplied extension after MIME validation. It now maps `image/jpeg` → `jpg`, `image/png` → `png`, and `image/webp` → `webp`, rejecting any other MIME. |
| SVG and spoofing | SVG is excluded by the allowed MIME and request rules. Extension and MIME mismatch no longer controls the stored suffix. The service does not trust the original filename for naming; it uses a UUID. |
| Image processing | Upload bytes are stored as supplied; there is no decode/re-encode step. The permitted raster MIME types and the documented `nosniff` header guidance reduce active-content risk, but image re-encoding remains useful defense-in-depth. GD was unavailable in the test environment, so no image-processing dependency was added. |
| Storage and executable files | Uploads use the public disk and are reachable under `/storage`. The root Apache config now denies executable extensions under `/storage/`. The deployment Nginx example places a flat storage-scoped executable-extension deny regex before the generic PHP FastCGI handler; the architecture snippet now uses the same flat regex and must retain that ordering when integrated. The actual deployed virtual host and Apache `AllowOverride` behavior remain unverified. |
| Path traversal and symlinks | Stored names are UUID-based; caller subfolders are constants; no user-controlled filesystem path or symlink traversal was found in the upload flow. |
| Validation failure | Form Request/gallery validation and service size/MIME checks occur before storage, so rejected validation does not persist a public-disk file. |
| Replacement/deletion | New image storage and primary-image-row update precede old-file deletion. Those filesystem/DB operations are not one transaction. A later database failure can leave orphaned files or references out of sync. The product-level `image_path` was also omitted from the final update fields; that omission is fixed and covered by a feature test. Transactional compensation and deletion-after-commit remain follow-up work. |
| Authorization | Upload and deletion routes are inside the `auth:admin` route group. The request `authorize()` methods return true, but route middleware enforces admin authentication. No public upload caller was found. |
| Existing coverage | New service tests cover MIME-derived extension for a file named `.php` and rejection of non-image content. A new authenticated feature test covers product image replacement, product/primary-image path consistency, and old-file cleanup. Oversize, route authorization, validation failure, and storage/DB failure permutations remain untested. |

## Security Findings

| # | Severity | File | Lines | Vulnerability | Confidence |
|---|----------|------|-------|---------------|------------|
| 1 | 🟠 HIGH | [`FileUploadSanitizerService.php`](../../app/Services/FileUploadSanitizerService.php#L32) | 32-39 | Client-supplied extension could produce a public `.php` path despite MIME validation. Fixed by deriving the extension from the accepted MIME and adding regression tests. | 8/10 |
| 2 | 🟠 HIGH | `storage/framework/sessions/<redacted-session-id>` | N/A | Shared Git history contains session records with CSRF markers and two login/auth markers. Active status is unknown; session invalidation remains pending. | 9/10 for artifact markers; active status unknown |
| 3 | 🟡 MEDIUM | [`FIN-007-installation-guide.md`](./FIN-007-installation-guide.md#L187), [`public/.htaccess`](../../public/.htaccess#L1) | 187-195; 1-2 | Before remediation, executable handling for `/storage` was not explicitly denied in the install example/root Apache rules. The docs and Apache rule are now hardened; production server configuration still needs verification. | 8/10, conditional on deployed config |

### Non-security data-integrity observation

The replacement flow performs filesystem and database operations in sequence without a transaction/compensating cleanup. The direct stale `Product.image_path` assignment omission is fixed. Failures after image storage or primary-row changes can still leave an orphaned file or inconsistent references; a transactional/compensating design needs a separate focused change and failure-injection tests.

## `.gitignore` Assessment

The root `.gitignore` already excludes vendor/dependency directories, public build/hot outputs, local environment files, storage keys/logs, and PHPUnit/npm-generated files. It did not cover Laravel cache data, sessions, or compiled Blade views.

Added:

- [`storage/framework/cache/data/.gitignore`](../../storage/framework/cache/data/.gitignore)
- [`storage/framework/sessions/.gitignore`](../../storage/framework/sessions/.gitignore)
- [`storage/framework/views/.gitignore`](../../storage/framework/views/.gitignore)

Each marker ignores runtime contents while retaining its `.gitignore`. These exact directory-local rules do not mask application source. `git check-ignore` verified the patterns match runtime files. The 12 files already tracked remain tracked until a separate deletion changeset is staged and committed; ignore rules alone do not untrack them. The 19 untracked local runtime files remain physically present. No broad `*.tmp`, `*.bak`, or `*.sql` rule was added; no local backup or dump was found in the current Git status.

## Remediation Changes Performed

- Updated `FileUploadSanitizerService::storeImage()` to choose only the canonical extension for accepted MIME types.
- Added [`FileUploadSanitizerServiceTest.php`](../../tests/Feature/FileUploadSanitizerServiceTest.php) with extension-mismatch and invalid-content tests.
- Updated `AdminProductController` to persist the replacement `image_path`.
- Added [`AdminProductImageReplacementTest.php`](../../tests/Feature/AdminProductImageReplacementTest.php).
- Added the Apache storage execution denial and a Nginx deny rule before the generic PHP handler in both deployment and architecture examples.
- Added the three runtime ignore markers described above.
- Corrected and marked the prior staging plan as superseded.

No runtime files were removed, copied, or rewritten. No session contents or secret values were disclosed.

## Changes Not Performed

- No session invalidation/revocation or credential/application-key rotation.
- No removal of already-tracked runtime files from the index or repository snapshot.
- No Git history rewrite.
- No verification or modification of live Apache/Nginx configuration.
- No transactional rewrite of upload replacement/deletion handling.
- No staging, commit, push, merge, branch switch, reset, rebase, cherry-pick, or database/migration operation.

## Regression Test Results

- `php artisan test`: **22 tests passed, 75 assertions**.
- PHP syntax checks: sanitizer, admin product controller, and both new feature tests passed.
- `php artisan route:list --except-vendor`: completed successfully.
- `git diff --check`: passed. Git emitted existing LF-to-CRLF normalization warnings for modified files; no whitespace errors.
- Vite build not run because no frontend asset was changed in this remediation.
- Tests use the PHPUnit-configured in-memory SQLite environment; no live database was modified.

## Remaining Risks and Next Steps

1. Have the application/deployment owner invalidate any potentially active sessions represented by the tracked artifacts. Do not treat Git timestamps as proof of expiry.
2. Decide whether policy requires repository-wide history cleanup after session invalidation; coordinate with repository owners and collaborators before any rewrite.
3. In a separate authorized changeset, remove the 12 cache/session artifacts from the repository snapshot while preserving local runtime files. Keep the new ignore markers.
4. Verify the actual production Nginx/Apache configuration denies script execution in storage; documentation and `.htaccess` do not prove the live virtual host uses them.
5. Add failure-injection tests and a transactional/compensating approach for upload replacement and old-file deletion.
6. Regenerate the controlled staging plan after these blockers are resolved; the previous plan's staging commands are stale.

## Final Verdict

**BLOCKED — SECURITY REMEDIATION REQUIRED**

The direct upload-extension issue is remediated and regression-tested, but session artifacts with authentication markers remain in the shared snapshot and have not been invalidated. Live server configuration is unverified. Do not continue to controlled staging until the remaining actions are resolved.
