<?php
require_once 'class.ProofSets.php';
require_once 'class.EventImpositionShippedGeneral.php';

class EventManagerImpositionShipped {
	/**
	 * @var ProofSet[]
	 */
	protected $proofs;

	public function __construct() {
		$proofSetsT = new ProofSets();
		$selProofSets = $proofSetsT
			->select()
            ->where('date_published >= now() - interval 10 day')
			->where('event_imposition_shipped = 0')
			->where('imposition_shipped = 1')
			->where("robot_round_letter = ''")
			->where("licensor_num = 0")
			->where("imposition_shipped_date!='0000-00-00 00:00:00'");
		$this->proofs = $proofSetsT->fetchAll($selProofSets);
		foreach($this->proofs as $proof) {
			foreach(self::getActiveEvents() as $activeEvent) {
				$event = new $activeEvent($proof);
			}
		}
	}

	public static function getActiveEvents() {
		return array(
			'EventImpositionShippedGeneral'
		);
	}
}
