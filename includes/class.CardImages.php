<?php
require_once('class.CardImage.php');
require_once('class.Cumulus_Queue_Actions.php');
require_once('class.CardImageAssets.php');
require_once('class.CardImageHistories.php');

class CardImages extends TableBaseAbstract
{
    protected $_name = 'card_images';
	protected $_rowClass = 'CardImage';
	protected $_historyTable = '_his_card_images';
	protected $_historyKey = 'card_image_id';

	public function fetchByProject($project_id)
	{
		$select = $this->getAdapter()->select()
									 ->from('card_images')
									 ->join('cards', 'card_images.card_id = cards.id',
									 	array('card_id' => 'id', 'topps_card_id', 'card_number', 'subset_id', 'player_first_name', 'player_last_name', 'player_team', 'player_position'))
									 ->join('subsets', 'cards.subset_id = subsets.id',
									 	array('component_id', 'subset_name' => 'name'))
									 ->join('components', 'subsets.component_id = components.id',
									 	array('component_name' => 'name'))
									 ->where('components.project_id = ?', $project_id);

		return $this->getAdapter()->fetchAll($select);
	}


	public function getCropsterImagesByProject($project)
	{
		$projectId = NULL;

		//validate input
		if ($project instanceof Project)
		{
			$projectId = $project->id;
		}
		else if (is_scalar($project))
		{
			$projectId = $project;
		}
		else
		{
			throw new Exception("$project must be Project object or Project ID");
		}

		$query = "SELECT DISTINCT `card_images`.`id`, `card_images`.`card_panel_side`, `card_images`.`image_position`, `card_images`.`needs_recropping`, `card_images`.`locked_for_retouching`,
					IF(LENGTH(override_frame_name), override_frame_name,
						IF((card_panels.orientation = 'V' OR card_panels.orientation = 'L'),
							IF(card_images.card_panel_side = 'F', subset_panels.default_frame_front_vertical, default_frame_back_vertical),
							IF(card_images.card_panel_side = 'F', subset_panels.default_frame_front_horizontal, default_frame_back_horizontal)
						)
					) AS `card_frame_name`,
					IF(LENGTH(cropster_data), '1', '0') AS `has_cropster_data`,
					`cards`.`id` AS `card_id`, `cards`.`topps_card_id`, `card_subjects`.`card_number`, `cards`.`subset_id`, `card_subjects`.`first_name`, `card_subjects`.`last_name`,
					`card_subjects`.`team`, `card_subjects`.`position`, `subsets`.`component_id`, `subsets`.`name` AS `subset_name`, `components`.`name` AS `component_name`,
					`projects`.`code` AS `project_code`, subset_panels.panel_code,
					CONCAT(projects.code, '_', cards.topps_card_id, subset_panels.panel_code, card_images.card_panel_side, card_images.image_position) AS image_name
				FROM `card_images`
				INNER JOIN `card_panels` ON card_images.card_panel_id = card_panels.id
				INNER JOIN `subset_panels` ON card_panels.subset_panel_id = subset_panels.id
				LEFT JOIN `card_subjects` ON card_subjects.card_panel_id = card_panels.id
				INNER JOIN `cards` ON card_panels.card_id = cards.id
				INNER JOIN `subsets` ON cards.subset_id = subsets.id
				INNER JOIN `components` ON subsets.component_id = components.id
				INNER JOIN `projects` ON components.project_id = projects.id
				WHERE (components.project_id = '" . $projectId . "')
				AND card_subjects.subject_number = 1
				AND card_subjects.plate_number = 1
				AND (NOT card_images.hide_from_cropster)
				AND cards.do_not_compose=''";

		if ($projectId != 52)
		{
			$query .= " AND cards.active";
		}

		$rows = $this->getAdapter()->query($query)->fetchAll();

//echo '<pre>';print_r($rows);die();
//return $rows;

		foreach ($rows as $key => $row)
		{

			//check for the cropster frame
			if (!strlen(trim($row['card_frame_name']))
			|| !file_exists(PATH_CROPSTER_FRAMES . '\\' . $row['project_code'] . '\\' . $row['card_frame_name']))
			{
				unset($rows[$key]);
				continue;
			}
		}
//if ($row['topps_card_id'] == '5119')
//{
//	echo '<pre>';print_r($row);
//	var_dump(file_exists(PATH_CROPSTER_FRAMES . '\\' . $row['project_code'] . '\\' . $row['card_frame_name']));
//	die();
//}
//echo '<pre>';print_r($rows);die();
//return $rows;

		foreach ($rows as $key => $row)
		{
			$car = null;

			$imageName = $row['image_name'];

			$cars = new CumulusAssetRecords('cumulus_mirror_topps_production');

/* THIS METHOD IS TOO SLOW - use direct db query instead */
//			$select = $cars->select()
//						   ->where($cars->getColumnName("NameNoExt") . ' = ?', $imageName)
//						   ->where($cars->getColumnName("originals") . ' = 1');
//			$car = $cars->fetchRow($select);

			$select = Zend_Registry::get('dbCardFactory')->select()
							->from('cudbm_assetrecords', 'RECORD_ID', 'cumulus_mirror_topps_production')
						   	->where($cars->getColumnName("NameNoExt") . ' = ?', $imageName)
						   	->where($cars->getColumnName("originals") . ' = 1');
//if ($imageName == '11ODBB_2199AB1')
//echo $select->__toString();die();
			$stmt = Zend_Registry::get('dbCardFactory')->query($select);
			$car = $stmt->fetchAll();

//if ($imageName == '11BWBB_4009AF2')
//{
//	echo $select->__toString();
//	echo '<pre>';
//	var_dump($car);
//	die();
//}
			if (!$car)
			{
				unset($rows[$key]);
			}
		}

		return $rows;
	}

