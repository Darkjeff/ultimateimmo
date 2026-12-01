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


// Load Dolibarr environment through the bootstrap of the module
if (!file_exists(__DIR__.'/../core/bootstrap.php')) {
	die('Module ultimateimmo is not installed or the bootstrap is missing.');
}
require_once __DIR__.'/../core/bootstrap.php';
}

dol_include_once('gestionparc/class/device.class.php');
dol_include_once('gestionparc/class/application.class.php');
dol_include_once('gestionparc/class/contact.class.php');
dol_include_once('gestionparc/lib/gestionparc.lib.php');

$element = GETPOST('element', 'alpha');
$mode = GETPOST('mode', 'alpha') ? GETPOST('mode', 'alpha') : 'simple';
$id = GETPOST('id', 'int');

if (!$element || !$id) {
    echo json_encode(['nodes' => [], 'edges' => []]);
    exit;
}

$ret = getNodesAndEdgesFromEquipment($mode, $id, $element);

echo json_encode($ret);