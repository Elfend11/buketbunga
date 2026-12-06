nyebel# BLOOMÉ Anti-Slop Audit 001 — Follow-up

**Date:** 2026-12-03  
**Mode:** After  
**Scope:** Approved findings #1–#7 from `audit-001-2026-12-03.md`

## Outcomes

| Finding | Outcome | Notes |
|---|---|---|
| #1 — Florist identity is inconsistent | Fixed | Customer-facing copy now describes BLOOMÉ as a florist / toko bunga in context. The customer, layout, and admin views no longer use the misleading “butik” wording. |
| #2 — Product photography is missing | Fixed with demonstration assets | Two locally stored, optimized flower photographs are mapped only to the sample flower products and clearly labeled as demonstrations, not actual BLOOMÉ photography. Their Wikimedia Commons source pages record CC0 1.0 terms. No images were mapped to snack, money, or doll bouquets because suitable representation was not verified. |
| #3 — Product content is not approved for publication | Blocked pending owner data | The product seeder identifies its entries as samples awaiting confirmation. No catalog names, compositions, prices, or availability were invented or reseeded. |
| #4 — Mobile horizontal overflow | Fixed | Reproduced a 2 px overflow at narrow widths, traced it to the hero feature's negative mobile margins, and removed the unnecessary bleed. |
| #5 — Business details are incomplete or unconfirmed | Blocked pending owner data | No official WhatsApp number, address, hours, or delivery information was confirmed in the available sources. |
| #6 — Availability is filtered out instead of represented | Fixed | The public catalog and active-category product details now include unavailable products with visible status. Unavailable details omit estimation and WhatsApp actions; the estimate endpoint continues to reject unavailable products. |
| #7 — Add-on details and imagery are incomplete | Partially fixed | Saved add-on descriptions render. A thumbnail renders only when an image path exists on the public storage disk; absent paths and missing files produce no image. No imagery was added. |

## Validation

- `php artisan test`: passed, 36 tests and 165 assertions.
- Coverage includes florist identity, labeled local demonstration imagery on the homepage, catalog, and product detail, plus the previously approved availability and add-on behaviors.
- `npm run build`: passed.
- Browser preview: homepage and catalog were opened at desktop and mobile widths. The catalog photograph loaded, no horizontal overflow was measured at 390 px and 1440 px, and the mobile menu opened successfully with no console errors.
- The local preview has no active catalog products. Product-card/detail image rendering is covered by Laravel feature tests, not by a populated browser catalog.

## Remaining requirements

- A confirmed product catalog with descriptions, prices, and availability is required to complete finding #3 and validate the full customer journey against real catalog data.
- Owner-confirmed contact, operating-hour, and delivery information is required to complete finding #5.
- Approved add-on photography is still absent; the implementation will show existing stored images only when present and will not use placeholder or stock imagery.
