<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.ProofSetPageAnnotations.php');
require_once('DashMiscInfo.php');
require_once('class.DashboardPageHistory.php');

if(isset($_REQUEST['cardId']))
    $cardId = mysql_real_escape_string($_REQUEST['cardId']);
else
    exit();

$cardsTable = new Cards();
$card = $cardsTable->fetchById($cardId);

$cardHeading = $card['topps_card_id'];

$back_card_id = null;
$next_card_id = null;

$panelCode = $_REQUEST['panelCode'];
$cardHeading .= "-$panelCode";

$panelSide = $_REQUEST['panelSide'];
$cardHeading .= "-$panelSide";

$usersClass = new Users();

$dashPageHistory = new DashboardPageHistory($card, $panelCode, $panelSide);

$all_cards_arr = Array();
$all_rel_card_array = Array();
$cards = mysql_query("SELECT card_object FROM subset_status_summary_panel_side WHERE subset_id='{$card['subset_id']}'");
while($cardRow = mysql_fetch_assoc($cards)) {
    $card_ = json_decode($cardRow['card_object'], true);
    if($card_['active'] == 0) { continue; }
    if(in_array($card_['topps_card_id'], $all_cards_arr)) { continue; }
    $all_cards_arr[] = $card_['topps_card_id'];
    $all_rel_card_array[$card_['topps_card_id']] = $card_['cardId'];
}
natsort($all_cards_arr);
$card_pos = array_search($card['topps_card_id'], $all_cards_arr);

if(array_key_exists($card_pos - 1, $all_cards_arr) && array_key_exists($all_cards_arr[$card_pos - 1], $all_rel_card_array)) {
    $back_card_id = $all_rel_card_array[$all_cards_arr[$card_pos - 1]];
}

if(array_key_exists($card_pos + 1, $all_cards_arr) && array_key_exists($all_cards_arr[$card_pos + 1], $all_rel_card_array)) {
    $next_card_id = $all_rel_card_array[$all_cards_arr[$card_pos + 1]];
}

