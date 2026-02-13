<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.Projects.php');
require_once('class.CardPanelSide.php');
require_once('class.CardPanelSideComment.php');
require_once('../includes/class.ProofSetAdditionalRequests.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('../includes/class.ToppsDailyScheduleColumns.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');

$proofSets = new ProofSets();
$projectsClass = new Projects();
$additionalRequestsTable = new ProofSetAdditionalRequests();
$toppsDailyScheduleRowsT = new ToppsDailyScheduleRows();
$toppsDailyScheduleColumnsT = new ToppsDailyScheduleColumns();
$project_id = mysql_real_escape_string($_REQUEST['project_id']);
$card_panel_code = mysql_real_escape_string($_REQUEST['card_panel_code']);
$card_panel_side = mysql_real_escape_string($_REQUEST['card_panel_side']);
$proofed_by_type = mysql_real_escape_string($_REQUEST['proofed_by_type']);
$proofed_by_ident = mysql_real_escape_string($_REQUEST['proofed_by_ident']);
$annotations = CardPanelSideAnnotation::get_annotations_from_json_array($_REQUEST['anno_json_arr']);
$stats = "";
$for_csv = (isset($_GET['csv'])) ? true : false;
$requests_wrapper = '';
$checkbox_headers = array('PU', 'RT', 'Unlock', 'Pip', 'Staged', 'VDS', 'Card #');
$f2p_date = '';
$card_panel_source_map = array();
$dueDateCell = null;
$doNotProofCPSs = array();

if ($card_panel_side === 'F') {
    $dueDateColumn = $toppsDailyScheduleColumnsT->fetchByName('date_due');
} else {
    $dueDateColumn = $toppsDailyScheduleColumnsT->fetchByName('date_due_back');
}

if (isset($_POST['card_panel_source_info_json'])) {
    $card_panel_source_map = json_decode($_POST['card_panel_source_info_json'], true);
}

if (isset($_GET['doNotProofCPS'])) {
    $doNotProofCPSs = json_decode($_GET['doNotProofCPS'], true);
}

if ($proofed_by_type == 'imposition') {
    $num_cps_in_group = $_REQUEST['num_cps_in_group'];

} else {
    $cps_in_group = CardPanelSide::get_all_card_panel_sides_group($proofed_by_type, $proofed_by_ident,
        $card_panel_code, $card_panel_side, $project_id, true, true);

    $num_cps_in_group = count($cps_in_group);
}

function outputCSV($data)
{
    $outstream = fopen("php://output", 'w');
    array_walk($data, '__outputCSV', $outstream);
    fclose($outstream);
}

function __outputCSV(&$vals, $key, $filehandler)
{
    fputcsv($filehandler, $vals);
}

$statsInfo = null;

if (isset($_REQUEST['stats'])) {
    $statsInfo = json_decode($_REQUEST['stats'], true);
    $stats .= "<b>RD:</b> {$statsInfo['current_proof_round']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    $stats .= "<b>#Rej:</b> {$statsInfo['num_rejected']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    $stats .= "<b>#Never proofed:</b> {$statsInfo['num_never_proofed']} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    $to_be_composed_num = $statsInfo['num_rejected'] + $statsInfo['num_never_proofed'];
    $stats .= "<b>#To be composed:</b> {$to_be_composed_num} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    //$stats .= "<a href='javascript:;' class='group_button' id='group_annos' title='Only groups if more than one row have the same annotation. It lists all affected Card ID’s under the group.'>Group Similar</a> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
    $stats .= "<a href='javascript:;' class='group_button' id='group_global_annos' title='Only groups if the annotation is on every CPS in the proof group. The annotation must be open and the CPS must be rejected.'>Group Global</a>";
}

if (isset($_REQUEST['never_proofed_json_arr']))
    $never_proofed = json_decode($_REQUEST['never_proofed_json_arr'], true);
else
    $never_proofed = array();

function chk($val)
{
    $checked = (empty($val)) ? '' : 'checked';
    return "<input type='checkbox' {$checked} disabled/>";
}

$project = $projectsClass->fetchById($project_id);
$coordinator = $project->get_coordinator();
$coordinator_topps = $project->get_manager('associate_project_manager');
$coordinators_to_disp = array();

if ($coordinator) {
    $coordinators_to_disp[] = $coordinator->getFirstInitialLastName();
}

if ($coordinator_topps) {
    $coordinators_to_disp[] = $coordinator_topps->getFirstInitialLastName();
}

$coordinator_name_display = '(' . implode(' | ', $coordinators_to_disp) . ')';

$panel_disp = "<b>Panel:</b> {$card_panel_code} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";

if ($proofed_by_type == 'imposition') {
    $proofed_by_str = "<b>Imposition:</b> {$proofed_by_ident}";
    $proofed_by_str_ = "{$proofed_by_str}";
    $panel_disp = "";

    if (isset($_REQUEST['imposition_id'])) {
        $impo_annos = $additionalRequestsTable->fetchByImpositionIdAndSide($_REQUEST['imposition_id'], $card_panel_side, 0);
        if (count($impo_annos)) {
            $requests_ = '';
            $i_req = 1;
            foreach ($impo_annos as $impo_anno) {
                $requests_ .= "{$i_req}. " . $impo_anno->request_with_details . "<br/>";
                $i_req++;
            }

            $requests_wrapper = "
                    <div id='requests_wrapper'>
                        <h2>Imposition Annotations</h2>
                        {$requests_}
                    </div>
                ";
        }

        if ($dueDateColumn) {
            $tdsRow = $toppsDailyScheduleRowsT->fetchByGroup($project->id, null, $_REQUEST['imposition_id']);

            if ($tdsRow) {
                $dueDateCell = $tdsRow->getCellByColumn($dueDateColumn);
            }
        }
    }
} else if ($proofed_by_type === 'scatter') {
    $proofed_by_str = "<b>Scatter:</b> {$proofed_by_ident}";
    $proofed_by_str_ = $proofed_by_str;
    $panel_disp = "";
} else if ($proofed_by_type === 'subset') {
    $res_subset = mysql_query("SELECT name FROM subsets WHERE id={$proofed_by_ident}");
    $subset_row = mysql_fetch_assoc($res_subset);
    $proofed_by_str = "<b>Subset:</b> {$subset_row['name']}";
    $proofed_by_str_ = "{$subset_row['name']}";
    $f2pSchedDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('files_print', $proofed_by_ident, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);

    if ($f2pSchedDate) {
        $f2p_date = date('m/d/y', strtotime($f2pSchedDate));
    }

    if ($dueDateColumn) {
        $tdsRow = $toppsDailyScheduleRowsT->fetchByGroup($project->id, $proofed_by_ident);

        if ($tdsRow) {
            $dueDateCell = $tdsRow->getCellByColumn($dueDateColumn);
        }
    }
} else {
    $res_board = mysql_query("SELECT alias FROM board_status WHERE project_id={$project_id} AND board={$proofed_by_ident}");
    $board_row = mysql_fetch_assoc($res_board);

    if (!empty($board_row) && !empty($board_row['alias']))
        $brd_ = "{$board_row['alias']} (Board {$proofed_by_ident})";
    else
        $brd_ = "Board {$proofed_by_ident}";

    $proofed_by_str = $brd_;
    $proofed_by_str_ = "$brd_";

    $f2pSchedDate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('files_print', $project_id, $proofed_by_ident, null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);

    if ($f2pSchedDate) {
        $f2p_date = date('m/d/y', strtotime($f2pSchedDate));
    }

    if ($dueDateColumn) {
        $tdsRow = $toppsDailyScheduleRowsT->fetchByGroup($project->id, null, null, null, $proofed_by_ident);

        if ($tdsRow) {
            $dueDateCell = $tdsRow->getCellByColumn($dueDateColumn);
        }
    }
}

$display_view = array();
$i = 0;

foreach ($annotations as $annotation) {
    // todo hack for commons
    if (empty($annotation->card_panel_id)) {
        $res_g_psp = mysql_query("SELECT psp.topps_card_id, 
                                           psp.card_panel_code, 
                                           psp.card_panel_side, 
                                           psp.status,
                                           0 as composed
                                      FROM proof_set_pages psp
                                      WHERE id={$annotation->proof_set_page_id}");
        $cps = mysql_fetch_object($res_g_psp);
    } else {
        $cps = CardPanelSide::get_card_panel_side($annotation->card_panel_id, $annotation->card_panel_side);
        $cps->get_latest_page_proof_set();
    }

    $display_view[$i]['User'] = $annotation->updated_by_username_str;

    $display_view[$i]['PU'] = chk(null);
    $display_view[$i]['RT'] = chk(null);
    $display_view[$i]['Unlock'] = chk(null);
    $display_view[$i]['Pip'] = chk(null);
    $display_view[$i]['Staged'] = chk(null);
    $display_view[$i]['VDS'] = chk(null);
    if ($for_csv) {
        $display_view[$i]['Card'] = "{$cps->topps_card_id}";
        $display_view[$i]['Pan'] = "{$cps->card_panel_code}";
        $display_view[$i]['Side'] = "{$cps->card_panel_side}";
    } else {
        $display_view[$i]['CPS'] = "{$cps->topps_card_id}-{$cps->card_panel_code}-{$cps->card_panel_side}";
    }
    // todo hack for commons
    if (!empty($annotation->card_panel_id)) {
        $display_view[$i]['Card #'] = $cps->get_card_number_from_first_subject();
        $display_view[$i]['Player'] = $cps->get_subject_for_printable_page();
    } else {
        $display_view[$i]['Player'] = "COMMON";
        $display_view[$i]['Card #'] = '';
    }

    if ($for_csv)
        $display_view[$i]['Annotation'] = "{$annotation->dt_added_str} {$annotation->annotation}";
    else
        $display_view[$i]['Annotation'] = $annotation->annotation_with_details;

    $display_view[$i]['Comments'] = '';

    if ($cps->status === 'P') {
        $display_view[$i]['Comments'] .= "<span class='cps_out_for_proof'>Out for proof</span>";
    }

    if ($proofed_by_type !== 'subset') {
        if (!empty($annotation->subset_name)) {
            if ($for_csv) {
                $display_view[$i]['Comments'] .= "Subset: {$annotation->subset_name} ";
            } else {
                $display_view[$i]['Comments'] .= "<span class='comment_subset_name_wrap'>{$annotation->subset_name}</span>";
            }
        }
    }

    foreach ($annotation->comments as $comment) {
        if ($for_csv)
            $display_view[$i]['Comments'] .= "Comment: {$comment->date_added_str} {$comment->user_str} {$comment->comment} ";
        else
            $display_view[$i]['Comments'] .= "<span class='comment_wrap'><b>Comment:</b> {$comment->comment_with_details}</span>";
    }

    if (!empty($annotation->card_panel_id)) {
        $cps_comments = CardPanelSideComment::fetch_by_card_panel_side($annotation->card_panel_id, $cps->card_panel_side, 1);

        foreach ($cps_comments as $cps_comment) {
            if ($for_csv)
                $display_view[$i]['Comments'] .= "{$cps_comment->details} ";
            else
                $display_view[$i]['Comments'] .= "<span class='comment_wrap'>{$cps_comment->details}</span>";
        }
    }

    if (!empty($annotation->card_panel_id) && !empty($card_panel_source_map[$annotation->card_panel_id . '-' . $cps->card_panel_side])) {
        $display_view[$i]['Comments'] .= "<span class='source_info_print'>{$card_panel_source_map[$annotation->card_panel_id.'-'.$cps->card_panel_side]}</span>";
    }

    $i++;
}

foreach ($never_proofed as $never_proofed_str) {
    $display_view[$i]['User'] = '';

    $display_view[$i]['PU'] = chk(null);
    $display_view[$i]['RT'] = chk(null);
    $display_view[$i]['Unlock'] = chk(null);
    $display_view[$i]['Pip'] = chk(null);
    $display_view[$i]['Staged'] = chk(null);
    $display_view[$i]['VDS'] = chk(null);
    $np = explode("-", $never_proofed_str);

    $card_panel_id_np = $np[3];
    unset($np[3]);
    $never_proofed_str = implode("-", $np);

    if ($for_csv) {
        $display_view[$i]['Card'] = $np[0];
        $display_view[$i]['Pan'] = $np[1];
        $display_view[$i]['Side'] = $np[2];
    } else {
        $display_view[$i]['CPS'] = $never_proofed_str;
    }

    $np_cps = CardPanelSide::get_card_panel_side($card_panel_id_np, $np[2]);
    $display_view[$i]['Card #'] = $np_cps->get_card_number_from_first_subject();
    $display_view[$i]['Player'] = $np_cps->get_subject_for_printable_page();

    if ($for_csv)
        $display_view[$i]['Annotation'] = "CPS never proofed";
    else
        $display_view[$i]['Annotation'] = "<span class='annotation_txt'>CPS never proofed</span>";

    $cps_comments = CardPanelSideComment::fetch_by_project_card_panel_side($project['id'], $np[0], $np[1], $np[2]);

    $display_view[$i]['Comments'] = '';

    if ($proofed_by_type !== 'subset') {
        if (!empty($np_cps->subset_name)) {
            if ($for_csv) {
                $display_view[$i]['Comments'] .= "Subset: {$np_cps->subset_name} ";
            } else {
                $display_view[$i]['Comments'] .= "<span class='comment_subset_name_wrap'>{$np_cps->subset_name}</span>";
            }
        }
    }

    foreach ($cps_comments as $cps_comment) {
        $display_view[$i]['Comments'] .= $cps_comment->details;
    }

    if (!empty($np_cps->card_panel_id) && !empty($card_panel_source_map[$np_cps->card_panel_id . '-' . $np_cps->card_panel_side])) {
        $display_view[$i]['Comments'] .= "<span class='source_info_print'>{$card_panel_source_map[$np_cps->card_panel_id.'-'.$np_cps->card_panel_side]}</span>";
    }

    $i++;
}

function array_sort_by_column(&$arr, $col, $dir = SORT_ASC)
{
    $sort_col = array();
    foreach ($arr as $key => $row) {
        $sort_col[$key] = $row[$col];
    }

    array_multisort($sort_col, $dir, $arr);
}

if ($for_csv) {
    array_sort_by_column($display_view, 'Side');
    array_sort_by_column($display_view, 'Pan');
    array_sort_by_column($display_view, 'Card');
}

function exclude_column_csv($column)
{
    $columns_to_exclude = array('PU', 'RT', 'Unlock', 'Pip', 'Staged', 'VDS');
    if (in_array($column, $columns_to_exclude))
        return true;

    return false;
}

if ($for_csv) {
    header("Content-type: text/csv");
    $export_name = str_replace(' ', '_', "{$project['code']}_{$proofed_by_str_}_{$card_panel_code}_{$card_panel_side}");
    header("Content-Disposition: attachment; filename={$export_name}.csv");
    header("Pragma: no-cache");
    header("Expires: 0");

    $headers = array();
    foreach ($display_view[0] as $k => $v) {
        if (!exclude_column_csv($k))
            $headers[] = $k;
    }

    $mydata = array($headers);
    foreach ($display_view as $annotation) {
        $new_data = array();
        foreach ($annotation as $k => $v) {
            if (!exclude_column_csv($k))
                $new_data[] = $v;
        }
        $mydata[] = $new_data;
    }

    outputCSV($mydata);

    exit();
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>TCF</title>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.0/jquery.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <script type="text/javascript" src="../script/raphael-min.js"></script>
    <link rel="stylesheet" href="../script/fancybox2/jquery.fancybox.css" type="text/css" media="screen"/>
    <style type="text/css">
        html, body {
            background: white none;
            table-layout: auto;
        }

        #printable_ th {
            font-size: 10px;
        }

        #batch_wrapper, #requests_wrapper {
            margin: 10px;
        }

        .additional_request_checkbox {
            display: none;
        }

        #requests_wrapper {
            font-weight: 900;
        }

        .batch_anno {
            display: block;
            margin-bottom: 5px;
        }

        .b_cps {
            display: inline;
            margin-left: 20px;
        }

        h2 {
            font-size: 12px;
            margin-top: 5px;
            margin-bottom: 5px;
        }

        #printable_ {
            border-collapse: unset !important;
            font-size: 14px !important;
        }

        .card_panel_side_comment_wrapper {
            clear: both;
            display: block;
        }

        .cps_out_for_proof {
            display: block;
            color: #8FC9EC;
            font-weight: bold;
        }

        #group_global_annos {
            display: none;
        }

        .comment_subset_name_wrap {
            display: block;
            color: #4ce44c;
        }

        .comment_wrap {
            display: block;
        }

        .comments_wrap, .comment_wrap {
            margin-left: 25px !important;
            color: #032CDB;
        }

        .comment_txt {
            color: #032CDB !important;
        }

        #batch_wrapper, #batch_wrapper h2, #group_global_annos {
            color: #e20e0a !important;
        }

        .border-top-dark {
            border-top: 2pt solid #666 !important;
        }

        .valid_when_ignore_warning {
            font-weight: 900;
        }

        .checkbox_header, .very_small_header {
            width: 15px;
        }

        #printable_ th {
            padding-left: 7px;
            padding-right: 7px;
        }

        .checkbox_header {
            padding-right: 2px;
            padding-left: 7px;
        }

        .auto-width-75 {
            width: 75px;
            white-space: nowrap;
        }

        .auto-width-35 {
            width: 35px;
            white-space: nowrap;
        }

        #hide_cps_never_proofed_rows {
            margin-left: 10px;
        }

        @media print {
            table tbody td {
                font-size: 85% !important;
            }
        }

        span.source_info_print {
            font-size: 11px;
            display: block;
            line-height: 8px;
        }

        #next_round_due, #do_not_proof_cps_display {
            text-decoration: underline;
        }

        #next_round_due:hover, #do_not_proof_cps_display:hover {
            cursor: pointer;
        }

        .licensor-required-checkbox {
            transform: scale(1.7);
        }
    </style>
