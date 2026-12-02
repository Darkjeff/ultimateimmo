<?php
/* Copyright (C) 2026 MDW <mdeweerd@users.noreply.github.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */
/**
 * \file    .ci/scripts/activate-module.php
 * \brief   Activates the module of this repository on the CI instance the
 *          way Home - Setup - Modules does, then grants the module rights
 *          to the CI user. Reads DOLIBARR_HTDOCS, MODULE_CLASS and
 *          RIGHTS_CLASS from the environment (see .github/workflows/test.yml).
 * \remarks activateModule() is what replays the activation data of the
 *          descriptor (sql/ statements, constants, menus, permissions),
 *          so this is also what gives the instance what the module works
 *          with. The off/on activation replay is proven by the module
 *          tests (PLAN.md, Phase 1), not by running this script again:
 *          on an enabled module activateModule is a no-op.
 */

if (PHP_SAPI !== 'cli') {
	echo "Error: this script must be run from the command line.\n";
	exit(1);
}

global $conf, $db, $langs, $user, $mysoc;

$htdocs = getenv('DOLIBARR_HTDOCS');
if (!$htdocs || !file_exists($htdocs . '/master.inc.php')) {
	fwrite(STDERR, 'DOLIBARR_HTDOCS does not point at an htdocs directory (got "' . $htdocs . '")' . "\n");
	exit(2);
}

$moduleclass = getenv('MODULE_CLASS');
$rightsclass = getenv('RIGHTS_CLASS');
if (!$moduleclass || !$rightsclass) {
	fwrite(STDERR, "MODULE_CLASS and RIGHTS_CLASS must be set (see .github/workflows/test.yml).\n");
	exit(2);
}

require_once $htdocs . '/master.inc.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';

$user = new User($db);
$user->fetch(1);

// Plain call: activation from scratch, or a clean no-op when the module
// is already enabled (activateModule then returns at once, harmlessly).
$result = activateModule($moduleclass);

if (!empty($result['errors'])) {
	fwrite(STDERR, 'Activation failed: ' . implode(' | ', $result['errors']) . "\n");
	exit(1);
}

echo 'Module ' . $rightsclass . ' activated (' . (int) $result['nbmodules'] . ' module(s), ' . (int) $result['nbperms'] . " permission(s))\n";

// The page smoke reads the module pages through the router, and those
// pages gate their content on isModEnabled(), which reads the const the
// activation must have written. Verify the row right here: an
// activation that silently wrote nothing then stops the job at its
// actual cause instead of at a missing page marker.
$constname = 'MAIN_MODULE_' . strtoupper($rightsclass);
$resql = $db->query(
	"SELECT value, entity FROM " . MAIN_DB_PREFIX . "const"
	. " WHERE name = '" . $db->escape($constname) . "'"
	. " AND entity IN (0, " . (int) $conf->entity . ")"
);
if (!$resql) {
	fwrite(STDERR, "Cannot read the " . $constname . " const: " . $db->lasterror() . "\n");
	exit(1);
}
$constrow = $db->fetch_object($resql);
$db->free($resql);
if (!$constrow || $constrow->value === null || $constrow->value === '') {
	fwrite(STDERR, "Activation wrote no " . $constname . " const row: isModEnabled() will stay false on every page.\n");
	exit(1);
}
echo 'Activation const ' . $constname . ' = ' . $constrow->value . ' (entity ' . (int) $constrow->entity . ")\n";

// The page smoke reads Dolibarr's own log as well: the file
// handler and the DEBUG level give the smoke the database errors
// and module log entries the PHP server log does not hold. The
// syslog "module" is a const row, not an activation: isModEnabled
// ('syslog') gates dol_syslog(), so the row comes with the two
// settings the admin Syslog page would write. The handler value is
// the FILE name under core/modules/syslog (admin/syslog.php stores
// the file basename, and Conf::setValues requires that exact
// file): "modSyslogFile" would leave the handlers list empty and
// dol_syslog would write nowhere.
$syslogconsts = array(
	'MAIN_MODULE_SYSLOG' => array('1', 'module'),
	'SYSLOG_HANDLERS' => array('["mod_syslog_file"]', 'text'),
	'SYSLOG_LEVEL' => array('7', 'int'),
);
foreach ($syslogconsts as $name => $spec) {
	$resql = $db->query(
		'REPLACE INTO ' . MAIN_DB_PREFIX . 'const (name, entity, value, type, visible, note)'
		. " VALUES ('" . $db->escape($name) . "', " . (int) $conf->entity . ", '" . $db->escape($spec[0]) . "', '" . $db->escape($spec[1]) . "', 0, '')"
	);
	if (!$resql) {
		fwrite(STDERR, 'Cannot set ' . $name . ': ' . $db->lasterror() . "\n");
		exit(1);
	}
}
echo "Syslog file handler enabled at DEBUG level\n";

