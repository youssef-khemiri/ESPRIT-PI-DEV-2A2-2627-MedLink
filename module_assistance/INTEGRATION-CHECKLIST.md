# MEDLINK — INTEGRATION-CHECKLIST.md (Module Assistance)

## Completed
- [x] Audit existing MVC structure (`Controllers/`, `Models/`, `Views/`), entry point (`index.php`), and database (`module_assistance.sql`).
- [x] Verify all PHP `require` / `require_once` statements use `__DIR__`-based paths.
- [x] Extract module bootstrapping into `bootstrap.php` so controllers/models can be loaded without executing `index.php`.
- [x] Guard all constants in `config.php` (`if (!defined(...))`) and add `getenv()` fallbacks.
- [x] Remove hardcoded `AI_API_KEY` literal from `config.php` for Git readiness.
- [x] Make `BASE_URL` auto-detectable when not pre-defined, preserving `/module_assistance` fallback for standalone execution.
- [x] Preserve `Lang::init()` safe session initialization (`PHP_SESSION_NONE` check).
- [x] Preserve independent `module_assistance` MySQL database and PDO prepared statements.
- [x] Simplify Tunisia pharmacy selector in `Views/FrontOffice/demande/form.php` (`Livraison de médicaments`).
- [x] Create `INTEGRATION-REPORT.md` and `INTEGRATION-CHECKLIST.md`.

## Not Completed (Pending Integration Environment)
- [ ] Run end-to-end CRUD tests (FrontOffice + BackOffice) in XAMPP after final edits.
- [ ] Test database connectivity and automatic migrations on a fresh `module_assistance` database import.
- [ ] Verify static asset loading (`Views/assets/*`, `uploads/*`) when mounted inside the final unified MedLink directory.
- [ ] Configure `MEDLINK_AI_API_KEY` and `MEDLINK_API_SECRET` in local server environment (`.htaccess` / Apache / env) without committing secrets.

## Blocked by Missing Dependencies
- [ ] **User Module API Gateway dispatch integration** — *Blocked*: User Module source code / Gateway implementation is not available in this workspace.
- [ ] **Shared session & role-based authorization** (hide BackOffice button for normal users in `Views/Shared/header.php` and protect BackOffice routes in `index.php`) — *Blocked*: Exact `$_SESSION` user/role keys from the User Module are not available.
- [ ] **Cross-module navigation & login/logout redirects** — *Blocked*: Unified MedLink routes and User Module login/logout URLs are not available.
- [ ] **End-to-end `rendezvous` module communication** — *Blocked*: `rendezvous` module is maintained separately and not present in this workspace.

## Not Applicable
- [x] Rewriting module in a PHP framework (Laravel/Symfony) — *Not applicable* (native PHP MVC preserved per rules).
- [x] Merging database schemas with other modules — *Not applicable* (independent `module_assistance` DB preserved per rules).
- [x] Creating a new API Gateway — *Not applicable* (User Module owns the central API Gateway).
