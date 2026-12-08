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
 * \file    core/triggers/interface_99_modLmdbadvancecontract_LmdbadvancecontractTriggers.class.php
 * \ingroup lmdbadvancecontract
 * \brief   Trigger for Lmdbadvancecontract module — auto-compute contract dates on activation
 */

require_once DOL_DOCUMENT_ROOT.'/core/triggers/dolibarrtriggers.class.php';
require_once DOL_DOCUMENT_ROOT.'/contrat/class/contrat.class.php';

/**
 * Class LmdbadvancecontractTriggers
 */
class InterfaceLmdbadvancecontractTriggers extends DolibarrTriggers
{
	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct($db)
	{
		$this->db = $db;
		$this->name = preg_replace('/^Interface/i', '', get_class($this));
		$this->family = 'crm';
		$this->description = "Triggers of module Lmdbadvancecontract. Compute contract end date from billing frequency on service activation.";
		$this->version = '1.0.0';
		$this->picto = 'contract';
	}

	/**
	 * Run trigger
	 *
	 * @param string $action Trigger action code
	 * @param CommonObject $object Object concerned
	 * @param User $user User making the action
	 * @param Translate $langs Langs
	 * @param Conf $conf Conf
	 * @return int <0 if KO, 0 if no trigger ran, >0 if OK
	 */
	public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf)
	{
		if (!isModEnabled('lmdbadvancecontract')) {
			return 0;
		}

		// On service (contract line) activation, compute contract dates from frequency
		if ($action === 'LINECONTRACT_ACTIVATE') {
			return $this->computeDatesOnActivate($object, $user);
		}

		return 0;
	}

	/**
	 * Compute contract date_start/date_end and line dates from billing frequency
	 *
	 * @param ContratLigne $line Activated contract line
	 * @param User $user User
	 * @return int <0 if KO, >0 if OK
	 */
	private function computeDatesOnActivate($line, User $user)
	{
		if (empty($line->fk_contrat)) {
			return 0;
		}

		$contrat = new Contrat($this->db);
		$result = $contrat->fetch($line->fk_contrat);
		if ($result <= 0) {
			return 0;
		}

		// Load extrafields to get frequency_billing, date_start, date_end, tacit_renewal
		$contrat->fetch_optionals($contrat->id);
		$frequency = $contrat->array_options['options_frequency_billing'] ?? '';
		$dateStart = $contrat->array_options['options_date_start'] ?? '';

		// Use the line's activation date as reference if contract date_start is empty
		if (empty($dateStart) && !empty($line->date_ouverture)) {
			$dateStart = $line->date_ouverture;
		}
		if (empty($dateStart)) {
			$dateStart = dol_now();
		}

		// Compute date_end from frequency
		$dateEnd = $this->computeEndDate($dateStart, $frequency);

		// Update contract extrafields date_start and date_end
		$sql = "UPDATE ".MAIN_DB_PREFIX."contrat_extrafields SET ";
		$sql .= " date_start = ".$this->db->idate($dateStart).", ";
		$sql .= " date_end = ".$this->db->idate($dateEnd);
		$sql .= " WHERE fk_object = ".((int) $contrat->id);
		$this->db->query($sql);

		// Update contract line date_fin_validite if not already set
		if (empty($line->date_fin_validite) || $line->date_fin_validite <= 0) {
			$sqlLine = "UPDATE ".MAIN_DB_PREFIX."contratdet SET ";
			$sqlLine .= " date_ouverture = ".$this->db->idate($dateStart).", ";
			$sqlLine .= " date_fin_validite = ".$this->db->idate($dateEnd);
			$sqlLine .= " WHERE rowid = ".((int) $line->id);
			$this->db->query($sqlLine);
		}

		dol_syslog("Lmdbadvancecontract: contract #".$contrat->id." dates computed: start=".dol_print_date($dateStart, 'day')." end=".dol_print_date($dateEnd, 'day')." (freq=".$frequency.")", LOG_INFO);

		return 1;
	}

	/**
	 * Compute end date from start date + billing frequency
	 *
	 * @param int $dateStart Start timestamp
	 * @param string $frequency Frequency code
	 * @return int End timestamp
	 */
	private function computeEndDate($dateStart, $frequency)
	{
		switch ($frequency) {
			case 'monthly':
				return dol_time_plus_duree($dateStart, 1, 'm');
			case 'bimonthly':
				return dol_time_plus_duree($dateStart, 2, 'm');
			case 'quarterly':
				return dol_time_plus_duree($dateStart, 3, 'm');
			case 'semiannual':
				return dol_time_plus_duree($dateStart, 6, 'm');
			case 'annual':
				return dol_time_plus_duree($dateStart, 1, 'y');
			default:
				// No frequency set: default to 1 year
				return dol_time_plus_duree($dateStart, 1, 'y');
		}
	}
}
