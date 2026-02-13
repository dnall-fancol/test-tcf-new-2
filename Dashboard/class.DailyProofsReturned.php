<?php

require_once('class.DailyDataAbs.php');
require_once('../ProofReviewCenter/class.Proof.php');

class DailyProofsReturned extends DailyDataAbs {
    protected function load() {
        $proofs = Proof::load_by_day($this->project, 'date_checked_in', $this->time_str);
        $this->num = count($proofs);
    }
}

?>
