<?php

require_once('../login/loginChecker.php');
require_once('../ProofReviewCenter/class.ProofDisplayHelper.php');
require_once('../ProofReviewCenter/class.DesignMaster.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);
ini_set("max_execution_time", 0);
set_time_limit(0);
ini_set("memory_limit", "3G");

echo date('Y-m-d H:i:s') . " - Start page load" . "<br/>";

$filter_options = array('projectToShow' => null, 'subsetToShow' => null,
    'sideToShow' => null, 'sportToShow' => null, 'divisionToShow' => null,
    'typeToShow' => null, 'statusToShow' => null);

$projectCodeOptions = array();
$subsetsBeingShown = array();
$projectsInProofSet = array();

$proofHelper = new ProofDisplayHelper();

$centerRes = $proofHelper->format_for_prc($projectCodeOptions, $filter_options, $subsetsBeingShown, $projectsInProofSet);

echo date('Y-m-d H:i:s') . " - End format for prc" . "<br/>";

$design_masters = DesignMaster::get_out_for_proof($projectCodeOptions, $filter_options, $subsetsBeingShown, $projectsInProofSet);

echo date('Y-m-d H:i:s') . " - End DM get out for proof" . "<br/>";

foreach ($centerRes as $proofSet) {
    echo "{$proofSet['id']} - {$proofSet['file_name']}<br/>";

    if (empty($proofSet['card_panel_sides_num'])) {
        echo "No CPS NUM<br/>";
    }
}
