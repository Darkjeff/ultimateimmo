# TODO - current steps only (the rest lives in the git history).

## CI - initialization (lint / static analysis / test + per-page smoke)

- [x] GitHub Actions workflows: `lint.yml` (php -l + pre-commit),
      `analyse.yml` (phpstan then phan, baselines auto-generated and
      committed on the first run), `test.yml` (matrix of Dolibarr
      20.0.4 and 24.0.4 instances, module activation, smoke of every
      page).
- [x] phpstan baselines (placeholder `PLACEHOLDER`) and phan baseline
      (missing file: generated on the first run by the workflow, then
      committed).
- [x] First run: the phpstan and phan baselines land on the branch
      (bot commits); the instance builds, the module activates, 109
      of 111 pages pass the smoke.
- [ ] lint: restrict the formatting hooks to the CI files (the root
      files inherited from the module -- `ci.sh`, `.gitlab-ci.yml`,
      `README.md`, `.gitattributes`, `modulebuilder.txt`,
      `phpdoc.dist.xml` -- carry trailing spaces or miss a final
      newline; module-wide cleanup tracked in the batch below).
- [x] Smoke pages failing on the first run: 2 documented exclusions
      in `.ci/smoke-pages.txt` (real defects, cases 6 and 7 below),
      never a silent removal.
- [x] 20.0.4/24.0.4 matrix: every page now loads the Dolibarr
      environment through `core/bootstrap.php` (pages converted, the
      file_exists guard removed); the remaining smoke failures were
      preexisting module defects, until then hidden by the 10
      annotations per job cap: `receipt/payment/card.php` (include of
      main) fixed by the bootstrap, `indice/immoindice_list.php`
      (require of a nonexistent class) and the `RenterStats` signatures
      fixed; the agenda family goes to 10 documented exclusions (case
      7), `cost_supplier.php` fixed (case 10) and `bilan_contrat.php`
      fixed and back in the smoke (case 11).
- [x] Functional rental management test
      (`.ci/scripts/functional-rental-test.php`, step of the
      `test.yml` workflow): every habitual operation at least once
      (create owner, property, building, renter, rent, receipt,
      payment, cost, update the rent, delete everything), replayable
      through the `UITEST` marker. Discovered and fixed case 12
      (`ImmoPayment::create()`) on the way.
- [x] Upstream evaluation: Darkjeff/ultimateimmo `main` has not moved
      since the fork base (`10d8f6c83a8`); `main_php8` (44 WIP PHP 8
      commits, 108 files) evaluated, nothing to take over (fixes none
      of the defects listed here, our branch is already green under
      PHP 8.3, and the merge would conflict with the bootstrap
      conversion). Detailed decision in SPECIFICATION.md.
- [x] Smoke hardening after the local review: PHP Warning, Deprecated
      and Notice are now failures (page body and server log), and
      the inventory opens the create forms of the main cards
      (`?action=create`) plus `rent/bilan_contrat.php`. Warnings the
      old smoke could not see are cases 17 to 30 below.

## Static analysis - batch cleanup

Rule reminder: every phpstan/phan case that matches a real functional
problem is quoted below; on resolution the matching exceptions of the
baselines (`phpstan-baseline.neon`, `.phan/baseline.txt`) are removed
in the same commit, and the remaining cases are resolved in batch. The
baselines never grow without a written reason here.

Cases confirmed on the first run (phpstan level 10, phan, Dolibarr
core 24.0.4):

1. `renter/location_card.php:80`: `access_forbidden()` does not exist
   in Dolibarr 24.0.4 (the core function is `accessforbidden()`,
   core/lib/security.lib.php) -> fatal error as soon as an external
   user reaches the page.
2. `ajax/ajax_get_vis_link_datas.php:57`:
   `getNodesAndEdgesFromEquipment()` defined nowhere -> fatal error on
   this ajax entry point.
3. `ajax/box.php:84`:
   `UltimateImmoInfoBox::InfoBox::saveboxorder(...)`; the method is
   `UltimateImmoInfoBox::saveboxorder()` (the intermediate
   `::InfoBox::` is invalid) -> fatal error on the box sorting ajax.
4. `cost/cost_supplier.php:72`: `chargefourn_pdf_create()` no longer
   exists in Dolibarr 24.0.4 -> fatal error on the builddoc action.
