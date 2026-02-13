<?php

require_once '../includes/config.inc.php';
require_once('../includes/class.Projects.php');
require_once('../ProofReviewCenter/class.ProofGroups.php');

$proof_groups_present = new ProofGroups($_REQUEST['projectId'], 'per_cp');

echo "<pre>";
print_r($proof_groups_present->subsets);
print_r($proof_groups_present->boards);

$present_groups = $proof_groups_present->get_specific_present_index($_REQUEST['toppsCardId'], $_REQUEST['panelCode']);

print_r($present_groups);

$group_res = $proof_groups_present->search_specific_group_approved($present_groups);

print_r($group_res);
