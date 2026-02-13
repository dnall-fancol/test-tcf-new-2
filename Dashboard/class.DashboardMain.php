<?php

if(!defined('PATH_APPLICATION_BASE'))
    require_once('../includes/config.inc.php');

require_once(PATH_APPLICATION_BASE.'includes\\class.CumulusAssetRecords.php');
require_once(PATH_APPLICATION_BASE.'includes\\class.ProofSets.php');
require_once(PATH_APPLICATION_BASE.'includes\\class.VariableTypes.php');
require_once(PATH_APPLICATION_BASE.'includes\\class.CardVariables.php');
require_once('class.IndividualProject.php');

class DashboardMain
{
    public $tableBody;
    public $subsetDivsBody;

    private function __construct($settingId = null) /* This class is no longer in use as an object */
    {
        /*
        if($settingId != null)
        {
            $projectsList = $this->getAllProjects(self::getUserSettings($settingId, 'projects'));
        }
        else
        {
            $projectsList = $this->getAllProjects();
        }

        $proofSetsToReview = self::getProofSetsToReview();

        while($projectRow = mysql_fetch_assoc($projectsList))
        {
            $builtProject = new IndividualProject($projectRow['id'], $proofSetsToReview);
            echo $this->buildProjectRow($builtProject);
        }
        */
    }

    public static function getUserSettings($settingId, $settingToGet)
    {
        $res = mysql_query("SELECT * FROM user_settings WHERE id='$settingId'");
        $obj = mysql_fetch_object($res);
        $projectsToShowArr = Array();

        if(is_object($obj))
        {
            $projectsToShowArr = json_decode($obj->projects_setting);
        }

        if($settingToGet == 'projects')
            return $projectsToShowArr;
    }

