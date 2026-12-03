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
 * \file    test/phpunit/UltimateimmoApiTest.php
 * \brief   PHPUnit cases of the module API backend: the route permission
 *          matrix of Ultimateimmo::checkRouteRight() against the two users
 *          the CI instance carries (the admin holding every module right,
 *          and the read-only api user built by
 *          .ci/scripts/activate-module.php), and the payload guards of one
 *          api helper class. The file bootstraps itself the way
 *          htdocs/api/index.php does, against the htdocs of the instance
 *          (DOLIBARR_HTDOCS, see .github/workflows/test.yml), so the cases
 *          run on both Dolibarr versions of the test matrix.
 */

use PHPUnit\Framework\TestCase;
use Luracast\Restler\RestException;

if (PHP_SAPI !== 'cli') {
	echo "Error: this test must be run from the command line.\n";
	exit(1);
}

// PHPUnit includes this file from a method of its own, so the file
// scope here is a function scope: the core test files
// (test/phpunit/*.php) bind the Dolibarr globals by hand before the
// master include, and master.inc.php then writes into the real
// globals instead of into local variables of the loader.
global $conf, $db, $langs, $user;

$htdocs = getenv('DOLIBARR_HTDOCS');
if (!$htdocs || !file_exists($htdocs . '/master.inc.php')) {
	fwrite(STDERR, 'DOLIBARR_HTDOCS does not point at an htdocs directory (got "' . $htdocs . '")' . "\n");
	exit(2);
}

require_once $htdocs . '/master.inc.php';

// The api runtime of htdocs/api/index.php, so the api classes and the
// RestException they throw behave exactly as under the REST API.
require_once DOL_DOCUMENT_ROOT . '/includes/restler/framework/Luracast/Restler/AutoLoader.php';
spl_autoload_register(Luracast\Restler\AutoLoader::instance());
require_once DOL_DOCUMENT_ROOT . '/api/class/api.class.php';
require_once DOL_DOCUMENT_ROOT . '/api/class/api_access.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions2.lib.php';
dol_include_once('/ultimateimmo/class/api_ultimateimmo.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immocompteur.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immorenter.class.php');

// The MCP tools class extends the core McpTool class of the ai
// module, which the releases before 24.0 do not ship: the classes
// load here only when the release carries them, and the MCP test
// case skips itself otherwise.
if (file_exists(DOL_DOCUMENT_ROOT . '/ai/class/mcptool.class.php')) {
	require_once DOL_DOCUMENT_ROOT . '/ai/class/mcptool.class.php';
	dol_include_once('/ultimateimmo/class/ultimateimmomcptools.class.php');
}

/**
 * PHPUnit cases of the ultimateimmo API backend.
 *
 * @backupGlobals disabled
 * @remarks backupGlobals must be disabled to keep db, conf and user.
 */
final class UltimateimmoApiTest extends TestCase
{
	/**
	 * @var DoliDB $db Database handler of the CI instance
	 */
	private $db;

	protected function setUp(): void
	{
		global $db;
		$this->db = $db;
	}

	/**
	 * Load a CI user and its rights.
	 *
	 * @param int    $id    User id, 0 to load by login
	 * @param string $login Login when the id is 0
	 * @return User The loaded user with its rights
	 */
	private function loadCiUser($id, $login = '')
	{
		$user = new User($this->db);
		$this->assertGreaterThan(0, $user->fetch($id, $login), 'Cannot load the CI user (id ' . $id . ', login "' . $login . '")');
		$user->loadRights();
		return $user;
	}

