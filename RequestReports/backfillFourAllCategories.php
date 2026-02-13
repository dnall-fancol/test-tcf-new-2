<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/FourAllCategories.php');

$projectsT = new Projects();
$fourAllCats = new FourAllCategories();

$resProjects = mysql_query("select id, code from projects where code in ('99ZZZZ')");

while ($rowProject = mysql_fetch_assoc($resProjects)) {
    $project = $projectsT->fetchById($rowProject['id']);
    $resComponents = mysql_query("select id, name from components where project_id = {$rowProject['id']}");

    while ($rowComponent = mysql_fetch_assoc($resComponents)) {
        $resSubsets = mysql_query("select id, name from subsets where component_id = {$rowComponent['id']}");

        while ($rowSubset = mysql_fetch_assoc($resSubsets)) {
            $fourAllCats->addProjectTaxonomy($project);
            $fourAllCats->addToPath($rowSubset['name']);
            $fourAllCats->finalizePath();
        }
    }
}

$fourAllCats->create($User['username']);
