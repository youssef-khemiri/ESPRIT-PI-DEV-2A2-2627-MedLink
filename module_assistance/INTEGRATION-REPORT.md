# MEDLINK — INTEGRATION-REPORT.md (Module Assistance)

## 1. Original Architecture
- **Language / Pattern**: Native PHP (no framework), custom MVC (`Controllers/`, `Models/`, `Views/`) with PDO MySQL (`Models/Database.php`).
- **Entry Point**: `index.php` routing via query parameters (`url=admin` / `area=back|front`, `entity`, `action`, `id`).
- **Database**: Independent MySQL database `module_assistance` (`PATIENT`, `DEMANDE_ASSISTANCE`, `NOTIFICATION`, `DEMANDE_MESSAGE`, `ASSISTANCE_RDV_SYNC`, `INTERVENANT_INTERNE`, `INTERVENANT_INDISPO`, `BO_CALENDRIER`).
- **Areas**:
  - **FrontOffice**: `FrontPatientController`, `FrontDemandeController`, `FrontChatController`, `FrontNotificationController`.
  - **BackOffice**: `BackPatientController`, `BackDemandeController`, `BackIntervenantController`, `BackCalendrierController`.
  - **API Callback**: `RendezVousSyncController`.

## 2. Audit Findings
- **PHP `require` / `include` paths**: All controller, model, and view inclusions already use `__DIR__`-relative paths.
- **Configuration & Credentials**: `config.php` previously defined constants unconditionally and contained a hardcoded `AI_API_KEY` string and a static `BASE_URL` (`/module_assistance`).
- **Gateway Dispatch Readiness**: `index.php` previously held all `require` statements directly, meaning an external Gateway could not bootstrap models/controllers without executing `index.php`.
- **User Module / Gateway Availability**: The **User Module** source code and its central **API Gateway** are **not present** in this workspace (`c:\xampp\htdocs\module_assistance`). Therefore, the exact Gateway dispatch contract, session keys (`user_id`, `role`, etc.), and unified project directory layout could not be inspected.
- **Appointments (`rendezvous`) Module Availability**: The `rendezvous` folder (`c:\xampp\htdocs\rendezvous`) is also **not present** in this workspace.

## 3. Files Modified / Added
- `config.php` — Guarded constants, removed hardcoded API key, added dynamic `BASE_URL` detection.
- `bootstrap.php` *(added)* — Reusable `require_once __DIR__` bootstrap for both `index.php` and future Gateway internal PHP dispatching.
- `index.php` — Replaced inline `require` list with `require_once __DIR__ . '/bootstrap.php'`.
- `Views/FrontOffice/demande/form.php` — Simplified Tunisia pharmacy selector (direct clickable pharmacy list + Leaflet map markers) for `Livraison de médicaments`.

## 4. Exact Changes Made
1. **`config.php`**:
   - Wrapped `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `BASE_URL`, `AI_PROVIDER`, `AI_API_KEY`, `AI_MODEL`, and `RDV_*` constants in `if (!defined(...))` checks so parent MedLink configuration can override them without PHP notices.
   - Replaced the hardcoded `AI_API_KEY` literal with `getenv('MEDLINK_AI_API_KEY') ?: ''` so no secret key is committed to Git.
   - Added automatic `BASE_URL` calculation from `$_SERVER['SCRIPT_NAME']` when `BASE_URL` is not pre-defined, falling back to `/module_assistance`.
2. **`bootstrap.php` & `index.php`**:
   - Extracted all `require_once __DIR__ . '/...'` statements and `Lang::init()` into `bootstrap.php`.
   - `index.php` now executes `require_once __DIR__ . '/bootstrap.php';` while keeping identical routing behavior for standalone execution.

## 5. API Gateway Compatibility Details
- **Current status**: Prepared at bootstrap level (`bootstrap.php` allows loading all controllers/models without executing `index.php`).
- **Pending**: Because the User Module Gateway source code is not in the workspace, no Gateway dispatch contract, class names, or helper functions were invented. Once the User Module is available:
  - Map the Gateway's module/controller/action dispatcher to `Front*Controller`, `Back*Controller`, and `RendezVousSyncController` using `bootstrap.php`.
  - Confirm how `BASE_URL` should be set when requests are dispatched through the unified Gateway front controller.

## 6. Session and Authentication Compatibility
- `Lang::init()` calls `session_start()` safely only when `session_status() === PHP_SESSION_NONE`, so it will not conflict with an already-started session from the User Module.
- **Pending**: Role-based access control (hiding the BackOffice button in `Views/Shared/header.php` and protecting `$area === 'back'` in `index.php` / BackOffice controllers) depends on the exact `$_SESSION` keys used by the User Module (`iduser`, `role`, etc.), which were not available for inspection.

## 7. Database Configuration
- Preserved independent `module_assistance` database and `Models/Database.php` PDO singleton with prepared statements.
- `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` can now be overridden via environment variables or pre-defined constants without touching module code.

## 8. Path and Navigation Corrections
- All internal PHP includes use `__DIR__`.
- All frontend asset links (`Views/assets/css/*`, `Views/assets/js/*`, `Views/assets/img/*`) and form/navigation links use `BASE_URL`.
- **Note for unified integration**: Once integrated behind the User Module Gateway, verify whether `BASE_URL` should point to the physical module folder (for static assets like CSS/JS/uploads) while navigation links route through the Gateway URL structure.

## 9. Tests Performed and Results
- **File & path audit**: Performed via workspace search (`Select-String`) confirming `__DIR__`-based PHP includes and identifying `config.php` hardcoded credentials/constants.
- **Runtime / PHP CLI / HTTP / Gateway tests**: **Not executed** in this session (PHP CLI execution was blocked by sandbox permissions outside the workspace, and neither the User Module Gateway nor `rendezvous` module is present in the workspace).
- Therefore, end-to-end integrated execution is **pending** and must be tested once combined with the User Module and `rendezvous` in XAMPP.

## 10. Remaining Integration Dependencies
1. **User Module & API Gateway source code**: Needed to inspect the exact dispatch contract, session keys (`user_id`, `role`), and unified navigation/logout URLs.
2. **`rendezvous` module**: Needed to verify `RDV_API_SEARCH_URL`, `RDV_BOOKING_URL`, and `MEDLINK_API_SECRET` in `config.php`.
3. **Role guard implementation**: Add `$_SESSION` role checks in `Views/Shared/header.php` (BackOffice button visibility) and `index.php` / BackOffice controllers once User Module session keys are confirmed.

## 11. Issues Requiring Coordination with the User Module Team
- Share the exact **API Gateway dispatch contract** (how it resolves `module`, `controller`, `action`, and `id`).
- Confirm the exact **`$_SESSION` keys** for authenticated user ID and role (e.g., `admin` vs `patient`/`user`).
- Confirm the **final directory path** of `module_assistance` in the unified MedLink repository so static asset URLs (`Views/assets/...`, `uploads/...`) resolve cleanly alongside Gateway-dispatched routes.