	/**
	 * The admin of the CI instance holds every module right (see
	 * activate-module.php), so every route of the map answers read, and
	 * the crud routes answer write and delete as well. The routes
	 * without crud stay refused even for the admin: the map is the
	 * single source of truth of the route permissions.
	 */
	public function testAdminHoldsEveryRouteOfTheMap()
	{
		Ultimateimmo::setActingUser($this->loadCiUser(1));

		$checked = 0;
		foreach (Ultimateimmo::$routes as $route => $routedef) {
			$this->assertTrue(Ultimateimmo::checkRouteRight($route, 'read'), 'read of route ' . $route);
			if (!empty($routedef['crud'])) {
				$this->assertTrue(Ultimateimmo::checkRouteRight($route, 'write'), 'write of route ' . $route);
				$this->assertTrue(Ultimateimmo::checkRouteRight($route, 'delete'), 'delete of route ' . $route);
			} else {
				$this->assertFalse(Ultimateimmo::checkRouteRight($route, 'write'), 'write of the read-only route ' . $route);
				$this->assertFalse(Ultimateimmo::checkRouteRight($route, 'delete'), 'delete of the read-only route ' . $route);
			}
			$checked++;
		}
		$this->assertSame(18, $checked, 'The routes map must stay complete');

		// An unknown route or mode answers false, never a crash.
		$this->assertFalse(Ultimateimmo::checkRouteRight('immoowners', 'unknown'), 'An unknown mode must answer false');
		$this->assertFalse(Ultimateimmo::checkRouteRight('nosuchroute', 'read'), 'An unknown route must answer false');
	}

	/**
	 * The read-only api user of the CI instance holds the module level
	 * read right only, so exactly the routes of the family '' answer
	 * read, and no route answers write or delete.
	 */
	public function testReadOnlyUserHoldsOnlyTheModuleLevelReadRight()
	{
		Ultimateimmo::setActingUser($this->loadCiUser(0, 'ultimateimmoapi'));

		foreach (Ultimateimmo::$routes as $route => $routedef) {
			$this->assertSame($routedef['family'] === '', Ultimateimmo::checkRouteRight($route, 'read'), 'read of route ' . $route);
			$this->assertFalse(Ultimateimmo::checkRouteRight($route, 'write'), 'write of route ' . $route);
			$this->assertFalse(Ultimateimmo::checkRouteRight($route, 'delete'), 'delete of route ' . $route);
		}
	}

	/**
	 * The validate guard of the immocompteurs helper refuses a payload
	 * without its mandatory fields and answers the mandatory part of a
	 * complete payload.
	 */
	public function testValidateRefusesAPayloadWithoutItsMandatoryFields()
	{
		$api = new UltimateimmoApiImmocompteur($this->db);
		$validate = new ReflectionMethod('UltimateimmoApiImmocompteur', '_validateImmocompteur');
		$validate->setAccessible(true);

		try {
			$validate->invoke($api, array('compteur_type_id' => 1, 'date_relever' => '2026-12-02'));
			$this->fail('A payload without the mandatory ref must be refused');
		} catch (RestException $e) {
			$this->assertSame(400, $e->getCode());
			$this->assertStringContainsString('ref', $e->getMessage());
		}

		$validated = $validate->invoke($api, array('ref' => 'UITESTAPI', 'compteur_type_id' => 1, 'date_relever' => '2026-12-02'));
		$keys = array_keys($validated);
		$expected = array('ref', 'compteur_type_id', 'date_relever');
		sort($keys);
		sort($expected);
		$this->assertSame($expected, $keys, 'The validated payload carries the mandatory fields only');
	}

	/**
	 * The phase 2 generate route refuses a payload without its
	 * mandatory fields before it touches the database: the rentids
	 * array and the three period dates, the unix timestamps the CRUD
	 * create routes read too.
	 */
	public function testGenerateRefusesAPayloadWithoutItsMandatoryFields()
	{
		Ultimateimmo::setActingUser($this->loadCiUser(1));
		$api = new UltimateimmoApiImmoreceipt($this->db);

		$payloads = array(
			'no payload at all' => null,
			'no rentids' => array('date_echeance' => 1, 'date_start' => 1, 'date_end' => 1),
			'an empty rentids' => array('rentids' => array(), 'date_echeance' => 1, 'date_start' => 1, 'date_end' => 1),
			'a scalar rentids' => array('rentids' => 1, 'date_echeance' => 1, 'date_start' => 1, 'date_end' => 1),
			'no date_echeance' => array('rentids' => array(1), 'date_start' => 1, 'date_end' => 1),
			'no date_start' => array('rentids' => array(1), 'date_echeance' => 1, 'date_end' => 1),
			'no date_end' => array('rentids' => array(1), 'date_echeance' => 1, 'date_start' => 1),
		);
		foreach ($payloads as $what => $payload) {
			try {
				$api->generate($payload);
				$this->fail('generate() must refuse a payload with ' . $what);
			} catch (RestException $e) {
				$this->assertSame(400, $e->getCode(), 'generate() must answer 400 on ' . $what);
			}
		}
	}

