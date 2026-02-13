<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.API.v2.php');

//declare vars and define defaults
$imageName = "";
$imageObject = null;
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
	$api->setBody(cumulusUnsetImagePickupChanged($imageName, $imageObject));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusUnsetImagePickupChanged($imageName, &$imageObject)
{
	if (!strlen($imageName))
	{
		throw new Exception("Missing image name");
	}

	$cardImages = new CardImages();

	$cardImageSelect = $cardImages->select()->where("image_name = ?", $imageName);

	$cardImage = $cardImages->fetchRow($cardImageSelect);

	if (!$cardImage)
	{
		throw new Exception("Card Image not found with name: " . $imageName);
	}

	$cardImage->pickup_image_changed = 0;

	$cardImage->save();
    $imageObject = $cardImage;

	$xml = "<image name=\"" . API::xmlencode($imageName) . "\">";
		$xml .= "<UpdatedID>" . API::xmlencode($cardImage["id"]) . "</UpdatedID>";
	$xml .= "</image>";

	return $xml;
}

try
{
    if($imageObject)
    {
        require_once('../api/dashCrons.php');
        DashCronAPI::record_api_hit($_REQUEST, 'cumulus PU Changed', 'add_card_panel_id_for_refresh',
            $imageObject['card_panel_id']);
        DashCronAPI::add_card_panel_id_for_refresh($imageObject['card_panel_id']);
    }
}
catch (Exception $e) {}

?>