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
 * \file    .ci/dolibarr-runtime.php
 * \brief   Dolibarr runtime symbols used by the module code but defined
 *          only when the entry script htdocs/main.inc.php executes
 *          (constants of master.inc.php, page functions and the CSRF
 *          token helper of main.inc.php). The analysers never execute
 *          main.inc.php, so they load this file instead: PHPStan through
 *          .ci/phpstan-bootstrap.php, Phan through 'file_list' in
 *          .phan/config.php. The guards keep the file harmless against
 *          the real definitions.
 * \remarks Every new "unknown constant/function" failure of an analyser
 *          adds its symbol here with the signature copied from the core;
 *          silencing the analyser rule instead lets it stop checking
 *          real code.
 */

if (!defined('DOL_DOCUMENT_ROOT')) {
	define('DOL_DOCUMENT_ROOT', __DIR__ . '/../dolibarr/htdocs');
}
if (!defined('DOL_DATA_ROOT')) {
	define('DOL_DATA_ROOT', __DIR__ . '/../dolibarr/documents');
}
if (!defined('DOL_URL_ROOT')) {
	define('DOL_URL_ROOT', '');
}
if (!defined('DOL_MAIN_URL_ROOT')) {
	define('DOL_MAIN_URL_ROOT', '');
}
if (!defined('MAIN_DB_PREFIX')) {
	define('MAIN_DB_PREFIX', 'llx_');
}
// Version of the Dolibarr core the CI analyses the module against (see
// DOLIBARR_REF in .github/workflows/analyse.yml); master.inc.php
// defines it only when an entry script runs.
if (!defined('DOL_VERSION')) {
	define('DOL_VERSION', '24.0.4');
}
// Signatures copied from htdocs/main.inc.php of the Dolibarr 24.0 branch.
if (!defined('ROWS_3')) {
	define('ROWS_3', 3);
}

// Signatures copied from htdocs/main.inc.php of the Dolibarr 24.0 branch.
if (!function_exists('llxHeader')) {
	/**
	 * @param string $head
	 * @param string $title
	 * @param string $help_url
	 * @param string $target
	 * @param int $disablejs
	 * @param int $disablehead
	 * @param string|array $arrayofjs
	 * @param string|array $arrayofcss
	 * @param string $morequerystring
	 * @param string $morecssonbody
	 * @param string $replacemainareaby
	 * @param int $disablenofollow
	 * @param int $disablenoindex
	 * @return void
	 */
	function llxHeader($head = '', $title = '', $help_url = '', $target = '', $disablejs = 0, $disablehead = 0, $arrayofjs = '', $arrayofcss = '', $morequerystring = '', $morecssonbody = '', $replacemainareaby = '', $disablenofollow = 0, $disablenoindex = 0)
	{
	}
}
if (!function_exists('llxFooter')) {
	/**
	 * @param string $comment
	 * @param string $zone
	 * @param int $disabledoutputofmessages
	 * @return void
	 */
	function llxFooter($comment = '', $zone = 'private', $disabledoutputofmessages = 0)
	{
	}
}
if (!function_exists('newToken')) {
	/**
	 * @return string
	 */
	function newToken()
	{
		return '';
	}
}
if (!function_exists('top_httphead')) {
	/**
	 * @param string    $contenttype  Content type. For example, 'text/html'
	 * @param int<0,1>  $forcenocache Force disabling of cache for the page
	 * @return void
	 */
	function top_httphead($contenttype = 'text/html', $forcenocache = 0)
	{
	}
}
if (!function_exists('top_htmlhead')) {
	/**
	 * @param string      $head            Optional head lines
	 * @param string      $title           HTML title
	 * @param int<0,2>    $disablejs       Disable js output (1) or disable output except jquery (2)
	 * @param int<0,1>    $disablehead     Disable head output
	 * @param string[]    $arrayofjs       Array of complementary js files
	 * @param string[]    $arrayofcss      Array of complementary css files
	 * @param int<0,1>    $disableforlogin Do not load heavy js and css for login pages
	 * @param int<0,1>    $disablenofollow Disable nofollow tag for meta robots
	 * @param int<0,1>    $disablenoindex  Disable noindex tag for meta robots
	 * @return void
	 */
	function top_htmlhead($head, $title = '', $disablejs = 0, $disablehead = 0, $arrayofjs = array(), $arrayofcss = array(), $disableforlogin = 0, $disablenofollow = 0, $disablenoindex = 0)
	{
	}
}
