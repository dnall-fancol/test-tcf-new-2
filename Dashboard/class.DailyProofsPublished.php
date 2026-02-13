<?php

require_once('class.DailyDataAbs.php');
require_once('../ProofReviewCenter/class.Proof.php');

class DailyProofsPublished extends DailyDataAbs {
    protected function load() {
        $proofs = Proof::load_by_day($this->project, 'date_published', $this->time_str);
        $this->num = count($proofs);
    }
}

?>
