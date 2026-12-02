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


use Luracast\Restler\RestException;

dol_include_once('/ultimateimmo/class/ultimateimmoapi_immoowner.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immoproperty.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immobuilding.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immorenter.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immorent.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immoreceipt.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immopayment.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immocost.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immocostdetail.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immocosttype.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immocompteur.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immocompteurcost.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immoindice.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immoownertype.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immorentertype.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immopropertytype.class.php');
dol_include_once('/ultimateimmo/class/ultimateimmoapi_immocompteurtype.class.php');

/**
 * \file    ultimateimmo/class/api_ultimateimmo.class.php
 * \ingroup ultimateimmo
 * \brief   Routes of the module REST API.
 */

/**
 * API class of the ultimateimmo module.
 *
 * htdocs/api/index.php takes the first URL segment after /api/index.php/
 * as the module object, resolves it to a module directory, includes
 * class/api_<segment>.class.php of that directory and registers the class
 * named after the segment (24.0.4 also tries the Api suffix, 20.0.4 does
 * not, so the dispatchable name is Ultimateimmo on both). One dispatchable
 * class means one file: every route of the module lives here behind the
 * ultimateimmo/ prefix and delegates to the implementation helper of its
 * family, so no other api_*.class.php file of the module can end up
 * dispatched by a route it was never built for.
 *
 * @smart-auto-routing false
 * @access protected
 * @class  DolibarrApiAccess {@requires user,external}
 */
class Ultimateimmo extends DolibarrApi
{
	/**
	 * The module routes and the right family each one checks.
	 *
	 * Single source of truth of the API permissions: the route wrappers below,
	 * the implementation helpers and the authorizations answer all read this
	 * map. The family '' is the module level right, the dict routes are read
	 * only, every other family follows the endpoint table of SPECIFICATION.md
	 * (the right the corresponding card page checks today).
	 *
	 * @var array<string,array{family:string,crud:bool}>
	 */
	public static $routes = array(
		'immoowners' => array('family' => '', 'crud' => true),
		'immoproperties' => array('family' => 'property', 'crud' => true),
		'immobuildings' => array('family' => 'immobuilding', 'crud' => true),
		'immorenters' => array('family' => '', 'crud' => true),
		'immorents' => array('family' => 'rent', 'crud' => true),
		'immoreceipts' => array('family' => '', 'crud' => true),
		'immopayments' => array('family' => '', 'crud' => true),
		'immocosts' => array('family' => '', 'crud' => true),
		'immocostdetails' => array('family' => '', 'crud' => true),
		'immocosttypes' => array('family' => '', 'crud' => true),
		'immocompteurs' => array('family' => 'immocompteur', 'crud' => true),
		'immocompteurcosts' => array('family' => 'immocompteur', 'crud' => true),
		'immoindices' => array('family' => 'immoindice', 'crud' => true),
		'immoownertypes' => array('family' => '', 'crud' => true),
		'immorentertypes' => array('family' => '', 'crud' => true),
		'immopropertytypes' => array('family' => 'dict', 'crud' => false),
		'immocompteurtypes' => array('family' => 'dict', 'crud' => false),
		'authorizations' => array('family' => '', 'crud' => false),
	);

	/**
	 * The right families the descriptor declares, in the order of
	 * modUltimateimmo.class.php; the module level rows answer under the
	 * ultimateimmo key.
	 *
	 * @var string[]
	 */
	public static $rightsfamilies = array(
		'ultimateimmo', 'renter', 'rent', 'owner', 'property', 'receipt', 'payment', 'cost', 'cost_type', 'immocompteur', 'dict', 'immobuilding', 'immoindice', 'immocost'
	);

	/**
	 * @var User|null $actinguser User the rights are checked for when the
	 * routes run in process (integrated MCP server of Dolibarr 24); null
	 * under the REST API, where the user comes from DolibarrApiAccess.
	 */
	protected static $actinguser = null;

	/**
	 * Constructor
	 */
	public function __construct()
	{
		global $db;
		$this->db = $db;
	}

	/**
	 * Set the user the routes act for when they are called in process
	 * instead of through the REST API.
	 *
	 * @param User|null $user Acting user, null to fall back to the API user
	 * @return void
	 */
	public static function setActingUser($user)
	{
		self::$actinguser = $user;
	}

