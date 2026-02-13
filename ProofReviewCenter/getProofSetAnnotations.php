<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ProofSets.php');
require_once('../Messaging/class.userPreferences.php');
require_once('class.CardPanelSide.php');

if (empty($_REQUEST['id']) || !isset($_REQUEST['id'])) {
	header('location: selectProofSet.php');
	exit;
}
    $userID = $_SESSION['Login']['UserID'];
    $userRes = mysql_query("SELECT company FROM users WHERE id='{$userID}'");
    $userRow = mysql_fetch_assoc($userRes);
    if(stripos($userRow['company'], 'Rex') === false)
        $toppsUser = true;
    else
        $toppsUser = false;

    $proof_set_robot_children = array();
    $proofSets = new ProofSets();
    $proofSetId = (int)$_REQUEST['id'];
    $proofSetO = $proofSets->fetchById($proofSetId);

    $res = mysql_query("SELECT ps.*, pst.name AS proof_set_type, u.username AS checked_in_by_username
                        FROM proof_sets ps
                        INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                        LEFT JOIN users u ON ps.checked_in_by = u.id
                        WHERE ps.id={$proofSetId}");
    $obj = mysql_fetch_object($res);

    $totalApprovedInSet = $proofSets->fetchTotalCPSApprovedInProof($proofSetId);
    $totalRejectedInSet = $proofSets->fetchTotalCPSRejectedInProof($proofSetId);
    $totalInSet = $proofSets->fetchTotalCPSInProof($proofSetId);

    if(is_object($obj)) {

        $filename = $obj->file_name;
        $fileNameArr = explode("_", $obj->file_name);
        $projectCode = $fileNameArr[0];

        if($obj->proof_set_type == 'imposed' || $obj->proof_set_type == 'scatter') {
            $is_imposition_ps = true;
        } else {
            $is_imposition_ps = false;
        }

        if($obj->proof_set_type == 'scatter') {
            $is_scatter_ps = true;
        } else {
            $is_scatter_ps = false;
        }

        $is_approval_override = false;

        if($obj->licensor_num != '0') {
            $is_licensor = true;
            if(stripos($obj->file_name, 'approvaloverride') !== false) {
                $is_approval_override = true;
            }
        } else {
            $is_licensor = false;
        }

        $is_common = $proofSets->check_if_common($proofSetId); // todo: HACK for is common

        $round_num = $obj->version;

        foreach($fileNameArr as $fKey => $fVal) {
            if($fVal == 'BK' || $fVal == 'FR') {
                $fileSide = $fVal;
            } else {
                $sideBK = 'BK';
                $sideFR = 'FR';
                $pos = strpos($filename, $sideBK);
                $pos2 = strpos($filename, $sideFR);
                if ($pos === false && $pos2 === false)
                    $fileSide = 'Test';
                else if ($pos !== false)
                    $fileSide = $sideBK;
                else if ($pos2 !== false)
                    $fileSide = $sideFR;
            }
        }

        if(strlen($projectCode) != 6) $projectCode = 'Test';
    } else {
        echo "<script>window.location = 'selectProofSet.php';</script>";
        exit;
    }

    $topps_cards_in_proof = Array();
	$found_related = false;
    $card_panel_ids_in_proof = Array();
    $page_ids_in_proof = Array();
	$relSubsFirst = mysql_query("SELECT
									ca.subset_id,
									psp.card_panel_side,
									psp.card_panel_code,
									psp.proof_set_id,
									psp.topps_card_id,
									s.proof_by_board,
									cp.board,
									p.id AS project_id,
									p.code AS project_code,
									s.name AS subset_name,
									c.id AS component_id,
									psp.id AS proof_set_page_id,
									cp.id AS card_panel_id
								FROM proof_set_pages psp
								INNER JOIN projects p ON psp.project_code = p.code
								INNER JOIN components c ON p.id = c.project_id
								INNER JOIN subsets s ON c.id = s.component_id
								INNER JOIN cards ca ON s.id = ca.subset_id
											        AND ca.topps_card_id = psp.topps_card_id
								INNER JOIN card_panels cp ON ca.id = cp.card_id
								WHERE
									psp.proof_set_id='{$obj->id}'
									AND psp.is_blank='0'
									AND ca.active='1'");
	$i = 0;
    $proofing_by = 'Subset';
    $proofing_by_spec = '';
    $proofing_by_spec_ = '';
    $proofs_project_id = 0;
    $proofs_component_id = 0;
	while ($cinp = mysql_fetch_assoc($relSubsFirst)) {
		$topps_cards_in_proof[] = $cinp['topps_card_id'];
        $page_ids_in_proof[] = $cinp['proof_set_page_id'];
        $card_panel_ids_in_proof[] = array('card_panel_id'=>$cinp['card_panel_id'], 'card_panel_side'=>$cinp['card_panel_side']);
		if($i == 0) {
			$first_card = $cinp;
			if(empty($cinp['proof_by_board'])) {
				$proof_by_board = false;
                $proofing_by_spec = $cinp['subset_name'];
                $proofing_by_spec_ = $cinp['subset_id'];
			} else {
				$proof_by_board = true;
                $proofing_by = 'Board';
                $proofing_by_spec = $cinp['board'];
                $proofing_by_spec_ = $cinp['board'];
			}
            $proofs_project_id = $cinp['project_id'];
            $proofs_project_code = $cinp['project_code'];
            $proofs_side_ = $cinp['card_panel_side'];
            $proofs_code_ = $cinp['card_panel_code'];
            $proofs_component_id = $cinp['component_id'];
		}
		$found_related = true;
		$i++;
	}

    $proofing_by_lower = strtolower($proofing_by);

	$userPrefs = new MessagingUserPreferences($userID);

    if($is_approval_override || $is_imposition_ps || $is_licensor || $is_common) { // todo: HACK for is common
        $show_not_in_proof = false;
    } else {
        $show_not_in_proof = $userPrefs->show_not_in_proof;
    }

    $robot_links = array();
    if(!$is_common && !$is_imposition_ps) { // todo: HACK for is common
        //$robot_main_parent = $proofSets->get_robot_main_parent($proofs_project_code, $proofs_code_, $proofs_side_, $proofing_by, $proofing_by_spec_, $round_num);

        $proof_set_robot_children_ = $proofSets->get_robot_children($proofs_project_code, $proofs_code_, $proofs_side_, $proofing_by, $proofing_by_spec_, $round_num);
        $proof_set_robot_children = $proof_set_robot_children_['robots'];
        $cps_in_robots = $proof_set_robot_children_['cps_in_robots'];
        $proof_set_robot_children__ = $proof_set_robot_children;

        foreach($proof_set_robot_children__ as $robo_k => $robo_) {

            if($robo_['robot_round_letter'] != $round_num) {
                $robo_['robot_round_letter'] = $round_num.$robo_['robot_round_letter'];
            }

            $robot_links[] = $robo_;
        }

        $proof_set_robot_children = $proofSets->combine_proof_set_children($proof_set_robot_children);
        $print_get = "project_id={$proofs_project_id}&card_panel_code={$proofs_code_}&card_panel_side={$proofs_side_}&proofed_by_type={$proofing_by}&proofed_by_ident={$proofing_by_spec_}";
    } else {
        $proof_set_robot_children = array();  // todo: HACK for is common
    }

    if(empty($obj->robot_round_letter)) $current_robot_branch = $round_num;
    else $current_robot_branch = $round_num.$obj->robot_round_letter;

if($is_scatter_ps)// && !empty($proofs_side_))
    $subset_details_link = null;//"../Dashboard/DashScatterDetails.php?scatter_id={$obj->imposition_id}&side={$proofs_side_}";
else if($is_imposition_ps && !empty($proofs_side_))
    $subset_details_link = "../Dashboard/DashImpositionDetails.php?imposition_id={$obj->imposition_id}&side={$proofs_side_}";
else if($proofing_by == 'Subset' && !empty($proofing_by_spec_))
    $subset_details_link = "../Dashboard/DashSubsetDetails.php?subsetId={$proofing_by_spec_}";
else if($proofing_by == 'Board' && !empty($proofing_by_spec_) && !empty($proofs_project_id))
    $subset_details_link = "../Dashboard/DashSubsetDetails.php?boardId={$proofing_by_spec_}&projectId={$proofs_project_id}&showByBoard=1";
else
    $subset_details_link = null;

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
<title>PRC: Archive</title>
<link href="../css/styles.css" rel="stylesheet" media="all" type="text/css" />
<link href="css/proof_review_center.css" rel="stylesheet" media="all" type="text/css" />
<link href="css/attention_box.css" media="screen" rel="stylesheet" />
<script src="js/jquery-1.4.2.min.js"></script>
<script src="js/jquery-ui-1.8.1.custom.min.js"></script>
<script src="js/attention_box-min.js"></script>
<script src="js/jquery.tablesorter.min.js"></script>
<script type="text/javascript" src="js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
<script type="text/javascript" src="js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script type="text/javascript" src="../script/licensor_source_builder_v2.js"></script>
<link rel="stylesheet" href="js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
<style type="text/css">
.annotation { width: 475px; }
#additionalRequestsListings {
	margin-top: 10px;
}
#additionalRequestsListings h5 {
	font-size: 13px;
	text-transform: none;
	display: inline;
	/*background: url(img/add.png) no-repeat right;
	padding-right: 20px;*/
}
#additionalRequestsListings a {
	text-decoration: none;
	color: inherit;
}
#main_content { width: 86.5% !important; }
.secondary_content { width: 11% !important; }
#additionalRequestsListings img {
	float: none;
}
#proof_bottom_links .button2 {
	padding: 2px 5px !important;
	margin-left: 15px !important;
}
.addressedText { font-size: 9px; }
#stet_text, #add_comment_text, #approve_with_corrections_text { margin-left: 0px !important; }
.global_comment img {
    cursor: pointer; width: 12px; height: 12px; margin: 0 0 0 4px;
}
.version_nm {
    display: none;
}
.status_updated_by {
    font-size: 10px;
}
.light-link {
    text-decoration: none;
    color: #666;
    border-bottom: 1px dotted #666;
}
.light-link:hover {
    border-bottom: 1px solid #666;
}
.toggle_other_cards {
    width: 8px;
    margin-left: 5px;
    cursor: pointer;
}
.not-in-proof td {
    background-color: #f6f6f6 !important;
}
<?php
    if($is_licensor) {
        echo ".checkIt { display: none !important; }";
        echo ".the_parent_notes { display: none !important; }";
        echo ".subset_nm { display: block; }";
    }
