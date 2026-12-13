# LedgerMatch QA Report

## Open / closed issues

| ID | Summary | Status |
|----|---------|--------|
| BUG-03 | Disputes workflow and disputed payment status | **Removed from scope** (Dec 2026) — feature deleted; former disputed payments migrated to unallocated with `status_note`; ambiguous dual-retailer matches stay unallocated |

## Prompt 1 verification (Remove Disputes)

- Sidebar, routes, views, and dashboard metrics for disputes removed.
- Retailer portal: no dispute-only UI (confirmation link retained for request-proof flow in later prompts).
- Data migration converts legacy disputed payments to unallocated and drops `disputes` table.
- Reconciliation: two retailers within 0.05 weighted score → unallocated with reason `Ambiguous: two possible retailers`.
- Automated tests: `tests/Feature/AmbiguousRetailerMatchTest.php`, `php artisan test`.