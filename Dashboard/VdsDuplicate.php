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
$subsetsTable = new Subsets();
$project_code = '';
$project_id = '';
$images_arr = array();
$duplicate_list = array();

if(isset($_GET['project_id'])){    
    
    $project_id = $_GET['project_id'];
    $duplicate_list_bk = search_duplicate($project_id, 'bk');
    $duplicate_list_fr = search_duplicate($project_id, 'fr');
    $duplicate_list = array_merge($duplicate_list_bk, $duplicate_list_fr);
}
$subset_id = '';
if(isset($_GET['subset_id'])){    
    $subset_id = $_GET['subset_id'];
    $subsetlist = $subsetsTable->fetchById($subset_id);
}

$projects = $projectsTable->fetchActive('code ASC');

function search_duplicate($project_id, $position){
    $projectsTable = new Projects();
    $project_code = $projectsTable->fetchById($project_id);
    $dir = "\\\\192.168.14.202\\main\\t\\topps\\CARDS\\".$project_code->code."\\".$project_code->code."_RampageHotFolders"; 
    $duplicate_list = array();  
    $folders = glob($dir."\\*");
      
    foreach ($folders as $path) {

        $dir = $path."\\".$position."\\Ramwrapped\\";
        $images = glob($dir."\\*");
        foreach ($images as $image) {
            $file = basename($image);
            $code = current(explode('.', $file));
            array_push($duplicate_list, $code);
        }
    }
    
    $duplicate_list = array_diff_assoc($duplicate_list, array_unique($duplicate_list));
    return $duplicate_list;
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: VDS Duplicate Tool</title>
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
                background-color: #d1e7dd;/*rgba(0, 123, 255, .15);*/
                border: 1px solid #a3cfbb/*rgba(0, 123, 255, .2)*/;
                text-align: center;
            }
            .themed-container-gold {
                padding: 10px;
                margin-bottom: 30px;
                background-color: #fff3cd;/*rgba(0, 123, 255, .15);*/
                border: 1px solid #ffeeba/*rgba(0, 123, 255, .2)*/;
                text-align: center;
            }
            .themed-container-red {
                padding: 10px;
                margin-bottom: 30px;
                background-color: #f8d7da;/*rgba(0, 123, 255, .15);*/
                border: 1px solid #f5c6cb/*rgba(0, 123, 255, .2)*/;
                text-align: center;
            }
            .image_name{
                font-size: 12px;
                /* text-transform: uppercase; */
                position: absolute;
                margin: -2px 0 0 5px;
            }
            .btn-outline-light {
                color: #198754;
                background-color: #fff;
                background-image: none;
                border-color: #198754;
                font-size: 12px; 
                margin: 2px;
            }
            .btn-outline-warning {
                color: #ffc107;
                background-color: #fff;
                background-image: none;
                border-color: #ffc107;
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
        </style>
    </head>
    
 <div class="loader dnone"></div>   
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>VDS Duplicate Tool - Rex
            <span id="project_info_holder"> 
                <b>Project:</b>
                <?php //var_dump($project_id);die; ?>
                <select id="project_duplicate_select">
                    <option value="0">Project</option>
                    <?php
                        // $dir = "\\\\192.168.14.202\\main\\t\\topps\CARDS";                         
                        // $glob = glob($dir."\\*");
                        // foreach ($glob as $path) {
                        //     $file = basename($path);
                        //     $code = current(explode('_', $file));
                        //     $projects[$code] = $code;
                        // }
                        
                        foreach($projects as $project_) {

                            if($project_['id'] == $project_id)
                                $selected = " selected='selected' ";
                            else
                                $selected = '';

                            echo "<option {$selected} value='{$project_['id']}'>{$project_['code']}</option>";
                        }
                    ?>
                </select>     
            </span>


                <div id="image_filters"></div>                
                <span id="right_top_menu"></span>             
            </h5>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
                <!-- <div class="row">
                    <div class="col-sm-2" style="margin: 10px;">
                        <input id="selectall" type="checkbox"/>
                        <span class="image_name"> Select / Deselect All</span>
                    </div>
                </div> -->
                <div class="row">
                    
                <ul class="list-group list-group-flush">
                    <?php foreach($duplicate_list as $dup) {
                        echo '<li class="list-group-item">'.$dup.'</li>';
                    }?>
                </ul>

                </div>

            <div id="images_num_wrap"></div>
        </div>
    </div>

    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <!-- <script src="../script/view_licensor_popup.js"></script> -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" />

    <script type="text/javascript">

        $('#project_duplicate_select').change(function () {
            if($('#project_duplicate_select').val() != 0){
                window.location = "VdsDuplicate.php?project_id=" + $('#project_duplicate_select option:selected').val();
            }
        });

        // $(document).ready(function() {
        // });
       
    </script>
 
<script src="../script/project_sell_sheet_selects.js"></script>
<script src="../script/html5tooltips.js"></script>
<?php include('../includes/footer.php'); ?>