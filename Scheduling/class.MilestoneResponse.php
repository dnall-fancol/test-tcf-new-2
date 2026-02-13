<?php

class MilestoneResponse {
    public $project_id;
    public $subset_id;
    public $called_for;

    public $proofgroup_milestone_id;
    public $milestone_method_str;

    public $num_supplied;
    public $num_required;
    public $percent_complete = 0;

    public $display_note;

    public function __construct($project_id, $subset_id, $called_for, $num_supplied,
                                $num_required, $proofgroup_milestone_id = null,
                                $milestone_method_str = null, $display_note = null) {
        $this->project_id = $project_id;
        $this->subset_id = $subset_id;
        $this->called_for = $called_for;

        $this->num_supplied = $num_supplied;
        $this->num_required = $num_required;

        $this->proofgroup_milestone_id = $proofgroup_milestone_id;
        $this->milestone_method_str = $milestone_method_str;
        $this->display_note = $display_note;

        $this->g_percent_complete();
    }

    protected function g_percent_complete() {
        if(!$this->num_required)
            return;

        $this->percent_complete = round(($this->num_supplied / $this->num_required) * 100);
        return $this->percent_complete;
    }
}

?>
