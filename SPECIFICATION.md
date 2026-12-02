# SPECIFICATION.md - ultimateimmo, mdeweerd fork

Living document: every change to the `mdeweerd` branch (pick from
upstream, feature added or fixed by us, CI change, defect discovery)
is reflected here by a dated update referencing the corresponding
commit, at commit time. This file does not describe history (that
is the role of git and TODO.md), it describes the expected present
state of the module.

## Object and scope

Dolibarr module for rental property management, inherited from
Darkjeff/ultimateimmo. Managed entities and page families:

- Owner (lessor): `ImmoOwner`, `owner/`, types `ImmoOwner_Type`.
- Property: `ImmoProperty`, `property/`, types and dictionary
  `c_ultimateimmo_immoproperty_type`.
- Building: `ImmoBuilding`, `building/` (attached to a property).
- Renter (tenant): `ImmoRenter`, `renter/`, types `ImmoRenter_Type`.
- Lease (rent): `ImmoRent`, `rent/`, lease types
  `c_ultimateimmo_immorent_type`.
- Receipt (quittance): `ImmoReceipt`, `receipt/`, statuses
  `c_ultimateimmo_immoreceipt_status`.
- Payment: `ImmoPayment`, `payment/`, bank link through
  `addPaymentToBank()`.
- Costs: `ImmoCost`, `ImmoCost_Detail`, `ImmoCost_Type`, `cost/`,
  `cost_detail/`, `cost_type/`.
- Meters and related costs: `ImmoCompteur`, `ImmoCompteur_Cost`,
  `compteur/`, `compteurcost/`.
- Indices (annuity): `Immoindice`, `indice/`.
- Dashboards and statistics: `dashboard.php`,
  `immorenterstats.class.php`, boxes.

Module tables: prefix `llx_ultimateimmo_*`, dictionaries
`llx_c_ultimateimmo_*` (reference data loaded by `sql/data.sql` at
activation).

## Technical environment

- PHP 8.x (CI on 8.3, static analysis pinned 8.2+).
- Dolibarr: the descriptor declares `need_dolibarr_version` 20.0
  with no maximum; CI covers 20.0.4 (latest patch of the declared
  minimum series) and 24.0.4 (latest stable).
- Database: MariaDB 11.4 with `sql_mode` strict by default (the
  module must therefore provide every NOT NULL column without
  default on INSERT, see the ImmoPayment fix below).
- Deployment: real copy of the repository in
  `htdocs/custom/ultimateimmo` (never a symbolic link, pages
  resolve their includes against the real directory of the
  script).

## Dolibarr environment loading

Every page of the module loads the Dolibarr environment through the
module bootstrap, copied verbatim from
mdeweerd/dolibarr-eosvalidation (`core/bootstrap.php`):

```php
if (!file_exists(__DIR__ . '<rel>/core/bootstrap.php')) {
	die('Module ultimateimmo is not installed or the bootstrap is missing.');
}
require_once __DIR__ . '<rel>/core/bootstrap.php';
```

with `<rel>` = '' at the root, '/..' at depth 1, '/../..' at depth
2. The bootstrap locates `main.inc.php` of the instance whatever
the deployment hookup (`htdocs/custom/ultimateimmo` or
`htdocs/ultimateimmo`). The historical root `main.inc.php` is
removed: no page may include it directly anymore. CLI scripts
(`scripts/*.php`) use `master.inc.php` and stay out of this scope.

## CI (`mdeweerd` branch, workflows in `.github/workflows/`)

- `lint.yml`: `php -l` over the whole repository + pre-commit hooks.
- `analyse.yml`: phpstan level 10 then phan, on Dolibarr core 24.0.4
  only; existing findings frozen in `phpstan-baseline.neon` and
  `.phan/baseline.txt` (`reportUnmatchedIgnoredErrors: false`, so a
  code cleanup does not require an immediate baseline purge). Rule:
  a baseline case that matches a real defect is recorded in
  TODO.md, fixed, and its exceptions removed from the baseline in
  the same commit. The baseline never grows without a written
  reason in TODO.md.
