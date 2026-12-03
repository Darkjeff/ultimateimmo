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
  reason in TODO.md. Regeneration after a batch of fixes: reset
  both baseline files to their `PLACEHOLDER` text and push; the
  next `analyse.yml` run regenerates each baseline from the current
  findings and commits it with the workflow token, which never
  triggers another run. A green branch guarantees the regenerated
  baselines can only shrink: the analysis fails on any finding
  the old baselines did not already cover.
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

Census and details in TODO.md (cases 1 to 54), fed by the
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


## REST API interface (specification recorded 2026-12-02, implementation pending)

The module endpoints are served by the Dolibarr REST API on both
covered versions. The registration needs no descriptor entry:
for a request on `ultimateimmo`, `htdocs/api/index.php` takes the
first URL segment after `/api/index.php/`, resolves it to the
module directory through `getModuleDirForApiClass()`, includes
`class/api_ultimateimmo.class.php` and registers the class named
after the segment (`ucwords()` of it: `Ultimateimmo`; 24.0.4 also
tries the `Api` suffix first, 20.0.4 does not, so the
dispatchable class name is `Ultimateimmo` on both). The explorer
scan that registers every `api_*.class.php` of the enabled
modules runs on the `swagger.json` requests only, so no other
`api_*.class.php` file of the module may exist: a helper named
that way would never be dispatched and would break the explorer
scan with a class it cannot route. The implementation helpers of
the routes are therefore named
`class/ultimateimmoapi_<object>.class.php` and carry no `@url`
annotation: only the dispatchable class registers routes.

Restler maps every `@url` pattern of the registered class with
the class-derived resource path in front (addAPIClass without an
explicit path and `Defaults::$autoRoutingEnabled` true on both
covered versions), so the public paths are
`/api/index.php/ultimateimmo/<route>[/{id}]` and the `@url`
annotations of the dispatcher are relative (`immoowners/{id}`,
not `ultimateimmo/immoowners/{id}`), the convention of every
core api class, of the 24.0.4 modulebuilder template and of the
Dolicar module api class, all verified on the covered sources.

The acting user is `DolibarrApiAccess::$user`, loaded by
the framework from the API key of the request (`DOLAPIKEY` header,
`api_key` parameter or basic authentication) with `loadRights()`
already run, so every endpoint checks that user with `hasRight()`
and never a web session. When the same code runs in process
(integrated MCP tools below), `Ultimateimmo::setActingUser()` and
`getActingUser()` carry the acting user instead.

Every route family follows the modulebuilder template contract
(`htdocs/modulebuilder/template/class/api_mymodule.class.php`):
`get` fetches and answers `_cleanObjectDatas($object)`; `index`
answers a filtered list (sortfield, sortorder, limit, page,
sqlfilters forged through `forgeSQLFromUniversalSearchCriteria`,
properties; the extrafields LEFT JOIN follows
`isextrafieldmanaged`, which case 54 aligns with the tables the
module really creates); `post` writes every field through
`_checkValForAPI`, the extrafields through `array_options` (the
per-key `_checkValExtrafieldsForAPI` of 24.0.4 when the
`Ultimateimmo::hasExtrafieldsApiCheck()` probe answers true,
the extrafields branch of `_checkValForAPI` of 20.0.4 otherwise),
calls `create()` and answers the new id; `put` fetches, rewrites
through `_checkValForAPI`, calls `update()` and answers the cleaned
object; `delete` calls `delete()` once and branches 0 (children
still present, `RestException` 409) against a negative result
(500 with the module error; the modulebuilder template reads the
return twice, which runs the delete twice on success). A refusal
is a `RestException` (403 permission, 404 not found), never a PHP
fatal. `DolibarrApi::_checkAccessToResource()` guards every
instance route the template way; the list routes check the
family right only, because `checkUserAccessToObject()` restricts
an internal user without the societe client voir right on
`fk_soc` columns the module tables do not carry.

`class/api_ultimateimmo.class.php` is rewritten for this: the file
at the fork base is a dead stub (it checks an `immorenter` right
family the descriptor never declares, `_validate()` reads the
undefined `ImmoRenterApi::$FIELDS`, and its list SQL joins
`fk_stcomm` and `societe_commerciaux` columns that do not exist on
`llx_ultimateimmo_immorenter`), so none of its routes ever
answered. The new dispatcher declares every route itself and
delegates the work of each family to its helper; the routes map
of the dispatcher (route to right family, crud flag) is the
single source of truth the wrappers, the helpers and the
authorizations answer all read.

Endpoint table (paths relative to `/api/index.php/ultimateimmo/`;
the permission is the right the corresponding card page checks
today, so the API never allows what the user interface refuses;
module level means the `ultimateimmo` read / write / delete
rights; CRUD means GET {id}, GET /, POST /, PUT {id}, DELETE {id};
each bullet names the helper file that carries the code):

- `immoowners` (`ultimateimmoapi_immoowner.class.php`), module
  level, CRUD.
- `immoproperties`
  (`ultimateimmoapi_immoproperty.class.php`), `property` family,
  CRUD.
- `immobuildings`
  (`ultimateimmoapi_immobuilding.class.php`), `immobuilding`
  family, CRUD.
- `immorenters` (`ultimateimmoapi_immorenter.class.php`), module
  level, CRUD.
- `immorents` (`ultimateimmoapi_immorent.class.php`), `rent`
  family, CRUD.
- `immoreceipts`
  (`ultimateimmoapi_immoreceipt.class.php`), module level, CRUD,
  plus the phase 2 workflow routes below.
- `immopayments`
  (`ultimateimmoapi_immopayment.class.php`), module level, CRUD,
  plus phase 2.
- `immocosts` (`ultimateimmoapi_immocost.class.php`), module
  level, CRUD.
- `immocostdetails`
  (`ultimateimmoapi_immocostdetail.class.php`), module level,
  CRUD.
- `immocosttypes`
  (`ultimateimmoapi_immocosttype.class.php`), module level, CRUD.
- `immocompteurs`
  (`ultimateimmoapi_immocompteur.class.php`), `immocompteur`
  family, CRUD.
- `immocompteurcosts`
  (`ultimateimmoapi_immocompteurcost.class.php`), `immocompteur`
  family, CRUD.
- `immoindices`
  (`ultimateimmoapi_immoindice.class.php`), `immoindice` family,
  CRUD.
- `immoownertypes`
  (`ultimateimmoapi_immoownertype.class.php`), module level (what
  the owner type card checks), CRUD.
- `immorentertypes`
  (`ultimateimmoapi_immorentertype.class.php`), module level,
  CRUD. The renter type card checks no permission at all (an
  upstream defect, see the backlog); the API is stricter than
  the page today.
- `authorizations`: `GET ultimateimmo/authorizations`, the
  authorizations answer below.

Read-only reference types (dictionary tables written through the
dictionary page, whose delete link is guarded by `$user->admin`;
the writes stay on that page):

- `immopropertytypes`
  (`ultimateimmoapi_immopropertytype.class.php`): `GET /` and
  `GET {id}` only, `dict` family read (table
  `c_ultimateimmo_immoproperty_type`).
- `immocompteurtypes`
  (`ultimateimmoapi_immocompteurtype.class.php`): `GET /` and
  `GET {id}` only, `dict` family read (dictionary table of the
  compteur types).

Phase 2, once the CRUD is green:

- `POST immoreceipts/{id}/validate`: wraps `ImmoReceipt::validate()`,
  module level write.
- `POST immopayments/{id}/addtobank`: wraps
  `ImmoPayment::addPaymentToBank()` with the bank account id,
  module level write.
- `POST immoreceipts/generate`: the receipt generation of the card
  once its createall loop is extracted from the card into the
  class; module level write.

Document upload and download stay on the core `api_documents`
class, which knows no ultimateimmo `modulepart`; adding one is a
phase 2 candidate.

The authorizations endpoint, `GET ultimateimmo/authorizations`,
answers for the user of the API key the complete authorization
picture of the module:

- `user`: id, login, admin flag and socid of the acting user;
- `rights`: every permission row of the module in `llx_rights_def`
  (the module level read / write / delete and the read / write /
  delete of each family renter, rent, owner, property, receipt,
  payment, cost, cost_type, immocompteur, dict, immobuilding,
  immoindice, immocost), each evaluated with `hasRight()`: module
  level rows as `hasRight('ultimateimmo', 'read')` and family
  rows as `hasRight('ultimateimmo', 'renter', 'read')`;
