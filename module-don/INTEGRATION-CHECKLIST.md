# INTEGRATION-CHECKLIST — Module Dons (`module-don`)

Legend: `[x]` Completed · `[ ]` Not completed / Pending · `[!]` Blocked by missing dependency · `[-]` Not applicable

## 1. Architecture & Rules
- [x] Existing MVC architecture preserved (no rebuild, no folder rename)
- [x] No PHP/JS framework introduced
- [x] No HTTP API calls between modules introduced
- [x] No duplicate API Gateway created
- [x] No duplicate authentication system created
- [x] Working business logic, FrontOffice, and BackOffice features preserved

## 2. Filesystem & Asset Paths
- [x] All PHP `require` / `require_once` / `include` use `__DIR__` or `ROOT_PATH`
- [x] `BASE_URL` computed via `DOCUMENT_ROOT` + `__DIR__` (works standalone and nested)
- [x] `ASSET_URL`, `UPLOAD_URL`, `UPLOAD_DIR` derived from `BASE_URL` / `ROOT_PATH`
- [x] No hardcoded `http://localhost` URLs in PHP code
- [x] `Views/assets/img/uploads/` directory present and writable

## 3. Session, Auth & Security
- [x] `session_start()` guarded by `session_status() === PHP_SESSION_NONE`
- [x] `config.php` constants guarded by `if (!defined(...))`
- [x] Global `e()` helper guarded by `if (!function_exists('e'))` (prevents collision with `gestion_utilisateurs_mvc`)
- [x] `AuthContext` supports `gestion_utilisateurs_mvc` session keys (`$_SESSION['user']['id_utilisateur']`, `nom`, `prenom`, `email`, `role`)
- [x] `AuthContext` supports `ESPRIT-PI-DEV-2A2-2627-MedLink` session keys (`$_SESSION['user_id']`, `first_name`, `last_name`, `phone`, `type`)
- [x] `Security::verifyCsrf()` accepts both `_csrf` and `csrf_token` against shared `$_SESSION['csrf_token']`
- [x] Ownership checks (`AuthContext::owns()`) enforced on edit/delete/manage operations
- [x] Admin restriction (`AuthContext::isAdmin()`) enforced on `/admin/` and report endpoints when authenticated

## 4. Database
- [x] Independent database `gestion_dons` preserved
- [x] Single SQL file (`gestion_dons.sql`) present; no duplicate DB files
- [x] All queries use PDO prepared statements
- [x] No direct access to another module's database
- [x] Live DB connection verified (`cats=3, dons=5, demandes=1`)

## 5. API Gateway Integration
- [x] Controllers are decoupled from `index.php` and independently loadable
- [x] Standalone `index.php` entry point preserved and working
- [!] Gateway dispatch contract inspection — **Blocked**: no Gateway class/file found in `gestion_utilisateurs_mvc` or `ESPRIT-PI-DEV-2A2-2627-MedLink`
- [!] End-to-end Gateway dispatch test — **Blocked**: awaiting actual User Module Gateway implementation

## 6. Navigation & Cross-Module Links
- [x] Internal FrontOffice and BackOffice links generated via `url()` using `BASE_URL`
- [x] Cross-module links centralized in `siteLinks()` inside `config.php`
- [ ] Final cross-module links & login/logout redirect URLs verified inside unified MedLink repo

## 7. Testing & Verification
- [x] Recursive `php -l` syntax check across all PHP files (0 errors)
- [x] Session compatibility test for both team session formats (PASS)
- [x] CSRF compatibility test for `_csrf` and `csrf_token` (PASS)
- [x] `e()` collision guard test (PASS)
- [x] Database connectivity smoke test (PASS)
- [!] Gateway dispatch integration test (Pending User Module Gateway)

## 8. Git Readiness
- [x] No temporary test files left inside `module-don`
- [x] No hardcoded SMTP passwords or API keys committed (`MAIL_PASS` is empty)
- [x] No unnecessary dependencies introduced
- [x] No automatic Git commit or push performed
