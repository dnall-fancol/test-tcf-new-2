<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.ParallelSubsetManager.php');

$subsetsT = new Subsets();

if (empty($_REQUEST['subset_id'])) die('Subset not provided');
$subset = $subsetsT->fetchById($_REQUEST['subset_id']);
if (!$subset) die('Subset not found');
$project = $subset->getComponent()->getProject();
$subset_manager = new ParallelSubsetManager($subset);

$default_report = 'sleeve_report';

if(!empty($_REQUEST['default_report'])) {
    $default_report = $_REQUEST['default_report'];
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Load Tag and Sleeve Report Creator</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <style type="text/css">
            #content {
                width: 96.5%;
                padding-right: 14px;
            }

            select {
                font-size: 12px;
                font-family: Arial;
            }

            div.form_row {
                margin-top: 10px;
            }

            input[type=checkbox] {
                margin-left: 15px;
            }

            #generate_reports {
                margin-top: 15px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h5>Load Tag and Card Sleeve Flag Report Creator</h5>
            </div>

            <div class="form_row">
                <h6><?php echo $project->code; ?> - <?php echo $subset->name; ?></h6>
            </div>

            <div class="form_row">
                <label for="panel_filter">Reports to Create</label>
                <input type="checkbox" <?php if($default_report == 'sleeve_report') echo 'checked="checked"'; ?>
                       name="sleeve_report" id="sleeve_report"/> Card Sleeve Flags
                <input type="checkbox" <?php if($default_report == 'load_tag_report') echo 'checked="checked"'; ?>
                       name="load_tag_report" id="load_tag_report"/> Assembly Load Tag
            </div>

            <div class="form_row">
                <label for="panel_filter">Panel</label>
                <input type="text" name="panel_filter" id="panel_filter"/>
            </div>

            <div class="form_row">
                <label for="parallel_filter">Parallel Type</label>
                <select name="parallel_filter" id="parallel_filter">
                    <option value=""></option>
                    <?php
                    foreach($subset_manager->get_parallel_types(true, true) as $parallel_info) {
                        echo "<option value='{$parallel_info['parallel_type']->id}'>{$parallel_info['parallel_type']->name}({$parallel_info['num_parallels']})</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="form_row">
                <label for="status_filter">Parallel Card Status</label>
                <select name="status_filter" id="status_filter">
                    <option value=""></option>
                    <option value="rejected_only">Rejected Only</option>
                    <option value="complete_only">Complete Only</option>
                </select>
            </div>

            <button id="generate_reports">Generate</button>
        </div>
    </div>
    <script src="../script/jquery-2.0.3.min.js"></script>
    <script type="text/javascript">
        var subset_id = <?php echo $subset->id; ?>;

        $('#generate_reports').click(function() {
            var sleeve_report = false;
            var load_tag_report = false;

            if($('#sleeve_report').is(':checked')) sleeve_report = true;
            if($('#load_tag_report').is(':checked')) load_tag_report = true;

            if(!sleeve_report && !load_tag_report) {
                alert('Please select at least one report to load');
                return false;
            }

            var url = '', end_url = '';
            end_url += '&panel_filter='+$('#panel_filter').val();
            end_url += '&parallel_filter='+$('#parallel_filter').val();
            end_url += '&status_filter='+$('#status_filter').val();

            if(sleeve_report) {
                url = 'ParallelsCardSleeveFlagsCreator.php?subset_id='+subset_id;
                url += end_url;
                window.open(url);
            }

            if(load_tag_report) {
                url = 'ParallelsReportCreator.php?report_name=ParallelsReportAssemblyLoadTag&subset_id='+subset_id;
                url += end_url;
                window.open(url);
            }
        });
    </script>
<?php include('../includes/footer.php'); ?>