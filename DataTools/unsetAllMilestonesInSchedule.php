<?php
exit();
require_once('../includes/config.inc.php');
require_once('../scheduling/class.ScheduleAPI.php');

$projectId = 0;

$psT = new ProjectMilestones();
$projectMilestones = $psT->fetchByProjectId($projectId);

foreach($projectMilestones as $projectMilestone) {
    foreach($projectMilestone->getProofgroupMilestones() as $proofGroupMilestone) {
        $proofGroupMilestone->remove_complete(true);
    }
}
