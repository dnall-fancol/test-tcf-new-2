<?php
/*
exit();
 //The specs for satisfying milestones changed per Topps. This script unsatisfies milestones that were satisfied
 //before the change was made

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

$projects = $projectsClass->fetchActiveWithSchedule();

$r1Proofs = $milestonesClass->fetchByName('R1 Proofs');
$f2p = $milestonesClass->fetchByName('Files to Printer');

echo "<pre>";

while($project = mysql_fetch_assoc($projects)) {
    $projectO = $projectsClass->fetchById($project['id']);

    $pr_r1Proofs = $projectMilstonesClass->fetchByProjectAndMilestoneId($project['id'], $r1Proofs->id);
    $pr_f2p = $projectMilstonesClass->fetchByProjectAndMilestoneId($project['id'], $f2p->id);

    foreach($projectO->getSubsets() as $subset) {
        $pg_f2p = $proofgroupMilstonesClass->fetchByMilestoneAndSubset($pr_f2p->id, $subset->id);
        if($pg_f2p && $pg_f2p->estimated_date && !$pg_f2p->actual_date && $pg_f2p->applicable) {
            $pg_r1Proofs = $proofgroupMilstonesClass->fetchByMilestoneAndSubset($pr_r1Proofs->id, $subset->id);
            if($pg_r1Proofs && $pg_r1Proofs->estimated_date && !$pg_r1Proofs->actual_date && $pg_r1Proofs->applicable) {
                foreach($proofgroupMilstonesClass->fetchBySubsetId($subset->id) as $pgMilestone) {
                    if($pgMilestone->actual_date) {
                        $pgMilestone->actual_date = new Zend_Db_Expr('NULL');
                        $pgMilestone->manual_set = 0;
                        $pgMilestone->manual_set_by = 0;
                        $pgMilestone->system_set_message = new Zend_Db_Expr('NULL');
                        $pgMilestone->actual_date_set_dt = new Zend_Db_Expr('NULL');
                        $pgMilestone->save();
                    }
                }
            }
        }

        foreach($subset->getBoardNumbers() as $boardNum) {
            $pg_f2p = $proofgroupMilstonesClass->fetchByMilestoneAndBoard($pr_f2p->id, $boardNum);
            if($pg_f2p && $pg_f2p->estimated_date && !$pg_f2p->actual_date && $pg_f2p->applicable) {
                $pg_r1Proofs = $proofgroupMilstonesClass->fetchByMilestoneAndBoard($pr_r1Proofs->id, $boardNum);
                if($pg_r1Proofs && $pg_r1Proofs->estimated_date && !$pg_r1Proofs->actual_date && $pg_r1Proofs->applicable) {
                    foreach($projectMilstonesClass->fetchByProjectId($project['id']) as $projectMilstone) {
                        $pgMilestone = $proofgroupMilstonesClass->fetchByMilestoneAndBoard($projectMilstone['id'], $boardNum);
                        if($pgMilestone && $pgMilestone->actual_date) {
                            $pgMilestone->actual_date = new Zend_Db_Expr('NULL');
                            $pgMilestone->manual_set = 0;
                            $pgMilestone->manual_set_by = 0;
                            $pgMilestone->system_set_message = new Zend_Db_Expr('NULL');
                            $pgMilestone->actual_date_set_dt = new Zend_Db_Expr('NULL');
                            $pgMilestone->save();
                        }
                    }
                }
            }
        }
    }
}

echo "</pre>";
*/