- `routes`: one entry per route of the endpoint list above with
  the methods the user may call, derived from the same rights map
  the api classes check (one source of truth).

Answer shape:

```json
{
  "user": { "id": 1, "login": "admin", "admin": true, "socid": 0 },
  "module": "ultimateimmo",
  "rights": {
    "ultimateimmo": { "read": true, "write": true, "delete": true },
    "owner": { "read": true, "write": true, "delete": true }
  },
  "routes": [
    { "route": "immoowners", "GET": true, "POST": true, "PUT": true, "DELETE": true },
    { "route": "immopropertytypes", "GET": true, "POST": false, "PUT": false, "DELETE": false }
  ]
}
```

Access requires the module level read right; anything else answers
403. No core equivalent exists (`GET status` returns the Dolibarr
version and environment only), so this route is genuinely new.

CI of the implementation (backlog in TODO.md): the activation
enables the api module and seeds the API keys (an admin key and a
read-only module key); the api smoke calls `status`, the
authorizations route, one create/get/put/delete round trip per
rights family on `immorenters`, `immorents` and `immoreceipts` at
minimum, asserts 403 for the read-only key on POST and DELETE, 404
on a missing id, and that no answer and no server log line carries
a PHP error. The api smoke runs on both versions, the MCP block on
24.0.4 only.


## Integrated MCP server (specification recorded 2026-12-02, implemented)

Dolibarr ships an experimental MCP server in the core `ai` module
since 24.0.4 (`htdocs/ai/server/mcp_server.php`, JSON-RPC 2.0 over
the protocol revision of 2025-11-25). The server answers only when
the `ai` module is enabled and `AI_MCP_ENABLED` is set,
authenticates against `AI_MCP_API_KEY` (X-API-Key or Authorization
Bearer header, `api_key` in the query string as a documented last
resort), runs every request as the service user `AI_MCP_USER_ID`
with the rights of that user only, writes every `tools/call` to
`llx_ai_request_log`, and shows the client only the tools of the
`AI_MCP_SERVER_ALLOWED_TOOLS` allow-list (empty value: everything,
`NONE`: nothing). On 20.0.4 the `ai` module has no server, so the
module registration below stays inert there and the CI asserts it
on 24.0.4 only.

Module registration, verified in the 24.0.4 handler
(`htdocs/ai/class/mcp.class.php`): the tool handler initializes the
hook context `aimcp` and executes `addMcpTools`; every entry of the
hook result array must be an array of `McpTool` instances
(`htdocs/ai/class/mcptool.class.php`: abstract `getDefinitions()`
and `execute()`, optional `getCategories()` and `isSystem()`). The
module therefore:

- declares `aimcp` in the hooks data of `module_parts` of the
  descriptor, so the hook loader picks
  `class/actions_ultimateimmo.class.php` up for the context;
- answers in `ActionsUltimateimmo::addMcpTools` with
  `$this->results = array(array(new UltimateimmoMcpTools($db,
  $user, $conf)))`;
- ships `class/ultimateimmomcptools.class.php`, loaded only when
  the core `McpTool` class exists (Dolibarr 24.0 and newer).

The tools call the module api classes in process (the same code as
the REST routes, no HTTP self-call) and apply the rights of the
endpoint table to the service user:

- `ultimateimmo_authorizations`: the authorizations answer of the
  previous section, computed for the service user;
- for each of the fifteen CRUD objects, `<object>` being the route
  name of the endpoint list (immoowners, immoproperties,
  immobuildings, immorenters, immorents, immoreceipts,
  immopayments, immocosts, immocostdetails, immocosttypes,
  immocompteurs, immocompteurcosts, immoindices, immoownertypes,
  immorentertypes): `ultimateimmo_<object>_search` (list, read
  right), `ultimateimmo_<object>_get` (one record, read right),
  `ultimateimmo_<object>_save` (create without id, update with id,
  write right) and `ultimateimmo_<object>_delete` (delete right).

Every tool name carries the `ultimateimmo_` prefix because the
handler skips a registration on a name conflict, and every tool
refuses the operation when the service user lacks the matching
right, the same way the REST route does.

The answers of the tools are arrays, the return type the core
handler enforces (`McpHandler::executeTool()` is typed `array`, so a
scalar or object answer of a tool becomes a TypeError the protocol
answers as a generic internal error): a create answers the id of
the new record under the `id` key, a read answers the public fields
of the record (the shape `_cleanObjectDatas()` leaves, which
carries no `error` property the protocol layer would read as a
refusal), a delete answers the success block of the route, and a
refusal answers an array with an `error` key, which the protocol
layer turns into the JSON-RPC error of the request.

CI of the implementation: the 24.0.4 job enables the `ai` module
and sets `AI_MCP_ENABLED`, `AI_MCP_API_KEY` and `AI_MCP_USER_ID` in
the activation step, then the smoke calls `mcp_server.php` with
the X-API-Key header: `initialize`, `tools/list` must contain
`ultimateimmo_authorizations` and the tools of at least one object
family, `tools/call` on `ultimateimmo_authorizations` must answer
the route matrix of the service user, and a request without the
key must answer 401.

A dedicated activation gate (`.ci/scripts/mcp-smoke.sh`, a workflow
step right after the activation) proves the server is properly
activated with the minimum number of calls, three: a `ping` without
the key (401 proves the endpoint exists and is gated; 404 is the
release without the `ai` module and ends the gate as a pass), one
`initialize` with the key (the protocol answers and the server
identifies itself as `Dolibarr MCP Server`) and one `tools/list`
with the key (the handler lists its tools and the `aimcp` hook
registered the `ultimateimmo_` tools of the module). The gates of
`mcp_server.php` make the three answers name a broken activation on
their own: 503 `MCP Server Disabled` when the module or
`AI_MCP_ENABLED` is missing, 503 `MCP Server Misconfigured` when
`AI_MCP_USER_ID` is unset, 500 when the service user does not
exist, 401 when the key does not match. The full round trip of the
tools stays in the api smoke.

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

- 2026-12-02: REST API and MCP interface specification recorded
  (the endpoint table per object with the card-derived rights
  mapping, the `ultimateimmo/authorizations` route for the current
  API user, the registration contract of the integrated MCP
  server of the 24.0.4 `ai` module through the `aimcp` hook, and
  the implementation backlog in TODO.md; nothing implemented yet,
  the backlog is gated on the green matrix).

- 2026-12-02: the compteur workflow of the smoke failed its add
  on ErrorFieldRequired ImmoCompteurDateStatement although the
  POST carried the day/month/year parts: core gates every field
  of the add include on GETPOSTISSET(fieldname), and the jquery
  calendar posts a text input named after the date field next to
  its hidden parts, so a POST without that text input skips the
  date and the insert answers the mandatory error; the smoke
  POSTs now carry the input like a browser does.

- 2026-12-02: case 52 recorded: eleven card pages read $lineid
  in their hook parameters without defining it, so every card
  render that passes there answers the PHP warning "Undefined
  variable $lineid" and the end-of-run log scan of the smoke
  fails on it; the eleven cards define it now, the way the five
  cards that already did and the modulebuilder template do.

- 2026-12-02: case 53 recorded: the left-menu entries of an
  installation activated before case 48 are never refreshed by
  Dolibarr on upgrade, so the old receipt "Generate"
  (action=createall) and "Validate payments" (action=validaterent)
  GET entries answer 403 to a hardened user; init() deletes the
  module menu rows before _init() re-creates them now, so every
  activation and upgrade rebuilds the menu from the descriptor of
  the running version.

- 2026-12-02: API implementation started on the green matrix. The
  activation now enables the api module and seeds the two keys of
  the specification on the CI instances: the admin key on the CI
  user and the key of the read-only integration user
  (ultimateimmoapi), which receives the default rights of a new
  user with every ultimateimmo row replaced by the module level
  read right alone.

- 2026-12-02: case 54 recorded: ImmoIndice, ImmoCompteur_Cost and
  ImmoCost_Detail declare isextrafieldmanaged 1 but the module
  creates no matching extrafields table (upstream main neither),
  so deleteCommon fails every delete of these records on the
  deleteExtraFields step of both covered versions and no list can
  join the table; the three flags tell the truth (0) now, which
  the REST API list join of the backlog builds on.

