<?php

require_once('../includes/config.inc.php');

$dbCardFactory = Zend_Registry::get('dbCardFactory');

$subsetId = null;

if (isset($_REQUEST['subsetId']))
{
	$subsetId = $_REQUEST['subsetId'];
}

$query = "SELECT image_name 
			FROM card_images 
			INNER JOIN card_panels ON card_panels.id = card_images.card_panel_id
			INNER JOIN cards ON cards.id = card_panels.card_id 
			WHERE cards.subset_id = " 
			. $dbCardFactory->quoteInto('?', $subsetId) 
			. " ORDER BY image_name ";
			
$stmt = $dbCardFactory->query($query);

foreach ($stmt->fetchAll() as $row)
{
	echo $row['image_name'] . " \n";
}


?>