<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../Dashboard/class.CurrentBudgetNumbers.php');

$project_code = $_REQUEST['project_code'];

$projectsClass = new Projects();
$project = $projectsClass->fetchByCode($project_code);
if(!$project) die('Incorrect project code');

$current_budget_numbers = new CurrentBudgetNumbers($project->id, false, null, true);
echo "Billing view comps subset / board: {$current_budget_numbers->current_compositions_subset_board}";
echo "<br/>Billing view comps impositions: {$current_budget_numbers->current_compositions_imposition}";
$total_current_budget_numbers_comps = $current_budget_numbers->current_compositions_subset_board + $current_budget_numbers->current_compositions_imposition;
echo "<br/>Billing view comps total: " . $total_current_budget_numbers_comps;

$end_point = "http://toppsscheduler.rex3.com/totalripcount.asp?code={$project_code}";
$page_content = file_get_contents($end_point);
$page_line_arr = explode("<BR>", $page_content);

$total_versions = 0;

foreach($page_line_arr as $page_line)
{
    $page_line = trim($page_line);
    if(substr($page_line, 0, 5) !== 'File:') continue;
    $card_info_str = str_replace('File:', '', $page_line);
    $topps_card_id = substr($card_info_str, 0, 4);
    $panel_code = substr($card_info_str, 4, 1);
    $side = substr($card_info_str, 6, 1);
    $version = substr($card_info_str, -1);
    $unq_str = "{$topps_card_id}-{$panel_code}-{$side}";
    $total_versions += $version;
    $times_counted_current_budget = 0;

    foreach($current_budget_numbers->composition_card_info as $unq_str_comp => $cps_arr) {
        if($unq_str_comp === $unq_str) {
            $times_counted_current_budget = count($cps_arr);
        }
    }

    echo "<br/>{$unq_str} :: {$version} :: {$times_counted_current_budget}";
}

echo "<br/>Total versions (from RIP info page): {$total_versions}";

?>