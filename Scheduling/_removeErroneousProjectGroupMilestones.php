<?php

require_once('../includes/class.ProofGroupMilestones.php');

$proofgroupMilstonesClass = new Proofgroupmilestones();

if(isset($_REQUEST) && isset($_REQUEST['project_id'])) {
    $projectId = (int)$_REQUEST['project_id'];

    if ($projectId) {
        $res_project_milestones = mysql_query("SELECT * FROM project_milestones WHERE project_id = {$projectId}");
    } else {
        die('Project not provided.');
    }
} else {
    $res_project_milestones = mysql_query("SELECT pm.*
        FROM project_milestones pm
        INNER JOIN projects pr ON pm.project_id = pr.id
        WHERE pr.active AND pr.shipped_product = 0 and pr.billed = 0 and pr.is_test_project = 0
        GROUP BY pm.id");
}

while($project_milestone = mysql_fetch_object($res_project_milestones)) {
    $proof_group_milestones = $proofgroupMilstonesClass->fetchByProjectMilestoneId($project_milestone->id);
    $deleted_pg_milestones_for_project_milestone = 0;
    $num_pg_milestones_for_project = count($proof_group_milestones);
    // loop through all proofgroup milestones for the project milestone
    foreach($proof_group_milestones as $proof_group_milestone) {
        // if the subset or board does not match the project, delete it
        if($proof_group_milestone->subset_id) {
            $res_chk_subset = mysql_query("SELECT su.id
                                           FROM projects pr
                                           INNER JOIN components co ON pr.id = co.project_id
                                           INNER JOIN subsets su ON co.id = su.component_id
                                           WHERE
                                               pr.id={$project_milestone->project_id}
                                               AND su.id={$proof_group_milestone->subset_id}");

            if(mysql_num_rows($res_chk_subset) == 0) {
                // subset does not exist in project
                // delete the proofgroup milestone
                $deleted_pg_milestones_for_project_milestone++;
                $proof_group_milestone->delete();
                continue;
            }
        }

        if($proof_group_milestone->board_number) {
            $res_chk_board = mysql_query("SELECT su.id
                                           FROM projects pr
                                           INNER JOIN components co ON pr.id = co.project_id
                                           INNER JOIN subsets su ON co.id = su.component_id
                                           INNER JOIN cards ca ON su.id = ca.subset_id
                                           INNER JOIN card_panels cp ON ca.id = cp.card_id
                                           WHERE
                                               pr.id={$project_milestone->project_id}
                                               AND cp.board={$proof_group_milestone->board_number}");

            if(mysql_num_rows($res_chk_board) == 0) {
                // board does not exist in project
                // delete the proofgroup milestone
                $deleted_pg_milestones_for_project_milestone++;
                $proof_group_milestone->delete();
                continue;
            }
        }
    }

    if($deleted_pg_milestones_for_project_milestone >= $num_pg_milestones_for_project) {
        mysql_query("DELETE FROM project_milestones WHERE id={$project_milestone->id}");
    }
}
