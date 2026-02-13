<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$pcrRequestsT = new PCRRequests();

$status_id = $_REQUEST['f']['f_status_id'];
$project_id = $_REQUEST['f']['f_project_id'];
$subset_id = $_REQUEST['f']['f_subset_id'];
$change_type_id = $_REQUEST['f']['f_change_type_id'];
$project_division_id = $_REQUEST['f']['f_project_division_id'];
$staged = $_REQUEST['f']['f_staged'];
$priority_id = $_REQUEST['f']['f_priority_id'];
$urgent = $_REQUEST['f']['f_urgent'];
$for_engineering_meeting = $_REQUEST['f']['f_for_engineering_meeting'];
$numToShowEntries = $_REQUEST['f']['numToShowEntries'];

$sort_direction = $_REQUEST['order'][0]['dir'];
$sort_col_index = $_REQUEST['order'][0]['column'];
$sort_col = $_REQUEST['columns'][$sort_col_index]['name'];

$results = $pcrRequestsT->listSearch($status_id, $project_id, $subset_id, $change_type_id, $project_division_id, $priority_id, $urgent, $for_engineering_meeting, $staged, $sort_col, $sort_direction,
    (int)$_REQUEST['start'], (int)$_REQUEST['length']);

$resultTotal = $pcrRequestsT->listSearch($status_id, $project_id, $subset_id, $change_type_id, $project_division_id, $priority_id, $urgent, $for_engineering_meeting, $staged, $sort_col, $sort_direction,
    null, null, true);

$total_requests = mysql_query("SELECT COUNT(id) total FROM pcr_requests");
$total_request_rows = mysql_fetch_assoc($total_requests);
$recordsTotal = $total_request_rows['total'];

$result = array(
    'data' => array(),
    'recordsTotal' => (int)$recordsTotal,
    'recordsFiltered' => (int)$resultTotal,
    'draw' => (int)$_REQUEST['draw']
);

foreach ($results as $request) {
    $data = array();
    $page_link = ($request->status()->name === 'Approved' || $request->status()->name === 'Completed') ? 'show' : 'edit';
    $urgencyFlag = '';
    if ($request->urgent) {
        $urgencyFlag = '<img src="../images/urgent.png" class="urgent-flag-tbl" title="This request is urgent." />';
    }

    $data[] = "<input type='checkbox' data-pcr-id='{$request->id}' class='request-chk'/>";
    $data[] = "<a href='{$page_link}.php?id={$request->id}' target='_blank'>View</a> " . $urgencyFlag;
    $data[] = date('m/d/y', strtotime($request->created_at));
    $data[] = ($request->due_on == '0000-00-00') ? '' : date('m/d/y', strtotime($request->due_on));
    $data[] = ($request->cut_bait_due_on == '0000-00-00') ? '' : date('m/d/y', strtotime($request->cut_bait_due_on));
    $data[] = $request->getStatusLastUpdatedAtFormatted();
    $data[] = $request->status()->name;

    $project = $request->project();
    $data[] = "<span title='{$project->name}'>{$project->code}</span>";

    $type = implode(", ", $request->getChangeTypeNames());

    if ($request->hasChangeTypeName('Other')) {
        $type .= ': ' . $request->other_change_type_description;
    }

    $data[] = $type;

    $data[] = $request->priority()->name;

    $subsetNames = array();
    foreach ($request->subsets() as $subset) {
        $subsetNames[] = $subset->name;
    }
    $data[] = implode(', ', $subsetNames);

    $result['data'][] = $data;
}

echo json_encode($result);
