<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');

require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.ImagePlates.php');
require_once('../includes/class.SubsetImagePlates.php');
require_once('../includes/class.ProofgroupMilestones.php');
require_once('../includes/class.ProjectEffects.php');
require_once('../includes/class.Board.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');
require_once('class.CardImagesNoZ.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$imagePlatesClass = new ImagePlates();
$subsetPanelsClass = new SubsetPanels();
$subsetImagePlatesClass = new SubsetImagePlates();
$proofGroupMilestonesT = new Proofgroupmilestones();
$milestonesT = new Milestones();
$projectEffectsT = new ProjectEffects();
$subsetPanels = array();

$project = null;
$board = null;
$subset_id = null;
$load_images = false;
$components = array();
$subsets = array();
$preload_component = false;
$retouchVendorNames = array();
$link_id_root = 0;
$link_id_disp = '';
$existing_plates = array();
$projectEffects = array();
$viewType = 'subset';
$viewTypes = array('subset', 'board');
$subsetsWithDesignMasters = array();
$imageSuppliedSchedDate = null;
$dashboardStatusRow = null;

if (isset($_GET['viewType'])
    && in_array($_GET['viewType'], $viewTypes, true)) {
    $viewType = $_GET['viewType'];
}

if ($viewType === 'board'
    && isset($_GET['project_id'], $_GET['board'])
    && is_numeric($_GET['board'])) {
    if (is_numeric($_GET['project_id'])) {
        $project = $projectsTable->fetchById((int)$_GET['project_id']);
    } else {
        $project = $projectsTable->fetchByCode($_GET['project_id']);
    }

    $board = new Board($project->id, $_GET['board']);
    $subsets = $board->get_subsets();
    $images = CardImagesNoZ::getImageStatusDisplayByBoard($project->id, $board->board_num);
    $load_images = true;

    foreach ($subsets as $subset) {
        foreach ($subset->getPanels() as $subsetPanel_) {
            $subsetPanels[] = $subsetPanel_;
        }
    }

    $imageSuppliedSchedDate = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('img_supp', $project->id, $board->board_num, null, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);
} else if ($viewType === 'subset'
    && isset($_GET['subset_id'])
    && is_numeric($_GET['subset_id'])) {
    $subset_id = (int)$_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);
    $components = $componentsTable->fetchByProject($project['id']);
    $subsets = $subsetsTable->fetchByComponent($component, null, true);
    $images = CardImagesNoZ::getImageStatusDisplay($subset);
    $load_images = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';
    $subsetPanels = $subsetPanelsClass->fetchPanelsBySubsetId($subset_id, 'panel_code');
    $subsetRetouchVendor = $subset->get_retouch_vendor();

    if ($subsetRetouchVendor) {
        $retouchVendorNames[] = $subsetRetouchVendor->company;
    }

    $imageSuppliedSchedDate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('img_supp', $subset_id, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);

    if ($subset->has_design_master()) {
        $subsetsWithDesignMasters[] = $subset;
    }

    $dashboardStatusRes = mysql_query("select * from subset_status where subset_id = {$subset_id}");
    $dashboardStatusRow = mysql_fetch_assoc($dashboardStatusRes);
} else if (isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = true;
}

if ($load_images) {
    if ($project) {
        $projectEffects = $projectEffectsT->fetchByProjectId($project->id);
    }

    if (count($retouchVendorNames) > 0) {
        $retouchVendorNames = array_unique($retouchVendorNames);
    }

    if (count($subsetPanels)) {
        foreach ($subsetPanels as $subsetPanel) {
            if (!isset($existing_plates[$subsetPanel->panel_code])) {
                $existing_plates[$subsetPanel->panel_code] = array('F' => array(), 'B' => array());
            }

            $subsetImagePlates = $subsetImagePlatesClass->fetchBySubsetPanelId($subsetPanel->id);

            foreach ($subsetImagePlates as $subsetImagePlate) {
                $existing_plates[$subsetPanel->panel_code][$subsetImagePlate->subset_panel_side][] = $subsetImagePlate->image_plate_id;
            }
        }
    }
}

if (isset($_REQUEST['check_if_staged'])
    && empty($_REQUEST['check_if_staged'])) {
    $check_if_staged = false;
} else {
    $check_if_staged = true;
}