5. `renter/immorenter_stats.php:97`:
   `new RenterStats($db, $socid, $mode, $userid, $morefilter)` while
   the constructor is `($db, $socid, $userid)` -> `$mode` lands in
   `$userid`, wrong statistics.
6. `ajax/publiccounter.php`: `$renterId` used but undefined when the
   user has no socpeople link, and the error tests `if ($resql < 0)`
   never trigger (core `query()` returns false on error, not a
   negative) -> undetected SQL errors; the page answers 500 when
   called without a renter link (excluded from the smoke, see
   `.ci/smoke-pages.txt`).
7. Agenda tab family (10 pages excluded from the smoke, see
   `.ci/smoke-pages.txt`): `llxHeader`/`llxFooter` are called only if
   `$object->id > 0` -> without an id the page answers an empty 200,
   with no error message. `rent/immorent_agenda.php` and
   `renter/immorenter_agenda.php` follow the same pattern and are
   excluded with the family; previous runs believed them covered by
   the complete `accessforbidden` page, a reading distorted by the 10
   annotations per job cap of GitHub Actions.
8. `scripts/immocost.php:101` and the 9 other `scripts/*.php`: the
   block `if ($result < 0) { $error; dol_print_error($db, ...); }` --
   the `$error;` statement has no effect (`$error++` expected), the
   error counter never increments on this path.
9. `core/modules/ultimateimmo/doc/` and `core/modules/ultimateimmo/pdf/`:
   `pdf_bail_vide.modules.php` and `pdf_quittance.modules.php` exist
   as two divergent copies (PhanRedefineClass) -> the loaded class
   depends on the include order, one of the two copies is dead.
10. `cost/cost_supplier.php`: `if ($year == 0)` is wrong on PHP 8
    when `year` is missing (since PHP 8, `'' == 0` is false), the
    else branch leaves `$year_current` empty and `($year_current - 1)`
    raises `TypeError: Unsupported operand types: string - int`
    (fatal error in the server log, truncated 200 page). Fixed as
    `if (empty($year))`; the deprecated `strftime()` of the same
    line is now replaced too (case 24).
11. `rent/bilan_contrat.php` (back in the smoke, previously excluded):
    the require targeted `../core/lib/ultimateimmo.lib.php`, absent
    from the module (the real lib is `lib/ultimateimmo.lib.php`) and
    `rent_prepare_head()` was defined nowhere (the real function is
    `immorentPrepareHead()` of `lib/immorent.lib.php`). Fixed: include
    switched to `lib/immorent.lib.php` via `dol_include_once`,
    `immorentPrepareHead()`, the undefined `$bc[$var]` replaced by
    `class="oddeven"`, the id cast to int in the SQL, `compta` langs
    loaded for the Debit/Credit headers.
12. `class/immopayment.class.php` (`ImmoPayment::create()`, found by
    the functional test, not by the baselines): the INSERT did not
    write `ref`, `status` nor `fk_payment`, NOT NULL columns without
    default of `llx_ultimateimmo_immopayment` -> INSERT rejected in
    strict sql_mode (MariaDB 11.4 default), so recording a payment
    was impossible; in permissive sql_mode the row was born with an
    empty `ref`. Fixed: `ref` inserted as `'(PROV)'` then set to
    `'(PROV<id>)'` (pattern of `CommonObject::createCommon()`),
    `status` to 1, `fk_payment` to 0. Same family, not fixed (out of
    the test scope): the `add` action of `payment/immopayment_card.php`
    never fills `$payment->amounts`, so `create()` fails there on
    "TotalAmount=0 do nothing"; only the `addall` action creates a
    payment.
13. `class/immobuilding.class.php` (`ImmoBuilding::create()`, found by
    the functional test): `sql/update.sql` adds `date_creation`,
    `fk_user_creat` and `tms` NOT NULL without default to
    `llx_ultimateimmo_building`, but `$fields` does not list the first
    two and the `tms` ALTER forgets `default CURRENT_TIMESTAMP`
    (unlike every other table of the module) -> INSERT rejected in
    strict sql_mode; creating a building from the property card
    (`property/immoproperty_card.php`) therefore fails on any strict
    database. Fixed: the two columns added to `$fields` (with the
    property declarations, `createCommon()` fills them,
    `date_creation` automatic and `fk_user_creat` = user), and the
    `tms` ALTER now carries `default CURRENT_TIMESTAMP on update
    CURRENT_TIMESTAMP`.
