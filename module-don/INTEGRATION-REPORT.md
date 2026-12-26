# INTEGRATION-REPORT — Module Dons (`module-don`)

## 1. Original Architecture

- **Framework**: None (native PHP 8.2, MVC architecture).
- **Entry point**: Single front controller `index.php` routing `/public/` (`ZONE = 'front'`) and `/admin/` (`ZONE = 'back'`) via `.htaccess` and `?page=<page>&action=<action>&id=<id>`.
- **Database**: Independent MySQL/MariaDB database `gestion_dons` (singleton PDO in `config.php`, schema in `gestion_dons.sql`).
- **Structure**:
  - `Controllers/FrontOffice/`: `FrontAccueilController`, `FrontDonController`, `FrontCategorieController`, `FrontDemandeController`, `FrontReservationController`, `FrontDistributionController`, `FrontRendezVousController`, `FrontMessagerieController`, `FrontNotificationController`
  - `Controllers/BackOffice/`: `BackDonController`, `BackCategorieController`, `BackModerationController`, `BackDemandeController`, `BackRendezVousController`, `BackMessagerieController`
  - `Controllers/ChatbotController.php`
  - `Models/`: `Categorie`, `Don`, `DonPhoto`, `DonHistorique`, `DemandeDon`, `Reservation`, `Distribution`, `RendezVous`, `Messagerie`, `Notification`
  - `Services/`: `I18n`, `Mailer`, `Security`, `AuthContext`, `ModerationAnalyzer`
  - `Views/`: `FrontOffice/`, `BackOffice/`, `Shared/`, `assets/`

## 2. Audit Findings

### Sibling repositories inspected locally
1. **`gestion_utilisateurs_mvc`** (`app/core/Auth.php`, `app/config/config.php`):
   - Session user identifier: `$_SESSION['user']['id_utilisateur']`
   - User profile keys: `$_SESSION['user']['nom']`, `prenom`, `email`, `role`
   - CSRF session key: `$_SESSION['csrf_token']` (POST field: `csrf_token`)
   - Global helper function collision: defines `function e(?string $value): string`
   - Session timeout: `SESSION_TIMEOUT = 1800` with `$_SESSION['last_activity']`
2. **`ESPRIT-PI-DEV-2A2-2627-MedLink`** (`config.php`, `index.php`):
   - Session cookie name: `MEDLINKSESSID`
   - Session user identifier: `$_SESSION['user_id']`, `type` (`'normal'|'admin'`), `first_name`, `last_name`, `phone`
   - Computes `BASE_URL` using `$_SERVER['DOCUMENT_ROOT']` + `__DIR__`.
3. **API Gateway status**:
   - **No API Gateway class, dispatcher file, or module contract exists yet** in either `gestion_utilisateurs_mvc` or `ESPRIT-PI-DEV-2A2-2627-MedLink` (grep for `gateway`/`dispatch` returned 0 PHP files).
   - Per strict integration rules, **no speculative Gateway interface or class was invented**.

### Integration risks identified in `module-don`
1. `config.php` defined constants (`DB_HOST`, `BASE_URL`, `ROOT_PATH`, `ASSET_URL`, `UPLOAD_DIR`, `ZONE`, etc.) without `!defined(...)` guards.
2. `config.php` declared `function e()` without `!function_exists('e')`, which would trigger a fatal `Cannot redeclare e()` error if loaded in the same PHP process as `gestion_utilisateurs_mvc/app/core/Auth.php`.
3. `BASE_URL` previously relied on `dirname($_SERVER['SCRIPT_NAME'])`, which breaks when included from a parent directory or dispatcher.
4. `Services/AuthContext.php` did not check `$_SESSION['user']['id_utilisateur']` (actual key in `gestion_utilisateurs_mvc`) or `$_SESSION['user']['type']`, `first_name`, `last_name`, `phone` (actual keys in `ESPRIT-PI-DEV-2A2-2627-MedLink`).
5. `Services/Security.php` only checked `$_POST['_csrf']` and did not accept `$_POST['csrf_token']`.

## 3. Files Modified

1. `config.php`
2. `Services/AuthContext.php`
3. `Services/Security.php`

*(No existing business logic, views, controllers, models, or database tables were rewritten or removed.)*

## 4. Exact Changes Made

- **`config.php`**:
  - Wrapped all constants (`DB_*`, `MAIL_*`, `ROOT_PATH`, `BASE_URL`, `SITE_URL`, `ASSET_URL`, `UPLOAD_URL`, `UPLOAD_DIR`, `ZONE`) in `if (!defined(...))` guards.
  - Updated `BASE_URL` computation to prefer `$_SERVER['DOCUMENT_ROOT']` + `__DIR__` with fallback to `dirname($_SERVER['SCRIPT_NAME'])`.
  - Wrapped `function e()` in `if (!function_exists('e'))` to prevent fatal redeclaration alongside `gestion_utilisateurs_mvc`.
