<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Users.php');
require_once('class.DailyDisplayData.php');

$usersTable = new Users();
$projectsTable = new Projects();

$active_users = $usersTable->fetchAllActiveUsers();

$user_to_view = $User->id;
$time_to_view = 'now';
$times = array();
$force_projects_to_use_arr = array();
$force_projects_to_use_str = '';

for($i = 1; $i < 12; $i++) {
    $dt_disp = date("m/d", strtotime("-{$i} day"));
    $times[$dt_disp] = "-{$i} day";
}

if(isset($_REQUEST['get_for_user']) && !empty($_REQUEST['get_for_user']))
    $user_to_view = $_REQUEST['get_for_user'];

if(isset($_REQUEST['time_to_view']) && !empty($_REQUEST['time_to_view']))
    $time_to_view = $_REQUEST['time_to_view'];

if(isset($_REQUEST['force_projects_to_view']) && !empty($_REQUEST['force_projects_to_view'])) {
    $force_projects_to_use_str = $_REQUEST['force_projects_to_view'];
    $force_projects_to_use_arr = explode(",", $_REQUEST['force_projects_to_view']);
}

if($time_to_view == 'now')
    $selected_time_disp = 'Today';
else
    $selected_time_disp = date("m/d", strtotime($time_to_view));

$my_projects = $projectsTable->getUsersMyProjects($user_to_view, true);
$filtered_projects = array();

if(!empty($force_projects_to_use_arr)) {
    foreach($force_projects_to_use_arr as $proj) {
        if(!empty($proj)) {
            $res_proj = mysql_query("SELECT * FROM projects WHERE id={$proj}");
            $filtered_projects[$proj] = mysql_fetch_assoc($res_proj);
        }
    }
}

if(!empty($filtered_projects))
    $projects_to_graph = $filtered_projects;
else
    $projects_to_graph = $my_projects;

//echo "<pre>"; print_r($projects_to_graph); echo "</pre>"; exit();

$daily = new DailyDisplayData($projects_to_graph, $time_to_view);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Daily Snapshot</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../script/daily_snapshot.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>

        <!--[if lt IE 9]><script language="javascript" type="text/javascript" src="../script/jq-plot/excanvas.js"></script><![endif]-->
        <script language="javascript" type="text/javascript" src="../script/jq-plot/jquery.min.js"></script>
        <script language="javascript" type="text/javascript" src="../script/jq-plot/jquery.jqplot.js"></script>
        <link rel="stylesheet" type="text/css" href="../script/jq-plot/jquery.jqplot.css" />

        <script type="text/javascript" src="../script/jq-plot/plugins/jqplot.dateAxisRenderer.min.js"></script>
        <script type="text/javascript" src="../script/jq-plot/plugins/jqplot.canvasTextRenderer.min.js"></script>
        <script type="text/javascript" src="../script/jq-plot/plugins/jqplot.canvasAxisTickRenderer.min.js"></script>
        <script type="text/javascript" src="../script/jq-plot/plugins/jqplot.categoryAxisRenderer.min.js"></script>
        <script type="text/javascript" src="../script/jq-plot/plugins/jqplot.barRenderer.min.js"></script>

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
            #user_projects_selector, #time_selector { margin-left: 25px; }
            #change_filters, #filter_projects, #close_warning, #show_warning { margin-left: 25px; padding: 2px 7px; display: inline; }
            .my_proj_chk { margin-bottom: 5px; }
            #show_warning { display: none; }
            #my_projects_checker { display: none; }

            <?php
            if(!empty($force_projects_to_use_str)) {
                echo "#show_warning { display: inline; }";
            } else {
                echo "#my_projects_checker { display: inline; }";
            }
            ?>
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
            
            <select id="time_selector">
                <option <?php if($time_to_view == 'now') echo "selected='selected'"; ?> value="now">Today</option>
                <?php
                foreach($times as $time_disp => $time) {
                    $sel = '';

                    if($time_to_view == $time)
                        $sel = "selected='selected'";

                    echo "<option {$sel} value='{$time}'>{$time_disp}</option>";
                }
                ?>
            </select>

            <select id="user_projects_selector">
                <option <?php if($user_to_view == $User->id) echo "selected='selected'"; ?> value="<?php echo $User->id; ?>">My Projects</option>
                <?php
                foreach($active_users as $active_user) {
                    $sel = '';

                    if($user_to_view == $active_user['id'])
                        $sel = "selected='selected'";

                    if($active_user['id'] != $User->id)
                        echo "<option {$sel} value='{$active_user['id']}'>{$active_user['first_name']} {$active_user['last_name']}</option>";
                }
                ?>
            </select>
            <a href="javascript:;" class="button2" id="change_filters">Submit</a>
            <a href="javascript:;" class="button2" style="margin-left: 0px; margin-left: 25px;" id="show_warning">Filter Projects</a>
        </h5>

        <div id="my_projects_checker">
            <br/>You can customize which projects to display here.
            <br/>Deselect any projects then click "Filter Projects" to limit what is graphed.<br/><br/>
            <div id="projects_chk_wrapper">
                <?php
                foreach($my_projects as $proj_) {
                    $chk_ = "checked='checked'";

                    if(!isset($projects_to_graph[$proj_['id']]))
                        $chk_ = '';

                    echo "<input type='checkbox' {$chk_} id='projckh_{$proj_['id']}' class='my_proj_chk'/> {$proj_['code']} <br/>";
                }
                ?>
            </div>
            <br/><a href="javascript:;" class="button2" style="margin-left: 0px; margin-right: 10px;" id="filter_projects">Filter Projects</a>
            OR <a href="javascript:;" class="button2" style="margin-left: 10px;" id="close_warning">Close Warning</a>
        </div>

        <div class="chart" id="proofs_published_chartdiv" style="height:400px;width:900px; "></div>
        <div class="chart" id="proofs_returned_chartdiv" style="height:400px;width:900px; "></div>
        <div class="chart" id="cropped_chartdiv" style="height:400px;width:900px; "></div>
    </div>
