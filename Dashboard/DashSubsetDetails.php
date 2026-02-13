<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Common.php');
require_once('DashMiscInfo.php');
require_once('../includes/class.ProofGroupMilestones.php');
require_once('../includes/class.ProjectBoards.php');
require_once('class.CardPanelsNoZ.php');
require_once('../Messaging/class.userPreferences.php');

if (isset($_REQUEST['statusFilter']) && !empty($_REQUEST['statusFilter']))
    $statusFilter = mysql_real_escape_string($_REQUEST['statusFilter']);
else
    $statusFilter = null;

$userPrefs = new MessagingUserPreferences($User->id);

$projectsTable = new Projects();
$subsetsTable = new Subsets();
$proofGroupMilestonesTable = new Proofgroupmilestones();
$show_design_column = false;
$design_subsets = null;
$has_pu_variables_with_pu_card_sources = false;
$panelCodesSideNotReq = array('F' => array(), 'B' => array());

if (isset($_GET['showByBoard'])) {
    $showByBoard = true;
    $boardId = $_GET['boardId'];
    $currentProjectId = $_GET['projectId'];
    $currentProject = $projectsTable->fetchById($currentProjectId);
    $alias_res = mysql_query("SELECT alias FROM board_status WHERE project_id={$currentProjectId} AND board={$boardId}");
    $alias_r = mysql_fetch_assoc($alias_res);
    $alias = $alias_r['alias'];
    $row_card_type = null;
    $projectBoardsT = new ProjectBoards();
    $projectBoard = $projectBoardsT->fetchByProjectIdAndBoard($currentProjectId, $boardId);

    if ($projectBoard) {
        $panelCodesSideNotReq['F'] = $projectBoard->getPanelCodesAllNoRequired('front');
        $panelCodesSideNotReq['B'] = $projectBoard->getPanelCodesAllNoRequired('back');
    }
} else {
    $subsetId = mysql_real_escape_string($_REQUEST['subsetId']);
    $showByBoard = false;
    $currentSubset = $subsetsTable->fetchById($subsetId);

    if (!$currentSubset) {
        throw new Exception("Subset not found");
    }

    $currentComponentO = $currentSubset->getComponent();
    $currentProject = $currentComponentO->getProject();
    $currentProjectId = $currentProject->id;
    $currentComponent = $currentComponentO->name;
    $currentComponentId = $currentComponentO->id;

    if ($currentSubset && $currentSubset->isMasterMulti()) {
        $design_subsets = $currentSubset->getDesigns();
        $show_design_column = true;
    }
    $res_card_type = mysql_query("SELECT * FROM card_types WHERE id={$currentSubset->card_type}");
    $row_card_type = mysql_fetch_assoc($res_card_type);

    foreach ($currentSubset->getPanels() as $subsetPanel) {
        if ($subsetPanel["composition_not_required_front"]
            || ($row_card_type && !$row_card_type["front_required"])) {
            $panelCodesSideNotReq['F'][] = $subsetPanel['panel_code'];
        }

        if ($subsetPanel["composition_not_required_back"]
            || ($row_card_type && !$row_card_type["back_required"])) {
            $panelCodesSideNotReq['B'][] = $subsetPanel['panel_code'];
        }
    }

    $card_panels_with_pu_vars = CardPanelsNoZ::fetchBySubsetWithPickupVariables($currentSubset['id']);
    if ($card_panels_with_pu_vars && count($card_panels_with_pu_vars)) {
        foreach ($card_panels_with_pu_vars as $cp_w_pu_var) {
            $cp_w_pu_var->get_pickup_info();

            if ($cp_w_pu_var->has_pickup_variables) {
                if ($cp_w_pu_var->has_pickup_variable_front && $cp_w_pu_var->is_pickup_variable_source_pickup_card('F')) {
                    $has_pu_variables_with_pu_card_sources = true;
                } else if ($cp_w_pu_var->has_pickup_variable_back && $cp_w_pu_var->is_pickup_variable_source_pickup_card('B')) {
                    $has_pu_variables_with_pu_card_sources = true;
                }
            }
        }
    }
}

$subsets = $subsetsTable->fetchByProject($currentProjectId, 'name ASC', null);
$projects = $projectsTable->fetchActiveAndNotShipped('code ASC');

$cardsTable = new Cards();
$panelCodesArr = array();

if (isset($_REQUEST['cardId']))
    $cardToFeature = $cardsTable->fetchById($_REQUEST['cardId']);
else
    $cardToFeature = null;