// The smoke must read the module pages the way a hardened user
// does: with MAIN_SECURITY_CSRF_WITH_TOKEN at 3, main.inc.php
// answers 403 to every GET that carries a non-whitelisted action
// without a token, which is how a menu entry built on such an URL
// breaks for a real user while a CI that never sets the level
// stays green. The page inventory GETs carry whitelisted or no
// actions and the dict workflow passes the tokens its pages
// print, so the level only fails the smoke on the defect class
// it stands for.
$csrfconsts = array('MAIN_SECURITY_CSRF_WITH_TOKEN' => array('3', 'int'));
foreach ($csrfconsts as $name => $spec) {
	$resql = $db->query(
		'REPLACE INTO ' . MAIN_DB_PREFIX . 'const (name, entity, value, type, visible, note)'
		. " VALUES ('" . $db->escape($name) . "', " . (int) $conf->entity . ", '" . $db->escape($spec[0]) . "', '" . $db->escape($spec[1]) . "', 0, '')"
	);
	if (!$resql) {
		fwrite(STDERR, 'Cannot set ' . $name . ': ' . $db->lasterror() . "\n");
		exit(1);
	}
}
echo "CSRF protection enabled at MAIN_SECURITY_CSRF_WITH_TOKEN 3\n";

// The public interface page of the module gates its content on
// ULTIMATEIMMO_ENABLE_PUBLIC_INTERFACE, the row the admin Public
// interface page writes. The smoke needs it on to render
// public/index.php for real: user 1 holds no renter link, but
// the empty tenant tables still run the totals code the smoke
// must judge (the page is in the smoke inventory for that).
$publicconst = array('ULTIMATEIMMO_ENABLE_PUBLIC_INTERFACE' => array('1', 'int'));
foreach ($publicconst as $name => $spec) {
	$resql = $db->query(
		'REPLACE INTO ' . MAIN_DB_PREFIX . 'const (name, entity, value, type, visible, note)'
		. " VALUES ('" . $db->escape($name) . "', " . (int) $conf->entity . ", '" . $db->escape($spec[0]) . "', '" . $db->escape($spec[1]) . "', 0, '')"
	);
	if (!$resql) {
		fwrite(STDERR, 'Cannot set ' . $name . ': ' . $db->lasterror() . "\n");
		exit(1);
	}
}
echo "Ultimateimmo public interface enabled\n";

// The api smoke drives the module through the Dolibarr REST API,
// which htdocs/api/index.php serves only with the api module
// enabled (MAIN_MODULE_API). The same activation call the module
// page makes, and a no-op on an instance that already has it on
// (the demo database of a covered release can ship it enabled).
$resultapi = activateModule('modApi');
if (!empty($resultapi['errors'])) {
	fwrite(STDERR, 'API activation failed: ' . implode(' | ', $resultapi['errors']) . "\n");
	exit(1);
}
echo 'Module modApi activated (' . (int) $resultapi['nbmodules'] . " module(s))\n";

// The immopayments/{id}/addtobank route writes the payment into a
// bank account through ImmoPayment::addPaymentToBank(), which the
// banque module gates: with the module off the method stays a silent
// no-op that answers 1, so the smoke would prove nothing. The api
// smoke creates its bank account through the core bankaccounts API,
// the same activation call the module page makes, and a no-op on an
// instance that already has the module on.
$resultbanque = activateModule('modBanque');
if (!empty($resultbanque['errors'])) {
	fwrite(STDERR, 'Banque activation failed: ' . implode(' | ', $resultbanque['errors']) . "\n");
	exit(1);
}
echo 'Module modBanque activated (' . (int) $resultbanque['nbmodules'] . " module(s))\n";

