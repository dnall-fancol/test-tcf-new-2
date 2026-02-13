<?php

require_once("../includes/config.inc.php");
require_once("../includes/class.CompositionDataRecords.php");

$dsrecs = array();	//array to hold the resultant rowset
$onload = '';

if (!empty($_REQUEST['dsid']))
{
	$dsrt = new CompositionDataRecords();	//composition data set 
	
	$dsselect = $dsrt->select()->where('Data_Set_ID = ?', $_REQUEST['dsid']);
	
	if (!empty($_REQUEST['board']))
	{
		$dsselect->where('Board = ?', $_REQUEST['board']);
	}
	
	$dsrecs = $dsrt->fetchAll($dsselect);
	
	if (!$dsrecs || !count($dsrecs))
	{
		$onload .= "alert('No records found for Data Set ID: " . $_REQUEST['dsid'] . "');";
	}
}

if (count($dsrecs))
{	
	$csvData = "ID,PrintPlates_1,PrintPlates_2,PrintPlates_3,ProjectName\n";
	$csvRowCount = 1;
	$csvRowData = array();
	$outputFileName = preg_replace('/[^A-Za-z0-9_]/', '', ($dsrecs[0]['Project_Code'] . '_' . $dsrecs[0]['Subset_Name'] . '_' . $_REQUEST['dsid'])) . '.csv';
	
	for ($i = 0; $i < count($dsrecs); $i++) //use for loop to ensure sequential numeric index
	{
		$csvRowData[] = $dsrecs[$i]["Card_Panel_ID"];
		
		if (($i + 1) == count($dsrecs) || (($i + 1) % 3) == 0)
		{
			if (count($csvRowData) < 3)
			{
				for ($j = count($csvRowData); $j < 3; $j++)
				{
					$csvRowData[] = '';
				}
			}
		
			$csvData .= $csvRowCount . ",";
			$csvData .= implode(",", $csvRowData) . ",";
			$csvData .= $dsrecs[$i]["Project_Name"] . "\n";
			
			$csvRowCount++;
			$csvRowData = array();
		}
	}
	
	// We'll be outputting a csv
	header('Content-type: text/csv');
	// It will be called downloaded.pdf
	header('Content-Disposition: attachment; filename="' . $outputFileName . '"');
	//send csv data
	echo $csvData;
	//end output
	exit;
}


?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Topps Card Factory - Get Imposition Data for Printing Plate Stickers</title>
<style>
body
{
	font-family:Arial, Helvetica, sans-serif;
	font-size: 12px;
}
</style>
</head>

<body onload="<?php echo $onload; ?>">
<h1>Topps Card Factory</h1>
<h2>Get Imposition Data for Printing Plate Stickers</h2>
<form id="form1" name="form1" method="get" action="">
	<label for="dsid">Data Set ID:</label>
	<input type="text" name="dsid" id="dsid" size="10" />
	<label for="board">Board*:</label>
	<input type="text" name="board" id="board" size="3" />
    (*Leave empty for all boards.)
	<input type="submit" name="submitDsid" id="submitDsid" value="Submit" />
</form>
</body>
</html>
