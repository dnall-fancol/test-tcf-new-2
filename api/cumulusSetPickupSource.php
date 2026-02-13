<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CardSubjects.php');
require_once('../includes/class.API.v2.php');
require_once('../includes/class.CardImagesCumulusData.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../Dashboard/class.OSLEFuncs.php');

//declare vars and define defaults
$targetImageName = "";
$sourceImageName = "";
$api = new API();

// set vars from request
if (!empty($_REQUEST['targetImageName']))
{
	$targetImageName = $_REQUEST['targetImageName'];
}

if (!empty($_REQUEST['sourceImageName']))
{
	$sourceImageName = $_REQUEST['sourceImageName'];
}

try
{
	if (!strlen($targetImageName))
	{
		throw new Exception("Missing parameter: targetImageName");
	}

	if (!strlen($sourceImageName))
	{
		throw new Exception("Missing parameter: sourceImageName");
	}

	//set libxml to use internal errors so php warnings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);

	//set the body from our main function for this particular page
	$api->setBody(cumulusSetPickupSource($targetImageName, $sourceImageName));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusSetPickupSource($targetImageName, $sourceImageName)
{
	if (!strlen($targetImageName))
	{
		throw new Exception("Missing target image name");
	}

	if (!strlen($sourceImageName))
	{
		throw new Exception("Missing source image name");
	}

	$cardImages = new CardImages();

	$cardImages->getAdapter()->beginTransaction();

	try
	{
		$targetImageSelect = $cardImages->select()->from('card_images')
									->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
									->join("cards", "cards.id = card_panels.card_id", array())
									->where("card_images.image_name = ?", $targetImageName);
									//->where("cards.active");

		$targetImage = $cardImages->fetchRow($targetImageSelect);

		if (!$targetImage)
		{
			throw new Exception("Target Image not found with name: " . $targetImageName);
		}

		$sourceImageSelect = $cardImages->select()->from('card_images')
									->join("card_panels", "card_panels.id = card_images.card_panel_id", array())
									->join("cards", "cards.id = card_panels.card_id", array())
									->where("card_images.image_name = ?", trim($sourceImageName, '*'));
									//->where("cards.active");
						//Included inactive cards in the pickup setting. - Marco


		$sourceImage = $cardImages->fetchRow($sourceImageSelect);

		if (!$sourceImage)
		{
			throw new Exception("Source Image not found with name: " . $sourceImageName);
		}

		$targetImage->pickup_image = $sourceImageName;

		$numRowsUpdated = $targetImage->save();

		// set pickup data on card_subjects
		$targetImageAttrs["projectCode"] = substr($targetImageName, 0, 6);
		$targetImageAttrs["toppsCardId"] = substr($targetImageName, 7, 4);
		$targetImageAttrs["panelCode"] = substr($targetImageName, 11, 1);
		$targetImageAttrs["cardPanelSide"] = substr($targetImageName, 12, 1);
		$targetImageAttrs["imagePosition"] = substr($targetImageName, 13, 1);

		// locate card subject that is associated with the target image
		$cardSubjects = new CardSubjects();
		$subjectSelect = $cardSubjects->select()->from('card_subjects', array('id', 'card_panel_id', 'subject_number', 'pickup_image_front', 'pickup_image_back'))
							->join('card_panels', 'card_panels.id = card_subjects.card_panel_id', array())
							->join('cards', 'cards.id = card_panels.card_id', array())
							->join('subsets', 'subsets.id = cards.subset_id', array())
							->join('components', 'components.id = subsets.component_id', array())
							->join('projects', 'projects.id = components.project_id', array())
							->join('subset_images', 'subset_images.subset_panel_id = card_panels.subset_panel_id', array())
							->where('card_subjects.subject_number = subset_images.subject_number')
							->where('card_subjects.plate_number = 1')
							->where('subset_images.panel_side = ?', $targetImageAttrs["cardPanelSide"])
							->where('subset_images.image_position = ?', $targetImageAttrs["imagePosition"])
							->where('projects.code = ?', $targetImageAttrs["projectCode"])
							->where('cards.topps_card_id = ?', $targetImageAttrs["toppsCardId"])
							->where('cards.active');

		$cardSubject = $cardSubjects->fetchRow($subjectSelect);

		// update card subject if found
		if ($cardSubject)
		{
			// get pickup data field name based on card panel side
			if ($targetImageAttrs["cardPanelSide"] == 'F') {
				$puDataField = 'pickup_image_front';
			} else {
				$puDataField = 'pickup_image_back';
			}

			// fetch all subset_images records for the subject that was found
			$nestedSI = $cardSubjects->select()->from('card_panels', array('subset_panel_id'))
						->where('card_panels.id = ?', $cardSubject["card_panel_id"])
						->setIntegrityCheck(false);

			$siSelect = $cardSubjects->select()->from('subset_images', array('*'))
										->where('subset_images.panel_side = ?', $targetImageAttrs["cardPanelSide"])
										->where('subset_images.subject_number = ?', $cardSubject["subject_number"])
										->where('subset_images.subset_panel_id = ?', $nestedSI)
										->setIntegrityCheck(false);

			$siRows = $cardSubjects->fetchAll($siSelect);

			// if more than one subset_images record is found,
			// then assume pickup data uses slash notation.
			// if ONLY one subset images record is found,
			// then set pickup data as source image name directly (no slash notation)
			if (count($siRows) > 1)
			{
				$splitPickup = explode('/', $cardSubject[$puDataField]);

				$splitPickup[$targetImageAttrs["imagePosition"] - 1] = $sourceImageName;

				$puData = implode('/', $splitPickup);
			}
			else
			{
				$puData = $sourceImageName;
			}

			// set and save card_subject record if values are different,
			// and write to osle history to loke values on osle
			if ($cardSubject->$puDataField != $puData)
			{
				OSLEFuncs::set_history($puDataField,
									   $puData,
									   $cardSubject->$puDataField,
									   $cardSubject->id,
									   1,
									   current(OSLEFuncs::get_latest_sl_id_cp_id($cardSubject->card_panel_id)),
                                 'cumulusSetPickupSource.php',
                              false);

				$cardSubject->$puDataField = $puData;

				$cardSubject->save();

                DashCronAPI::queueRefreshesForCumulusDataUpdates(array($targetImageName, $sourceImageName));
			}
		}

		$cardImages->getAdapter()->commit();

        if(!isset($_REQUEST['addModification']) || $_REQUEST['addModification'] == 1)
        {
            $modificationUser = (isset($_REQUEST['modificationUser'])) ? $_REQUEST['modificationUser'] : 'modificationUser not provided';
            $cumulusData = new CardImagesCumulusData($targetImage);
			$ts = strtotime('now');
			$date = date('m/d/Y', $ts);
			$time = date('H:i:s', $ts);
            $cumulusData->addModification($date, $time, $modificationUser, 'Set Pickup Source');
            $cumulusData->save();
        }

        $ciHistories = new CardImageHistories();

        $ciHistories->quickCreate(
            'Cu Set PU Source',
            $targetImage->image_name,
            $targetImage->id,
            null,
            array(
                'sourceImageName' => $sourceImage->image_name,
                'sourceImageId' => $sourceImage->id,
                'user' => (isset($_REQUEST['modificationUser'])) ? $_REQUEST['modificationUser'] : '68'
            )
        );
	}
	catch (Exception $e)
	{
		$cardImages->getAdapter()->rollback();
		throw $e;
	}

	$xml = "<image name=\"" . API::xmlencode($targetImageName) . "\">";
		$xml .= "<UpdatedID>" . API::xmlencode($targetImage["id"]) . "</UpdatedID>";
	$xml .= "</image>";

	return $xml;
}

