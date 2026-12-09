# Tasks (from SPEC.md section 8)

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

