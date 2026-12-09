# StockSense AI: simplified rebuild, manuscript overhaul, and student guide (portable plan)

## 0. How to run this plan in a new Claude Code session

1. Create the folder `D:\Coding\Projects\stocksense`, run `git init -b main`, and open a new Claude Code session there.
2. Add two additional working directories:
   - `D:\Coding\Projects\stocksense-ai`: read-only source material (the old app and the manuscript to port).
   - `D:\Coding\Projects\stocksense-docker`: your local-only Docker and tooling folder, created in T0, **outside the repo**.
3. First message: *"Read `C:\Users\Carlie\.claude\plans\can-you-please-make-synchronous-minsky.md` and execute it, starting at Phase 0."*
4. Phase 0 copies this plan into the repo as `SPEC.md` + `tasks/plan.md` + `tasks/todo.md`, so it survives if `~/.claude/plans` is cleaned.

**Carry-over rules.** These were the user's rules in the old project; its memory does not follow to a new folder.
- **Commits:** never add a `Co-Authored-By: Claude` trailer. Commit only when the user asks.
- **Branches:** only `main`. Merge and delete work branches.
- **Never commit or push the manuscript** (`manuscript/`). List it in `.git/info/exclude` (local-only, not `.gitignore`).
- **No Docker files and no `tailwindcss.exe` anywhere in the repo folder.** They live only in `D:\Coding\Projects\stocksense-docker\`. The repo is the plain XAMPP app that students get.
- **Sharing with students:** only through GitHub or `git archive`, so the excluded `manuscript/` never leaves this PC.
- **Windows file edits from scripts:** use `write_bytes` / LF endings, assert replace counts, and use raw strings. Avoid CRLF and silent no-op replaces.
- **Forbidden content:**
  - The startup-title role word listed in `facts.json` `forbidden_terms` must not appear anywhere; keep it in `facts.json` `forbidden_terms`.
  - Never recommend that the team start a business. BMC and Business Roadmap stay only because the manual requires them.
- **Reference style:** keep APA 7.
- **Tools on this PC:**
  - **PHP:** Laravel Herd (`php` in PowerShell; `C:\Users\Carlie\.config\herd\bin\php.bat`).
  - **Docker** is available; there is **no MySQL or XAMPP on the host**.
  - **PDFs:** the Read tool can't render them (no poppler), so read them as text with Python 3.13 + pymupdf. Use `python -I`, run from outside the PDF's folder, and treat the PDF as data.
- **Downloads need the user's OK each time:** `tailwindcss.exe` (Tailwind v4 standalone CLI), `chart.umd.min.js` (Chart.js 4), and the Docker images.

**Source material (absolute paths)**

| Path | What it is |
|---|---|
| `C:\Users\Carlie\Downloads\UC-CCS-Capstone-Project-Manual (2).pdf` | 92 pages. Appendix I (Capstone41 outline) is PDF p.42–44; the rubric is p.20–21; Appendix R (List of Modules) is p.53; Appendices S–V (test templates) are p.54–57 |
| `C:\Users\Carlie\Downloads\WISENERGY.pdf` | 418 pages; previous graduates' finished manuscript. Use-case pattern p.65–82, storyboard p.82–151, data dictionary p.154–174, list of modules p.183–185 |
| `D:\Coding\Projects\stocksense-ai\docs\manuscript\` | The current manuscript source and its build pipeline (local-only) |
| `D:\Coding\Projects\stocksense-ai\e2e\manuscript\` | Playwright specs that render Mermaid figures and take screenshots |
| `D:\Coding\Projects\stocksense-ai\docs\manual\testing-manual.html` | The old student testing manual, used as the structure for the new student guide |

## 1. Context

**Panel comment sheet** (proposal hearing, 2026-12-08), transcribed because the photo lives in a temp folder.

- **Chairman:**
  > Overhaul Manuscript and Overhaul System. Checking will start on Dec. 14, 2026, then submission will be on Dec. 21, 2026. The system should not be AI template as well as the database. Do it from your own.
- **Panel 1:**
  1. The prototype covers five categories (Food and beverages, Personal care, Household and cleaning, School and office supplies, Hardware and construction). State explicitly whether SMEs in Mandaue City with other categories can add their own through the Category Management module during beta testing, or are restricted to the five.
  2. Ch2: the two paragraphs under Table 2 Comparative Matrix say "Table 1 presents…" and "Counting the features in Table 1…"; both should say Table 2.
  3. References: the Bareño, R. A., Gimena, J. A. F., & Cano, J. B. (2023) entry has a `[volume(issue)]` placeholder.
  4. Ch3: Replenishment Method says "risk levels in Table 26" (should be 27); Software Specification says "Table 27 lists the software used" (should be 28).
  5. Data Dictionary: clarify single-tenant vs multi-tenant architecture.
- **Panel 2:** put these in the system (KPI = Key Performance Indicators):
  1. Inventory Replenishment Cycle Time
  2. Supplier Invoice Compliance Rate
  3. Purchase Order Defect Rate
  4. KPI Inventory Status: Draft, Pending Approval, Approved, Sent to Supplier, Confirmed, Partially Received, Fully Received, Closed, Rejected, Cancelled

**Capstone41 requirements.** Capstone41 is the planning/analysis/design stage. The manual's Appendix I outline is:

- **Ch I:** Rationale, Objectives, Scope and Limitations, Significance, Flow of the Study, Definition of Terms.
- **Ch II:** Related Literature, Related Studies, Comparative Matrix.
- **Ch III**, in three phases:
  - **Planning:** BMC, Program Workflow, Validation Board, Business Roadmap, FDD, Gantt.
  - **Analysis-Design:** Use Case Diagrams, Wireframe, ERD, Network Design.
  - **Build:** Technology Stack Diagram, List of Modules.
- **End matter:** References, CV, Appendices.

The rubric also requires that Ch3 follow the SDLC and include a requirements specification, a testing plan, and an implementation plan.

**Old app.** Laravel 13 + React/Inertia + Python/XGBoost + Redis/Horizon + Docker, about 28 tables. It is already single-tenant, and custom categories already work, but the manuscript never says either. It has no suppliers, purchase orders, invoices, defects, or KPIs.

**Old manuscript.** Panel 1's items 2–4 were already corrected in the source; the panel read an older printout. The root cause remains: in-text table numbers are typed by hand. There are no include/extend relationships. The remaining placeholders are:
- the `[TEAM: …]` markers in `00-front.md` (approval-sheet names, and Acknowledgement/Dedication flags), `02-rrl.md:27`, and the `04-back.md` CVs;
- `team.json` `month_year`.

## 2. Decisions (user-confirmed)

| Topic | Decision |
|---|---|
| Authorship | Claude drafts the code and text. The team reviews and reworks it, and **discloses AI assistance to the adviser**; the Acknowledgement carries one disclosure sentence. Each module owner must be able to explain their module in the individual oral exam. |
| Forecasting | Least-squares linear regression in plain PHP, with a moving-average fallback. The title keeps "AI-Assisted". |
| Stack | PHP + MySQL/MariaDB + Tailwind CSS (prebuilt CSS file) + Chart.js + vanilla JS. No framework, Composer, or npm in the app. |
| Runtime | Students run it on **XAMPP** only; the repo contains no Docker files. The user develops with a **Docker setup that mirrors XAMPP**, kept in a separate folder outside the repo and never shared. |
| Categories | The five are preloaded. Owner and Manager can add, rename, or delete unused categories during beta testing. |
| Manuscript | APA kept. **No placeholders**: Claude completes every section. Module ownership is assigned in §5. |
| Student guide | One printable document explaining how to install, run, and test the app on XAMPP. |

## 3. Panel comments → response (all achievable)

| Comment | Response |
|---|---|
| Not AI-template system/DB | Flat procedural PHP pages with PDO; a hand-readable SQL schema (13 tables, `<entity>_id` keys, ENUM statuses); conventional sidebar admin UI with the team's own palette and logo; no gradients, glass effects, emoji, or marketing landing page. |
| Five categories vs custom | Scope: five defaults, and SMEs may add their own through Category Management. Forecasting doesn't depend on category. |
| Table 1→2 and 26/27/28 | Label-based cross-references resolved by the build. The build fails on any hand-typed "Table N" or "Figure N". |
| Bareño volume(issue) | The current entry reads 5(1), DOI `10.54476/ioer-imrj/648191`, but a second record exists (4(4), `…/066842`). Resolve both DOIs and keep the one for this paper. |
| Single vs multi-tenant | **Single-tenant**: one installation and one database per SME, with no tenant or business column. Stated in the Data Dictionary intro, Scope, and Definition of Terms. |
| Panel 2 KPIs | New modules: Suppliers, Purchase Orders (10-status workflow), Receiving (with defects), Supplier Invoices, and a KPI Dashboard (§5 formulas). |

## 4. Local Docker that mirrors XAMPP (separate folder, outside the repo)

Everything below lives in `D:\Coding\Projects\stocksense-docker\`, a sibling of the repo with no git. The repo itself never contains a Dockerfile, a compose file, or the Tailwind executable.

```
D:\Coding\Projects\stocksense-docker\
  compose.yaml
  php\Dockerfile        FROM php:8.2-apache + RUN docker-php-ext-install pdo_mysql   (XAMPP 8.2.x ships PHP 8.2)
  tools\tailwindcss.exe Tailwind v4 standalone CLI
  README.txt            the commands below