    public function getImageStatusDisplay($subset) {
        $select = $this->select()
                       ->from('card_images')
                       ->join('card_panels', 'card_panels.id=card_images.card_panel_id', array())
                       ->join('cards', 'cards.id=card_panels.card_id', array())
                       ->where('cards.subset_id = ?', $subset->id);

		return $this->fetchAll($select);
    }

    public function getCropsterImagesByProjectForDash($project, $subset_id = null, $board = null, $card_image_id = null)
	{
		$projectId = NULL;

		if ($project instanceof Project)
			$projectId = $project->id;
		else if (is_numeric($project))
			$projectId = $project;
		else
			throw new Exception("$project must be Project object or Project ID");

		$query = "SELECT DISTINCT ci.`id`, ci.`card_panel_side`, ci.`image_position`, ci.`needs_recropping`, ci.`locked_for_retouching`,
                    ci.`card_panel_id`,
					IF(LENGTH(override_frame_name), override_frame_name,
						IF((card_panels.orientation = 'V' OR card_panels.orientation = 'L'),
							IF(ci.card_panel_side = 'F', subset_panels.default_frame_front_vertical, default_frame_back_vertical),
							IF(ci.card_panel_side = 'F', subset_panels.default_frame_front_horizontal, default_frame_back_horizontal)
						)
					) AS `card_frame_name`,
					card_panels.cropster_lock_front,
					card_panels.cropster_lock_back,
					IF(LENGTH(cropster_data), '1', '0') AS `has_cropster_data`,
					`cards`.`id` AS `card_id`, `cards`.`topps_card_id`, `card_subjects`.`card_number`, `cards`.`subset_id`, `card_subjects`.`first_name`, `card_subjects`.`last_name`,
					`card_subjects`.`team`, `card_subjects`.`position`, `subsets`.`component_id`, `subsets`.`name` AS `subset_name`, `components`.`name` AS `component_name`,
					`projects`.`code` AS `project_code`, subset_panels.panel_code,
					CONCAT(projects.code, '_', cards.topps_card_id, subset_panels.panel_code, ci.card_panel_side, ci.image_position) AS image_name,
					card_panels.cropster_hide_front AS cropster_hide_front_panel,
					card_panels.cropster_hide_back AS cropster_hide_back_panel
				FROM card_images ci
				INNER JOIN `card_panels` ON ci.card_panel_id = card_panels.id
				INNER JOIN `subset_panels` ON card_panels.subset_panel_id = subset_panels.id
				LEFT JOIN `card_subjects` ON card_subjects.card_panel_id = card_panels.id
				INNER JOIN `cards` ON card_panels.card_id = cards.id
				INNER JOIN `subsets` ON cards.subset_id = subsets.id
				INNER JOIN `components` ON subsets.component_id = components.id
				INNER JOIN `projects` ON components.project_id = projects.id
				WHERE
                    components.project_id={$projectId}
                    AND cards.do_not_compose=''
                    AND card_subjects.subject_number = 1
                    AND card_subjects.plate_number = 1
                    AND NOT ci.hide_from_cropster";

		if ($projectId != 52) $query .= " AND cards.active";

        if($subset_id)
            $query .= " AND subsets.id={$subset_id}";
        else if($board)
            $query .= " AND card_panels.board={$board}";
        else if($card_image_id)
            $query .= " AND ci.id={$card_image_id}";

		$rows = $this->getAdapter()->query($query)->fetchAll();

		foreach ($rows as $key => $row)
		{
			if (!strlen(trim($row['card_frame_name']))
			    || !file_exists(PATH_CROPSTER_FRAMES . '\\' . $row['project_code'] . '\\' . $row['card_frame_name']))
			{
				unset($rows[$key]);
				continue;
			}

            $car = null;
			$imageName = $row['image_name'];
			$cars = new CumulusAssetRecords('cumulus_mirror_topps_production');

			$select = Zend_Registry::get('dbCardFactory')->select()
							->from('cudbm_assetrecords', 'RECORD_ID', 'cumulus_mirror_topps_production')
						   	->where($cars->getColumnName("NameNoExt") . ' = ?', $imageName)
						   	->where($cars->getColumnName("originals") . ' = 1');

			$stmt = Zend_Registry::get('dbCardFactory')->query($select);
			$car = $stmt->fetchAll();
			if (!$car) {
                unset($rows[$key]);
                continue;
            }

            /*if(!empty($row['has_cropster_data'])) {
                unset($rows[$key]);
                continue;
            }*/

            // per task 766
            // soon this spec will change and this block can be deleted
            // we need to check if the other images on this panel side are received
            $res_image_panel_check = mysql_query("SELECT ci.image_name
                                                      FROM card_images ci
                                                      WHERE
                                                          ci.card_panel_id={$row['card_panel_id']}
                                                          AND ci.card_panel_side='{$row['card_panel_side']}'");
            $all_images_for_panel_here = true;

            while($row_image_panel_check = mysql_fetch_assoc($res_image_panel_check)) {
                $select = Zend_Registry::get('dbCardFactory')->select()
                    ->from('cudbm_assetrecords', 'RECORD_ID', 'cumulus_mirror_topps_production')
                    ->where($cars->getColumnName("NameNoExt") . ' = ?', $row_image_panel_check['image_name'])
                    ->where($cars->getColumnName("originals") . ' = 1');

                $stmt = Zend_Registry::get('dbCardFactory')->query($select);

                if(!$stmt->fetchAll()) {
                    $all_images_for_panel_here = false;
                    break;
                }
            }

            if(!$all_images_for_panel_here) {
                unset($rows[$key]);
                continue;
            }
            // END TASK 766
		}

		return $rows;
	}

    /**
     * @return CardImage|null
     */
	public function fetchById($id)
	{
		return $this->fetchRow($this->select()->where('id = ?', $id));
	}

    public function fetchByPanelIdAndSide($panel, $side)
	{
        $res = mysql_query("SELECT * FROM card_images WHERE card_panel_id={$panel} AND card_panel_side='{$side}'");
        $arr = array();
        while($row = mysql_fetch_assoc($res)) {
            $arr[] = $row;
        }
        return $arr;
	}

    public function fetchByPanelIdPositionSide($panel, $position, $side)
	{
        $res = mysql_query("SELECT * FROM card_images WHERE card_panel_id={$panel} AND image_position={$position} AND card_panel_side='{$side}'");

        if(mysql_num_rows($res) > 0)
            return mysql_fetch_assoc($res);
        else
            return null;
	}

    /**
     * @param string $nm
     * @return CardImage
     */
    public function fetchByImageName($nm) {
        $nm = str_replace('*', '', $nm);
        return $this->fetchRow($this->select()->where('image_name = ?', $nm));
    }

    /**
     * @param int $panel
     * @param string|null $side
     * @return CardImage[]
     */
    public function fetchByPanelId($panel, $side = null)
	{
		$sel = $this->select()->where('card_panel_id = ?', $panel);

        if($side) {
	        $sel->where('card_panel_side = ?', $side);
        }

		return $this->fetchAll($sel);
	}

	public function fetchByName($cardImageName)
	{
		if (!strlen($cardImageName))
		{
			throw new Exception('Card Image Name required');
		}

//todo: begin - uncomment after all image are renameed with project code
//		if (strpos($cardImageName, '_') === false
//			|| strpos($cardImageName, '_') == 0)
//		{
//			throw new Exception('Project Code not found in Card Image Name.');
//		}
//
//		$nameArray = explode('_', $cardImageName);
//		$projectCode = $nameArray[0];
//todo: end - uncomment after all image are renameed with project code

//todo: begin - remove after all image are renameed with project code
		//small fix for misnamed images in project 1
		if (substr($cardImageName, 0, 14) == '10TBB2_10TBB2_')
		{
			$cardImageName = str_replace('10TBB2_10TBB2_', '10TBB2_', $cardImageName);
		}

		//small fix for misnamed images in project 1
		if (strpos($cardImageName, '_') === false
			|| strpos($cardImageName, '_') == 0)
		{
			$nameArray[1] = $cardImageName;
			$projectCode = '10TBB2';
		}
		else
		{
			$nameArray = explode('_', $cardImageName);
			$projectCode = $nameArray[0];
		}
		if (!isset($nameArray[1])
			|| strlen($nameArray[1]) < 6)
		{
			throw new Exception('Card Image name incomplete.');
		}
//todo: end - remove after all image are renameed with project code

		$toppsCardId = substr($nameArray[1], 0, 4);
		$cardSide = substr($nameArray[1], 4, 1);
		$imagePosition = substr($nameArray[1], 5, 1);

		$projectSelect = $this->getAdapter()->select()
											->from('projects', 'id')
											->where('code = ?', $projectCode);

		$componentSelect = $this->getAdapter()->select()
											  ->from('components', 'id')
											  ->where('project_id IN ?', $projectSelect);

		$subsetSelect = $this->getAdapter()->select()
										   ->from('subsets', 'id')
										   ->where('component_id IN ?', $componentSelect);

		$cardSelect = $this->getAdapter()->select()
										 ->from('cards', 'id')
										 ->where('active')
										 ->where('topps_card_id = ?', $toppsCardId)
										 ->where('subset_id IN ?', $subsetSelect);

		$cardImageSelect = $this->select()
								->where('card_side = ?', $cardSide)
								->where('image_position = ?', $imagePosition)
								->where('card_id IN ?', $cardSelect);

		return $this->fetchRow($cardImageSelect);
	}


	public function fetchForPIP($cardImageName)
	{
		if (!strlen($cardImageName))
		{
			throw new Exception('Card Image Name required');
		}

		$nameArray = explode('_', $cardImageName);
		$projectCode = $nameArray[0];

		if (!isset($nameArray[1])
			|| strlen($nameArray[1]) < 6)
		{
			throw new Exception('Card Image name incomplete.');
		}
//todo: end - remove after all image are renameed with project code

		$toppsCardId = substr($nameArray[1], 0, 4);
		$cardPanelCode = substr($nameArray[1], 4, 1);
		$cardPanelSide = substr($nameArray[1], 5, 1);
		$imagePosition = substr($nameArray[1], 6, 1);

		$projectSelect = $this->getAdapter()->select()
											->from('projects', 'id')
											->where('code = ?', $projectCode);

		$componentSelect = $this->getAdapter()->select()
											  ->from('components', 'id')
											  ->where('project_id IN ?', $projectSelect);

		$subsetSelect = $this->getAdapter()->select()
										   ->from('subsets', 'id')
										   ->where('component_id IN ?', $componentSelect);

		$cardSelect = $this->getAdapter()->select()
										 ->from('cards', 'id')
										 ->where('active')
										 ->where('topps_card_id = ?', $toppsCardId)
										 ->where('subset_id IN ?', $subsetSelect);

		$subsetPanelSelect = $this->getAdapter()->select()
												->from('subset_panels', 'id')
												->where('subset_id IN ?', $subsetSelect)
												->where('panel_code = ?', $cardPanelCode);

		$cardPanelSelect = $this->getAdapter()->select()
											->from('card_panels', 'id')
											->where('card_id IN ?', $cardSelect)
											->where('subset_panel_id IN ?', $subsetPanelSelect);

		$cardImageSelect = $this->select()
								->from($this, array('id', 'cropster_data', 'card_panel_id'))
								->where('card_panel_side = ?', $cardPanelSide)
								->where('image_position = ?', $imagePosition)
								->where('card_panel_id IN ?', $cardPanelSelect);

		return $this->fetchRow($cardImageSelect);
	}


	public function fetchByCardPosition($cardId, $cardSide, $imagePosition)
	{
		return $this->fetchRow($this->select()->where('card_id = ?', $cardId)
											  ->where('card_side = ?', $cardSide)
											  ->where('image_position = ?', $imagePosition));
	}

	public function fetchByCard($cardId, $cardSide = NULL, $imagePosition = NULL)
	{
		$select = $this->select()
                       ->setIntegrityCheck(false)
		               ->from('card_panels')
		               ->join('card_images', 'card_panels.id = card_images.card_panel_id')
					   ->where('card_panels.card_id = ?', $cardId);

		if (!is_null($cardSide))
		{
			$select->where('card_side = ?', $cardSide);
		}

		if (!is_null($imagePosition))
		{
			$select->where('image_position = ?', $imagePosition);
		}

		return $this->fetchAll($select);
	}

	public function fetchBySubset($subsetId)
	{
		$cardSelect = $this->getAdapter()->select()
										 ->from('cards', 'id')
										 ->where('active')
										 ->where('subset_id = ?', $subsetId);

		$cardImageSelect = $this->select()
								->where('card_id IN ?', $cardSelect);

		return $this->fetchAll($cardImageSelect);
	}

	public function getCardImagesStatus($card_id)
	{
		$cars = new CumulusAssetRecords('cumulus_mirror_topps_production');
		$total_images = count($this->fetchAll($this->select()->where('card_id = ?', $card_id)));
		$missing_images = count($this->getAdapter()->select()->from('card_images', array())
		->join('cumulus_mirror_topps_production.cudbm_assetrecords', "cumulus_mirror_topps_production.cudbm_assetrecords." . $cars->getColumnName('NameNoExt', array('db' => 'dbCumulusMirrorToppsProduction')) . " = CONCAT(projects.code, '_', UPPER(cards.topps_card_id), card_images.card_side, card_images.image_position)", array())
		->where('card_id = ?', $card_id));
		$percetage_complete = round(100 - ((100*$missing_images)/$total_images));
		return $total_images." - ".$missing_images." - ".$percetage_complete;
	}

	public function getCols()
	{
		$cols = array();
		$info = $this->info();
		foreach ($info['metadata'] as $colName => $col)
		{
			$cols[$colName] = $col;
		}

		return $cols;
	}

	//override update function to put entry into cumulus mirror if pickup image changes
	public function update(Array $data, $where)
	{
		static $cQueue = null;

		/*
		BEGIN - Code Disabled 20110119
		by request of Michael Schuetz
		*/
//		if (isset($data['pickup_image']))
//		{
//			$rowsToUpdate = $this->fetchAll($where);
//
//			foreach ($rowsToUpdate as $row)
//			{
//				if ($row['pickup_image'] != $data['pickup_image'])
//				{
//					//initialize our insertData array
//					$insertData = array();
//
//					//instantiate queue object if not already instantiated
//					if (!$cQueue instanceof Cumulus_Queue_Actions)
//					{
//						$cQueue = new Cumulus_Queue_Actions();
//					}
//
//					//we'll use this more than once below, so only call it once
//					$targetImageName = $row->getCardImageName();
//
//					//place an asterisk into iamge_ext if the source image name has an asterisk
//					if (strstr($data['pickup_image'], '*') !== false)
//					{
//						$insertData['image_ext'] = '*';
//					}
//
//					//finish building insert data
//					$insertData['catalog_name'] = 'Topps_Production';
//					$insertData['image_name'] = $this->expandPickupImageName($data['pickup_image'], $targetImageName, false);
//					$insertData['action'] = 'PICKUP';
//					$insertData['last_message'] = $targetImageName;
//					$insertData['image_record_id'] = $row['id'];
//
//					//insert record into queue
//					$cQueue->insert($insertData);
//				}
//			}
//		}
		/*
		END - Code Disabled 20110119
		by request of Michael Schuetz
		*/

		return parent::update($data, $where);
	}

    public static function str_endsWith( $haystack, $needle ) {
        $length = strlen( $needle );
        if( !$length ) {
            return true;
        }
        return substr( $haystack, -$length ) === $needle;
    }

	public function expandPickupImageName($pickupImageName, $targetImageName, $preserveAsterisk = true)
	{
		//valid image names will not have whitespace before or after
		$pickupImageName = trim($pickupImageName);

		//if an empty pickup image name is passed, then return an empty string
		if (!strlen($pickupImageName))
		{
			return $pickupImageName;
		}

		// if there is an asterisk to denote picking up a cropped image, then remove it for now
		// add it back at the end if preserveAsterisk = true
		$asterisksHolder = '';

		if ($preserveAsterisk) {
            if (self::str_endsWith($pickupImageName, '**')) {
                $asterisksHolder = '**';
            } else if (self::str_endsWith($pickupImageName, '*')) {
                $asterisksHolder = '*';
            }
        }

		if (strstr($pickupImageName, '*') !== false)
		{
			$pickupImageName = str_replace('*', '', $pickupImageName);
		}

		//if we have a full length image name, then return it
		if (strlen($pickupImageName) >= 14)
		{
			return $pickupImageName . $asterisksHolder;
		}

		//extract target image info
		$targetProjectCode = substr($targetImageName, 0, 6);
		//we will no longer default to the panel code of the target,
		//but instead will default to the default panel code (A) to avoid subject list confusion
		//$targetPanelCode = substr($targetImageName, 11, 1);
		$defaultPanelCode = "A";
		$targetPanelSide = substr($targetImageName, 12, 1);
		$targetImagePosition = substr($targetImageName, 13, 1);

		//add the target project code if one does not exist
		if (strstr($pickupImageName, "_") === false)
		{
			$pickupImageName = $targetProjectCode . "_" . $pickupImageName;
		}
		else	//if underscore exists, but is first char
		if (substr($pickupImageName, 0, 1) == "_")
		{
			$pickupImageName = $targetProjectCode . $pickupImageName;
		}

		//if the name is 11 chars, assume code, side, and position need to be added (10TTTT_1001)
		if (strlen($pickupImageName) == 11)
		{
			$pickupImageName = $pickupImageName . $defaultPanelCode . $targetPanelSide . $targetImagePosition;
		}
		else	//if the name is 12 chars, assume code and/or side and/or position need to be added (10TTTT_1001A)
		if (strlen($pickupImageName) == 12)
		{
			// insert code and side if not found (10TTTT_10012 => 10TTTT_1001AF2)
			if (is_numeric(substr($pickupImageName, 11, 1)))
			{
				$pickupImageName = substr($pickupImageName, 0, 11) . $defaultPanelCode . $targetPanelSide . substr($pickupImageName, 11, 1);
			}
			else	// insert code and position if not found (10TTTT_1001F => 10TTTT_1001AF1)
			if (strtoupper(substr($pickupImageName, 11, 1)) == 'F'
				|| strtoupper(substr($pickupImageName, 11, 1)) == 'B')
			{
				$pickupImageName = substr($pickupImageName, 0, 11) . $defaultPanelCode . substr($pickupImageName, 11, 1) . $targetImagePosition;
			}
			else	//insert side and position if not found (10TTTT_1001A => 10TTTT_1001AF1)
			{
				$pickupImageName = $pickupImageName . $targetPanelSide . $targetImagePosition;
			}
		}
		else	//if the name is 12 chars, assume code and/or side and/or position need to be added (10TTTT_1001F1)
		if (strlen($pickupImageName) == 13)
		{
			//if the last char is a number (position)
			if (is_numeric(substr($pickupImageName, 12, 1)))
			{
				// insert the panel code if side is found (10TTTT_1001F1 => 10TTTT_1001AF1)
				if (strtoupper(substr($pickupImageName, 11, 1)) == 'F'
					|| strtoupper(substr($pickupImageName, 11, 1)) == 'B')
				{
					$pickupImageName = substr($pickupImageName, 0, 11) . $defaultPanelCode . substr($pickupImageName, 11, 2);
				}
				else	// insert the side if not found (10TTTT_1001A1 => 10TTTT_1001AF1)
				{
					$pickupImageName = substr($pickupImageName, 0, 12) . $targetPanelSide . substr($pickupImageName, 12, 1);
				}
			}
			else	// insert the position if not found (10TTTT_1001AF => 10TTTT_1001AF1)
			{
				$pickupImageName = $pickupImageName . $targetImagePosition;
			}
		}

		return $pickupImageName . $asterisksHolder;
	}

}
