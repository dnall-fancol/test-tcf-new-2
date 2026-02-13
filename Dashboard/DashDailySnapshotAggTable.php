<?php

require_once('../login/loginChecker.php');
require_once('class.DailyDisplayData.php');

if(isset($_REQUEST['time1']) && !empty($_REQUEST['time1']))
    $time1 = $_REQUEST['time1'];
else
    $time1 = '-4 day';

if(isset($_REQUEST['time2']) && !empty($_REQUEST['time2']))
    $time2 = $_REQUEST['time2'];
else
    $time2 = 'now';

if(isset($_REQUEST['group_by_week']) && $_REQUEST['group_by_week'] == 'yes')
    $group_by_week = true;
else
    $group_by_week = false;

$times1 = array();
$times2 = array();

for($i = 1; $i < 31; $i++) {
    $dt_disp = date("m/d", strtotime("-{$i} day"));
    $times1[$dt_disp] = "-{$i} day";
    $times2[$dt_disp] = "-{$i} day";
}

$type_snapshots = array('proofs_published', 'cps_proofed_published',
                        'proofs_returned', 'cps_proofed_returned',
                        'cps_proofed_returned_approved',
                        'cps_proofed_returned_rejected',
                        'cropped');

$daily = new DailyDisplayDataAggregate($time1, $time2, $group_by_week);
$daily_table = put_daily_agg_into_table_format($daily, $type_snapshots);

function put_daily_agg_into_table_format($daily, $type_snapshots) {
    $new_daily = array();

    foreach($type_snapshots as $snapshot) {
        foreach($daily->{$snapshot} as $snap) {
            if(!isset($new_daily[$snap->time_disp][$snapshot]))
                $new_daily[$snap->time_disp][$snapshot] = 0;

            $new_daily[$snap->time_disp][$snapshot] += $snap->num;
        }
    }

    return $new_daily;
}

//echo "<pre>"; print_r($daily_table); echo "</pre>"; exit();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Daily Snapshot Table</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script language="javascript" type="text/javascript" src="../script/jq-plot/jquery.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>

        <style type="text/css">
            h5 {
                text-transform: none;
                margin: 0px;
                padding: 0px 0px 10px 0px;
                display: block;
                border-bottom: 1px solid #ccc;
                margin-bottom: 20px;
            }
            h6 {
                text-transform: none;
                display: block;
            }
            .chart { margin-top: 30px; margin-bottom: 60px; }
            #time1_selector { margin-left: 25px; margin-right: 10px; }
            #time2_selector { margin-left: 10px; margin-right: 10px; }
            #change_filters { margin-left: 25px; padding: 2px 7px; display: inline; }
            button, form { display: inline !important; margin-top: 0px !important; }
            table thead tr th { font-weight: 900; font-size: 10px; line-height: 15px; }
            #project_image_stats { clear: both; }
            #project_image_stats a { color: #666; text-decoration: none; border-bottom: 1px dotted #666;  }
            #project_image_stats a:hover { border-bottom: 1px solid #666; }
            .cropster_ready:hover { cursor: pointer; }
            #project_image_stats_length, #project_image_stats_info, #project_image_stats_paginate { display: none; }
            .sorting { background: none }
            #project_image_stats_filter { margin-bottom: 10px; display: inline; }
            h5 { text-transform: none; margin: 0px; padding: 0px 0px 10px 0px; display: block; border-bottom: 1px solid #ccc;}
            .header_label { font-size: 11px; font-weight: 300; }
            .dataTables_wrapper { margin-top: 10px; }
            #table_to_excel { float: right; }
            #table_to_excel:hover { cursor: pointer; }
            #group_by_week_wrap { font-weight: 300; font-size: smaller; margin-left: 15px; margin-right: 25px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>
            Daily Snapshot

            <form method="get">
                <select name="time1" id="time1_selector">
                    <?php
                    foreach($times1 as $time_disp => $time) {
                        $sel = '';

                        if($time1 == $time)
                            $sel = "selected='selected'";

                        echo "<option {$sel} value='{$time}'>{$time_disp}</option>";
                    }
                    ?>
                </select>
                to
                <select name="time2" id="time2_selector">
                    <option value="now">Today</option>
                    <?php
                    foreach($times2 as $time_disp => $time) {
                        $sel = '';

                        if($time2 == $time)
                            $sel = "selected='selected'";

                        echo "<option {$sel} value='{$time}'>{$time_disp}</option>";
                    }
                    ?>
                </select>

                <span id="group_by_week_wrap">Group by week? <input <?php if($group_by_week) echo 'checked="checked"'; ?> type="checkbox" name="group_by_week" value="yes"/></span>

                <button type="submit" class="button2">Submit</button>
            </form>

            <img src='../images/blue-down-arrow.png' title="Export to Excel" id='table_to_excel'/>
        </h5>

        <table id="project_image_stats">
            <thead>
                <tr>
                    <th>Date</th>

                    <th>Proofs Published</th>
                    <th>CPS Published</th>

                    <th>Proofs Returned</th>
                    <th>CPS Returned</th>

                    <th>CPS Approved</th>
                    <th>CPS Rejected</th>

                    <th>Images Cropped</th>
                </tr>
            </thead>
            <tbody>
            <?php
            foreach($daily_table as $dt_ => $dt) {
                echo "<tr>";
                    echo "<td>{$dt_}</td>";
                    foreach($type_snapshots as $snapshot) {
                        if(!isset($dt[$snapshot]))
                            $dt[$snapshot] = '';

                        echo "<td>{$dt[$snapshot]}</td>";
                    }
                echo "</tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $('#project_image_stats').dataTable({
            "aaSorting": [[ 0, "desc" ]],
            "iDisplayLength": 9999,
            "bAutoWidth": false
        });
    });

    $('#table_to_excel').click(function() {
        table_to_excel($('#project_image_stats'), '', 'DailySnapShotAggregate', '');
    });
</script>
 <script type="text/javascript" src="../script/table_to_csv.js"></script>
<?php include('../includes/footer.php'); ?>