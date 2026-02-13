<?php
exit();
require_once('../includes/config.inc.php');

require_once('../includes/class.Projects.php');
require_once('../includes/class.ParallelSubsets.php');

$projectCode = '15TDBB';

$projectsT = new Projects();
$parallelSubsetsT = new ParallelSubsets();
$project = $projectsT->fetchByCode($projectCode);

foreach($project->getComponents() as $component) {
	foreach($component->getSubsets() as $subset) {
		foreach($parallelSubsetsT->fetchBySubsetId($subset->id) as $parallelSubset) {
			mysql_query("UPDATE parallel_cards SET assembly_panel_code='' WHERE parallel_subset_id=".$parallelSubset->id);
		}
	}
}
