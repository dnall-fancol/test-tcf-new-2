<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');

if(isset($_REQUEST['transform_from_card_panel_arr'])) {
    require_once('class.OSLEFuncs.php');
    $cp_changes = json_decode($_REQUEST['transform_from_card_panel_arr'], true);

    foreach($cp_changes as $cp_change) {
        OSLEFuncs::change_pickup_var (
            $cp_change['target_cp_id'],
            $cp_change['new_source_val'],
            $cp_change['old_source_val'],
            $cp_change['side'],
            $User->id,
            'SubsetVariablesInfoWarnings Transform'
        );
    }

    exit();
}

require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('class.CardPanelsNoZ.php');

if(isset($_REQUEST['card_panel_id'])) {
    $cp__ = CardPanelsNoZ::fetchById($_REQUEST['card_panel_id']);
    header("Location: SubsetVariablesInfoWarnings.php?subset_id=".$cp__->subset_id);
    exit();
}

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$load_subset = false;
$components = array();
$subsets = array();
$preload_component = false;
$project = null;
$card_panels_with_pu_vars = null;

if(isset($_GET['subset_id']) && is_numeric($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);
    $components = $componentsTable->fetchByProject($project['id']);
    $subsets = $subsetsTable->fetchByComponent($component, null, true);
    $load_subset = true;
    $card_panels_with_pu_vars = CardPanelsNoZ::fetchBySubsetWithPickupVariables($subset_id);
} else if(isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = true;
}

$projects = $projectsTable->fetchActive('code ASC');

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Subset Variable Warnings View</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_info_styles.css"/>
        <style type="text/css">
            #multi_table_wrap { width: auto; height: auto; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Variable View Warnings
            <?php include_once('_project_picker_selects_display_helper.php'); ?>
        </h5>
        <?php if($load_subset) { ?>
            <?php
                if(count($card_panels_with_pu_vars)) {
                    echo "<h5 style='display:block; margin-top: 20px; margin-bottom: 7px;'>PU variables with PU card sources";
                    echo "<a href='javascript:;' class='fix_mult_subset' title='Select pickups to edit in this subset.' id='fixsubsetid_{$subset['id']}'>Fix</a>";

                    echo "</h5>";

                    echo "
                        <table id='multi_table_wrap'>
                        <thead>
                        <tr><th>Target</th><th>Source</th><th>Sources Source</th></tr>
                        </thead>
                        <tbody>
                    ";
                        $found_pu_vars_from_pu_cards = false;

                        foreach($card_panels_with_pu_vars as $card_panel) {
                            $card_panel->get_pickup_info();

                            if($card_panel->has_pickup_variables) {
                                if($card_panel->has_pickup_variable_front && $card_panel->is_pickup_variable_source_pickup_card('F')) {
                                    echo $card_panel->display_pu_var_source_is_pu_card_warning_row('F');
                                    $found_pu_vars_from_pu_cards = true;
                                }

                                if($card_panel->has_pickup_variable_back && $card_panel->is_pickup_variable_source_pickup_card('B')) {
                                    echo $card_panel->display_pu_var_source_is_pu_card_warning_row('B');
                                    $found_pu_vars_from_pu_cards = true;
                                }
                            }
                        }
                    
                        if(!$found_pu_vars_from_pu_cards) {
                            echo "<li>No active pickup variable errors could be found in this subset.</li>";
                            echo "
                                <script type='text/javascript'>
                                    $('.fix_mult_subset').hide();
                                    $('#multi_table_wrap').find('thead > tr').hide();
                                </script>
                            ";
                        }

                    echo "</tbody></table>";
                } else {
                    echo "<li style='margin-top: 25px;'>No active pickup variable errors could be found in this subset.</li>";
                }
            ?>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        <?php if($preload_component) { ?>
            $('#project_select').change();
        <?php } ?>
    });

    $('#subset_select').change(function() {
        $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');
        window.location = "SubsetVariablesInfoWarnings.php?subset_id="+$(this).val();
    });

    $('.fix_mult_subset').click(function() {
        var subset_table = $('#multi_table_wrap');
        var rows = subset_table.find('tbody > tr');
        var rows_lists = $('<tbody/>');

        rows.each(function() {
            var that_row = $(this);
            var target_td = that_row.find('.target');
            var source_td = that_row.find('.source');
            var sources_source_td = that_row.find('.sources_source');

            var target_ids = target_td.attr('id').split('_');
            var target_cp_id = target_ids.pop();
            var target_side = target_ids.pop();
            var target_name = target_td.text();
            var source_name = source_td.text();
            var sources_source_name = sources_source_td.text();

            if(source_name.indexOf('_') != -1 && sources_source_name.indexOf('_') == -1) {
                var source_project = source_name.split('_').shift();
                sources_source_name = source_project+'_'+sources_source_name;
            }

            rows_lists.append(
                        $('<tr id="cpvar_'+target_side+'_'+target_cp_id+'"/>')
                            .append('<td><input type="checkbox" class="pu_chk" /></td>')
                            .append('<td>'+target_name+'</td>')
                            .append('<td class="source_name">'+source_name+'</td>')
                            .append('<td class="sources_source_name">'+sources_source_name+'</td>')
            );
        });

        var thead = $('<thead><tr><th><input type="checkbox" id="check_all_row"/></th><th>Target</th><th>Old Source</th><th>New Source</th></tr></thead>');

        var table_ = $('<table class="image_chk_tbl"></table>')
                        .append(thead)
                        .append(rows_lists);

        var popup_html = $('<div><b>Select the card panel targets you would like to update.</b></div>')
                .append(table_)
                .append('<a href="javascript:;" id="submit_multi_subset" class="button2">Update</a>');

        $.fancybox(
            popup_html.html(),
            {
                'autoDimensions'	: false,
                'width'         	: 700,
                'height'        	: 600,
                'modal'             : false
            }
        );
    });

    $('#check_all_row').live('change', function() {
        var visi_check__ = $('.pu_chk:visible');

        if($(this).is(':checked'))
            visi_check__.attr('checked', 'checked');
        else
            visi_check__.attr('checked', '');
    });

    $('.pu_chk').live('change', function() {
        $('#check_all_row').attr('checked', '');
    });

    $('#submit_multi_subset').live('click', function() {
        var that = $(this);
        var subset_id = <?php if($load_subset) echo $subset['id']; else echo "''"; ?>;
        var checked_sel = $('.pu_chk:visible:checked');

        if(checked_sel.length == 0) {
            alert('Please select card panel targets to transform.');
            return;
        }

        show_loading_modal();

        var to_transform = [];

        checked_sel.each(function() {
            var that_row = $(this).closest('tr');
            var that_row_ids = that_row.attr('id').split('_');
            to_transform.push({
                target_cp_id: that_row_ids.pop(),
                new_source_val: that_row.find('.sources_source_name').text(),
                side: that_row_ids.pop(),
                old_source_val: that_row.find('.source_name').text()
            });
        });

        to_transform = encodeURIComponent(JSON.stringify(to_transform));

        $.ajax({
            type: "POST",
            url: "SubsetVariablesInfoWarnings.php",
            data: "transform_from_card_panel_arr="+to_transform,
            dataType: "text",
            success: function(r) {
                location.reload();
                window.location = window.location;
            }
        });
    });
</script>
<script src="../script/project_picker_selects.js"></script>
<script src="../script/subset_info_warnings.js"></script>
<?php include('../includes/footer.php'); ?>