    private function getAllProjects($projectsToShowArr = null, $active = "active='1'")
    {
        $projectsToShowString = '';

        if($projectsToShowArr != null)
        {
            $arrLen = count($projectsToShowArr);
            $i = 1;
            foreach($projectsToShowArr as $projToShow)
            {
                $projectsToShowString .= "projects.id='$projToShow'";

                if($arrLen != $i)
                    $projectsToShowString .= ' OR ';

                $i++;
            }

            $active = '';
        }

        $projRes = mysql_query("SELECT
                                    projects.id
                                FROM
                                    projects
                                WHERE
                                    $active $projectsToShowString");

        return $projRes;
    }

    public function buildProjectRow($project)
    {
        $tableBody = '';
        //$spacer = (!empty($project->rexCoordinatorName) && !empty($project->toppsCoordinatorName)) ? "/" : '';

        if(self::checkSubjectListExists($project->projectId))
            $subjectListLink = "<td><a href='#' class='openSubjectReport' id='subject_{$project->projectId}' title='Get Subject List Report'>Sub List</a></td>";
        else
            $subjectListLink = "<td></td>";

        $tableBody .= "

                <tr id=\"project_{$project->projectId}_row_{$project->projectCode}\">
                    <td><a class=\"openProjectDetail tooltip\" href=\"#\" title=\"View more project details\">{$project->projectCode}</a></td>
                    <td>{$project->projectName}</td>
                    <td>{$project->numTotalCards}</td>
                    <td>{$project->numTotalPanelSides}</td>
                    <td>{$project->numApprovedCombined}</td>
                    <td>{$project->numComposedCombined}</td>";

                    if ($project->numOutForProofCombined > 0)
                        $tableBody .= "<td><a target='_blank' title='Open the proof review center' href=\"../ProofReviewCenter/selectProofSet.php?project={$project->projectCode}&side=Side&status=Status\">{$project->numOutForProofCombined}</a></td>";
                    else
                        $tableBody .= "<td>{$project->numOutForProofCombined}</td>";

                $tableBody .= "
                    <td><a href='#' class='openCumulus' id='cumulus_{$project->projectId}' title='Get Image Status'>{$project->numImagesCombined}</a></td>
                    <td>{$project->numImagesCombinedReceived}</td>
                    {$subjectListLink}
                    <td><a href=\"#send_message\" id=\"coordinator_{$project->rexCoordinatorId}_project_{$project->projectId}\" class=\"openMessageBox\" title=\"Email the Rex Coordinator\">{$project->rexCoordinatorName}</a></td>
                    <td><a href=\"#send_message\" id=\"coordinator_{$project->toppsCoordinatorId}_project_{$project->projectId}\" class=\"openMessageBox\" title=\"Email the Topps Coordinator\">{$project->toppsCoordinatorName}</a></td>
                </tr>

            ";

        return $tableBody;
    }

    public static function getVariableTypeNameFromId($variableTypeId)
    {
        $variableTypesTable = new VariableTypes();
        $variableType = $variableTypesTable->fetchById($variableTypeId);
        return $variableType['name'];
    }

    public static function disableCardVariable($cardVariableId)
    {
        @session_start();
        $userId = $_SESSION['Login']['UserID'];
        $cardVariablesTable = new CardVariables();

	    $insertData['reason_empty'] = "Disabled by user: {$userId}";
        $insertData['updated_by'] = $userId;
	    //do update
        $where = $cardVariablesTable->getAdapter()->quoteInto('id = ?', $cardVariableId);
        $cardVariablesTable->update($insertData, $where);

        return true;
    }

    public static function enableCardVariable($cardVariableId)
    {
        @session_start();
        $userId = $_SESSION['Login']['UserID'];
        $cardVariablesTable = new CardVariables();

	    $insertData['reason_empty'] = "";
        $insertData['updated_by'] = $userId;
	    //do update
        $where = $cardVariablesTable->getAdapter()->quoteInto('id = ?', $cardVariableId);
        $cardVariablesTable->update($insertData, $where);

        return true;
    }

    public static function getVariableTypeIdFromName($variableType)
    {

		$variableType = ucfirst(strtolower($variableType));

		$res = mysql_query("SELECT
								variable_types.id
							FROM
								variable_types
							WHERE
								variable_types.name='{$variableType}'
							LIMIT 1");

		if(mysql_num_rows($res) > 0)
		{
			$obj = mysql_fetch_object($res);

			if(is_object($obj))
			{
				return $obj->id;
			}
		}
	}

    public static function getCardVariables($cardInfoString, $variableType = null)
    {
		$cardPanelId = self::getCardPanelIdFromString($cardInfoString);
		$variableTypeId = self::getVariableTypeIdFromName($variableType);

        $res = mysql_query("SELECT
								card_variables.id,
								subset_variables.name,
								card_variables.reason_empty
							FROM
								card_variables
							INNER JOIN
								subset_variables ON card_variables.subset_variable_id = subset_variables.id
							INNER JOIN
								variable_types ON subset_variables.variable_type = variable_types.id
							WHERE
								card_variables.card_panel_id='{$cardPanelId}'
								AND
								subset_variables.source_table=''
								AND
								variable_types.id='{$variableTypeId}'");

		$i = 0;
		$cardVariables = Array();

		while($row = mysql_fetch_assoc($res))
		{
			$cardVariables[$i]['id'] = $row['id'];
			$cardVariables[$i]['name'] = $row['name'];

			if($row['reason_empty'] == '')
				$cardVariables[$i]['status'] = 'enabled';
			else
				$cardVariables[$i]['status'] = 'disabled';

			$i++;
		}

        echo json_encode($cardVariables);

        return true;
    }

    public static function getCardPanelIdFromString($string)
    {
		$stringArr = explode("-", $string);
		$cardId = $stringArr[0];
		$panelCodeChar = $stringArr[1];

		$res = mysql_query("SELECT
								card_panels.id
							FROM
								cards
							INNER JOIN
								card_panels ON cards.id = card_panels.card_id
							INNER JOIN
								subset_panels ON card_panels.subset_panel_id = subset_panels.id
							WHERE
								cards.id='{$cardId}'
								AND
								subset_panels.panel_code='{$panelCodeChar}'");

		if(mysql_num_rows($res) > 0)
		{
			$obj = mysql_fetch_object($res);
			if(is_object($obj))
			{
				$cardPanelId = $obj->id;
			}
			else
			{
				$cardPanelId = 0;
			}
		}
		else
		{
			$cardPanelId = 0;
		}

		return $cardPanelId;
	}

    public static function checkSubjectListExists($projectId)
    {
        $res2 = mysql_query("SELECT
                                     subject_lists.file_name
                                FROM
                                     subject_lists
                                WHERE
                                     subject_lists.project_id='$projectId'
                                ORDER BY
                                     subject_lists.id DESC");

        if(mysql_num_rows($res2) > 0)
            return true;
        else
            return false;
    }

    public static function getProofSetsToReview($projectCode = null)
    {
        $cars = new CumulusAssetRecords('cumulus_mirror_topps_proofs');
        $proofSets = new ProofSets();
        $proofSetsToReview = array();
		//get all asset records that have been published, but not yet reviewed
		$reviewedColumnName = $cars->getColumnName('Reviewed');

		if($projectCode)
		{
			$selectToReview = $cars->select()
								   ->where($cars->getColumnName('Published'))
								   ->where("NOT $reviewedColumnName OR $reviewedColumnName IS NULL")
								   ->where('' . $cars->getColumnName('Topps Project Name') . ' = ?', $projectCode);
		}
        else
		{
			$selectToReview = $cars->select()
	        					   ->where($cars->getColumnName('Published'))
	        					   ->where("NOT $reviewedColumnName OR $reviewedColumnName IS NULL");
		}

        $carsToReview = $cars->fetchAll($selectToReview);

        //loop through and make sure we have a proof set created for each one, otherwise skip
        foreach ($carsToReview as $car)
        {
        	//attempt to get proofset
        	$proofSet = $proofSets->fetchById($car->RECORD_ID);

        	//if proof set found, add it to array to be displayed
        	if ($proofSet)
        	{
        		$proofSetsToReview[$proofSet->file_name] = $proofSet->toArray();
        	}
        }

        return $proofSetsToReview;
    }

    public static function getSubsetsData($projectId)
    {
        return mysql_query("   SELECT
                                    subsets.id,
                                    COUNT(DISTINCT cards.id) AS countCards,
                                    COUNT(DISTINCT card_panels.id) AS countPanels,
                                    COUNT(DISTINCT card_images.id) AS countImages,
                                    basic_card_types.name AS subsetTypeName
                               FROM components
                               INNER JOIN subsets ON components.id = subsets.component_id
                               INNER JOIN cards ON subsets.id = cards.subset_id
                               INNER JOIN card_panels ON cards.id = card_panels.card_id
                               LEFT JOIN card_images ON card_panels.id = card_images.card_panel_id
                               LEFT JOIN basic_card_types ON subsets.card_type = basic_card_types.id
                               WHERE
                                    components.project_id={$projectId}
                                    AND cards.active=1
                                    AND cards.do_not_compose=''
                               GROUP BY subsets.id");
    }

    public static function getSubsetsDataBySubset($subsetId)
    {
        return mysql_query("   SELECT
                                    COUNT(DISTINCT cards.id) AS countCards,
                                    COUNT(DISTINCT card_panels.id) AS countPanels,
                                    COUNT(DISTINCT card_images.id) AS countImages
                               FROM subsets
                               INNER JOIN cards ON subsets.id = cards.subset_id
                               INNER JOIN card_panels ON cards.id = card_panels.card_id
                               LEFT JOIN card_images ON card_panels.id = card_images.card_panel_id
                               WHERE
                                   subsets.id={$subsetId}
                                   AND cards.active=1
                                   AND cards.do_not_compose=''
                               GROUP BY subsets.id");
    }

    public function getTotalImagesReceived($subsetId, $return_num = false)
    {
        $query = "SELECT DISTINCT
                    card_images.id
                  FROM subsets
                  INNER JOIN cards ON subsets.id = cards.subset_id
                  INNER JOIN card_panels ON cards.id = card_panels.card_id
                  INNER JOIN card_images ON card_panels.id = card_images.card_panel_id
                  WHERE subsets.id ='{$subsetId}' AND cards.active='1' AND card_images.image_received IS NOT NULL
				  GROUP BY card_images.id";

        $res = mysql_query($query);
        if($return_num) {
            return mysql_num_rows($res);
        } else {
            return $res;
        }
    }

    public static function getTotalImagesReceived_($subsetId)
    {
        $res = mysql_query("SELECT
                            card_images.id
                          FROM subsets
                          INNER JOIN cards ON subsets.id = cards.subset_id
                          INNER JOIN card_panels ON cards.id = card_panels.card_id
                          INNER JOIN card_images ON card_panels.id = card_images.card_panel_id
                          WHERE
                              subsets.id={$subsetId}
                              AND cards.active=1
                              AND cards.do_not_compose=''
                              AND card_images.image_received IS NOT NULL");

        return mysql_num_rows($res);
    }

    public static function getCards($subsetId)
    {
        $resCard = mysql_query("SELECT
                                    cards.topps_card_id,
									cards.id
                                FROM cards
                                WHERE subset_id={$subsetId} AND cards.active=1");

        return $resCard;
    }

    public static function getSubsetsList($projectId)
    {
        $resSub = mysql_query("SELECT
                                    subsets.id
                                FROM
                                    projects
                                INNER JOIN
                                    components ON projects.id = components.project_id
                                INNER JOIN
                                    subsets ON components.id = subsets.component_id
                                WHERE
                                    projects.id='$projectId'");


        return $resSub;
    }

    public static function getCardSubjectsList($subsetId, $groupBy = '')
    {
        $res = mysql_query("    SELECT
                                    subset_panels.panel_code,
                                    cards.topps_card_id,
                                    cards.id AS cardId,
                                    card_subjects.card_number,
                                    card_subjects.plate_number,
                                    card_subjects.subject_number,
                                    card_subjects.first_name,
                                    card_subjects.last_name,
                                    card_subjects.team,
                                    card_subjects.position,
                                    card_subjects.card_title,
                                    card_subjects.legal,
                                    card_subjects.id AS cardSubjectId,
                                    basic_card_types.name AS cardTypeName,
                                    basic_card_types.back_required AS cardTypeBackRequired,
                                    basic_card_types.front_required AS cardTypeFrontRequired
                                FROM
                                    subsets
                                INNER JOIN
                                    subset_panels ON subsets.id = subset_panels.subset_id
                                INNER JOIN
                                    card_panels ON subset_panels.id = card_panels.subset_panel_id
                                INNER JOIN
                                    cards ON card_panels.card_id = cards.id
                                LEFT JOIN
                                    card_subjects ON card_panels.id = card_subjects.card_panel_id
                                LEFT JOIN
                                    basic_card_types ON subsets.card_type = basic_card_types.id
                                WHERE
                                    subset_panels.subset_id='$subsetId' AND cards.active='1'
                                $groupBy
                                ORDER BY
                                    cards.topps_card_id");


        return $res;
    }

    public static function getProjectFromSubset($subsetId, $getAsArr = null)
    {
        $res2 = mysql_query("SELECT
                                    projects.code,
									projects.id,
									projects.name
                                FROM
                                    subsets
                                INNER JOIN
                                    components ON subsets.component_id = components.id
                                INNER JOIN
                                    projects ON components.project_id = projects.id
                                WHERE
                                    subsets.id='$subsetId'");

        $arr = mysql_fetch_assoc($res2);

		if($getAsArr)
		{
			return $arr;
		}
		else
		{
			return $arr['code'];
		}

    }

    public static function getProofSetInfo($toppsCardId, $projectCode, $extraCode = '')
    {
        $query = "SELECT
                      DISTINCT
                       proof_set_pages.status,
                       proof_set_pages.topps_card_id,
                       proof_set_pages.card_panel_side,
                       proof_set_pages.card_panel_code
                  FROM
                       proof_set_pages
                  INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                  WHERE
                       proof_set_pages.topps_card_id ='{$toppsCardId}'
                       AND proof_set_pages.project_code='{$projectCode}'
                       AND proof_set_pages.is_blank='0'
					   AND proof_sets.date_published!='0000-00-00 00:00:00'
					   AND proof_sets.licensor_num='0'
                  $extraCode";
        return mysql_query($query);
    }

    public static function getProofSetInfo_new($toppsCardId, $projectCode, $extraCode = '')
    {
        $query = "SELECT
                       proof_set_pages.status,
                       proof_set_pages.topps_card_id,
                       proof_set_pages.card_panel_side,
                       proof_set_pages.card_panel_code
                  FROM
                       proof_set_pages
                  INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                  WHERE
                       proof_set_pages.topps_card_id ='{$toppsCardId}'
                       AND proof_set_pages.project_code='{$projectCode}'
                       AND proof_set_pages.is_blank='0'
					   AND proof_sets.date_published!='0000-00-00 00:00:00'
					   AND proof_sets.licensor_num='0'
                  $extraCode";
        return mysql_query($query);
    }

    public static function checkIfCardInAProof($toppsCardId, $projectCode, $panelCode = '', $panelSide = '')
    {
        $extraCode = '';

        if($panelCode != '')
            $extraCode .= " AND proof_set_pages.card_panel_code='$panelCode' ";

        if($panelSide != '')
            $extraCode .= " AND proof_set_pages.card_panel_side='$panelSide' ";

        $query = "SELECT
                       proof_set_pages.id
                  FROM
                       proof_set_pages
                  INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                  WHERE
                       proof_set_pages.topps_card_id ='{$toppsCardId}'
                       AND proof_set_pages.project_code='{$projectCode}'
                       AND proof_set_pages.is_blank='0'
 				  AND
					proof_sets.date_published!='0000-00-00 00:00:00'
			      AND proof_sets.licensor_num='0'
                  $extraCode
                  LIMIT 1";

        $res = mysql_query($query);

        if(mysql_num_rows($res) > 0)
            return true;
        else
            return false;
    }

    public static function getSpecificUserInfo($id, $specificInfoColumn)
    {
        $res = mysql_query("SELECT * FROM users WHERE id='{$id}'");
        $obj = mysql_fetch_object($res);

        if(is_object($obj))
        {
            if($specificInfoColumn == 'Full Name')
            {
                return $obj->first_name . " " . $obj->last_name;
            }
            else
            {
                return $obj->$specificInfoColumn;
            }
        }
        else
        {
            return "";
        }
    }

    public static function getProofSetInfoId($toppsCardId, $proofSetId, $extraCode = '')
    {
        $query = "SELECT
                       proof_set_pages.status,
                       proof_set_pages.topps_card_id,
                       proof_set_pages.card_panel_side,
                       proof_set_pages.card_panel_code
                  FROM
                       proof_set_pages
				  INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                  WHERE
                       proof_set_pages.topps_card_id ='{$toppsCardId}'
                       AND proof_set_pages.proof_set_id='{$proofSetId}'
                       AND proof_set_pages.is_blank='0'
                       AND proof_sets.date_published!='0000-00-00 00:00:00'
                       AND proof_sets.licensor_num='0'
                  $extraCode";

        return mysql_query($query);
    }

    public static function checkIfPendingContent($toppsCardId, $subsetId, $panelCode = null, $panelSide = null)
    {
       $cardsClass = new Cards();
       $subsetPanelsClass = new SubsetPanels();
	   $cardPanelClass = new CardPanels();
	   $cardImagesClass = new CardImages();

       $cardId = $cardsClass->fetchByToppsIdAndSubset($toppsCardId, $subsetId);

	   $cardPanels = $cardPanelClass->fetchByCardId($cardId['id']);

	   foreach($cardPanels as $cardPanel)
	   {
	       $subsetPanelDetail = $subsetPanelsClass->fetchById($cardPanel->subset_panel_id);
           $currentPanelCode = $subsetPanelDetail['panel_code'];

           if($panelCode != null)
           {
                if($currentPanelCode != $panelCode)
                    continue;
           }

           if($panelSide != null)
           		$cardImages = $cardImagesClass->fetchByPanelIdAndSide($cardPanel->id, $panelSide);
           else
           		$cardImages = $cardImagesClass->fetchByPanelId($cardPanel->id);

		   foreach($cardImages as $cardImage)
		   {
		   	   if($cardImage["image_received"] == '')
	           		return true; // missing an image
		   }
        }

        return false;
    }

    public static function getNumberOfRevisionCard($toppsCardId, $projectCode, $side, $panelCode, $getSpecificLocationOfSet = null)
    {
        $query = "SELECT proof_set_pages.id
                  FROM proof_set_pages
                  INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                  WHERE
                        proof_set_pages.topps_card_id ='{$toppsCardId}'
						AND proof_set_pages.project_code='{$projectCode}'
						AND proof_set_pages.card_panel_code='$panelCode'
						AND proof_set_pages.is_blank='0'
						AND proof_set_pages.card_panel_side='$side'
						AND proof_sets.date_published!='0000-00-00 00:00:00'
						AND proof_sets.licensor_num='0'
                  ORDER BY
                       proof_set_pages.id ASC";

        $res = mysql_query($query);

        if($getSpecificLocationOfSet == null)
        {
            return mysql_num_rows($res);
        }
        else
        {
            $i = 1;
            while($row = mysql_fetch_assoc($res))
            {
                if($getSpecificLocationOfSet == $row['id'])
                {
                    return $i;
                }

                $i++;
            }

            return 0;
        }
    }
}

if(isset($_REQUEST['disableCardVariable']))
    DashboardMain::disableCardVariable($_REQUEST['cardVariableId']);
else if(isset($_REQUEST['enableCardVariable']))
    DashboardMain::enableCardVariable($_REQUEST['cardVariableId']);
else if(isset($_REQUEST['getCardVariables']))
    DashboardMain::getCardVariables($_REQUEST['cardInfoString'], $_REQUEST['variableType']);

?>