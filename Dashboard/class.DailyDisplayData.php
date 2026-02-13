<?php

require_once('class.DailyCropped.php');
require_once('class.DailyProofsPublished.php');
require_once('class.DailyProofsReturned.php');
require_once('class.DailyProofsCPSInfo.php');

class DailyDisplayData {
    public $cropped = array();

    public $proofs_published = array();
    public $proofs_returned = array();

    public $cps_proofed_published = array();
    public $cps_proofed_returned = array();

    public $cps_proofed_returned_approved = array();
    public $cps_proofed_returned_rejected = array();

    public function __construct($projects, $time_str = 'now') {
        foreach($projects as $project) {
            $this->cropped[] = new DailyCropped($project, $time_str);
            $this->proofs_published[] = new DailyProofsPublished($project, $time_str);
            $this->proofs_returned[] = new DailyProofsReturned($project, $time_str);
        }
    }
}

class DailyDisplayDataAggregate extends DailyDisplayData {
    public function __construct($time1, $time2, $group_by_week = false) {
        $this->cropped = DailyCropped::load_aggregate($time1, $time2, $group_by_week);

        $this->proofs_published = DailyProofsPublished::load_aggregate_proof_date('date_published', $time1, $time2, $group_by_week);
        $this->proofs_returned = DailyProofsReturned::load_aggregate_proof_date('date_checked_in', $time1, $time2, $group_by_week);

        $this->cps_proofed_published = DailyProofsCPSInfo::load_aggregate_cps_proof_date('date_published', $time1, $time2, null, $group_by_week);
        $this->cps_proofed_returned = DailyProofsCPSInfo::load_aggregate_cps_proof_date('date_checked_in', $time1, $time2, null, $group_by_week);

        $this->cps_proofed_returned_approved = DailyProofsCPSInfo::load_aggregate_cps_proof_date('date_checked_in', $time1, $time2, 'A', $group_by_week);
        $this->cps_proofed_returned_rejected = DailyProofsCPSInfo::load_aggregate_cps_proof_date('date_checked_in', $time1, $time2, 'R', $group_by_week);
    }
}

?>
