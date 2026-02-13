<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');
require_once('class.CardImagesNoZ.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$subsetPanelsClass = new SubsetPanels();

$load_report = false;
$load_subset = false;
$components = array();
$subsets = array();
$preload_component = false;
$link_id_root = 0;
$link_id_disp = '';
$card_panel_sides = array();

if(isset($_GET['side']))
    $side = $_GET['side'];
else
    $side = 'B';

if(isset($_GET['subset_id']) && is_numeric($_GET['subset_id'])) {
    $time = microtime(true);
    $subset_id = $_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);
    $components = $componentsTable->fetchByProject($project['id']);
    $subsets = $subsetsTable->fetchByComponent($component);
    $load_report = true;
    $load_subset = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';
    $subset_panels = $subsetPanelsClass->fetchPanelsBySubsetId($subset_id, 'panel_code');

    foreach($subset_panels as $subset_panel) {
        $card_panel_sides = array_merge(
            $card_panel_sides,
            CardPanelSide::get_all_card_panel_sides_group('subset', $subset_id, $subset_panel->panel_code, $side, null, true)
        );
    }

    $images = CardImagesNoZ::getImageStatusDisplay($subset, $side, true);
    $images = CardImagesNoZ::load_res_full_info($images, $project, true);
    //echo "<pre>"; print_r($images); echo "</pre>"; exit();
} else if(isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = true;
}

$side_disp = ($side == 'B') ? 'back' : 'front';

$projects = $projectsTable->fetchActive('code ASC');
$evaluated_panels_status = array();

function find_and_remove_image_for_cp($topps_card_id, $panel_code, &$images) {
    $images_found = array();
    foreach($images as $k => $image) {
        if(stripos($image->image_name, "{$topps_card_id}{$panel_code}") !== false) {
            $images_found[] = $image;
            unset($images[$k]);
        }
    }
    return $images_found;
}

