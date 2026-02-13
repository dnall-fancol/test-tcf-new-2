<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.API.php');


$cardImageName = null;
$api = new API();


if (!empty($_REQUEST['cardImageName']))
{
	$cardImageName = $_REQUEST['cardImageName'];
}


try
{
	if (!strlen($cardImageName))
	{
		throw new Exception('Missing parameter: cardImageName');
	}

	$cardImagePIPData = getCardImagePIPData($cardImageName);

	//don't write this header until after getCardImagePIPData(), as that's where exception will occur
	header('Content-type: text/xml');
	header('Pragma: no-cache');
	echo $cardImagePIPData;
}
catch (Exception $e)
{
	$api->displayError($e->getMessage());
}

function getCardImagePIPData($cardImageName)
{
	$tCardImages = new CardImages();
	
	$cardImage = $tCardImages->fetchForPIP($cardImageName);

	if (!$cardImage)
	{
		throw new Exception('Card Image not found with name: ' . $cardImageName);
	}
	
	if (!strlen($cardImage->cropster_data))
	{
		throw new Exception('Cropster data not found for Card Image ID: ' . $cardImage->id);
	}
	
	$cropsterXML = @simplexml_load_string(trim($cardImage->cropster_data));
	
	//make sure the data is valid xml
	if ($cropsterXML === false)
	{
		throw new Exception('Bad Cropster XML.');
	}
	
	if (!isset($cropsterXML->zoom))
	{
		throw new Exception('Missing Cropster node: zoom');
	}
	
	if (!isset($cropsterXML->rotate))
	{
		throw new Exception('Missing Cropster node: rotate');
	}
	
	if (!isset($cropsterXML->crop->left_x))
	{
		throw new Exception('Missing Cropster node: left_x');
	}
	
	if (!isset($cropsterXML->crop->left_y))
	{
		throw new Exception('Missing Cropster node: left_y');
	}
	
	if (!isset($cropsterXML->crop->right_x))
	{
		throw new Exception('Missing Cropster node: right_x');
	}
	
	if (!isset($cropsterXML->crop->right_y))
	{
		throw new Exception('Missing Cropster node: right_y');
	}
	
	
	$xml = new xmlWriter();
	$xml->openMemory();
	
	$xml->startDocument('1.0', 'UTF-8');
	$xml->startElement('cardImage');
	$xml->writeAttribute('id', utf8_encode($cardImage->id));
		$xml->startElement('zoom');
		$xml->writeCData(utf8_encode($cropsterXML->zoom));
		$xml->endElement(); //zoom
		$xml->startElement('rotate');
		$xml->writeCData(utf8_encode($cropsterXML->rotate));
		$xml->endElement(); //rotate
		$xml->startElement('left_x');
		$xml->writeCData(utf8_encode($cropsterXML->crop->left_x));
		$xml->endElement(); //left_x
		$xml->startElement('left_y');
		$xml->writeCData(utf8_encode($cropsterXML->crop->left_y));
		$xml->endElement(); //left_y
		$xml->startElement('right_x');
		$xml->writeCData(utf8_encode($cropsterXML->crop->right_x));
		$xml->endElement(); //right_x
		$xml->startElement('right_y');
		$xml->writeCData(utf8_encode($cropsterXML->crop->right_y));
		$xml->endElement(); //right_y
		
		$xml->startElement('cropsterImagePixelWidth');
		$xml->writeCData(utf8_encode($cropsterXML->cropsterImage->width));
		$xml->endElement(); //cropsterImagePixelWidth
		$xml->startElement('cropsterImagePixelHeight');
		$xml->writeCData(utf8_encode($cropsterXML->cropsterImage->height));
		$xml->endElement(); //cropsterImagePixelHeight
		
	$xml->writeElement('error', '0');
	$xml->writeElement('message', '');
	$xml->endElement(); //project
	
	return $xml->outputMemory();
}

?>