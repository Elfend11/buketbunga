# BLOOMÉ — Proposal Scope and Baseline Amendment v1.2

## 1. Document control and authority

- **Purpose:** Amend the proposal baseline v1.1 to record the explicitly requested and implemented web-ordering expansion without discarding the original business concept.
- **Baseline:** Proposal BLOOMÉ v1.1, dated 26 November 2026, and the original project charter.
- **Amendment version:** 1.2.
- **Authority:** This amendment records the requester's explicit development decision to implement the extension while retaining the proposal as the baseline. It is not evidence of a separate sponsor signature, RAB approval, UAT acceptance, production deployment, or formal handover.
- **Precedence:** Read the proposal and this amendment together. Where v1.1 says that customers are anonymous, orders are never stored, or all order handling is outside the website, this v1.2 amendment supersedes that statement for the extended workflow described below. Unchanged catalog, personalization, brand, and business constraints remain based on v1.1.
- **Repository status:** The application already contains the described Laravel, Blade, Vue 3, and database workflow. This document does not assert that every production, owner-acceptance, or deployment activity is complete.
- **Successor addendum (v1.3):** Order-recap/location statistics, owner accept/reject decisions, final order pricing with revision history, and `Sedang Dibuat` are documented in [DOC-022](02-requirements/DOC-022-order-recap-location-decisions-v1.3.md). Where this v1.2 document lists statuses or says no new status is introduced, the v1.3 addendum and current root documentation take precedence.

## 2. Scope lineage

### 2.1 Proposal baseline v1.1

The original proposal remains the baseline for:

- The BLOOMÉ public website, interactive product catalog, category browsing, product detail, product imagery, and availability.
- Product-specific personalization, notes, and the original proposal's estimated-price concept.
- WhatsApp as the existing business communication channel for availability, delivery, and payment coordination.
- Owner administration of catalog data and protected admin access.
- The Laravel/PHP, MySQL, Blade, Vite, JavaScript/CSS, and three-layer architecture direction, and the Waterfall project method.

The original proposal excluded web-persisted orders, customer accounts, internal order status, online payment processing, and checkout. Those exclusions describe v1.1 only and are amended by the approved development scope below.

### 2.2 Explicit development extension recorded in v1.2

The following are retained as an extension to v1.1, not treated as accidental scope creep or removed to force a match with the original WhatsApp-only order flow:

- Customer registration/authentication and a persistent customer conversation.
- Live Chat with message polling, customer/owner replies, photo attachments and previews, and existing chat actions.
- Persisted catalog and custom-bouquet order drafts associated with the correct customer and conversation.
- An owner-facing order review opened from the conversation, including product and image references, item details, customer choices, notes, reference images, and price state.
- Server-calculated catalog pricing, order snapshots, owner-prepared offers, customer approval or revision requests, and auditable status changes.
- Order summaries and approval/revision interaction in the customer workflow.
- Product-linked personalization configuration, with customer selections stored as order-item snapshots so later catalog configuration changes do not silently rewrite an existing order.
- Owner Live Chat as the principal review workspace. Personalization is managed in product context and reviewed in order context, not as a primary standalone admin destination.

These are website-mediated inquiry and order-management features, not a payment gateway or a claim that clicking a button alone constitutes a completed sale.

### 2.3 Exclusions and retained data

- No payment gateway, automatic bank reconciliation, or automatic payment verification is claimed.
- Delivery fees or custom fees without a valid configured rule or owner-confirmed amount remain **Menunggu konfirmasi**; they must not be invented or presented as a final charge.
- Add-on selection and management are not exposed in the current customer or admin UI. Existing tables, product relationships, and historical order snapshots are retained for data integrity and legacy-order review; this amendment does not authorize destructive deletion.
- Legacy and historical records must remain readable. Current product configuration must not overwrite previously stored order snapshots.
- No migration, database reset, truncation, or production-data change is authorized by this document.

## 3. Functional requirements

### 3.1 Customer

1. Browse the current Laravel-backed catalog and see the product, image, category, price-confirmation state, and availability from the same product record used by admin.
2. Select only personalization options and values attached to the selected product and currently available for selection.
3. Submit a catalog or custom-bouquet draft in the authenticated conversation workflow, with quantity, selected values, customer notes, and reference-photo path where supplied.
4. See the draft/offer status and the order information associated with their conversation.
5. Review an owner offer and either approve it or request a revision. Approval applies to the quoted snapshot; a revision request returns the offer for owner review rather than silently accepting changed details.
6. Continue payment and delivery coordination with the owner using the supported business workflow. No automated payment outcome is implied.