	/**
	 * The value guard of the api classes sanitizes a normal field, and
	 * Dolibarr 24 also refuses the protected properties of an object
	 * in an api payload. The refusal asserts only from 24 on: verified
	 * against the released api.class.php of 20.0.4 to 23.0.4, which
	 * pass the value, while 24.0.4 throws the 400.
	 */
	public function testCheckValForAPISanitizesValuesAndGuardsProtectedProperties()
	{
		$api = new UltimateimmoApiImmocompteur($this->db);
		$checkval = new ReflectionMethod('UltimateimmoApiImmocompteur', '_checkValForAPI');
		$checkval->setAccessible(true);

		// A normal field is sanitized on every Dolibarr version.
		$this->assertSame('UITESTAPI', $checkval->invoke($api, 'ref', 'UITESTAPI', $api->immocompteur));

		$refused = false;
		try {
			$checkval->invoke($api, 'db', 'x', $api->immocompteur);
		} catch (RestException $e) {
			$this->assertSame(400, $e->getCode());
			$refused = true;
		}
		if (version_compare(DOL_VERSION, '24.0.0', '>=')) {
			$this->assertTrue($refused, 'Dolibarr ' . DOL_VERSION . ' must refuse the db property in an api payload');
		} else {
			$this->assertFalse($refused, 'Dolibarr ' . DOL_VERSION . ' has no forbidden property list in _checkValForAPI yet');
		}
	}

	/**
	 * A get of an id no row carries answers the 404 of the routes: the
	 * module fetch methods report a missing row as a negative value
	 * (the truthiness check of the template let that value through as
	 * a 200 with an empty object).
	 */
	public function testGetOfAMissingIdAnswers404()
	{
		$user = $this->loadCiUser(1);
		Ultimateimmo::setActingUser($user);
		// DolibarrApi::_checkAccessToResource reads the user of the
		// api access, not the acting user: the REST api sets it during
		// the authentication, the CLI test sets it by hand.
		DolibarrApiAccess::$user = $user;

		$api = new UltimateimmoApiImmorenter($this->db);
		try {
			$api->get(999999999);
			$this->fail('The get of a missing id must answer 404');
		} catch (RestException $e) {
			$this->assertSame(404, $e->getCode());
		}
	}

	/**
	 * The extrafields probe answers true exactly on the Dolibarr
	 * versions providing DolibarrApi::_checkValExtrafieldsForAPI:
	 * verified against the released api.class.php of 20.0.4 to 23.0.4
	 * (no such method) and 24.0.4 (method present).
	 */
	public function testExtrafieldsProbeFollowsTheDolibarrVersion()
	{
		$api = new UltimateimmoApiImmocompteur($this->db);
		$this->assertSame(version_compare(DOL_VERSION, '24.0.0', '>='), Ultimateimmo::hasExtrafieldsApiCheck($api), 'The probe must answer true exactly on the versions carrying the method');
	}

