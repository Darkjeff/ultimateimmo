<?php
/* Copyright (C) 2001-2006 Rodolphe Quiedeville <rodolphe@quiedeville.org>
 * Copyright (C) 2004-2005 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2013      Olivier Geffroy      <jeff@jeffinfo.com>
 * Copyright (C) 2018-2021 Philippe GRAND       <philippe.grand@atoo-net.com>
 * Copyright (C) 2020      Thomas OURSEL         <contact@ogest.fr>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA 02111-1307, USA.
 */

/**
 * \file httpdocs/custom/ultimateimmo/receipt/payment/stats.php
 * \ingroup ultimateimmo
 * \brief Page accueil encaissement
 */

// Load Dolibarr environment through the bootstrap of the module
if (!file_exists(__DIR__.'/../core/bootstrap.php')) {
	die('Module ultimateimmo is not installed or the bootstrap is missing.');
}
require_once __DIR__.'/../core/bootstrap.php';

// Class
require_once (DOL_DOCUMENT_ROOT . "/core/lib/date.lib.php");

// Load traductions files requiredby by page
$langs->loadLangs(array("ultimateimmo@ultimateimmo", "other", "bills"));

// Filter
$year = (int)GETPOST("year", 'int');
if ($year == 0) {
	$year_current = (int)strftime("%Y", time());
	$year_start = $year_current;
} else {
	$year_current = $year;
	$year_start = $year;
}

/*
 * View
 */
llxHeader('', 'Encaissement - Stats');

$textprevyear = '<a href="' . dol_buildpath('/ultimateimmo/payment/stats.php', 1) . '?year=' . ($year_current - 1) . '">' . img_previous() . '</a>';
$textnextyear = '<a href="' . dol_buildpath('/ultimateimmo/payment/stats.php', 1) . '?year=' . ($year_current + 1) . '">' . img_next() . '</a>';

print load_fiche_titre($langs->trans("ImmoPaymentTitle") . " " . $textprevyear . " " . $langs->trans("Year") . " " . $year_start . " " . $textnextyear);

print '<table border="0" width="100%" class="notopnoleftnoright">';
print '<tr><td valign="top" width="30%" class="notopnoleft">';

$y = $year_current;
$months_list = [];
for ($month_num = 1; $month_num <= 12; $month_num++) {
	$months_list[$month_num] = date('F', mktime(0, 0, 0, $month_num, 10));
}

print '</td><td valign="top" width="70%" class="notopnoleftnoright"></td></tr>';
print '<table class="noborder" width="100%">';
print '<tr class="liste_titre"><td width=10%>' . $langs->trans("Appartement") . '</td>';
foreach ($months_list as $month_name) {
	print '<td align="right">' . $langs->trans($month_name) . '</td>';
}
print '<td align="right"><b>' . $langs->trans("Total") . '</b></td></tr>';

$sql = "SELECT ll.label AS nom_local";
foreach ($months_list as $month_num => $month_name) {
	$sql .= ', ROUND(SUM(case when MONTH(lp.date_payment)=' . $month_num . ' then lp.amount else 0 end),2) AS month_' . $month_num;
}
$sql .= " FROM " . MAIN_DB_PREFIX . "ultimateimmo_immopayment as lp";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_immoproperty as ll";
$sql .= " WHERE lp.date_payment >= '" . $db->idate(dol_get_first_day($y, 1, false)) . "'";
$sql .= "  AND lp.date_payment <= '" . $db->idate(dol_get_last_day($y, 12, false)) . "'";
$sql .= "  AND lp.fk_property = ll.rowid ";
/*if ($user->id != 1) {
	$sql .= " AND ll.fk_owner=".$user->id;
}*/

$sql .= " GROUP BY ll.label";

$resql = $db->query($sql);
if ($resql) {
	$i = 0;
	$num = $db->num_rows($resql);

	while ($i < $num) {
		$row = $db->fetch_row($resql);
		$total = 0;

		print '<tr class="oddeven"><td>' . $row[0] . '</td>';
		foreach ($months_list as $month_num => $month_name) {
			print '<td align="right">' . $row[$month_num] . '</td>';
			$total += $row[$month_num];
		}
		print '<td align="right"><b>' . $total . '</b></td>';
		print '</tr>';
		$i++;
	}
	$db->free($resql);
} else {
	print $db->lasterror(); // affiche la derniere erreur sql
}

print "</table>\n";
print '</td><td valign="top" width="70%" class="notopnoleftnoright">';
print '</td><td valign="top" width="70%" class="notopnoleftnoright"></td>';
print '</tr><tr><td colspan=2>';
print "\n<br>\n";
print '<table class="noborder" width="100%">';
print '<tr class="liste_titre"><td width=10%>' . $langs->trans("Total") . '</td>';
foreach ($months_list as $month_name) {
	print '<td align="right">' . $langs->trans($month_name) . '</td>';
}
print '<td align="right"><b>' . $langs->trans("Total") . '</b></td></tr>';

$sql = "SELECT own.firstname AS Proprio";
foreach ($months_list as $month_num => $month_name) {
	$sql .= ', ROUND(SUM(case when MONTH(lp.date_payment)=' . $month_num . ' then lp.amount else 0 end),2) AS month_' . $month_num;
}
$sql .= " FROM " . MAIN_DB_PREFIX . "ultimateimmo_immopayment as lp";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_immoowner as own";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_immoproperty as ll";
$sql .= " WHERE lp.date_payment >= '" . $db->idate(dol_get_first_day($y, 1, false)) . "'";
$sql .= "  AND lp.date_payment <= '" . $db->idate(dol_get_last_day($y, 12, false)) . "'";
$sql .= "  AND lp.fk_property = ll.rowid ";
$sql .= "  AND ll.fk_owner = own.rowid ";
/*if ($user->id != 1) {
	$sql .= " AND ll.fk_owner=".$user->id;
}*/
$sql .= " GROUP BY ll.fk_owner";

$resql = $db->query($sql);
if ($resql) {
	$i = 0;
	$num = $db->num_rows($resql);

	while ($i < $num) {

		$row = $db->fetch_row($resql);
		$total = 0;

		print '<tr class="oddeven"><td>' . $row[0] . '</td>';
		foreach ($months_list as $month_num => $month_name) {
			print '<td align="right">' . $row[$month_num] . '</td>';
			$total += $row[$month_num];
		}
		print '<td align="right"><b>' . $total . '</b></td>';
		print '</tr>';
		$i++;
	}
	$db->free($resql);
} else {
	print $db->lasterror(); // affiche la derniere erreur sql
}

print "</table>\n";

print '</td></tr></table>';

llxFooter();
$db->close();
