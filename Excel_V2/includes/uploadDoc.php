<?php

class UploadExcel
{
    public static $changedSubjectsArr = array();
    public static $changedInactiveSubjectsArr = array();
    public static $changedPickupImagesArr = array();
    public static $columnsToUnset = array();
    public static $pickupImageErrorArr = array();
    public static $subjectLockedErrorArr = array();
    public static $lockedSubjects = array();
    public static $cards_in_this_subject_list = array();
    public static $detailed_change_tracker = array();
    public static $subsets_in_this_subject_list = array();
    public static $pickup_changed_email = array();
    public static $generic_errors = array();
    public static $projectId;

    /**
     * @var Project $project
     */
    public static $project;

    public static $project_category = '';
    public static $userIdUploading;
    public static $usersT;
    public static $subject_sides_array = array();
    public static $new_card_subjects_in_list = array();
    public static $subsets_to_reset_proof_group_milestones = array();
    public static $new_subjects_in_approved_groups = array();
    public static $relic_changes = array();
    public static $subsets_cache = array();
    public static $updated_subsets = array();
    public static $updated_subsets_images = array();
    //public static $subsets_with_new_image_records = array();
    public static $updated_boards = array();
    public static $trigger_robot_cps = array();
    public static $robot_cps_info_holder = array();
    public static $cardsTable;
    public static $cardImagesTable;
    public static $cardPanelsTable;
    public static $cardSubjectsTable;
    public static $componentsTable;
    public static $subsetsTable;
    public static $annoCategoriesTable;
    public static $proof_groups_previous;
    public static $proof_groups_present;
    public static $replaceValues = array("N/A", "NA", "na", "n/a");
    public static $sheet_name_arr = array();
    private static $hasBoardBeenProofedCache = array();
    private static $nullableCardSubjectCols = array('auto_type_id', 'relic_type_id', 'product_builder_json',);
    private static $doNotTrackInsertData = array('has_product_builder_json', 'product_builder_has_autos', 'product_builder_has_relics',);
    private static $boardsWithNewAdds = array();

    public static function clearEmptyRows(&$sheetArray, $objPHPExcel, $projectID, &$sheetsWithUserDefinedColumns)
    {
        foreach ($sheetArray as $sheetKey => $sheetValue) {
            $sheetName = GetExcelInfo::getComponentSheetNameFromIndex($sheetKey, $objPHPExcel);
            if (isset($sheetsWithUserDefinedColumns[$sheetName])) {
                $sheet_user_def = $sheetsWithUserDefinedColumns[$sheetName];
            } else {
                $sheet_user_def = null;
            }

            if (!StuffToExclude::SheetExcludeArray($sheetName, $projectID)) {
                if ($sheet_user_def) {
                    $sheetsWithUserDefinedColumns[$sheetKey] = $sheet_user_def;
                }

                array_unshift($sheetArray[$sheetKey], array());
                unset($sheetArray[$sheetKey][0]);
                if (!array_key_exists(1, $sheetArray[$sheetKey])) {
                    unset($sheetArray[$sheetKey]); // if the sheet doesn't have headers, we can't upload it
                    continue;
                }

                $nameOfUserDefinedCardIDField = $sheetsWithUserDefinedColumns[$sheetKey]['Card ID'];
                $keyOfActualCardIDFieldInExcelArray = array_search($nameOfUserDefinedCardIDField, $sheetArray[$sheetKey][1]);

                foreach ($sheetArray[$sheetKey] as $sheetRowKey => $sheetRowValue) {
                    foreach ($sheetArray[$sheetKey][$sheetRowKey] as $sheetColumnKey => $sheetColumnValue) {
                        if ($sheetRowKey == '1' && $sheetColumnValue == '') {
                            self::$columnsToUnset[] = $sheetColumnKey;
                        }

                        if (in_array($sheetColumnKey, self::$columnsToUnset)) {
                            unset($sheetArray[$sheetKey][$sheetRowKey][$sheetColumnKey]);
                        }

                        if ($sheetColumnKey == $keyOfActualCardIDFieldInExcelArray && $sheetRowKey != '1') {
                            if (!is_numeric($sheetColumnValue)) {
                                unset($sheetArray[$sheetKey][$sheetRowKey]);
                            } else {
                                $sheetColumnValue = round($sheetColumnValue);
                                $sheetColumnValue = str_pad("$sheetColumnValue", 4, '0', STR_PAD_LEFT);

                                if (strlen($sheetColumnValue) != 4 || $sheetColumnValue == 0000)
                                    unset($sheetArray[$sheetKey][$sheetRowKey]);
                                else
                                    $sheetArray[$sheetKey][$sheetRowKey][$sheetColumnKey] = $sheetColumnValue;
                            }
                        }
                    }
                }

                self::$sheet_name_arr[$sheetKey] = $sheetName;
            } else {
                unset($sheetArray[$sheetKey]); // take the sheet out of the array if the user marked it as ignore
            }

            self::$columnsToUnset = array();
        }
    }

