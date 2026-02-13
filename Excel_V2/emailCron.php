<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.SubjectLists.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Projects.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../Dashboard/class.CardImagesNoZ.php');
require_once('../messaging/class.userPreferences.php');

$subjectListsTable = new SubjectLists();
$projectsT = new Projects();
$subjectList = $subjectListsTable->fetchById($_REQUEST['idOfSubjectListRow']);
$subsetsTable = new Subsets();
$usersClass = new Users();
$sl_errors_exist = false;

if (isset($_REQUEST['hid_comps_on_verification']) && !empty($_REQUEST['hid_comps_on_verification'])) {
    $hid_comps_on_verification = "<br/><b>Hidden components in TCF:</b> <span style='color: red;'>{$_REQUEST['hid_comps_on_verification']}</span>";
} else {
    $hid_comps_on_verification = '';
}

$resGetUploader = mysql_query("SELECT
                                        users.email,
                                        CONCAT(users.first_name, ' ', users.last_name) AS full_name
                                   FROM users
                                   WHERE users.id='{$_REQUEST['userUploadingID']}'
                                   LIMIT 1");

$rowGetUploader = mysql_fetch_assoc($resGetUploader);

if (isset($_REQUEST['addNote']) && !empty($_REQUEST['addNote']))
    $note = urldecode($_REQUEST['addNote']);
else
    $note = 'No note provided.';

$fileName[] = $subjectList['file_name'];
$ChangedArr = json_decode($subjectList['import_log'], true);
$projectO = $projectsT->fetchById($subjectList['project_id']);
$projectCode = $projectO->code;

require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');
$transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
Zend_Mail::setDefaultTransport($transport);

$to_send_to = array();

if (TCF_APP_ENV === 'PROD') {
    $to_send_to["vsita@collectfanatics.com"] = "Vince Sita";
    $to_send_to["etanelli@collectfanatics.com"] = "Evan Tanelli";
    $to_send_to["JDavitt@collectfanatics.com"] = "Jen Davitt";
    $to_send_to["rloffredo@collectfanatics.com"] = "Rheannon Loffredo";

    $to_send_to[$rowGetUploader['email']] = $rowGetUploader['full_name'];

    $res = mysql_query("SELECT
                                users.email,
                                CONCAT(users.first_name, ' ', users.last_name) AS full_name
                            FROM
                                projects
                            INNER JOIN
                                users ON projects.production_coordinator_topps = users.id
                            WHERE
                                projects.code='{$projectCode}'

                            UNION ALL
                            
                            SELECT
                                users.email,
                                CONCAT(users.first_name, ' ', users.last_name) AS full_name
                            FROM
                                projects
                            INNER JOIN
                                users ON projects.project_manager_topps = users.id
                            WHERE
                                projects.code='{$projectCode}'

                            UNION ALL

                            SELECT
                                users.email,
                                CONCAT(users.first_name, ' ', users.last_name) AS full_name
                            FROM
                                projects
                            INNER JOIN
                                users ON projects.production_coordinator = users.id
                            WHERE
                                projects.code='{$projectCode}'

                            UNION ALL

                            SELECT
                                users.email,
                                CONCAT(users.first_name, ' ', users.last_name) AS full_name
                            FROM
                                projects
                            INNER JOIN
                                users ON projects.subject_list_editor = users.id
                            WHERE
                                projects.code='{$projectCode}'

                            UNION ALL

                            SELECT
                                users.email,
                                CONCAT(users.first_name, ' ', users.last_name) AS full_name
                            FROM
                                projects
                            INNER JOIN
                                users ON projects.associate_project_manager = users.id
                            WHERE
                                projects.code='{$projectCode}'

                            UNION ALL

                            SELECT
                                users.email,
                                CONCAT(users.first_name, ' ', users.last_name) AS full_name
                            FROM
                                projects
                            INNER JOIN
                                users ON projects.assistant_brand_manager = users.id
                            WHERE
                                projects.code='{$projectCode}'
                                ");

    while ($row = mysql_fetch_assoc($res)) {
        $to_send_to[$row['email']] = $row['full_name'];
    }
} else {
    $to_send_to["krio@collectfanatics.com"] = "Kevin Rio";
}

if (count($ChangedArr['CardSubjects']) > 0) {
    $sl_conf_email_new_subjects = "
            <table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"540\" cellpadding=\"0\">
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" valign=\"bottom\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">
                        <h3 style=\"font-size: 13px; font-family: Verdana, sans-serif; color: #000;\"><br /><span class=\"shout\" style=\"color: #067EBD;\">Subjects Added</span></h3>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"280\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Subset</h4>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"70\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Panel</h4>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"70\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Subject</h4>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"70\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Plate</h4>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"210\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Player Name</h4>
                    </td>
                </tr>";

    foreach ($ChangedArr['CardSubjects'] as $alteredCardSubject) {
        $sl_conf_email_new_subjects .= "
                    <tr>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">" . $alteredCardSubject['topps_card_id'] . "</td>
                        <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"280\">";

        if (isset($alteredCardSubject['subset'])) {
            $subset = $subsetsTable->fetchById($alteredCardSubject['subset']);
        } else {
            $subset['name'] = "No Subset Name Defined";
        }

        $subset['name'] = substr($subset['name'], 0, 28);

        $sl_conf_email_new_subjects .= "{$subset['name']}</td>
                        <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"70\">{$alteredCardSubject['panel_code']}</td>
                        <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"70\">{$alteredCardSubject['subject_id']}</td>
                        <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"70\">{$alteredCardSubject['plate_id']}</td>
                        <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"210\">{$alteredCardSubject['player_first_name']} {$alteredCardSubject['player_last_name']}</td>
                    </tr>";
    }

    $sl_conf_email_new_subjects .= "</table>";
} else {
    $sl_conf_email_new_subjects = '';
}

if (count($ChangedArr['CardInactiveSubjects']) > 0) {
    $sl_conf_email_active_status_changes = "<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"540\" cellpadding=\"0\">
            <tr>
                <td class=\"bordered-bottom\" align=\"center\" valign=\"bottom\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\"><h3 style=\"font-size: 13px; font-family: Verdana, sans-serif; color: #000;\"><br /><br /><span class=\"shout\" style=\"color: #067EBD;\">Status Change</span></h3></td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"280\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Subset</h4>
                </td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"90\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Panel</h4>
                </td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"90\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Changed To</h4>
                </td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"210\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Player Name</h4>
                </td>
            </tr>";
    $alteredCardSubject = null;
    foreach ($ChangedArr['CardInactiveSubjects'] as $alteredCardSubject) {
        $sl_conf_email_active_status_changes .= "
                    <tr>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">" . $alteredCardSubject['topps_card_id'] . "</td>
                        <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"280\">
                ";

        if (isset($alteredCardSubject['subset'])) {
            $subset = $subsetsTable->fetchById($alteredCardSubject['subset']);
        } else {
            $subset['name'] = "No Subset Name Defined";
        }

        $subset['name'] = substr($subset['name'], 0, 28);

        $sl_conf_email_active_status_changes .= "
                    {$subset['name']}</td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"90\">{$alteredCardSubject['panel_code']}</td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"90\">{$alteredCardSubject['inactive']}</td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"210\">{$alteredCardSubject['player_first_name']} {$alteredCardSubject['player_last_name']}</td>
                </tr>";
    }

    $sl_conf_email_active_status_changes .= "</table>";
} else {
    $sl_conf_email_active_status_changes = '';
}

function get_pu_image_update_table_head($title = 'All PU Image Updates')
{
    return "
            <table cellspacing=\"0\" align=\"left\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"530\" cellpadding=\"0\">
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" valign=\"bottom\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">
                        <h3 style=\"font-size: 13px; font-family: Verdana, sans-serif; color: #000;\"><br /><span class=\"shout\" style=\"color: #067EBD;\">{$title}</span></h3>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"280\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Subset</h4>

                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"150\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Target ID</h4>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"150\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Prev Pickup</h4>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"150\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">New Pickup</h4>
                    </td>
                </tr>
        ";
}

$has_already_picked_up_changes = false;

if (count($ChangedArr['PickupImages']) > 0) {
    $sl_conf_email_pickup_image_changes = get_pu_image_update_table_head();
    $sl_conf_email_pickup_image_changes_only_already_picked_up = get_pu_image_update_table_head('Already Picked up PU Image Changes');

    $piped_pu_image_changes = '';
    $piped_pu_image_changes_only_alredy_picked_up = '';

    $allImageNames = array();

    foreach ($ChangedArr['PickupImages'] as $alteredPickupImage) {
        if (!in_array($alteredPickupImage['target'], $allImageNames, true)) {
            $allImageNames[] = $alteredPickupImage['target'];
        }
    }

    if (count($allImageNames)) {
        $cipGather = new CumulusCIPImageInfoGatherer($allImageNames);
        $cipGather->search();
    }

    foreach ($ChangedArr['PickupImages'] as $alteredPickupImage) {
        $sl_conf_email_pickup_image_changes .= "
            <tr>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">{$alteredPickupImage['topps_card_id']}</td>
                <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"280\">";

        if (isset($alteredPickupImage['subset'])) {
            $subset = $subsetsTable->fetchById($alteredPickupImage['subset']);
        } else {
            $subset['name'] = "No Subset Name Defined";
        }

        $subset['name'] = substr($subset['name'], 0, 28);

        $sl_conf_email_pickup_image_changes .= "
                    {$subset['name']}</td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"150\">" . $alteredPickupImage['target'] . "</td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"150\">" . $alteredPickupImage['changePickupOld'] . "</td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"150\">" . $alteredPickupImage['changePickup'] . "</td>
                </tr>";

        $new_changed = str_replace('*', '', $alteredPickupImage['changePickup']);

        if (!empty($new_changed))
            $piped_pu_image_changes .= "{$new_changed} || ";

        $target_image_o = CardImagesNoZ::fetchByImageName($alteredPickupImage['target']);
        if (mysql_num_rows($target_image_o)) {
            $target_image_o = array_shift(CardImagesNoZ::load_res_full_info($target_image_o, array('code' => $projectCode)));
            if ($target_image_o->is_pickup && $target_image_o->pickup_status_ == 'copied') {
                $has_already_picked_up_changes = true;
                $sl_conf_email_pickup_image_changes_only_already_picked_up .= "
                    <tr>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">{$alteredPickupImage['topps_card_id']}</td>
                        <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"280\">";

                $sl_conf_email_pickup_image_changes_only_already_picked_up .= "
                            {$subset['name']}</td>
                            <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"150\">" . $alteredPickupImage['target'] . "</td>
                            <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"150\">" . $alteredPickupImage['changePickupOld'] . "</td>
                            <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"150\">" . $alteredPickupImage['changePickup'] . "</td>
                        </tr>";

                if (!empty($new_changed))
                    $piped_pu_image_changes_only_alredy_picked_up .= "{$new_changed} || ";
            }
        }
    }

    $sl_conf_email_pickup_image_changes .= "</table>";
    $sl_conf_email_pickup_image_changes_only_already_picked_up .= "</table>";

    if (!empty($piped_pu_image_changes)) {
        $piped_pu_image_changes = substr($piped_pu_image_changes, 0, -4);
        $piped_pu_image_changes = "<br/><span style='font-size: 9px; font-weight: 900;'>{$piped_pu_image_changes}</span>";
    }

    if (!empty($piped_pu_image_changes_only_alredy_picked_up)) {
        $piped_pu_image_changes_only_alredy_picked_up = substr($piped_pu_image_changes_only_alredy_picked_up, 0, -4);
        $piped_pu_image_changes_only_alredy_picked_up = "<br/><span style='font-size: 9px; font-weight: 900;'>{$piped_pu_image_changes_only_alredy_picked_up}</span>";
    }
} else {
    $sl_conf_email_pickup_image_changes = '';
    $sl_conf_email_pickup_image_changes_only_already_picked_up = '';
    $piped_pu_image_changes = '';
    $piped_pu_image_changes_only_alredy_picked_up = '';
}

if (count($ChangedArr['PickupImageErrors']) > 0) {
    $sl_errors_exist = true;
    $sl_conf_email_image_errors = "
            <table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"450\" cellpadding=\"0\">
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" valign=\"bottom\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"250\"><h3 style=\"font-size: 13px; font-family: Verdana, sans-serif; color: red;\"><br />Panel Images<br /><span class=\"shout\" style=\"color: red;\">Not Setup</span></h3></td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"70\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Panel</h4>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"70\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Side</h4>
                    </td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"70\">
                        <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Sub</h4>
                    </td>
                </tr>";

    foreach ($ChangedArr['PickupImageErrors'] as $alteredCardSubject) {
        $subsetWithError = $subsetsTable->fetchById($alteredCardSubject['subset_id']);

        $sl_conf_email_image_errors .= "
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"250\">" . $subsetWithError['name'] . "</td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"70\">
                        {$alteredCardSubject['panel']}
                    </td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"70\">
                        {$alteredCardSubject['side']}
                    </td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"70\">
                        {$alteredCardSubject['subject']}
                    </td>
                </tr>";
    }

    $sl_conf_email_image_errors .= "</table>";
} else {
    $sl_conf_email_image_errors = '';
}

if (count($ChangedArr['generic_errors']) > 0) {
    $sl_errors_exist = true;
    $sl_conf_email_board_errors = "
            <table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"450\" cellpadding=\"0\">
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" valign=\"bottom\" style=\"border-bottom: 1px solid #d6d6d6;\" ><h3 style=\"font-size: 13px; font-family: Verdana, sans-serif; color: red;\">Board Error</h3></td>
                </tr>
        ";

    foreach ($ChangedArr['generic_errors'] as $error) {
        $sl_conf_email_board_errors .= "
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">" . $error . "</td>
                </tr>
            ";
    }

    $sl_conf_email_board_errors .= "</table>";
} else {
    $sl_conf_email_board_errors = '';
}

function get_table_def($title)
{
    return "
                <table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"450\" cellpadding=\"0\">
                    <tr>
                        <td class=\"bordered-bottom\" align=\"center\" valign=\"bottom\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"120\"><h3 style=\"font-size: 13px; font-family: Verdana, sans-serif; color: #067EBD;\">{$title}</span></h3></td>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">
                            <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Subset</h4>
                        </td>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"120\">
                            <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">New Value</h4>
                        </td>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"120\">
                            <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Old Value</h4>
                        </td>
                    </tr>";
}

$sl_conf_email_non_image_pickup_changes = '';

if (count($ChangedArr['non_image_pickups']) > 0) {
    foreach ($ChangedArr['non_image_pickups'] as $column_name => $sides) {
        foreach ($sides as $side => $changes) {
            $sl_conf_email_non_image_pickup_changes .= get_table_def("Pickup {$column_name} {$side}");
            foreach ($changes as $change) {
                $sl_conf_email_non_image_pickup_changes .= "
                        <tr>
                            <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['target']}</td>
                            <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['subset_name']}</td>
                            <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['new']}</td>
                            <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['old']}</td>
                        </tr>
                    ";
            }
            $sl_conf_email_non_image_pickup_changes .= "</table>";
        }
    }
}

