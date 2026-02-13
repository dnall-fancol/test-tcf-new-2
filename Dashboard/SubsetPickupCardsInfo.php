<?php
ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Cards.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('../Messaging/class.userPreferences.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('../api/trackJobBagFuncs.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$cardsTable = new Cards();
$load_images = false;
$load_subset = false;
$components = array();
$subsets = array();
$preload_component = false;
$link_id_root = 0;
$link_id_disp = '';

$userPrefs = new MessagingUserPreferences($User->id);

if (isset($_GET['subset_id']) && is_numeric($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);
    $components = $componentsTable->fetchByProject($project['id']);
    $subsets = $subsetsTable->fetchByComponent($component);
    $load_images = true;
    $load_subset = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';
} else if (isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = true;
}

if (isset($_GET['side']))
    $side = $_GET['side'];
else
    $side = 'B';

$side_disp = ($side == 'B') ? 'back' : 'front';

$projects = $projectsTable->fetchActive('code ASC');
$evaluated_panels_status = array();

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Subset Pickup Cards View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <style type="text/css">
            .image_warning_wrap {
                position: absolute;
                right: 250px;
                top: 25px;
            }

            .image_warning_wrap img {
                width: 18px;
            }

            .green_color_text {
                background-color: #e2fbdb !important;
            }

            #rex_image_view_printable_csv {
                margin-left: 15px;
            }

            #rex_image_view_printable_csv:hover {
                cursor: pointer;
            }

            .show_annotations_on_click:hover {
                cursor: pointer;
            }

            .anno_details_pu {
                display: block;
                margin-bottom: 10px !important;
            }

            #content {
                width: 96%;
                padding-right: 20px;
            }

            #main_table_length, #main_table_info, #main_table_paginate {
                display: none;
            }

            #main_table_filter {
                margin-bottom: 10px;
            }

            .red {
                font-weight: 900;
                color: red;
            }

            #right_top_menu {
                margin-top: 10px;
                margin-bottom: 10px;
            }

            #project_info_holder select {
                margin-left: 4px;
                margin-right: 13px;
            }

            .source-shown-impo img {
                width: 16px;
            }
        </style>
        <?php
        if ($userPrefs->stretch_project_details_to_window_size) {
            echo '<link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>

                <style type="text/css">
                    #main_content, #content {  width: 99% !important; }
                    #top_nav_main { width: 99.85% !important; }
                </style>';
        }
        ?>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Pickup Cards View</h5>
            <?php include_once('_project_picker_selects_display_helper.php'); ?>
            <b>Side:</b>
            <select id='side_select'>
                <option <?php if ($side == 'B') echo "selected='selected'"; ?> value="B">B</option>
                <option <?php if ($side == 'F') echo "selected='selected'"; ?> value="F">F</option>
            </select>
            <?php if ($load_images) { ?>
                <span id="right_top_menu">
            <img id='rex_image_view_printable_csv' src='../images/blue-down-arrow.png' title='Export to csv'/>
            <a target="_blank" href="SubsetPickupCardsInfo_printable.php?subset_id=<?php echo $subset_id; ?>"><img
                        src='../images/print.png' title='View Printable'/></a>
        </span>
                <table id="main_table">
                    <thead>
                    <tr>
                        <th>Card</th>
                        <th>Source Subset/Board</th>
                        <th>Source Card <?php echo $side_disp; ?></th>
                        <th>Source CPS status</th>
                        <th>Source Shown Impo</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    function display_row($tcid, $source_subset, $source_tcid, $source_status, $cps = null)
                    {
                        $status_class = '';

                        if (stripos($source_status, 'Approved') !== false) {
                            $status_class .= ' green_color_text';
                        }

                        if (stripos($source_status, 'Rejected') !== false && $cps) {
                            $show_annos_on_click = 'show_annotations_on_click';
                            $show_annos_info = " cpsinfo_{$cps->card_panel_id}_{$cps->card_panel_side}";
                        } else {
                            $show_annos_on_click = '';
                            $show_annos_info = '';
                        }

                        $shownImpo = '';
                        if ($cps && $cps->shown_on_imposition()) {
                            $shownImpo = "<img src='../images/green_check.gif' />";
                        }

                        echo "<tr>
                              <td><b>{$tcid}</b></td>
                              <td>{$source_subset}</td>
                              <td class='source_image_name'>{$source_tcid}</td>
                              <td id='{$show_annos_info}' class='{$status_class} {$show_annos_on_click}'>{$source_status}</td>
                              <td class='source-shown-impo'>{$shownImpo}</td>
                          </tr>";
                    }

                    $subset_panels = $subset->getPanels();

                    foreach ($subset_panels as $subset_panel) {
                        $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group('subset', $subset->id, $subset_panel->panel_code, $side, $project->id, true);

                        foreach ($card_panel_sides as $cps) {
                            $pu_card_backs = $cps->check_pickup($side, 'card');

                            if (count($pu_card_backs)) {
                                $status_str = $pu_card_backs[0]->status_str;

                                if ($pu_card_backs[0]->latest_proof_set_page && $pu_card_backs[0]->latest_proof_set_page['date_checked_in'] && $pu_card_backs[0]->latest_proof_set_page['date_checked_in'] != '0000-00-00 00:00:00') {
                                    $latest_t = strtotime($pu_card_backs[0]->latest_proof_set_page['date_checked_in']);

                                    if ($latest_t) {
                                        $status_str .= " " . date('m/d/Y', $latest_t);
                                    }
                                }

                                if (!$pu_card_backs[0]->card_active) {
                                    $status_str .= " <span class='red'>Inactive</span>";
                                }

                                if ($pu_card_backs[0]->board) {
                                    $group = "Board {$pu_card_backs[0]->board} - {$pu_card_backs[0]->subset_name}";
                                    $bagNote = getLatestTrackJobBagNote($pu_card_backs[0]->project_id, null, $pu_card_backs[0]->board, $pu_card_backs[0]->card_panel_side);
                                } else {
                                    $group = $pu_card_backs[0]->subset_name;
                                    $bagNote = getLatestTrackJobBagNote($pu_card_backs[0]->project_id, $pu_card_backs[0]->subset_id, null, $pu_card_backs[0]->card_panel_side);
                                }

                                if (!empty($bagNote)) {
                                    $group .= " " . $bagNote;
                                }

                                display_row("{$cps->topps_card_id}-{$cps->card_panel_code}-{$side}", $group, "{$pu_card_backs[0]->project_code}-{$pu_card_backs[0]->topps_card_id}-{$pu_card_backs[0]->card_panel_code}", $status_str, $pu_card_backs[0]);
                            } else {
                                $pu_image_backs = $cps->check_pickup($side, 'image');

                                if (count($pu_image_backs)) {
                                    foreach ($pu_image_backs as $index => $source_image_back) {
                                        $i = $index + 1;
                                        $status_str = $source_image_back->status_str;

                                        if ($source_image_back->latest_proof_set_page && $source_image_back->latest_proof_set_page['date_checked_in'] && $source_image_back->latest_proof_set_page['date_checked_in'] != '0000-00-00 00:00:00') {
                                            $status_str .= " " . date('m/d/Y', strtotime($source_image_back->latest_proof_set_page['date_checked_in']));
                                        }

                                        if (!$source_image_back->card_active) {
                                            $status_str .= " <span class='red'>Inactive</span>";
                                        }

                                        if ($source_image_back->board) {
                                            $group = "Board {$source_image_back->board} - {$source_image_back->subset_name}";
                                            $bagNote = getLatestTrackJobBagNote($source_image_back->project_id, null, $source_image_back->board, $source_image_back->card_panel_side);
                                        } else {
                                            $group = $source_image_back->subset_name;
                                            $bagNote = getLatestTrackJobBagNote($source_image_back->project_id, $source_image_back->subset_id, null, $source_image_back->card_panel_side);
                                        }

                                        if (!empty($bagNote)) {
                                            $group .= " " . $bagNote;
                                        }

                                        display_row("{$cps->topps_card_id}-{$cps->card_panel_code}-{$side} Image {$i}", $group, "{$source_image_back->project_code}-{$source_image_back->topps_card_id}-{$source_image_back->card_panel_code}", $status_str, $source_image_back);
                                    }
                                } else {
                                    display_row("{$cps->topps_card_id}-{$cps->card_panel_code}-{$side}", '', '', '');
                                }
                            }
                        }
                    }
                    ?>
                    </tbody>
                </table>
            <?php } ?>
        </div>
    </div>
    <script type="text/javascript">
        $(document).ready(function () {
            <?php if($load_images) { ?>
            $('#main_table').dataTable({
                "aaSorting": [[0, 'asc']],
                "iDisplayLength": 99999,
                "aoColumns": [
                    null,
                    null,
                    null,
                    null,
                    null
                ],
                "bAutoWidth": false,
                "oLanguage": {
                    "sLengthMenu": 'Display <select>' +
                        '<option value="99999">All</option>' +
                        '<option value="20">20</option>' +
                        '<option value="60">60</option>' +
                        '<option selected="selected" value="100">100</option>' +
                        '</select> records'
                }
            });
            <?php } ?>
            <?php if($preload_component) { ?>
            $('#project_select').change();
            <?php } ?>
        });

        $('#subset_select').change(function () {
            var subset_id_ = $(this).val();

            if (subset_id_) {
                $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
                window.location = "SubsetPickupCardsInfo.php?subset_id=" + subset_id_ + "&side=<?php echo $side; ?>";
            }
        });

        $('#side_select').change(function () {
            var sub_sel = $('#subset_select');
            var sub_sel_val = sub_sel.val();
            if (sub_sel_val) {
                $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
                window.location = "SubsetPickupCardsInfo.php?subset_id=" + sub_sel_val + "&side=" + $(this).val();
            }
        });

        <?php if($load_images) { ?>
        $('#rex_image_view_printable_csv').click(function () {
            $('#main_table_length select option[value=99999]').attr('selected', 'selected');
            $('#main_table_length select').change();

            table_to_csv($('#main_table'), "<?php echo $link_id_root; ?>", "ImageOutput", "<?php echo $link_id_disp; ?>");
        });
        <?php } ?>
    </script>
    <script src="../script/project_picker_selects.js"></script>
    <script src="../script/subset_info_shared.js"></script>
<?php include('../includes/footer.php'); ?>