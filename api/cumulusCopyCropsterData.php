<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.RemoveNotesFromCropsterData.php');

//declare vars and define defaults
$source = "";
$destination = "";
$lockForRetouching = true;
$factor = 1.0;

$api = new API();

//set vars from request
if (!empty($_REQUEST['source']))
{
	$source = $_REQUEST['source'];
}

if (!empty($_REQUEST['destination']))
{
	$destination = $_REQUEST['destination'];
}

if (isset($_REQUEST['lockForRetouching']))
{
	$lockForRetouching = (bool) $_REQUEST['lockForRetouching'];
}

if (isset($_REQUEST['factor']))
{
	$factor = $_REQUEST['factor'];
}

try
{
	if (!strlen($source))
	{
		throw new Exception("Missing parameter: source");
	}

	if (!strlen($destination))
	{
		throw new Exception("Missing parameter: destination");
	}

	if (!is_numeric($factor))
	{
		throw new Exception("Invalid parameter: factor must be a number");
	}

	//set libxml to use internal errors so php wargings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);

	//set the body from our main function for this particular page
	$api->setBody(cumulusCopyCropsterData($source, $destination, $lockForRetouching, $factor));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusCopyCropsterData($source, $destination, $lockForRetouching, $factor)
{
	$cardImages = new CardImages();
	
	$sourceSelect = $cardImages->select()->from('card_images')
									->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
									->join("cards", "cards.id = card_panels.card_id", array())
									->where("card_images.image_name = ?", $source)
									->where("cards.active");
	$sourceImage = $cardImages->fetchRow($sourceSelect);

	if (!$sourceImage)
	{
		// check again, but this time look for inactive cards with cropster data
		// sort search by card_iamges.cropster_dt descending
		// if rows are found, take the first one (latest croptser_dt date)
		$sourceSelect = $cardImages->select()->from('card_images')
										->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
										->join("cards", "cards.id = card_panels.card_id", array())
										->where("card_images.image_name = ?", $source)
										->where("card_images.cropster_dt IS NOT NULL")
										->order("card_images.cropster_dt DESC");
		$sourceImage = $cardImages->fetchRow($sourceSelect);

		if (!$sourceImage)
		{
			throw new Exception('Source image not found with name: ' . $source);
		}
	}

	$destinationSelect = $cardImages->select()->from('card_images')
									->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
									->join("cards", "cards.id = card_panels.card_id", array())
									->where("card_images.image_name = ?", $destination)
									->where("cards.active");

    /**
     * @var CardImage|null $destinationImage
     */
	$destinationImage = $cardImages->fetchRow($destinationSelect);

	if (!$destinationImage)
	{
		throw new Exception('Destination image not found with name: ' . $destination);
	}

	$destinationImage->cropster_data = $sourceImage->cropster_data;

	if ($factor != 1.0 && strlen(trim($destinationImage->cropster_data)))
	{
		$destCropData = new SimpleXMLElement($destinationImage->cropster_data);

		$destCropData->crop->left_x = (float) $destCropData->crop->left_x * (float) $factor;
		$destCropData->crop->left_y = (float) $destCropData->crop->left_y * (float) $factor;
		$destCropData->crop->right_x = (float) $destCropData->crop->right_x * (float) $factor;
		$destCropData->crop->right_y = (float) $destCropData->crop->right_y * (float) $factor;
		$destCropData->zoom = (float) $destCropData->zoom * (float) $factor;

		$destinationImage->cropster_data = str_replace('<?xml version="1.0"?>', '', $destCropData->asXML());
	}

	$destinationImage->cropster_dt = date('Y-m-d H:i:s');

	if ($lockForRetouching)
	{
		$destinationImage->locked_for_retouching = 1;
	}

	$destinationImage->save();

    $removeNotes = new RemoveNotesFromCropsterData($destinationImage);
    $removeNotes->remove();
    $removeNotes->saveIfChanged();

    $destinationImage->copyCropsterDataToCardImageAsset();
	
	$xml = "<CardImage>" . $destination . "</CardImage>";

	return $xml;
}



?>