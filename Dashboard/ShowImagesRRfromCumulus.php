<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.AssetStatuses.php');
require_once('class.CardImagesNoZ.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$assetStatusesTable = new AssetStatuses();
$assigneesDepartmentList = assignmentChoices();
$assigneesDepList = $assigneesDepartmentList["Img Lib / Retouch"];

$load_images = false;
$load_subset = false;
$components = array();
$subsets = array();
$preload_component = 0;
$load_by_board = 0;
$link_id_root = 0;
$link_id_disp = '';
$existing_plates = array();
$component_id = '';
$subset_board_id = '';
$project_id = '';
$positions_json = '';
$search_image_name = '';
$image_list = array();

$email = "";
if (isset($_GET['email'])) {
    $email = $_GET['email'];
}
$project_id = "";
if (isset($_GET['project_id'])) {
    $project_id = $_GET['project_id'];
}

$projects = $assetStatusesTable->fetchProjects('code ASC');
// echo "<pre>";
// var_dump($projects);die;

if(isset($_GET['email']) || isset($_GET['project_id'])) { 
    $images = $assetStatusesTable->fetchPivotAssetStatuses($project_id, $email);
}else{    
    $images = $assetStatusesTable->fetchPivotAssetStatuses();   
} 

$status_in_list = array(
    0 => "Active",
    1 => "Inactive",
);   
$rr_in_list = array(
    0 => "YES",
    1 => "NO",
);       

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Subset Image from Cumulus</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css" integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf" crossorigin="anonymous">
        
        <link href="../css/html5tooltips.css" rel="stylesheet">
        <link href="../css/html5tooltips.animation.css" rel="stylesheet">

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
                color: #17a2b8 !important;
                background-color: transparent;
                background-image: none;
                border-color: #17a2b8;
            }
            .btn-info:hover {
                color: #fff !important;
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
                color: #343a40 !important;
                background-color: transparent;
                background-image: none;
                border-color: #343a40;
            }
            .btn-dark:hover {
                color: #fff !important;
                background-color: #343a40;
                border-color: #343a40;
            }
            .btn-primary {
                color: rgba(0, 123, 255, .2) !important;
                background-color: transparent;
                background-image: none;
                border-color: rgba(0, 123, 255, .2);
            }
            .btn-primary:hover {
                color: #fff !important;
                background-color: rgba(0, 123, 255, .15);
                border-color: rgba(0, 123, 255, .2);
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
            .themed-container {
                padding: 10px;
                margin-bottom: 30px;
                background-color: rgba(0, 123, 255, .15);
                border: 1px solid rgba(0, 123, 255, .2);
                text-align: center;
            }
            .image_name{
                font-size: 12px;
                /* text-transform: uppercase; */
                position: absolute;
                margin: -2px 0 0 5px;
            }
            .btn-outline-light {
                color: #007bff;
                background-color: #fff;
                background-image: none;
                border-color: #007bff;
                font-size: 12px; 
                margin: 2px;
            }

            input[type=checkbox], input[type=radio] {
                margin-left: 3px;
            }

            #select_subset_board{
                position: absolute;
                top: 5px;
                left: 365px;
            }

            #select_subset_board:hover{
                cursor: pointer
            }
            /* .rotate{
                -webkit-transform: rotate(360deg);
                transform: rotate(360deg);
            } */

            .rotate{
                animation-name: spinning;
                animation-duration: 3s;
                animation-iteration-count: infinite;
                /* linear | ease | ease-in | ease-out | ease-in-out */
                animation-timing-function: linear;
            }
            @keyframes spinning {
                from { transform: rotate(0deg) }
                to { transform: rotate(360deg) }
            }


            .loader {
                border: 16px solid #f3f3f3;
                border-top: 16px solid #3498db;
                border-radius: 50%;
                width: 120px;
                height: 120px;
                animation: spin 2s linear infinite;
                display: block;
                visibility: visible;
                position: absolute;
                z-index: 999;
                top: 40%;
                left: 50%;
                background-color: white;
            }

            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }

            .dnone{ display: none;}
            .opacity-3{ opacity: 0.3;pointer-events: none;}

            .container-fluid img::selection { background-color: transparent; }

            .container-fluid {overflow:hidden;}
            .container-fluid .zoom:hover img {-webkit-transform:scale(1.8);transform:scale(1.8); border: 1px solid #c1c1c1 ;}
            .container-fluid img { transition:all .5s ease-in-out; }

            .alert-message ul {
                height: 100px;
                display: flex;
                flex-direction: column;
                flex-wrap: wrap;
            }
            .thumb-img{width: 100px;}
        </style>
    </head>
    
 <div class="loader dnone"></div>   
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Show Images by Subset from Cumulus - Rex
            <span id="project_info_holder"> 
                <b>Project: </b>
                <select id="project_select">
                <option value="0">Project</option>
                <?php
                foreach($projects as $project_) {
                    if($project_['code'] == $project_id)
                        $selected = " selected='selected' ";
                    else
                        $selected = '';

                    echo "<option {$selected} value='{$project_['code']}'>{$project_['code']}</option>";
                }
                ?>
                </select>
            </span>
                <?php //include_once('_project_licensor_selects_display_helper.php'); ?>   

                | <b>CheckOut By User</b>

                <select  id="retouchers">
                    <option value="">Select...</option>

                    <?php 
                        $dep = "Img Lib / Retouch";
                        foreach($assigneesDepList as $retoucher){ 
                            foreach($retoucher as $assigneeUser) {                                
                                if(!isset($assigneeUser->id)){continue;}
                                if(isset($json[$dep][$assigneeUser->id]) && $json[$dep][$assigneeUser->id] == 2){continue;}
                                $selected = ($assigneeUser->email == $email) ? "selected='selected'" : "";
                     ?> 
                        <option value="<?php echo $assigneeUser->email?>" <?php echo $selected?>><?php echo $assigneeUser->email;?> </option>
                    <?php } }?> 
                </select>
                
                <div id="image_filters"></div>  
                <span id="right_top_menu"></span>             
            </h5>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
            <?php if(count($images) > 0){  ?>
                <div class="row">
                    <div class="col-sm-9" style="margin: 10px; text-align: center;">
                        <a id="downloadSelect" class="btn btn-dark" style="margin-left: 20px;">
                            <img src='../images/download_xls.png' title='Download Selected' style='width: 20px; vertical-align: sub;'/>
                            Download
                        </a>
                    </div>
                </div>
            <?php } ?>
                <div class="row ">
                    <?php           
                    $list = array();
                    $img_list = array();

                    // echo '<pre>';
                    // var_dump($images);die;
                    
                    if(count($images) > 0){ 
                        
                        // $count_img = count($images);
                        ?>

                        <!-- <h5>Total Images: <?php //echo $count_img ?></h5> -->
                         
                        <div class="images_num_wrap"></div>
                        <table class="img-down">
                            <thead>
                                <tr>
                                    <!-- <th>
                                        <input id="selectall" type="checkbox"/> 
                                        <span class="image_name"> Select / Deselect All</span> 
                                    </th>  -->
                                    <th>Project Code              <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Component</th>
                                    <th>Subset</th>
                                    <th>Preproduction Meeting</th>
                                    <!-- <th>Images Due Date</th> -->
                                    <th>R1 Proof Due             <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Subset QTY               <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Images Not Checked Out   <i class="fa fa-sort" aria-hidden="true"></i></th>                                 
                                    <th>Images Checked Out       <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Images has Silo   <i class="fa fa-sort" aria-hidden="true"></i></th>                                 
                                    <th>Images Needs SE       <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <!-- <th>Actions</th> -->
                                </tr>
                            </thead>
                            <tbody>
                        <?php
                    }
                        foreach($images as $image){
                            // var_dump($image); 
                           // var_dump($id);                         
                           


                                echo "<tr class='tr-down' >";
                                echo "  <td>";     
                                echo $image["code"];                        
                                echo "  </td>"; 
                                echo "  <td>";     
                                echo $image["component"];                          
                                echo "  </td>"; 
                                echo "  <td>"; 
                                echo "<a href='SearchImages.php?project_id={$image["project_id"]}&subset_id={$image["subset_id"]}' target='_blank'>".$image["name"]."</a>";                           
                                echo "  </td>"; 
                                echo "  <td>";  
                                $dateData = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('prepro_meet', $image['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ACTUAL_AND_ESTIMATED);
                                echo $dateData["estimated_date"];                         
                                echo "  </td>"; 
                                // echo "  <td>";  
                                // $r1Estimate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('img_supp', $image['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);  
                                // echo $r1Estimate;                         
                                // echo "  </td>"; 
                                echo "  <td>"; 
                                $r1Estimate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('r1_proofs', $image['subset_id'], ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);  
                                echo $r1Estimate;                           
                                echo "  </td>"; 
                                echo "  <td>";     
                                echo $image["qty"];                           
                                echo "  </td>"; 
                                echo "  <td>"; 
                                echo ($image["qty"]-$image["check_out"]);                         
                                echo "  </td>"; 
                                echo "  <td>";       
                                echo $image["check_out"];                            
                                echo "  </td>"; 
                                echo "  <td>";       
                                echo $image["silo"];                            
                                echo "  </td>"; 
                                echo "  <td>";       
                                echo $image["se"]; 
                                echo "  </td></tr>";
                        }
                        ?>
                            </tbody>
                        </table>
                        <?php
					
                    ?>
                </div>
                </div>

            <div class="images_num_wrap"></div>
        </div>
    </div>
    <?php 
        function UR_exists($url){
            $headers=get_headers($url);
            return stripos($headers[0],"200 OK")?true:false;
        }
    ?>

    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <script src="../script/view_licensor_popup.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" />

    <script type="text/javascript">

        var page_name_title = 'Download Images';
        var status_in_list = <?php echo json_encode($status_in_list); ?>;
        var rr_in_list = <?php echo json_encode($rr_in_list); ?>;

        var $main_table = $('#main_table');
        var $image_filters = $('#image_filters');
        var $images_wrap = $('.img-down'); 
        var $images_num_wrap = $('.images_num_wrap');
        var $images_rows = $images_wrap.find('.tr-down');
        var _project_id = '<?php echo $project_id; ?>';  
        var _component_id = '<?php echo $component_id; ?>';        
        var _subset_board_id = '<?php echo $subset_board_id; ?>';
        var _preload_component = <?php echo isset($preload_component) ? $preload_component : 0;?>; 
        var count_img = 0;
        var waitTime = 1000;
        var load_by_board = <?php echo isset($load_by_board) ? $load_by_board : 1;?>; 
        
        var show_img = [];
        
        var updateRows = function () {


            $images_rows.show();
            var filter_statuses = {};

            $('.image_filter_input').each(function () { 
                var $that_input = $(this); 
                filter_statuses[$that_input.attr('id')] = $that_input.is(':checked');
            });
            
            $images_rows.each(function () {
                var $image_row = $(this);
                var status = $image_row.attr('data-status');
                var rr = $image_row.attr('data-rr');

                // console.log(filter_statuses['st_' + status]);
                if (!filter_statuses['st_' + status] || !filter_statuses['rr_' + rr] ) { 
                    $image_row.find( "tr" ).find("input").prop("checked", false);
                    $image_row.find( "td" ).find(".checkbox-case").prop("disabled", true);
                    $image_row.hide();
                }else{
                    if($image_row.find( "td" ).find(".checkbox-case").attr('data-disable') != 1){
                        $image_row.find( "tr" ).find("input").prop("checked", true);
                        $image_row.find( "td" ).find(".checkbox-case").prop("disabled", false);
                    }
                }


            });

            $main_table.trigger('update');
            update_num_images();
        };

        $(document).ready(function () {
                
            var disabled = 'disabled';  
            var $status_filter_wrap = $('<div><label class="main_label">Status</label></div>');
            var $rr_filter_wrap = $('<div><label class="main_label">Ready For Retouch</label></div>');

            $('.image_filter_input, #card_id_filter, #tpia_pu_status_filter').change(updateRows);

            <?php if($preload_component) { ?>          
                $('#projects option[value=' + _project_id + ']').attr('selected', 'selected');
                $('#projects').change();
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

            $(".undoCheckOut").on("click", function() {
                console.log('aaa');
            });

        });


        // Sort
        $('th').click(function(){
            var table = $(this).parents('table').eq(0)
            var rows = table.find('tr:gt(0)').toArray().sort(comparer($(this).index()))
            this.asc = !this.asc
            if (!this.asc){rows = rows.reverse()}
            for (var i = 0; i < rows.length; i++){table.append(rows[i])}
        })
        
        function comparer(index) {
            return function(a, b) {
                var valA = getCellValue(a, index), valB = getCellValue(b, index)
                return $.isNumeric(valA) && $.isNumeric(valB) ? valA - valB : valA.toString().localeCompare(valB)
            }
        }

        function getCellValue(row, index){ return $(row).children('td').eq(index).text() }
        //End Sort


        function update_num_images() {
            var total_images = $images_rows.length;
            var showing_images = $images_wrap.find('.tr-image').length;

            // $images_num_wrap.text('Showing ' + showing_images + ' of ' + total_images + ' subsets.');
            $images_num_wrap.text('Showing ' + total_images + ' subsets.');
        }

            
        $('#project_select').change(function () {
                $('.img-down').empty();                 
                $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');

                $.each(show_img, function (i, item) {
                    item.abort();
                });
                if($('#project_select').val() != 0){
                    window.location = "ShowImagesRRfromCumulus.php?project_id=" + $('#project_select option:selected').val();
                }else{
                    window.location = "ShowImagesRRfromCumulus.php";
                }
            
        });

        
        $('#retouchers').change(function () {
            window.location = "ShowImagesRRfromCumulus.php?email=" + $('#retouchers option:selected').val();            
        });



            update_num_images();            
            
			$('#downloadSelect').click(function () {
                $.confirm({
                    title: 'Confirm Download Selected',
                    // content: '',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Download Table',
                            btnClass: 'btn-red',
                            action: function(){
                                $("body").addClass("opacity-3"); 
                                $("body").addClass("opacity-3");
                                $(".loader").removeClass("dnone");   

                                var dimg = '';
                                var down_img = [];
                                
                                var csvFileData = [];
                                var fileData = [];
                                var csv = '';


                                csvFileData[0] = ['Project Name', 'Record Name','Status','Subset Name','Board', 'R1 Proof','Cropster Notes','Details Collector','Last Modification Date'];

                                csv = 'Project Code,Component,Subset Name,Images Due Date,R1 Proof Due,Subset QTY,Images Not Checked Out,Images Checked Out,Images has Silo,Images Needs SE \n';

                                var m =1;
                                
                                var table =  $('.img-down');;
                                $.each(table.find('tr'),function(pos, line){
                                    if(pos != 0){
                                        $.each(line.childNodes, function(index, item){
                                            if(item.innerText != undefined){
                                               if(index == 1){                                                
                                                csv += item.innerText;  
                                               }else{
                                                csv += ","+item.innerText;  
                                               }
                                            }
                                        });
                                        m++;                                        
                                        csv += "\n";  
                                    }
                                });

                                download( csv, 'Images Report');
                                $("body").removeClass("opacity-3"); 
                                $("body").removeClass("opacity-3");
                                $(".loader").addClass("dnone");   

                                     
                            }
                        }
                    }
                });
            });


            function download_img(down_img, i){
                if(down_img.length > 0){
                    var temp = down_img[0];
                    var filteredArray = down_img.filter(item => item !== temp);  
                    $('#'+temp).attr('target','_blank');
                    document.getElementById(temp).click();  
                    if(filteredArray.length > 0){
                        console.log(temp);  
                        console.log(filteredArray);  
                        i++;
                        setTimeout(download_img(filteredArray, i), i * 5000);
                    }
                }
            }

            function download(csv, title){
                var rowfirst = '';
                var csv = new Blob([csv], {
                    type: "text/csv"
                });

                var hiddenElement = document.createElement('a');  
                hiddenElement.href = URL.createObjectURL(csv);                  

                //provide the name for the CSV file to be downloaded  
                hiddenElement.download = title+'.csv';  
                hiddenElement.click();  

                
                $("body").removeClass("opacity-3"); 
                $("body").removeClass("opacity-3");
                $(".loader").addClass("dnone");
            }

    </script>
 
<script src="../script/project_licensor_selects.js"></script>
<script src="../script/html5tooltips.js"></script>
<?php include('../includes/footer.php'); ?>