</div>
<script type="text/javascript">
    var daily_display = <?php echo json_encode($daily); ?>;
    var get_for_user = <?php echo $user_to_view; ?>;
    var get_for_user_at_load = <?php echo $user_to_view; ?>;
    var time_to_view = '<?php echo $time_to_view; ?>';
    var projects_to_graph = <?php echo json_encode($projects_to_graph); ?>;
    var projects_to_graph_str = '<?php echo $force_projects_to_use_str; ?>';

    function set_proofs_info() {
        var proofs_published_data = [];
        var proofs_returned_data = [];

        $.each(daily_display.proofs_published, function() {
            proofs_published_data.push([this.project.code, this.num]);
        });

        $.each(daily_display.proofs_returned, function() {
            proofs_returned_data.push([this.project.code, this.num]);
        });

        plot_bar_chart('proofs_published_chartdiv', proofs_published_data, 'Proofs Published <?php echo $selected_time_disp; ?>');
        plot_bar_chart('proofs_returned_chartdiv', proofs_returned_data, 'Proofs Returned <?php echo $selected_time_disp; ?>');
    }

    function set_cropped_info() {
        var cropped_data = [];

        $.each(daily_display.cropped, function() {
            cropped_data.push([this.project.code, this.num]);
        });

        plot_bar_chart('cropped_chartdiv', cropped_data, 'Images Cropped <?php echo $selected_time_disp; ?>');
    }

    $(document).ready(function() {
        set_proofs_info();
        set_cropped_info();
    });

    $('#change_filters').click(function() {
        setting_change();
    });

    function setting_change() {
        if(get_for_user_at_load != get_for_user)
            projects_to_graph_str = '';
        
        window.location = "DashDailySnapshot.php?get_for_user="+get_for_user+"&time_to_view="+time_to_view+"&force_projects_to_view="+projects_to_graph_str;
    }

    $('#time_selector').change(function() {
        time_to_view = $(this).val();
    });

    $('#user_projects_selector').change(function() {
        get_for_user = $(this).val();
    });

    $('#filter_projects').click(function() {
        var projects_checked = $('.my_proj_chk:visible:checked');

        if(projects_checked.length == 0) {
            alert('Please include at least 1 project.');
            return;
        }

        var projects_str = '';

        projects_checked.each(function() {
            projects_str += $(this).attr('id').split('_').pop()+',';
        });

        projects_to_graph_str = projects_str.substring(0, projects_str.length-1);
        setting_change();
    });

    $('#close_warning').click(function() {
        $('#my_projects_checker').hide();
        $('#show_warning').show();
    });

    $('#show_warning').click(function() {
        $('#my_projects_checker').show();
        $('#show_warning').hide();
    });
</script>
<?php include('../includes/footer.php'); ?>