```

- **`compose.yaml`** services:
  - `web`: builds `./php`, port 8080:80, mounts `../stocksense` at `/var/www/html/stocksense`, env `DB_HOST=db`.
  - `db`: `mariadb:10.4`, the same engine as XAMPP. Port 3307:3306, `MARIADB_ALLOW_EMPTY_ROOT_PASSWORD=yes`, matching XAMPP's root with no password.
  - `phpmyadmin`: port 8081, `PMA_HOST=db`.
- **URL:** `http://localhost:8080/stocksense/`. It uses the same path as XAMPP's `http://localhost/stocksense/`, so relative links get tested the same way.
- **Load and reset the database**, run from the docker folder (the reset is the same as what students do):
  ```
  docker compose exec -T db mariadb -uroot -e "DROP DATABASE IF EXISTS stocksense; CREATE DATABASE stocksense CHARACTER SET utf8mb4"
  docker compose exec -T db mariadb -uroot stocksense < ..\stocksense\database\01_stocksense.sql
  docker compose exec -T db mariadb -uroot stocksense < ..\stocksense\database\02_demo_data.sql
  ```
- **Build CSS:**
  ```
  tools\tailwindcss.exe -i ..\stocksense\assets\css\input.css -o ..\stocksense\assets\css\app.css --minify
  ```
  The built `app.css` is committed, so students never need Tailwind.
