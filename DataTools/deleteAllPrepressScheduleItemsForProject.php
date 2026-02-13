<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../includes/class.Milestones.php');
require_once('../includes/class.ProjectMilestones.php');
require_once('../includes/class.ProofgroupMilestones.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$projectCode = '11AGBB';

$projectsT = new Projects();
$project = $projectsT->fetchByCode($projectCode);
$pbT = new ProjectBoards();

$projMT = new ProjectMilestones();
$projectMilestones = $projMT->fetchByProjectId($project->id);

foreach ($projectMilestones as $projectMilestone) {
    foreach ($projectMilestone->getProofgroupMilestones() as $proofgroupMilestone) {
        $proofgroupMilestone->delete();
    }

    $projectMilestone->delete();
}
