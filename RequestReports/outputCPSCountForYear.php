<?php

require_once '../includes/config.inc.php';
require_once('../includes/class.Projects.php');

$projectCodeBeginsWith = 19;

$usersT = new Users();
$projectsT = new Projects();

$sel = $projectsT->select()->where('code LIKE ?', $projectCodeBeginsWith . '%');
$sel->order('code');
$projects = $projectsT->fetchAll($sel);
$csv_name = 'misc-files/OutputCPSCountForYear_' . date('Y-m-d') . '_' . strtotime('now') . '.csv';
$output = fopen($csv_name, 'w');

fputcsv($output, array(
    'Project Code',
    'Project Name',
    'Editor',
    'Art Director',
    'Num Subsets',
    'Num CPS'
));

foreach ($projects as $project) {
    $managers = $project->fetchManagers($usersT);
    $editor = '';
    $artDirector = '';
    $numSubsets = $project->getNumSubsets();
    $numCPS = 0;

    if (!empty($managers['subject_list_editor'])) {
        $editor = $managers['subject_list_editor']->getFullName();
    }

    if (!empty($managers['art_director'])) {
        $artDirector = $managers['art_director']->getFullName();
    }

    foreach ($project->getSubsets() as $subset) {
        foreach ($subset->getCards(true) as $card) {
            foreach ($card->getCardPanels() as $cardPanel) {
                $subsetPanel = $cardPanel->getSubsetPanel();
                $numCPS += $subsetPanel->numSidesPerPanel();
            }
        }
    }

    fputcsv($output, array(
        $project->code,
        $project->name,
        $editor,
        $artDirector,
        $numSubsets,
        $numCPS
    ));
}

fclose($output);