function display_pu_card_row($source_subset, $source_tcid, $source_status, $active = '', $cps = null) {
    $status_class = '';

    if($source_status == 'Approved')
        $status_class .= ' green_color_text';

    if(!empty($active))
        $active = "<span class='red'>Inactive</span>";


    if($source_status == 'Rejected' && $cps) {
        $show_annos_on_click = 'show_annotations_on_click';
        $show_annos_info = " cpsinfo_{$cps->card_panel_id}_{$cps->card_panel_side}";
    } else {
        $show_annos_on_click = '';
        $show_annos_info = '';
    }

    echo "<tr class='white_background_row'>
          <td class='source_image_name'>{$source_tcid}</td>
          <td>{$source_subset}</td>
          <td id='{$show_annos_info}' class='{$status_class} {$show_annos_on_click}'>{$source_status} {$active}</td>
      </tr>";
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Subset Pickup Report</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script type="text/javascript" src="../script/table_to_csv.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <style type="text/css">
            .image_warning_wrap { position: absolute; right: 250px; top: 25px; }
            .image_warning_wrap img { width: 18px; }
            .green_color_text { background-color: #e2fbdb !important; }
            #rex_image_view_printable_csv { margin-left: 15px; }
            #rex_image_view_printable_csv:hover { cursor:pointer; }
            .show_annotations_on_click:hover { cursor: pointer; }
            .anno_details_pu { display: block; margin-bottom: 10px !important; }
            #content { padding-right: 18px; }
            #main_table_length, #main_table_info, #main_table_paginate { display: none; }
            #main_table_filter { margin-bottom: 10px; }
            .red { font-weight: 900; color: red; }
            #right_top_menu { margin-top: 10px; margin-bottom: 10px; }
            #project_info_holder select {
                margin-left: 4px;
                margin-right: 13px;
            }
            .no_pu_type { display: block; }
            .pu_table { margin-top: 10px; }
            .pu_table thead tr th { background-color: #e2e2e2; }
            table thead tr th { padding: 2px 4px; }
            #main_table { margin-top: 20px; }
            .subset_is_dnc { font-weight: 900;}
            .is_dnc_row { float: right; font-weight: 900; margin-right: 5px; color: #df2c26; }
            .dnc_row_hilight { opacity: .50; }
            /*.white_background_row, .white_background_row td { background-color: white !important; }*/
            #dropdown_filters {
                display: none;
                width: auto;
                height: auto;
                padding: 15px;
                box-shadow: 0 0 8px 2px #888;
                clear: both;
                z-index: 12;
                background-color: #f5f5f5;
            }
            #dropdown_filters_button { margin-left: 15px; color: #067EBD; text-decoration: none; font-weight: 300; font-size: 12px; }
            #dropdown_filters_button:hover { text-decoration: underline; }
            .filter_text { font-size: 11px; font-weight: 300; }
            .drop_filter_entry { display: block; margin-bottom: 5px; }
            #submit_filters { width: 40px; padding: 1px 4px; border-radius: 0px; -moz-border-radius: 0px; -webkit-border-radius: 0px; }
            .filter_group { display: block; clear: both; margin-bottom: 5px; }
            #time_elapsed { display: inline; margin-right: 15px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Pickup Report</h5>
        <?php include_once('_project_picker_selects_display_helper.php'); ?>
        <b>Side:</b>
        <select id='side_select'>
            <option <?php if($side == 'B') echo "selected='selected'"; ?> value="B">B</option>
            <option <?php if($side == 'F') echo "selected='selected'"; ?> value="F">F</option>
        </select>
        <?php if($load_report) { ?>
        <span id="right_top_menu">
            <?php
            if(strtolower($User->username) == 'krio')
                echo "<div id='time_elapsed'>Load time: ".round((microtime(true) - $time))."s</div>";

            if($subset->all_dnc()) {
                echo "<span class='subset_is_dnc'>{$subset->get_dnc_status_str()}</span>";
            }
            ?>
            <a href="javascript:;" id="dropdown_filters_button" title="Toggle filters panel">Filters</a>
        </span>
        <div id="dropdown_filters">
            <span class="drop_filter_entry">
                <div class='filter_group'>
                    <span class="filter_text">Hide cards with no pickups</span>
                        <input type="checkbox" id="hide_cards_with_no_pickups"/>
                </div>

                <div class='filter_group'>
                    <span class="filter_text">Only show cards with </span>
                    <select id="only_show_cards_with_blank_pickups">
                        <option value=''></option>
                        <option value='image'>Image</option>
                        <option value='card'>Card</option>
                        <option value='variable'>Variable</option>
                    </select>
                    pickups
                </div>
            </span>
            <a href="javascript:;" id="submit_filters" class="button2">Filter</a>
        </div>
        <table id="main_table">
            <thead>
                <tr>
                    <th>Card</th>
                    <th>Panel</th>
                    <th>Pickup Info</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $row_i = 0;
                foreach($card_panel_sides as $card_panel_side) {
                    $oddoreven = ($row_i % 2 == 0) ? 'even' : 'odd';

                    echo "<tr class='{$oddoreven}'>";
                        echo "<td class='target_topps_card_id'>{$card_panel_side->topps_card_id}</td>";
                        echo "<td class='target_panel_code'>{$card_panel_side->card_panel_code}</td>";
                        echo "<td>";

                        $pu_backs = $card_panel_side->check_pickup_group($side);
                        ?>
                        <div>
                        <table class="pu_cards_table pu_table">
                            <thead>
                                <tr>
                                    <th>Source Card <?php echo $side_disp; ?></th>
                                    <th>Source Subset</th>
                                    <th>Source CPS status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                                if(count($pu_backs['card'])) {
                                    $active = ($pu_backs['card'][0]->card_active) ? '' : 'Inactive';
                                    display_pu_card_row(
                                        $pu_backs['card'][0]->subset_name,
                                        "{$pu_backs['card'][0]->topps_card_id}-{$pu_backs['card'][0]->card_panel_code}",
                                        $pu_backs['card'][0]->status_str,
                                        $active,
                                        $pu_backs['card'][0]
                                    );
                                }
                            ?>
                            </tbody>
                        </table>
                        </div>
                        <div>
                        <table class="pu_variables_table pu_table">
                            <thead>
                                <tr>
                                    <th>Source Var <?php echo $side_disp; ?></th>
                                    <th>Source Subset</th>
                                    <th>Source CPS status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                                if(count($pu_backs['variable'])) {
                                    $active = ($pu_backs['variable'][0]->card_active) ? '' : 'Inactive';
                                    display_pu_card_row(
                                        $pu_backs['variable'][0]->subset_name,
                                        "{$pu_backs['variable'][0]->topps_card_id}-{$pu_backs['variable'][0]->card_panel_code}",
                                        $pu_backs['variable'][0]->status_str,
                                        $active,
                                        $pu_backs['variable'][0]
                                    );
                                }
                            ?>
                            </tbody>
                        </table>
                        </div>

                        <div>
                        <table class="pu_images_table pu_table">
                            <thead>
                                <tr>
                                    <th>Image</th>
                                    <?php if($subset['proof_by_board']) echo "<th>Board</th>"; ?>
                                    <th>Image Status</th>
                                    <th>Last Retouch Date</th>
                                    <th>Cropster Status</th>
                                    <th>CP Status</th>
                                    <th>Source Subset</th>
                                    <th>Source Image Name</th>
                                    <th>Source Image Status</th>
                                    <th>Source CP Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                                $images_for_cp = find_and_remove_image_for_cp(
                                    $card_panel_side->topps_card_id,
                                    $card_panel_side->card_panel_code,
                                    $images
                                );

                                if(count($images_for_cp)) {
                                    foreach($images_for_cp as $image_for_cp) {
                                        echo CardImagesNoZ::display_image_as_report_row($image_for_cp, $subset);
                                    }
                                }
                            ?>
                            </tbody>
                        </table>
                        </div>
                        <?php

                        echo "</td>";
                    echo "</tr>";
                    $row_i++;
                }
                ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        <?php if($preload_component) { ?>
            $('#project_select').change();
        <?php } ?>

        <?php if($load_report) { ?>
            $('.pu_cards_table').each(function() {
                var that_table = $(this);
                remove_if_no_rows(that_table, 'No PU Cards');
            });

            $('.pu_variables_table').each(function() {
                var that_table = $(this);
                remove_if_no_rows(that_table, 'No PU Vars');
            });

            $('.pu_images_table').each(function() {
                var that_table = $(this);
                remove_if_no_rows(that_table, 'No PU Images');
            });
        <?php } ?>
    });

    $('#dropdown_filters_button').click(function() {
        var filters_wrap = $('#dropdown_filters');
        if(filters_wrap.is(':visible')) {
            filters_wrap.slideUp();
        } else {
            filters_wrap.slideDown();
        }
    });

    $('#submit_filters').click(function() {
        var hide_cards_with_no_pickups = false;

        if($('#hide_cards_with_no_pickups').is(':checked'))
            hide_cards_with_no_pickups = true;

        var only_show_cards_with_blank_pickups = $('#only_show_cards_with_blank_pickups').val();
        var main_table_rows = $('#main_table > tbody > tr');
        main_table_rows.show();

        main_table_rows.each(function() {
            var that_main_row = $(this);

            if(hide_cards_with_no_pickups && that_main_row.find('.pu_table').length == 0)
                that_main_row.hide();

            if(only_show_cards_with_blank_pickups) {
                if(only_show_cards_with_blank_pickups == 'image' && that_main_row.find('.pu_images_table').length == 0)
                    that_main_row.hide();
                else if(only_show_cards_with_blank_pickups == 'card' && that_main_row.find('.pu_cards_table').length == 0)
                    that_main_row.hide();
                else if(only_show_cards_with_blank_pickups == 'variable' && that_main_row.find('.pu_variables_table').length == 0)
                    that_main_row.hide();
            }
        });

        recolor_rows(main_table_rows);
        $('#dropdown_filters').slideUp();
    });

    function recolor_rows(main_table_rows) {
        var row_i = 0;
        main_table_rows.filter(':visible').each(function() {
            var that_row = $(this);
            that_row.removeClass('even');
            that_row.removeClass('odd');

            var new_class = (row_i % 2 == 0) ? 'even' : 'odd';
            that_row.addClass(new_class);

            row_i++;
        });
    }

    function remove_if_no_rows(that_table, missing_message) {
        var that_tbody = that_table.find('tbody');
        if(that_tbody.find('tr').length == 0) {
            //that_table.replaceWith('<div class="no_pu_type">'+missing_message+'</div>');
            that_table.remove();
        }
    }

    $('#subset_select').change(function() {
        var subset_id_ = $(this).val();

        if(subset_id_) {
            $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
            window.location = "SubsetPickupReport.php?subset_id="+subset_id_+"&side=<?php echo $side; ?>";
        }
    });

    $('#side_select').change(function() {
        var sub_sel = $('#subset_select');
        var sub_sel_val = sub_sel.val();
        if(sub_sel_val) {
            $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
            window.location = "SubsetPickupReport.php?subset_id="+sub_sel_val+"&side="+$(this).val();
        }
    });
</script>
<script src="../script/project_picker_selects.js"></script>
<script src="../script/subset_info_shared.js"></script>
<?php include('../includes/footer.php'); ?>