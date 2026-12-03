<?php
/* Copyright (C) 2004-2018 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2013-2016 Olivier Geffroy      <jeff@jeffinfo.com>
 * Copyright (C) 2015-2018 Alexandre Spangaro   <aspangaro@zendsi.com>
 * Copyright (C) 2018-2021 Philippe GRAND       <philippe.grand@atoo-net.com>
 * Copyright (C) 2026 MDW <mdeweerd@users.noreply.github.com>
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
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

/**
 *    \defgroup   ultimateimmo     Module Ultimateimmo
 *  \brief      ultimateimmo     module descriptor.
 *
 *  \file       htdocs/ultimateimmo/core/modules/modUltimateimmo.class.php
 *  \ingroup    ultimateimmo
 *  \brief      Description and activation file for module Ultimateimmo
 */
include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 *  Description and activation class for module Ultimateimmo
 */
class modUltimateimmo extends DolibarrModules
{
	/**
	 * Constructor. Define names, constants, directories, boxes, permissions
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		global $langs, $conf;

		$this->db = $db;

		// Id for module (must be unique).
		// Use here a free id (See in Home -> System information -> Dolibarr for list of used modules id).
		$this->numero = 113050;
		// Key text used to identify module (for permissions, menus, etc...)
		$this->rights_class = 'ultimateimmo';
		// Gives the possibility to the module, to provide his own family info and position of this family.
		$this->familyinfo = array(
			'atoonet' => array(
				'position' => '001',
				'label' => $langs->trans("AtooNet")
			)
		);

		// Family can be 'crm','financial','hr','projects','products','ecm','technic','interface','other'
		// It is used to group modules by family in module setup page
		$this->family = "Atoo.Net";
		// Module position in the family on 2 digits ('01', '10', '20', ...)
		$this->module_position = '01';
		// Gives the possibility to the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this)
		//$this->familyinfo = array('myownfamily' => array('position' => '01', 'label' => $langs->trans("MyOwnFamily")));

		// Module label (no space allowed), used if translation string 'ModuleUltimateimmoName' not found (MyModue is name of module).
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		// Module description, used if translation string 'ModuleUltimateimmoDesc' not found (MyModue is name of module).
		$this->description = "ModuleUltimateimmoDesc";
		// Used only if file README.md and README-LL.md not found.
		$this->descriptionlong = "Solution logicielle très puissante pour toutes les agences immobilières et autres professionnels de l'immobilier";
		$editors = array('ATOO.NET', 'Jeffinfo SARL');
		$this->editor_name = implode(',', $editors);
		$editor_url = array('https://www.atoo-net.com', 'https://www.jeffinfo.com/');
		$this->editor_url = implode(', &nbsp;', $editor_url);

		// Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'
		$this->version = '15.0.0';
		// Key used in llx_const table to save module status enabled/disabled (where ULTIMATEIMMO is value of property name of module in uppercase)
		$this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
		// Name of image file used for this module.
		// If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'
		// If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'
		$this->picto = 'company';

		// Defined all module parts (triggers, login, substitutions, menus, css, etc...)
		// for default path (eg: /ultimateimmo/core/xxxxx) (0=disable, 1=enable)
		// for specific path of parts (eg: /ultimateimmo/core/modules/barcode)
		// for specific css file (eg: /ultimateimmo/css/ultimateimmo.css.php)
		$this->module_parts = array(
			'triggers' => 1,// Set this to 1 if module has its own trigger directory (core/triggers)
			'login' => 0,// Set this to 1 if module has its own login method file (core/login)
			'substitutions' => 1,
			// Set this to 1 if module has its own substitution function file (core/substitutions)
			'menus' => 0,
			// Set this to 1 if module has its own menus handler directory (core/menus)
			'theme' => 0,
			// Set this to 1 if module has its own theme directory (theme)
			'tpl' => 0,
			// Set this to 1 if module overwrite template dir (core/tpl)
			'barcode' => 0,
			// Set this to 1 if module has its own barcode directory (core/modules/barcode)
			'models' => 1,
			// Set this to 1 if module has its own models directory (core/modules/xxx)
			'css' => array('/ultimateimmo/css/ultimateimmo.css.php'),
			// Set this to relative path of css file if module has its own css file
			'js' => array('/ultimateimmo/js/ultimateimmo.js.php'),
			// Set this to relative path of js file if module must load a js on all pages
			'hooks' => array('data' => array('leftblock','index', 'searchform', 'thirdpartycard', 'commcard',
				'categorycard', 'contactcard', 'actioncard', 'agendathirdparty',
				'projectthirdparty',
				'infothirdparty', 'thirdpartybancard', 'consumptionthirdparty',
				'thirdpartynotification', 'thirdpartymargins',
				'thirdpartycustomerprice', 'searchform', 'globalcard','elementproperties',
				'aimcp'),
				'entity' => '0')
			// Set here all hooks context managed by module. To find available hook context, make a "grep -r '>initHooks(' *" on source code. You can also set hook context 'all'
			// The 'aimcp' context is the addMcpTools hook of the integrated
			// MCP server of the core ai module (Dolibarr 24 and newer),
			// which registers class/ultimateimmomcptools.class.php on it.
		);

		// Data directories to create when module is enabled.
		// Example: this->dirs = array("/ultimateimmo/temp","/ultimateimmo/subdir");
		$this->dirs = array(
			'/ultimateimmo',
			'/ultimateimmo/cost',
			'/ultimateimmo/rent',
			'/ultimateimmo/local',
			'/ultimateimmo/photo',
			'/ultimateimmo/property',
			'/ultimateimmo/owner',
			'/ultimateimmo/receipt',
			'/ultimateimmo/renter',
			'/ultimateimmo/rentmassgen'
		);

		// Config pages. Put here list of php page, stored into ultimateimmo/admin directory, to use to setup module.
		$this->config_page_url = array("immoreceipt.php@ultimateimmo");

		// Dependencies
		$this->hidden = false;            // A condition to hide module
		$this->depends = array("modSociete",
			"modBanque");        // List of module class names as string that must be enabled if this module is enabled
		$this->requiredby = array();    // List of module ids to disable if this one is disabled
		$this->conflictwith = array();    // List of module class names as string this module is in conflict with
		$this->langfiles = array("ultimateimmo@ultimateimmo");
		$this->phpmin = array(7, 4);                    // Minimum version of PHP required by module
		$this->need_dolibarr_version = array(20, 0);    // Minimum version of Dolibarr required by module
		$this->warnings_activation = array();                     // Warning to show when we activate module. array('always'='text') or array('FR'='textfr','ES'='textes'...)
		$this->warnings_activation_ext = array();                 // Warning to show when we activate an external module. array('always'='text') or array('FR'='textfr','ES'='textes'...)
		//$this->automatic_activation = array('FR'=>'UltimateimmoWasAutomaticallyActivatedBecauseOfYourCountryChoice');
		//$this->always_enabled = true;								// If true, can't be disabled

		// Constants
		// List of particular constants to add when module is enabled (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive)
		// Example: $this->const=array(0=>array('ULTIMATEIMMO_MYNEWCONST1','chaine','myvalue','This is a constant to add',1),
		//							   1=>array('ULTIMATEIMMO_MYNEWCONST2','chaine','myvalue','This is another constant to add',0, 'current', 1)
		// );
		$this->const = array(
			0 => array("ULTIMATEIMMO_ADDON_PDF", "chaine", "quittance", "Name of the ultimateimmo generation manager in PDF format", 0),
			1 => array("ULTIMATEIMMO_ADDON_NUMBER", "chaine", "mod_ultimateimmo_standard", "Name for numbering manager for ultimateimmo", 0),
			2 => array("ULTIMATEIMMO_ADDON_PDF_ODT_PATH", "chaine", "DOL_DATA_ROOT/doctemplates/ultimateimmo", "", 0),
		);

		if (!isset($conf->ultimateimmo) || !isset($conf->ultimateimmo->enabled)) {
			$conf->ultimateimmo = new stdClass();
			$conf->ultimateimmo->enabled = 0;
		}


		// Array to add new pages in new tabs
		$this->tabs = array();
		// Example:
		//$this->tabs[] = array('data'=>'thirdparty:+tabimmoowner_card:ImmoOwner:ultimateimmo@ultimateimmo:/ultimateimmo/owner/immoowner_card.php?id=__ID__');  					// To add a new tab identified by code tabname1
		// $this->tabs[] = array('data'=>'objecttype:+tabname2:SUBSTITUTION_Title2:mylangfile@ultimateimmo:$user->rights->othermodule->read:/ultimateimmo/mynewtab2.php?id=__ID__',  	// To add another new tab identified by code tabname2. Label will be result of calling all substitution functions on 'Title2' key.
		// $this->tabs[] = array('data'=>'objecttype:-tabname:NU:conditiontoremove');												     										// To remove an existing tab identified by code tabname
		//
		// Where objecttype can be
		// 'categories_x'	  to add a tab in category view (replace 'x' by type of category (0=product, 1=supplier, 2=customer, 3=member)
		// 'contact'          to add a tab in contact view
		// 'contract'         to add a tab in contract view
		// 'group'            to add a tab in group view
		// 'intervention'     to add a tab in intervention view
		// 'invoice'          to add a tab in customer invoice view
		// 'invoice_supplier' to add a tab in supplier invoice view
		// 'member'           to add a tab in fundation member view
		// 'opensurveypoll'	  to add a tab in opensurvey poll view
		// 'order'            to add a tab in customer order view
		// 'order_supplier'   to add a tab in supplier order view
		// 'payment'		  to add a tab in payment view
		// 'payment_supplier' to add a tab in supplier payment view
		// 'product'          to add a tab in product view
		// 'propal'           to add a tab in propal view
		// 'project'          to add a tab in project view
		// 'stock'            to add a tab in stock view
		// 'thirdparty'       to add a tab in third party view
		// 'user'             to add a tab in user view


		// Dictionaries
		$this->dictionaries = array(
			'langs' => 'ultimateimmo@ultimateimmo',
			'tabname' => array(
				MAIN_DB_PREFIX . "c_ultimateimmo_diagnostic",
				MAIN_DB_PREFIX . "c_ultimateimmo_immorent_type",
				MAIN_DB_PREFIX . "c_ultimateimmo_immoproperty_type",
				MAIN_DB_PREFIX . "c_ultimateimmo_juridique",
				MAIN_DB_PREFIX . "c_ultimateimmo_builtdate",
				MAIN_DB_PREFIX . "c_ultimateimmo_immocost_type",
				MAIN_DB_PREFIX . "c_ultimateimmo_immocompteur_type",
				MAIN_DB_PREFIX . "ultimateimmo_immoindice",
			),
			'tablib' => array(
				"DiagnosticImmo",
				"ImmorentType",
				"ImmoProperty_Type",
				"Juridique",
				"BuiltDate",
				"ImmoCost_Type",
				"ImmoCompteurType",
				"ImmoIndice",
			),
			'tabsql' => array(
				'SELECT d.rowid as rowid, d.code, d.label, d.active FROM ' . MAIN_DB_PREFIX . 'c_ultimateimmo_diagnostic as d',
				'SELECT t.rowid as rowid, t.code, t.label, t.active FROM ' . MAIN_DB_PREFIX . 'c_ultimateimmo_immorent_type as t',
				'SELECT tp.rowid as rowid, tp.code, tp.label, tp.active FROM ' . MAIN_DB_PREFIX . 'c_ultimateimmo_immoproperty_type as tp',
				'SELECT t.rowid as rowid, t.code, t.label, t.active FROM ' . MAIN_DB_PREFIX . 'c_ultimateimmo_juridique as t',
				'SELECT t.rowid as rowid, t.code, t.label, t.active FROM ' . MAIN_DB_PREFIX . 'c_ultimateimmo_builtdate as t',
				'SELECT t.rowid as rowid, t.ref, t.label, t.famille, t.status FROM ' . MAIN_DB_PREFIX . 'ultimateimmo_immocost_type as t',
				'SELECT t.rowid as rowid, t.ref, t.label, t.active FROM ' . MAIN_DB_PREFIX . 'c_ultimateimmo_immocompteur_type as t',
				'SELECT t.rowid as rowid, t.date_start, t.date_end, t.type_indice,t.amount, t.active FROM ' . MAIN_DB_PREFIX . 'ultimateimmo_immoindice as t'
			),
			'tabsqlsort' => array(
				"label ASC", "label ASC", "label ASC", "label ASC", "label ASC", "label ASC", "label ASC", "rowid ASC"
			),
			'tabfield' => array(
				"code,label", "code,label", "code,label", "code,label", "code,label", "ref,label,famille,status", "ref,label", "date_start,date_end,type_indice,amount",
			),
			'tabfieldvalue' => array(
				"code,label", "code,label", "code,label", "code,label", "code,label", "ref,label,famille,status", "ref,label", "date_start,date_end,type_indice,amount"
			),
			'tabfieldinsert' => array(
				"code,label", "code,label", "code,label", "code,label", "code,label", "ref,label,famille,status", "ref,label", "date_start,date_end,type_indice,amount"
			),
			'tabrowid' => array(
				"rowid", "rowid", "rowid", "rowid", "rowid", "rowid", "rowid", "rowid"
			),
			'tabcond' => array(
				(bool) $conf->ultimateimmo->enabled,
				(bool) $conf->ultimateimmo->enabled,
				(bool) $conf->ultimateimmo->enabled,
				(bool) $conf->ultimateimmo->enabled,
				(bool) $conf->ultimateimmo->enabled,
				(bool) $conf->ultimateimmo->enabled,
				(bool) $conf->ultimateimmo->enabled,
				(bool) $conf->ultimateimmo->enabled,
			),
			'tabhelp' => array(
				array(),
				array(),
				array(),
				array(),
				array(),
				array(),
				array(),
				array(),
			)
		);

		// Boxes/Widgets
		// Add here list of php file(s) stored in ultimateimmo/core/boxes that contains class to show a widget.
		$this->boxes = array(
			//0 => array('file'               => 'box_immorenter.php', 'note' => 'Widget provided by Ultimateimmo',
			//		   'enabledbydefaulton' => 'Home')
			//1=>array('file'=>'immobilierwidget2.php@ultimateimmo','note'=>'Widget provided by ultimateimmo'),
			//2=>array('file'=>'immobilierwidget3.php@ultimateimmo','note'=>'Widget provided by ultimateimmo')
		);


		// Cronjobs (List of cron jobs entries to add when module is enabled)
		// unit_frequency must be 60 for minute, 3600 for hour, 86400 for day, 604800 for week
		$this->cronjobs = array(
			0 => array('label' => 'MyJob label', 'jobtype' => 'method',
				'class' => '/ultimateimmo/class/immorenter.class.php', 'objectname' => 'ImmoRenter',
				'method' => 'doScheduledJob', 'parameters' => '', 'comment' => 'Comment',
				'frequency' => 2, 'unitfrequency' => 3600, 'status' => 0, 'test' => true)
		);
		// Example: $this->cronjobs=array(0=>array('label'=>'My label', 'jobtype'=>'method', 'class'=>'/dir/class/file.class.php', 'objectname'=>'MyClass', 'method'=>'myMethod', 'parameters'=>'param1, param2', 'comment'=>'Comment', 'frequency'=>2, 'unitfrequency'=>3600, 'status'=>0, 'test'=>true),
		//								1=>array('label'=>'My label', 'jobtype'=>'command', 'command'=>'', 'parameters'=>'param1, param2', 'comment'=>'Comment', 'frequency'=>1, 'unitfrequency'=>3600*24, 'status'=>0, 'test'=>true)
		// );


		// Permissions
		$this->rights = array();        // Permission array used by this module

		$r = 0;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read ultimateimmo';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'read';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = '';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update ultimateimmo';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'write';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = '';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete ultimateimmo';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'delete';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = '';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read renter';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'renter';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update renter';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'renter';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete renter';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'renter';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read rent';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'rent';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update rent';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'rent';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete rent';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'rent';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read owner';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'owner';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update owner';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'owner';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete owner';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'owner';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read property';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'property';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update property';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'property';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete property';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'property';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read receipt';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'receipt';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update receipt';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'receipt';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete receipt';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'receipt';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read payment';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'payment';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update payment';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'payment';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete payment';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'payment';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read cost';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'cost';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update cost';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'cost';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete cost';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'cost';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read cost_type';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'cost_type';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update cost_type';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'cost_type';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete cost_type';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'cost_type';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read compteur';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immocompteur';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update compteur';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immocompteur';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete compteur';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immocompteur';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read dict';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'dict';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update dict';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'dict';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete dict';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'dict';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';

		// Permissions used by the building, indice and cost pages but
		// never declared: reading them raised a PHP 8 warning and the
		// checks were always false
		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read building';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immobuilding';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update building';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immobuilding';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete building';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immobuilding';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read indice';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immoindice';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update indice';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immoindice';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete indice';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immoindice';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Read immocost';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immocost';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'read';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Create/Update immocost';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immocost';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'write';                    // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)

		$r++;
		$this->rights[$r][0] = $this->numero + $r;    // Permission id (must not be already used)
		$this->rights[$r][1] = 'Delete immocost';    // Permission label
		$this->rights[$r][3] = 1;                    // Permission by default for new user (0/1)
		$this->rights[$r][4] = 'immocost';                // In php code, permission will be checked by test if ($user->rights->ultimateimmo->level1->level2)
		$this->rights[$r][5] = 'delete';

		// Main menu entries
		$this->menu = array();            // List of menus to add
		$r = 0;

		// Add here entries to declare new menus
		$this->menu[$r++] = array(
			'fk_menu' => '',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'top',                            // This is a Top menu entry
			'titre' => 'UltimateImmo',
			'mainmenu' => 'properties',
			'leftmenu' => '',
			'url' => '/ultimateimmo/dashboard.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

///Owner

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoOwner',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immoowner',
			'url' => '/ultimateimmo/owner/immoowner_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immoowner',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuNewImmoOwner',
			'mainmenu' => 'properties',
			'leftmenu' => '',
			'url' => '/ultimateimmo/owner/immoowner_card.php?action=create',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immoowner',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuListImmoOwnerType',
			'mainmenu' => 'properties',
			'leftmenu' => '',
			'url' => '/ultimateimmo/owner_type/immoowner_type_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immoowner',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuNewImmoOwnerType',
			'mainmenu' => 'properties',
			'leftmenu' => '',
			'url' => '/ultimateimmo/owner_type/immoowner_type_card.php?action=create',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoProperty',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immoproperty',
			'url' => '/ultimateimmo/property/immoproperty_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immoproperty',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuNewImmoProperty',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immoproperty_new',
			'url' => '/ultimateimmo/property/immoproperty_card.php?action=create',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		//Lot Fiscal
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoLotFiscal',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immobuilding',
			'url' => '/ultimateimmo/building/immobuilding_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both 		// 0=Menu for internal users, 1=external users, 2=both

		//Compteur
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoCompteur',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocompteur',
			'url' => '/ultimateimmo/compteur/immocompteur_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '$user->rights->ultimateimmo->immocompteur->read',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immocompteur',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuNewImmoCompteur',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocompteur_new',
			'url' => '/ultimateimmo/compteur/immocompteur_card.php?action=create',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '$user->rights->ultimateimmo->immocompteur->write',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immocompteur',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoCompteurStats',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocompteur_stats',
			'url' => '/ultimateimmo/compteur/stats.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '$user->rights->ultimateimmo->immocompteur->read',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);        // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immocompteur',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoCompteurStatsYear',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocompteur_stats_year',
			'url' => '/ultimateimmo/compteur/stats_by_year.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '$user->rights->ultimateimmo->immocompteur->read',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immocompteur',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoCompteurCost',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocompteur_cost',
			'url' => '/ultimateimmo/compteurcost/immocompteur_cost_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '$user->rights->ultimateimmo->immocompteur->read',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);

		//// renter
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoRenter',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immorenter',
			'url' => '/ultimateimmo/renter/immorenter_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immorenter',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuNewImmoRenter',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immorenter_new',
			'url' => '/ultimateimmo/renter/immorenter_card.php?action=create',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both


		/// rent


		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoRent',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immorent',
			'url' => '/ultimateimmo/rent/immorent_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immorent',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuNewImmoRent',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immorent_new',
			'url' => '/ultimateimmo/rent/immorent_card.php?action=create',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both


		// receipt

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuListImmoReceipt',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immoreceipt',
			'url' => '/ultimateimmo/receipt/immoreceipt_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both


		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immoreceipt',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuAllReceiptperContract',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immoreceipt_createall',
			'url' => '/ultimateimmo/receipt/immoreceipt_card.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immoreceipt',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuValidateReceipt',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immoreceipt_validaterent',
			'url' => '/ultimateimmo/receipt/immoreceipt_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immoreceipt',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuListImmoReceiptStats',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immoreceipt',
			'url' => '/ultimateimmo/receipt/stats.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuImmoPayment',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immopayment',
			'url' => '/ultimateimmo/payment/immopayment_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immopayment',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuNewImmoPayment',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immopayment_new',
			'url' => '/ultimateimmo/payment/immopayment_card.php?actionlist=createall',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immopayment',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuListImmoPayment',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immopayment_list',
			'url' => '/ultimateimmo/payment/immopayment_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immopayment',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuListImmoPaymentStats',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immopayment_list',
			'url' => '/ultimateimmo/payment/stats.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuListImmoCost',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocost',
			'url' => '/ultimateimmo/cost/immocost_list.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both
		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immocost',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuNewImmoCost',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocost_new_cost',
			'url' => '/ultimateimmo/cost/immocost_card.php?action=create',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immocost',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuRenterCost',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocost_renter_cost',
			'url' => '/ultimateimmo/cost/cost_renter.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both


		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immocost',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuStatisticsCost',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocost_stats_cost',
			'url' => '/ultimateimmo/cost/stats.php?type_stats=cost_type',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties,fk_leftmenu=ultimateimmo_immocost',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuStatisticsCostFourn',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocost_stats_cost',
			'url' => '/ultimateimmo/cost/stats.php?type_stats=fourn_type',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuSpreadCharges',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immospreadcharge',
			'url' => '/ultimateimmo/cost/immopreadcharges_card.php?action=create',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);


		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuStatisticsResult',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocost_stats_result',
			'url' => '/ultimateimmo/result/result.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

		$this->menu[$r++] = array(
			'fk_menu' => 'fk_mainmenu=properties',
			// '' if this is a top menu. For left menu, use 'fk_mainmenu=xxx' or 'fk_mainmenu=xxx,fk_leftmenu=yyy' where xxx is mainmenucode and yyy is a leftmenucode
			'type' => 'left',                            // This is a Left menu entry
			'titre' => 'MenuDictionarie',
			'mainmenu' => 'properties',
			'leftmenu' => 'ultimateimmo_immocost_dictionarie',
			'url' => '/ultimateimmo/dict.php',
			'langs' => 'ultimateimmo@ultimateimmo',
			// Lang file to use (without .lang) by module. File must be in langs/code_CODE/ directory.
			'position' => 1100 + $r,
			'enabled' => '$conf->ultimateimmo->enabled',
			// Define condition to show or hide menu entry. Use '$conf->ultimateimmo->enabled' if entry must be visible if module is enabled. Use '$leftmenu==\'system\'' to show if leftmenu system is selected.
			'perms' => '1',
			// Use 'perms'=>'$user->rights->ultimateimmo->level1->level2' if you want your menu with a permission rules
			'target' => '',
			'user' => 2
		);                                // 0=Menu for internal users, 1=external users, 2=both

	}

	/**
	 *    Function called when module is enabled.
	 *    The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 *    It also creates data directories
	 *
	 * @param string $options Options when enabling module ('', 'noboxes')
	 * @return     int                1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $conf, $langs, $mysoc;
		$this->_load_tables('/ultimateimmo/sql/');

		// Create extrafields
		include_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';
		$extrafields = new ExtraFields($this->db);

		//$result1=$extrafields->addExtraField('myattr1', "New Attr 1 label", 'boolean', 1,  3, 'thirdparty',   0, 0, '', '', 1, '', 0, 0, '', '', 'ultimateimmo@ultimateimmo', '$conf->ultimateimmo->enabled');
		//$result2=$extrafields->addExtraField('myattr2', "New Attr 2 label", 'varchar', 1, 10, 'project',      0, 0, '', '', 1, '', 0, 0, '', '', 'ultimateimmo@ultimateimmo', '$conf->ultimateimmo->enabled');
		//$result3=$extrafields->addExtraField('myattr3', "New Attr 3 label", 'varchar', 1, 10, 'bank_account', 0, 0, '', '', 1, '', 0, 0, '', '', 'ultimateimmo@ultimateimmo', '$conf->ultimateimmo->enabled');
		//$result4=$extrafields->addExtraField('myattr4', "New Attr 4 label", 'select',  1,  3, 'thirdparty',   0, 1, '', array('options'=>array('code1'=>'Val1','code2'=>'Val2','code3'=>'Val3')), 1 '', 0, 0, '', '', 'ultimateimmo@ultimateimmo', '$conf->ultimateimmo->enabled');
		//$result5=$extrafields->addExtraField('myattr5', "New Attr 5 label", 'text',    1, 10, 'user',         0, 0, '', '', 1, '', 0, 0, '', '', 'ultimateimmo@ultimateimmo', '$conf->ultimateimmo->enabled');

		$sql = array(
			"INSERT IGNORE INTO " . MAIN_DB_PREFIX . "c_ultimateimmo_immoreceipt_status (rowid, code, label, active) VALUES
					(0, 'STATUS_DRAFT', '" . $langs->trans("Draft") . "', 1),
					(1, 'STATUS_VALIDATED', '" . $langs->trans("Validate") . "', 1);"
		);

		// The diagnostics and rent-index dictionaries ship empty
		// upstream. A company that declares France receives, on
		// activation, the mandatory French real estate diagnostics
		// and the quarterly IRL reference values (INSEE, base 100
		// fourth quarter 1998) the annual rent revision divides;
		// the rows come from the INSEE Informations rapides of
		// 2026-01-15. Each table is filled only when it is still
		// empty, so a reactivation never duplicates nor overwrites
		// what the users recorded themselves, and nothing is
		// inserted for another country (the dictionaries of the
		// dict.php tabs stay the source of truth for every other
		// case).
		if (is_object($mysoc) && $mysoc->country_code == 'FR') {
			$resql = $this->db->query("SELECT COUNT(*) AS nb FROM " . MAIN_DB_PREFIX . "c_ultimateimmo_diagnostic");
			$nbdict = ($resql ? (int) $this->db->fetch_object($resql)->nb : 0);
			if ($resql) {
				$this->db->free($resql);
			}
			if ($nbdict == 0) {
				$sql[] = "INSERT INTO " . MAIN_DB_PREFIX . "c_ultimateimmo_diagnostic (code, entity, label, active) VALUES
					('DPE', " . (int) $conf->entity . ", 'Diagnostic de performance énergétique', 1),
					('AMIANTE', " . (int) $conf->entity . ", 'Amiante : dossier amiante des parties privatives (DAPP)', 1),
					('PLOMB', " . (int) $conf->entity . ", 'Plomb : constat de risque d''exposition au plomb (CREP)', 1),
					('TERMITES', " . (int) $conf->entity . ", 'Termites : état parasitaire', 1),
					('ELEC', " . (int) $conf->entity . ", 'État de l''installation intérieure d''électricité', 1),
					('GAZ', " . (int) $conf->entity . ", 'État de l''installation intérieure de gaz', 1),
					('ERP', " . (int) $conf->entity . ", 'État des risques naturels, miniers et technologiques', 1),
					('CARREZ', " . (int) $conf->entity . ", 'Mesurage de superficie (loi Carrez)', 1),
					('ASSAIN', " . (int) $conf->entity . ", 'Assainissement non collectif (SPANC)', 1),
					('BRUIT', " . (int) $conf->entity . ", 'Nuisances sonores (aérodrome)', 1),
					('PISCINE', " . (int) $conf->entity . ", 'Sécurité des piscines', 1);";
			}

			$resql = $this->db->query("SELECT COUNT(*) AS nb FROM " . MAIN_DB_PREFIX . "ultimateimmo_immoindice");
			$nbindice = ($resql ? (int) $this->db->fetch_object($resql)->nb : 0);
			if ($resql) {
				$this->db->free($resql);
			}
			if ($nbindice == 0) {
				$sql[] = "INSERT INTO " . MAIN_DB_PREFIX . "ultimateimmo_immoindice (date_start, date_end, type_indice, amount, active) VALUES
					('2022-01-01', '2022-03-31', 'IRL INSEE', 133.93, 1),
					('2022-04-01', '2022-06-30', 'IRL INSEE', 135.84, 1),
					('2022-07-01', '2022-09-30', 'IRL INSEE', 136.27, 1),
					('2022-10-01', '2022-12-31', 'IRL INSEE', 137.26, 1),
					('2023-01-01', '2023-03-31', 'IRL INSEE', 138.61, 1),
					('2023-04-01', '2023-06-30', 'IRL INSEE', 140.59, 1),
					('2023-07-01', '2023-09-30', 'IRL INSEE', 141.03, 1),
					('2023-10-01', '2023-12-31', 'IRL INSEE', 142.06, 1),
					('2024-01-01', '2024-03-31', 'IRL INSEE', 143.46, 1),
					('2024-04-01', '2024-06-30', 'IRL INSEE', 145.17, 1),
					('2024-07-01', '2024-09-30', 'IRL INSEE', 144.51, 1),
					('2024-10-01', '2024-12-31', 'IRL INSEE', 144.64, 1),
					('2025-01-01', '2025-03-31', 'IRL INSEE', 145.47, 1),
					('2025-04-01', '2025-06-30', 'IRL INSEE', 146.68, 1),
					('2025-07-01', '2025-09-30', 'IRL INSEE', 145.77, 1),
					('2025-10-01', '2025-12-31', 'IRL INSEE', 145.78, 1);";
			}
		}

		// The cost types the cost cards, the ventilation and the
		// adjustment selectors read (fk_cost_type, the dict.php
		// "ImmoCost_Type" tab) ship the same way: sql/data.sql lists
		// eighteen of them, but _load_tables() only executes the
		// llx_*.sql files, so the table stays empty on activation.
		// The types that exist in every country are recorded for
		// every country through the module lang files, the way the
		// core dictionaries do (a language without a module file
		// falls back to the English label); a French company also
		// receives the types tied to the French rules, with their
		// French labels like the diagnostics above. The table is
		// filled only when it is still empty, so a reactivation
		// never duplicates nor overwrites what the users recorded
		// themselves.
		$langs->load("ultimateimmo@ultimateimmo");
		$resql = $this->db->query("SELECT COUNT(*) AS nb FROM " . MAIN_DB_PREFIX . "ultimateimmo_immocost_type");
		$nbcosttype = ($resql ? (int) $this->db->fetch_object($resql)->nb : 0);
		if ($resql) {
			$this->db->free($resql);
		}
		if ($nbcosttype == 0) {
			$famrecoverable = $this->transOrEnglish($langs, 'ImmoCostTypeFamilyRecoverable', 'Recoverable (tenant) charge');
			$famdeductible = $this->transOrEnglish($langs, 'ImmoCostTypeFamilyDeductible', 'Deductible expense');
			$famnondeductible = $this->transOrEnglish($langs, 'ImmoCostTypeFamilyNonDeductible', 'Non-deductible expense');
			$famcoownership = $this->transOrEnglish($langs, 'ImmoCostTypeFamilyCoownership', 'Co-ownership management');

			$costtypes = array(
				// Universal types, refs kept from sql/data.sql
				array('COSTTYPE001', 'ImmoCostTypeMaintenance', 'Building and equipment maintenance', $famrecoverable),
				array('COSTTYPE002', 'ImmoCostTypeCommonConsumption', 'Common-area utilities', $famrecoverable),
				array('COSTTYPE003', 'ImmoCostTypeIndividualConsumption', 'Individual utilities', $famrecoverable),
				array('COSTTYPE005', 'ImmoCostTypeOther', 'Other', $famrecoverable),
				array('COSTTYPE006', 'ImmoCostTypeAdminFees', 'Administration and management fees', $famdeductible),
				array('COSTTYPE007', 'ImmoCostTypeInsurance', 'Insurance premiums', $famdeductible),
				array('COSTTYPE008', 'ImmoCostTypeRepairs', 'Repair, upkeep and improvement works', $famdeductible),
				array('COSTTYPE014', 'ImmoCostTypeLoanInterest', 'Loan interest', $famdeductible),
			);

			if (is_object($mysoc) && $mysoc->country_code == 'FR') {
				// Types tied to the French rules (labels of sql/data.sql)
				$costtypes[] = array('COSTTYPE004', null, "Taxe d'enlèvement des ordures ménagères", $famrecoverable);
				$costtypes[] = array('COSTTYPE009', null, "Charges récupérables non récupérées au départ du locataire", $famdeductible);
				$costtypes[] = array('COSTTYPE010', null, "Indemnités d'éviction, frais de relogement", $famdeductible);
				$costtypes[] = array('COSTTYPE011', null, "Taxes foncières, taxes annexes", $famdeductible);
				$costtypes[] = array('COSTTYPE012', null, "Autres", $famdeductible);
				$costtypes[] = array('COSTTYPE013', null, "Charge non déductible", $famnondeductible);
				$costtypes[] = array('COSTTYPE015', null, "Provision pour charge", $famcoownership);
				$costtypes[] = array('COSTTYPE016', null, "Arrêté des comptes : Charges récupérables/locatives", $famcoownership);
				$costtypes[] = array('COSTTYPE017', null, "Arrêté des comptes : Charges déductibles", $famcoownership);
				$costtypes[] = array('COSTTYPE018', null, "Arrêté des comptes : Charges non déductibles", $famcoownership);
			}

			$sqlcosttype = "INSERT INTO " . MAIN_DB_PREFIX . "ultimateimmo_immocost_type (entity, ref, label, famille, fk_user_create, status, date_creation, tms) VALUES";
			$i = 0;
			foreach ($costtypes as $costtype) {
				$label = (is_null($costtype[1]) ? $costtype[2] : $this->transOrEnglish($langs, $costtype[1], $costtype[2]));
				$sqlcosttype .= ($i++ ? "," : "") . "\n(" . (int) $conf->entity . ", '" . $this->db->escape($costtype[0]) . "', '" . $this->db->escape($label) . "', '" . $this->db->escape($costtype[3]) . "', 1, 1, NOW(), NOW())";
			}
			$sql[] = $sqlcosttype . ";";
		}

		// The meter types answer the same question: the dictionary
		// table stays empty on activation although every reading
		// of the compteur card carries a compteur_type_id that is
		// notnull, and the stats pages default their filter to the
		// first active type, so an installation without types can
		// neither record a meter reading nor read its own stats.
		// The types exist in every country, so they are recorded
		// through the module lang files like the universal cost
		// types (English fallback for a language the module does
		// not ship), and the table is filled only when still
		// empty, so a reactivation never duplicates nor overwrites
		// what the users recorded themselves.
		$resql = $this->db->query("SELECT COUNT(*) AS nb FROM " . MAIN_DB_PREFIX . "c_ultimateimmo_immocompteur_type");
		$nbcompteurtype = ($resql ? (int) $this->db->fetch_object($resql)->nb : 0);
		if ($resql) {
			$this->db->free($resql);
		}
		if ($nbcompteurtype == 0) {
			$compteurtypes = array(
				array('COLD_WATER', 'ImmoCompteurTypeColdWater', 'Cold water'),
				array('HOT_WATER', 'ImmoCompteurTypeHotWater', 'Hot water'),
				array('ELECTRICITY', 'ImmoCompteurTypeElectricity', 'Electricity'),
				array('GAS', 'ImmoCompteurTypeGas', 'Gas'),
				array('HEATING', 'ImmoCompteurTypeHeating', 'Heating'),
				array('OTHER', 'ImmoCompteurTypeOther', 'Other'),
			);

			$sqlcompteurtype = "INSERT INTO " . MAIN_DB_PREFIX . "c_ultimateimmo_immocompteur_type (ref, entity, label, active) VALUES";
			$i = 0;
			foreach ($compteurtypes as $compteurtype) {
				$label = $this->transOrEnglish($langs, $compteurtype[1], $compteurtype[2]);
				$sqlcompteurtype .= ($i++ ? "," : "") . "\n('" . $this->db->escape($compteurtype[0]) . "', " . (int) $conf->entity . ", '" . $this->db->escape($label) . "', 1)";
			}
			$sql[] = $sqlcompteurtype . ";";
		}

		// Document templates
		$moduledir = 'ultimateimmo';
		$myTmpObjects = array();
		$myTmpObjects['ImmoCompteur'] = array('includerefgeneration' => 0, 'includedocgeneration' => 0);

		foreach ($myTmpObjects as $myTmpObjectKey => $myTmpObjectArray) {
			if ($myTmpObjectKey == 'ImmoCompteur') continue;
			if ($myTmpObjectArray['includerefgeneration']) {
				$src = DOL_DOCUMENT_ROOT . '/install/doctemplates/ultimateimmo/template_immocompteurs.odt';
				$dirodt = DOL_DATA_ROOT . '/doctemplates/ultimateimmo';
				$dest = $dirodt . '/template_immocompteurs.odt';

				if (file_exists($src) && !file_exists($dest)) {
					require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
					dol_mkdir($dirodt);
					$result = dol_copy($src, $dest, 0, 0);
					if ($result < 0) {
						$langs->load("errors");
						$this->error = $langs->trans('ErrorFailToCopyFile', $src, $dest);
						return 0;
					}
				}

				$sql = array_merge($sql, array(
					"DELETE FROM " . MAIN_DB_PREFIX . "document_model WHERE nom = 'standard_" . strtolower($myTmpObjectKey) . "' AND type = '" . strtolower($myTmpObjectKey) . "' AND entity = " . $conf->entity,
					"INSERT INTO " . MAIN_DB_PREFIX . "document_model (nom, type, entity) VALUES('standard_" . strtolower($myTmpObjectKey) . "','" . strtolower($myTmpObjectKey) . "'," . $conf->entity . ")",
					"DELETE FROM " . MAIN_DB_PREFIX . "document_model WHERE nom = 'generic_" . strtolower($myTmpObjectKey) . "_odt' AND type = '" . strtolower($myTmpObjectKey) . "' AND entity = " . $conf->entity,
					"INSERT INTO " . MAIN_DB_PREFIX . "document_model (nom, type, entity) VALUES('generic_" . strtolower($myTmpObjectKey) . "_odt', '" . strtolower($myTmpObjectKey) . "', " . $conf->entity . ")"
				));
			}
		}

		// The menu rows of an installation were inserted by the
		// descriptor of the version it first activated, and Dolibarr
		// never refreshes them: insert_menus() only creates, and an
		// upgrade keeps the entries of the old descriptor, whose GET
		// actions (createall on the receipt card, validaterent on the
		// receipt list) the CSRF protection of a hardened user
		// (MAIN_SECURITY_CSRF_WITH_TOKEN 3) refuses with 403. Deleting
		// the module menu rows before _init() re-creates them rebuilds
		// the menu from the descriptor of the running version at every
		// activation and upgrade.
		$this->delete_menus();

		$result = $this->_init($sql, $options);

		if ($result) {
			// Permissions added by a version newer than the one an
			// installation first activated are unknown to that
			// installation: Dolibarr registers them in llx_rights_def
			// on reactivation but grants them to nobody, so the checks
			// of the building, indice and cost pages stay false for
			// every existing user. Grant each of them to every user
			// that already holds an older permission of the module.
			// INSERT IGNORE keeps the migration idempotent
			// (uk_user_rights on entity, fk_user, fk_id).
			$newfamilies = array('immobuilding', 'immoindice', 'immocost');
			foreach ($this->rights as $right) {
				if (empty($right[4]) || !in_array($right[4], $newfamilies)) {
					continue;
				}
				$sqlmig = "INSERT IGNORE INTO " . MAIN_DB_PREFIX . "user_rights (entity, fk_user, fk_id)";
				$sqlmig .= " SELECT DISTINCT ur.entity, ur.fk_user, " . ((int) $right[0]);
				$sqlmig .= " FROM " . MAIN_DB_PREFIX . "user_rights ur";
				$sqlmig .= " JOIN " . MAIN_DB_PREFIX . "rights_def rd ON rd.id = ur.fk_id AND rd.entity = ur.entity";
				$sqlmig .= " WHERE rd.module = '" . $this->db->escape($this->rights_class) . "'";
				$this->db->query($sqlmig);
			}
		}

		return $result;
	}

	/**
	 * Return the translation of a module key, or the English
	 * fallback when the module ships no file for the loaded
	 * language. The cost-type seed of init() stores the result
	 * once at activation, so a language without a module lang
	 * file must not record the raw key.
	 *
	 * @param  Translate	$langs		Translation object
	 * @param  string		$key		Translation key of ultimateimmo@ultimateimmo
	 * @param  string		$fallback	English label for the languages without a module file
	 * @return string					Translated label, or the fallback
	 */
	private function transOrEnglish($langs, $key, $fallback)
	{
		$tmp = $langs->trans($key);
		return ($tmp != $key && $tmp != '') ? $tmp : $fallback;
	}

	/**
	 *    Function called when module is disabled.
	 *    Remove from database constants, boxes and permissions from Dolibarr database.
	 *    Data directories are not deleted
	 *
	 * @param string $options Options when enabling module ('', 'noboxes')
	 * @return     int                1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