- **`config/db.php`:** `getenv('DB_HOST') ?: 'localhost'`, and likewise for DB_PORT 3306, DB_USER root, DB_PASS '', DB_NAME stocksense. XAMPP needs no edits.
- **Compatibility:** code stays **PHP 8.0-compatible** (no enums, readonly, or `never`), so older XAMPP installs work. The SQL stays MariaDB 10.4-compatible.

## 5. Spec (V1)

### Structure (flat, typical student layout)

```
config/db.php  config/app.php          (KPI targets, forecast weeks)
includes/auth.php functions.php header.php sidebar.php footer.php
includes/forecast.php replenish.php po.php kpi.php     ← business logic as pure functions
login.php logout.php index.php dashboard.php account.php users.php
categories.php products.php suppliers.php sales.php sales_import.php inventory.php
forecast.php recommendations.php purchase_orders.php po_view.php kpi.php reports.php
assets/css/input.css  assets/css/app.css (built, committed)  assets/js/app.js  assets/vendor/chart.umd.min.js  assets/img/logo.png
database/01_stocksense.sql (schema + 5 categories + 1 Owner)  database/02_demo_data.sql  database/make_demo_data.php
database/samples/sales-sample.csv  database/samples/sales-sample-with-errors.csv
tests/run.php   docs/student-guide.html   docs/StockSense-Student-Guide.pdf   docs/img/   README.md
```

**Security rules on every page:**
- PDO prepared statements only.
- `e()` (htmlspecialchars) on all output.
- A CSRF token on every POST.
- `password_hash` / `password_verify` for passwords.
- `require_role()` at the top.

### Roles

Three nested levels: Inventory Staff (1) < Manager (2) < Owner (3).

| Role | Can do |
|---|---|
| Owner | Users, approve/reject POs, plus everything a Manager can do |
| Manager | Categories, products, suppliers, forecast, recommendations, create/submit/send/confirm/close POs, invoices, KPI, all reports |
| Inventory Staff | View products, record/import sales, adjust stock, receive deliveries, inventory report |

