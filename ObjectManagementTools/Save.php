<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.Roles.php');
require_once('../includes/class.SubsetImagePlates.php');
require_once('../includes/class.ImagePlates.php');
require_once('../includes/class.ProofSets.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');
require_once('../includes/class.Users.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../includes/class.CardPanelOptionGetters.php');
require_once('../includes/class.ProjectSubscriptions.php');
require_once('../includes/FourAllCategories.php');
require_once('../includes/class.PCRRequests.php');

class SaveEdit
{
    protected static function returnProjectAdminResponse($message, $isError)
    {
        echo json_encode(array(
            'error' => $isError,
            'message' => $message,
        ));

        exit();
    }

    public static function deletePanel($subset_panel_id)
    {
        if (!$subset_panel_id) {
            self::returnProjectAdminResponse('No subset panel ID provided.', true);
        }

        $resCardPanel = mysql_query("select id from card_panels where subset_panel_id={$subset_panel_id} limit 1");

        if (mysql_num_rows($resCardPanel) > 0) {
            self::returnProjectAdminResponse('Cannot delete a panel that has cards assigned to it.', true);
        }

        $subsetPanelsTable = new SubsetPanels();
        mysql_query("UPDATE subset_panels SET num_images_front=0, num_images_back=0 WHERE id={$subset_panel_id}");
        $ci_changes = self::editCardImagesAfterSubsetPanelEdit($subset_panel_id, false);

        $subsetPanel_ = $subsetPanelsTable->fetchById($subset_panel_id);
        $subset_id = $subsetPanel_->subset_id;
        $subsetPanel_->delete();

        self::update_schedule_after_edit($subset_id);

        echo json_encode($ci_changes);
        return true;
    }

    public static function setCardVariableNotRequiredSpinedBack(&$insertData, $subset_id)
    {
        $subsetsTable = new Subsets();
        $subset_o = $subsetsTable->fetchById($subset_id);
        if ($subset_o && $subset_o->isCardTypeSpined()) {
            $insertData['variables_not_required_back'] = 1;
        }
    }

    public static function addSubsetPanel($subset_id, $panel_code, $panel_name, $num_images_front, $num_images_back,
                                          $default_frame_front_vertical, $default_frame_front_horizontal,
                                          $default_frame_back_vertical, $default_frame_back_horizontal, $plateArray,
                                          $userid, $vars_not_req_front, $vars_not_req_back, $plateArray_back,
                                          $comp_not_req_front, $comp_not_req_back)
    {

        if (empty($num_images_front) && $num_images_front != '0') $num_images_front = '0';
        if (empty($num_images_back) && $num_images_back != '0') $num_images_back = '0';
        if (empty($vars_not_req_front)) {
            $vars_not_req_front = '0';
        }
        if (empty($vars_not_req_back)) {
            $vars_not_req_back = '0';
        }
        if (empty($comp_not_req_front)) {
            $comp_not_req_front = '0';
        }
        if (empty($comp_not_req_back)) {
            $comp_not_req_back = '0';
        }

        $subsetPanelsTable = new SubsetPanels();

        $insertData['subset_id'] = $subset_id;
        $insertData['panel_code'] = $panel_code;
        $insertData['panel_name'] = $panel_name;
        $insertData['num_images_front'] = $num_images_front;
        $insertData['num_images_back'] = $num_images_back;
        $insertData['default_frame_front_vertical'] = $default_frame_front_vertical;
        $insertData['default_frame_front_horizontal'] = $default_frame_front_horizontal;
        $insertData['default_frame_back_vertical'] = $default_frame_back_vertical;
        $insertData['default_frame_back_horizontal'] = $default_frame_back_horizontal;
        $insertData['variables_not_required_front'] = $vars_not_req_front;
        $insertData['variables_not_required_back'] = $vars_not_req_back;
        $insertData['composition_not_required_front'] = $comp_not_req_front;
        $insertData['composition_not_required_back'] = $comp_not_req_back;

        if (!empty($insertData['default_frame_front_vertical'])) {
            $insertData['default_frame_front_vertical_at'] = date('Y-m-d H:i:s');
        }

        if (!empty($insertData['default_frame_front_horizontal'])) {
            $insertData['default_frame_front_horizontal_at'] = date('Y-m-d H:i:s');
        }

        if (!empty($insertData['default_frame_back_vertical'])) {
            $insertData['default_frame_back_vertical_at'] = date('Y-m-d H:i:s');
        }

        if (!empty($insertData['default_frame_back_horizontal'])) {
            $insertData['default_frame_back_horizontal_at'] = date('Y-m-d H:i:s');
        }

        self::setCardVariableNotRequiredSpinedBack($insertData, $subset_id);

        //do insert
        $id = $subsetPanelsTable->insert($insertData);

        //self::updateCardPanelsAfterSubsetPanelAdd($subset_id, $id);
        $ci_changes = self::editCardImagesAfterSubsetPanelEdit($id, false);

        $subsetImagePlates = new SubsetImagePlates();
        $data_array = array();

        foreach (array('F' => explode(',', $plateArray), 'B' => explode(',', $plateArray_back)) as $plate_side => $pArray) {
            for ($i = 0, $max_i = count($pArray); $i < $max_i; $i++) {
                unset($data_array);
                $data_array = array(
                    "subset_panel_id" => $id,
                    "image_plate_id" => $pArray[$i],
                    "updated_by" => $userid,
                    "subset_panel_side" => $plate_side
                );

                if ($pArray[$i] && is_numeric($pArray[$i]))
                    $subsetImagePlates->insert($data_array);
            }
        }

        self::update_schedule_after_edit($subset_id);

        self::addAutomaticImagePlatesIfRequired($id, $userid);

        echo json_encode(array('new_subset_panel_id' => $id, 'si_changes' => $ci_changes));
        return true;
    }

    public static function addDefaultSubsetPanels($cardType, $subset_id, $echo_panels = true)
    {
        $subsetPanelsTable = new SubsetPanels();
        $new_subset_panels = array();

        $card_type_res = mysql_query("SELECT * FROM basic_card_types WHERE `name`='{$cardType}'");
        $card_type_row = mysql_fetch_assoc($card_type_res);

        if ($card_type_row)
            $card_type_id = $card_type_row['id'];
        else
            $card_type_id = 1;

        $default_panel_info = array(
            'panel_code' => 'A',
            'num_images_front' => 1,
            'num_images_back' => 0,
            'variables_not_required_front' => 0,
            'variables_not_required_back' => 0,
            'composition_not_required_front' => 0,
            'composition_not_required_back' => 0,
            'subset_id' => $subset_id,
            'card_type_required' => $card_type_id
        );

        $card_type_low = strtolower($cardType);

        if ($cardType === 'Gatefold Spined Bookcard') {
            $customizedPanels = array(
                array(
                    'panel_code' => 'A',
                    'variables_not_required_back' => 1,
                    'num_images_front' => 0,
                ),
                array(
                    'panel_code' => 'B',
                ),
                array(
                    'panel_code' => 'C',
                    'variables_not_required_back' => 1,
                    'num_images_front' => 0,
                )
            );

            foreach ($customizedPanels as $customizedPanel) {
                self::createSubsetPanel(
                    array_merge(
                        $default_panel_info,
                        $customizedPanel
                    ),
                    $new_subset_panels,
                    $subsetPanelsTable
                );
            }
        } else if (stripos($cardType, 'spine') !== false) {
            $new_panel_codes = array('L', 'R', 'O');
            foreach ($new_panel_codes as $npc) {
                $pan = $default_panel_info;
                $pan['panel_code'] = $npc;
                $pan['variables_not_required_back'] = 1;
                $pan['num_images_front'] = 0;
                $pan['id'] = $subsetPanelsTable->insert($pan);
                $ci_changes = self::editCardImagesAfterSubsetPanelEdit($pan['id'], false);
                array_unshift($new_subset_panels, $pan);
            }
        } else if (stripos($card_type_low, 'Hinged Book') !== false) {
            $num_hinged = substr($card_type_low, 0, 1);
            $new_panel_codes = array();

            if ($num_hinged == 2) $new_panel_codes = array('A', 'B');
            else if ($num_hinged == 3) $new_panel_codes = array('A', 'B', 'C');
            else if ($num_hinged == 4) $new_panel_codes = array('A', 'B', 'C', 'D');
            else if ($num_hinged == 5) $new_panel_codes = array('A', 'B', 'C', 'D', 'E');
            else if ($num_hinged == 6) $new_panel_codes = array('A', 'B', 'C', 'D', 'E', 'F');

            foreach ($new_panel_codes as $npc) {
                $pan = $default_panel_info;
                $pan['panel_code'] = $npc;
                $pan['num_images_front'] = 0;
                $pan['id'] = $subsetPanelsTable->insert($pan);
                $ci_changes = self::editCardImagesAfterSubsetPanelEdit($pan['id'], false);
                array_unshift($new_subset_panels, $pan);
            }
        } else {
            $a = $default_panel_info;
            $a['id'] = $subsetPanelsTable->insert($a);
            $new_subset_panels[] = $a;
        }

        self::update_schedule_after_edit($subset_id);

        foreach ($new_subset_panels as $new_subset_panel) {
            self::addAutomaticImagePlatesIfRequired($new_subset_panel['id'], 1);
        }

        if ($echo_panels)
            echo json_encode($new_subset_panels);
    }

    public static function createSubsetPanel($pan, &$new_subset_panels, $subsetPanelsTable)
    {
        $pan['id'] = $subsetPanelsTable->insert($pan);
        self::editCardImagesAfterSubsetPanelEdit($pan['id'], false);
        array_unshift($new_subset_panels, $pan);
    }

