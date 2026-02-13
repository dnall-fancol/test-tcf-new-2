<?php
require_once('../login/loginChecker.php');
require_once('../includes/config.inc.php');
require_once('../includes/class.CumulusAssetRecords.php');
require_once('../includes/class.ProofSets.php');
require_once('class.DashboardMain.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CardVariables.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.ImageCropData.php');
require_once('../includes/class.ProofSetPageAnnotations.php');
require_once('../includes/class.Licensor.php');
require_once('ImageBillingHelper.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../ProofReviewCenter/class.MiscProof.php');

class DashboardPageHistory
{
    public $subsetDivsBody;
    public $panelCode;
    public $panelSide;
    public $project;
	public $card;
    public $proofSetsForCardInfo = array();
    public $CPSDatesLog = Array();
	public $cardPanelsTable;
	public $cardImagesTable;
	public $cardSubjectsTable;
	public $subsetPanelsTable;
	public $projectsTable;
	public $framesArr = Array();
	public $imagesArr = Array();
	public $cardPanel;
	public $textRes = Array();
	public $cardImageArr = Array();
	public $carsNew;
	public $subjectsArr = Array();
    public $licensor_images = Array();
    public $unpublished_proofs = Array();
    public $cps;

    public function __construct($card, $panelCode, $panelSide)
    {
		$this->cardPanelsTable = new CardPanels();
        $this->cardImagesTable = new CardImages();
        $this->cardSubjectsTable = new CardSubjects();
        $this->subsetPanelsTable = new SubsetPanels();
		$this->projectsTable = new Projects();
		$this->carsNew = new CumulusAssetRecords('cumulus_mirror_topps_production');

	    $this->card = $card;
        $this->panelCode = $panelCode;
        $this->panelSide = $panelSide;

        if($this->panelSide == 'FR')
            $this->panelSide = 'F';

        if($this->panelSide == 'BK')
            $this->panelSide = 'B';

        $this->project = DashboardMain::getProjectFromSubset($this->card['subset_id'], true);

        $res_pan = mysql_query("SELECT cp.id
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                WHERE
                                    ca.id={$card['id']}
                                    AND sp.panel_code='{$panelCode}'");

        $cp = mysql_fetch_assoc($res_pan);

        $this->cps = CardPanelSide::get_card_panel_side($cp['id'], $this->panelSide);
        $this->cps->get_all_cps_proof_pages_and_sets();

        if($this->cps->composed)
            $this->getProofSetsForCard($this->card['topps_card_id'], $this->panelCode, $this->panelSide);

        $this->buildPageHistoryLog();
    }

    private function getProofSetsForCard($toppsCardId, $panelCode, $panelSide)
    {
        $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['productionStatus'] = $this->checkStatus();

        foreach($this->cps->all_proof_set_pages as $cps_psp)
        {
			$this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['id'] = $cps_psp['proof_set']->id;
            $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['datePublished'] = date("m/d/Y", strtotime($cps_psp['proof_set']->date_published));

            $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['proofSetName'] = $cps_psp['proof_set']->file_name;
            $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['cps_version'] = $cps_psp['version'];

            if($cps_psp['status'] == 'R')
                $status = "<a href='../ProofReviewCenter/getProofSetAnnotations.php?id={$cps_psp['proof_set']->id}' target='_blank' title='View Proof Review'>Rejected</a>";
            else {
                if($cps_psp['status'] == 'A')
                    $status = 'Approved';
                else if($cps_psp['status'] == 'P')
                    $status = 'Pending';
            }

            if($cps_psp['proof_set']->date_published == '0000-00-00 00:00:00') {
                $status = '';
                $proofStatus = 'Unpublished';
            } else if($cps_psp['proof_set']->date_checked_in == '0000-00-00 00:00:00') {
                $status = '';
                $proofStatus = 'Out for proof';
            } else {
                $proofStatus = 'Returned';
            }

            if(!empty($cps_psp['proof_set']->licensor_num))
                $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['approvalStatus'] = '';
            else
                $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['approvalStatus'] = $status;

            $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['proofStatus'] = $proofStatus;

            if($cps_psp['proof_set']->date_checked_in != '0000-00-00 00:00:00') {
                if($cps_psp['proof_set']->checked_in_by != 0) {
                    $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['returnedBy'] = DashboardMain::getSpecificUserInfo($cps_psp['proof_set']->checked_in_by, "Full Name");
                } else {
                    $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['returnedBy'] = DashboardMain::getSpecificUserInfo($cps_psp['updated_by'], "Full Name");
                }
            } else {
                $this->proofSetsForCardInfo["{$toppsCardId}_{$panelCode}_{$panelSide}"]['proofInfo'][$cps_psp['proof_set']->id]['returnedBy'] = '';
            }
        }
    }

    private function checkStatus()
    {
        if($this->cps->status == 'NP')
        {
            if(DashboardMain::checkIfPendingContent($this->card['topps_card_id'], $this->card['subset_id']))
                return 'Pending Content';
            else
                return 'Pending Composition';
        }
        else
        {
            return $this->cps->status_str;
        }
    }

    public function buildPageHistoryLog()
    {
        $this->getProofStatusActionDates();
        $this->getProofDownloadedDates();
        $this->getAnnotationAddressedDates();
        $this->getAnnotationAddedDates();

        $this->getAddedToProjectDates();
		$this->getText();
		$this->getImageSummary();
		$this->getSubjectsOnPanel();
		$this->getDeactivationDates();
        $this->get_licensor_images();
        $this->get_unpublished_proofs();

        krsort($this->CPSDatesLog);
    }

    public function get_unpublished_proofs() {
        $query = "SELECT
                       users.username,
					   proof_sets.file_name,
					   proof_sets.proof_set_log,
					   proof_sets.dt_updated
                  FROM proof_set_pages
                  INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                  LEFT JOIN users ON proof_sets.updated_by = users.id
                  WHERE proof_set_pages.topps_card_id ='{$this->card['topps_card_id']}'
                  AND proof_set_pages.project_code='{$this->project['code']}'
                  AND proof_set_pages.card_panel_code='{$this->panelCode}'
                  AND proof_set_pages.card_panel_side='{$this->panelSide}'
                  AND proof_set_pages.is_blank='0'
                  AND proof_sets.date_published='0000-00-00 00:00:00'
                  ORDER BY proof_sets.id DESC";

        $res = mysql_query($query);
        $proofs = array();
        while ($row = mysql_fetch_assoc($res)) {
            $row['date'] = date("m-d-y", strtotime($row['dt_updated']));
            $proofs[] = $row;
        }
        $this->unpublished_proofs = $proofs;
    }

	private function getSubjectsOnPanel()
    {
        $res = mysql_query("SELECT
                                cs.*,
                                su.name AS subset_name
                            FROM card_subjects cs
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            INNER JOIN subsets su ON sp.subset_id = su.id
                            WHERE
                                cs.card_panel_id='{$this->cardPanel['id']}'");

        while($row = mysql_fetch_assoc($res))
        {
            $this->subjectsArr[] = $row;
        }
    }

	public function getImageSummary()
    {
	   $CardImageArray = Array();
	   $subsetPanelDetail = $this->subsetPanelsTable->fetchById($this->cardPanel->subset_panel_id);
       $cardImages = $this->cardImagesTable->fetchByPanelIdAndSide($this->cardPanel['id'], $this->panelSide);
	   $defaultOrientation = $this->cardPanel['orientation'];
       $i = 0;

	   foreach($cardImages as $cardImage)
	   {
			$CardImageArray[$i]['cropster'] = '';
			$CardImageArray[$i]['status'] = '';
			$CardImageArray[$i]['position'] = '';
            $CardImageArray[$i]['subject'] = '';
            $CardImageArray[$i]['date_received'] = '';
            $imgVal = (!empty($cardImage['pickup_image'])) ? $cardImage['pickup_image'] : $cardImage['image_name'];

			if($cardImage["image_received"] != '' && !is_null($cardImage["image_received"])
				&& $cardImage["image_received"] != '0000-00-00 00:00:00')
            {
                $image_events = ImageBillingHelper::get_all_image_details_by_image($cardImage['image_name']);

                foreach($image_events as $img_event) {
                    $action_com = (!empty($img_event['action_comment'])) ? " {$img_event['action_comment']}" : '';
                    $usr_res = mysql_query("SELECT id FROM users WHERE username='{$img_event['username']}'");
                    $usr_r = mysql_fetch_assoc($usr_res);
                    $img_event['date_raw'] = preg_replace("/(\d{1,2} (AM|PM))/", rand(0,60), $img_event['date_raw']);

                    if(empty($img_event['pickup_image_name'])) {
                        $img_event['pickup_image_name'] = 'Check cumulus';
                    }

                    $this->CPSDatesLog[$img_event['date_raw']] = array("type" => $img_event['action'], "value" => "{$img_event['pickup_image_name']}{$action_com}", "user" => "{$usr_r['id']}");
                }

                if(empty($cardImage['pickup_image']))
                {
                    $this->imagesArr[$cardImage['id']]['loc'] = "https://toppscardfactory.rex3.com/api/getCropsterImage.php?imageName={$imgVal}";
                }
                else
                {
                    $cardImage['pickup_image'] = str_replace("*", '', trim($cardImage['pickup_image']));

                    if (strstr($cardImage['pickup_image'], '_') === false)
                    {
                        $cardImage['pickup_image'] = $this->project['code'] . '_' . $cardImage['pickup_image'];
                    }

                    if (strlen($cardImage['pickup_image']) == 13)
                    {
                        $cardImage['pickup_image'] = substr($cardImage['pickup_image'], 0, 11) . 'A' . substr($cardImage['pickup_image'], 11, 2);
                    }

                    $this->imagesArr[$cardImage['id']]['loc'] = "https://toppscardfactory.rex3.com/api/getCropsterImage.php?imageName={$cardImage['pickup_image']}";
                }

                $this->imagesArr[$cardImage['id']]['disp'] = $imgVal;

				$CardImageArray[$i]['status'] = "Received";
                $CardImageArray[$i]['date_received'] = date("m-d-Y", strtotime($cardImage["image_received"]));

                if($this->panelSide == 'F') {
                    if($defaultOrientation == 'V')
                        $currentFrame = $subsetPanelDetail['default_frame_front_vertical'];
                    else
                        $currentFrame = $subsetPanelDetail['default_frame_front_horizontal'];
                } else {
                    if($defaultOrientation == 'V')
                        $currentFrame = $subsetPanelDetail['default_frame_back_vertical'];
                    else
                        $currentFrame = $subsetPanelDetail['default_frame_back_horizontal'];
                }

                if($cardImage["hide_from_cropster"] != '1')
                {
                    // if both the image is received and cropster has not yet edited it, check if frame ready
                    if($cardImage["cropster_data"] == '' || is_null($cardImage["cropster_data"]))
                    {
                        if(!empty($currentFrame))
                        {
                            if($this->checkIfCropsterFrameExists($currentFrame)) {
                                if($this->verifyIfPickupCopied($cardImage)) {
                                    $CardImageArray[$i]['cropster'] = "Ready";
                                } else {
                                    $CardImageArray[$i]['cropster'] = "Pickup not copied";
                                }
                            } else {
                                $CardImageArray[$i]['cropster'] = "Cannot find specified frame";
                            }
                        } else {
                            $CardImageArray[$i]['cropster'] = "No frame setup";
                        }
                    }
                    else
                    {
                        if($CardImageArray[$i]['cropster'] != 'Ready')
                        {
                            $CardImageArray[$i]['cropster'] = "Cropped";
                        }
                    }
                }
			}
			else
            {
				if($CardImageArray[$i]['cropster'] != 'Ready' && $CardImageArray[$i]['cropster'] != 'Cropped')
				{
					$CardImageArray[$i]['cropster'] = "No Image Found";
				}
				$CardImageArray[$i]['status'] = "Not Received";
			}

		    if($CardImageArray[$i]['cropster'] == '')
			{
				$CardImageArray[$i]['cropster'] = "No Image Needed";
			}

			if($cardImage["hide_from_cropster"] == '1') { $CardImageArray[$i]['cropster'] = "Hidden From Cropster"; }

            if(!empty($cardImage['cropster_dt'])) {
                $dt_cropster_dt = substr(trim($cardImage['cropster_dt']), 0, -2) . rand(0,60);
                $this->CPSDatesLog[$dt_cropster_dt] = array("type" => 'Cropster Data', "value" => "Received", "user" => "{$cardImage['cropster_user_id']}");
                /*$cropData = new ImageCropData($cardImage['image_name']);
                foreach($cropData->cropData as $cropDataEntry) {
                    $this->CPSDatesLog[$dt_cropster_dt] = array(
                        "type" => 'Cropster Data',
                        "value" => $cropDataEntry['comments'],
                        "user" => $cropDataEntry['user']);
                }*/
            }

            $cropster_ready = array_shift($this->cardImagesTable->getCropsterImagesByProjectForDash($this->project['id'], null, null, $cardImage['id']));
            if($cropster_ready) {
                $CardImageArray[$i]['cropster'] = "Ready";
            }

			$CardImageArray[$i]['position'] = $cardImage["image_position"];
            $CardImageArray[$i]['subject'] = $cardImage["card_subject_number"] ;
			$i++;
        }
		$this->cardImageArr = $CardImageArray;
	}

	public function verifyIfPickupCopied($cardImage)
	{
		$cardImage['pickup_image'] = trim($cardImage['pickup_image']);
		if(!empty($cardImage['pickup_image']))
		{
			$assetName = $this->project['code'] . '_' . $this->card['topps_card_id'] . $this->panelCode
					   . $cardImage['card_panel_side'] . $cardImage['image_position'];

			if (strlen($assetName) == 13)
			{
				$assetName = substr($assetName, 0, 11) . 'A' . substr($assetName, 11, 2);
			}

			$cumulusAssetSelect = $this->carsNew->select()
									      ->where($this->carsNew->getColumnName('NameNoExt') . ' = ?', $assetName);
			$cumulusAsset = $this->carsNew->fetchRow($cumulusAssetSelect);

			if($cumulusAsset)
			{
				// if the pickup has been copied return true
				return true;
			}
			else
			{
				// if the pickup has not been copied return false
				return false;
			}
		}
		return true;
	}

	public function checkIfCropsterFrameExists($frameName)
	{
		// check to see if we have a frame for the card image
		$frameLocation = "../CropsterFrames/{$this->project['code']}/{$frameName}";

		if (file_exists($frameLocation))
		    return true;
		else
		    return false;
	}

    public function getAddedToProjectDates()
    {
        $subsetPanel = $this->subsetPanelsTable->fetchByCodeAndSubset($this->panelCode, $this->card['subset_id']);
        $this->cardPanel = $this->cardPanelsTable->fetchByCardIdAndSubPanelId($this->card['id'], $subsetPanel['id']);
        $cardSubject = $this->cardSubjectsTable->fetchByPanelSubjectPlate($this->cardPanel['id'], 1, 1);

		$this->getFramesFromSubsetPanel($subsetPanel);

        if(!is_null($cardSubject['date_added']) && $cardSubject['date_added'] != '' && $cardSubject['date_added'] != '0000-00-00 00:00:00')
            $this->CPSDatesLog[$cardSubject['date_added']] = array("type" => "Added To Project", "user" => "{$cardSubject['updated_by']}");
    }

	public function getFramesFromSubsetPanel(&$subsetPanel)
	{
		if($this->panelSide == 'F')
		{
			if(!empty($subsetPanel['default_frame_front_vertical']) && $this->cardPanel['orientation'] == 'V') {
                $file = "../CropsterFrames/{$this->project['code']}/{$subsetPanel['default_frame_front_vertical']}";
                if(file_exists($file)) {
                    $this->framesArr['default_frame_front_vertical'] = $file;
                }
            }

			if(!empty($subsetPanel['default_frame_front_horizontal'])
				&& ($this->cardPanel['orientation'] == 'H'  || $this->cardPanel['orientation'] == 'L'  || $this->cardPanel['orientation'] == 'R')) {
                $file = "../CropsterFrames/{$this->project['code']}/{$subsetPanel['default_frame_front_horizontal']}";
                if(file_exists($file)) {
                    $this->framesArr['default_frame_front_horizontal'] = $file;
                }
            }
		}
		else if($this->panelSide == 'B')
		{
			if(!empty($subsetPanel['default_frame_back_vertical']) && $this->cardPanel['orientation'] == 'V') {
                $file = "../CropsterFrames/{$this->project['code']}/{$subsetPanel['default_frame_back_vertical']}";
                if(file_exists($file)) {
                    $this->framesArr['default_frame_back_vertical'] = $file;
                }
            }

			if(!empty($subsetPanel['default_frame_back_horizontal'])
				&& ($this->cardPanel['orientation'] == 'H'  || $this->cardPanel['orientation'] == 'L'  || $this->cardPanel['orientation'] == 'R')) {
                $file = "../CropsterFrames/{$this->project['code']}/{$subsetPanel['default_frame_back_horizontal']}";
                if(file_exists($file)) {
                    $this->framesArr['default_frame_back_horizontal'] = $file;
                }
            }
		}
	}

    public function get_licensor_images()
    {
        if ($this->cps && $this->cps->latest_proof_set_page) {
            $licO = new Licensor($this->project['code'], $this->card['topps_card_id'], $this->panelCode, ($this->panelSide === 'F') ? 'FR' : 'BK');
            $this->licensor_images[] = $licO->proxyHttp(false);
        }
    }

	public function getText()
	{
		$textRes = mysql_query("SELECT
										data_repository.variable_value,
										data_repository.note,
										variable_types.name,
										data_repository.data_format,
										data_repository.dt_updated
									FROM
										data_repository
									INNER JOIN
										card_variables ON data_repository.card_variable_id = card_variables.id
													   AND card_variables.card_panel_id = '{$this->cardPanel['id']}'
									LEFT JOIN
										variable_types ON data_repository.variable_type_id = variable_types.id
										AND
											(variable_types.name='Text'
											OR
											variable_types.name='Stats'
											OR
											variable_types.name='Vitals')
									WHERE
										data_repository.project_id='{$this->project['id']}'
									   AND data_repository.topps_card_id='{$this->card['topps_card_id']}'
									   AND data_repository.variable_value!=''");

        if(count($textRes) == 0) {
            $textRes = mysql_query("SELECT
										data_repository.variable_value,
										data_repository.note,
										data_repository.data_format,
										data_repository.dt_updated
									FROM
										data_repository
									WHERE
										data_repository.project_id='{$this->project['id']}'
									   AND data_repository.topps_card_id='{$this->card['topps_card_id']}'
									   AND data_repository.variable_value!=''");

            $text_not_setup = true;
        } else {
            $text_not_setup = false;
        }

        while($textRow = mysql_fetch_assoc($textRes)) {
            if($text_not_setup) {
                $textRow['text_not_setup'] = true;
            } else {
                $textRow['text_not_setup'] = false;
            }

            $this->textRes[] = $textRow;
        }
	}

    public function getProofDownloadedDates()
    {
        $res = mysql_query("SELECT
                                proof_sets.date_checked_out,
                                proof_sets.date_checked_in,
                                proof_sets.date_published,
                                proof_sets.licensor_num,
                                proof_sets.checked_in_by,
                                proof_sets.checked_out_by,
                                proof_sets.id,
                                proof_sets.file_name
                            FROM proof_sets
                            INNER JOIN proof_set_pages ON proof_sets.id = proof_set_pages.proof_set_id
                            WHERE
                                proof_set_pages.project_code='{$this->project['code']}'
                              AND proof_set_pages.topps_card_id='{$this->card['topps_card_id']}'
                              AND proof_set_pages.card_panel_side='{$this->panelSide}'
                              AND proof_set_pages.card_panel_code='{$this->panelCode}'
                              AND proof_set_pages.is_blank='0'
                              AND proof_sets.date_published!='0000-00-00 00:00:00'
							  AND NOT (proof_sets.date_checked_in='0000-00-00 00:00:00' AND proof_sets.closed='1')
							GROUP BY proof_sets.id");

        while($row = mysql_fetch_assoc($res))
        {
            if($row['licensor_num'] != '0') {
                continue; // dont show licensors
                $checked_out_str = "Licensor checked out";
                $published_str = "Licensor proofset sent to sports";
                $checked_in_str = "Licensor proof returned";
            } else {
                $checked_out_str = "Proof Checked Out";
                $published_str = "Proof Published";
                $checked_in_str = "Proof Checked In";
            }

            $link = '';

            if($row['date_checked_in'] == '0000-00-00 00:00:00')
                $link = "<a href='../ProofReviewCenter/proofReviewCenter.php?id={$row['id']}'>{$row['file_name']}</a>";
            else
                $link = "<a href='../ProofReviewCenter/getProofSetAnnotations.php?id={$row['id']}'>{$row['file_name']}</a>";

            if($row['date_checked_out'] != '0000-00-00 00:00:00')
                $this->CPSDatesLog[$row['date_checked_out']] = array("type" => $checked_out_str, "user" => $row['checked_out_by'], 'value' => $link);

            if($row['date_published'] != '0000-00-00 00:00:00')
                $this->CPSDatesLog[$row['date_published']] = array("type" => $published_str, 'value' => $link);

            if($row['date_checked_in'] != '0000-00-00 00:00:00')
                $this->CPSDatesLog[$row['date_checked_in']] = array("type" => $checked_in_str, "user" => $row['checked_in_by'], 'value' => $link);

        }
    }

	public function getDeactivationDates() {

		//if(!$this->card['active'] && $this->card['deactivation_date'] != '0000-00-00 00:00:00')
        //        $this->CPSDatesLog[$this->card['deactivation_date']] = array("type" => "Card Deactivated");
    }

    public function getProofStatusActionDates()
    {
        $res = mysql_query("SELECT
                                proof_set_pages.status,
                                proof_set_pages.dt_updated,
                                proof_set_pages.updated_by,
                                proof_set_pages.proof_set_id,
                                proof_sets.licensor_num,
                                proof_set_pages.id AS proof_set_page_id
                            FROM
                                proof_set_pages
							INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                            WHERE
                                proof_set_pages.project_code='{$this->project['code']}'
                              AND proof_set_pages.topps_card_id='{$this->card['topps_card_id']}'
                              AND proof_set_pages.card_panel_side='{$this->panelSide}'
                              AND proof_set_pages.card_panel_code='{$this->panelCode}'
                              AND (proof_set_pages.status='A' OR proof_set_pages.status='R')
                              AND proof_set_pages.is_blank='0'
                              AND proof_sets.licensor_num='0'
							  AND proof_sets.date_published!='0000-00-00 00:00:00'");

        while($row = mysql_fetch_assoc($res))
        {
            if($row['status'] == 'R')
                $status = 'Rejected';
            else if($row['status'] == 'A')
                $status = "Accepted";
            else
                $status = '';

            if($row['licensor_num'] != '0') {
                if($row['status'] == 'A') {
                    $word_str = "Licensor annotation accepted";
                } else if($row['status'] == 'R') {
                    $word_str = "Licensor annotation rejected";
                } else {
                    $word_str = "Licensor annotation status change";
                }
                $res_anno = mysql_query("SELECT annotation FROM proof_set_page_annotations WHERE proof_set_page_id='{$row['proof_set_page_id']}'");
                $anno_row = mysql_fetch_assoc($res_anno);
                $status = $anno_row['annotation'];
            } else {
                $word_str = "Proof Status Change";
            }

            if($row['dt_updated'] != '0000-00-00 00:00:00')
                $this->CPSDatesLog[$row['dt_updated']] = array("proofId" => $row['proof_set_id'], "user" => $row['updated_by'], "value" => $status, "type" => $word_str);
        }
    }

    public function getAnnotationAddressedDates()
    {
        $res = mysql_query("SELECT
                                proof_set_page_annotations.is_addressed,
                                proof_set_page_annotations.addressed_date,
                                proof_set_page_annotations.annotation,
                                proof_sets.robot_round_letter
                            FROM
                                proof_set_pages
							INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                            INNER JOIN
                                proof_set_page_annotations ON proof_set_pages.id = proof_set_page_annotations.proof_set_page_id
                            WHERE
                                proof_set_pages.project_code='{$this->project['code']}'
                              AND
                                proof_set_pages.topps_card_id='{$this->card['topps_card_id']}'
                              AND
                                proof_set_pages.card_panel_side='{$this->panelSide}'
                              AND
                                proof_set_pages.card_panel_code='{$this->panelCode}'
                              AND
                                proof_set_page_annotations.is_addressed !='0'
							  AND
								proof_sets.date_published!='0000-00-00 00:00:00'
						      AND proof_set_pages.is_blank=0");

        while($row = mysql_fetch_assoc($res))
        {
            if(!empty($row['robot_round_letter'])) {
                $txt = 'Instant Annotation Addressed';
            } else {
                $txt = 'Annotation Addressed';
            }

            if($row['addressed_date'] != '0000-00-00 00:00:00')
                $this->CPSDatesLog[$row['addressed_date']] = array("user" => $row['is_addressed'], "value" => $row['annotation'], "type" => $txt);
        }
    }

    public function getAnnotationAddedDates() {
        $res = mysql_query("SELECT
                                proof_set_page_annotations.id,
                                proof_set_page_annotations.dt_added,
                                proof_set_page_annotations.annotation,
                                proof_set_page_annotations.updated_by,
                                proof_sets.robot_round_letter,
                                proof_sets.date_published
                            FROM proof_set_pages
							INNER JOIN proof_sets ON proof_set_pages.proof_set_id = proof_sets.id
                            INNER JOIN proof_set_page_annotations ON proof_set_pages.id = proof_set_page_annotations.proof_set_page_id
                            INNER JOIN proof_set_types ON proof_sets.proof_set_type = proof_set_types.id
                            WHERE
                              proof_set_pages.project_code='{$this->project['code']}'
                              AND proof_set_pages.topps_card_id='{$this->card['topps_card_id']}'
                              AND proof_set_pages.card_panel_side='{$this->panelSide}'
                              AND proof_set_pages.card_panel_code='{$this->panelCode}'
							  AND proof_sets.date_published!='0000-00-00 00:00:00'
							  AND proof_set_types.name <> 'licensor'
							  AND proof_set_pages.is_blank=0");

        while($row = mysql_fetch_assoc($res))
        {
            if(!empty($row['robot_round_letter'])) {
                $txt = 'Instant Annotation';
                $row['dt_added'] = $row['date_published'];
            } else {
                $txt = 'Annotation Added';
            }

            if($row['dt_added'] != '0000-00-00 00:00:00') {
                $annoDisp = $row['annotation'];

                $annotationsT = new ProofSetPageAnnotations();
                $annotation = $annotationsT->fetchById($row['id']);
                $comments = $annotation->getComments();

                if(count($comments) > 0) {
                    foreach($comments as $comment) {
                        $annoDisp .= "<br/><b style='margin-right: 5px; font-size: 10px;'>".$comment->getUser()->getFirstInitialLastName()." ".$comment->getDate()."</b> ".$comment->comment;
                    }
                }

                $this->CPSDatesLog[$row['dt_added']] = array("user" => $row['updated_by'], "value" => $annoDisp, "type" => $txt);
            }
        }
    }
}