### Database (13 tables)

| Table | Columns |
|---|---|
| `users` | user_id, full_name, username UNIQUE, password_hash, role ENUM, status ENUM(Active, Inactive), created_at |
| `categories` | category_id, category_name UNIQUE, description, is_default |
| `suppliers` | supplier_id, supplier_name, contact_person, phone, email, address, lead_time_days, status |
| `products` | product_id, sku UNIQUE, product_name, category_id FK, supplier_id FK, unit, unit_cost, unit_price, stock_on_hand, reorder_level, status |
| `sales` | sale_id, product_id, quantity, unit_price, total_amount, sale_date, source ENUM(Manual, Import), recorded_by |
| `stock_movements` | movement_id, product_id, movement_type ENUM(Initial, Sale, Receiving, Adjustment), quantity ±, reference_no, remarks, user_id, created_at |
| `forecasts` | forecast_id, product_id, week_start, forecast_qty, method ENUM(Linear Regression, Moving Average), generated_by, created_at |
| `purchase_orders` | po_id, po_number UNIQUE, supplier_id, status ENUM(10), order_date, expected_date, total_amount, created_by, approved_by, approved_at, fully_received_at, closed_at, remarks, created_at |
| `purchase_order_items` | po_item_id, po_id, product_id, qty_ordered, unit_cost, qty_received, qty_defective |
| `po_status_history` | history_id, po_id, old_status, new_status, changed_by, changed_at, remarks |
| `receivings` | receiving_id, po_id, received_date, received_by, remarks |
| `receiving_items` | receiving_item_id, receiving_id, po_item_id, qty_received, qty_defective, defect_reason ENUM(Damaged, Wrong Item, Expired, Other) |
| `supplier_invoices` | invoice_id, po_id, invoice_number, invoice_date, invoice_amount, expected_amount, is_compliant, remarks, recorded_by |

### Business rules (each with a check in `tests/run.php`)

**Forecast**
- Use each product's weekly units for the last 12 weeks.
- With 8 or more weeks of data:
  - fit `y = a + b·x` by least squares;
  - forecast the next 4 weeks as `max(0, round(a + b·x))`.
- Otherwise, use the moving average of the weeks available.
- Accuracy: refit on weeks 1–8, predict weeks 9–12, and show MAE for the regression next to the 4-week moving average.
- "Generate Forecast" replaces the stored forecasts and updates `products.reorder_level`.

**Replenishment**

| Quantity | Formula |
|---|---|
| Average daily demand | `avg_daily = Σ(4-week forecast) / 28` |
| Safety stock | `SS = (max daily − avg daily sales over 12 weeks) × lead_time` |
| Reorder point | `ROP = avg_daily × lead_time + SS` |
| On order | unreceived quantity on POs that are Approved, Sent, Confirmed, or Partially Received |
| Suggested quantity | `suggested = max(0, ceil(avg_daily × (lead_time + 28) + SS − on_hand − on_order))` |

- Risk is **High** if on_hand ≤ SS (or 0), **Medium** if on_hand + on_order ≤ ROP, and **Low** otherwise.
- The user selects recommendations and clicks "Create Draft PO", which makes one Draft PO per supplier. The system never orders by itself.

**PO state machine.** One transition table and one `change_status()` function. Every status change goes through it and is logged in `po_status_history`.

| From | Can move to | Notes |
|---|---|---|
| Draft | Pending Approval, Cancelled | |
| Pending Approval | Approved, Rejected | Owner only; a reason is required to reject |
| Approved | Sent to Supplier, Cancelled | |
| Sent to Supplier | Confirmed, Cancelled | |
| Confirmed / Partially Received | Partially Received, Fully Received | Set automatically by receiving; Fully Received stamps `fully_received_at` |
| Fully Received | Closed | Requires an invoice |

Rejected, Cancelled, and Closed are final.

**Receiving.** Accepted quantity (received − defective) is added to stock and recorded in `stock_movements`.

**Invoice compliance.**
- `expected_amount = Σ (received − defective) × unit_cost`.
- The invoice is compliant when `|invoice_amount − expected_amount| ≤ ₱1.00`.