</head>
<body>
<?php
/**
 * @param ToppsDailyScheduleCell|null $dueDateCell
 * @return string
 */
function getDueDateCellValue($dueDateCell = null)
{
    if ($dueDateCell) {
        $dueDatePart = $dueDateCell->getLatestUserPart(false, false);

        if ($dueDatePart && !empty($dueDatePart->value)) {
            return $dueDatePart->value;
        }
    }

    return '';
}

/**
 * @param $project_code
 * @param $coord_nm
 * @param $proofed_by
 * @param $panel_disp
 * @param $card_panel_side
 * @param $stats
 * @param $requests_wrapper
 * @param string $f2p_date
 * @param ToppsDailyScheduleCell|null $dueDateCell
 * @param null|array $statsInfo
 * @param null|string $proofedByType
 * @return string
 */
function get_header_text($project_code, $coord_nm, $proofed_by, $panel_disp, $card_panel_side, $stats,
                         $requests_wrapper, $f2p_date = '', $dueDateCell = null, $statsInfo = null, $proofedByType = null, $doNotProofCPSs = array())
{
    $str = "<b>Project:</b> {$project_code} {$coord_nm} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
              {$proofed_by} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
              {$panel_disp}
              <b>Side:</b> {$card_panel_side} &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
              {$stats}";

    $str .= '<a href="javascript:;" id="hide_cps_never_proofed_rows" title="Remove Never Proofed Rows" style="display: inline;">Remove NP</a>';

    if (count($doNotProofCPSs)) {
        $str .= "<br/><span style='margin-left: 10px; float left; clear: both;'>";
        $numDNPCPSs = count($doNotProofCPSs);
        $str .= "<span style='color: #d90406;' id='do_not_proof_cps_display'>{$numDNPCPSs} DO NOT PROOF CPS</span>";
        $str .= "</span>";
    }

    if (!empty($f2p_date) || $dueDateCell) {
        $str .= "<br/><span style='margin-right: 10px; float: right; clear: both;'>";

        if (!empty($f2p_date)) {
            $str .= "<span style='color: #d90406;'>Due to printer: {$f2p_date}</span>";
        }

        if ($dueDateCell) {
            $dueDateCellValue = getDueDateCellValue($dueDateCell);

            if ($dueDateCellValue === '') {
                $dueDateCellValue = 'Not Set';
            }

            $str .= "<span style='color: #d90406; margin-left: 10px; font-size: 13px; font-weight: bold;'>Next round due: <span id='next_round_due'>{$dueDateCellValue}</span></span>";
        }

        $str .= "</span>";
    }

    $licensorRequiredChk = '';

    if ($statsInfo && !empty($statsInfo['current_proof_round']) && intval($statsInfo['current_proof_round']) === 1 && ($proofedByType == 'subset' || $proofedByType == 'board')) {
        $licensorRequiredChk = "checked='checked'";
    }

    $str .= "<br/><span style='color: #d90406; margin-right: 10px; float: right; clear: both; margin-top: 5px;'>Check this box if licensor is required: <input class='licensor-required-checkbox' type='checkbox' {$licensorRequiredChk} /></span>";

    $str .= "<br/>";

    $str .= $requests_wrapper;
    $str .= "<div id='batch_wrapper'></div>";

    return $str;
}

