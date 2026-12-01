<?php
/* Copyright (C) 2013		Olivier Geffroy		<jeff@jeffinfo.com>
 * Copyright (C) 2015-2016	Alexandre Spangaro	<aspangaro@zendsi.com>
 * Copyright (C) 2018-2021 	Philippe GRAND 	    <philippe.grand@atoo-net.com>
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
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 * \file    ultimateimmo/property/equipement.php
 * \ingroup ultimateimmo
 * \brief   Equipement page
 */
// Load Dolibarr environment through the bootstrap of the module
if (!file_exists(__DIR__.'/../core/bootstrap.php')) {
	die('Module ultimateimmo is not installed or the bootstrap is missing.');
}
require_once __DIR__.'/../core/bootstrap.php';

global $db, $langs, $user, $conf;

// Libraries
dol_include_once('/ultimateimmo/lib/immoproperty.lib.php');
dol_include_once('/ultimateimmo/class/immoproperty.class.php');
dol_include_once('/ultimateimmo/class/html.formultimateimmo.class.php');
dol_include_once('/ultimateimmo/class/immoowner.class.php');

// Translations
$langs->loadLangs(array("admin", "ultimateimmo@ultimateimmo"));

// Parameters
$action = GETPOST('action', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');
$id = GETPOST('rowid') ? GETPOST('rowid', 'int') : GETPOST('id', 'int');

// Security check
if (! $user->rights->ultimateimmo->read) {
	accessforbidden();
}

/*
 * Action
 */
if (preg_match('/set_(.*)/', $action, $reg)) {
	$code = $reg[1];
	if (dolibarr_set_const($db, $code, 1, 'chaine', 0, '', $conf->entity) > 0) {
		Header("Location: " . $_SERVER["PHP_SELF"]);
		exit;
	} else {
		dol_print_error($db);
	}
}

if (preg_match('/del_(.*)/', $action, $reg)) {
	$code = $reg[1];
	if (dolibarr_del_const($db, $code, $conf->entity) > 0) {
		Header("Location: " . $_SERVER["PHP_SELF"]);
		exit;
	} else {
		dol_print_error($db);
	}
}


/*
 * View
 */

$html = new Form($db);
$htmlimmo = new FormUltimateimmo($db);
$object = new ImmoProperty($db);
$result = $object->fetch($id);
$permissiontoadd = $user->rights->ultimateimmo->property->write;

if ($result < 0) {
	setEventMessages(null, $object->errors, 'errors');
}

$page_name = $langs->trans("Property") . '|' . $langs->trans("Equipement");
llxheader('', $langs->trans($page_name), '');

// Configuration header
$head = immopropertyPrepareHead($object);

print dol_get_fiche_head($head, 'equipement', $langs->trans("Property"), -1, 'company');

// Subheader
$linkback = '<a href="' . dol_buildpath('/ultimateimmo/property/immoproperty_list.php', 1) . '?restore_lastsearch_values=1' . (!empty($socid) ? '&socid=' . $socid : '') . '">' . $langs->trans("BackToList") . '</a>';

$morehtmlref = '<div class="refidno">';
// Ref owner
$staticImmoowner = new ImmoOwner($db);
$staticImmoowner->fetch($object->fk_owner);
$morehtmlref .= $html->editfieldkey("RefOwner", 'ref_owner', $staticImmoowner->ref, $object, 0, 'string', '', 0, 1);
$morehtmlref .= $html->editfieldval("RefOwner", 'ref_owner', $staticImmoowner->ref . ' - ' . $staticImmoowner->getFullName($langs), $object, $permissiontoadd, 'string', '', null, null, '', 1);

$morehtmlref .= '</div>';

dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);

print '<div class="fichecenter">';
print '<div class="underbanner clearboth"></div>';
print '<table class="border centpercent">' . "\n";

// Addresses area
print load_fiche_titre($langs->trans("EnumerationOfPartsAndCommonEquipment"), '', '') . '<br>';