### 3.2 Owner/admin

1. Use protected admin authentication and open a conversation with its customer and associated draft/orders.
2. Reply to the customer, send supported attachments and product cards, and update the conversation status using existing allowed transitions.
3. Review product/catalog references, item quantities, selected personalization, custom requests, notes, customer contact/shipping information, and reference images in conversation/order context.
4. Prepare or revise an offer using server-validated product prices and order data. Custom fees may be included only when set by an authorized owner action; unknown delivery charges remain pending confirmation.
5. Send the offer into the associated conversation and record approval or requested revision as an order event/status transition.
6. Manage personalization from product context. Do not restore a standalone primary Personalization navigation item or Add-on admin menu.

### 3.3 Catalog and media consistency

- Customer and admin catalog views use the same persistent product records, image paths, categories, price-confirmation state, and availability flags.
- Product images use the stored product/gallery reference and Laravel's configured public asset/storage URL handling. A fallback is not a substitute for a missing product image record.
- Customer-facing slideshows and the catalog photo gallery are derived from those same available, price-confirmed product records and their saved images; they do not use a separate hardcoded photo list. Unassociated image assets remain preserved but are not presented as catalog products or offers until their product details and price are confirmed.
- Catalog seeds/imports must remain safe to rerun and must not overwrite owner edits or create duplicate products.
- Price-unconfirmed imported products are not represented as final, owner-approved prices.

## 4. Non-functional requirements

- Preserve Laravel authorization, authentication guards, CSRF protection, request validation, and server-side price calculation.
- Keep order/customer data isolated by authenticated user and owner authorization.
- Preserve the order's product, price, selected-option, note, and image-reference snapshots after creation or quotation.
- Keep message polling, attachment preview, composer submission, and internal message scrolling usable without forcing the page itself to scroll on desktop.
- On small screens, use a single-column chat and place/collapse contextual customer/order details without horizontal overflow or clipping.
- Preserve existing brand tokens, accessible labels, and responsive behavior.
- Do not claim production reliability, uptime, or acceptance thresholds not established by measured evidence.

## 5. Business rules

1. Laravel/database values, not browser-submitted totals, are authoritative for catalog prices and allowed personalization values.
2. A product can offer only its related personalization options; unavailable values and options for other products cannot be accepted.
3. A submitted order stores a snapshot of the relevant item, image reference, price, personalization choices, notes, and custom details. Later product edits do not mutate that snapshot.
4. An owner offer is distinct from a draft, customer-approved order, payment, and production work.
5. A changed offer requires customer approval again; a revision request is not approval.
6. Unknown shipping or custom costs are not included as fabricated final amounts.
7. Order status transitions use the model's allowed transitions. This v1.2 amendment did not introduce new statuses; the later v1.3 order-operations addendum adds `accepted`/`rejected`, labels `crafting` as `Sedang Dibuat`, and defines the sale-status set.
8. Add-on is excluded from active customer/admin selection UI. Hiding it does not delete historical Add-on data or its relationships.
9. A direct WhatsApp hand-off remains a proposal-baseline channel where provided; it does not replace the persistent conversation/order extension.

## 6. Actors and use cases

| Actor | Baseline responsibilities | v1.2 extension |
|---|---|---|
| Customer | Browse catalog, configure an item, contact the owner | Authenticate, create/view a draft in chat, send messages/reference images, review an offer, approve or request revision |
| Owner/admin | Maintain catalog and business information | Work from Live Chat, inspect associated orders, prepare/revise offers, record customer response, advance permitted order status |
| Application | Render catalog and estimate choices | Persist messages, conversations, drafts, snapshots, offers, and status history; enforce authorization and server-side pricing |

Primary extended use cases are customer-to-owner chat, catalog/custom draft submission, owner order review, offer preparation, customer approval/revision, and status progression. Existing catalog and catalog-administration use cases remain in scope. Payment-gateway operation is not a use case.

## 7. Architecture and implementation