?>
#proof_info {
    position: absolute;
    right: 170px;
    top: 25px;
    width: 200px;
    float: right;
    height: 40px;
}
#proof_info thead tr th, #proof_info tbody td {
    font-size: 10px;
    padding: 1px 4px;
}
#proof_top_info {
    margin-bottom: 10px !important;
}
/*.from_robot, .from_robot td, .from_robot .annotation {
    background-color: #e1f1f6 !important;
}*/
.status_updated_by a {
    text-decoration: none;
    color: #666;
    border-bottom: 1px dotted #666;
}
.status_updated_by a:hover {
    border-bottom: 1px solid #666;
}
.top_right_menu {
    float: right;
    margin-left: 10px;
}
#approve_with_corrections_main {
    position: absolute;
    bottom: 0;
    width: 90px;
}
.tcid_link {
    text-decoration: underline;
    color: #666;
}
.tcid_link:hover {
    color: #2D9AD3;
    text-decoration: none;
}
.add_anno_com { display: none; }
.verified { display: none !important; }
.popup_comment_thread { display: none; }
.verified, .notverified { clear: both; display: block; }
.annotation { border: none !important; }
.topps_stet_button, .topps_stet_button_remove { display: none !important; }
.round_link { color: #2d9ad3; text-decoration: none; }
.anno_wrap { display: block; }
</style>
<script type="text/javascript">
	var proofSetIdMain = <?php echo $_REQUEST['id']; ?>;
	var is_proof_review_center = false;
    var is_licensor = false;
    var image_accept = "green_check.gif";
    var image_reject = "red_x.png";
    var image_pending = "yellow_ex.png";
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
            <h2 style="font-family: Verdana; display: inline; font-size: 11px; text-transform: none;"><?php echo ($is_imposition_ps) ? 'Proofset Type:': 'Proofing by:'; ?> </h2>
            <?php
                if($is_approval_override) {
                    echo 'Approval Override';
                } else if($is_licensor) {
                    echo 'Licensor';
                } else if($is_scatter_ps) {
                    echo 'Scatter proofset';//"<a target='_blank' href='../Dashboard/DashScatterDetails.php?scatter_id={$obj->imposition_id}&side={$proofs_side_}'>Scatter proofset</a>";
                } else if($is_imposition_ps) {
                    echo "<a target='_blank' href='../Dashboard/DashImpositionDetails.php?imposition_id={$obj->imposition_id}&side={$proofs_side_}'>Imposed proofset</a>";
                } else {
                    echo $proofing_by;
                }

                if($is_common) echo " [Common] ";
            ?>
            <br/>
            <h2 style="font-family: Verdana; display: inline; font-size: 11px; text-transform: none;">Proofset name: </h2>
            <?php echo $filename; ?>
            <br/>
            <?php echo "<h2 style=\"font-family: Verdana; display: inline; font-size: 11px; text-transform: none;\">Returned by: </h2> {$obj->checked_in_by_username}"; ?>
                <a class='top_right_menu' title="Messaging Center" href="../Messaging/message_send.php">
                    <img style="width: 16px;" title="Messaging Center" src="../images/messages_center.png"/>
                </a>
            <?php if(!$is_licensor) { ?>
            <a class='top_right_menu' title="Print proof set" href="getProofSetAnnotations_printable.php?proof_set_id=<?php echo $proofSetId; ?>" target="_blank">
                <img style="width: 15px;" title="Print proof set" src="../images/print.png"/>
            </a>
            <?php if(isset($print_get) && !$is_imposition_ps) { ?>

            <?php if(!$toppsUser) { ?>
            <a class='top_right_menu' title="View Annotation Center" href="AnnotationCenter.php?<?php echo "preload=1&project_id={$proofs_project_id}&component_id={$proofs_component_id}&panel_code={$proofs_code_}&panel_side={$proofs_side_}&group_type={$proofing_by_lower}&group_type_unique={$proofing_by_spec_}"; ?>" target="_blank">
                <img style="width: 15px;" title="View Annotation Center" src="../images/annotation_center.png"/>
            </a>
            <?php } ?>
            <?php } else if($is_imposition_ps && !$toppsUser) {
                if($is_scatter_ps) {
                    echo "<a class='top_right_menu' target='_blank' title=\"View Annotation Center\" href=\"../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$proofs_project_id}&display_by=scatter&scatter_id={$proofSetId}&panel_side={$proofs_side_}\">
                                <img style=\"width: 15px;\" title=\"View Annotation Center\" src=\"../images/annotation_center.png\">
                            </a>";
                } else {
                    echo "<a class='top_right_menu' target='_blank' title=\"View Annotation Center\" href=\"../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$proofs_project_id}&display_by=imposition&imposition_id={$obj->imposition_id}&panel_side={$proofs_side_}\">
                            <img style=\"width: 15px;\" title=\"View Annotation Center\" src=\"../images/annotation_center.png\">
                        </a>";
                }
            } ?>
			<a style="float: right; margin-left: 5px;" title="Proof History" alt="Proof History" href="proofBase.php?id=<?php echo $proofSetId; ?>">
                <img style="width: 16px;" src="../images/info.png"/>
            </a>
            <?php if($subset_details_link) { ?>
            <a style="float: right; margin-right: 5px;" title="Subset Details" target="_blank" href="<?php echo $subset_details_link; ?>">
                <img style="width: 16px;" src="../images/icons/board.png"/>
            </a>
            <?php } ?>
                <?php if(!$is_common) { // todo: HACK for is common ?>
                <table cellpadding="0" cellspacing="0" id="proof_info">
                    <thead>
                        <tr>
                            <th title="Total" alt="Total">Total</th>
                            <th title="Approved" alt="Approved">Approved</th>
                            <th title="Rejected" alt="Rejected">Rejected</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?php echo $totalInSet; ?></td>
                            <td><?php echo $totalApprovedInSet; ?></td>
                            <td><?php echo $totalRejectedInSet; ?></td>
                        </tr>
                    </tbody>
                </table>
                <?php } ?>
            <br/>
                <?php if(!$is_imposition_ps && !$is_common) { // todo: HACK for is common ?>
                <h2 style="font-family: Verdana; display: inline; font-size: 11px; text-transform: none;">Proofgroup name: </h2>
                <?php echo "{$proofing_by_spec}_{$proofs_code_}_{$proofs_side_}"; ?>
                <br/>
                <?php } ?>
                <?php if(!$is_imposition_ps) { ?>
                <h2 style="font-family: Verdana; display: inline; font-size: 11px; text-transform: none;"><?php echo (count($robot_links) > 1) ? "Go to related proofset round: ": "Round: ";  ?> </h2>
                <?php
                    foreach($robot_links as $robo_link) {
                        if($robo_link['robot_round_letter'] == $current_robot_branch)
                            echo "{$robo_link['robot_round_letter']} ";
                        else
                            echo "<a target='_blank' href='getProofSetAnnotations.php?id={$robo_link['proof_set_id']}'>{$robo_link['robot_round_letter']}</a> ";
                    }
                }
                ?>
            <?php } else {
                if($is_approval_override)
                    $txt_disp = 'an approval override';
                else
                    $txt_disp = 'a licensor';
            ?>
                <div id="proof_info_right">
                    <b>This is <?php echo $txt_disp; ?> proof set.</b>
                </div>
            <?php } ?>
            <?php
            if($is_imposition_ps && !$is_scatter_ps) {
                if(empty($obj->proof_set_log)) { $obj->proof_set_log = 'None given'; }
                echo "<h2 style=\"font-family: Verdana; display: inline; font-size: 11px; text-transform: none;\">Description: </h2> " . wordwrap($obj->proof_set_log, 75, "<br />\n");
                echo "<br/>";
                if(empty($obj->note)) { $obj->note = 'None given'; }
                echo "<h2 style=\"font-family: Verdana; display: inline; font-size: 11px; text-transform: none;\">Operator Note: </h2> " . wordwrap($obj->note, 75, "<br />\n");
            }
        ?>
    </div>
    <!-- START SECONDARY CONTENT -->
    <div class="secondary_content">
		<!-- START SIDEBAR -->
   		<div class="sidebar">
            <?php if(!$is_licensor) { ?>
			<a id="select_all" class="button2" href="javascript:;" title="">Select All</a>
            <a id="select_none" class="button2" href="javascript:;" title="">Select None</a>
            <a id="select_annotated" class="button2" href="javascript:;" title="">Select Annotated</a>
            <a id="show_selected" class="button2" href="javascript:;" title="">Show Selected</a>
            <a id="show_all" class="button2" href="javascript:;" title="">Show All</a>
            <a id="hide_selected" class="button2" href="javascript:;" title="">Hide Selected</a>
            <a id="select_similar_anno" class="button2" href="javascript:;" title="">Select Similar</a>

            <?php if(!$toppsUser && false) { ?>
            <hr class="proof_side" />

			<!--<span class="proof_label" style="margin-left: 15px">Comment</span>
            <textarea id="add_comment_text" class="proof_side" name=""></textarea>
            <a id="add_comment" class="button2" href="javascript:;" title="">Apply Comment</a>
            <p id="confirm_comment"></p>-->

			<span class="proof_label">STET Anno. Note</span>
            <textarea id="stet_text" class="proof_side" name=""></textarea>
            <a id="stet" class="button2" href="javascript:;" title="">Apply STET</a>
            <p id="confirm_stet"></p>

            <?php } ?>

            <?php } else { ?>
            <a id="show_processed_annos" class="button2" href="javascript:;" title="">Show Processed</a>
            <a id="show_rejected_annos" class="button2" href="javascript:;" title="">Show Rejected</a>
            <?php } ?>
        </div>
       <!-- END SIDEBAR -->

    </div>
    <!-- END SECONDARY CONTEMT -->

    <!-- START MAIN CONTEMT -->
    <div id="main_content">
        <div id="table_results">
            <!-- START TABLE -->
            <table>
              <thead>
                <tr>
                <th width="15"></th>
                  <th width="18"></th>
                  <th width="85">Card</th>
                  <th>Annotations</th>
                </tr>
              </thead>
              <tbody id="rowsContainer">

              </tbody>
            </table>
        </div>
		<div id="proof_bottom_links">
            <?php if($is_imposition_ps && !$is_scatter_ps) { ?>
                <a class="button2" href="addImpositionAnnotation.php?impositionId=<?php echo $obj->imposition_id; ?>&side=<?php echo $proofs_side_; ?>">Add Impo Anno</a>
            <?php } ?>
            <a id="toggle_not_in_proof" class="button2" href="javascript:;">Hide Not In Proof Set</a>
            <a id="export_to_csv" class="button2" href="javascript:;" title="">Export to CSV</a>
	        <a id="reload_proof" class="button2" href="javascript:;" title="">Reload Proof</a>
	        <a id="show_annotation_history" class="button2 wide" href="javascript:;" title="" style="margin-left: 4px !important;">Show Annotation History</a>

            <?php
            if ($is_imposition_ps && !$is_scatter_ps) {
                if ($proofSetO->shouldUseERQ()) {
                    require_once('../includes/class.Forms.php');

                    $erqRequestRow = $proofSetO->getLatestERQ("CloudHybridImpoStitcher");

                    if ($erqRequestRow) {
                        $ERQRow = $proofSetO->getFullERQDetails($erqRequestRow['id']);

                        if ($ERQRow && $ERQRow['status'] === 'complete') {
                            echo "<a target='_blank' id=\"download_proof_set_confirm\" class=\"button2\" href=\"downloadProofSetERQ.php?proofSetId={$proofSetO->id}\">Download Proof</a>";
                        }
                    }
                }
            } else if (!$is_scatter_ps) {
                if ($proofSetO->isFilePathERQ()) {
                    echo "<a target='_blank' id=\"download_proof_set_confirm\" class=\"button2\" href=\"downloadProofSetERQ.php?proofSetId={$proofSetO->id}\">Download Proof</a>";
                } else {
                    echo "<a target='_blank' id=\"download_proof_set_confirm\" class=\"button2\" href=\"downloadProofSet.php?proofSetId=" . $proofSetO->id . "\">Download Proof</a>";
                }
            }
            ?>

	        <?php if(!$toppsUser) { ?>
				<a class="button2" href="proofReviewCenter.php?id=<?php echo $proofSetId; ?>">Topps Version</a>
			<?php } ?>
        </div>

        <div id="waitingInQueue" style="float: left; display: none; clear: both !important;">
            <h5 style="font-weight: 900; text-transform: none; font-size: 12px">Annotations In Queue</h5>
                <ul id="queuedList"></ul>
        </div>
		<span id="userReviewingProofSet" style="display: none;"><?php echo $Login->getSpecificUserInfo($_SESSION['Login']['UserID'], 'Full Name'); ?></span>
    </div><!-- END MAIN CONTENT -->
</div> <!-- END CONTENT -->
<script src="common-prc.js" type="text/javascript"></script>

<script type="text/javascript">

    var pages_not_in_proof = "";
    var show_not_in_proof = <?php echo ($show_not_in_proof) ? "true" : "false"; ?>;
    var proof_robot_children = [], proof_robot_children_rows = '', hidden_proof_children_ids = [], annotations_to_verify_in_current = [],
            originals_cache = [], items_to_append_after_robots_attached = [];

    $(document).ready(function() {

        <?php if(empty($obj->robot_round_letter)) { ?>
            proof_robot_children = <?php echo json_encode($proof_set_robot_children); ?>;
        <?php } ?>
        //console.log(proof_robot_children);
        <?php
            if($is_licensor) {
                $image_accept = "thumbs_up.png";
                $image_reject = "thumbs_down.png";
                $image_pending = "thumbs_pending.png";
                echo "is_licensor = true; \n";
                echo "image_accept = \"thumbs_up.png\"; \n";
                echo "image_reject = \"thumbs_down.png\"; \n";
                echo "image_pending = \"thumbs_pending.png\"; \n";

                if($proofs_project_id != 0) {
                    $res_get_prod_coord = mysql_query("SELECT production_coordinator_topps FROM projects WHERE id='{$proofs_project_id}'");
                    $row_get_prod_coord = mysql_fetch_assoc($res_get_prod_coord);
                    $prod_coord_for_proof = $row_get_prod_coord['production_coordinator_topps'];
                } else {
                    $prod_coord_for_proof = 0;
                }

                echo "prod_coord_for_proof = {$prod_coord_for_proof}; \n";

            } else {
                $image_accept = "green_check.gif";
                $image_reject = "red_x.png";
                $image_pending = "yellow_ex.png";
                echo "is_licensor = false; \n";
                echo "image_accept = \"green_check.gif\"; \n";
                echo "image_reject = \"red_x.png\"; \n";
                echo "image_pending = \"yellow_ex.png\"; \n";
            }
        ?>
        <?php
			// show card factory status
			if($found_related) {
					if($first_card['card_panel_side'] == 'F') {
						$side = 'Fr';
					} else if($first_card['card_panel_side'] == 'B') {
						$side = 'Bk';
					}

                    if($is_imposition_ps) {
                        $card_panels_sides_in_current_group = array();

                        foreach($card_panel_ids_in_proof as $cp_pr) {
                            $card_panels_sides_in_current_group[] = CardPanelSide::get_card_panel_side($cp_pr['card_panel_id'], $cp_pr['card_panel_side']);
                        }
                    } else {
                        $card_panels_sides_in_current_group = CardPanelSide::get_all_card_panel_sides_group(strtolower($proofing_by), $proofing_by_spec_, $first_card['card_panel_code'], $first_card['card_panel_side'], $proofs_project_id, true);
                    }

                    $annotations_to_verify_in_current = array();
					foreach($card_panels_sides_in_current_group as $cps_in_g) {

						$proof_set_id = "";
						$annotations = array();
						$image = "";
						$page_num = "";
                        $proof_site = '';
                        $cps_version = '';
                        $status_class = '';

                        if($cps_in_g->composed) {
                            if($first_card['proof_set_id'] == $cps_in_g->latest_proof_set_page['proof_set_id']
                                || in_array($cps_in_g->latest_proof_set_page['topps_card_id'], $topps_cards_in_proof)) {

                                foreach($cps_in_g->annotations as $anno) {
                                    if(in_array($anno->proof_set_page_id , $page_ids_in_proof)) { continue; }
                                    $a_n = $anno->get_verify_prc_span(false);
                                    if(!empty($a_n))
                                        $annotations_to_verify_in_current["{$cps_in_g->card_id}_{$cps_in_g->card_panel_code}_{$cps_in_g->card_panel_side}"][] = $a_n;
                                }

                                continue;
                            }

                            if($cps_in_g->latest_proof_set_page['date_checked_in'] == '0000-00-00 00:00:00') {
                                $proof_site = "proofReviewCenter";
                            } else {
                                $proof_site = "getProofSetAnnotations";
                            }

                            if($cps_in_g->latest_proof_set_page['status'] == 'P') {
                                $image = "<img src='../images/{$image_pending}'/>";
                            } else if($cps_in_g->latest_proof_set_page['status'] == 'A'){
                                $image = "<img src='../images/{$image_accept}'/>";
                            } else {
                                $image = "<img src='../images/{$image_reject}'/>";
                            }

                            $proof_set_id = $cps_in_g->latest_proof_set_page['proof_set_id'];
                            $page_num = "-" . $cps_in_g->latest_proof_set_page['page_number'];

                            $cps_version = "<span class='version_nm'>Version: {$cps_in_g->latest_proof_set_page['version']}</span>";
                        } else {
                            $annotations[] = "This CPS has not been proofed <br/>";
                            $status_class = 'remind_show';
                        }

                        foreach($cps_in_g->annotations as $anno) {
                            if($anno->status == 'closed') { continue; }
                            $a_n = $anno->get_verify_prc_span(false);
                            if(!empty($a_n))
                                $annotations[] = $a_n;
                        }

                        $annos = "";
                        if(count($annotations) > 0) {
                            foreach($annotations as $a_n) {
                                $annos .= $a_n;
                            }
                        }

						$page_to_add = "<tr class=\"not-in-proof {$status_class}\"><td><a class=\"light-link\" target=\"_blank\" href=\"{$proof_site}.php?id={$proof_set_id}\">{$proof_set_id}</a></td><td>{$image}</td><td><a class=\"light-link tcid_remind\" target=\"_blank\" href=\"../Dashboard/DashPageHistory.php?cardId={$cps_in_g->card_id}&panelCode={$first_card['card_panel_code']}&panelSide={$first_card['card_panel_side']}\">{$cps_in_g->topps_card_id}</a>-{$first_card['card_panel_code']}-{$side}{$page_num} {$cps_version}</td><td>{$annos}</td><td></td></tr>";

						echo "\n pages_not_in_proof += \"" . addslashes($page_to_add) . "\";";
					}
			}

            if(!$is_licensor) {
                echo "\n annotations_to_verify_in_current = ".json_encode($annotations_to_verify_in_current).";";
            }
		?>

        $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "showAll=1&showAddressBox=1&proofSetID=<?php echo $_GET['id']; ?>",
               dataType: "html",
               success: function(msg) {
                $("#rowsContainer").empty();
                $("#rowsContainer").append(msg);
                $("#rowsContainer").append(pages_not_in_proof);


                <?php if(!$is_approval_override && !$is_imposition_ps && !$is_licensor && !$is_common) { // todo: HACK for is common ?>
                    add_proof_robot_rows();
                <?php } ?>

				if(!show_not_in_proof) {
					$(".not-in-proof").css("display", "none");
					$("#toggle_not_in_proof").text("Show Not In Proof Set");
				}

				$("#table_res").tablesorter( {sortList: [[2,0]]} );

                <?php if($found_related && $proof_by_board) { echo "$('.subset_nm').fadeIn();"; } ?>
                setup_licensor_viewer();

                remove_read_only();

				$(".starImage").each(function() {
					$(this).parent().children(".annotation").width(370);
				});
				<?php if(isset($_REQUEST['proof_set_page_id'])) { ?>
					$("#rowsContainer").find("tr").not("#<?php echo $_REQUEST['proof_set_page_id']; ?>").remove();
			    <?php } ?>

                   update_current_with_non_verified_annos();
               }
         });

        <?php if($obj->proof_set_type == 'subset' || $obj->proof_set_type == 'board') {
            if(!$is_common) {
                echo "
                $.ajax({
                    type: \"POST\",
                    dataType: \"json\",
                    url: \"class.MiscProof.php\",
                    data: \"get_in_queue_for_group=1&project_code={$proofs_project_code}&card_panel_code={$proofs_code_}&card_panel_side={$proofs_side_}&proofed_by={$proofing_by}&proofed_by_ident={$proofing_by_spec_}\",
                    success: function(data) {
                        console.log(data);
                        var has_annos = false;
                        $.each(data, function() {
                            $('#queuedList').append('<li>'+this.topps_card_id+'-'+this.card_panel_code+'-'+this.card_panel_side+' Per '+this.username+': '+this.annotation+'</li>');
                            has_annos = true;
                        });

                        if(has_annos)
                            $('#waitingInQueue').fadeIn();
                    }
                });";
            }
        } ?>
	});

    function setup_licensor_viewer() {
        $("a.grouped_elements").live('click', function(e) {
            e.preventDefault();
            var that_anchor = $(this);
            $("<img/>")
                .load(function() { openAnchorInFancybox(that_anchor); })
                .error(function() {
                    var anchor_href = that_anchor.attr('href');
                    anchor_href = anchor_href.replace(licensor_production_server, licensor_archive_server);
                    that_anchor.attr('href', anchor_href);
                    openAnchorInFancybox(that_anchor);
                })
                .attr("src", that_anchor.attr("href"));
        });
    }

    $("#toggle_not_in_proof").click(function() {
		if(show_not_in_proof) {
			show_not_in_proof = false;
			$(".not-in-proof").fadeOut('fast');
			$("#toggle_not_in_proof").text("Show Not In Proof Set");
			var state = 0;
		} else {
			show_not_in_proof = true;
			$(".not-in-proof").fadeIn('fast');
			$("#toggle_not_in_proof").text("Hide Not In Proof Set");
			var state = 1;
		}

		$.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "toggle_show_not_in_proof=<?php echo $userID; ?>&toggle_state=" + state + ""
         });
	});

    $('#approve_with_corrections_main').click(function() {
        AttentionBox.showMessage("DO NOT USE THIS BUTTON TO STET ANNOTATIONS. Use only if Approving Cards with Corrections!",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true },
                { caption : "Confirm" }
            ],
            inputs :
            [
                {caption: "Comment", value: "", required: true}
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                    var last_cx_note = inputs[0].value;
                    approve_with_corrections(last_cx_note);
                }
             }
        });
    });

    function update_current_with_non_verified_annos() {
        $.each(annotations_to_verify_in_current, function(k,v) {
            $.each(v, function(k2,v2) {
                $('#tcidlink_'+k).parent().parent().find('td:eq(3)').append(v2);
            });
        });
    }

    $('#select_all').click(function() {
        $('.checkIt:visible').attr('checked', 'checked');
    });

    $('#select_none').click(function() {
        $('.checkIt').attr('checked', false);
    });

    $('#select_annotated').click(function() {
        var allRows = $('#rowsContainer').find('tr');
        allRows.each(function() {
            var thatRow = $(this);
            var thatRowCheck = thatRow.find('.checkIt');
            if(thatRow.find('.annotation_select_box').length > 0) {
                thatRowCheck.attr('checked', 'checked');
            } else {
                thatRowCheck.attr('checked', false);
            }
        });
    });

    $('#show_selected').click(function() {
        $('.checkIt:not(:checked)').closest('tr').hide();
    });

    $('#hide_selected').click(function() {
        $('.checkIt:checked').closest('tr').hide();
    });

    $('#show_all').click(function() {
        $('.checkIt').closest('tr').show();
    });

    $('#select_similar_anno').click(function() {
        var selected_first = $('.annotation_select_box:checked').first();
        if(selected_first.length == 0) { return; }
        var first_input = $(selected_first).parent().find('.annotation').first();
        if(first_input.length == 0) { return; }
        var selected_first_text = $(first_input).val();

        $('.annotation').each(function() {
            if($(this).val() === selected_first_text) {
                $(this).parent().find('.annotation_select_box').first().attr('checked', true);
            }
        });
    });

    $(".global_comment").live("click", function() {
       var comment_arr = $(this).parent().parent().attr('id').split('_');
       var annotation_id = comment_arr[1];

       AttentionBox.showMessage("Please enter the global comment.",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Comment", value: "", required: true}
            ],
            callback: function(action, inputs)
            {
                if (action != "CANCELLED")
                {
                    var comment = inputs[0].value;
                    <?php if(!$toppsUser) { ?>
                    $.ajax({
                        type: "POST",
                        async: true,
                        url: "class.ProofReview.php",
                        data: "is_global_comment=1&add_comment=" + annotation_id  + "&annotation_comment=" +comment,
                        success: function() {
                            reload_proof();
                        }
                    });
				    <?php } ?>
                }
             }
        });
    });

	$("#add_comment").click(function() {

	    var selectedIDArr = '';
	    var i = 0;
	    var globalAnnotation = $('textarea#add_comment_text').val();
		var delim = ",";
		var anno_id = 0;
		var anno_id_arr = [];
		var selected_annos = false;
        var edited_anno_objects = [];

		$('.annotation_select_box:checked').each(function() {
		    anno_id_arr = $(this).attr('id').split("_");
		    anno_id = anno_id_arr[1];
            selectedIDArr = anno_id + delim + selectedIDArr;
		    selected_annos = true;
            edited_anno_objects.push($(this).parent().parent());
        });

	    if(globalAnnotation == "" || globalAnnotation == "The comments have been saved.") {

	            AttentionBox.showMessage("Please enter a comment in the text field.",
	            {
	                modal : true
	            });

	    } else if (selected_annos == false) {
			AttentionBox.showMessage("Please select an annotation.",
            {
                modal : true
            });
		} else {
             $.ajax({
                   type: "POST",
                   url: "class.ProofReview.php",
                   data: "add_comment=" + selectedIDArr + "&annotation_comment=" +globalAnnotation,
                   dataType: "text",
                   success: function(msg) {
                       $.each(edited_anno_objects, function() {
                             if($(this).is('.from_robot')) {
                                var trid = $(this).attr('id');
                                items_to_append_after_robots_attached.push({'selector': '#'+trid+' .the_parent_notes', 'to_append': '<span class="notesDiv">'+globalAnnotation+'</span>'});
                             }
                        });
					    reload_proof();
					    $('#confirm_comment').empty();
					    $('#confirm_comment').html("The comment has been saved.");
                   }
             });
	     }
	});

	$(".deleteComment").live("click", function() {
		var comm_id_arr = $(this).attr('id').split("_");
		var com_id = comm_id_arr[1];
        //alert($(this).attr('id'));
        hidden_proof_children_ids.push($(this).attr('id'));
		 $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "remove_comment=" + com_id + "",
               dataType: "text",
               success: function() {
			        reload_proof();
               }
         });
	});

    <?php if($is_licensor) { ?>
        $("#show_processed_annos").click(function() {
            $("tr").find("td:eq(1)").find("img").each(function() {
               if($(this).attr('src').indexOf('thumbs_up') === -1) {
                   $(this).parent().parent().hide();
               } else {
                   $(this).parent().parent().show();
               }
            });
        });

        $("#show_rejected_annos").click(function() {
            $("tr").find("td:eq(1)").find("img").each(function() {
               if($(this).attr('src').indexOf('thumbs_down') === -1) {
                   $(this).parent().parent().hide();
               } else {
                   $(this).parent().parent().show();
               }
            });
        });
    <?php } ?>

    function approve_with_corrections(note) {
        var selected_pages = $('.checkIt:checked');
        if(!$(selected_pages).size()) { alert("Error: Select pages to approve with corrections"); return; }

	    if(!note)
            note = "";

        var page_ids = [];

        $(selected_pages).each(function() {
            page_ids.push($(this).parent().parent().attr('id'));
        });

        var pages = JSON.stringify(page_ids);

        $.ajax({
            type: "POST",
            url: "class.MiscProof.php",
            data: "create_approved_with_corrections_ps="+pages+"&cawc_note="+note+"&cawc_proof_set_id=<?php echo $proofSetId; ?>",
            dataType: "json",
            success: function(data) {
                //console.log(data); return;
                window.location = "getProofSetAnnotations.php?id="+data.id;
            }
        });
	}

	function addStetNote(annotationId, noteToAdd) {
		$.ajax({
               type: "POST",
               async: true,
               url: "class.ProofReview.php",
               data: "addNote=1&annotationId=" + annotationId  + "&note=" + noteToAdd  + "",
               dataType: "text",
               success: function(msg) {
                console.log(msg);
				var arrMsg = msg.split('_');

                var noteIdReturned = arrMsg[0].replace(/[^\d]+/g, '');
                var numberOfNotes = $("#parentNotesContainer_" + annotationId + " .notesDiv").size();

                if(numberOfNotes > 0)
                {
                    numberOfNotes = numberOfNotes + 1;
                    $("#parentNotesContainer_" + annotationId + " .notesDiv:last-child").after("<span class='notesDiv'><a href='#' id='noteDelete_" + noteIdReturned + "' title='Delete Note' class='deleteNote'><img src='../images/icons/trash.png' alt='Delete Note'/></a>" + numberOfNotes + ": STET: " + noteToAdd + "</span>");
                }
                else
                {
                    numberOfNotes = numberOfNotes + 1;
                    $("#parentNotesContainer_" + annotationId + "").append("<span class='notesDiv'><a href='#' id='noteDelete_" + noteIdReturned + "' title='Delete Note' class='deleteNote'><img src='../images/icons/trash.png' alt='Delete Note'/></a>" + numberOfNotes + ": STET: " + noteToAdd + "</span>");
                }

				addressAnnotation(annotationId, 'addressed', $("#addressed_" + annotationId + ""));

			    if(arrMsg[1] == "approve")
				{
                    console.log('approved');
					$("#parentNotesContainer_" + annotationId + "").closest('tr').children().children(".image").attr("src", "../images/green_check.gif");
					$("#parentNotesContainer_" + annotationId + "").closest('tr').children().children("input:checkbox").removeClass("undecided");
				}
               }
         });
	}

	function addressAnnotation(annotationId, addressedStatus, checkBoxElement) {

		if(addressedStatus == "addressed")
		{
			$(checkBoxElement).parent().children(".addressedText").css("color", "green");
		}
		else
		{
			$(checkBoxElement).parent().children(".addressedText").css("color", "red");
		}

		$.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "addressedStatus=" + addressedStatus + "&annotationId=" + annotationId + "",
               dataType: "html",
               success: function(msg) {

               }
         });
	}

	$(".addressedCheckBox").live("click", function(){

        var elementId = $(this).attr("id");
		var annotationIdArr = $(this).attr("id").split("_");
        var annotationId = annotationIdArr[1];
		var checkboxElement = $(this);

        if($(this).is(":checked"))
        {
            var addressedStatus = "addressed";
			addressAnnotation(annotationId, addressedStatus, checkboxElement);
        }
        else
        {
            var addressedStatus = "notaddressed";
			addressAnnotation(annotationId, addressedStatus, checkboxElement);
        }
    });

    $('.deleteNote').live('click', function() {

        var noteCompleteId = $(this).attr('id');
        var noteIdArr = $(this).attr('id').split('_');
        var noteId = noteIdArr[1];

<?php if(!$toppsUser) { ?>
        $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "deleteNote=" + noteId + "",
               dataType: "html",
               success: function(msg) {

                $("#" + noteCompleteId + "").parent().fadeOut("slow").remove();
               }
         });
<?php } ?>
	});

    function remove_read_only() {

        $(".deleteAnnotation").remove();
        $(".showAnnotationBox").remove();
        //$(".checkIt input:checkbox").remove();
        //$("td:first-child  ").remove();
        $("#table_results td:last-child").remove();
    }

    $("#reload_proof").click(reload_proof);

    function reload_proof() {
        $.ajax({
            type: "POST",
            url: "class.ProofReview.php",
            data: "showAll=1&proofSetID=<?php echo $_GET['id']; ?>&showAddressBox=1",
            dataType: "html",
            success: function(msg) {

                $("#rowsContainer").empty();
                $("#rowsContainer").append(msg);
                $("#rowsContainer").append(pages_not_in_proof);
                update_current_with_non_verified_annos();

                <?php if(!$is_approval_override && !$is_imposition_ps && !$is_licensor && !$is_common) { // todo: HACK for is common ?>
                add_proof_robot_rows();
                <?php } ?>

                remove_read_only();
                setup_licensor_viewer();
            }
        });
    }

    $('#export_to_csv').live('click', function() {

        $.ajax({
               type: "POST",
               url: "class.ProofReview.php",
               data: "csv=1&proofSetID=<?php echo $_GET['id']; ?>",
               dataType: "html",
               success: function(msg) {

                    document.location = msg;

               }
         });
	});

    $("#show_annotation_history").live('click', function() {

        var proofSetId = <?php echo $proofSetId; ?>;

        url = 'showAnnotationHistory.php?proofSetId=' + proofSetId + '&projectCode=<?php echo $projectCode; ?>&isPopoup=1&fileSide=<?php echo $fileSide; ?>';
    	editwindow=window.open(url,'edit','height=700,width=860,scrollbars=1,resizable=1');

    	if (window.focus) {editwindow.focus()}
    	   return false;
    });

    $(".image").live('click', function() {

        var proofSetPagesID = $(this).parent().parent().attr('id');
        var img = $(this).attr("src");
        var lastAnnotationId = $(this).parent().parent().children().children("input:text:last").attr('name');

         if(img == "../images/red_x.png") {

            var dataString = "approve=1&approvedIDs=" + proofSetPagesID + "&StatusRexOverride=1";
            $(this).attr("src", "../images/green_check.gif");
            <?php if(!$toppsUser) { ?>
            $.ajax({
                   type: "POST",
                   url: "class.ProofReview.php",
                   data: dataString,
                   dataType: "html",
                   success: function(msg) {

                        //alert(msg);
                        noteForOverride(lastAnnotationId, 'Approved');
                   }
             });
			<?php } ?>

        } else if(img == "../images/green_check.gif") {

            var dataString = "reject=1&rejectedIDs=" + proofSetPagesID + "&StatusRexOverride=1";
            $(this).attr("src", "../images/red_x.png");
            <?php if(!$toppsUser) { ?>
            $.ajax({
                   type: "POST",
                   url: "class.ProofReview.php",
                   data: dataString,
                   dataType: "html",
                   success: function(msg) {
                        lastAnnotationId = msg;
                        $("#" + proofSetPagesID + "").children().children(".light").replaceWith("1: <input type=\"text\" name=\"" + lastAnnotationId + "\" class=\"annotation\" value=\"Rex Override to Rejected\">");

                        //alert(msg);
                        noteForOverride(lastAnnotationId, 'Rejected');
                   }
             });
			<?php } ?>
        }
    });

    function noteForOverride(annotationId, statusChangedTo) {

        AttentionBox.showMessage("Please enter a reason for the override.",
        {
            modal  : true,
            buttons :
            [
                { caption : "Cancel", cancel: true },
                { caption : "Save" }
            ],
            inputs :
            [
                {caption: "Note", value: "", required: true}
            ],
            callback: function(action, inputs)
            {
                var message = "";

                if (action != "CANCELLED")
                {
                    var message = "Note has been saved.";

                        var noteToAdd = inputs[0].value;

						if(statusChangedTo == 'Rejected')
							var extraInfo = "&changePageStatus=0";
						else
							var extraInfo = "";

                        noteToAdd = "CARD STATUS OVERIDE to " + statusChangedTo + " Reason: " + noteToAdd;
                        <?php if(!$toppsUser) { ?>
                        $.ajax({
                               type: "POST",
                               async: true,
                               url: "class.ProofReview.php",
                               data: "addNote=1&annotationId=" + annotationId  + "&note=" +noteToAdd+ extraInfo + "",
                               dataType: "text",
                               success: function(msg) {
                                //alert(msg);
                                var noteIdReturned = msg;
                                var numberOfNotes = $("#parentNotesContainer_" + annotationId + " .notesDiv").size();

                                if(numberOfNotes > 0)
                                {
                                    numberOfNotes = numberOfNotes + 1;
                                    $("#parentNotesContainer_" + annotationId + " .notesDiv:last-child").after("<span class='notesDiv'><a href='#' id='noteDelete_" + noteIdReturned + "' title='Delete Note' class='deleteNote'><img src='../images/icons/trash.png' alt='Delete Note'/></a>" + numberOfNotes + ": Override: " + noteToAdd + "</span>");
                                }
                                else
                                {
                                    numberOfNotes = numberOfNotes + 1;
                                    $("#parentNotesContainer_" + annotationId + "").append("<span class='notesDiv'><a href='#' id='noteDelete_" + noteIdReturned + "' title='Delete Note' class='deleteNote'><img src='../images/icons/trash.png' alt='Delete Note'/></a>" + numberOfNotes + ": Override: " + noteToAdd + "</span>");
                                    reload_proof();
                                }
                               }
                         });
						<?php } ?>
                }
             }
        });
	}

    function get_status_img_str(s) {
        if(s == 'A')
            return "<img title=\"Process as approved\" class=\"image\" src=\"../images/green_check.gif\">";
        else if(s == 'R')
            return "<img title=\"Do not process\" class=\"image\" src=\"../images/red_x.png\">";

        return "<img title=\"Pending\" class=\"image\" src=\"../images/yellow_ex.png\">";
    }

    function remove_originals(originals) {
        $.each(originals, function() {
            $('#'+this).remove();
        });
    }

    function add_proof_robot_rows() {
        if(proof_robot_children_rows == '') {
            $.each(proof_robot_children, function(k,v) {
                originals_cache = v.originals;
                $.each(v.pages, function(k2, v2) {

                    if(v2.card_id) {
                        var side_d_up = (v2.cps.toUpperCase() == 'F' || v2.cps.toUpperCase() == 'FR') ? 'FR': 'BK';
                        var cps_disp_ = "<a target='_blank' id='tcidlink_"+v2.card_id+"_"+v2.cpc+"_"+v2.cps.toUpperCase()+"' title='View Card History' class='tcid_link' href='../Dashboard/DashPageHistory.php?cardId="+v2.card_id+"&panelCode="+v2.cpc+"&panelSide="+side_d_up+"'>"+v2.tcid+"</a>-"+v2.cpc+"-"+v2.cps;
                    } else {
                        var cps_disp_ = v2.cps_str_disp;
                    }
                    proof_robot_children_rows += "" +
                        "<tr class=\"from_robot\" id=\""+v2.proof_set_page_id+"\">" +
                            "<td><input type=\"checkbox\" class=\"checkIt\"></td>" +
                            "<td>"+get_status_img_str(v2.status)+"<span class=\"status_updated_by\"></span></td>" +
                            "<td>"+cps_disp_+"</td>" +
                            "<td>";
                        var num_an = 1;
                        $.each(v2.annotations, function(k3, v3) {
                            if(!v3.proof_set_page_annotation_id) { return; }
                            if(num_an != 1) { proof_robot_children_rows += '<span style="display: block;">'; }
                            if(v3.is_addressed != 0) {
                                var add_color = 'green';
                                var add_checked = 'checked="checked"';
                            } else {
                                var add_color = 'red';
                                var add_checked = '';
                            }

                            if(v3.is_ok_with_corx&& v3.is_ok_with_corx == '1')
                                v3.annotation = "*"+v3.annotation+"* Approved with corrections";

                            proof_robot_children_rows += "<input type=\"checkbox\" id=\"note_"+v3.proof_set_page_annotation_id+"\" class=\"annotation_select_box\">" +num_an+": "+v3.annotation;
                            proof_robot_children_rows += '<span class="the_parent_notes" id="parentNotesContainer_'+v3.proof_set_page_annotation_id+'"><span> [<a class="round_link" target=\'_blank\' href=\'getProofSetAnnotations.php?id='+v3.proof_set_id+'\'>r<?php echo $round_num; ?>'+v3.robot_round_letter+'</a>]</span>';

                            $.each(v3.comments, function(k4, v4) {
                                if(!v4.proof_set_comment_id) { return; }
                                proof_robot_children_rows += '<span class="notesDiv"><a href="#" id="commentDelete_'+v4.proof_set_comment_id+'" title="Delete Comment" class="deleteComment"><img src="../images/icons/trash.png" alt="Delete Comment"></a> '+v4.comment+' </span>';
                            });

                            $.each(v3.notes, function(k4, v4) {
                                if(!v4.proof_set_note_id) { return; }
                                proof_robot_children_rows += '<span class="notesDiv"><a href="#" id="noteDelete_'+v4.proof_set_note_id+'" title="Delete Note" class="deleteNote"><img src="../images/icons/trash.png" alt="Delete Note"></a>'+v4.note+'</span>';
                            });

                            proof_robot_children_rows += '</span>';

                            if(num_an != 1) { proof_robot_children_rows += '</span>'; }
                            num_an++;
                        });
                    proof_robot_children_rows += "</td><td></td></tr>";
                });
            });
        }

        remove_originals(originals_cache);
        $("#rowsContainer").append(proof_robot_children_rows);
        $.each(items_to_append_after_robots_attached, function() {
            $(this.selector).append(this.to_append);
        });
        $.each(hidden_proof_children_ids, function() {
            $('#'+this).parent().hide();
        });
    }
</script>
<script src="../script/additional-requests.js"></script>
<?php include('../includes/footer.php'); ?>