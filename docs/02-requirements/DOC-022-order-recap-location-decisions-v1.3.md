# DOC-022 — Order Recap, Location, Decisions, and Final Price Addendum (v1.3)

**Project:** BLOOMÉ — Flowers & Stories  
**Purpose:** Academic/dosen review addendum for the order-recap, location, owner-decision, final-price, and `Sedang Dibuat` extension.  
**Baseline:** `requirement.md`, `prd.md`, `database-design.md`, `user-flow.md`, `architecture.md`, and `docs/PROJECT-SCOPE-AND-BASELINE-AMENDMENT-v1.2.md`.  
**Status:** Implemented in the repository; automated tests passed locally. This is not evidence of production deployment, owner UAT, or payment verification.

---

## 1. Requirement interpretation

| Requested capability | Implemented interpretation |
|---|---|
| Automatic order recap per customer-selected location | Orders store `delivery_city` as free text captured from the customer draft/confirmation or chat location. Recaps group only by stored values; blank values become `Lokasi belum ditentukan`. The system does not invent city names. |
| Sales and best-seller statistics | Dashboard totals use persisted orders and order items. Actual sales exclude `draft`, `pending_owner_confirmation`, `awaiting_customer_approval`, `rejected`, and `cancelled`. Units sold use `SUM(order_items.quantity)` without a product join, preventing duplicate counting. |
| Period filter | Dashboard and admin order list accept `date_from` and `date_to` and filter `orders.created_at`. Location and period filters combine. |
| Admin accept/reject | Owner decision accepts `accepted` or `rejected` from `draft` or `pending_owner_confirmation`; `cancelled` remains a separate valid operational action while the order is not accepted. Each decision is persisted once with timestamps, history, chat notice, and repeat-decision protection. |
| Final order pricing | Owner can save `total_amount` independently from catalog `products.price`. Each change is written to `order_price_revisions`; the catalog price is never mutated. Saved final price is reused when the offer is sent. |
| `Sedang Dibuat` status | Existing `crafting` status is labelled `Sedang Dibuat`. The production flow is `accepted → processing/crafting → ready_for_delivery → completed`, with cancellation allowed where applicable. |

---

## 2. Status model

| Value | Label | Counted as sale? | Notes |
|---|---|---:|---|
| `draft` | Draft pesanan | No | Customer has not sent the draft, but the owner can still inspect the order and accept/reject/cancel it from the review page or chat. |
| `pending_owner_confirmation` | Menunggu konfirmasi owner | No | Awaiting owner decision/review. |
| `accepted` | Diterima | Yes | Owner accepted or order already entered the accepted stage. |
| `rejected` | Ditolak | No | Terminal owner rejection. |
| `awaiting_customer_approval` | Menunggu persetujuan customer | No | Offer sent; customer must approve/revise. |
| `awaiting_payment` | Menunggu pembayaran | Yes | Customer approved the offer; payment coordination remains manual. |
| `processing` | Diproses | Yes | Operational processing. |
| `crafting` | Sedang Dibuat | Yes | Production/arrangement stage. |
| `ready_for_delivery` | Siap dikirim atau diambil | Yes | Ready for hand-over. |
| `completed` | Selesai | Yes | Completed order. |
| `cancelled` | Dibatalkan | No | Cancelled order/offer. |

`SALE_STATUSES = [accepted, awaiting_payment, processing, crafting, ready_for_delivery, completed]`. Rejected and cancelled orders never contribute to sales totals, best sellers, or units sold.

---

## 3. Location capture rules

1. `orders.delivery_city` is nullable, indexed free text with a maximum of 100 characters.
2. Customer draft update/confirmation accepts `delivery_city` and trims blank strings to `null`.
3. Customer chat location accepts `city`; when the latest active order exists, the city is stored on that order and in the location message metadata.
4. The admin order list and dashboard use only the stored value. Blank/null values are grouped under `Lokasi belum ditentukan`.
5. The public/customer UI may suggest `Samarinda` and `Balikpapan` via a datalist, but validation accepts other customer-entered locations; no location is fabricated.

---

## 4. Decision rules

1. `draft` and `pending_owner_confirmation` orders may be accepted or rejected through the decision action. The decision form remains available even when a quote already exists, as long as no decision has been recorded.
2. `accepted` sets `status = accepted` and `owner_accepted_at`.
3. `rejected` sets `status = rejected`, `owner_rejected_at`, and `rejection_reason` from the owner note.
4. `hasOwnerDecision()` is true when either decision timestamp exists. A repeat decision returns a validation error.
5. Every decision writes `order_status_histories` and a system chat message when a conversation exists.
6. If a quote was already sent before rejection, its snapshot status is changed to `rejected` with a rejection timestamp.
7. `cancelled` remains available from the same action dropdown only while cancellation is a valid transition; it does not create an owner decision timestamp.
8. When the owner accepts a draft, the customer can still confirm the order details from the customer order page. That confirmation records `customer_confirmed_at` without taking the order back to `pending_owner_confirmation`, so the owner can then prepare a quote.
9. Decision history and rejection reason remain visible to the owner and customer.

