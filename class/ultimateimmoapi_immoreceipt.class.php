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

dol_include_once('/ultimateimmo/class/immoreceipt.class.php');
dol_include_once('/ultimateimmo/class/api_ultimateimmo.class.php');

/**
 * \file    ultimateimmo/class/ultimateimmoapi_immoreceipt.class.php
 * \ingroup ultimateimmo
 * \brief   Implementation of the immoreceipts routes of the module API.
 */

/**
 * Implementation of the immoreceipts routes.
 *
 * The dispatcher class Ultimateimmo of api_ultimateimmo.class.php carries
 * the @url routes and delegates each call here, where the permission check
 * and the object work happen, so the integrated MCP tools of Dolibarr 24
 * can run the same code in process. The class carries no @url annotation
 * on purpose: a helper named api_*.class.php would be dispatched as an api
 * class of its own.
 */
class UltimateimmoApiImmoreceipt extends DolibarrApi
{
	/**
	 * @var ImmoReceipt $immoreceipt {@type ImmoReceipt}
	 */
	public $immoreceipt;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->immoreceipt = new ImmoReceipt($this->db);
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
	 */
	public function get($id)
	{
		if (!Ultimateimmo::checkRouteRight('immoreceipts', 'read')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('immoreceipt', $id, 'ultimateimmo_immoreceipt')) {
			throw new RestException(403, 'Access to instance id=' . $id . ' of object not allowed for login ' . Ultimateimmo::getActingUser()->login);
		}

		$result = $this->immoreceipt->fetch($id);
		if ($result <= 0) {
			throw new RestException(404, 'ImmoReceipt not found');
		}

		return $this->_cleanObjectDatas($this->immoreceipt);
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
	 * @throws RestException 400 Error in sqlfilters
	 * @throws RestException 503 System error
	 */
	public function index($sortfield = 't.rowid', $sortorder = 'ASC', $limit = 100, $page = 0, $sqlfilters = '', $properties = '')
	{
		global $hookmanager;

		if (!Ultimateimmo::checkRouteRight('immoreceipts', 'read')) {
			throw new RestException(403);
		}

		$obj_ret = array();
		$tmpobject = new ImmoReceipt($this->db);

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

		$parameters = array('sqlfilters' => $sqlfilters, 'apiroute' => 'immoreceipts', 'apimethod' => __METHOD__);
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
				$tmp_object = new ImmoReceipt($this->db);
				if ($tmp_object->fetch($obj->rowid)) {
					$obj_ret[] = $this->_filterObjectProperties($this->_cleanObjectDatas($tmp_object), $properties);
				}
				$i++;
			}
		} else {
			throw new RestException(503, 'Error when retrieving immoreceipts list: ' . $this->db->lasterror());
		}

