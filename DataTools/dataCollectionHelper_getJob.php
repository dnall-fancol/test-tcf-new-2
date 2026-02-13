<?php

require_once('../includes/config.inc.php');

$output['error'] = 0;
$output['message'] = '';
$output['result'] = array();

try
{
	if (empty($_REQUEST['projectId'])) throw new Exception('Missing required parameter: projectId');

	$db = Zend_Registry::get('dbCardFactory');

	$pjpS = $db->select()->from('pace_jobs', array('job_number'))->where('project_id = ?', $_REQUEST['projectId']);

	$rows = $db->query($pjpS)->fetchAll();

	$output['result'] = @$rows[0]['job_number'];
}
catch (Exception $e)
{
	$output['error'] = 1;
	$output['message'] = $e->getMessage();
}

echo json_encode($output);










?>