if (count($annotations) > 0 || count($never_proofed) > 0) {
    echo get_header_text($project['code'], $coordinator_name_display, $proofed_by_str, $panel_disp, $card_panel_side, $stats, $requests_wrapper, $f2p_date, $dueDateCell, $statsInfo, $proofed_by_type, $doNotProofCPSs);

    echo "<table id='printable_'>";
    echo "<thead>";
    echo "<tr>";
    foreach ($display_view[0] as $k => $v) {
        $width = "";
        $classesHeaders = array();

        if ($k == 'CPS') {
            $width = " width='55'";
            $classesHeaders[] = 'cps-main-col';
        } else if ($k == 'Annotation') {
            $width = " width='50%'";
        } else if ($k == 'Comments') {
            $width = " width='50%'";
        } else if ($k == 'Player') {
            $classesHeaders[] = 'auto-width-75';
        } else if ($k == 'V' || $k == 'User') {
            $classesHeaders[] = 'very_small_header';
        }

        if (in_array($k, $checkbox_headers)) {
            $classesHeaders[] = 'checkbox_header';
            $k = "<div id='" . rand(0, 10000) . "'><span>{$k}</span></div>";
        }

        echo "<th{$width} class='" . implode(' ', $classesHeaders) . "'>{$k}</th>";
    }
    echo "</tr>";
    echo "</thead>";
    echo "<tbody>";
    foreach ($display_view as $annotation) {
        echo "<tr>";
        foreach ($annotation as $k => $v) {
            if ($k == 'Annotation') $class = " class='anno_text'";
            else if ($k == 'CPS') $class = " class='cps_wrapper'";
            else if ($k == 'User') $class = " class='username'";
            else $class = "";

            echo "<td{$class}>{$v}</td>";
        }
        echo "</tr>";
    }
    echo "</tbody>";
    echo "</table>";
} else if (isset($impo_annos) && count($impo_annos)) {
    echo get_header_text($project['code'], $coordinator_name_display, $proofed_by_str, $panel_disp, $card_panel_side, $stats, $requests_wrapper, $f2p_date, $dueDateCell, $statsInfo, $proofed_by_type, $doNotProofCPSs);
} else {
    echo "This proofset has no annotated/rejected pages.";
}
?>

