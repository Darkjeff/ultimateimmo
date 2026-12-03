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
- [x] lint: restrict the formatting hooks to the CI files (the root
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
   `$userid`, wrong statistics. Fixed: the call is now
   `new RenterStats($db, $socid, (int) ($userid > 0 ? $userid : 0))`.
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
    declared in `core/modules/modUltimateimmo.class.php`. The rights
    migration for installations that activated the module earlier
    is case 32 below.
32. Rights migration on reactivation (follow-up of case 31): an
    installation that activated the module on an older version never
    receives the permissions a newer version declares: Dolibarr
    registers them in `llx_rights_def` on reactivation but grants
    them to nobody, so the building, indice and cost pages stay
    forbidden to every existing user, and asking the administrator
    to disable/re-enable the module is no fix (it registers the
    rights but assigns nothing; the `llx_user_rights` grants survive
    the cycle, the `llx_rights_def` entries do not, verified in the
    20.0.4 core). Fixed: `modUltimateimmo::init()` now grants each
    permission of the new families (`immobuilding`, `immoindice`,
    `immocost`) to every user that already holds an older permission
    of the module, right after `_init()` (idempotent: `INSERT
    IGNORE` on `uk_user_rights entity, fk_user, fk_id`; no-op on a
    fresh install, where no user holds a module permission yet).
33. phpstan baseline drift after the cases above (found by the
    matrix): the case 22 initialization of `$class` made the two
    `$class` ternaries of `dict.php` provably always false (the
    module never sets `$class` non-empty), and the case 10 year
    handling of `cost_supplier.php` changed the inferred type of
    `$year` from `string|false` to `string`, so the four
    `dol_get_first_day()`/`dol_get_last_day()` calls reported
    non-ignorable type errors. Fixed: the dead ternaries removed
    (with the write-only `$class` initializations), `$year` read as
    `(int) GETPOST("year", 'int')` with `(int) date("Y")` on the
    empty branch, and the three matching baseline entries removed
    (they no longer regenerate).
34. The hardened smoke failed on warnings the module cannot fix
    (found by the matrix): the CI core instance itself warns on
    every run under the built-in PHP server and the forced
    authentication (`QUERY_STRING` and `SERVER_ADMIN` in
    `main.inc.php`, `dol_loginmesg` in
    `core/login/functions_forceuser.php`, present in both 20.0.4
    and 24.0.4), so the final server-log scan of
    `.ci/scripts/smoke-pages.sh` failed every run since the
    hardening. Fixed: the scan now flags only the lines of the
    module and of the router (the core lines belong to the
    upstream issue tracker, the per-page body check still catches
    any warning a module page prints, whatever file raised it).
35. Warnings of module pages the first smoke scans could not see
    (found by the matrix once the server-log scan reads the module
    lines): `compteur/immocompteur_document.php` and
    `building/immobuilding_document.php` compute the page offset
    from `$liste_limit`, a variable that exists nowhere on those
    pages (they define `$limit`), so the offset was always 0
    against a null; `ajax/box.php` reads `$_SERVER["QUERY_STRING"]`
    without a guard (undefined when the ajax endpoint is called
    without parameters); `ajax/addtype.php` reads `$lastID` outside
    the branch that assigns it; `admin/gmaps.php` still read
    `$conf->global->GOOGLE_GMAPS_ZOOM_LEVEL` raw in the zoom input
    (the case 21 pass had missed this one). Fixed respectively with
    `$limit`, an `isset()` guard, a `$lastID = 0` initialization
    and `getDolGlobalString()`. Same family, noted: the INSERT of
    `ajax/addtype.php` targets the `c_gestionparc_*` tables of the
    gestparc module, which this module does not ship: the endpoint
    is dead code that can only answer `{name,id:0}`.
36. Second batch of module warnings the module-lines scan reads
    (found by the matrix): `LibStatut()` of eight classes
    (`immoproperty`, `immobuilding`, `immocompteur`,
    `immocompteur_cost`, `immoindice`, `immoowner`, `immoreceipt`,
    `immospreadzone`) indexes `labelStatus[$status]` with the raw
    status, an empty string for a fresh or partial object ->
    "Undefined array key" (fixed with an int cast, an empty status
    reads as draft); `cost/immocost_type_list.php` and
    `cost_type/immocost_type_list.php` loop on
    `$extrafields->attribute_computed`, a property that exists
    nowhere (the core structure is `attributes[element]['computed']`)
    -> two warnings per page (fixed with the core isset pattern);
    `cost_detail/immocost_detail_list.php` tested
    `is_array($extrafields->attributes[...]['computed'])` on an
    element whose key is missing, which warns too (isset added
    first); `cost/cost_renter.php`, `result/result2.php` and
    `receipt/payment/stats.php` read the year from raw `$_GET`
    (`Undefined array key` when absent, plus the case 10 PHP 8
    `'' == 0` defect on the first two; all three now read
    `(int) GETPOST("year", 'int')` with `empty()`);
    `compteur/stats_by_year.php` called `reset($res)->id` on an
    empty fetchAll result -> "read property on false" (guarded).
37. Third batch of module warnings the create forms of the smoke
    read: the card pages test $val['notnull'] > 0 while many
    $fields entries of the classes carry no notnull key ->
    "Undefined array key" on every create and edit form (the
    core pattern is !empty($val['notnull']); guarded on
    immoproperty_card, immopayment_card, immorenter_card,
    location_card, immorent_card, immoreceipt_card,
    immoowner_type_card); property/immoproperty_compteur.php
    reads $optioncss and $search (search_fk_immoproperty,
    search_compteur_type_id) without initialization when the page
    is opened without parameters (all initialized, $search as an
    array read through GETPOST); receipt/immoreceipt_card.php
    reads $backtopageforcancel without initialization (GETPOST
    added) and $tmpcode on the reference branch when code_auto is
    empty (initialized to an empty string).
38. Fourth batch of module warnings the matrix reads once the
    create forms were clean: property/immoproperty_compteur.php
    builds its meter list on the ImmoProperty object, whose
    $fields carry no fk_immoproperty nor compteur_type_id
    ("Undefined array key" on the two search inputs) and whose
    table is the wrong one for the query (the property table
    joined on compteur_type_id, a column it does not have: SQL
    error, empty list, dead page), and the row loop calls
    $properties->fetch() on an object built nowhere, fatal as
    soon as a row would exist. Fixed: the list runs on
    ImmoCompteur (table, columns, search inputs), the meter
    type prints the dictionary label, the property name prints
    only when the row holds one, and the page property ($id)
    filters the meters. receipt/payment/card.php:
    $fk_mode_reglement read outside the success branch of the
    query (initialized, fetch result guarded), $outputlangs never
    defined on the view path (the page $langs used), raw
    $_GET['action'] and $_GET['id'] reads replaced with GETPOST.
    rent/immorent_listx.php: $search[$key] set only when the
    posted value is not empty, so the filter row warned on every
    field ("Undefined array key", seventeen keys); now
    initialized for every field the core way, and the three
    $extrafields->attributes[...]['label'/'computed'] reads
    guarded with !empty() (the element carries no extrafields on
    a fresh install). renter/immorenter_list.php:
    $search[$key.'_dtstart'/'_dtend'] read on keys the page
    never sets (guarded with !empty, the date filters were
    inert). renter/immorenter_stats.php: $id read by
    restrictedArea() before any initialization (GETPOST added).
    result/result2.php: $total never computed on the net income
    row (the row total now sums the twelve printed months).
    ultimateimmoindex.php: the total row of the owner type
    summary reads $ownertype->label after the loop over the
    owner type dictionary, undefined when the dictionary is
    empty ("Undefined variable" plus "read property on null";
    guarded). class/immoowner.class.php: the LibStatut(-1, ...)
    calls of the index page index labelStatus[-1], a status the
    map does not hold ("Undefined array key -1"); the missing
    entries fall back to an empty label.
39. Local review findings: dict.php guards its delete link with
    $user->rights->gestionparc->dict, a permission of the
    gestionparc module, not shipped with ultimateimmo
    ("Undefined property stdClass::$gestionparc", and the icon
    never shows); the guard is now $user->admin.
    result/result.php hardcodes the llx_ table prefix in its
    deductible-charges query (four tables); an install with a
    different DB prefix fails with "table ... does not exist";
    the query uses MAIN_DB_PREFIX now. class/immopayment.class.php:
    fk_mode_reglement is a plain integer, so the payment form
    prints a free text input instead of the payment-mode list;
    the field is now sellist:c_paiement:libelle:id. Audit of
    the other link fields: fk_soc, fk_owner, fk_renter,
    fk_property, fk_rent, fk_receipt, fk_account all carry
    integer:Class:path lists already.
40. The receipt list's validaterent action runs three UPDATE
    statements on a bare GET (the menu entry pointed at
    receipt/immoreceipt_list.php?action=validaterent, so one
    click on the menu wrote the database, and the action carried
    no CSRF protection at all): the action now requires POST and
    the write permission, the menu entry points at the plain list,
    and a "Validate the payments" button posts the action through
    the list form (its name/value pair overrides the hidden
    action=list input; PHP keeps the last posted value), so the
    CSRF token of the list form is part of the write. The
    create/createall URLs flagged next to it only print a form
    (the write happens on POST with the token), and the smoke list
    keeps them as plain reads.
41. The smoke now reads Dolibarr's own log as well, on top of the
    PHP server log and the page bodies: the activation enables
    the syslog file handler and the DEBUG level (SYSLOG_HANDLERS,
    SYSLOG_LEVEL=7, MAIN_MODULE_SYSLOG for the isModEnabled
    ('syslog') gate of dol_syslog), the smoke deletes
    dolibarr.log before serving anything so only this step's
    requests are judged, then it fails on any ERR or WARN line of
    the module. DEBUG lines only inform: the pages above already
    hold the PHP warnings, and the log level keeps the diagnostic
    depth the review asked for without turning debug chatter
    into failures.
42. The dictionary tabs id=1 to id=8 were smoke-listed only as the
    tab index, so the row loop of dict.php never ran in the CI:
    its shared code reads $obj->code, $obj->type and $obj->active
    unguarded, and the module dictionaries select none of type,
    select code only in tabs 1 to 5 (tabs 6, 7 and 8 carry ref or
    date columns), and tab 6 selects status instead of active.
    The reads are guarded now, and the eight tab URLs are in the
    smoke list. Known point left open on purpose: the descriptor
    of dictionary 6 declares the table
    c_ultimateimmo_immocost_type while the table is
    ultimateimmo_immocost_type and carries no active column, so
    adding entries through that tab cannot work; the cost types
    are managed through their own pages, and the smoke keeps the
    tab as a read.
43. cost_supplier.php passes an int year to dol_sanitizeFileName()
    (the CI and the local review agree on the line): the year is
    cast to string at the call. The renter list only guarded its
    selectDate() reads: the _dtstart/_dtend filter values were
    never initialized, and the SQL column loop would trip over
    the helper keys the day they exist. The date filters are
    rebuilt from the POSTed date fields with dol_mktime() and the
    SQL column loop skips the _dtstart/_dtend entries, so the
    date search works without an undefined key reaching the SQL
    builder. The month, day and year reads take (int) casts
    because phpstan sees GETPOST() as a string function whatever
    its filter, the same convention as the year filters of case
    36.
44. Phan on the review side: ImmoOwner::LibStatut() takes the
    display mode as its second argument, but the eight calls of
    ultimateimmoindex.php passed the owner-type label there and
    kept two more arguments (0/$now and 3) that PHP silently
    dropped: the label never reached the output, and the badge
    rendered from the accidental string mode. The calls now pass
    the display mode (4, badge with the status label, the same
    rendering as before under the default configuration) and no
    extra arguments, and the total row no longer reads $ownertype
    outside the loop. The review findings line up with the cases
    above: its dict.php id=1 warning was the unguarded row read
    of case 42 in disguise, and its immorenter_list.php dol_mktime
    phpstan errors are the rebuilt filters of case 43 before the
    int casts.

45. The receipt card still wrote on GET (review finding on
    action=createall): addall (creates the receipts of every
    checked rent, had no POST requirement and no permission check),
    paid (set_paid behind a GET link), regulcharge_confirm,
    confirm_delete, confirm_delete_paiement, confirm_validate and
    confirm_clone now require POST like validaterent (case 40);
    paid also checks the write permission and the ClassifyPaid link
    became a POST form button carrying the token. quittance and
    chargeloc stay GET-reachable: they only generate a PDF, no UI
    link or hook calls them, and the visible Quittance button uses
    builddoc like the core document pages. The dict smoke walks the
    8 tabs but the module data seeds only dicts 2 to 6, so tabs 1
    (diagnostic), 7 (compteur type) and 8 (indice) rendered an empty
    row loop in CI: activate-module.php seeds one row per otherwise
    empty dictionary table (INSERT IGNORE, fixed rowid, CI script
    only) so the smoke exercises the row render, toggle and delete
    paths of all 8 tabs.

46. The CI-only dictionary seeds of case 45 are withdrawn: they
    changed only what the CI instance holds, while a user
    activation keeps the diagnostic, compteur-type and indice
    tables empty (upstream ships no data for them either), so the
    smoke was still reading a state no user runs. The dict smoke
    now performs the user workflow itself: for every writable
    tab (1 to 5, 7 and 8; tab 6 stays out, its INSERT targets
    the nonexistent c_ultimateimmo_immocost_type and the cost
    types have their own pages) it adds a row through the POST
    form of dict.php (session cookie and token of the page, the
    actionadd submit the form carries), requires the row to
    render, opens the edit form (the selectDate of the indice
    dates included), updates the row through actionmodify,
    toggles it through the activate and disable links, walks the
    delete confirmation and removes the row, requiring the
    marker to be gone afterwards. The empty state a user starts
    from stays covered by the plain GET pass of the 8 tabs, and
    no row enters the database outside the code under test.

47. The dict workflow of case 46 found a defect the seeded
    smoke could not see: the activate/disable/edit/delete row
    links of dict.php carry no token, and Dolibarr 19+
    (main.inc.php, both 20.0.4 and 24.0.4) refuses a GET whose
    action matches /^(confirm_)?(add|classify|close|confirm|
    copy|del|disable|enable|remove|set|unset|update|save)/
    without one: the disable and delete row links answer 403
    "refused by CSRF protection (Token not provided)" to a
    real user, and the delete of a dictionary row has been
    impossible through the page since those versions. The core
    admin/dict.php appends &token=' . newToken() . ' to the
    same three links (24.0.4 lines 2424, 2429, 2748); the
    module copy now does the same on its toggle, edit and
    delete links. The workflow harness also passed its what
    label through globals (chained error messages) and its
    sensitive GETs without the token: both fixed (local
    variables, token on the edit, disable, activate and
    delete reads, mirroring the page links).

48. The receipt 403 of a hardened instance: the menu entries
    "Generate receipts" (immoreceipt_card.php?action=createall)
    and "Add all payments" (immopayment_card.php?action=createall),
    the dashboard renter box link and the three addall error
    redirects of the receipt card all build GETs whose action
    parameter is createall, and with MAIN_SECURITY_CSRF_WITH_TOKEN
    at 3 main.inc.php answers 403 to every GET action outside its
    own whitelist (24.0.4 lines 373-398, 20.0.4 lines 629-632:
    create, edit, presend, preview and friends, never createall),
    so the menu answers "Token not provided" to a real user (the
    report of this case). The receipt card now defaults to
    createall when the URL carries no action, id or ref (it used
    to default to view and rendered an empty page), its three
    error redirects point at the bare page, and the payment menu
    and dashboard links carry actionlist=createall instead: the
    payment card already reads that parameter (line 795) and the
    CSRF check never looks at it. The CI activation now sets
    MAIN_SECURITY_CSRF_WITH_TOKEN to 3 so the smoke reads the
    pages the way the hardened user does (the inventory GETs
    carry whitelisted or no actions, the dict workflow passes
    the tokens of its pages), and the smoke requires both menu
    targets to render their generation form. The same class stays
    open on the button bars and list rows, recorded as upstream
    items 14 and 15. The immoowner_list.php fatal of the same
    report (Cannot declare class ImmoOwner_Type) is not a defect
    of this branch: the class is declared once
    (class/immoowner_type.class.php line 33), every inclusion
    goes through dol_include_once, and the include_once inside
    only redeclares when one request loads the same file through
    two realpaths - exactly what the copied-directory deployment
    of the report creates; a single copy cannot reproduce it.
    The compteur create question of the report (missing smoke
    test) stays out of the code: the reported error was not
    reproducible, but the review findings stand for upstream -
    ImmoCompteur::$fields['ref'] is notnull with visible 2
    (absent from the create form) and carries no default, so a
    form create fails the mandatory check before the rowid-based
    ref overwrite of ImmoCompteur::create() can run, and the
    create buttons of the compteur_type_id and property_type_id
    selectors point at module-root card pages that do not exist.

49. The compteur findings of case 48 move into the code with the
    smoke that proves them. ImmoCompteur::$fields['ref'] carries
    notnull 1, visible 2 and no default: the create form never
    printed it (commonfields_add.tpl.php keeps abs(visible) 1 and
    3 only, 20.0.4 line 41, and 1, 3 and 6, 24.0.4 line 54) and
    actions_addupdatedelete.inc.php skips a field the POST does
    not hold (GETPOSTISSET), so the mandatory check of createCommon
    (commonobject.class.php 20.0.4 line 10126, 24.0.4 line 10977)
    answered ErrorFieldRequired on every form create: no compteur
    ever came out of the card, and the rowid-based ref overwrite
    of ImmoCompteur::create() never ran. The ref now defaults to
    '(PROV)' the way ImmoRent does, and the smoke walks the whole
    user path from the state the module ships: a type row added
    through the dict tab 7 form must appear in the selector of the
    create form (the (active:=:1) filter of compteur_type_id reads
    it back), the add POST must render the statement (qty 1.25),
    the edit form and update POST must render the change (qty
    2.50), the delete confirmation must remove the row, and the
    type row leaves with the compteur. The create buttons of the
    compteur_type_id and property_type_id selectors are gone too:
    their AddCreateButtonOrNot token (commonobject.class.php
    24.0.4 line 8715) made showInputField build plus links at
    module-root immocompteur_type_card.php and
    immoproperty_type_card.php, pages the module has never shipped
    (the types live in the dictionary tabs), so the buttons
    answered 404; the token is 0 now, and fk_owner keeps its
    button because owner/immoowner_card.php exists.

50. The preadcharges card answers the cost-repartition menu
    entry (cost/immopreadcharges_card.php): the page drafts a
    year selection whose submit posts action=add, but the card
    holds no add handler (every action include is commented
    out) and the repartition screen its French comment announces
    - the common costs of a year spread over the renters - is
    implemented nowhere in the module; upstream carries the
    identical stub. Both the submit and the followed card URL
    answered an empty center (the report of this case: the
    "Liste" button posts and the browser lands on a page whose
    center is blank). The card now picks its year form when the
    URL carries no action, id or ref - the receipt-card pattern
    of case 48 - and the submit answers with what the page
    announces and the module has: a redirect to the cost list
    (cost/immocost_list.php, a page the smoke already loads)
    filtered on the selected year through its date_start range
    GET parameters (search_date_start_dtstartday/month/year and
    the dtend triple, read by the list the same way its filter
    form posts them), or the year form again when nothing usable
    was posted (cancel or no year). $backurlforlist now points
    at cost/immocost_list.php; it used to build module-root
    immocost_list.php, which does not exist. The same commit
    fixes the first run of the compteur workflow of case 49:
    its add POST carried no backtopage, so the core add include
    fell back to the list, which renders the added statement
    without any id link; the POST now carries the backtopage of
    the create form and lands on the card view. The smoke
    requires the bare preadcharges card to answer its year form
    and the submit without a year to come back to it.

51. ImmoCompteur::create() and ImmoProperty::create() return the
    result of their ref update instead of the rowid of the new
    record (ImmoRent returns the createCommon result, ImmoOwner,
    ImmoCost and ImmoReceipt call createCommon straight through).
    The core add include (actions_addupdatedelete.inc.php, 24.0.4
    line 245, 20.0.4 line 204) substitutes the create return into
    the backtopage the create form carries (...?id=__ID__), so
    every form create of a compteur or a property redirected the
    user to record 1 whatever the new rowid was. Both return
    $this->id now, the way ImmoRent does. The compteur workflow
    of the smoke prints the page text when a step marker is
    missing from now on, so a failing step says what the page
    rendered instead of only what it did not.

52. Eleven card pages read $lineid in their hook parameters
    without ever defining it (building, compteur and compteurcost
    ship the definition commented out, cost, cost detail, both
    cost type, owner type, rent, renter and location never had
    it), so every card render that passes there answers the PHP
    warning "Undefined variable $lineid" and the end-of-run log
    scan of the smoke fails on it. The modulebuilder template of
    24.0.4 reads lineid with GETPOSTINT next to the other GETPOST
    reads; the eleven cards define $lineid the way preadcharges,
    indice, owner, property and receipt already do.

53. The left-menu entries of an existing installation are the rows
    the descriptor of the version it first activated inserted into
    llx_menu: Dolibarr re-runs insert_menus() at every activation
    but never refreshes the old rows (DolibarrModules::insert_menus
    only creates, and delete_menus() runs on no path an upgrade
    takes), so an installation upgraded after case 48 keeps the
    refused entries - the report of this case is the receipt
    submenu, whose "Generate receipts" and "Validate payments"
    entries carry action=createall and action=validaterent on a
    GET and answer 403 under MAIN_SECURITY_CSRF_WITH_TOKEN 3 with
    the exact refusal text of the core (the descriptor at HEAD
    carries neither action, and the validaterent screen is a POST
    button of the receipt list, not a GET target). init() now
    deletes the module menu rows before _init() re-creates them,
    so every activation and upgrade rebuilds the menu from the
    descriptor of the running version.

54. ImmoIndice, ImmoCompteur_Cost and ImmoCost_Detail declare
    isextrafieldmanaged 1, but the module creates no
    llx_ultimateimmo_immoindice_extrafields,
    llx_ultimateimmo_immocompteur_cost_extrafields or
    llx_ultimateimmo_immocost_detail_extrafields table (upstream
    main ships none of the three either), so
    CommonObject::deleteCommon fails every delete of these
    records: the extrafields DELETE of deleteExtraFields answers a
    table-not-found error on both covered versions (24.0.4
    commonobject.class.php around line 11484, 20.0.4 around line
    10594, both gate the call on the flag) and deleteCommon
    returns a negative result, which makes the delete button of
    the indice, compteur cost and cost detail cards a dead end,
    and no list SQL can join the extrafields table the
    modulebuilder template way. The flag tells the truth (0) in
    the three classes now: delete works again, and the objects
    declare as extrafields-managed exactly what the module
    creates, nothing. The REST API of the backlog builds its list
    join on this flag.

55. The two mailing target modules never added their recipients:
    `mailinglist_immobilier_immorenter.modules.php` and
    `mailinglist_immobilier_myobject.modules.php` closed their
    `add_to_target()` with
    `parent::add_to_target($mailing_id, $cibles)`, but the core
    `MailingTargets` class ships `addTargetsToDatabase($mailing_id,
    $cibles)` for that job on both covered versions; the parent
    `add_to_target()` does not exist in 20.0.4 (fatal error) and
    the 24.0.4 compatibility stub answers -1 ("not implemented")
    without writing a single line, so no emailing built from the
    module selectors ever reached its targets. Both files call
    `parent::addTargetsToDatabase()` now, with the cibles shape
    the core writes into `mailing_cibles` (a `lastname` key
    instead of the unread `name`, an `other` value, cast
    strings, and a module `source_type` instead of the
    `dolicloud` template leftover). The same batch fixes
    the remainder-to-pay `price()` call of
    `pdf/pdf_quittance.modules.php`: the author wanted two
    decimals but passed the 2 as `$form` (the HTML formatting
    flag), so the amount printed with the default rounding; the
    call is `price($resteapayer, 0, '', 0, 2)` now.
56. CommonObjectUltimateImmo::showInputField() and showOutputField()
    documented a string return but their special branches
    (Civility, Country, MenuImmoOwnerType) printed the HTML
    directly and fell out of the function with no return
    statement: every caller that concatenates or stores the
    answer instead of printing it right away received null
    (the API and MCP helpers, any future template). The five
    branches return the string now, with the Civility and
    Country values cast. The same static-analysis batch adds
    the missing final `return ''` to the ten `LibStatut()`
    methods (unknown mode or status answered null instead of
    an empty label) and to
    `FormUltimateimmo::getLabelBuiltDate()` on a failed
    query, and drops the `print` before the nine void
    `dol_print_object_info()` calls of the agenda pages
    (function.void and return.missing, 22 baseline entries
    removed in the same commit).

57. The undefined-variable batch (phpstan "might not be defined"
    and "Undefined variable", phan PhanUndeclaredVariable,
    PhanPossiblyUndeclaredVariable and friends) hides several
    real defects beyond page-local initialization:
    - FormUltimateimmo::select_juridique() opened on
      `if (! $rowid) return '';`, an early return always taken
      ($rowid is the parameter), so the juridical-status
      selector never rendered; no caller in the module (grep
      verified), the selector was unreachable dead code.
    - owner/immoowner_list.php built the civility_id column CSS
      through `$align .=` instead of `$cssforfield` (copy-paste
      of the pdf footer idiom): the alignment class was lost.
    - receipt/immoreceipt_card.php confirm_delete_paiement
      fetched $receipt on an undefined variable: the delete of
      a payment from a receipt never worked.
    - modules_ultimateimmo.php passed undefined $socid and
      $courrier to two write_file() calls, assigned an
      undefined $message in bail_vide_pdf_create() and reported
      an undefined $file on the missing-template error instead
      of $nomModele.
    - the fifteen card pages carried a dead
      `if ($action == 'xxx')` formconfirm stub reading $text
      and $form defined nowhere: the stub is removed, not
      fixed.
    - dict.php could run its activate and disable query on an
      undefined $sql, read $obj->entity after the fetch loop
      moved past its object, and built $elementList and
      $sourceList without initialization; its $newid was
      initialized only inside the `$tabrowid[$id]` branch and
      read under the same condition, the last
      PhanPossiblyUndeclaredGlobalVariable occurrence the
      regenerated snapshot still carried once the unused
      $localtax_typeList global was dropped: the init is
      hoisted above the branch now (follow-up commits
      ea302527, 8dddc346 and this one).
    - payment/immopayment_card.php read $confirm,
      $date_echeance and $morehtmlleft undefined on the update,
      validate and banner paths.
    - pdf_bail_vide::defineColumnField() passed an undefined
      $parameters array to executeHooks, the doc copy of
      pdf_quittance accumulated $totalpaye from an unset
      variable (the pdf copy initializes it), and both
      _pagehead copies used $widthrecbox before its first
      assignment.
    - ImmoReceipt::createFromClone kept a dead $objsoc block
      reading a $socid the function never receives, and
      guarded its external-contact copy behind
      property_exists($this, 'socid') although ImmoReceipt
      declares fk_soc only: the copy never ran, the guard
      compares the fk_soc both objects declare now.
    - the receipt card read $receipt->paye in its view buttons
      while $receipt only exists in the edit branch: the answer
      is null, and null == 0 rendered the RegulCharge, DoPayment
      and ClassifyPaid buttons as if every receipt was unpaid;
      the view reads $object->paye now.
    - property/diagnostic.php and property/spread.php call
      $form->editfieldkey(), $form->editfieldval() and
      $form->buttonsSaveCancel() while the pages create $html
      (copy-paste): the inline edit of the owner ref and the
      save row of the spread answered fatal errors on an
      undefined $form; both call $html now, and
      property/immoproperty_compteur.php creates the Form its
      filter row reads.
    - cost_renter.php printed the stale total of the section
      above in every row of the differential table: the row
      total is computed per building now; cost/stats.php reads
      its $total Average on a failed query instead of an
      undefined variable; admin/gmaps.php hoists its $mesg init
      out of the save branch the footer never enters.
    The other reports are genuine page-local reads
    (GETPOST-initialized ids, upload_dir before the id test,
    sortfield of location_card): fixed with the core idioms; no
    reported variable is ever set by a caller, so no
    @phan-var-force hint applies anywhere in this batch.

58. The public interface (`public/index.php`,
    `ajax/publiccounter.php`), confirmed live behind the admin
    switch of `admin/public.php`:
    - the payment-detail total built one stdClass row where
      `->debit` received `$objp3->credit` and `->credit` never
      existed, so the page answered
      "Undefined property: stdClass::$credit" and the Debit
      column showed the credit sum while the Credit column
      stayed empty; both sums now come from their own query
      row, defaulted to 0.0 when the query returns nothing, and
      the balance is credit - debit.
    - every error check read `if ($resql < 0)`, which never
      triggers since `DoliDB::query()` returns false on error:
      SQL failures rendered as empty tables (the same defect
      as case 6); the checks are `!$resql` now, and the renter
      lookup casts its ids and escapes the email instead of
      interpolating raw request values.
    - the `empty($user->id)` branch included the login
      template directly, outside the login context that
      defines its variables: the standard Dolibarr entry
      scripts answer the login page themselves (the dead
      branch is removed, not repaired).
    - the AJAX counter answered anyone although it never read
      ULTIMATEIMMO_ENABLE_PUBLIC_INTERFACE: the gate of the
      public page is added to `ajax/publiccounter.php` too.
    - the smoke whitelisted `public/index.php` while no CI
      activation defined the const, so the page "passed"
      behind its forbidden message; the CI activation script
      defines ULTIMATEIMMO_ENABLE_PUBLIC_INTERFACE now.

59. `receipt/immoreceipt_card.php` read the rent VAT rate as
    `(int) GETPOST("vat_tx")` (5.5 becomes 5): the rate goes
    through `(float) price2num(GETPOST("vat_tx"))` now, the
    idiom of the card. The deeper finding came with the
    phpstan run of the fix: the column itself is INT(11), so
    5.5 could never be stored either; `vat_tx` becomes
    double(24,8) (CREATE and the matching MODIFY of
    `sql/update.sql`), the field type `double` and the
    property a float. The five pages that read ids and years
    with `(int) GETPOST(...)` use `GETPOSTINT(...)` instead
    (payment/immopayment_card.php, receipt/immoreceipt_card.php,
    receipt/payment/card.php, receipt/payment/paiement.php,
    cost/ventil_cost.php). The same phpstan run, now that the
    analysers know DOL_VERSION, evaluates the three
    `(float) DOL_VERSION >= 11` token guards of dict.php and
    dashboard.php as always true (the module requires
    Dolibarr 20 or newer): the dead $_SESSION['newtoken']
    fallbacks are removed.

60. The int-filter GETPOST calls of the explicit-filter batch
    (the 23 live calls of the two previous commits now go
    through the GETPOSTINT wrapper of the core):
    - GETPOST('x', 'int') answers '' for an absent or non
      numeric parameter, GETPOSTINT answers 0, so two
      comparisons change shape: the payment-date check of
      receipt/payment/paiement.php reads
      GETPOSTINT('reyear') <= 0 (a `== ''` test never fires
      on an int), the payment-mode check keeps its empty()
      meaning as !GETPOSTINT('fk_mode_reglement') (the old
      `!GETPOST(...) > 0` chained a boolean into a numeric
      comparison), and the country_id ternaries drop the
      `!= ''` test for the truthiness idiom the four cards
      already use.
    - the CheckTransmitter label of receipt/payment/
      paiement.php never showed its required marker:
      select_types_paiements() with the default format posts
      the numeric c_paiement id, so comparing the posted
      fk_mode_reglement to the code 'CHQ' was always false
      (the core compta/paiement.php compares its own code-
      based paiementcode field); the test resolves the id to
      its code with dol_getIdFromCode() now.

61. The cost types of `ultimateimmo_immocost_type` (the
    fk_cost_type the cost card, the ventilation, the reports
    and the ULTIMATEIMMO_TYPECOST_ADJUST selector read, and
    the dict.php "ImmoCost_Type" tab):
    - sql/data.sql lists eighteen French types but
      _load_tables() only executes the llx_*.sql files, so
      the table stayed empty on every activation: init() now
      seeds it, only when still empty. The types that exist
      in every country are recorded for every country through
      the module lang files (the core dictionary way, with an
      English fallback for a language the module does not
      ship), and a French company receives the ten types tied
      to the French rules (waste tax, land taxes, eviction
      indemnities, co-ownership lines) with their French
      labels, like the diagnostics above.
    - the ventilation of cost/ventil_cost.php never recorded
      the type: its select posts fk_cost_type (the
      showInputField() of the core ignores the passed
      descriptor and reads the object fields) while the
      handler read a typecharge parameter nothing posts, so
      every repartition line carried fk_cost_type 0; the
      handler reads fk_cost_type now.

62. The meter types of `c_ultimateimmo_immocompteur_type`
    (the compteur_type_id every reading of the compteur card
    carries as notnull, the filters of compteur/stats.php and
    compteur/stats_by_year.php, the dict.php "ImmoCompteur_Type"
    tab and the immocompteurtype API): the dictionary table
    stayed empty on activation, so a fresh install could not
    record a reading without creating a type first, and the
    stats_by_year filter, which defaults to the first active
    type, showed nothing. init() seeds the table the same way
    as the cost types, only when still empty: six universal
    types (cold water, hot water, electricity, gas, heating,
    other) with stable refs, recorded through the module lang
    files for every country, with the English fallback for a
    language without a module lang file.

63. The diagnostic codes of the FR seed of
    c_ultimateimmo_diagnostic were French words spelled out
    (AMIANTE, PLOMB, TERMITES, ELEC, ASSAIN) instead of the
    sigles the real estate world uses for the reports; the
    seed records DAPP, CREP, TER, ELE and SPANC now (DPE, GAZ,
    ERP, CARREZ, BRUIT and PISCINE already matched). The code
    column is varchar(8), every new code fits; nothing in the
    module reads the codes, the dict.php "DiagnosticImmo" tab
    only lists them, so an installation seeded with the old
    words keeps them: the guard fills the table only when it
    is still empty.

64. The 1960+ PhanUndeclaredClassMethod of the phan baseline
    were not code defects: .phan/config.php parsed only a slice
    of the Dolibarr core, so TCPDF (typed by the @param TCPDF
    annotations of the five PDF templates and of the
    pdf_ultimate_pagefoot helper, and by the @return TCPDF|TCPDI
    of the core pdf_getInstance), TCPDI and Project (a new
    Project in thirty files) were unknown classes, and every
    $pdf-> and $project-> call of the module became an
    undeclared-class finding of a method that exists in the core
    checkout. The three directories the module actually touches
    are parsed for context now
    (includes/tecnickcom/tcpdf, includes/tcpdi, projet/class);
    the methods they receive were checked against the 24.0.4
    classes first (case-insensitive match for the FPDF-style
    calls, setSourceFile/importPage/useTemplate on TCPDI, the
    method_exists-guarded AliasNbPages on neither, like the core
    templates the core phan baseline accepts). The Dolibarr
    stubs were not needed: the classes are in the core checkout
    the CI already downloads, and the parsed files are the
    authoritative signatures. The baseline was reset to its
    placeholder so the next analyse.yml run snapshots the
    shrunken findings and commits them.

64. The dict.php dictionary page never showed the code column
    of its first five dictionaries: the page is a fork of the
    very old core admin/dict.php and still carried its
    exclusion, both in the title line and the value line, of
    the code field, while the modern core shows the column and
    even filters on it. Its fieldList() carried the same
    fossil: the code field of the create and edit forms was
    an empty cell with no input, so an entry created from the
    page posted no code and the INSERT recorded null although
    the code columns of the five c_ultimateimmo dictionaries
    are NOT NULL. The three exclusions are removed: the list
    shows the code column and the create and edit forms give
    the code the same required text input the other fields
    get.
65. Two follow-ups of the code-column dict.php change and of the
    regenerated phan baseline: the list guards
    `if ($showfield)` of dict.php wrapped code that could never be
    skipped, because $showfield is the constant 1 since the fork
    commented out the getLabelOfField block that could unset it
    (phpstan flags both as always true); the guards and the dead
    assignments are gone. And the regenerated baseline carries 22
    new PhanUndeclaredMethod: the $pdf->AliasNbPages() calls of the
    bail vide and etat paiement templates, guarded by
    method_exists but absent from the TCPDF of the 24.0.4 core
    (FPDF-era API the core pdf_typhon and pdf_storm templates keep
    the same way); the 22 calls carry the
    @phan-suppress-current-line annotation of the core now and the
    three baseline entries are removed. The regenerated baseline is
    the measure of the previous case: PhanUndeclaredClassMethod is
    gone (1960+ occurrences) and 430 lines remain, while the
    argument mismatches went from 70+ to 210+ occurrences, the
    calls the analysers can finally type-check for real.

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


## API and MCP interface (backlog, specification in SPECIFICATION.md)

Recorded 2026-12-02; implementation gated on the green matrix. The
endpoint table, the rights mapping and the MCP registration
contract live in SPECIFICATION.md; the items below are the
implementation steps, each one its own commit:

- [x] Activation: enable the api module in the CI instances and
      seed the API keys (an admin key and a read-only module key;
      the read-only user holds the module level read right only).
- [x] Rewrite `class/api_ultimateimmo.class.php`: drop the dead
      stub routes, declare every route of the endpoint table in
      the one dispatchable class (named `Ultimateimmo`, not
      `UltimateimmoApi`: 20.0.4 dispatches `ucwords()` of the
      URL segment without trying the `Api` suffix), add
      `GET ultimateimmo/authorizations` and the routes map
      (route to right family, crud flag) as the single source of
      truth of the route permissions. The `@url` annotations are
      relative: restler prefixes the class-derived path
      `ultimateimmo/` itself (addAPIClass without an explicit
      resource path and `Defaults::$autoRoutingEnabled` true on
      both covered versions; the convention of every core api
      class, the modulebuilder template and the Dolicar api
      class).
- [x] The fifteen route families carried by one implementation
      helper each, `class/ultimateimmoapi_<object>.class.php`
      (named after `api_*.class.php` so no file of the module
      other than the dispatcher can end up registered: the
      explorer scan of `api_*.class.php` runs on swagger.json
      requests only and would choke on a class with routes it
      cannot dispatch), with get / index / post / put / delete
      on the modulebuilder template (card rights of the table,
      sqlfilters, `_checkValForAPI`, `array_options` with the
      24.0.4 per-key `_checkValExtrafieldsForAPI` when it
      exists, `_cleanObjectDatas`), no `@url` so the helpers are
      reusable in process by the MCP tools.
- [x] The two read-only type routes (immopropertytypes,
      immocompteurtypes), dict family read.
- [x] api smoke (`.ci/scripts/api-smoke.sh`, called by
      `smoke-pages.sh` after the page smoke): `status`, the
      authorizations answer of the admin key, one full CRUD round
      trip through the rental chain (immoowners,
      immopropertytypes, immoproperties, immorenters, immorents,
      immoreceipts), the 403 matrix with the read-only key, 404 on
      a missing id, no PHP error in the answers; the log scans of
      the page smoke read the api requests too. The smoke router
      serves `/api/index.php` and its PATH_INFO routes the way it
      serves the module pages, because the relative
      `../main.inc.php` include of the api entry must resolve
      wherever the server was started from.
- [x] PHPUnit (test/phpunit/UltimateimmoApiTest.php): the route
      matrix of `checkRouteRight()` against both CI users (the
      admin holds every route, the read-only api user exactly the
      family '' reads, writes and deletes refused everywhere,
      crud-less routes refused even for the admin); `_validate`
      refuses a payload without its mandatory fields and answers
      the mandatory part of a complete one; `_checkValForAPI`
      sanitizes a normal field and refuses the protected
      properties from 24 on only (verified against the released
      api.class.php of 20.0.4 to 23.0.4, which pass the value);
      the extrafields probe answers true exactly on the versions
      carrying the method. The file bootstraps itself the way
      htdocs/api/index.php does (restler autoloader, api.class
      and api_access), so the cases run on both matrix versions.
- [x] MCP: `aimcp` in the descriptor hooks, `addMcpTools` in
      `actions_ultimateimmo.class.php`,
      `class/ultimateimmomcptools.class.php` guarded on the core
      `McpTool` class; 24.0.4 job: `ai` module on, the three
      constants and a service user in the activation, then the
      initialize / tools/list / tools/call / 401 asserts of the
      specification; 20.0.4 job: the MCP block is skipped.
- [x] Phase 2 workflow routes (after the CRUD is green):
      `immoreceipts/{id}/validate` (`ImmoReceipt::validate()`),
      `immoreceipts/generate` (createall loop extracted from the
      receipt card into the class first),
      `immopayments/{id}/addtobank` (`addPaymentToBank()`).
- [x] Static analysis: the new files enter phpstan level 10 and
      phan with no baseline addition.

Note: the renter type card checks no permission at all today (an
upstream defect; the API requires the module level rights and is
stricter than the page); the page fix travels as an upstream PR
item when the API lands.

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
13. Dict row action links without token (case 47 above): the
    activate/disable/edit/delete links of dict.php carry no
    token, and Dolibarr 19+ answers 403 to a sensitive GET action
    without one, so disabling or deleting a dictionary row has
    been impossible through the page; the core admin/dict.php
    carries the token on the same links.
12. Rights migration on reactivation (case 32 above): permissions
    declared by a newer version are registered but granted to nobody
    on an installation that activated the module earlier; grant them
    in `init()` to every user holding an older permission of the
    module.

14. Menu and dashboard links on a non-whitelisted GET action
    (case 48 above): "Generate receipts" and "Add all payments"
    and the renter dashboard box answer 403 to a user with
    MAIN_SECURITY_CSRF_WITH_TOKEN at 3; the receipt card must
    default to its generation form and the payment entry must
    carry a parameter the CSRF check never reads.

15. GET action links without token on the card and list pages
    (cases 47 and 48 above): validate, regulcharge and builddoc
    on the receipt card, clone, delete, enable, disable and
    revel_indice on the rent and cost_type cards, and the row
    action links of the list pages; Dolibarr 19+ answers 403
    without a token, and the delete and clone ones write through
    a plain GET.

16. The compteur card create of case 49: the ref of ImmoCompteur
    (notnull, visible 2, no default) made every form create fail on
    ErrorFieldRequired, and the plus buttons of the compteur_type_id
    and property_type_id selectors linked to card pages the module
    has never shipped.

17. The preadcharges stub of case 50: the year form of
    cost/immopreadcharges_card.php posts action=add with no
    handler behind it, and the repartition screen the page
    announces does not exist; the submit lands on an empty
    center for every user, and does on upstream main as well
    (the identical stub).

18. The create return of case 51: ImmoCompteur::create() and
    ImmoProperty::create() return the result of the ref update
    (1) instead of the rowid, so the __ID__ placeholder of the
    create-form backtopage redirects every form create to
    record 1.

19. The undefined $lineid of case 52: eleven card pages read
    $lineid in their hook parameters without defining it, which
    answers a PHP warning on every card render that passes
    there.

20. The menu rows of an upgraded installation (case 53): Dolibarr
    inserts module menus once and never refreshes them on upgrade,
    so the receipt "Generate" (action=createall) and "Validate
    payments" (action=validaterent) entries of the upstream
    descriptor answer 403 to a hardened user forever, even after
    the descriptor is fixed; the module init must rebuild its menu
    rows, and the upstream URLs need the case 48 treatment first.

21. The extrafields flags of case 54: ImmoIndice,
    ImmoCompteur_Cost and ImmoCost_Detail declare
    isextrafieldmanaged 1 while the module creates no matching
    extrafields table, which breaks deleteCommon on every delete
    of these records on any Dolibarr version; upstream main
    carries the same defect.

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
