<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../includes/class.API.v2.php');

//declare vars and define defaults
$imageName = "";
$api = new API();

//set vars from request
if (!empty($_REQUEST['imageName']))
{
	$imageName = $_REQUEST['imageName'];
}

try
{
	if (!strlen($imageName))
	{
		throw new Exception("Missing parameter: imageName");
	}
	
	//set libxml to use internal errors so php wargings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);
	
	//set the body from our main function for this particular page
	$api->setBody(cumulusGetImageCPSStatus($imageName));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());	

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetImageCPSStatus($imageName)
{
	$xml = '';
	$db = Zend_Registry::get('dbCardFactory');
	
	$query = "SELECT card_images.card_panel_id, subset_images.panel_side, projects.shipped_product 
				FROM card_images 
				INNER JOIN subset_images ON subset_images.id = card_images.subset_image_id 
				INNER JOIN subset_panels ON subset_panels.id = subset_images.subset_panel_id
				INNER JOIN subsets ON subsets.id = subset_panels.subset_id
				INNER JOIN components ON components.id = subsets.component_id
				INNER JOIN projects ON projects.id = components.project_id
				WHERE card_images.image_name = " . $db->quoteInto('?', $imageName);

	$stmt = $db->query($query);
	
	$rows = $stmt->fetchAll();
	
	if (!count($rows))
	{
		throw new Exception("Image not found with name: " . $imageName);
	}
	
	$row = current($rows);
	
	$cps = CardPanelSide::get_card_panel_side($row['card_panel_id'], $row['panel_side']);
	
	$status = $cps->status;
	$description = $cps->status_str;
	$user = '';
	$date = '';
	$lastRoundRejected = 0;

	// If this image was not approved, but the product has shipped, then it shall
	// be considered approved for TPIA
	if ($status != 'A' && $row['shipped_product'])
	{
		$status = 'A';
		$description = 'Approved for TPIA - Shipped Product';
	}
	
	if (isset($cps->latest_proof_set_page['status_updated_by']))
	{
		$userTable = new Users();
		$userRow = $userTable->fetchById($cps->latest_proof_set_page['status_updated_by']);
		$user = $userRow['username'];
	}
		
	if (isset($cps->latest_proof_set_page['dt_updated']))
	{
		$date = $cps->latest_proof_set_page['dt_updated'];
	}
		
	//get the round number of the last proof set where the card panel side was rejected
	$lastProofSetRejectedQuery = "SELECT proof_sets.version
									FROM proof_sets
									INNER JOIN proof_set_pages ON proof_set_pages.proof_set_id = proof_sets.id
									WHERE proof_sets.date_checked_in != '0000-00-00 00:00:00' 
									AND proof_set_pages.card_panel_id = " . $db->quoteInto("?", $cps->card_panel_id) . " 
									AND proof_set_pages.card_panel_side = " . $db->quoteInto("?", $cps->card_panel_side) . " 
									AND proof_set_pages.status = 'R' 
									ORDER BY proof_sets.id DESC
									LIMIT 1";

	$lastProofSetRejectedStmt = $db->query($lastProofSetRejectedQuery);								
	
	$lastProofSetRejectedRowset = $lastProofSetRejectedStmt->fetchAll();
	
	if (count($lastProofSetRejectedRowset))
	{
		$lastRoundRejected = $lastProofSetRejectedRowset[0]["version"];
	}
		
	$xml .= '<CardPanelStatus>';
	$xml .= '<Status>' . $status . '</Status>';
	$xml .= '<Description>' . $description . '</Description>';
	$xml .= '<User>' . $user . '</User>';
	$xml .= '<Date>' . $date . '</Date>';
	$xml .= '<LastRoundRejected>' . $lastRoundRejected . '</LastRoundRejected>';
	$xml .= '</CardPanelStatus>';
	
	return $xml;
	
}


?>