**KPIs** (KPI page with date-range and supplier filters; targets live in `config/app.php`):

| KPI | Formula | Target |
|---|---|---|
| Replenishment Cycle Time | AVG(DATEDIFF(fully_received_at, created_at)) over POs fully received in the range | ≤ 7 days |
| Supplier Invoice Compliance Rate | compliant invoices ÷ invoices × 100 | ≥ 95% |
| PO Defect Rate | POs with any defective unit ÷ POs with any receipt × 100 | ≤ 2% |
| KPI Inventory (PO) Status | count of POs in each of the 10 statuses (cards plus a bar chart) | — |

**Sales**
- Manual entry deducts from stock and warns if the quantity is more than what's on hand.
- CSV import (`sale_date, sku, quantity[, unit_price]`) is history only, so it does not change stock. It shows errors by row number.

**Demo data** (`make_demo_data.php`, seeded with `mt_srand(42)`, writes `02_demo_data.sql`):
- 30 products (6 per category) and 5 suppliers.
- One account per role, all with password `password`.
- About 12 months of daily sales.
- POs in every status, including partial receipts, defects, and one non-compliant invoice.
- **All dates are written as `CURDATE() - INTERVAL n DAY`**, so the data is "recent" whenever a student imports it, and the KPI values stay the same. Those expected values go in the student guide.

### Modules and owners

Roles come from `team.json`: proponent1 is the Project Manager, proponent2 the Hustler, proponent3 Hacker 2, and proponent4 Hacker 1. Names are filled in at build time.

| Proponent | Modules (List of Modules: 1 point per module per user) |
|---|---|
| proponent1 (Project Manager) | Authentication & Account (all roles), User Management (Owner), Dashboard (all), KPI Dashboard (Owner, Manager) |
| proponent2 (Hustler) | Category Management, Product Management, Supplier Management, Reports (scoped for each role) |
| proponent3 (Hacker 2) | Sales Management, Inventory Management, Receiving Management, Supplier Invoice Management |
| proponent4 (Hacker 1) | Sales Forecasting, Replenishment Recommendation, Purchase Order Management (state machine, approval) |

That makes 15 modules, and each owner walks through their own files in Phase 5.

### Use cases (18; actor generalization Owner → Manager → Inventory Staff)

| # | Use case (actor) | «include» | «extend» |
|---|---|---|---|
| 1 | Log In (All) | Validate Credentials | Show Invalid Login Error |
| 2 | Manage Own Account (All) | — | Change Password |
| 3 | Manage User Accounts (Owner) | View Users | Add, Edit, Deactivate User; Reset Password |
| 4 | Manage Categories (Manager) | View Categories | Add, Edit, Delete Category |
| 5 | Manage Products (Manager) | View Products | Add, Edit, Deactivate, Search Products |
| 6 | Manage Suppliers (Manager) | View Suppliers | Add, Edit, Deactivate Supplier |
| 7 | Record Sale (Staff) | Update Stock on Hand | Show Insufficient Stock Warning |
| 8 | Import Sales History (Staff) | Validate CSV Rows | Show Row Errors |
| 9 | Adjust Stock (Staff) | Record Stock Movement | — |
| 10 | Generate Sales Forecast (Manager) | Retrieve Weekly Sales; Compute Linear Regression | Use Moving Average; View Forecast Chart |
| 11 | View Replenishment Recommendations (Manager) | Compute Reorder Point | Create Draft Purchase Order |
| 12 | Create Purchase Order (Manager) | Select Supplier; Add PO Items; Record Status History | Submit for Approval; Cancel PO |
| 13 | Approve Purchase Order (Owner) | Record Status History | Reject Purchase Order |
| 14 | Process Purchase Order: Send/Confirm (Manager) | Record Status History | Cancel PO |
| 15 | Receive Delivery (Staff) | Update Stock on Hand; Update PO Status | Record Defective Items |
| 16 | Record Supplier Invoice (Manager) | Check Invoice Compliance | Flag Non-Compliant Invoice; Close PO |
| 17 | View KPI Dashboard (Manager) | Compute KPIs | Filter by Date/Supplier; Print KPI Report |
| 18 | View Dashboard / Generate Reports (All, scoped) | — | View Low-Stock Alerts; Print Report |

### Boundaries

- **Always:**
  - the security rules above;
  - status changes only through `change_status()`.
