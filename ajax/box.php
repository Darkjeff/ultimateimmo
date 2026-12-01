<?php
/*
 * Copyright (C) 2019-2020 Fabien Fernandes Alves   <fabien@code42.fr>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

 if (! defined('NOTOKENRENEWAL')) define('NOTOKENRENEWAL', '1'); // Disables token renewal
 if (! defined('NOREQUIREMENU'))  define('NOREQUIREMENU', '1');
 if (! defined('NOREQUIREHTML'))  define('NOREQUIREHTML', '1');
 if (! defined('NOREQUIREAJAX'))  define('NOREQUIREAJAX', '1');
 if (! defined('NOREQUIRESOC'))   define('NOREQUIRESOC', '1');

// Load Dolibarr environment through the bootstrap of the module
if (!file_exists(__DIR__.'/../core/bootstrap.php')) {
	die('Module ultimateimmo is not installed or the bootstrap is missing.');
}
require_once __DIR__.'/../core/bootstrap.php';
}

dol_include_once('ultimateimmo/class/ultimateimmo_infobox.class.php');



 $boxid=GETPOST('boxid', 'int');
 $boxorder=GETPOST('boxorder');
 $userid=GETPOST('userid');
 $zone=GETPOST('zone', 'int');
 $userid=GETPOST('userid', 'int');


 /*
  * View
  */

 top_httphead();

 print '<!-- Ajax page called with url '.dol_escape_htmltag($_SERVER["PHP_SELF"]).'?'.dol_escape_htmltag($_SERVER["QUERY_STRING"]).' -->'."\n";

 // Add a box
if ($boxid > 0 && $zone !='' && $userid > 0)
{
	$tmp=explode('-', $boxorder);
	$nbboxonleft=substr_count($tmp[0], ',');
	$nbboxonright=substr_count($tmp[1], ',');
	print $nbboxonleft.'-'.$nbboxonright;
	if ($nbboxonleft > $nbboxonright) $boxorder=preg_replace('/B:/', 'B:'.$boxid.',', $boxorder);    // Insert id of new box into list
	else $boxorder=preg_replace('/^A:/', 'A:'.$boxid.',', $boxorder);    // Insert id of new box into list
}

 // Registering the location of boxes after a move
if ($boxorder && $zone != '' &&  $userid > 0)
{
	// boxorder value is the target order: "A:idboxA1,idboxA2,A-B:idboxB1,idboxB2,B"
	dol_syslog("AjaxBox boxorder=".$boxorder." zone=".$zone." userid=".$userid, LOG_DEBUG);

	$result=UltimateImmoInfoBox::InfoBox::saveboxorder($db, $zone, $boxorder, $userid);
	if ($result > 0)
	{
		$langs->load("boxes");
		if (! GETPOST('closing'))
		{
			setEventMessages($langs->trans("BoxAdded"), null);
		}
	}
}
