<?php

require_once('../login/loginChecker.php');
$year = (isset($_GET['year'])) ? $_GET['year'] : '2011';

$show_individual = false;

if(isset($_GET['show_individual']) && !empty($_GET['show_individual']))
    $show_individual = true;

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Year Summary <?php echo $year; ?></title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            h5 {
                text-transform: none;
                margin: 0px;
                padding: 0px 0px 10px 0px;
                display: block;
            }
            h6 {
                text-transform: none;
                display: block;
            }
            .project_row { display: none; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>
            Year Summary <?php echo $year; ?>
        </h5>

        <img id="spinner" src="../images/spinner.gif" style="display: none; width: 14px;"/>

        <table id='summary' style='display: none;'>
            <thead>
                <tr>
                    <th title='Project code'>Project</th>
                    <th title='Total CPS'>CPS</th>
                    <th title='Total compositions'>Compositions</th>
                    <!--<th title='Total number of individual CPS licensor proofs generated'>Licensor proofs</th>-->
                    <th title='Total number of Level 1 retouches'>Level1</th>
                    <th title='Total number of Level 2 retouches'>Level2</th>
                    <th title='Total number of Level 3 retouches'>Level3</th>
                    <!--<th title='Project'>Total number of designs</th>-->
                    <!--<th title='Project'>Total number of Type A templates (from Rex designs)</th>-->
                    <!--<th title='Project'>Total number of Type B templates (from Topps designs)</th>-->
                    <th title='Total number of image pickups'>Pickups</th>
                    <th title='Number of PUs that have been PIPed'>Pickups*</th>
                    <th title='Total number of impositions'>Impositions</th>
                    <th title='Total number of imposed proofs'>Imposed Proofs</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>
</div>
<script type="text/javascript">
    var regular_summary = null;
    var archive_summary = null;
    var totals = {
        'total_cps': 0,
        'total_compositions': 0,
        'level1': 0,
        'level2': 0,
        'level3': 0,
        'pickups': 0,
        'num_pu_pip': 0,
        'impositions': 0,
        'imposed_proofs': 0
    };

    $(document).ready(function() {
        $('#spinner').show();
        load_summary('<?php echo $year; ?>', '0', 'regular_summary');
        load_summary('<?php echo $year; ?>', '1', 'archive_summary');
    });

    function notify_summary_complete(summary_name, result) {
        window[summary_name] = result;

        if(window['regular_summary'] && window['archive_summary']) {
            parse_summaries();
        }
    }

    function parse_summaries() {
        parse_summary(regular_summary);
        parse_summary(archive_summary);

        var tbody = $('#summary').find('tbody');
        var tr = $('<tr class="total_row"></tr>');
        tr.append('<td>Totals</td>');
        tr.append('<td>'+totals.total_cps+'</td>');
        tr.append('<td>'+totals.total_compositions+'</td>');
        tr.append('<td>'+totals.level1+'</td>');
        tr.append('<td>'+totals.level2+'</td>');
        tr.append('<td>'+totals.level3+'</td>');
        tr.append('<td>'+totals.pickups+'</td>');
        tr.append('<td>'+totals.num_pu_pip+'</td>');
        tr.append('<td>'+totals.impositions+'</td>');
        tr.append('<td>'+totals.imposed_proofs+'</td>');
        tbody.append(tr);

        $('#spinner').hide();
        <?php if($show_individual) echo "$('.project_row').css({'display': 'table-row'});"; ?>
        $('#summary').show();

        $("#summary").tablesorter({ sortList: [[0,0]] });
        $("#summary").stickyTableHeaders();
    }

    function parse_summary(data) {
        var tbody = $('#summary').find('tbody');

        $.each(data, function(project_id, project) {
            var tr = $('<tr class="project_row"></tr>');

            tr.append('<td>'+project.project_code+'</td>');
            tr.append('<td>'+project.total_cps+'</td>');
            totals.total_cps += parseInt(project.total_cps);
            tr.append('<td>'+project.total_compositions+'</td>');
            totals.total_compositions += parseInt(project.total_compositions);
            tr.append('<td>'+project.level1+'</td>');
            totals.level1 += parseInt(project.level1);
            tr.append('<td>'+project.level2+'</td>');
            totals.level2 += parseInt(project.level2);
            tr.append('<td>'+project.level3+'</td>');
            totals.level3 += parseInt(project.level3);
            tr.append('<td>'+project.pickups+'</td>');
            totals.pickups += parseInt(project.pickups);
            tr.append('<td>'+project.num_pu_pip+'</td>');
            totals.num_pu_pip += parseInt(project.num_pu_pip);
            tr.append('<td>'+project.impositions+'</td>');
            totals.impositions += parseInt(project.impositions);
            tr.append('<td>'+project.imposed_proofs+'</td>');
            totals.imposed_proofs += parseInt(project.imposed_proofs);

            tbody.append(tr);
        });
    }

    function load_summary(year, force_archive, summary_name) {
        $.ajax({
            type: "POST",
            url: "yearSummaryHelper.php",
            data: "year="+year+"&force_archive="+force_archive,
            dataType: "json",
            success: function(data) {
                notify_summary_complete(summary_name, data);
            }
        });
    }
</script>
 <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
 <script type="text/javascript" src="../script/jquery.stickytableheaders.js"></script>
<?php include('../includes/footer.php'); ?>