- **Presentation:** Laravel Blade pages and layouts, Vue 3 chat component(s), JavaScript, CSS, and Vite-built assets.
- **Application:** Laravel routes, middleware/guards, controllers, form requests, and domain services for chat/order workflows and price calculation.
- **Data:** MySQL-compatible Laravel migrations and Eloquent models/relationships.
- **Catalog source of truth:** Persistent product/category/image/personalization records served through Laravel to both customer and admin views; no independent hardcoded demo catalog is authoritative.
- **Chat/order extension:** Authenticated users, conversations, messages, orders, order items, and status history are represented in persistent application data. Order and quote snapshots preserve the state agreed at the time.
- **External coordination:** WhatsApp may remain a communication channel for business coordination; there is no WhatsApp Business API gateway or automated payment integration claimed.

The proposal's original three-layer/Waterfall descriptions remain valid at the project level. The actual frontend stack is amended to include Vue 3 alongside Blade and Vite; this is not a replacement of Laravel or a new project setup.

## 8. Database and data protection

The v1.1 catalog baseline documents 10 business entities. The current root migration set adds six workflow entities: `users`, `conversations`, `conversation_messages`, `orders`, `order_items`, and `order_status_histories` (16 root-migration entities in total). The v1.3 addendum adds `order_price_revisions` (17 total) and new order columns for location, rejection, and final-price confirmation. Legacy migrations isolated under `database/migrations/legacy_v1.0/` are not counted as current root migrations.

Personalization remains product-linked. Order-item snapshots hold the selected option/value and agreed values independently from later edits to personalization configuration. Conversation and order relationships connect the customer, owner workspace, and order review. Existing Add-on/history structures are retained for existing records without exposing active customer selection or an admin management menu.

This is a description of the repository migration design; it is not a claim that a particular production database has been migrated or that production data has been inspected in this task.

## 9. Order and offer workflow

1. Customer chooses a catalog product or submits a custom-bouquet request in the authenticated chat/form flow.
2. The application stores a draft and associates it with the customer's conversation.
3. The owner sees the conversation/order indicator and opens the contextual review.
4. The owner checks product availability, image/reference, personalization snapshot, notes, and customer delivery details.
5. The backend computes valid catalog amounts. The owner may set a custom amount where the workflow permits. Unknown fees remain pending confirmation.
6. The owner sends an offer in the conversation.
7. The customer approves that offer or requests a revision. Any changed offer awaits a new approval.
8. Only after approval does the order progress to payment/production stages according to current allowed transitions. Payment coordination itself is not automated.

The current model defines these status values (labels may be localized in the UI): `draft`, `pending_owner_confirmation`, `accepted`, `rejected`, `awaiting_customer_approval`, `awaiting_payment`, `processing`, `crafting` (`Sedang Dibuat`), `ready_for_delivery`, `completed`, and `cancelled`. These are distinct from conversation status and do not imply payment verification. The v1.3 addendum defines the sale-status set, owner decision rules, final-price audit, and production flow.

## 10. Methodology, schedule, and deliverable status

- **Methodology:** Retain Waterfall as the proposal's baseline methodology. Record this extension through explicit scope/change control and test evidence; do not relabel the project as Agile or imply that the original plan was unchanged.
- **Planned schedule correction:** The proposal states 13 October–30 November 2026 in the executive summary and main schedule. The appendix's “13–30 November 2026” is inconsistent and is corrected to 13 October–30 November 2026. These are planned baseline dates, not evidence that each milestone was achieved on that date.
- **Deliverables:** The proposal's initial “planned / not implemented / not tested / not handed over” table is a planning-time snapshot, not the current repository status. The application, migration files, feature tests, and current documentation are present in the repository. No sponsor UAT sign-off, production deployment, or formal handover is verified here.
- **Evidence discipline:** Build/test/browser evidence is reported separately from implementation presence. Do not mark a deliverable “accepted” based only on code or automated tests.

## 11. RAB and approval status

- The proposal lists a baseline planning estimate of **Rp9.515.000**, comprising a base estimate of Rp8.650.000 and a 10% contingency of Rp865.000. This remains a planning estimate, not actual expenditure.
- The proposal contains an internal approval inconsistency: prose says the budget transfer for v1.1 was approved, while RAB line items 8 and 10 explicitly say “belum disetujui.” No signed evidence resolving this inconsistency was verified. Therefore this amendment does **not** claim owner approval of those RAB transfers.
- The v1.2 chat/order extension may affect cost and schedule. Its financial impact has not been estimated or approved in the evidence available for this amendment. Do not reuse the v1.1 estimate as an approved budget for the extension.
- Domain, hosting, maintenance, backup, owner pricing, shipping charges, and other values marked “belum dikonfirmasi” remain unconfirmed until documented.

## 12. Verification plan and evidence status

Required verification covers:

