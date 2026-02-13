<?php

require_once('../login/loginChecker.php');

require_once('../includes/class.Subsets.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.SubjectLists.php');
$projectsTable = new Projects();
$subsetsTable = new Subsets();
$componentsTable = new Components();
$subjectListsTable = new SubjectLists();
$subsetRow = $subsetsTable->fetchById($_GET['subsetId']);
$subsetStatusRes = mysql_query("SELECT * FROM subset_status WHERE subset_id={$subsetRow->id}");
$subsetStatusRow = mysql_fetch_assoc($subsetStatusRes);
$projectId = $projectsTable->getProjectIdBySubsetid($_GET['subsetId']);
$componentRow = $componentsTable->fetchById($subsetRow->component_id);
$projectRow = $projectsTable->fetchById($projectId);
$subsetsInProject = $subsetsTable->fetchByProject($projectId, 'name');
$resGetSLRes = mysql_query("SELECT id, list_version FROM subject_lists WHERE project_id={$projectId} AND completed_upload=1 ORDER BY id DESC");
$SLRow = mysql_fetch_assoc($resGetSLRes);

$res_check_error = mysql_query("SELECT id FROM subject_lists
                                WHERE
                                    project_id={$projectId}
                                    AND started_upload=1
                                    AND completed_upload=0
                                ORDER BY id DESC
                                LIMIT 1");

$show_design_column = false;

if ($subsetRow && $subsetRow->isMasterMulti()) {
    $design_subsets = $subsetRow->getDesigns();
    $show_design_column = true;
}

static $designs_cache = array();

if (isset($design_subsets) && $design_subsets) {
    $subsetsIdStr = "";
    foreach ($design_subsets as $design_subset) {
        $designs_cache[$design_subset['id']] = $design_subset;
        $subsetsIdStr .= "{$design_subset['id']},";
    }
    $subsetsIdStr .= "{$_GET['subsetId']},";
    $subsetsIdStr = substr($subsetsIdStr, 0, -1);
    $subsets_where_str = " IN ({$subsetsIdStr})";
} else {
    $subsets_where_str = "={$subsetRow['id']}";
}

$errored_sl = mysql_fetch_assoc($res_check_error);
$getSubjectsRes = mysql_query("
					SELECT
						card_subjects.subject_number,
						card_subjects.plate_number,
						card_subjects.card_number,
						card_subjects.first_name,
						card_subjects.last_name,
						card_subjects.team,
						card_subjects.position,
						card_subjects.card_title,
						card_subjects.form,
						card_subjects.orientation,
						card_subjects.board,
						IF(cards.active = 1, '', 'x') AS inactive,
						card_subjects.legal,
						card_subjects.rex_var_1,
						card_subjects.rex_var_2,
						card_subjects.rex_var_3,
						card_subjects.rex_var_4,
						card_subjects.rex_var_5,
						card_subjects.rex_var_6,
						card_subjects.rex_var_7,
						card_subjects.rex_var_8,
						card_subjects.rex_var_9,
						card_subjects.rex_var_10,
						card_subjects.rex_var_11,
						card_subjects.rex_var_12,
						card_subjects.rex_var_13,
						card_subjects.rex_var_14,
						card_subjects.rex_var_15,
						card_subjects.rex_var_16,
						card_subjects.rex_var_17,
						card_subjects.rex_var_18,
						card_subjects.rex_var_19,
						card_subjects.rex_var_20,
						card_subjects.rex_var_21,
						card_subjects.rex_var_22,
						card_subjects.rex_var_23,
						card_subjects.rex_var_24,
						card_subjects.rex_var_25,
						card_subjects.alternate,
						card_subjects.exclude_from_checklist,
						card_subjects.pickup_image_front,
						card_subjects.pickup_image_back,
						card_subjects.pickup_variable_front,
						card_subjects.pickup_variable_back,
						card_subjects.pickup_card_front,
						card_subjects.pickup_card_back,
						card_subjects.do_not_compose,
						card_subjects.total_card_quantity,
						card_subjects.sell_sheet_image,
						card_subjects.box_image,
						subset_panels.panel_code,
						cards.topps_card_id,
						card_panels.id AS card_panel_id,
						card_panels.logo_position_front,
						card_panels.logo_position_back,
						card_panels.frame_override_front,
						card_panels.frame_override_back,
						card_subjects.id AS card_subject_id,
						osle_history.column_name AS locked_column_name,
						osle_history.changed_to AS locked_column_changed_to,
						subsets.id AS subset_id
					FROM subsets
					INNER JOIN cards ON subsets.id = cards.subset_id
					INNER JOIN card_panels ON cards.id = card_panels.card_id
					INNER JOIN subset_panels ON card_panels.subset_panel_id = subset_panels.id
					INNER JOIN card_subjects ON card_panels.id = card_subjects.card_panel_id
					LEFT JOIN osle_history ON card_subjects.id = osle_history.subject_id
									       AND osle_history.sync_date IS NULL
					WHERE
						subsets.id{$subsets_where_str}");

$locked_subjects = Array();
$num_subjects = mysql_num_rows($getSubjectsRes);

$get_locked_sub_res = mysql_query("SELECT
                                        cs.id AS card_subject_id
                                   FROM card_subjects cs
                                   INNER JOIN card_panels cp on cs.card_panel_id = cp.id
                                   INNER JOIN cards ca ON cp.card_id = ca.id
                                   WHERE
                                        ca.subset_id{$subsets_where_str}
                                        AND (cp.production_lock_front=1 OR cp.production_lock_back=1)");
while ($sublock_row = mysql_fetch_assoc($get_locked_sub_res)) {
    $locked_subjects[$sublock_row['card_subject_id']] = Array();
}

if (!isset($show_queued_data))
    $show_queued_data = false;

if ($show_queued_data) {
    $get_sub_locks_res = mysql_query("SELECT dq.*, detc.column_name AS locked_column_name
                                  FROM data_queue dq
                                  INNER JOIN data_entry_type_columns detc ON detc.id = dq.data_entry_type_column_id
                                  INNER JOIN card_subjects cs ON dq.card_subject_id = cs.id
                                  INNER JOIN card_panels cp ON cp.id = cs.card_panel_id
                                  INNER JOIN cards ca ON ca.id = cp.card_id
                                  INNER JOIN subsets su ON ca.subset_id = su.id
                                  WHERE
                                    su.id{$subsets_where_str}
                                    AND dq.processing_date IS NULL
                                  ORDER BY dq.date_added ASC");
    while ($sublock_row = mysql_fetch_assoc($get_sub_locks_res)) {
        $locked_subjects[$sublock_row['card_subject_id']][] = Array('locked_column_name' => $sublock_row['locked_column_name'], 'changed_to' => $sublock_row['changed_to']);
    }
}

if ($subjectListsTable->is_project_pending_updates($projectId)) {
    $other_subset_edited = true;
} else {
    $other_subset_edited = false;
}

?>