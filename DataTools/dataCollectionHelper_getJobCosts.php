<?php

require_once('../includes/config.inc.php');
require_once('class.EPaceObject.php');

define('IS_EPACE_STAGING', (TCF_APP_ENV === 'PROD') ? false : true);

$output['error'] = 0;
$output['message'] = '';
$output['result'] = array();

try
{
	if (empty($_REQUEST['job'])) throw new Exception('Missing required parameter: job');
	if (empty($_REQUEST['jobPart'])) throw new Exception('Missing required parameter: jobPart');
	if (empty($_REQUEST['side'])) throw new Exception('Missing required parameter: side');

	$jobCosts = array();
	getJobCosts($jobCosts, $_REQUEST['job'], $_REQUEST['jobPart'], $_REQUEST['side']);
	$output['result'] = $jobCosts;
}
catch (Exception $e)
{
	$output['error'] = 1;
	$output['message'] = $e->getMessage();
}

echo json_encode($output);

function getJobCosts(Array & $jobCosts, $job, $jobPart, $side)
{
	$epace = new EPace(IS_EPACE_STAGING);

	$query = "SELECT jcautoinc, jcmasterid, jcacthours, jcstartdate, jcstarttime, jcnotes, ioid
				FROM jobcost	
				WHERE ccmasterid = '" . addslashes($job) . "'
				AND ccjobpart = '" . addslashes($jobPart) . "'
				AND ioid LIKE '[" . addslashes($side) . "]%'
				AND jcmasterid IN ('17025','17035','17080','A51')
				ORDER BY jcstartdate DESC, jcstarttime DESC";

	$rows = $epace->query($query, 1);

	if ($rows === false)
	{
		throw new Exception($epace->getError());
	}

	foreach ($rows as $row)
	{
		$jobCost['id'] = $row['jcautoinc'];
		$jobCost['user'] = substr($row['ioid'], 4);
		$jobCost['date'] = $row['jcstartdate'] . ' ' . $row['jcstarttime'];
		$jobCost['activity'] = $row['jcmasterid'];
		$jobCost['hours'] = $row['jcacthours'];
		$jobCost['note'] = $row['jcnotes'];

		$jobCosts[] = $jobCost;
	}
}
















?>