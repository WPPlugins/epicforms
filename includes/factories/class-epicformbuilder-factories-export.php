<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/../models/class-epicformbuilder-models-export.php';

/**
 * Epicformbuilder_Factories_Export class
 *
 * This class is responsible for creating export instances.
 */
class Epicformbuilder_Factories_Export {
	/**
	 * Create a new export instance factory method.
	 *
	 * @param string $uid
	 * @param string $form_uid
	 * @param DateTime $from_utc
	 * @param DateTime $to_utc
	 * @param string|null $file
	 * @param int $items
	 * @param int $status = [0|1|2] after [started|finished|failed] correspondingly
	 * @param DateTime|null $started_utc
	 * @param DateTime|null $finished_utc
	 *
	 * @return Epicformbuilder_Models_Export
	 * @throws Exception
	 */
	public function create(
		string $uid,
		string $form_uid,
		DateTime $from_utc,
		DateTime $to_utc,
		?string $file,
		int $items,
		int $status,
		DateTime $started_utc,
		?DateTime $finished_utc = null
	): Epicformbuilder_Models_Export {
		$export = new Epicformbuilder_Models_Export();
		$export->uid = $uid;
		$export->form_uid = $form_uid;
		$export->from_utc = $from_utc;
		$export->to_utc = $to_utc;
		$export->file = $file;
		$export->items = $items;
		$export->status = $status;
		$export->started_utc = $started_utc ?? null;
		$export->finished_utc = $finished_utc ?? null;

		return $export;
	}
}
