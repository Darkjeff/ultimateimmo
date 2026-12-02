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

dol_include_once('/ultimateimmo/class/immocost_detail.class.php');
dol_include_once('/ultimateimmo/class/api_ultimateimmo.class.php');

/**
 * \file    ultimateimmo/class/ultimateimmoapi_immocostdetail.class.php
 * \ingroup ultimateimmo
 * \brief   Implementation of the immocostdetails routes of the module API.
 */

/**
 * Implementation of the immocostdetails routes.
 *
 * The dispatcher class Ultimateimmo of api_ultimateimmo.class.php carries
 * the @url routes and delegates each call here, where the permission check
 * and the object work happen, so the integrated MCP tools of Dolibarr 24
 * can run the same code in process. The class carries no @url annotation
 * on purpose: a helper named api_*.class.php would be dispatched as an api
 * class of its own.
 */
class UltimateimmoApiImmocostdetail extends DolibarrApi
{
	/**
	 * @var ImmoCost_Detail $immocostdetail {@type ImmoCost_Detail}
	 */
	public $immocostdetail;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->immocostdetail = new ImmoCost_Detail($this->db);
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
	 */
	public function get($id)
	{
		if (!Ultimateimmo::checkRouteRight('immocostdetails', 'read')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('immocost_detail', $id, 'ultimateimmo_immocost_detail')) {
			throw new RestException(403, 'Access to instance id=' . $id . ' of object not allowed for login ' . Ultimateimmo::getActingUser()->login);
		}

		$result = $this->immocostdetail->fetch($id);
		if (!$result) {
			throw new RestException(404, 'ImmoCost_Detail not found');
		}

		return $this->_cleanObjectDatas($this->immocostdetail);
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
	 * @throws RestException 400 Error in sqlfilters
	 * @throws RestException 503 System error
	 */
	public function index($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		global $hookmanager;

		if (!Ultimateimmo::checkRouteRight('immocostdetails', 'read')) {
			throw new RestException(403);
		}

		$obj_ret = array();
		$tmpobject = new ImmoCost_Detail($this->db);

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

		$parameters = array('sqlfilters' => $sqlfilters, 'apiroute' => 'immocostdetails', 'apimethod' => __METHOD__);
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
				$tmp_object = new ImmoCost_Detail($this->db);
				if ($tmp_object->fetch($obj->rowid)) {
					$obj_ret[] = $this->_filterObjectProperties($this->_cleanObjectDatas($tmp_object), $properties);
				}
				$i++;
			}
		} else {
			throw new RestException(503, 'Error when retrieving immocostdetails list: ' . $this->db->lasterror());
		}

