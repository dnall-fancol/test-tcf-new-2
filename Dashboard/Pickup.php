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
require_once('class.CardImagesNoZ.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$imagePlatesClass = new ImagePlates();
$subsetPanelsClass = new SubsetPanels();
$subsetImagePlatesClass = new SubsetImagePlates();

$load_images = false;
$reload_page = true;
$load_subset = false;
$load_by_board = 0;
$components = array();
$subsets = array();
$preload_component = false;
$link_id_root = 0;
$link_id_disp = '';
$existing_plates = array();
$subset_board_id = '';
$read = 1;

if (isset($_GET['subset_id']) && isset($_GET['project_id'])) {
    $subset_id = $_GET['subset_id'];
    $read = $_GET['read'];
    
    $project_id = $_GET['project_id'];

    $project = $projectsTable->fetchById($project_id);
    $components = $componentsTable->fetchByProject($project_id);
    $subset_board_id = $subset_id;
    
    if ((strpos($subset_id, 'board_') != 0) || (strpos($subset_id, 'board_') === false)) {  
       
        $sub_aux = str_replace('subset_', '', $subset_id);  
        $subset = $subsetsTable->fetchById(intval($sub_aux));
        $images = CardImagesNoZ::getImageStatusDisplayString(intval($sub_aux));
    } else {
        $sub_aux = str_replace('board_', '', $subset_id);
        $board_id =  $sub_aux;
        $images = CardImagesNoZ::getImageStatusDisplayByBoardString($project_id, $sub_aux); 
        $image_ = mysql_fetch_row($images);
        $subset_id = $image_[45];
        $load_by_board = 1;
    }

    $subsets = $subsetsTable->fetchById($subset_id);
    $subset = $subsets;
    $component = $componentsTable->fetchById($subsets["component_id"]);


    $load_images = true;  
    $load_subset = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';
   
    $preload_component = 1;

} else if (isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = 1;
}



$projects = $projectsTable->fetchActive('code ASC');
$evaluated_panels_status = array();

$panels_in_list = array();
$sides_in_list = array();
$positions_in_list = array();
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Pickup Auto Service</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <style type="text/css">
            .image_warning_wrap img {
                width: 16px;
            }

            .green_color_text {
                background-color: #e2fbdb !important;
            }

            .show_annotations_on_click:hover {
                cursor: pointer;
            }

            .anno_details_pu {
                display: block;
                margin-bottom: 10px !important;
            }

            .subset_is_dnc {
                font-weight: 900;
                margin-right: 10px;
            }

            .is_dnc_row {
                float: right;
                font-weight: 900;
                margin-right: 5px;
                color: #df2c26;
            }

            #dropdown_filters {
                display: block;
                clear: both;
                width: 300px;
                padding-left: 0;
                padding-top: 0;
                padding-bottom: 10px;
                margin-bottom: 25px;
                margin-top: 15px;
                z-index: 12;
                height: auto;
            }

            #main_content {
                width: 99% !important;
                margin-top: 10px;
            }

            .image_plate_side_title {
                font-weight: 900;
                font-size: 14px;
                margin-bottom: 10px;
            }

            .image-status-rejected {
                color: red;
                font-weight: 900;
            }

            .main_label {
                font-weight: 900;
                font-size: 12px;
                margin-right: 7px;
            }

            #main_table {
                margin-top: 20px;
            }

            #main_table thead th.source-col-header {
                color: dodgerblue;
            }

            #image_filters {
                margin-top: 10px;
                width: 100%;
                clear: both;
                display: inherit;
            }

            #image_filters > div {
                display: inline;
                margin-right: 20px;
            }

            #image_filters span {
                margin-right: 10px;
            }

            img.view_licensor_image {
                width: 12px;
                height: 12px;
            }

            #target_date {
                margin-right: 10px;
            }

            #board_toggle {
                margin-right: 4px;
            }
            .btn {
                display: inline-block;
                font-weight: 400;
                color: rgb(33, 37, 41);
                text-align: center;
                vertical-align: middle;
                user-select: none;
                background-color: transparent;
                font-size: 1rem;
                line-height: 1.5;
                border-width: 1px;
                border-style: solid;
                border-color: transparent;
                border-image: initial;
                padding: 0.375rem 0.75rem;
                border-radius: 0.25rem;
                text-decoration: none !important;
                transition: color 0.15s ease-in-out 0s, background-color 0.15s ease-in-out 0s, border-color 0.15s ease-in-out 0s, box-shadow 0.15s ease-in-out 0s;
            }
            .btn-success {
                /* color: rgb(255, 255, 255); */
                /* background-color: rgb(30, 167, 39); */
                box-shadow: none;
                border-color: rgb(30, 167, 39);
            }
            
            .btn-success:hover {
                color: #fff; 
                background-color: rgb(33, 136, 56);
                border-color: rgb(33, 136, 56);
            }
            .btn-danger {
                /* color: #fff; */
                /* background-color: #dc3545; */
                border-color: #dc3545;
                box-shadow: none;
            }            
            .btn-danger:hover {
                color: #fff;
                background-color: rgb(200, 35, 51);
                border-color: rgb(200, 35, 51);
            }
            .btn-info {
                color: #17a2b8;
                background-color: transparent;
                background-image: none;
                border-color: #17a2b8;
            }
            .btn-info:hover {
                color: #fff;
                background-color: #17a2b8;
                border-color: #17a2b8;
            }

            .btn-warning {
                color: #ffc107;
                background-color: transparent;
                background-image: none;
                border-color: #ffc107;
            }
            .btn-warning:hover {
                color: #212529;
                background-color: #ffc107;
                border-color: #ffc107;
            }
            .btn-dark {
                color: #343a40;
                background-color: transparent;
                background-image: none;
                border-color: #343a40;
            }
            .btn-dark:hover {
                color: #fff;
                background-color: #343a40;
                border-color: #343a40;
            }

            #action_buttons{
                margin-top: 20px;
            }
            .col-md-offset-4 {
                margin-left: 33.33333333%;
            }
            .col-md-4 {
                width: 33.33333333%;
                position: relative;
                min-height: 1px;
                padding-right: 15px;
                padding-left: 15px;
            }
            .d-none{
                display: none;
            }
            .alert-message{
                margin-top: 10px;
                font-weight: 600;
            }

            #select_subset_board{
                position: absolute;
                top: 5px;
                left: 445px;
            }
            #select_subset_board:hover{
                cursor: pointer
            }
            .alert-message ul {
                height: 100px;
                display: flex;
                flex-direction: column;
                flex-wrap: wrap;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Pickup Auto Service - Rex
                <?php //include_once('_project_picker_selects_display_helper.php'); ?>   
                <?php include_once('_project_licensor_selects_display_helper.php'); ?>   
                
                <div id="image_filters"></div>                
                <span id="right_top_menu"></span>            
            </h5>
            <div id="action_buttons">
                <a id="addPickup" class="btn btn-success">
                    <img src='../images/light-blue-plus.png' title='Add Selected Images to Pickup Queue'/>
                    Add Selected Images to Pickup Queue
                </a>
                <a id="removePickup" class="btn btn-danger" style="margin-left: 20px;">
                    <img src='../images/icons/trash.png' style="width: 18px;" title='Remove Selected Images to Pickup Queue'/>
                    Remove Selected Images to Pickup Queue
                </a>

                <?php if($User["username"] == 'ydelsol'){ ?>
                    <a id="showformPickup" class="btn btn-info" style="margin-left: 20px;">
                        <img src='../images/pu.png' style="width: 18px;" title='Show Form Pick Up'/>
                        Show Form Pick Up
                    </a>
                    <a id="updateAllTPIA" class="btn btn-warning" style="margin-left: 20px;">
                        <img src='../images/override.png' style="width: 18px;" title='Update All TPIA'/>
                        Update All TPIA
                    </a>
                    
                    <a id="updateCrop" class="btn btn-warning" style="margin-left: 20px;">
                        <img src='../images/override.png' style="width: 18px;" title='Update Cropster'/>
                        Update Cropster
                    </a>

                    
                    <!-- <a id="RejectAllTPIA" class="btn btn-dark" style="margin-left: 20px;">
                        <img src='../images/r.png' style="width: 18px;vertical-align: inherit;" title='Reject All TPIA'/>
                        Reject All TPIA
                    </a> -->
                <?php }?>
                  
                <a id="createZip" class="btn btn-info" style="margin-left: 20px;">
                        <img src='../images/download_zip_s.png' style="width: 18px;" title='Create Zip'/>
                        Create Staged Zip
                    </a>
                <div class="alert-message alert alert-success d-none"></div>
            </div>
            <?php if ($load_images) { ?>
                           
                <table id="main_table">
                    <thead>
                    <th class="sorter-false"><input id="selectall" type="checkbox" checked/></th>
                    <th>Image</th>
                    <?php if ($subset['proof_by_board']) echo "<th>Bd</th>"; ?>
                    <th>Image Name</th>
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
                    if (mysql_num_rows($images) > 0) {
                        $allImageNames = array();

                        while ($image_ = mysql_fetch_assoc($images)) {
                            if (!in_array($image_['image_name'], $allImageNames, true)) {
                                $allImageNames[] = $image_['image_name'];
                            }

                            if ($image_['pickup_image'] && !in_array($image_['pickup_image'], $allImageNames, true)) {
                                $allImageNames[] = $image_['pickup_image'];
                            }
                        }

                        if (count($allImageNames)) {
                            $cipGather = new CumulusCIPImageInfoGatherer($allImageNames);
                            $cipGather->search();
                        }

                        mysql_data_seek($images, 0);
                    }

                    while ($image_ = mysql_fetch_assoc($images)) {                   

                        $image = new CardImagesNoZ($image_);

                        $image->build_dependent($project['code']);

                        $image->get_cropster_status();

                        echo CardImagesNoZ::display_image_as_pu($image, $subset, true, $image_["pickup_image"], $image_["pickup_image_changed_dt"], $read, $image->card_panel_side);

                        if (!in_array($image->panel_code, $panels_in_list)) {
                            $panels_in_list[] = $image->panel_code;
                        }

                        if (!in_array($image->card_panel_side, $sides_in_list)) {
                            $sides_in_list[] = $image->card_panel_side;
                        }

                        if (!in_array($image->image_position, $positions_in_list)) {
                            $positions_in_list[] = $image->image_position;
                        }
                    }
                    ?>
                    </tbody>
                </table>
            <?php } ?>
            <div id="images_num_wrap"></div>
        </div>
    </div>
    
    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script src="../script/project_picker_selects.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <script src="../script/view_licensor_popup.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" />
    <script src="../script/project_licensor_selects.js"></script>

    <script type="text/javascript">
        var page_name_title = 'Pickup';
        var panels_in_list = <?php echo json_encode($panels_in_list); ?>;
        var sides_in_list = <?php echo json_encode($sides_in_list); ?>;
        var positions_in_list = <?php echo json_encode($positions_in_list); ?>;

        var $main_table = $('#main_table');
        var $image_filters = $('#image_filters');
        var $images_wrap = $('#images_wrap');
        var $images_num_wrap = $('#images_num_wrap');
        var $images_rows = $images_wrap.find('tr');
        var load_by_board = <?php echo isset($load_by_board) ? $load_by_board : 1;?>; 
        var _subset_board_id = '<?php echo $subset_board_id; ?>';
        var $reload_page = <?php echo $reload_page;?>;

        
        var updateRows = function () {
            $images_rows.show();
            var filter_statuses = {};

            $('.image_filter_input').each(function () {
                var $that_input = $(this);
                if($that_input.attr('id') == 'method_select'){
                    filter_statuses[$that_input.attr('id')] = $('#'+$that_input.attr('id')).val();
                }else{
                    filter_statuses[$that_input.attr('id')] = $that_input.is(':checked');
                }
            });

            $images_rows.each(function () {

                var $image_row = $(this);
                var panel = $image_row.attr('data-panel');
                var side = $image_row.attr('data-side');
                var position = $image_row.attr('data-position');
                var method = $image_row.attr('data-method');
                
                if(!filter_statuses['pilpu']){
                    if (!filter_statuses['pilp_' + panel] || !filter_statuses['pil_' + side] || !filter_statuses['pilpo_' + position] || (filter_statuses['method_select'] != method && method != 'PU:ALL')) {
                        $image_row.find( "td" ).find("input").prop("checked", false);
                        $image_row.hide();
                    }else{
                        $image_row.find( "td" ).find("input").prop("checked", true);
                    }
                }else{ 
                    if (!filter_statuses['pilp_' + panel] || !filter_statuses['pil_' + side] || !filter_statuses['pilpo_' + position]) {
                        $image_row.find( "td" ).find("input").prop("checked", false);
                        $image_row.hide();
                    }else{
                        $image_row.find( "td" ).find("input").prop("checked", true);
                    }
                }
            });

            $main_table.trigger('update');
            update_num_images();
        };

        $(document).ready(function () {
            <?php if($load_images) { ?>
            var subset_id = <?php echo isset($subset_id) ? $subset_id : 0; ?>   
            var sl = (subset_id > 0) ? $('<div><a href="SubjectListView.php?subsetId='+subset_id+'" target="_blank" style="text-decoration: none;"><img title="View the OSLE" style="width: 16px; vertical-align: text-bottom;" src="../images/SL_tall.png"></a></div>') : ""; 
            var $panel_filter_wrap = $('<div><label class="main_label">Panels</label></div>');
            var $side_filter_wrap = $('<div><label class="main_label">Sides</label></div>');
            var $position_filter_wrap = $('<div><label class="main_label">Positions</label></div>');
            var $force_filter_wrap = $('<div><label class="main_label">Force PU</label></div>');
            var $method_filter_wrap = $('<div><label class="main_label">Method</label><select class="image_filter_input" id="method_select"><option value="">Method</option><option value="PU:CROP">PU:CROP</option><option value="PU:RM">PU:RM</option><option value="PU:SE">PU:SE</option></select></div>');
            var $read_filter_wrap = $('<div><label class="main_label">Read From</label><select class="image_filter_input" id="read_select"><option value="1">Read From SL</option><option value="2">Read from TPIA</option><option value="3">Read from SL - TPIA</option><option value="4">Read from TPIA - SL</option><option value="5">Read from PU</option></select></div>');
            var $status_filter_wrap = $('<div><label class="main_label">Image Status</label><select class="" id="status_select"><option value="">Select all</option></select></div>');
            
            $.each(panels_in_list, function () {
                $panel_filter_wrap.append('<span><label for="pilp_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pilp_' + this + '" value="' + this + '"/></span>');
            });

            $.each(sides_in_list, function () {
                $side_filter_wrap.append('<span><label for="pil_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pil_' + this + '" value="' + this + '"/></span>');
            });

            $.each(positions_in_list, function () {
                $position_filter_wrap.append('<span><label for="pilpo_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pilpo_' + this + '" value="' + this + '"/></span>');
            });

            $force_filter_wrap.append('<span><label for="pilpu"></label><input class="image_filter_input" type="checkbox" id="pilpu"/></span>');

            $image_filters.append(sl).append($panel_filter_wrap).append($side_filter_wrap).append($position_filter_wrap).append($force_filter_wrap).append($method_filter_wrap).append($read_filter_wrap).append($status_filter_wrap);

            $('.image_filter_input, #card_id_filter, #tpia_pu_status_filter').change(updateRows);

            <?php } ?>
            <?php if($preload_component) { ?>
            $('#project_select').change();
            <?php } ?>

            $main_table.tablesorter({
                widgets: ['zebra'],
            });

            update_num_images();
            
            $("#selectall").on("change", function() {
                $(".checkbox-case").prop("checked", this.checked);
            });
            
            $(".checkbox-case").on("click", function() {
                if ($(".checkbox-case").length == $(".checkbox-case:checked").length) {
                    $("#selectall").prop("checked", true);
                } else {
                    $("#selectall").prop("checked", false);
                }
            });
        });

        function update_num_images() {
            var total_images = $images_rows.length;
            var showing_images = $images_rows.not(':hidden').length;

            $images_num_wrap.text('Showing ' + showing_images + ' of ' + total_images + ' images.');
        }
          
        $('#component_select').change(function () {
                $('.img-licensor').empty();                 
                if($reload_page == true && $(this).val() != 0){
                    window.location = "Pickup.php?read="+$('#read_select option:selected').val()+"&project_id=" + $('#project_licensor_select option:selected').val()+"&subset_id=" + $(this).val();  
                }
                $reload_page = true;
        });

        $(document).ready(function() {
            $("#read_select option[value='<?php echo $read; ?>']").prop('selected', true);
            
            $('#read_select').on('change', function() {
                window.location = "Pickup.php?read="+$(this).val()+"&project_id=" + $('#project_licensor_select option:selected').val()+"&subset_id=" + $('#component_select option:selected').val();
            });

            function unique(array){
                return array.filter(function(el, index, arr) {
                    return index == arr.indexOf(el);
                });
            }

            var statusArray = [];

            $("#main_table tr").find('td.receivedStatus #image_status').each(function () {
 
                valor = $(this).html();   
                statusArray.push(valor);
            })

            const uniqueArray = unique(statusArray);
            $.each(uniqueArray, function (i, item) {
                $('#status_select').append($('<option>', { 
                    value: item,
                    text : item 
                }));
            });

            $("#status_select").on("change", function() {
                console.log($(this).val());
                $(".checkbox-case").prop("checked", false);
                $("#selectall").prop("checked", false);

                var select = $(this).val();
                $('tr').each(function () {
                    
                    if($(this).data( "status" ) == select){
                        $(this).find('.checkbox-case').prop("checked", true);
                    }                   
                });
            });          
        });

        $('#addPickup').click(function () {
            if($('#method_select').val() == ''){
                swal({
                        title: "Error!",
                        text: "Please Select Method.",
                        type: "error",
                        timer: 3000,
                        showConfirmButton: false
                        }, function(){
                            swal.close(); 
                    });
            }else{
              
                $.confirm({
                    title: 'Confirm Add In Queue',
                    content: 'Are you sure you want to add the selected images from the pickup queue?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Add in Queue',
                            btnClass: 'btn-green',
                            action: function(){
                                var method =  $('#method_select').val();
                                var read_from =  $('#read_select').val();
                                var image_checked = [];
                                $('.checkbox-case:checked').each(function(){
                                    image_checked.push($(this).attr("id"));
                                });
                                swal({
                                        title: "Success!",
                                        text: "Please check Queue.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });
                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionPUQueue.php",
                                    data: "function=insert&method="+method+"&targets="+image_checked+"&read_from="+read_from,
                                    dataType: "text",
                                    success: function(msg) {
                                        console.log(msg);
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'/'+image_checked.length+' Images was Add from '+method+' <a href="http://192.168.14.200:9955/queue/queue.jsp?ps=" target="_blank">Queue</a></strong></big></font></center>');
                                        swal.close();                                    
                                    }
                                });
                            }
                        },
                    }
                });
            }
        });

        $('#removePickup').click(function () {
            if($('#method_select').val() == ''){
                swal({
                        title: "Error!",
                        text: "Please Select Method.",
                        type: "error",
                        timer: 3000,
                        showConfirmButton: false
                        }, function(){
                            swal.close(); 
                    });
            }else{
                $.confirm({
                    title: 'Confirm Delete In Queue',
                    content: 'They will only be removed if they have not yet been processe.',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Remove in Queue',
                            btnClass: 'btn-red',
                            action: function(){
                                var method =  $('#method_select').val();
                                var image_checked = [];
                                $('.checkbox-case:checked').each(function(){
                                    image_checked.push($(this).attr("id"));
                                });
                                swal({
                                        title: "Success!",
                                        text: "Please check Queue.",
                                        type: "warning",
                                        showConfirmButton: false
                                        }, function(){          
                                    });

                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionPUQueue.php",
                                    data: "function=remove&method="+method+"&targets="+image_checked,
                                    dataType: "text",
                                    success: function(msg) {
                                        console.log(msg);
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+' The Images was Update.</strong></big></font></center>');
                                        swal.close();
                                    }
                                });


                            }
                        },
                    }
                });
            }
        });

        $('#showformPickup').click(function () {
            
            var html_for_pu_wrapper = $('<div class="pu_wrapper" id="pu_wrapper"/>');
            var html_for_pu_inner = $('<div class="pu_wrapper" style="height: 90%;"/>');
            html_for_pu_inner.append('<h3>Confirm Add in Queue</h3>');
            html_for_pu_inner.append('<p>Are you sure you want to add the image from the pickup Queue?</p><br/>');
            html_for_pu_inner.append('<div style="margin-top: 20px;"><label class="main_label" style="margin-right: 5px;">Images:</label><input id="pu_image" name="pu_image" style="margin-right: 10px;"/><label class="main_label" style="margin-right: 5px;">Source Images:</label><input id="source_image" name="source_image" style="margin-right: 10px;"/> <label class="main_label" style="margin-right: 5px;">Method</label><select class="image_filter_input" style="margin-right: 10px;" id="method_select"><option value="">Method</option><option value="PU:RM">PU:RM</option><option value="PU:CROP">PU:PIP</option><option value="PU:SE">PU:SE</option></select></div>');
            html_for_pu_inner.append('<a class="button2" onclick="addPUScript()" style="position: absolute; bottom: 0px; right: 0px; padding: 5px 15px;">Add in Queue</a>');
            html_for_pu_wrapper.append(html_for_pu_inner);

            $.fancybox(
                html_for_pu_wrapper.html(),
                {
                    'autoDimensions'	: false,
                    'width'         	: 750,
                    'height'        	: 200,
                    'onComplete': function(){
                    },
                    'onClosed'		: function() {
                        $("#fancybox-wrap #handler").remove();
                    }
                }
            );
        });
        
        $('.update_image_tpia').click(function () {
            console.log(this.id);
                var id = this.id;
                $.confirm({
                    title: 'Confirm Update Data in TPIA',
                    content: 'Are you sure you want to update the data in TPIA?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({
                                        title: "Success!",
                                        text: "Please check TPIA.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });
                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionUpdateTPIA.php",
                                    data: "id="+id,
                                    dataType: "text",
                                    success: function(msg) {
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'</strong></big></font></center>');
                                       console.log(msg); swal.close();                                    
                                    }
                                });


                            }
                        },
                    }
                });
        });
        
        $('.update_board_cumulus').click(function () {
                var board = $(this).data('board');
                $.confirm({
                    title: 'Confirm Update Board in Cumulus',
                    content: 'Are you sure you want to update the data in Cumulus?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({
                                        title: "Success!",
                                        text: "Please check Cumulus.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });
                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionUpdateCumulusBoard.php",
                                    data: "board="+board,
                                    dataType: "text",
                                    success: function(msg) {
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'</strong></big></font></center>');
                                       console.log(msg); swal.close();                                    
                                    }
                                });


                            }
                        },
                    }
                });
        });
        
        function addPUScript() { 
            if($('.pu_wrapper #method_select').val() == ''){
                swal({
                        title: "Error!",
                        text: "Please Select Method.",
                        type: "error",
                        timer: 3000,
                        showConfirmButton: false
                        }, function(){
                            swal.close(); 
                    });
            }else{        
                
                var method =  $('.pu_wrapper #method_select').val();
                var image_checked = [];
                var targets = [];
                
                
                image_checked = $('.pu_wrapper #source_image').val().split(', ');
                targets = $('.pu_wrapper #pu_image').val().split(', ');
                $.each(targets, function (index, value) {
                    targets[index]= targets[index]+'='+image_checked[index];
                });
                
                $.ajax({
                    type: "GET",
                    async: true,
                    url: "../Dashboard/_actionPUQueue.php",
                    data: "function=insert&method="+method+"&targets="+targets,
                    dataType: "text",
                    success: function(msg) {
                        console.log(msg);
                        $('.alert-message').removeClass('d-none');
                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'/'+image_checked.length+' Images was Add from '+method+' <a href="http://192.168.14.200:9955/queue/queue.jsp?ps=" target="_blank">Queue</a></strong></big></font></center>');
                        $.fancybox.close();                                 
                    }
                });
            }
        }

        $('#updateAllTPIA').click(function () {
            console.log(this.id);
                var id = this.id;
                $.confirm({
                    title: 'Confirm Update All Data in TPIA',
                    content: 'Are you sure you want to update the data in TPIA?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({
                                        title: "Success!",
                                        text: "Please check TPIA.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });
                                // $('.idTPIA').each(function(){
                                    // console.log('entro aqui');
                                    $('.checkbox-case:checked').each(function(){
                                        console.log($(this).data('tpia'));

                                         $.ajax({
                                            type: "GET",
                                            async: true,
                                            url: "_actionUpdateTPIA.php",
                                            data: "id="+$(this).data('tpia'),
                                            dataType: "text",
                                            success: function(msg) {
                                                $('.alert-message').removeClass('d-none');
                                                $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+' in TPIA</strong></big></font></center>');  
                                                console.log(msg); swal.close(); 
                                            }
                                        });
                                    });

                                // });

                            }
                        },
                    }
                });
        });
        
        $('#updateCrop').click(function () {
            console.log(this.id);
                var id = this.id;
                $.confirm({
                    title: 'Confirm Update All Cropster in Cumulus',
                    content: 'Are you sure you want to update the data in Cumulus?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({
                                        title: "Success!",
                                        text: "Please check Cumulus.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });

                                    var image_checked = [];
                                    var targets = [];
                                    
                                    
                                    $('.checkbox-case:checked').each(function(index, value){
                                        image_checked = $(this).attr("id").split('=');
                                        targets[index] = image_checked[0];
                                    });
                                    
                                    if(targets.length > 0){
                                        console.log(targets);
                                         $.ajax({
                                            type: "GET",
                                            async: true,
                                            url: "_actionUpdateCropster.php",
                                            data: "targets="+targets,
                                            dataType: "text",
                                            success: function(msg) {
                                                $('.alert-message').removeClass('d-none');
                                                $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+' in Cumulus</strong></big></font></center>');  
                                                console.log(msg); swal.close(); 
                                            }
                                        });
                                    }

                                // });

                            }
                        },
                    }
                });
        });
        
        $('#RejectAllTPIA').click(function () {
            console.log(this.id);
                var id = this.id;
                $.confirm({
                    title: 'Confirm Reject All Data in TPIA',
                    content: 'Are you sure you want to <i>REJECT</i> the data in TPIA?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({
                                        title: "Success!",
                                        text: "Please check TPIA.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });

                                    let idUnicas = [];
                                    $('.idTPIA').each(function(){
                                        if (!idUnicas.includes($(this).attr("id"))) {
                                            idUnicas.push($(this).attr("id"));    
                                            var target = $(this).data('name'); 

                                            console.log($(this).data('name'));
                                            $.ajax({
                                                type: "GET",
                                                async: true,
                                                url: "_actionRejectTPIA.php",
                                                data: "id="+$(this).attr("id")+"&target="+target,
                                                dataType: "text",
                                                success: function(msg) {
                                                    console.log(msg); swal.close();                                    
                                                }

                                            });

                                        }
                                        
                                    });
                                    console.log(msg); swal.close();  
                                    console.log(idUnicas);


                            }
                        },
                    }
                });
        });    
        
        $('.update_cropster').click(function () {
                var id = this.id;
                var image_id = $(this).data('image_id');

                console.log(image_id);
                $.confirm({
                    title: 'Confirm Update Cropster Data',
                    content: 'Are you sure you want to update the Cropster Data?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({
                                        title: "Success!",
                                        text: "Please check Cumulus.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });

                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionUpdateCropster.php",
                                    data: "id="+id+"&image="+image_id,
                                    dataType: "text",
                                    success: function(msg) {
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'</strong></big></font></center>');
                                       console.log(msg); swal.close();                                    
                                    }
                                });


                            }
                        },
                    }
                });
        });
       
        $('#select_subset_board').click(function () {    
            $reload_page = false;
            $('#component_select').empty();

            if($('#select_subset_board u').text() == '(Show Boards Instead)'){
                $('#select_subset_board u').text('(Show Subsets Instead)');
                $('#component_select_label_wrap').text('Board');                
                getBoards();
            }else{
                $('#select_subset_board u').text('(Show Boards Instead)');
                $('#component_select_label_wrap').text('Subset');
                getSubsets();
            } 
            
        });
       
        $('.send_email_dev').click(function () {
            var img = this.dataset.img;
            var record = this.dataset.record;
                $.confirm({
                    title: 'Would you like to send this notice to DEV?',
                    content: 'Image - ' + img +'<br/> Record - ' + record,
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        sendEmail: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({
                                        title: "Success!",
                                        text: "Please check DEV Ticket.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });
                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionSendEmail.php",
                                    data: "img="+img+"&record="+record,
                                    dataType: "text",
                                    success: function(msg) {
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'</strong></big></font></center>');
                                       console.log(msg); swal.close();                                    
                                    }
                                });


                            }
                        },
                    }
                });
        });

        
        $('#createZip').click(function () {
                $.confirm({
                    title: 'Confirm create .ZIP',
                    content: 'Are you sure you want to create the ZIP?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Confirm',
                            btnClass: 'btn-green',
                            action: function(){
                                swal({
                                        title: "Running!",
                                        text: "Please check the Link.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });

                                    var image_checked = [];
                                    $('.checkbox-case:checked').each(function(){
                                        image_checked.push($(this).data("imgname"));
                                    });
                                    

                                    $.ajax({
                                            type: "GET",
                                            async: true,
                                            url: "_actionCreateZip.php",
                                            data: "targets="+image_checked,
                                            dataType: "json",

                                            success: function(data) {
                                                msg='';
                                                imglost='';
                                                $('.alert-message').removeClass('d-none');
                                                console.log(data.img); 
                                                console.log(data.img.length); 


                                                
                                                if(data.count_error_img > 0){
                                                    msg += '('+data.count_error_img+') Images not Found.<br/> ';
                                                    
                                                    $.each(data.img, function(key, value) {
                                                        if(imglost == ''){
                                                            imglost = value;
                                                        }else{
                                                            imglost += ' || '+value;
                                                        }                                                        
                                                    });
                                                    imglost += '<br/> ';
                                                }
                                                if(data.count_error_img_silo > 0){
                                                    msg += '('+data.count_error_img_silo+') Silo Images not Found.<br/> ';
                                                }
                                                if(data.count_img > 0){
                                                    msg += '('+data.count_img+') Images Found.<br/> ';
                                                }
                                                if(data.count_img_silo > 0){
                                                    msg += '('+data.count_img_silo+') Silo Images Found.<br/> ';
                                                // if(data.img.length > 0){
                                                //     msg += '('+data.count_error_img_silo+') Silo Images not Found.<br/> ';
                                                }
                                                  
                                                $('.alert-message').html('<center><big><strong>Check Link: <a target="parent" href="https://pdflink.rex3.com/pdf/'+$('#project_licensor_select option:selected').text() +'.zip">https://pdflink.rex3.com/pdf/'+$('#project_licensor_select option:selected').text() +'.zip </a> </strong></big></font></center><div class="" role="alert">'+msg+'</div><div class="" role="alert"><u>Need Attention:</u></br><span class="text-danger">'+imglost+'</span></div>');
                                                swal.close(); 
                                            }
                                        });

                                // });
                            }
                        },
                    }
                });
        });
    </script>
<?php include('../includes/footer.php'); ?>