$projects = $projectsTable->fetchActive('code ASC');
$evaluated_panels_status = array();
$panels_in_list = array();
$sides_in_list = array();
$positions_in_list = array();
$boards_in_list = array();

if ($User->username === 'krio') {
    CumulusCIPFuncs::$debug = true;
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Image Report</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" href="../css/subset_images_info.css">
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>
                Image View

                <span id="project_info_holder">
                        <b>Project:</b>

                        <select id="project_select">
                            <option value="0">Project</option>
                            <?php
                            foreach ($projects as $project_) {
                                if (isset($project) && $project_['id'] == $project['id'])
                                    $selected = " selected='selected' ";
                                else
                                    $selected = '';

                                echo "<option {$selected} value='{$project_['id']}'>{$project_['code']}</option>";
                            }
                            ?>
                        </select>

                    <?php if ($viewType === 'subset') { ?>
                        <b id="component_select_label_wrap">Component:</b>

                        <select id="component_select">
                            <?php
                            foreach ($components as $component_) {
                                if (isset($component) && $component_['id'] == $component['id'])
                                    $selected = " selected='selected' ";
                                else
                                    $selected = '';

                                echo "<option {$selected} value='{$component_['id']}'>{$component_['name']}</option>";
                            }
                            ?>
                        </select>

                        <b id="subset_select_label_wrap">Subset:</b>

                        <select id="subset_select">
                            <?php
                            foreach ($subsets as $subset_) {
                                if (isset($subset) && $subset_['id'] == $subset['id'])
                                    $selected = " selected='selected' ";
                                else
                                    $selected = '';

                                echo "<option {$selected} value='{$subset_['id']}'>{$subset_['name']}</option>";
                            }
                            ?>
                        </select>
                    <?php } else { ?>
                        <b id="board_select_label_wrap">Board:</b>

                        <select id="board_select">
                            <?php
                            if ($project) {
                                foreach ($project->getBoardNumbers() as $board_) {
                                    if ($board && $board_ == $board->board_num) {
                                        $selected = " selected='selected' ";
                                    } else {
                                        $selected = '';
                                    }

                                    echo "<option {$selected} value='{$board_}'>{$board_}</option>";
                                }
                            }
                            ?>
                        </select>
                    <?php } ?>
                    </span>
            </h5>
            <?php if ($load_images) { ?>
                <?php

                if (count($retouchVendorNames)) {
                    echo "<span class='subset_retouch_vendor'>Retoucher: <b>";
                    echo implode(", ", $retouchVendorNames);
                    echo "</b></span>";
                }

                if (count($projectEffects)) {
                    $effect_names = array();

                    foreach ($projectEffects as $projectEffect) {
                        $effect_names[] = $projectEffect->name;
                    }

                    echo "<span class='project_effects'>Effects: <b>" . implode(' / ', $effect_names) . "</b></span>";
                }

                if ($viewType === 'subset' && $subset->all_dnc()) {
                    echo "<span class='subset_is_dnc'>{$subset->get_dnc_status_str()}</span>";
                } else if ($viewType === 'board' && $board->all_dnc()) {
                    echo "<span class='subset_is_dnc'>{$board->get_dnc_status_str()}</span>";
                }

                /*if ($viewType === 'subset' && $subset_id && $dashboardStatusRow && $dashboardStatusRow['does_have_image_errors']) {
                    echo '<a class="image_warning_wrap" title="Image Warnings" target="_blank" href="SubsetImagesInfoWarnings.php?subset_id=' . $subset_id . '"><img src="../images/warning.png"/></a>';
                }*/
                ?>

                <span id="right_top_menu">
                    <?php
                    if ($imageSuppliedSchedDate) {
                        echo "<span id='target_date'><b>Target: " . date('n/j/Y', strtotime($imageSuppliedSchedDate)) . "</b></span>";
                    }

                    if (count($subsetsWithDesignMasters)) {
                        foreach ($subsetsWithDesignMasters as $subsetWithDesignMaster) {
                            echo '<img id="subsetiddm_' . $subsetWithDesignMaster->id . '" title="View design master preview ' . $subsetWithDesignMaster->name . '" src="../images/eye.png" class="show_lightbox_dm_images"/>';
                        }
                    } else {
                        echo '<img title="The design master is not routing yet." src="../images/eye.png" class="show_lightbox_dm_images show_lightbox_dm_images_disabled"/>';
                    }
                    ?>

                    <?php if ($link_id_root) { ?>
                        <img id='rex_image_view_printable_csv' src='../images/blue-down-arrow.png'
                             title='Export to csv'/>
                    <?php } ?>

                    <?php if ($viewType === 'subset') { ?>
                        <a target="_blank"
                           href="SubsetImagesInfo_printable.php?subset_id=<?php echo $subset_id; ?>"><img
                                src='../images/print.png' title='View Printable'/></a>

                        <a class="back" title="Image Reports"
                           href="../reports/reports.php?project=<?php echo $project['id']; ?>&component=<?php echo $component['name']; ?>&subset=<?php echo $subset['name']; ?>&report=1"
                           target="_blank">
                            <img title="Image Reports" src="../images/image_report.jpg"/>
                        </a>
                    <?php } ?>
            </span>
                <div id="dropdown_filters">
                    <?php
                    $imagePlates = $imagePlatesClass->fetchAllImagePlates();
                    echo "<b><u>Assigned Image Plates</u></b><br/>";

                    foreach (array('Fronts', 'Backs') as $ipSide) {
                        echo "<div style='float: left; position: inline; margin-right: 40px;'>";
                        echo "<span class='image_plate_side_title'>{$ipSide}</span><br/>";

                        foreach ($existing_plates as $epPanelCode => $existing_plate) {
                            echo "<b>Panel {$epPanelCode}</b><br/>";
                            $found_panel_image_plates = false;

                            foreach ($imagePlates as $imagePlate) {
                                if (in_array($imagePlate->id, $existing_plates[$epPanelCode][$ipSide[0]])) {
                                    echo htmlentities($imagePlate->action_label) . "<br/>";
                                    $found_panel_image_plates = true;
                                }
                            }

                            if ($found_panel_image_plates === false) {
                                echo "None setup<br/>";
                            }

                            echo "<br/>";
                        }

                        echo "</div>";
                    }
                    ?>
                </div>
                <div id="image_filters">
                    <div>
                        <label class="main_label">Card ID</label>
                        <input style="width: 60px;" type="text"
                               id="card_id_filter" placeholder="ex. 5002"/>
                    </div>
                    <div id="tpia_pu_status_filter_wrap">
                        <select id="tpia_pu_status_filter">
                            <option value="">TPIA Source Statuses</option>
                        </select>
                    </div>
                </div>
                <table id="main_table">
                    <thead>
                    <th>Image</th>
                    <?php if ($viewType === 'subset' && $subset['proof_by_board']) echo "<th>Board</th>"; ?>
                    <th>Image Status</th>
                    <th>Last Retouch Date</th>
                    <th>Cropster Status</th>
                    <th>CP Status</th>
                    <th class="source-col-header">Source Subset</th>
                    <th class="source-col-header">Source Image Name</th>
                    <th class="source-col-header">Source Image Status</th>
                    <th class="source-col-header">Source CP Status</th>
                    </thead>
                    <tbody id="images_wrap">
                    <?php
                    $allImageNames = array();

                    /**
                     * @var CardImagesNoZ[] $allImageRecords
                     */
                    $allImageRecords = array();

                    $onlyCheckProductionNames = array();

                    while ($image_ = mysql_fetch_assoc($images)) {
                        $image = new CardImagesNoZ($image_);
                        $image->maxPuLevel = 2;
                        $allImageRecords[] = $image;

                        if ($image->getIsTPIA()) {
                            if ($image->getTPIA()->getIsPickup()) {
                                $tpiaSourceName = $image->getTPIA()->getSourceName();

                                if ($tpiaSourceName && !in_array($tpiaSourceName, $allImageNames, true)) {
                                    $allImageNames[] = $tpiaSourceName;
                                }
                            }

                            continue;
                        }

                        if ($image->isInActiveProduction()) {
                            $onlyCheckProductionNames[] = $image_['image_name'];
                        }

                        if (!in_array($image_['image_name'], $allImageNames, true)) {
                            $allImageNames[] = $image_['image_name'];
                        }

                        if ($image_['pickup_image']
                            && !in_array($image_['pickup_image'], $allImageNames, true)) {
                            $allImageNames[] = $image_['pickup_image'];
                        }

                        $pickupCard = null;

                        if ($image_['card_panel_side'] === 'F') {
                            if (!empty($image_['pickup_card_front'])) {
                                $pickupCard = $image_['pickup_card_front'];
                            }
                        } else {
                            if (!empty($image_['pickup_card_back'])) {
                                $pickupCard = $image_['pickup_card_back'];
                            }
                        }

                        if ($pickupCard && strlen($pickupCard) === 13) {
                            $pickupCardImageName = $pickupCard . $image_['image_position'];

                            if (!in_array($pickupCardImageName, $allImageNames, true)) {
                                $allImageNames[] = $pickupCardImageName;
                            }
                        }
                    }

                    if (CumulusCIPFuncs::$debug === true) {
                        CumulusCIPFuncs::$debugLog['imgrep_all_image_names'] = $allImageNames;
                    }

                    if (count($allImageNames)) {
                        $cipGather = new CumulusCIPImageInfoGatherer($allImageNames, $onlyCheckProductionNames);
                        $cipGather->search();
                    }

                    if (CumulusCIPFuncs::$debug === true) {
                        CumulusCIPFuncs::$debugLog['imgrep_cache'] = CumulusCIPImageInfoGatherer::$cache;
                    }

                    foreach ($allImageRecords as $image) {
                        $image->build_dependent($project['code']);
                        $image->get_cropster_status();

                        if ($check_if_staged) {
                            $image->check_if_staged();
                        }

                        echo CardImagesNoZ::display_image_as_report_row(
                            $image,
                            ($viewType === 'subset') ? $subset : null,
                            true
                        );

                        if (!in_array($image->panel_code, $panels_in_list, true)) {
                            $panels_in_list[] = $image->panel_code;
                        }

                        if (!in_array($image->card_panel_side, $sides_in_list, true)) {
                            $sides_in_list[] = $image->card_panel_side;
                        }

                        if (!in_array($image->image_position, $positions_in_list, true)) {
                            $positions_in_list[] = $image->image_position;
                        }

                        if ($image->board && !in_array($image->board, $boards_in_list, true)) {
                            $boards_in_list[] = $image->board;
                        }
                    }

                    if (CumulusCIPFuncs::$debug === true) {
                        echo "<textarea>" . json_encode(CumulusCIPFuncs::$debugLog) . "</textarea>";
                    }
                    ?>
                    </tbody>
                </table>
            <?php } ?>
            <div id="images_num_wrap"></div>
        </div>
        <?php
        foreach ($subsetsWithDesignMasters as $subsetWithDesignMaster) {
            echo "<div id=\"dmsubset_holder_{$subsetWithDesignMaster->id}\"></div>";
        }
        ?>
    </div>
    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script type="text/javascript" src="../script/table_to_csv.js"></script>
    <script src="../script/project_picker_selects.js?v=3"></script>
    <script src="../script/subset_info_shared.js"></script>
    <script type="text/javascript"
            src="../script/show_dm_images_for_subset.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <script src="../script/view_licensor_popup.js"></script>
    <script>
        var panels_in_list = <?php echo json_encode($panels_in_list); ?>;
        var sides_in_list = <?php echo json_encode($sides_in_list); ?>;
        var positions_in_list = <?php echo json_encode($positions_in_list); ?>;
        var boards_in_list = <?php echo json_encode($boards_in_list); ?>;
        var load_images = <?php echo json_encode($load_images); ?>;
        var preload_component = <?php echo json_encode($preload_component); ?>;
        var link_id_root = <?php echo json_encode($link_id_root); ?>;
        var link_id_disp = <?php echo json_encode($link_id_disp); ?>;
        var subset_id = <?php echo json_encode($subset_id); ?>;
        var project_id = <?php echo ($project) ? json_encode($project['id']) : 'null'; ?>;
    </script>
    <script src="../script/subset_images_info.js?v=10"></script>
<?php include('../includes/footer.php'); ?>