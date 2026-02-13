<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.CardImages.php');


$imageName = null;

if (!empty($_REQUEST['imageName']))
{
	$imageName = $_REQUEST['imageName'];
}

			
try
{
	$frameUrl = getFrameUrlByImageName($imageName);
	//don't write this header until after getCardImageData(), as that's where exception will occur
	$response = '{ "error": 0, "message": "", "frameUrl": "';
	$response .= $frameUrl;
	$response .= '" }';
}
catch (Exception $e)
{
	$response = '{ "error": 1, "message": "';
	$response .= $e->getMessage();
	$response .= '", "frameUrl": "" }';
}

header('Content-type: application/json');
header('Pragma: no-cache');
echo $response;


function getFrameUrlByImageName($imageName) {
	$ciT = new CardImages();
	$cardImage = $ciT->fetchByImageName($imageName);
	if ($cardImage) {
		if ($cardImage->cropster_data) {
			$frameUrl = 'https://toppscardfactory.rex3.com/CropsterFrames/';
			$frameUrl .= substr($imageName, 0, 6) . '/';
			$cropsterData = new SimpleXMLElement($cardImage->cropster_data);
			$frameUrl .= $cropsterData->cropsterFrame;
		} else {
			throw new Exception('Cropster data not found for image: ' . $imageName);
		}
	} else {
		throw new Exception('Image not found by name: ' . $imageName);
	}
	return $frameUrl;
}






















?>