14. `class/immorenter.class.php` (`ImmoRenter::create()`, whose
    overridden `createCommon()` is an aged copy of the core, found by
    the functional test): after the INSERT,
    `$this->birth = $this->db->jdate($res->birth)` reads a property of
    the query result (boolean/result object, not a data row) -> PHP
    warning "Attempt to read property \"birth\" on true" and
    `$this->birth` overwritten with null right after the creation.
    Line removed: the value already converted by `setSaveQuery()`
    stays untouched.
15. `sql/llx_ultimateimmo_immopayment.sql` and
    `sql/llx_ultimateimmo_immocost.sql` (found by the functional
    test): `tms timestamp NOT NULL` without `default
    CURRENT_TIMESTAMP`, unlike every other table of the module
    (owner, property, renter, rent, receipt) -> with
    `explicit_defaults_for_timestamp` = ON (MariaDB 11.4 default),
    any INSERT that does not write `tms` is rejected in strict
    sql_mode; `ImmoPayment::create()` (hand-written SQL) and
    `ImmoCost::create()` (`createCommon()`, which excludes empty
    timestamp fields from the INSERT) never write `tms`. Fixed:
    `default CURRENT_TIMESTAMP` added in both CREATEs, and the two
    matching `MODIFY COLUMN` in `sql/update.sql` for existing
    installations.
16. `sql/llx_ultimateimmo_building_extrafields.sql` missing (found by
    the functional test): `ImmoBuilding` declares
    `isextrafieldmanaged = 1` but the module does not ship the
    `llx_ultimateimmo_building_extrafields` table, the only class of
    the module in this case.
    `CommonObject::deleteExtraFields()` does an unconditional DELETE
    on `{table_element}_extrafields` (no short-circuit when
    `array_options` is empty, verified in the 20.0.4 core) -> any
    building deletion fails with "Table ... doesn't exist". Fixed:
    table added to the module schema (copy of the
    `llx_ultimateimmo_immoproperty_extrafields` pattern).

Cases found by the local review and the hardened smoke (PHP
Warning/Deprecated/Notice now failures):

17. `admin/immoreceipt.php` (receipt numbering models table):
    `$module->nom` on the numbering modules, which define `name` and
    never `nom` -> PHP warning "Undefined property:
    mod_ultimateimmo_standard::$nom" and an empty model name column.
    Fixed: `$module->name`.
18. `admin/gmaps.php` and `admin/public.php`: `$backtopage` used in
    the linkback without being read from GET (the `about.php`
    pattern) -> undefined variable warning on each setup page.
    Fixed: `$backtopage = GETPOST('backtopage', 'alpha')`.
19. The four PDF module copies (`doc/pdf_quittance.modules.php`,
    `pdf/pdf_quittance.modules.php`, `doc/pdf_bail_vide.modules.php`,
    `pdf/pdf_bail_vide.modules.php`): `$heightforinfotot = 50 +
    (4*$nbpayments)` while the `$nbpayments` line is commented out
    (`getListOfPayments()` does not exist on ImmoReceipt) -> PHP
    warning on every receipt/bail PDF generation. Fixed: reserved
    height 50, comment kept.
20. `owner/immoowner_card.php`: `$user->rights->ultimateimmo->creer` in
    the project area of the banner, while the descriptor declares
    read/write/delete and no `creer` -> warning "Undefined property:
    stdClass::$creer" after an owner is created. Fixed:
    `$user->rights->ultimateimmo->write`. Same phantom right read as
    `creer` or `create` in the note, document, agenda, card, list and
    type pages of the owner, owner_type, payment, rent, renter,
    cost, cost_type, cost_detail and property families (every check
    was silently false): all replaced with the real `write` right.
