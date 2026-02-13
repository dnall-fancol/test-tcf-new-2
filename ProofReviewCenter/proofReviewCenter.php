<?php
if (empty($_REQUEST['id'])) {
    header('location: selectProofSet.php');
    exit;
}

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofSets.php');
require_once('../Messaging/class.userPreferences.php');
require_once('class.CardPanelSide.php');
require_once('../includes/class.Vendors.php');
require_once('class.Proof.php');
require_once('../includes/class.ProofSetAdditionalRequests.php');
require_once('AnnotationCategoryLevelOrganizer.php');
require_once('../includes/class.AnnotationRootCauses.php');
require_once('../includes/class.ProjectCategories.php');

if (stripos($User->company, 'Rex') === false)
    $user_type = 'topps';
else
    $user_type = 'rex';

$proofSets = new ProofSets();
$requestsTable = new ProofSetAdditionalRequests();
$projectCategoriesT = new ProjectCategories();
$usersT = new Users();
$artDirector = null;
$editor = null;
$assBrandManager = null;
$categoryRequiresExplanations = false;
$projectCategory = null;
$capRoutingFlag = '';
$capRoutingFlags = array();

function hasProofBeenReturned($proofSetId)
{
    $res = mysql_query("SELECT date_checked_in FROM proof_sets WHERE id='{$proofSetId}' LIMIT 1");
    $row = mysql_fetch_assoc($res);

    if ($row['date_checked_in'] == "0000-00-00 00:00:00")
        return false;
    else
        return true;
}

$proofSetId = mysql_real_escape_string($_REQUEST['id']);
$this_proof_returned = hasProofBeenReturned($proofSetId);

if ($this_proof_returned && $user_type === 'topps') {
    header('location: selectProofSet.php');
    exit;
}

