<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');

$projectsClass = new Projects();
$project = null;

if(isset($_REQUEST['id']))
{
	$project = $projectsClass->fetchById($_REQUEST['id']);
}
else if(isset($_REQUEST['code']))
{
	$project = $projectsClass->fetchByCode($_REQUEST['code']);
}

if(!$project)
	die('Project not found');

if(isset($_REQUEST['get_category_abbr']))
{
	$cat_name = $project->get_category_name();

	if($cat_name == 'Baseball')
		echo 'MLB';
	else if($cat_name == 'Football')
		echo 'NFL';
	else if($cat_name == 'UFC')
		echo 'UFC';
}
else
{
	echo json_encode($project->toArray());
}
