<?php

require_once('../includes/config.inc.php');

$output['error'] = 0;
$output['message'] = '';
$output['result'] = array();

try
{
	if (empty($_REQUEST['subsetId']) && empty($_REQUEST['board'])) throw new Exception('Missing required parameter: subsetId or board');
	if (!empty($_REQUEST['board']) && empty($_REQUEST['projectId'])) throw new Exception('Missing required parameter: projectId');


	$db = Zend_Registry::get('dbCardFactory');

	$pjpS = $db->select()->from('pace_job_parts', array('job_part'));

	if (!empty($_REQUEST['subsetId']))
	{
		$pjpS->where('pace_job_parts.subset_id = ?', $_REQUEST['subsetId']);
	}
	else
	{
		$pjpS->join('pace_jobs', 'pace_jobs.id = pace_job_parts.pace_job_id', array())
			->where('pace_jobs.project_id = ?', $_REQUEST['projectId'])
			->where('pace_job_parts.board_number = ?', $_REQUEST['board']);
	}

	$rows = $db->query($pjpS)->fetchAll();

	$output['result'] = @$rows[0]['job_part'];
}
catch (Exception $e)
{
	$output['error'] = 1;
	$output['message'] = $e->getMessage();
}

echo json_encode($output);










?>