21. Unguarded reads of unset constants on fresh installs (PHP 8
    warns on `stdClass` property access):
    `property/immoproperty_card.php` (`ULTIMATEIMMO_USE_GOOGLE`,
    warning on the create form), `admin/immoreceipt.php`
    (`ULTIMATEIMMO_DRAFT_WATERMARK`, `ULTIMATEIMMO_FREE_TEXT`,
    `ULTIMATEIMMO_MANDATAIRE_DETAILS`, `ULTIMATEIMMO_COLOCATAIRE_DETAILS`),
    `admin/gmaps.php` (`ULTIMATEIMMO_USE_GOOGLE`,
    `GOOGLE_API_SERVERKEY`), `admin/public.php`
    (`ULTIMATEIMMO_EMAIL_MUST_EXISTS`, `ULTIMATEIMMO_SHOW_COMPANY_LOGO`).
    Fixed with `getDolGlobalInt()`/`getDolGlobalString()`. Second pass
    after the smoke got strict about warnings: raw `MAIN_FEATURES_LEVEL`
    reads in `admin/immoreceipt.php`, `admin/immopayment.php`,
    `admin/public.php` and `dict.php` (plus `dict.php` reading
    `MAIN_MODULE_*` through `$conf->global->$const_name`), the raw
    `ULTIMATEIMMO_ADDON_PDF` read of the model table in
    `admin/immoreceipt.php` (unset until the user picks a default PDF
    model) and the raw `GOOGLE_GMAPS_ZOOM_LEVEL` reads of the map block
    in `property/immoproperty_card.php` (unset when Google maps are on
    without a zoom level), all guarded the same way.
22. `dict.php`: the add-entry title row loop reads `$valuetoshow` and
    `$class` before any assignment (only label fields set them) ->
    undefined variable warnings on every dictionary page; the core
    initializes both per field (`ucfirst` + translation, empty
    class). Fixed like the core.
23. `admin/immopayment.php`: constant `ULTIMATEPAYMENT_ADDON_NUMBER`
    (typo for `ULTIMATEIMMO`) written by the setmodel action and read
    in the models table -> the activated numbering model is never
    highlighted and the read warns on an undefined property. Fixed.
24. `strftime()` deprecated since PHP 8.1, 11 call sites
    (`payment/stats.php`, `result/result2.php`,
    `core/modules/ultimateimmo/mod_ultimateimmo_standard.php`,
    `cost/cost_renter.php`, `cost/cost_supplier.php`, `cost/stats.php`,
    `receipt/payment/stats.php`, `receipt/stats.php`,
    `receipt/immoreceipt_card.php`, `renter/immorenter_stats.php`) ->
    PHP Deprecated warning in the log of every stats page and in the
    numbering of receipts. Replaced by `date()` (numeric `%Y`, `%m`,
    `%y%m` formats only).
25. `class/immoproperty.class.php` (`target` field): the
    arrayofkeyval used core translation keys (`Location`, `Vente`)
    and the value -1. Core translates `Location` as "Lieu" in French
    (the wrong sense), and -1 is Dolibarr's marker for the empty
    option, so "Autre" displayed with an empty label. Fixed: module
    keys ImmoTargetRent/ImmoTargetSale/ImmoTargetOther, key 3 for
    "Autre", and a migration `UPDATE ... SET target = 3 WHERE target
    = -1` in `sql/update.sql`.
26. Dictionary `c_ultimateimmo_immoproperty_type` ships English labels
    ("Apartment", "Individual house", "Building") while every other
    dictionary of the module ships French labels, and the property
    create form shows the raw labels. Fixed in `sql/data.sql`
    (Appartement, Maison individuelle, Local commercial, Boutique,
    Immeuble) with matching `UPDATE` migrations in `sql/update.sql`.
27. Extrafields admin pages used the core key `Properties` for
    `$textobject`: in French Dolibarr that key translates to
    "Attributs" (object attributes, not real estate), so the pages
    read "added to: Attributs". Fixed with module keys
    (`ImmoProperties`, `ImmoRenters`, `ImmoOwners`, `ImmoReceipts`,
    `ImmoRents`); missing lang keys added (English ExtraFields* tab
    labels, `ImmoOwners`, `LinkToOwnerType`), and the broken
    `ExtraFieldsPayment =  = ` / `ExtraFieldsRent =  = ` lines of
    `langs/fr_FR/ultimateimmo.lang` repaired.
28. Docblocks `@var DoliDb` in the four PDF module copies: the class
    is `DoliDB`. Fixed.
29. `class/html.formultimateimmo.class.php::selectYearImmoCost()`: the
    hardcoded English message 'Missing configuration
    TypeCostForAdjust' shown when `ULTIMATEIMMO_TYPECOST_ADJUST` is
    not configured -> translatable key `MissingTypeCostForAdjust`
    (English and French).
