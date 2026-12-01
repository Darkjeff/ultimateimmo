<?php
/* Copyright (C) 2001-2006 Rodolphe Quiedeville <rodolphe@quiedeville.org>
 * Copyright (C) 2004-2005 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2013      Olivier Geffroy      <jeff@jeffinfo.com>
 * Copyright (C) 2018-2019 Philippe GRAND 	    <philippe.grand@atoo-net.com>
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
 * \file htdocs/compta/ventilation/index.php
 * \ingroup compta
 * \brief Page accueil ventilation
 */

// Load Dolibarr environment through the bootstrap of the module
if (!file_exists(__DIR__.'/../core/bootstrap.php')) {
	die('Module ultimateimmo is not installed or the bootstrap is missing.');
}
require_once __DIR__.'/../core/bootstrap.php';


// Class
require_once (DOL_DOCUMENT_ROOT . "/core/lib/date.lib.php");


// Load traductions files requiredby by page
$langs->loadLangs(array("ultimateimmo@ultimateimmo","other","bills"));

// Filter
$year = $_GET ["year"];
if ($year == 0)
{
	$year_current = strftime ( "%Y", time () );
	$year_start = $year_current;
}
else
{
	$year_current = $year;
	$year_start = $year;
}

/*
 * View
 */
llxHeader ( '', 'Compta - Ventilation' );

$textprevyear = '<a href="' .dol_buildpath('/ultimateimmo/cost/cost_renter.php',1) . '?year=' . ($year_current - 1) . '">' . img_previous () . '</a>';
$textnextyear = '<a href="' .dol_buildpath('/ultimateimmo/cost/cost_renter.php',1) . '?year=' . ($year_current + 1) . '">' . img_next () . '</a>';

print_fiche_titre ( $langs->trans("RenterCost")." ".$textprevyear." ".$langs->trans("Year")." ".$year_start." ".$textnextyear);

print '<table border="0" width="100%" class="notopnoleftnoright">';
print '<tr><td valign="top" width="30%" class="notopnoleft">';

$y = $year_current;
$months_list = [];
for($month_num = 1; $month_num <= 12 ; $month_num++)
{
	$months_list[$month_num] = date('F', mktime(0, 0, 0, $month_num, 10));
}

print "</table>\n";
print '</td><td valign="top" width="70%" class="notopnoleftnoright">';
print '</td><td valign="top" width="70%" class="notopnoleftnoright"></td>';
print '</tr><tr><td colspan=2>';
print "\n<br>\n";
print '<table class="noborder" width="100%">';
print '<tr class="liste_titre"><td width=10%>'.$langs->trans("ImmoCostPaiementChargelocataire").'</td>';
foreach( $months_list as $month_name )
{
	print '<td align="right">'.$langs->trans($month_name).'</td>';
}

print '<td align="right"><b>'.$langs->trans("Total").'</b></td></tr>';

$sql = 'SELECT ii.label AS nom_immeuble';
foreach( $months_list as $month_num => $month_name )
{
	$sql .= ', ROUND(SUM(case when MONTH(lo.date_echeance)='.$month_num.' then lo.chargesamount else 0 end),2) AS month_'.$month_num;
}
$sql .= ' FROM ' . MAIN_DB_PREFIX . 'ultimateimmo_immoreceipt as lo';
$sql .= ' , ' . MAIN_DB_PREFIX . 'ultimateimmo_immoproperty as ll';
$sql .= ' , ' . MAIN_DB_PREFIX . 'ultimateimmo_building as ii';
$sql .= ' WHERE lo.date_echeance >= \'' . $db->idate ( dol_get_first_day ( $y, 1, false ) ) . '\'';
$sql .= '  AND lo.date_echeance <= \'' . $db->idate ( dol_get_last_day ( $y, 12, false ) ) . '\'';
$sql .= '  AND lo.fk_property = ll.rowid AND ll.fk_property = ii.fk_property  ';
//$sql .= '  AND lo.paye = 1 ';
$sql .= ' GROUP BY ii.label';

$resql = $db->query ( $sql );
if ($resql)
{
	$i = 0;
	$num = $db->num_rows ( $resql );

	while ( $i < $num )
	{
		$row = $db->fetch_row ( $resql );
		$total = 0;

		print '<tr><td>' . $row [0] . '</td>';
		foreach( $months_list as $month_num => $month_name )
		{
			print '<td align="right">' . $row [$month_num] . '</td>';
			$total += $row [$month_num];
		}
		print '<td align="right"><b>' . $total . '</b></td>';
		print '</tr>';
		$i ++;
	}
	$db->free ( $resql );
}
else
{
	print $db->lasterror (); // affiche la derniere erreur sql
}
print "</table>\n";
print '</td><td valign="top" width="70%" class="notopnoleftnoright">';
print '</td><td valign="top" width="70%" class="notopnoleftnoright"></td>';
print '</tr>';

print '<tr><td colspan=2>';
print "\n<br>\n";
print '<table class="noborder" width="100%">';
print '<tr class="liste_titre"><td width=10%>'.$langs->trans("ImmoCostChargesReelLocataire").'</td>';
foreach( $months_list as $month_name )
{
	print '<td align="right">'.$langs->trans($month_name).'</td>';
}
print '<td align="right"><b>'.$langs->trans("Total").'</b></td></tr>';


