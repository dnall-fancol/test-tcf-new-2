<?php

require_once('class.EPaceObject.php');

define('IS_EPACE_STAGING', true);

$job = 'REXINT';
$jobPart = '24';
$side = 'FR';

$jobCosts = array();
$totalHours = 0;

if (!empty($_POST['addHours']))
{
	$jtrn = new EPaceObject('JobCost', IS_EPACE_STAGING);
	$createTrn['job'] = $job;
	$createTrn['jobPart'] = $jobPart;
	$createTrn['activityCode'] = $_POST['activityCode'];
	$createTrn['hours'] = $_POST['actualHours'];
	$createTrn['notes'] = $_POST['notes'];
	$createTrn['approved'] = 1;
	$createTrn['postable'] = 1;
	$createTrn['ioID'] = '[' . $side . '][' . 'todo: get user' . ']';

	if (!$jtrn->create($createTrn))
	{
		throw new Exception($jtrn->getError());
	}

	header('location: ?' . $_SERVER['QUERY_STRING']);
	exit;
}

getJobCosts($jobCosts, $totalHours, $job, $jobPart, $side);

function getJobCosts(Array & $jobCosts, & $totalHours, $job, $jobPart, $side)
{
	$epace = new EPace(IS_EPACE_STAGING);

	$query = "SELECT jcmasterid, jcacthours, jcstartdate, jcstarttime, jcnotes, ioid
				FROM jobcost	
				WHERE ccmasterid = '" . addslashes($job) . "'
				AND ccjobpart = '" . addslashes($jobPart) . "'
				AND ioid LIKE '[" . addslashes($side) . "]%'
				AND jcmasterid IN ('17025','17035')
				ORDER BY jcstartdate DESC, jcstarttime DESC";

	$rows = $epace->query($query, 1);

	if ($rows === false)
	{
		throw new Exception($epace->getError());
	}

	foreach ($rows as $row)
	{
		$jobCost['user'] = substr($row['ioid'], 4);
		$jobCost['date'] = $row['jcstartdate'] . ' ' . $row['jcstarttime'];
		$jobCost['activity'] = $row['jcmasterid'];
		$jobCost['hours'] = $row['jcacthours'];
		$jobCost['note'] = $row['jcnotes'];

		$jobCosts[] = $jobCost;
		$totalHours += $jobCost['hours'];
	}
}

?>
<!doctype html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<title>Template Billing</title>
</head>
<body>
	<form action="" method="post">
		<fieldset><legend>Template Billing</legend>
			<div>
				<div>Add Hours:<br>
					<label for="activityCode">Activity</label>
					<select name="activityCode" id="activityCode">
						<option <?php echo count($jobCosts) ? '' : 'selected'; ?>
							value="17025">Template Setup ADOR</option>
						<option <?php echo count($jobCosts) ? 'selected' : ''; ?>
							value="17035">Revise Card Data</option>
					</select>
					<label for="actualHours"># Hours</label>
					<input type="text" name="actualHours" id="actualHours" />
					<label for="notes">Note</label>
					<input type="text" name="notes" id="notes" />
					<input type="submit" name="addHours" id="addHours" />
				</div>
				<div>Current Hours:
					<table>
						<tr>
							<th>User</th>
							<th>Date</th>
							<th>Activity</th>
							<th># Hours</th>
							<th>Note</th>
						</tr>
						<?php
						foreach ($jobCosts as $jobCost)
						{
						?>
						<tr>
							<td><?php echo htmlentities($jobCost['user']); ?></td>
							<td><?php echo htmlentities($jobCost['date']); ?></td>
							<td><?php echo htmlentities($jobCost['activity']); ?></td>
							<td><?php echo htmlentities($jobCost['hours']); ?></td>
							<td><?php echo htmlentities($jobCost['note']); ?></td>
						</tr>
						<?php
						}
						?>
					</table>
					Total Hours: <?php echo htmlentities($totalHours); ?>
				</div>
			</div>
		</fieldset>
	</form>
</body>
</html>