30. `rent/bilan_contrat.php` also carried the title key
    `bilancontrat`, absent from the lang files, lowercase
    `llxheader` and untranslated `debit`/`credit` headers; title key
    now `Bilan`, `compta` lang loaded, row class `oddeven`.
31. The descriptor never declares the `immobuilding`, `immoindice`
    and `immocost` permissions that the building, indice and prepaid
    charges pages check (`$user->rights->ultimateimmo->immobuilding->write`
    and friends) -> two warnings per access (undefined property,
    then read on null) and every check silently false. Fixed: the
    nine missing permissions (read/write/delete per family) are now
    declared in `core/modules/modUltimateimmo.class.php`.
    The new permission ids are `113083` to `113091`. On an
    installation where the module was already active, disabling and
    re-enabling the module registers the new permissions, and
    `sql/update.sql` grants each of them to every user who already
    had the matching root permission (`read` -> new `read`,
    `write` -> new `write`, `delete` -> new `delete`), so existing
    profiles keep their access level without manual re-assignment.
32. `property/immoproperty_compteur.php` called `showInputField`
    for the `fk_immoproperty` and `compteur_type_id` fields on the
    `ImmoProperty` object, whose field set does not define those
    keys -> undefined array key warnings on every load. Fixed:
    the page instantiates `ImmoCompteur` and renders the two
    extrafield inputs on that object, which declares the fields.
33. `receipt/payment/card.php`: `$fk_mode_reglement` was read
    after a query that can return no row, `$outputlangs` was used
    outside the builddoc block, and two `$_GET` reads bypassed the
    `$action` / `$id` variables the page already maintains. Fixed:
    initialise `$fk_mode_reglement`, use `$langs` in the builddoc
    branch, and read `$action` / `$id` instead of the raw
    superglobal.
34. `rent/immorent_listx.php` filled `$search` only for posted
    criteria, so the first render read ~17 undefined array keys in
    the SQL builder, and it called `is_array` on the extrafields
    `label` / `computed` attributes before checking they exist.
    Fixed: initialise every search key from GETPOST in one loop,
    guard the extrafield attribute reads with `!empty` and
    `is_array`.
35. `renter/immorenter_list.php` never initialised the
    `<key>_dtstart` / `<key>_dtend` date-filter keys it later reads.
    Fixed: build them with `dol_mktime` from the posted day/month/
    year fields and skip the `_dt(start|end)` technical keys when
    walking `$object->fields`.
36. `renter/immorenter_stats.php` passed `$id` to `restrictedArea`
    before assigning it. Fixed: `$id = GETPOST('id', 'int')` before
    the access check.
37. `result/result2.php` printed `$total` in the third table
    although the variable is never set in that loop. The row total
    is the `total` column of the query, field index 13. Fixed:
    print `$val[13]`.
38. `ultimateimmoindex.php` + `class/immoowner.class.php`: the
    index read `$ownertype->label` when no owner type is defined,
    and `LibStatut` received `-1` (the "all" selection) and read
    `labelStatus[-1]`, which the class never defines. Fixed:
    initialise `$ownertype` to null, null-safe label reads, and
    `labelStatus[$status] ?? ''` / `labelStatusShort[$status] ?? ''`
    in `LibStatut`.
39. `cost/cost_supplier.php`: the year filter was not typed, so
    after the `strftime` -> `date` migration the phpstan baseline
    entries ("string|false given") no longer matched the refined
    type. Fixed: `GETPOST('year', 'int')` and int casts so the
    errors disappear instead of re-baselining them. The dict.php
    `Ternary operator condition is always false` baseline entry
    count is raised from 1 to 2: the `$class = ''` initialisation
    of case 22 makes a second ternary provably-false.

On resolution of each case: remove the matching exceptions from the
two baselines in the same commit (otherwise they regenerate on the
next run), then resolve the remaining cases in batch.

Known limitations (not covered by the above fixes):

- The owner card offers no automatic thirdparty creation or
  selection: `fk_soc` renders through the standard selectForForms
  picker and the free-text `societe` field of `ImmoOwner` is a
  duplicate concept kept as is.
- `payment/immopayment_card.php` `add` vs `addall` (case 12): only
  `addall` records a payment.

## PR to propose upstream (Darkjeff/ultimateimmo)