<script type="text/javascript" src="../script/fancybox2/jquery.fancybox.pack.js"></script>

<script type="text/javascript">
    var annos = [], annos_by = {}, results = {}, results_with_comments = {}, annos_date = {}, cps_in_report = {},
        cps_in_group = <?php echo $num_cps_in_group; ?>;
    var valid_when_ignoring_never_proofed = false, never_proofed_cps = {};
    var dueDateCellId = null, dueDateCellValue = '';
    var userId = <?php echo $User->id; ?>;

    <?php if ($dueDateCell) { ?>
    dueDateCellId = <?php echo $dueDateCell->id; ?>;
    dueDateCellValue = '<?php echo getDueDateCellValue($dueDateCell) ?>';
    <?php } ?>

    $(document).ready(function () {
        var cps_header = $('.cps-main-col');

        $("#printable_").tablesorter({
            sortList: [
                [cps_header.index(), 0]
            ]
        });
        set_borders();
        check_if_global_anno_exists();

        var font = {font: '10px Arial, Helvetica'};
        $('.checkbox_header div').each(function (index, div) {
            R = Raphael($(div).attr('id'), 15, 35);
            R.text(4, 18, $(div).find('span').text())
                .attr(font)
                .rotate(-90, true);
            $(div).find('span').hide();
        });

        $('#printable_ tbody tr td input[type=checkbox]').each(function () {
            var td = $(this).closest('td');
            td.css('padding-left', '2px');
            td.css('padding-right', '2px');
        });

        /*if (dueDateCellId && !dueDateCellValue) {
            openBoxForUpdatingNextRoundDue();
        }*/

        $('#nextRoundDueDateSave').click(saveNextRoundDueDate)
        $('#next_round_due').click(openBoxForUpdatingNextRoundDue)
    });

    $('.cps_wrapper').on('click', function (e) {
        if (e.shiftKey) {
            var confirm_ = confirm('Show only this CPS?');
            if (confirm_ == true) {
                var selected_td = $(this);
                $('.cps_wrapper').each(function () {
                    var that_td = $(this);
                    if (that_td.text() != selected_td.text()) {
                        that_td.parent().hide();
                    }
                });
            }
        }
    });

    function compare(a, b) {
        if (a.anno < b.anno)
            return -1;
        if (a.anno > b.anno)
            return 1;
        return 0;
    }

    function sort_and_unique(my_array) {
        my_array.sort();
        return unique(my_array);
    }
    ;

    function unique(my_array) {
        for (var i = 1; i < my_array.length; i++) {
            if (my_array[i] === my_array[i - 1])
                my_array.splice(i--, 1);
        }
        return my_array;
    }
    ;

    function get_annos() {
        $('#printable_ tr').each(function () {
            var cps = $(this).find('.cps_wrapper').text();
            var anno = $.trim($(this).find('.annotation_txt').not('.comment_txt').text());
            var sub_find = $(this).find('.anno_card_subject');

            if (sub_find.length && sub_find.html())
                anno = sub_find.html() + ' ' + anno;

            var date = $.trim($(this).find('td.anno_text .anno_dt_added').first().text());
            var username = $.trim($(this).find('.username').text());
            annos_by[anno] = username;
            annos_date[anno] = date;
            annos.push({'cps': cps, 'anno': anno});
        });
        annos.sort(compare);
    }

    function remove_anno_rows() {
        $('#printable_ tr').each(function () {
            var anno = $.trim($(this).find('.annotation_txt').not('.comment_txt').text());
            anno = anno.replace('Approval Override Annotation: ', '');
            if (results[anno]) {
                $(this).fadeOut().remove();
            }
        });
    }

    function get_cps_in_report() {
        annos = [];

        $('#printable_ tr').each(function () {
            var cps = $(this).find('.cps_wrapper').text();
            if (!cps) return true;
            var anno = $.trim($(this).find('.annotation_txt').not('.comment_txt').text());
            anno = anno.replace('Approval Override Annotation: ', '');
            var sub_find = $(this).find('.anno_card_subject');
            var anno_comments = [];
            $(this).find('.comment_wrap').each(function () {
                var anno_com = {};
                var com_obj = $(this);

                anno_com.comment = com_obj.find('.comment_txt').text();
                anno_com.user = com_obj.find('.anno_updated_by').text();
                anno_com.date = com_obj.find('.anno_dt_added').text();

                anno_comments.push(anno_com);
            });

            if (sub_find.length && sub_find.html())
                anno = sub_find.html() + ' ' + anno;

            var username = $.trim($(this).find('.username').text());
            var date = $.trim($(this).find('.anno_dt_added').first().text());
            annos_by[anno] = username;
            annos_date[anno] = date;
            annos.push({'cps': cps, 'anno': anno, 'comments': anno_comments});
            cps_in_report[cps] = true;
            if (anno.indexOf('CPS never proofed') === 0) {
                never_proofed_cps[cps] = true;
            }
        });
    }

    function check_if_global_anno_exists() {
        get_cps_in_report();
        var num_cps_in_report = 0;
        $.each(cps_in_report, function () {
            num_cps_in_report++;
        });

        if (parseInt(num_cps_in_report) != parseInt(cps_in_group))
            return;

        var num_global_annos = find_num_global_annos();

        if (!num_global_annos)
            return;

        if (valid_when_ignoring_never_proofed === true) {
            $('#group_global_annos').html($('#group_global_annos').html() + ' <span class="valid_when_ignore_warning">(Ignore never proofed)</span>');
        }
        $('#group_global_annos').show();
    }

    function find_num_global_annos() {
        var num_results = 0;
        var anno_comment_holder = {};

        $.each(annos, function () {
            var that = this;
            var found_in = {};
            var found_in_all = true;

            if (!anno_comment_holder.hasOwnProperty(this.anno))
                anno_comment_holder[this.anno] = [];

            anno_comment_holder[this.anno].push(this.comments);

            $.each(annos, function () {
                if (that.anno == this.anno) {
                    found_in[this.cps] = true;
                }
            });

            $.each(cps_in_report, function (cps, v) {
                if (!found_in[cps]) {
                    if (never_proofed_cps.hasOwnProperty(cps)) {
                        valid_when_ignoring_never_proofed = true;
                    } else {
                        found_in_all = false;
                    }
                }
            });

            if (found_in_all) {
                results[that.anno] = true;

                if (!results_with_comments.hasOwnProperty(that.anno))
                    results_with_comments[that.anno] = {};

                results_with_comments[that.anno]['comments'] = anno_comment_holder[that.anno];
                num_results++;
            }
        });

        return num_results;
    }

    $('#do_not_proof_cps_display').click(function () {
        $('#printable_ tr').each(function () {
            var that = $(this);
            var $DNProof = that.find(`td .card_panel_side_comment_wrapper .annotation_txt:contains('DO NOT PROOF')`)

            if ($DNProof.length > 0) {
                that.remove();
            }
        });

        $(this).remove();
    });

    $('#hide_cps_never_proofed_rows').click(function () {
        $('#printable_ tr').each(function () {
            var that = $(this);
            var anno = $.trim(that.find('.annotation_txt').not('.comment_txt').text());
            if (anno.indexOf('CPS never proofed') === 0) {
                that.remove();
            }
        });

        $(this).remove();
    });

    $('#group_global_annos').click(function () {
        $('.group_button').fadeOut('fast');
        $('#batch_wrapper').empty();

        get_cps_in_report();
        var num_results = find_num_global_annos();

        if (num_results) $('#batch_wrapper').append('<h2>GLOBAL ANNOTATIONS</h2>');
        var j = 1;
        $.each(results, function (anno_txt, v) {
            if (results_with_comments[anno_txt]
                && results_with_comments[anno_txt]['comments']
                && results_with_comments[anno_txt]['comments'].length > 0) {
                var comment_mashup = {};

                $.each(results_with_comments[anno_txt]['comments'], function () {
                    var comments_ = '';

                    $.each(this, function () {
                        comments_ += '<span class="comment_wrap">Per ' + this.user + ' on ' + this.date + ': ' + this.comment + '</span>';
                    });

                    var mashup = anno_txt + '_' + comments_;

                    if (comment_mashup.hasOwnProperty(mashup))
                        return true;

                    append_global_anno_to_screen(anno_txt, j, comments_);
                    j++;
                    comment_mashup[mashup] = true;
                });
            } else {
                append_global_anno_to_screen(anno_txt, j, '');
                j++;
            }
        });

        $('.batch_anno').css({'font-weight': '900'});
        remove_anno_rows();
        set_borders();
    });

    function append_global_anno_to_screen(anno_txt, j, comments) {
        var username = ' ';
        if (annos_by[anno_txt]) {
            username += 'Per ' + annos_by[anno_txt];
            if (annos_date[anno_txt]) {
                username += ' on ' + annos_date[anno_txt];
            }
            username += ':';
        }
        var ba = $('<div class="batch_anno"><div class="b_anno_txt">' + j + '.' + username + ' ' + anno_txt + '</div><span class="comments_wrap">' + comments + '</span></div>');
        $('#batch_wrapper').append(ba);
    }

    function set_borders() {
        var cps_str = "";
        var last_cps_str = "";

        $('#printable_ tr').each(function () {
            var row = $(this);
            cps_str = row.find('.cps_wrapper').text();
            if (cps_str != last_cps_str) {
                row.addClass('border-top-dark');
                row.find('td').addClass('border-top-dark');
            }
            last_cps_str = cps_str;
        });
    }

    function openBoxForUpdatingNextRoundDue() {
        var $wrap = $('#updateNextRoundDue');
        var $input = $('#nextRoundDueDate');

        $input.val(dueDateCellValue);

        $.fancybox.open($wrap, {
            minWidth: 320
        });
    }

    function saveNextRoundDueDate() {
        var $updateNextRoundDueForm = $('#updateNextRoundDueForm');
        $updateNextRoundDueForm.hide();

        var $updateNextRoundDueMessage = $('#updateNextRoundDueMessage');
        $updateNextRoundDueMessage.text('Saving...');

        var $input = $('#nextRoundDueDate');
        var $nextRoundDueOutput = $('#next_round_due');
        var newNextRoundDueDate = $input.val();
        dueDateCellValue = newNextRoundDueDate

        $.get(
            '../ToppsDailySchedule/API_UIHelper.php',
            {
                parseFormatDate: newNextRoundDueDate,
                format: 'm/d/y'
            },
            function (res) {
                $input.val(res);
                newNextRoundDueDate = res;
                dueDateCellValue = newNextRoundDueDate;
                $nextRoundDueOutput.text(newNextRoundDueDate);

                $.post(
                    '../ToppsDailySchedule/API_Note.php',
                    {
                        submit_note: JSON.stringify({
                            'cell_id': dueDateCellId,
                            'value': newNextRoundDueDate,
                            'created_by_user_id': userId
                        })
                    },
                    function () {
                        $updateNextRoundDueMessage.text('Saved');
                        $updateNextRoundDueForm.show();
                    }
                )
            }
        );
    }
</script>

<div id="updateNextRoundDue" style="display:none;">
    <div>
        <h5>Update Next Round Due</h5>
    </div>
    <div id="updateNextRoundDueForm">
        <input type="text" id="nextRoundDueDate"/>
        <button id="nextRoundDueDateSave">Save</button>
    </div>
    <div id="updateNextRoundDueMessage"></div>
</div>

</body>
</html>