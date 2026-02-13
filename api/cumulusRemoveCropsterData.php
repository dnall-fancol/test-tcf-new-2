<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.API.v2.php');
require_once('../includes/class.CardImagesCumulusData.php');
require_once('../includes/class.DashCronAPI.php');

//declare vars and define defaults
$imageName = "";
$unlockOnly = false;
$api = new API();

//set vars from request
if (!empty($_REQUEST['imageName']))
{
	$imageName = $_REQUEST['imageName'];
}

if (!empty($_REQUEST['unlockOnly']))
{
	$unlockOnly = true;
}

try
{
	if (!strlen($imageName))
	{
		throw new Exception("Missing parameter: imageName");
	}

	//set libxml to use internal errors so php warnings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);

	//set the body from our main function for this particular page
	$api->setBody(cumulusRemoveCropsterData($imageName, $unlockOnly));

    DashCronAPI::queueRefreshesForCumulusDataUpdates(array($imageName));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusRemoveCropsterData($imageName, $unlockOnly)
{
	if (!strlen($imageName))
	{
		throw new Exception("Missing image name");
	}

	$imageAttributes["projectCode"] = substr($imageName, 0, 6);
	$imageAttributes["toppsCardId"] = substr($imageName, 7, 4);
	$imageAttributes["panelCode"] = substr($imageName, 11, 1);
	$imageAttributes["cardPanelSide"] = substr($imageName, 12, 1);
	$imageAttributes["imagePosition"] = substr($imageName, 13, 1);


	$cardImages = new CardImages();

	$cardImages->getAdapter()->beginTransaction();

	try
	{
		$cardImageSelect = $cardImages->select()->from('card_images')
									->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
									->join("subset_panels", "subset_panels.id = card_panels.subset_panel_id", array())
									->join("cards", "cards.id = card_panels.card_id", array())
									->join("subsets", "subsets.id = cards.subset_id", array())
									->join("components", "components.id = subsets.component_id", array())
									->join("projects", "projects.id = components.project_id", array())
									->where("projects.code = ?", $imageAttributes["projectCode"])
									->where("cards.topps_card_id = ?", $imageAttributes["toppsCardId"])
									->where("subset_panels.panel_code = ?", $imageAttributes["panelCode"])
									->where("card_images.card_panel_side = ?", $imageAttributes["cardPanelSide"])
									->where("card_images.image_position = ?", $imageAttributes["imagePosition"])
									->where("cards.active");

        /**
         * @var CardImage|null $cardImage
         */
		$cardImage = $cardImages->fetchRow($cardImageSelect);

		if (!$cardImage)
		{
			throw new Exception("Card Image not found with name: " . $imageName);
		}

		//only remove cropster data if $unlockOnly is not explicitly set
		if (!$unlockOnly)
		{
			$cardImage->cropster_data = NULL;
			$cardImage->cropster_notes = NULL;
		}

		$cardImage->locked_for_retouching = 0;
		$cardImage->hide_from_cropster = 0;

		$numRowsUpdated = $cardImage->save();
        $cardImage->copyCropsterDataToCardImageAsset();

		//unlock on panel
		$cardPanels = new CardPanels();
		$cardPanelSelect = $cardPanels->select()
									  ->where("id = ?", $cardImage["card_panel_id"]);
		$cardPanel = $cardPanels->fetchRow($cardPanelSelect);
		if (!$cardPanel)
		{
			throw new Exception("Card Panel not found with ID: " . $cardImage["card_panel_id"]);
		}
		if (strtoupper($imageAttributes["cardPanelSide"]) == "F")
		{
			$cardPanel->cropster_lock_front = 0;
		}
		else if (strtoupper($imageAttributes["cardPanelSide"]) == "B")
		{
			$cardPanel->cropster_lock_back = 0;
		}
		else
		{
			throw new Exception("Invalid card panel side (must be F or B): " . $imageAttributes["cardPanelSide"]);
		}
		$cardPanel->save();

		$cardImages->getAdapter()->commit();

        if(!isset($_REQUEST['addModification']) || $_REQUEST['addModification'] == 1)
        {
            $modificationUser = (isset($_REQUEST['modificationUser'])) ? $_REQUEST['modificationUser'] : 'modificationUser not provided';
            $cumulusData = new CardImagesCumulusData($cardImage);
			$ts = strtotime('now');
			$date = date('m/d/Y', $ts);
			$time = date('H:i:s', $ts);
            $cumulusData->addModification($date, $time, $modificationUser, 'Remove Cropster Data');
            $cumulusData->save();
        }

        $ciHistories = new CardImageHistories();

        $ciHistories->quickCreate(
            'Cu Rmv Crop Data',
            $cardImage->image_name,
            $cardImage->id,
            null,
            array(
                'unlockOnly' => $unlockOnly,
                'user' => (isset($_REQUEST['modificationUser'])) ? $_REQUEST['modificationUser'] : '68'
            )
        );
	}
	catch (Exception $e)
	{
		$cardImages->getAdapter()->rollback();
		throw $e;
	}

	$xml = "<image name=\"" . API::xmlencode($imageName) . "\">";
		$xml .= "<UpdatedID>" . API::xmlencode($cardImage["id"]) . "</UpdatedID>";
	$xml .= "</image>";

	return $xml;
}
