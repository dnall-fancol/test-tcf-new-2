<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.MilestoneResolutionFunctions.php');

$called_for = 'subset';
$project_id = 279;
$subset_id = 4371;
$GLOBALS['test'] = true;

echo MilestoneResolutionFunctions::calculateImageSentMilestone($project_id, $subset_id, 'subset');
