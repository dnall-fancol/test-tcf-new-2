<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('class.CardImagesNoZ.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$load_subset = false;
$components = array();
$subsets = array();
$preload_component = false;
$project = null;

if(isset($_GET['subset_id']) && is_numeric($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);
    $components = $componentsTable->fetchByProject($project['id']);
    $subsets = $subsetsTable->fetchByComponent($component, null, true);
    $imagesWithWarnings = CardImagesNoZ::buildForImageWarningsPage($subset, $project);
    $load_subset = true;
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
		<title>TCF :: Image View Warnings</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
        <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_info_styles.css"/>
        <style type="text/css">
            #content { width: 98%; padding-right: 14px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Image View Warnings
            <?php include_once('_project_picker_selects_display_helper.php'); ?>
        </h5>
        <?php if($load_subset) { ?>
            <span id="right_top_menu">

            </span>
            <h5 style="display:block; margin-top: 20px; margin-bottom: 7px;">Images that PU self</h5>
            <?php
                echo "<ul>";
                    if(count($imagesWithWarnings['buildImagesThatPUSelf']) == 0) {
                        echo "<li>None</li>";
                    } else {
                        foreach($imagesWithWarnings['buildImagesThatPUSelf'] as $image) {
                            echo "<li><span class='image_name_disp'>{$image->image_name}</span></li>";
                        }
                    }
                echo "</ul>";

                $multi_image_count = count($imagesWithWarnings['buildImagesWithMultiplePULevels']);

                echo "<h5 style='display:block; margin-top: 20px; margin-bottom: 7px;'>Images with multiple PU levels";
                if($multi_image_count) {
                    echo "<a href='javascript:;' class='fix_mult_subset' title='Select images to edit in this subset.' id='fixsubsetimageid_{$subset['id']}'>Fix</a>";
                }
                echo "</h5>";

                echo "<ul id='multi_ul_wrap'>";

                    if($multi_image_count == 0) {
                        echo "<li>None</li>";
                    } else {
                        foreach($imagesWithWarnings['buildImagesWithMultiplePULevels'] as $image) {
                            $original_image = $image;
                            $list_class = '';
                            $list_title = '';

                            if($original_image->pickup_status_ == 'copied') {
                                $list_class .= 'fade_50';
                                $list_title .= 'Pickup already copied.';
                            }

                            echo "<li title='{$list_title}' class='{$list_class} pickup_parent_wrap'><span id='image_id_mult_{$image->id}' class='image_name_disp is_link first_pu_image_wrapper'>{$image->image_name}</span>";
                            $last_pu = '';

                            while($image) {
                                $starred = ($image->pu_has_star()) ? "*" : '';
                                $classes_sp = '';

                                if(!empty($image->pickup_image_name))
                                    $classes_sp .= 'has_image_name ';

                                echo "&raquo;<span style='margin-left: 10px;' class='image_name_disp {$classes_sp}'>{$image->pickup_image_name}{$starred}</span>";

                                if(!empty($image->pickup_image_name))
                                    $last_pu = $image->pickup_image_name;

                                if($image->image_name != $image->pickup_image_name) {
                                    $image = $image->get_pu_child();
                                } else {
                                    $image = null;
                                }
                            }

                            echo "</li>";
                        }
                    }
                echo "</ul>";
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
        window.location = "SubsetImagesInfoWarnings.php?subset_id="+$(this).val();
    });

    function show_fix_mult_subset_confirmation() {
        var first_images = $('.pickup_parent_wrap');
        var image_lists = $('<tbody/>');

        first_images.each(function() {
            var li_parent = $(this);
            var first_image_wrap = li_parent.find('.first_pu_image_wrapper');
            var image_names_display = li_parent.find('.image_name_disp');
            var root_image_wrap = image_names_display.filter('.has_image_name').last();
            var currently_picks_up_wrap = image_names_display.eq(1);
            var root_image_name = root_image_wrap.text();
            var image_id = first_image_wrap.attr('id').split('_').pop();
            var image_name = first_image_wrap.text();
            var chked = 'checked="checked"';
            var currently_picks_up_image_name = currently_picks_up_wrap.text();
            var root_image_name_disp = root_image_name;

            if(li_parent.hasClass('fade_50'))
                chked = '';

            if(currently_picks_up_image_name.indexOf('*') != -1 && root_image_name.indexOf('*') == -1)
                root_image_name_disp += '<span class="root_image_name_disp_asterisk">*</span>';

            var currently_picks_up = '<br/><span class="currently_picks_up">PU: '+currently_picks_up_image_name+'</span>';

            var image_name_for_link = image_name.replace('*', '', 'gi');
            var currently_picks_up_image_name_for_link = currently_picks_up_image_name.replace('*', '', 'gi');
            var root_image_name_for_link = root_image_name.replace('*', '', 'gi');

            var image_list_item = $('<tr id="imagechkwrap_'+image_id+'"/>')
                .append('<td><input type="checkbox" class="image_pu_chk" '+chked+'/></td>')
                .append('<td><img class="example_img_chk" src="../api/getCropsterImage.php?imageName='+currently_picks_up_image_name_for_link+'"/></td>')
                .append('<td>'+image_name+currently_picks_up+'</td>')
                .append('<td><img class="example_img_chk" src="../api/getCropsterImage.php?imageName='+root_image_name_for_link+'"/></td>')
                .append('<td>'+root_image_name_disp+'</td>');

            image_lists.append(image_list_item);
        });

        var thead = $('<thead><tr><th><input type="checkbox" id="check_all_row"/></th><th>Current Target Source</th><th>Name</th><th>New Source Image</th><th>New Source Name</th></tr></thead>');

        var table_ = $('<table class="image_chk_tbl"></table>')
                        .append(thead)
                        .append(image_lists);

        var popup_html = $('<div><b>Select the images you would like to update.</b></div>')
                .append('<div id="fix_options_wrap">Preserve asterisks? <input type="checkbox" id="preserve_asterisks"/></div>')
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

        preserve_asterisks_changed($('#preserve_asterisks'));
    }

    $('.example_img_chk').live('click', function() {
        var src = $(this).attr('src');
        window.open(src, "Subject Relationships", "menubar=no,location=yes,resizable=yes,scrollbars=yes,status=no,height=550,width=550");
    });

    function preserve_asterisks_changed(that_chk) {
        if(that_chk.is(':checked')) {
            $('.root_image_name_disp_asterisk').show();
        } else {
            $('.root_image_name_disp_asterisk').hide();
        }
    }

    $('#preserve_asterisks').live('change', function() {
        var that_chk = $(this);
        preserve_asterisks_changed(that_chk);
    });

    $('#check_all_row').live('change', function() {
        var visi_check_img = $('.image_pu_chk:visible');

        if($(this).is(':checked'))
            visi_check_img.attr('checked', 'checked');
        else
            visi_check_img.attr('checked', '');
    });

    $('.image_pu_chk').live('change', function() {
        $('#check_all_row').attr('checked', '');
    });

    $('#submit_multi_subset').live('click', function() {
        var that = $(this);
        var subset_id = <?php if($load_subset) echo $subset['id']; else echo ''; ?>;
        var checked_sel = $('.image_pu_chk:visible:checked');

        if(checked_sel.length == 0) {
            alert('Please select images to transform.');
            return;
        }

        show_loading_modal();

        var to_transform_image_ids = [];

        checked_sel.each(function() {
            to_transform_image_ids.push($(this).parent().parent().attr('id').split('_').pop());
        });

        to_transform_image_ids = encodeURIComponent(JSON.stringify(to_transform_image_ids));
        var preserve_asterisks = ($('#preserve_asterisks').is(':checked')) ? '1' : '0';

        $.ajax({
            type: "POST",
            url: "../Excel_V2/class.TransformPickupsToRoot.php",
            data: "transform_from_subset="+subset_id+"&preserve_asterisks="+preserve_asterisks+"&transform_image_array_in_same_project="+to_transform_image_ids,
            dataType: "text",
            success: function(r) {
                location.reload();
                window.location = window.location;
            }
        });
    });

    $('.fix_mult_subset').click(function() {
        show_fix_mult_subset_confirmation();
    });

    $('.image_name_disp').click(function() {
        var id = $(this).attr('id');
        if(id) {
            var id = id.split('_').pop();
            window.open('subjectRelationships.php?id='+id, "Subject Relationships");
        }
    });
</script>
<script src="../script/project_picker_selects.js"></script>
<script src="../script/subset_info_warnings.js"></script>
<?php include('../includes/footer.php'); ?>