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
 * \file    class/actions_lmdbadvancecontract.class.php
 * \ingroup lmdbadvancecontract
 * \brief   Hooks for Lmdbadvancecontract module
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonhookactions.class.php';

/**
 * Class ActionsLmdbadvancecontract
 */
class ActionsLmdbadvancecontract extends CommonHookActions
{
	/**
	 * @var DoliDB Database handler.
	 */
	public $db;

	/**
	 * @var string Error code (or message)
	 */
	public $error = '';

	/**
	 * @var array Errors
	 */
	public $errors = array();

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
	}

	/**
	 * Hook to add extrafields into the contrat card form
	 *
	 * @param array $parameters Hook parameters
	 * @param CommonObject $object The object
	 * @param string $action Current action
	 * @param HookManager $hookmanager Hook manager
	 * @return int <0 if KO, 0 if no action, >0 if OK
	 */
	public function formObjectOptions($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $user;

		$context = $parameters['context'];
		$form = new Form($this->db);

		// Only on contrat card
		if (strpos($context, 'contratcard') === false && strpos($context, 'contrat/card') === false) {
			return 0;
		}

		if (!is_object($object) || empty($object->table_element) || $object->table_element !== 'contrat') {
			return 0;
		}

		// Check permission
		if (empty($user->rights->lmdbadvancecontract->read)) {
			return 0;
		}

		$extrafields = new ExtraFields($this->db);
		$extralabels = $extrafields->fetch_name_optionals_label($object->table_element, true);

		// Load existing values
		if (!empty($object->id)) {
			$object->fetch_optionals($object->id, $extralabels);
		}

		// --- Display section ---
		if ($action === 'create' || $action === 'edit') {
			print '<tr><td colspan="4"><hr><b>'.$langs->trans("LmdbAdvanceContractSection").'</b></td></tr>';

			// Fréquence de facturation
			print '<tr class="oddeven">';
			print '<td class="titlefieldcreate fieldrequired">'.$form->editfieldkey('FrequencyBilling', 'frequency_billing', '', $object, 0, 'string', '', 0, 0, '', 0, '', '', '', '', $langs->trans("FrequencyBilling")).'</td>';
			print '<td>';
			$frequency_options = array(
				'' => '',
				'monthly' => $langs->trans('Monthly'),
				'bimonthly' => $langs->trans('Bimonthly'),
				'quarterly' => $langs->trans('Quarterly'),
				'semiannual' => $langs->trans('Semiannual'),
				'annual' => $langs->trans('Annual'),
			);
			print $form->selectarray('options_frequency_billing', $frequency_options, $object->array_options['options_frequency_billing'], 1, 0, 0, '', 0, 0, 0, '', 'minwidth200');
			print '</td>';
			print '</tr>';

			// Date de début
			print '<tr class="oddeven">';
			print '<td>'.$form->editfieldkey('DateStartContract', 'date_start', '', $object, 0, 'string', '', 0, 0, '', 0, '', '', '', '', $langs->trans("DateStartContract")).'</td>';
			print '<td>';
			print $form->selectDate($object->array_options['options_date_start'], 'options_date_start', 0, 0, 0, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans("DateStartContract"));
			print '</td>';
			print '</tr>';

			// Date de fin
			print '<tr class="oddeven">';
			print '<td>'.$form->editfieldkey('DateEndContract', 'date_end', '', $object, 0, 'string', '', 0, 0, '', 0, '', '', '', '', $langs->trans("DateEndContract")).'</td>';
			print '<td>';
			print $form->selectDate($object->array_options['options_date_end'], 'options_date_end', 0, 0, 0, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans("DateEndContract"));
			print '</td>';
			print '</tr>';

			// Tacite reconduction
			print '<tr class="oddeven">';
			print '<td>'.$form->editfieldkey('TacitRenewal', 'tacit_renewal', '', $object, 0, 'string', '', 0, 0, '', 0, '', '', '', '', $langs->trans("TacitRenewal")).'</td>';
			print '<td>';
			print $form->selectyesno('options_tacit_renewal', $object->array_options['options_tacit_renewal'], 1);
			print '</td>';
			print '</tr>';
		}

		// --- View mode ---
		if ($action !== 'create' && $action !== 'edit') {
			print '<tr><td colspan="4"><hr><b>'.$langs->trans("LmdbAdvanceContractSection").'</b></td></tr>';

			// Fréquence de facturation
			print '<tr class="oddeven">';
			print '<td class="titlefield">'.$langs->trans("FrequencyBilling").'</td>';
			print '<td>';
			$frequency_labels = array(
				'monthly' => $langs->trans('Monthly'),
				'bimonthly' => $langs->trans('Bimonthly'),
				'quarterly' => $langs->trans('Quarterly'),
				'semiannual' => $langs->trans('Semiannual'),
				'annual' => $langs->trans('Annual'),
			);
			$val = $object->array_options['options_frequency_billing'];
			print isset($frequency_labels[$val]) ? $frequency_labels[$val] : '';
			print '</td>';
			print '</tr>';

			// Date de début
			print '<tr class="oddeven">';
			print '<td>'.$langs->trans("DateStartContract").'</td>';
			print '<td>'.dol_print_date($object->array_options['options_date_start'], 'day').'</td>';
			print '</tr>';

			// Date de fin
			print '<tr class="oddeven">';
			print '<td>'.$langs->trans("DateEndContract").'</td>';
			print '<td>'.dol_print_date($object->array_options['options_date_end'], 'day').'</td>';
			print '</tr>';

			// Tacite reconduction
			print '<tr class="oddeven">';
			print '<td>'.$langs->trans("TacitRenewal").'</td>';
			print '<td>'.($object->array_options['options_tacit_renewal'] ? $langs->trans("Yes") : $langs->trans("No")).'</td>';
			print '</tr>';
		}

		return 0;
	}

	/**
	 * Hook to save extrafields when contrat is saved
	 *
	 * @param array $parameters Hook parameters
	 * @param CommonObject $object The object
	 * @param string $action Current action
	 * @param HookManager $hookmanager Hook manager
	 * @return int <0 if KO, 0 if no action, >0 if OK
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $user;

		$context = $parameters['context'];

		if (strpos($context, 'contratcard') === false && strpos($context, 'contrat/card') === false) {
			return 0;
		}

		if (!is_object($object) || empty($object->table_element) || $object->table_element !== 'contrat') {
			return 0;
		}

		if (empty($user->rights->lmdbadvancecontract->write)) {
			return 0;
		}

		// Save extrafields from POST
		if ($action === 'add' || $action === 'update') {
			$extrafields = new ExtraFields($this->db);
			$extralabels = $extrafields->fetch_name_optionals_label($object->table_element, true);
			$extrafields->setOptionalsFromPost($extralabels, $object);
		}

		return 0;
	}
}