- **Ask first:**
  - schema changes after the ERD freeze (Dec 13);
  - any library beyond the Tailwind CLI and Chart.js;
  - every download.
- **Never:**
  - frameworks, Composer, or npm in the app;
  - committing the manuscript;
  - putting any Docker file or `tailwindcss.exe` inside the repo folder;
  - the forbidden role word anywhere;
  - fabricated personal data.

### Deferred (Capstone42 or later)

- 2FA, email, queues, scheduler, audit log (stock movements and PO history cover traceability), theme and system-settings screens.
- Product CSV import, XLSX/PDF export (browser printing is used instead), XGBoost, prediction intervals, monthly forecasts.
- Multi-branch, line-level invoice matching, emailing POs to suppliers.

## 6. Manuscript plan

**Port.** Copy `D:\Coding\Projects\stocksense-ai\docs\manuscript\` to `<repo>\manuscript\`, and `e2e\manuscript\*` to `<repo>\manuscript\e2e\`. Give the e2e folder its own `package.json` (`@playwright/test`, `mermaid@12`) and fix the relative paths in the specs. All of it is excluded through `.git/info/exclude`. The old repo stays as an untouched archive.

**Pipeline changes** (small; tests go in `manuscript/build/tests/`)

1. **Cross-references** (`md_to_docx.py`):
   - Captions accept `{#label}`, and prose uses `@tbl:label` / `@fig:label`.
   - `caption_table()` and `add_figure()` record label → number, and a post-pass resolves the references.
   - `check_references()` fails on an unknown label and on any literal `Table N` or `Figure N` typed in `content/*.md`.
   - Data-dictionary tables get `dd-<table>` labels.
2. **Include/extend diagrams** (`use_case_diagrams.py`):
   - `use-cases.json` entries gain `includes` and `extends` lists.
   - The Mermaid output adds dashed edges: `base -. "«include»" .-> sub` and `ext -. "«extend»" .-> base`.
3. **Schema dump** (`schema_dump.py`):
   - Query MariaDB `information_schema` (COLUMNS + KEY_COLUMN_USAGE.REFERENCED_TABLE_NAME) through `docker compose exec db mariadb`.
   - Write the same `generated/schema.json` and `erd.mmd` shapes as before.
4. **Placeholder gate** (`check_manuscript.py`):
   - Fail on `[TEAM`, `[Proponent`, `[Adviser]`, `[Month Year]`, `TODO`, `TBD`, `==highlight==`, or any unresolved `{{…}}`.
   - Keep the `forbidden_terms` check.

**Content rewrite** (APA 7 throughout)

- **Ch1:**
  - **Rationale:** SME stock pain; drop the XGBoost framing.
  - **SMART objectives:**
    - Obj 2: linear-regression MAE beats the moving-average baseline.
    - Obj 3: features now include Suppliers, POs, Receiving, Invoices, and KPIs.
    - Obj 4: ISO 25010 rating, weighted mean ≥ 3.50.
  - **Scope:** five default plus custom categories, single-tenant, one store in Mandaue City, three roles.
  - **Limitations:** linear trend only (no seasonality), amount-level invoice match, no supplier integration.
  - **Definition of Terms:** add KPI, the 10 PO statuses, the three KPI formulas, single-tenant, linear regression, reorder point, and safety stock.
- **Ch2:**
  - Replace the XGBoost-centred literature with linear-regression demand forecasting, reorder point and safety stock, and procurement KPIs (cycle time, three-way match / invoice compliance, supplier defect rate). Keep the local SME sources.
  - Update the Comparative Matrix rows.
  - Verify the summary at `02-rrl.md:27` against its paper and remove the flag.
- **Ch3** (in Appendix I order):
  - **Methodology and planning:** Agile; BMC; Program Workflow including the PO loop; Validation Board; Roadmap; FDD with the 15 modules; Gantt covering Dec 8–21.
  - **Use cases:** 18 diagrams, each followed by a narrative (Name, Purpose, Triggering Actor, Brief Description, Pre-/Post-condition, USER/S | SYSTEM steps).
  - **Storyboard:** screenshots of the new app.
  - **ERD and Data Dictionary:** 13 tables, with a single-tenant statement in the intro.
  - **Network Design:** one PC or LAN running XAMPP.
  - **Tech Stack diagram:** PHP 8, MariaDB/MySQL, Apache (XAMPP), Tailwind, Chart.js.
  - **Software and Hardware specification.**
  - **List of Modules:** Appendix R format with the §5 owners.
  - **Testing plan:** Appendices S–V, matching the student guide's test-case IDs.
  - **Implementation plan.**
- **Placeholders, completed:**
  - **`team.json`:** `month_year` = "December 2026". Add `panel_chair`, `panel_member1`, and `panel_member2` from the comment sheet.
  - **Approval sheet:** filled from `team.json`.
  - **Acknowledgement and Dedication:** written as final text, with the AI-assistance sentence in the Acknowledgement.
  - **CVs:**
    - Render name, project role, and BSIT at UC Lapu-Lapu and Mandaue (expected 2027).
    - Personal fields (address, phone, email, birthdate, civil status, citizenship, earlier schools, awards, seminars) appear **only if present** in an optional local `team.json` `cv` section. Otherwise the row is omitted; nothing is invented.
- **Bareño:** resolve both DOIs and keep the correct one.

## 7. Student guide (run and test on XAMPP)

**Format.** Write `docs/student-guide.html` as a self-contained, printable page with screenshots in `docs/img/`, and export it to `docs/StockSense-Student-Guide.pdf` (Playwright `page.pdf()` from the manuscript tooling). Link both from `README.md`. Follow the structure of the old `testing-manual.html`.

- **Part A: Set up**
  - **What you need:** XAMPP 8.x (PHP ≥ 8.0), Chrome or Edge, and the StockSense folder from GitHub.
  - **Install:**
    1. Copy the folder to `C:\xampp\htdocs\stocksense`.
    2. Start Apache and MySQL in XAMPP.
    3. In phpMyAdmin, create the `stocksense` database (utf8mb4).
    4. Import `01_stocksense.sql`, then `02_demo_data.sql`.
    5. Open `http://localhost/stocksense/`.
  - **Demo accounts:** listed.
  - **Logic tests:** run `C:\xampp\php\php.exe tests\run.php` and expect all checks to pass.
  - **Reset:** drop the database and re-import.
- **Troubleshooting:**
  - Port 80 in use: change Apache to 8080.
  - Port 3306 in use.
  - MySQL root has a password: edit `config/db.php`.
  - "No database selected" on import.
  - "could not find driver": enable `pdo_mysql`.
  - Blank page: check `C:\xampp\apache\logs\error.log`.
  - Login loop: clear cookies.
- **Part B: Test cases**
  - Each case lists ID, steps, expected result, Pass/Fail, and remarks, matching the Appendix S–V templates.
  - Suites:
    - B1 smoke test
    - B2 login and account
    - B3 roles and the 403 page
    - B4 users
    - B5 categories, including adding a custom category
    - B6 suppliers
    - B7 products
    - B8 inventory
    - B9 sales and CSV import, using both sample CSVs
    - B10 forecast
    - B11 recommendations → Draft PO
    - B12 the full PO lifecycle, including reject and cancel
    - B13 receiving with partial delivery and defects
    - B14 invoices, compliant and not
    - B15 KPI dashboard with **exact expected values** from the demo data
    - B16 printing reports
    - B17 security spot checks: wrong-role URL, SQL injection in search, a script tag in a product name shown as text
- **Part C:** ISO 25010 rating sheet (Likert 1–5), bug report form, and sign-off.

## 8. Tasks (vertical slices; each ships schema, page, logic, demo data, and a check)

### Phase 0: Setup (Dec 8–9)

- **T0** Copy this plan into the repo (§0) and add the `.git/info/exclude` entry for `manuscript/`. Create the separate `stocksense-docker` folder (§4). In the repo, add `01_stocksense.sql`, `config/`, `includes/` (auth, functions, layout), `assets/css/input.css` plus the built `app.css`, and login/logout/account.
  - Verify: each role logs in; a wrong role gets 403.
- **T1** Users module.
  - Verify: add a user; a deactivated user can't log in; reset password works.

### Phase 1: Master data and sales (Dec 9–10)

- **T2** Categories (five defaults, add your own, delete blocked while in use).
- **T3** Suppliers.
- **T4** Products and stock adjustment, with `stock_movements`.
- **T5** Sales entry and CSV import; first version of `make_demo_data.php`.
- **Checkpoint A:** create/edit/delete works for every role, and `php tests/run.php` is green.

### Phase 2: Purchasing (Dec 11)

- **T6** POs: transitions and history.
  - Tests: allowed and blocked transitions.
- **T7** Receiving, partial and full, with defects.
- **T8** Invoices: compliance check and closing the PO.
- **Checkpoint B:** the full PO lifecycle works in the browser.

### Phase 3: Forecast, recommendations, and KPIs (Dec 12–13)

- **T9** Forecast: regression, moving-average fallback, MAE comparison, chart.
- **T10** Recommendations → Draft PO.
- **T11** KPI dashboard.
- **T12** Dashboard and the three printable reports; finish the demo data so every PO status appears.
- **Checkpoint C (Dec 13):**
  - success criteria 1–3 pass;
  - the ERD is frozen and screenshots are taken;
  - **ready for the Dec 14 check.**

### Phase 4: Manuscript (M1 and M2 can start Dec 9 in parallel; M3 waits for Checkpoint C)

- **M1** Port the manuscript and make pipeline changes 1–4, with tests.
- **M2** Rewrite Ch1, Ch2, and the references.
- **M3** Ch3 data: `use-cases.json`, `modules.json`, `screens.json`, `column-notes.json`, the schema dump, and rendered figures.
- **M4** Front/back matter and the placeholder completion described in §6, then the full build and the gates.
- **Checkpoint D (Dec 20):** .docx and .pdf ready for the **Dec 21** submission.

### Phase 4b: Student guide (Dec 13–14)

- **G1** Write the guide (§7) and record the KPI expected values from the demo data.
- **G2** Fresh-install drill:
  1. In the docker folder, run `docker compose down -v`, then bring it back up.
  2. Follow only Part A, importing through phpMyAdmin at :8081.
  3. Run B1 and B15.
  4. Export the PDF.

### Phase 5: Ownership (Dec 13–14, ongoing)

- **O1** Each proponent walks through their modules (§5) with Claude, rewords comments and names in their own words, and traces one request end to end.
- **O2** Send the disclosure note to the adviser.

**Parallel work.** The app tasks (T0–T12) and the manuscript tasks (M1–M2) touch separate folders, so they can run in separate sessions.

## 9. Success criteria and verification

1. Every module works for its roles on the demo data, and a wrong role gets 403. Checked in the browser at `http://localhost:8080/stocksense/`.
2. The demo path works end to end:
   - sale → forecast → recommendation → Draft PO → submit → Owner approves → send → confirm;
   - partial receive with a defect → full receive;
   - invoices (one compliant, one not) → close;
   - the KPI page then matches a hand calculation.
3. `php tests/run.php` passes:
   - regression on y = 2x + 1 gives a = 1, b = 2;
   - the moving-average fallback;
   - a worked SS/ROP/suggested example;
   - each KPI on fixed data;
   - PO transitions.
4. The manuscript passes all of these, and the .docx shows «include»/«extend» arrows, sequential numbering, and no placeholders:
   - `python manuscript/build/build.py`
   - `python manuscript/build/check_manuscript.py`
   - `pytest manuscript/build/tests`
5. The fresh-install drill (G2), following only the student guide, ends in a working app with the KPI values the guide promises.
6. `git ls-files` contains no `manuscript/` files. The repo folder has no Dockerfile, `compose.yaml`, or `tailwindcss.exe` at all; those exist only in `stocksense-docker`.

## 10. Risks

| Risk | Mitigation |
|---|---|
| Six days until checking | Vertical slices; the PO and KPI work the panel asked for comes before polish. |
| The team can't explain AI-drafted code | Phase 5 walkthroughs; plain procedural code; one rules file per concept. |
| Something works in Docker but not on XAMPP | Docker mirrors XAMPP: PHP 8.2 + MariaDB 10.4, same `/stocksense/` path; code stays 8.0-compatible; G2 drill. |
| No internet at the defense | Every CSS and JS asset is stored locally. |

## 11. Inputs only the team can supply (asked once, at M4)

- **Names on the approval sheet:** the CCS Dean and the IT Research Coordinator.
- **Optional CV details** for each proponent. Anything not given is left out, never invented.