- Catalog/admin record and image consistency, availability, filters, and safe import behavior.
- Product-specific personalization, backend validation, order-item snapshots, and no mutation of old orders after product configuration changes.
- Customer draft creation, conversation association, owner review, offer, revision, customer approval, and permitted status progression.
- Message polling/reply, photo preview/upload, product card, and owner status actions.
- Desktop/mobile layout, internal message scrolling, stable composer, and absence of horizontal overflow.
- Laravel feature tests, Vite production build, and `git diff --check`.
- Real authenticated-browser inspection for visual criteria; owner/customer live UAT and production verification remain separate acceptance activities.

**Verification evidence recorded for this amendment:**

- `npm run build`: passed after the final chat header/responsive CSS changes and catalog photo-source changes.
- `php artisan test`: passed, 89 tests and 819 assertions, using the repository's isolated test database.
- Catalog-focused feature tests: passed, 38 tests and 299 assertions, including empty-catalog behavior, saved-product slideshow sources, admin/customer image consistency, and safe/idempotent catalog import.
- Public-browser catalog inspection at 1440×900: six saved products, five slideshow images, six gallery images, all product and slideshow images loaded, and no horizontal overflow.
- Public-browser catalog inspection at 390×844: six saved products, five slideshow images, six gallery images, all 17 page images loaded, and document width remained below the viewport width.
- Authenticated admin browser at 1440×900: the 1112px workspace uses a 778px main chat and 318px context panel; the message timeline scrolls internally (369px viewport versus 4,793px content); the 193px composer remains inside the chat panel; the page has no extra vertical scroll.
- Authenticated admin browser at 390×844: the 349px chat panel is single-column, the 269px message area scrolls internally, the 180px composer remains visible within the chat panel, and customer/order context follows below it. Horizontal overflow was not observed. The context toggle was exercised in both directions.
- In the current verification pass, the integrated browser's admin URL redirected to `/login`; therefore no fresh authenticated-admin visual check was possible. The earlier chat-layout measurements above are prior browser evidence, not a claim that the current browser session remained authenticated.
- The browser inspection displayed an existing conversation, persisted order review, customer reference image, and owner navigation. It did not submit a message, upload, quotation, status update, or customer approval, so those actions are not claimed as browser-verified here.
- `git diff --check`: passed; Git emitted only existing line-ending conversion warnings.

These are local build, test, and browser observations, not production UAT, sponsor acceptance, payment verification, deployment, or handover.

## 13. Proposal section alignment map

| Proposal section | v1.2 alignment |
|---|---|
| Scope and boundaries | Keep v1.1 catalog baseline; add persistent chat, customer account, draft/order, owner review, quote, revision, approval, and status history. |
| Functional requirements | Add customer/owner use cases and retain server-side price and product-specific personalization rules. |
| Non-functional requirements | Add authorization/isolation, snapshot integrity, responsive chat, and accessible interactions. |
| Business rules | Distinguish draft, offer, approval, payment, and production; unknown fees remain pending; old snapshots are immutable. |
| Actors and use cases | Extend anonymous catalog customer and owner admin with authenticated customer and persistent owner-chat use cases. |
| Architecture | Keep Laravel and three layers; specify Blade + Vue 3 + Vite; keep MySQL/Eloquent and existing auth. |
| Database | Extend the 10-entity catalog baseline with six chat/order workflow entities; retain legacy Add-on data without active selection UI. |
| Workflow | Replace “WhatsApp-only/no record” for the extension with customer draft → owner review/offer → customer approval/revision → allowed status progression; retain WhatsApp for business coordination. |
| Methodology and schedule | Keep Waterfall with controlled scope amendment; correct appendix dates and separate planned dates from actual completion. |
| Testing | Add chat, order snapshot, quotation, approval/revision, permissions, browser layout, and regression cases. |
| RAB | Preserve Rp9.515.000 only as the v1.1 estimate; record conflicting approval evidence and unestimated v1.2 impact without claiming approval. |

## 14. Decision log

1. Proposal v1.1 remains the business baseline; it is not rewritten as though the extension had been present from the start.
2. Explicitly requested chat/order features are documented as a v1.2 scope extension and are not removed to conform to v1.1's original exclusions.
3. Add-on selectors and management UI stay absent on both customer and admin sides; historical data and relationships are preserved.
4. Personalization remains tied to product configuration and order snapshots, not a separate primary admin workflow.
5. No deployment, UAT, RAB approval, or sponsor sign-off is inferred from repository state.