if (count($ChangedArr['legal'])) {
    $sl_conf_email_legal_changes = get_table_def("Legal");

    foreach ($ChangedArr['legal'] as $change) {
        $sl_conf_email_legal_changes .= "
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['target']}</td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['subset_name']}</td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['new']}</td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['old']}</td>
                </tr>
            ";
    }

    $sl_conf_email_legal_changes .= "</table>";
} else {
    $sl_conf_email_legal_changes = '';
}

if (count($ChangedArr['card_number'])) {
    $sl_conf_email_card_number_changes = get_table_def("Card Number");

    foreach ($ChangedArr['card_number'] as $change) {
        $sl_conf_email_card_number_changes .= "
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['target']}</td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['subset_name']}</td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['new']}</td>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['old']}</td>
                </tr>
            ";
    }

    $sl_conf_email_card_number_changes .= "</table>";
} else {
    $sl_conf_email_card_number_changes = '';
}

if (count($ChangedArr['rex_vars'])) {
    $sl_conf_email_rex_var_changes = '';

    foreach ($ChangedArr['rex_vars'] as $column_name => $changes) {
        $sl_conf_email_rex_var_changes .= get_table_def($column_name);

        foreach ($changes as $change) {
            $sl_conf_email_rex_var_changes .= "
                    <tr>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['target']}</td>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['subset_name']}</td>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['new']}</td>
                        <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\">{$change['old']}</td>
                    </tr>
                ";
        }
        $sl_conf_email_rex_var_changes .= "</table>";
    }
} else {
    $sl_conf_email_rex_var_changes = '';
}

