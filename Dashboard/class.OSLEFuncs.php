<?php

require_once('../includes/class.CardImages.php');
require_once('../includes/class.PickupHelper.php');

class OSLEFuncs
{
    public static $cardImagesTable;

    public static function set_history($column_name, $new_column_value, $old_column_value,
                                       $subject_id, $user_id, $sl_id, $note = '', $lockCells = true)
    {
        if (empty($note)) {
            $note = 'OSLE history called with no note.';
        }

        if (($user_id === 1 || $user_id === 68)
            && ($column_name === 'pickup_image_front' || $column_name === 'pickup_image_back')) {
            $lockCells = false;
        }

        mysql_query("UPDATE
						osle_history
					SET
						sync_date=NOW()
					WHERE
						column_name='{$column_name}'
						AND subject_id='{$subject_id}'
						AND sync_date IS NULL");

        if ($lockCells) {
            mysql_query("INSERT INTO
						osle_history
					SET
						column_name='{$column_name}',
						changed_to='{$new_column_value}',
						changed_from='{$old_column_value}',
						user_id='{$user_id}',
						sl_id='{$sl_id}',
						subject_id='{$subject_id}',
						changed_date=NOW(),
						note='{$note}'");
        } else {
            $note .= ' - no lock';

            mysql_query("INSERT INTO
						osle_history
					SET
						column_name='{$column_name}',
						changed_to='{$new_column_value}',
						changed_from='{$old_column_value}',
						user_id='{$user_id}',
						sl_id='{$sl_id}',
						subject_id='{$subject_id}',
						changed_date=NOW(),
						note='{$note}', 
						sync_date = NOW()");
        }
    }

    public static function update_with_cs_row($card_subject)
    {
        $new_card_subject = $card_subject;
        $updater = new EditSLRow($new_card_subject);
    }

    public static function get_sub_for_osle_edit($card_subject_id)
    {
        $res = mysql_query("SELECT
                                cs.*,
                                sp.panel_code AS Panel,
                                pr.id AS project_id,
                                su.id AS subset_id,
                                ca.topps_card_id
                            FROM card_subjects cs
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN subsets su ON ca.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            WHERE
                                cs.id={$card_subject_id}");

        return mysql_fetch_assoc($res);
    }

    public static function get_images_setup($card_subject_id, $side)
    {
        return mysql_query("SELECT ci.id AS image_id, ci.image_position, ci.pickup_image, pr.code AS project_code, ca.topps_card_id, sp.panel_code
                            FROM card_subjects cs
                            INNER JOIN card_panels cp ON cs.card_panel_id = cp.id
                            INNER JOIN cards ca ON cp.card_id = ca.id
                            INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                            INNER JOIN subsets su ON sp.subset_id = su.id
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            INNER JOIN subset_images si ON sp.id = si.subset_panel_id
                                                        AND si.panel_side = '{$side}'
                                                        AND cs.subject_number = si.subject_number
                            INNER JOIN card_images ci ON ci.subset_image_id = si.id
                                                         AND cp.id = ci.card_panel_id
                                                         AND ci.card_panel_side = si.panel_side
                                                         AND ci.image_position = si.image_position
                                                         AND ci.card_subject_number = si.subject_number
                            WHERE cs.id={$card_subject_id}");
    }

    public static function set_pu_image($image_id, $new_pu, $user_id, $note = '', $lockCells = true)
    {
        if (!self::$cardImagesTable) {
            self::$cardImagesTable = new CardImages();
        }

        $res_subject = mysql_query("SELECT cs.*, ci.card_panel_side, ci.pickup_image, ci.image_name
                                    FROM card_images ci
                                    INNER JOIN card_panels cp ON ci.card_panel_id = cp.id
                                    INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                                                                AND ci.card_subject_number = cs.subject_number
                                    WHERE
                                        ci.id={$image_id}
                                        AND cs.plate_number = 1");

        $subject = mysql_fetch_assoc($res_subject);

        if ($subject) {
            $side_disp = ($subject['card_panel_side'] == 'F') ? 'front' : 'back';
            $current_pu_arr = explode("/", $subject["pickup_image_{$side_disp}"]);
            foreach ($current_pu_arr as $k => $current_pu) {
                $current_pu_expanded = self::$cardImagesTable->expandPickupImageName($current_pu, $subject['image_name']);
                if ($current_pu_expanded == $subject['pickup_image']) {
                    $current_pu_arr[$k] = $new_pu;
                    break;
                }
            }

            $new_subject_pu = implode("/", $current_pu_arr);
            mysql_query("UPDATE card_subjects SET pickup_image_{$side_disp}='{$new_subject_pu}' WHERE id={$subject['id']}");
            mysql_query("UPDATE card_images SET pickup_image='{$new_pu}' WHERE id={$image_id}");

            $sl = self::get_latest_sl_id_cp_id($subject['card_panel_id']);

            if ($sl) {
                if (empty($note)) {
                    $note = "Added from OSLEFuncs::set_pu_image.";
                }

                OSLEFuncs::set_history("pickup_image_{$side_disp}", $new_subject_pu, $subject["pickup_image_{$side_disp}"],
                    $subject['id'], $user_id, $sl['id'], $note, $lockCells);
            }
        }
    }

    public static function set_osle_history_non_sl($card_panel_id, $user_id, $column_name, $old, $new)
    {
        $column_name = mysql_real_escape_string($column_name);
        $old = mysql_real_escape_string($old);
        $new = mysql_real_escape_string($new);

        mysql_query("INSERT INTO osle_history_non_sl SET
                        card_panel_id = {$card_panel_id},
                        user_id = {$user_id},
                        `column_name` = '{$column_name}',
                        old_value = '{$old}',
                        new_value = '{$new}'");
    }

    public static function get_latest_sl_id_cp_id($card_panel_id)
    {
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

        return mysql_fetch_assoc($get_latest_sl_id);
    }

    public static function change_pickup_var($card_panel_id, $new_source_val, $old_source_val, $side, $user_id, $note = '')
    {
        $sl = self::get_latest_sl_id_cp_id($card_panel_id);
        $side_disp = PickupHelper::get_side_from_str($side, 'full');
        $card_subject_column = "pickup_variable_{$side_disp}";

        if ($sl) {
            $res = mysql_query("SELECT cs.id AS card_subject_id
                                FROM card_panels cp
                                INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                                WHERE cp.id={$card_panel_id}
                                ORDER BY cs.subject_number ASC
                                LIMIT 1");

            $first_subject_on_card_panel = mysql_fetch_assoc($res);

            if (empty($note)) {
                $note = "Added from OSLEFuncs::change_pickup_var";
            }

            OSLEFuncs::set_history($card_subject_column, $new_source_val, $old_source_val,
                $first_subject_on_card_panel['card_subject_id'], $user_id,
                $sl['id'], $note);

            mysql_query("UPDATE card_subjects SET {$card_subject_column}='{$new_source_val}', updated_by={$user_id} WHERE id={$first_subject_on_card_panel['card_subject_id']}");
        }

        return true;
    }
}

?>
