<?php
/* Copyright (C) 2025  LMDB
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
 * \file    core/modules/modLmdbadvancecontract.class.php
 * \ingroup lmdbadvancecontract
 * \brief   Description and activation file for module Lmdbadvancecontract
 */

include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';

/**
 * Class to describe and enable module Lmdbadvancecontract
 */
class modLmdbadvancecontract extends DolibarrModules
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
		$this->numero = 450001; // TODO Go on page https://wiki.dolibarr.org/index.php/List_of_modules_id to reserve an id here

		// Key text used to identify module (for permissions, menus, etc...)
		$this->rights_class = 'lmdbadvancecontract';

		// Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
		$this->family = "crm";

		// Module position in the directory (0 = first)
		$this->module_position = 500;

		// Gives the possibility for the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this)
		//$this->familyinfo = array(array('myownfamily' => array('position' => '001', 'label' => $langs->trans("MyOwnFamily"))));

		// Module label (no space allowed), used if translation string 'ModuleLmdbadvancecontractName' not found (ModuleLmdbadvancecontractName is used only for translation so use ModuleLmdbadvancecontractName instead)
		$this->name = preg_replace('/^mod/i', '', get_class($this));

		// Module description, used if translation string 'ModuleLmdbadvancecontractDesc' not found (ModuleLmdbadvancecontractDesc is used only for translation so use ModuleLmdbadvancecontractDesc instead)
		$this->description = "ModuleLmdbadvancecontractDesc";

		// Used only if file README.md and README-LL.md into module root
		$this->descriptionlong = "ModuleLmdbadvancecontractDescLong";

		// Author
		$this->editor_name = 'LMDB';
		$this->editor_url = 'https://www.lesmetiersdubatiment.fr';

		// Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated', 'experimental_deprecated' or a version string like 'x.y.z'
		$this->version = '1.0.0';

		// Url to the file with your last numberversion of this module
		//$this->url_last_version = 'https://www.example.com/versionmodule.txt';

		// Key used in llx_const table to save module status enabled/disabled (where LMDBADVANCECONTRACT is value of property name of module in uppercase)
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

		// Name of image file used for this module.
		$this->picto = 'contract';

		// Data directories to create when module is enabled.
		$this->dirs = array("/lmdbadvancecontract/temp");

		// Config pages. Put here list of php page, stored into lmdbadvancecontract/admin directory, to use to set up module.
		//$this->config_page_url = array("setup.php@lmdbadvancecontract");

		// Dependencies
		$this->hidden = false;
		$this->depends = array('modContrat');       // List of module class names that must be enabled if this module is enabled. Example: array('modFacture','modPropale','modBanque')
		$this->requiredby = array();                // List of module class names to disable if this one is disabled. Example: array('modFacture','modPropale')
		$this->conflictwith = array();               // List of module class names that this module is in conflict with. Example: array('modIncoterm')
		$this->langfiles = array("lmdbadvancecontract@lmdbadvancecontract");

		// Constants
		$this->const = array();

		// Rights (ID, perm label, boolean, 'module', 'level1', 'level2')
		$this->rights = array();
		$this->rights_class = 'lmdbadvancecontract';

		// Permissions provided by this module
		$this->rights[50001] = array('lire', 'Lire les contrats avancés', 1, 'lmdbadvancecontract', 'read');
		$this->rights[50002] = array('creer', 'Créer/Modifier les contrats avancés', 1, 'lmdbadvancecontract', 'write');

		// Main menu entries to add
		$this->menu = array();

		// Module parts
		$this->module_parts = array(
			'hooks' => array('data' => array('contrat/card')),
			'triggers' => array('data' => array('contrat/card', 'contrat/agenda')),
			'login' => 0,
			'substitutions' => 0,
			'menus' => 0,
			'tpl' => 0,
			'barcode' => 0,
			'models' => 0,
			'printing' => 0,
			'theme' => 0,
			'css' => array(),
			'js' => array(),
		);
	}

	/**
	 * Function called when module is enabled.
	 * The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 * It also creates data directories
	 *
	 * @param string $mode 'enable' or 'disable'
	 * @return int <0 if KO, >0 if OK
	 */
	public function init($mode = 'enable')
	{
		// Create extrafields on contrat object
		$result = $this->initExtrafields();
		if ($result < 0) {
			return -1;
		}

		$result = $this->_load_tables('/install/dev/sql/');
		if ($result < 0) {
			return -1;
		}

		return $this->_init($mode);
	}

	/**
	 * Function called when module is disabled
	 * Remove from database constants, boxes and permissions from Dolibarr database.
	 * Data directories are not deleted
	 *
	 * @param string $mode 'enable' or 'disable'
	 * @return int <0 if KO, >0 if OK
	 */
	public function remove($mode = 'disable')
	{
		// Remove extrafields
		$this->removeExtrafields();

		$sql = array();
		return $this->_remove($sql, $mode);
	}

	/**
	 * Create the extrafields on the contrat object
	 *
	 * @return int <0 if KO, >0 if OK
	 */
	private function initExtrafields()
	{
		$extrafields = new ExtraFields($this->db);

		// 1. Fréquence de facturation (select list)
		$extrafields->addExtraField(
			'frequency_billing',
			'FrequencyBilling',
			'select',
			100,
			'',
			'contrat',
			0,
			0,
			'',
			array('options' => array(
				'monthly' => 'Mensuelle',
				'bimonthly' => 'Bimensuelle',
				'quarterly' => 'Trimestrielle',
				'semiannual' => 'Semestrielle',
				'annual' => 'Annuelle'
			)),
			1,
			'',
			1,
			'',
			0
		);

		// 2. Date de début du contrat (date picker)
		$extrafields->addExtraField(
			'date_start',
			'DateStartContract',
			'date',
			101,
			'',
			'contrat',
			0,
			0,
			'',
			null,
			1,
			'',
			1,
			'',
			0
		);

		// 3. Date de fin du contrat (date picker)
		$extrafields->addExtraField(
			'date_end',
			'DateEndContract',
			'date',
			102,
			'',
			'contrat',
			0,
			0,
			'',
			null,
			1,
			'',
			1,
			'',
			0
		);

		// 4. Tacite reconduction (boolean switch)
		$extrafields->addExtraField(
			'tacit_renewal',
			'TacitRenewal',
			'boolean',
			103,
			1,
			'contrat',
			0,
			0,
			'',
			null,
			1,
			'',
			1,
			'',
			0
		);

		return 1;
	}

	/**
	 * Remove the extrafields from the contrat object
	 *
	 * @return int <0 if KO, >0 if OK
	 */
	private function removeExtrafields()
	{
		$extrafields = new ExtraFields($this->db);

		$extrafields->delete('frequency_billing', 'contrat');
		$extrafields->delete('date_start', 'contrat');
		$extrafields->delete('date_end', 'contrat');
		$extrafields->delete('tacit_renewal', 'contrat');

		return 1;
	}
}