	/**
	 * The MCP tools of the module answer the authorizations picture of
	 * the service user, carry the tools of every crud route family and
	 * no tool of the dict routes, and refuse an operation the user
	 * lacks the right for the same way the REST routes do. The core
	 * McpTool base class ships with the ai module (24.0 and newer),
	 * so the case skips itself on the releases without it.
	 */
	public function testMcpToolsAnswerTheAuthorizationsMatrix()
	{
		if (!class_exists('McpTool')) {
			$this->markTestSkipped('No core McpTool class in this Dolibarr: the ai module ships it from 24.0');
		}
		global $conf;

		$user = $this->loadCiUser(1);
		$tools = new UltimateimmoMcpTools($this->db, $user, $conf);

		$definitions = $tools->getDefinitions();
		$names = array();
		foreach ($definitions as $definition) {
			$names[] = $definition['name'];
		}
		$this->assertContains('ultimateimmo_authorizations', $names, 'The definitions must carry the authorizations tool');
		$this->assertContains('ultimateimmo_immoowners_search', $names, 'The definitions must carry the tools of a route family');
		$this->assertNotContains('ultimateimmo_immopropertytypes_save', $names, 'The dict routes carry no save tool');

		$answer = $tools->execute('ultimateimmo_authorizations', array());
		$this->assertIsArray($answer, 'The authorizations tool must answer an array');
		$this->assertSame('ultimateimmo', $answer['module'], 'The authorizations tool must answer the module picture');
		$this->assertNotEmpty($answer['routes'], 'The authorizations tool must answer the route matrix');

		$refused = $tools->execute('ultimateimmo_immoowners_get', array('id' => 999999999));
		$this->assertIsArray($refused, 'The get tool must answer the missing record as an error array');
		$this->assertArrayHasKey('error', $refused, 'The get tool must answer the missing record as an error');
		$this->assertStringContainsString('404', $refused['error'], 'The get tool must answer the 404 of the missing record');

		$readonly = $this->loadCiUser(0, 'ultimateimmoapi');
		$toolsro = new UltimateimmoMcpTools($this->db, $readonly, $conf);
		$refusedwrite = $toolsro->execute('ultimateimmo_immoowners_save', array('data' => array('ref' => 'CISMCP-REFUSED')));
		$this->assertIsArray($refusedwrite, 'The save tool of the read-only user must answer an error array');
		$this->assertArrayHasKey('error', $refusedwrite, 'The save tool must refuse the read-only user');
		$this->assertStringContainsString('write right', $refusedwrite['error'], 'The refusal must name the missing right');
	}

	/**
	 * One save/get/delete round trip through the MCP tools, the same
	 * walk the api smoke drives over the MCP protocol on the releases
	 * carrying the ai module: in process the answer of a failing
	 * tool is the exception itself, so a defect the HTTP smoke can
	 * only name as an internal error fails here with its message.
	 */
	public function testMcpToolsWalkOneCrudRoundTrip()
	{
		if (!class_exists('McpTool')) {
			$this->markTestSkipped('No core McpTool class in this Dolibarr: the ai module ships it from 24.0');
		}
		global $conf;

		$user = $this->loadCiUser(1);
		$tools = new UltimateimmoMcpTools($this->db, $user, $conf);

		$answer = $tools->execute('ultimateimmo_immoowners_save', array('data' => array(
			'ref' => 'CISMMCP-TEST-OWNER',
			'civility_id' => 3,
			'firstname' => 'Marie',
			'lastname' => 'Cismcp',
			'email' => 'cismcp-test-owner@example.com',
			'address' => '1 rue de la Gare',
			'zip' => '75001',
			'town' => 'Paris',
			'phone' => '0102030405',
			'status' => 1,
		)));
		$this->assertIsArray($answer, 'The save tool must answer an array, the type the MCP handler returns');
		$this->assertArrayHasKey('id', $answer, 'The save tool must answer the id of the new record');
		$this->assertIsInt($answer['id'], 'The save tool must answer the id of the new record');
		$this->assertGreaterThan(0, $answer['id'], 'The save tool must answer a real id');
		$ownerid = $answer['id'];

		$owner = $tools->execute('ultimateimmo_immoowners_get', array('id' => $ownerid));
		$this->assertIsArray($owner, 'The get tool must answer the record fields as an array, the type the MCP handler returns');
		$this->assertSame('CISMMCP-TEST-OWNER', $owner['ref'], 'The get tool must answer the record as the save tool wrote it');

		$deleted = $tools->execute('ultimateimmo_immoowners_delete', array('id' => $ownerid));
		$this->assertIsArray($deleted, 'The delete tool must answer the success array of the route');
		$this->assertSame(200, $deleted['success']['code'], 'The delete tool must answer the success code of the route');

		$missing = $tools->execute('ultimateimmo_immoowners_get', array('id' => $ownerid));
		$this->assertIsArray($missing, 'The get tool must answer the missing record as an error array');
		$this->assertStringContainsString('404', $missing['error'], 'The get tool must answer the 404 of the deleted record');
	}
}
