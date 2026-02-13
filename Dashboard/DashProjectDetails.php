<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('DashMiscInfo.php');
require_once('class.IndividualSubset.php');
require_once('class.IndividualBoard.php');
require_once('../Messaging/class.userPreferences.php');
require_once('../Messaging/class.dashboardView.php');
require_once('../includes/class.ProjectMilestones.php');
require_once('../includes/class.LicensorSchedule.php');
require_once('../includes/class.Forms.php');
require_once('../Scheduling/class.ScheduleAPI.php');

$userPrefs = new MessagingUserPreferences($_SESSION['Login']['UserID']);
$dashboardViewFromNameId = null;
$formsT = new Forms();

if (!empty($_REQUEST['dashboardViewName'])) {
    $dashboardViewNameEsc = mysql_real_escape_string($_REQUEST['dashboardViewName']);
    $dashboardViewNQ = mysql_query("SELECT id FROM dashboard_views WHERE user_id = '{$_SESSION['Login']['UserID']}' AND name = '{$dashboardViewNameEsc}'");
    if ($dashboardViewNR = mysql_fetch_assoc($dashboardViewNQ)) {
        $dashboardViewFromNameId = $dashboardViewNR['id'];
    }
}

if(isset($_REQUEST['dashboardView'])) {
    $userPrefsView = new DashboardView((int) $_REQUEST['dashboardView']);
} else if ($dashboardViewFromNameId) {
    $userPrefsView = new DashboardView($dashboardViewFromNameId);
} else {
    $userPrefsView = new DashboardView();
}

if(isset($_GET['showByBoard']))
	$showByBoard = true;
else
	$showByBoard = false;

if(isset($_GET['showByImposition']))
	$showByImposition = true;
else
	$showByImposition = false;

$projectId = mysql_real_escape_string($_REQUEST['projectId']);

$projectMilestonesTable = new ProjectMilestones();
$subsetsTable = new Subsets();
$projectsTable = new Projects();
$componentsTable = new Components();
$usersTable = new Users();

$project = $projectsTable->fetchById($projectId);
$projects = $projectsTable->fetchActiveAndNotShipped('code ASC');
//$projectDivision = $project->getProjectDivision();

if(isset($_GET['rollup_designs'])) {
    $rollup_designs = true;
    $hide_multi_masters = false;
} else if(isset($_GET['hide_multi_masters'])) {
    $rollup_designs = false;
    $hide_multi_masters = true;
} else {
    $rollup_designs = true;
    $hide_multi_masters = false;
}

$components = mysql_query("SELECT id, name FROM components WHERE project_id='{$projectId}' ORDER BY name");