		return $obj_ret;
	}

	/**
	 * Create a immoreceipt object
	 *
	 * @param array $request_data Request data
	 * @phpstan-param ?array<string,mixed> $request_data
	 * @return int ID of immoreceipt
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 400 Mandatory field missing
	 * @throws RestException 500 System error
	 */
	public function post($request_data = null)
	{
		if (!Ultimateimmo::checkRouteRight('immoreceipts', 'write')) {
			throw new RestException(403);
		}

		// Check mandatory fields
		$result = $this->_validateImmoreceipt($request_data);

		foreach ($request_data as $field => $value) {
			if ($field === 'caller') {
				// Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller
				$this->immoreceipt->context['caller'] = sanitizeVal((string) $request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				$this->immoreceipt->fetch_optionals();
				// Dolibarr 24 checks every value against its extrafield definition,
				// Dolibarr 20 sanitizes every value the same way through the
				// extrafields branch of _checkValForAPI.
				foreach ($value as $index => $val) {
					if (Ultimateimmo::hasExtrafieldsApiCheck($this)) {
						$this->immoreceipt->array_options[$index] = $this->_checkValExtrafieldsForAPI((string) $index, $val, $this->immoreceipt);
					} else {
						$this->immoreceipt->array_options[$index] = $this->_checkValForAPI((string) $index, $val, $this->immoreceipt);
					}
				}
				continue;
			}

			$this->immoreceipt->{$field} = $this->_checkValForAPI((string) $field, $value, $this->immoreceipt);
		}

		if ($this->immoreceipt->create(Ultimateimmo::getActingUser()) < 0) {
			throw new RestException(500, 'Error creating ImmoReceipt', array_merge(array($this->immoreceipt->error), $this->immoreceipt->errors));
		}
		return $this->immoreceipt->id;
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
	 */
	public function put($id, $request_data = null)
	{
		if (!Ultimateimmo::checkRouteRight('immoreceipts', 'write')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('immoreceipt', $id, 'ultimateimmo_immoreceipt')) {
			throw new RestException(403, 'Access to instance id=' . $id . ' of object not allowed for login ' . Ultimateimmo::getActingUser()->login);
		}

		$result = $this->immoreceipt->fetch($id);
		if ($result <= 0) {
			throw new RestException(404, 'ImmoReceipt not found');
		}

		foreach ($request_data as $field => $value) {
			if ($field == 'id') {
				continue;
			}
			if ($field === 'caller') {
				// Add a mention of caller so on trigger called after action, we can filter to avoid a loop if we try to sync back again with the caller
				$this->immoreceipt->context['caller'] = sanitizeVal((string) $request_data['caller'], 'aZ09');
				continue;
			}

			if ($field == 'array_options' && is_array($value)) {
				$this->immoreceipt->fetch_optionals();
				foreach ($value as $index => $val) {
					if (Ultimateimmo::hasExtrafieldsApiCheck($this)) {
						$this->immoreceipt->array_options[$index] = $this->_checkValExtrafieldsForAPI((string) $index, $val, $this->immoreceipt);
					} else {
						$this->immoreceipt->array_options[$index] = $this->_checkValForAPI((string) $index, $val, $this->immoreceipt);
					}
				}
				continue;
			}

			$this->immoreceipt->{$field} = $this->_checkValForAPI((string) $field, $value, $this->immoreceipt);
		}

		if ($this->immoreceipt->update(Ultimateimmo::getActingUser(), false) > 0) {
			return $this->get($id);
		} else {
			throw new RestException(500, $this->immoreceipt->error);
		}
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
	 */
	public function delete($id)
	{
		if (!Ultimateimmo::checkRouteRight('immoreceipts', 'delete')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('immoreceipt', $id, 'ultimateimmo_immoreceipt')) {
			throw new RestException(403, 'Access to instance id=' . $id . ' of object not allowed for login ' . Ultimateimmo::getActingUser()->login);
		}

		$result = $this->immoreceipt->fetch($id);
		if ($result <= 0) {
			throw new RestException(404, 'ImmoReceipt not found');
		}

		// The module delete methods answer 1 when they deleted, 0 when the record
		// still has children (deleteCommon) and a negative value on error. The
		// modulebuilder template calls delete() twice to tell the cases apart,
		// which runs the delete twice when the first call succeeds, so the answer
		// is read once here and branched on.
		$result = $this->immoreceipt->delete(Ultimateimmo::getActingUser());
		if ($result == 0) {
			throw new RestException(409, 'Error when deleting ImmoReceipt: record has children');
		} elseif ($result < 0) {
			throw new RestException(500, 'Error when deleting ImmoReceipt: ' . $this->immoreceipt->error);
		}

		return array(
			'success' => array(
				'code' => 200,
				'message' => 'ImmoReceipt deleted'
			)
		);
	}

	/**
	 * Validate a immoreceipt (ImmoReceipt::validate())
	 *
	 * @param int $id ImmoReceipt ID
	 * @return array Success block
	 * @phpstan-return array<string,array{code:int,message:string}>
	 *
	 * @throws RestException 403 Not allowed
	 * @throws RestException 404 Not found
	 * @throws RestException 409 Nothing to do
	 * @throws RestException 500 System error
	 */
	public function validate($id)
	{
		if (!Ultimateimmo::checkRouteRight('immoreceipts', 'write')) {
			throw new RestException(403);
		}
		if (!DolibarrApi::_checkAccessToResource('immoreceipt', $id, 'ultimateimmo_immoreceipt')) {
			throw new RestException(403, 'Access to instance id=' . $id . ' of object not allowed for login ' . Ultimateimmo::getActingUser()->login);
		}

		$result = $this->immoreceipt->fetch($id);
		if ($result <= 0) {
			throw new RestException(404, 'ImmoReceipt not found');
		}

		// validate() answers 1 on success, 0 when the receipt is
		// already validated and a negative value on error.
		$result = $this->immoreceipt->validate(Ultimateimmo::getActingUser());
		if ($result == 0) {
			throw new RestException(409, 'ImmoReceipt id=' . $id . ' is already validated');
		} elseif ($result < 0) {
			throw new RestException(500, 'Error when validating ImmoReceipt: ' . $this->immoreceipt->error);
		}

		return array(
			'success' => array(
				'code' => 200,
				'message' => 'ImmoReceipt validated (ref=' . $this->immoreceipt->newref . ')'
			)
		);
	}

	/**
	 * Generate the receipts of a set of rents, the API counterpart of
	 * the addall screen of the receipt card (ImmoReceipt::createAll())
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
	 */
	public function generate($request_data = null)
	{
		if (!Ultimateimmo::checkRouteRight('immoreceipts', 'write')) {
			throw new RestException(403);
		}

		if (!is_array($request_data) || !isset($request_data['rentids'])) {
			throw new RestException(400, 'rentids field missing (an array of rent ids)');
		}
		$rentids = $request_data['rentids'];
		if (!is_array($rentids) || count($rentids) == 0) {
			throw new RestException(400, 'rentids field must be an array of rent ids');
		}
		foreach (array('date_echeance', 'date_start', 'date_end') as $datefield) {
			if (!isset($request_data[$datefield])) {
				throw new RestException(400, $datefield . ' field missing (a unix timestamp)');
			}
		}

		$generator = new ImmoReceipt($this->db);
		$ids = $generator->createAll(
			Ultimateimmo::getActingUser(),
			array_map('intval', $rentids),
			isset($request_data['label']) ? sanitizeVal((string) $request_data['label'], 'alphanohtml') : '',
			(int) $request_data['date_echeance'],
			(int) $request_data['date_start'],
			(int) $request_data['date_end']
		);

		if (empty($ids)) {
			$errors = implode(' / ', $generator->errors);
			throw new RestException(500, 'Error when generating the receipts: ' . ($errors !== '' ? $errors : $generator->error));
		}

		return array(
			'success' => array(
				'code' => 200,
				'message' => count($ids) . ' receipt(s) generated'
			),
			'ids' => $ids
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
	private function _validateImmoreceipt($data)
	{
		if (!is_array($data)) {
			$data = array();
		}
		$validated = array();
		foreach ($this->immoreceipt->fields as $field => $propfield) {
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