		return $obj_ret;
	}

	/**
	 * Create a immocostdetail object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immocostdetail
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 400 Mandatory field missing
	 * @throws RestException 500 System error
	 */
	public function post($request_data = null)
	{
		if (!Ultimateimmo::checkRouteRight('immocostdetails', 'write')) {
			throw new RestException(403);
		}

		// Check mandatory fields
		$result = $this->_validateImmocostdetail($request_data);

		// The extrafields check probe of Dolibarr 24 goes through a
		// variable: the static analysis runs against 24.0.4, where the
		// method exists, and must not fold the 20 branch away.
		$extrafieldscheck = '_checkValExtrafieldsForAPI';

		foreach ($request_data as $field => $value) {
			if ($field === 'caller') {
				// Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller
				$this->immocostdetail->context['caller'] = sanitizeVal((string) $request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				$this->immocostdetail->fetch_optionals();
				// Dolibarr 24 checks every value against its extrafield definition,
				// Dolibarr 20 sanitizes every value the same way through the
				// extrafields branch of _checkValForAPI.
				foreach ($value as $index => $val) {
					if (method_exists($this, $extrafieldscheck)) {
						$this->immocostdetail->array_options[$index] = $this->_checkValExtrafieldsForAPI((string) $index, $val, $this->immocostdetail);
					} else {
						$this->immocostdetail->array_options[$index] = $this->_checkValForAPI((string) $index, $val, $this->immocostdetail);
					}
				}
				continue;
			}

			$this->immocostdetail->{$field} = $this->_checkValForAPI((string) $field, $value, $this->immocostdetail);
		}

		if ($this->immocostdetail->create(Ultimateimmo::getActingUser()) < 0) {
			throw new RestException(500, 'Error creating ImmoCost_Detail', array_merge(array($this->immocostdetail->error), $this->immocostdetail->errors));
		}
		return $this->immocostdetail->id;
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
	 */
	public function put($id, $request_data = null)
	{
		if (!Ultimateimmo::checkRouteRight('immocostdetails', 'write')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('immocost_detail', $id, 'ultimateimmo_immocost_detail')) {
			throw new RestException(403, 'Access to instance id=' . $id . ' of object not allowed for login ' . Ultimateimmo::getActingUser()->login);
		}

		$result = $this->immocostdetail->fetch($id);
		if (!$result) {
			throw new RestException(404, 'ImmoCost_Detail not found');
		}

		// The extrafields check probe of Dolibarr 24 goes through a
		// variable: the static analysis runs against 24.0.4, where the
		// method exists, and must not fold the 20 branch away.
		$extrafieldscheck = '_checkValExtrafieldsForAPI';

		foreach ($request_data as $field => $value) {
			if ($field == 'id') {
				continue;
			}
			if ($field === 'caller') {
				// Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller
				$this->immocostdetail->context['caller'] = sanitizeVal((string) $request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				$this->immocostdetail->fetch_optionals();
				foreach ($value as $index => $val) {
					if (method_exists($this, $extrafieldscheck)) {
						$this->immocostdetail->array_options[$index] = $this->_checkValExtrafieldsForAPI((string) $index, $val, $this->immocostdetail);
					} else {
						$this->immocostdetail->array_options[$index] = $this->_checkValForAPI((string) $index, $val, $this->immocostdetail);
					}
				}
				continue;
			}

			$this->immocostdetail->{$field} = $this->_checkValForAPI((string) $field, $value, $this->immocostdetail);
		}

		if ($this->immocostdetail->update(Ultimateimmo::getActingUser(), 0) > 0) {
			return $this->get($id);
		} else {
			throw new RestException(500, $this->immocostdetail->error);
		}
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
	 */
	public function delete($id)
	{
		if (!Ultimateimmo::checkRouteRight('immocostdetails', 'delete')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('immocost_detail', $id, 'ultimateimmo_immocost_detail')) {
			throw new RestException(403, 'Access to instance id=' . $id . ' of object not allowed for login ' . Ultimateimmo::getActingUser()->login);
		}

		$result = $this->immocostdetail->fetch($id);
		if (!$result) {
			throw new RestException(404, 'ImmoCost_Detail not found');
		}

		// The module delete methods answer 1 when they deleted, 0 when the record
		// still has children (deleteCommon) and a negative value on error. The
		// modulebuilder template calls delete() twice to tell the cases apart,
		// which runs the delete twice when the first call succeeds, so the answer
		// is read once here and branched on.
		$result = $this->immocostdetail->delete(Ultimateimmo::getActingUser());
		if ($result == 0) {
			throw new RestException(409, 'Error when deleting ImmoCost_Detail: record has children');
		} elseif ($result < 0) {
			throw new RestException(500, 'Error when deleting ImmoCost_Detail: ' . $this->immocostdetail->error);
		}

		return array(
			'success' => array(
				'code' => 200,
				'message' => 'ImmoCost_Detail deleted'
			)
		);
	}

	/**
	 * Validate fields before creating or updating object
	 *
	 * @param array $data Array of data to validate
	 * @phpstan-param ?array<string,mixed> $data
	 * @return array Array of validated fields
	 * @phpstan-return array<string,mixed>|array{}
	 *
	 * @throws RestException 400 Mandatory field missing
	 */
	private function _validateImmocostdetail($data)
	{
		if (!is_array($data)) {
			$data = array();
		}
		$validated = array();
		foreach ($this->immocostdetail->fields as $field => $propfield) {
			// A field is mandatory only when the module declares it notnull 1;
			// the module fields also carry notnull -1 for the nullable columns.
			if (in_array($field, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat')) || !isset($propfield['notnull']) || $propfield['notnull'] != 1) {
				continue; // Not a mandatory field
			}
			if (!isset($data[$field])) {
				throw new RestException(400, $field . ' field missing');
			}
			$validated[$field] = $data[$field];
		}
		return $validated;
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