if (count($ChangedArr['SubjectLockedErrors']) > 0) {
    $sl_conf_email_subject_locked_errors = "<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"450\" cellpadding=\"0\">
            <tr>
                <td class=\"bordered-bottom\" align=\"center\" valign=\"bottom\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"250\">
                    <h3 style=\"font-size: 13px; font-family: Verdana, sans-serif; color: red;\"><br />OSLE changes<br /><span class=\"shout\" style=\"color: red;\">not yet sync'd</span></h3>
                </td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Card ID</h4>
                </td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Panel</h4>
                </td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Subject</h4>
                </td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"100\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">Column</h4>
                </td>
                <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"260\">
                    <br /><h4 style=\"font-size: 12px; font-family: Arial, sans-serif; color: #000;\">User</h4>
                </td>
            </tr>";

    foreach ($ChangedArr['SubjectLockedErrors'] as $alteredCardSubject) {
        $subsetWithError = $subsetsTable->fetchById($alteredCardSubject['subset']);

        $sl_conf_email_subject_locked_errors .= "
                <tr>
                    <td class=\"bordered-bottom\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6;\" width=\"250\">" . $subsetWithError['name'] . "</td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"100\">
                        {$alteredCardSubject['topps_card_id']}
                    </td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"100\">
                        {$alteredCardSubject['panel_code']}
                    </td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"100\">
                        {$alteredCardSubject['subject_id']}
                    </td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"100\">
                        {$alteredCardSubject['locked_column']}
                    </td>
                    <td class=\"bordered-bottom-left\" align=\"center\" style=\"border-bottom: 1px solid #d6d6d6; border-left: 1px solid #d6d6d6;\" width=\"260\">
                        {$alteredCardSubject['user']}
                    </td>
                </tr>";
    }

    $sl_conf_email_subject_locked_errors .= "</table>";
} else {
    $sl_conf_email_subject_locked_errors = '';
}