    public static function fetchLockedSubjectColumns($projectId)
    {
        $res = mysql_query("SELECT
								osle_history.column_name,
								osle_history.changed_to,
								osle_history.subject_id,
								osle_history.id,
								osle_history.changed_date,
								users.username
							FROM subject_lists
							INNER JOIN osle_history ON subject_lists.id = osle_history.sl_id
							INNER JOIN users ON users.id = osle_history.user_id
							WHERE
								subject_lists.project_id='{$projectId}'
								AND osle_history.sync_date IS NULL
							ORDER BY
								osle_history.id");
        $lockedRows = array();
        while ($row = mysql_fetch_assoc($res)) {
            $lockedRows["{$row['subject_id']}-{$row['column_name']}"]['changed_to'] = $row['changed_to'];
            $lockedRows["{$row['subject_id']}-{$row['column_name']}"]['id'] = $row['id'];
            $lockedRows["{$row['subject_id']}-{$row['column_name']}"]['user'] = $row['username'] . ' ' . date("m-d-Y", strtotime($row['changed_date']));
        }

        return $lockedRows;
    }

    public static function syncLockedColumn($osle_id)
    {
        // set this specific row to synced
        mysql_query("UPDATE osle_history SET sync_date=NOW() WHERE id='{$osle_id}'");
        // get the row so we can do more syncing
        $osle_history_res = mysql_query("SELECT
											*
										 FROM
											osle_history
										 WHERE
											id='{$osle_id}'");
        $osle_history_row = mysql_fetch_assoc($osle_history_res);
        // update any past rows for the same subject / column that may have not been synced after editing online, but based on new data they are
        mysql_query("UPDATE osle_history SET sync_date=NOW() WHERE subject_id='{$osle_history_row['subject_id']}' AND column_name='{$osle_history_row['column_name']}'");
    }

    public static function is_column_locked($card_subject_id, $column_name, $new_sl_column_val, $return_user = false, $doChanges = true)
    {
        if (!array_key_exists("{$card_subject_id}-{$column_name}", self::$lockedSubjects)) {
            return false; // no lock
        }

        if ($doChanges) {
            if (array_key_exists("{$card_subject_id}-{$column_name}", self::$lockedSubjects)
                && self::$lockedSubjects["{$card_subject_id}-{$column_name}"]['changed_to'] == $new_sl_column_val) {
                // there is a lock on the column, but since the values are equal we need to remove it
                self::syncLockedColumn(self::$lockedSubjects["{$card_subject_id}-{$column_name}"]['id']);
                return false; // no longer locked
            }
        }

        if ($return_user) {
            // there is a lock in place.. don't alter the value.. need the user who made the lock to display in email
            return self::$lockedSubjects["{$card_subject_id}-{$column_name}"]["user"];
        }

        return true;
    }

    public static function get_subjects_sides($cardData)
    {
        if (array_key_exists($cardData['cs_id_in_db'], self::$subject_sides_array)) {
            $sides = self::$subject_sides_array[$cardData['cs_id_in_db']];
        } else {
            $res = mysql_query("SELECT
                                sv.on_front,
                                sv.on_back
                            FROM
                                card_subjects cs
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN subset_variables sv ON cp.subset_panel_id = sv.subset_panel_id
                            WHERE
                                sv.source_table='card_subjects'
                                AND cs.id='{$cardData['cs_id_in_db']}'
                                AND sv.source_position='{$cardData['subject_id']}'");
            $sides = array();
            while ($row = mysql_fetch_assoc($res)) {
                if ($row['on_front']) {
                    $sides[] = 'F';
                }

                if ($row['on_back']) {
                    $sides[] = 'B';
                }
            }
            $sides = array_unique($sides);

            if (count($sides) === 0) {
                $sides = array('F', 'B');
            }

            self::$subject_sides_array[$cardData['cs_id_in_db']] = $sides;
        }
        return $sides;
    }

    public static function getMappedColumnsDb($id)
    {
        $res = mysql_query("SELECT subject_list_field_mapping, sheet_column_map_assoc FROM projects WHERE id='{$id}'");
        $project = mysql_fetch_assoc($res);

        if (!empty($project['sheet_column_map_assoc'])) {
            $map = $project['sheet_column_map_assoc'];
        } else {
            $map = $project['subject_list_field_mapping'];
        }

        $mappedArray = json_decode($map, true);

        if (!is_array($mappedArray)) {
            echo 'This project has not been mapped.';
            exit(); // make sure to exit so that default Excel document is not loaded into the database
        }
        return $mappedArray;
    }

    public static function getComponentIDFromName($componentName, $projectId)
    {
        $componentName = mysql_real_escape_string($componentName);

        $res = mysql_query("SELECT id FROM components WHERE name='{$componentName}' AND project_id='{$projectId}' LIMIT 1");
        $component = mysql_fetch_assoc($res);

        return $component['id'];
    }

    public static function getSubsetIDFromName($subset, $componentID, $return_array = false)
    {
        $subset = mysql_real_escape_string($subset);
        $res = mysql_query("SELECT * FROM subsets WHERE `name`='{$subset}' AND component_id='{$componentID}' LIMIT 1");
        $subset = mysql_fetch_assoc($res);

        if ($return_array) {
            if (stripos($subset['name'], 'relic') !== false
                || stripos($subset['name'], 'auto') !== false) {
                $subset['is_relic'] = true;
            } else {
                $subset['is_relic'] = false;
            }

            return $subset;
        }

        return $subset['id'];
    }

    public static function getSubsetPanelIDFromName($panelName, $subsetID)
    {
        $panelName = mysql_real_escape_string($panelName);
        $res = mysql_query("SELECT id FROM subset_panels WHERE panel_code='{$panelName}' AND subset_id='{$subsetID}' LIMIT 1");

        if ($subsetPanel = mysql_fetch_assoc($res)) {
            return $subsetPanel['id'];
        }

        throw new Exception('Subset panel not found ' . $panelName . ' for subset id ' . $subsetID);
    }

    public static function setCardOrientation($val)
    {
        if (empty($val)) {
            return 'V';
        }

        $val = strtolower($val);

        if ($val === 'horizontal' || $val === 'h') {
            $val = 'H';
        } else if ($val === 'vertical' || $val === 'v') {
            $val = 'V';
        } else if ($val === 'left' || $val === 'l') {
            $val = 'L';
        } else if ($val === 'right' || $val === 'r') {
            $val = 'R';
        } else {
            $val = 'V';
        }

        return $val;
    }

    public static function setBoard($val)
    {

        $val = trim($val);

        if (empty($val) || !is_numeric($val)) {
            $val = 0;
        }

        return $val;
    }

    public static function checkCardExists($toppsCardID, $subsetID)
    {

        $res = mysql_query("SELECT id FROM cards WHERE subset_id={$subsetID} AND topps_card_id='{$toppsCardID}'");

        if (mysql_num_rows($res) === 0) {
            return false;
        }

        $card = mysql_fetch_assoc($res);
        return $card['id'];
    }

    public static function setCardsTable($toppsCardID, $subsetID, $type, $cardID = '')
    {
        if ($type === 'UPDATE') {
            mysql_query("UPDATE cards SET subset_id='{$subsetID}', topps_card_id='{$toppsCardID}' WHERE id='{$cardID}'");
            $idAltered = $cardID;
        } else {
            self::checkIfCardInAnotherSubset(array('topps_card_id' => $toppsCardID));
            mysql_query("INSERT INTO cards SET subset_id='{$subsetID}', topps_card_id='{$toppsCardID}', dt_created=NOW()");
            $idAltered = mysql_insert_id();
        }

        return $idAltered;
    }

    public static function checkIfCardInAnotherSubset($insertData)
    {
        // if cards are already listed in another subset for this same project, make them inactive and still insert new card/subset combo
        $projectId = self::$projectId;
        $projectCode = self::$project['code'];
        $c_res = mysql_query("SELECT
                                ca.id, ca.active
                              FROM projects pr
                              INNER JOIN components co ON pr.id = co.project_id
                              INNER JOIN subsets su ON co.id = su.component_id
                              INNER JOIN cards ca ON su.id = ca.subset_id
                              WHERE
                                pr.id={$projectId}
                                AND ca.topps_card_id='{$insertData['topps_card_id']}'
                              ORDER BY ca.active DESC
                              LIMIT 1");

        // there is already a card with this topps_card_id in the project
        // we need to make it inactive
        if (mysql_num_rows($c_res) > 0) {
            $card = mysql_fetch_assoc($c_res);
            if ($card['active']) {
                mysql_query("UPDATE cards SET active=0 WHERE id={$card['id']}");
                self::updateCardActiveStatusEvent($card['id'], 0);
            }
            // per task 1444 we need to reject proofed pages when the card being replaced is moved to another subset
            $res_psp_q = "
            SELECT psp.id
            FROM proof_set_pages psp
            WHERE
                psp.project_code = '{$projectCode}'
                AND psp.topps_card_id = '{$insertData['topps_card_id']}'
                AND psp.is_blank = 0
                AND psp.status = 'A'
            ";
            $res_psp = mysql_query($res_psp_q);
            while ($row_psp = mysql_fetch_assoc($res_psp)) {
                mysql_query("UPDATE proof_set_pages SET status = 'R' WHERE id = {$row_psp['id']}");
                mysql_query("
                    INSERT INTO proof_set_page_annotations
                    SET
                        proof_set_page_id = {$row_psp['id']},
                        annotation = 'Card moved to a different subset via SL uploader',
                        is_system = 1
                ");
            }
        }
    }

    protected static function updateCardActiveStatusEvent($cardId, $active)
    {
        if (self::$project->dam_system === '4ALL') {
            $erq4UpdateCard = new ERQFourAllUpdateCard($cardId, self::$userIdUploading);
            $erq4UpdateCard->setActiveChange($active);
            $erq4UpdateCard->createRequest();
        }
    }

    public static function setCardsImagesTable($cardData)
    {
        $user_id = self::$userIdUploading;
        $card_panel = self::$cardPanelsTable->fetchById($cardData['card_panel_id']);

        if (isset($cardData['subset_id'])
            && isset(self::$subsets_cache[$cardData['sub_unq_str']])
            && isset(self::$subsets_cache[$cardData['sub_unq_str']]['retouch_vendor'])
            && !empty(self::$subsets_cache[$cardData['sub_unq_str']]['retouch_vendor'])) {
            $subset_retouch_vendor = self::$subsets_cache[$cardData['sub_unq_str']]['retouch_vendor'];
        } else {
            $subset_retouch_vendor = 'NULL';
        }

        $subset_images_res = mysql_query("SELECT
                                            ci.id AS card_image_id,
                                            si.subject_number,
                                            si.panel_side,
                                            si.image_position,
                                            si.id AS subset_image_id
                                          FROM subset_images si
                                          LEFT JOIN card_images ci ON si.id = ci.subset_image_id
                                                                   AND ci.card_panel_id={$cardData['card_panel_id']}
                                                                   AND ci.card_panel_side = si.panel_side
                                          WHERE
                                            si.subset_panel_id={$card_panel['subset_panel_id']}");

        // foreach subset image, check if a card image has been created for this panel
        while ($subset_image = mysql_fetch_assoc($subset_images_res)) {
            if (empty($subset_image['card_image_id'])) {
                // card image has not been created for subset image
                // create card image using default subset image subject num
                mysql_query("INSERT INTO card_images
                             SET
                                card_panel_id={$cardData['card_panel_id']},
                                card_panel_side='{$subset_image['panel_side']}',
                                image_position={$subset_image['image_position']},
                                card_subject_number={$subset_image['subject_number']},
                                subset_image_id={$subset_image['subset_image_id']},
                                updated_by={$user_id},
                                retouch_vendor_id={$subset_retouch_vendor}");

                self::$updated_subsets_images[$cardData['subset_id']] = true;

                if ($cardData['board']) {
                    self::$updated_boards[$cardData['board']] = true;
                }

                /*if (!in_array($cardData['subset_id'], self::$subsets_with_new_image_records, true)) {
                    self::$subsets_with_new_image_records[] = $cardData['subset_id'];
                }*/
            }
        }
    }

    public static function setCardsPanelsTable($cardData, $cardID)
    {

        $cardPanelRes = mysql_query("SELECT id FROM card_panels WHERE card_id={$cardID} AND subset_panel_id={$cardData['subset_panel_id']}");

        if (mysql_num_rows($cardPanelRes) > 0) {
            $cardPanel = mysql_fetch_assoc($cardPanelRes);
            $cardData['panelStatus'] = 'old';
            $cp_id = $cardPanel['id'];
        } else {
            $cardData['panelStatus'] = 'new';
            mysql_query("INSERT INTO card_panels SET subset_panel_id={$cardData['subset_panel_id']}, card_id={$cardID}");
            $cp_id = mysql_insert_id();
        }

        return $cp_id;
    }

    public static function remove_manually_set_milestones_from_group($data)
    {
        if ($data['board']) {
            $where = "AND ((pm.project_id={$data['project_id']}
                            AND pgm.board_number={$data['board']}) OR pgm.subset_id={$data['subset_id']})";
        } else {
            $where = "AND pgm.subset_id={$data['subset_id']}";
        }

        mysql_query("UPDATE proofgroup_milestones pgm
                            INNER JOIN project_milestones pm ON pgm.project_milestone_id = pm.id
                            INNER JOIN milestones m on pm.milestone_id = m.id
                     SET
                         pgm.actual_date=NULL,
                         pgm.manual_set=0,
                         pgm.actual_date_set_at=now()
                     WHERE
                         pgm.manual_set=1
                         and pgm.applicable=1 
                         and m.system_name not in ('dm_up', 'prepro_meet') 
                         {$where}");
    }

    public static function create_job_jackets_for_new_adds()
    {
        $projectId = (int)self::$projectId;

        try {
            $jobJacketCreator = new JobJacketCreator(self::$userIdUploading);

            foreach (self::$new_card_subjects_in_list as $subject_arr) {
                if ((int)$subject_arr['cardData']['board']) {
                    $jobJacketCreator->queueBoard($projectId, $subject_arr['cardData']['board']);
                } else if ((int)$subject_arr['subset']['id']) {
                    $jobJacketCreator->queueSubset($projectId, $subject_arr['subset']['id']);
                }
            }

            foreach (self::$boardsWithNewAdds as $boardWithNewAdd => $bwna) {
                $jobJacketCreator->queueBoard($projectId, $boardWithNewAdd);
            }

            $jobJacketCreator->createJackets();
        } catch (Exception $e) {
            error_log($e);
        }
    }

    public static function check_if_new_subjected_added_to_approved_group()
    {
        $project_id = self::$projectId;
        self::$proof_groups_present = new ProofGroups($project_id, 'per_cp');
        $to_remove_manually_set_milestones = array();
        $subsets_to_show_card_activated_alert = array();
        $boards_to_show_cart_activated_alert = array();
        $tdsRowsClass = new ToppsDailyScheduleRows();
        $tdsCellPartsUserClass = new ToppsDailyScheduleCellPartsUser();
        $groupsToUnhide = array();

        foreach (self::$new_card_subjects_in_list as $subject_arr) {
            $present_groups = self::$proof_groups_present->get_specific_present_index($subject_arr['cardData']['topps_card_id'], $subject_arr['cardData']['card_panel_id_char']);
            $group_res = self::$proof_groups_previous->search_specific_group_approved($present_groups);

            if ($group_res !== false) {
                if ($subject_arr['subset']['proof_by_board']) {
                    $group_nm_str = "{$subject_arr['project_code']} Board - {$subject_arr['cardData']['board']} Subset - {$subject_arr['subset']['name']}";
                    $boards_to_show_cart_activated_alert[] = $subject_arr['cardData']['board'];
                } else {
                    $group_nm_str = "{$subject_arr['project_code']} Subset - {$subject_arr['subset']['name']}";
                    $subsets_to_show_card_activated_alert[] = $subject_arr['subset']['id'];
                }

                self::$new_subjects_in_approved_groups[$group_nm_str][] = "{$subject_arr['cardData']['topps_card_id']} - {$subject_arr['cardData']['player_first_name']} {$subject_arr['cardData']['player_last_name']} ";
            }

            if ($subject_arr['subset']['proof_by_board'] && $subject_arr['cardData']['board']) {
                $to_remove_manually_set_milestones["{$project_id}_{$subject_arr['subset']['id']}_{$subject_arr['cardData']['board']}"] = array('subset_id' => $subject_arr['subset']['id'], 'board' => $subject_arr['cardData']['board'], 'project_id' => $project_id);
                $groupsToUnhide["{$project_id}_{$subject_arr['cardData']['board']}"] = array('board' => $subject_arr['cardData']['board'], 'project_id' => $project_id);
            } else {
                $to_remove_manually_set_milestones["{$project_id}_{$subject_arr['subset']['id']}_"] = array('subset_id' => $subject_arr['subset']['id'], 'board' => null, 'project_id' => $project_id);
                $groupsToUnhide[$subject_arr['subset']['id']] = array('subset_id' => $subject_arr['subset']['id']);
            }
        }

        foreach ($to_remove_manually_set_milestones as $to_remove) {
            self::remove_manually_set_milestones_from_group($to_remove);
        }

        foreach ($groupsToUnhide as $groupToUnhide) {
            if (!empty($groupToUnhide['subset_id'])) {
                $tdsRow = $tdsRowsClass->fetchByGroup(null, $groupToUnhide['subset_id']);
            } else if (!empty($groupToUnhide['project_id']) && !empty($groupToUnhide['board'])) {
                $tdsRow = $tdsRowsClass->fetchByGroup($groupToUnhide['project_id'], null, null, null, $groupToUnhide['board']);
            } else {
                $tdsRow = null;
            }

            if ($tdsRow) {
                $tdsRow->forceUnhide("front_approved");
                $tdsRow->forceUnhide("back_approved");
            }
        }

        if (count(self::$new_subjects_in_approved_groups) > 0) {
            require_once('Zend/Mail.php');
            require_once('Zend/Mail/Transport/Smtp.php');
            $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
            Zend_Mail::setDefaultTransport($transport);
            $mail = new Zend_Mail();
            //$mail->addTo("krio@rex3.com", "Kevin Rio");
            $proj_id = self::$projectId;

            if (TCF_APP_ENV === 'PROD') {
                $res = mysql_query("SELECT
                                        users.email,
                                        CONCAT(users.first_name, ' ', users.last_name) AS full_name
                                    FROM projects
                                    INNER JOIN users ON projects.production_coordinator = users.id
                                    WHERE projects.id='{$proj_id}'

                                    UNION

                                    SELECT
                                        users.email,
                                        CONCAT(users.first_name, ' ', users.last_name) AS full_name
                                    FROM projects
                                    INNER JOIN users ON projects.production_coordinator_topps = users.id
                                    WHERE projects.id='{$proj_id}'
                                    
                                    UNION

                                    SELECT
                                        users.email,
                                        CONCAT(users.first_name, ' ', users.last_name) AS full_name
                                    FROM projects
                                    INNER JOIN users ON projects.project_manager_topps = users.id
                                    WHERE projects.id='{$proj_id}'
                                    
                                    UNION

                                    SELECT
                                        users.email,
                                        CONCAT(users.first_name, ' ', users.last_name) AS full_name
                                    FROM projects
                                    INNER JOIN users ON projects.subject_list_editor = users.id
                                    WHERE projects.id='{$proj_id}'
                                       
                                    UNION

                                    SELECT
                                        users.email,
                                        CONCAT(users.first_name, ' ', users.last_name) AS full_name
                                    FROM projects
                                    INNER JOIN users ON projects.associate_project_manager = users.id
                                    WHERE projects.id='{$proj_id}'");

                while ($row = mysql_fetch_assoc($res)) {
                    $mail->addTo($row['email'], $row['full_name']);
                }

                $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
                $mail->addTo("rloffredo@collectfanatics.com", "Rheannon Loffredo");
            }

            $emailBody = "";
            foreach (self::$new_subjects_in_approved_groups as $group_nm => $new_sub_arr) {
                $emailBody .= "Proofgroup <b>{$group_nm}</b> was previously 100% approved. <br/>
                               The following card ID's have been added or re-activated and require your immediate attention. <br/><br/>";
                $i = 1;
                foreach ($new_sub_arr as $info_str) {
                    $emailBody .= "{$i}: {$info_str} <br/>";
                    $i++;
                }
                $emailBody .= "<br/>";
            }

            $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
            $mail->setSubject("Proofgroup Alert!");
            $mail->setBodyHtml($emailBody);

            try {
                $mail->send();
            } catch (Exception $e) {
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }

            if (count($subsets_to_show_card_activated_alert) > 0 || count($boards_to_show_cart_activated_alert) > 0) {
                if (count($subsets_to_show_card_activated_alert) > 0) {
                    $subsets_to_show_card_activated_alert = array_unique($subsets_to_show_card_activated_alert);
                    foreach ($subsets_to_show_card_activated_alert as $subsetIdToAlert) {
                        $tdsRow = $tdsRowsClass->fetchByGroup(null, $subsetIdToAlert);
                        if ($tdsRow) {
                            $tdsDateDisplay = date('n/j');
                            $msgDesc = "Alert: Cards activated or added to a previously approved subset on {$tdsDateDisplay}.";

                            $tdsCellPartsUserClass->insertNoteFor(
                                $tdsRow,
                                'group_name',
                                self::$userIdUploading,
                                $msgDesc,
                                'ba3740',
                                $msgDesc
                            );
                        }
                    }
                }
                if (count($boards_to_show_cart_activated_alert) > 0) {
                    $boards_to_show_cart_activated_alert = array_unique($boards_to_show_cart_activated_alert);
                    foreach ($boards_to_show_cart_activated_alert as $boardToAlert) {
                        $tdsRow = $tdsRowsClass->fetchByGroup(self::$projectId, null, null, null, $boardToAlert);
                        if ($tdsRow) {
                            $tdsDateDisplay = date('n/j');
                            $msgDesc = "Alert: Cards activated or added to a previously approved board on {$tdsDateDisplay}.";

                            $tdsCellPartsUserClass->insertNoteFor(
                                $tdsRow,
                                'group_name',
                                self::$userIdUploading,
                                $msgDesc,
                                'ba3740',
                                $msgDesc
                            );
                        }
                    }
                }
            }
        }

        if (count(self::$boardsWithNewAdds)) {
            $boardNumbersWithNewAdds = array_keys(self::$boardsWithNewAdds);

            foreach ($boardNumbersWithNewAdds as $boardNewAddToAlert) {
                $tdsRow = $tdsRowsClass->fetchByGroup(self::$projectId, null, null, null, $boardNewAddToAlert);

                if ($tdsRow) {
                    $tdsDateDisplay = date('n/j');
                    $msgDesc = "Cards added to board on {$tdsDateDisplay}.";

                    $tdsCellPartsUserClass->insertNoteFor(
                        $tdsRow,
                        'group_name',
                        self::$userIdUploading,
                        $msgDesc,
                        'ba3740',
                        $msgDesc,
                        false,
                        1
                    );
                }
            }
        }
    }

    public static function format_excel_datetimestamp_to_str($excel_stamp, $type, $yearFrom = '1900', $minusDays = '2')
    {
        // enums?
        if ($type === 'back_slashes') {
            $format = 'n/j/y'; // 3/19/11
        } else if ($type === 'back_slashes_double') {
            $format = 'm/d/Y'; // 03/19/2011
        } else if ($type === 'back_slashes_double_leading_double_yr') {
            $format = 'm/d/y'; // 03/19/24
        } else if ($type === 'back_slashes_double_no_leading') {
            $format = 'n/j/Y'; // 3/19/2011
        } else if ($type === 'spell_out') {
            $format = 'F j, Y'; // March 19, 2011
        } else if ($type === 'spell_out_day_first') {
            $format = 'j F Y'; // 19 March 2011
        } else if ($type === 'day_dash_month_dash_year') {
            $format = 'j-M-y'; // 15-Mar-23
        } else if ($type === 'day_dash_month') {
            $format = 'j-M'; // 15-Mar
        } else if ($type === 'daynl_dot_monthnl_dot_yearnl') {
            $format = 'n.j.y'; // 2.3.23
        } else {
            $format = 'n/j/y'; // 3/19/11
        }

        return date($format, strtotime("01/01/{$yearFrom} + $excel_stamp days - {$minusDays} days"));
    }

    public static function check_changed_pu_variables_are_pu_card_sources()
    {
        if (!isset(self::$pickup_changed_email['pickups'])) {
            return;
        }

        if (!isset(self::$pickup_changed_email['pickups']['variables'])) {
            return;
        }

        foreach (self::$pickup_changed_email['pickups']['variables'] as $side => &$side_entries) {
            foreach ($side_entries as &$pu_changed_info) {
                $pu_changed_info['new'] .= self::is_pickup_variable_source_pickup_card($pu_changed_info['target_card_panel_id'], $side);
            }
        }
    }

    public static function is_pickup_variable_source_pickup_card($card_panel_id, $side, $return_info = 'fix_link_result')
    {
        $card_panel = CardPanelsNoZ::fetchById($card_panel_id);
        $side_disp = PickupHelper::get_side_from_str($side, 'full');
        $has_pickup_variable_side_str = "has_pickup_variable_{$side_disp}";
        $card_panel->get_pickup_info();
        $fix_link_result = '';
        $boolean_result = false;

        if ($card_panel->has_pickup_variables) {
            if ($card_panel->{$has_pickup_variable_side_str} && $card_panel->is_pickup_variable_source_pickup_card($side)) {
                $boolean_result = true;
                $fix_link_result_src = URL_APPLICATION_BASE . "Dashboard/SubsetVariablesInfoWarnings.php?card_panel_id=" . $card_panel_id;
                $fix_link_result = " <a style='color: red; text-decoration: none;' title='Fix' target='_blank' href='{$fix_link_result_src}'>PU Card Source</a>";
            }
        }

        if ($return_info === 'fix_link_result') {
            return $fix_link_result;
        }

        return $boolean_result;
    }

    public static function map_columns_($cardData)
    {
        $insertData = array();

        $insertData['card_panel_id'] = $cardData['card_panel_id'];
        $insertData['subject_number'] = $cardData['subject_id'];
        $insertData['plate_number'] = $cardData['plate_id'];
        $insertData['card_number'] = $cardData['card_number'];
        $insertData['first_name'] = $cardData['player_first_name'];
        $insertData['last_name'] = $cardData['player_last_name'];
        $insertData['team'] = $cardData['player_team'];
        $insertData['position'] = $cardData['player_position'];
        $insertData['card_title'] = $cardData['card_title'];
        $insertData['form'] = $cardData['form_number'];
        $insertData['board'] = $cardData['board'];
        $insertData['inactive'] = $cardData['inactive'];
        $insertData['legal'] = $cardData['legal'];

        if (isset($cardData['card_orientation'])) {
            $insertData['orientation'] = $cardData['card_orientation'];
        }

        if (isset($cardData['topps_subject_id'])) {
            $insertData['topps_subject_id'] = $cardData['topps_subject_id'];
        }

        if (isset($cardData['auto_total'])) {
            $insertData['auto_total'] = $cardData['auto_total'];
        }

        for ($ri = 1; $ri < 26; $ri++) {
            if (isset($cardData["RexVar{$ri}"])) {
                $insertData["rex_var_{$ri}"] = $cardData["RexVar{$ri}"];
            }
        }

        $insertData['do_not_compose'] = $cardData['do_not_compose'];
        $insertData['total_card_quantity'] = $cardData['total_card_quantity'];
        $insertData['alternate'] = $cardData['alternate'];
        $insertData['exclude_from_checklist'] = $cardData['exclude_from_checklist'];
        $insertData['pickup_image_front'] = $cardData['pickup_image_front'];
        $insertData['pickup_image_back'] = $cardData['pickup_image_back'];
        $insertData['pickup_variable_front'] = $cardData['pickup_variables_front'];
        $insertData['pickup_variable_back'] = $cardData['pickup_variables_back'];
        $insertData['pickup_card_front'] = $cardData['pickup_card_front'];
        $insertData['pickup_card_back'] = $cardData['pickup_card_back'];
        $insertData['sell_sheet_image'] = $cardData['sell_sheet_image'];
        $insertData['inscription'] = $cardData['inscription'];
        $insertData['inscription_detail'] = $cardData['inscription_detail'];
        $insertData['product_builder_json'] = $cardData['product_builder_json'];
        $insertData['product_builder_has_autos'] = $cardData['product_builder_has_autos'];
        $insertData['product_builder_has_relics'] = $cardData['product_builder_has_relics'];
        $insertData['box_image'] = $cardData['box_image'];
        $insertData['auto_type_id'] = $cardData['auto_type'];
        $insertData['relic_type_id'] = $cardData['relic_type'];
        $insertData['prospect'] = $cardData['prospect'];
        $insertData['multi_signer'] = $cardData['multi_signer'];
        $insertData['sell_sheet'] = $cardData['sell_sheet'];

        if (empty($insertData['prospect'])) {
            $insertData['prospect'] = 0;
        }

        if (empty($insertData['multi_signer'])) {
            $insertData['multi_signer'] = 0;
        }

        if (empty($insertData['product_builder_has_autos'])) {
            $insertData['product_builder_has_autos'] = 0;
        } else {
            $insertData['product_builder_has_autos'] = 1;
        }

        if (empty($insertData['product_builder_has_relics'])) {
            $insertData['product_builder_has_relics'] = 0;
        } else {
            $insertData['product_builder_has_relics'] = 1;
        }

        if (empty($insertData['sell_sheet'])) {
            $insertData['sell_sheet'] = 0;
        }

        if (empty($insertData['inscription'])) {
            $insertData['inscription'] = '';
        }

        if (empty($insertData['inscription_detail'])) {
            $insertData['inscription_detail'] = '';
        }

        if (!$insertData['auto_type_id']) {
            $insertData['auto_type_id'] = new Zend_Db_Expr('NULL');
        }

        if (!$insertData['relic_type_id']) {
            $insertData['relic_type_id'] = new Zend_Db_Expr('NULL');
        }

        if ($insertData['product_builder_json']) {
            $insertData['has_product_builder_json'] = 1;
        } else {
            $insertData['product_builder_json'] = new Zend_Db_Expr('NULL');
            $insertData['has_product_builder_json'] = 0;
        }

        if (isset($cardData['quantity_base'])) {
            $insertData['quantity_base'] = $cardData['quantity_base'];
        }

        for ($ri = 1; $ri < 21; $ri++) {
            if (isset($cardData["quantity_{$ri}"])) {
                $insertData["quantity_{$ri}"] = $cardData["quantity_{$ri}"];
            }
        }

        for ($ri = 1; $ri <= 60; $ri++) {
            if (isset($cardData["quantity_parallel_{$ri}"])) {
                $insertData["quantity_parallel_{$ri}"] = $cardData["quantity_parallel_{$ri}"];
            }
        }

        for ($ri = 1; $ri < 11; $ri++) {
            if (isset($cardData["alternate_quantity_{$ri}"])) {
                $insertData["alternate_quantity_{$ri}"] = $cardData["alternate_quantity_{$ri}"];
            }
        }

        return $insertData;
    }

    public static function setCardsSubjectsTable($cardData, $project_code = null, $subset_array = null, $cardSubject = null)
    {
        if (!self::$cardSubjectsTable) {
            self::$cardSubjectsTable = new CardSubjects();
        }

        if (!isset($cardData['topps_subject_id'])) {
            $cardData['topps_subject_id'] = '';
        }

        $insertData = self::map_columns_($cardData);

        /*
         * TODO: THIS IS A HACK TO GET FORMATTED COLUMNS WORKING
         * A SOLUTION SHOULD BE IMPLEMENTED AND THIS SHOULD BE REMOVED
         */
        if (self::$project['code'] === '11UMOT') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'Showdown Shots') {
                if (!empty($insertData['rex_var_2']))
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes');

                if (!empty($insertData['rex_var_5']))
                    $insertData['rex_var_5'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_5'], 'spell_out');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'Showdown Shots Dual Relic') {
                if (!empty($insertData['rex_var_2']))
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes');

                if (!empty($insertData['rex_var_3']))
                    $insertData['rex_var_3'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_3'], 'spell_out');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'Showdown Shots Dual Autographs') {
                if (!empty($insertData['rex_var_1']))
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
            }
        } else if (self::$project['code'] === '12TBB1' && !empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2']) && strlen($insertData['rex_var_2']) > 4) {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'RETIRED RING CARDS') {
                $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'RETIRED RINGS') {
                $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'RETIRED NUMBER PATCHES') {
                $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'GOLD STANDARD') {
                $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'GOLD STANDARD AUTOGRAPH RELICS') {
                $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'GOLD STANDARD AUTOGRAPHS') {
                $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'GOLD STANDARD RELICS') {
                $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out');
            }
        } else if (self::$project['code'] === '13UFCK' && !empty($insertData['rex_var_8']) && is_numeric($insertData['rex_var_8'])) {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ULTIMATE KNOCKOUTS') {
                $insertData['rex_var_8'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_8'], 'back_slashes');
            }
        } else if (self::$project['code'] === '12TBB2') {
            if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2']) && strlen($insertData['rex_var_2']) > 4) {
                if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MANUFACTURED RETIRED NUMBER PATCHES') {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out');
                }
            }

            if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1']) && strlen($insertData['rex_var_1']) > 4) {
                if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MOUND DOMINANCE AUTOGRAPHS') {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
                } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'GOLDEN MOMENTS AUTOGRAPHS') {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
                } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MOUND DOMINANCE AUTOGRAPH RELICS') {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
                } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'GOLDEN MOMENTS AUTOGRAPH RELICS') {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
                } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MOUND DOMINANCE RELICS') {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
                } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'GOLDEN MOMENTS RELICS') {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
                } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MOUND DOMINANCE') {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
                } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'GOLDEN MOMENTS') {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out');
                }
            }
        } else if (self::$project['code'] === '13BWWE' && !empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'BASE CARDS') {
                $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes', '1904', '0');
            }
        } else if (self::$project['code'] === '13UFCB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'BLOODLINES DUAL RELICS') {
                if (!empty($insertData['rex_var_2']))
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out_day_first');
            }
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'BLOODLINES AUTOGRAPHS') {
                if (!empty($insertData['rex_var_3']))
                    $insertData['rex_var_3'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_3'], 'spell_out_day_first');
                if (!empty($insertData['rex_var_5']))
                    $insertData['rex_var_5'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_5'], 'spell_out_day_first');
            }
        } else if (self::$project['code'] === '13UFCA') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'HISTORIC BATTLES') {
                if (!empty($insertData['rex_var_2']))
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'AUTOGRAPHED HISTORIC BATTLES') {
                if (!empty($insertData['rex_var_2']))
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'HIGHLIGHTS') {
                if (!empty($insertData['rex_var_2']))
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes');
            }
        } else if (self::$project['code'] === '14TFB1') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'NFL ROOKIE DEBUT AUTOS') {
                $insertData['rex_var_6'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_6'], 'day_dash_month_dash_year');
            }
        } else if (self::$project['code'] === '14UFCC') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'FIGHT POSTER REVIEW') {
                $insertData['rex_var_3'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_3'], 'day_dash_month_dash_year');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'FIGHT NIGHT HIGHLIGHTS AUTOGRAPHS') {
                $insertData['rex_var_3'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_3'], 'day_dash_month_dash_year');
            }
        } else if (self::$project['code'] === '14UFCB' && !empty($insertData['rex_var_9']) && is_numeric($insertData['rex_var_9'])) {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'BASE CARD FLAG PARALLEL') {
                $insertData['rex_var_9'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_9'], 'back_slashes_double');
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'BASE CARDS') {
                $insertData['rex_var_9'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_9'], 'back_slashes_double');
            }
        } else if (self::$project['code'] === '20THBB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'NEWS FLASHBACKS') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === '1971 TOPPS GREATEST MOMENTS BOXLOADER') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '20TABB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === '1976 TOPPS TRADED SET AUTOGRAPH VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '22TCUB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUTS') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '22TBUS') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT CLEAR VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '23TBUS') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT CLEAR VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'day_dash_month_dash_year', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '22TCUS') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'spell_out', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '22MINI') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'back_slashes', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '24UCL1') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'BEST OF THE BEST 2022 23 MOMENTS') {
                if (!empty($insertData['rex_var_4']) && is_numeric($insertData['rex_var_4'])) {
                    $insertData['rex_var_4'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_4'], 'day_dash_month_dash_year', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '24EMTX') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'BLACK EDGE EDITION CARDS') {
                if (!empty($insertData['rex_var_9']) && is_numeric($insertData['rex_var_9'])) {
                    $insertData['rex_var_9'] = RexCellFormatters::decimalToPercent($insertData['rex_var_9'], 1);
                }

                if (!empty($insertData['rex_var_10']) && is_numeric($insertData['rex_var_10'])) {
                    $insertData['rex_var_10'] = RexCellFormatters::numberAddComma($insertData['rex_var_10']);
                }
            }
        } else if (self::$project['code'] === '24TBB2') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROUNDING THE BASES RELICS') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes_double_no_leading', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '24USCC') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'BASE CARDS') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'back_slashes_double_no_leading', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '24TCBB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLB DEBUT PATCH AUTOGRAPHS I') {
                if (!empty($insertData['card_title']) && is_numeric($insertData['card_title'])) {
                    $insertData['card_title'] = self::format_excel_datetimestamp_to_str($insertData['card_title'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLB DEBUT PATCH AUTOGRAPHS II') {
                if (!empty($insertData['card_title']) && is_numeric($insertData['card_title'])) {
                    $insertData['card_title'] = self::format_excel_datetimestamp_to_str($insertData['card_title'], 'spell_out', '1904', '0');
                }

                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'daynl_dot_monthnl_dot_yearnl', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLB DEBUT PATCH AUTOGRAPH REDEMPTION CARDS I') {
                if (!empty($insertData['card_title']) && is_numeric($insertData['card_title'])) {
                    $insertData['card_title'] = self::format_excel_datetimestamp_to_str($insertData['card_title'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLB DEBUT PATCH AUTOGRAPH REDEMPTION CARDS II') {
                if (!empty($insertData['card_title']) && is_numeric($insertData['card_title'])) {
                    $insertData['card_title'] = self::format_excel_datetimestamp_to_str($insertData['card_title'], 'spell_out', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '24TBUS') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'day_dash_month_dash_year', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT VALUE BOX HOLIDAY VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'day_dash_month_dash_year', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT CLEAR VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'day_dash_month_dash_year', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT INDEPENDENCE DAY VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'day_dash_month_dash_year', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT MEMORIAL DAY CAMO VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'day_dash_month_dash_year', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT VINTAGE STOCK VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'day_dash_month_dash_year', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUT SUPER SHORT PRINTS') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'day_dash_month_dash_year', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '24TCUB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUTS'
                || self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUTS FROZENFRACTOR VARIATION') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'back_slashes_double', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '24TCUS') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE DEBUTS') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'back_slashes_double', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '25TBB1') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === '2024 GREATEST HITS') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '25TCBB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === '25TCUB MLB ROOKIE DEBUT PATCH AUTOGRAPHS I') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'back_slashes', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === '25TCUB MLB ROOKIE DEBUT PATCH AUTOGRAPHS II') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'back_slashes', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'CHROME ROOKIE DEBUT AUTOGRAPHS') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'back_slashes', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '25MLSC') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLS DEBUT PATCH AUTOGRAPHS I') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLS DEBUT PATCH AUTOGRAPHS II') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '24EYFB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE PREM1ERE PATCH I') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes_double_leading_double_yr', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '25TCUB') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLB DEBUT PATCH REDEMPTION CARDS II') {
                if (!empty($insertData['rex_var_1']) && is_numeric($insertData['rex_var_1'])) {
                    $insertData['rex_var_1'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_1'], 'back_slashes', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '26MLSC') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLS DEBUT PATCH AUTOGRAPHS') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLS DEBUT PATCH AUTOGRAPHS II') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLS DEBUT PATCH AUTOGRAPHS REDEMTPION') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLS DEBUT PATCH AUTOGRAPHS REDEMPTION') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out', '1904', '0');
                }
            } else if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'MLS DEBUT PATCH AUTOGRAPHS REDEMPTION II') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'spell_out', '1904', '0');
                }
            }
        } else if (self::$project['code'] === '25CFBL') {
            if (self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE PREM1ERE PATCH AUTOGRAPHS I'
                || self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE PREM1ERE PATCH AUTOGRAPHS II'
                || self::$subsets_cache[$cardData['sub_unq_str']]['name'] === '2023 ROOKIE PREM1ERE PATCH AUTOGRAPHS'
                || self::$subsets_cache[$cardData['sub_unq_str']]['name'] === '2024 ROOKIE PREM1ERE PATCH AUTOGRAPHS I'
                || self::$subsets_cache[$cardData['sub_unq_str']]['name'] === 'ROOKIE PREM1ERE PATCH AUTOGRAPHS III') {
                if (!empty($insertData['rex_var_2']) && is_numeric($insertData['rex_var_2'])) {
                    $insertData['rex_var_2'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_2'], 'back_slashes', '1904', '0');
                }

                if (!empty($insertData['rex_var_3']) && is_numeric($insertData['rex_var_3'])) {
                    $insertData['rex_var_3'] = self::format_excel_datetimestamp_to_str($insertData['rex_var_3'], 'spell_out', '1904', '0');
                }
            }
        }
        /*
         * END FORMATTED COLUMNS HACK
         */

        $target_str = "{$cardData['topps_card_id']}{$cardData['card_panel_id_char']}";

        if (!$cardSubject) {
            $insertData['date_added'] = new Zend_Db_Expr("NOW()");
            $updatedCardSubjectId = self::$cardSubjectsTable->insert($insertData);
            self::$new_card_subjects_in_list[$updatedCardSubjectId] = array('cardData' => $cardData, 'project_code' => $project_code, 'subset' => $subset_array);
            self::$subsets_to_reset_proof_group_milestones[$cardData['subset_id']] = true;

            $new_name = "{$cardData['player_first_name']} {$cardData['player_last_name']}";
            if (isset($cardData['subset_id']) && isset(self::$subsets_cache[$cardData['sub_unq_str']]['is_relic']) && self::$subsets_cache[$cardData['sub_unq_str']]['is_relic']) {
                self::$relic_changes[$cardData['sub_unq_str']]['subject_added'][] = array('update_type' => 'subject_added', 'panel' => $cardData['card_panel_id_char'], 'plate' => $cardData['plate_id'], 'player_name' => "{$cardData['player_first_name']} {$cardData['player_last_name']}", 'topps_card_id' => $cardData['topps_card_id'], 'new' => $new_name, 'old' => '');
            }
            /*
            self::$new_subject_vendor_changes[$cardData['sub_unq_str']]['subject_added'][] = array('update_type'=>'subject_added', 'panel' => $cardData['card_panel_id_char'], 'plate' => $cardData['plate_id'], 'player_name' => "{$cardData['player_first_name']} {$cardData['player_last_name']}", 'topps_card_id' => $cardData['topps_card_id'], 'new'=>$new_name, 'old'=>'');
            */
            if (!empty($insertData['inactive'])) {
                self::$changedInactiveSubjectsArr[] = array('player_first_name' => $insertData['first_name'], 'player_last_name' => $insertData['last_name'],
                    'subset' => $cardData['subset_id'], 'changeType' => 'updated', 'inactive' => 'Inactive',
                    'plate_id' => $insertData['plate_number'], 'topps_card_id' => $cardData['topps_card_id']);
            } else {
                self::$changedSubjectsArr[] = array('player_first_name' => $insertData['first_name'], 'player_last_name' => $insertData['last_name'],
                    'panel_code' => $cardData['card_panel_id_char'],
                    'subset' => $cardData['subset_id'], 'changeType' => 'added', 'subject_id' => $insertData['subject_number'],
                    'plate_id' => $insertData['plate_number'], 'topps_card_id' => $cardData['topps_card_id']);
            }

            $cardData['subject_sides'] = array();

            if (!empty($insertData['pickup_variable_front'])) {
                self::$pickup_changed_email['pickups']['variables']['F'][] = array(
                    'old' => '',
                    'new' => $insertData['pickup_variable_front'],
                    'target' => $target_str . 'F',
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name'],
                    'target_card_panel_id' => $cardData['card_panel_id']
                );
            }

            if (!empty($insertData['pickup_variable_back'])) {
                self::$pickup_changed_email['pickups']['variables']['B'][] = array(
                    'old' => '',
                    'new' => $insertData['pickup_variable_back'],
                    'target' => $target_str . 'B',
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name'],
                    'target_card_panel_id' => $cardData['card_panel_id']
                );
            }

            if (!empty($insertData['pickup_card_front'])) {
                self::$pickup_changed_email['pickups']['cards']['F'][] = array(
                    'old' => '',
                    'new' => $insertData['pickup_card_front'],
                    'target' => $target_str . 'F',
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                );
            }

            if (!empty($insertData['pickup_card_back'])) {
                self::$pickup_changed_email['pickups']['cards']['B'][] = array(
                    'old' => '',
                    'new' => $insertData['pickup_card_back'],
                    'target' => $target_str . 'B',
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                );
            }

            if (!empty($insertData['card_number'])) {
                self::$pickup_changed_email['card number'][] = array(
                    'old' => '',
                    'new' => $insertData['card_number'],
                    'target' => $target_str,
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                );
            }

            if (!empty($insertData['legal'])) {
                self::$pickup_changed_email['legal'][] = array(
                    'old' => '',
                    'new' => $insertData['legal'],
                    'target' => $target_str,
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                );
            }

            for ($i_var = 1; $i_var < 26; $i_var++) {
                if (!empty($insertData["rex_var_{$i_var}"])) {
                    self::$pickup_changed_email['vars']["Rex Var {$i_var}"][] = array(
                        'old' => '',
                        'new' => $insertData["rex_var_{$i_var}"],
                        'target' => $target_str,
                        'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                    );
                }
            }

            self::$updated_subsets[$cardData['subset_id']] = true;

            if ($cardData['board']) {
                self::$updated_boards[$cardData['board']] = true;
            }
        } else {
            $cardData['cs_id_in_db'] = $cardSubject['id'];
            $updatedCardSubjectId = $cardData['cs_id_in_db'];
            $cardData['subject_sides'] = self::get_subjects_sides($cardData);
            $cd_alt = !empty($cardData['alternate']);
            $cs_alt = !empty($cardSubject['alternate']);
            $alt_changed = $cd_alt != $cs_alt;
            $alt_change_str = ($cd_alt) ? 'Alternate' : 'Not an Alternate';
            $alt_change_str_prev = ($cd_alt) ? 'Not an Alternate' : 'Alternate';

            if (isset($cardData['subset_id'])
                && isset($cardData['sub_unq_str'])
                && isset(self::$subsets_cache[$cardData['sub_unq_str']])
                && isset(self::$subsets_cache[$cardData['sub_unq_str']]['is_relic'])
                && self::$subsets_cache[$cardData['sub_unq_str']]['is_relic']) {
                $cd_team = preg_replace("/[^a-zA-Z0-9 ]+/", "", $cardData['player_team']);
                $cs_team = preg_replace("/[^a-zA-Z0-9 ]+/", "", $cardSubject['team']);

                if ($cd_team != $cs_team) {
                    self::$relic_changes[$cardData['sub_unq_str']]['team'][] = array('update_type' => 'team', 'panel' => $cardData['card_panel_id_char'], 'plate' => $cardData['plate_id'],
                        'player_name' => "{$cardData['player_first_name']} {$cardData['player_last_name']}",
                        'topps_card_id' => $cardData['topps_card_id'], 'new' => $cd_team, 'old' => $cs_team);
                }

                if ($cardData['total_card_quantity'] != $cardSubject['total_card_quantity']) {
                    self::$relic_changes[$cardData['sub_unq_str']]['total_card_quantity'][] = array('update_type' => 'total_card_quantity', 'panel' => $cardData['card_panel_id_char'], 'plate' => $cardData['plate_id'],
                        'player_name' => "{$cardData['player_first_name']} {$cardData['player_last_name']}",
                        'topps_card_id' => $cardData['topps_card_id'], 'new' => $cardData['total_card_quantity'],
                        'old' => $cardSubject['total_card_quantity']);
                }

                if ($alt_changed) {
                    self::$relic_changes[$cardData['sub_unq_str']]['alternate'][] = array('update_type' => 'alternate', 'panel' => $cardData['card_panel_id_char'], 'plate' => $cardData['plate_id'],
                        'player_name' => "{$cardData['player_first_name']} {$cardData['player_last_name']}",
                        'topps_card_id' => $cardData['topps_card_id'], 'new' => $alt_change_str, 'old' => $alt_change_str_prev);
                }
            }

            foreach ($insertData as $insertKey => $insertVal) {
                $response_if_locked = self::is_column_locked($cardSubject['id'], $insertKey, $insertVal, true);
                if ($response_if_locked) {
                    // there is a lock on the column
                    unset($insertData[$insertKey]);
                    self::$subjectLockedErrorArr[] = array('locked_column' => $insertKey,
                        'subset' => $cardData['subset_id'], 'subject_id' => $insertData['subject_number'],
                        'panel_code' => $cardData['card_panel_id_char'],
                        'plate_id' => $insertData['plate_number'], 'topps_card_id' => $cardData['topps_card_id'],
                        'user' => $response_if_locked);
                }
            }

            $where[] = self::$cardSubjectsTable->getAdapter()->quoteInto('id = ?', $cardSubject['id']);
            $idAltered = self::$cardSubjectsTable->update($insertData, $where);

            if ($idAltered > 0) {
                if (isset($cardData['panelStatus']) && $cardData['panelStatus'] === 'new') {
                    self::$changedSubjectsArr[] = array('player_first_name' => $insertData['first_name'], 'player_last_name' => $insertData['last_name'],
                        'panel_code' => $cardData['card_panel_id_char'],
                        'subset' => $cardData['subset_id'], 'changeType' => 'updated', 'subject_id' => $insertData['subject_number'],
                        'plate_id' => $insertData['plate_number'], 'topps_card_id' => $cardData['topps_card_id']);
                } else {
                    $robot_change_types = array();
                    $robot_type_changed = false;

                    if (isset($insertData['team']) && $cardSubject['team'] != $insertData['team']) {
                        $robot_type_changed = true;
                        $robot_change_types['team'] = $insertData['team'];
                    }

                    if (isset($insertData['position']) && $cardSubject['position'] != $insertData['position']) {
                        $robot_type_changed = true;
                        $robot_change_types['position'] = $insertData['position'];
                    }

                    if (isset($insertData['card_number']) && $cardSubject['card_number'] != $insertData['card_number']) {
                        $robot_type_changed = true;
                        $robot_change_types['card_number'] = $insertData['card_number'];
                    }

                    if (isset($insertData['first_name']) && isset($insertData['last_name']) && "{$cardSubject['first_name']} {$cardSubject['last_name']}" != "{$insertData['first_name']} {$insertData['last_name']}") {
                        $robot_type_changed = true;
                        $robot_change_types['name'] = "{$insertData['first_name']} {$insertData['last_name']}";
                    }

                    if ($robot_type_changed) {
                        self::create_robot_if_approved($cardData, $robot_change_types, $cardSubject);
                    }
                }

                if (self::refresh_necessary($cardSubject, $insertData)) {
                    self::$updated_subsets[$cardData['subset_id']] = true;

                    if ($cardData['board']) {
                        self::$updated_boards[$cardData['board']] = true;
                    }
                }
            }

            $full_nm_previous = "{$cardSubject['first_name']}{$cardSubject['last_name']}";
            $full_nm_current = "{$cardData['player_first_name']}{$cardData['player_last_name']}";

            if (empty($full_nm_previous) && !empty($full_nm_current)) { // subject went from no name to a name.. it is considered a new subject per emails
                self::$changedSubjectsArr[] = array('player_first_name' => $cardData['player_first_name'], 'player_last_name' => $cardData['player_last_name'],
                    'panel_code' => $cardData['card_panel_id_char'],
                    'subset' => $cardData['subset_id'], 'changeType' => 'added', 'subject_id' => $cardData['subject_id'],
                    'plate_id' => $cardData['plate_id'], 'topps_card_id' => $cardData['topps_card_id']);
            }

            $subject_has_inactive_data = !empty($cardSubject['inactive']);
            $new_has_inactive_data = !empty($insertData['inactive']);

            if ($subject_has_inactive_data != $new_has_inactive_data) {
                if (!empty($insertData['inactive'])) {
                    $inactiveChangeTo = 'Inactive';
                } else {
                    $inactiveChangeTo = 'Active';
                    self::$new_card_subjects_in_list[$updatedCardSubjectId] = array('cardData' => $cardData, 'project_code' => $project_code, 'subset' => $subset_array);
                }

                self::$subsets_to_reset_proof_group_milestones[$cardData['subset_id']] = true;

                self::$changedInactiveSubjectsArr[] = array('player_first_name' => $insertData['first_name'], 'player_last_name' => $insertData['last_name'],
                    'panel_code' => $cardData['card_panel_id_char'],
                    'subset' => $cardData['subset_id'], 'changeType' => 'updated', 'inactive' => $inactiveChangeTo,
                    'plate_id' => $insertData['plate_number'], 'topps_card_id' => $cardData['topps_card_id']);
            }

            if (isset($insertData['pickup_variable_front']) && $insertData['pickup_variable_front'] != $cardSubject['pickup_variable_front']) {
                self::$pickup_changed_email['pickups']['variables']['F'][] = array(
                    'old' => $cardSubject['pickup_variable_front'],
                    'new' => $insertData['pickup_variable_front'],
                    'target' => $target_str . 'F',
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name'],
                    'target_card_panel_id' => $cardData['card_panel_id']
                );
            }

            if (isset($insertData['pickup_variable_back']) && $insertData['pickup_variable_back'] != $cardSubject['pickup_variable_back']) {
                self::$pickup_changed_email['pickups']['variables']['B'][] = array(
                    'old' => $cardSubject['pickup_variable_back'],
                    'new' => $insertData['pickup_variable_back'],
                    'target' => $target_str . 'B',
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name'],
                    'target_card_panel_id' => $cardData['card_panel_id']
                );
            }

            if (isset($insertData['pickup_card_front']) && $insertData['pickup_card_front'] != $cardSubject['pickup_card_front']) {
                self::$pickup_changed_email['pickups']['cards']['F'][] = array(
                    'old' => $cardSubject['pickup_card_front'],
                    'new' => $insertData['pickup_card_front'],
                    'target' => $target_str . 'F',
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                );
            }

            if (isset($insertData['pickup_card_back']) && $insertData['pickup_card_back'] != $cardSubject['pickup_card_back']) {
                self::$pickup_changed_email['pickups']['cards']['B'][] = array(
                    'old' => $cardSubject['pickup_card_back'],
                    'new' => $insertData['pickup_card_back'],
                    'target' => $target_str . 'B',
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                );
            }

            if (isset($insertData['card_number']) && $insertData['card_number'] != $cardSubject['card_number']) {
                self::$pickup_changed_email['card number'][] = array(
                    'old' => $cardSubject['card_number'],
                    'new' => $insertData['card_number'],
                    'target' => $target_str,
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                );
            }

            if (isset($insertData['legal']) && $insertData['legal'] != $cardSubject['legal']) {
                self::$pickup_changed_email['legal'][] = array(
                    'old' => $cardSubject['legal'],
                    'new' => $insertData['legal'],
                    'target' => $target_str,
                    'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                );
            }

            for ($i_var = 1; $i_var < 26; $i_var++) {
                if (isset($insertData["rex_var_{$i_var}"]) && $insertData["rex_var_{$i_var}"] != $cardSubject["rex_var_{$i_var}"]) {
                    self::$pickup_changed_email['vars']["Rex Var {$i_var}"][] = array(
                        'old' => $cardSubject["rex_var_{$i_var}"],
                        'new' => $insertData["rex_var_{$i_var}"],
                        'target' => $target_str,
                        'subset_name' => self::$subsets_cache[$cardData['sub_unq_str']]['name']
                    );
                }
            }
        }

        return array('cs_id_in_db' => $updatedCardSubjectId, 'subject_sides' => $cardData['subject_sides']);
    }

    public static function send_robot_triggers()
    {
        if (!count(self::$trigger_robot_cps)) {
            return;
        }

        $call_url = URL_APPLICATION_BASE . "ProofReviewCenter/class.AnnotationEntries.php";

        foreach (self::$trigger_robot_cps as $cardPanelSide => $robotCpsAnnos) {
            $reqs = array(
                'instant' => 1,
                'proof_comments' => '',
                'project_id' => self::$projectId,
                'current_user_force' => self::$userIdUploading,
                'force_approvals_for_approved' => 1,
                'annotation_objects' => json_encode($robotCpsAnnos)
            );

            quickPostAwaitResponse($call_url, $reqs);
        }

        self::send_robot_email();
    }

    public static function send_robot_email()
    {
        $project = self::$project;
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail('UTF-8');
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
        $usersTable = new Users();

        if (TCF_APP_ENV === 'PROD' && $project['code'] !== '99ZZZZ') {
            $mail->addTo("vsita@collectfanatics.com", "Vince Sita");

            if (!empty($project['subject_list_editor'])) {
                $editor = $usersTable->fetchById($project['subject_list_editor']);
                if ($editor) {
                    $mail->addTo($editor['email'], "{$editor['first_name']} {$editor['last_name']}");
                }
            }

            if (!empty($project['brand_manager'])) {
                $manager = $usersTable->fetchById($project['brand_manager']);
                if ($manager) {
                    $mail->addTo($manager['email'], "{$manager['first_name']} {$manager['last_name']}");
                }
            }

            if (!empty($project['production_coordinator_topps'])) {
                $topps_coord = $usersTable->fetchById($project['production_coordinator_topps']);

                if ($topps_coord) {
                    $mail->addTo($topps_coord['email'], "{$topps_coord['first_name']} {$topps_coord['last_name']}");
                }
            }

            if (!empty($project['assistant_brand_manager']) && $project['project_category_id'] == 3) { // 3 == football projects
                $abm = $usersTable->fetchById($project['assistant_brand_manager']);
                if ($abm) {
                    $mail->addTo($abm['email'], "{$abm['first_name']} {$abm['last_name']}");
                }
            }
        } else if (TCF_APP_ENV !== 'PROD') {
            $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
        }

        $mail->setSubject("{$project['code']} - Subject List Upload Alert - Critical Player Info Change");
        $emailBody = "The following cards had at least one side that was previously approved and critical information has changed as a result of a subject list upload.<br/><br/><b>Instant annotations have been entered.</b><br/><br/>";

        foreach (self::$robot_cps_info_holder as $subset_name => $changes_arr) {
            $emailBody .= "<br/><b>{$subset_name}</b> <br/><br/>";

            foreach ($changes_arr as $change_type => $changes) {

                $emailBody .= "<u>{$change_type}</u> <br/>";

                $emailBody .= "<table cellpadding='4'>";
                $emailBody .= "<tr><th>Name</th><th>Card</th><th>Panel</th><th>Side</th><th>Previous Status</th>";
                $emailBody .= "<th>New Value</th>";
                $emailBody .= "<th>Previous Value</th>";
                $emailBody .= "</tr>";
                foreach ($changes as $subject) {
                    $subject['side'] = ($subject['side'] === 'F') ? 'Front' : 'Back';
                    $subject['status'] = ($subject['status'] === 'A') ? 'Approved' : $subject['status'];

                    $emailBody .= "<tr><td>{$subject['player_first_name']} {$subject['player_last_name']}</td><td>{$subject['topps_card_id']}</td><td>{$subject['card_panel_id_char']}</td><td>{$subject['side']}</td><td>{$subject['status']}</td>";

                    if ($change_type === 'name') {
                        $arr_name = "{$subject['player_first_name']} {$subject['player_last_name']}";
                        $previous_arr_name = "{$subject['previous_player_first_name']} {$subject['previous_player_last_name']}";
                    } else if ($change_type === 'team') {
                        $arr_name = $subject['player_team'];
                        $previous_arr_name = $subject['previous_player_team'];
                    } else if ($change_type === 'position') {
                        $arr_name = $subject['player_position'];
                        $previous_arr_name = $subject['previous_player_position'];
                    } else if ($change_type === 'card_number') {
                        $arr_name = $subject['card_number'];
                        $previous_arr_name = $subject['previous_card_number'];
                    } else {
                        $arr_name = '';
                        $previous_arr_name = '';
                    }

                    if (empty($previous_arr_name)) {
                        $previous_arr_name = 'empty';
                    }

                    $emailBody .= "<td>{$arr_name}</td>";
                    $emailBody .= "<td>{$previous_arr_name}</td>";
                    $emailBody .= "</tr>";
                }

                $emailBody .= "</table>";
                $emailBody .= "<br/>";
            }
        }

        $mail->setBodyHtml($emailBody);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
        }
    }

    public static function build_robot_anno_object($cps, $change_types, $cardData, $cardSubject)
    {
        $anno = array();

        $anno['topps_card_id'] = $cps->topps_card_id;
        $anno['panel'] = $cps->card_panel_code;
        $anno['side'] = $cps->card_panel_side;
        $anno['project_id'] = $cps->project_id;
        $anno['subset_panel_id'] = $cps->subset_panel_id;
        $anno['status'] = $cps->status;
        $anno['unique_row_str'] = "{$cps->topps_card_id}_{$cps->card_panel_code}_{$cps->card_panel_side}";

        $changed_str = '';

        $new_info = array(
            'player_first_name' => $cardData['player_first_name'],
            'previous_player_first_name' => $cardSubject['first_name'],
            'player_last_name' => $cardData['player_last_name'],
            'previous_player_last_name' => $cardSubject['last_name'],
            'topps_card_id' => $cardData['topps_card_id'],
            'card_panel_id_char' => $cardData['card_panel_id_char'],
            'player_team' => $cardData['player_team'],
            'previous_player_team' => $cardSubject['team'],
            'player_position' => $cardData['player_position'],
            'previous_player_position' => $cardSubject['position'],
            'card_number' => $cardData['card_number'],
            'previous_card_number' => $cardSubject['card_number'],
            'side' => $cps->card_panel_side,
            'status' => $cps->status
        );

        $categoryName = 'Normal';
        $anno['category_id'] = 1;

        foreach ($change_types as $column_name => $new_value) {
            $changed_str .= "{$column_name} - {$new_value} ";
            self::$robot_cps_info_holder[$cps->subset_name][$column_name][] = $new_info;

            if ($categoryName === 'Normal') {
                if ($column_name === 'position') {
                    $categoryName = 'Position';
                } else if ($column_name === 'name') {
                    $categoryName = 'Subject Name';
                } else if ($column_name === 'team') {
                    $categoryName = 'Team Name';
                } else if ($column_name === 'card_number') {
                    $categoryName = 'Card #';
                }
            }
        }

        if ($categoryName !== 'Normal') {
            if (!self::$annoCategoriesTable) {
                self::$annoCategoriesTable = new ProofSetPageAnnotationCategories();
            }

            $selCat = self::$annoCategoriesTable->fetchByName($categoryName);

            if ($selCat) {
                $anno['category_id'] = $selCat['id'];
            }
        }

        $anno['annotation_text'] = "Player information changed on SL upload. {$changed_str}";
        $anno['annotation_text'] = trim($anno['annotation_text']);

        self::$trigger_robot_cps[$cps->card_panel_side][$anno['unique_row_str']] = $anno;
    }

    public static function create_robot_if_approved($cardData, $change_types, $cardSubject)
    {
        $cps_f = CardPanelSide::get_card_panel_side($cardData['card_panel_id'], 'F', true, true);
        if ($cps_f->status === 'A') {
            self::build_robot_anno_object($cps_f, $change_types, $cardData, $cardSubject);
        }

        $cps_b = CardPanelSide::get_card_panel_side($cardData['card_panel_id'], 'B', true, true);
        if ($cps_b->status === 'A') {
            self::build_robot_anno_object($cps_b, $change_types, $cardData, $cardSubject);
        }
    }

    public static function get_pickup_image_array($pu_str)
    {

        $pu_str = str_replace(self::$replaceValues, '', $pu_str);
        return explode("/", $pu_str);
    }

    public static function setCardImagesTable($cardData, $cardSubjectIdInDB, &$needs_refresh_next)
    {
        foreach (array('F', 'B') as $side) {
            $side_disp = ($side === 'F') ? 'front' : 'back';
            $queue_images_arr = array();

            if (!self::is_column_locked($cardSubjectIdInDB, "pickup_image_{$side_disp}", $cardData["pickup_image_{$side_disp}"])) {

                mysql_query("UPDATE card_subjects
                             SET pickup_image_{$side_disp}='{$cardData["pickup_image_{$side_disp}"]}'
                             WHERE id={$cardSubjectIdInDB}");

                $pickupImageArr = self::get_pickup_image_array($cardData["pickup_image_{$side_disp}"]);

                $resGetI = mysql_query("SELECT ci.id AS card_image_id, ci.image_position, ci.pickup_image
                                        FROM card_subjects cs
                                        INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                                        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                        INNER JOIN subset_images si ON sp.id = si.subset_panel_id
                                                                    AND si.panel_side = '{$side}'
                                                                    AND cs.subject_number = si.subject_number
                                        INNER JOIN card_images ci ON ci.subset_image_id = si.id
                                                                     AND cp.id = ci.card_panel_id
                                                                     AND ci.card_panel_side = si.panel_side
                                                                     AND ci.image_position = si.image_position
                                                                     AND ci.card_subject_number = si.subject_number
                                        WHERE cs.id={$cardSubjectIdInDB}
                                        ORDER BY ci.image_position ASC");

                $num_pickups_on_subject = count($pickupImageArr);
                $num_images_setup = mysql_num_rows($resGetI);
                $first_pickup = trim($pickupImageArr[0]);

                if ($num_pickups_on_subject > $num_images_setup && !empty($first_pickup)) {
                    if (empty($cardData['inactive'])) {
                        self::$pickupImageErrorArr["{$cardData['subset_id']}-{$cardData['card_panel_id_char']}-{$side}-{$cardData['subject_id']}"]['panel'] = $cardData['card_panel_id_char'];
                        self::$pickupImageErrorArr["{$cardData['subset_id']}-{$cardData['card_panel_id_char']}-{$side}-{$cardData['subject_id']}"]['side'] = $side;
                        self::$pickupImageErrorArr["{$cardData['subset_id']}-{$cardData['card_panel_id_char']}-{$side}-{$cardData['subject_id']}"]['subset_id'] = $cardData['subset_id'];
                        self::$pickupImageErrorArr["{$cardData['subset_id']}-{$cardData['card_panel_id_char']}-{$side}-{$cardData['subject_id']}"]['subject'] = $cardData['subject_id'];
                    }

                    $needs_refresh_next = '1';
                }

                $i = 0;
                while ($card_image_r = mysql_fetch_assoc($resGetI)) {
                    $pickup_image = (isset($pickupImageArr[$i])) ? trim($pickupImageArr[$i]) : "";
                    $target_image_name = strtoupper(self::$project['code'] . '_' . $cardData['topps_card_id'] . $cardData['card_panel_id_char'] . $side . $card_image_r['image_position']);

                    $pickup_image = self::$cardImagesTable->expandPickupImageName($pickup_image, $target_image_name);
                    if ($pickup_image == self::$project['code'] . "_") {
                        $pickup_image = "";
                    }
                    $additional_update_parameters = '';

                    if ($card_image_r['pickup_image'] != $pickup_image) {
                        // if PU changed add to email notifer stating that it did
                        self::$changedPickupImagesArr[] = array('panel_id' => $cardData['card_panel_id_char'], 'changeType' => $side,
                            'changePickup' => $pickup_image, 'subset' => $cardData['subset_id'],
                            'topps_card_id' => $cardData['topps_card_id'], 'changePickupOld' => $card_image_r['pickup_image'],
                            'target' => $target_image_name);

                        self::$subsets_to_reset_proof_group_milestones[$cardData['subset_id']] = true;
                        self::$updated_subsets_images[$cardData['subset_id']] = true;

                        if ($cardData['board']) {
                            self::$updated_boards[$cardData['board']] = true;
                        }

                        // update image received column to not received so that the image received script can reevaluate the image in cumulus
                        $additional_update_parameters .= ", image_received=NULL";

                        // if the pickup changed and now is set to pickup cropster, the target (this image) should be hidden from cropster
                        // if the pickup changed and is not set to not pickup cropster, the target should be available in cropster
                        // story 755
                        $origninal_pu_cropster = self::does_pu_image_pu_cropster($card_image_r['pickup_image']);
                        $target_pu_cropster = self::does_pu_image_pu_cropster($pickup_image);

                        if (!$origninal_pu_cropster && $target_pu_cropster)
                            $additional_update_parameters .= ", hide_from_cropster=1";
                        else if ($origninal_pu_cropster && !$target_pu_cropster)
                            $additional_update_parameters .= ", hide_from_cropster=0";
                    }

                    mysql_query("UPDATE card_images
                                     SET pickup_image='{$pickup_image}'{$additional_update_parameters}
                                     WHERE id={$card_image_r['card_image_id']}");

                    $i++;
                }
            }

            if (count($queue_images_arr) > 0) {
                $queue_arr = array('card_subject_id' => $cardSubjectIdInDB, 'card_panel_side' => $side, 'card_panel_id' => $cardData['card_panel_id'],
                    'data_entry_type_column_id' => DataQueueSubjectList::get_data_entry_type_column_id_by_name("pickup_image_{$side_disp}"),
                    'changed_to' => json_encode($queue_images_arr), 'changed_from' => '', 'user_id' => self::$userIdUploading);

                DataQueueSubjectList::add_to_queue($queue_arr);
            }
        }
    }

    public static function does_pu_image_pu_cropster($pu_img)
    {
        return strpos($pu_img, "*") !== false;
    }

    public static function getKeyOfActualDataInExcelArray($sheetArray, $sheetKey, $sheetsWithUserDefinedColumns, $fieldName)
    {
        if (array_key_exists($fieldName, $sheetsWithUserDefinedColumns[$sheetKey])) {
            $keyOfActualFieldInExcelArray = array_search($sheetsWithUserDefinedColumns[$sheetKey][$fieldName], $sheetArray[$sheetKey][1]);
            return $keyOfActualFieldInExcelArray;
        }

        return false;
    }

    public static function build_sheets_actual_data_array($sheet, $sheetWithUserDefined)
    {
        $map = array();

        foreach (HardCodedVars::$columnNamesArray as $column_name) {
            if (array_key_exists($column_name, $sheetWithUserDefined)) {
                $map[$column_name] = array_search($sheetWithUserDefined[$column_name], $sheet[1]);
            } else {
                $map[$column_name] = false;
            }
        }

        return $map;
    }

    public static function InsertToDB($sheetArray, $sheetsWithUserDefinedColumns, $filename)
    {
        $time_start = microtime(true);

        self::$cardsTable = new Cards();
        self::$cardImagesTable = new CardImages();
        self::$cardPanelsTable = new CardPanels();
        self::$cardSubjectsTable = new CardSubjects();
        self::$componentsTable = new Components();
        self::$subsetsTable = new Subsets();

        $csAutoTypesT = new CardSubjectAutoTypes();
        $csRelicTypesT = new CardSubjectRelicTypes();
        $csAutoTypesMap = array();
        $csRelicTypesMap = array();

        foreach ($csAutoTypesT->fetchAll() as $csAutoTypeMapper) {
            $csAutoTypesMap[$csAutoTypeMapper->name] = $csAutoTypeMapper->id;
        }

        foreach ($csRelicTypesT->fetchAll() as $csRelicTypeMapper) {
            $csRelicTypesMap[$csRelicTypeMapper->name] = $csRelicTypeMapper->id;
        }

        $subset_aliases_mapped_cache = array();

        $project = SLVerification::checkProjectCode($filename, true);
        $projectId = $project['id'];

        if (!empty($project['project_category_id'])) {
            $res_proj_cat = mysql_query("SELECT * FROM project_categories WHERE id={$project['project_category_id']}");
            $project_cat_arr = mysql_fetch_assoc($res_proj_cat);

            if ($project_cat_arr) {
                self::$project_category = $project_cat_arr['name'];
            }
        }

        self::$projectId = $projectId;
        self::$project = $project;
        $num_subject_processed = 0;
        self::$proof_groups_previous = new ProofGroups(self::$projectId, 'per_cp');
        $boardNumbersAtStartUpload = self::$project->getBoardNumbers(null);

        foreach ($sheetArray as $sheetKey => $sheetValue) {
            if (!StuffToExclude::SheetExcludeArray(self::$sheet_name_arr[$sheetKey], $projectId)) {
                $componentId = self::getComponentIDFromName(self::$sheet_name_arr[$sheetKey], $projectId);
                $sht_map = self::build_sheets_actual_data_array($sheetValue, $sheetsWithUserDefinedColumns[$sheetKey], true);

                foreach ($sheetValue as $sheetRowKey => $sheetRowValue) {
                    if ($sheetRowKey != '1') { // skip header row
                        $needs_refresh_next = '0';

                        // before we fill the database rows, we first check the mapped fields
                        // if the field is mapped, we use the mapped column to fill value
                        // if it is not mapped, we try to find it using a hardcoded version that is typically used to label columns in the excel sheets
                        // if still nothing is found, it is left blank

                        $cardData = array();
                        $cardData['component_id'] = $componentId;

                        if ($sht_map['Design'] !== false && !empty($sheetRowValue[$sht_map['Design']])) {
                            $sub_name_ = $sheetRowValue[$sht_map['Design']];
                        } else {
                            $sub_name_ = $sheetRowValue[$sht_map['Subset']];
                        }

                        $sub_unq_str = "{$componentId}-{$sub_name_}";

                        if (!isset(self::$subsets_cache[$sub_unq_str])) {
                            self::$subsets_cache[$sub_unq_str] = self::getSubsetIDFromName($sub_name_, $componentId, true);
                        }

                        $cardData['subset_id'] = self::$subsets_cache[$sub_unq_str]['id'];

                        if (!$cardData['subset_id']) {
                            throw new Exception("No subset id found for subset name: {$sub_name_} and component id: {$componentId}");
                        }

                        $cardData['sub_unq_str'] = $sub_unq_str;

                        if (!isset($subset_aliases_mapped_cache[$cardData['subset_id']])) {
                            foreach ($sht_map as $sheet_map_col => $sheet_map_val) {
                                if (!empty($sheet_map_val)) {
                                    $real_col_map = ColumnAliasMapping::get_column_real_map($sheet_map_col);
                                    if ($real_col_map !== false) {
                                        $column_header_provided = $sheetArray[$sheetKey][1][$sheet_map_val];
                                        if ($column_header_provided != $sheet_map_col) {
                                            // only create the alias if the provided column header is different than the default column name
                                            $column_alias_map = ColumnAliasMapping::fetch_map_by_subset_id_column_name($cardData['subset_id'], $real_col_map, true);
                                            if ($column_alias_map) {
                                                // remove the empty() is we want it to overwrite previously set column alias
                                                // with this, it will not update previous aliases
                                                if (empty($column_alias_map->alias) && $column_header_provided != $column_alias_map->alias) {
                                                    $column_alias_map->alias = $column_header_provided;
                                                    $column_alias_map->save();
                                                }
                                            } else {
                                                $data_entry_col = DataEntryTypeColumn::fetch_by_column_name($real_col_map, true);

                                                if ($data_entry_col)
                                                    ColumnAliasMapping::save_alias($cardData['subset_id'], $data_entry_col->id, $column_header_provided);
                                            }
                                        }
                                    }
                                }
                            }

                            $subset_aliases_mapped_cache[$cardData['subset_id']] = true;
                        }

                        $cardData['player_last_name'] = ($sht_map['Last Name'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Last Name']]) : '';
                        $cardData['player_first_name'] = ($sht_map['First Name'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['First Name']]) : '';
                        $cardData['player_team'] = ($sht_map['Team'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Team']]) : '';
                        $cardData['player_position'] = ($sht_map['Position'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Position']]) : '';
                        $cardData['form_number'] = ($sht_map['Form'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Form']]) : '';
                        $cardData['card_number'] = ($sht_map['Card Number'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Card Number']]) : '';
                        $cardData['board'] = ($sht_map['Board'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Board']]) : '';
                        $cardData['card_title'] = ($sht_map['Card Title'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Card Title']]) : '';
                        $cardData['pickup_image_front'] = ($sht_map['Pickup Image Front'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Pickup Image Front']]) : '';
                        $cardData['pickup_image_back'] = ($sht_map['Pickup Image Back'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Pickup Image Back']]) : '';
                        $cardData['pickup_variables_front'] = ($sht_map['Pickup Variable Front'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Pickup Variable Front']]) : '';
                        $cardData['pickup_variables_back'] = ($sht_map['Pickup Variable Back'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Pickup Variable Back']]) : '';
                        $cardData['sell_sheet_image'] = ($sht_map['Sell Sheet Image'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Sell Sheet Image']]) : '';
                        $cardData['inscription'] = ($sht_map['Inscription'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Inscription']]) : '';
                        $cardData['inscription_detail'] = ($sht_map['Inscription Detail'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Inscription Detail']]) : '';
                        $cardData['product_builder_json'] = ($sht_map['product_builder_json'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['product_builder_json']]) : '';
                        $cardData['product_builder_has_autos'] = ($sht_map['product_builder_has_autos'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['product_builder_has_autos']]) : '';
                        $cardData['product_builder_has_relics'] = ($sht_map['product_builder_has_relics'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['product_builder_has_relics']]) : '';
                        $cardData['box_image'] = ($sht_map['Box Image'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Box Image']]) : '';

                        if ($sht_map['Orientation'] !== false) {
                            $orientationVal = self::getRealValue($sheetRowValue[$sht_map['Orientation']]);

                            if (!empty($orientationVal)) {
                                $cardData['card_orientation'] = $orientationVal;
                            }
                        }

                        if (strlen($cardData['sell_sheet_image']) > 49) {
                            $cardData['sell_sheet_image'] = substr($cardData['sell_sheet_image'], 0, 49);
                        }

                        if (strlen($cardData['inscription']) > 254) {
                            $cardData['inscription'] = substr($cardData['inscription'], 0, 254);
                        }

                        if (strlen($cardData['inscription_detail']) > 254) {
                            $cardData['inscription_detail'] = substr($cardData['inscription_detail'], 0, 254);
                        }

                        if (strlen($cardData['box_image']) > 49) {
                            $cardData['box_image'] = substr($cardData['box_image'], 0, 49);
                        }

                        $pickup_card_front_is_mapped = ($sht_map['Pickup Card Front'] !== false);
                        $pickup_card_back_is_mapped = ($sht_map['Pickup Card Back'] !== false);

                        $cardData['pickup_card_front'] = ($pickup_card_front_is_mapped) ? self::getRealValue($sheetRowValue[$sht_map['Pickup Card Front']]) : '';
                        $cardData['pickup_card_back'] = ($pickup_card_back_is_mapped) ? self::getRealValue($sheetRowValue[$sht_map['Pickup Card Back']]) : '';
                        $cardData['legal'] = ($sht_map['Legal'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Legal']]) : '';
                        $cardData['auto_total'] = ($sht_map['Auto Total'] !== false) ? (int)self::getRealValue($sheetRowValue[$sht_map['Auto Total']]) : 0;
                        $cardData['quantity_base'] = ($sht_map['Base'] !== false) ? (int)self::getRealValue($sheetRowValue[$sht_map['Base']]) : 0;
                        $cardData['topps_subject_id'] = ($sht_map['Topps Subject ID'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Topps Subject ID']]) : '';
                        $cardData['auto_type'] = ($sht_map['Auto Type'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Auto Type']]) : '';
                        $cardData['relic_type'] = ($sht_map['Relic Type'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Relic Type']]) : '';
                        $cardData['prospect'] = ($sht_map['Prospect'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Prospect']]) : '';
                        $cardData['multi_signer'] = ($sht_map['Multi-Signer'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Multi-Signer']]) : '';
                        $cardData['sell_sheet'] = ($sht_map['Sell Sheet'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Sell Sheet']]) : '';

                        if (!empty($cardData['product_builder_has_autos'])) {
                            $cardData['product_builder_has_autos'] = 1;
                        } else {
                            $cardData['product_builder_has_autos'] = 0;
                        }

                        if (!empty($cardData['product_builder_has_relics'])) {
                            $cardData['product_builder_has_relics'] = 1;
                        } else {
                            $cardData['product_builder_has_relics'] = 0;
                        }

                        if (!empty($cardData['prospect'])) {
                            $cardData['prospect'] = 1;
                        } else {
                            $cardData['prospect'] = 0;
                        }

                        if (!empty($cardData['multi_signer'])) {
                            $cardData['multi_signer'] = 1;
                        } else {
                            $cardData['multi_signer'] = 0;
                        }

                        if (!empty($cardData['sell_sheet'])) {
                            $cardData['sell_sheet'] = 1;
                        } else {
                            $cardData['sell_sheet'] = 0;
                        }

                        $autoTypeName = '';

                        if ($cardData['auto_type'] !== '') {
                            $firstAT = strtolower($cardData['auto_type'][0]);

                            if ($firstAT === 's') {
                                $autoTypeName = 'Sticker';
                            } else if ($firstAT === 'f') {
                                $autoTypeName = 'Full Card Sticker';
                            } else if ($firstAT === 'r') {
                                $autoTypeName = 'Relic Only';
                            } else if ($firstAT === 'h') {
                                $autoTypeName = 'Hybrid';
                            } else {
                                $autoTypeName = 'On-Card';
                            }
                        }

                        if ($autoTypeName !== '' && isset($csAutoTypesMap[$autoTypeName])) {
                            $cardData['auto_type'] = $csAutoTypesMap[$autoTypeName];
                        } else {
                            $cardData['auto_type'] = null;
                        }

                        $relicTypeName = '';

                        if ($cardData['relic_type'] !== '') {
                            $firstAT = strtolower($cardData['relic_type'][0]);

                            if ($firstAT === 'c') {
                                $relicTypeName = 'Cut Signature';
                            } else if ($firstAT === 'p') {
                                $relicTypeName = 'Player Worn';
                            } else if ($firstAT === 'm') {
                                $relicTypeName = 'Match Worn';
                            } else if ($firstAT === 't') {
                                $relicTypeName = 'Training Worn';
                            } else if ($firstAT === 'e') {
                                $relicTypeName = 'Event Used';
                            } else if ($firstAT === 'a') {
                                $relicTypeName = 'Authenticated';
                            } else {
                                $relicTypeName = 'Game Used';
                            }
                        }

                        if ($relicTypeName !== '' && isset($csRelicTypesMap[$relicTypeName])) {
                            $cardData['relic_type'] = $csRelicTypesMap[$relicTypeName];
                        } else {
                            $cardData['relic_type'] = null;
                        }

                        if (!$cardData['auto_total'] || $cardData['auto_total'] < 0) {
                            $cardData['auto_total'] = 0;
                        }

                        for ($ri = 1; $ri < 26; $ri++) {
                            $cardData["RexVar{$ri}"] = ($sht_map["RexVar{$ri}"] !== false) ? self::getRealValue($sheetRowValue[$sht_map["RexVar{$ri}"]]) : '';
                        }

                        for ($ri = 1; $ri < 21; $ri++) {
                            $cardData["quantity_{$ri}"] = ($sht_map["Quantity {$ri}"] !== false) ? self::getRealValue($sheetRowValue[$sht_map["Quantity {$ri}"]]) : 0;
                            if (empty($cardData["quantity_{$ri}"])) {
                                $cardData["quantity_{$ri}"] = 0;
                            }
                        }

                        for ($ri = 1; $ri <= 60; $ri++) {
                            $cardData["quantity_parallel_{$ri}"] = ($sht_map["Parallel {$ri}"] !== false) ? (int)self::getRealValue($sheetRowValue[$sht_map["Parallel {$ri}"]]) : 0;
                        }

                        for ($ri = 1; $ri < 11; $ri++) {
                            $cardData["alternate_quantity_{$ri}"] = ($sht_map["Alternate Quantity {$ri}"] !== false) ? self::getRealValue($sheetRowValue[$sht_map["Alternate Quantity {$ri}"]]) : 0;
                            if (empty($cardData["alternate_quantity_{$ri}"])) {
                                $cardData["alternate_quantity_{$ri}"] = 0;
                            }
                        }

                        $cardData['alternate'] = ($sht_map['Alternate'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Alternate']]) : '';
                        $cardData['exclude_from_checklist'] = ($sht_map['Exclude From Checklist'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Exclude From Checklist']]) : '';
                        $cardData['do_not_compose'] = ($sht_map['Do Not Compose'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Do Not Compose']]) : '';
                        $cardData['total_card_quantity'] = ($sht_map['Total Card Quantity'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Total Card Quantity']]) : '';

                        $cardData['pickup_image_front'] = strtoupper(trim($cardData['pickup_image_front']));
                        $cardData['pickup_image_back'] = strtoupper(trim($cardData['pickup_image_back']));
                        $cardData['topps_card_id'] = trim($sheetRowValue[$sht_map['Card ID']]);
                        $cardData['card_panel_id_char'] = trim($sheetRowValue[$sht_map['Panel ID']]);
                        $cardData['inactive'] = ($sht_map['Inactive'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Inactive']]) : '';

                        if (!empty($cardData['inactive'])) {
                            $cardData['inactive'] = '1';
                        }

                        if (empty($cardData['card_panel_id_char'])) {
                            $cardData['card_panel_id_char'] = 'A';
                        }

                        $cardData['subset_panel_id'] = self::getSubsetPanelIDFromName($cardData['card_panel_id_char'], $cardData['subset_id']);
                        $cardData['plate_id'] = ($sht_map['Plate Change ID'] !== false) ? self::getRealValue($sheetRowValue[$sht_map['Plate Change ID']]) : '';

                        if ($cardData['plate_id'] == '' || !is_numeric($cardData['plate_id'])) {
                            $cardData['plate_id'] = '1';
                        }

                        if (isset($cardData['card_orientation'])) {
                            $cardData['card_orientation'] = self::setCardOrientation($cardData['card_orientation']);
                        }

                        $cardData['board'] = self::setBoard($cardData['board']); // ensure board properly formatted

                        $cardID = self::checkCardExists($cardData['topps_card_id'], $cardData['subset_id']);

                        if (!$cardID) {
                            // create card in cards table
                            $cardID = self::setCardsTable($cardData['topps_card_id'], $cardData['subset_id'], 'INSERT INTO');
                        }

                        $cardData['card_id'] = $cardID;
                        self::$cards_in_this_subject_list[] = $cardID;
                        if (!in_array($cardData['subset_id'], self::$subsets_in_this_subject_list)) {
                            self::$subsets_in_this_subject_list[] = $cardData['subset_id'];
                        }

                        $cardData['card_panel_id'] = self::setCardsPanelsTable($cardData, $cardID);

                        if (isset($previousCardID) && $previousCardID == $cardData['topps_card_id'] && $cardData['card_panel_id_char'] == $previousPanelID) {
                            if ($previousPlateID == $cardData['plate_id']) {
                                if (!isset($previousSubjectID))
                                    $cardData['subject_id'] = 1;
                                else {
                                    $cardData['subject_id'] = $previousSubjectID;
                                    $cardData['subject_id']++;
                                }
                            } else {
                                $cardData['subject_id'] = 1;
                            }
                        } else {
                            $cardData['subject_id'] = 1;
                        }

                        $cardSubject = self::$cardSubjectsTable->fetchByPanelSubjectPlate($cardData['card_panel_id'], $cardData['subject_id'], $cardData['plate_id']);

                        $previousCardID = $cardData['topps_card_id'];
                        $previousPlateID = $cardData['plate_id'];
                        $previousSubjectID = $cardData['subject_id'];
                        $previousPanelID = $cardData['card_panel_id_char'];

                        $force_update_necessary = false;

                        $pickup_card_front_is_new = ($cardSubject['pickup_card_front'] != $cardData['pickup_card_front']);
                        $pickup_card_back_is_new = ($cardSubject['pickup_card_back'] != $cardData['pickup_card_back']);
                        $update_pickup_card_back = false;
                        $update_pickup_card_front = false;

                        if ($cardData['subject_id'] === 1 || !isset($pickup_card_set_for_card_group_back)) {
                            $pickup_card_set_for_card_group_back = false;
                            $pickup_card_set_for_card_group_front = false;

                            $previous_pickup_card_unset_front = false;
                            $previous_pickup_card_unset_back = false;
                        }

                        if ($pickup_card_back_is_mapped && !$pickup_card_set_for_card_group_back) {
                            if (!empty($cardData['pickup_card_back'])) {
                                $pickup_card_set_for_card_group_back = true;
                            } else {
                                $previous_pickup_card_unset_back = true;
                            }

                            if ($pickup_card_back_is_new || $previous_pickup_card_unset_back) {
                                $update_pickup_card_back = true;
                            }
                        }

                        if ($pickup_card_front_is_mapped && !$pickup_card_set_for_card_group_front) {
                            if (!empty($cardData['pickup_card_front'])) {
                                $pickup_card_set_for_card_group_front = true;
                            } else {
                                $previous_pickup_card_unset_front = true;
                            }

                            if ($pickup_card_front_is_new || $previous_pickup_card_unset_front) {
                                $update_pickup_card_front = true;
                            }
                        }

                        if ($update_pickup_card_back || $update_pickup_card_front) {
                            $force_update_necessary = true;
                        }

                        if ($cardSubject
                            && !self::update_necessary($cardSubject, $cardData)
                            && empty($cardSubject['force_sl_refresh'])
                            && !$force_update_necessary) {
                            continue; // subject has not been updated.. no need to update
                        }

                        $ret_subject = self::setCardsSubjectsTable($cardData, $project['code'], self::$subsets_cache[$sub_unq_str], $cardSubject);

                        $cardData['subject_sides'] = $ret_subject['subject_sides'];
                        $cardData['cs_id_in_db'] = $ret_subject['cs_id_in_db'];

                        if ($cardData['subject_id'] == 1
                            && (!isset($cardData['card_orientation']) || !self::is_column_locked($ret_subject['cs_id_in_db'], "orientation", $cardData['card_orientation']))) {
                            self::setCardPanelsOrientation($cardData);
                        }

                        if ($update_pickup_card_front &&
                            self::is_column_locked($ret_subject['cs_id_in_db'], "pickup_card_front", $cardData['pickup_card_front'])) {
                            $update_pickup_card_front = false;
                        }

                        if ($update_pickup_card_back &&
                            self::is_column_locked($ret_subject['cs_id_in_db'], "pickup_card_back", $cardData['pickup_card_back'])) {
                            $update_pickup_card_back = false;
                        }

                        self::dispatch_pu_card_if_required($cardData, $update_pickup_card_back, $update_pickup_card_front);

                        $current_cs_inactive = (!empty($cardSubject['inactive'])) ? '1' : '';
                        $is_active_change = $cardData['inactive'] != $current_cs_inactive;
                        self::setCardsRow($cardData, $is_active_change);

                        self::setCardsImagesTable($cardData); // create card image records based off of subset_images
                        self::setCardImagesTable($cardData, $ret_subject['cs_id_in_db'], $needs_refresh_next); // parse pickups and enter into card images

                        if ($cardSubject['force_sl_refresh'] != $needs_refresh_next) {
                            self::set_force_refresh($ret_subject['cs_id_in_db'], $needs_refresh_next);
                        }
                    }

                    if ($num_subject_processed % 250 == 0) {
                        echo memory_get_usage(true);
                    }

                    echo ' '; // force garbage collection to clean up.. hack for old php versions

                    $num_subject_processed++;
                }
            }
        }

        self::deactivateCardsNotInThisList($projectId);
        self::check_changed_pu_variables_are_pu_card_sources();
        self::check_if_new_subjected_added_to_approved_group();
        self::send_relic_changes_email();
        self::create_job_jackets_for_new_adds();

        $time_end = microtime(true);
        $time = $time_end - $time_start;

        if (count(self::$updated_boards)) {
            foreach (self::$updated_boards as $board_num_ => $ta) {
                DashCronAPI::create_refresh_queue_entry_by_board(self::$projectId, $board_num_, 151, false);
            }
        }

        if (count(self::$updated_subsets)) {
            foreach (self::$updated_subsets as $updated_subset_id_ => $taa) {
                if (!isset(self::$updated_subsets_images[$updated_subset_id_])) {
                    DashCronAPI::create_refresh_queue_entry_by_subset($updated_subset_id_,
                        false, 151, false, true);
                }
            }
        }

        if (count(self::$updated_subsets_images)) {
            foreach (self::$updated_subsets_images as $updated_subset_id_image_ => $taaa) {
                DashCronAPI::create_refresh_queue_entry_by_subset($updated_subset_id_image_,
                    true, 151, false, true);
            }
        }

        self::send_robot_triggers();
        self::reset_proof_group_milestones();
        $boardNumbersEndUpload = self::$project->getBoardNumbers(null);
        self::sendNewBoardNotification($boardNumbersAtStartUpload, $boardNumbersEndUpload);

        /*foreach (self::$subsets_with_new_image_records as $subsetIdWithNewImage) {
            mysql_query("INSERT INTO proofgroup_milestones_updated_events SET created = NOW(), subset_id={$subsetIdWithNewImage}, milestone_system_name='img_supp'");
        }*/

        echo "<br/>\n Time (after excel object load - inner loop including emails): {$time} <br/>\n";
    }

    private static function sendNewBoardNotification($startBoardNumbers, $endBoardNumbers)
    {
        // if new boards were created on upload, and pace job parts have been assigned to other boards,
        // send notification email
        $newBoardNumbers = array_diff($endBoardNumbers, $startBoardNumbers);

        if (count($newBoardNumbers)) {
            $boardNumbersWithPartsAssignedProject = self::$project->boardNumbersWithPaceJobPartsAssigned();

            if (count($boardNumbersWithPartsAssignedProject)) {
                $newBoardNumbersNoPartsAssigned = array_diff($newBoardNumbers, $boardNumbersWithPartsAssignedProject);

                if (count($newBoardNumbersNoPartsAssigned)) {
                    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
                    Zend_Mail::setDefaultTransport($transport);
                    $mail = new Zend_Mail();
                    $mail->setFrom("noreply@rex3.com", "Topps Card Factory");

                    if (TCF_APP_ENV === 'PROD' && !empty(self::$project['production_coordinator'])) {
                        $usersTable = new Users();
                        $coord = $usersTable->fetchById(self::$project['production_coordinator'], true);

                        if ($coord) {
                            $mail->addTo($coord['email'], "{$coord['first_name']} {$coord['last_name']}");
                        }
                    } else {
                        $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
                    }

                    $mail->setSubject(self::$project['code'] . " - New Board Created");
                    $emailBody = "The following boards were created on SL upload after parts were already assigned to other boards.<br/><br/>";

                    foreach ($newBoardNumbersNoPartsAssigned as $newBoardNumber) {
                        $emailBody .= "<b>{$newBoardNumber}</b><br/>";
                    }

                    $mail->setBodyHtml($emailBody);

                    try {
                        $mail->send();
                    } catch (Exception $e) {
                        error_log($e);
                        $notT = new Notifications();
                        $notT->createFromZendMail($mail);
                    }
                }
            }
        }
    }

    public static function dispatch_pu_card_if_required($cardData, $update_pickup_card_back, $update_pickup_card_front)
    {
        if ($update_pickup_card_back && $update_pickup_card_front) {
            self::setPickupCard($cardData, 'FB');
        } else if ($update_pickup_card_back) {
            self::setPickupCard($cardData, 'B');
        } else if ($update_pickup_card_front) {
            self::setPickupCard($cardData, 'F');
        }
    }

    public static function reset_proof_group_milestones()
    {
        $subs_reset_json = json_encode(self::$subsets_to_reset_proof_group_milestones);

        $call_url = URL_APPLICATION_BASE . "Scheduling/class.ScheduleAPI.php";

        $reqs = array(
            'reset_actual_dates_for_group_from_sl' => 1,
            'project_id' => self::$projectId,
            'subsets' => $subs_reset_json,
            'api_req' => '1'
        );

        curl_request_no_response($call_url, $reqs);
    }

    public static function set_force_refresh($cs_id, $bool_v = '1')
    {
        mysql_query("UPDATE card_subjects SET force_sl_refresh={$bool_v} WHERE id={$cs_id}");
    }

    public static function update_necessary($card_subject, $cardData)
    {
        $insertData = self::map_columns_($cardData);
        $changed = false;

        foreach ($insertData as $k => $v) {
            if (!isset($card_subject[$k])
                || $v != $card_subject[$k]) {

                if (in_array($k, self::$doNotTrackInsertData)) {
                    continue;
                }

                if ($card_subject
                    && array_key_exists($k, $card_subject)
                    && in_array($k, self::$nullableCardSubjectCols)
                    && $card_subject[$k] === null
                    && is_object($v)) {
                    // old and new cols are both null, so don't require an update
                    // this is required because of the way zenddb uses zend_db_expr(null)
                    continue;
                }

                if ($card_subject && self::is_column_locked($card_subject['id'], $k, $v, false, false)) {
                    // column is locked and cannot be updated
                    // do not mark as having a necessary update
                    continue;
                }

                $changed = true;

                self::$detailed_change_tracker[$card_subject['id']]['changes'][] = array(
                    'c' => $k, // column name
                    'p' => $card_subject[$k], // previous value
                    'n' => $v, // new value
                    //'csp' => $card_subject,
                );
            }
        }

        return $changed;
    }

    public static function refresh_necessary($card_subject, $insertData)
    {
        $trackedColumns = array(
            'card_panel_id', 'subject_number', 'plate_number', 'card_number', 'first_name',
            'last_name', 'team', 'position', 'card_title', 'form', 'board', 'inactive', 'legal',
            'orientation',
            'sell_sheet', 'sell_sheet_image',
            'rex_var_1', 'rex_var_2', 'rex_var_3', 'rex_var_4', 'rex_var_5', 'rex_var_6', 'rex_var_7',
            'rex_var_8', 'rex_var_9', 'rex_var_10', 'rex_var_11', 'rex_var_12', 'rex_var_13', 'rex_var_14',
            'rex_var_15', 'rex_var_16', 'rex_var_17', 'rex_var_18', 'rex_var_19', 'rex_var_20', 'rex_var_21',
            'rex_var_22', 'rex_var_23', 'rex_var_24', 'rex_var_25',
            'prospect', 'multi_signer', 'sell_sheet', 'inscription', 'box_image',
            'alternate', 'exclude_from_checklist', 'do_not_compose',
            'pickup_image_front', 'pickup_image_back', 'pickup_variable_front', 'pickup_variable_back', 'pickup_card_front',
            'pickup_card_back',
        );

        foreach ($insertData as $k => $v) {
            if (array_key_exists($k, $card_subject)
                && $v != $card_subject[$k]
                && in_array($k, $trackedColumns)) {
                return true;
            }
        }

        return false;
    }

    public static function send_relic_changes_email()
    {
        if (count(self::$relic_changes) === 0) {
            return;
        }

        $project = self::$project;
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->setFrom("noreply@rex3.com", "Topps Card Factory");

        if (TCF_APP_ENV === 'PROD' && $project['code'] !== '99ZZZZ') {
            $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
            $mail->addTo("JDavitt@collectfanatics.com", "Jennifer Davitt");

            $rgRec = mysql_query("SELECT u.*
                                FROM roles ro
                                INNER JOIN user_roles ur ON ro.id = ur.role_id
                                INNER JOIN users u ON ur.user_id = u.id
                                WHERE
                                    ro.role_name='Relic Coordinator'
                                    AND u.active=1");

            while ($uRelc = mysql_fetch_assoc($rgRec)) {
                $mail->addTo($uRelc['email'], "{$uRelc['first_name']} {$uRelc['last_name']}");
            }
        }

        $mail->setSubject("{$project['code']} - Subject List Upload Relic and Auto Changes");
        $emailBody = "The following changes were made to relic or auto related subsets on the last SL upload. <br/><br/>";

        foreach (self::$relic_changes as $sub_unq_str => $changes_arr) {
            $subset_arr = self::$subsets_cache[$sub_unq_str];
            $emailBody .= "<b>{$subset_arr['name']}</b> <br/><br/>";

            foreach ($changes_arr as $change_type => $changes) {

                if ($change_type === 'subject_added') {
                    $emailBody .= "<u>Subject Added</u> <br/>";
                } else if ($change_type === 'status') {
                    $emailBody .= "<u>Status Change</u> <br/>";
                } else if ($change_type === 'team') {
                    $emailBody .= "<u>Team Update</u> <br/>";
                } else if ($change_type === 'alternate') {
                    $emailBody .= "<u>Alternate Update</u> <br/>";
                } else if ($change_type === 'total_card_quantity') {
                    $emailBody .= "<u>Total Card Quantity Update</u> <br/>";
                }

                $emailBody .= "<table cellpadding='4'>";
                $emailBody .= "<tr><th>Name</th><th>Card</th><th>Panel</th><th>Plate</th>";
                if ($change_type !== 'subject_added') {
                    $emailBody .= "<th>New Value</th><th>Previous Value</th>";
                }
                $emailBody .= "</tr>";
                foreach ($changes as $change) {
                    if ($change_type === 'subject_added') {
                        $change['new'] = "";
                    }
                    $emailBody .= "<tr><td>{$change['player_name']}</td><td>{$change['topps_card_id']}</td><td>{$change['panel']}</td><td>{$change['plate']}</td>";
                    if ($change_type !== 'subject_added') {
                        $emailBody .= "<td>{$change['new']}</td><td>{$change['old']}</td>";
                    }
                    $emailBody .= "</tr>";
                }
                $emailBody .= "</table>";

                $emailBody .= "<br/>";
            }
        }

        $mail->setBodyHtml($emailBody);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function deactivateCardsNotInThisList($projectId)
    {
        if (!empty(self::$cardsTable)) {
            $cardsTable = self::$cardsTable;
        } else {
            $cardsTable = new Cards();
        }

        $cards_to_deactivate_str = "";
        $cards = $cardsTable->fetchByProject($projectId, true);

        while ($card = mysql_fetch_assoc($cards)) {
            if (!in_array($card['subset_id'], self::$subsets_in_this_subject_list)) {
                continue;
            }

            if (!empty($card['common'])) {
                continue;
            }

            if (!in_array($card['card_id'], self::$cards_in_this_subject_list)) {
                $cards_to_deactivate_str .= "'{$card['card_id']}',";

                self::$changedInactiveSubjectsArr[] = array('player_first_name' => '', 'player_last_name' => '',
                    'panel_code' => '',
                    'subset' => $card['subset_id'], 'changeType' => 'updated', 'inactive' => 'Missing -> Inactive',
                    'plate_id' => '', 'topps_card_id' => $card['topps_card_id']);

                self::$subsets_to_reset_proof_group_milestones[$card['subset_id']] = true;

                self::updateCardActiveStatusEvent($card['card_id'], 0);
            }
        }

        $cards_to_deactivate_str = substr($cards_to_deactivate_str, 0, -1);
        mysql_query("UPDATE cards SET active='0' WHERE id IN ({$cards_to_deactivate_str})");
    }

    public static function get_active_column_val($inactive)
    {
        if (!empty($inactive)) {
            return '0';
        }

        return '1';
    }

    public static function setCardsActiveColumn($cardData)
    {

        $active = self::get_active_column_val($cardData['inactive']);

        if (isset($cardData['card_id'])) {
            mysql_query("UPDATE cards SET active={$active}
                         WHERE id={$cardData['card_id']}");

            self::updateCardActiveStatusEvent($cardData['card_id'], $active);
        } else {
            mysql_query("UPDATE cards SET active={$active}
                         WHERE
                            topps_card_id='{$cardData['topps_card_id']}'
                            AND subset_id={$cardData['subset_id']}");

            $resCard = mysql_query("select id as card_id from cards where topps_card_id='{$cardData['topps_card_id']}' AND subset_id={$cardData['subset_id']}");
            $rowCard = mysql_fetch_assoc($resCard);

            if ($rowCard) {
                self::updateCardActiveStatusEvent($rowCard['card_id'], $active);
            }
        }

        return $active;
    }

    public static function setCardsComposeColumn($cardData)
    {
        $dnc = self::expandDoNotCompose($cardData['do_not_compose']);
        if (isset($cardData['card_id'])) {
            mysql_query("UPDATE cards SET do_not_compose='{$dnc}'
                         WHERE id={$cardData['card_id']}");
        } else {
            mysql_query("UPDATE cards SET do_not_compose='{$dnc}'
                         WHERE
                            topps_card_id='{$cardData['topps_card_id']}'
                            AND subset_id={$cardData['subset_id']}");
        }
    }

    public static function setCardsRow($cardData, $is_active_change = false)
    {
        $update_str = '';

        if (!self::is_column_locked($cardData['cs_id_in_db'], "inactive", $cardData['inactive'])) {
            $active = self::get_active_column_val($cardData['inactive']);
            $update_str .= "active={$active}";

            if ($is_active_change
                && isset($cardData['subset_id'])
                && isset(self::$subsets_cache[$cardData['sub_unq_str']]['is_relic'])
                && self::$subsets_cache[$cardData['sub_unq_str']]['is_relic']) {
                if ($active == 1) {
                    self::$relic_changes[$cardData['sub_unq_str']]['status'][(string)($cardData['topps_card_id'])] = array('update_type' => 'status', 'panel' => $cardData['card_panel_id_char'], 'plate' => $cardData['plate_id'], 'player_name' => "{$cardData['player_first_name']} {$cardData['player_last_name']}", 'topps_card_id' => $cardData['topps_card_id'], 'new' => 'Active', 'old' => 'Inactive');
                } else {
                    self::$relic_changes[$cardData['sub_unq_str']]['status'][(string)($cardData['topps_card_id'])] = array('update_type' => 'status', 'panel' => $cardData['card_panel_id_char'], 'plate' => $cardData['plate_id'], 'player_name' => "{$cardData['player_first_name']} {$cardData['player_last_name']}", 'topps_card_id' => $cardData['topps_card_id'], 'new' => 'Inactive', 'old' => 'Active');
                }
            }

            if ($is_active_change) {
                self::updateCardActiveStatusEvent($cardData['card_id'], $active);
            }
        }

        if (!self::is_column_locked($cardData['cs_id_in_db'], "do_not_compose", $cardData['do_not_compose'])) {
            if (!empty($update_str)) {
                $update_str .= ', ';
            }
            $dnc = self::expandDoNotCompose($cardData['do_not_compose']);
            $update_str .= "do_not_compose='{$dnc}'";
        }

        mysql_query("UPDATE cards SET {$update_str}
                     WHERE id={$cardData['card_id']}");
    }

    public static function expandDoNotCompose($dnc)
    {
        if (!empty($dnc) && strpos($dnc, "_") === false) {
            $dnc = self::$project['code'] . '_' . $dnc;
        }
        return $dnc;
    }

    public static function set_card_subject_board($cs_id, $board_num)
    {
        mysql_query("UPDATE card_subjects SET board={$board_num} WHERE id={$cs_id}");
    }

    private static function has_board_been_proofed($subset_id, $board_num)
    {
        $cacheKey = "{$subset_id}_{$board_num}";

        if (array_key_exists($cacheKey, self::$hasBoardBeenProofedCache)) {
            return self::$hasBoardBeenProofedCache[$cacheKey];
        }

        $res = mysql_query("SELECT
                                ca.topps_card_id,
                                psp.status,
                                ps.id AS proof_set_id
                            FROM projects p
                            INNER JOIN components c ON p.id = c.project_id
                            INNER JOIN subsets s ON c.id = s.component_id
                                                 AND s.proof_by_board='1'
                            INNER JOIN subset_panels sp ON s.id = sp.subset_id
                            INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                                      AND cp.board='{$board_num}'
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN
                                proof_set_pages psp ON psp.project_code = p.code
                                                    AND psp.topps_card_id = ca.topps_card_id
                                                    AND psp.is_blank='0'
                            INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                                     AND ps.date_published!='0000-00-00 00:00:00'
                                                     AND ps.licensor_num='0'
                            WHERE
                                s.id='{$subset_id}'
                                AND ca.active='1'
                            ORDER BY psp.id DESC");

        self::$hasBoardBeenProofedCache[$cacheKey] = mysql_num_rows($res) > 0;
        return self::$hasBoardBeenProofedCache[$cacheKey];
    }

    public static function setPickupCard($cardData, $side_to_update)
    {
        if (empty(self::$cardPanelsTable)) {
            self::$cardPanelsTable = new CardPanels();
        }

        $side_to_update = strtoupper($side_to_update);
        $to_update_array = array();
        $target_name = self::$project['code'] . '_' . $cardData['topps_card_id'] . $cardData['card_panel_id_char'];

        if ($side_to_update === 'FB') {
            $to_update_array['pickup_card_front'] = PickupCardHelper::expandPickupCardName($cardData['pickup_card_front'], $target_name . 'F');
            $to_update_array['pickup_card_back'] = PickupCardHelper::expandPickupCardName($cardData['pickup_card_back'], $target_name . 'B');
        } else if ($side_to_update === 'F' || $side_to_update === 'B') {
            $disp = ($side_to_update === 'F') ? 'front' : 'back';
            $to_update_array["pickup_card_{$disp}"] = PickupCardHelper::expandPickupCardName($cardData["pickup_card_{$disp}"], $target_name . $side_to_update);
        } else {
            return;
        }

        $where = self::$cardPanelsTable->getAdapter()->quoteInto('id = ?', $cardData['card_panel_id']);
        self::$cardPanelsTable->update($to_update_array, $where);
    }

    public static function setCardPanelsOrientation($cardData, $update_cumulus = true, $subset_arr = null)
    {
        if (empty(self::$cardPanelsTable)) {
            self::$cardPanelsTable = new CardPanels();
        }

        if (!empty($cardData['inactive'])) {
            $inactive_flag = ' (Inactive)';
        } else {
            $inactive_flag = '';
        }

        if (isset($cardData['card_orientation'])) {
            $insertData = array();
            $insertData['orientation'] = $cardData['card_orientation'];
        }

        if (isset($cardData['board'])) {
            $res = mysql_query("SELECT board FROM card_panels WHERE id='{$cardData['card_panel_id']}'");
            $row = mysql_fetch_assoc($res);

            if ($subset_arr) {
                $sub__ = $subset_arr;
            } else {
                $sub__ = self::$subsets_cache[$cardData['sub_unq_str']];
            }

            if ($row['board'] == $cardData['board']) {
                // if board is the same, no update is needed
            } else if (empty($sub__['proof_by_board']) && !empty($cardData['board'])) {
                self::$generic_errors[] = "{$cardData['topps_card_id']}{$inactive_flag} - Subset not set to proof by board. Board request was ignored.";
                self::set_card_subject_board($cardData['cs_id_in_db'], $row['board']); // reset card_subjects, which was already updated
            } else if ($row['board'] == 0 || !self::has_board_been_proofed($cardData['subset_id'], $cardData['board'])) {
                // if board has never been set, we can always update it
                // if it has been set, but never composed, we can also update it
                if (!isset($insertData)) {
                    $insertData = array();
                }

                $insertData['board'] = $cardData['board'];
                $existingBoardNum = (int)$row['board'];
                $newBoardNum = (int)$insertData['board'];

                if ($existingBoardNum !== $newBoardNum) {
                    if ($newBoardNum) {
                        self::$updated_boards[$newBoardNum] = true;

                        if (!isset(self::$boardsWithNewAdds[$newBoardNum])) {
                            self::$boardsWithNewAdds[$newBoardNum] = true;
                        }
                    }

                    if ($existingBoardNum) {
                        self::$updated_boards[$existingBoardNum] = true;
                    }
                }
            } else {
                // if it has been set and composed.. we cannot update
                self::$generic_errors[] = "{$cardData['topps_card_id']}{$inactive_flag} - Previous board already composed. This request was ignored.";
                self::set_card_subject_board($cardData['cs_id_in_db'], $row['board']); // reset card_subjects, which was already updated
            }
        }

        if (isset($insertData)) {
            $where[] = self::$cardPanelsTable->getAdapter()->quoteInto('id = ?', (string)($cardData['card_panel_id']));
            self::$cardPanelsTable->update($insertData, $where);
        }
    }

    public static function getRealValue($value)
    {
        $value = trim($value);

        //fields starting with TBD are to be considered blank
        if (stripos($value, 'tbd') === 0) {
            $value = '';
        }

        return $value;
    }
}
