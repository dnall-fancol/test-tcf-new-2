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

$selected_time_disp = date("m/d", strtotime($time1)) . ' to ' . date("m/d", strtotime($time2));

$times1 = array();
$times2 = array();

for($i = 1; $i < 31; $i++) {
    $dt_disp = date("m/d", strtotime("-{$i} day"));
    $times1[$dt_disp] = "-{$i} day";
    $times2[$dt_disp] = "-{$i} day";
}

$daily = new DailyDisplayDataAggregate($time1, $time2);
//echo "<pre>"; print_r($daily); echo "</pre>"; exit();

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Daily Snapshot</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>

        <!--[if lt IE 9]><script language="javascript" type="text/javascript" src="../script/jq-plot/excanvas.js"></script><![endif]-->
        <script language="javascript" type="text/javascript" src="../script/jq-plot/jquery.min.js"></script>
        <script language="javascript" type="text/javascript" src="../script/jq-plot/jquery.jqplot.js"></script>
        <script type="text/javascript" src="../script/jq-plot/plugins/jqplot.dateAxisRenderer.min.js"></script>
        <link rel="stylesheet" type="text/css" href="../script/jq-plot/jquery.jqplot.css" />

        <script src="../script/daily_snapshot.js"></script>

        <style type="text/css">
            h5 {
                text-transform: none;
                margin: 0px;
                padding: 0px 0px 10px 0px;
                display: block;
                border-bottom: 1px solid #ccc;
            }
            h6 {
                text-transform: none;
                display: block;
            }
            .chart { margin-top: 30px; margin-bottom: 60px; }
            #time_selector { margin-left: 25px; }
            #change_filters { margin-left: 25px; padding: 2px 7px; display: inline; }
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
            
            <select id="time1_selector">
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
            <select id="time2_selector">
                <?php
                foreach($times2 as $time_disp => $time) {
                    $sel = '';

                    if($time2 == $time)
                        $sel = "selected='selected'";

                    echo "<option {$sel} value='{$time}'>{$time_disp}</option>";
                }
                ?>
            </select>
            <a href="javascript:;" class="button2" id="change_filters">Submit</a>
        </h5>

        <div class="chart" id="proofs_published_chartdiv" style="height:400px;width:900px; "></div>
        <div class="chart" id="proofs_returned_chartdiv" style="height:400px;width:900px; "></div>
        <div class="chart" id="cropped_chartdiv" style="height:400px;width:900px; "></div>
    </div>
</div>
<script type="text/javascript">
    var daily_display = <?php echo json_encode($daily); ?>;
    var time1 = '<?php echo $time1; ?>';
    var time2 = '<?php echo $time2; ?>';

    function set_proofs_info() {
        var proofs_published_data = [];
        var proofs_returned_data = [];
        var min_time_disp;
        var min_time_disp_;
        var i = 0;
        var max = 0;
        var ticks  = [];
        var ticks_  = [];

        $.each(daily_display.proofs_published, function() {
            if(i == 0)
                min_time_disp = this.time_disp;

            if(this.num > max)
                max = this.num

            ticks.push([this.num]);

            proofs_published_data.push([this.time_disp, this.num]);
            i++;
        });

        i = 0;
        $.each(daily_display.proofs_returned, function() {
            if(i == 0)
                min_time_disp_ = this.time_disp;

            if(this.num > max)
                max = this.num

            ticks_.push([this.num]);

            proofs_returned_data.push([this.time_disp, this.num]);
            i++;
        });

        plot_time_series_with_info('proofs_published_chartdiv', proofs_published_data, 'Proofs Published <?php echo $selected_time_disp; ?>', min_time_disp, max, ticks);
        plot_time_series_with_info('proofs_returned_chartdiv', proofs_returned_data, 'Proofs Returned <?php echo $selected_time_disp; ?>', min_time_disp_, max, ticks_);
    }

    function set_cropped_info() {
        var cropped_data = [];
        var min_time_disp = '';
        var i = 0;
        var max = 0;
        var ticks = [];

        $.each(daily_display.cropped, function() {
            if(i == 0)
                min_time_disp = this.time_disp;

            if(this.num > max)
                max = this.num

            ticks.push([this.num]);

            cropped_data.push([this.time_disp, this.num]);
            i++;
        });

        plot_time_series_with_info('cropped_chartdiv', cropped_data, 'Images Cropped <?php echo $selected_time_disp; ?>', min_time_disp, max, ticks);
    }

    $(document).ready(function() {
        set_proofs_info();
        set_cropped_info();
    });

    $('#change_filters').click(function() {
        setting_change();
    });

    function setting_change() {
        window.location = "DashDailySnapshotAggregate.php?time_to_view="+time_to_view;
    }

    $('#time_selector').change(function() {
        time_to_view = $(this).val();
    });
</script>
<?php include('../includes/footer.php'); ?>