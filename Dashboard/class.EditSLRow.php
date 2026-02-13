<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CardSubjects.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CardImages.php');
require_once("../Excel_V2/includes/uploadDoc.php");
require_once('../includes/class.DataQueueSubjectList.php');
require_once('class.OSLEFuncs.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../includes/class.PickupCardHelper.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../ScheduledTasks/ERQEventHelpers/ERQFourAllUpdateCard.php');;

@session_start();

class EditSLRow
{
    public $columns_previous;
    public $columns_new;
    public $cardSubjectsTable;
    public $sl_id;
    public $project_id;
    public $subset_id;
    public $subset;
    public $cardImagesTable;
    public $user_id;
    public $refresh_schedule = false;
    public $pu_image_updated = false;

    public function __construct($row)
    {
        $this->cardSubjectsTable = new CardSubjects();
        $this->cardImagesTable = new CardImages();
        $this->columns_previous = $this->cardSubjectsTable->fetchById($row['id']);
        $this->columns_new = $row;
        $this->project_id = $this->columns_new['project_id'];

        $res_subset = mysql_query("SELECT su.*, ca.topps_card_id, pr.code AS project_code
                                   FROM card_panels cp
                                   INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                   INNER JOIN subsets su ON sp.subset_id = su.id
                                   INNER JOIN components co ON su.component_id = co.id
                                   INNER JOIN projects pr ON co.project_id = pr.id
                                   INNER JOIN cards ca ON cp.card_id = ca.id
                                   WHERE cp.id={$this->columns_previous->card_panel_id}");

        $this->subset = mysql_fetch_assoc($res_subset);
        $this->subset_id = $this->subset['id'];
        $this->columns_new['subset_id'] = $this->subset_id;

        $this->user_id = $_SESSION['Login']['UserID'];
        UploadExcel::$projectId = $this->project_id;
        UploadExcel::$userIdUploading = $this->user_id;
        mysql_query("UPDATE projects SET sl_is_current=0 WHERE id={$this->project_id}");

        if (empty($this->columns_new['sl_id'])) {
            $resGetSLRes = mysql_query("SELECT id, list_version FROM subject_lists WHERE project_id={$this->project_id} AND completed_upload=1 ORDER BY id DESC");
            $SLRow = mysql_fetch_assoc($resGetSLRes);
            $this->sl_id = $SLRow['id'];
        } else {
            $this->sl_id = $this->columns_new['sl_id'];
        }

        $this->update_row();

        if ($this->refresh_schedule) {
            $subsets_to_update = array($this->subset_id => true);
            $subs_reset_json = json_encode($subsets_to_update);
            $call_url = URL_APPLICATION_BASE . "Scheduling/class.ScheduleAPI.php";

            $reqs = array(
                'reset_actual_dates_for_group_from_sl' => 1,
                'project_id' => $this->project_id,
                'subsets' => $subs_reset_json,
                'api_req' => '1'
            );

            curl_request_no_response($call_url, $reqs);
        }

        if ($this->pu_image_updated) {
            DashCronAPI::queueRefreshesForProjectCards($this->subset['project_code'], array($this->subset['topps_card_id']), 150);
        }
    }

    protected function set_upload_excel_project()
    {
        if (empty(UploadExcel::$project) || empty(UploadExcel::$project['code'])) {
            $res = mysql_query("SELECT * FROM projects WHERE id={$this->project_id}");
            UploadExcel::$project = mysql_fetch_assoc($res);
        }
    }

    protected function update_row()
    {
        $this->columns_previous = $this->columns_previous->toArray();
        foreach ($this->columns_previous as $column => $column_value) {
            if (array_key_exists($column, $this->columns_new) && $this->columns_new["{$column}"] != $column_value) {
                // if the column has changed...
                $this->columns_new["{$column}"] = trim($this->columns_new["{$column}"]);
                // the following columns require that tables other than card_subjects be updated
                if ($column === "orientation") {
                    $or_arr = array('card_orientation' => $this->columns_new["{$column}"],
                        'card_panel_id' => $this->columns_new["card_panel_id"],
                        'cs_id_in_db' => $this->columns_new['id'],
                        'subject_sides' => array('F'));

                    UploadExcel::setCardPanelsOrientation($or_arr);
                } else if ($column === "board") {
                    $res_sub = mysql_query("SELECT * FROM subsets WHERE id={$this->subset_id}");
                    UploadExcel::setCardPanelsOrientation(array('board' => $this->columns_new["{$column}"],
                        'card_panel_id' => $this->columns_new["card_panel_id"],
                        'cs_id_in_db' => $this->columns_new['id'],
                        'subject_sides' => array('F')),
                        true, mysql_fetch_assoc($res_sub));
                } else if ($column === "inactive") {
                    if (!empty($this->columns_new["{$column}"]))
                        $this->columns_new["{$column}"] = '1';
                    else
                        $this->columns_new["{$column}"] = '';

                    UploadExcel::setCardsActiveColumn(array('inactive' => $this->columns_new["{$column}"],
                        'topps_card_id' => $this->columns_new['topps_card_id'],
                        'subset_id' => $this->subset_id,
                        'cs_id_in_db' => $this->columns_new['id'],
                        'subject_sides' => array('F')));

                    $this->refresh_schedule = true;
                } else if ($column === "do_not_compose") {
                    $this->set_upload_excel_project();
                    UploadExcel::setCardsComposeColumn(array('do_not_compose' => $this->columns_new["{$column}"],
                        'topps_card_id' => $this->columns_new['topps_card_id'],
                        'subset_id' => $this->subset_id,
                        'cs_id_in_db' => $this->columns_new['id'],
                        'subject_sides' => array('F')));
                } else if ($column === "pickup_image_front") {
                    $this->columns_new["pickup_image_front"] = $this->set_pu_image_on_card_image('F', $this->columns_new["{$column}"], $this->columns_new['id']);
                } else if ($column === "pickup_image_back") {
                    $this->columns_new["pickup_image_back"] = $this->set_pu_image_on_card_image('B', $this->columns_new["{$column}"], $this->columns_new['id']);
                } else if ($column === "pickup_card_back") {
                    $this->prepare_pu_card_arr($this->columns_new, 'B');
                } else if ($column === "pickup_card_front") {
                    $this->prepare_pu_card_arr($this->columns_new, 'F');
                }

                // all columns require that card_subjects be updated
                $this->set_history($column, $this->columns_new["{$column}"], $column_value); // set the olse_history table with the change in values
            }
        }
        $this->set_card_subjects();
    }

    protected function prepare_pu_card_arr($columns_new, $side)
    {
        $columns_new['card_panel_id_char'] = $columns_new['Panel'];
        $this->set_upload_excel_project();
        UploadExcel::setPickupCard($columns_new, $side);
    }

    protected function set_card_subjects()
    {
        // some legacy assignments to mesh with older excel parser variable names
        $this->columns_new['subject_id'] = $this->columns_new['subject_number'];
        $this->columns_new['plate_id'] = $this->columns_new['plate_number'];
        $this->columns_new['player_first_name'] = $this->columns_new['first_name'];
        $this->columns_new['player_last_name'] = $this->columns_new['last_name'];
        $this->columns_new['player_team'] = $this->columns_new['team'];
        $this->columns_new['player_position'] = $this->columns_new['position'];
        $this->columns_new['form_number'] = $this->columns_new['form'];
        $this->columns_new['card_orientation'] = $this->columns_new['orientation'];

        for ($ir = 1; $ir < 26; $ir++) {
            if (isset($this->columns_new["rex_var_{$ir}"])) {
                $this->columns_new["RexVar{$ir}"] = $this->columns_new["rex_var_{$ir}"];
            }
        }

        $this->columns_new['pickup_variables_front'] = $this->columns_new['pickup_variable_front'];
        $this->columns_new['pickup_variables_back'] = $this->columns_new['pickup_variable_back'];
        $this->columns_new['card_panel_id_char'] = $this->columns_new['Panel'];

        $cs = $this->cardSubjectsTable->fetchByPanelSubjectPlate($this->columns_new['card_panel_id'], $this->columns_new['subject_id'], $this->columns_new['plate_id']);
        // let the sl uploader workout locks etc..
        UploadExcel::setCardsSubjectsTable($this->columns_new, null, null, $cs);
    }

    protected function set_pu_image_on_card_image($side, $new_pu_image, $card_subject_id)
    {

        $pickupImageArr = UploadExcel::get_pickup_image_array($new_pu_image);
        $getImgPosRes = OSLEFuncs::get_images_setup($card_subject_id, $side);
        $this->refresh_schedule = true;
        $this->pu_image_updated = true;

        $i = 0;
        while ($card_image_r = mysql_fetch_assoc($getImgPosRes)) {
            $pickup_image = (isset($pickupImageArr[$i])) ? trim($pickupImageArr[$i]) : "";
            $target_image_name = strtoupper($card_image_r['project_code'] . '_' . $card_image_r['topps_card_id'] . $card_image_r['panel_code'] . $side . $card_image_r['image_position']);

            $pickup_image = $this->cardImagesTable->expandPickupImageName($pickup_image, $target_image_name);
            if ($pickup_image == $card_image_r['project_code'] . "_") $pickup_image = "";

            $additional_update_parameters = '';
            if ($card_image_r['pickup_image'] != $pickup_image) {
                // update image received column to not received so that the image received script can reevaluate the image in cumulus
                $additional_update_parameters .= ", image_received=NULL";

                $origninal_pu_cropster = UploadExcel::does_pu_image_pu_cropster($card_image_r['pickup_image']);
                $target_pu_cropster = UploadExcel::does_pu_image_pu_cropster($pickup_image);

                if (!$origninal_pu_cropster && $target_pu_cropster)
                    $additional_update_parameters .= ", hide_from_cropster=1";
                else if ($origninal_pu_cropster && !$target_pu_cropster)
                    $additional_update_parameters .= ", hide_from_cropster=0";
            }

            mysql_query("UPDATE card_images
                         SET pickup_image='{$pickup_image}'{$additional_update_parameters}
                         WHERE id={$card_image_r['image_id']}");

            $i++;
        }

        return $new_pu_image;
    }

    protected function set_history($column_name, $new_column_value, $old_column_value)
    {
        OSLEFuncs::set_history($column_name, $new_column_value, $old_column_value,
            $this->columns_previous['id'], $this->user_id,
            $this->sl_id, "Added from EditSLRow->set_history.");
    }

    public static function cropster_options_panel_edit($opts)
    {
        $res_cp_opts = mysql_query("SELECT cpo.node_name
                                     FROM card_panel_options cpo
                                     WHERE
                                         cpo.id = {$opts['card_panel_option_id']}");

        $row_cp_opts = mysql_fetch_assoc($res_cp_opts);
        if (!$row_cp_opts) return;
        $side_disp = ($opts['side'] == 'F') ? 'front' : 'back';
        $new_val = '';
        $old_val = '';

        $res_get_cp = mysql_query("SELECT * FROM card_panels WHERE id = {$opts['card_panel_id']}");
        $row_cp = mysql_fetch_assoc($res_get_cp);
        if ($row_cp && isset($row_cp["{$row_cp_opts['node_name']}_{$side_disp}"])) {
            $old_val = $row_cp["{$row_cp_opts['node_name']}_{$side_disp}"];
        }

        if (trim($opts['new_label']) != '') {
            $res_cp_option_list_value = mysql_query("SELECT cpol.value
                                                     FROM card_panel_option_list cpol
                                                     WHERE
                                                         cpol.card_panel_options_id = {$opts['card_panel_option_id']}
                                                         AND cpol.label = '{$opts['new_label']}'");

            $row_cp_opt_val = mysql_fetch_assoc($res_cp_option_list_value);

            if ($row_cp_opt_val) {
                mysql_query("UPDATE card_panels
                             SET {$row_cp_opts['node_name']}_{$side_disp} = '{$row_cp_opt_val['value']}'
                             WHERE
                                 id = {$opts['card_panel_id']}");

                $new_val = $row_cp_opt_val['value'];
            } else {
                $new_val = 'ERROR: option not found';
            }
        } else {
            mysql_query("UPDATE card_panels
                         SET {$row_cp_opts['node_name']}_{$side_disp} = ''
                         WHERE
                             id = {$opts['card_panel_id']}");

            $new_val = '';
        }

        @session_start();
        if (isset($_SESSION['Login']['UserID'])) {
            OSLEFuncs::set_osle_history_non_sl($opts['card_panel_id'], $_SESSION['Login']['UserID'],
                "{$row_cp_opts['node_name']}_{$side_disp}", $old_val, $new_val);
        }
    }
}

if (isset($_POST)) {
    if (isset($_POST['set_row'])) {
        //echo $_POST['new_row']; exit();
        $new_row = json_decode($_POST['new_row'], true);
        $updater = new EditSLRow($new_row);
    } else if (isset($_POST['cropster_options_panel_edit'])) {
        $opts = json_decode($_POST['cropster_options_panel_edit'], true);
        EditSLRow::cropster_options_panel_edit($opts);
    }
}
