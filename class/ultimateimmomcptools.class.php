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
 * \file    ultimateimmo/class/ultimateimmomcptools.class.php
 * \ingroup ultimateimmo
 * \brief   MCP tools of the module for the integrated MCP server of the core ai module.
 */

use Luracast\Restler\RestException;

/**
 * MCP tools of the module, registered on the integrated MCP server of
 * the core ai module (Dolibarr 24 and newer) by
 * ActionsUltimateimmo::addMcpTools through the 'aimcp' hook context.
 *
 * The file is loaded only when the core McpTool class exists, so a
 * Dolibarr release without the ai module (20.0.x) never parses it.
 * Every tool calls the api helper classes of the module in process,
 * the same code the REST routes run, never an HTTP self-call: the
 * rights answer the routes map of Ultimateimmo, applied to the service
 * user the MCP server runs the request for.
 */
class UltimateimmoMcpTools extends McpTool
{
	/**
	 * The api helper class of every route the tools accept, in the
	 * order of the routes map of the dispatcher. The two read-only
	 * type routes of the map (immopropertytypes, immocompteurtypes)
	 * carry no write operations at all, so the tools do not cover
	 * them: the tools of a route exist exactly when the route accepts
	 * the full crud.
	 *
	 * @var array<string, class-string<UltimateimmoApiImmoowner>|class-string<UltimateimmoApiImmoproperty>|class-string<UltimateimmoApiImmobuilding>|class-string<UltimateimmoApiImmorenter>|class-string<UltimateimmoApiImmorent>|class-string<UltimateimmoApiImmoreceipt>|class-string<UltimateimmoApiImmopayment>|class-string<UltimateimmoApiImmocost>|class-string<UltimateimmoApiImmocostdetail>|class-string<UltimateimmoApiImmocosttype>|class-string<UltimateimmoApiImmocompteur>|class-string<UltimateimmoApiImmocompteurcost>|class-string<UltimateimmoApiImmoindice>|class-string<UltimateimmoApiImmoownertype>|class-string<UltimateimmoApiImmorentertype>> $helpers
	 */
	protected static $helpers = array(
		'immoowners' => 'UltimateimmoApiImmoowner',
		'immoproperties' => 'UltimateimmoApiImmoproperty',
		'immobuildings' => 'UltimateimmoApiImmobuilding',
		'immorenters' => 'UltimateimmoApiImmorenter',
		'immorents' => 'UltimateimmoApiImmorent',
		'immoreceipts' => 'UltimateimmoApiImmoreceipt',
		'immopayments' => 'UltimateimmoApiImmopayment',
		'immocosts' => 'UltimateimmoApiImmocost',
		'immocostdetails' => 'UltimateimmoApiImmocostdetail',
		'immocosttypes' => 'UltimateimmoApiImmocosttype',
		'immocompteurs' => 'UltimateimmoApiImmocompteur',
		'immocompteurcosts' => 'UltimateimmoApiImmocompteurcost',
		'immoindices' => 'UltimateimmoApiImmoindice',
		'immoownertypes' => 'UltimateimmoApiImmoownertype',
		'immorentertypes' => 'UltimateimmoApiImmorentertype',
	);

	/**
	 * Return the list of tools provided by this class.
	 *
	 * One authorizations tool, then the search, get, save and delete
	 * tool of every route of the helpers map. Every name carries the
	 * ultimateimmo_ prefix because the ai tool handler skips a
	 * registration on a name conflict with another module.
	 *
	 * @return array<int, array<string, mixed>> Array of tool definitions.
	 */
	public function getDefinitions(): array
	{
		$definitions = array(
			array(
				'name' => 'ultimateimmo_authorizations',
				'description' => 'The ultimateimmo authorizations of the MCP service user: the module rights of that user and the route matrix the user may call (read, write, delete per route).',
				'inputSchema' => array(
					'type' => 'object',
					'properties' => array(),
					'required' => array(),
				),
			),
		);

		foreach (array_keys(self::$helpers) as $route) {
			$definitions[] = array(
				'name' => 'ultimateimmo_' . $route . '_search',
				'description' => 'Search the ' . $route . ' records of the module (the list of the REST route of the same name, read right).',
				'inputSchema' => array(
					'type' => 'object',
					'properties' => array(
						'sortfield' => array('type' => 'string', 'description' => 'Sort field, default t.rowid.'),
						'sortorder' => array('type' => 'string', 'description' => 'Sort order, ASC or DESC, default ASC.'),
						'limit' => array('type' => 'integer', 'description' => 'Limit for the list, default 100.'),
						'page' => array('type' => 'integer', 'description' => 'Page number, default 0.'),
						'sqlfilters' => array('type' => 'string', 'description' => 'Other criteria to filter answers separated by a comma. Syntax example "(t.ref:like:\'SO-%\')".'),
						'properties' => array('type' => 'string', 'description' => 'Restrict the data returned to these properties. Ignored if empty. Comma separated list of properties names.'),
					),
					'required' => array(),
				),
			);
			$definitions[] = array(
				'name' => 'ultimateimmo_' . $route . '_get',
				'description' => 'Get one ' . $route . ' record by its id (read right).',
				'inputSchema' => array(
					'type' => 'object',
					'properties' => array(
						'id' => array('type' => 'integer', 'description' => 'Id of the record.'),
					),
					'required' => array('id'),
				),
			);
			$definitions[] = array(
				'name' => 'ultimateimmo_' . $route . '_save',
				'description' => 'Create a ' . $route . ' record (write right), or update the record of the given id (write right).',
				'inputSchema' => array(
					'type' => 'object',
					'properties' => array(
						'id' => array('type' => 'integer', 'description' => 'Id of the record to update. Empty to create a new record.'),
						'data' => array('type' => 'object', 'description' => 'The fields to write, the payload of the REST POST or PUT route.'),
					),
					'required' => array('data'),
				),
			);
			$definitions[] = array(
				'name' => 'ultimateimmo_' . $route . '_delete',
				'description' => 'Delete one ' . $route . ' record by its id (delete right).',
				'inputSchema' => array(
					'type' => 'object',
					'properties' => array(
						'id' => array('type' => 'integer', 'description' => 'Id of the record.'),
					),
					'required' => array('id'),
				),
			);
		}

		return $definitions;
	}

