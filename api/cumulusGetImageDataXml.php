<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.API.v2.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
header('Content-type: application/xml');
//declare vars and define defaults
$imageNames = "";
$delimiter = "|";
$includeExists = 1;
$includeExistsInArchive = 0;
$excludeInactive = 0;
$includeIdAttributes = 0;
$includeActions = 0;
$includeCropsterLocked = 0;
$includeProductionLocked = 0;
$includeProofDueDates = 0;
$includeImageTypes = 0;
$api = new API();

//set vars from request
if (!empty($_REQUEST['imageNames']))
{
	$imageNames = $_REQUEST['imageNames'];
}

if (!empty($_REQUEST['delimiter']))
{
	$delimiter = $_REQUEST['delimiter'];
}

if (isset($_REQUEST['includeExists']) && strlen($_REQUEST['includeExists']))
{
	$includeExists = $_REQUEST['includeExists'];
}

if (isset($_REQUEST['includeExistsInArchive']) && strlen($_REQUEST['includeExistsInArchive']))
{
	$includeExistsInArchive = $_REQUEST['includeExistsInArchive'];
}

if (isset($_REQUEST['excludeInactive']) && strlen($_REQUEST['excludeInactive']))
{
	$excludeInactive = $_REQUEST['excludeInactive'];
}

if (!empty($_REQUEST['includeIdAttributes']))
{
	$includeIdAttributes = $_REQUEST['includeIdAttributes'];
}

if (!empty($_REQUEST['includeActions']))
{
	$includeActions = $_REQUEST['includeActions'];
}

if (!empty($_REQUEST['includeCropsterLocked']))
{
	$includeCropsterLocked = $_REQUEST['includeCropsterLocked'];
}

if (!empty($_REQUEST['includeProductionLocked']))
{
	$includeProductionLocked = $_REQUEST['includeProductionLocked'];
}

if (!empty($_REQUEST['includeProofDueDates']))
{
	$includeProofDueDates = $_REQUEST['includeProofDueDates'];
}

if (!empty($_REQUEST['includeImageTypes']))
{
	$includeImageTypes = $_REQUEST['includeImageTypes'];
}

try
{
	if (!strlen($imageNames))
	{
		throw new Exception("Missing parameter: imageNames");
	}

	if (!strlen($delimiter))
	{
		throw new Exception("Missing parameter: delimiter");
	}

	//set libxml to use internal errors so php wargings wont be displayed
	//we can use libxml_get_errors() later to iterate through for debugging
	libxml_use_internal_errors(true);

	// set the body from our main function for this particular page
	// for some reason, some cropster data values are starting with an opening xml tag, so we have to strip it out
	$api->setBody(str_replace('<?xml version="1.0"?>', '', cumulusGetImageData(explode($delimiter, $imageNames), $includeExists, $includeExistsInArchive, $excludeInactive, $includeIdAttributes, $includeActions, $includeCropsterLocked, $includeProductionLocked, $includeProofDueDates, $includeImageTypes)));
}
catch (Exception $e)
{
	//set error bool to true and supply error message
	$api->setError($e->getMessage());

	//we can use libxml_get_errors() here to iterate through for debugging
}

//use the api class to set the xml headers and display the xml
$api->displayResult();