// The integrated MCP server of the core ai module (Dolibarr 24 and
// newer): the api smoke drives it the way an MCP client does, so the
// release under test ships the module. 20.0.x carries no htdocs/ai at
// all, so the whole seeding is conditional on the module class file:
// the smoke probes the server endpoint and skips its MCP block when
// the release answers 404 there.
if (file_exists(DOL_DOCUMENT_ROOT . '/core/modules/modAi.class.php')) {
	$resultai = activateModule('modAi');
	if (!empty($resultai['errors'])) {
		fwrite(STDERR, 'AI activation failed: ' . implode(' | ', $resultai['errors']) . "\n");
		exit(1);
	}
	echo 'Module modAi activated (' . (int) $resultai['nbmodules'] . " module(s))\n";

	// The MCP server answers only with AI_MCP_ENABLED, authenticates
	// the client against AI_MCP_API_KEY (the X-API-Key header of the
	// smoke) and runs every request as the service user AI_MCP_USER_ID:
	// user 1, whose module rights are granted below. The allow-list
	// constant AI_MCP_SERVER_ALLOWED_TOOLS stays unset, so the client
	// sees every tool.
	$mcpconsts = array(
		'AI_MCP_ENABLED' => array('1', 'int'),
		'AI_MCP_API_KEY' => array('ci-ultimateimmo-mcp-key', 'text'),
		'AI_MCP_USER_ID' => array('1', 'int'),
	);
	foreach ($mcpconsts as $name => $spec) {
		$resql = $db->query(
			'REPLACE INTO ' . MAIN_DB_PREFIX . 'const (name, entity, value, type, visible, note)'
			. " VALUES ('" . $db->escape($name) . "', " . (int) $conf->entity . ", '" . $db->escape($spec[0]) . "', '" . $db->escape($spec[1]) . "', 0, '')"
		);
		if (!$resql) {
			fwrite(STDERR, 'Cannot set ' . $name . ': ' . $db->lasterror() . "\n");
			exit(1);
		}
	}
	echo "MCP server constants seeded (key ci-ultimateimmo-mcp-key, user 1)\n";
} else {
	echo "No ai module in this Dolibarr; the MCP seeding is skipped\n";
}

// An API request authenticates with the api key of a Dolibarr user,
// never with a web session: DolibarrApiAccess loads the user of the
// key with loadRights(), and every route checks that user. Two keys,
// written the way the user card writes them: one on the CI user,
// whose module rights are granted below, and one on a read-only
// integration user, so the api smoke can prove the routes refuse
// what that user may not do. A plaintext row is what the key lookup
// accepts on both covered versions.
$adminkey = 'ci-ultimateimmo-admin-key';
$readonlykey = 'ci-ultimateimmo-readonly-key';
$resql = $db->query(
	'UPDATE ' . MAIN_DB_PREFIX . "user SET api_key = '" . $db->escape($adminkey) . "' WHERE rowid = " . (int) $user->id
);
if (!$resql) {
	fwrite(STDERR, 'Cannot set the api key of user ' . (int) $user->id . ': ' . $db->lasterror() . "\n");
	exit(1);
}
echo 'Api key of user ' . (int) $user->id . " seeded\n";

// The read-only integration user: created once, found again when
// the script runs on an already prepared instance.
$apiuser = new User($db);
$apiuserfound = $apiuser->fetch(0, 'ultimateimmoapi');
if ($apiuserfound > 0) {
	echo "Read-only api user found\n";
} elseif ($apiuserfound == 0) {
	$apiuser->login = 'ultimateimmoapi';
	$apiuser->lastname = 'UltimateImmo';
	$apiuser->firstname = 'Api';
	$apiuser->status = 1;
	$apiuser->entity = (int) $conf->entity;
	$apiuserid = $apiuser->create($user);
	if ($apiuserid < 0) {
		fwrite(STDERR, 'Cannot create the read-only api user: ' . $apiuser->error . "\n");
		exit(1);
	}
	echo 'Read-only api user created with id ' . (int) $apiuserid . "\n";
} else {
	fwrite(STDERR, "Cannot look for the read-only api user: " . $apiuser->error . "\n");
	exit(1);
}
$resql = $db->query(
	'UPDATE ' . MAIN_DB_PREFIX . "user SET api_key = '" . $db->escape($readonlykey) . "' WHERE rowid = " . (int) $apiuser->id
);
if (!$resql) {
	fwrite(STDERR, 'Cannot set the api key of the read-only api user: ' . $db->lasterror() . "\n");
	exit(1);
}
echo 'Api key of the read-only api user seeded' . "\n";

