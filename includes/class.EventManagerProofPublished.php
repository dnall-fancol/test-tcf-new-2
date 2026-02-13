<?php

require_once 'class.ProofSets.php';
require_once 'class.EventProofPublished.php';
require_once 'class.EventProofPublishedUpdateTDS.php';
require_once 'class.EventProofPublishedAfterJJMove.php';
//require_once 'class.EventProofPublishedPrepressPriorities.php';

class EventManagerProofPublished
{
    /**
     * @var ProofSet[]
     */
    protected $proofs;

    public function __construct()
    {
        $proofSetsT = new ProofSets();

        $selProofSets = $proofSetsT
            ->select()
            ->where('event_published = 0')
            ->where("robot_round_letter = ''")
            ->where("licensor_num = 0")
            ->where("date_published!='0000-00-00 00:00:00'");

        if (TCF_APP_ENV === 'DEV') {
            $selProofSets->limit(1);
        }

        $this->proofs = $proofSetsT->fetchAll($selProofSets);

        foreach ($this->proofs as $proof) {
            foreach (self::getActiveEvents() as $activeEvent) {
                try {
                    $event = new $activeEvent($proof);
                } catch (Exception $e) {
                    error_log($e);
                }
            }
        }
    }

    public static function getActiveEvents()
    {
        return array(
            'EventProofPublishedUpdateTDS',
            'EventProofPublishedAfterJJMove',
            //'EventProofPublishedPrepressPriorities',
        );
    }
}