print '<table class="noborder" width="100%">';
print '<tr class="liste_titre">';
print '<td>' . $langs->trans("Parameters") . '</td>' . "\n";
print '<td align="center" width="20">&nbsp;</td>';
print '<td align="center" width="100">' . $langs->trans("Value") . '</td>' . "\n";
print '</tr>';

// UltimateImmoEquipementGardiennage.
print '<tr class="oddeven">';
print '<td>' . $langs->trans("UltimateImmoEquipementGardiennage") . '</td>';
print '<td align="center" width="20">&nbsp;</td>';

print '<td align="center" width="100">';
print ajax_constantonoff('ULTIMATE_IMMO_EQUIPEMENT_GARDIENNAGE_'.$id);
print '</td></tr>';

// UltimateImmoEquipementInterphone.
print '<tr class="oddeven">';
print '<td>' . $langs->trans("UltimateImmoEquipementInterphone") . '</td>';
print '<td align="center" width="20">&nbsp;</td>';

print '<td align="center" width="100">';
print ajax_constantonoff('ULTIMATE_IMMO_EQUIPEMENT_INTERPHONE_'.$id);
print '</td></tr>';

// UltimateImmoEquipementAscenseur.
print '<tr class="oddeven">';
print '<td>' . $langs->trans("UltimateImmoEquipementAscenseur") . '</td>';
print '<td align="center" width="20">&nbsp;</td>';

print '<td align="center" width="100">';
print ajax_constantonoff('ULTIMATE_IMMO_EQUIPEMENT_ASCENSEUR_'.$id);
print '</td></tr>';

// UltimateImmoEquipementVideOrdures.
print '<tr class="oddeven">';
print '<td>' . $langs->trans("UltimateImmoEquipementVideOrdures") . '</td>';
print '<td align="center" width="20">&nbsp;</td>';

print '<td align="center" width="100">';
print ajax_constantonoff('ULTIMATE_IMMO_EQUIPEMENT_VIDEORDURES_'.$id);
print '</td></tr>';

// UltimateImmoEquipementAntenneTVcollective.
print '<tr class="oddeven">';
print '<td>' . $langs->trans("UltimateImmoEquipementAntenneTVcollective") . '</td>';
print '<td align="center" width="20">&nbsp;</td>';

print '<td align="center" width="100">';
print ajax_constantonoff('ULTIMATE_IMMO_EQUIPEMENT_ANTENNETVCOLLECTIVE_'.$id);
print '</td></tr>';

// UltimateImmoEquipementEspacesverts.
print '<tr class="oddeven">';
print '<td>' . $langs->trans("UltimateImmoEquipementEspacesverts") . '</td>';
print '<td align="center" width="20">&nbsp;</td>';

print '<td align="center" width="100">';
print ajax_constantonoff('ULTIMATE_IMMO_EQUIPEMENT_ESPACESVERTS_'.$id);
print '</td></tr>';

// UltimateImmoEquipementChauffageCollectif.
print '<tr class="oddeven">';
print '<td>' . $langs->trans("UltimateImmoEquipementChauffageCollectif") . '</td>';
print '<td align="center" width="20">&nbsp;</td>';

print '<td align="center" width="100">';
print ajax_constantonoff('ULTIMATE_IMMO_EQUIPEMENT_CHAUFFAGECOLLECTIF_'.$id);
print '</td></tr>';

// UltimateImmoEquipementEauChaudeCollective.
print '<tr class="oddeven">';
print '<td>' . $langs->trans("UltimateImmoEquipementEauChaudeCollective") . '</td>';
print '<td align="center" width="20">&nbsp;</td>';

print '<td align="center" width="100">';
print ajax_constantonoff('ULTIMATE_IMMO_EQUIPEMENT_EAUCHAUDECOLLECTIVE_'.$id);
print '</td></tr>';


print '</table>';

// Footer
llxFooter();
// Close database handler
$db->close();
?>