- 2026-12-02: REST API routes implemented (dispatcher and
  helpers). The dispatch facts of the interface section were
  re-verified against the covered sources before writing the
  code: `htdocs/api/index.php` registers `ucwords()` of the first
  URL segment for module requests (the `Api` suffix retry exists
  on 24.0.4 only, so the dispatchable class is `Ultimateimmo`
  on both versions) and restler prefixes the class-derived
  resource path `ultimateimmo/` to every `@url` pattern, so the
  dispatcher annotations are relative. `api_ultimateimmo.class.php`
  now declares the eighteen routes of the endpoint table and
  delegates each family to its `ultimateimmoapi_*.class.php`
  helper; the routes map of the dispatcher is the single source
  of truth of the permissions, and `authorizations` answers from
  it.

- 2026-12-02: api smoke implemented (`.ci/scripts/api-smoke.sh`,
  called by the page smoke after the compteur workflow). The smoke
  router now serves `/api/index.php` and its PATH_INFO routes the
  way it serves the module pages, with the server variables a
  front controller of Apache sets, because the api entry includes
  `../main.inc.php` relatively and must resolve wherever the
  built-in server was started from. The smoke asserts the core
  `status` (200 with the admin key, 401 without any key), the
  authorizations answer of both keys, a full CRUD round trip
  through the rental chain with the fields of the functional
  rental test (owner, property type from the dictionary data,
  property, renter, rent, receipt, then the deletes walking the
  chain back up), 404 on a missing id, and the refusal matrix of
  the read-only key (list 200, writes 403).