if (!empty($hid_comps_on_verification) || $sl_errors_exist) {
    $to_send_to["mpiscitelli@collectfanatics.com"] = "Michele Piscitelli";
}

foreach ($to_send_to as $email_addr => $f_name) {
    $email_body_exists_for_user = false;
    $user_ = $usersClass->fetchByEmail($email_addr);
    $user_id_ = ($user_) ? $user_->id : 0;
    $user_prefs = new MessagingUserPreferences($user_id_);
    $mail = new Zend_Mail('utf-8');
    $mail->setFrom("noreply@rex3.com", "Topps Card Factory");
    $subject_prefix = (!empty($hid_comps_on_verification) || $sl_errors_exist) ? 'Faulty ' : '';
    $mail->setSubject("{$subject_prefix}TCF SL UPLOAD - {$fileName[0]}");
    $mail->addTo($email_addr, $f_name);

    $emailBody = "
        <html lang=\"en\">
        <head>
        	<meta content=\"text/html; charset=utf-8\" http-equiv=\"Content-Type\" />
        	<title>Topps Card Factory Email</title>
        </head>
        <body marginheight=\"0\" background=\"http://toppscardfactory.rex3.com/Excel_V2/images/bg.png\" topmargin=\"0\" marginwidth=\"0\" bgcolor=\"#E3E3E3\" offset=\"0\" leftmargin=\"0\">
        <table background=\"http://toppscardfactory.rex3.com/Excel_V2/images/bg.png\" cellspacing=\"0\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" bgcolor=\"#E3E3E3\" width=\"100%\" cellpadding=\"0\"><tr><td>
        	<br />
        	<table rules=\"none\" cellspacing=\"0\" border=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"600\" cellpadding=\"0\"><tr><td>
        		<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"560\" cellpadding=\"0\"><tr>
        			<td class=\"logo\" valign=\"top\" width=\"160\">
        				<a href=\"http://toppscardfactory.rex3.com/\" style=\"color: #2A5DB0;\"><img src=\"http://toppscardfactory.rex3.com/images/logoemail.png\" border=\"0\" height=\"50\" alt=\"\"  /></a>
        			</td>
        			<td  align=\"right\" valign=\"middle\" width=\"400\">
        				<p>
        					  <a href=\"http://toppscardfactory.rex3.com/\" style=\"color: #3a3a3a; text-decoration: underline;\">Home</a>
        					| <a href=\"http://toppscardfactory.rex3.com/Dashboard/DashMain.php\" style=\"color: #3a3a3a; text-decoration: underline;\">Dashboard</a>
        					| <a href=\"http://toppscardfactory.rex3.com/Excel_V2/recentUploads.php?slId={$_REQUEST['idOfSubjectListRow']}\" style=\"color: #3a3a3a; text-decoration: underline;\">Recent SL Uploads</a>
        					| <a href=\"http://toppscardfactory.rex3.com/Excel_V2/SubjectListChangeDetails.php?sl_id={$_REQUEST['idOfSubjectListRow']}\" style=\"color: #3a3a3a; text-decoration: underline;\">Upload Details</a>
        				</p>
        			</td>
        		</tr></table>
        	</td></tr></table>
        	<br />
        	<table rules=\"none\" cellspacing=\"0\" border=\"1\" bordercolor=\"#d6d6d6\" frame=\"border\" align=\"center\" style=\"font-size: 12px; border-color: #d6d6d6 #d6d6d6 #d6d6d6 #d6d6d6; border-collapse: collapse; font-family: Arial, sans-serif; line-height: 20px; color: #666666; border-spacing: 0px; border-width: 1px 1px 1px 1px; border-style: solid solid solid solid; background: #ffffff;\" bgcolor=\"#ffffff\" width=\"600\" cellpadding=\"0\"><tr><td>
        	<img src=\"http://toppscardfactory.rex3.com/Excel_V2/images/module-divider-3.gif\" height=\"0\" alt=\"\" width=\"600\" />
        	<h3 style=\"font-size: 16px; font-family: Arial, sans-serif; color: #067EBD; margin-left: 30px; margin-top: 15px; margin-bottom: 0px; border-bottom: 1px solid; margin-right: 30px;\">Subject list upload information</h3>
        		<table cellspacing=\"0\" align=\"center\" style=\"font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;\" width=\"540\" cellpadding=\"0\">";
    $emailBody .= "<p style=\"font-family: Arial, sans-serif; margin-top: 10px; margin-bottom: 0px;\">
        								<b>Filename:</b> {$subjectList['file_name']} <br/>
        								<b>Version #:</b> {$subjectList['list_version']} <br/>
        								<b>Upload Confirmation #:</b> {$subjectList['id']} <br/>
        								<b>Uploaded By:</b> {$rowGetUploader['full_name']} <br/>
        								<b>Sheets used:</b> {$subjectList['sheets_to_use']} <br/>
        								<b>Note:</b> {$note}
        								{$hid_comps_on_verification}
        							</p>";
    $emailBody .= "<tr><td valign=\"top\">";
    $miniEmailBody = '';

    if ($user_prefs->sl_conf_email_board_errors) $miniEmailBody .= $sl_conf_email_board_errors;
    if ($user_prefs->sl_conf_email_image_errors) $miniEmailBody .= $sl_conf_email_image_errors;
    if ($user_prefs->sl_conf_email_new_subjects) $miniEmailBody .= $sl_conf_email_new_subjects;
    if ($user_prefs->sl_conf_email_active_status_changes) $miniEmailBody .= $sl_conf_email_active_status_changes;

    if ($user_prefs->sl_conf_email_pickup_image_changes) {
        if ($user_prefs->sl_conf_email_pickup_image_changes_only_already_picked_up) {
            if ($has_already_picked_up_changes) {
                $miniEmailBody .= $sl_conf_email_pickup_image_changes_only_already_picked_up;

                if ($user_prefs->sl_conf_email_list_pu_images_pipes) {
                    $miniEmailBody .= $piped_pu_image_changes_only_alredy_picked_up;
                }
            }
        } else {
            $miniEmailBody .= $sl_conf_email_pickup_image_changes;

            if ($user_prefs->sl_conf_email_list_pu_images_pipes) {
                $miniEmailBody .= $piped_pu_image_changes;
            }
        }
    }

    if ($user_prefs->sl_conf_email_non_image_pickup_changes) $miniEmailBody .= $sl_conf_email_non_image_pickup_changes;
    if ($user_prefs->sl_conf_email_legal_changes) $miniEmailBody .= $sl_conf_email_legal_changes;
    if ($user_prefs->sl_conf_email_card_number_changes) $miniEmailBody .= $sl_conf_email_card_number_changes;
    if ($user_prefs->sl_conf_email_rex_var_changes) $miniEmailBody .= $sl_conf_email_rex_var_changes;
    if ($user_prefs->sl_conf_email_subject_locked_errors) $miniEmailBody .= $sl_conf_email_subject_locked_errors;

    if (!empty($miniEmailBody)) $email_body_exists_for_user = true;

    $emailBody .= "{$miniEmailBody}</td></tr>";
    $emailBody .= '</table>
        		<img src="http://toppscardfactory.rex3.com/Excel_V2/images/module-divider-3.gif" height="40" alt="" width="600" />

        		<table cellspacing="0" style="font-size: 12px; border-bottom: 1px solid #D0D0D0; font-family: Arial, sans-serif; line-height: 20px; color: #666666; border-top: 1px solid #D0D0D0;" bgcolor="#efefef" cellpadding="0">
        			<tr>
        				<td height="45" valign="middle" width="30">&nbsp;</td>
        				<td height="45" valign="middle" width="120"><b style="color: #333333;">TCF quick links:</b></td>
        				<td height="45" valign="middle" width="25">
        					<a href="http://toppscardfactory.rex3.com/" title="" style="color: #3a3a3a; text-decoration: none;"><img src="http://toppscardfactory.rex3.com/images/icons/subjectlist.png" border="0" height="24" alt="" width="24" /></a>
        				</td>
        				<td height="45" valign="middle" width="88">
        					&nbsp;&nbsp;<a href="http://toppscardfactory.rex3.com/" title="" style="color: #3a3a3a; text-decoration: none;">Homepage</a>
        				</td>
        				<td height="45" valign="middle" width="25">
        					<a href="http://toppscardfactory.rex3.com/ObjectManagementTools/ProjectList.php" title="" style="color: #3a3a3a; text-decoration: none;"><img src="http://toppscardfactory.rex3.com/images/icons/tools_32.png" border="0" height="24" alt="" width="24" /></a>
        				</td>
        				<td height="45" valign="middle" width="88">
        					&nbsp;&nbsp;<a href="http://toppscardfactory.rex3.com/ObjectManagementTools/ProjectList.php" title="" style="color: #3a3a3a; text-decoration: none;">Projects</a>
        				</td>
        				<td height="45" valign="middle" width="25">
        					<a href="http://toppscardfactory.rex3.com/Dashboard/DashMain.php" title="" style="color: #3a3a3a; text-decoration: none;"><img src="http://toppscardfactory.rex3.com/images/icons/board.png" border="0" height="24" alt="" width="24" /></a>
        				</td>
        				<td height="45" valign="middle" width="88">
        					&nbsp;&nbsp;<a href="http://toppscardfactory.rex3.com/Dashboard/DashMain.php" title="" style="color: #3a3a3a; text-decoration: none;">Dashboard</a>
        				</td>
        				<td height="45" valign="middle" width="25">
        					<a href="http://toppscardfactory.rex3.com/ProofReviewCenter/selectProofSet.php" title="" style="color: #3a3a3a; text-decoration: none;"><img src="http://toppscardfactory.rex3.com/images/icons/review.png" border="0" height="24" alt="" width="24" /></a>
        				</td>
        				<td height="45" valign="middle" width="88">
        					&nbsp;&nbsp;<a href="http://toppscardfactory.rex3.com/ProofReviewCenter/selectProofSet.php" title="" style="color: #3a3a3a; text-decoration: none;">Proofs</a>
        				</td>
        			</tr>
        		</table>
        	</td></tr></table>
        	<br />
        	<table cellspacing="0" align="center" style="font-size: 12px; line-height: 20px; font-family: Arial, sans-serif; color: #666666;" width="560" cellpadding="0">
        	<tr><td align="center" valign="top">
        		<p>Sent through the <b style="color: #333333;">Topps Card Factory</b>. Powered by Rex3.</p>
        	</td></tr></table>
        	<br />
        </td></tr></table>
        </body>
        </html>';

    $mail->setBodyHtml($emailBody);

    if (!$user_prefs->sl_conf_email_surpress_email_if_body_empty || $email_body_exists_for_user) {
        try {
            $mail->send();
        } catch (Exception $e) {
            echo $e->getMessage();
            error_log($e);
        }
    }
}

if (!empty($hid_comps_on_verification) || $sl_errors_exist) {
    mysql_query("UPDATE subject_lists SET faulty=1 WHERE id={$subjectList['id']}");
    $projectO->last_sl_faulty = 1;
} else {
    $projectO->last_sl_faulty = 0;
}

$projectO->save();