- `test.yml`: Dolibarr 20.0.4 / 24.0.4 matrix (MariaDB 11.4, demo
  instance retagged by `install/step5.php`, `conf.php` with forced
  authentication), then in order:
  1. module activation and rights grant
     (`.ci/scripts/activate-module.php`, which replays the
     descriptor: SQL, constants, menus, permissions, reference
     data);
  2. PHPUnit files of `test/phpunit`, one process per file;
  3. functional rental test
     (`.ci/scripts/functional-rental-test.php`): every usual
     rental operation at least once (create owner, property,
     building, renter, lease, receipt, payment, cost, lease update,
     delete everything), replayable (`UITEST` marker, leftovers of
     a previous run purged at start);
  4. per-page smoke (`.ci/scripts/smoke-pages.sh`,
     `.ci/smoke-pages.txt`): 200, no PHP error (fatal errors,
     uncaught errors, but also warnings, deprecations and notices:
     a page that emits any of them fails), expected view marker;
     create forms are covered too (the `?action=create` URLs of
     the owner, property, renter, rent, receipt, cost and prepaid
     charges cards); exclusions are documented there, never
     silent. The final server-log scan flags only the lines of
     the module and of the router: the CI core instance itself
     warns under the built-in server and the forced
     authentication (`QUERY_STRING`, `SERVER_ADMIN`,
     `dol_loginmesg`), those lines belong to Dolibarr, not to
     this module.

GitHub Actions annotations are capped at 10 per job: a
"complete" failure list from annotations alone is always suspect;
cross-check with the log artifact. The smoke and functional test
annotation steps surface the FAIL/ERROR and PHP
Warning/Deprecated/Notice lines first, so the ten visible
annotations carry the failing operation, not the surrounding
output.

## Known defects

Census and details in TODO.md (cases 1 to 51), fed by the
baselines, the smoke and the functional test. Pages excluded from
the smoke are listed in `.ci/smoke-pages.txt` with the reason in
comment.

## Fixes carried by this fork (upstream PR candidates)

Detailed list in TODO.md, section "Upstream PRs to propose".
Summary: `RenterStats` signatures, require of
`immoindice_list.php`, `cost_supplier.php` (`empty($year)`),
`ImmoPayment::create()` (NOT NULL columns `ref`, `status`,
`fk_payment` missing from the INSERT, rejected in strict
sql_mode), `ImmoBuilding` (NOT NULL columns `date_creation` /
`fk_user_creat` from `sql/update.sql` missing from `$fields`, and
`tms` added without `default CURRENT_TIMESTAMP`),
`ImmoRenter::create()` (read of a property of the INSERT result
and overwrite of `birth` to null just after creation), `tms`
schema without `default CURRENT_TIMESTAMP` in
`llx_ultimateimmo_immopayment` and `llx_ultimateimmo_immocost`
(fixed in the CREATE statements and via `MODIFY` in
`sql/update.sql`), missing `llx_ultimateimmo_building_extrafields`
table (`ImmoBuilding` declares extrafields but the module does
not ship the table, any delete fails),
then, after discussion, the
bootstrap conversion. The local review round of 2026-12-01 added
the PHP 8 warning fixes (undefined variables and properties in
admin and card pages, `getDolGlobalString` / `getDolGlobalInt`
instead of raw property access on `$conf->global`, dead
`strftime()` calls replaced by `date()`, wrong module constant
`ULTIMATEPAYMENT_ADDON_NUMBER` corrected,
`rent/bilan_contrat.php` repaired and back in the smoke,
dictionary row title in `dict.php`, `$textobject` keys of the
extrafields admin pages, `target` labels of `ImmoProperty`,
French labels of the property type dictionary migrated via
`sql/update.sql`, translatable message for the missing
`TypeCostForAdjust` configuration) plus the missing English and
French language keys, the `immobuilding`, `immoindice` and
`immocost` permissions declared in the descriptor (the pages
read rights that were never registered), the phantom
`creer`/`create` right reads replaced with `write`, and a rights
migration in `modUltimateimmo::init()`: on reactivation, each
permission of the new families is granted to every user already
holding an older permission of the module (idempotent `INSERT
IGNORE`; without it, permissions declared by a newer version stay
granted to nobody on installations that activated the module
earlier). The CI stays
fork-specific until the matrix is green end to end.

## Upstream state and pickup policy

Fork base: `main` of Darkjeff/ultimateimmo, commit `10d8f6c83a8`
(2026-04-20).

Evaluations done (see also TODO.md):

- Upstream `main` has not moved since the fork base (no commit to
  replay).
