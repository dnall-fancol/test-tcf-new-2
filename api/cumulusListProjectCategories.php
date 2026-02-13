<?php
require_once '../includes/config.inc.php';
require_once '../includes/class.Projects.php';

$projects_class = new Projects();

$rows = $projects_class->fetchAllProjects();
$projects = array();
$i = 0;

foreach($rows as $row){
	$projects[$i]['code'] = $row->code;
	$projects[$i]['category'] = $row->getProjectCategory()->name;
	$i++;
}

if(!$projects)
{
	echo json_encode(array('error' => 'Projects not found'));
	exit();
}

echo json_encode($projects);