$res = mysql_query("SELECT ps.*, pst.name AS proof_set_type , u.username
                    FROM proof_sets ps
                    INNER JOIN proof_set_types pst
                                ON ps.proof_set_type = pst.id
                    LEFT JOIN users u
                                ON ps.created_by = u.id
                    WHERE ps.id={$proofSetId}");

$obj = mysql_fetch_object($res);

if (empty($obj->date_checked_out) || $obj->date_checked_out == '0000-00-00 00:00:00') {
    header("location: selectProofSet.php#{$obj->id}");
    die('This proof set cannot be reviewed until it is checked out.');
}

$proofSetO = $proofSets->fetchById($proofSetId);
$totalInSet = $proofSets->fetchTotalCPSInProof($proofSetId);
$totalApprovedInSet = $proofSets->fetchTotalCPSApprovedInProof($proofSetId);
$totalRejectedInSet = $proofSets->fetchTotalCPSRejectedInProof($proofSetId);
$totalUndecidedInSet = $proofSets->fetchTotalCPSPendingInProof($proofSetId);
$pages_not_ripped_in_proof = array();

if (is_object($obj)) {
    $cumulus_record_id = $obj->cumulus_record_id;
    if (empty($cumulus_record_id)) {
        $proof_from_cumulus = false;
    } else {
        $proof_from_cumulus = true;
    }
    if ($obj->proof_set_type == 'imposed' || $obj->proof_set_type == 'scatter') {
        $is_imposition_ps = true;
    } else {
        $is_imposition_ps = false;
    }

    if ($obj->proof_set_type == 'scatter') {
        $is_scatter_ps = true;
        require_once('class.ScatterCreator.php');
        $pages_not_ripped_in_proof = ScatterCreator::get_pages_in_proof_not_ripped($proofSetId);
    } else {
        $is_scatter_ps = false;
    }

    $filename = $obj->file_name;
    $fileNameArr = explode("_", $obj->file_name);
    $projectCode = $fileNameArr[0];

    if ($obj->licensor_num != '0') {
        $is_licensor = true;
    } else {
        $is_licensor = false;
    }

    $is_common = $proofSets->check_if_common($proofSetId); // todo: HACK for is common

    $round_num = $obj->version;
    $is_approved_w_corx = ($obj->approved_with_corrections == 1) ? true : false;

    foreach ($fileNameArr as $fKey => $fVal) {

        if ($fVal == 'BK' || $fVal == 'FR') {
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

    $topps_cards_in_proof = array();
    $page_ids_in_proof = array();
    $card_panel_ids_in_proof = array();
    $found_related = false;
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
                                    s.retouch_vendor AS retouch_vendor_subset,
                                    p.retouch_vendor AS retouch_vendor_project,
									psp.id AS proof_set_page_id,
									cp.id AS card_panel_id,
									p.subject_list_editor,
									p.assistant_brand_manager,
									p.art_director,
									p.project_category_id,
									p.clean_proofing,
									p.tier
								FROM proof_set_pages psp
								INNER JOIN projects p ON psp.project_code = p.code
								INNER JOIN components c ON p.id = c.project_id
								INNER JOIN subsets s ON c.id = s.component_id
								INNER JOIN cards ca ON s.id = ca.subset_id
											        AND ca.topps_card_id = psp.topps_card_id
								INNER JOIN card_panels cp ON ca.id = cp.card_id
								INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
								                            AND sp.panel_code = psp.card_panel_code
								WHERE
									psp.proof_set_id={$obj->id}
									AND psp.is_blank=0
									AND ca.active=1");
    $i = 0;
    $proofing_by = 'Subset';
    $proofing_by_spec = '';
    $proofing_by_spec_ = '';
    $proofs_project_id = 0;
    $subset_retouching_company_map_ = array();
    $psp_id_subset_id_map = array();
    while ($cinp = mysql_fetch_assoc($relSubsFirst)) {
        $topps_cards_in_proof[] = $cinp['topps_card_id'];
        $page_ids_in_proof[] = $cinp['proof_set_page_id'];
        $psp_id_subset_id_map[$cinp['proof_set_page_id']] = $cinp['subset_id'];

        $card_panel_ids_in_proof[] = array('card_panel_id' => $cinp['card_panel_id'], 'card_panel_side' => $cinp['card_panel_side']);

        if ($cinp['retouch_vendor_subset'])
            $subset_retouching_company_map_[$cinp['subset_id']] = $cinp['retouch_vendor_subset'];
        else if ($cinp['retouch_vendor_project'])
            $subset_retouching_company_map_[$cinp['subset_id']] = $cinp['retouch_vendor_project'];

        if ($i == 0) {
            $first_card = $cinp;
            if (empty($cinp['proof_by_board']) || $cinp['proof_by_board'] == '0') {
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

            if (!$editor && $cinp['subject_list_editor']) {
                $editor = $usersT->fetchById($cinp['subject_list_editor'], true);
            }

            if (!$assBrandManager && $cinp['assistant_brand_manager']) {
                $assBrandManager = $usersT->fetchById($cinp['assistant_brand_manager'], true);
            }

            if (!$artDirector && $cinp['art_director']) {
                $artDirector = $usersT->fetchById($cinp['art_director'], true);
            }

            if (!$projectCategory && $cinp['project_category_id']) {
                $projectCategory = $projectCategoriesT->fetchById($cinp['project_category_id'], true);
            }

            if ($cinp['tier'] !== null) {
                $capRoutingFlags[] = "Tier {$cinp['tier']}";
            }

            if ($cinp['clean_proofing']) {
                $capRoutingFlags[] = 'CAP ROUTING';
            }
        }
        $found_related = true;
        $i++;
    }

    $userID = $User->id;
    $userPrefs = new MessagingUserPreferences($userID);
    $show_not_in_proof = $userPrefs->show_not_in_proof;
    $is_approval_override = false;
    $totalGroupStatuses = null;

    if ($is_licensor) {
        $show_not_in_proof = false;
        if (stripos($obj->file_name, 'approvaloverride') !== false) {
            $is_approval_override = true;
        }
    } else if (!$is_common) { // todo: HACK for is common
        if (empty($proofs_code_) || empty($proofs_side_))
            header("Location: selectProofSet.php");

        $totalGroupStatuses = $proofSets->fetchTotalGroupStatuses($proofing_by, $proofing_by_spec_, $proofs_project_code, $proofs_code_, $proofs_side_);

        if ($totalGroupStatuses
                && isset($totalGroupStatuses['versions_ps_id_arr'])
                && !in_array($obj->id, $totalGroupStatuses['versions_ps_id_arr'])) {
            $totalGroupStatuses['versions_ps_id_arr'][] = $obj->id;
        }
    }

    if ($is_imposition_ps || $is_common) // todo: HACK for is common
        $show_not_in_proof = false;

    $is_coord = false;
    $is_topps_coord = false;

    $res_get_prod_coord = mysql_query("SELECT id FROM projects WHERE production_coordinator_topps={$userID} OR production_coordinator={$userID} OR associate_project_manager={$userID} OR project_manager_topps={$userID}");

    if (mysql_num_rows($res_get_prod_coord) > 0 || $User->hasRole('Project Manager')) {
        $is_coord = true;
    }

    $res_get_prod_coord_t = mysql_query("SELECT id FROM projects WHERE production_coordinator_topps={$userID}");
    if (mysql_num_rows($res_get_prod_coord_t) > 0)
        $is_topps_coord = true;

    if ($is_licensor)
        $return_button_txt = 'Submit Annotations';
    else
        $return_button_txt = 'Return Proof to Rex';

    if ($is_scatter_ps) //&& !empty($proofs_side_))
        $subset_details_link = null;//"../Dashboard/DashScatterDetails.php?scatter_id={$obj->imposition_id}&side={$proofs_side_}";
    else if ($is_imposition_ps && !empty($proofs_side_))
        $subset_details_link = "../Dashboard/DashImpositionDetails.php?imposition_id={$obj->imposition_id}&side={$proofs_side_}";
    else if ($proofing_by == 'Subset' && !empty($proofing_by_spec_))
        $subset_details_link = "../Dashboard/DashSubsetDetails.php?subsetId={$proofing_by_spec_}";
    else if ($proofing_by == 'Board' && !empty($proofing_by_spec_) && !empty($proofs_project_id))
        $subset_details_link = "../Dashboard/DashSubsetDetails.php?boardId={$proofing_by_spec_}&projectId={$proofs_project_id}&showByBoard=1";
    else
        $subset_details_link = null;

    $subset_retouching_company_map = array();
    $vendorsTable = new Vendors();
    $all_retouching_vendors = $vendorsTable->fetchAllRetouchingVendors()->toArray();

    foreach ($subset_retouching_company_map_ as $subset_id_ => $retouch_vendor_id) {
        if ($subset_id_ && $retouch_vendor_id) {
            $vendor_ = $vendorsTable->fetchById($retouch_vendor_id);
            if ($vendor_)
                $subset_retouching_company_map[$subset_id_] = $vendor_->toArray();
        }
    }

    $lastChosenRetouchVendorForPS = null;
    $resLastRetoucher = mysql_query("SELECT pspa.retouch_vendor FROM proof_set_pages psp INNER JOIN proof_set_page_annotations pspa ON psp.id = pspa.proof_set_page_id WHERE psp.proof_set_id = " . $obj->id . " AND pspa.retouch_vendor IS NOT NULL ORDER BY pspa.dt_added DESC LIMIT 1");
    if ($rowLastRetoucher = mysql_fetch_assoc($resLastRetoucher)) {
        $lastChosenRetouchVendorForPS = $rowLastRetoucher['retouch_vendor'];
    }

} else {
    header('location: selectProofSet.php');
    exit();
}

$annoLevelOrganizer = new AnnotationCategoryLevelOrganizer();
$timeSCache = time();

$annRootCausesT = new AnnotationRootCauses();
$annotationRootCauses = $annRootCausesT->fetchAllUserSelectable();

if ($projectCategory && $projectCategory->name === 'NBA') {
    $categoryRequiresExplanations = true;
}

if (count($capRoutingFlags)) {
    $capRoutingFlags = array_unique($capRoutingFlags);
    $capRoutingFlag = implode(' | ', $capRoutingFlags);
}

header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
        <meta http-equiv="Pragma" content="no-cache">
        <meta http-equiv="Expires" content="0">
        <title>Proof Review Center</title>
        <link href="../css/styles.css?v=<?php echo $timeSCache; ?>" rel="stylesheet" media="all" type="text/css"/>
        <link href="css/proof_review_center.css?v=<?php echo $timeSCache; ?>" rel="stylesheet" media="all" type="text/css"/>
        <link href="css/attention_box.css" media="screen" rel="stylesheet"/>
        <link href="css/image_unlocker.css" media="screen" rel="stylesheet"/>
        <script src="js/jquery-1.4.2.min.js"></script>
        <script src="js/jquery-ui-1.8.1.custom.min.js"></script>
        <script src="js/attention_box-min.js"></script>
        <script src="js/jquery.tablesorter.min.js"></script>
        <script type="text/javascript" src="js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen"/>
        <link href="../css/proof_review_center.css?v=<?php echo $timeSCache; ?>" rel="stylesheet" media="all" type="text/css"/>
        <style type="text/css">
            <?php if($is_licensor) { ?>
            .version_nm, .showAnnotationBox {
                display: none !important;
            }

            .subset_nm {
                display: block;
            }

            .anno_wrap:hover {
                cursor: pointer;
            }
            <?php } ?>

            <?php if($is_licensor || $is_approval_override) echo ".popup_comment_thread { display: none !important; }"; ?>
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <!-- START CONTENT -->
    <div id="content">
        <div id="proof_top_info">
            <h2 style="font-family: Verdana; display: inline; font-size: 11px; text-transform: none;"><?php echo ($is_imposition_ps) ? 'Proofset Type:' : 'Proofing by:'; ?> </h2>
            <?php
            if ($is_approval_override) {
                echo 'Approval Override';
            } else if ($is_licensor) {
                echo 'Licensor';
            } else if ($is_scatter_ps) {
                echo 'Scatter proofset';//"<a target='_blank' href='../Dashboard/DashScatterDetails.php?scatter_id={$obj->imposition_id}&side={$proofs_side_}'>Scatter proofset</a>";
            } else if ($is_imposition_ps) {
                echo "<a target='_blank' href='../Dashboard/DashImpositionDetails.php?imposition_id={$obj->imposition_id}&side={$proofs_side_}'>Imposed proofset</a>";
            } else {
                echo $proofing_by;
            }
            ?>
            <br/>
            <h2 style="font-family: Verdana; display: inline; font-size: 11px; text-transform: none;">Proofset
                name: </h2>
            <?php echo $filename; ?>

            <a style="float: right; margin-left: 10px;" title="Messaging Center" href="../Messaging/message_send.php">
                <img style="width: 16px;" title="Messaging Center" src="../images/messages_center.png"/>
            </a>
            <?php if (!$is_licensor) { ?>
                <a style="float: right; margin-left: 5px;" title="Proof History" alt="Proof History"
                   href="proofBase.php?id=<?php echo $proofSetId; ?>">
                    <img style="width: 16px;" src="../images/info.png"/>
                </a>
                <?php if ($subset_details_link) { ?>
                    <a style="float: right; margin-right: 5px;" title="Subset Details" target="_blank"
                       href="<?php echo $subset_details_link; ?>">
                        <img style="width: 16px;" src="../images/icons/board.png"/>
                    </a>
                <?php } ?>
                <?php if (!$is_common) { // todo: HACK for is common ?>
                    <table cellpadding="0" cellspacing="0" id="proof_info">
                        <thead>
                        <tr>
                            <th title="Total" alt="Total">Total</th>
                            <th title="Approved" alt="Approved">Approved</th>
                            <th title="Rejected" alt="Rejected">Rejected</th>
                            <th title="Undecided" alt="Undecided">Undecided</th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr>
                            <td><?php echo $totalInSet; ?></td>
                            <td><?php echo $totalApprovedInSet; ?></td>
                            <td><?php echo $totalRejectedInSet; ?></td>
                            <td><?php echo $totalUndecidedInSet; ?></td>
                        </tr>
                        </tbody>
                    </table>
                <?php } ?>
                <br/>
                <?php if (!$is_imposition_ps && !$is_common) { // todo: HACK for is common ?>
                    <h2 style="font-family: Verdana; display: inline; font-size: 11px; text-transform: none;">Proofgroup
                        name: </h2>
                    <?php echo "{$proofing_by_spec}_{$proofs_code_}_{$proofs_side_}"; ?>
                    <br/>
                <?php } ?>
                <?php if ($round_num != 0 && !$is_imposition_ps) { ?>
                    <h2 style="font-family: Verdana; display: inline; font-size: 11px; text-transform: none;">
                        Round: </h2>
                    <?php echo "{$round_num}"; ?>
                <?php } ?>
            <?php } else {
                if ($is_approval_override)
                    $txt_disp = 'an approval override';
                else
                    $txt_disp = 'a licensor';
                ?>
                <div id="proof_info_right">
                    <b>This is <?php echo $txt_disp; ?> proof
                        set<?php echo (!empty($obj->username)) ? ' by ' . $obj->username : ''; ?>.</b>
                </div>
            <?php } ?>
            <?php
            if ($is_imposition_ps && !$is_scatter_ps) {
                $impoDesc = $obj->proof_set_log;
                require_once('../includes/class.Forms.php');

                if (empty($impoDesc)) {
                    $impoDesc = 'No description provided';
                } else if (Form::isImpositionDescriptionNewForm($impoDesc)) {
                    $formsT = new Forms();
                    $form = $formsT->fetchByImpositionDescription($impoDesc);

                    if ($form) {
                        $impoDesc = $form->description_alt;
                    } else if (!empty($obj->imposition_id)) {
                        $psImpoId = (int)$obj->imposition_id;

                        if ($psImpoId) {
                            $resImpo = mysql_query("select description from imposition where id = {$psImpoId} limit 1");
                            $rowImpo = mysql_fetch_assoc($resImpo);

                            if ($rowImpo && $rowImpo['description']) {
                                $impoDesc = trim($rowImpo['description']);
                            }
                        }
                    }
                }

                echo "<h2 style=\"font-family: Verdana; display: inline; font-size: 11px; text-transform: none;\">Imposition Description: </h2> " . wordwrap($impoDesc, 85, "<br />\n");

                echo "<br/>";

                if (empty($obj->note)) {
                    $obj->note = 'None given';
                }

                echo "<h2 style=\"font-family: Verdana; display: inline; font-size: 11px; text-transform: none;\">Operator Note: </h2> " . wordwrap($obj->note, 85, "<br />\n");
            }
            ?>
        </div>
        <div id="proof-owner-banner">
            <div>
                <table id="proof-owner-table">
                    <thead>
                    <tr>
                        <th>Editor</th>
                        <th>ABM</th>
                        <th>Art Dir</th>
                        <th>Contacts</th>
                        <th>Assignment Log</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <tr>
                        <td><?php if ($editor) echo $editor->getFullName(); ?></td>
                        <td><?php if ($assBrandManager) echo $assBrandManager->getFullName(); ?></td>
                        <td><?php if ($artDirector) echo $artDirector->getFullName(); ?></td>
                        <td><a target="_blank"
                               href="../ContactLists/index.php?projectCode=<?php echo $projectCode; ?>&contactListSearch=">Contact
                                Lists</a></td>
                        <td>
                            <span id="load-assignment-log">View Log</span>
                        </td>
                        <td class="cap-routing-flag">
                            <?php echo $capRoutingFlag; ?>
                        </td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <div id="assignment-log-container">
                <div>
                    <span id="close-assignment-log">Close Log</span>
                </div>
                <table id="assignment-log-table">
                    <thead>
                    <tr>
                        <th>Time</th>
                        <th>To</th>
                        <th>By</th>
                    </tr>
                    </thead>
                    <tbody id="assignment-log-body"></tbody>
                </table>
            </div>
        </div>
        <!-- START SECONDARY CONTENT -->
        <div class="secondary_content">
            <!-- START SIDEBAR -->
            <div class="sidebar">
                <?php if (!$is_licensor) { ?>
                    <a id="select_all" class="button2" href="javascript:;" title="">Select All</a>
                    <a id="select_none" class="button2" href="javascript:;" title="">Select None</a>
                    <a id="select_undecided" class="button2" href="javascript:;" title="">Select Undecided</a>
                    <a id="select_annotated" class="button2" href="javascript:;" title="">Select Annotated</a>
                    <a id="show_selected" class="button2" href="javascript:;" title="">Show Selected</a>
                    <a id="hide_selected" class="button2" href="javascript:;" title="">Hide Selected</a>
                    <hr class="proof_side"/>
                <?php } ?>
                <?php if ($is_licensor) { ?>
                    <a id="approve_selected" class="button2" href="javascript:;" title="">Approve Annotation</a>
                    <a id="reject_selected" class="button2" href="javascript:;" title="">Reject Annotation</a>
                    <a id="pending_selected" class="button2" href="javascript:;" title="">Not Sure</a>
                <?php } else { ?>
                    <a id="approve_selected" class="button2" href="javascript:;" title="">Approve Selected</a>
                    <a id="reject_selected" class="button2" href="javascript:;" title="">Reject Selected</a>
                    <a id="pending_selected" class="button2" href="javascript:;" title="">Undecide Selected</a>
                    <a id="verify_selected" title="This will verify all open annotations not in this proof for the CPS."
                       class="button2" href="javascript:;" title="">Verify Selected</a>
                <?php } ?>
                <hr class="proof_side"/>
                <?php if (!$is_licensor) { ?>
                    <span class="proof_label">Bulk Annotations</span>
                    <a class="button2 showAnnotationBox fromBulkAnnotation" href="javascript:;" title="">Create Bulk Anno</a>
                <?php } ?>

                <span id="assign_to_holder">
                <select id="assign_proof_to">
                    <option value="0">Route to:</option>
					<option value="24">Kevin Rio</option>
                    <?php
                    $usersWithProofRole = $Login->getAllUsersWithProofRole();
                    while ($proofUserRow = mysql_fetch_assoc($usersWithProofRole)) {
                        if ($proofUserRow['user_id'] != $UserID)
                            echo "<option value='{$proofUserRow['user_id']}'>{$proofUserRow['first_name']} {$proofUserRow['last_name']}</option>";
                    }
                    ?>
                </select>
                <a id="assign_proof" class="button2" href="javascript:;" title="">Assign Proof</a>
            </span>

                <?php if (false && !$is_licensor) { ?>
                    <div id="standard_toggle_wrapper">
                        <a id='disable_templates' class='button2' href='javascript:;'>Disable Stnd Annos</a>
                        <a id='enable_templates' class='button2' href='javascript:;'>Enable Stnd Annos</a>
                    </div>
                <?php } ?>
            </div>
        </div>
        <div id="main_content">
            <?php
            if ($is_imposition_ps && !$is_scatter_ps) {
                $requests = $requestsTable->fetchByImpositionIdAndSide($obj->imposition_id, $proofs_side_, 0);
                ?>
                <div style="<?php if (!count($requests)) echo "display: none;"; ?>" id="additionalRequestsListings">
                    <h5>Imposition Annotations</h5>
                    <ol id="requestsList">
                        <?php
                        foreach ($requests as $request) {
                            if ($request->proof_set_id == $obj->id) {
                                $request->get_request_with_details(true, true);
                            }

                            echo "<li>" . $request->request_with_details . "</li>";
                        }
                        ?>
                    </ol>
                </div>
                <?php
            }

            if ($pages_not_ripped_in_proof && count($pages_not_ripped_in_proof)) {
                ?>
                <div id="pagesNotRippedInProofListings">
                    <h5>Pages Not Composed In Proof</h5>
                    <span class='small_example_text'>These pages cannot be reviewed until they are composed. They will be removed from the proof if left uncomposed when it is returned.</span>
                    <ol style="margin-left: 18px;">
                        <?php
                        foreach ($pages_not_ripped_in_proof as $pspnr) {
                            echo "<li>{$pspnr['project_code']}_{$pspnr['topps_card_id']}{$pspnr['card_panel_code']}{$pspnr['card_panel_side']}</li>";
                        }
                        ?>
                    </ol>
                </div>
                <?php
            }
            ?>
            <div id="table_results">
                <!-- START TABLE -->
                <table id="table_res">
                    <thead>
                    <tr>
                        <th width="15"></th>
                        <th width="10"></th>
                        <th width="90">Card</th>
                        <th>Annotations</th>
                        <th <?php echo ($is_licensor) ? "width=\"40\"" : "width=\"6\""; ?>></th>
                    </tr>
                    </thead>
                    <tbody id="rowsContainer">

                    </tbody>
                </table>
            </div>

            <div id="proof_bottom_links">
                <?php if (!$is_licensor) { ?>
                    <?php if (!$is_imposition_ps) { ?><a id="toggle_not_in_proof" class="button2" href="javascript:;">Hide
                        Not In PS</a><?php } ?>
                    <a id="reload_proof" class="button2" href="javascript:;" title="">Reload PS</a>
                    <a id="show_closed_annotations" class="button2 wide" href="javascript:;" title="">Show Closed
                        Annos</a>
                    <a id="show_comments" class="button2 wide" href="javascript:;" title="">Hide Comments</a>
                    <a id="export_to_csv" class="button2" href="javascript:;" title="">CSV</a>

                    <?php
                    if ($is_imposition_ps && !$is_scatter_ps) {
                        echo "<a id=\"showRequestBox\" title='Add an imposition annotation to this proof set' class=\"button2\" href=\"javascript:;\">Add Impo Annotation</a>";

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
                <?php } ?>

                <a id="return_proof_to_rex" class="button2" href="javascript:;"
                   title="Return Proof"><?php echo $return_button_txt; ?></a>

                <?php if ($is_topps_coord || $userID == 1 || $userID == 12 || $userID == 24) { ?>
                    <br/>
                    <div style="text-align: right; margin-top: 15px;">
                        <label>Approve w/ Corx</label>
                        <input type="checkbox" <?php if ($is_approved_w_corx) echo " checked='checked' "; ?>
                               id="approve_all_with_corx"
                               title="Set ALL annotations in this proof set to approved with corrections"/>
                    </div>
                <?php } ?>

                <?php if ($is_topps_coord || $User->hasRole('System Administrator') || $User->hasRole('Project Manager')) { ?>
                    <div style="text-align: right; margin-top: 10px;">
                        <label for="ignore_unlocked_images">Ignore Unlocked Images</label>
                        <input type="checkbox" id="ignore_unlocked_images" name="ignore_unlocked_images" value="1"
                               onclick="return confirmUnlockedImages();"/>
                    </div>
                <?php } ?>

                <?php if ($this_proof_returned) { ?>
                    <br/><p style='margin-left: 15px;'><b>This proof has been returned.</b></p>
                <?php } else {
                } ?>
            </div>

            <div id="bottom_rects">
                <?php if (!$is_licensor) { ?>
                    <div id="globalAnnotationsWrapper">
                        <h5>Bulk Annotation Instances</h5>
                        <ol id="globalAnnotationList"></ol>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
    <script src="js/comment_thread.js"></script>
    <script src="js/card_panel_side_annotation.js?v=<?php echo $timeSCache; ?>"></script>
    <script src="js/card_panel_side_annotation_comment.js"></script>
    <script src="js/multi_level_category_selector.js?v=<?php echo $timeSCache; ?>"></script>
    <script src="../script/refresh_licensor.js"></script>
    <script type="text/javascript">
        var clickedReturned = false;
        var pages_not_in_proof = "", annotations_to_verify_in_current = [];

        var show_not_in_proof = <?php echo ($show_not_in_proof) ? "true" : "false"; ?>;
        var is_licensor, is_imposed, image_accept, image_reject, image_pending, is_coord = false,
            current_page_name = 'topps_review';
        var proofSetIdMain = <?php echo $proofSetId; ?>, trigger_show_comments = true, reload_with_subject = false;
        var not_in_proof_reminded = false, show_comments = true, show_closed_annos = false,
            userID = <?php echo $userID; ?>, anno_com_box_for = 0;
        var force_template_choise = false,
            use_template_view = false;
        var subset_retouching_company_map = <?php echo json_encode($subset_retouching_company_map); ?>;
        var psp_id_subset_id_map = <?php echo json_encode($psp_id_subset_id_map); ?>;
        var all_retouching_vendors = <?php echo json_encode($all_retouching_vendors); ?>;
        var lastChosenRetouchVendorForPS = <?php echo json_encode($lastChosenRetouchVendorForPS); ?>;
        var annoCategoriesByParent = <?php echo json_encode($annoLevelOrganizer->getCategoriesByParent()); ?>;
        var annoCategories = <?php echo json_encode($annoLevelOrganizer->getCategories()); ?>;
        var annoRootCauses = <?php echo json_encode($annotationRootCauses->toArray()); ?>;
        var PSPPickups = [];
        var proofRoundNum = <?php echo (int)$round_num; ?>;
        var categoryRequiresExplanations = <?php echo json_encode($categoryRequiresExplanations); ?>;

        $(document).ready(function () {
            var is_proof_review_center = true;
            var has_approved_cps = false;

            if (use_template_view)
                $('#enable_templates').hide();
            else
                $('#disable_templates').hide();

            <?php
            if ($is_licensor) {
                $image_accept = "thumbs_up.png";
                $image_reject = "thumbs_down.png";
                $image_pending = "thumbs_pending.png";
                echo "is_licensor = true; \n";
                echo "image_accept = \"thumbs_up.png\"; \n";
                echo "image_reject = \"thumbs_down.png\"; \n";
                echo "image_pending = \"thumbs_pending.png\"; \n";

            } else {
                $image_accept = "green_check.gif";
                $image_reject = "red_x.png";
                $image_pending = "yellow_ex.png";
                echo "is_licensor = false; \n";
                echo "image_accept = \"green_check.gif\"; \n";
                echo "image_reject = \"red_x.png\"; \n";
                echo "image_pending = \"yellow_ex.png\"; \n";
            }

            if ($is_imposition_ps) {
                echo "is_imposed = true; \n";
            } else {
                echo "is_imposed = false; \n";
            }

            if ($is_imposition_ps || $is_licensor) {
                if ($is_coord)
                    echo "is_coord = true; \n";
            }
            ?>
            <?php
            $annotations_to_verify_in_current = array();
            // show card factory status
            if ($found_related) {

                if ($first_card['card_panel_side'] == 'F') {
                    $side = 'Fr';
                } else if ($first_card['card_panel_side'] == 'B') {
                    $side = 'Bk';
                }

                $card_panels_sides_in_current_group = array();

                foreach ($card_panel_ids_in_proof as $cp_pr) {
                    if (!empty($cp_pr['card_panel_id']))
                        $card_panels_sides_in_current_group[] = CardPanelSide::get_card_panel_side($cp_pr['card_panel_id'], $cp_pr['card_panel_side']);
                }

                /*if ($is_imposition_ps) {
                    $card_panels_sides_in_current_group = array();

                    foreach ($card_panel_ids_in_proof as $cp_pr) {
                        if (!empty($cp_pr['card_panel_id']))
                            $card_panels_sides_in_current_group[] = CardPanelSide::get_card_panel_side($cp_pr['card_panel_id'], $cp_pr['card_panel_side']);
                    }
                } else {
                    $card_panels_sides_in_current_group = CardPanelSide::get_all_card_panel_sides_group(strtolower($proofing_by), $proofing_by_spec_, $first_card['card_panel_code'], $first_card['card_panel_side'], $proofs_project_id, true);
                }*/

                foreach ($card_panels_sides_in_current_group as $cps_in_g) {

                    $proof_set_id = "";
                    $annotations = array();
                    $image = "";
                    $page_num = "";
                    $proof_site = '';
                    $cps_version = '';
                    $status_class = '';

                    if ($cps_in_g->composed) {
                        if ($first_card['proof_set_id'] == $cps_in_g->latest_proof_set_page['proof_set_id']
                                || in_array($cps_in_g->latest_proof_set_page['topps_card_id'], $topps_cards_in_proof)) {

                            foreach ($cps_in_g->annotations as $anno) {
                                if (in_array($anno->proof_set_page_id, $page_ids_in_proof)) {
                                    continue;
                                }
                                $a_n = $anno->get_verify_prc_span();
                                if (!empty($a_n)) {
                                    $a_n = str_replace(array("\r\n", "\n", "\r"), '', $a_n);
                                    $annotations_to_verify_in_current["{$cps_in_g->card_id}_{$cps_in_g->card_panel_code}_{$cps_in_g->card_panel_side}"][$anno->id] = $a_n;
                                }
                            }

                            continue;
                        }

                        if ($cps_in_g->latest_proof_set_page['date_checked_in'] == '0000-00-00 00:00:00') {
                            $proof_site = "proofReviewCenter";
                        } else {
                            $proof_site = "getProofSetAnnotations";
                        }

                        if ($cps_in_g->latest_proof_set_page['status'] == 'P') {
                            $image = "<img src='../images/{$image_pending}'/>";
                        } else if ($cps_in_g->latest_proof_set_page['status'] == 'A') {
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

                    foreach ($cps_in_g->annotations as $anno) {
                        $a_n = $anno->get_verify_prc_span();
                        if (!empty($a_n)) {
                            $a_n = str_replace(array("\r\n", "\n", "\r"), '', $a_n);
                            $annotations[] = $a_n;
                        }
                    }

                    $annos = "";
                    if (count($annotations) > 0) {
                        foreach ($annotations as $a_n) {
                            $annos .= $a_n;
                        }
                    } else {
                        $annos = "No annotations to verify.";
                    }

                    $page_to_add = "<tr class=\"not-in-proof {$status_class}\"><td><a class=\"light-link\" target=\"_blank\" href=\"{$proof_site}.php?id={$proof_set_id}\">{$proof_set_id}</a></td><td>{$image}</td><td><a class=\"light-link tcid_remind\" target=\"_blank\" href=\"../Dashboard/DashPageHistory.php?cardId={$cps_in_g->card_id}&panelCode={$first_card['card_panel_code']}&panelSide={$first_card['card_panel_side']}\">{$cps_in_g->topps_card_id}</a>-{$first_card['card_panel_code']}-{$side}{$page_num} {$cps_version}</td><td>{$annos}</td><td></td></tr>";

                    echo "\n pages_not_in_proof += \"" . addslashes($page_to_add) . "\";";
                }
            }

            if (!$is_licensor) {
                echo "\n annotations_to_verify_in_current = " . json_encode($annotations_to_verify_in_current) . ";";
            }
            ?>

            $.ajax({
                type: "POST",
                cache: false,
                url: "class.ProofReview.php",
                data: "showAll=1&proofSetID=<?php echo $proofSetId; ?>",
                dataType: "html",
                success: function (msg) {
                    let rowsContainer = $("#rowsContainer")
                    rowsContainer.empty();
                    rowsContainer.append(msg);
                    rowsContainer.append(pages_not_in_proof);

                    update_current_with_non_verified_annos();

                    if (!show_not_in_proof) {
                        $(".not-in-proof").css("display", "none");
                        $("#toggle_not_in_proof").text("Show Not In PS");
                    }

                    $("#table_res").tablesorter({sortList: [[2, 0]]});

                    <?php
                    if ($found_related && $proof_by_board) {
                        echo "$('.subset_nm').fadeIn();";
                    }
                    ?>

                    if (trigger_show_comments) {
                        show_or_hide_comments('show');
                    }

                    trigger_show_comments = false;
                    $("a.grouped_elements").fancybox({'type': 'image'});
                    //set_input_auto_grow();
                    get_globals_for_proof();

                    getPSPPickups(function () {
                        renderPSPPickups();
                    });
                }
            });

            $('#load-assignment-log').click(loadAssignmentLog)
            $('#close-assignment-log').click(closeAssignmentLog)
        });

        $('.add_anno_com').live('click', function () {
            var ann = $(this);
            var anno_id = ann.attr('id').split('_').pop();
            var off = ann.offset();
        });

        $("#assign_proof").click(function () {

            var assignToUserId = $("#assign_proof_to").val();

            $('#assign_proof_to').fadeOut();
            $('#assign_proof').fadeOut();

            if (assignToUserId != "0") {
                $.ajax({
                    type: "POST",
                    url: "class.ProofReview.php",
                    data: "assignProof=1&userID=" + assignToUserId + "&proofSetID=<?php echo $proofSetId; ?>",
                    dataType: "html",
                    success: function () {
                    }
                });

                $("#assign_to_holder").empty().append("<p>Proof has been assigned.</p>").fadeIn("fast");
            }
        });

        $("#toggle_not_in_proof").click(function () {
            if (show_not_in_proof) {
                show_not_in_proof = false;
                $(".not-in-proof").fadeOut('fast');
                $("#toggle_not_in_proof").text("Show Not In PS");
                var state = 0;
            } else {
                show_not_in_proof = true;
                $(".not-in-proof").fadeIn('fast');
                $("#toggle_not_in_proof").text("Hide Not In PS");
                var state = 1;
            }

            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "toggle_show_not_in_proof=<?php echo $userID; ?>&toggle_state=" + state + ""
            });
        });

        $('#show_closed_annotations').click(function () {
            if (show_closed_annos === true) {
                show_or_hide_annos('hide');
            } else {
                show_or_hide_annos('show');
            }
        });

        function show_or_hide_annos(to_do) {
            if (to_do === 'hide') {
                show_closed_annos = false;
                $('.verified').hide();
                $('#show_closed_annotations').text('Show Closed Annotations');
            } else {
                $('.verified').show().css({display: 'block'});
                show_closed_annos = true;
                $('#show_closed_annotations').text('Hide Closed Annotations');
            }
        }

        $('#approve_all_with_corx').change(function () {
            if ($(this).is(':checked'))
                var type = 'approved_all_in_ps_with_corx';
            else
                var type = 'unapprove_all_in_ps_with_corx';

            $.ajax({
                type: "POST",
                url: "class.MiscProof.php",
                data: type + "=<?php echo $proofSetId; ?>&user_id=<?php echo $userID; ?>"
            });
        });

        function has_approved_cps() {
            if ($("#rowsContainer").find(".approved-original-cps").length > 0) {
                return true;
            }
            return false;
        }

        function has_approved_licensor() {
            var res, ret;
            $("#rowsContainer").find(".image").each(function () {
                res = $(this).attr('src').indexOf('thumbs_up');
                if (res != -1) {
                    ret = true;
                }
            });
            if (ret == true) {
                return true;
            }
            return false;
        }

        function is_cps_and_licensor_approved() {
            var res, ret;
            $("#rowsContainer").find('tr').not('.not-in-proof').each(function () {
                if ($(this).find(".approved-original-cps").length > 0) {
                    res = $(this).find(".image").attr('src').indexOf('thumbs_up');
                    if (res != -1) {
                        ret = true;
                    }
                }
            });
            if (ret == true) {
                return true;
            }
            return false;
        }

        function is_rejected_and_imposed() {
            var res, ret = false;
            $("#rowsContainer").find('tr').not('.not-in-proof').each(function () {
                res = $(this).find(".image").attr('src').indexOf('red_x.png');
                if (res != -1) {
                    ret = true;
                }
            });

            if (ret)
                return true;
            else
                return false;
        }

        function remind_to_show(remind_show) {
            var cards_to_remind = '';
            $(remind_show).each(function () {
                cards_to_remind = cards_to_remind + $(this).find('td > a.tcid_remind').html() + ', ';
            });
            cards_to_remind = cards_to_remind.substring(0, cards_to_remind.length - 2);
            var warning_str = "Have you placed a reminder to show these missing cards [" + cards_to_remind + "] with the next proof round?";
            AttentionBox.showMessage(warning_str, {
                modal: true,
                buttons:
                    [
                        {caption: "Yes I Have", cancel: true},
                        {caption: "No, please enter it for me"},
                        {caption: "Dont return proofset"}
                    ],
                callback: function (action, inputs) {
                    if (action == "CANCELLED") {
                        not_in_proof_reminded = true;
                        $("#return_proof_to_rex").trigger('click');
                    } else if (action == "No, please enter it for me") {
                        add_additional_request('<?php echo $proofSetId; ?>', "Please show [" + cards_to_remind + "] next round.", false);
                        not_in_proof_reminded = true;
                        $("#return_proof_to_rex").trigger('click');
                    } else if (action == "Dont return proofset") {
                        return;
                    }
                }
            });
        }

        $(".verify_anno").live('change', function () {
            var id = $(this).parent().attr('id').split('_').pop();

            if ($(this).is(':checked')) {
                var verify = 1;
            } else {
                var verify = 0;
            }

            verify_anno(id, verify);
        });

        $("#verify_selected").live('click', function () {
            var ids = "";
            var selected_pages = $("#rowsContainer").find('input.page_chk:checked').each(function () {
                $(this).closest('tr').find('.notverified').each(function () {
                    ids += $(this).attr('id').split('_').pop() + ',';
                });
            });

            ids = $.trim(ids.substring(0, ids.length - 1));

            if (ids == "") {
                alert('Please select pages to verify.');
                return;
            }

            verify_anno(ids, 1);
        });

        $("#show_comments").live('click', function () {
            if (show_comments === true) {
                show_or_hide_comments('hide');
            } else {
                show_or_hide_comments('show');
            }
        });

        function show_or_hide_comments(to_do) {
            if (to_do == 'hide') {
                show_comments = false;
                $('.notes_comments_wrapper').hide();
                $("#show_comments").text('Show Comments');
            } else {
                show_comments = true;
                $('.notes_comments_wrapper').show();
                $("#show_comments").text('Hide Comments');
            }
        }

        function update_current_with_non_verified_annos() {
            $.each(annotations_to_verify_in_current, function (k, v) {
                $.each(v, function (k2, v2) {
                    $('#tcidlink_' + k).parent().parent().find('td:eq(3)').append(v2);
                });
            });
        }

        function verify_anno(id, verify) {
            var ver_sel = $("#verify_selected").clone();
            $("#verify_selected").text('Verifying...').attr('id', 'ver_selected');
            var ids = id.split(',');
            show_loading_modal("Verifying...");

            $.ajax({
                type: "POST",
                url: "class.MiscProof.php",
                data: "verify_annotation=" + id + "&return_cps=0&verified_by=<?php echo $userID; ?>&verify=" + verify,
                success: function () {
                    $.each(ids, function () {
                        var annoid_ = this;
                        var anno_obj = $('#verifyannoid_' + annoid_);

                        if (verify === 1) {
                            anno_obj.removeClass('notverified').addClass('verified');
                            anno_obj.find('.verify_anno').remove();
                            anno_obj.prepend('<input type="checkbox" checked="checked" class="verify_anno" title="Click to unverify annotation">');
                        } else {
                            anno_obj.removeClass('verified').addClass('notverified');
                            anno_obj.find('.verify_anno').remove();
                            anno_obj.prepend('<input type="checkbox" class="verify_anno" title="Click to verify annotation">');
                        }

                        update_annos_to_verify_arr(annoid_, anno_obj);
                    });

                    if (show_closed_annos === true)
                        show_or_hide_annos('show');
                    else
                        show_or_hide_annos('hide');

                    $("#ver_selected").replaceWith(ver_sel);

                    hide_loading_modal();
                }
            });
        }

        function update_annos_to_verify_arr(annoid_, anno_obj) {
            var found_anno = false;

            $.each(annotations_to_verify_in_current, function (k1, v1) {
                $.each(v1, function (k, v) {
                    if (k == annoid_) {
                        annotations_to_verify_in_current[k1][k] = $('<div>').append(anno_obj.clone()).remove().html();
                        found_anno = true;
                        return false;
                    }
                });

                if (found_anno === true)
                    return false;
            });
        }

        function assign_to_prod_coord() {
            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "assign_to_production_coord=<?php echo $proofs_project_id; ?>&atpc_set=<?php echo $proofSetId; ?>",
                dataType: "text",
                success: function (msg) {
                    window.location = "selectProofSet.php#<?php echo $proofSetId; ?>";
                }
            });
        }

        $("#return_proof_to_rex").live("click", function () {
            $("#assign_proof").hide();
            $("#return_proof_to_rex").hide();

            if (is_licensor && !is_coord && is_cps_and_licensor_approved()) {
                alert("This licensor proof set contains an approved CPS. It has been assigned to the production coordinator.");
                assign_to_prod_coord();
                return;
            } else if (is_imposed && !is_coord) {
                alert("This proofset has been assigned to the production coordinator per imposed proofset rules.");
                assign_to_prod_coord();
                return;
            }

            var popup_html = $('<div/>')
                .append('<img style="width: 16px;" id="prc_loading" src="../images/spinner.gif"/>')
                .append("&nbsp;&nbsp;<b>Returning proof...</b>");

            $.fancybox(
                popup_html.html(),
                {
                    'autoDimensions': false,
                    'width': 175,
                    'height': 45,
                    'modal': true
                }
            );

            if (clickedReturned == false) {
                clickedReturned = true;

                ignore_unlocked_images = '';
                if ($('#ignore_unlocked_images').is(':checked')) {
                    ignore_unlocked_images = '&ignore_unlocked_images=1';
                }

                $.ajax({
                    type: "POST",
                    url: "class.ProofReview.php",
                    data: "returnProofToRex=1&proofSetID=<?php echo $proofSetId; ?>" + ignore_unlocked_images,
                    dataType: "text",
                    success: function (msg) {
                        msg = $.trim(msg);
                        if (msg.indexOf("Return Proof") != -1) {
                            <?php if($proof_from_cumulus && TCF_APP_ENV == 'PROD') { ?>
                            window.location = "https://dam.rex3.com/rexthree/ShowCheckin.jsp?recordId=<?php echo htmlentities($cumulus_record_id); ?>&url=<?php echo urlencode('http://toppscardfactory.rex3.com/ProofReviewCenter/selectProofSet.php'); ?>";
                            <?php } else { ?>
                            window.location = "selectProofSet.php";
                            <?php }  ?>
                        } else if (msg == "starred") {
                            AttentionBox.showMessage("Please resolve and delete starred queries before returning the proof.",
                                {
                                    modal: true
                                });

                            $("input:checkbox").each(function () {
                                $(this).parent().parent().find(".starImage").parent().css('background', 'red');
                            });
                        } else if (msg.indexOf("alredyReturned") != -1) {
                            window.location = "selectProofSet.php";
                        } else if (msg.indexOf("Unlocked images must be locked before returning this proof set:") != -1) {
                            AttentionBox.showMessage(
                                msg,
                                {modal: true}
                            );
                        } else {
                            AttentionBox.showMessage("Please set all pages in the proof to an accepted or rejected state and ensure that rejected cards have an annotation before returning it.",
                                {
                                    modal: true
                                });

                            $('.page_chk').each(function () {
                                var page_ = $(this).parent().parent();
                                var image_src_ = page_.children().children(".image").attr('src');

                                if (image_src_ == "../images/" + image_pending) {
                                    $(this).parent().css('background-color', 'red');
                                } else if (image_src_ == "../images/" + image_reject
                                    && page_.find(".anno_wrap").not('.STET').length == 0
                                    && page_.find('.notverified').length == 0) {
                                    $(this).parent().css('background-color', 'red');
                                } else {
                                    $(this).parent().css('background-color', 'white');
                                }
                            });
                        }

                        hide_loading_modal();
                        $("#return_proof_to_rex").show();
                        $("#assign_proof").show();
                        clickedReturned = false;
                    }
                });
            }
        });

        $("#reload_proof").click(reload_proof);

        function reload_proof() {
            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "showAll=1&proofSetID=<?php echo $proofSetId; ?>",
                dataType: "html",
                success: function (msg) {

                    $("#rowsContainer").empty().append(msg);
                    $("#rowsContainer").append(pages_not_in_proof);
                    update_current_with_non_verified_annos();
                    if (!show_not_in_proof) {
                        $(".not-in-proof").css("display", "none");
                        $("#toggle_not_in_proof").text("Show Not In PS");
                    }
                    var usersTable = $("#table_res");
                    usersTable.trigger("update")
                        .trigger("sorton", [usersTable.get(0).config.sortList])
                        .trigger("appendCache")
                        .trigger("applyWidgets");

                    $("a.grouped_elements").fancybox({'type': 'image'});
                    if (trigger_show_comments == true || show_comments == true)
                        show_or_hide_comments('show');
                    trigger_show_comments = false;
                    if (reload_with_subject) {
                        var multi_subs = get_multi_subjects(reload_with_subject.proofSetPagesID);
                        show_multi_subject($('#' + reload_with_subject.proofSetPagesID), reload_with_subject.proofSetPagesID, multi_subs);
                    }
                    reload_with_subject = false;
                    //set_input_auto_grow();
                }
            });
        }

        $(".image").live('click', function () {

            var proofSetPagesID = $(this).parent().parent().attr('id');
            var img = $(this).attr("src");
            var psp_row_id_children = $("#" + proofSetPagesID).children();

            if (img == "../images/" + image_pending) {
                $.ajax({
                    type: "POST",
                    url: "class.MiscProof.php",
                    data: "check_annotations_exist_from_page=" + proofSetPagesID,
                    success: function (msg) {
                        if (msg == "exists" && !is_licensor) {
                            $.ajax({
                                type: "POST",
                                url: "class.ProofReview.php",
                                data: "reject=1&rejectedIDs=" + proofSetPagesID + "",
                                dataType: "html",
                                success: function (msg) {

                                }
                            });
                            psp_row_id_children.children(".image").attr("src", "../images/" + image_reject);
                            psp_row_id_children.children("input:checkbox").removeClass("undecided");
                        } else {

                            if (is_licensor) {
                                var data_str = "approve=1&approvedIDs=" + proofSetPagesID + "&licensor_override=1";
                            } else {
                                var data_str = "approve=1&approvedIDs=" + proofSetPagesID;
                            }

                            psp_row_id_children.children(".image").attr("src", "../images/" + image_accept).attr("title", "");
                            psp_row_id_children.children("input:checkbox").removeClass("undecided");

                            $.ajax({
                                type: "POST",
                                url: "class.ProofReview.php",
                                data: data_str,
                                dataType: "html",
                                success: function (msg) {
                                    if (msg == "Please delete annotations before approving.") {
                                        if (!is_licensor) {
                                            AttentionBox.showMessage("Please delete or verify annotations before approving.", {modal: true});
                                        }
                                    }
                                }
                            });

                        }

                    }
                });

            } else if (img == "../images/" + image_reject) {

                var dataString = "pending=1&pendingIDs=" + proofSetPagesID + "";
                $(this).attr("src", "../images/" + image_pending).attr("title", "");
                psp_row_id_children.children("input:checkbox").addClass("undecided");

            } else if (img == "../images/" + image_accept) {

                if (is_licensor) {
                    var dataString = "reject=1&rejectedIDs=" + proofSetPagesID + "&licensor_override=1";
                    $(this).attr("src", "../images/" + image_reject).attr("title", "");
                } else {
                    var dataString = "pending=1&pendingIDs=" + proofSetPagesID + "";
                    $(this).attr("src", "../images/" + image_pending).attr("title", "");
                    psp_row_id_children.children("input:checkbox").addClass("undecided");
                }
            }

            if (img != "../images/" + image_pending) {

                $.ajax({
                    type: "POST",
                    url: "class.ProofReview.php",
                    data: dataString,
                    dataType: "html",
                    success: function (msg) {

                        if (msg == "Please delete annotations before approving.") {
                            psp_row_id_children.children(".image").attr("src", img);
                            if (!is_licensor) {
                                AttentionBox.showMessage(msg, {modal: true});
                            }
                        }

                    }
                });

            }
        });

        $('#show_all_annotations').live('click', function () {
            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "showAll=1&proofSetID=<?php echo $proofSetId; ?>",
                dataType: "html",
                success: function (msg) {
                    $("#rowsContainer").empty();
                    $("#rowsContainer").append(msg);
                    $("#rowsContainer").append(pages_not_in_proof);
                    update_current_with_non_verified_annos();
                }
            });
        });

        $('.deleteAnnotation').live('click', function () {

            var anno_wrap = $(this).parent();
            var annotationID = anno_wrap.attr('id').split('_').pop();

            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "deleteAnnotation=1&annotationID=" + annotationID + "",
                dataType: "html",
                success: function (msg) {
                    if (anno_wrap.hasClass('anno_from_global')) {
                        get_globals_for_proof();
                    }
                }
            });
            remove_annotation_from_screen(annotationID);
        });

        $('.get_all_annotations_card_side').live('click', function () {

            var proofSetPagesID = $(this).parent().parent().attr('id');

            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "getAllCard=1&proofSetID=<?php echo $proofSetId; ?>&proofSetPagesID=" + proofSetPagesID + "",
                dataType: "html",
                success: function (msg) {

                    if (msg == "No additional annotations found.") {

                        AttentionBox.showMessage(msg,
                            {
                                modal: true
                            });
                    } else {

                        $("#" + proofSetPagesID).replaceWith(msg);
                    }

                }
            });
        });

        $('.refreshRow').live('click', function () {

            var proofSetPagesID = $(this).parent().parent().attr('id');

            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "refreshRow=1&proofSetID=<?php echo $proofSetId; ?>&proofSetPagesID=" + proofSetPagesID + "",
                dataType: "html",
                success: function (msg) {

                    $("#" + proofSetPagesID).replaceWith(msg);

                }
            });
        });

        $('#export_to_csv').live('click', function () {
            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "csv=1&proofSetID=<?php echo $proofSetId; ?>",
                dataType: "html",
                success: function (msg) {
                    document.location = msg;
                }
            });
        });

        function get_multi_subjects(proof_set_page_id) {
            var data;
            $.ajax({
                type: "POST",
                async: false,
                url: "class.MiscProof.php",
                data: "get_subjects_on_panel_for_prc=" + proof_set_page_id,
                dataType: "json",
                success: function (data_) {
                    data = data_;
                }
            });
            return data;
        }

        function getPSPPickups(cb) {
            var allProofSetPageIds = [];

            $('#rowsContainer > tr').each(function () {
                var $row = $(this);
                var rowId = parseInt($row.attr('id'));

                if (rowId) {
                    allProofSetPageIds.push(rowId);
                }
            });

            if (allProofSetPageIds.length > 0) {
                $.post(
                    '_get_psp_pickups.php',
                    {
                        proof_set_page_ids: allProofSetPageIds
                    },
                    function (res) {
                        PSPPickups = res;

                        if (cb && typeof cb === "function") {
                            cb();
                        }
                    },
                    'json'
                );
            }
        }

        function renderPSPPickups() {
            $.each(PSPPickups, function (pspId, pickups) {
                var $row = $('#' + pspId);

                if ($row.length) {
                    var sourceInfos = [];

                    $.each(pickups, function (pickupKey, pickupInfo) {
                        if (pickupInfo.source_name) {
                            var sourceInfo = pickupInfo.image_position + ': ' + pickupInfo.source_name;
                            var extraData = [];

                            if (pickupInfo.source_status) {
                                extraData.push(pickupInfo.source_status);
                            }

                            if (pickupInfo.pickup_type) {
                                extraData.push(pickupInfo.pickup_type);
                            }

                            if (extraData.length) {
                                sourceInfo += " (" + extraData.join(", ") + ")";
                            }

                            sourceInfos.push(sourceInfo);
                        }
                    });

                    if (sourceInfos.length) {
                        var $pickupsWrap = $("<span class='proof_set_page_pickups'>Source Images:</span>");
                        $pickupsWrap.append(sourceInfos.join(' '));
                        var $annoWrap = $row.find('.annotations_wrapper_td');
                        $annoWrap.prepend($pickupsWrap);
                    }
                }
            });
        }

        function show_multi_subject(to_insert_after, proofSetPagesID, multi_info) {
            to_insert_after.parent().find('.previous_multi_subject').removeClass("previous_multi_subject").addClass("multi_subject");
            to_insert_after.find('.multi_subject').removeClass("multi_subject").addClass("previous_multi_subject");
            $.each(multi_info, function () {
                var annos_td = $('<td></td>');
                var annos_ol = $('<ol id="cardsubjectid_' + this.card_subject_id + '" class="multi_annos_list"></ol>');
                $.each(this.annotations, function () {
                    annos_ol.append('<li>' + this.annotation + '</li>');
                });
                annos_td.append(annos_ol);
                var add_anno_cs = '<a href="javascript:;" id="csid_' + this.card_subject_id + '" title="Add Annotation" class="showAnnotationBox multi_add"><img src="../images/grey_plus.png"></a>';
                var new_row = $('<tr id="multiadd_' + proofSetPagesID + '" class="multi_row"></tr>')
                    .append('<td></td>')
                    .append('<td class="multi_add_subject_num">' + this.subject_number + '</td>')
                    .append('<td class="multi_add_full_name">' + this.full_name + '</td>')
                    .append(annos_td)
                    .append('<td>' + add_anno_cs + '</td>');
                new_row.insertAfter(to_insert_after);
                to_insert_after = new_row;
            });
            set_hash_to_val(proofSetPagesID);
        }

        function set_hash_to_val(val) {
            window.location.hash = '#' + val;
        }

        function showAnnotationInputBox(this_click_button, fromBulkAnnotation, multiAdd, star, multiSubject, newFromStar, proofSetPagesID) {
            let is_starred = "0";
            let questionString = "Enter an annotation";

            if (!multiAdd || fromBulkAnnotation || newFromStar) {
                $('.multi_row').remove();
            }

            if (star && !fromBulkAnnotation && !newFromStar) {
                is_starred = "1";
                questionString = "Enter a query.";

                AttentionBox.showMessage("" + questionString + "",
                    {
                        modal: true,
                        buttons:
                            [
                                {caption: "Cancel", cancel: true},
                                {caption: "Save"}
                            ],
                        inputs:
                            [
                                {caption: "To", value: "", required: true},
                                {caption: "Query Message", value: "", required: true}
                            ],
                        callback: function (action, inputs) {
                            if (action != "CANCELLED") {
                                var starred_to = inputs[0].value;
                                var annotationToAdd = inputs[1].value;
                                sendAnnotation(proofSetPagesID, annotationToAdd, is_starred, starred_to, "", 0, 0, 0, 0, 0);
                            }
                        }
                    });
            } else {
                if (multiSubject && !fromBulkAnnotation && !newFromStar) {
                    var multi_info = get_multi_subjects(proofSetPagesID);
                    var to_insert_after = this_click_button.parent().parent();
                    show_multi_subject(to_insert_after, proofSetPagesID, multi_info);
                } else {
                    var classes_ = "";
                    var attrs_ = "";
                    var cs_id = 0;

                    if (multiAdd) {
                        classes_ += " multi_add";
                        cs_id = this_click_button.attr('id').split('_').pop();
                    }

                    if (newFromStar) {
                        classes_ += " fromStarredQuery";
                        attrs_ += ` data-starred-query-id="${newFromStar}"`;
                    }

                    var $retoucherSelWrap = $('<div id="retouching_vendor_sel_wrap"/>');
                    var $retoucherSel = $('<select id="retouching_vendor_sel" />');
                    $retoucherSel.append('<option value="">Select a retoucher</option>');

                    $.each(all_retouching_vendors, function (k, retouching_vendor) {
                        var sel = ((!lastChosenRetouchVendorForPS && retouching_vendor.company.toLowerCase().indexOf('rex') !== -1) || retouching_vendor.id == lastChosenRetouchVendorForPS) ? 'selected' : '';
                        $retoucherSel.append('<option ' + sel + ' value="' + retouching_vendor.id + '">' + retouching_vendor.company + '</option>');
                    });

                    $retoucherSelWrap.append($retoucherSel);
                    $retoucherSelWrap.append('<span id="retouching_vendor_sel_message" />');

                    resetAnnoCategoriesCurrentParent()

                    let doesApplyMasterDefaultNo = (fromBulkAnnotation) ? '' : `checked="checked"`

                    let doesApplyMasterQ = `<div id="master-checkbox-wrap">
                        <b class="master-q">Does this apply to the master?</b>

                        <input type="radio" name="anno_master_check_entry" value="1" id="anno_master_check_entry_yes"/>
                        <label for="anno_master_check_entry_yes">Yes</label>

                        <input type="radio" name="anno_master_check_entry" value="0" id="anno_master_check_entry_no" ${doesApplyMasterDefaultNo}/>
                        <label for="anno_master_check_entry_no">No</label>
                    </div>`

                    var $rootCauseSelWrap = $('<div id="root_cause_sel_wrap"/>');
                    $rootCauseSelWrap.append('<b class="root-cause-q">Where did this annotation originate?</b>');
                    var $rootCauseSel = $('<select id="root_cause_sel" />');
                    $rootCauseSel.append('<option value=""></option>');

                    $.each(annoRootCauses, function (k, rootCause) {
                        let selText = rootCause.name

                        if (rootCause.description) {
                            selText += ` (${rootCause.description})`
                        }

                        $rootCauseSel.append('<option value="' + rootCause.id + '">' + selText + '</option>');
                    });

                    $rootCauseSelWrap.append($(`<div/>`).append($rootCauseSel));

                    let add_box_html = $('<div id="add_single_anno_div"><h6 class="annotation_enter_label">' + questionString + '</h6></div>')
                        .append('<input id="new_anno_popup" type="text"/>')
                        .append($retoucherSelWrap)
                        .append('<span id="example_annotation_output"></span>')
                        .append('<span id="retouching_vendor_name"></span>')
                        .append('<span id="retouching_vendor_id"></span>')
                        .append(doesApplyMasterQ);

                    add_box_html.append('<div id="anno_cat_level_wrap"></div>');

                    if (categoryRequiresExplanations) {
                        add_box_html.append($rootCauseSelWrap);
                    }

                    if (proofRoundNum > 3 && categoryRequiresExplanations) {
                        var $explanationWrap = $('<div id="explanation_inp_wrap"/>');
                        $explanationWrap.append('<b class="explanation-q">Why is this annotation being submitted after Round 3?</b>');
                        $explanationWrap.append($('<div/>').append(`<input type="text" id="explanation_inp" maxlength="500" />`));
                        add_box_html.append($explanationWrap);
                    }

                    if (fromBulkAnnotation) {
                        add_box_html.append('<a class="button2 add_anno_popup fromBulkAnnotation" href="javascript:;">Add Bulk Annotation</a>')
                    } else {
                        add_box_html.append('<a class="button2 add_anno_popup' + classes_ + '" '+attrs_+' id="addannoinfo_' + proofSetPagesID + '_' + cs_id + '" href="javascript:;">Add Annotation</a>')
                        add_box_html.append('<a class="show_edit_variables" id="showeditvars_' + proofSetPagesID + '" href="javascript:;">Edit Variables</a>')
                    }

                    $.fancybox(
                        add_box_html.html(),
                        {
                            'autoDimensions': false,
                            'width': 550,
                            'height': 450,
                            'disableNavButtons': true,
                            onComplete: function () {
                                $('#new_anno_popup').focus();
                                $('#retouching_vendor_sel').trigger('change');
                                renderAnnoCategoriesCurrentSelect()
                            }
                        }
                    );
                }
            }
        }

        $('.showAnnotationBox').live('click', function () {
            let this_click_button = $(this);
            let proofSetPagesID = 0
            let fromBulkAnnotation = this_click_button.hasClass('fromBulkAnnotation')
            let this_table_rows = []

            if (fromBulkAnnotation) {
                $('input.page_chk:visible:checked').each(function () {
                    this_table_rows.push($(this).parent().parent())
                })

                if (!this_table_rows.length) {
                    AttentionBox.showMessage("Please select at least one page to add an annotation.", {modal: true});
                    return
                }
            } else {
                let this_table_row = this_click_button.parent().parent()
                this_table_rows.push(this_table_row);
                proofSetPagesID = this_table_row.attr('id').split('_').pop();
            }

            alert_if_row_is_pu_card(this_table_rows);

            showAnnotationInputBox(
                this_click_button,
                fromBulkAnnotation,
                this_click_button.hasClass('multi_add'),
                this_click_button.hasClass("star"),
                this_click_button.hasClass("multi_subject"),
                null,
                proofSetPagesID
            );
        });

        $('body').delegate('.delete_global_annotation_instance', 'click', function () {
            var glob_id = $(this).parent().attr('id').split('_').pop();
            var that = this;

            AttentionBox.showMessage("Deleting will permenantly remove all annotations related to this instance.", {
                modal: true,
                buttons:
                    [
                        {caption: "Delete"},
                        {caption: "Cancel", cancel: true, important: true}
                    ],
                callback: function (action, inputs) {
                    if (action != "CANCELLED") {
                        $(that).parent().remove();
                        $('.annofromglobal_' + glob_id).remove();
                        $.ajax({
                            type: "POST",
                            url: "class.MiscProof.php",
                            data: "delete_global_annotation_instance=" + glob_id,
                            dataType: "json",
                            success: function (data) {

                            }
                        });
                    }
                }
            });
        });

        $('body').delegate('.add_comment_to_global_annotation_instance', 'click', function () {
            var glob_id = $(this).parent().attr('id').split('_').pop();
            var that = this;

            AttentionBox.showMessage("Add a comment to ALL annotations in this instance", {
                modal: true,
                buttons:
                    [
                        {caption: "Add Comment"},
                        {caption: "Cancel", cancel: true, important: true}
                    ],
                inputs:
                    [
                        {caption: "Comment", value: "", required: true}
                    ],
                callback: function (action, inputs) {
                    if (action != "CANCELLED") {
                        var comment_txt = inputs[0].value;
                        var d = new Date();
                        var month = parseInt(d.getMonth()) + 1;

                        var comment_div = $('<div class="notesDiv"></div>')
                            .append('<span class="anno_dt_added">' + month + '-' + d.getDate() + '-' + d.getFullYear() + '</span>')
                            .append('<span class="anno_updated_by"> <?php echo $User->first_name . ' ' . $User->last_name; ?></span>')
                            .append('<span class="annotation_txt comment_txt">' + comment_txt + '</span>');

                        $('.annofromglobal_' + glob_id).find('.notes_comments_wrapper').append(comment_div);
                        comment_txt = encodeURIComponent(comment_txt);
                        var req = "add_comment_to_global_annotation_instance=" + glob_id + "&comment=" + comment_txt + "&user_id=<?php echo $userID; ?>";

                        $.ajax({
                            type: "POST",
                            url: "class.MiscProof.php",
                            data: req,
                            dataType: "text",
                            success: function (data) {

                            }
                        });
                    }
                }
            });
        });

        $('body').delegate('.stet_global_annotation_instance', 'click', function () {
            var glob_id = $(this).parent().attr('id').split('_').pop();
            var that = this;

            AttentionBox.showMessage("STET ALL annotations in this instance", {
                modal: true,
                buttons:
                    [
                        {caption: "Add Stet"},
                        {caption: "Cancel", cancel: true, important: true}
                    ],
                inputs:
                    [
                        {caption: "STET Note", value: "", required: true}
                    ],
                callback: function (action, inputs) {
                    if (action != "CANCELLED") {
                        var comment_txt = inputs[0].value;
                        var d = new Date();
                        var month = parseInt(d.getMonth()) + 1;
                        var anno = $('.annofromglobal_' + glob_id);
                        anno.addClass('STET');
                        anno.find('.topps_stet_button').replaceWith('<a href="javascript:;" title="Remove STET" class="topps_stet_button_remove"><img src="../images/paper_plus.png"></a>');

                        var comment_div = $('<div class="notesDiv stetNotesDiv"></div>')
                            .append('<span class="anno_dt_added">' + month + '-' + d.getDate() + '-' + d.getFullYear() + '</span>')
                            .append('<span class="anno_updated_by"> <?php echo $User->first_name . ' ' . $User->last_name; ?></span>')
                            .append('<span class="annotation_txt">STET: ' + comment_txt + '</span>');

                        anno.find('.notes_comments_wrapper').append(comment_div);
                        comment_txt = encodeURIComponent(comment_txt);
                        var req = "stet_global_annotation_instance=" + glob_id + "&note=" + comment_txt + "&user_id=<?php echo $userID; ?>";

                        $.ajax({
                            type: "POST",
                            url: "class.MiscProof.php",
                            data: req,
                            dataType: "json",
                            success: function (data) {
                                replace_global_for_proof(data);
                            }
                        });
                    }
                }
            });
        });

        $('body').delegate('.unstet_global_annotation_instance', 'click', function () {
            var glob_id = $(this).parent().attr('id').split('_').pop();
            var that = this;

            AttentionBox.showMessage("Delete ALL STETs from instance?", {
                modal: true,
                buttons:
                    [
                        {caption: "Delete"},
                        {caption: "Cancel", cancel: true, important: true}
                    ],
                callback: function (action, inputs) {
                    if (action != "CANCELLED") {
                        var d = new Date();
                        var anno = $('.annofromglobal_' + glob_id);
                        anno.removeClass('STET');
                        anno.find('.topps_stet_button_remove').replaceWith('<a href="javascript:;" title="Add STET" class="topps_stet_button"><img src="../images/paper_x.png"></a>');
                        anno.find('.notes_comments_wrapper').find('.stetNotesDiv').remove();
                        var req = "unstet_global_annotation_instance=" + glob_id;
                        $.ajax({
                            type: "POST",
                            url: "class.MiscProof.php",
                            data: req,
                            dataType: "json",
                            success: function (data) {
                                replace_global_for_proof(data);
                            }
                        });
                    }
                }
            });
        });

        $('body').delegate('.verify_global_annotation_instance', 'click', function () {
            var glob_id_ = $(this).parent().attr('id');
            var glob_id = glob_id_.split('_').pop();
            var that = this;

            AttentionBox.showMessage("Verify all annotations in this instance", {
                modal: true,
                buttons:
                    [
                        {caption: "Verify"},
                        {caption: "Cancel", cancel: true, important: true}
                    ],
                callback: function (action, inputs) {
                    if (action != "CANCELLED") {
                        var req = "verify_global_annotation_instance=" + glob_id + "&user_id=<?php echo $userID; ?>&verify=1";

                        $.ajax({
                            type: "POST",
                            url: "class.MiscProof.php",
                            data: req,
                            dataType: "json",
                            success: function (data) {

                            }
                        });

                        var annos = $('.annofromglobal_' + glob_id);

                        $.each(annos, function () {
                            var anno = $(this);
                            anno.removeClass('notverified');
                            anno.addClass('verified');
                            anno.find('.verify_anno').attr('checked', 'checked');

                            var comment_div = $('<div class="notesDiv stetNotesDiv"></div>')
                                .append('<span class="anno_updated_by"> <?php echo $User->first_name . ' ' . $User->last_name; ?></span>')
                                .append('<span class="annotation_txt">Closed an verified annotation</span>');

                            anno.find('.notes_comments_wrapper').append(comment_div);

                            update_annos_to_verify_arr(anno.attr('id').split('_').pop(), anno);
                        });

                        $('#' + glob_id_).fadeOut();
                    }
                }
            });
        });

        function replace_global_for_proof(data) {
            $('#globalid_' + data.id).replaceWith(get_global_for_proof(data));
        }

        function get_global_for_proof(data) {
            var extra_row_class = '';

            if (data.proof_set_id != proofSetIdMain) {
                extra_row_class += ' global_from_other_round';
                var stet_info = '';
                var delete_all_instance_annos = '';
                var verify_all_instance_annos = $('<img title="VERIFY all instance annotations" src="../images/accept.png" class="verify_global_annotation_instance"/>');
            } else {
                if (data.is_stetted)
                    var stet_info = $('<img title="Remove instance annotation STETs" src="../images/paper_plus.png" class="unstet_global_annotation_instance"/>');
                else
                    var stet_info = $('<img title="STET all instance annotations" src="../images/paper_x.png" class="stet_global_annotation_instance"/>');

                var delete_all_instance_annos = '<img title="Delete all instance annotations" src="../images/delete.png" class="delete_global_annotation_instance"/>';
                var verify_all_instance_annos = '';
            }

            var li = $('<li class="' + extra_row_class + '" id="globalid_' + data.id + '"></li>')
                .append('<img title="Add comment to all instance annotations" src="../images/comment.png" class="add_comment_to_global_annotation_instance"/>')
                .append(stet_info)
                .append(delete_all_instance_annos)
                .append(verify_all_instance_annos)
                .append(data.details);

            return li;
        }

        function display_globals_for_proof(data) {
            $('#globalAnnotationList').empty();
            $.each(data, function () {
                if (this.num_annotations && $('#rowsContainer').find('tr').not('.not-in-proof').find('.annofromglobal_' + this.id).not('.verified').length) {
                    var li = get_global_for_proof(this);
                    $('#globalAnnotationList').append(li);
                }
            });
        }

        function get_globals_for_proof() {
            $('#globalAnnotationsWrapper').find('h5').append('<img id="global_anno_loading_spinner" style="width: 12px" src="../images/spinner.gif"/>');

            var proof_rounds = <?php if ($totalGroupStatuses) echo json_encode($totalGroupStatuses['versions_ps_id_arr']); else echo "''"; ?>;
            proof_rounds = JSON.stringify(proof_rounds);

            $.ajax({
                type: "POST",
                url: "class.MiscProof.php",
                data: "get_globals_for_all_proof_rounds=" + proof_rounds,
                dataType: "json",
                success: function (data) {
                    display_globals_for_proof(data);
                    $('#global_anno_loading_spinner').remove();
                }
            });
        }

        function alert_if_row_is_pu_card(this_table_rows) {
            let warnings = []

            this_table_rows.forEach(function (this_table_row) {
                var find_warning = this_table_row.find('.warn');

                if (find_warning.length > 0) {
                    var is_pu_card = false;
                    var pu_warning_info = '';

                    find_warning.each(function () {
                        var this_warning = $(this);
                        if ($.trim(this_warning.text().toLowerCase()).indexOf('pickup card') != -1) {
                            is_pu_card = true;
                            var find_pu_info = this_warning.find('.pu_warnings_info');

                            if (find_pu_info.length > 0) {
                                pu_warning_info = find_pu_info.text();
                            }
                        }
                    });

                    if (is_pu_card) {
                        warnings.push(`You are about to annotate a card that was not composed. It was picked up from ${pu_warning_info}. You need to annotate the source card if you want changes to be made to this card.`)
                    }
                }
            })

            if (warnings.length) {
                alert(warnings.join('\n'))
            }
        }

        function prepare_global_annotations(globalAnnotation, category_id, is_master, retouch_vendor_id, is_licensor_ann, root_cause_id, explanation) {
            var i = 0;
            var delim = '';
            var selectedIDArr = '';
            var checked_ = $('.page_chk:visible:checked');

            if (!checked_.length) {
                alert('Please select pages to annotate.');
                return;
            }

            let that_rows = []

            checked_.each(function () {
                if (i === 0) delim = '';
                else delim = ',';

                let that_check = $(this);
                let that_row = that_check.parent().parent();
                selectedIDArr = that_row.attr('id') + delim + selectedIDArr;
                that_rows.push(that_row)
                i++;
            });

            globalAnnotation = encodeURIComponent(globalAnnotation);
            send_global_annotation(selectedIDArr, globalAnnotation, category_id, 0, is_master, retouch_vendor_id, is_licensor_ann, root_cause_id, explanation);
        }

        function send_global_annotation(selectedIDArr, globalAnnotation, category_id, template_id, is_master = 0, retouch_vendor_id = 0, is_licensor_ann = 0, root_cause_id = 1, explanation = '') {
            show_loading_modal("Adding annotations...");

            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "gloablAnnotation=1&annotatedIDs=" + selectedIDArr + "&annotationText=" + globalAnnotation + "&category_id=" + category_id + "&template_id=" + template_id + "&proof_set_id=<?php echo $proofSetId; ?>" + `&is_master=${is_master}&retouch_vendor_id=${retouch_vendor_id}&is_licensor=${is_licensor_ann}&root_cause_id=${root_cause_id}&explanation=${explanation}`,
                dataType: "json",
                success: function (msg) {
                    if (msg.error) {
                        AttentionBox.showMessage(msg.message, {
                            modal: true,
                            buttons: [{caption: "Okay"}]
                        });
                    } else {
                        add_annotation_to_screen(msg.annotations);
                        get_globals_for_proof();
                    }

                    hide_loading_modal();
                }
            });
        }

        $('#retouching_vendor_sel').live('change', function () {
            let $that = $(this);
            $('#retouching_vendor_name').text($that.find('option:selected').text());
            $('#retouching_vendor_id').text($that.val());
            //show_example_annotation_text();
        });

        $(".add_anno_popup").live('click', function () {
            let $thatAddAnnoPopup = $(this);
            let fromBulkAnnotation = $thatAddAnnoPopup.hasClass('fromBulkAnnotation')
            let fromStarredQuery = $thatAddAnnoPopup.hasClass('fromStarredQuery')
            let annotationToAdd = $('#new_anno_popup').val();
            let cs_id = 0;
            let proofSetPagesID = 0;
            let anno_temp = 0
            let errors = [];
            let is_master = 0
            let is_licensor_ann = 0
            let root_cause_id = 1
            let explanation = ''
            let $masterCheck = $('input:radio[name=anno_master_check_entry]:checked')
            let $rootCause = $('#root_cause_sel')
            let $explanation = $('#explanation_inp')
            let starredQueryId = ''

            if (fromStarredQuery) {
                starredQueryId = +$thatAddAnnoPopup.attr('data-starred-query-id')
            }

            if ($masterCheck.length === 0) {
                errors.push('Select if this annotation applies to the master.')
            }

            if ($masterCheck.length && +$masterCheck.val() === 1) {
                is_master = 1
            }

            if (categoryRequiresExplanations) {
                root_cause_id = +$rootCause.val()

                if (!root_cause_id) {
                    errors.push('Select where the annotation originated.')
                }

                if ($explanation.length && $explanation.is(':visible')) {
                    explanation = $explanation.val().trim()

                    if (!explanation.length) {
                        errors.push('Please explain why this annotation is being submitted after Round 3.')
                    }
                }
            }

            if (!fromBulkAnnotation) {
                let info = $thatAddAnnoPopup.attr('id').split('_');
                proofSetPagesID = info[1];
                if (info[2]) cs_id = info[2];

                if ($thatAddAnnoPopup.hasClass('multi_add') && cs_id) {
                    cs_id = $thatAddAnnoPopup.attr('id').split('_').pop();
                    reload_with_subject = {'cs_id': cs_id, 'proofSetPagesID': proofSetPagesID};
                } else {
                    var prev_multi = $('#' + proofSetPagesID).find('.previous_multi_subject');
                    if (prev_multi.length > 0) {
                        prev_multi.removeClass("previous_multi_subject").addClass("multi_subject");
                    }
                }
            }

            let category_id = +annoCategoriesCurrentParent

            if (!category_id) {
                errors.push("Select a category.")
            }

            let selectedCategory = null

            if (category_id && annoCategories.hasOwnProperty(category_id)) {
                selectedCategory = annoCategories[category_id]

                if (selectedCategory.name === 'Normal') {
                    errors.push("Select a category.")
                }
            }

            if (category_id && annoCategoriesByParent.hasOwnProperty(category_id)) {
                errors.push("Select a lower level category.")
            }

            if (!annotationToAdd) {
                errors.push('Enter an annotation.');
            }

            let retouch_vendor_id = 0;

            if (selectedCategory && +selectedCategory.retouch_required) {
                retouch_vendor_id = +$('#retouching_vendor_id').text();

                if (!retouch_vendor_id) {
                    errors.push('This category requires that you choose a retoucher.');
                }

                lastChosenRetouchVendorForPS = retouch_vendor_id;
            }

            if (errors.length > 0) {
                alert(errors.join('\n'));
                return;
            }

            if (fromBulkAnnotation) {
                prepare_global_annotations(annotationToAdd, category_id, is_master, retouch_vendor_id, is_licensor_ann, root_cause_id, explanation);
            } else {
                sendAnnotation(proofSetPagesID, annotationToAdd, "0", "", starredQueryId, cs_id, category_id, anno_temp, retouch_vendor_id, 0, is_master, is_licensor_ann, root_cause_id, explanation);
            }

            $('#add_single_anno_div').remove();
            $.fancybox.close();
        });

        $(".starImage").live("click", function () {
            var replyToStarArr = $(this).attr("id").split("_");
            var replyToStar = replyToStarArr[1];
            var proofSetPagesID = replyToStarArr[2];

            AttentionBox.showMessage("If a change is required please enter an annotation, or if no change is required, press Stet and Remove Star to clear query.",
                {
                    modal: true,
                    buttons:
                        [
                            {caption: "Cancel", cancel: true},
                            {caption: "Enter Annotation"},
                            {caption: "Stet and Remove Star"}
                        ],
                    callback: function (action, inputs) {
                        if (action != "CANCELLED") {
                            if (action === 'Stet and Remove Star') {
                                set_topps_rejected_starred_query(replyToStar);
                            } else {
                                showAnnotationInputBox(
                                    null,
                                    false,
                                    false,
                                    false,
                                    false,
                                    replyToStar,
                                    proofSetPagesID
                                )
                            }
                        }
                    }
                });

        });

        function set_topps_rejected_starred_query(anno_id) {
            remove_annotation_from_screen(anno_id);

            $.ajax({
                type: 'POST',
                url: 'class.MiscProof.php',
                data: 'set_topps_rejected_starred_query=' + anno_id + '&user_deleted_query=' + userID,
                dataType: 'text',
                success: function (data) {
                    reload_proof();
                }
            });
        }

        function remove_annotation_from_screen(anno_id) {
            var anno_wrap = $('#annoidwrap_' + anno_id);
            var anno_wrap_parent = anno_wrap.parent();
            if (anno_wrap_parent.find('.anno_wrap').length == 1) {
                anno_wrap_parent.parent().find('.page_status_wrapper_td').find('.image').attr('src', '../images/yellow_ex.png');
                anno_wrap_parent.append('<span class="light no_anno_placeholder">No annotations entered</span>');
            }
            anno_wrap.remove();
        }

        function add_annotation_to_screen(annotations, forceRejected = false) {
            $.each(annotations, function () {
                var that_annotation = this;
                var new_anno_number = $('#' + this.proof_set_page_id).find('.anno_wrap').length + 1;
                new_anno_number += ': ';
                $('#' + this.proof_set_page_id).find('.no_anno_placeholder').remove();
                var star_text = '';
                var show_stet_button = true;
                if (this.hasOwnProperty('is_starred') && !this.hasOwnProperty('starred')) {
                    this.starred = this.is_starred;
                }

                if (this.starred == '1') {
                    star_text = '<img style="width: 14px; height: 14px;" id="removeStar_' + this.id + '_' + this.proof_set_page_id + '" class="starImage" src="../images/star.png"> ' + this.starred_to + ': ';
                    new_anno_number = '';
                    show_stet_button = false;
                }

                var td_wrap = $('#' + this.proof_set_page_id).find('.annotations_wrapper_td');
                var f_cat_name = annoCategories[this.category_id]['name'];

                if (annoCategories[this.category_id].hasOwnProperty('full_path_name')) {
                    f_cat_name = annoCategories[this.category_id]['full_path_name'];
                }

                var cat_name = ''

                if (f_cat_name !== 'Normal') {
                    cat_name = f_cat_name;
                }

                var template_text = '';
                /*if (this.template_id) {
                    $.each(anno_temps, function () {
                        if (this.id == that_annotation.template_id) {
                            template_text = this.name;
                            return false;
                        }
                    });
                }*/

                var retouch_vendor_text = '';
                if (this.retouch_vendor) {
                    $.each(subset_retouching_company_map, function () {
                        if (this.id == that_annotation.retouch_vendor) {
                            retouch_vendor_text = this.company + ': ';
                            return false;
                        }
                    });
                }

                var extra_class = '';

                if (this.global_annotation_id)
                    extra_class += ' annofromglobal_' + this.global_annotation_id + ' anno_from_global';

                if (show_stet_button)
                    var stet_button = "<a href='javascript:;' title='Add STET' class='topps_stet_button'><img src='../images/paper_x.png' /></a>";
                else
                    var stet_button = "";

                var subject_disp = "";
                if (this.card_subject_id) {
                    var cs_row = $('#csid_' + this.card_subject_id).parent().parent();
                    console.log(cs_row);
                    var subject_num_ = cs_row.find('td:eq(1)').text();
                    var subject_name_ = get_abbrv_nm(cs_row.find('td:eq(2)').text());
                    subject_disp = "Sub " + subject_num_ + " " + subject_name_;
                }

                var anno_txt_ = retouch_vendor_text + this.annotation;

                if (this.template_id && template_text && template_text != this.annotation) {
                    anno_txt_ = template_text + ': ' + this.annotation;
                }

                let catDispRedClass = ''

                if (cat_name === 'MASTER REVISION:') {
                    catDispRedClass = 'cat_disp_red'
                }

                let masterAnno = (this.is_master) ? `<span class="is_master_anno">MASTER</span> ` : ''
                let licensorAnno = (this.is_licensor) ? `<span class="is_licensor_anno">LICENSOR</span> ` : ''

                var anno_wrap = $('<span id="annoidwrap_' + this.id + '" class="anno_wrap' + extra_class + '"></span>')
                    .append('<a href="javascript:;" title="Delete" class="deleteAnnotation"><img class="' + this.id + '" src="../images/icons/trash.png"></a>')
                    .append('<a title="Add comment to annotation" id="addcomtoanno_' + this.id + '" href="javascript:;"><img title="Add comment to this annotation." class="popup_comment_thread faded_comment_thread_box" src="../images/comment.png"></a>')
                    .append(stet_button)
                    .append(star_text)
                    .append(new_anno_number + masterAnno + licensorAnno + `<span class="cat_disp ${catDispRedClass}">` + cat_name + '</span> <span class="sub_disp">' + subject_disp + ' </span> ' + anno_txt_)
                    .append('<span class="the_parent_notes notes_comments_wrapper" id="parentNotesContainer_' + this.id + '" style="display: inline; "></span>');

                td_wrap.append(anno_wrap);

                var current_status_image = $(td_wrap).parent().find('.page_status_wrapper_td').find('.image');

                if (forceRejected || current_status_image.attr('src').indexOf('green') !== -1) {
                    current_status_image.attr('src', '../images/red_x.png');
                }

                if (this.card_subject_id)
                    $('#cardsubjectid_' + this.card_subject_id).append('<li>' + this.annotation + '</li>');
            });
        }

        function get_abbrv_nm(subject_name_) {
            var subject_name_a = $.trim(subject_name_).split(' ');
            if (subject_name_a.length > 1) {
                subject_name_a[0] = subject_name_a[0].substring(0, 1) + '.';
                subject_name_ = subject_name_a.join(' ');
            }
            return subject_name_;
        }

        function page_has_annotations(page_obj) {
            if (page_obj.find(".anno_wrap").not('.STET').length === 0
                && page_obj.find('.notverified').length === 0) {
                return false;
            }

            return true;
        }

        function sendAnnotation(proofSetPagesID, annotationToAdd, is_starred, starred_to, resolvedId,
                                card_subject_id, category_id, template_id, retouch_vendor_id, is_system, is_master = 0,
                                is_licensor_ann = 0, root_cause_id = 1, explanation = '') {
            retouch_vendor_id = typeof retouch_vendor_id !== 'undefined' ? retouch_vendor_id : 0;
            is_system = typeof is_system !== 'undefined' ? is_system : 0;

            if (!$.trim(annotationToAdd) && template_id) {
                var template = find_anno_temp(template_id);
                annotationToAdd = template.name;
            }

            var annotationToAdd_enc = encodeURIComponent(annotationToAdd);

            $.ajax({
                type: "POST",
                url: "class.ProofReview.php",
                data: "addAnnotation=1&proofSetID=<?php echo $proofSetId; ?>&proofSetPagesID=" + proofSetPagesID + "&annotationText=" + annotationToAdd_enc + "&is_starred=" + is_starred + "&starred_to=" + starred_to + "&markStarredResolved=" + resolvedId + "&card_subject_id=" + card_subject_id + "&category_id=" + category_id + "&template_id=" + template_id + "&retouch_vendor_id=" + retouch_vendor_id + "&is_system=" + is_system + "&is_master=" + is_master + "&is_licensor=" + is_licensor_ann + "&root_cause_id=" + root_cause_id + "&explanation=" + explanation,
                dataType: "json",
                success: function (data) {
                    if (data.error) {
                        AttentionBox.showMessage(data.message,
                            {
                                modal: true,
                                buttons:
                                    [
                                        {caption: "Okay"}
                                    ]
                            });
                    } else {
                        add_annotation_to_screen(data.annotations);

                        if (resolvedId) {
                            remove_annotation_from_screen(resolvedId)
                        }
                    }
                }
            });
        }

        $('.cannotDeleteAnnotation').live('click', function () {
            alert('This annotation was added by someone else. You cannot delete this annotation.');
        });

        <?php if($is_licensor) { ?>
        $('.anno_wrap').live('click', function () {
            var anno_wrap = $(this);
            var anno_id = anno_wrap.attr('id').split('_').pop();

            $.ajax({
                type: "POST",
                url: "class.CardPanelSideAnnotation.php",
                data: "get_annotation=" + anno_id,
                dataType: "json",
                success: function (anno) {
                    var popup_html = $('<div/>')
                        .append('<input type="hidden" id="annotation_edit_id" value="' + anno.id + '"/>')
                        .append('<textarea id="annotation_edit">' + anno.annotation + '</textarea>')
                        .append("<a href='javascript:;' class='button2' id='submit_annotation_edit'>Save</a>");

                    $.fancybox(
                        popup_html.html(),
                        {
                            'autoDimensions': false,
                            'width': 500,
                            'height': 150
                        }
                    );
                }
            });
        });

        $('#submit_annotation_edit').live('click', function () {
            var anno_id = $('#annotation_edit_id').val();
            var new_anno_text = $('#annotation_edit').val();

            new_anno_text = encodeURIComponent(new_anno_text);

            $.ajax({
                type: "POST",
                url: "class.CardPanelSideAnnotation.php",
                data: "quick_edit_annotation_text=" + anno_id + "&new_anno_text=" + new_anno_text + "&new_owner_id=<?php echo $userID; ?>",
                dataType: "json",
                success: function (new_anno) {
                    $.fancybox.close();
                    $('#annotation_edit_id').remove();
                    $('#annotation_edit').remove();
                    $('#submit_annotation_edit').remove();

                    reload_proof();
                }
            });
        });
        <?php } ?>

        function confirmUnlockedImages() {
            var retval = false;

            if ($('#ignore_unlocked_images').is(':checked')) {
                if (confirm('Are you sure that you want to ignore unlocked images when returning this proof set?')) {
                    if (confirm('Are you ABSOLUTELY sure that you want to ignore unlocked images when returning this proof set?')) {
                        retval = true;
                    }
                }
            } else {
                retval = true;
            }

            return retval;
        }

        function loadAssignmentLog() {
            let $tableBody = $('#assignment-log-body')
            let $container = $('#assignment-log-container')
            $container.hide()
            $tableBody.empty()

            $.getJSON(
                "_getProofAssignmentLog.php",
                {
                    proof_set_id: <?php echo $proofSetId; ?>,
                },
                function (data) {
                    $.each(data, function (i, item) {
                        $tableBody.append(
                            `<tr>
                                <td>${item.time_assigned}</td>
                                <td>${item.user_to_username}</td>
                                <td>${item.user_by_username}</td>
                             </tr>`
                        )
                    })

                    $container.show()
                }
            )
        }

        function closeAssignmentLog() {
            let $tableBody = $('#assignment-log-body')
            let $container = $('#assignment-log-container')
            $container.hide()
            $tableBody.empty()
        }
    </script>
    <script src="common-prc.js?v=<?php echo $timeSCache; ?>" type="text/javascript"></script>
    <script src="js/topps_stet_button_handler.js?v=2" type="text/javascript"></script>
    <script src="js/text_updater_helper.js?v=2" type="text/javascript"></script>
    <script src="../script/additional-requests.js"></script>
    <script src="../script/login_verify.js"></script>
    <script src="js/image_unlocker.js" type="text/javascript"></script>
    <script src="js/image_unlocker_helper.js" type="text/javascript"></script>
<?php include('../includes/footer.php'); ?>