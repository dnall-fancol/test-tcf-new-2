<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.Common.php');
require_once('../includes/class.Users.php');

$usersClass = new Users();

$common = new Common($_REQUEST['project_id'], $_REQUEST['topps_card_id'],
    $_REQUEST['card_panel_code'], $_REQUEST['card_panel_side']);

$common->get_proof_sets();
$common->get_proof_set_pages();

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
		<title>Topps Card Factory :: Dashboard</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/dash_page_history_common.css"/>
        <style type="text/css">

        </style>    
	</head>
<body>

 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth"> 
    
            <h4 style="margin-bottom: 5px !important; display: block;">
                Card History: <?php echo "{$common->topps_card_id}-{$common->card_panel_code}-{$common->side_str}"; ?>
                <span style="float: right; margin-top: -7px;">
                    <a style="margin-right: 10px;" class="back" title="Messaging Center"
                       href="../Messaging/message_send.php?subsetId=<?php echo $common->rdm_file_status['subset_id']; ?>">
                    <img style="width: 22px;" title="Messaging Center" src="../images/messages_center.png"/></a>
                    <a class="back" href="DashSubsetDetails.php?subsetId=<?php echo $common->rdm_file_status['subset_id']; ?>">Back</a>
                </span>
            </h4>

            <div id="DashFilters">
            
                <?php

                function get_returned_status($status) {
                    if($status == 'A')
                        return 'Approved';
                    else if($status == 'R')
                        return 'Rejected';
                    else if($status == 'P')
                        return 'Out for proof';
                    else
                        return 'Never Proofed';
                }

                if(count($common->proof_set_pages)) {
                    $latest_psp = end($common->proof_set_pages);
                    $last_psp_status = get_returned_status($latest_psp['status']);
                    reset($common->proof_set_pages);
                } else {
                    $last_psp_status = 'Never Proofed';
                }

                echo "<span style='float: right'> <label>Current Production Status:</label> {$last_psp_status}</span>";

                if(!count($common->proofs)) {
                    echo "<div style='clear: both; display: block;'>No proof history found for this card.</div>";
                } else {
                    echo "<h5 style='clear: both;'>Proof Set Statuses</h5>";
                    echo "<table style=\"width: 750px\">
                            <thead>
                                <tr>
                                    <th width=\"80\">Date Published</th>
                                    <th>CPS Version</th>
                                    <th>Proof Name</th>
                                    <th width=\"85\">Proof Status</th>
                                    <th>CPS Return Status</th>
                                    <th>Returned By</th>
                                </tr>
                            </thead>
                            <tbody>";

                    foreach($common->proofs_history as $proof) {
                        $date_published = date("m/d/Y", strtotime($proof['date_published']));
                        $returned_user = $usersClass->fetchById($proof['checked_in_by']);
                        $returned_user_str = ($returned_user) ? $returned_user['username'] : '';
                        $returned_status = ($proof['date_checked_in'] != '0000-00-00 00:00:00') ? 'Returned' : 'Not returned';
                        $psp_status = get_returned_status($proof['psp_status']);

                        echo "<tr>
                                <td>{$date_published}</td>
                                <td>{$proof['psp_version']}</td>
                                <td>{$proof['file_name']}</td>
                                <td>{$returned_status}</td>
                                <td>{$psp_status}</td>
                                <td>{$returned_user_str}</td>";
                        echo "</tr>";
                    }

                    echo "</tbody></table>";
                }
                
                if(count($common->proof_set_pages)) {
                    echo "<h5>Detailed Event Summary</h5>";
                    echo "<table id='pageHistoryTableLog_events' style=\"width: 750px\">
                            <thead>
                                <tr>
                                    <th width=\"120\">Date</th>
                                    <th width=\"165\">Event Type</th>
                                    <th>Value</th>
                                    <th width=\"80\">User</th>
                                </tr></thead><tbody>";

                    function show_row_event($date, $type, $val, $user) {
                        echo "<tr>";
                            echo "<td>{$date}</td>";
                            echo "<td>{$type}</td>";
                            echo "<td>{$val}</td>";
                            echo "<td>{$user}</td>";
                        echo "</tr>";
                    }

                    function get_date_str_from_time($time) {
                        return date("m/d/Y", strtotime($time));
                    }

                    foreach($common->proof_set_pages as $proof_set_page) {
                        $proof = $common->find_proof_set($proof_set_page['proof_set_id']);
                        show_row_event(get_date_str_from_time($proof->date_published), 'Proof published', '', '');
                        show_row_event(get_date_str_from_time($proof->date_checked_out), 'Proof checked out', '', '');

                        $res = mysql_query("SELECT * FROM proof_set_page_annotations
                                            WHERE proof_set_page_id={$proof_set_page['id']}");

                        while($row = mysql_fetch_assoc($res)) {
                            $user_ = $usersClass->fetchById($row['updated_by']);
                            $user_str_ = ($user_) ? $user_->username : '';

                            show_row_event(get_date_str_from_time($row['dt_added']), 'Annotation added', $row['annotation'], $user_str_);
                        }

                        show_row_event(get_date_str_from_time($proof->date_checked_in), 'Proof returned', '', '');
                    }

                    echo "</tbody></table>";
                }
            ?>
            </div>

			<!--
			#
			# RIGHT COLUMN IMAGES / FRAMES DISPLAY
			#
			-->

			<div id="DashRight">
				

				
			</div>
        </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        if($("#pageHistoryTableLog_events tbody").children().size() == 0)
            $("#pageHistoryTableLog_events").after("No events listed for this card.");

        var new_order = [];

        $('#pageHistoryTableLog_events tbody').find('tr').each(function() {
            new_order.unshift(this);
        });

        $('#pageHistoryTableLog_events tbody').empty();

        $.each(new_order, function() {
            $('#pageHistoryTableLog_events tbody').append(this);
        });
	});
</script>
<?php include('../includes/footer.php'); ?>