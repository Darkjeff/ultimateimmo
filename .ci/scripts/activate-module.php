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
// settings the admin Syslog page would write.
$syslogconsts = array(
	'MAIN_MODULE_SYSLOG' => array('1', 'module'),
	'SYSLOG_HANDLERS' => array('["modSyslogFile"]', 'text'),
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

// The dict smoke walks all 8 dictionary tabs, but the module data
// seeds only dicts 2 to 6: tabs 1 (diagnostic), 7 (compteur type)
// and 8 (indice) stay empty in CI and their row loop never runs.
// Seed one row per otherwise empty dictionary table so the smoke
// exercises the row render there too. INSERT IGNORE on a fixed
// rowid: idempotent on any rerun, and this file never ships with
// the module (CI script only).
$dictseed = array(
	array('c_ultimateimmo_diagnostic', '(rowid, code, entity, label, active)', "(999001, 'CI_DIAG', 1, 'CI diagnostic row', 1)"),
	array('c_ultimateimmo_immocompteur_type', '(rowid, ref, entity, label, active)', "(999002, 'CI_METER', 1, 'CI compteur type row', 1)"),
	array('ultimateimmo_immoindice', '(rowid, date_start, date_end, type_indice, amount, active)', "(999003, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 'CI indice row', 1.0, 1)"),
);
foreach ($dictseed as $seed) {
	$resql = $db->query(
		'INSERT IGNORE INTO ' . MAIN_DB_PREFIX . $seed[0]
		. ' ' . $seed[1]
		. ' VALUES ' . $seed[2]
	);
	if (!$resql) {
		fwrite(STDERR, 'Cannot seed ' . $seed[0] . ': ' . $db->lasterror() . "\n");
		exit(1);
	}
}
echo "Dictionary rows seeded for the dict tabs empty in CI (1, 7, 8)\n";
