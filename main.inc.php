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
 * \file    main.inc.php
 * \ingroup ultimateimmo
 * \brief   Bootstrap of the module: locate and include the main.inc.php of Dolibarr.
 *
 * The pages of the module include main.inc.php through their existing
 * relative chains ("../main.inc.php", "../../main.inc.php"), which land
 * here whatever their depth below the root of the module. The core
 * main.inc.php is then located from __DIR__ (this file lives at the
 * root of the module), so it resolves the same deployed under
 * htdocs/custom/ultimateimmo, under htdocs/ultimateimmo or one level
 * deeper, whatever the working directory of the server process: the
 * include path of the core is never resolved against the cwd.
 */

// Candidates of the core main.inc.php, from the closest deploy root to
// the deepest, all resolved against this file.
$candidates = array(
	__DIR__ . '/../main.inc.php',       // htdocs/<module>
	__DIR__ . '/../../main.inc.php',    // htdocs/custom/<module>
	__DIR__ . '/../../../main.inc.php', // htdocs/<group>/<module>
);
$res = 0;
foreach ($candidates as $candidate) {
	if ($res) {
		break;
	}
	if (file_exists($candidate)) {
		$res = @include $candidate;
	}
}
if (!$res) die("Include of main fails");
