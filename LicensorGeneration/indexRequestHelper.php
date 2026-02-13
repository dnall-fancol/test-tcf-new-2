<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.LicensorGenerationSides.php');
require_once('ProcessQueue.php');

$lgsT = new LicensorGenerationSides();

$status = $_REQUEST['f']['f_status'];
$project = $_REQUEST['f']['f_project'];
$card = $_REQUEST['f']['f_card'];
$panel = $_REQUEST['f']['f_panel'];
$side = $_REQUEST['f']['f_side'];
$numToShowEntries = $_REQUEST['f']['numToShowEntries'];

$sort_direction = $_REQUEST['order'][0]['dir'];
$sort_col_index = $_REQUEST['order'][0]['column'];
$sort_col = $_REQUEST['columns'][$sort_col_index]['name'];

$results = $lgsT->listSearch($status, $project, $card, $panel, $side, $sort_col, $sort_direction,
    (int)$_REQUEST['start'], (int)$_REQUEST['length']);

$resultTotal = $lgsT->listSearch($status, $project, $card, $panel, $side, $sort_col, $sort_direction,
    null, null, true);

$total_requests = mysql_query("SELECT COUNT(id) total FROM licensor_generation_sides");
$total_request_rows = mysql_fetch_assoc($total_requests);
$recordsTotal = $total_request_rows['total'];

$result = array(
    'data' => array(),
    'recordsTotal' => (int)$recordsTotal,
    'recordsFiltered' => (int)$resultTotal,
    'draw' => (int)$_REQUEST['draw']
);

$statusIndex = $lgsT->statusNameIndex();

foreach ($results as $licensorGenerationSide) {
    $data = array();

    $data[] = $licensorGenerationSide->id;
    $data[] = $licensorGenerationSide->created_at;
    $data[] = $licensorGenerationSide->project_code;
    $data[] = $licensorGenerationSide->topps_card_id;
    $data[] = $licensorGenerationSide->panel_code;
    $data[] = $licensorGenerationSide->side;
    $data[] = $statusIndex[$licensorGenerationSide->status];
    $data[] = $licensorGenerationSide->started_at;
    $data[] = $licensorGenerationSide->completed_at;
    $data[] = ($licensorGenerationSide->force_generate === 1) ? 'Yes' : 'No';

    $info = array();

    if ($licensorGenerationSide->result_info) {
        $resultJ = json_decode($licensorGenerationSide->result_info, true);
        if ($resultJ) {
            foreach ($resultJ as $resV) {
                if (is_array($resV)) {
                    foreach ($resV as $innerK => $innerV) {
                        $info[] = $innerV;
                    }
                } else {
                    $info[] = $resV;
                }
            }
        }
    }

    $data[] = implode("<br/>", $info);

    $result['data'][] = $data;
}

echo json_encode($result);
