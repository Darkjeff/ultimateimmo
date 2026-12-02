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

dol_include_once('/ultimateimmo/class/immocompteur_type.class.php');
dol_include_once('/ultimateimmo/class/api_ultimateimmo.class.php');

/**
 * \file    ultimateimmo/class/ultimateimmoapi_immocompteurtype.class.php
 * \ingroup ultimateimmo
 * \brief   Implementation of the immocompteurtypes routes of the module API.
 */

/**
 * Implementation of the immocompteurtypes routes.
 *
 * The dispatcher class Ultimateimmo of api_ultimateimmo.class.php carries
 * the @url routes and delegates each call here, where the permission check
 * and the object work happen, so the integrated MCP tools of Dolibarr 24
 * can run the same code in process. The class carries no @url annotation
 * on purpose: a helper named api_*.class.php would be dispatched as an api
 * class of its own.
 */
class UltimateimmoApiImmocompteurtype extends DolibarrApi
{
	/**
	 * @var ImmoCompteur_Type $immocompteurtype {@type ImmoCompteur_Type}
	 */
	public $immocompteurtype;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->immocompteurtype = new ImmoCompteur_Type($this->db);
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
	 */
	public function get($id)
	{
		if (!Ultimateimmo::checkRouteRight('immocompteurtypes', 'read')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('immocompteur_type', $id, 'c_ultimateimmo_immocompteur_type')) {
			throw new RestException(403, 'Access to instance id=' . $id . ' of object not allowed for login ' . Ultimateimmo::getActingUser()->login);
		}

		$result = $this->immocompteurtype->fetch($id);
		if ($result <= 0) {
			throw new RestException(404, 'ImmoCompteur_Type not found');
		}

		return $this->_cleanObjectDatas($this->immocompteurtype);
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
	 * @throws RestException 400 Error in sqlfilters
	 * @throws RestException 503 System error
	 */
	public function index($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		global $hookmanager;

		if (!Ultimateimmo::checkRouteRight('immocompteurtypes', 'read')) {
			throw new RestException(403);
		}

		$obj_ret = array();
		$tmpobject = new ImmoCompteur_Type($this->db);

		// The module tables carry no third party column the list could
		// restrict an internal user on (only immorenter holds fk_soc, and
		// the card pages filter none of them), so the list answers what the
		// permission check above allows.
		$sql = 'SELECT t.rowid';
		$sql .= ' FROM ' . $this->db->prefix() . $tmpobject->table_element . ' AS t';
		if (!empty($tmpobject->isextrafieldmanaged) && (int) $tmpobject->isextrafieldmanaged == 1) {
			$sql .= ' LEFT JOIN ' . $this->db->prefix() . $tmpobject->table_element . '_extrafields AS ef ON (ef.fk_object = t.rowid)';
		}
		if (!empty($tmpobject->ismultientitymanaged) && (int) $tmpobject->ismultientitymanaged == 1) {
			$sql .= ' WHERE t.entity IN (' . getEntity($tmpobject->element) . ')';
		} elseif (preg_match('/^\w+@\w+$/', (string) $tmpobject->ismultientitymanaged)) {
			$tmparray = explode('@', (string) $tmpobject->ismultientitymanaged);
			$sql .= ' LEFT JOIN ' . $this->db->prefix() . $this->db->sanitize($tmparray[1]) . ' as pt ON t.' . $this->db->sanitize($tmparray[0]) . ' = pt.rowid';
			$sql .= ' WHERE pt.entity IN (' . getEntity($tmpobject->element) . ')';
		} else {
			$sql .= ' WHERE 1 = 1';
		}

		$parameters = array('sqlfilters' => $sqlfilters, 'apiroute' => 'immocompteurtypes', 'apimethod' => __METHOD__);
		$action = 'list';
		$reshook = $hookmanager->executeHooks('printFieldListWhere', $parameters, $tmpobject, $action);
		if ($reshook > 0) {
			$sql = $hookmanager->resPrint;
		} elseif ($reshook == 0) {
			$sql .= $hookmanager->resPrint;
		}

		if ($sqlfilters) {
			$errormessage = '';
			$sql .= forgeSQLFromUniversalSearchCriteria($sqlfilters, $errormessage);
			if ($errormessage) {
				throw new RestException(400, 'Error when validating parameter sqlfilters -> ' . $errormessage);
			}
		}

		$sql .= $this->db->order($sortfield, $sortorder);
		if ($limit) {
			if ($page < 0) {
				$page = 0;
			}
			$offset = $limit * $page;

			$sql .= $this->db->plimit($limit + 1, $offset);
		}

		$result = $this->db->query($sql);
		$i = 0;
		if ($result) {
			$num = $this->db->num_rows($result);
			$min = min($num, ($limit <= 0 ? $num : $limit));
			while ($i < $min) {
				$obj = $this->db->fetch_object($result);
				$tmp_object = new ImmoCompteur_Type($this->db);
				if ($tmp_object->fetch($obj->rowid)) {
					$obj_ret[] = $this->_filterObjectProperties($this->_cleanObjectDatas($tmp_object), $properties);
				}
				$i++;
			}
		} else {
			throw new RestException(503, 'Error when retrieving immocompteurtypes list: ' . $this->db->lasterror());
		}

		return $obj_ret;
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.PublicUnderscore
	/**
	 * Clean sensitive object data fields
	 * @phpstan-template T
	 *
	 * @param Object $object Object to clean
	 * @return Object Object with cleaned properties
	 * @phpstan-param T $object
	 * @phpstan-return T
	 */
	protected function _cleanObjectDatas($object)
	{
		// phpcs:enable
		$object = parent::_cleanObjectDatas($object);

		unset($object->rowid);
		unset($object->canvas);
		// If object has lines, remove nested properties the answer cannot carry
		if (isset($object->lines) && is_array($object->lines) && count($object->lines) > 0) {
			$nboflines = count($object->lines);
			for ($i = 0; $i < $nboflines; $i++) {
				$this->_cleanObjectDatas($object->lines[$i]);

				unset($object->lines[$i]->lines);
				unset($object->lines[$i]->note);
			}
		}
		return $object;
	}
}
