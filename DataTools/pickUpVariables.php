<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.SubsetPanels.php');

$subsetPanelId = null;

$subsetPanels = new SubsetPanels();

if (!empty($_REQUEST['subsetPanelId']))
{
	$subsetPanelId = $_REQUEST['subsetPanelId'];
}

if (!$subsetPanelId)
{
	throw new Exception('Missing required parameter: subsetPanelId');
}

$subsetPanel = $subsetPanels->fetchById($subsetPanelId);

$selectPickupIds = $dbCardFactory->select()->distinct()->from("card_subjects", array("pickup_variable_back"))
							  ->join("card_panels", "card_panels.id = card_subjects.card_panel_id", array())
							  ->where("card_panels.subset_panel_id = ?", $subsetPanelId);
							  
$pickupIds = $selectPickupIds->query()->fetchAll();

echo '<pre>';print_r($pickupIds);



?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<title>Pickup Variables</title>
</head>

<body>
</body>
</html>