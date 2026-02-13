<?php

require_once('../includes/config.inc.php');
require_once('class.EPaceObject.php');

define('IS_EPACE_STAGING', (TCF_APP_ENV === 'PROD') ? false : true);

$output['error'] = 0;
$output['message'] = '';
$output['result'] = array();

try
{
	if (empty($_POST['job'])) throw new Exception('Missing required parameter: job');
	if (empty($_POST['jobPart'])) throw new Exception('Missing required parameter: jobPart');
	if (empty($_POST['activityCode'])) throw new Exception('Missing required parameter: activityCode');
	if (empty($_POST['actualHours'])) throw new Exception('Missing required parameter: actualHours');
	if (empty($_POST['side'])) throw new Exception('Missing required parameter: side');
	if (empty($_POST['user'])) throw new Exception('Missing required parameter: user');
	if (empty($_POST['employee'])) throw new Exception('Missing required parameter: employee');

	$output['result'] = addTransaction($_POST['job'],
									   $_POST['jobPart'], 
									   $_POST['activityCode'], 
									   $_POST['actualHours'], 
									   $_POST['side'], 
									   $_POST['user'], 
									   $_POST['employee'], 
									   @$_POST['notes']);
}
catch (Exception $e)
{
	$output['error'] = 1;
	$output['message'] = $e->getMessage();
}

echo json_encode($output);

function addTransaction($job, $jobPart, $activityCode, $actualHours, $side, $user, $employee, $notes = '')
{
	$jtrn = new EPaceObject('JobTransaction', IS_EPACE_STAGING);
	$createTrn['job'] = $job;
	$createTrn['jobPart'] = $jobPart;
	$createTrn['activityCode'] = $activityCode;
	$createTrn['hours'] = $actualHours;
	$createTrn['notes'] = $notes;
	$createTrn['employee'] = $employee;
	$createTrn['ioID'] = '[' . $side . '][' . $user . ']';
	$createTrn['approved'] = 1;
	$createTrn['postable'] = 1;

	if (!$jtrn->create($createTrn))
	{
		throw new Exception($jtrn->getError());
	}

	return $jtrn->id;
}




?>