- 2026-12-02: phpstan red on the first api commit, function.
  alreadyNarrowedType: the runtime probe of the Dolibarr 24
  extrafields check, method_exists($this, '_checkValExtrafields
  ForAPI'), is statically always true against the 24.0.4 analysis
  target, where the method exists. The probe goes through a
  variable now, which keeps the 20 branch alive at runtime and
  gives the analysis nothing to fold.
- 2026-12-02: the variable probe folds as well: phpstan follows
  the literal string assignment and still reports
  function.alreadyNarrowedType on every helper. The probe moves
  to `Ultimateimmo::hasExtrafieldsApiCheck($api)`, whose object
  typed parameter gives the analysis nothing to fold, and the 15
  api helper classes call it instead of the in-class
  method_exists().
- 2026-12-02: the api smoke of the previous entry never ran:
  `.ci/scripts/api-smoke.sh` is committed mode 100644 without an
  interpreter line, and the page smoke called it directly, so the
  call died on Permission denied without any ERROR line and only
  set the failure flag (the tail of the log looked green). The
  call goes through `bash` now, the way test.yml calls
  smoke-pages.sh itself, which needs no executable bit.
- 2026-12-02: first phan run on the api backend, two findings.
  The User class of the core was not in the parsed context of
  .phan/config.php, so every `getActingUser()->login` of the 403
  messages was PhanUndeclaredClassProperty; the
  `dolibarr/htdocs/user/class` directory joins the context dirs
  (User extends CommonObject, which the context already parses).
  And the module update() signatures declare `bool $notrigger`
  while the helpers passed 0: they pass false now, which matches
  the declared type and behaves the same at runtime.
- 2026-12-02: PHPUnit cases of the api backend
  (test/phpunit/UltimateimmoApiTest.php, the workflow runs every
  test/phpunit file with one process per file): the
  `checkRouteRight()` matrix against both CI users, the
  mandatory-field `_validate` guard of the immocompteurs helper,
  the `_checkValForAPI` sanitizing and protected-property refusal
  (asserted from 24 on only: verified against the released
  api.class.php of 20.0.4 to 23.0.4, which pass the value), and
  the extrafields probe. The file bootstraps itself the way
  htdocs/api/index.php does, so the cases run on both matrix
  versions.
- 2026-12-02: the User class directory of the phan context (previous
  entry) also lets phan read the five module skeletons of scripts/:
  User::fetch('') passes a string where the core method declares an
  int, and User::getrights() is deprecated in favour of loadRights().
  The skeletons now load the admin the way the current core scripts
  do: fetch(0, 'admin') then loadRights().
- 2026-12-02: the rights layer answers the raw value of loadRights,
  an integer 1 or 0 on every released Dolibarr, so
  checkRouteRight() fed ints where both test layers compare
  strictly (PHPUnit assertTrue, assertFalse and assertSame) and
  the smoke expects the JSON booleans of the authorizations
  answer. hasFamilyRight() casts to bool now: it is the single
  source under the route map, the route wrappers and both test
  layers. The dispatcher constructor also carried a @url GET /
  annotation no core api class uses; restler would expose the
  constructor as the GET ultimateimmo/ route, so it is gone. The
  api smoke prints the first bytes of a wrong answer inside its
  ERROR line (the page smoke surfaces only the ERROR lines as
  annotations, a body printed on its own line never reached them),
  and test.yml logs the phpunit output and surfaces its failures
  the same way: the phpunit step had no annotation surfacing, its
  failures were blind.
- 2026-12-02: the PHPUnit failures were the bootstrap: PHPUnit
  includes a test file from a method of its own, so the file scope
  is a function scope and master.inc.php wrote $conf, $db, $langs
  and $user into local variables of the loader; dol_include_once
  then read a null $conf and never loaded the api classes. The
  file binds the four globals by hand before the master include
  now, the pattern of every core test/phpunit file, and the class
  carries @backupGlobals disabled. The phan surfacing reads its
  log tail, so its findings arrive in batches of ten: the remaining
  five module skeletons of scripts/ (immocost, immocost_detail,
  immocost_type, immoowner, immopayment) carry the same fetch('')
  and getrights() calls and are fixed the same way as the first
  five.
- 2026-12-02: the phan batch behind the scripts is the modulebuilder
  protection block: the User class carries socid, not societe_id, so
  every live `$user->societe_id` of the pages answered null and the
  external-user guard never fired. The 22 live sites read
  $user->socid now (the commented template lines stay as they are),
  and the boxes cache file name does too; the boxes class also gets
  the copyright header of every file we touch. The api smoke takes
  a window of the server log around each failed request: an empty
  answer with a 500 is a PHP fatal, the fatal lives in the server
  log, and the final log scan of the page smoke only reads the
  lines carrying a module path, so a fatal raised in a core or
  restler file never reached the annotations.
- 2026-12-02: the server log window named the api 500: restler
  builds a model of every class named by a @param or @return of the
  public and protected methods of a registered api class, and
  Routes::getTypeAndModel instantiates the class with no constructor
  argument as soon as one of its public properties has no doc
  comment. The dispatcher carried `@param User $user` and
  `@return User` on the public static acting user accessors, so
  registering Ultimateimmo built a model of the core User and died
  on `new User()`, an uncaught ArgumentCountError that leaves the
  answer body empty; every module request registers the class before
  the authentication, which is why even the call without a key
  answered 500 while the anonymous core status route worked.
  CommentParser turns a union type into an array and Scope::resolve
  ignores non strings, so both annotations read `User|null` now.
  renter/location_card.php held the live pair `if ($user->socid >
  0) access_forbidden();` and `if ($user->socid > 0) $socid =
  $user->socid;`: the forbid stops the call and leaves the scoping
  dead, so the page follows the protection of the other cards
  (commented forbid, live scoping, restrictedArea).
  receipt/payment/card.php kept the last live `$user->societe_id`
  of the module and reads $user->socid like the rest. The api smoke
  log window also carries the stack frames of a fatal now.
- 2026-12-02: the api round trip kept two failures. The PUT calls of
  the smoke send no method: curl answers POST for a body, so restler
  saw POST immorenters/{id}, a route no class declares, and the 404
  at the route stage was the mistake of the smoke, not of the routes;
  both calls carry -X PUT now. The missing ids answered 200 with an
  empty object instead: the module fetch methods report a row that
  does not exist as -1 (fetchCommon treats the missing row of its
  query as an error), and the truthiness check of the template read
  the negative value as a success, so the get, put and delete of the
  17 helpers compare the fetch answer against 0 now and throw the
  404 their docblocks announce, and a PHPUnit case guards the get of
  a missing id.
- 2026-12-02: the "Enforce Dolibarr max PHP version" step answered
  OK for PHP 8.3 against a Dolibarr 20.0.4 maximum of 8.2: exit()
  uses only an int as the process status, version_compare answers a
  bool, so the comparison was printed and swallowed and the step
  always took the OK branch. The check casts its answer by hand now
  and tells the truth about the combination the matrix pins: 8.3
  exceeds the maximum the 20.0.4 check.php documents, at the warning
  level there (the install proceeds), which is the state of an
  Ubuntu 24.04 user the 20.0.4 job tests on purpose, so the step
  reports a warning annotation instead of a pass it did not earn;
  the 24.0.4 job stays under its 8.5 maximum and answers OK.
- 2026-12-02: the 404 PHPUnit case of the previous entry crashed on
  both versions: DolibarrApi::_checkAccessToResource reads the user
  of DolibarrApiAccess, which the REST api fills during the
  authentication and which stays null in a CLI test, and
  checkUserAccessToObject calls hasRight on that null. The test sets
  the api access user by hand now, the same way the authentication
  does, and the case runs the exact code path the api smoke walks.

- 2026-12-02: MCP integration implemented (Dolibarr 24 and newer).
  The registration contract of the integrated MCP server section
  is code now: 'aimcp' joins the hooks data of the descriptor,
  ActionsUltimateimmo::addMcpTools registers one
  UltimateimmoMcpTools instance behind the class_exists('McpTool')
  guard (a release without the ai module never runs the context
  nor loads the class), and
  class/ultimateimmomcptools.class.php answers 61 tools: the
  authorizations tool plus the search, get, save and delete tool
  of the fifteen crud route families, every tool calling the api
  helper of its route in process and applying the routes map of
  the dispatcher to the MCP service user (the helpers read
  DolibarrApiAccess::$user through their instance checks, so the
  tools point both the api access user and the acting user at the
  service user before the first call). The activation enables the
  ai module and seeds AI_MCP_ENABLED, AI_MCP_API_KEY
  (ci-ultimateimmo-mcp-key) and AI_MCP_USER_ID (user 1) on the
  releases carrying core/modules/modAi.class.php only; the api
  smoke probes mcp_server.php, skips its MCP block on a 404
  answer (20.0.4) and otherwise asserts initialize, the tools of
  the routes map in tools/list, the authorizations tools/call,
  one save/get/delete round trip through the immoowners tools, the
  JSON-RPC error of the read of the deleted record and the 401 of
  a keyless request. A PHPUnit case walks the same answers in
  process and skips itself on the releases without the McpTool
  class. phpstan and phan scan htdocs/ai for the new class, no
  baseline addition.

- 2026-12-02: the enabled Dolibarr file log (the
  activate-module.php SYSLOG_HANDLERS fix: 'mod_syslog_file', not
  'modSyslogFile', a wrong identifier that never wrote a line, so
  every earlier log scan was silently dead) exposed the page SQL
  defects of the module: the index page read
  fk_immoowner_type (the column is fk_owner_type) and carried two
  member-module leftovers (the subscription end date and the
  c.notice of a joined immoowner, replaced by the receipts of the
  years), the bilan pages glued ') UNION (' without a space and
  concatenated the uncast page id into their SQL, and the payment
  card did the same twice. All fixed with int casts.

- 2026-12-02: MCP save -32000 root cause recorded: the tools
  returned the raw answers of the api helpers (an int on a create,
  the cleaned record object on a read) while the core
  McpHandler::executeTool() is typed array, so PHP answered a
  TypeError the protocol layer reports as a generic internal
  error. The tools answer arrays now (the new id under the 'id'
  key, the record fields on a read, the success block of the
  route on a delete; _cleanObjectDatas() leaves no 'error'
  property the protocol layer would read as a refusal), and the
  PHPUnit round trip and the api smoke assert the array shapes.

- 2026-12-02: MCP server activation gate added
  (.ci/scripts/mcp-smoke.sh, a workflow step right after the
  activation, own built-in server on port 8081): three calls
  decide whether the integrated MCP server of the core is properly
  activated, the probe without the key (401, or the 404 skip of a
  release without the ai module), one initialize (the server
  identity) and one tools/list (at least one tool, at least one
  ultimateimmo tool). The gates of mcp_server.php name a broken
  constant themselves: 503 MCP Server Disabled (module or
  AI_MCP_ENABLED), 503 Misconfigured (AI_MCP_USER_ID unset), 500
  (service user missing), 401 (AI_MCP_API_KEY mismatch). The full
  tool round trip stays in the api smoke; the gate server log
  rides the job artifact.

- 2026-12-02: analysis baselines regenerated after the fix batch
  (the procedure is in the CI section). Both baseline files were
  reset to their placeholders, and the phan step accepts one now,
  the way the phpstan step always has; the analyse workflow
  snapshot the current findings and committed them with the
  workflow token: phpstan-baseline.neon went from 1741 to 1486
  message entries (10470 to 8940 lines), .phan/baseline.txt from
  1093 to 829 lines, which is the measure of the stale entries
  the fix batch lifted.

- 2026-12-02: the phpstan categories of the regenerated
  baseline were fixed at the source and dropped from the
  baseline (404 entries, 1486 to 1082 message blocks, 8940
  to 6493 lines): the 15 wrong-case calls (header,
  llxHeader, ultimateimmoAdminPrepareHead), the 48
  month/day/year feeds of the page dol_mktime calls now cast
  to int (core GETPOST returns string|array), 129 phpdoc
  parse errors (the "@return int <0 if KO" descriptions now
  start with the word Return the way the core writes them,
  the invalid array() and "$x type" tag forms are repaired),
  134 missing return types, 73 untyped parameters, 4 stale
  @param tags and the one unresolvable dol_sort_array return
  (kept behind an identifier ignore, the generic template
  of the core signature does not resolve in the module
  analysis). Side fixes: fetch_by_loyer returns its success
  1 now instead of a stray statement, and the ten files of
  the batch that lacked the copyright line carry it.

- 2026-12-02: the typed phpdoc exposed real defects the
  broken tags used to hide, fixed in the same batch: the
  custom fetchCommon() of ImmoOwner, ImmoPayment,
  ImmoReceipt and ImmoRent returned false under a declared
  int (now 0), the hook methods getElementProperties() and
  addToLandingPageList() fell off the end (now return 0,
  the core casts hook answers to int so null was 0
  already), the bail_vide action of the rent card called
  bail_vide_pdf_create with the arguments in the wrong
  order (now the ultimateimmo_pdf_create pattern with an
  int cast, like the receipt card), and the pdf modules
  and the ventil page cast the ids they pass to the
  typed fetch helpers.

- 2026-12-02: two leftovers of the repaired phpdoc and the
  first phan run after the baseline work: the five pdf
  modules declared $phpmin as a bare array, which is not
  covariant with the array{int, int} of
  CommonDocGenerator::$phpmin (typed array{int, int} now),
  and ImmoPayment::fetch_by_loyer kept a free() call after
  a both-branches-return if/else, an unreachable statement
  (the free moved inside each branch); the phan step, which
  needs phpstan and so ran for the first time, flagged the
  echo of the void selectYearImmoCost helper, now a plain
  statement like its contract says. All six checks green.

- 2026-12-02: a second phpstan category batch was fixed
  at the source and dropped from the baseline (170
  entries, 1082 to 912 message blocks, 6493 to 5473
  lines): the 15 wrong-case class references
  (ImmoBuilding, ImmoPayment, ImmoProperty,
  ImmoReceipt and the line classes behind the
  wrong case), the 120 bare array tags now carrying
  key and value types (array<string, mixed> for the
  filter and hook parameter arrays,
  array<int|string, mixed> elsewhere, the pdf
  $format matching the array{0: float, 1: float}
  of the core generator), the 12 misplaced @var
  docblocks above commented-out properties (61 dead
  blocks removed), the missing property
  declarations the pdf and numbering modules
  referenced, the InfoBox::InfoBox double-scope
  typo of the box order save, and the 6 unknown
  functions: top_httphead and top_htmlhead joined
  .ci/dolibarr-runtime.php with the signatures
  copied from the 24.0 main.inc.php, the
  chargefourn builddoc action and its GenererPDF
  button went away (chargefourn_pdf_create never
  existed anywhere, the button always fataled),
  and the gestionparc vis link endpoint
  ajax/ajax_get_vis_link_datas.php was deleted (a
  leftover that calls classes the module does not
  ship). Defects the fixes exposed: getNextValue
  read $this->db where only the global $db
  exists, and the juridique list of the form
  helper now stops on a failed row fetch instead
  of feeding false to dol_sort_array.

- 2026-12-02: the second batch tripped the covariance
  rules its own typed phpdoc activated, fixed in an
  iteration on top of it: the $fields @var of the 18
  business classes now repeats the exact
  CommonObject field shape (the previous
  array<string, mixed> was not covariant with the
  closed core shape), and 16 field definition
  literals conformed to it ('noteditable' and
  'isameasure' lose their string '1', one
  'notnull' 20 becomes 1); the box head and
  contents phpdoc stays a bare array because the
  core ModeleBoxes property shape omits the
  subpicto and subclass keys the box writes (the
  showBox parameter shape of the core includes
  them, no type satisfies both); saveboxorder
  became static like the core InfoBox method it
  mirrors, with int casts on the userid argument
  at both call sites; the border_style @var of
  the three pdf modules carries its key and
  value types; the second immobuilding case of
  the building list matches the class name; and
  the dol_sort_array ignore of the form helper
  extended to argument.unresolvableType, the
  Object|false phpdoc of the core DoliDB
  fetch_object keeps the array unresolvable for
  the core generic.

- 2026-12-02: the box head and contents properties ended
  up following the core pattern instead of a local
  type: no redeclaration at all in box_immorenter,
  the inherited ModeleBoxes shapes carry the value
  types (the core boxes write their extra subpicto
  and subclass keys on the inherited shape at
  level 10, box_bookmarks and box_external_rss are
  the precedent), and the head literal feeds 0 to
  the graph key the core shape types int<0,1>
  (false and 0 are both falsy for the reader).

- 2026-12-02: the 61 docblocks above the commented-out
  line-table properties of the 12 business classes, which
  the varTag.misplaced fix had removed, are back above
  their properties with the tag marker neutralized: the
  leading @ of the @var lines is a ~ now, so phpstan no
  longer parses them (no tag, no misplaced-tag finding)
  while the documentation of the commented-out subtable
  shape stays readable in the sources.

- 2026-12-02: the property phpstan batch fixed the three
  largest remaining categories at the source and pruned the
  matching baseline entries (912 to 546 blocks, 5473 to 3277
  lines). missingType.property (219): every previously untyped
  public property of the business classes, the boxes base
  class and the numbering model now carries a @var docblock
  (about 160 declarations), following the types of the core
  modulebuilder template and CommonObject parents; the three
  ImmoOwnerLine sample line comments became real docblocks;
  the Line classes ImmoreceiptLine, ImmopropertyLine and
  ImmoPaymentLine now extend CommonObjectLine with a db
  constructor so their $lines arrays satisfy the parent type.
  property.phpDocType (104): the extrafields and multicompany
  flags follow the core parent types int<0,1> and
  int<0,1>|string|null, date_creation and date_validation
  follow the integer|''|null covariance of CommonObject (the
  dead GETPOST assignments of the receipt card removed), the
  mailing target modules declare $enabled as the core
  isModEnabled() string convention, and the 25 stale entries
  (18 $fields, 5 $format, 2 box head/contents) were pruned
  without code change. assign.propertyType (43): the pdf
  quittance column widths became float literals and the photo
  padding array floats (the shape check rejects int where the
  core CommonDocGenerator shape types float), the module
  descriptor $const entries became complete literals and the
  dictionaries tabcond entries (bool) casts with a tabhelp key
  added, the (int)/(string) casts added at the GETPOST, trim
  and $this->id feeds of the card and payment pages, and the
  computed receipt, rent and regularisation amounts now go
  through price2num() so the string amount properties receive
  strings; ImmoReceipt::$paye stays int|string because the
  card views reuse it to carry the translated status label.

- 2026-12-02: the property typing tripped the phpstan
  constructs the old mixed properties had allowed. Fixed
  at the source: the ImmoPayment create() clean block now
  assigns its non-nullable columns directly with (string)
  and (int) casts instead of isset() guards (the nullable
  note_public, fk_account and fk_user_* columns keep their
  guards), ImmoPayment::$fk_owner is int|null because the
  INSERT tests isset() to emit the NULL literal, the
  status properties of ImmoOwner, ImmoProperty, ImmoReceipt
  and ImmoRenter follow the nullable reality of the tooltip
  and permission guards as int|null with an (int) cast at
  the four LibStatut() calls, ImmoPaymentLine::$date_payment
  is int|string to match its empty-string default,
  ImmopropertyLine follows the core types on country_id
  (int) and drops the string default of tms, the payment
  card rounds its string amount after a (float) cast, and
  the ten newly unmatched baseline entries are pruned
  (546 to 536 blocks, 3277 to 3218 lines).

- 2026-12-02: the float property typing of the pdf models
  tripped the int margins of the module pagefoot helper:
  pdf_ultimate_pagefoot now declares $marge_basse,
  $marge_gauche and $page_hauteur as float like the core
  pdf_pagefoot signature, which the three callers feed
  float page metrics; and ImmoRenter_Type::$renters is
  string|array<mixed> because listRentersForRenterType
  stores its renter cache in the property the varchar
  field tag used to type as a plain string.

- 2026-12-02: the float margins flow through the returns:
  pdf_ultimate_pagefoot and the _pagefoot wrappers of the
  three calling pdf models type the footer height float
  (the callers ignore the value, no site passes it on).

- 2026-12-02: the typed properties tripped phan, which the
  workflow surfaces only twelve log lines at a time so the
  same patterns were fixed everywhere at once: the fk_soc
  feeds of the OtherRents link urlencode are (string) casts
  in the rent card, agenda and note pages, the string price
  fields enter their arithmetic as (float) casts (the rent
  index regulation, the receipt remainder rows of the
  payment page, the estimated counter cost of the receipt
  card), and the fk_property, fk_renter and fk_rent feeds of
  the immopayment INSERT escape are (string) casts like the
  interface signature wants.

- 2026-12-02: the document page of the rent card carries
  the same OtherRents link as its agenda and note siblings,
  its fk_soc urlencode feed is a (string) cast too (the
  phan tail surfaced it one finding after the others).

- 2026-12-02: analysis baselines regenerated after the
  property batch and the phan follow-up casts (the procedure
  is in the CI section): both baseline files were reset to
  their placeholders so the analyse workflow snapshots the
  current findings and commits them with the workflow token.
  The baselines left to shrink from: phpstan 536 message
  blocks over 3217 lines, phan 829 lines.

- 2026-12-02: phan obvious-fix batch, part one, the data classes
  (from the findings dump of the temporary log commit): the
  fetchCommon $ref phpdoc is string|null in the six classes whose
  core parent declares ?string; createCommon/updateCommon
  $notrigger is bool|int in the three classes overriding the int
  core signature; set_paid takes User and returns int;
  fk_element is a string fieldname in ImmoOwner and ImmoCost;
  ImmoCost gains the STATUS_DRAFT/STATUS_VALIDATED/
  STATUS_CANCELED constants its preadcharges card already reads
  (fatal until now); getNextNumRef builds $mybool with the core
  ((bool) include) || pattern instead of |= on include_once in
  the six classes; the CopyOf label guards read fields['label']
  ['default'] with ?? '' in the four classes whose field
  descriptor has no default; select_civility starts $label as an
  array in ImmoOwner and ImmoRenter; ImmoRenter_Type create()
  reads $this->fields[$key]['default'] instead of the undefined
  $val and drops the bogus $this->birth = jdate($res->birth)
  line; ImmoRenter_Type declares $langs global so its
  arrayofkeyval translations run; ImmoPayment assigns $amount
  unconditionally (every caller passes the immopayment mode)
  and loses the orphan docblock above ImmoPaymentLine;
  FormUltimateimmo::select_juridique stops concatenating an
  undefined $htmloption into the select tag.

- 2026-12-02: phan obvious-fix batch, part two, the pdf
  models, core helpers and analysis runtime: the five pdf
  models type defineColumnField with Translate and void like
  the core CommonDocGenerator signature, type the _pagehead
  top shift float (returned cast) and the _tableau tab height
  float; write_file starts $resql, $text, $totalpaye,
  $carac_client, $i and $j assigned; the etatpaiement
  defineColumnField hook call passes an initialised $parameters
  array like its siblings; the bail_vide models build
  FormUltimateimmo from $this->db instead of an undefined
  $code (its label helpers were fatal); the numbering-model
  docblocks take CommonObject and getNextValue returns the
  string '-1' where the callers compare as int; the mailing
  list stats query declares $langs global; modUltimateimmo
  init() declares $conf global before reading $conf->entity;
  the renter box showBox override types ?array heads and a
  string return like ModeleBoxes; the company address feeds
  pdf_ultimate_pageheadinfo as a string; the compteur head
  helper phpdoc names ImmoCompteur; ROWS_3 joins the .ci
  runtime stub with the core value (DOL_VERSION deliberately
  does not: resolving it makes phpstan report the Dolibarr-11
  version guards as always true, so its undeclared-constant
  findings stay baselined); the analyse workflow is back to
  the committed-baseline procedure, the temporary
  findings-dump step is gone.

- 2026-12-02: phan obvious-fix batch, part three, the card,
  list and agenda pages: both payment pages drop the
  setPaymentMethods() calls that treated the int return as the
  c_paiement row (ImmoPayment::fetch() already fills mode_code
  and mode_payment from the join, so the display is unchanged);
  the OtherProperties/OtherReceipts/OtherRents links and the
  building agenda origin links urlencode their id feeds as
  strings; the receipt card feeds the rent and charge amounts
  to the VAT arithmetic as floats; the cost, cost detail and
  rent lists start the totalarray nbfield counter at 0 like
  the core lists and the owner type list reads its pos/val
  totals with a ?? 0 guard; the renter card defaults the
  contact names to '' where the object fields are nullable; the
  dictionary page starts $acts and $actl as arrays; the receipt
  admin page guards the specimen class instantiation on the
  classname being found and starts the model file list before
  the scan loop; the renter stats page starts the graph legend
  array.

- 2026-12-02: phan follow-up, the nullable regressions of the
  obvious-fix batch: the five custom fetchCommon implementations
  (owner, payment, property, receipt, rent) cast $ref to string at
  the quote() feed like the core fetchCommon guards it (the branch
  only runs when $id is empty and the head guard already returned
  when $ref was empty too); the four pdf models (pdf quittance,
  both bail_vide copies and doc etatpaiement) free their result set
  only when the query returned one, the write_file fall-through
  used to call free() on the null initialiser.

- 2026-12-02: GETPOSTINT sweep, part one, the ajax, building,
  compteur, compteurcost and cost pages, the shared class and
  ImmoPayment: the int-checked GETPOST reads become GETPOSTINT()
  calls (the core wrapper applies the same is_numeric gate then
  casts to int, and both CI cores 20.0.4 and 24.0.4 define it);
  the redundant (int) casts in front of those reads are gone; the
  pagination lines take the core 24 idiom
  GETPOSTISSET('pageplusone') ? (GETPOSTINT('pageplusone') - 1)
  : GETPOSTINT('page'); the three decimal inputs keep their
  value through GETPOSTFLOAT() instead (total_charge on the
  receipt regularisation, amount on the cost card, counterValue
  in the public counter ajax, whose qty assignment loses its
  (float) cast); the payment creation page reads num_payment
  with the default check like its sibling pages, the int gate
  used to blank non-numeric cheque numbers; ImmoPayment::create()
  feeds its fk_receipt, fk_mode_reglement, fk_property, fk_renter
  and fk_rent columns as (int) casts instead of db->escape()d
  strings.

- 2026-12-02: GETPOSTINT sweep, part two, the cost type,
  cost detail, indice and owner pages and the root index,
  dashboard and dictionary pages: same rule, the int-checked
  GETPOST reads become GETPOSTINT() calls and the redundant
  (int) casts in front of those reads are gone.

- 2026-12-02: GETPOSTINT sweep, part three, the owner type,
  payment, property and receipt pages: same rule, the
  int-checked GETPOST reads become GETPOSTINT() calls and the
  redundant (int) casts in front of those reads are gone.

- 2026-12-02: GETPOSTINT sweep, part four, the renter and
  rent pages and the receipt payment and result pages: same
  rule, the int-checked GETPOST reads become GETPOSTINT() calls
  and the redundant (int) casts in front of those reads are
  gone.

- 2026-12-02: follow-up of the GETPOSTINT sweep: the dictionary
  page keeps its entity guard on GETPOSTISSET('entity') because
  the int read returns 0 when the parameter is absent and the old
  != '' test let that 0 through into DELETE and UPDATE statements
  on tables without an entity column; the zone of the box ajax
  stays a plain GETPOST read like the core box ajax, the zone can
  carry a page name, and UltimateImmoInfoBox::saveboxorder()
  takes an int|string zone like the core InfoBox method; the
  percent_application of a new spread zone and the amount of an
  updated cost go through price2num() to keep the string typed
  properties; the limit, id and search_country_id parameters
  dropped their urlencode() calls, those values are ints now.

- 2026-12-02: follow-up of the GETPOSTINT sweep, second round:
  the counter statistics pages pass their int search values to
  CommonObject::showInputField() as (string) casts, the preselected
  value parameter of that method is typed string in the core and
  the casts keep the preselection of the two filter selects.

- 2026-12-02: the addall loop of the receipt card moved into
  ImmoReceipt::createAll(), the first step of the phase 2 API
  routes: the card now collects the rent rowids of its checked
  lines and the class reads the amounts, the vat flag and the
  fk_owner/fk_soc back from the rent row, which also stops
  trusting the packed checkbox value for the SQL and fixes the
  dead total_amount assignment the create() recomputation
  already overwrote; the generation error of every rent is
  collected in $this->errors and shown by the card.

- 2026-12-02: the no-vat branch of ImmoReceipt::createAll()
  assigns the '0' string the vat_amount property declares, the
  int literal made phpstan fail the extraction commit.

- 2026-12-02: the three phase 2 workflow routes landed:
  POST immoreceipts/{id}/validate answers 409 on an already
  validated receipt, POST immoreceipts/generate carries the
  rentids, the three period dates and the optional label and
  answers the ids of the created receipts, and POST
  immopayments/{id}/addtobank carries the bank account id and
  the optional label and emetteur fields and answers 409 on a
  payment already linked to a bank line; every route goes
  through checkRouteRight and _checkAccessToResource like the
  CRUD routes and enters the two analysers with no baseline
  addition.

- 2026-12-02: the CI setup activates the core banque module and the
  api smoke walks the phase 2 round trip: generate answers one id
  read back on the rent (fk_rent and rentamount), validate answers
  200 then 409, the payment is created through the CRUD route with
  the amounts map, the bank account, its country and the LIQ payment
  mode come from the core setup dictionaries, addtobank answers 200
  then 409 and the account holds the line, and the read-only key is
  refused on generate and addtobank; a phpunit guard test refuses
  every generate payload without its mandatory fields.

- 2026-12-02: the three TODO items of the phase close: the
  formatting hooks were already restricted to the CI files by the
  current pre-commit config, the phase 2 routes and their smoke
  landed in the commits above, and the touched files entered the
  two analysers with no baseline addition.

- 2026-12-02: two fixes after the first run of the phase 2 smoke:
  the dangling trigger guard of ImmoReceipt::validate() (the
  call_trigger line is commented but the if on $result stayed, a
  PHP warning the api run surfaced) is commented too and its
  phpstan baseline entry leaves with it, and the bank lines check
  matches the payment line on its label, because the core
  Account::create() writes the initial Sold line of a new account.
- 2026-12-02: first half of the class signature sweep: the
  notrigger parameters of create/update/delete/deleteLine and
  the createCommon/updateCommon wrappers become int<0,1> in
  the signatures and the docblocks of the building, compteur
  type, cost, cost detail, cost type, owner type, property
  type, rent and renter type classes; the img_picto calls of
  ImmoCost_Detail pass 0 where the core wants a fullpath
  int; FormUltimateimmo::getJuridique takes DoliDB|null and
  Translate|null with a string searchlabel.
- 2026-12-02: second half of the class sweep: the same
  int<0,1> notrigger alignment for the compteur, compteur
  cost, indice, property, spreadzone, owner, payment,
  receipt and renter classes; dol_print_error(null, ...)
  replaces the '' handler argument in those classes;
  ImmoOwner builds its line stub without a constructor
  argument; the ref field arrays lose their dead first
  'default' key (PHP kept the '(PROV)' one all along);
  the getCountry/getCivilityLabel family of ImmoOwner,
  ImmoProperty and ImmoRenter takes DoliDB|null and
  Translate|null with a string searchlabel.
- 2026-12-02: the five PDF modules pass the types the core
  expects: the docblocks of _tableau/_pagehead/_pagefoot
  say TCPDF, printRect receives a float y and a $pdf typed
  as the TCPDF family, the remainder-to-pay price() of
  pdf_quittance carries its decimals on $rounding (the 2
  landed on the $form formatting flag before), and
  pdf_build_address receives the Societe mirrored from the
  ImmoOwner by the new ultimateimmo_owner_to_societe()
  helper of lib/ultimateimmo.lib.php (the two quittance
  modules include the library now); phpstan scans the
  Project, TCPDF and TCPDI symbols of the core.
- 2026-12-02: the pages, the numbering modules and the
  scripts pass the types the core expects: urlencode and
  print_fleche_navigation casts, dol_get_fiche_head with an
  array and a string active tab, GETPOSTISSET with its
  single argument, GETPOST note_public with restricthtml,
  the setEventMessages arguments in order, the RenterStats
  constructor with its three arguments at last (case 5),
  liste_modeles documents an int maxfilenamelength,
  ultimateimmo_get_num takes a CommonObject,
  dol_print_error(null, ...) in the ten scripts, and the
  two mailing selectors call the core addTargetsToDatabase
  instead of the parent add_to_target that never wrote a
  recipient line (case 55).
- 2026-12-02: the manual dispatch of analyse.yml gains a
  mode input: guard (the default, identical to the push
  behaviour), regenerate (forces the snapshot of the
  current findings into new committed baselines, the
  placeholder dance without editing files) and findings
  (an advisory Phan report run without the baseline,
  published as an artifact, never failing the job).
- 2026-12-02: both baselines are reset to their placeholders
  so the next analyse run snapshots the findings of the
  lifted families and commits the shrunken state (the
  documented regeneration dance).

- 2026-12-02: the cibles of the two mailing selectors take
  the shape the core addTargetsToDatabase writes into
  mailing_cibles: a lastname key instead of the unread name,
  an other value, cast strings and a module source_type
  instead of the dolicloud template leftover (case 55).

- 2026-12-02: the two argument.type entries of the cibles
  shape leave the phpstan baseline in the same move: the
  regenerated snapshot cannot know about the fix commit
  that follows it.

- 2026-12-02: the function.void and return.missing families
  leave the phpstan findings: the nine agenda pages call the
  void dol_print_object_info() without printing it, the ten
  LibStatut() methods and getLabelBuiltDate() close their
  unknown paths with a final return, and the special
  branches of showInputField()/showOutputField() return the
  HTML they used to print (case 56); the 22 matching entries
  leave the baseline in the same move.

- 2026-12-02: the undefined-variable batch starts with the PDF
  layer and the receipt family: defineColumnField() runs its
  hook on an initialized $parameters array, the two pdf_bail_vide
  copies give $widthrecbox its value before the first MultiCell
  of _pagehead, the doc copy of pdf_quittance initializes
  $totalpaye like the pdf copy, modules_ultimateimmo.php stops
  feeding undefined $socid, $courrier and $message to the
  write_file() calls and reports $nomModele instead of the
  undefined $file on its missing-template error, the receipt
  card defines its $socid, its PDF block variables, the
  $receipt of confirm_delete_paiement, its $totalpaye and
  $balance, and the receipt payment pages take their selector
  arguments from GETPOSTINT (case 57).

- 2026-12-02: the second batch covers the module core files:
  select_juridique() loses its always-taken early return and
  selects its maxlength like the core selects, the dead
  $objsoc block of ImmoReceipt::createFromClone, the mass-action
  stub of the actions class and the empty-filter block of
  select_type_property go away, the payment card defines
  $confirm, $date_echeance and $morehtmlleft on the paths that
  read them, dict.php initializes its lists and its $sql on
  both activation paths and reads $obj->entity inside its
  fetch loop, the pdf page foot aligns through an initialized
  $align, and the public, ajax, admin and index pages init the
  counters, flags and totals they read (case 57).

- 2026-12-02: the third batch sweeps the remaining pages: the
  agenda and document pages define the $socid, $permissiontoadd,
  $upload_dir and $morehtmlref their templates read, the card
  pages drop the fifteen dead `if ($action == 'xxx')`
  formconfirm stubs and init $soc, cost/stats.php and
  cost_renter.php init their totals and Form, owner_list
  builds the civility column CSS through $cssforfield (case
  57), location_card gets its sortfield, sortorder and param
  locals. No @phan-var-force hint is added anywhere: none of
  the reported variables is ever set by a caller, every fix
  is a core-idiom initialization or a dead-code removal, and
  the baselines are left to the regenerate mode of analyse.yml.

- 2026-12-02: the dict.php $elementList and $sourceList
  initializations carry a @var docblock each: phpstan types an
  empty array literal as array{} and flags the isset() lookups
  of the generic dictionary view as offsets that cannot exist;
  the docblock restores the array shape the core coredict gives
  these lists once filled.

- 2026-12-02: the phan follow-up of the batch: the document
  pages initialize $upload_dir with '' instead of null
  (dol_dir_list() takes a non-nullable string, and the call is
  guarded by the same id condition that fills the path), and
  the external-contact copy of ImmoReceipt::createFromClone
  compares the fk_soc both objects declare instead of a socid
  property ImmoReceipt never had: the property_exists guard
  made the copy dead code (case 57).

- 2026-12-02: the two baselines are reset to their placeholders
  so the next analyse run snapshots the current findings of the
  lifted undefined-variable families and commits the shrunken
  state (the documented regeneration dance).

- 2026-12-02: the last undefined-variable reports lift real
  defects: the receipt card view buttons read $receipt->paye
  (null == 0: every receipt looked unpaid) where the fetched
  $object carries the flag; diagnostic.php and spread.php call
  the $form they never create instead of the $html they do
  (inline owner edit and save row were fatal);
  immoproperty_compteur.php creates the Form its filter row
  reads; cost_renter.php computes the row total of the
  differential table instead of printing the stale total of the
  section above; stats.php and gmaps.php init the $total and
  $mesg their failed-query and footer paths read (case 57).

- 2026-12-02: the second placeholder reset of the day: the last
  undefined-variable batch is lifted too, the next analyse run
  snapshots the findings again and commits the final shrunken
  baselines.

- 2026-12-02: the fieldList() helper of dict.php stops declaring
  the unused $localtax_typeList global of the core coredict
  copy: the module dictionaries have no localtax field, and
  the declaration kept the last
  PhanPossiblyUndeclaredGlobalVariable occurrence alive.

- 2026-12-03: the PhanPossiblyUndeclaredGlobalVariable
  suppression of dict.php leaves the Phan baseline: the
  localtax_typeList fix of the previous commit lifted the
  occurrence the regenerated snapshot still carried. No
  undefined-variable finding remains in either baseline
  (the phpstan variable.undefined family and the phan
  PhanUndeclaredVariable family are empty), and the case 57
  review verified no reported variable is ever set by a
  caller, so no @phan-var-force hint applies anywhere.

- 2026-12-03: the phan job of the baseline-removal commit
  fails on the second occurrence the dict.php suppression
  still covered: dict.php initializes $newid only inside
  the `$tabrowid[$id]` branch and the INSERT reads it under
  the same condition, so phan cannot prove the read covered.
  The init is hoisted above the branch (case 57), and both
  commits land as the fix pair of the dict.php suppression
  removal.

- 2026-12-03: case 58 recorded: the public interface answers
  its page again. The payment-detail total overwrote the debit
  with the credit sum on a stdClass property that never
  existed (undefined $credit warning on the page), the
  $resql < 0 checks never matched the false of a failed
  query, the renter lookup built SQL from raw request values,
  the dead login branch included the login template outside
  the context that defines its variables, and the AJAX
  counter ignored the interface switch; the CI activation
  defines ULTIMATEIMMO_ENABLE_PUBLIC_INTERFACE now, so the
  smoke exercises the page for real instead of its forbidden
  message.

- 2026-12-03: case 59 recorded: the receipt card read the rent
  VAT rate as an integer ((int) GETPOST, 5.5 becomes 5); the
  rate goes through price2num() now, and the five pages that
  read ids and years with (int) GETPOST() use GETPOSTINT().

- 2026-12-03: the activation of a French company fills the two
  empty dictionaries the rent workflow needs: the eleven
  mandatory real estate diagnostics (DPE, amiante, plomb,
  termites, electricity, gas, ERP, Carrez, sanitation,
  airport noise, pool) of c_ultimateimmo_diagnostic, and the
  quarterly IRL of INSEE (2022 Q1 to 2025 Q4, base 100 fourth
  quarter 1998, Informations rapides of 2026-01-15) of
  ultimateimmo_immoindice. Each table is filled only when it
  is still empty, and nothing is inserted for another country;
  the ImmoIndice dictionary (dict.php?id=8) feeds the annual
  rent revision of the receipt card, which divides the current
  index by the reference one.

- 2026-12-03: first phan batch beyond the undefined-variable
  families. DOL_VERSION, the constant of the core version the
  CI analyses against, is declared in the analyser runtime
  file, which empties the nine PhanUndeclaredConstant
  suppressions and the eight "Constant DOL_VERSION not found"
  phpstan baseline entries; ImmoCompteurLine and ImmoOwnerLine
  extend CommonObjectLine like the core modulebuilder template,
  which empties the two PhanUndeclaredMethod suppressions (the
  owner line also gets its DoliDB constructor and its
  fk_immoowner filter, fk_myobject was a template leftover);
  the two dead listRentersForRenterType() copies leave with
  their PhanParamTooMany suppressions (no caller anywhere, the
  owner one even queried fk_immorenter_type on the owner
  table).

- 2026-12-03: the DOL_VERSION define of the analyser runtime
  file made phpstan evaluate the three
  "(float) DOL_VERSION >= 11" token guards of dict.php (twice)
  and dashboard.php: always true, the module requires Dolibarr
  20 or newer. The dead $_SESSION['newtoken'] fallbacks leave
  with the guards. The same run reports the vat_tx follow-up
  of case 59: price2num() returns a string to an int property,
  and the column itself was INT(11), so a 5.5 rate could never
  be stored either; the column becomes double(24,8) (CREATE
  file and the matching MODIFY of sql/update.sql), the field
  type double, the property a float and the card casts the
  rate. ImmoOwner::getLinesArray() documents its
  array-or-error return the way ImmoBuilding does.

- 2026-12-03: the phan run of the public-interface batch
  reports the two renter lookups it introduced: the email of
  a Dolibarr user is nullable and DoliDB::escape() takes a
  string, so the SQL comparison now falls back to the empty
  string for a user without an email (public/index.php and
  ajax/publiccounter.php).

- 2026-12-03: every GETPOST call of the module now carries an
  explicit filter argument (182 bare calls in 52 files): int
  for the ids and the numeric flags, alpha for the strings and
  the amounts (alpha is the alphanohtml default made visible),
  aZ09 for the class-name fragments, restricthtml for the
  public and private note textareas (precedent of
  receipt/payment/paiement.php), array:int for the cost
  ventilation checkboxes, array:alpha for the receipt
  payment checkboxes, GETPOSTINT where the ternary already
  cast the rowids, and alpha for the dynamic dictionary
  fields of dict.php, matching the alphanohtml default the
  core relies on there.

- 2026-12-03: the int filter of the previous batch was a
  string filter in disguise: GETPOST('x', 'int') answers ''
  when the parameter is absent or not numeric while GETPOSTINT
  answers 0, so the 23 live calls of the batch move to the
  wrapper. Two comparisons change shape to survive the
  wrapper: the payment-date check of receipt/payment/
  paiement.php becomes GETPOSTINT('reyear') <= 0 and its
  payment-mode check !GETPOSTINT('fk_mode_reglement'), and
  the country_id ternaries adopt the truthiness idiom of the
  cards. The same page carried a dead comparison: the payment
  select posts the numeric c_paiement id, so the
  CheckTransmitter marker test against the code 'CHQ' never
  fired (the core compares its code-based paiementcode
  field there); the test resolves the id to its code with
  dol_getIdFromCode() now.

- 2026-12-03: the cost types follow the diagnostics: the
  business table ultimateimmo_immocost_type the cost card,
  the ventilation, the reports and the
  ULTIMATEIMMO_TYPECOST_ADJUST selector read stayed empty on
  activation (the eighteen French rows of sql/data.sql never
  run, _load_tables() only executes the llx_*.sql files), so
  init() seeds it when still empty: eight universal types
  for every country through the module lang files
  (maintenance, common and individual utilities, other,
  administration fees, insurance, repair works, loan
  interest) and, for a French company, the ten types tied to
  the French rules with their French labels. A language
  without a module lang file falls back to the English
  label, never to the raw key. The ventilation handler of
  cost/ventil_cost.php read a typecharge parameter while its
  select posts fk_cost_type, so every repartition line was
  recorded with fk_cost_type 0; the handler reads the
  posted field now.

- 2026-12-03: the cost-type seed of the previous commit
  omitted the tms column of ultimateimmo_immocost_type, a
  timestamp without a default the CI MySQL refuses in strict
  mode ("Field 'tms' doesn't have a default value"), and the
  sql/data.sql rows could never reveal it since they never
  run; the INSERT records tms = NOW() like date_creation
  now.

- 2026-12-03: the meter types follow the cost types: the
  dictionary table c_ultimateimmo_immocompteur_type stayed
  empty on activation although every reading of the compteur
  card carries a compteur_type_id that is notnull and the
  compteur/stats_by_year.php filter defaults to the first
  active type, so a fresh install could neither record a
  reading without creating a type first nor read its own
  stats; init() seeds the table when still empty with six
  universal types (cold water, hot water, electricity, gas,
  heating, other) with stable refs, recorded through the
  module lang files for every country like the universal cost
  types, with the English fallback for a language the module
  does not ship.

- 2026-12-03: the diagnostic codes of the French seed of
  c_ultimateimmo_diagnostic now use the sigles the real
  estate world uses for the reports (DAPP, CREP, TER, ELE,
  SPANC instead of AMIANTE, PLOMB, TERMITES, ELEC, ASSAIN;
  DPE, GAZ, ERP, CARREZ, BRUIT and PISCINE already matched),
  every code fits the varchar(8) column; the seed only fills
  an empty table, so an installation already seeded keeps
  its codes.

- 2026-12-03: the 1960+ PhanUndeclaredClassMethod of the phan
  baseline were config-caused, not code defects: the config
  parsed only a slice of the core, so TCPDF, TCPDI and Project
  were unknown classes and every $pdf-> / $project-> call of the
  module flagged a method that exists in the core checkout. The
  three context directories the module touches
  (includes/tecnickcom/tcpdf, includes/tcpdi, projet/class) are
  parsed for context now, like the whole htdocs the core parses
  in its own phan run; no stub needed, the classes are in the
  core checkout. The phan baseline was reset to its placeholder:
  the next analyse.yml run snapshots the shrunken findings and
  commits them with the workflow token.

- 2026-12-03: the dict.php dictionary page now shows the code
  column of the dictionaries that carry one: the page, a fork
  of the very old core admin/dict.php, still excluded the
  code field from the list title and the list values, and its
  fieldList() printed an empty cell with no input for the
  code, so an entry created from the page recorded a null
  code although the five c_ultimateimmo code columns are NOT
  NULL; the create and edit forms give the code the same
  required text input the other fields get, like the modern
  core.

- 2026-12-03: the always-true `if ($showfield)` guards of the
  dict.php list (the constant 1 since the fork commented out
  getLabelOfField) are unwrapped with their dead assignments, and
  the 22 guarded $pdf->AliasNbPages() calls of the bail vide and
  etat paiement templates carry the @phan-suppress-current-line
  annotation the core gives the same FPDF-era calls (method absent
  from the TCPDF of 24.0.4); the three PhanUndeclaredMethod
  baseline entries are removed in the same commit. The regenerated
  phan baseline of the previous case holds: no
  PhanUndeclaredClassMethod anymore (1960+ occurrences), 430 lines,
  and the argument mismatches at 210+ occurrences are the calls
  the analysers type-check for real now.