- Upstream `main_php8` (44 commits "WIP for PHP 8 compatibility
  and warning", 108 files, August 2025): evaluated, no pickup
  needed. It fixes none of the real defects listed here
  (RenterStats, immoindice_list, agenda, ImmoPayment), and our
  branch is already green under PHP 8.3 (lint, phpstan, phan,
  smoke, functional test). A bulk merge would conflict with the
  bootstrap conversion (111 pages). Policy: targeted pickup
  (cherry-pick of specific commits) only if a PHP 8 runtime
  warning shows up in a real log.

Rule: at every discovery of an upstream change (new commit on an
upstream branch), evaluate the commits one by one against the
known defects and the state of our CI, decide (pick or not), and
record the dated decision here. Never bulk merge an upstream
branch without a written evaluation.

## Maintenance rule for this document

Every change to the `mdeweerd` branch updates this file in the
same commit:

- pickup from upstream: evaluation decision recorded in the
  previous section, scope updated if upstream adds a feature;
- feature added by us: Object and scope section and, where
  applicable, CI (the test covering it) updated;
- defect fix: recorded in the Known defects and/or Fixes carried
  sections, with the TODO.md cross-reference;
- CI change: CI section updated.

Update history:

- 2026-12-01: document creation (CI matrix 20.0.4/24.0.4,
  bootstrap, smoke, functional rental test, initial upstream
  evaluation).
- 2026-12-01: cases 13 to 16 discovered by the functional test
  and recorded (known defects and upstream PR candidates):
  `ImmoBuilding` (`$fields` missing `date_creation` /
  `fk_user_creat`, `tms` without default),
  `ImmoRenter::create()` reading `$res->birth` on the INSERT
  result, `tms` without `default CURRENT_TIMESTAMP` in the
  `immopayment` and `immocost` CREATE statements, missing
  `llx_ultimateimmo_building_extrafields` table.
- 2026-12-01: local review round (cases 17 to 30): smoke now
  fails on warnings, deprecations and notices, and covers the
  create forms; PHP 8 warning fixes in admin and card pages;
  `rent/bilan_contrat.php` repaired and back in the smoke;
  dictionary and extrafields translations; TODO.md and
  SPECIFICATION.md in English.
- 2026-12-01: cases 31 and 32 recorded (missing
  `immobuilding`/`immoindice`/`immocost` permissions declared in
  the descriptor, and rights migration on reactivation in
  `modUltimateimmo::init()`, so permissions added by a newer
  version reach the users that already hold an older permission of
  the module; case 33 recorded: dead `$class` ternaries removed
  from `dict.php` and the `cost_supplier.php` year typed as int,
  with the three matching phpstan baseline entries removed; case
  34 recorded: the final server-log scan of the smoke targets the
  module lines only, the warnings of the CI core instance
  (`QUERY_STRING`, `SERVER_ADMIN`, `dol_loginmesg`) are out of
  scope; case 35 recorded: page-offset variables read before
  assignment on the compteur and building document pages,
  unguarded `$_SERVER["QUERY_STRING"]` in `ajax/box.php`,
  `$lastID` read outside its branch in `ajax/addtype.php`, one
  raw `$conf->global->GOOGLE_GMAPS_ZOOM_LEVEL` read left in
  `admin/gmaps.php`, all fixed; case 36 recorded: raw status
  index in the `LibStatut()` of eight classes cast to int,
  `$extrafields->attribute_computed` loops of the cost type list
  pages moved to the core isset pattern, isset added before the
  `is_array` computed test of the cost detail list, raw `$_GET`
  year reads of three stats pages moved to
  `(int) GETPOST("year", 'int')`, empty fetchAll result guarded
  in `compteur/stats_by_year.php`).
- 2026-12-01: case 37 recorded: the card pages guard the
  `$val['notnull'] > 0` reads of their form loops
  (`!empty($val['notnull'])`, the core pattern), because many
  `$fields` entries of the classes declare no `notnull` key;
  `property/immoproperty_compteur.php` initializes `$optioncss`
  and `$search`; `receipt/immoreceipt_card.php` initializes
  `$backtopageforcancel` and `$tmpcode`.
- 2026-12-01: case 38 recorded: the meter list of
  property/immoproperty_compteur.php runs on ImmoCompteur (the
  page used the property object: wrong table, missing field
  keys, fatal $properties->fetch on a row);
  receipt/payment/card.php reads fixed ($fk_mode_reglement,
  $outputlangs, raw $_GET); immorent_listx.php initializes
  $search for every field and guards its extrafields reads;
  immorenter_list.php guards the date filter keys;
  immorenter_stats.php initializes $id; result2.php computes the
  row total; ultimateimmoindex.php guards $ownertype on the
  total row; ImmoOwner::LibStatut falls back to an empty label
  for an unknown status.
- 2026-12-01: case 39 recorded: dict.php guards its delete link
  with $user->admin instead of the gestionparc permission of a
  module not shipped with ultimateimmo; result/result.php uses
  MAIN_DB_PREFIX instead of a hardcoded llx_ table prefix in its
  deductible-charges query; ImmoPayment::$fields fk_mode_reglement
  is a sellist on c_paiement instead of a plain integer.
- 2026-12-01: cases 40 and 41 recorded: the validaterent action of
  the receipt list requires POST and the write permission, the
  menu entry points at the plain list, and a button posts the
  action through the list form (write-on-GET closed); the CI
  activation enables the Dolibarr file log at DEBUG level and the
  smoke scans dolibarr.log for the module ERR/WARN entries,
  judging only its own requests.
- 2026-12-01: cases 42 and 43 recorded: the eight dictionary tabs
  are in the smoke list and the shared row loop of dict.php guards
  its code, type and active reads (the module dictionaries select
  none of type, and code only in tabs 1 to 5); the year of
  cost_supplier.php is cast to string at the dol_sanitizeFileName
  call (phpstan), and the renter list initializes its date filters
  with dol_mktime() on int-cast reads and skips the
  _dtstart/_dtend helper entries in the SQL column loop.
- 2026-12-01: case 44 recorded: the eight LibStatut() calls of
  ultimateimmoindex.php pass the display mode (4) instead of the
  owner-type label that sat in the argument by mistake (the extra
  arguments were silently dropped by PHP).

- 2026-12-01: case 45 recorded: the receipt card writes (addall,
  paid, regulcharge_confirm, confirm_delete,
  confirm_delete_paiement, confirm_validate, confirm_clone) require
  POST like validaterent, paid checks the write permission and the
  ClassifyPaid link is a POST form button with token; the CI
  activation seeds one row in each dictionary table empty in CI
  (diagnostic, compteur type, indice) so the dict smoke exercises
  the row loop of all 8 tabs.

- 2026-12-02: case 46 recorded: the CI-only dictionary seeds of
  case 45 are withdrawn (a user activation keeps those tables
  empty); the dict smoke performs the user workflow on every
  writable tab instead: add through the form POST (session
  cookie and token), row render required, edit form and
  actionmodify update, activate and disable toggle, delete
  confirmation, marker gone afterwards. Tab 6 stays out (not
  writable through its dictionary).

- 2026-12-02: case 47 recorded: the dict row links of
  activate/disable/edit/delete carry the token (Dolibarr 19+
  answers 403 to a sensitive GET action without one, so
  disabling or deleting a dictionary row was impossible
  through the page; core admin/dict.php carries the token on
  the same links); the workflow harness keeps its labels in
  locals and reads the sensitive GETs with the token.

- 2026-12-02: case 48 recorded: the receipt and payment generation
  menu entries, the dashboard renter box and the addall error
  redirects carried action=createall on a GET, which a hardened
  user (MAIN_SECURITY_CSRF_WITH_TOKEN 3) never reaches (403:
  only whitelisted actions pass); the receipt card defaults to
  its generation form when no action is asked, the payment entry
  uses actionlist=createall, the CI activation sets the CSRF
  level to 3 and the smoke requires both menu targets to render
  their form. The immoowner_list ImmoOwner_Type fatal of the same
  report is local to the two-copies deployment (single class
  declaration, one realpath), not a branch defect.

- 2026-12-02: case 49 recorded: the create form of the compteur
  card was a dead end (ref notnull without a default and never
  printed, ErrorFieldRequired on every add) and the plus buttons
  of the compteur and property type selectors pointed at
  module-root card pages that do not exist; the ref defaults to
  '(PROV)' now, the buttons are gone, and the smoke walks the
  whole card workflow (type row from the dict tab, create-form
  selector, add, read, update, delete) from the state the module
  ships.

- 2026-12-02: case 50 recorded: the preadcharges card (the
  cost-repartition menu entry) answered an empty center on its
  "Liste" submit and on a bare URL - the page drafts a year
  selection with no add handler behind it, and the repartition
  screen it announces is implemented nowhere (upstream carries
  the identical stub); the card now defaults to its year form
  and the submit redirects to the cost list filtered on the
  selected year, or back to the form when nothing was posted.
  The same commit fixes the compteur smoke add: the POST now
  carries the backtopage of the create form, so the core
  redirect lands on the card view instead of the id-less list
  row.

- 2026-12-02: case 51 recorded: ImmoCompteur::create() and
  ImmoProperty::create() returned the result of their ref update
  instead of the rowid, so the core add include substituted 1
  into the __ID__ placeholder of the create-form backtopage and
  every form create of a compteur or a property redirected to
  record 1; both return $this->id now, and the compteur workflow
  of the smoke prints the page text when a marker is missing.