if (isset($_GET['showInactive']))
    $showInactive = true;
else
    $showInactive = false;

if (!$showByBoard) {
    if ($design_subsets) {
        $subsetsIdStr = "";
        foreach ($design_subsets as $design_subset) {
            $subsetsIdStr .= "'{$design_subset['id']}',";
        }
        $subsetsIdStr .= "'{$subsetId}',";
        $subsetsIdStr = substr($subsetsIdStr, 0, -1);
        $cards = mysql_query("SELECT sss.card_object, ca.do_not_compose, ca.subset_id, sss.card_panel_side
                                  FROM subset_status_summary_panel_side sss
                                  LEFT JOIN cards ca ON sss.subset_id = ca.subset_id
                                                     AND sss.topps_card_id = ca.topps_card_id
                                  WHERE sss.subset_id IN ({$subsetsIdStr})");
    } else {
        $cards = mysql_query("SELECT sss.card_object, ca.do_not_compose, ca.subset_id, sss.card_panel_side
                                      FROM subset_status_summary_panel_side sss
                                      LEFT JOIN cards ca ON sss.subset_id = ca.subset_id
                                                         AND sss.topps_card_id = ca.topps_card_id
                                      WHERE sss.subset_id={$subsetId}");
    }
} else {
    $subsetsIdStr = "";
    foreach ($subsets as $sub) {
        $subsetsIdStr .= "'{$sub['id']}',";
    }
    $subsetsIdStr = substr($subsetsIdStr, 0, -1);
    $cards = mysql_query("SELECT sss.card_object, ca.do_not_compose, ca.subset_id, sss.card_panel_side
                              FROM subset_status_summary_panel_side sss
                              LEFT JOIN cards ca ON sss.subset_id = ca.subset_id
                                                 AND sss.topps_card_id = ca.topps_card_id
                              WHERE sss.subset_id IN ({$subsetsIdStr})");
}

if (!$showByBoard) {
    $res_lock = mysql_query("SELECT
                               cp.id
                            FROM subsets su
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            WHERE
                               su.id='{$subsetId}'
                               AND (cp.production_lock_front = 1 OR cp.production_lock_back = 1)");

    $commons = Common::fetch_all_commons_by_subset($subsetId);

    $anno_center_link = "
        <a href='../ProofReviewCenter/AnnotationCenter.php?preload=1&project_id={$currentProject['id']}&component_id={$currentComponentId}&group_type=subset&group_type_unique={$subsetId}'
            target='_blank' style='text-decoration: none;'>
            <img class='annotation_center_link' title='View Annotation Center' src='../images/annotation_center.png'>
        </a>";

    $imageReportLink = '
        <a class="back" title="Rex Image View"
                               href="../Dashboard/SubsetImagesInfo.php?subset_id=' . $subsetId . '" 
                               target="_blank">
        <img src="../images/camera2.png" style="opacity: .85; width: 18px;"/></a>
    ';
} else {
    $res_lock = mysql_query("SELECT
                                cp.id
                             FROM subsets su
                             INNER JOIN cards ca ON su.id = ca.subset_id
                             INNER JOIN card_panels cp ON ca.id = cp.card_id
                             WHERE
                                cp.board = {$boardId}
                                AND su.proof_by_board = 1
                                AND (cp.production_lock_front = 1 OR cp.production_lock_back = 1)");

    $commons = Common::fetch_all_commons_by_board($currentProject['id'], $boardId);

    $anno_center_link = "";

    $imageReportLink = '
        <a class="back" title="Rex Image View"
                               href="../Dashboard/SubsetImagesInfo.php?viewType=board&project_id=' . $currentProject['id'] . '&board=' . $boardId . '" 
                               target="_blank">
        <img src="../images/camera2.png" style="opacity: .85; width: 18px;"/></a>
    ';
}

if (mysql_num_rows($res_lock) > 0) {
    $subset_has_lock = true;
} else {
    $subset_has_lock = false;
}

function has_queued_annotations($subset_id)
{
    $res_anno = mysql_query("SELECT
                                anq.*
                            FROM annotation_queue anq
                            INNER JOIN projects pr ON anq.project_code = pr.code
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                                                AND ca.topps_card_id = anq.topps_card_id
                                                AND ca.active = 1
                            WHERE
                                anq.has_flowed = 0
                                AND anq.is_stetted = 0
                                AND su.id = {$subset_id}");

    return (mysql_num_rows($res_anno) > 0) ? true : false;
}

$variableHolders = '';
function createVariableHolder($card)
{
    $holder = '<div class="variable_holder" id="text_vars_' . $card['cardId'] . '_' . $card['panel_code'] . '_' . $card['side'] . '_' . $card['plate_number'] . '">';
    $holder .= '<div style="padding-bottom: 10px;">';
    $displayed_repo = false;

    foreach ($card['text_info'] as $text) {
        if ($displayed_repo && isset($text['in_repo']) && $text['in_repo'])
            continue;

        if ($text['card_var_val'] == 0) {
            if (isset($text['in_repo']) && $text['in_repo']) {
                $holder .= "<img style='margin-right: 5px;' width='14' src=\"../images/yellow_ex_sm.png\"/>";
            } else {
                $holder .= "<img style='margin-right: 5px;' width='14' src=\"../images/red_x.png\"/>";
            }
        } else {
            if (isset($text['in_repo']) && $text['in_repo']) {
                $holder .= "<img style='margin-right: 5px;' width='14' src=\"../images/yellow_ex_sm.png\"/>";
            } else {
                $holder .= "<img style='margin-right: 5px;' width='14' src=\"../images/green_check.gif\"/>";
            }
        }
        $holder .= "{$text['name']} <br/>";

        if (isset($text['in_repo']) && $text['in_repo']) {
            $displayed_repo = true;
        }
    }

    if (isset($card['text_info_pu']) && count($card['text_info_pu']) > 0) {
        $holder .= "<br/><b>Pickups</b> <br/>";
        foreach ($card['text_info_pu'] as $text_pu) {
            $holder .= "{$text_pu['desc']} <br/>";
        }
    }

    $holder .= "</div><a href='javascript:;' class='variable_holder_close'>Close</a></div>";
    return $holder;
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Topps Card Factory :: Dashboard</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet"/>
        <link href="../ProofReviewCenter/css/tooltip.css" media="screen" rel="stylesheet"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery-ui-1.8.4.custom.js"></script>
        <script src="../ProofReviewCenter/js/attention_box.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <script type="text/javascript" src="../Dashboard/card_image_popup_display.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" href="../Messaging/css/button_style.css" type="text/css" media="screen"/>
        <link rel="stylesheet" href="../css/dash_subset_details.css" type="text/css"/>
        <?php
        if ($userPrefs->stretch_project_details_to_window_size) {
            echo '<link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

                <style type="text/css">
                    #main_content, #content {  width: 99% !important; }
                    #top_nav_main { width: 99.85% !important; }
                </style>';
        }
        ?>
        <script type="text/javascript">var statusesToShowInFilter = []</script>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h4 style="margin-bottom: 5px !important;">
                <?php
                if (strlen($currentProject['name']) > 40)
                    echo substr($currentProject['name'], 0, 40) . '...';
                else
                    echo $currentProject['name'];
                ?>
                <span style="margin-left: 40px;">
                    <?php
                    if (!$showByBoard) {
                        echo $currentSubset['name'];
                    } else {
                        echo "Board: " . $boardId;
                        echo "<span style='margin-left: 40px;'>Alias: <input style='margin-left: 5px; padding: 3px;' type=\"text\" class=\"alias\" id=\"alias_{$currentProjectId}_{$boardId}\" value=\"{$alias}\"/></span>";
                    }
                    ?>
                </span>
                <span id="linkHolder" style="float: right;">
                    <?php if (!$showByBoard) { ?>
                        <?php if (has_queued_annotations($currentSubset['id'])) { ?>
                            <a style="margin-right: 5px;" class='anno_queues'
                               href="../includes/panel_annotation_queue.php?subset_id=<?php echo $currentSubset['id']; ?>"
                               target="blank">
                            <img title="Annotations in queue" alt="Annotations in queue" class="top_bar_img"
                                 src='../images/queue.png'/>
                        </a>
                        <?php } ?>
                        <?php if ($subset_has_lock) { ?>
                            <a style="margin-right: 10px;" class='locks-n-queues'
                               href="../includes/panel_locker.php?subset_id=<?php echo $currentSubset['id']; ?>"
                               target="blank">
                            <img id="lock_queue" src='../images/unlock.png' title="Locked Cards" alt="Locked Cards"/>
                        </a>
                        <?php } ?>
                        <img src="../ObjectManagementTools/ui/refresh.png" title="Refresh Subset" alt="Refresh Subset"
                             id="refresh_subset"/>
                        <?php if ($User->is_rex_user()) { ?>
                            <?php echo $imageReportLink; ?>
                            <a class="back" title="Pickup Card Info"
                               href="../Dashboard/SubsetPickupCardsInfo.php?subset_id=<?php echo $currentSubset['id']; ?>"
                               target="_blank">
                        <img src="../images/pickup_card.png"/></a>
                            <?php echo $anno_center_link; ?>
                        <?php } else { ?>
                            <a class="back" title="Image Reports"
                               href="../reports/reports.php?project=<?php echo $currentProjectId; ?>&component=<?php echo $currentComponent; ?>&subset=<?php echo $currentSubset['name']; ?>&report=1"
                               target="_blank">
                        <img title="Image Reports" src="../images/image_report.jpg"/></a>
                        <?php } ?>

                        <?php
                        if ($has_pu_variables_with_pu_card_sources) {
                            echo "
                                <a style='text-decoration: none !important;' href='SubsetVariablesInfoWarnings.php?subset_id={$currentSubset['id']}' target='_blank'>
                                    <img style='width: 16px;' title='View variable errors' src='../images/variable_error.png'/>
                                </a>
                            ";
                        }
                    } else {
                        ?>
                        <?php if ($User->is_rex_user()) { ?>
                            <?php echo $imageReportLink; ?>
                        <?php } ?>
                    <?php } ?>
                    <?php
                    if (!$showByBoard) {
                        if ($currentSubset->has_design_master())
                            echo "<img title='Design Master Preview' src='../images/eye.png' class='show_lightbox_dm_images' id='subsetiddm_{$currentSubset['id']}'/>";
                        else
                            echo '<img title="The design master is not routing yet." src="../images/eye.png" class="show_lightbox_dm_images show_lightbox_dm_images_disabled"/>';

                        if ($currentSubset->hasSchedule() && !$currentSubset->all_dnc())
                            echo "<img title='Schedule Available' src='../images/calendar_top_only.png' class='view_schedule_dates_subset_popup sched_date_icon' id='subsetidsched_{$currentSubset['id']}'/>";
                        else
                            echo '<img title="No Schedule Available" src="../images/calendar_top_only.png" class="no_schedule_icon sched_date_icon"/>';
                    }
                    ?>
                    <?php if (!$showByBoard) { ?>
                        <a class="back subset_setup_link" target='_blank' title="Subset Setup"
                           href="../ObjectManagementTools/specificProject.php?projectId=<?php echo $currentProjectId; ?>#subset_<?php echo $currentSubset['id']; ?>">
                        <img title="Subset Setup" src="../ObjectManagementTools/ui/edit.png"/>
                    </a>
                    <?php } ?>
                    <a class="back"
                       href="DashProjectDetails.php?projectId=<?php echo $currentProjectId; ?><?php if ($showByBoard) echo "&showByBoard=1"; ?>">Back</a></span>
            </h4>

            <div id="DashFilters">
                <select id="projSelect">
                    <?php
                    foreach ($projects as $project) {
                        if ($currentProjectId == $project['id'])
                            echo "<option selected='selected' value='{$project['id']}'>{$project['code']}</option>";
                        else
                            echo "<option value='{$project['id']}'>{$project['code']}</option>";
                    }
                    ?>
                </select>
                <?php if (!$showByBoard) { ?>
                    <select id="subSelect">
                        <?php
                        foreach ($subsets as $subset) {
                            if ($subsetId == $subset['id'])
                                echo "<option selected='selected' value='{$subset['id']}'>{$subset->gName()}</option>";
                            else
                                echo "<option value='{$subset['id']}'>{$subset->gName()}</option>";
                        }
                        ?>
                    </select>

                    <?php
                    if ($design_subsets && count($design_subsets)) {
                        echo "<select id='design_sub_selector'>";
                        echo "<option value=''>Designs</option>";
                        foreach ($design_subsets as $design_sub_) {
                            echo "<option value='{$design_sub_['id']}'>{$design_sub_['name']}</option>";
                        }
                        echo "</select>";
                    }

                }
                ?>
                <select id="panelSelect">
                    <option value=''>Panel</option>
                </select>
                <select id="sideSelect">
                    <option value=''>Side</option>
                    <option value=':FR'>FR</option>
                    <option value=':BK'>BK</option>
                </select>
                <select id="statusSelect">
                    <option value=''>Status</option>
                </select>
                <?php if (!$showByBoard) { ?>
                    <a href="SubjectListView.php?subsetId=<?php echo $subsetId; ?>" target="_blank"
                       style="text-decoration: none;">
                        <img title="View the OSLE" style="width: 16px; vertical-align: text-bottom;"
                             src="../images/SL_tall.png"/>
                    </a>
                <?php } ?>
            </div>

            <table cellpadding="0" cellspacing="0" id="cardListTable">
                <thead>
                <tr>
                    <th width="60">Topps ID</th>
                    <th>Plate <br/> Num</th>
                    <th>Rev</th>
                    <th>Card #</th>
                    <th>Subject <br/> Name</th>
                    <th>Team</th>
                    <th>Pos</th>
                    <th><?php if (!$showByBoard) {
                            echo "Legal";
                        } else {
                            echo "Subset";
                        } ?></th>
                    <th>Brd</th>
                    <th>Status</th>
                    <th>Text</th>
                    <th>SL Vars</th>
                    <th>Img</th>
                    <th>Impo</th>
                    <th>Cropster <br/> Pending</th>
                    <th>Panel <br/> Code</th>
                    <th>Side</th>
                    <?php if ($show_design_column) echo "<th>Design</th>"; ?>
                </tr>
                </thead>
                <tbody id="table_body">
                <?php while ($cardRow = mysql_fetch_assoc($cards)) {
                    if ($row_card_type
                        && !$row_card_type['back_required']
                        && $cardRow['card_panel_side'] === 'B') {
                        continue;
                    }

                    if ($row_card_type
                        && !$row_card_type['front_required']
                        && $cardRow['card_panel_side'] === 'F') {
                        continue;
                    }

                    $card = json_decode($cardRow['card_object'], true);

                    if (in_array($card['panel_code'], $panelCodesSideNotReq[$cardRow['card_panel_side']], true)) {
                        continue;
                    }

                    if (!empty($cardRow['do_not_compose'])) {
                        $card['status'] = 'Do Not Compose';
                        $card['imageStatus'] = "<img width='20' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
                        $card['variable_count'] = "<img width='20' src='../ProofReviewCenter/img/lightGreenCircle.png'/>";
                        $additional_class = "do_not_compose ";
                        $card_link = "<a title=\"DNC - View Source: {$cardRow['do_not_compose']}\" href=\"routing.php?goto_dash_source_from_do_not_compose={$card['cardId']}\">{$card['topps_card_id']}-{$card['panel_code']}-{$card['side']}</a>";
                    } else {
                        $additional_class = "";
                        $card_link = "<a href=\"DashPageHistory.php?cardId={$card['cardId']}&panelCode={$card['panel_code']}&panelSide={$card['side']}\">{$card['topps_card_id']}-{$card['panel_code']}-{$card['side']}</a>";
                    }

                    if (!$showInactive && $card['active'] == 0) {
                        continue;
                    }

                    if ($showByBoard && $card['board'] != $boardId) {
                        continue;
                    }

                    if (!$showByBoard && $design_subsets && count($design_subsets)) $design_class = "designid_{$cardRow['subset_id']} ";
                    else $design_class = '';

                    $card['name'] = trim($card['name']);
                    $card['card_title'] = trim($card['card_title']);

                    $subNotIdentified = (empty($card['name']) && empty($card['card_title']));
                    ?>
                    <tr class="cardRow <?php echo "{$additional_class} {$design_class}";
                    if ($card['active'] == 0) {
                        echo "inactive-row ";
                    }
                    if ($subNotIdentified) {
                        echo "sub-not-identified-row ";
                    } ?>" <?php if ($subNotIdentified) {
                        echo "title='Subject not identified for this Card ID'";
                    } ?>
                        id="card_<?php echo $card['cardId']; ?>_<?php echo $card['panel_code']; ?>_<?php echo $card['side']; ?>_<?php echo $card['plate_number']; ?>">
                        <td><?php echo $card_link; ?></td>
                        <td><?php echo $card['plate_number']; ?></td>
                        <td><?php echo $card['round']; ?></td>
                        <td><?php echo $card['card_number']; ?></td>
                        <td>
                            <?php
                            if (empty($card['name']) && isset($card['card_title'])) {
                                echo "<span title='{$card['card_title']}'>{$card['card_title']}</span>";
                            } else if (mb_strlen($card['name']) < 50) {
                                echo "<span title='{$card['name']}'>{$card['name']}</span>";
                            } else {
                                echo "<span title='{$card['name']}'>" . mb_substr($card['name'], 0, 50) . "...</span>";
                            }
                            ?>
                        </td>
                        <td><?php echo $card['team']; ?></td>
                        <td>
                            <?php
                            $card['position'] = htmlspecialchars($card['position']);
                            if (strlen($card['position']) > 10)
                                echo "<a href='javascript:;' style='border: none;' title=\"{$card['position']}\" alt='{$card['position']}'>" . substr($card['position'], 0, 10) . '...</a>';
                            else
                                echo $card['position'];
                            ?>
                        </td>

                        <?php if (!$showByBoard) { ?>
                            <td>
                                <?php
                                if (strlen($card['legal']) > 19)
                                    echo substr($card['legal'], 0, 15) . '...';
                                else
                                    echo $card['legal'];
                                ?>
                            </td>
                        <?php } else { ?>
                            <td>
                                <?php
                                if (strlen($card['subset_name']) > 19)
                                    echo substr($card['subset_name'], 0, 15) . '...';
                                else
                                    echo $card['subset_name'];
                                ?>
                            </td>
                        <?php } ?>
                        <td><?php echo $card['board']; ?></td>
                        <td><?php echo $card['status']; ?></td>
                        <td id="vars_<?php echo $card['cardId']; ?>_<?php echo $card['panel_code']; ?>_<?php echo $card['side']; ?>_<?php echo $card['plate_number']; ?>"
                            class="variable_buttons"><?php echo $card['variable_count']; ?></td>
                        <td class="slvars_cps_wrap"
                            id="slvars_wrap_<?php echo "{$card['card_panel_id']}_{$card['side']}"; ?>">
                            <?php
                            if (isset($card['vars']) && isset($card['vars']['sl'])) {
                                $num_slvars_total = 0;
                                $num_slvars_received = 0;
                                foreach ($card['vars']['sl'] as $slvar) {
                                    $num_slvars_total++;
                                    if (!$slvar['missing'])
                                        $num_slvars_received++;
                                }
                                if ($num_slvars_total == 0)
                                    echo "<img title='Not Required' src='../ProofReviewCenter/img/lightGreenCircle.png'/>"; // not required
                                else if ($num_slvars_received == 0)
                                    echo "<img title='None Received' src='../ProofReviewCenter/img/redCircle.png'/>"; // none received
                                else if ($num_slvars_received == $num_slvars_total)
                                    echo "<img title='All Received' src='../ProofReviewCenter/img/greenCircle.png'/>"; // all received
                                else
                                    echo "<img title='Some Received' src='../ProofReviewCenter/img/yellowCircle.png'/>"; // some received
                            }
                            ?>
                        </td>
                        <td width="50" class="card_image_popup_display_panel_id"
                            id="cipopup-<?php echo "{$card['card_panel_id']}-{$card['side']}"; ?>"><?php echo $card['imageStatus']; ?></td>
                        <td>
                            <?php
                            if (isset($card['imposition_id']) && !empty($card['imposition_id'])) {
                                echo
                                    '<a class="impoStatus" target="_blank" href="DashImpositionDetails.php?imposition_id=' . $card['imposition_id'] . '&side=' . $card['side'][0] . '">
                                        <img width="20" class="imageStatus varStatus" title="' . $card['imposition_name'] . '" src="../ProofReviewCenter/img/greenCircle.png">
                                    </a>';
                            }
                            ?>
                        </td>
                        <td>
                            <?php if ($showByBoard) { ?>
                                <a href="../Cropster/topps.php?projectId=<?php echo $currentProjectId; ?>"
                                   target="_blank"><?php echo $card['cropster']; ?></a>
                            <?php } else { ?>
                                <a href="../Cropster/topps.php?projectId=<?php echo $currentProjectId; ?>&componentId=<?php echo $currentComponentId; ?>&subsetId=<?php echo $currentSubset['id']; ?>"
                                   target="_blank"><?php echo $card['cropster']; ?></a>
                            <?php } ?>
                        </td>
                        <td>:<?php echo $card['panel_code'];
                            $panelCodesArr[] = $card['panel_code']; ?></td>
                        <td>:<?php echo $card['side']; ?></td>
                        <?php
                        if ($show_design_column) {
                            if (strlen($card['subset_name']) > 15) {
                                $truncated_design_name = substr($card['subset_name'], 0, 15) . '..';
                                echo "<td class='truncated_design design_col_td' title='{$card['subset_name']}'>{$truncated_design_name}</td>";
                            } else {
                                echo "<td class='design_col_td' title='{$card['subset_name']}'>{$card['subset_name']}</td>";
                            }
                        }
                        ?>
                    </tr>
                    <script type="text/javascript">
                        if ($.inArray("<?php echo $card['status']; ?>", statusesToShowInFilter) === -1) {
                            statusesToShowInFilter.push("<?php echo $card['status']; ?>");
                        }
                    </script>

                    <?php
                    $variableHolders .= createVariableHolder($card);
                }
                if ($commons && is_array($commons)) {
                    foreach ($commons as $common) {
                        $design_col = ($show_design_column) ? "<td></td>" : '';

                        if ($row_card_type
                            && $common->card_panel_side == 'B'
                            && !$row_card_type['back_required']) {
                            continue;
                        }

                        if ($row_card_type
                            && $common->card_panel_side == 'F'
                            && !$row_card_type['front_required']) {
                            continue;
                        }

                        echo "
                                <tr class='cardRow commonRow'>
                                    <td>
                                        <a href='DashPageHistoryCommon.php?project_id={$common->project_id}&topps_card_id={$common->topps_card_id}&card_panel_code={$common->card_panel_code}&card_panel_side={$common->card_panel_side}'>
                                            {$common->topps_card_id}-{$common->card_panel_code}-{$common->side_str}
                                        </a>
                                    </td>
                                    <td></td>
                                    <td>{$common->version}</td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td>{$common->status_str}</td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    {$design_col}
                                </tr>
                                ";
                    }
                }
                ?>
                </tbody>
            </table>
            <?php echo $variableHolders; ?>
            <input type="checkbox" id="showInactive" <?php if ($showInactive) echo "checked"; ?>> Show inactive?
            <div style="clear: both;" id="cardVariableSelectionList"></div>
        </div>
        <div id="dmsubset_holder_<?php if (!$showByBoard) echo $currentSubset['id']; ?>"></div>
    </div>
    <script type="text/javascript" src="../script/dash_drop_down_handler.js"></script>
    <script type="text/javascript">
        var projects_for_select_ = <?php echo json_encode($projects->toArray()); ?>;
        var projects_for_select = {};
        var page_name_title = 'DashSubsetDetails';

        $(document).ready(function () {
            implementDatatables();

            $.each(statusesToShowInFilter, function () {
                $("#statusSelect").append("<option value='" + this + "'>" + this + "</option>");
            });

            <?php if($subset_has_lock) { ?>
            var is_red = false;

            var ticker = function () {
                if (!is_red) {
                    $('#lock_queue').attr('src', '../images/lock.png');
                    is_red = true;
                } else {
                    $('#lock_queue').attr('src', '../images/unlock.png');
                    is_red = false;
                }

                setTimeout(ticker, 1000);
            }

            ticker();
            <?php } ?>

            $(".variable_buttons").bind("click", function (e) {
                var ident = $(this).attr('id');

                var x = this.offsetLeft;
                var y = this.offsetTop;

                $(".variable_holder").fadeOut('fast');
                var $text_data = $("#text_" + ident + "");
                if ($text_data.text().trim() != '') {
                    $text_data.css({'position': 'absolute', 'left': x, 'top': y, 'z-index': 12}).fadeIn('fast');
                }
            });

            $(".variable_holder_close").bind('click', function () {
                $(".variable_holder").fadeOut('fast');
            });

            $("#showInactive").bind('change', function () {
                if ($(this).is(":checked")) {
                    <?php if($showByBoard) { ?>
                    window.location = "DashSubsetDetails.php?projectId=<?php echo $currentProjectId; ?>&boardId=<?php echo $boardId; ?>&showInactive=1&showByBoard=1";
                    <?php } else { ?>
                    window.location = "DashSubsetDetails.php?subsetId=<?php echo $subsetId; ?>&showInactive=1";
                    <?php } ?>
                } else {
                    <?php if($showByBoard) { ?>
                    window.location = "DashSubsetDetails.php?projectId=<?php echo $currentProjectId; ?>&boardId=<?php echo $boardId; ?>&showByBoard=1";
                    <?php } else { ?>
                    window.location = "DashSubsetDetails.php?subsetId=<?php echo $subsetId; ?>";
                    <?php } ?>
                }
            });

            function implementDatatables() {
                var cardListTable = $("#cardListTable");
                cardListTable.dataTable({
                    <?php if($cardToFeature === null) { ?>
                    "aaSorting": [[0, 'asc'], [1, 'asc']],
                    <?php } else { ?>
                    "aaSorting": [],
                    <?php } ?>
                    "iDisplayLength": 9999,
                    "aoColumns": [
                        null,
                        {"bVisible": false},
                        null,
                        null,
                        null,
                        null,
                        null,
                        null,
                        null,
                        null,
                        null,
                        <?php if ($User->id == 24 || $User->id == 12) echo 'null'; else echo '{ "bVisible": false }'; ?>,
                        null,
                        null,
                        {"bVisible": false},
                        {"bVisible": false},
                        {"bVisible": false}
                        <?php if ($show_design_column) echo ", null"; ?>
                    ],
                    "bAutoWidth": false,
                    "oLanguage": {
                        "sLengthMenu": 'Display <select>' +
                            '<option <?php if ($statusFilter != null) echo "selected='selected'"; ?> value="99999">All</option>' +
                            '<option value="20">20</option>' +
                            '<option value="45">45</option>' +
                            '<option value="100">100</option>' +
                            '</select> records'
                    }
                });
                cardListTable.stickyTableHeaders();
            }

            $("#subSelect").bind("change", function () {
                var subsetId = $(this).val();
                window.location = "DashSubsetDetails.php?subsetId=" + subsetId + "";
            });

            $("#statusSelect").bind("change", function () {
                var statusToFilter = $(this).val();
                $("input[type=text]").val(statusToFilter).keyup();
            });

            $("#panelSelect").bind("change", function () {
                var panelToFilter = $(this).val();
                $("input[type=text]").val(panelToFilter).keyup();
            });

            $("#sideSelect").bind("change", function () {
                var sideToFilter = $(this).val();
                $("input[type=text]").val(sideToFilter).keyup();
            });

            var panelCodes = [];
            <?php
            $i = 0;
            foreach (array_unique($panelCodesArr) as $panelCode) {
                echo "panelCodes[{$i}] = \"{$panelCode}\";";
                $i++;
            }
            ?>

            var panelSelect = $('#panelSelect');
            $.each(panelCodes, function () {
                panelSelect.append("<option value=':" + this + "'>" + this + "</option>");
            });

            <?php
            if ($cardToFeature) {
                echo "$(\"input[type=text]\").val(\"{$cardToFeature['topps_card_id']}\").keyup();";
            }
            ?>

            $("#refresh_subset").live("click", function () {
                var subset_id = <?php echo (!$showByBoard) ? "'{$subsetId}';" : "null;"; ?>
                    $(this).replaceWith("<img src='../images/spinner.gif' style='height: 22px;'/>");

                if (subset_id) {
                    $.ajax({
                        type: "GET",
                        url: "_cron_updateCardList_panel_side.php",
                        data: "updateBySubset=" + subset_id,
                        success: function () {
                            $.ajax({
                                type: "GET",
                                url: "_cron_updateSubsetList.php",
                                data: "specificSubset=" + subset_id,
                                success: function () {
                                    window.location = window.location;
                                }
                            });
                        }
                    });
                }
            });

            $('.alias').live('change', function () {
                var arr = $(this).attr('id').split('_');
                var board_num = arr[2];
                var proj_id = arr[1];

                $.ajax({
                    type: "POST",
                    url: "../ProofReviewCenter/class.ProofGroups.php",
                    data: "update_board_alias=1&project_id=" + proj_id + "&board_num=" + board_num + "&alias=" + $(this).val(),
                    dataType: "json",
                    success: function (data) {

                    }
                });
            });

            sort_select($('#subSelect'));
        });

        $('#design_sub_selector').change(function () {
            var that_sel = $(this);
            var design_id = that_sel.val();
            var cardRows = $('.cardRow');
            cardRows.show();

            if (design_id) {
                cardRows.not('.designid_' + design_id).hide();
            }
        });

        $('.design_col_td').live('click', function () {
            $('.truncated_design').each(function () {
                var that_td = $(this);
                var text = that_td.text();
                that_td.text(that_td.attr('title'));
                that_td.attr('title', text);
            });
        });

        function sort_select(select_obj) {
            var my_options = select_obj.find('option');
            var selected = select_obj.val();

            my_options.sort(function (a, b) {
                if (a.text > b.text) return 1;
                else if (a.text < b.text) return -1;
                else return 0
            })

            select_obj.empty().append(my_options);
            select_obj.val(selected);
        }
    </script>
    <script type="text/javascript" src="../script/show_dm_images_for_subset.js"></script>
    <script type="text/javascript" src="../script/view_schedule_dates_subset_popup.js"></script>
    <script type="text/javascript" src="../script/jquery.stickytableheaders.js"></script>
    <script type="text/javascript" src="../script/variable_info.js"></script>
<?php include('../includes/footer.php'); ?>