---

## 5. Final price rules

1. Owner enters a positive final total through `PATCH /admin/pesanan/{order}/harga`.
2. `orders.total_amount` and `final_price_confirmed_at` are updated; `products.price` is not changed.
3. A changed price writes one `order_price_revisions` row containing previous total, new total, actor type/id, note, and timestamp.
4. Saving the same total again does not create a duplicate revision.
5. `sendQuoteByOwner()` uses the saved final total when available; otherwise it calculates catalog base subtotal plus an owner-entered custom/adjustment fee.
6. Customer quote approval still applies to the offered snapshot. A revision request returns the order to owner review and requires a new quote and approval.
7. Delivery fees remain unconfirmed until the owner states them; the system does not invent a delivery amount.

---

## 6. Dashboard calculation rules

- **Total orders:** count of orders matching active location/period filters.
- **Sale orders:** count of filtered orders whose status is in `SALE_STATUSES`.
- **Units sold:** sum of `order_items.quantity` for sale-status orders, joined directly to `orders` without joining products.
- **Sales revenue:** sum of sale-status `order_items.subtotal`; this is an item-value metric, not a payment-received metric.
- **Accepted/rejected count:** orders with `owner_accepted_at` / `owner_rejected_at` in the filtered set.
- **Status counts:** count per status for the filtered set.
- **Best sellers:** grouped by product on sale-status items; units, distinct order count, and item revenue.
- **Location recap:** grouped by `COALESCE(NULLIF(delivery_city, ''), '__unassigned')`; each group shows total orders, sale orders, best seller, and up to five recent orders.
- **No double counting:** rejected/cancelled/non-sale orders are excluded from sales metrics; location grouping does not join items.

---

## 7. Database changes

Migration: `2026_12_11_000001_add_order_recap_and_decision_fields.php`

### `orders` additions

| Column | Type | Purpose |
|---|---|---|
| `delivery_city` | string(100), nullable, indexed | Customer-selected delivery location for recap. |
| `owner_rejected_at` | timestamp, nullable | Rejection decision timestamp. |
| `rejection_reason` | text, nullable | Owner rejection reason/note. |
| `final_price_confirmed_at` | timestamp, nullable | Last owner-confirmed final order price. |

### `order_price_revisions`

| Column | Type | Purpose |
|---|---|---|
| `id` | bigint unsigned PK | Revision identifier. |
| `order_id` | FK → orders, cascade delete | Order whose price changed. |
| `changed_by_type` | string(20), nullable | `admin` for owner changes. |
| `changed_by_id` | bigint unsigned, nullable | Admin id where available. |
| `previous_total` | decimal(12,2), nullable | Price before the change. |
| `new_total` | decimal(12,2) | Price after the change. |
| `note` | text, nullable | Reason/description. |
| `created_at` | timestamp | Revision time. |

Indexes: `orders.delivery_city`; `order_price_revisions(order_id, created_at)`.

---

## 8. Routes and application components

| Route/component | Responsibility |
|---|---|
| `GET /admin/dashboard` (`admin.dashboard`) | Filtered recap, status counts, best sellers, units sold, location cards. |
| `GET /admin/pesanan` (`admin.orders.index`) | Search and filter orders by status, location, period. |
| `GET /admin/pesanan/{order}` (`admin.orders.show`) | Review detail, decision form, final-price form, quote form, history. |
| `PATCH /admin/pesanan/{order}/status` (`admin.orders.status`) | Accept/reject decision or operational status transition. |
| `PATCH /admin/pesanan/{order}/harga` (`admin.orders.price`) | Save final order price and revision record. |
| `POST /admin/pesanan/{order}/penawaran` (`admin.orders.quote`) | Send/re-send owner offer using saved final price or calculated fee. |
| `App\Services\AdminOrderReportService` | Dashboard aggregation, best sellers, location recap, filters. |
| `App\Services\OrderChatService` | Decisions, status transitions, final pricing, quote logic, customer location updates. |
| `App\Models\Order` | Status labels, sale/closed status sets, location label, transitions, decision helpers. |
| `App\Models\OrderPriceRevision` | Price-change audit rows. |

---

## 9. Verification evidence

Local automated checks:

- `php artisan test --compact`: **98 tests passed, 984 assertions**.
- Focused new tests in `tests/Feature/AdminOrderRecapTest.php`: **6 tests, 103 assertions**, covering location/period recap, best-seller and units exclusion, decision persistence and repeat protection, final-price revision and catalog-price isolation, `Sedang Dibuat` transition, and location capture from confirmation/chat.
- `npm run build`: recorded in the final project report.
- `git diff --check`: recorded in the final project report.

These checks are local implementation evidence, not production UAT or owner acceptance.