$p_ = mysql_query("SELECT p.code
                   FROM projects p
                   INNER JOIN components co ON p.id = co.project_id
                   INNER JOIN subsets su ON su.component_id = co.id
                   INNER JOIN cards ca ON su.id = ca.subset_id
                   WHERE ca.id='{$cardId}'");
$p_r = mysql_fetch_assoc($p_);
$project_code = $p_r['code'];

$annotationsTable = new ProofSetPageAnnotations();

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
		<title>Topps Card Factory :: Dashboard</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <link href="../ProofReviewCenter/css/tooltip.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.4.custom.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/dash_page_history_common.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">

        </style>
	</head>
<body>

<!-- START CONTAINER -->
 <div id="contatiner">

<?php include('../includes/header.php'); ?>

<?php include('../includes/menu.php'); ?>

<!-- START CONTENT -->
    <div id="content">

        <!-- START MAIN CONTEMT -->
        <div id="main_content" class="fullwidth">

            <h4 style="margin-bottom: 5px !important; display: block;">Card History: <?php echo $cardHeading; ?><span style="float: right; margin-top: -7px;"><a style="margin-right: 10px;" class="back" title="Messaging Center" href="../Messaging/message_send.php?subsetId=<?php echo $card['subset_id']; ?>"><img style="width: 22px;" title="Messaging Center" src="../images/messages_center.png"/></a><a class="back" href="DashSubsetDetails.php?subsetId=<?php echo $card['subset_id']; ?>">Back</a></span></h4>

            <div id="DashFilters">

                <?php

                if(count($dashPageHistory->proofSetsForCardInfo) == 0)
                { ?>
                    <div class="next_filters">
                        <?php if($back_card_id) { ?>
                            <div class="go_back">
                                <a href="DashPageHistory.php?cardId=<?php echo $back_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=BK">Previous Back</a>
                                    <br/>
                                <a href="DashPageHistory.php?cardId=<?php echo $back_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=FR">Previous Front</a>
                            </div>
                        <?php } ?>
                        <?php if($next_card_id) { ?>
                            <div class="go_front">
                                <a href="DashPageHistory.php?cardId=<?php echo $next_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=BK">Next Back</a>
                                    <br/>
                                <a href="DashPageHistory.php?cardId=<?php echo $next_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=FR">Next Front</a>
                            </div>
                        <?php } ?>
                    </div>
                <?php
                    echo "<div style='clear: both; display: block;'>No proof history found for this card.</div>";
                }
                else
                {
                    foreach($dashPageHistory->proofSetsForCardInfo as $historyKey => $historyVal)
                    {
                        $splitIndex = explode('_', $historyKey);
                        $toppsCardId = $splitIndex[0];
                        $toppsCardPanel = $splitIndex[1];
                        $toppsCardPanelSide = $splitIndex[2];

                        if($toppsCardPanelSide == 'F')
                            $toppsCardPanelSide = 'FR';
                        else if($toppsCardPanelSide == 'B')
                            $toppsCardPanelSide = 'BK';

                        echo "<span><label>Topps Card ID:</label>{$toppsCardId} {$toppsCardPanel}-{$toppsCardPanelSide}</span><span style='float: right'> <label>Current Production Status:</label> {$historyVal['productionStatus']}</span>";


                ?>

                        <div class="next_filters">
                            <?php if($back_card_id) { ?>
                                <div class="go_back">
                                    <a href="DashPageHistory.php?cardId=<?php echo $back_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=BK">Previous Back</a>
                                        <br/>
                                    <a href="DashPageHistory.php?cardId=<?php echo $back_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=FR">Previous Front</a>
                                </div>
                            <?php } ?>
                            <?php if($next_card_id) { ?>
                                <div class="go_front">
                                    <a href="DashPageHistory.php?cardId=<?php echo $next_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=BK">Next Back</a>
                                        <br/>
                                    <a href="DashPageHistory.php?cardId=<?php echo $next_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=FR">Next Front</a>
                                </div>
                            <?php } ?>
                        </div>
                <?php

                        echo "<h5 style='clear: both;'>Proof Set Statuses</h5>";
                        echo "<table id='pageHistoryTable_{$historyKey}' style=\"width: 750px\">
								<thead>
									<tr>
										<th width=\"80\">Date Published</th>
										<th width=\"30\">CPS <br/> Version</th>
										<th>Proof Name</th>
										<th width=\"85\">Proof Status</th>
										<th width=\"60\">Returned Status</th>
										<th>Returned By</th>
									</tr>
								</thead>
								<tbody>";

                        foreach($historyVal['proofInfo'] as $IndexproofInfoArr => $proofInfoArr)
                        {
                            echo "<tr>
									<td>{$proofInfoArr['datePublished']}</td>
									<td>{$proofInfoArr['cps_version']}</td>
									<td>{$proofInfoArr['proofSetName']}</td>
									<td>{$proofInfoArr['proofStatus']}</td>
									<td>{$proofInfoArr['approvalStatus']}</td>";

                            echo "<td>{$proofInfoArr['returnedBy']}</td>";
                            echo "</tr>";

                        }
                        echo "</tbody></table>";
                    }
                }

                if($dashPageHistory->cps->has_open_annotations) {
                    echo "<h5 style='clear: both;'>Open Annotations</h5>";
                    echo "<ol>";
                    foreach($dashPageHistory->cps->annotations as $annotation) {
                        if($annotation->status == 'open') {
                            echo "<li>{$annotation->annotation_with_details}</li>";
                        }
                    }
                    echo "</ol>";
                }

                if(count($dashPageHistory->unpublished_proofs) > 0) {
                ?>
                <?php
                        echo "<h5 style='clear: both;'>Unpublished proofsets</h5>";
                        echo "<table style=\"width: 750px\">
								<thead>
									<tr>
										<th width=\"80\">Date Unpublished</th>
										<th width=\"30\">Proof Name</th>
										<th>Note</th>
										<th>User</th>
									</tr>
								</thead>
								<tbody>";

                        foreach($dashPageHistory->unpublished_proofs as $historyKey => $historyVal) {
                            echo "<tr>
									<td>{$historyVal['date']}</td>
									<td>{$historyVal['file_name']}</td>
									<td>{$historyVal['proof_set_log']}</td>
									<td>{$historyVal['username']}</td>";
							echo "</tr>";

                        }
                        echo "</tbody></table>";
                }

				if(count($dashPageHistory->textRes) > 0)
                {
     				echo "<h5>Text Received</h5>";
                    echo "<table id='pageHistoryTableLog_text' style=\"width: 750px !important; max-width: 750px !important; overflow: auto;\">
							<thead>
								<tr>
									<th>Type</th>
									<th>Value</th>
									<th>Format</th>
									<th>Note</th>
									<th width=\"65\">Date</th>
								</tr></thead><tbody>";

                    foreach($dashPageHistory->textRes as $textRow)
                    {
                        	echo "<tr>";
                            	echo "<td>{$textRow['name']}</td>";
								echo wordwrap("<td>" . htmlspecialchars($textRow['variable_value']) . "</td>", 100, "<br />\n", true);

                                if($textRow['text_not_setup']) {
                                    echo "<td>Not setup - data repo</td>";
                                } else {
                                    echo "<td>{$textRow['data_format']}</td>";
                                }

								if(strpos($textRow['note'], 'import') === false)
									echo "<td>{$textRow['note']}</td>";
								else
									echo "<td></td>";

								echo "<td>" . date("m-d-Y", strtotime($textRow['dt_updated'])) . "</td>";

                            echo "</tr>";
                    }

                    echo "</tbody></table>";
                }

				if(count($dashPageHistory->cardImageArr) > 0)
                {
     				echo "<h5>Images Summary</h5>";
                    echo "<table id='pageHistoryTableLog_images' style=\"width: 750px\">
							<thead>
								<tr>
									<th width=\"40\">Position</th>
									<th width=\"40\">Subject</th>
									<th>Status</th>
									<th>Date Received</th>
									<th>Cropster Status</th>
								</tr></thead><tbody>";

                    foreach($dashPageHistory->cardImageArr as $imageKey => $imageVal)
                    {
                        	echo "<tr>";
                            	echo "<td>{$imageVal['position']}</td>";
                                echo "<td>{$imageVal['subject']}</td>";
								echo "<td>{$imageVal['status']}</td>";
                                echo "<td>{$imageVal['date_received']}</td>";
								echo "<td>{$imageVal['cropster']}</td>";
                            echo "</tr>";
                    }

                    echo "</tbody></table>";
                }

                ?>

                <?php
                if (count($dashPageHistory->CPSDatesLog) > 0) {
                    echo "<h5>Detailed Event Summary</h5>";
                    echo "<table id='pageHistoryTableLog_events' style=\"width: 750px\">
								<thead>
									<tr>
										<th width=\"50\">Date</th>
										<th width=\"165\">Event Type</th>
										<th>Value</th>
										<th width=\"80\">User</th>
									</tr></thead><tbody>";

                    foreach ($dashPageHistory->CPSDatesLog as $logKey => $logVal) {
                        $dateOfAction = date("m/d/y", strtotime($logKey));
                        if ($dateOfAction == '12/31/69') continue;
                        echo "<tr>";
                        echo "<td>{$dateOfAction}</td>";

                        if ($dashPageHistory->CPSDatesLog[$logKey]['type'] == 'Proof Status Change')
                            echo "<td><a target='_blank' title=\"View Annotations\" href='../ProofReviewCenter/getProofSetAnnotations.php?id={$dashPageHistory->CPSDatesLog[$logKey]['proofId']}'>{$dashPageHistory->CPSDatesLog[$logKey]['type']}</a></td>";
                        else
                            echo "<td>{$dashPageHistory->CPSDatesLog[$logKey]['type']}</td>";

                        echo isset($dashPageHistory->CPSDatesLog[$logKey]['value']) ? "<td>{$dashPageHistory->CPSDatesLog[$logKey]['value']}</td>" : '<td></td>';

                        if (isset($dashPageHistory->CPSDatesLog[$logKey]['user']) && !empty($dashPageHistory->CPSDatesLog[$logKey]['user'])) {
                            $user_id = intval($dashPageHistory->CPSDatesLog[$logKey]['user']);

                            if (!empty($user_id)) {
                                $eventUser = $usersClass->fetchById($user_id, true);

                                if ($eventUser && (int)$eventUser->id !== 1) {
                                    echo "<td>" . $eventUser->getFirstInitialLastName() . "</td>";
                                } else {
                                    echo "<td></td>";
                                }
                            } else {
                                $eventUser = $usersClass->fetchByUserName($dashPageHistory->CPSDatesLog[$logKey]['user'], true);

                                if ($eventUser) {
                                    if ((int)$eventUser->id !== 1) {
                                        echo "<td>" . $eventUser->getFirstInitialLastName() . "</td>";
                                    } else {
                                        echo "<td></td>";
                                    }
                                } else {
                                    $eventUser = $usersClass->fetchByEmail($dashPageHistory->CPSDatesLog[$logKey]['user']);

                                    if ($eventUser) {
                                        if ((int)$eventUser->id !== 1) {
                                            echo "<td>" . $eventUser->getFirstInitialLastName() . "</td>";
                                        } else {
                                            echo "<td></td>";
                                        }
                                    } else {
                                        echo "<td>" . $dashPageHistory->CPSDatesLog[$logKey]['user'] . "</td>";
                                    }
                                }
                            }
                        } else {
                            echo '<td></td>';
                        }

                        echo "</tr>";
                    }

                    echo "</tbody></table>";
                }
                ?>
         		<?php

                    if(count($dashPageHistory->subjectsArr) > 0)
                    {
	     				echo "<h5>Subject List</h5>";
						echo "<div id='sl_wrapper'>";
                        echo "<table id='pageHistoryTableLog_subjectlist' style=\"width: 750px !important;\">
								<thead>
									<tr>
									    <th width=\"50\">Panel</th>
										<th width=\"50\">Subject #</th>
										<th width=\"50\">Plate #</th>
										<th width=\"50\">First Name</th>
										<th width=\"50\">Last Name</th>
										<th width=\"50\">Subset</th>
										<th width=\"50\">Card #</th>
										<th width=\"50\">Team</th>
										<th width=\"50\">Position</th>
										<th width=\"50\">Card Title</th>
										<th width=\"50\">Form</th>
										<th width=\"50\">Orientation</th>
										<th width=\"50\">Board</th>
										<th width=\"50\">Inactive</th>
										<th width=\"50\">Legal</th>
										<th width=\"50\">PU Img FR</th>
										<th width=\"50\">PU Img BK</th>
										<th width=\"50\">PU Var FR</th>
										<th width=\"50\">PU Var BK</th>
										<th width=\"50\">PU Card FR</th>
										<th width=\"50\">PU Card BK</th>
										<th width=\"50\">RexVar1</th>
										<th width=\"50\">RexVar2</th>
										<th width=\"50\">RexVar3</th>
										<th width=\"50\">RexVar4</th>
										<th width=\"50\">RexVar5</th>
										<th width=\"50\">RexVar6</th>
										<th width=\"50\">RexVar7</th>
										<th width=\"50\">RexVar8</th>
										<th width=\"50\">RexVar9</th>
										<th width=\"50\">RexVar10</th>
										<th width=\"50\">Alternate</th>
										<th width=\"50\">Exclude Chk</th>
										<th width=\"50\">Do Not Compose</th>
										<th width=\"50\">Total Card Quantity</th>
										<th width=\"50\">Sell Sheet Image</th>
										<th width=\"50\">Box Image</th>
										<th width=\"50\">Prospect</th>
										<th width=\"50\">Multi-Signer</th>
										<th width=\"50\">Sell Sheet</th>
										<th width=\"50\">Inscription</th>
									</tr></thead><tbody>";

                        foreach($dashPageHistory->subjectsArr as $subjectKey => $subjectVal)
                        {
                            echo "<tr>";
                                echo "<td>{$_REQUEST['panelCode']}</td>";
                            	echo "<td>{$subjectVal['subject_number']}</td>";
								echo "<td>{$subjectVal['plate_number']}</td>";
								echo "<td>{$subjectVal['first_name']}</td>";
								echo "<td>{$subjectVal['last_name']}</td>";
                                echo "<td>{$subjectVal['subset_name']}</td>";
								echo "<td>{$subjectVal['card_number']}</td>";
								echo "<td>{$subjectVal['team']}</td>";
								echo "<td>{$subjectVal['position']}</td>";
								echo "<td>{$subjectVal['card_title']}</td>";
								echo "<td>{$subjectVal['form']}</td>";
								echo "<td>{$subjectVal['orientation']}</td>";
								echo "<td>{$subjectVal['board']}</td>";
								echo "<td>{$subjectVal['inactive']}</td>";
								echo "<td>{$subjectVal['legal']}</td>";
								echo "<td>{$subjectVal['pickup_image_front']}</td>";
								echo "<td>{$subjectVal['pickup_image_back']}</td>";
								echo "<td>{$subjectVal['pickup_variable_front']}</td>";
								echo "<td>{$subjectVal['pickup_variable_back']}</td>";
								echo "<td>{$subjectVal['pickup_card_front']}</td>";
								echo "<td>{$subjectVal['pickup_card_back']}</td>";
								echo "<td>{$subjectVal['rex_var_1']}</td>";
								echo "<td>{$subjectVal['rex_var_2']}</td>";
								echo "<td>{$subjectVal['rex_var_3']}</td>";
								echo "<td>{$subjectVal['rex_var_4']}</td>";
								echo "<td>{$subjectVal['rex_var_5']}</td>";
								echo "<td>{$subjectVal['rex_var_6']}</td>";
								echo "<td>{$subjectVal['rex_var_7']}</td>";
								echo "<td>{$subjectVal['rex_var_8']}</td>";
								echo "<td>{$subjectVal['rex_var_9']}</td>";
								echo "<td>{$subjectVal['rex_var_10']}</td>";
                                echo "<td>{$subjectVal['alternate']}</td>";
                                echo "<td>{$subjectVal['exclude_from_checklist']}</td>";
                                echo "<td>{$subjectVal['do_not_compose']}</td>";
                                echo "<td>{$subjectVal['total_card_quantity']}</td>";
                                echo "<td>{$subjectVal['sell_sheet_image']}</td>";
                                echo "<td>{$subjectVal['box_image']}</td>";
                                echo "<td>";
                                echo ($subjectVal['prospect']) ? 'X' : '';
                                echo "</td>";
                                echo "<td>";
                                echo ($subjectVal['multi_signer']) ? 'X' : '';
                                echo "</td>";
                                echo "<td>";
                                echo ($subjectVal['sell_sheet']) ? 'X' : '';
                                echo "</td>";
                                echo "<td>{$subjectVal['inscription']}</td>";
                            echo "</tr>";
                        }

                        echo "</tbody></table>";
						echo "</div>";
                    }

                ?>

                <div class="next_filters">
                    <?php if($back_card_id) { ?>
                        <div class="go_back">
                            <a href="DashPageHistory.php?cardId=<?php echo $back_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=BK">Previous Back</a>
                                <br/>
                            <a href="DashPageHistory.php?cardId=<?php echo $back_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=FR">Previous Front</a>
                        </div>
                    <?php } ?>
                    <?php if($next_card_id) { ?>
                        <div class="go_front">
                            <a href="DashPageHistory.php?cardId=<?php echo $next_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=BK">Next Back</a>
                                <br/>
                            <a href="DashPageHistory.php?cardId=<?php echo $next_card_id; ?>&panelCode=<?php echo $panelCode; ?>&panelSide=FR">Next Front</a>
                        </div>
                    <?php } ?>
                </div>
            </div>

			<!--
			#
			# RIGHT COLUMN IMAGES / FRAMES DISPLAY
			#
			-->

			<div id="DashRight">

				<?php
                    if(!empty($dashPageHistory->licensor_images)) { echo "<h5>Card Preview</h5>"; }
                    $licPanelDisp = ($panelCode === 'A') ? '' : $panelCode;
					foreach($dashPageHistory->licensor_images as $imageLocation)
					{
                        echo "<a class='view_licensor' href=\"../Dashboard/ShowLicensor.php?name={$project_code}_{$card['topps_card_id']}{$licPanelDisp}_{$panelSide}\"><img width=\"140\" src=\"{$imageLocation}\"/></a>";
					}

					if(!empty($dashPageHistory->imagesArr)) { echo "<h5>Images</h5>"; }
					foreach($dashPageHistory->imagesArr as $imageLocation)
					{
						echo "<a class=\"grouped_elements\" title='{$imageLocation['disp']}' rel=\"group1\" href=\"{$imageLocation['loc']}\"><img width=\"140\" src=\"{$imageLocation['loc']}\"/></a><br/>{$imageLocation['disp']}";
					}

					if(!empty($dashPageHistory->framesArr)) { echo "<h5>Frames</h5>"; }
					foreach($dashPageHistory->framesArr as $frameType => $frameLocation)
					{
						echo "<a class=\"grouped_elements\" rel=\"group1\" href=\"{$frameLocation}\"><img width=\"140\" src=\"{$frameLocation}\"/></a>";
					}
				?>

			</div>
        </div>
</div>
<script type="text/javascript">
    $(document).ready(function(){

       if($("#pageHistoryTableLog_events tbody").children().size() == 0) {
            $("#pageHistoryTableLog_events").after("No events listed for this card.");
       }

        $("a.grouped_elements").fancybox({'type' : 'image'});
        $("#pageHistoryTableLog_events").tablesorter({ sortList: [[0,1]]  });
	});
</script>
<script src="../script/view_licensor_popup.js"></script>
<?php include('../includes/footer.php'); ?>