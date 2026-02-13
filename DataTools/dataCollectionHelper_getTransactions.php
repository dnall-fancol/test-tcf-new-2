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

	$transactions = array();
	getJobTransactions($transactions, $_REQUEST['job'], $_REQUEST['jobPart'], $_REQUEST['side']);
	getJobCosts($transactions, $_REQUEST['job'], $_REQUEST['jobPart'], $_REQUEST['side']);
	$output['result'] = $transactions;
}
catch (Exception $e)
{
	$output['error'] = 1;
	$output['message'] = $e->getMessage();
}

echo json_encode($output);

function getJobTransactions(Array & $transactions, $job, $jobPart, $side)
{
	$epace = new EPace(IS_EPACE_STAGING);
	
	$query = "SELECT jcautoinc, jcmasterid, jcacthours, jcstartdate, jcstarttime, jcnotes, ioid
				FROM jobtransaction	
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
		$transaction['id'] = $row['jcautoinc'];
		$transaction['user'] = substr($row['ioid'], 4, -1);
		$transaction['date'] = $row['jcstartdate'] . ' ' . $row['jcstarttime'];
		$transaction['activity'] = $row['jcmasterid'];
		$transaction['hours'] = $row['jcacthours'];
		$transaction['note'] = $row['jcnotes'];

		$transactions[] = $transaction;
	}
}

function getJobCosts(Array & $transactions, $job, $jobPart, $side)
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
		$transaction['id'] = $row['jcautoinc'];
		$transaction['user'] = substr($row['ioid'], 4);
		$transaction['date'] = $row['jcstartdate'] . ' ' . $row['jcstarttime'];
		$transaction['activity'] = $row['jcmasterid'];
		$transaction['hours'] = $row['jcacthours'];
		$transaction['note'] = $row['jcnotes'];

		$transactions[] = $transaction;
	}
}
















?>