// A user the admin creates receives the rights marked bydefault in
// rights_def (User::set_default_rights(), the call the user card
// runs at creation), and the module rows it grants carry every
// ultimateimmo right - all of them are by default. The read-only
// profile is therefore built on that base: the module rows go, and
// the module level read right comes back alone.
$defaultrights = $apiuser->set_default_rights();
if ($defaultrights < 0) {
	fwrite(STDERR, "Cannot grant the default rights to the read-only api user\n");
	exit(1);
}
$resql = $db->query(
	'DELETE ur FROM ' . MAIN_DB_PREFIX . 'user_rights AS ur'
	. ' INNER JOIN ' . MAIN_DB_PREFIX . 'rights_def AS rd ON rd.id = ur.fk_id'
	. " WHERE ur.fk_user = " . (int) $apiuser->id . " AND rd.module = 'ultimateimmo'"
	. ' AND rd.entity IN (0, ' . (int) $conf->entity . ')'
);
if (!$resql) {
	fwrite(STDERR, 'Cannot remove the module rights of the read-only api user: ' . $db->lasterror() . "\n");
	exit(1);
}
$resql = $db->query(
	'SELECT id FROM ' . MAIN_DB_PREFIX . 'rights_def'
	. " WHERE module = 'ultimateimmo' AND perms = 'read' AND (subperms = '' OR subperms IS NULL)"
	. ' AND entity IN (0, ' . (int) $conf->entity . ')'
);
if (!$resql) {
	fwrite(STDERR, 'Cannot list the module level read right: ' . $db->lasterror() . "\n");
	exit(1);
}
$readrow = $db->fetch_object($resql);
$db->free($resql);
if (!$readrow) {
	fwrite(STDERR, "No module level read right found in rights_def: the read-only api user cannot be built\n");
	exit(1);
}
$resql = $db->query(
	'INSERT INTO ' . MAIN_DB_PREFIX . 'user_rights (fk_user, fk_id) VALUES (' . (int) $apiuser->id . ', ' . (int) $readrow->id . ')'
);
if (!$resql) {
	fwrite(STDERR, 'Cannot grant the module level read right: ' . $db->lasterror() . "\n");
	exit(1);
}
echo 'Read-only api user holds the module level read right only' . "\n";

// The CI reads the pages as user 1 (conf.php forces the authentication to
// that user). A Dolibarr admin does not implicitly hold the rights of a
// module - User::loadRights() adds only the user-module rights to an
// admin - so the module rights are granted the way the Permissions tab of
// the user card does.
$resql = $db->query(
	"SELECT DISTINCT r.id FROM " . MAIN_DB_PREFIX . "rights_def AS r"
	. " WHERE r.module = '" . $db->escape($rightsclass) . "' AND r.entity = " . (int) $conf->entity
);
if (!$resql) {
	fwrite(STDERR, "Cannot list the " . $rightsclass . " rights: " . $db->lasterror() . "\n");
	exit(1);
}
$granted = 0;
while ($obj = $db->fetch_object($resql)) {
	if ($user->addrights((int) $obj->id, '', '', (int) $conf->entity) > 0) {
		$granted++;
	}
}
$db->free($resql);
echo "Granted " . $granted . " " . $rightsclass . " right(s) to user " . (int) $user->id . "\n";
if ($granted < 1) {
	fwrite(STDERR, "No " . $rightsclass . " right was granted to the CI user: the page smoke would read the module pages as a forbidden zone.\n");
	exit(1);
}