if($showByBoard) {
    $boards = mysql_query("SELECT bs.board, bs.alias, co.id component_id
                           FROM board_status bs
                           INNER JOIN components co ON bs.project_id = co.project_id
                           INNER JOIN subsets su ON co.id = su.component_id
                           INNER JOIN cards ca ON su.id = ca.subset_id
                           INNER JOIN card_panels cp ON ca.id = cp.card_id
                                                     AND bs.board = cp.board
                           WHERE
                               bs.project_id='{$projectId}'
                               AND co.default_proof_by_board=1
                               AND su.proof_by_board=1
                               AND ca.active=1
                               AND cp.board!=0
                               AND ca.do_not_compose=''
                           GROUP BY bs.board");
} else if($showByImposition) {
    require_once('../includes/class.Impositions.php');
    $include_scatter = (isset($_GET['include_scatter'])) ? true : false;
    $impos = Imposition::get_by_project($projectId, $include_scatter);
    $impo_stats_pr = GetMiscInfo::get_current_status_of_impo_by_project($projectId);
} else {
    $subsets = $subsetsTable->fetchForProjectDetails($projectId);
}

$user_can_approve_entire_impositions = (array_key_exists("Imposition Approval", $_SESSION["user_permissions"])) ? true : false;

$user_type = 'topps';

if(stripos($User['company'], 'Rex') !== false) {
    $user_type = 'rex';
}

if($user_type == 'rex') {
    $proof_link = "<a class='back' title=\"View Annotation Center\" href=\"../ProoFReviewCenter/AnnotationCenter.php?preload=1&project_id={$project['id']}\" target=\"_blank\">
                <img style=\"width: 18px;\" title=\"View Annotation Center\" src=\"../images/annotation_center.png\"/>
            </a>";
} else {
    $proof_link = '<a title="Proof Review Center" class="back" href="../ProofReviewCenter/selectProofSet.php?project='.$project['code'].'&subset=Subset&side=Side&status=Status&sport=Sport"><img style="width: 22px;" title="Proof Review Center" src="../images/accept.png"/></a>';
}

if($projectMilestonesTable->doesProjectHaveSchedule($projectId)) {
    $calendar_link = "<a title=\"View Schedule\" target=\"_blank\" class=\"back\" href=\"../Scheduling/projectScheduleStatus.php?projectID={$project['id']}&btnSubmit=Show+Status&rows=\">";
} else {
    $calendar_link = "<a title=\"Edit Schedule\" target=\"_blank\" class=\"back fade_it\" href=\"../Scheduling/manageProjectSchedule.php?projectID={$project['id']}&btnSubmit=Show+Status&rows=\">";
}

$to_examine_milestone_names = array('R1 Proofs', 'R1 Returned', 'R2 Proofs', 'R2 Returned', 'Files to Printer');
$componentIdNameMap = array();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Dashboard</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <link href="../ProofReviewCenter/css/tooltip.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.4.custom.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" href="../css/dash_project_details.css" type="text/css" />
        <?php
        if($showByImposition) {
            echo '
            <style type="text/css">
                .dataTables_filter {
                    width: 40%;
                }
                #fancybox-inner {
                    top: 0px !important;
                }
            </style>
            ';
        }

        if($userPrefs->stretch_project_details_to_window_size)
        {
            echo '
            <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

            <style type="text/css">
                #main_content, #content {  width: 99% !important; }
                #top_nav_main { width: 99.8%; }
            </style>
            ';
        }
        ?>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">

            <h4 style="margin-bottom: 5px !important; font-size: 13px;">
                <?php
                    echo $project['code'].': ';
                    if(strlen($project['name']) > 25) {
                        echo "<span title='{$project['name']}'>" . substr($project['name'], 0, 25) . "..</span>";
                    } else {
                        echo $project['name'];
                    }
                ?>
                <span id="linkHolder" style="float: right;">
                    <?php
                    if($project['subject_list_editor']) {
                        if($editor = $usersTable->fetchById($project['subject_list_editor'], true)) {
                            echo "<span class='contact-info-wrap'><b>Ed:</b> {$editor->getFirstInitialLastName()}</span>";
                        }
                    }
                    if($project['associate_project_manager']) {
                        if($asst_pm = $usersTable->fetchById($project['associate_project_manager'], true)) {
                            echo "<span class='contact-info-wrap'><b>APM:</b> {$asst_pm->getFirstInitialLastName()}</span>";
                        }
                    }
                    if($project['production_coordinator']) {
                        if($rex_pc = $usersTable->fetchById($project['production_coordinator'], true)) {
                            echo "<span class='contact-info-wrap'><b>Rex PC:</b> {$rex_pc->getFirstInitialLastName()}</span>";
                        }
                    }
                    ?>
                    <a title="SL History" class="back" href="../Excel_V2/subjectListUploads.php?project_id=<?php echo $projectId; ?>">
                        <img style="width: 14px;" title="SL History" src="../images/download.png"/>
                    </a>
                    <?php if($User->is_rex_user()) { ?>
                        <a href='GetJobBagSticker.php?project_id=<?php echo $projectId; ?>' target='_blank' class='back'>
                            <img class='print_job_bag' title='Print Job Bag' src="../images/job_bag.png"/>
                        </a>
                    <?php } ?>
                    <?php if($formsT->userHasAccessToManageForms($User)) { ?>
                        <a href='../Forms/manage.php?projectId=<?php echo $projectId; ?>' target='_blank' class='back'>
                            <img class='print_job_bag' title='Forms' src="../images/grid.png"/>
                        </a>
                    <?php } ?>
                    <a href='plateStickerNotification.php?projectId=<?php echo $projectId; ?>' target='_blank' class='back'>
                        <img style="height: 16px;" class='plate_sticker_link' title='View Plate Stickers' src="../images/print_sticker.png"/>
                    </a>
                    <?php echo $calendar_link; ?>
                        <img style="width: 20px;" src="../images/calendar2.png"/>
                    </a>
                    <?php echo $proof_link; ?>
                    <a class="back" title="Image Reports" href="../reports/reports.php?project=<?php echo $projectId; ?>&report=1" target="_blank">
                        <img title="Image Reports" src="../images/image_report.jpg"/>
                    </a>
                    <a class="back" title="Edit Project Configuration" href="../ObjectManagementTools/specificProject.php?projectId=<?php echo $projectId; ?>">
                        <img title="Edit Project Configuration" src="../ObjectManagementTools/ui/edit.png"/></a>
                    <a class="back" href="DashMain.php">Back</a>
                </span>
				<select style="margin-left: 10px; max-width: 125px;" id="dashboardView">
                    <?php
                    $selectedViewId = (isset($_REQUEST['dashboardView'])) ? $userPrefsView->id : '0';
                    $dashboardViews = DashboardView::getAvailableViews($User->id);
                    foreach($dashboardViews as $dView) {
                        if($dView['id'] != 32 && $dView['id'] != 19) {
                            $sel = ($selectedViewId == $dView['id']) ? 'selected="selected"': '';
                            echo "<option {$sel} value='{$dView['id']}'>{$dView['name']}</option>";
                        }
                    }
                    echo "<option value='grid'>Grid View</option>";
                    if($user_type === 'rex') {
                        echo "<option value='billing'>Billing View</option>";
                        echo "<option value='imageviewrex'>Image View - Rex</option>";
                        echo "<option value='parallels'>Parallels View</option>";
                    }
                    ?>
				</select>

				<select style="margin-left: 10px; max-width: 90px;" id="showBySel">
				<?php
                    if($showByBoard)
						echo "<option selected value=\"DashProjectDetails.php?projectId={$project['id']}&dashboardView={$userPrefsView->id}&showByBoard=1\">Board</option>";
					else
                        echo "<option value=\"DashProjectDetails.php?projectId={$project['id']}&dashboardView={$userPrefsView->id}&showByBoard=1\">Board</option>";

                    if($showByImposition)
						echo "<option selected value=\"DashProjectDetails.php?projectId={$project['id']}&dashboardView={$userPrefsView->id}&showByImposition=1\">Imposition</option>";
					else
                        echo "<option value=\"DashProjectDetails.php?projectId={$project['id']}&dashboardView={$userPrefsView->id}&showByImposition=1\">Imposition</option>";

                    if(!$showByBoard && !$showByImposition)
						echo "<option selected value=\"DashProjectDetails.php?projectId={$project['id']}&dashboardView={$userPrefsView->id}\">Subset</option>";
					else
                        echo "<option value=\"DashProjectDetails.php?projectId={$project['id']}&dashboardView={$userPrefsView->id}\">Subset</option>";
				?>
				</select>
	    </h4>

            <div id="DashFilters">
                <select id="projSelect">
                    <?php
                    foreach($projects as $project_)
                    {
                        if($projectId == $project_['id'])
                            echo "<option selected value='{$project_['id']}'>{$project_['code']}</option>";
                        else
                            echo "<option value='{$project_['id']}'>{$project_['code']}</option>";
                    }
                    ?>
                </select>

                <?php if(!$showByBoard && !$showByImposition) { ?>
                <select id="compSelect">
                    <option value=''>Components</option>
                    <?php
						while($component = mysql_fetch_assoc($components))
                        {
                            echo "<option value=':{$component['name']}'>{$component['name']}</option>";
                            $componentIdNameMap[$component['id']] = $component['name'];
                        }
                    ?>
                </select>
                <?php } ?>

                <?php
                if(!$project->active) {
                    echo "<span class='redText'>This project is not active. Dashboard statistics may be missing or outdated.</span>";
                } else if($project->shipped_product) {
                    echo "<span class='redText'>This project has been shipped. Dashboard statistics may be missing or outdated.</span>";
                } else if($project->billed) {
                    echo "<span class='redText'>This project has been billed. Dashboard statistics may be missing or outdated.</span>";
                }
                ?>
            </div>

            <table cellpadding="0" cellspacing="0" id="projectDetailTable">
                      <thead>
                        <tr>
                            <?php if(!$showByImposition) { ?>
                            <th id="dash_project_component_name" class="removable">Component</th>
							<?php if($showByBoard) echo "<th>Boards</th>"; else echo "<th>Subsets</th>"; ?>
							<?php if($showByBoard) echo "<th>Team</th>"; ?>
                            <th id="dash_project_card_type" class="removable">Card <br /> Type</th>
                            <th id="dash_project_hi_low_topps_card_id" class="removable">Card ID</th>
                            <th id="dash_project_total_cards" class="removable">Total <br /> Cards</th>
                            <th id="dash_project_total_card_panel_sides" class="removable">Total <br/> CPS</th>
                            <th id="dash_project_total_approved" class="removable">Total <br /> Appr.</th>
                            <th id="dash_project_total_composed" class="removable" title="Total CPS Composed">CPS <br /> Comp</th>
							<th id="dash_project_billing_composed" title="Total Composed" class="removable">Total <br /> Comp</th>
                            <th id="dash_project_out_for_proof" class="removable">Out For <br />Proof</th>
                            <th id="dash_project_text_content" class="removable" title="Text Received">Text Rec</th>
                            <th id="dash_project_frame_status" class="removable" title="Frame status">Frames</th>
                            <th id="dash_project_pickup_sources_received" title="Pickup Sources Received" class="removable">PU Sour <br /> Rec</th>
                            <th id="dash_project_total_images" class="removable" title="Images Expected">Img <br/> Exp</th>
                            <th id="dash_project_total_images_received" class="removable">Img. Rec <br /> w/ PUs</th>
                            <th id="dash_project_total_images_received_rex" class="removable">Img. Rec Rex</th>
							<th id="dash_project_total_images_missing" class="removable">Img. <br /> Missing</th>
                            <th id="dash_project_total_images_missing_rex" title="Images Missing Rex" class="removable">Img Miss Rex</th>
                            <th id="new_images" title="New Images Received" class="removable">New Img Rec</th>

							<th id="dash_project_front_images_expected" title="Front Images Expected" class="removable">FR Img Exp</th>
							<th id="dash_project_front_pickups" class="removable">FR <br/> PU</th>
							<th id="dash_project_front_images_received" class="removable" title="Images Received not including pickups" alt="Images Received not including pickups">FR Img <br/> Rec</th>
							<th id="dash_project_front_images_missing" class="removable" title="Front Images Missing" >FR Img Miss</th>
							<th id="dash_project_cropster_pending_f" class="removable" title="Total FR images in Cropster now, ready to crop">Crop <br />Rdy FR</th>

							<th id="dash_project_back_images_expected" title="Back Images Expected" class="removable">BK Img Exp</th>
							<th id="dash_project_back_pickups" class="removable">BK <br/> PU</th>
							<th id="dash_project_back_images_received" class="removable" title="Images Received not including pickups" alt="Images Received not including pickups">BK Img <br/> Rec</th>
							<th id="dash_project_back_images_missing" class="removable" title="Back Images Missing">BK Img Miss</th>
							<th id="dash_project_cropster_pending_b" class="removable" title="Total BK images in Cropster now, ready to crop">Crop <br />Rdy BK</th>

                            <th id="dash_project_cropster_pending" class="removable" title="Total images that still require cropping">Crop <br /> Pend</th>
                            <th id="dash_project_cropster_ready" class="removable" title="Total images in Cropster now, ready to crop">Crop <br /> Rdy</th>
                            <th id="dash_project_pickups_expected" title="Pickups Expected" class="removable">PU Exp</th>
                            <th id="dash_project_pickups_received" title="Pickups Received" class="removable">PU Rec</th>

							<th id="dash_project_pickup_cards" class="removable">Total PU <br/> Cards</th>
							<th id="dash_project_pickup_cards_f" class="removable">PU Cards FR</th>
							<th id="dash_project_pickup_cards_b" class="removable">PU Cards BK</th>

							<th id="variables_expected" class="removable" title="Variables Expected">Var <br/> Exp</th>
							<th id="variables_received" class="removable" title="Variables Received">Var <br/> Rec</th>
							<th id="variables_missing" class="removable" title="Variables Missing">Var <br/> Miss</th>

                            <th id="licensor_schedule_front" class="removable">Licensor <br/> FR</th>
                            <th id="licensor_schedule_back" class="removable">Licensor <br/> BK</th>

                            <th title="Round 1 published">R1 Pub</th>
                            <th title="Round 1 returned">R1 Ret</th>
                            <th title="Round 2 published">R2 Pub</th>
                            <th title="Round 2 returned">R2 Ret</th>
                            <th title="Files to printer">Printer</th>

                            <th title="Printing Plate Sticker Status">Sticker</th>

                            <th>On Impo</th>
                            <th>Shipped</th>
                            <th>DM</th>

                            <th>Component</th>
                            <?php } else {  ?>
                                <th class="removable"></th>
                                <th class="removable">Sd</th>
                                <th class="removable">Form Name</th>
                                <th class="removable" title="Round">Ro</th>
                                <th class="removable" title="Revision">Rev</th>
                                <th class="removable">Description</th>
                                <th class="removable" title="Approved">App</th>
                                <th class="removable" title="Rejected">Rej</th>
                                <th class="removable" title="Pending">Pend</th>
                                <th class="removable">Not Proofed</th>
                                <th class="removable" title="Never Imposed">Never Impo</th>
                                <th class="removable" title="Inactive">Inac</th>
                                <th class="removable" title="Number of unique CPS"># CPS</th>
                                <th class="removable"># Slots</th>
                                <th class="removable">Status</th>
                                <th class="removable" title="Create an imposed proofset for this side">Proof</th>
                                <th class="removable">Anno</th>
                                <th class="removable">Grid</th>
                                <th class="removable">Ship</th>
                            <?php } ?>
                        </tr>
                    </thead>
                      <?php if(!$showByBoard && !$showByImposition) { ?>
                      <tbody id="table_body">
                        <?php
								while($subset = mysql_fetch_assoc($subsets))
								{
                                    $subset_object = $subsetsTable->fetchById($subset['id']);
									$individualSubset = new IndividualSubset($subset['id']);
                                    $licensor_schedule_f = LicensorSchedule::find($subset['id'], 'F');
                                    $licensor_schedule_b = LicensorSchedule::find($subset['id'], 'B');

                                    $extra_row_classes = '';
                                    $multi_disp = '';

                                    if($subset_object->isMasterMulti()) {
                                        $extra_row_classes .= ' isMasterMulti';
                                        $multi_disp = " <span class='multi_disp' title='This is a Master-Multi Subset'>MM</span> <img class='show_designs_from_master' id='mmexpand_{$subset['id']}' title='View Designs' src='../images/maximize.png'/>";
                                    } else if($subset_object->isDesign()) {
                                        $extra_row_classes .= " isDesignOf_{$subset_object->master_subset_id} isDesign";
                                        $multi_disp = " <span class='multi_disp' title='This is a Design Subset'>D</span>";
                                    }

                                    $dnc_ = ($subset_object->all_dnc()) ? "<span class='subset_is_dnc'>{$subset_object->get_dnc_status_str()}</span>" : "";


                                    if(count($subset_object->getBoardNumbers())) {
                                        $group_milestones = ScheduleAPI::get_schedule_dates_subset($subset['id'], false, true, "m/d",
                                            null, "ISNULL(pgm.estimated_date), pgm.estimated_date", true);

                                        $schedTdClass = 'subset_summary_schedule_board';
                                    } else {
                                        $group_milestones = ScheduleAPI::get_schedule_dates_subset($subset['id'], false, true, "m/d");
                                        $schedTdClass = '';
                                    }
                                    if(!isset($group_milestones['dates']) || !count($group_milestones['dates'])) {
                                        $group_milestones = null;
                                    }
						?>
                            <tr class="subsetRow<?php echo $extra_row_classes; ?>" id="subset_<?php echo $subset['id']; ?>_<?php echo $projectId; ?>">
                                <td>
                                    <?php
                                    if(isset($componentIdNameMap[$subset['component_id']])) {
                                        echo $componentIdNameMap[$subset['component_id']];
                                    }
                                    ?>
                                </td>
                                  <td <?php if($userPrefsView->dash_project_subset_name_green_when_approved && $individualSubset->subsetInfoArr['totalCardPanelSides'] && $individualSubset->subsetInfoArr['totalApproved'] >= $individualSubset->subsetInfoArr['totalCardPanelSides']) echo "class='group-approved'"; ?>>
                                      <a href="DashSubsetDetails.php?subsetId=<?php echo $subset['id']; ?>">
                                          <?php echo $subset['name']; ?>
                                      </a>
                                      <a href='SubjectListView.php?subsetId=<?php echo $subset['id']; ?>' target='_blank'>
                                          <img class='osle_open' title='OSLE' alt='OSLE' src="../images/SL.png"/>
                                      </a>
                                      <?php echo $multi_disp; echo $dnc_; ?>
                                  </td>
                                  <td id="cardType_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['cardType']; ?></td>
                                  <td style="<?php if($individualSubset->subsetInfoArr['all_subjects_empty']) { echo "opacity: .5;"; } ?>" id="dash_project_hi_low_topps_card_id_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['dash_hi_low_topps_card_id']; ?></td>
                                  <td id="totalCards_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['totalCards']; ?></td>
                                  <td id="totalCardPanelSides_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['totalCardPanelSides']; ?></td>
                                  <td id="totalPanelSidesApproved_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['totalApproved']; ?></td>
                                  <td id="totalPanelSidesComposed_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['totalComposed']; ?></td>
   								  <td id="totalBillingComposed_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['totalBillingComposed']; ?></td>
                                  <td id="totalPanelOurForProof_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['totalOutForProof']; ?></td>
                                  <td id="textContent_<?php echo $subset['id']; ?>">
                                      <?php
                                      echo "
                                      <a target='_blank' class='text-led-data-repo-link' href='../DataRepository/DataRepositoryReport.php?project={$projectId}&component={$subset['component_id']}-{$subset['id']}&type=&sort_by=cardid&btnSubmit=Show+Status'>
                                          {$individualSubset->subsetInfoArr['textContent']}
                                      </a>";
                                      ?>
                                  </td>
                                  <td id="frame_<?php echo $subset['id']; ?>" class="frame_td">
                                      <?php
                                          $frame_arr = json_decode($individualSubset->subsetInfoArr['frame'], true);

                                          if($frame_arr['status'] == 'none_required')
                                              echo "<img title='No frames required' class='frame_status_led' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
                                          else if($frame_arr['status'] == 'some_present')
                                              echo "<img title='Some frames present' class='frame_status_led' src='../ProofReviewCenter/img/yellowCircle.png'/>";
                                          else if($frame_arr['status'] == 'all_present')
                                              echo "<img title='All frames present' class='frame_status_led' src='../ProofReviewCenter/img/greenCircle.png'/>";
                                          else if($frame_arr['status'] == 'none_present')
                                              echo "<img title='No frames present' class='frame_status_led' src='../ProofReviewCenter/img/redCircle.png'/>";
                                          else
                                              echo "";

                                          echo "
                                          <div id='floatingframe_{$subset['id']}' class='floating_frame'>";
                                              if($frame_arr['is_manual_comp']) {
                                                  echo "Subset set to manual composition.";
                                              } else if(is_array($frame_arr['checker'])) {
                                                  foreach($frame_arr['checker'] as $pc => $checker) {
                                                      $front_is_manual_comp = isset($checker['front_is_manual_comp']) && $checker['front_is_manual_comp'];
                                                      $back_is_manual_comp = isset($checker['back_is_manual_comp']) && $checker['back_is_manual_comp'];
                                                      $panel_config_link = "{$checker['panel_code']}";

                                                      if($User->has_perm('Project Management') || $User->has_perm('Card Management')) {
                                                          $panel_config_link = "<a title='View panel in project admin' class='project_admin_frame_link' target='_blank' href='../ObjectManagementTools/specificProject.php?projectId={$projectId}#subset_{$subset['id']}'>{$checker['panel_code']}</a>";
                                                      }

                                                      $panel_span_ = "<span class='floating_frame_panel_code floating_frame_sep'>
                                                                          Panel: <b>{$panel_config_link}</b>
                                                                      </span>";

                                                      if ($front_is_manual_comp) {
                                                          $frame_images_str_front = 'Manual Comp';
                                                          $frame_assigned_str_front = 'Manual Comp';
                                                      } else {
                                                          $frame_images_str_front = ($checker['has_image_front']) ? "Images setup" : "Images not setup";
                                                          $frame_assigned_str_front = ($checker['has_frame_assigned_front']) ? "Frame assigned" : "Frame not assigned";
                                                      }

                                                      if ($back_is_manual_comp) {
                                                          $frame_images_str_back = 'Manual Comp';
                                                          $frame_assigned_str_back = 'Manual Comp';
                                                      } else {
                                                          $frame_images_str_back = ($checker['has_image_back']) ? "Images setup" : "Images not setup";
                                                          $frame_assigned_str_back = ($checker['has_frame_assigned_back']) ? "Frame assigned" : "Frame not assigned";
                                                      }

                                                      $image_span_ = "<span class='floating_frame_image_status floating_frame_sep'>
                                                                          Image FR: <b>{$frame_images_str_front}</b> <br/>
                                                                          Image BK: <b>{$frame_images_str_back}</b>
                                                                      </span>";

                                                      $frame_span_ = "<span class='floating_frame_image_setup floating_frame_sep'>";

                                                      if(!$front_is_manual_comp && $checker['has_image_front']) {
                                                          $frame_span_ .= "Frame FR: <b>{$frame_assigned_str_front}</b>";
                                                      }

                                                      if(!$back_is_manual_comp && $checker['has_image_back']) {
                                                          if($checker['has_image_front']) $frame_span_ .= "<br/>";
                                                          $frame_span_ .= "Frame BK: <b>{$frame_assigned_str_back}</b>";
                                                      }

                                                      $frame_span_ .= "</span>";

                                                      echo "
                                                        <span class='floating_frame_panel'>
                                                            {$panel_span_}
                                                            {$image_span_}
                                                            {$frame_span_}
                                                        </span> <br/>";
                                                  }
                                              }
                                          echo "</div>";
                                      ?>
                                  </td>
                                    <td id="dash_project_pickup_sources_received_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['dash_project_pickup_sources_received']; ?></td>
                                  <td id="totalImages_<?php echo $subset['id']; ?>">
									<?php echo $individualSubset->subsetInfoArr['front_images_expected'] + $individualSubset->subsetInfoArr['back_images_expected']; ?>
								  </td>
                                  <td id="imagesReceived_<?php echo $subset['id']; ?>">
									<?php
										echo $individualSubset->subsetInfoArr['totalImagesReceived'];
									?>
								  </td>
                                  <td id="imagesReceivedRex_<?php echo $subset['id']; ?>">
                                    <?php
                                        echo $individualSubset->subsetInfoArr['totalImagesReceivedRex'];
                                    ?>
                                  </td>
								  <td id="imagesMissing_<?php echo $subset['id']; ?>">
									<?php
                                    $imagesMissing = $individualSubset->subsetInfoArr['totalImages'] - $individualSubset->subsetInfoArr['totalImagesReceived'];

                                    if($imagesMissing > 0) {
                                        echo "<span style='font-weight: bold; color: red;'>{$imagesMissing}</span>";
                                    } else {
                                        echo $imagesMissing;
                                    }
									?>
								  </td>
                                  <td id="imagesMissingRex_<?php echo $subset['id']; ?>">
                                    <?php
                                    $imagesMissing = $individualSubset->subsetInfoArr['totalImages'] - $individualSubset->subsetInfoArr['totalImagesReceivedRex'];

                                    if($imagesMissing > 0) {
                                        echo "<span style='font-weight: bold; color: red;'>{$imagesMissing}</span>";
                                    } else {
                                        echo $imagesMissing;
                                    }
                                    ?>
                                  </td>

                                  <td id="new_images_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['new_images']; ?></td>

								  <td><?php echo $individualSubset->subsetInfoArr['front_images_expected']; ?></td>
								  <td><?php echo $individualSubset->subsetInfoArr['front_pickups']; ?></td>
								  <td title="Images Received not including pickups" alt="Images Received not including pickups"><?php echo $individualSubset->subsetInfoArr['front_images_received']; ?></td>
								  <td><?php echo $individualSubset->subsetInfoArr['front_images_missing']; ?></td>
								<td id="cropsterf_<?php echo $subset['id']; ?>">
								  	<a href="../Cropster/topps.php?projectId=<?php echo $projectId; ?>&componentId=<?php echo $subset['component_id']; ?>&subsetId=<?php echo $subset['id']; ?>" target="_blank"><?php echo $individualSubset->subsetInfoArr['cropsterPending_f']; ?></a>
								  </td>

								<td><?php echo $individualSubset->subsetInfoArr['back_images_expected']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['back_pickups']; ?></td>
								<td title="Images Received not including pickups" alt="Images Received not including pickups"><?php echo $individualSubset->subsetInfoArr['back_images_received']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['back_images_missing']; ?></td>
								<td id="cropsterb_<?php echo $subset['id']; ?>">
								  	<a href="../Cropster/topps.php?projectId=<?php echo $projectId; ?>&componentId=<?php echo $subset['component_id']; ?>&subsetId=<?php echo $subset['id']; ?>" target="_blank"><?php echo $individualSubset->subsetInfoArr['cropsterPending_b']; ?></a>
								  </td>

                                <td>
                                    <?php echo $individualSubset->subsetInfoArr['cropsterPending_total']; ?>
                                </td>
                                <td id="cropster_<?php echo $subset['id']; ?>">
                                    <a href="../Cropster/topps.php?projectId=<?php echo $projectId; ?>&componentId=<?php echo $subset['component_id']; ?>&subsetId=<?php echo $subset['id']; ?>" target="_blank"><?php echo $individualSubset->subsetInfoArr['cropsterPending']; ?></a>
                                </td>


                                <td id="pickupsExpected_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['pickupImagesExpected']; ?></td>
                                <td id="pickupsReceived_<?php echo $subset['id']; ?>"><?php echo $individualSubset->subsetInfoArr['pickupImagesReceived']; ?></td>


								<td><?php echo $individualSubset->subsetInfoArr['pickupCards']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['pickupCardsF']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['pickupCardsB']; ?></td>

								<td><?php echo $individualSubset->subsetInfoArr['variables_expected']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['variables_received']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['variables_expected'] - $individualSubset->subsetInfoArr['variables_received']; ?></td>

                                <?php echo "<td title='{$licensor_schedule_f->status_display_long}' style='background-color: {$licensor_schedule_f->status_display_info['color']};'>{$licensor_schedule_f->status_display_short_w_tooltip}</td>"; ?>
                                <?php echo "<td title='{$licensor_schedule_b->status_display_long}' style='background-color: {$licensor_schedule_b->status_display_info['color']};'>{$licensor_schedule_b->status_display_short_w_tooltip}</td>"; ?>

                                <?php
                                foreach($to_examine_milestone_names as $to_examine_milestone_name) {
                                    echo "<td class='{$schedTdClass}'>";
                                    if($group_milestones) {
                                        if(!empty($group_milestones['dates'][$to_examine_milestone_name])) {
                                            if(!empty($group_milestones['dates'][$to_examine_milestone_name]['actual_date_disp']) && $schedTdClass !== 'subset_summary_schedule_board') {
                                                echo $group_milestones['dates'][$to_examine_milestone_name]['actual_date_disp'];
                                            } else if(!empty($group_milestones['dates'][$to_examine_milestone_name]['estimated_date_disp'])) {
                                                echo $group_milestones['dates'][$to_examine_milestone_name]['estimated_date_disp'];
                                            } else {
                                                echo '<span title="No estimate has been made for this milestone">N/A</span>';
                                            }
                                        }
                                    }
                                    echo "</td>";
                                }
                                ?>

                                <td><?php echo $subset_object->getDashboardStickerStatusDisplayHTML(); ?></td>
                                <td><?php echo $individualSubset->getOnImpositionDashboardLED(); ?></td>
                                <td><?php echo $individualSubset->getShippedDashboardLED(); ?></td>
                                <td><?php echo $individualSubset->getDesignMasterStatusLED(); ?></td>
                                <td id="component_<?php echo $subset['id']; ?>">:<?php echo $subset['component_name']; ?></td>
                               </tr>
                        <?php $individualSubset = null; } ?>
            		  </tbody>
                      <?php } else if($showByImposition) { ?>

                        <tbody id="table_body">
                        <?php
                                $number = 0;
                                $form_names = Array();
								foreach($impos as $impo) {

                                    $has_proofset_f = $impo->has_proofset('F', null, true);
                                    $has_proofset_b = $impo->has_proofset('B', null, true);

                                    if(!isset($impo_stats_pr[$impo->imposition_id]))
                                        $impo_stats_pr[$impo->imposition_id] = array();

                                    if(!isset($impo_stats_pr[$impo->imposition_id]['B']))
                                        $impo_stats_pr[$impo->imposition_id]['B'] = array('approved' => 0, 'rejected' => 0, 'pending' => 0, 'not_proofed' => 0, 'num_never_imposed' => 0, 'inactive' => 0, 'total_unique_cps' => 0);

                                    if(!isset($impo_stats_pr[$impo->imposition_id]['F']))
                                        $impo_stats_pr[$impo->imposition_id]['F'] = array('approved' => 0, 'rejected' => 0, 'pending' => 0, 'not_proofed' => 0, 'num_never_imposed' => 0, 'inactive' => 0, 'total_unique_cps' => 0);

                                    $grid_link_f = "<a target='_blank' style='border-bottom: 0px !important;' title='View in Grid' href='DashMain_V2.php?filter_project_id={$impo->project_id}&filter_side=FR&filter_status=&filter_categories=&showByImposition={$impo->imposition_id}'><img src='../images/grid.png'/></a>";
                                    $grid_link_b = "<a target='_blank' style='border-bottom: 0px !important;' title='View in Grid' href='DashMain_V2.php?filter_project_id={$impo->project_id}&filter_side=BK&filter_status=&filter_categories=&showByImposition={$impo->imposition_id}'><img src='../images/grid.png'/></a>";

                                    $anno_center_link_f = "<a style='margin-right: 10px; text-decoration: none; border-bottom: none;' target='_blank' title=\"View Annotation Center\" href=\"../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$impo->project_id}&display_by=imposition&imposition_id={$impo->imposition_id}&panel_side=F\">
                                        <img style=\"width: 16px;\" title=\"View Annotation Center\" src=\"../images/annotation_center.png\">
                                    </a>";

                                    $anno_center_link_b = "<a style='margin-right: 10px; text-decoration: none; border-bottom: none;' target='_blank' title=\"View Annotation Center\" href=\"../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$impo->project_id}&display_by=imposition&imposition_id={$impo->imposition_id}&panel_side=B\">
                                        <img style=\"width: 16px;\" title=\"View Annotation Center\" src=\"../images/annotation_center.png\">
                                    </a>";

                                    $mark_shipped_link_f = "";
                                    $mark_shipped_link_b = "";

                                    $ship_img = "<img class='mark_shipped' src='../images/ship.png' title='Notify all of File Delivery'/>";
                                    $shipped_img = "<img style='width: 16px;' class='shipped_check' src='../images/green_check.gif' title='Shipped'/>";

                                    if($has_proofset_f) {
                                        if(!$has_proofset_f['imposition_shipped'])
                                            $mark_shipped_link_f = $ship_img;
                                        else
                                            $mark_shipped_link_f = $shipped_img;
                                    } else {
                                        $previous_has_proofset_f = $impo->check_previous_revision_has_proof_set('F', true);
                                        if($previous_has_proofset_f) {
                                            $mark_shipped_link_f = "<img class='mark_shipped' id='shipagainpsid_{$previous_has_proofset_f['id']}' src='../images/ship_again.png' title='Notify all of File Delivery AGAIN'/>";
                                        }
                                    }

                                    if($has_proofset_b) {
                                        if(!$has_proofset_b['imposition_shipped'])
                                            $mark_shipped_link_b = $ship_img;
                                        else
                                            $mark_shipped_link_b = $shipped_img;
                                    } else {
                                        $previous_has_proofset_b = $impo->check_previous_revision_has_proof_set('B', true);
                                        if($previous_has_proofset_b) {
                                            $mark_shipped_link_b = "<img class='mark_shipped' id='shipagainpsid_{$previous_has_proofset_b['id']}' src='../images/ship_again.png' title='Notify all of File Delivery AGAIN'/>";
                                        }
                                    }

                                    $description_ = str_ireplace('_', ' ', $impo->description_first_line);

                                    $impo_still_out_front = Imposition::imposition_has_pending_proof($impo->imposition_id, 'F');
                                    $front_impo_annos = $impo->get_imposition_annotations('F', 0);
                                    $front_status_arr = Imposition::calculate_impo_status_side (
                                        $impo_stats_pr[$impo->imposition_id]['F']['approved'],
                                        $impo_stats_pr[$impo->imposition_id]['F']['total_unique_cps'],
                                        count($front_impo_annos),
                                        $impo_still_out_front,
                                        true
                                    );

                                    $impo_still_out_back = Imposition::imposition_has_pending_proof($impo->imposition_id, 'B');
                                    $back_impo_annos = $impo->get_imposition_annotations('B', 0);
                                    $back_status_arr = Imposition::calculate_impo_status_side (
                                        $impo_stats_pr[$impo->imposition_id]['B']['approved'],
                                        $impo_stats_pr[$impo->imposition_id]['B']['total_unique_cps'],
                                        count($back_impo_annos),
                                        $impo_still_out_back,
                                        true
                                    );

                                    $impo_has_front = true;
                                    $impo_has_back = true;

                                    if (Form::isImpositionDescriptionNewForm($impo->description)) {
                                        $impo_has_front = Form::doesImpositionDescriptionIncludeSide($impo->description, 'F');
                                        $impo_has_back = Form::doesImpositionDescriptionIncludeSide($impo->description, 'B');
                                    }
                                    ?>
                            <?php if ($impo_has_front) { ?>
                            <tr id='imposition_<?php echo "{$impo->imposition_id}_F"; ?>'>
                                  <td><?php echo ++$number; ?></td>
                                  <td><?php $side = "FR"; $side_d = "F"; echo $side; ?></td>
                                  <td><?php $impo_link_url = "DashImpositionDetails.php?imposition_id={$impo->imposition_id}&side={$side_d}"; echo "<a href='{$impo_link_url}'>{$impo->name}</a>"; ?></td>
                                  <td><?php
                                        $round = $impo->get_current_round('F', true);
                                        if($round && !empty($round['id']))
                                            echo "<a href='../ProofReviewCenter/proofReviewCenter.php?id={$round['id']}' target='_blank'>{$round['round_num']}</a>";
                                      ?>
                                  </td>
                                  <td><?php echo "{$impo->revision}"; ?></td>
                                  <td><?php echo "{$description_}"; ?></td>
                                  <td class='impo_status_approved'><?php echo $impo_stats_pr[$impo->imposition_id]['F']['approved']; ?></td>
                                  <td class='impo_status_rejected'><?php echo $impo_stats_pr[$impo->imposition_id]['F']['rejected']; ?></td>
                                  <td class='impo_status_pending'><?php echo $impo_stats_pr[$impo->imposition_id]['F']['pending']; ?></td>
                                  <td class='impo_status_not_proofed'><?php echo $impo_stats_pr[$impo->imposition_id]['F']['not_proofed']; ?></td>
                                  <td class='impo_status_never_imposed'><?php echo $impo_stats_pr[$impo->imposition_id]['F']['num_never_imposed']; ?></td>

                                  <td class='impo_status_inactive <?php if($impo_stats_pr[$impo->imposition_id]['F']['inactive'] > 0) { echo "inactive_td"; } ?>'>
                                      <?php echo $impo_stats_pr[$impo->imposition_id]['F']['inactive'];?>
                                  </td>
                                  <td><?php echo $impo_stats_pr[$impo->imposition_id]['F']['total_unique_cps']; ?></td>
                                  <td><?php echo $impo->numslots; ?></td>
                                  <td><?php echo $front_status_arr['img']; ?></td>
                                  <td>
                                      <?php
                                        if($impo_still_out_front) {
                                            if($has_proofset_f) {
                                                echo "<a target='_blank' class='impopsviewlink' id='proofsetimpoview_{$has_proofset_f['id']}' href='../ProofReviewCenter/ProofReviewCenter.php?id={$impo_still_out_front}'>Pending Review</a>";
                                            } else {
                                                echo "<a target='_blank' href='../ProofReviewCenter/ProofReviewCenter.php?id={$impo_still_out_front}'>Pending Review</a>";
                                            }
                                        } else {
                                            if(!$impo->is_scatter) {
                                                if($has_proofset_f) {
                                                    echo "<a target='_blank' class='impopsviewlink' id='proofsetimpoview_{$has_proofset_f['id']}' href='../ProofReviewCenter/ProofReviewCenter.php?id={$has_proofset_f['id']}'>View</a>";
                                                } else {
                                                    echo "<a class='create_ps' id=\"impocreate_{$impo->imposition_id}_{$side_d}\" href='#ps_text'>Create</a>";
                                                }
                                            }
                                        }
                                      ?>
                                  </td>
                                  <td><?php echo $anno_center_link_f; ?></td>
                                  <td><?php echo $grid_link_f; ?></td>
                                  <td><?php echo $mark_shipped_link_f; ?></td>
                            </tr>
                            <?php } ?>
                            <?php if ($impo_has_back) { ?>
                            <tr id='imposition_<?php echo "{$impo->imposition_id}_B"; ?>'>
                                  <td><?php echo ++$number; ?></td>
                                  <td><?php $side = "BK"; $side_d = "B"; echo $side; ?></td>
                                  <td><?php $impo_link_url = "DashImpositionDetails.php?imposition_id={$impo->imposition_id}&side={$side_d}"; echo "<a href='{$impo_link_url}'>{$impo->name}</a>"; ?></td>
                                  <td><?php
                                        $round = $impo->get_current_round('B', true);
                                        if($round && !empty($round['id']))
                                            echo "<a href='../ProofReviewCenter/proofReviewCenter.php?id={$round['id']}' target='_blank'>{$round['round_num']}</a>";
                                      ?>
                                  </td>
                                  <td><?php echo "{$impo->revision}"; ?></td>
                                  <td><?php echo "{$description_}"; ?></td>
                                  <td class='impo_status_approved'><?php echo $impo_stats_pr[$impo->imposition_id]['B']['approved']; ?></td>
                                  <td class='impo_status_rejected'><?php echo $impo_stats_pr[$impo->imposition_id]['B']['rejected']; ?></td>
                                  <td class='impo_status_pending'><?php echo $impo_stats_pr[$impo->imposition_id]['B']['pending']; ?></td>
                                  <td class='impo_status_not_proofed'><?php echo $impo_stats_pr[$impo->imposition_id]['B']['not_proofed']; ?></td>
                                  <td class='impo_status_never_imposed'><?php echo $impo_stats_pr[$impo->imposition_id]['B']['num_never_imposed']; ?></td>

                                  <td class='impo_status_inactive <?php if($impo_stats_pr[$impo->imposition_id]['B']['inactive'] > 0) { echo "inactive_td"; } ?>'>
                                      <?php echo $impo_stats_pr[$impo->imposition_id]['B']['inactive']; ?>
                                  </td>
                                  <td><?php echo $impo_stats_pr[$impo->imposition_id]['B']['total_unique_cps']; ?></td>
                                  <td><?php echo $impo->numslots; ?></td>
                                  <td><?php echo $back_status_arr['img']; ?></td>
                                  <td>
                                  <?php
                                    if($impo_still_out_back) {
                                        if($has_proofset_b) {
                                            echo "<a target='_blank' class='impopsviewlink' id='proofsetimpoview_{$has_proofset_b['id']}' href='../ProofReviewCenter/ProofReviewCenter.php?id={$impo_still_out_back}'>Pending Review</a>";
                                        } else {
                                            echo "<a target='_blank' href='../ProofReviewCenter/ProofReviewCenter.php?id={$impo_still_out_back}'>Pending Review</a>";
                                        }
                                    } else {
                                        if(!$impo->is_scatter) {
                                            if($has_proofset_b) {
                                                echo "<a target='_blank' class='impopsviewlink' id='proofsetimpoview_{$has_proofset_b['id']}' href='../ProofReviewCenter/ProofReviewCenter.php?id={$has_proofset_b['id']}'>View</a>";
                                            } else {
                                                echo "<a class='create_ps' id=\"impocreate_{$impo->imposition_id}_{$side_d}\" href='#ps_text'>Create</a>";
                                            }
                                        }
                                    }
                                  ?>
                                  </td>
                                  <td><?php echo $anno_center_link_b; ?></td>
                                  <td><?php echo $grid_link_b; ?></td>
                                  <td><?php echo $mark_shipped_link_b; ?></td>
                            </tr>
                            <?php } ?>
                        <?php $form_names[] = $impo->name; } ?>
            		  </tbody>

                      <?php } else { ?>
                      <tbody id="table_body">
                        <?php
								while($board = mysql_fetch_assoc($boards))
								{
                                    $individualSubset = new IndividualBoard($projectId, $board['board']);

                                    $group_milestones = ScheduleAPI::get_schedule_dates_subset($board['board'], false, true, "m/d", $projectId);
                                    if(!isset($group_milestones['dates']) || !count($group_milestones['dates'])) {
                                        $group_milestones = null;
                                    }
						?>
                            <tr class="subsetRow" id="board_<?php echo $board['board']; ?>_<?php echo $projectId; ?>">
                                <td>
                                    <?php
                                    if(isset($componentIdNameMap[$board['component_id']])) {
                                        echo $componentIdNameMap[$board['component_id']];
                                    }
                                    ?>
                                </td>
                                  <?php
                                    if(!empty($board['alias']))
                                        $board_disp = "{$board['alias']} ({$board['board']})";
                                    else
                                        $board_disp = $board['board'];

                                    $boardNumWrapClasses = '';

                                    if($userPrefsView->dash_project_subset_name_green_when_approved && $individualSubset->subsetInfoArr['totalCardPanelSides'] && $individualSubset->subsetInfoArr['totalApproved'] >= $individualSubset->subsetInfoArr['totalCardPanelSides'])
                                        $boardNumWrapClasses .= "group-approved ";

                                    echo "<td class='{$boardNumWrapClasses}'><a href=\"DashSubsetDetails.php?boardId={$board['board']}&projectId={$projectId}&showByBoard=1\">{$board_disp}</a> <a target='_blank' href='SubjectListView_printable.php?project_id={$projectId}&board={$board['board']}'><img title='Print Board' alt='Print Board' src=\"../images/print_big.png\" class=\"print_osle\"/></a></td>";
                                    ?>
                                <?php
                                $resCardSubjectInGroup = mysql_query("SELECT cs.team
                                        FROM subsets su
                                        INNER JOIN components co ON su.component_id = co.id
                                        INNER JOIN cards ca ON su.id = ca.subset_id
                                        INNER JOIN card_panels cp ON ca.id = cp.card_id
                                        INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                                        WHERE
                                            su.proof_by_board = 1
                                            AND co.project_id = {$projectId}
                                            AND cp.board = {$board['board']}
                                            AND ca.active = 1
                                            AND LENGTH(cs.team) > 0
                                        ORDER BY cs.id");

                                $rowCardSubjectInGroup = mysql_fetch_assoc($resCardSubjectInGroup);

                                if ($rowCardSubjectInGroup) {
                                    $boardTeam = $rowCardSubjectInGroup['team'];
                                } else {
                                    $boardTeam = '';
                                }
                                ?>
                                  <td><?php echo $boardTeam; ?></td>
                                  <td><?php echo $individualSubset->subsetInfoArr['cardType']; ?></td>

                                  <td><?php echo $individualSubset->subsetInfoArr['dash_hi_low_topps_card_id']; ?></td>
                                  <td><?php echo $individualSubset->subsetInfoArr['totalCards']; ?></td>
                                  <td><?php echo $individualSubset->subsetInfoArr['totalCardPanelSides']; ?></td>
                                  <td><?php echo $individualSubset->subsetInfoArr['totalApproved']; ?></td>
                                  <td><?php echo $individualSubset->subsetInfoArr['totalComposed']; ?></td>
   								  <td><?php echo $individualSubset->subsetInfoArr['totalBillingComposed']; ?></td>
                                  <td><?php echo $individualSubset->subsetInfoArr['totalOutForProof']; ?></td>
                                  <td><?php echo $individualSubset->subsetInfoArr['textContent']; ?></td>
                                  <td></td>
                                <td><?php echo $individualSubset->subsetInfoArr['dash_project_pickup_sources_received']; ?></td>
                                  <td>
									<?php echo $individualSubset->subsetInfoArr['front_images_expected'] + $individualSubset->subsetInfoArr['back_images_expected']; ?>
								  </td>
                                  <td>
									<?php
										echo $individualSubset->subsetInfoArr['totalImagesReceived'];
									?>
								  </td>
                                  <td><?php echo $individualSubset->subsetInfoArr['totalImagesReceivedRex']; ?></td>
								  <td>
									<?php
										echo $individualSubset->subsetInfoArr['totalImages'] - $individualSubset->subsetInfoArr['totalImagesReceived'];
									?>
								  </td>

                                  <td>
                                    <?php
                                        echo $individualSubset->subsetInfoArr['totalImages'] - $individualSubset->subsetInfoArr['totalImagesReceivedRex'];
                                    ?>
                                  </td>

                                  <td><?php echo $individualSubset->subsetInfoArr['new_images']; ?></td>

								  <td><?php echo $individualSubset->subsetInfoArr['front_images_expected']; ?></td>
								  <td><?php echo $individualSubset->subsetInfoArr['front_pickups']; ?></td>
								  <td><?php echo $individualSubset->subsetInfoArr['front_images_received']; ?></td>
								  <td><?php echo $individualSubset->subsetInfoArr['front_images_missing']; ?></td>
								<td>
								  	<?php echo $individualSubset->subsetInfoArr['cropsterPending_f']; ?>
								  </td>

								<td><?php echo $individualSubset->subsetInfoArr['back_images_expected']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['back_pickups']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['back_images_received']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['back_images_missing']; ?></td>
								<td>
								  	<?php echo $individualSubset->subsetInfoArr['cropsterPending_b']; ?>
                                </td>

                                <td>
                                    <?php echo $individualSubset->subsetInfoArr['cropsterPending_total']; ?>
                                </td>
                                <td>
                                    <?php echo $individualSubset->subsetInfoArr['cropsterPending']; ?>
                                </td>


                                <td><?php echo $individualSubset->subsetInfoArr['pickupImagesExpected']; ?></td>
                                <td><?php echo $individualSubset->subsetInfoArr['pickupImagesReceived']; ?></td>


								<td><?php echo $individualSubset->subsetInfoArr['pickupCards']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['pickupCardsF']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['pickupCardsB']; ?></td>

								<td><?php echo $individualSubset->subsetInfoArr['variables_expected']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['variables_received']; ?></td>
								<td><?php echo $individualSubset->subsetInfoArr['variables_expected'] - $individualSubset->subsetInfoArr['variables_received']; ?></td>

                                  <td></td>
                                  <td></td>

                                  <?php
                                foreach($to_examine_milestone_names as $to_examine_milestone_name) {
                                    echo "<td>";
                                    if($group_milestones) {
                                        if(!empty($group_milestones['dates'][$to_examine_milestone_name])) {
                                            if(!empty($group_milestones['dates'][$to_examine_milestone_name]['actual_date_disp'])) {
                                                echo $group_milestones['dates'][$to_examine_milestone_name]['actual_date_disp'];
                                            } else if(!empty($group_milestones['dates'][$to_examine_milestone_name]['estimated_date_disp'])) {
                                                echo $group_milestones['dates'][$to_examine_milestone_name]['estimated_date_disp'];
                                            } else {
                                                echo '<span title="No estimate has been made for this milestone">N/A</span>';
                                            }
                                        }
                                    }
                                    echo "</td>";
                                }
                                ?>
                                <td></td>
                                <td><?php echo $individualSubset->getOnImpositionDashboardLED(); ?></td>
                                <td><?php echo $individualSubset->getShippedDashboardLED(); ?></td>
                                <td></td>
                                <td>:</td>
                               </tr>
                        <?php } ?>
            		  </tbody>
                      <?php } ?>
            </table>

            <div style="display: block; clear: both; padding-top: 15px;">
                <div style="float: left; margin-bottom: 10px !important;">
                    <img src="../images/lightning.png" title="Instant Card Search" style="margin-right: 8px;" />
                    <input type="text" id="cardSearch" name="cardSearch"/>
                </div>
            </div>

            <?php if($showByImposition) { ?>
                <div style="float: right;">
                    <label style='display: inline; font-family: Verdana; font-size: 10px; font-weight: 900; padding-bottom: 5px; margin-top: 0px !important;'>Show Scattr</label>
                    <input style='display: inline; margin-right: 20px;' type="checkbox" id="show_scattr" <?php if($include_scatter) echo "checked='checked'"; ?>/>

                    <label style='display: inline; font-family: Verdana; font-size: 10px; font-weight: 900; padding-bottom: 5px; margin-top: 0px !important;'>Hide Approved</label>
                    <input style='display: inline;' type="checkbox" id="hide_approved_impo" />
                </div>
            <?php } ?>

			<table id="searchResultsCard" style="display: none; width: 550px; clear: left;">
                      <thead>
                        <tr>
                          <th>Card</th>
                          <th>Project</th>
                          <th>Subset</th>
                        </tr>
                      </thead>
                      <tbody id="search_table_body"></tbody>
            </table>
        </div>
</div>
<div style="display:none">
	<div id="ps_text">
		<p>
            <label style="font-size: 12px; clear: both;">Extra Emails: </label>
            <span style="color: #444; font-size: 11px; padding-bottom: 5px;">Ex: user@rex3.com, user@collectfanatics.com</span><br/>
			<input type="text" style="width: 230px;" id="ps_extra_emails" /> <br/>
			<label style="font-size: 12px; clear: both; padding-bottom: 5px;">Note: </label>
			<textarea style="width: 230px; height: 80px;" id="ps_note"></textarea> <br/>
            <button style="margin-top: 5px;" id="create_ps_">Create PS</button>
		</p>
	</div>
</div>
<script type="text/javascript" src="../script/dash_drop_down_handler.js"></script>
<script type="text/javascript">
    var imposition_id_to_create, side_to_create, confirmed = [], projects_for_select = {};
    var project_code = '<?php echo $project['code']; ?>';
    var is_chrome = navigator.userAgent.toLowerCase().indexOf('chrome') > -1;
    var projects_for_select_ = <?php echo json_encode($projects->toArray()); ?>;

    var column_types_to_reset = {
        'totalCards': true,
        'totalCardPanelSides': true,
        'totalPanelSidesApproved': true,
        'totalPanelSidesComposed': true,
        'totalPanelOurForProof': true,
        'totalImages': true,
        'imagesReceived': true,
        'cropster': true,
        'textContent': true
    };

    function get_text_compare_led(master_image, col_image) {
        var statuses = {
            'varstatus_not_setup': true,
            'varstatus_not_required': true,
            'varstatus_received': true,
            'varstatus_not_received': true,
            'varstatus_some_received': true
        };

        var to_return = null;
        $.each(statuses, function(k,v) {
            if(master_image.hasClass(k) && col_image.hasClass(k)) {
                to_return = col_image;
                return false;
            }
        });

        if(to_return !== null)
            return to_return;

        if(master_image.hasClass('varstatus_some_received') || col_image.hasClass('varstatus_some_received'))
            return col_image;
    }

    function isNumber(n) {
        return !isNaN(parseFloat(n)) && isFinite(n);
    }

    function rollup_designs() {
        var frame_image_map = {
            'none_required': $('<img class="multi_frame_led" src="../ProofReviewCenter/img/lightGreenCircle.png" title="No frames required"/>'),
            'some_present': $('<img class="multi_frame_led" src="../ProofReviewCenter/img/yellowCircle.png" title="Some frames present"/>'),
            'all_present': $('<img class="multi_frame_led" src="../ProofReviewCenter/img/greenCircle.png" title="All frames present"/>'),
            'none_present': $('<img class="multi_frame_led" src="../ProofReviewCenter/img/redCircle.png" title="No frames present"/>')
        };

        $('.isMasterMulti').each(function() {
            var that = $(this);
            var master_subset_id = that.attr('id').split('_');
            master_subset_id = master_subset_id[1];
            var column_indexes_to_rollup = [];
            var current_frame_led_obj = null;
            var current_frame_led_title = '';
            var design_frame_led_title = '';
            var design_frame_led_obj = null;
            var current_frame_td = null;

            that.find('td').each(function() {
                var that_td = $(this);
                var col_name = that_td.attr('id').split('_').shift();

                if(isNumber(that_td.text())) {
                    var link = null;
                    var anchor = that_td.find('a');

                    if(anchor.length > 0) {
                        link = anchor.clone();
                    }

                    that_td.text(0);
                    column_indexes_to_rollup.push({'index': that_td.index(), 'is_link': link});
                } else if(that_td.hasClass('frame_td') && col_name.toLowerCase().indexOf('frame') != -1) {
                    // in frame col
                    current_frame_td = that_td;
                }
            });

            $('.isDesignOf_'+master_subset_id).each(function() {
                var that_row = $(this);
                var design_subset_id = that_row.attr('id').split('_');
                design_subset_id = design_subset_id[1];

                $.each(column_indexes_to_rollup, function() {
                    var col_val = that_row.find('td:eq('+this.index+')');
                    var master_column_val = that.find('td:eq('+this.index+')');
                    col_val = parseInt(col_val.text());
                    master_column_val = parseInt(master_column_val.text());
                    var new_val = master_column_val+col_val;

                    if(this.is_link !== null) {
                        this.is_link.text(new_val);
                        new_val = $('<div>').append(this.is_link.clone()).html();
                    }

                    that.find('td:eq('+this.index+')').html(new_val);
                });

                design_frame_led_obj = that_row.find('.frame_status_led');

                if(design_frame_led_obj.length > 0) {
                    design_frame_led_title = design_frame_led_obj.attr('title');
                } else {
                    design_frame_led_title = '';
                }

                var d_fr_status = get_frame_status(design_frame_led_title);
                var c_fr_status = get_frame_status(current_frame_led_title);

                if(d_fr_status == c_fr_status || current_frame_led_obj === null) {
                    current_frame_led_obj = frame_image_map[d_fr_status].clone();
                } else if(d_fr_status == 'some_present' || c_fr_status == 'some_present') {
                    current_frame_led_obj = frame_image_map['some_present'].clone();
                } else if(d_fr_status == 'all_present' || c_fr_status == 'all_present') {
                    current_frame_led_obj = frame_image_map['some_present'].clone();
                } else {
                    current_frame_led_obj = frame_image_map['none_present'].clone();
                }

                current_frame_led_title = current_frame_led_obj.attr('title');
            });

            current_frame_td.empty().append(current_frame_led_obj);
        });

        hide_designs();
    }

    function get_frame_status(frame_title) {
        frame_title = frame_title.toLowerCase();

        if(!frame_title || frame_title.indexOf('no frames required') != -1) {
            return 'none_required';
        } else if(frame_title.indexOf('some frames present') != -1) {
            return 'some_present';
        } else if(frame_title.indexOf('all frames present') != -1) {
            return 'all_present';
        } else if(frame_title.indexOf('no frames present') != -1) {
            return 'none_present';
        } else {
            return 'none_required';
        }
    }

    function show_designs_from_master(master_subset_id, that) {
        var is_designs = $($('.isDesignOf_'+master_subset_id).get().reverse());
        var that_row = that.closest('tr');
        is_designs.each(function() {
            var that_d = $(this);
            that_d.remove();
            that_d.insertAfter(that_row);
        });
        is_designs.show();
        that.addClass('showing_designs_of');
    }

    function hide_designs_from_master(master_subset_id, that) {
        $('.isDesignOf_'+master_subset_id).hide();
        that.removeClass('showing_designs_of');
    }

    $('.show_designs_from_master').live('click', function() {
        var that = $(this);

        if(that.hasClass('showing_designs_of'))
            hide_designs_from_master(that.attr('id').split('_').pop(), that);
        else
            show_designs_from_master(that.attr('id').split('_').pop(), that);
    });

    function hide_multi_masters() {
        $('.isMasterMulti').hide();
    }

    function hide_designs() {
        $('.isDesign').hide();
    }

    $(document).ready(function() {
	    imposition_ids = [];
        is_single_imposition = false;
        imposition_in_project = '<?php echo $projectId; ?>';
		var ctrlPressed = false;
		$(window).keydown(function(evt) {
		  if (evt.which == 17) { // ctrl
		    ctrlPressed = true;
		  }
		}).keyup(function(evt) {
		  if (evt.which == 17) { // ctrl
		    ctrlPressed = false;
		  }
		});

		<?php if($userPrefsView->name != 'Production View'
                 && $userPrefsView->name != 'Billing View'
                 && $userPrefsView->name != 'Image View - Rex') { ?>
        $("th.removable").live("click", function() {
            var that = $(this);
            var columnName = that.attr('id');
            if(viewEditable && ctrlPressed)
            {
                $.ajax({
                    type: "POST",
                    url: "DashMiscInfo.php",
                    data: "removeColumnFromView=<?php echo $userPrefsView->id; ?>&columnName=" + columnName + "",
                    dataType: "text",
                    success: function(data) {
                        buildFilterString();
                    }
                });
            }
        });
		<?php } ?>

       implementDatatables();

       function implementDatatables()
       {
           <?php if(!$showByImposition) { ?>
                    $("#projectDetailTable").dataTable({
                		//"aaSorting": [],
                        "aaSorting": [[1,'asc']],
                        "iDisplayLength": 9999,
                        "aoColumns": [
                        <?php

                        if($userPrefsView->dash_project_component_name) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        echo "null,";

                        if($showByBoard) echo "null,";

                        if($userPrefsView->dash_project_card_type) echo "null,";
						else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_hi_low_topps_card_id) echo "null,";
                        else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_total_cards) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_total_card_panel_sides) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_total_approved) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_total_composed) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_billing_composed) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_out_for_proof) echo "null,";
						else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_text_content) echo "{ \"sType\": \"html\" },";
						else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_frame_status) echo "{ \"sType\": \"html\", bSearchable: false },";
                        else echo "{ \"bVisible\": false, bSearchable: false },";

                        if($userPrefsView->dash_project_pickup_sources_received) echo "null,";
                        else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_total_images) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_total_images_received) echo "null,";
						else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_total_images_received_rex) echo "null,";
                        else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_total_images_missing) echo "null,";
						else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_total_images_missing_rex) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->new_images) echo "null,";
                        else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_front_images_expected) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_front_pickups) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_front_images_received) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_front_images_missing) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_cropster_pending_f) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_back_images_expected) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_back_pickups) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_back_images_received) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_back_images_missing) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_cropster_pending_b) echo "null,";
						else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_cropster_pending_total) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_cropster_pending) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_pickups_expected) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_pickups_received) echo "null,";
                        else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_pickup_cards) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_pickup_cards_f) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_pickup_cards_b) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_variables_expected) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_variables_received) echo "null,";
						else echo "{ \"bVisible\": false },";

						if($userPrefsView->dash_project_variables_missing) echo "null,";
						else echo "{ \"bVisible\": false },";

                        if($showByBoard) {
                            echo "{ \"bVisible\": false },";
                            echo "{ \"bVisible\": false },";
                        } else {
                            if($userPrefsView->dash_licensor_schedule_fr) echo "null,";
                            else echo "{ \"bVisible\": false },";

                            if($userPrefsView->dash_licensor_schedule_bk) echo "null,";
                            else echo "{ \"bVisible\": false },";
                        }

                        if($userPrefsView->dash_project_schedule_getProofStatusR1) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_schedule_getReturnedStatusR1) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_schedule_getProofStatusR2) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_schedule_getReturnedStatusR2) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_schedule_getFilesToPrinter) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($showByBoard) {
                            echo "{ \"bVisible\": false },";
                        } else {
                            if($userPrefsView->dash_project_sticker_status) echo "null,";
                            else echo "{ \"bVisible\": false },";
                        }

                        if($userPrefsView->dash_project_subset_on_imposition) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($userPrefsView->dash_project_subset_shipped) echo "null,";
                        else echo "{ \"bVisible\": false },";

                        if($showByBoard) {
                            echo "{ \"bVisible\": false },";
                        } else {
                            if($userPrefsView->dash_project_design_master_status) echo "null,";
                            else echo "{ \"bVisible\": false },";
                        }

                        ?>
						{ "bVisible": false }
                		],
                        "bAutoWidth": false,
                        "oLanguage": {
                			"sLengthMenu": 'Display <select>'+
								'<option value="99999">All</option>'+
                				'<option value="15">15</option>'+
                				'<option value="30">30</option>'+
                				'<option value="45">45</option>'+
                			 	'</select> records'
                		}
                	});
                <?php } else { ?>
                implement_impo_table();
                <?php } ?>
                $("#projectDetailTable").stickyTableHeaders();
       }

        function implement_impo_table() {
            $("#projectDetailTable").dataTable({
                "aaSorting": [[0,'asc']],
                "iDisplayLength": 9999,
                "aoColumns": [
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                null,
                <?php if($User->has_perm('File Shipping')) { ?>
                null
                <?php } else { ?>
                { "bVisible": false }
                <?php } ?>
                ],
                "bAutoWidth": false,
                "oLanguage": {
                    "sLengthMenu": 'Display <select>'+
                        '<option value="99999">All</option>'+
                        '<option value="15">15</option>'+
                        '<option value="30">30</option>'+
                        '<option value="45">45</option>'+
                        '</select> records'
                }
            });
        }

        var dashboardView = $("#dashboardView");
        dashboardView.bind("change", buildFilterString);

		function buildFilterString() {
			var dashboardViewId = dashboardView.val();
			if(dashboardViewId == "grid")
                window.open('DashMain_V2.php?filter_project_id=<?php echo $projectId; ?>&filter_side=&filter_status=&filter_categories=');
			else if(dashboardViewId == "billing")
                window.location = "imageBillingView.php?project_id=<?php echo $project['id']; ?>";
            else if(dashboardViewId == "imageviewrex") {
                window.location = "SubsetImagesInfo.php?project_id=<?php echo $project['id']; ?>";
            }
            else if(dashboardViewId == 'parallels') {
                window.location = "ParallelsOutline.php?projectCode=<?php echo $project['code']; ?>";
            }
            else if(dashboardViewId == "user_settings")
                window.location = "../Messaging/userPreferences.php";
            else
                window.location = "DashProjectDetails.php?projectId=<?php echo $projectId; ?>&dashboardView=" + dashboardViewId + "<?php if($showByBoard) echo "&showByBoard=1"; ?>";
		}

        $("#compSelect").bind("change", function(){
            var componentToFilter = $(this).val();
            $("input[type=text]").val(componentToFilter).keyup();
        });

        $("#subsetSelect").bind("change", function(){
            var subsetToFilter = $(this).val();
            $("input[type=text]").val(subsetToFilter).keyup();
        });

        $("#statusSelect").bind("change", function(){
            var statusToFilter = $(this).val();
            $("input[type=text]").val(statusToFilter).keyup();
        });

        var cardSearch = $("#cardSearch");
        cardSearch.live("change", function() {
            var searchString = cardSearch.val();
            $("#searchResultsCard").fadeOut();
            $("#search_table_body").empty();

            $.ajax({
                type: "POST",
                url: "DashMiscInfo.php",
                data: "cardSearch=" + searchString + "&projectId=<?php echo $projectId; ?>",
                dataType: "json",
                success: function(json) {
                    var previous_project_code = '';
					if(searchString.indexOf("|") === -1) {
						if($("#searchResultsCard thead tr").find('th').size() > 3) {
							$("#searchResultsCard thead tr").find('th').eq(-1).remove();
						}
                    	$.each(json, function() {
							if(this.project_code == previous_project_code) { return true; }
	                       $("#search_table_body").append("<tr><td><a href='DashSubsetDetails.php?subsetId=" + this.subset_id + "&cardId=" + this.card_id + "'>" + this.topps_card_id + "</a></td><td><a href='DashProjectDetails.php?projectId=" + this.project_id + "'>" + this.project_code + "</a></td><td><a href='DashSubsetDetails.php?subsetId=" + this.subset_id + "&cardId=" + this.card_id + "'>" + this.subset_name + "</a></td></tr>");
							previous_project_code = this.project_code;
	                    });
					} else {
						if($("#searchResultsCard thead tr").find('th').size() == 3) {
							$("#searchResultsCard thead tr").append("<th>Proof Name</th>");
						}
						$.each(json, function() {
							if(this.project_code == previous_project_code) { return true; }
	                       $("#search_table_body").append("<tr><td><a href='DashSubsetDetails.php?subsetId=" + this.subset_id + "&cardId=" + this.card_id + "'>" + this.topps_card_id + "</a></td><td><a href='DashProjectDetails.php?projectId=" + this.project_id + "'>" + this.project_code + "</a></td><td><a href='DashSubsetDetails.php?subsetId=" + this.subset_id + "&cardId=" + this.card_id + "'>" + this.subset_name + "</a></td><td><a href='../ProofReviewCenter/getProofSetAnnotations.php?id=" + this.proof_set_id + "&proof_set_page_id=" + this.proof_set_page_id + "'>" + this.proof_set_name + "</a></td></tr>");
						previous_project_code = this.project_code;
	                    });
					}

                    $("#searchResultsCard").fadeIn('fast', function() {
						window.scrollTo(0, $('body').height());
					});
                }
            });
        });

		$("#projectDetailTable_length").append($("#DashFilters"));

        $("#showBySel").change(function() {
           window.location = $(this).val();
        });

        $("#projectDetailTable").find("tr").find(".all_approved").each(function() {
            $(this).parent().addClass("green");
        });

        $('#create_ps_').live('click', function() {
            var that = this;
            $(that).hide().after("<p id='news_'>Creating...</p>");
            var note = $('#ps_note').val().trim();
            var extra_emails = $('#ps_extra_emails').val();
            var impo_str = imposition_id_to_create+"-"+side_to_create;

            if($.inArray(impo_str, confirmed) === -1) {
                var user_confirmed = false;
                var confirm_inactive_ok = "&confirm_inactive_ok=0";
            } else {
                var user_confirmed = true
                var confirm_inactive_ok = "&confirm_inactive_ok=1";
            }

            $.ajax({
                type: "POST",
                url: "class.CreatePSFromImpo.php",
                data: "create_from_impo="+imposition_id_to_create+"&side="+side_to_create+"&ps_note="+encodeURIComponent(note)+"&extra_emails="+extra_emails+confirm_inactive_ok,
                dataType: "json",
                success: function(data) {
                    //console.log(data); return;
                    if("has_inactive" in data && data.has_inactive && !user_confirmed) {
                        $(that).show();
                        $('#news_').hide();
                        alert("This imposition has inactive cards. Please click create again to confirm.");
                        confirmed.push(impo_str);
                    } else if("has_pending_proof" in data && data.has_pending_proof) {
                        $(that).show();
                        $('#news_').hide();
                        alert("This imposition is already out for proof.");
                    } else {
                        window.location = "../ProofReviewCenter/ProofReviewCenter.php?id="+data.id;
                    }
                }
            });
        });

        $('.create_ps').live('click', function() {
            var id = $(this).attr('id');
            var idarr = id.split('_');
            imposition_id_to_create = idarr[1];
            side_to_create = idarr[2];

            $("#"+id).fancybox({
                'scrolling'		: 'no',
                'titleShow'		: false,
                'disableNavButtons' : true,
                'onClosed'		: function() {

                }
            });

            $("#"+id).trigger('click');
        });

        $('img.on-impo-led').live('click', function() {
            var that = $(this);
            var td = that.parent();
            var row = td.parent();
            var id_split = row.attr('id').split('_');
            var ident = id_split[1];
            var project_id = id_split[2];
            var group_type = 'subset';

            if(id_split[0] === 'board') {
                group_type = 'board';
            }

            td.find('ul.impo-names-wrap').remove();

            $.getJSON('../api/getImpositionsFromGroup.php', { ident: ident, project_id: project_id, group_type: group_type }, function(results) {
                var wrap = $('<ul class="impo-names-wrap"/>');
                $.each(results, function() {
                    wrap.append('<li>'+this.name+'</li>');
                });
                td.append(wrap);
            });
        });

        $('#show_scattr').live('click', function() {
            if($(this).is(":checked")) {
                window.location = window.location + "&include_scatter=1";
            } else {
                window.location = window.location.href.substring(0, window.location.href.indexOf("&include_scatter=1"));
            }
        });

        $('#hide_approved_impo').live('click', function() {
            if($(this).is(":checked")) {
                $('.all_approved').each(function() {
                    $(this).hide();
                });
            } else {
                $('.all_approved').each(function() {
                    $(this).show();
                });
            }
        });

        $('.inactive_td').click(function() {
            var arr = $(this).parent().attr('id').split('_');
            var impo_id = arr[1];
            var side = arr[2];
            window.location = "DashImpositionDetails.php?imposition_id="+impo_id+"&side="+side+"&focus_status=status_Inactive";
        });

    <?php if($User->has_perm('Licensor Management') && $userPrefsView && $userPrefsView->name == 'Licensor View') { ?>
        $('tr.subsetRow').live('click', function() {
            window.open('ToppsLicensorsSchedule.php?project_id=<?php echo $project['id']; ?>');
        });
    <?php }

        if($rollup_designs) {
            echo "rollup_designs();";
        }

        if($hide_multi_masters) {
            echo "hide_multi_masters();";
        }
    ?>

    $("img.frame_status_led").click(function() {
        var that = $(this);
        var subset_id_ = that.parent().attr('id').split('_').pop();
        var floating_frame_sub = $('#floatingframe_'+subset_id_);
        var frame_container_was_visible = floating_frame_sub.is(':visible');
        $('.floating_frame').hide();

        if(!frame_container_was_visible) {
            floating_frame_sub.show();
        }
    });
});
</script>
<?php if($showByImposition) { ?>
    <script type="text/javascript" src="../script/imposition_shipped_popup.js"></script>
<?php } ?>
<script type="text/javascript" src="../script/jquery.stickytableheaders.js"></script>
<script type="text/javascript" src="../script/hide_headers_and_footers.js"></script>
<script type="text/javascript">
    hide_tcf_headers_listeners.push(function() {
        $('#linkHolder > a, #projectDetailTable_paginate, .osle_open, #projectDetailTable_filter').hide();
        $('#cardSearch').parent().hide();
    });
</script>
<?php include('../includes/footer.php'); ?>