function cumulusGetImageData(Array $imageNames, $includeExists, $includeExistsInArchive, $excludeInactive,
	$includeIdAttributes, $includeActions, $includeCropsterLocked, $includeProductionLocked, $includeProofDueDates,
    $includeImageTypes)
{
	$dbCardFactory = Zend_Registry::get("dbCardFactory");

	$select = $dbCardFactory->select()
							->distinct()
							->from("card_images", array("CropsterData" => "cropster_data", "CropsterNotes" => "cropster_notes",
								"ImageName" => "image_name", "ImageId" => "id", "ImageCardPanelSide" => "card_panel_side",
								"CropsterDT" => "cropster_dt", "CropsterLocked" => "locked_for_retouching",
                                "NumSubsetPanels" => "(SELECT COUNT(*) FROM subset_panels nsp WHERE nsp.subset_id = subsets.id)"
							))
							->join("card_panels", "card_panels.id = card_images.card_panel_id", array('production_lock_front', 'production_lock_back', 'board'))
							->join("subset_panels", "subset_panels.id = card_panels.subset_panel_id", array("SubsetPanelId" => "id"))
							->join("cards", "cards.id = card_panels.card_id", array("Active" => "active"))
							->join("subsets", "subsets.id = cards.subset_id", array("SubsetID" => "id", "SubsetName" => "name", 'proof_by_board'))
							->join("components", "components.id = subsets.component_id", array("ComponentID" => "id", "ComponentName" => "name"))
							->join("projects", "projects.id = components.project_id", array("ProjectID" => "id", "ProjectCode" => "code"))
							//get card number from first subject/first plate
							->joinLeft(array("first_card_subjects" => "card_subjects"), "first_card_subjects.card_panel_id = card_panels.id
														 AND first_card_subjects.subject_number = 1
														 AND first_card_subjects.plate_number = 1",
					 			 array("CardNumber" => "card_number"))
							//get addl subject info from associated subject number/first plate
							->joinLeft("subset_images", "subset_images.subset_panel_id = subset_panels.id
									   					 AND subset_images.panel_side = card_images.card_panel_side
														 AND subset_images.image_position = card_images.image_position", array())
							->joinLeft("card_subjects", "card_subjects.card_panel_id = card_panels.id
														 AND card_subjects.subject_number = subset_images.subject_number
														 AND card_subjects.plate_number = 1",
					 			 array("PlayerFirstName" => "first_name", "PlayerLastName" => "last_name", "PlayerTeam" => "team", 'sell_sheet_image' => 'sell_sheet_image', 'box_image' => 'box_image'));

	if ($includeExists)
	{
		//FID_47656e4d = NameNoExt
		$select->joinLeft(array("cudbm_assetrecords_production" => "cumulus_mirror_topps_production.cudbm_assetrecords"),
				   "cumulus_mirror_topps_production.cudbm_assetrecords_production.FID_47656e4d = card_images.image_name",
				   array("CUMULUS_PRODUCTION_RECORD_ID" => "cudbm_assetrecords_production.RECORD_ID"));
	}

	if ($includeExistsInArchive)
	{
		//FID_47656e53 = NameNoExt
		$select->joinLeft(array("cudbm_assetrecords_archive" => "cumulus_mirror_topps_archive.cudbm_assetrecords"),
				   "cumulus_mirror_topps_archive.cudbm_assetrecords_archive.FID_47656e53 = card_images.image_name",
				   array("CUMULUS_ARCHIVE_RECORD_ID" => "cudbm_assetrecords_archive.RECORD_ID"));
	}

	if ($excludeInactive)
	{
		$select->where("cards.active");
	}

	//init empty str
	$imageWhere = "";
	foreach ($imageNames as $imageName)
	{
		//append or conditions
		$imageWhere .= " OR ";
		$imageWhere .= $dbCardFactory->quoteInto("card_images.image_name = ?", $imageName);
	}
	//remove first " OR "
	$imageWhere = substr($imageWhere, 4);

	$select->where($imageWhere);

	$stmt = $dbCardFactory->query($select);

	$rows = $stmt->fetchAll();

	$xml = "<images>";

	//check for a mix of active and inactive for a given image name
	//if we have mixed, then only return active records
	foreach ($rows as $row)
	{
		//init active count to zero for image if not already existing
		if (!isset($activeCounts[$row["ImageName"]]))
		{
			$activeCounts[$row["ImageName"]] = 0;
		}

		//init inactive count to zero for image if not already existing
		if (!isset($inactiveCounts[$row["ImageName"]]))
		{
			$inactiveCounts[$row["ImageName"]] = 0;
		}

		//add to active/inactive count for image depending on active status
		if ($row["Active"])
		{
			$activeCounts[$row["ImageName"]]++;
		}
		else
		{
			$inactiveCounts[$row["ImageName"]]++;
		}
	}

	foreach ($rows as $row)
	{
		//skip record if we have a mix of active and inactive for a given image
		if (!$row["Active"])
		{
			//if the image is not active, skip if we have a mix of active and inactive for this image
			if ($activeCounts[$row["ImageName"]] && $inactiveCounts[$row["ImageName"]])
			{
				continue;
			}
		}

		$xml .= "<image name=\"" . $row["ImageName"] . "\" id=\"" . $row["ImageId"] . "\">";
			$xml .= "<ProjectCode";
			if ($includeIdAttributes)
			{
				$xml .= " id=\"" . $row["ProjectID"] . "\"";
			}
			$xml .= "><![CDATA[" . $row["ProjectCode"] . "]]></ProjectCode>";
			$xml .= "<ComponentName";
			if ($includeIdAttributes)
			{
				$xml .= " id=\"" . $row["ComponentID"] . "\"";
			}
			$xml .= "><![CDATA[" . $row["ComponentName"] . "]]></ComponentName>";
			$xml .= "<SubsetName";
			if ($includeIdAttributes)
			{
				$xml .= " id=\"" . $row["SubsetID"] . "\"";
				//display isMultiPanel as bool
				$xml .= " isMultiPanel=\"" . (($row["NumSubsetPanels"] > 1) ? "1" : "0") . "\"";
			}
			$xml .= "><![CDATA[" . $row["SubsetName"] . "]]></SubsetName>";
			$xml .= "<PlayerFirstName><![CDATA[" . $row["PlayerFirstName"] . "]]></PlayerFirstName>";
			$xml .= "<PlayerLastName><![CDATA[" . $row["PlayerLastName"] . "]]></PlayerLastName>";
			$xml .= "<PlayerTeam><![CDATA[" . $row["PlayerTeam"] . "]]></PlayerTeam>";
			$xml .= "<CardNumber><![CDATA[" . $row["CardNumber"] . "]]></CardNumber>";
			$xml .= "<Active><![CDATA[" . $row["Active"] . "]]></Active>";
			if ($includeExists || $includeExistsInArchive)
			{
				if (!empty($row["CUMULUS_PRODUCTION_RECORD_ID"]) || !empty($row["CUMULUS_ARCHIVE_RECORD_ID"]))
				{
					$xml .= "<ExistsInCumulus><![CDATA[1]]></ExistsInCumulus>";
				}
				else
				{
					$xml .= "<ExistsInCumulus><![CDATA[0]]></ExistsInCumulus>";
				}
			}
			//we are already expecting cropster data as well formed xml
			$xml .= "<CropsterData>" . $row["CropsterData"] . "</CropsterData>";
			$xml .= "<CropsterNotes><![CDATA[" . $row["CropsterNotes"] . "]]></CropsterNotes>";

			//add cropster timestamp and locked flag if specified
			if ($includeCropsterLocked)
			{
				$xml .= "<CropsterTimestamp><![CDATA[" . strtotime($row["CropsterDT"]) . "]]></CropsterTimestamp>";
				$xml .= "<CropsterLocked><![CDATA[" . $row["CropsterLocked"] . "]]></CropsterLocked>";
			}

			//add cropster timestamp and locked flag if specified
			if ($includeProductionLocked)
			{
				$xml .= "<ProductionLocked><![CDATA[";

				if ($row['ImageCardPanelSide'] == 'F' && $row['production_lock_front'])
				{
					$xml .= "1";
				}
				else
				if ($row['ImageCardPanelSide'] == 'B' && $row['production_lock_back'])
				{
					$xml .= "1";
				}
				else
				{
					$xml .= "0";
				}

				$xml .= "]]></ProductionLocked>";
			}

			//add actions if specified
			if ($includeActions)
			{
				//get auto staging actions
				$actionSelect = $dbCardFactory->select()
												->distinct()
												->from("image_plates", array("id", "action_group", "action_name", "filename_suffix"))
												->join("subset_image_plates", "subset_image_plates.image_plate_id = image_plates.id", array())
												->where("subset_image_plates.subset_panel_id = ?", $row["SubsetPanelId"])
                                                ->where("subset_image_plates.subset_panel_side = ?", $row['ImageCardPanelSide']);

				$actionStmt = $dbCardFactory->query($actionSelect);

				$actionRows = $actionStmt->fetchAll();

				$xml .= "<Actions numActions=\"" . count($actionRows) . "\" >";

				foreach ($actionRows as $actionRow)
				{
					$xml .= "<Action id=\"" . API::xmlencode($actionRow["id"]) . "\"
									 group=\"" . API::xmlencode($actionRow["action_group"]) . "\"
									 name=\"" . API::xmlencode($actionRow["action_name"]) . "\"
									 filename_suffix=\"" . API::xmlencode($actionRow["filename_suffix"]) . "\"
									 />";
				}

				$xml .= "</Actions>";

			}

			if ($includeProofDueDates)
			{
                $r1DueDate = '';
                $r1DueDatePossibleUnformatted = null;
                $tdsRowsT = new ToppsDailyScheduleRows();

                // attempt to get next proof due date from Topps Daily Schedule
                if ($row['proof_by_board'])
                    $tdsRow = $tdsRowsT->fetchByGroup($row['ProjectID'], null, null, null, $row['board']);
                else
                    $tdsRow = $tdsRowsT->fetchByGroup($row['ProjectID'], $row['SubsetID']);

                if ($tdsRow)
                {
                    $tdsColumnsT = new ToppsDailyScheduleColumns();
                    $columnName = ($row['ImageCardPanelSide'] === 'F') ? 'date_due' : 'date_due_back';
                    if ($tdsColumn = $tdsColumnsT->fetchByName($columnName))
                    {
                        if ($tdsCell = $tdsRow->getCellByColumn($tdsColumn))
                        {
                            if($latestCellEntry = $tdsCell->getLatestUserPart(false, 0))
                            {
                                $_dueDateStamp = strtotime($latestCellEntry->raw_value);
                                if ($_dueDateStamp)
                                {
                                    $r1DueDate = date('Y-m-d', $_dueDateStamp) . ' 00:00:00';
                                }
                                else if(!empty($latestCellEntry->raw_value))
                                {
                                    $r1DueDatePossibleUnformatted = $latestCellEntry->raw_value;
                                }
                            }
                        }
                    }
                }

                // if due date is missing or invalid on TDS, then get date from prepress schedule
                if (empty($r1DueDate))
                {
                    $pgmSelect = $dbCardFactory->select()
                        ->from('proofgroup_milestones', array('estimated_date', 'estimated_date_override_dt'))
                        ->join('project_milestones', 'project_milestones.id = proofgroup_milestones.project_milestone_id', array())
                        ->join('milestones', 'milestones.id = project_milestones.milestone_id', array('system_name'))
                        ->where("milestones.system_name = 'r1_proofs'")
                        ->where("project_milestones.project_id = ?", $row['ProjectID']);
                    if ($row['proof_by_board'])
                    {
                        $pgmSelect->where("proofgroup_milestones.board_number = ?", $row['board']);
                    }
                    else
                    {
                        $pgmSelect->where("proofgroup_milestones.subset_id = ?", $row['SubsetID']);
                    }

                    $pgmFound = array();
                    foreach ($dbCardFactory->query($pgmSelect)->fetchAll() as $pgmRow)
                    {
                        $pgmFound[$pgmRow['system_name']] = $pgmRow;
                    }

                    if (isset($pgmFound['r1_proofs']))
                    {
                        if (strtotime($pgmFound['r1_proofs']['estimated_date_override_dt']))
                        {
                            $r1DueDate = date('Y-m-d', strtotime($pgmFound['r1_proofs']['estimated_date_override_dt'])) . ' 00:00:00';
                        }
                        else if ($pgmFound['r1_proofs']['estimated_date'])
                        {
                            $r1DueDate = $pgmFound['r1_proofs']['estimated_date'] . ' 00:00:00';
                        }
                    }
                }

                $r1DueDateStamp = '';

                if(!empty($r1DueDate))
                {
                    $r1DueDateStamp = (strtotime($r1DueDate)) ? strtotime($r1DueDate) : '';
                }
                else if($r1DueDatePossibleUnformatted)
                {
                    $r1DueDate = $r1DueDatePossibleUnformatted;
                }

				if ($row['proof_by_board']) {
					$filesToPrinterDate = getFilesToPrinterDate($dbCardFactory, $row['ProjectID'], null, $row['board']);
				} else {
					$filesToPrinterDate = getFilesToPrinterDate($dbCardFactory, $row['ProjectID'], $row['SubsetID'], null);
				}

				$filesToPrinterStamp = (strtotime($filesToPrinterDate)) ? strtotime($filesToPrinterDate) : '';

                $xml .= "<ProofDueDates nextProofDueStr=\"" . API::xmlencode($r1DueDate) . "\" nextProofDueUts=\"" . API::xmlencode($r1DueDateStamp) . "\" printerStr=\"" . API::xmlencode($filesToPrinterDate) . "\" printerUts=\"" . API::xmlencode($filesToPrinterStamp) . "\" />";
			}

            if($includeImageTypes)
            {
                $xml .= "<SellSheetImage><![CDATA[".$row['sell_sheet_image']."]]></SellSheetImage>";
                $xml .= "<BoxImage><![CDATA[".$row['box_image']."]]></BoxImage>";
            }

		$xml .= "</image>";
	}

	$xml .= "</images>";
	return $xml;
}

function getFilesToPrinterDate($dbCardFactory, $projectId, $subsetId = null, $board = null) {
	$pgmSelect = $dbCardFactory->select()
	                           ->from('proofgroup_milestones', array('estimated_date', 'estimated_date_override_dt'))
	                           ->join('project_milestones', 'project_milestones.id = proofgroup_milestones.project_milestone_id', array())
	                           ->join('milestones', 'milestones.id = project_milestones.milestone_id', array('system_name'))
	                           ->where("milestones.system_name = 'files_print'")
	                           ->where("project_milestones.project_id = ?", $projectId);

	if ($board)
	{
		$pgmSelect->where("proofgroup_milestones.board_number = ?", $board);
	}
	else
	{
		$pgmSelect->where("proofgroup_milestones.subset_id = ?", $subsetId);
	}

	$pgmFound = array();
	$date = '';

	foreach ($dbCardFactory->query($pgmSelect)->fetchAll() as $pgmRow)
	{
		$pgmFound[$pgmRow['system_name']] = $pgmRow;
	}

	if (isset($pgmFound['files_print']))
	{
		if (strtotime($pgmFound['files_print']['estimated_date_override_dt']))
		{
			$date = date('Y-m-d', strtotime($pgmFound['files_print']['estimated_date_override_dt'])) . ' 00:00:00';
		}
		else if ($pgmFound['files_print']['estimated_date'])
		{
			$date = $pgmFound['files_print']['estimated_date'] . ' 00:00:00';
		}
	}

	return $date;
}