	/**
	 * The user whose rights a route check applies to.
	 *
	 * @return User|null The user the rights apply to, null when none
	 */
	public static function getActingUser()
	{
		if (is_object(self::$actinguser)) {
			return self::$actinguser;
		}
		return DolibarrApiAccess::$user;
	}

	/**
	 * Dolibarr 24 provides DolibarrApi::_checkValExtrafieldsForAPI while
	 * Dolibarr 20 does not. The probe goes through this object typed
	 * helper: the static analysis runs against the Dolibarr 24
	 * sources, where the method exists, and folds a direct
	 * method_exists($this, ...) probe on an api helper class into a
	 * constant true, which would drop the Dolibarr 20 branch of the
	 * callers. Through an untyped parameter the analysis cannot fold.
	 *
	 * @param object $api Api helper instance carrying the extrafields payload
	 * @return bool True when the running Dolibarr provides the check
	 */
	public static function hasExtrafieldsApiCheck($api)
	{
		return method_exists($api, '_checkValExtrafieldsForAPI');
	}

	/**
	 * Tell whether the acting user holds a mode of a right family.
	 *
	 * User::hasRight answers the raw rights value of loadRights, an
	 * integer 1 or 0 on every released Dolibarr, so the answer is cast
	 * here: the map stays the single source of truth of the api
	 * permissions and every caller (route wrapper, authorizations
	 * answer, PHPUnit case) can compare it to a bool.
	 *
	 * @param string $family Family, '' for the module level right
	 * @param string $mode   'read', 'write' or 'delete'
	 * @return bool True when the user holds the right
	 */
	public static function hasFamilyRight($family, $mode)
	{
		if ($mode !== 'read' && $mode !== 'write' && $mode !== 'delete') {
			return false;
		}
		$user = self::getActingUser();
		if (!is_object($user)) {
			return false;
		}
		if ($family === '') {
			return (bool) $user->hasRight('ultimateimmo', $mode);
		}
		return (bool) $user->hasRight('ultimateimmo', $family, $mode);
	}

	/**
	 * Tell whether the acting user may call a mode on a route.
	 *
	 * Every route wrapper, every helper and the authorizations answer go
	 * through here, so the route permissions have one single source of
	 * truth: the routes map of this class.
	 *
	 * @param string $route Route name, key of self::$routes
	 * @param string $mode  'read', 'write' or 'delete'
	 * @return bool True when the call is allowed
	 */
	public static function checkRouteRight($route, $mode)
	{
		if ($mode !== 'read' && $mode !== 'write' && $mode !== 'delete') {
			return false;
		}
		$routedef = isset(self::$routes[$route]) ? self::$routes[$route] : null;
		if (empty($routedef)) {
			return false;
		}
		if ($mode !== 'read' && empty($routedef['crud'])) {
			return false;
		}
		return self::hasFamilyRight($routedef['family'], $mode);
	}

	/**
	 * Get the ultimateimmo authorizations of the user of the API key.
	 *
	 * Answers the complete authorization picture of the module for that
	 * user: the module rights of the descriptor, and the methods each route
	 * accepts from that user. The core GET status answers the Dolibarr
	 * version only, no core route carries this.
	 *
	 * @return array<string,mixed> The authorization picture
	 *
	 * @throws RestException 403 Not allowed
	 *
	 * @url GET authorizations
	 */
	public function authorizations()
	{
		if (!self::checkRouteRight('authorizations', 'read')) {
			throw new RestException(403);
		}
		$user = self::getActingUser();

		$rights = array();
		foreach (self::$rightsfamilies as $family) {
			$modulefamily = ($family === 'ultimateimmo') ? '' : $family;
			$rights[$family] = array(
				'read' => self::hasFamilyRight($modulefamily, 'read'),
				'write' => self::hasFamilyRight($modulefamily, 'write'),
				'delete' => self::hasFamilyRight($modulefamily, 'delete')
			);
		}

		$routes = array();
		foreach (array_keys(self::$routes) as $route) {
			$routes[] = array(
				'route' => $route,
				'GET' => self::checkRouteRight($route, 'read'),
				'POST' => self::checkRouteRight($route, 'write'),
				'PUT' => self::checkRouteRight($route, 'write'),
				'DELETE' => self::checkRouteRight($route, 'delete')
			);
		}

		return array(
			'user' => array(
				'id' => (int) $user->id,
				'login' => (string) $user->login,
				'admin' => (bool) $user->admin,
				'socid' => (int) (empty($user->socid) ? 0 : $user->socid)
			),
			'module' => 'ultimateimmo',
			'rights' => $rights,
			'routes' => $routes
		);
	}