	/**
	 * Execute a specific tool.
	 *
	 * The authorizations tool answers the authorizations picture of
	 * the service user; the tools of a route call the api helper of
	 * that route, which applies the rights of the routes map to the
	 * service user exactly the way the REST route does. A refused
	 * operation (missing right, missing record, guard of the payload)
	 * answers an array with an 'error' key: the ai tool handler turns
	 * it into the JSON-RPC error of the MCP protocol, and never into
	 * an internal server error.
	 *
	 * The answer of every operation is an array, the return type the
	 * core tool handler enforces (McpHandler::executeTool is typed
	 * array, a scalar or object answer of a tool becomes a TypeError
	 * the protocol answers as a generic internal error): a create
	 * answers the id of the new record under the 'id' key, a read
	 * answers the public fields of the record, a delete answers the
	 * success block of the route.
	 *
	 * @param string $toolName The name of the tool to execute.
	 * @param array<string, mixed> $args Associative array of arguments for the tool.
	 * @return array<int|string, mixed> The answer of the tool execution.
	 */
	public function execute(string $toolName, array $args)
	{
		if ($toolName === 'ultimateimmo_authorizations') {
			return $this->answerAuthorizations();
		}

		$matches = array();
		if (!preg_match('/^ultimateimmo_([a-z]+)_(search|get|save|delete)$/', $toolName, $matches)) {
			return array('error' => "Unknown tool '" . $toolName . "'.");
		}
		$route = $matches[1];
		$operation = $matches[2];
		if (!isset(self::$helpers[$route])) {
			return array('error' => "Unknown tool '" . $toolName . "'.");
		}

		$this->loadApiContext();
		$helper = $this->helper($route);

		try {
			switch ($operation) {
				case 'search':
					if (!Ultimateimmo::checkRouteRight($route, 'read')) {
						return self::refused($route, 'read');
					}
					return $helper->index(
						isset($args['sortfield']) ? (string) $args['sortfield'] : 't.rowid',
						isset($args['sortorder']) ? (string) $args['sortorder'] : 'ASC',
						isset($args['limit']) ? (int) $args['limit'] : 100,
						isset($args['page']) ? (int) $args['page'] : 0,
						isset($args['sqlfilters']) ? (string) $args['sqlfilters'] : '',
						isset($args['properties']) ? (string) $args['properties'] : ''
					);
				case 'get':
					if (!Ultimateimmo::checkRouteRight($route, 'read')) {
						return self::refused($route, 'read');
					}
					if (empty($args['id'])) {
						return array('error' => "The tool '" . $toolName . "' needs an 'id'.");
					}
					return self::asToolAnswer($helper->get((int) $args['id']));
				case 'save':
					if (!Ultimateimmo::checkRouteRight($route, 'write')) {
						return self::refused($route, 'write');
					}
					$data = isset($args['data']) ? $args['data'] : null;
					if (!is_array($data)) {
						return array('error' => "The tool '" . $toolName . "' needs a 'data' object.");
					}
					/** @var array<string, mixed> $data */
					if (empty($args['id'])) {
						return self::asToolAnswer($helper->post($data));
					}
					return self::asToolAnswer($helper->put((int) $args['id'], $data));
				case 'delete':
					if (!Ultimateimmo::checkRouteRight($route, 'delete')) {
						return self::refused($route, 'delete');
					}
					if (empty($args['id'])) {
						return array('error' => "The tool '" . $toolName . "' needs an 'id'.");
					}
					return $helper->delete((int) $args['id']);
			}
		} catch (RestException $e) {
			// The api helpers answer their refusals the REST way, a
			// RestException with the HTTP status code. The MCP
			// protocol wants the message in the answer, not a fatal.
			return array('error' => 'Route ' . $route . ' answered ' . $e->getCode() . ' for the tool ' . $toolName . ': ' . $e->getMessage());
		}
	}

