# BLOOMÉ — Flowers & Stories

BLOOMÉ is a Laravel application for the persistent product catalog, product-specific
personalization, customer conversations, and owner-reviewed order workflow. Customers
can create an order draft in chat, while the owner reviews details and sends an offer
for customer approval. WhatsApp remains available for business coordination; there is
no payment gateway or automated payment verification.

## Technology

- The lockfile pins Laravel Framework 13.43.0; `composer.json` declares PHP
  `^8.3` (the project baseline uses PHP 8.5.5).
- MySQL is the configured relational database.
- Blade, Vue 3, JavaScript, and Vite are used for the web interface and assets.

## Project documentation

| Document | Purpose |
|---|---|
| [docs/PROJECT-SCOPE-AND-BASELINE-AMENDMENT-v1.2.md](docs/PROJECT-SCOPE-AND-BASELINE-AMENDMENT-v1.2.md) | Current scope authority and proposal amendment |
| [requirement.md](requirement.md) | Software requirements and scope |
| [prd.md](prd.md) | Product requirements |
| [architecture.md](architecture.md) | Three-layer architecture |
| [database-design.md](database-design.md) | Current catalog database design |
| [implementation-plan.md](implementation-plan.md) | Implementation roadmap |
| [task.md](task.md) | Project task tracking |
| [design-system.md](design-system.md) | UI design system |
| [user-flow.md](user-flow.md) | Customer and admin journeys |
| [testing-plan.md](testing-plan.md) | QA strategy |
| [docs/](docs/) | Supporting analysis, design, QA, and operational guides |
| [docs/archive/](docs/archive/README.md) | Historical documentation, not the active specification |

## Scope note

The original proposal v1.1 remains the business baseline. The v1.2 amendment
documents the explicitly requested extension for customer authentication, Live
Chat, persistent order drafts, owner order review, offers, revisions, customer
approval, and order status history. The v1.1-only statements that orders are
never stored are superseded for that extension. Historical v1.0 documentation
remains archived and is not the active specification.

Admin Add-on management remains absent from the UI; related historical data is
preserved. Add-on selectors are also absent from customer ordering forms; new
requests cannot submit Add-on selections. Product-linked personalization remains
available. Payment gateway and automated payment verification are not included.