$sql = "SELECT ii.label AS nom_immeuble";
foreach( $months_list as $month_num => $month_name )
{
	$sql .= ', ROUND(SUM(case when MONTH(ic.date_start)='.$month_num.' then ic.amount else 0 end),2) AS month_'.$month_num;
}
$sql .= " FROM " . MAIN_DB_PREFIX . "ultimateimmo_immocost as ic";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_immocost_type as it";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_immoproperty as ll";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_building as ii";
$sql .= " WHERE ic.date_start >= '" . $db->idate ( dol_get_first_day ( $y, 1, false ) ) . "'";
$sql .= "  AND ic.date_start <= '" . $db->idate ( dol_get_last_day ( $y, 12, false ) ) . "'";
$sql .= "  AND ic.fk_cost_type = it.rowid ";
$sql .= "  AND it.rowid   = 	12 ";
$sql .= "  AND ic.fk_property = ll.rowid AND ll.fk_property = ii.fk_property ";
$sql .= " GROUP BY  ii.label";


$resql = $db->query ( $sql );
if ($resql)
{
	$i = 0;
	$num = $db->num_rows ( $resql );

	while ( $i < $num )
	{
		$row = $db->fetch_row ( $resql );
		$total = 0;

		print '<tr class="oddeven"><td>' . $row [0] . '</td>';
		foreach( $months_list as $month_num => $month_name )
		{
			print '<td align="right">' . $row [$month_num] . '</td>';
			$total += $row [$month_num];
		}
		print '<td align="right"><b>' . $total . '</b></td>';
		print '</tr>';
		$i ++;
	}
	$db->free ( $resql );
}
else
{
	print $db->lasterror (); // affiche la derniere erreur sql
}


print "</table>\n";
print '</td><td valign="top" width="70%" class="notopnoleftnoright">';
print '</td><td valign="top" width="70%" class="notopnoleftnoright"></td>';
print '</tr>';

$value_array=array();

$sql = "SELECT ii.label AS nom_immeuble";
foreach( $months_list as $month_num => $month_name )
{
	$sql .= ', ROUND(SUM(case when MONTH(lo.date_echeance)='.$month_num.' then lo.chargesamount else 0 end),2) AS month_'.$month_num;
}
$sql .= " FROM " . MAIN_DB_PREFIX . "ultimateimmo_immoreceipt as lo";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_immoproperty as ll";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_building as ii";
$sql .= " WHERE lo.date_echeance >= '" . $db->idate ( dol_get_first_day ( $y, 1, false ) ) . "'";
$sql .= "  AND lo.date_echeance <= '" . $db->idate ( dol_get_last_day ( $y, 12, false ) ) . "'";
$sql .= "  AND lo.fk_property = ll.rowid AND ll.fk_property = ii.fk_property ";
//$sql .= "  AND lo.paye = 1 ";
$sql .= " GROUP BY  ii.label";

$resqlencaissement = $db->query ( $sql );

$sql = "SELECT ii.label AS nom_immeuble";
foreach( $months_list as $month_num => $month_name )
{
	$sql .= ', ROUND(SUM(case when MONTH(ic.date_start)='.$month_num.' then ic.amount else 0 end),2) AS month_'.$month_num;
}
$sql .= " FROM " . MAIN_DB_PREFIX . "ultimateimmo_immocost as ic";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_immocost_type as it";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_immoproperty as ll";
$sql .= " , " . MAIN_DB_PREFIX . "ultimateimmo_building as ii";
$sql .= " WHERE ic.date_start >= '" . $db->idate ( dol_get_first_day ( $y, 1, false ) ) . "'";
$sql .= "  AND ic.date_start <= '" . $db->idate ( dol_get_last_day ( $y, 12, false ) ) . "'";
$sql .= "  AND ic.fk_cost_type = it.rowid ";
$sql .= "  AND it.rowid   = 	12 ";
$sql .= "  AND ic.fk_property = ll.rowid AND ll.fk_property = ii.fk_property ";
$sql .= " GROUP BY  ii.label";

$resqlpaiement = $db->query ( $sql );
if ($resqlpaiement && $resqlencaissement)
{
	$i = 0;
	$num = max($db->num_rows ( $resqlencaissement ), $db->num_rows ( $resqlpaiement ));

	while ( $i < $num )
	{
		$rowencaissement = $db->fetch_row ( $resqlencaissement );
		$rowpaiement = $db->fetch_row ( $resqlpaiement );

		$value_array[$rowencaissement [0]][0] =  $rowencaissement [0];
		$value_array[$rowencaissement [0]][13] =  0;
		for ($j = 1; $j <= 12; $j++)
		{
			$value_array[$rowencaissement [0]][$j] = ($rowencaissement [$j] - $rowpaiement [$j]);
		}
		$i ++;
	}
	$db->free ( $resqlencaissement );
	$db->free ( $resqlpaiement );
}
else
{
	print $db->lasterror (); // affiche la derniere erreur sql
}
print '<tr><td colspan=2>';
print "\n<br>\n";
print '<table class="noborder" width="100%">';
print '<tr class="liste_titre"><td width=10%>'.$langs->trans("ImmoCostDifferentielCharge").'</td>';
foreach( $months_list as $month_name )
{
	print '<td align="right">'.$langs->trans($month_name).'</td>';
}
print '<td align="right"><b>'.$langs->trans("Total").'</b></td></tr>';


foreach( $value_array as $key=>$val )
{
	print '<tr class="oddeven"><td>' . $key. '</td>';
	foreach( $months_list as $month_num => $month_name )
	{
		print '<td align="right">' . $val [$month_num] . '</td>';
	}
	print '<td align="right"><b>' . $total . '</b></td>';
	print '</tr>';
	$i ++;
}
print "</table>\n";
print '</td><td valign="top" width="70%" class="notopnoleftnoright">';
print '</td><td valign="top" width="70%" class="notopnoleftnoright"></td>';
print '</tr>';


llxFooter('');
$db->close();

?>
