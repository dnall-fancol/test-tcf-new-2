<?php

require_once('../includes/config.inc.php');


require_once('../includes/class.CompositionDataSets.php');
require_once('../includes/class.Paginator.php');

$dataSetId = null;
$csv = false;
$filterBoard = null;

if (!empty($_REQUEST['id']))
{
	$dataSetId = $_REQUEST['id'];
}

if (!empty($_REQUEST['csv']))
{
	$csv = true;
}

if (!$dataSetId)
{
	throw new Exception('Missing required parameter: id');
}

if (isset($_REQUEST['board']))
{
	$filterBoard = $_REQUEST['board'];
}

$dataSets = new CompositionDataSets();

$dataSet = $dataSets->fetchById($dataSetId);

$dataRecords = $dataSet->getRecords()->toArray();

if ($csv)
{
	header('Content-type: text/csv');
	header('Content-Disposition: attachment; filename="' .date('Y-m-d-s') . '.csv"');
	echo array2d2csv($dataRecords);
	exit;
}

function array2d2csv(Array $array2d)
{
	if (!count($array2d)) {
		return '';
	}
	
	$headers = array_keys(current($array2d));

	$csv_contents = array2csv($headers) . "\n";

	//write rows
	foreach ($array2d as $row) {
		$csv_contents .= array2csv($row) . "\n";
	}
	
	return $csv_contents;
}

function array2csv(Array $values)
{
	$row = '';
	
	foreach ($values as $value) {
		$row .= getCsvValue($value) . ',';
	}
	
	//truncate trailing comma and return
	return substr($row, 0, -1);
}

function getCsvValue($value) 
{
	if (strpos($value, ',') === false 
			&& strpos($value, '"') === false) {
		return $value;
	} else {
		return '"' . str_replace('"', '""', $value) . '"';
	}
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf8" />
<title>Composition Data Set Detail</title>
<style>
body
{
	font-family: Arial, Helvetica, sans-serif;
	font-size: 10pt;
}
table
{
	border-collapse: collapse;
	empty-cells: show;
}
table th
{
	font-size: 8pt;
	background-color: #E5E5E5;
	border: solid 1px #FFFFFF;
	padding: 2px 5px;
}
table td
{
	background-color: #FFFFFF;
	border: solid 1px #E5E5E5;
	padding: 2px 5px;
}
.altRow
{
	background-color: #F8F8F8;
}
</style>
</head>

<body>
<div><a href="compositionDataSetList.php">[ LIST ]</a> 
<a href="?csv=1&id=<?php echo htmlentities($dataSetId); ?>">[ EXPORT TO CSV ]</a></div>
<table>
<?php
foreach ($dataRecords as $key => $dataRecord)
{
	//show header every 50 rows
	if (!($key % 50))
	{
		echo '<tr>';
		
		foreach(array_keys($dataRecord) as $name)
		{
			echo '<th>';
			echo htmlentities($name);
			echo '</th>';
		}

		echo '</tr>';
	}

	echo '<tr>';
	
	foreach ($dataRecord as $value)
	{
		echo '<td ' . (($key % 2) ? ' class="altRow" ' : '') . '';
		// echo ' title="' . htmlentities($value, ENT_COMPAT | ENT_HTML401, "UTF-8") . '" nowrap>';
		echo ' title="' . htmlspecialchars($value) . '" nowrap>';
		// echo htmlentities(substr($value, 0, 25), ENT_COMPAT | ENT_HTML401, "UTF-8");
		echo htmlspecialchars(substr($value, 0, 25));
		if (strlen($value) > 25)
		{
			echo '...';
		}
		echo '</td>';
	} 
	
	echo '</tr>';
}
?>
</table>
</body>
</html>
