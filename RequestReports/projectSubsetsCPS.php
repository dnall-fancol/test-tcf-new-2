<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

if(empty($_GET['projectCodeBeginsWith'])) {
    die('No projectCodeBeginsWith found.');
}

$projectCodeBeginsWith = $_GET['projectCodeBeginsWith'];

$usersT = new Users();
$projectsT = new Projects();

$sel = $projectsT->select()->where('code LIKE ?', $projectCodeBeginsWith.'%');
$sel->order('code');
$projects = $projectsT->fetchAll($sel);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=projectSubsetsCPS_'.$projectCodeBeginsWith.'.csv');
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

$output = fopen('php://output', 'w');

fputcsv($output, array(
    'Project Code',
    'Project Name',
    'Editor',
    'Art Director',
    'Num Subsets',
    'Num CPS'
));

foreach($projects as $project) {
    $managers = $project->fetchManagers($usersT);
    $editor = '';
    $artDirector = '';
    $numSubsets = $project->getNumSubsets();
    $numCPS = 0;

    if(!empty($managers['subject_list_editor'])) {
        $editor = $managers['subject_list_editor']->getFullName();
    }

    if(!empty($managers['art_director'])) {
        $artDirector = $managers['art_director']->getFullName();
    }

    $projectStatus = mysql_query("SELECT * FROM project_status WHERE project_code = '{$project->code}'");

    if(mysql_num_rows($projectStatus)) {
        $projectStatusRow = mysql_fetch_assoc($projectStatus);
        if($projectStatusRow['dash_total_card_panel_sides']) {
            $numCPS = $projectStatusRow['dash_total_card_panel_sides'];
        }
    }

    if(!$numCPS) {
        foreach($project->getSubsets() as $subset) {
            foreach($subset->getCards(true) as $card) {
                foreach($card->getCardPanels() as $cardPanel) {
                    $subsetPanel = $cardPanel->getSubsetPanel();
                    $numCPS += $subsetPanel->numSidesPerPanel() * 1;
                }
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