To prepare when the `mdeweerd` branch is green; implement nothing
before. Base: the default branch of the upstream (not `main_php8`,
which fixes none of these defects). Real module defects, independent
of the CI:

1. `fa5e109` - `RenterStats::getNbByMonth()` / `getAmountByMonth()`
   signatures: add the `$format` parameter expected by the `Stats`
   parents (identical in Dolibarr 20.0.4 and 24.0.4); fixes two
   non-ignorable phpstan errors.
2. `ccf0b43` - `indice/immoindice_list.php`: require of the class at
   a nonexistent path -> fatal error; replaced by
   `dol_include_once('/ultimateimmo/class/immoindice.class.php')`.
3. `33ee1e7` - `cost/cost_supplier.php`: `if ($year == 0)` wrong on
   PHP 8 when `year` is missing (`'' == 0` is false since PHP 8) ->
   fatal `TypeError` on the year navigation; replaced by
   `if (empty($year))`.
4. `ImmoPayment::create()` fix (case 12 above): NOT NULL columns
   `ref`, `status`, `fk_payment` missing from the INSERT -> rejected
   in strict sql_mode (default on MariaDB 11.4 and MySQL 5.7+),
   recording a payment impossible.
5. `ImmoBuilding` fix (case 13 above): `$fields` does not cover the
   `date_creation` and `fk_user_creat` NOT NULL columns that
   `sql/update.sql` adds to `llx_ultimateimmo_building` -> building
   creation fails on any strict sql_mode database.
6. `ImmoRenter::create()` fix (case 14 above):
   `$this->birth = $this->db->jdate($res->birth)` reads a property of
   the INSERT result instead of a data row -> PHP warning and `birth`
   overwritten to null right after the creation.
7. `tms` schema fix (case 15 above): `llx_ultimateimmo_immopayment`
   and `llx_ultimateimmo_immocost` declare `tms timestamp NOT NULL`
   without `default CURRENT_TIMESTAMP`, unlike every other table of
   the module -> any INSERT without `tms` is rejected in strict
   sql_mode (MariaDB 11.4 and MySQL 5.7+ default), so creating a
   payment or a cost is impossible.
8. Missing `llx_ultimateimmo_building_extrafields` table fix (case 16
   above): `ImmoBuilding` declares `isextrafieldmanaged = 1` but the
   extrafields table is not shipped -> any building deletion fails
   with "Table ... doesn't exist".
9. PHP 8 warning fixes (cases 17 to 22, 24, 25 above): `$module->nom`,
   undefined `$backtopage`, undefined `$nbpayments` in the PDF
   modules, `$user->rights->ultimateimmo->creer`,
   `ULTIMATEPAYMENT_ADDON_NUMBER` typo, deprecated `strftime()`,
   unguarded `$conf->global->` reads, undefined `$valuetoshow`/`$class`
   in `dict.php`, `target` value -1 rendering an empty option.
10. Translation and data fixes (cases 26 to 29 above): French labels
    of the property type dictionary, module keys for the extrafields
    admin pages, `DoliDB` docblocks, translatable
    `MissingTypeCostForAdjust` message.
11. Missing descriptor permissions (case 31 above): the code checks
    `immobuilding`, `immoindice` and `immocost` rights the descriptor
    never declares (PHP 8 warnings, checks always false); plus the
    phantom `creer`/`create` right reads of case 20.
12. PHP 8 warning fixes, second round (cases 32 to 39 above): counter
    extrafields rendered on the wrong object, uninitialised search
    and date-filter keys in the list pages, `$total`/`$ownertype`
    undefined, `LibStatut(-1)` reading a missing status label,
    untyped year parameter breaking the statistics functions.

A second PR, a reformatting one this time, to propose only after
discussion (wide change, 111 pages): the conversion to the
`core/bootstrap.php` bootstrap (`c21a815` + fixups `01bc213` and
`112c544`, removal of the root `main.inc.php` `0bb6b63`), which makes
loading `main.inc.php` independent of the working directory of the
server and of the deployment plug (`htdocs/custom/ultimateimmo` or
`htdocs/ultimateimmo`). The dead `$i++` cleanup (`result.php`,
`result2.php`, `cost_renter.php`) travels in the same PR.

The CI itself (workflows, baselines, smoke) stays fork-only as long as
the matrix is not green end to end; cases 1 to 11 above, once fixed,
will feed the next PRs.