- **`Services/AuthContext.php`**:
  - Added `$_SESSION['user']['id_utilisateur']` as the primary lookup in `userId()`.
  - Added `$_SESSION['user']['type']` and `$_SESSION['user_type']` in `userRole()`.
  - Added `first_name`, `last_name`, and `phone` fallbacks in `displayName()` and `profile()`.
- **`Services/Security.php`**:
  - Updated `verifyCsrf()` to accept both `$_POST['_csrf']` and `$_POST['csrf_token']` (plus `HTTP_X_CSRF_TOKEN`), validated against the shared `$_SESSION['csrf_token']`.

## 5. API Gateway Compatibility Details

- All controllers in `Controllers/FrontOffice/` and `Controllers/BackOffice/` are standalone classes with explicit public action methods and **do not require `index.php`**.
- `index.php` remains intact for standalone execution (`/public/` and `/admin/`).
- **Pending**: Because the User Module API Gateway source code is not yet present in the inspected repositories, final Gateway route registration must be completed once the User Module team delivers the actual dispatcher.

## 6. Session and Authentication Compatibility

- `config.php` checks `if (session_status() === PHP_SESSION_NONE)` before calling `session_start()`, so it automatically reuses the parent application's active session (including `MEDLINKSESSID`).
- `AuthContext` creates **no second authentication system** and works directly with both `gestion_utilisateurs_mvc` and `ESPRIT-PI-DEV-2A2-2627-MedLink` session formats.
- Ownership checks (`AuthContext::owns()`) protect edit/delete/manage actions on donations, requests, reservations, appointments, and conversations.
- Admin-only restrictions (`AuthContext::isAdmin()`) protect `/admin/` and moderation/report endpoints whenever an authenticated User Module session is active.

## 7. Database Configuration

- Independent database `gestion_dons` preserved (`utf8mb4_unicode_ci`, InnoDB).
- Single canonical SQL file: `gestion_dons.sql` (`migrations.sql` previously removed at user request).
- All queries use PDO prepared statements via `Database::pdo()`.
- No cross-database queries to any other module's database.

## 8. Path and Navigation Corrections

- All PHP `require` / `require_once` / `include` statements use `__DIR__` or `ROOT_PATH`.
- Frontend assets (`ASSET_URL`, `UPLOAD_URL`) derive from `BASE_URL`, which is now computed via `DOCUMENT_ROOT` + `__DIR__`.
- Cross-module links are centralized in `siteLinks()` inside `config.php`.

## 9. Tests Performed and Results

| Test | Command / Method | Result |
|---|---|---|
| Full PHP syntax lint (all `.php` files) | `C:\xampp\php\php.exe -l` recursive | **PASS** — `0` errors |
| `e()` collision guard + `config.php` include | `scratch/integration_check.php` | **PASS** |
| `gestion_utilisateurs_mvc` session format (`id_utilisateur`, `role`) | `scratch/integration_check.php` | **PASS** |
| `ESPRIT-PI-DEV-2A2-2627-MedLink` session format (`user_id`, `type`, `first_name`, `last_name`, `phone`) | `scratch/integration_check.php` | **PASS** |
| CSRF verification (`_csrf` and `csrf_token`) | `scratch/integration_check.php` | **PASS** |
| Live MySQL `gestion_dons` connectivity (`Categorie`, `Don`, `DemandeDon`) | `scratch/integration_check.php` | **PASS** (`cats=3, dons=5, demandes=1`) |
| `UPLOAD_DIR` existence | `scratch/integration_check.php` | **PASS** (`yes`) |
| Live API Gateway dispatch test | Not executed | **PENDING** (Gateway code absent in User Module) |

## 10. Remaining Integration Dependencies

1. **API Gateway implementation**: Must be provided by the User Module team to register `module-don` controllers and actions.
2. **SMTP credentials**: `MAIL_PASS` in `config.php` is intentionally empty (no secrets committed). Configure locally or via environment during deployment.
3. **Final `siteLinks()` URLs**: Update the sibling module paths in `siteLinks()` once all 7 modules are merged into their final directory layout.
4. **Admin middleware confirmation**: Confirm whether admin role string in the final User Module is `'admin'`, `'administrateur'`, or `'superadmin'` (all three are currently supported by `AuthContext::isAdmin()`).

## 11. Issues Requiring Coordination with the User Module Team

1. **API Gateway missing**: Please share the actual Gateway dispatcher class/file so controller registration can be verified end-to-end.
2. **Two conflicting session formats across repos**:
   - `gestion_utilisateurs_mvc` uses `$_SESSION['user']['id_utilisateur']` + `role`.
   - `ESPRIT-PI-DEV-2A2-2627-MedLink` uses `$_SESSION['user_id']` + `type` + `MEDLINKSESSID`.
   - `module-don` currently supports both, but the team should standardize on a single session contract before final merge.
3. **Helper name collision**: `gestion_utilisateurs_mvc/app/core/Auth.php` defines global `e()`. Other modules defining `e()` must guard it with `function_exists('e')`.
