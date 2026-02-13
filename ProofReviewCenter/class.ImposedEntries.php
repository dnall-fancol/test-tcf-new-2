<?php

require_once('class.AnnotationFlowImposed.php');

class ImposedEntries extends InstantEntries {

    public function __construct($project_id, $annotations, $proof_comments, $force_anno_queue = false, $user_is_coordinator = false, $anno_array_is_pages = false, $from_licensor_return = false) {
        parent::__construct($project_id, $annotations, $proof_comments, $force_anno_queue, false, false, null, false, $anno_array_is_pages);
        $anno_flow = new AnnotationFlowImposed($this->pages_for_flow, true, $force_anno_queue, $from_licensor_return, false, null, false, $user_is_coordinator);
    }
}

?>