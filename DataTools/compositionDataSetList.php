<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CompositionDataSets.php');
require_once('../includes/class.Paginator.php');

$currentPageNumber = 1;

if (!empty($_REQUEST['page'])) $currentPageNumber = $_REQUEST['page'];

$dataSets = new CompositionDataSets();

$paginator = new Paginator($dataSets->fetchAll());
$paginator->setCurrentPageNumber($currentPageNumber);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>List Composition Data Sets</title>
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
<table>
	<tr>
		<th>ID</th>
		<th>Date Updated</th>
		<th>User</th>
	</tr>
<?php
foreach ($paginator as $key => $dataSet) {
?>
	<tr>
		<td><a href="compositionDataSetDetail.php?id=<?php echo htmlentities($dataSet->id); ?>"><?php echo htmlentities($dataSet->id); ?></a></td>
		<td><?php echo htmlentities($dataSet->dt_updated); ?></td>
		<td><?php echo htmlentities($dataSet->updated_by); ?></td>
	</tr>
<?php
}
?>
</table>
<?php
$paginator->displayNavigation();
$paginator->displaySummary();
?>
</body>
</html>