	/**
	 * The implementation helper of the immoowners routes.
	 *
	 * @return UltimateimmoApiImmoowner The helper
	 */
	private function immoownerapi()
	{
		return new UltimateimmoApiImmoowner($this->db);
	}

	/**
	 * Get properties of a immoowner object
	 *
	 * @param int $id ID of immoowner
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoOwner
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immoowners/{id}
	 */
	public function getImmoowner($id)
	{
		return $this->immoownerapi()->get($id);
	}

	/**
	 * List immoowners
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immoowner objects
	 * @phpstan-return array<int,ImmoOwner>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immoowners/
	 */
	public function listImmoowners($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immoownerapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immoowner object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immoowner
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immoowners/
	 */
	public function postImmoowner($request_data = null)
	{
		return $this->immoownerapi()->post($request_data);
	}

	/**
	 * Update a immoowner object
	 *
	 * @param int   $id           Id of immoowner to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoOwner
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immoowners/{id}
	 */
	public function putImmoowner($id, $request_data = null)
	{
		return $this->immoownerapi()->put($id, $request_data);
	}

	/**
	 * Delete a immoowner object
	 *
	 * @param int $id ImmoOwner ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immoowners/{id}
	 */
	public function deleteImmoowner($id)
	{
		return $this->immoownerapi()->delete($id);
	}

	/**
	 * The implementation helper of the immoproperties routes.
	 *
	 * @return UltimateimmoApiImmoproperty The helper
	 */
	private function immopropertyapi()
	{
		return new UltimateimmoApiImmoproperty($this->db);
	}

	/**
	 * Get properties of a immoproperty object
	 *
	 * @param int $id ID of immoproperty
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoProperty
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immoproperties/{id}
	 */
	public function getImmoproperty($id)
	{
		return $this->immopropertyapi()->get($id);
	}

	/**
	 * List immoproperties
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immoproperty objects
	 * @phpstan-return array<int,ImmoProperty>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immoproperties/
	 */
	public function listImmoproperties($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immopropertyapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immoproperty object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immoproperty
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immoproperties/
	 */
	public function postImmoproperty($request_data = null)
	{
		return $this->immopropertyapi()->post($request_data);
	}

	/**
	 * Update a immoproperty object
	 *
	 * @param int   $id           Id of immoproperty to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoProperty
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immoproperties/{id}
	 */
	public function putImmoproperty($id, $request_data = null)
	{
		return $this->immopropertyapi()->put($id, $request_data);
	}

	/**
	 * Delete a immoproperty object
	 *
	 * @param int $id ImmoProperty ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immoproperties/{id}
	 */
	public function deleteImmoproperty($id)
	{
		return $this->immopropertyapi()->delete($id);
	}

	/**
	 * The implementation helper of the immobuildings routes.
	 *
	 * @return UltimateimmoApiImmobuilding The helper
	 */
	private function immobuildingapi()
	{
		return new UltimateimmoApiImmobuilding($this->db);
	}

	/**
	 * Get properties of a immobuilding object
	 *
	 * @param int $id ID of immobuilding
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoBuilding
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immobuildings/{id}
	 */
	public function getImmobuilding($id)
	{
		return $this->immobuildingapi()->get($id);
	}

	/**
	 * List immobuildings
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immobuilding objects
	 * @phpstan-return array<int,ImmoBuilding>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immobuildings/
	 */
	public function listImmobuildings($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immobuildingapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immobuilding object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immobuilding
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immobuildings/
	 */
	public function postImmobuilding($request_data = null)
	{
		return $this->immobuildingapi()->post($request_data);
	}

	/**
	 * Update a immobuilding object
	 *
	 * @param int   $id           Id of immobuilding to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoBuilding
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immobuildings/{id}
	 */
	public function putImmobuilding($id, $request_data = null)
	{
		return $this->immobuildingapi()->put($id, $request_data);
	}

	/**
	 * Delete a immobuilding object
	 *
	 * @param int $id ImmoBuilding ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immobuildings/{id}
	 */
	public function deleteImmobuilding($id)
	{
		return $this->immobuildingapi()->delete($id);
	}

	/**
	 * The implementation helper of the immorenters routes.
	 *
	 * @return UltimateimmoApiImmorenter The helper
	 */
	private function immorenterapi()
	{
		return new UltimateimmoApiImmorenter($this->db);
	}

	/**
	 * Get properties of a immorenter object
	 *
	 * @param int $id ID of immorenter
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoRenter
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immorenters/{id}
	 */
	public function getImmorenter($id)
	{
		return $this->immorenterapi()->get($id);
	}

	/**
	 * List immorenters
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immorenter objects
	 * @phpstan-return array<int,ImmoRenter>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immorenters/
	 */
	public function listImmorenters($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immorenterapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immorenter object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immorenter
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immorenters/
	 */
	public function postImmorenter($request_data = null)
	{
		return $this->immorenterapi()->post($request_data);
	}

	/**
	 * Update a immorenter object
	 *
	 * @param int   $id           Id of immorenter to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoRenter
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immorenters/{id}
	 */
	public function putImmorenter($id, $request_data = null)
	{
		return $this->immorenterapi()->put($id, $request_data);
	}

	/**
	 * Delete a immorenter object
	 *
	 * @param int $id ImmoRenter ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immorenters/{id}
	 */
	public function deleteImmorenter($id)
	{
		return $this->immorenterapi()->delete($id);
	}

	/**
	 * The implementation helper of the immorents routes.
	 *
	 * @return UltimateimmoApiImmorent The helper
	 */
	private function immorentapi()
	{
		return new UltimateimmoApiImmorent($this->db);
	}

	/**
	 * Get properties of a immorent object
	 *
	 * @param int $id ID of immorent
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoRent
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immorents/{id}
	 */
	public function getImmorent($id)
	{
		return $this->immorentapi()->get($id);
	}

	/**
	 * List immorents
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immorent objects
	 * @phpstan-return array<int,ImmoRent>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immorents/
	 */
	public function listImmorents($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immorentapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immorent object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immorent
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immorents/
	 */
	public function postImmorent($request_data = null)
	{
		return $this->immorentapi()->post($request_data);
	}

	/**
	 * Update a immorent object
	 *
	 * @param int   $id           Id of immorent to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoRent
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immorents/{id}
	 */
	public function putImmorent($id, $request_data = null)
	{
		return $this->immorentapi()->put($id, $request_data);
	}

	/**
	 * Delete a immorent object
	 *
	 * @param int $id ImmoRent ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immorents/{id}
	 */
	public function deleteImmorent($id)
	{
		return $this->immorentapi()->delete($id);
	}

	/**
	 * The implementation helper of the immoreceipts routes.
	 *
	 * @return UltimateimmoApiImmoreceipt The helper
	 */
	private function immoreceiptapi()
	{
		return new UltimateimmoApiImmoreceipt($this->db);
	}

	/**
	 * Get properties of a immoreceipt object
	 *
	 * @param int $id ID of immoreceipt
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoReceipt
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immoreceipts/{id}
	 */
	public function getImmoreceipt($id)
	{
		return $this->immoreceiptapi()->get($id);
	}

	/**
	 * List immoreceipts
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immoreceipt objects
	 * @phpstan-return array<int,ImmoReceipt>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immoreceipts/
	 */
	public function listImmoreceipts($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immoreceiptapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immoreceipt object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immoreceipt
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immoreceipts/
	 */
	public function postImmoreceipt($request_data = null)
	{
		return $this->immoreceiptapi()->post($request_data);
	}

	/**
	 * Update a immoreceipt object
	 *
	 * @param int   $id           Id of immoreceipt to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoReceipt
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immoreceipts/{id}
	 */
	public function putImmoreceipt($id, $request_data = null)
	{
		return $this->immoreceiptapi()->put($id, $request_data);
	}

	/**
	 * Delete a immoreceipt object
	 *
	 * @param int $id ImmoReceipt ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immoreceipts/{id}
	 */
	public function deleteImmoreceipt($id)
	{
		return $this->immoreceiptapi()->delete($id);
	}

	/**
	 * Validate a immoreceipt object
	 *
	 * @param int $id ImmoReceipt ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url POST immoreceipts/{id}/validate
	 */
	public function validateImmoreceipt($id)
	{
		return $this->immoreceiptapi()->validate((int) $id);
	}

	/**
	 * Generate the receipts of a set of rents, the API counterpart of
	 * the addall screen of the receipt card
	 *
	 * @param array $request_data Request data: rentids (an array of
	 *                            rent ids), date_echeance, date_start
	 *                            and date_end (unix timestamps) and an
	 *                            optional label
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return array Success block with the ids of the created receipts
	 * @phpstan-return array<string,mixed>
	 *
	 * @throws RestException 400 Mandatory field missing
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immoreceipts/generate
	 */
	public function generateImmoreceipts($request_data = null)
	{
		return $this->immoreceiptapi()->generate($request_data);
	}

	/**
	 * The implementation helper of the immopayments routes.
	 *
	 * @return UltimateimmoApiImmopayment The helper
	 */
	private function immopaymentapi()
	{
		return new UltimateimmoApiImmopayment($this->db);
	}

	/**
	 * Get properties of a immopayment object
	 *
	 * @param int $id ID of immopayment
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoPayment
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immopayments/{id}
	 */
	public function getImmopayment($id)
	{
		return $this->immopaymentapi()->get($id);
	}

	/**
	 * List immopayments
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immopayment objects
	 * @phpstan-return array<int,ImmoPayment>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immopayments/
	 */
	public function listImmopayments($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immopaymentapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immopayment object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immopayment
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immopayments/
	 */
	public function postImmopayment($request_data = null)
	{
		return $this->immopaymentapi()->post($request_data);
	}

	/**
	 * Update a immopayment object
	 *
	 * @param int   $id           Id of immopayment to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoPayment
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immopayments/{id}
	 */
	public function putImmopayment($id, $request_data = null)
	{
		return $this->immopaymentapi()->put($id, $request_data);
	}

	/**
	 * Delete a immopayment object
	 *
	 * @param int $id ImmoPayment ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immopayments/{id}
	 */
	public function deleteImmopayment($id)
	{
		return $this->immopaymentapi()->delete($id);
	}

	/**
	 * Link a immopayment object to a bank account
	 *
	 * @param int   $id           ImmoPayment ID
	 * @param array $request_data Request data: accountid (the id of the
	 *                            bank account), an optional label and the
	 *                            optional emetteur_nom and emetteur_banque
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 400 Mandatory field missing
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url POST immopayments/{id}/addtobank
	 */
	public function addtobankImmopayment($id, $request_data = null)
	{
		return $this->immopaymentapi()->addtobank((int) $id, $request_data);
	}

	/**
	 * The implementation helper of the immocosts routes.
	 *
	 * @return UltimateimmoApiImmocost The helper
	 */
	private function immocostapi()
	{
		return new UltimateimmoApiImmocost($this->db);
	}

	/**
	 * Get properties of a immocost object
	 *
	 * @param int $id ID of immocost
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoCost
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immocosts/{id}
	 */
	public function getImmocost($id)
	{
		return $this->immocostapi()->get($id);
	}

	/**
	 * List immocosts
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immocost objects
	 * @phpstan-return array<int,ImmoCost>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immocosts/
	 */
	public function listImmocosts($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immocostapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immocost object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immocost
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immocosts/
	 */
	public function postImmocost($request_data = null)
	{
		return $this->immocostapi()->post($request_data);
	}

	/**
	 * Update a immocost object
	 *
	 * @param int   $id           Id of immocost to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoCost
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immocosts/{id}
	 */
	public function putImmocost($id, $request_data = null)
	{
		return $this->immocostapi()->put($id, $request_data);
	}

	/**
	 * Delete a immocost object
	 *
	 * @param int $id ImmoCost ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immocosts/{id}
	 */
	public function deleteImmocost($id)
	{
		return $this->immocostapi()->delete($id);
	}

	/**
	 * The implementation helper of the immocostdetails routes.
	 *
	 * @return UltimateimmoApiImmocostdetail The helper
	 */
	private function immocostdetailapi()
	{
		return new UltimateimmoApiImmocostdetail($this->db);
	}

	/**
	 * Get properties of a immocostdetail object
	 *
	 * @param int $id ID of immocostdetail
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoCost_Detail
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immocostdetails/{id}
	 */
	public function getImmocostdetail($id)
	{
		return $this->immocostdetailapi()->get($id);
	}

	/**
	 * List immocostdetails
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immocostdetail objects
	 * @phpstan-return array<int,ImmoCost_Detail>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immocostdetails/
	 */
	public function listImmocostdetails($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immocostdetailapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immocostdetail object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immocostdetail
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immocostdetails/
	 */
	public function postImmocostdetail($request_data = null)
	{
		return $this->immocostdetailapi()->post($request_data);
	}

	/**
	 * Update a immocostdetail object
	 *
	 * @param int   $id           Id of immocostdetail to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoCost_Detail
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immocostdetails/{id}
	 */
	public function putImmocostdetail($id, $request_data = null)
	{
		return $this->immocostdetailapi()->put($id, $request_data);
	}

	/**
	 * Delete a immocostdetail object
	 *
	 * @param int $id ImmoCost_Detail ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immocostdetails/{id}
	 */
	public function deleteImmocostdetail($id)
	{
		return $this->immocostdetailapi()->delete($id);
	}

	/**
	 * The implementation helper of the immocosttypes routes.
	 *
	 * @return UltimateimmoApiImmocosttype The helper
	 */
	private function immocosttypeapi()
	{
		return new UltimateimmoApiImmocosttype($this->db);
	}

	/**
	 * Get properties of a immocosttype object
	 *
	 * @param int $id ID of immocosttype
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoCost_Type
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immocosttypes/{id}
	 */
	public function getImmocosttype($id)
	{
		return $this->immocosttypeapi()->get($id);
	}

	/**
	 * List immocosttypes
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immocosttype objects
	 * @phpstan-return array<int,ImmoCost_Type>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immocosttypes/
	 */
	public function listImmocosttypes($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immocosttypeapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immocosttype object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immocosttype
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immocosttypes/
	 */
	public function postImmocosttype($request_data = null)
	{
		return $this->immocosttypeapi()->post($request_data);
	}

	/**
	 * Update a immocosttype object
	 *
	 * @param int   $id           Id of immocosttype to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoCost_Type
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immocosttypes/{id}
	 */
	public function putImmocosttype($id, $request_data = null)
	{
		return $this->immocosttypeapi()->put($id, $request_data);
	}

	/**
	 * Delete a immocosttype object
	 *
	 * @param int $id ImmoCost_Type ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immocosttypes/{id}
	 */
	public function deleteImmocosttype($id)
	{
		return $this->immocosttypeapi()->delete($id);
	}

	/**
	 * The implementation helper of the immocompteurs routes.
	 *
	 * @return UltimateimmoApiImmocompteur The helper
	 */
	private function immocompteurapi()
	{
		return new UltimateimmoApiImmocompteur($this->db);
	}

	/**
	 * Get properties of a immocompteur object
	 *
	 * @param int $id ID of immocompteur
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoCompteur
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immocompteurs/{id}
	 */
	public function getImmocompteur($id)
	{
		return $this->immocompteurapi()->get($id);
	}

	/**
	 * List immocompteurs
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immocompteur objects
	 * @phpstan-return array<int,ImmoCompteur>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immocompteurs/
	 */
	public function listImmocompteurs($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immocompteurapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immocompteur object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immocompteur
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immocompteurs/
	 */
	public function postImmocompteur($request_data = null)
	{
		return $this->immocompteurapi()->post($request_data);
	}

	/**
	 * Update a immocompteur object
	 *
	 * @param int   $id           Id of immocompteur to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoCompteur
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immocompteurs/{id}
	 */
	public function putImmocompteur($id, $request_data = null)
	{
		return $this->immocompteurapi()->put($id, $request_data);
	}

	/**
	 * Delete a immocompteur object
	 *
	 * @param int $id ImmoCompteur ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immocompteurs/{id}
	 */
	public function deleteImmocompteur($id)
	{
		return $this->immocompteurapi()->delete($id);
	}

	/**
	 * The implementation helper of the immocompteurcosts routes.
	 *
	 * @return UltimateimmoApiImmocompteurcost The helper
	 */
	private function immocompteurcostapi()
	{
		return new UltimateimmoApiImmocompteurcost($this->db);
	}

	/**
	 * Get properties of a immocompteurcost object
	 *
	 * @param int $id ID of immocompteurcost
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoCompteur_Cost
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immocompteurcosts/{id}
	 */
	public function getImmocompteurcost($id)
	{
		return $this->immocompteurcostapi()->get($id);
	}

	/**
	 * List immocompteurcosts
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immocompteurcost objects
	 * @phpstan-return array<int,ImmoCompteur_Cost>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immocompteurcosts/
	 */
	public function listImmocompteurcosts($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immocompteurcostapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immocompteurcost object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immocompteurcost
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immocompteurcosts/
	 */
	public function postImmocompteurcost($request_data = null)
	{
		return $this->immocompteurcostapi()->post($request_data);
	}

	/**
	 * Update a immocompteurcost object
	 *
	 * @param int   $id           Id of immocompteurcost to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoCompteur_Cost
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immocompteurcosts/{id}
	 */
	public function putImmocompteurcost($id, $request_data = null)
	{
		return $this->immocompteurcostapi()->put($id, $request_data);
	}

	/**
	 * Delete a immocompteurcost object
	 *
	 * @param int $id ImmoCompteur_Cost ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immocompteurcosts/{id}
	 */
	public function deleteImmocompteurcost($id)
	{
		return $this->immocompteurcostapi()->delete($id);
	}

	/**
	 * The implementation helper of the immoindices routes.
	 *
	 * @return UltimateimmoApiImmoindice The helper
	 */
	private function immoindiceapi()
	{
		return new UltimateimmoApiImmoindice($this->db);
	}

	/**
	 * Get properties of a immoindice object
	 *
	 * @param int $id ID of immoindice
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoIndice
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immoindices/{id}
	 */
	public function getImmoindice($id)
	{
		return $this->immoindiceapi()->get($id);
	}

	/**
	 * List immoindices
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immoindice objects
	 * @phpstan-return array<int,ImmoIndice>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immoindices/
	 */
	public function listImmoindices($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immoindiceapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immoindice object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immoindice
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immoindices/
	 */
	public function postImmoindice($request_data = null)
	{
		return $this->immoindiceapi()->post($request_data);
	}

	/**
	 * Update a immoindice object
	 *
	 * @param int   $id           Id of immoindice to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoIndice
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immoindices/{id}
	 */
	public function putImmoindice($id, $request_data = null)
	{
		return $this->immoindiceapi()->put($id, $request_data);
	}

	/**
	 * Delete a immoindice object
	 *
	 * @param int $id ImmoIndice ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immoindices/{id}
	 */
	public function deleteImmoindice($id)
	{
		return $this->immoindiceapi()->delete($id);
	}

	/**
	 * The implementation helper of the immoownertypes routes.
	 *
	 * @return UltimateimmoApiImmoownertype The helper
	 */
	private function immoownertypeapi()
	{
		return new UltimateimmoApiImmoownertype($this->db);
	}

	/**
	 * Get properties of a immoownertype object
	 *
	 * @param int $id ID of immoownertype
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoOwner_Type
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immoownertypes/{id}
	 */
	public function getImmoownertype($id)
	{
		return $this->immoownertypeapi()->get($id);
	}

	/**
	 * List immoownertypes
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immoownertype objects
	 * @phpstan-return array<int,ImmoOwner_Type>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immoownertypes/
	 */
	public function listImmoownertypes($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immoownertypeapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immoownertype object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immoownertype
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immoownertypes/
	 */
	public function postImmoownertype($request_data = null)
	{
		return $this->immoownertypeapi()->post($request_data);
	}

	/**
	 * Update a immoownertype object
	 *
	 * @param int   $id           Id of immoownertype to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoOwner_Type
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immoownertypes/{id}
	 */
	public function putImmoownertype($id, $request_data = null)
	{
		return $this->immoownertypeapi()->put($id, $request_data);
	}

	/**
	 * Delete a immoownertype object
	 *
	 * @param int $id ImmoOwner_Type ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immoownertypes/{id}
	 */
	public function deleteImmoownertype($id)
	{
		return $this->immoownertypeapi()->delete($id);
	}

	/**
	 * The implementation helper of the immorentertypes routes.
	 *
	 * @return UltimateimmoApiImmorentertype The helper
	 */
	private function immorentertypeapi()
	{
		return new UltimateimmoApiImmorentertype($this->db);
	}

	/**
	 * Get properties of a immorentertype object
	 *
	 * @param int $id ID of immorentertype
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoRenter_Type
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immorentertypes/{id}
	 */
	public function getImmorentertype($id)
	{
		return $this->immorentertypeapi()->get($id);
	}

	/**
	 * List immorentertypes
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immorentertype objects
	 * @phpstan-return array<int,ImmoRenter_Type>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immorentertypes/
	 */
	public function listImmorentertypes($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immorentertypeapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * Create a immorentertype object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immorentertype
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 500 System error
	 *
	 * @url POST immorentertypes/
	 */
	public function postImmorentertype($request_data = null)
	{
		return $this->immorentertypeapi()->post($request_data);
	}

	/**
	 * Update a immorentertype object
	 *
	 * @param int   $id           Id of immorentertype to update
	 * @param array $request_data Datas
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return object Object after update
	 * @phpstan-return ImmoRenter_Type
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 500 System error
	 *
	 * @url PUT immorentertypes/{id}
	 */
	public function putImmorentertype($id, $request_data = null)
	{
		return $this->immorentertypeapi()->put($id, $request_data);
	}

	/**
	 * Delete a immorentertype object
	 *
	 * @param int $id ImmoRenter_Type ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 *
	 * @url DELETE immorentertypes/{id}
	 */
	public function deleteImmorentertype($id)
	{
		return $this->immorentertypeapi()->delete($id);
	}

	/**
	 * The implementation helper of the immopropertytypes routes.
	 *
	 * @return UltimateimmoApiImmopropertytype The helper
	 */
	private function immopropertytypeapi()
	{
		return new UltimateimmoApiImmopropertytype($this->db);
	}

	/**
	 * Get properties of a immopropertytype object
	 *
	 * @param int $id ID of immopropertytype
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoProperty_Type
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immopropertytypes/{id}
	 */
	public function getImmopropertytype($id)
	{
		return $this->immopropertytypeapi()->get($id);
	}

	/**
	 * List immopropertytypes
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immopropertytype objects
	 * @phpstan-return array<int,ImmoProperty_Type>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immopropertytypes/
	 */
	public function listImmopropertytypes($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immopropertytypeapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

	/**
	 * The implementation helper of the immocompteurtypes routes.
	 *
	 * @return UltimateimmoApiImmocompteurtype The helper
	 */
	private function immocompteurtypeapi()
	{
		return new UltimateimmoApiImmocompteurtype($this->db);
	}

	/**
	 * Get properties of a immocompteurtype object
	 *
	 * @param int $id ID of immocompteurtype
	 * @return object Object with cleaned properties
	 * @phpstan-return ImmoCompteur_Type
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 *
	 * @url GET immocompteurtypes/{id}
	 */
	public function getImmocompteurtype($id)
	{
		return $this->immocompteurtypeapi()->get($id);
	}

	/**
	 * List immocompteurtypes
	 *
	 * @param string $sortfield   Sort field
	 * @param string $sortorder   Sort order
	 * @param int    $limit       Limit for list
	 * @param int    $page        Page number
	 * @param string $sqlfilters Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:'SO-%')"
	 * @param string $properties  Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names
	 * @return array Array of immocompteurtype objects
	 * @phpstan-return array<int,ImmoCompteur_Type>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 503 System error
	 *
	 * @url GET immocompteurtypes/
	 */
	public function listImmocompteurtypes($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		return $this->immocompteurtypeapi()->index($sortfield, $sortorder, $limit, $page, $sqlfilters, $properties);
	}

}
