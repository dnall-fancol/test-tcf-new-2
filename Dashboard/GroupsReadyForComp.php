<?php
ini_set("max_execution_time", 0);
set_time_limit(0);
ini_set("memory_limit", "3G");

$time = microtime(true);

require_once('../login/loginChecker.php');
require_once('../Scheduling/class.ScheduleQueries.php');
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF :: Groups Ready For Comp</title>
            <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
            <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
            <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
            <style type="text/css">
                #proof_groups_ready_for_composition_table thead tr th,
                #proof_groups_ready_for_composition_table tbody tr td {
                    padding: 2px 7px !important;
                    font-size: 11px;
                }
                a { color: #067EBD; text-decoration: none; }
                a:hover { text-decoration: underline; }
                .frame_status_led { width: 20px; }
            </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Proof Groups Ready For Composition</h5>

        <table id="proof_groups_ready_for_composition_table">
        	<thead>
        		<tr>
        			<th>Project</th>
        			<th>Coordinator</th>
        			<th>Group</th>
                    <th>PU Images</th>
                    <th>Cropping</th>
        		</tr>
        	</thead>
        	<tbody>
        		<?php $r1_sched_query = new QueryR1PostedIncompletePreviousCompleteForDisplay(); ?>
        	</tbody>
        </table>

        <?php echo "<div id='time_elapsed'>Load time: ".round((microtime(true) - $time))."s</div>"; ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        $("#proof_groups_ready_for_composition_table").tablesorter({
            sortList: [[0,0], [1,0], [2,0]]
        });
    });
</script>
<?php include('../includes/footer.php'); ?>