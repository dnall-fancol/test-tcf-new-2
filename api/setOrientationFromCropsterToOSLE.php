<?php
require_once('../Dashboard/class.OSLEFuncs.php');

function setOrientationFromCropsterToOSLE($card_panel_id, $new_orientation, $old_orientation, $user_id) {
    $logPath = PATH_APPLICATION_BASE.'logs\\_log_setOrientationFromCropsterToOSLE.log';
    $logEntryText = "Called : ".date('m/d/Y H:i:s')." : {$card_panel_id} : {$new_orientation} : {$old_orientation} : {$user_id}\n";
    file_put_contents($logPath, $logEntryText, FILE_APPEND | LOCK_EX);

    if($new_orientation == $old_orientation) { return true; }

    $get_latest_sl_id = mysql_query("SELECT sl.id
                                     FROM card_panels cp
                                     INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                     INNER JOIN subsets su ON sp.subset_id = su.id
                                     INNER JOIN components co ON su.component_id = co.id
                                     INNER JOIN subject_lists sl ON co.project_id = sl.project_id
                                     WHERE
                                        cp.id={$card_panel_id}
                                        AND sl.completed_upload=1
                                     ORDER BY sl.id DESC
                                     LIMIT 1");

    $sl = mysql_fetch_assoc($get_latest_sl_id);

    if($sl) {
        $res = mysql_query("SELECT cs.id AS card_subject_id
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE cp.id={$card_panel_id}");

        if (mysql_num_rows($res) > 0) {
            while($row = mysql_fetch_assoc($res)) {
                OSLEFuncs::set_history('orientation', $new_orientation, $old_orientation,
                    $row['card_subject_id'], $user_id,
                    $sl['id'], 'Orientation updated from cropster.');
            }
        } else {
            file_put_contents($logPath, "No card_subjects found for card_panel_id.\n", FILE_APPEND | LOCK_EX);
        }
    } else {
        file_put_contents($logPath, "No subject list found for card_panel_id.\n", FILE_APPEND | LOCK_EX);
    }

    mysql_query("UPDATE card_subjects SET orientation='{$new_orientation}', updated_by={$user_id} WHERE card_panel_id={$card_panel_id}");
    mysql_query("UPDATE card_panels SET orientation='{$new_orientation}' WHERE id={$card_panel_id}");

    return true;
}