	/**
	 * Return categories this tool belongs to.
	 *
	 * @return array<string> List of categories.
	 */
	public function getCategories(): array
	{
		return array('ultimateimmo');
	}

	/**
	 * The authorizations answer of the service user: the same answer
	 * the GET ultimateimmo/authorizations REST route gives, computed
	 * by the dispatcher for the user the MCP server runs the request
	 * for, so the route matrix and the tool behaviour stay one.
	 *
	 * @return array<string, mixed> The authorization picture.
	 */
	private function answerAuthorizations()
	{
		$this->loadApiContext();

		try {
			$api = new Ultimateimmo();
			return $api->authorizations();
		} catch (RestException $e) {
			return array('error' => 'The authorizations answer was refused: ' . $e->getCode() . ' ' . $e->getMessage());
		}
	}

	/**
	 * Load the api runtime the helpers need and point its users at the
	 * MCP service user.
	 *
	 * The MCP server runs in process with no REST authentication, so
	 * the two places the api code reads its user from are set here:
	 * DolibarrApiAccess::$user, which the instance access checks of
	 * the helpers read, and the acting user of the dispatcher, which
	 * every rights check of the routes map reads.
	 *
	 * @return void
	 */
	private function loadApiContext()
	{
		if (!class_exists('DolibarrApi')) {
			require_once DOL_DOCUMENT_ROOT . '/api/class/api.class.php';
		}
		if (!class_exists('DolibarrApiAccess')) {
			require_once DOL_DOCUMENT_ROOT . '/api/class/api_access.class.php';
		}
		dol_include_once('/ultimateimmo/class/api_ultimateimmo.class.php');

		DolibarrApiAccess::$user = $this->user;
		Ultimateimmo::setActingUser($this->user);
	}

	/**
	 * The api helper of a route.
	 *
	 * @param string $route Route name, key of the helpers map
	 * @return UltimateimmoApiImmoowner|UltimateimmoApiImmoproperty|UltimateimmoApiImmobuilding|UltimateimmoApiImmorenter|UltimateimmoApiImmorent|UltimateimmoApiImmoreceipt|UltimateimmoApiImmopayment|UltimateimmoApiImmocost|UltimateimmoApiImmocostdetail|UltimateimmoApiImmocosttype|UltimateimmoApiImmocompteur|UltimateimmoApiImmocompteurcost|UltimateimmoApiImmoindice|UltimateimmoApiImmoownertype|UltimateimmoApiImmorentertype The helper instance
	 */
	private function helper($route)
	{
		/** @var class-string<UltimateimmoApiImmoowner>|class-string<UltimateimmoApiImmoproperty>|class-string<UltimateimmoApiImmobuilding>|class-string<UltimateimmoApiImmorenter>|class-string<UltimateimmoApiImmorent>|class-string<UltimateimmoApiImmoreceipt>|class-string<UltimateimmoApiImmopayment>|class-string<UltimateimmoApiImmocost>|class-string<UltimateimmoApiImmocostdetail>|class-string<UltimateimmoApiImmocosttype>|class-string<UltimateimmoApiImmocompteur>|class-string<UltimateimmoApiImmocompteurcost>|class-string<UltimateimmoApiImmoindice>|class-string<UltimateimmoApiImmoownertype>|class-string<UltimateimmoApiImmorentertype> $class */
		$class = self::$helpers[$route];
		return new $class($this->db);
	}

	/**
	 * Map the answer of an api helper to the array the tool answers.
	 *
	 * The helpers answer the shape of their REST route: an int (the
	 * id) on a create, the cleaned record object on a read, an array
	 * on a delete. The core tool handler returns the answer through
	 * a method typed array, so the scalars and objects become arrays
	 * here: the id rides under the 'id' key, the record becomes the
	 * array of its public properties (the shape _cleanObjectDatas
	 * leaves carries no 'error' property, which the protocol layer
	 * would read as a refusal).
	 *
	 * @param mixed $result The answer of the api helper
	 * @return array<int|string, mixed> The array answer of the tool
	 */
	private static function asToolAnswer($result)
	{
		if (is_array($result)) {
			return $result;
		}
		if (is_object($result)) {
			return get_object_vars($result);
		}
		return array('id' => $result);
	}

	/**
	 * The refusal answer of a rights check.
	 *
	 * @param string $route Route name the operation was refused on
	 * @param string $mode  'read', 'write' or 'delete'
	 * @return array<string, string> The error answer
	 */
	private static function refused($route, $mode)
	{
		return array('error' => 'The MCP service user lacks the ' . $mode . ' right on the route ' . $route . '.');
	}
}
