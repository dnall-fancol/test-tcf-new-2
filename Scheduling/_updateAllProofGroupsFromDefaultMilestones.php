<?php

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

require_once('../includes/class.Projects.php');
require_once('../includes/class.Milestones.php');
require_once('../includes/class.ProjectMilestones.php');
require_once('../includes/class.ProofGroupMilestones.php');

$projectsClass = new Projects();
$milestonesClass = new Milestones();
$projectMilstonesClass = new ProjectMilestones();
$proofgroupMilstonesClass = new Proofgroupmilestones();
$historiesT = new ProofGroupMilestoneHistories();
$projects = $projectsClass->fetchActiveWithSchedule();
$milestones = $milestonesClass->fetchAllMilestones('DESC');

while ($project = mysql_fetch_assoc($projects)) {
    $project_object = $projectsClass->fetchById($project['id']);
    $projectMilstonesClass->insertDefaultMilesotes($project['id']);

    foreach ($milestones as $milestone) {
        $project_milestone = $projectMilstonesClass->fetchByProjectAndMilestoneId($project['id'], $milestone->id);

        if ($project_milestone) {
            $project_milestone['num_days_estimated'] = $milestone->get_default_num_days($project_object->getProjectCategory());
            $project_milestone->save();

            if ($milestone->name === 'Files to Printer') {
                $previous_milestone = $milestone;
                continue;
            }

            $proof_group_milestones = $proofgroupMilstonesClass->fetchByProjectMilestoneId($project_milestone->id);
            $previous_project_milestone = $projectMilstonesClass->fetchByProjectAndMilestoneId($project['id'], $previous_milestone->id);

            foreach ($proof_group_milestones as $proof_group_milestone) {
                if ($previous_project_milestone) {
                    if ($proof_group_milestone->subset_id && $proof_group_milestone->board_number) {
                        $previous_proofgroup_milestone = $proofgroupMilstonesClass->fetchByMilestoneSubsetAndBoard($previous_project_milestone->id, $proof_group_milestone->subset_id, $proof_group_milestone->board_number);
                    } else if (empty($proof_group_milestone->subset_id)) {
                        $previous_proofgroup_milestone = $proofgroupMilstonesClass->fetchByMilestoneAndBoard($previous_project_milestone->id, $proof_group_milestone->board_number);
                    } else {
                        $previous_proofgroup_milestone = $proofgroupMilstonesClass->fetchByMilestoneAndSubset($previous_project_milestone->id, $proof_group_milestone->subset_id);
                    }

                    if ($previous_proofgroup_milestone
                        && !empty($previous_proofgroup_milestone['estimated_date'])
                        && !$proof_group_milestone->estimated_date_override_user_id) {
                        $proof_group_milestone['estimated_date'] = date('Y-m-d', strtotime("-{$previous_project_milestone['num_days_estimated']} weekdays", strtotime($previous_proofgroup_milestone['estimated_date'])));
                        $proof_group_milestone['estimated_date_set_at'] = date('Y-m-d H:i:s');
                        $proof_group_milestone->save();

                        if ($proof_group_milestone->subset_id) {
                            $historiesT->insert(array(
                                'created_at' => date('Y-m-d H:i:s'),
                                'history_created_by' => $User->id,
                                'subset_id' => $proof_group_milestone->subset_id,
                                'board' => ($proof_group_milestone->board_number) ? $proof_group_milestone->board_number : 0,
                                'milestone_system_name' => $milestone->system_name,
                                'change_type' => 'estimated_date',
                                'change_value' => $proof_group_milestone['estimated_date']
                            ));
                        }
                    }
                }
            }
        }

        $previous_milestone = $milestone;
    }
}
