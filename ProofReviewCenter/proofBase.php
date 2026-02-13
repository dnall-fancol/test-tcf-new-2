<?php

if(empty($_REQUEST['id'])) {
	header('location: selectProofSet.php');
	exit;
}

require_once('../includes/config.inc.php');
require_once('../includes/class.ProofSets.php');
require_once('class.ProofDisplayHelper.php');
require_once('../includes/class.Users.php');

$proofSets = new ProofSets();
$usersT = new Users();

$proofSetId = mysql_real_escape_string($_REQUEST['id']);

if(isset($_REQUEST['unpublish_proof'])) {
	ProofDisplayHelper::unpublish_proof_set($proofSetId);
}

$res = mysql_query("SELECT ps.*, pst.name AS proof_set_type, psp.card_panel_side
                    FROM proof_sets ps
                    INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
                    LEFT JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                    WHERE ps.id='{$proofSetId}'
                    GROUP BY ps.id");
$proof = mysql_fetch_object($res);

$totalApprovedInSet = $proofSets->fetchTotalCPSApprovedInProof($proof->id);
$totalRejectedInSet = $proofSets->fetchTotalCPSRejectedInProof($proof->id);
$totalUndecidedInSet = $proofSets->fetchTotalCPSPendingInProof($proof->id);

if(is_object($proof)) {
	$proof_events = Array();

	if($proof->date_published != '0000-00-00 00:00:00') {
        if($proof->proof_set_type == 'imposed') {
            $ev_t = "Imposed proofset published";
        } else {
            $ev_t = "Proofset published";
        }

        $proof_events[] = Array('event' => $ev_t, 'time' => strtotime('-1 seconds', strtotime($proof->date_published)), 'username' => "");
    }

	if($proof->date_checked_out != '0000-00-00 00:00:00') {
        $res_u = mysql_query("select username from users where id='{$proof->checked_out_by}'");
        $row_u = mysql_fetch_assoc($res_u);

        $proof_events[] = Array('event' => 'Proofset checked out', 'time' => strtotime($proof->date_checked_out), 'username' => "{$row_u['username']}");
    }

	if($proof->date_checked_in != '0000-00-00 00:00:00') {
        $res_u = mysql_query("select username from users where id='{$proof->checked_in_by}'");
        $row_u = mysql_fetch_assoc($res_u);
        $proof_events[] = Array('event' => "Proofset returned", 'time' => strtotime($proof->date_checked_in), 'username' => "{$row_u['username']}");
    }

	$res_assignment = mysql_query("SELECT assigned_to, time_assigned, assigned_by FROM proof_assignment_log WHERE proof_set_id='{$proof->id}'");

	while($assignment = mysql_fetch_assoc($res_assignment)) {
		if(!empty($assignment['assigned_to'])) {
			$res = mysql_query("SELECT username FROM users WHERE id='{$assignment['assigned_to']}'");
			$u_hash = mysql_fetch_assoc($res);
			$to = $u_hash['username'];
		} else { $to = ''; }
		if(!empty($assignment['assigned_by'])) {
			$res = mysql_query("SELECT username FROM users WHERE id='{$assignment['assigned_by']}'");
			$u_hash = mysql_fetch_assoc($res);
			$by = $u_hash['username'];
		} else { $by = ''; }

		$proof_events[] = Array('event' => "Assignment Changed to " . ucwords($to) . " by " . ucwords($by),
                                                            'time' => strtotime($assignment['time_assigned']),
                                                            'username' => ucwords($by));
	}

    if($proof->proof_set_type == 'imposed') {
        $resShipped = mysql_query("SELECT ps.*
            FROM proof_sets ps
            INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
            WHERE
                ps.imposition_id={$proof->imposition_id}
                AND ps.imposition_shipped = 1
                AND psp.card_panel_side = '{$proof->card_panel_side}'
            GROUP BY ps.id");
        while($rowShipped = mysql_fetch_object($resShipped)) {
            $userShipped = $usersT->fetchById($rowShipped->imposition_shipped_by);
            $proof_events[] = array(
                'event' => "Imposition Shipped from {$rowShipped->file_name}",
                'time' => strtotime($rowShipped->imposition_shipped_date),
                'username' => $userShipped->username);
        }
    }

    usort($proof_events, function($a, $b) {
        return $a['time'] - $b['time'];
    });

} else { header("Location: selectProofSet.php"); exit(); }

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>Proof Review Center</title>
<link href="../css/styles.css" rel="stylesheet" media="all" type="text/css" />
<link href="css/proof_review_center.css" rel="stylesheet" media="all" type="text/css" />
<link href="css/attention_box.css" media="screen" rel="stylesheet" />
<script src="js/jquery-1.4.2.min.js"></script>
<script src="js/jquery-ui-1.8.1.custom.min.js"></script>
<style type="text/css">
    h2 { font-size: 13.5px; }
	h5 { margin-top: 5px; font-weight: 300; text-transform: none; font-size: 13px; }
</style>
<script type="text/javascript">

</script>
</head>
<body>
<!-- START CONTAINER -->
 <div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <!-- START CONTENT -->
    <div id="content">
    <div id="proof_top_info">

            <h2 style="font-family: Verdana; display: inline; font-size: 12px; text-transform: none;">
				Proofset: <?php echo $proof->id; ?> &nbsp; &raquo; &nbsp; <?php echo $proof->file_name; ?>
			</h2>

            <div style="float: right;">
                <b> Approved: </b> <?php echo $totalApprovedInSet; ?>
                <b style="margin-left: 10px;"> Rejected: </b> <?php echo $totalRejectedInSet; ?>
                <b style="margin-left: 10px;"> Undecided: </b> <?php echo $totalUndecidedInSet; ?>
            </div>
    </div>

		<?php

		echo "<h5 style=\"margin-bottom: 3px;\">Proof Events</h5>";
        echo "<table style=\"width: 750px\">
				<thead>
					<tr>
						<th width=\"140\">Date</th>
						<th width=\"100\">User</th>
						<th>Event</th>
					</tr>
				</thead>
				<tbody>";

        foreach($proof_events as $event_date => $event) {
            echo "<tr>
				  	<td>" . date("m-d-Y @ g:i A", $event['time']) . "</td>
                    <td>{$event['username']}</td>";
			  echo "<td>{$event['event']}</td>";
			echo "</tr>";
        }

        echo "</tbody></table>";
		?>
    </div>
</div>
<?php include('../includes/footer.php'); ?>