    public static function addAutomaticImagePlatesIfRequired($subsetPanelId, $userId)
    {
        $subsetPanelId = intval($subsetPanelId);
        $userId = intval($userId);

        if ($subsetPanelId) {
            $subsetPanels = new SubsetPanels();
            $subsetPanel = $subsetPanels->fetchById($subsetPanelId);

            if ($subsetPanel) {
                $project = $subsetPanel->getSubset()->getComponent()->getProject();

                if ($project) {
                    if ($project->isStarWarsProject() && ($subsetPanel->num_images_front > 0 || $subsetPanel->num_images_back > 0)) {
                        $imagesPlates = new ImagePlates();
                        $getEffect4C = $imagesPlates->fetchByActionLabel('Soft Edge Staging Req.');

                        if ($getEffect4C) {
                            $sidesToAdd = array();

                            if ($subsetPanel->num_images_front > 0) {
                                $sidesToAdd[] = 'F';
                            }

                            if ($subsetPanel->num_images_back > 0) {
                                $sidesToAdd[] = 'B';
                            }

                            if (count($sidesToAdd) > 0) {
                                $subsetImagePlates = new SubsetImagePlates();

                                foreach ($sidesToAdd as $side) {
                                    $existing = $subsetImagePlates->fetchBySubsetPanelAndPlate($subsetPanelId, $getEffect4C->id, $side);

                                    if (!$existing) {
                                        if (!$userId) {
                                            $userId = 1;
                                        }

                                        $subsetImagePlates->insert(array(
                                            'subset_panel_id' => $subsetPanelId,
                                            'subset_panel_side' => $side,
                                            'image_plate_id' => $getEffect4C->id,
                                            'updated_by' => $userId
                                        ));
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    public static function update_schedule_after_edit($subset_id, $project_id = null)
    {
        $subsets_to_update = array($subset_id => true);
        $subs_reset_json = json_encode($subsets_to_update);
        $call_url = URL_APPLICATION_BASE . "Scheduling/class.ScheduleAPI.php";

        if (!$project_id) {
            $res_pr = mysql_query("SELECT co.project_id
                                   FROM subsets su
                                   INNER JOIN components co ON su.component_id = co.id
                                   WHERE su.id={$subset_id}");
            $project_ = mysql_fetch_assoc($res_pr);
            $project_id = $project_['project_id'];
        }

        $reqs = array(
            'reset_actual_dates_for_group_from_sl' => 1,
            'project_id' => $project_id,
            'subsets' => $subs_reset_json,
            'api_req' => '1'
        );

        curl_request_no_response($call_url, $reqs);
    }

    public static function updateCardPanelsAfterSubsetPanelAdd($subsetId, $subsetPanelId)
    {

        $cardsTable = new Cards();
        $cardPanelsTable = new CardPanels();

        $cards = $cardsTable->fetchBySubset($subsetId);

        foreach ($cards as $card) {
            $insertData['card_id'] = $card->id;
            $insertData['subset_panel_id'] = $subsetPanelId;
            $card_panel_id = $cardPanelsTable->insert($insertData);
        }

        return true;
    }

    public static function editSubsetPanel($subset_panel_id, $panel_code, $panel_name, $num_images_front,
                                           $num_images_back, $default_frame_front_vertical,
                                           $default_frame_front_horizontal, $default_frame_back_vertical,
                                           $default_frame_back_horizontal, $vars_not_req_front, $vars_not_req_back,
                                           $comp_not_req_front, $comp_not_req_back)
    {

        if (empty($num_images_front) && $num_images_front != '0') $num_images_front = '0';
        if (empty($num_images_back) && $num_images_back != '0') $num_images_back = '0';
        if (empty($vars_not_req_front)) {
            $vars_not_req_front = '0';
        }
        if (empty($vars_not_req_back)) {
            $vars_not_req_back = '0';
        }
        if (empty($comp_not_req_front)) {
            $comp_not_req_front = '0';
        }
        if (empty($comp_not_req_back)) {
            $comp_not_req_back = '0';
        }

        $subsetPanelsTable = new SubsetPanels();

        $previousSubsetPanelInfo = $subsetPanelsTable->fetchById($subset_panel_id);
        $previous_num_images_front = $previousSubsetPanelInfo['num_images_front'];
        $previous_num_images_back = $previousSubsetPanelInfo['num_images_back'];
        $previous_variables_not_required_back = $previousSubsetPanelInfo['variables_not_required_back'];
        $previous_variables_not_required_front = $previousSubsetPanelInfo['variables_not_required_front'];
        $previous_composition_not_required_back = $previousSubsetPanelInfo['composition_not_required_back'];
        $previous_composition_not_required_front = $previousSubsetPanelInfo['composition_not_required_front'];

        $insertData['panel_code'] = $panel_code;
        $insertData['panel_name'] = $panel_name;
        $insertData['num_images_front'] = $num_images_front;
        $insertData['num_images_back'] = $num_images_back;
        $insertData['default_frame_front_vertical'] = $default_frame_front_vertical;
        $insertData['default_frame_front_horizontal'] = $default_frame_front_horizontal;
        $insertData['default_frame_back_vertical'] = $default_frame_back_vertical;
        $insertData['default_frame_back_horizontal'] = $default_frame_back_horizontal;
        $insertData['composition_not_required_front'] = $comp_not_req_front;
        $insertData['composition_not_required_back'] = $comp_not_req_back;

        $insertData['variables_not_required_front'] = $vars_not_req_front;
        $insertData['variables_not_required_back'] = $vars_not_req_back;

        if ((string)$previousSubsetPanelInfo['default_frame_front_vertical'] !== (string)$insertData['default_frame_front_vertical']) {
            $insertData['default_frame_front_vertical_at'] = date('Y-m-d H:i:s');
        }

        if ((string)$previousSubsetPanelInfo['default_frame_front_horizontal'] !== (string)$insertData['default_frame_front_horizontal']) {
            $insertData['default_frame_front_horizontal_at'] = date('Y-m-d H:i:s');
        }

        if ((string)$previousSubsetPanelInfo['default_frame_back_vertical'] !== (string)$insertData['default_frame_back_vertical']) {
            $insertData['default_frame_back_vertical_at'] = date('Y-m-d H:i:s');
        }

        if ((string)$previousSubsetPanelInfo['default_frame_back_horizontal'] !== (string)$insertData['default_frame_back_horizontal']) {
            $insertData['default_frame_back_horizontal_at'] = date('Y-m-d H:i:s');
        }

        if ($previousSubsetPanelInfo['variables_not_required_front'] != $insertData['variables_not_required_front']) {
            $insertData['variables_front_confirmed_by_user_id'] = $_SESSION['Login']['UserID'];
        }

        if ($previousSubsetPanelInfo['variables_not_required_back'] != $insertData['variables_not_required_back']) {
            $insertData['variables_back_confirmed_by_user_id'] = $_SESSION['Login']['UserID'];
        }

        self::setCardVariableNotRequiredSpinedBack($insertData, $previousSubsetPanelInfo['subset_id']);

        $where = $subsetPanelsTable->getAdapter()->quoteInto('id = ?', $subset_panel_id);
        $subsetPanelsTable->update($insertData, $where);

        if ($num_images_front != $previous_num_images_front
            || $num_images_back != $previous_num_images_back) {
            echo json_encode(self::editCardImagesAfterSubsetPanelEdit($subset_panel_id));
        } else if ($vars_not_req_back != $previous_variables_not_required_back
            || $vars_not_req_front != $previous_variables_not_required_front
            || $comp_not_req_back != $previous_composition_not_required_back
            || $comp_not_req_front != $previous_composition_not_required_front
            || $default_frame_front_vertical != $previousSubsetPanelInfo['default_frame_front_vertical']
            || $default_frame_front_horizontal != $previousSubsetPanelInfo['default_frame_front_horizontal']
            || $default_frame_back_vertical != $previousSubsetPanelInfo['default_frame_back_vertical']
            || $default_frame_back_horizontal != $previousSubsetPanelInfo['default_frame_back_horizontal']) {
            DashCronAPI::create_refresh_queue_entry_by_subset($previousSubsetPanelInfo->subset_id, false, 119);
        }

        if ($num_images_front != $previous_num_images_front
            || $num_images_back != $previous_num_images_back
            || $vars_not_req_back != $previous_variables_not_required_back
            || $vars_not_req_front != $previous_variables_not_required_front) {
            self::update_schedule_after_edit($previousSubsetPanelInfo->subset_id);
        }

        return true;
    }

    public static function refreshSubsetPanel($subset_panel_id)
    {

        $subsetPanelsTable = new SubsetPanels();

        $subsetPanelInfo = $subsetPanelsTable->fetchById($subset_panel_id);
        $num_images_front = $subsetPanelInfo['num_images_front'];
        $num_images_back = $subsetPanelInfo['num_images_back'];
        $panel_code = $subsetPanelInfo['panel_code'];
        $panel_name = $subsetPanelInfo['panel_name'];
        $default_frame_front_vertical = $subsetPanelInfo['default_frame_front_vertical'];
        $default_frame_front_horizontal = $subsetPanelInfo['default_frame_front_horizontal'];
        $default_frame_back_vertical = $subsetPanelInfo['default_frame_back_vertical'];
        $default_frame_back_horizontal = $subsetPanelInfo['default_frame_back_horizontal'];

        $var_not_req_fr = $subsetPanelInfo['variables_not_required_front'];
        $var_not_req_bk = $subsetPanelInfo['variables_not_required_back'];

        $subsetPanelInfoString = "{$panel_code}~{$panel_name}~{$num_images_front}~{$num_images_back}~{$default_frame_front_vertical}~{$default_frame_front_horizontal}~{$default_frame_back_vertical}~{$default_frame_back_horizontal}~{$var_not_req_fr}~{$var_not_req_bk}~{$subsetPanelInfo['composition_not_required_front']}~{$subsetPanelInfo['composition_not_required_back']}";

        echo $subsetPanelInfoString;
        return true;
    }

    public static function editCardImagesAfterSubsetPanelEdit($subsetPanelId, $subset_refresh = true)
    {

        $subsetPanelsTable = new SubsetPanels();
        $subsetsTable = new Subsets();

        $subsetPanel = $subsetPanelsTable->fetchById($subsetPanelId);
        $subset = $subsetsTable->fetchById($subsetPanel->subset_id);

        if (!empty($subset['retouch_vendor']))
            $subset_retouch_vendor = $subset['retouch_vendor'];
        else
            $subset_retouch_vendor = 'NULL';

        $subset_images_f = mysql_query("SELECT * FROM subset_images WHERE subset_panel_id={$subsetPanel->id} AND panel_side='F'");
        $subset_images_b = mysql_query("SELECT * FROM subset_images WHERE subset_panel_id={$subsetPanel->id} AND panel_side='B'");
        $num_subset_images_f = mysql_num_rows($subset_images_f);
        $next_image_position_f = $num_subset_images_f + 1;
        $to_delete_image_position_f = $num_subset_images_f;
        $num_subset_images_b = mysql_num_rows($subset_images_b);
        $next_image_position_b = $num_subset_images_b + 1;
        $to_delete_image_position_b = $num_subset_images_b;

        $cardImagesAdded = false;
        $changes = array();

        $res_cp = mysql_query("SELECT id FROM card_panels WHERE subset_panel_id={$subsetPanelId}");
        $card_panels = array();
        while ($card_panel = mysql_fetch_assoc($res_cp)) {
            $card_panels[] = $card_panel;
        }

        //
        // WHEN SUBSET_IMAGES ARE ADDED
        //
        if ($subsetPanel->num_images_front > $num_subset_images_f) {
            $number_to_add = $subsetPanel->num_images_front - $num_subset_images_f;

            for ($i = 0; $i < $number_to_add; $i++) {
                mysql_query("INSERT INTO subset_images
                             SET
                                subset_panel_id={$subsetPanelId},
                                panel_side='F',
                                image_position={$next_image_position_f},
                                subject_number={$next_image_position_f}");

                $last_si_inserted = mysql_insert_id();
                $changes[] = array('type' => 'added_subset_image', 'id' => $last_si_inserted, 'subset_panel_id' => $subsetPanelId, 'panel_code' => $subsetPanel->panel_code, 'panel_side' => 'F', 'image_position' => $next_image_position_f, 'subject_number' => $next_image_position_f);

                foreach ($card_panels as $card_panel) {
                    mysql_query("INSERT INTO card_images
                                 SET
                                    card_panel_id={$card_panel['id']},
                                    card_panel_side='F',
                                    image_position={$next_image_position_f},
                                    subset_image_id={$last_si_inserted},
                                    card_subject_number={$next_image_position_f},
                                    retouch_vendor_id={$subset_retouch_vendor}");

                    $cardImagesAdded = true;
                }

                $next_image_position_f++;
            }
        }

        if ($subsetPanel->num_images_back > $num_subset_images_b) {
            $number_to_add = $subsetPanel->num_images_back - $num_subset_images_b;

            for ($i = 0; $i < $number_to_add; $i++) {
                mysql_query("INSERT INTO subset_images
                             SET
                                subset_panel_id={$subsetPanelId},
                                panel_side='B',
                                image_position={$next_image_position_b},
                                subject_number={$next_image_position_b}");

                $last_si_inserted = mysql_insert_id();
                $changes[] = array('type' => 'added_subset_image', 'id' => $last_si_inserted, 'subset_panel_id' => $subsetPanelId, 'panel_code' => $subsetPanel->panel_code, 'panel_side' => 'B', 'image_position' => $next_image_position_b, 'subject_number' => $next_image_position_b);

                foreach ($card_panels as $card_panel) {
                    mysql_query("INSERT INTO card_images
                                 SET
                                    card_panel_id={$card_panel['id']},
                                    card_panel_side='B',
                                    image_position={$next_image_position_b},
                                    subset_image_id={$last_si_inserted},
                                    card_subject_number={$next_image_position_b},
                                    retouch_vendor_id={$subset_retouch_vendor}");

                    $cardImagesAdded = true;
                }

                $next_image_position_b++;
            }
        }

        //
        // WHEN SUBSET_IMAGES ARE DELETED
        //
        if ($subsetPanel->num_images_front < $num_subset_images_f) {
            $number_to_delete = $num_subset_images_f - $subsetPanel->num_images_front;
            for ($i = 0; $i < $number_to_delete; $i++) {

                $res = mysql_query("SELECT id FROM subset_images
                                    WHERE
                                        subset_panel_id={$subsetPanelId}
                                        AND panel_side='F'
                                        AND image_position={$to_delete_image_position_f}");

                while ($subset_image_r = mysql_fetch_assoc($res)) {
                    mysql_query("DELETE FROM subset_images WHERE id={$subset_image_r['id']}");
                    mysql_query("DELETE FROM card_images WHERE subset_image_id={$subset_image_r['id']}");
                    $changes[] = array('type' => 'deleted_subset_image', 'id' => $subset_image_r['id'], 'subset_panel_id' => $subsetPanelId);
                }
                $to_delete_image_position_f--;
            }
        }

        if ($subsetPanel->num_images_back < $num_subset_images_b) {
            $number_to_delete = $num_subset_images_b - $subsetPanel->num_images_back;
            for ($i = 0; $i < $number_to_delete; $i++) {

                $res = mysql_query("SELECT id FROM subset_images
                                    WHERE
                                        subset_panel_id={$subsetPanelId}
                                        AND panel_side='B'
                                        AND image_position={$to_delete_image_position_b}");

                while ($subset_image_r = mysql_fetch_assoc($res)) {
                    mysql_query("DELETE FROM subset_images WHERE id={$subset_image_r['id']}");
                    mysql_query("DELETE FROM card_images WHERE subset_image_id={$subset_image_r['id']}");
                    $changes[] = array('type' => 'deleted_subset_image', 'id' => $subset_image_r['id'], 'subset_panel_id' => $subsetPanelId);
                }
                $to_delete_image_position_b--;
            }
        }

        if ($subset_refresh) {
            DashCronAPI::create_refresh_queue_entry_by_subset($subsetPanel->subset_id, true, 119);
        }

        /*if ($cardImagesAdded) {
            mysql_query("INSERT INTO proofgroup_milestones_updated_events SET created = NOW(), subset_id={$subsetPanel->subset_id}, milestone_system_name='img_supp'");
        }*/

        return $changes;
    }

    public static function editProject($id, $code, $name, $active, $coordinator, $topps_coordinator, $topps_manager,
                                       $brand_manager, $asstBrandManager, $artDirector, $leadDesigner, $designer, $SLEditor, $sport_cat, $sport_div, $num_rex_vars = 10,
                                       $retouch_vendor = null, $shipped_product = 0, $associate_project_manager = 0, $mastered_by = 0, $effects = 'U',
                                       $production_assistant = 0, $street_date = '0000-00-00', $print_vendor = null, $coa_code = null, $num_quantity_parallels = 20,
                                       $impo_delivery_location_id = null, $tier = null, $team_mode = 0, $clean_proofing = 0)
    {

        if (empty($active) && $active != '0') $active = '1';
        if (empty($sport_cat) || !is_numeric($sport_cat)) $sport_cat = '1';
        if (empty($sport_div) || !is_numeric($sport_div)) $sport_div = '1';

        $projectsTable = new Projects();
        $Project = $projectsTable->fetchById($id);
        $projectSubT = new ProjectSubscriptions();

        if (!empty($topps_coordinator) && $topps_coordinator != $Project['production_coordinator_topps'])
            $projectSubT->createSubscription($topps_coordinator, $id);

        if (!empty($topps_manager) && $topps_manager != $Project['project_manager_topps'])
            $projectSubT->createSubscription($topps_manager, $id);

        if (!empty($coordinator) && $coordinator != $Project['production_coordinator'])
            $projectSubT->createSubscription($coordinator, $id);

        if (!empty($asstBrandManager) && $asstBrandManager != $Project['assistant_brand_manager'])
            $projectSubT->createSubscription($asstBrandManager, $id);

        if (!empty($brand_manager) && $brand_manager != $Project['brand_manager'])
            $projectSubT->createSubscription($brand_manager, $id);

        if (!empty($artDirector) && $artDirector != $Project['art_director'])
            $projectSubT->createSubscription($artDirector, $id);

        if (!empty($leadDesigner) && $leadDesigner != $Project['lead_designer'])
            $projectSubT->createSubscription($leadDesigner, $id);

        if (!empty($designer) && $designer != $Project['designer'])
            $projectSubT->createSubscription($designer, $id);

        if (!empty($SLEditor) && $SLEditor != $Project['subject_list_editor'])
            $projectSubT->createSubscription($SLEditor, $id);

        if (!empty($associate_project_manager) && $associate_project_manager != $Project['associate_project_manager'])
            $projectSubT->createSubscription($associate_project_manager, $id);

        if (!empty($mastered_by) && $mastered_by != $Project['mastered_by'])
            $projectSubT->createSubscription($mastered_by, $id);

        if (!empty($production_assistant) && $production_assistant != $Project['production_assistant'])
            $projectSubT->createSubscription($production_assistant, $id);

        if ($Project['code'] != $code) {
            $pathToProjFolder = "../CropsterFrames/{$code}/";

            if (!file_exists($pathToProjFolder)) {
                mkdir("$pathToProjFolder", 0777);
            }
        }

        $previousShippedProduct = (int)$Project['shipped_product'];
        $newShippedProduct = (int)$shipped_product;
        $previousActive = (int)$Project['active'];
        $newActive = (int)$active;
        $oldProdCoordinator = (int)$Project['production_coordinator'];
        $oldTeamMode = (int)$Project['team_mode'];
        $oldProjectCode = $Project['code'];

        $Project['code'] = $code;
        $Project['team_mode'] = (int)$team_mode;
        $Project['clean_proofing'] = (int)$clean_proofing;
        $Project['name'] = $name;
        $Project['active'] = $active;
        $Project['shipped_product'] = $shipped_product;
        $Project['production_coordinator'] = $coordinator;
        $Project['production_coordinator_topps'] = $topps_coordinator;
        $Project['project_manager_topps'] = $topps_manager;
        $Project['assistant_brand_manager'] = $asstBrandManager;
        $Project['brand_manager'] = $brand_manager;
        $Project['art_director'] = $artDirector;
        $Project['lead_designer'] = $leadDesigner;
        $Project['designer'] = $designer;
        $Project['subject_list_editor'] = $SLEditor;
        $Project['associate_project_manager'] = $associate_project_manager;
        $Project['mastered_by'] = $mastered_by;
        $Project['production_assistant'] = $production_assistant;
        $Project['project_category_id'] = $sport_cat;
        $Project['project_division_id'] = $sport_div;
        $Project['num_rex_vars'] = $num_rex_vars;
        $Project['num_quantity_parallels'] = $num_quantity_parallels;
        $Project['effects'] = $effects;

        $street_date = trim($street_date);
        if (!empty($street_date) && $street_date != '0000-00-00') {
            $street_date_time = strtotime($street_date);
            if ($street_date_time) {
                $Project['street_date'] = date('Y-m-d', $street_date_time);
            }
        } else {
            $Project['street_date'] = '0000-00-00';
        }

        if ($tier === null || $tier === '') {
            $Project['tier'] = new Zend_Db_Expr('NULL');
        } else {
            $Project['tier'] = (int)$tier;

            if ($Project['tier'] < 0 || $Project['tier'] > Project::maxTier()) {
                $Project['tier'] = new Zend_Db_Expr('NULL');
            }
        }

        if (empty($retouch_vendor)) {
            $Project['retouch_vendor'] = new Zend_Db_Expr('NULL');
        } else {
            $Project['retouch_vendor'] = $retouch_vendor;
        }

        $print_vendor = intval($print_vendor);
        $previousPrintVendor = intval($Project['print_vendor']);

        if (empty($print_vendor)) {
            $Project['print_vendor'] = new Zend_Db_Expr('NULL');
        } else {
            $Project['print_vendor'] = $print_vendor;
        }

        $coa_code = trim($coa_code);

        if (empty($coa_code)) {
            $Project['coa_code'] = new Zend_Db_Expr('NULL');
        } else {
            $Project['coa_code'] = substr($coa_code, 0, 7);
        }

        if (empty($impo_delivery_location_id)) {
            $Project['impo_delivery_location_id'] = new Zend_Db_Expr('NULL');
        } else {
            $impoDelivLocT = new ImpoDeliveryLocations();
            $impoDeliveryLocation = $impoDelivLocT->fetchById($impo_delivery_location_id);

            if ($impoDeliveryLocation) {
                $Project['impo_delivery_location_id'] = $impoDeliveryLocation->id;
            } else {
                $Project['impo_delivery_location_id'] = new Zend_Db_Expr('NULL');
            }
        }

        if ($previousPrintVendor !== $print_vendor) {
            self::sendPrintVendorChangeEmail($Project, $previousPrintVendor, $print_vendor);
        }

        if ($previousActive === 1 && $newActive === 0) {
            self::sendProjectDeactivatedEmail($Project);
        }

        /*if ($oldProdCoordinator
            && $oldProdCoordinator !== (int)$Project['production_coordinator']) {
            self::sendProdCoordinatorChangeEmail($Project['code'], $oldProdCoordinator, $Project['production_coordinator']);
        }*/

        if ($Project['production_coordinator'] && (int)$oldProdCoordinator !== (int)$Project['production_coordinator']) {
            self::sendProdCoordinatorAssignedEmail($Project['code'], $Project['production_coordinator']);
        }

        /*$dbCardFactory = Zend_Registry::get("dbCardFactory");
        $dbCardFactory->getProfiler()->setEnabled(true);
        try {*/
        $Project->save();
        /*} catch (Exception $e) {
            $qProf = "";

            foreach ((array)$dbCardFactory->getProfiler()->getQueryProfiles() as $qry) {
                $qProf .= "\r\n" . print_r($qry, true) . "\r\n";
            }

            echo '<pre>';
            print_r($qProf);
            echo $e->getMessage();
            echo $e->getTraceAsString();
            $dbCardFactory->getProfiler()->setEnabled(false);
            die();
        }*/

        if ($oldProjectCode !== $Project['code'] && $Project['dam_system'] === '4ALL') {
            $usersTable = new Users();
            @session_start();
            $user = $usersTable->fetchById($_SESSION['Login']['UserID']);

            $fourAllCats = new FourAllCategories();
            $fourAllCatsReplace = new FourAllCategories();
            $fourAllCats->addProjectTaxonomy($Project, $oldProjectCode);
            $fourAllCatsReplace->addProjectTaxonomy($Project);
            $fourAllCats->rename($fourAllCatsReplace, $user['username']);
        }

        if ($oldTeamMode !== $Project['team_mode'] && $Project['team_mode']) {
            DashCronAPI::queueRefreshesForProjectSubsets($Project['id'], 8);
        }

        if ($previousActive !== $newActive || $previousShippedProduct !== $newShippedProduct) {
            $pcrRequestsT = new PcrRequests();
            $pcrRequestsT->runProjectArchival();
        }

        echo 'Project Edited';
        return true;
    }

    public static function sendProdCoordinatorAssignedEmail($projectCode, $newProjectCoordinatorId)
    {
        $usersTable = new Users();
        $newProjectCoordinator = $usersTable->fetchById($newProjectCoordinatorId);

        if (!$newProjectCoordinator) {
            return;
        }

        /*if ($_SESSION['Login']['UserID'] == $newProjectCoordinator->id) {
            return;
        }*/

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->addTo($newProjectCoordinator->email, $newProjectCoordinator->getFullName());
        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("{$projectCode} has been assigned to you.");
        $bodyHtml = "You have been assigned {$projectCode}.<br/><br/>";
        $mail->setBodyHtml($bodyHtml);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function sendProdCoordinatorChangeEmail($projectCode, $oldProjectCoordinatorId, $newProjectCoordinatorId)
    {
        $usersTable = new Users();
        $usernameProjectAssigner = Project::$projectAssigner;

        if (TCF_APP_ENV !== 'PROD') {
            $usernameProjectAssigner = 'krio';
        }

        $managerResponsible = $usersTable->fetchByUserName($usernameProjectAssigner);

        if (!$managerResponsible) {
            return;
        }

        if ($_SESSION['Login']['UserID'] == $managerResponsible->id) {
            return;
        }

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        $mail->addTo($managerResponsible->email, $managerResponsible->getFullName());
        //$mail->addTo('krio@rex3.com', 'Kevin Rio');

        $oldProdCoordinatorUsername = 'not set';
        $newProdCoordinatorUsername = 'not set';

        if ($oldProjectCoordinatorId) {
            $oldProjectCoordinator = $usersTable->fetchById($oldProjectCoordinatorId);

            if ($oldProjectCoordinator) {
                $oldProdCoordinatorUsername = $oldProjectCoordinator->username;
            }
        }

        if ($newProjectCoordinatorId) {
            $newProjectCoordinator = $usersTable->fetchById($newProjectCoordinatorId);

            if ($newProjectCoordinator) {
                $newProdCoordinatorUsername = $newProjectCoordinator->username;
            }
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("{$projectCode} has been reassigned.");
        $bodyHtml = "Production coordinator has been changed for {$projectCode}.<br/><br/>";
        $bodyHtml .= "Coordinator has been changed from {$oldProdCoordinatorUsername} to {$newProdCoordinatorUsername}.";
        $mail->setBodyHtml($bodyHtml);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    /**
     * @param Project $project
     * @param string $oldSubsetName
     * @param string $newSubsetName
     * @return void
     */
    public static function sendSubsetNameChangeEmail($project, $oldSubsetName, $newSubsetName)
    {
        $usersTable = new Users();
        $usersSend = array();

        if (TCF_APP_ENV === 'PROD') {
            if ($masterer = $project->get_manager('mastered_by')) {
                $usersSend[] = $masterer;
            }

            if ($rexCoord = $project->get_coordinator()) {
                $usersSend[] = $rexCoord;
            }

            if ($project->is_test_project
                && $devUser = $usersTable->fetchByUserName('krio')) {
                $usersSend[] = $devUser;
            }
        } else {
            if ($devUser = $usersTable->fetchByUserName('krio')) {
                $usersSend[] = $devUser;
            }
        }

        if (!count($usersSend)) {
            return;
        }

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        foreach ($usersSend as $userSend) {
            $mail->addTo($userSend->email, $userSend->getFullName());
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("{$project->code} {$oldSubsetName} renamed to {$newSubsetName}");
        $bodyHtml = "A subset name has been changed for {$project->code}<br/><br/>";
        $bodyHtml .= "<b>Old:</b> {$oldSubsetName}<br/><b>New:</b> {$newSubsetName}";
        $mail->setBodyHtml($bodyHtml);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function sendProjectDeactivatedEmail(Project $project)
    {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $usersTable = new Users();

        if (TCF_APP_ENV === 'PROD') {
            if ($project['production_coordinator']) {
                $prodCoord = $usersTable->fetchById($project['production_coordinator']);

                if ($prodCoord) {
                    $mail->addTo($prodCoord->email, $prodCoord->getFullName());

                }
            }
        } else {
            $mail->addTo('krio@rex3.com', 'Kevin Rio');
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("{$project['code']} has been deactivated.");

        $bodyHtml = "{$project['code']} has been deactivated in project admin.<br/><br/>";

        $mail->setBodyHtml($bodyHtml);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log('Deactivated project mail error: ' . $e->getMessage());
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function sendPrintVendorChangeEmail($project, $previousId, $newId)
    {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $usersTable = new Users();
        $vendorsTable = new Vendors();
        $toEmails = array();
        $oldPrintVendorName = '';
        $newPrintVendorName = '';

        if ($previousId) {
            $previousPrintVendor = $vendorsTable->fetchById($previousId);

            if ($previousPrintVendor) {
                $oldPrintVendorName = $previousPrintVendor->company;
            }
        }

        if ($newId) {
            $newPrintVendor = $vendorsTable->fetchById($newId);

            if ($newPrintVendor) {
                $newPrintVendorName = $newPrintVendor->company;
            }
        }

        if (TCF_APP_ENV == 'PROD') {
            if ($project['production_coordinator']) {
                $prodCoord = $usersTable->fetchById($project['production_coordinator']);

                if ($prodCoord) {
                    $toEmails[] = $prodCoord->email;
                }
            }

            $toEmails[] = 'fharami@collectfanatics.com';
            $toEmails[] = 'meggleston@collectfanatics.com';
        } else {
            $toEmails[] = 'krio@collectfanatics.com';
        }

        $toEmails = array_unique($toEmails);

        foreach ($toEmails as $userEmail) {
            if ($userToEmail = $usersTable->fetchByEmail($userEmail)) {
                $mail->addTo($userToEmail->email, $userToEmail->getFullName());
            }
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("Print vendor set: {$project['code']}");

        $bodyHtml = 'A new print vendor has been set.<br/><br/>';
        $bodyHtml .= "Old print vendor: {$oldPrintVendorName}<br/>";
        $bodyHtml .= "New print vendor: {$newPrintVendorName}<br/>";

        $mail->setBodyHtml($bodyHtml);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log('Send print vendor change email error: ' . $e->getMessage());
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function getUserIdFromName($name)
    {

        $nameArr = explode(" ", $name);
        $res = mysql_query("SELECT * FROM users WHERE first_name='{$nameArr[0]}' AND last_name='{$nameArr[1]}'");
        $obj = mysql_fetch_object($res);

        if (is_object($obj))
            $topps_coordinator = $obj->id;
        else
            $topps_coordinator = '0';

        return $topps_coordinator;
    }

    public static function addProject($code, $name, $active, $coordinator = 0, $topps_coordinator = 0, $topps_manager = 0,
                                      $brand_manager = 0, $asst_brand_manager = 0, $art_director = 0, $lead_designer = 0, $designer = 0, $sl_editor = 0,
                                      $sport_cat = 1, $sport_div = 1, $num_rex_vars = 10, $retouch_vendor = null, $associate_project_manager = 0,
                                      $mastered_by = 0, $effects = 'U', $production_assistant = 0, $userId = null, $street_date = '0000-00-00', $print_vendor = null, $coa_code = null,
                                      $impo_delivery_location_id = null, $tier = null)
    {

        $projectsTable = new Projects();
        $usersTable = new Users();

        if (!$userId) {
            @session_start();
            $userId = $_SESSION['Login']['UserID'];
        }

        $insertData['code'] = $code;
        $insertData['name'] = $name;
        $insertData['active'] = $active;
        $insertData['production_coordinator'] = $coordinator;
        $insertData['project_category_id'] = $sport_cat;
        $insertData['project_division_id'] = $sport_div;
        $insertData['subject_list_field_mapping'] = '';
        $insertData['sheetsToUse'] = '';
        $insertData['production_coordinator_topps'] = $topps_coordinator;
        $insertData['project_manager_topps'] = $topps_manager;

        $insertData['brand_manager'] = $brand_manager;
        $insertData['assistant_brand_manager'] = $asst_brand_manager;
        $insertData['art_director'] = $art_director;
        $insertData['lead_designer'] = $lead_designer;
        $insertData['designer'] = $designer;
        $insertData['production_assistant'] = $production_assistant;
        $insertData['subject_list_editor'] = $sl_editor;
        $insertData['mastered_by'] = $mastered_by;
        $insertData['num_rex_vars'] = $num_rex_vars;
        $insertData['effects'] = $effects;

        $street_date = trim($street_date);
        if (!empty($street_date)) {
            $street_date_time = strtotime($street_date);
            if ($street_date_time) {
                $insertData['street_date'] = date('Y-m-d', $street_date_time);
            }
        }

        if ($tier === null || $tier === '') {
            $insertData['tier'] = new Zend_Db_Expr('NULL');
        } else {
            $insertData['tier'] = (int)$tier;

            if ($insertData['tier'] < 0 || $insertData['tier'] > Project::maxTier()) {
                $insertData['tier'] = new Zend_Db_Expr('NULL');
            }
        }

        if (!empty($retouch_vendor))
            $insertData['retouch_vendor'] = $retouch_vendor;

        if (!empty($print_vendor))
            $insertData['print_vendor'] = $print_vendor;

        if (!empty($coa_code)) {
            $insertData['coa_code'] = substr(trim($coa_code), 0, 7);
        }

        if (empty($impo_delivery_location_id)) {
            $insertData['impo_delivery_location_id'] = new Zend_Db_Expr('NULL');
        } else {
            $impoDelivLocT = new ImpoDeliveryLocations();
            $impoDeliveryLocation = $impoDelivLocT->fetchById($impo_delivery_location_id);

            if ($impoDeliveryLocation) {
                $insertData['impo_delivery_location_id'] = $impoDeliveryLocation->id;
            } else {
                $insertData['impo_delivery_location_id'] = new Zend_Db_Expr('NULL');
            }
        }

        if (empty($insertData['production_coordinator'])) $insertData['production_coordinator'] = 68; // vince wants to be default
        if (empty($insertData['production_coordinator_topps'])) $insertData['production_coordinator_topps'] = 68; // not assigned
        if (empty($insertData['project_manager_topps'])) $insertData['project_manager_topps'] = 68; // not assigned

        if (empty($insertData['brand_manager'])) $insertData['brand_manager'] = 68; // not assigned
        if (empty($insertData['assistant_brand_manager'])) $insertData['assistant_brand_manager'] = 68; // not assigned
        if (empty($insertData['art_director'])) $insertData['art_director'] = 68; // not assigned
        if (empty($insertData['lead_designer'])) $insertData['lead_designer'] = 68; // not assigned
        if (empty($insertData['designer'])) $insertData['designer'] = 68; // not assigned
        if (empty($insertData['production_assistant'])) $insertData['production_assistant'] = 68; // not assigned
        if (empty($insertData['subject_list_editor'])) $insertData['subject_list_editor'] = 68; // not assigned

        if (empty($associate_project_manager))
            $insertData['associate_project_manager'] = 68; // not assigned
        else
            $insertData['associate_project_manager'] = $associate_project_manager;

        if (empty($mastered_by))
            $insertData['mastered_by'] = 68; // not assigned
        else
            $insertData['mastered_by'] = $mastered_by;

        $id = $projectsTable->insert($insertData);

        $pathToProjFolder = "../CropsterFrames/{$code}/";

        if (!file_exists($pathToProjFolder)) {
            mkdir("$pathToProjFolder", 0777);
        }

        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();

        $toEmails = array();

        if (TCF_APP_ENV == 'PROD') {
            $projectSubT = new ProjectSubscriptions();

            $toEmails[] = 'vsita@collectfanatics.com';
            $toEmails[] = 'bross@collectfanatics.com';

            foreach (array($topps_coordinator, $coordinator, $brand_manager, $asst_brand_manager, $associate_project_manager,
                         $art_director, $lead_designer, $designer, $sl_editor, $production_assistant, $topps_manager) as $projectUserId) {
                if (!empty($projectUserId) && $projectUser = $usersTable->fetchById($projectUserId)) {
                    if (!in_array($projectUser->email, $toEmails)) {
                        $toEmails[] = $projectUser->email;
                    }
                    $projectSubT->createSubscription($projectUser['id'], $id);
                }
            }
        } else {
            $toEmails[] = 'krio@collectfanatics.com';
        }

        $toEmails = array_unique($toEmails);
        foreach ($toEmails as $userEmail) {
            if ($userToEmail = $usersTable->fetchByEmail($userEmail)) {
                $mail->addTo($userToEmail->email, $userToEmail->getFullName());
            }
        }

        $mail->setFrom("noreply@rex3.com", "TCF");
        $mail->setSubject("New Project Created: {$code} - {$name}");

        $res_user = mysql_query("SELECT * FROM users WHERE id={$userId}");
        $user_ = mysql_fetch_assoc($res_user);

        $bodyHtml = "{$user_['username']} created this project.";
        $jobConfirm = "An EPace Job was not created for this project.";
        $project_o = $projectsTable->fetchById($id);

        if (TCF_APP_ENV === 'PROD') {
            try {
                if ($project_o && $jobId = $project_o->createEPaceJob($userId)) {
                    $jobConfirm = "The EPace Job Number for this project is: " . $jobId;
                }
            } catch (Exception $e) {
                error_log('Create project error from epace: ' . $e->getMessage());
                error_log($e);
                $notT = new Notifications();
                $notT->createFromZendMail($mail);
            }
        }

        $mail->setBodyHtml($bodyHtml . ' ' . $jobConfirm);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
        }

        if ($project_o['dam_system'] === '4ALL') {
            $fourAllCats = new FourAllCategories();
            $fourAllCats->addProjectTaxonomy($project_o);
            $fourAllCats->create($user_['username']);
        }

        echo trim($id);
        return true;
    }

    public static function addComponent($name, $project_id, $proofByBoard)
    {
        $componentsTable = new Components();
        $projectsTable = new Projects();
        $project = $projectsTable->fetchById($project_id);
        $usersTable = new Users();
        @session_start();
        $user = $usersTable->fetchById($_SESSION['Login']['UserID']);

        $insertData['name'] = $name;
        $insertData['project_id'] = $project_id;
        $insertData['default_proof_by_board'] = $proofByBoard;
        //do insert
        $id = $componentsTable->insert($insertData);
        $component = $componentsTable->fetchById($id);

        if ($project['dam_system'] === '4ALL') {
            $fourAllCats = new FourAllCategories();
            $fourAllCats->addProjectTaxonomy($project);
            $fourAllCats->addToPath($component->name);
            $fourAllCats->create($user['username']);
        }

        echo $id;
        return true;
    }

    public function editComponent($id, $name, $proofByBoard)
    {
        $componentsTable = new Components();
        $component = $componentsTable->fetchById($id);
        $project = $component->getProject();
        $previousName = $component->name;

        $component->name = $name;
        $component->default_proof_by_board = $proofByBoard;
        $component->save();

        if ($project['dam_system'] === '4ALL') {
            $usersTable = new Users();
            @session_start();
            $user = $usersTable->fetchById($_SESSION['Login']['UserID']);

            $fourAllCats = new FourAllCategories();
            $fourAllCatsReplace = new FourAllCategories();
            $fourAllCats->addProjectTaxonomy($project);
            $fourAllCatsReplace->addProjectTaxonomy($project);
            $fourAllCats->addToPath($previousName);
            $fourAllCatsReplace->addToPath($component->name);
            $fourAllCats->rename($fourAllCatsReplace, $user['username']);
        }

        echo 'Component Saved';
        return true;
    }

    public function editSubsetVariableType($subsetVariableId, $variableTypeId)
    {

        $subsetVariablesTable = new SubsetVariables();

        $insertData['variable_type'] = $variableTypeId;
        //do update
        $where = $subsetVariablesTable->getAdapter()->quoteInto('id = ?', $subsetVariableId);
        $subsetVariablesTable->update($insertData, $where);

        echo 'Subset Variable Saved';
        return true;
    }

    public static function addSubset($component_id, $code, $name, $compositionMethod, $backCompositionMethod, $card_type, $printMethod,
                                     $proofByBoard, $stickersRequired, $vendor,
                                     $is_master_multi = 0, $ignore_card_number_verification = 0,
                                     $ignore_required_card_number_verification = 0, $num_cards_expected = 0)
    {

        $subsetsTable = new Subsets();
        $isSubsetDuplicate = $subsetsTable->checkIfSubsetNameDuplicateInProject($name, $component_id);

        if ($isSubsetDuplicate) {
            echo 'duplicate';
            return;
        } else {
            $insertData['component_id'] = $component_id;
            $insertData['code'] = $code;
            $insertData['name'] = $name;
            $insertData['proof_by_board'] = $proofByBoard;

            if ((int)$stickersRequired) {
                $insertData['printing_plate_stickers_required_flag_set_dt'] = new Zend_Db_Expr('NOW()');
            }

            $insertData['printing_plate_stickers_required'] = $stickersRequired;
            $insertData['rampage_name'] = '';
            $insertData['num_cards_expected'] = $num_cards_expected;

            if (empty($is_master_multi))
                $insertData['is_master_multi'] = 0;
            else
                $insertData['is_master_multi'] = 1;

            if ($insertData['is_master_multi'] === 1) {
                $card_type = 'Normal';
                $compositionMethod = 'Automatic';
                $backCompositionMethod = 'Automatic';
                $printMethod = 'Conventional';
                $insertData['proof_by_board'] = 0;
            }

            $res = mysql_query("SELECT * FROM composition_methods WHERE method='$compositionMethod'");
            $obj = mysql_fetch_object($res);

            if (is_object($obj))
                $insertData['composition_method_id'] = $obj->id;
            else
                $insertData['composition_method_id'] = 1;

            $res = mysql_query("SELECT * FROM composition_methods WHERE method='$backCompositionMethod'");
            $obj = mysql_fetch_object($res);

            if (is_object($obj))
                $insertData['back_composition_method_id'] = $obj->id;
            else
                $insertData['back_composition_method_id'] = 1;

            $res3 = mysql_query("SELECT * FROM print_methods WHERE name='$printMethod'");
            $obj3 = mysql_fetch_object($res3);

            if (is_object($obj3))
                $insertData['print_method_id'] = $obj3->id;
            else
                $insertData['print_method_id'] = 1;

            $res2 = mysql_query("SELECT * FROM basic_card_types WHERE name='$card_type'");
            $obj2 = mysql_fetch_object($res2);

            if (is_object($obj2))
                $insertData['card_type'] = $obj2->id;
            else
                $insertData['card_type'] = 1;

            $res2 = mysql_query("SELECT * FROM vendors WHERE company='{$vendor}'");
            $obj2 = mysql_fetch_object($res2);

            if (is_object($obj2))
                $insertData['retouch_vendor'] = $obj2->id;
            else
                $insertData['retouch_vendor'] = new Zend_Db_Expr('NULL');

            $insertData['ignore_card_number_verification'] = $ignore_card_number_verification;
            $insertData['ignore_required_card_number_verification'] = $ignore_required_card_number_verification;

            $id = $subsetsTable->insert($insertData);

            $projectsTable = new Projects();
            $componentsTable = new Components();
            $component = $componentsTable->fetchById($component_id);
            $project = $projectsTable->fetchById($component->project_id);

            if ($project['dam_system'] === '4ALL') {
                $usersTable = new Users();
                @session_start();
                $user = $usersTable->fetchById($_SESSION['Login']['UserID']);

                $fourAllCats = new FourAllCategories();
                $fourAllCats->addProjectTaxonomy($project);
                $fourAllCats->addToPath($component->name);
                $fourAllCats->addToPath($name);
                $fourAllCats->create($user['username']);
            }

            echo trim($id);
            return true;
        }
    }

    public static function check_if_board_changeable($subset_id, $proof_by_board)
    {

        $res_sub = mysql_query("SELECT proof_by_board
                                 FROM subsets
                                 WHERE id={$subset_id}");

        $row_sub = mysql_fetch_assoc($res_sub);

        if ($row_sub['proof_by_board'] == $proof_by_board)
            return true;

        $psTable = new ProofSets();

        if ($psTable->has_board_been_proofed($subset_id, $row_sub['proof_by_board'])) {
            return false; // it has been proofed, so it is not changeable
        } else {
            return true; // never proofed, changeable!
        }
    }

    public static function editSubset($id, $name, $code, $compositionMethod, $backCompositionMethod, $card_type, $printMethod, $proofByBoard,
                                      $stickersRequired, $vendor, $is_master_multi = 0, $ignore_card_number_verification = 0,
                                      $ignore_required_card_number_verification = 0, $ignore_licensing_blacklist = 0,
                                      $num_cards_expected = 0)
    {

        $subsetsTable = new Subsets();
        $subset = $subsetsTable->fetchById($id);
        $component = $subset->getComponent();
        $project = $component->getProject();

        $resCheckNameExists = mysql_query("select su.id 
                                                    from projects pr
                                                    inner join components co on pr.id = co.project_id
                                                    inner join subsets su on co.id = su.component_id
                                                    where
                                                        pr.id = {$project->id}
                                                        and TRIM(su.name) = TRIM('{$name}')
                                                        and su.id != {$subset->id}");

        if (mysql_num_rows($resCheckNameExists)) {
            echo 'subset_name_exists';
            return;
        }

        $updated_spined = false;
        $board_check = self::check_if_board_changeable($id, $proofByBoard);

        if ($card_type == '0') {
            $card_type = '1';
        }

        $oldSubsetName = $subset['name'];
        $subset['code'] = $code;
        $subset['name'] = $name;
        $subset['num_cards_expected'] = $num_cards_expected;

        if (empty($is_master_multi))
            $subset['is_master_multi'] = 0;
        else
            $subset['is_master_multi'] = 1;

        if ($board_check) {
            $subset['proof_by_board'] = $proofByBoard;
        }

        if ($subset['is_master_multi'] === 1) {
            $card_type = 'Normal';
            $compositionMethod = 'Automatic';
            $backCompositionMethod = 'Automatic';
            $printMethod = 'Conventional';
            $subset['proof_by_board'] = 0;

            if ($proofByBoard != 0) {
                echo 'board_with_multi_master';
                return;
            }
        }

        if (!$subset['printing_plate_stickers_required'] && (int)$stickersRequired) {
            $subset['printing_plate_stickers_required_flag_set_dt'] = new Zend_Db_Expr('NOW()');
        }

        $subset['printing_plate_stickers_required'] = $stickersRequired;

        $subset['ignore_card_number_verification'] = $ignore_card_number_verification;
        $subset['ignore_required_card_number_verification'] = $ignore_required_card_number_verification;
        $subset['ignore_licensing_blacklist'] = $ignore_licensing_blacklist;

        $res = mysql_query("SELECT * FROM composition_methods WHERE method='$compositionMethod'");
        $obj = mysql_fetch_object($res);

        if (is_object($obj))
            $subset['composition_method_id'] = $obj->id;

        $res = mysql_query("SELECT * FROM composition_methods WHERE method='$backCompositionMethod'");
        $obj = mysql_fetch_object($res);

        if (is_object($obj))
            $subset['back_composition_method_id'] = $obj->id;

        $res3 = mysql_query("SELECT * FROM print_methods WHERE name='$printMethod'");
        $obj3 = mysql_fetch_object($res3);

        if (is_object($obj3))
            $subset['print_method_id'] = $obj3->id;

        $res2 = mysql_query("SELECT * FROM basic_card_types WHERE name='$card_type'");
        $obj2 = mysql_fetch_object($res2);

        if ($obj2 && is_object($obj2)) {
            $subset_has_cards = mysql_query("SELECT id FROM cards WHERE subset_id={$subset['id']} LIMIT 1");

            if ($subset['card_type'] != $obj2->id && mysql_num_rows($subset_has_cards) == 0) {
                // if the subset card type is changed, delete all panels and create LRO panels
                // if the subset panels have not been changed
                mysql_query("DELETE FROM subset_panels WHERE subset_id={$subset['id']}");
                $error = mysql_error();

                if (empty($error)) {
                    self::addDefaultSubsetPanels($card_type, $subset['id'], false);
                }

                $updated_spined = true;
            }

            $subset['card_type'] = $obj2->id;
        }

        $vendor = trim($vendor);
        $res2 = mysql_query("SELECT * FROM vendors WHERE company='{$vendor}'");
        $obj2 = mysql_fetch_object($res2);

        if (!empty($vendor) && is_object($obj2))
            $subset['retouch_vendor'] = $obj2->id;
        else
            $subset['retouch_vendor'] = new Zend_Db_Expr('NULL');

        $subset->save();

        if ($oldSubsetName !== $subset['name']) {
            self::sendSubsetNameChangeEmail($project, $oldSubsetName, $subset['name']);

            if ($project['dam_system'] === '4ALL') {
                $usersTable = new Users();
                @session_start();
                $user = $usersTable->fetchById($_SESSION['Login']['UserID']);

                $fourAllCats = new FourAllCategories();
                $fourAllCatsReplace = new FourAllCategories();
                $fourAllCats->addProjectTaxonomy($project);
                $fourAllCatsReplace->addProjectTaxonomy($project);
                $fourAllCats->addToPath($component->name);
                $fourAllCats->addToPath($oldSubsetName);
                $fourAllCatsReplace->addToPath($component->name);
                $fourAllCatsReplace->addToPath($subset['name']);
                $fourAllCats->rename($fourAllCatsReplace, $user['username']);
            }
        }

        DashCronAPI::create_refresh_queue_entry_by_subset($subset->id, false, 119, false, false);

        if (!$board_check) {
            echo 'board_not_changed';
        } else if ($updated_spined) {
            echo 'refresh_page';
        } else {
            echo 'Subset Saved';
        }

        return true;
    }

    public static function getCropsterFrames($projectCode)
    {

        $dirname = "../CropsterFrames/{$projectCode}/";
        $dh = opendir($dirname);
        $options = '';

        while ($file = readdir($dh)) {
            if (substr(strrchr($file, '.'), 1) == 'png')
                $options .= "{$file}~~";
        }

        closedir($dh);
        echo $options;
        return $options;
    }

    public static function getCoordinators($getRexCoord = null)
    {
        $rexSpecific = '';
        if ($getRexCoord == "rex") {
            $rexSpecific = " (roles.role_name='Rex Coordinator' OR resources.resource_name='Rex Coordinating') ";
        } else {
            $rexSpecific = " (roles.role_name='Topps Coordinator' OR resources.resource_name='Topps Coordinating') ";
        }

        $res = mysql_query("SELECT DISTINCT
                                    users.id AS user_id,
                                    users.first_name,
                                    users.last_name
                                FROM resources
                                INNER JOIN role_permissions ON resources.id = role_permissions.resource_id
                                INNER JOIN user_roles ON role_permissions.role_id = user_roles.role_id
                                INNER JOIN users ON users.id = user_roles.user_id
                                LEFT JOIN roles ON user_roles.role_id = roles.id
                                WHERE
                                    $rexSpecific
									AND users.active='1'
                                ORDER BY users.first_name");

        $options = '';
        while ($row = mysql_fetch_assoc($res)) {
            $options .= "{$row['first_name']} {$row['last_name']}~~";
        }

        echo $options;
        return $options;
    }

    public static function getForProjectSelects()
    {
        $toppsCoords = self::getCoordinators_new();
        $rexCoords = self::getCoordinators_new("rex");
        $abms = self::getNamesByRole_new("Assistant Brand Manager");
        $bms = self::getNamesByRole_new("Brand Manager");
        $ads = self::getNamesByRole_new("Art Director");
        $lds = self::getNamesByRole_new("Designer");
        $dsr = self::getNamesByRole_new("Designer");
        $eds = self::getNamesByRole_new("Editor");
        $apms = self::getNamesByRole_new("Associate Project Manager");
        $mbs = self::getNamesByRole_new("Designer");
        $cats = self::getProjectCategories_new();
        $divs = self::getProjectDivisions();
        $pas = self::getNamesByRole_new("Production Assistant");

        echo json_encode(array(
            'toppsCoords' => $toppsCoords,
            'toppsManagers' => self::getNamesByRole_new("Project Manager"),
            'rexCoords' => $rexCoords,
            'ads' => $ads,
            'abms' => $abms,
            'bms' => $bms,
            'lds' => $lds,
            'dsr' => $dsr,
            'eds' => $eds,
            'cats' => $cats,
            'divs' => $divs,
            'apms' => $apms,
            'pas' => $pas,
            'mbs' => $mbs,
        ));
    }

    public static function getProjectCategories_new()
    {
        $res = mysql_query("SELECT id, name FROM project_categories WHERE active=1 ORDER BY name");
        $options = array();
        $i = 0;
        while ($category = mysql_fetch_assoc($res)) {
            $options[$i]['id'] = "{$category['id']}";
            $options[$i]['name'] = "{$category['name']}";
            $i++;
        }
        return $options;
    }

    public static function getProjectDivisions()
    {
        $res = mysql_query("SELECT id, name FROM project_divisions ORDER BY name");
        $options = array();
        $i = 0;
        while ($category = mysql_fetch_assoc($res)) {
            $options[$i]['id'] = "{$category['id']}";
            $options[$i]['name'] = "{$category['name']}";
            $i++;
        }
        return $options;
    }

    public static function getCoordinators_new($getRexCoord = null)
    {
        $rexSpecific = '';
        if ($getRexCoord == "rex")
            $rexSpecific = " (roles.role_name='Rex Coordinator' OR resources.resource_name='Rex Coordinating') ";
        else
            $rexSpecific = " (roles.role_name='Topps Coordinator' OR resources.resource_name='Topps Coordinating') ";

        $res = mysql_query("SELECT DISTINCT
                                    users.id AS user_id,
                                    users.first_name,
                                    users.last_name
                                FROM resources
                                INNER JOIN role_permissions ON resources.id = role_permissions.resource_id
                                INNER JOIN user_roles ON role_permissions.role_id = user_roles.role_id
                                INNER JOIN users ON users.id = user_roles.user_id
                                LEFT JOIN roles ON user_roles.role_id = roles.id
                                WHERE
                                    $rexSpecific
									AND users.active='1'
                                ORDER BY users.first_name");

        $options = array();
        $i = 0;
        while ($row = mysql_fetch_assoc($res)) {
            $options[$i]['id'] = "{$row['user_id']}";
            $options[$i]['name'] = "{$row['first_name']} {$row['last_name']}";
            $i++;
        }

        return $options;
    }

    public static function getNamesByRole_new($role_name)
    {
        $role_name = mysql_real_escape_string($role_name);

        $res = mysql_query("SELECT DISTINCT
                                    users.id AS user_id,
                                    users.first_name,
                                    users.last_name
                                FROM roles
                                INNER JOIN user_roles ON roles.id = user_roles.role_id
                                INNER JOIN users ON users.id = user_roles.user_id
                                WHERE
                                    roles.role_name = '{$role_name}'
									AND users.active = 1
                                ORDER BY users.first_name, users.last_name");

        $options = array();
        $i = 0;

        while ($row = mysql_fetch_assoc($res)) {
            $options[$i]['id'] = "{$row['user_id']}";
            $options[$i]['name'] = trim("{$row['first_name']} {$row['last_name']}");
            $i++;
        }

        return $options;
    }

    public static function confirm_subset_panel_variables($subsetPanelChangeReq, $userIdConfirming)
    {
        $subsetPanelsClass = new SubsetPanels();
        $subsetPanel = $subsetPanelsClass->fetchById($subsetPanelChangeReq['id']);
        $subsetPanel->variables_not_required_front = $subsetPanelChangeReq['variables_not_required_front'];
        $subsetPanel->variables_not_required_back = $subsetPanelChangeReq['variables_not_required_back'];
        if ($subsetPanel->isSpined()) {
            $subsetPanel->variables_not_required_back = 1; // spined cards don't have backs
        }

        if ($subsetPanelChangeReq['to_confirm'] === 'front' || $subsetPanelChangeReq['to_confirm'] === 'both') {
            $subsetPanel->variables_front_confirmed_by_user_id = $userIdConfirming;
        }

        if ($subsetPanelChangeReq['to_confirm'] === 'back' || $subsetPanelChangeReq['to_confirm'] === 'both') {
            $subsetPanel->variables_back_confirmed_by_user_id = $userIdConfirming;
        }

        $subsetPanel->save();

        DashCronAPI::create_refresh_queue_entry_by_subset($subsetPanel->subset_id, false, 119);
    }

    public static function change_variables_required($subset_panel_id, $change_to, $side_disp)
    {
        $subsetPanelsClass = new SubsetPanels();
        $subsetPanel = $subsetPanelsClass->fetchById($subset_panel_id);
        if ($side_disp == 'back' && $subsetPanel->isSpined()) {
            // per message 3609 spined backs never have variables
            return false;
        }

        $prop = "variables_not_required_{$side_disp}";
        if ($subsetPanel->$prop != $change_to) {
            $confProp = "variables_{$side_disp}_confirmed_by_user_id";
            $subsetPanel->$confProp = $_SESSION['Login']['UserID'];
        }
        $subsetPanel->$prop = $change_to;
        $subsetPanel->save();

        DashCronAPI::create_refresh_queue_entry_by_subset($subsetPanel->subset_id, false, 119);

        return true;
    }

    public static function getProjectCategories()
    {
        $res = mysql_query("SELECT id, name FROM project_categories");
        $options = array();
        $i = 0;
        while ($category = mysql_fetch_assoc($res)) {
            $options[$i]['id'] = "{$category['id']}";
            $options[$i]['name'] = "{$category['name']}";
            $i++;
        }
        echo json_encode($options);
        return $options;
    }

    public static function getNamesByRole($role_name)
    {
        $rolesClass = new Roles();
        $userRolesClass = new UserRoles();
        $userClass = new Users();
        $roleDetails = $rolesClass->fetchByName($role_name);
        $users = $userRolesClass->getUsersByRoleId($roleDetails["id"]);
        $options = '';
        foreach ($users as $user) {
            $user_details = $userClass->fetchById($user->user_id);
            if (!$user_details['active']) {
                continue;
            }
            $options .= "{$user_details['first_name']} {$user_details['last_name']}~~";
        }
        echo $options;
        return $options;
    }

    public static function setSubsetImageSubjectNumber($subset_image_id, $subject_number)
    {
        mysql_query("START TRANSACTION");

        try {
            // get the old subset image for reference when updates the card_images table
            $res_old_subset_images = mysql_query("SELECT * FROM subset_images WHERE id={$subset_image_id}");
            $old_subset_image = mysql_fetch_assoc($res_old_subset_images);
            // update subset images with new subject number
            mysql_query("UPDATE subset_images SET subject_number={$subject_number} WHERE id={$subset_image_id}");

            /*
             * When subject number changes, all associated card_image records should be updated with the new card_subject_number
             * unless they have been explicitly overridden already.
             * i.e. If the card_images.card_subject_number does NOT match the ID of the card_subject record for the OLD
             * subset_images.subject_number value, then it should NOT be updated.
             */

            if (is_null($old_subset_image['subject_number'])) {
                $where = " AND card_subject_number IS NULL ";
            } else {
                $where = " AND card_subject_number={$old_subset_image['subject_number']} ";
            }

            mysql_query("UPDATE card_images
                     SET card_subject_number={$subject_number}
                     WHERE
                        subset_image_id={$subset_image_id}
                        {$where}");

            mysql_query("UPDATE card_subjects cs
                     INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                     SET cs.force_sl_refresh=1
                     WHERE cp.subset_panel_id={$old_subset_image['subset_panel_id']}");

            mysql_query("COMMIT");
        } catch (Exception $e) {
            mysql_query("ROLLBACK");
            error_log($e);
            //echo $e->getMessage();
        }
    }

    public static function setCropsterPanelOptions($subsetPanelId)
    {
        $cardPanelOptionsTable = new CardPanelOptions();
        $subsetPanelOptionsTable = new SubsetPanelOptions();
        $subsetPanelsTable = new SubsetPanels();

        // delete all records for this subset panel from subsetpaneloptionslist
        // delete all records for this subset panel from subsetpaneloptions
        $result = mysql_query("DELETE subset_panel_options, subset_panel_options_list FROM subset_panel_options JOIN subset_panel_options_list WHERE subset_panel_options.id = subset_panel_options_list.subset_panel_options_id AND subset_panel_id = $subsetPanelId");

        foreach ($_POST as $key => $value) {
            if (substr_count($key, '|') == 3) {
                //	echo '<br>';
                //	echo "$key=$value";
                if ($value) {
                    // subsetpanelId_cardPanelOptionId_cardPanelSide = label_value
                    // 669_1_F=Horizontal_H
                    // add new records to subsetpaneloptions
                    $exploded = explode("|", $key);
                    $result = mysql_query("INSERT INTO subset_panel_options SET subset_panel_id = $exploded[0], card_panel_option_id = $exploded[1], card_panel_side = '$exploded[2]'");

                    // add new records to subset paneloptionslist
                    $exploded = explode("|", $value);
                    mysql_query("INSERT INTO subset_panel_options_list SET subset_panel_options_id = " . mysql_insert_id() . ", label = '$exploded[0]', value = '$exploded[1]'");
                }
            }
        }
    }

    public static function getCropsterPanelOptions($subsetPanelId)
    {
        $cardPanelOptionGettersTable = new CardPanelOptionGetters();
        $subsetPanelOptions = $cardPanelOptionGettersTable->getlistBySubsetPanelId($subsetPanelId);
        echo(json_encode($subsetPanelOptions));
    }

    public static function set_project_billed($projectId, $billed, $userId)
    {
        $projectsTable = new Projects();
        $usersTable = new Users();

        $project = $projectsTable->fetchById($projectId);
        $user = $usersTable->fetchById($userId);

        if ($project) {
            $project->setBilled($billed, $user);
            $project->save();
        }
    }
}

if (isset($_POST) && isset($_POST['type'])) {
    foreach ($_POST as $key => $value) {
        $_POST[$key] = mysql_real_escape_string(trim($value));
    }

    $type = $_POST['type'];

    if ($type == 'editProject') {
        SaveEdit::editProject($_POST['projectId'], $_POST['code'], $_POST['name'], $_POST['active'], $_POST['coordinator'],
            $_POST['topps_coordinator'], $_POST['topps_manager'], $_POST['brand_manager'], $_POST['asstBrandManager'], $_POST['artDirector'],
            $_POST['leadDesigner'], $_POST['designer'], $_POST['subjectListEditor'], $_POST['sport_cat'], $_POST['sport_div'], $_POST['num_rex_vars'],
            $_POST['retouch_vendor'], $_POST['shipped_product'], $_POST['associate_project_manager'], $_POST['mastered_by'], $_POST['effects'],
            $_POST['production_assistant'], $_POST['street_date'], $_POST['print_vendor'], $_POST['coa_code'],
            $_POST['num_quantity_parallels'], $_POST['impo_delivery_location_id'], $_POST['tier'], $_POST['team_mode'], $_POST['clean_proofing']);
    } else if ($type == 'addProject') {
        $coaCode = (!empty($_POST['coa_code'])) ? $_POST['coa_code'] : null;

        SaveEdit::addProject($_POST['code'], $_POST['name'], $_POST['active'], $_POST['coordinator'], $_POST['topps_coordinator'], $_POST['topps_manager'],
            $_POST['brand_manager'], $_POST['asstBrandManager'], $_POST['art_director'], $_POST['lead_designer'], $_POST['designer'],
            $_POST['subjectListEditor'], $_POST['sport_cat'], $_POST['sport_div'], $_POST['num_rex_vars'], $_POST['retouch_vendor'],
            $_POST['associate_project_manager'], $_POST['mastered_by'], $_POST['effects'], $_POST['production_assistant'], $_POST['userId'],
            $_POST['street_date'], $_POST['print_vendor'], $coaCode, $_POST['impo_delivery_location_id'], $_POST['tier']);
    } else if ($type == 'addComponent')
        SaveEdit::addComponent($_POST['name'], $_POST['projectId'], $_POST['proofByBoard']);
    else if ($type == 'editComponent')
        SaveEdit::editComponent($_POST['componentId'], $_POST['name'], $_POST['proofByBoard']);
    else if ($type == 'editSubsetVariableType')
        SaveEdit::editSubsetVariableType($_POST['subsetVariableId'], $_POST['variableTypeId']);
    else if ($type == 'addSubset') {
        SaveEdit::addSubset($_POST['componentId'], $_POST['code'], $_POST['name'], $_POST['compositionMethod'], $_POST['backCompositionMethod'], $_POST['cardType'],
            $_POST['printMethod'], $_POST['proofByBoard'], $_POST['stickersRequired'], $_POST['vendor'], $_POST['is_master_multi'],
            $_POST['ignore_card_number_verification'], $_POST['ignore_required_card_number_verification'], intval(trim($_POST['num_cards_expected'])));
    } else if ($type == 'editSubset') {
        SaveEdit::editSubset($_POST['subsetId'], $_POST['name'], $_POST['code'], $_POST['compositionMethod'], $_POST['backCompositionMethod'], $_POST['cardType'],
            $_POST['printMethod'], $_POST['proofByBoard'], $_POST['stickersRequired'], $_POST['vendor'], $_POST['is_master_multi'],
            $_POST['ignore_card_number_verification'], $_POST['ignore_required_card_number_verification'], $_POST['ignore_licensing_blacklist'],
            intval(trim($_POST['num_cards_expected'])));
    } else if ($type == 'addSubsetPanel') {
        SaveEdit::addSubsetPanel($_POST['subsetId'], $_POST['panel_code'], $_POST['panel_name'], $_POST['num_images_front'],
            $_POST['num_images_back'], $_POST['default_frame_front_vertical'],
            $_POST['default_frame_front_horizontal'], $_POST['default_frame_back_vertical'], $_POST['default_frame_back_horizontal'],
            $_POST['plateArray'], $_POST['userid'], $_POST['vars_not_req_front'], $_POST['vars_not_req_back'], $_POST['plateArray_back'],
            $_POST['comp_not_req_front'], $_POST['comp_not_req_back']);
    } else if ($type == 'addDefaultSubsetPanels')
        SaveEdit::addDefaultSubsetPanels($_POST['cardType'], $_POST['subset_id']);
    else if ($type == 'editSubsetPanel') {
        SaveEdit::editSubsetPanel($_POST['subsetPanelId'], $_POST['panel_code'], $_POST['panel_name'], $_POST['num_images_front'],
            $_POST['num_images_back'], $_POST['default_frame_front_vertical'], $_POST['default_frame_front_horizontal'],
            $_POST['default_frame_back_vertical'], $_POST['default_frame_back_horizontal'], $_POST['vars_not_req_front'],
            $_POST['vars_not_req_back'], $_POST['comp_not_req_front'], $_POST['comp_not_req_back']);
    } else if ($type == 'deletePanel')
        SaveEdit::deletePanel((int)$_POST['panelId']);
    else if ($type == 'refreshPanel')
        SaveEdit::refreshSubsetPanel($_POST['panelId']);
    else if ($type == 'getCropsterFrames')
        SaveEdit::getCropsterFrames($_POST['projectCode']);
    else if ($type == 'getToppsCoordinators')
        SaveEdit::getCoordinators();
    else if ($type == 'getRexCoordinators')
        SaveEdit::getCoordinators("rex");
    else if ($type == 'getAsstBrandManagers')
        SaveEdit::getNamesByRole("Assistant Brand Manager");
    else if ($type == 'getArtDirectors')
        SaveEdit::getNamesByRole("Art Director");
    else if ($type == 'getLeadDesigners')
        SaveEdit::getNamesByRole("Designer");
    else if ($type == 'getSubjectListEditor')
        SaveEdit::getNamesByRole("Editor");
    else if ($type == 'getProjectCategories')
        SaveEdit::getProjectCategories();
    else if ($type == 'getForProjectSelects')
        SaveEdit::getForProjectSelects();
    else if ($type == 'setSubsetImageSubjectNumber')
        SaveEdit::setSubsetImageSubjectNumber($_POST['subset_image_id'], $_POST['subject_number_new']);
    else if ($type == 'setCropsterPanelOptions')
        SaveEdit::setCropsterPanelOptions($_POST['panelId']);
    else if ($type == 'getCropsterPanelOptions')
        SaveEdit::getCropsterPanelOptions($_POST['panelId']);
    else if ($type == 'change_variables_required') {
        $result = SaveEdit::change_variables_required($_POST['subset_panel_id'], $_POST['change_to'], $_POST['side_disp']);
        echo json_encode($result);
    } else if ($type == 'set_project_billed') {
        $result = SaveEdit::set_project_billed($_POST['project_id'], $_POST['billed'], $_POST['user_id']);
    }
}
