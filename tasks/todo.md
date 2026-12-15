# Todo (see tasks/plan.md for details)

## Phase 0: Setup
- [x] T0 Plan copied to SPEC.md and tasks/; `manuscript/` in `.git/info/exclude`; stocksense-docker folder; schema, config, includes, CSS, login/logout/account
- [x] T1 Users module

## Phase 1: Master data and sales
- [x] T2 Categories (five defaults, custom, delete blocked while in use)
- [x] T3 Suppliers
- [x] T4 Products and stock adjustment with stock_movements
- [x] T5 Sales entry and CSV import; make_demo_data.php
- [x] Checkpoint A

## Phase 2: Purchasing
- [x] T6 PO transitions and history
- [x] T7 Receiving, partial and full, with defects
- [x] T8 Invoices and closing
- [x] Checkpoint B (full lifecycle checked over HTTP and in the browser)

## Phase 3: Forecast, recommendations, KPIs
- [x] T9 Forecast: regression, moving-average fallback, MAE comparison, chart
- [x] T10 Recommendations to Draft PO
- [x] T11 KPI dashboard
- [x] T12 Dashboard and three printable reports; demo data has every PO status
- [ ] Checkpoint C: ERD freeze (Dec 13) and storyboard screenshots

## Phase 4: Manuscript (local only, never committed)
- [ ] M1 Port manuscript; pipeline changes 1-4 with tests
- [ ] M2 Rewrite Ch1, Ch2, references
- [ ] M3 Ch3 data, schema dump, figures
- [ ] M4 Front/back matter, placeholders, full build and gates
- [ ] Checkpoint D (Dec 20)

## Phase 4b: Student guide
- [x] G1 docs/student-guide.html with exact KPI values
- [x] G1 Screenshots in docs/img and docs/StockSense-Student-Guide.pdf
- [ ] G2 Fresh-install drill through phpMyAdmin

## Phase 5: Ownership
- [ ] O1 Module walkthroughs per proponent
- [ ] O2 Disclosure note to the adviser

## Decisions
- Objective 2 reworded (Dec 9): the forecast module measures and reports regression MAE against a 4-week moving-average baseline, with no claim that regression wins. On a fresh demo import: regression 5.76, moving average 5.88 units/week (the earlier 6.29 vs 5.90 came from an already-modified test database).
- Roles reduced to Owner and Inventory Staff (Dec 9): SMEs usually have no separate manager, so the Owner does everything the Manager did, including approving POs.
- Purchasing and KPIs removed (Dec 15): Suppliers, Purchase Orders (with Receiving and Supplier Invoices), and the KPI Dashboard are out of the system, along with their seven tables and `products.supplier_id`. Recommendations are now advice only (no Draft PO); the lead time is one setting, `lead_time_days` in `config/app.php` (7 days), and stock that arrives is recorded as a positive adjustment on the Inventory page. Reports are Inventory and Sales. This reverses Panel 2's request in SPEC.md §1, which is kept there as history.
