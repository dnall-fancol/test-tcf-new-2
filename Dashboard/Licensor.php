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

function redirectToERQIfNecessary($project, $project_id, $subset_id) {
    if ($project
        && $project->composition_system === 'CLOUDFLOW_CLOUD') {
        $getSide = (isset($_GET['side'])) ? "&side={$_GET['side']}" : '';
        $getStatus = (isset($_GET['status'])) ? "&status={$_GET['status']}" : '';
        $getSubsetId = ($subset_id) ? "&subset_id={$subset_id}" : '';
        header("Location: LicensorERQ.php?project_id={$project_id}{$getSubsetId}{$getSide}{$getStatus}");
        exit();
    }
}

if (isset($_GET['subset_id']) && isset($_GET['project_id'])) {
    $subset_id = $_GET['subset_id'];

    $project_id = $_GET['project_id'];

    $project = $projectsTable->fetchById($project_id);
    redirectToERQIfNecessary($project, $project_id, $subset_id);
    $components = $componentsTable->fetchByProject($project_id, 'name ASC');
    $subset_board_id = $subset_id;

    if (strpos($subset_id, 'board_') === false) {

        $sub_aux = str_replace('subset_', '', $subset_id);
        $subset = $subsetsTable->fetchById(intval($sub_aux));
        $images = CardImagesNoZ::getImageLicensorDisplay(intval($sub_aux));
    } else {

        $sub_aux = str_replace('board_', '', $subset_id);
        $images = CardImagesNoZ::getImageLicensorByBoard($project_id, $sub_aux);
        $imagesX = CardImagesNoZ::getImageLicensorByBoard($project_id, $sub_aux);

        if(!$imagesX){
            $image_ = mysql_fetch_row($imagesX);
            $subset_id = $image_[45];
        }else{
            $subset_id = 0;
        }
        $load_by_board = 1;
    }

    $subsets = $subsetsTable->fetchById($subset_id);
    if($subsets != NULL){
        $component = $componentsTable->fetchById($subsets["component_id"]);
    }

    $load_images = true;
    $load_subset = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';

    $preload_component = 1;

} else if (isset($_GET['project_id']) && is_numeric($_GET['project_id'])) {
    $project = $projectsTable->fetchById($_GET['project_id']);
    $preload_component = 1;
    redirectToERQIfNecessary($project, $project_id, null);
}



$projects = $projectsTable->fetchActive('code ASC');
$evaluated_panels_status = array();

$panels_in_list = array();
$sides_in_list = array(
    0 => "FR",
    1 => "BK",
);
$status_in_list = array(
    0 => "Active",
    1 => "Inactive",
);

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Licensor</title>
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

            /* #wrap { width: 600px; height: 390px; padding: 0; overflow: hidden; } */
            iframe { width: 440px; height: 620px;  }
            iframe { zoom: 0.4; -moz-transform: scale(0.5); -moz-transform-origin: 0 0; }
            .a-disabled{
                pointer-events: none;
                color: rgba(0, 0, 0, 0.2);
                background-color: transparent;
                background-image: none;
                border-color: rgba(0, 0, 0, 0.2);
            }
        </style>
    </head>

    <div class="loader dnone"></div>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Licensor - Rex
                <?php include_once('_project_licensor_selects_display_helper.php'); ?>
                <div id="image_filters"></div>
                <span id="right_top_menu"></span>
            </h5>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
                <?php if ($load_images) { ?>
                    <div class="row">
                        <div class="col-sm-2" style="margin: 10px;">
                            <input id="selectall" type="checkbox"/>
                            <span class="image_name"> Select / Deselect All</span>
                        </div>
                        <div class="col-sm-9" style="margin: 10px; text-align: center;">
                            <a id="stitchLicensor" class="btn btn-dark" style="margin-left: 20px;">
                                <img src='../images/download_pdf.png' title='Stitch Licensor PDF with Selected' style='width: 20px; vertical-align: sub;'/>
                                Stitch Licensor PDF with Selected
                            </a>
                            <a id="downloadLicensor" class="btn btn-dark" style="margin-left: 20px;">
                                <img src='../images/download_xls.png' title='Download Licensor Report for Selected' style='width: 20px; vertical-align: sub;'/>
                                Download Licensor Report for Selected
                            </a>
                        </div>
                    </div>
                    <div class="row img-licensor">
                        <?php

                        $arrayS = array("L", "R", "O");
                        $arraySt = array("Active", "Inactive");
                        $row_num = 0;
                        $card = '';
                        $image_s= array();
                        $image_t= array();
                        $image_c= array();
                        $image_num_card= array();
                        $show_BK = '';
                        $positions_in_list = array();
                        $status = 1;

                        while ($images_ = mysql_fetch_assoc($images)) {

                            if (!in_array($images_['panel_code'], $panels_in_list)) {
                                $panels_in_list[] = $images_['panel_code']; // Here panels A B C
                            }
                            array_push($image_s, $images_);
                            array_push($image_t, $images_['image_name']);
                        }

                        foreach($image_s as $image_){

                            if(!isset($subset)){
                                $subset = $subsetsTable->fetchById(intval($image_["subset_id"]));
                            }

                            $image = new CardImagesNoZ($image_);

                            $panelSide = ($image->card_panel_side === 'F' || $image_['card_panel_side'] === NULL) ? 'FR' : 'BK';

                            $pdf_licensor_link = $image_['rampage_name'];

                            if(in_array($image_['panel_code'], $arrayS) && $row_num ==0){
                                unset($sides_in_list[1]);
                            }

                            $status = ($image_['card_active'] == 1) ? 'Active' : 'Inactive';

                            if (!in_array($image->image_position, $positions_in_list)) {
                                $positions_in_list[] = $image->image_position;
                            }

                            $row_num++;
                            $count_panels_in_list = 0;

                            foreach($sides_in_list as $side){

                                if(($image_['panel_code'] == "L" || $image_['panel_code'] == "R" || $image_['panel_code'] == "O") && $side == 'BK'){
                                    continue;
                                }

                                $panel_code = (count($panels_in_list) == 1) ? '' : $image_['panel_code'];
                                if (in_array($project['code'].'_'.$image_["topps_card_id"].$panel_code.'_'.$side, $image_c)) {
                                    continue;
                                }else{
                                    array_push($image_c, $project['code'].'_'.$image_["topps_card_id"].$panel_code.'_'.$side);
                                }

                                $card_name = $project['code'].'_'.$image_["topps_card_id"].$panel_code.'_'.$side;
                                if($card == $card_name){
                                    continue;
                                }

                                $card = $card_name;

                                if($image_['dnc'] != ''){ continue;}

                                $team = str_replace('"', '', $image_['team']);
                                $full_name = str_replace(array('"', "'"), '', $image_['full_name']);

                                $jpg_title = '';
                                if($panel_code == "L" || $panel_code == "R" || $panel_code == "O"){
                                    $jpg_title = "{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}";
                                }else{
                                    $jpg_title = "{$project['code']}_{$image_["topps_card_id"]}_{$side}";
                                }


                                $file_pdf = "\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}\\{$project['code']}_Licensors\\{$pdf_licensor_link}\\lic_1\\{$jpg_title}.pdf.pdf";
                                $rute_pdf = "\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}\\{$project['code']}_Licensors\\{$pdf_licensor_link}\\lic_1\\";
                                $file_pdf_new = "\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}\\{$project['code']}_Licensors\\{$jpg_title}.pdf";
                                $rute_pdf_new = "\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}\\{$project['code']}_Licensors\\";
                                $ran = '?' . rand(1,1000);


                                if(isset($image_['num_images_back']) && $image_['num_images_back'] == 0 && $side == 'BK'){

                                    if(!($image_['panel_code'] == "L" || $image_['panel_code'] == "R" || $image_['panel_code'] == "O")){
                                        $show_BK = 'd-none';
                                    }
                                }
                                else{
                                    $show_BK = '';
                                }

                                $subsets_name = (isset($image_['subsets_name'])) ? $image_['subsets_name'] : $subset["name"];
                                $componente_name = (isset($image_['componente_name'])) ? $image_['componente_name'] : $component['name'];

                                $cps_status = CardImagesNoZ::aprove_Status($project['code'], $image_["topps_card_id"], $image_['panel_code']);

                                $gside = '';
                                if(isset($_GET['side']) && $_GET['side'] != $side){
                                    $gside = 'display: none';
                                }


                                $unc =  "\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}\\{$project['code']}_Licensors\\{$jpg_title}.jpeg";
                                echo "<div class='col-sm-12 col-md-4 col-lg-2 div-licensor {$show_BK}' data-panel='{$panel_code}'  data-side='{$side}' data-position='image->image_position'  data-toppscardid='{$image_["topps_card_id"]}'  data-status='{$status}' style='{$gside}'>
                                    <div class='themed-container div-{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}'>
                                        <input type='hidden' class='show-image' data-img='{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}'  data-img-alt='{$project['code']}_{$image_["topps_card_id"]}{$image_['panel_code']}_{$side}'  data-img-old='{$project['code']}_{$image_["topps_card_id"]}_{$side}'  value='\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}\\{$project['code']}_Licensors\\{$jpg_title}.jpeg' data-old-img='\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}\\{$project['code']}_Forms\\images\\{$jpg_title}.jpg'  data-pdf='{$file_pdf}' data-rute='{$rute_pdf}'  data-pdf-new='{$file_pdf_new}' data-rute-new='{$rute_pdf_new}' data-dir='\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}\\{$project['code']}_Licensors\\'/>
                                        <div class='' style='text-align: initial;'>
                                            <label>
                                                <input type='checkbox' id='lic_{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}' class='checkbox-case' data-pdf='{$file_pdf_new}' data-component='{$componente_name}' data-card='{$image_['topps_card_id']}' data-image_name='{$image->image_name}'  data-name='{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}'  data-status='{$cps_status}' data-pu='{$image->pu_image}' data-position='{$image_['image_position']}'  data-panel='{$image_['panel_code']}' /> 
                                                <span class='image_name'>{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}</span>
                                            </label>
                                        </div>
                                        <div class='zoom' id='img-{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}' style='text-align: center; height: 250px; '>
                                            <img id='{$project['code']}_{$image_["topps_card_id"]}{$panel_code}_{$side}' style='width:140px; margin-top: 8px;' src='../images/loading-icon.png' class='rotate'/>
                                        </div>
                                        <div class='' style='display: flex; justify-content: center;'>
                                            <a class='btn btn-outline-light btn-disabled btn-pdf' target='_blank' href='/Dashboard/getNetworkFile.php?unc={$file_pdf_new}'><i class='fa fa-download' download></i> PDF</a>
                                            <a class='btn btn-outline-light btn-disabled btn-jpg' target='_blank' href='/Dashboard/getNetworkFile.php?unc={$unc}'><i class='fa fa-download' download></i> JPG</a>
                                            <button type='button' class='btn btn-outline-light btn-info' placeholder='{$jpg_title}' data-tooltip='{$jpg_title}' data-tooltip-more='<p>Project: {$project['code']} </p><p>Component: {$componente_name}</p><p>Subset: {$subsets_name}</p><p>Card Number: {$image_['card_number']}</p><p>{$team}</p><p>{$full_name}</p>' data-tooltip-stickto='top' data-tooltip-maxwidth='200' data-tooltip-animate-function='foldin' data-tooltip-color='smoke'> <i class='fa fa-info'></i></button>
                                        </div>
                                    </div>
                                </div>";

                            }
                        }

                        $positions_json = ($positions_in_list != '') ? json_encode($positions_in_list) : '';
                        ?>
                    </div>
                <?php } ?>
            </div>

            <div id="images_num_wrap"></div>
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

        var page_name_title = 'Licensor';
        var panels_in_list = <?php echo json_encode($panels_in_list); ?>;
        var sides_in_list = <?php echo json_encode($sides_in_list); ?>;
        var status_in_list = <?php echo json_encode($status_in_list); ?>;

        var $main_table = $('#main_table');
        var $image_filters = $('#image_filters');
        var $images_wrap = $('.img-licensor');
        var $images_num_wrap = $('#images_num_wrap');
        var $images_rows = $images_wrap.find('.div-licensor');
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

                var panel = $image_row.attr('data-panel');
                var side = $image_row.attr('data-side');
                var position = $image_row.attr('data-position');
                var method = $image_row.attr('data-method');
                var status = $image_row.attr('data-status');



                if(panel == ''){
                    if (!filter_statuses['pil_' + side]  || !filter_statuses['st_' + status]) {
                        $image_row.find( "td" ).find("input").prop("checked", false);
                        $image_row.find( "div" ).find(".checkbox-case").prop("disabled", true);
                        $image_row.hide();
                    }else{
                        if($image_row.find( "div" ).find(".checkbox-case").attr('data-disable') != 1){
                            $image_row.find( "td" ).find("input").prop("checked", true);
                            $image_row.find( "div" ).find(".checkbox-case").prop("disabled", false);
                        }
                    }
                }else{
                    if (!filter_statuses['pilp_' + panel] || !filter_statuses['pil_' + side] || !filter_statuses['st_' + status] /*|| !filter_statuses['pilpo_' + position]*/) {
                        $image_row.find( "td" ).find("input").prop("checked", false);
                        $image_row.find( "div" ).find(".checkbox-case").prop("disabled", true);
                        $image_row.hide();
                    }else{
                        if($image_row.find( "div" ).find(".checkbox-case").attr('data-disable') != 1){
                            $image_row.find( "td" ).find("input").prop("checked", true);
                            $image_row.find( "div" ).find(".checkbox-case").prop("disabled", false);
                        }
                    }
                }
            });

            $main_table.trigger('update');
            update_num_images();
        };

        $(document).ready(function () {
            <?php if($load_images) { ?>
            var $panel_filter_wrap = $('<div><label class="main_label">Panels</label></div>');
            var $side_filter_wrap = $('<div><label class="main_label">Sides</label></div>');
            var $status_filter_wrap = $('<div><label class="main_label">Status</label></div>');
            var disabled = 'disabled';
            if(panels_in_list.length > 1){
                var disabled = '';
            }


            $.each(panels_in_list, function () {

                $panel_filter_wrap.append('<span><label for="pilp_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pilp_' + this + '" value="' + this + '" '+disabled+'/></span>');
            });


            $.each(sides_in_list, function () {
                <?php if(isset($_GET['side'])) { ?>
                $side_filter_wrap.append('<span><label for="pil_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" id="pil_' + this + '" value="' + this + '"/></span>');
                <?php }else{ ?>
                $side_filter_wrap.append('<span><label for="pil_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="pil_' + this + '" value="' + this + '"/></span>');
                <?php } ?>
            });

            $.each(status_in_list, function () {
                <?php if(isset($_GET['status'])) { ?>
                $status_filter_wrap.append('<span><label for="st_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" id="st_' + this + '" value="' + this + '"/></span>');
                <?php }else{ ?>
                $status_filter_wrap.append('<span><label for="st_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="st_' + this + '" value="' + this + '"/></span>');
                <?php } ?>
            });


            $image_filters.append($panel_filter_wrap).append($side_filter_wrap).append($status_filter_wrap);

            $('.image_filter_input, #card_id_filter, #tpia_pu_status_filter').change(updateRows);

            <?php } ?>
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

            <?php if(isset($_GET['side'])) { ?>
            var side = '<?php echo $_GET['side'] ?>' ;
            $("#pil_"+side).prop("checked", true);
            <?php } ?>

            <?php if(isset($_GET['status'])) { ?>
            var status = '<?php echo $_GET['status'] ?>' ;
            $("#st_"+status).prop("checked", true);
            <?php } ?>

        });


        function update_num_images() {
            var total_images = $images_rows.length;
            var showing_images = $images_rows.not(':hidden').length;

            $images_num_wrap.text('Showing ' + showing_images + ' of ' + total_images + ' images.');
        }


        $('#component_select').change(function () {
            $('.img-licensor').empty();
            $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');

            $.each(show_img, function (i, item) {
                item.abort();
            });
            if($('#component_select').val() != 0){
                window.location = "Licensor.php?project_id=" + $('#project_licensor_select option:selected').val()+"&subset_id=" + $('#component_select').val();
            }

        });

        $(document).ready(function() {



            update_num_images();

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
                $(".checkbox-case").prop("checked", false);
                $("#selectall").prop("checked", false);

                var select = $(this).val();
                $('tr').each(function () {

                    if($(this).data( "status" ) == select){
                        $(this).find('.checkbox-case').prop("checked", true);
                    }
                });
            });

            var img_exist = 0;

            $(".show-image").each(function(){
                var path = $(this).val();
                var path_old = $(this).data('old-img');
                var path_pdf = $(this).data('pdf');
                var rute_pdf = $(this).data('rute');
                var path_pdf_new = $(this).data('pdf-new');
                var rute_pdf_new = $(this).data('rute-new');
                var img_alt = $(this).data('img-alt');
                var img_old = $(this).data('img-old');
                var dir = $(this).data('dir');

                var id = $(this).data('img');

                count_img++;
                if(count_img == 10){
                    count_img = 0;
                    waitTime = waitTime+6000;
                }

                setTimeout(showImages, waitTime, id, path,path_old, path_pdf, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, dir, img_old);


            });



            // CheCk with the code ID JPEG
            function showImages(id, path,path_old, path_pdf, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, dir, img_old){
                let x = Math.floor((Math.random() * 1000) + 1);
                var img = $('#'+id).attr("src", "/Dashboard/getNetworkFile.php?unc="+path);

                $('#'+id).removeClass('rotate');

                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("file:'+rute_pdf+id+'.pdf.pdf")');

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        showImages2(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, dir, img_old);
                    })
                );

                $('#'+id).parent().parent().parent().removeClass('d-none');
            }

            // CheCk with the code A JPEG
            function showImages2(id, path,path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, dir, img_old){
                path = dir+img_alt;
                var img = $('#'+id).attr("src", "/Dashboard/getNetworkFile.php?unc="+path+".jpeg");
                $('#'+id).removeClass('rotate');
                $('.div-'+id+' .btn-pdf').attr('href', "/Dashboard/getNetworkFile.php?unc="+path+".pdf");
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("/Dashboard/getNetworkFile.php?unc="'+path+'".pdf")');
                $('.div-'+id+' .btn-jpg').attr('href', "/Dashboard/getNetworkFile.php?unc="+path+".jpeg");

                $('#lic_'+id).attr('data-pdf', path+".pdf");


                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        showImagesAlt(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old);
                        // checkPdfAlternative3(id, img_alt, x, rute_pdf);
                    })
                );

                $('#'+id).parent().parent().parent().removeClass('d-none');
            }


            //Check IMG CheCk with the clear JPEG
            function showImagesAlt(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old){
                path = path.replace(img_alt, id);

                var url = path.replace('jpeg', '');
                //  var img = $('#'+id).attr("src", '//images.weserv.nl/?url='+path+'?'+x);

                var img = $('#'+id).attr("src", "/Dashboard/getNetworkFile.php?unc="+path);
                $('#'+id).removeClass('rotate');
                var project = $('#project_licensor_select option:selected').text();
                $('.div-'+id+' .btn-pdf').attr('href', "/Dashboard/getNetworkFile.php?unc="+url+".pdf");
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("/Dashboard/getNetworkFile.php?unc="'+url+'".pdf")');
                $('.div-'+id+' .btn-jpg').attr('href', "/Dashboard/getNetworkFile.php?unc="+path);

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        showImagesTitle(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old);
                        // checkPdfAlternative3(id, img_alt, x, rute_pdf);
                    })
                );
            }


            //Check the image when it has the letter in the title
            function showImagesTitle(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old){

                var project = $('#project_licensor_select option:selected').text();
                path = '\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'\\'+project+'_Licensors\\'+img_alt+'.jpeg';
                path_pdf = '\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'\\'+project+'_Licensors\\'+img_alt+'.pdf';


                var img = $('#'+id).attr("src", "/Dashboard/getNetworkFile.php?unc="+path);
                $('#'+id).removeClass('rotate');
                var project = $('#project_licensor_select option:selected').text();
                $('.div-'+id+' .btn-pdf').attr('href', "/Dashboard/getNetworkFile.php?unc="+path_pdf);
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("/Dashboard/getNetworkFile.php?unc="'+path+')');
                $('.div-'+id+' .btn-jpg').attr('href', "/Dashboard/getNetworkFile.php?unc="+path);



                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        showImagesOld(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old);
                    })
                );
            }

            //Check IMG CheCk with the code A OLd JPG
            function showImagesOld(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old){

                var project = $('#project_licensor_select option:selected').text();
                path = '\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'\\'+project+'_Forms\\images\\'+img_old+'.jpg';

                //  var img = $('#'+id).attr("src", '//images.weserv.nl/?url='+path+'?'+x);
                //  var img = $('#'+id).attr("src", path);
                //  $('#'+id).removeClass('rotate');


                var img = $('#'+id).attr("src", "/Dashboard/getNetworkFile.php?unc="+path);
                $('#'+id).removeClass('rotate');
                var project = $('#project_licensor_select option:selected').text();
                $('.div-'+id+' .btn-pdf').attr('href', "/Dashboard/getNetworkFile.php?unc="+rute_pdf+img_old+".pdf.pdf");
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("/Dashboard/getNetworkFile.php?unc="'+rute_pdf+img_old+'.pdf.pdf)');
                $('.div-'+id+' .btn-jpg').attr('href', "/Dashboard/getNetworkFile.php?unc="+path);



                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        showImagesOldJPGFormat(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old);
                    })
                );
            }

            //Check IMG CheCk with the code A OLd JPG Whit the other FORMAT
            function showImagesOldJPGFormat(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old){

                var project = $('#project_licensor_select option:selected').text();
                path = '\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'\\'+project+'_Forms\\images\\'+img_alt+'.jpg';



                var img = $('#'+id).attr("src", "/Dashboard/getNetworkFile.php?unc="+path);
                $('#'+id).removeClass('rotate');
                var project = $('#project_licensor_select option:selected').text();
                $('.div-'+id+' .btn-pdf').attr('href', "/Dashboard/getNetworkFile.php?unc="+rute_pdf+img_alt+".pdf.pdf");
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("/Dashboard/getNetworkFile.php?unc="'+rute_pdf+img_alt+'.pdf.pdf)');
                $('.div-'+id+' .btn-jpg').attr('href', "/Dashboard/getNetworkFile.php?unc="+rute_pdf+img_old+'.pdf.pdf');

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        showImagesOldJPG(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old);
                    })
                );
            }


            //Check IMG CheCk clear OLd JPEG
            function showImagesOldJPG(id, path, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt, img_old){
                path = path.replace(img_alt, id);
                path = path.replace('jpeg', 'jpg');

                var img = $('#'+id).attr("src", '//images.weserv.nl/?url='+path+'?'+x);
                var img = $('#'+id).attr("src", path);

                $('#'+id).removeClass('rotate');
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("'+rute_pdf+id+'.pdf.pdf")');
                var project = $('#project_licensor_select option:selected').text();
                $('.div-'+id+' .btn-jpg').attr('onclick', 'window.open("\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'\\'+project+'_Forms\\images\\'+id+'.jpg")');
                $('#lic_'+id).data("pdf", rute_pdf+id+'.pdf.pdf');

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        checkImg(id, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt);
                    })
                );
            }


            //Check IMG
            function checkImg(id, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt){
                // $('#'+id).attr("src", '//images.weserv.nl/?url='+path_old+'?'+x);
                $('#'+id).attr("src", path_old);

                $('#lic_'+id).data("pdf", rute_pdf+id+'.pdf.pdf');
                var project = $('#project_licensor_select option:selected').text();
                $('.div-'+id+' .btn-jpg').attr('onclick', 'window.open("\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'\\'+project+'_Forms\\images\\'+img_alt+'.jpg")');
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("'+rute_pdf+img_alt+'.pdf.pdf")');
                $('#lic_'+id).data("pdf", rute_pdf+img_alt+'.pdf.pdf');
                $('#'+id).data('pdf', rute_pdf+img_alt+'.pdf.pdf');

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {

                        $('#'+id).parent().parent().css("border-color", "red");
                        checkImgAlt(id, x, rute_pdf, rute_pdf_new, img_alt);
                    })
                );
            }

            //Check IMG JPG
            function checkImgAlt(id, path_old, path_pdf, x, rute_pdf, path_pdf_new, rute_pdf_new, img_alt){
                // $('#'+id).attr("src", '//images.weserv.nl/?url='+path_old+'?'+x);
                $('#'+id).attr("src", path_old);
                $('#lic_'+id).data("pdf", rute_pdf+id+'.pdf.pdf');
                var project = $('#project_licensor_select option:selected').text();
                $('.div-'+id+' .btn-jpg').attr('onclick', 'window.open("\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'\\'+project+'_Forms\\images\\'+id+'.jpg")');
                // rute_pdf = rute_pdf.replace('Licensors','LicensorsB');
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("'+rute_pdf+id+'.pdf.pdf")');
                $('#'+id).data('pdf', rute_pdf+id+'.pdf.pdf');

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        $('.div-'+id+' .btn-jpg').attr('disabled','disabled');
                        checkPdf(id, path_old, path_pdf, x, rute_pdf, path_pdf_new,  rute_pdf_new, img_alt);
                    })
                );
            }

            function fileExists(path) {
                try {
                    return fs.statSync(path).isFile();
                } catch (e) {
                    return false;
                }
            }
            //Check 1 PDF
            function checkPdf(id, x, rute_pdf, rute_pdf_new, img_alt){
                // $('#'+id).attr("src", '//images.weserv.nl/?url='+rute_pdf_new+id+'.pdf'+'?'+x);
                $('#'+id).attr("src", rute_pdf_new+id+'.pdf');
                $('#lic_'+id).data("pdf", rute_pdf_new+id+'.pdf');
                var project = $('#project_licensor_select option:selected').text();
                // $('.div-'+id+' .btn-jpg').attr('onclick', 'window.open("\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'/'+project+'_Licensors/'+id+'.jpeg")');
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("'+rute_pdf_new+id+'.pdf")');
                $('.div-'+id+' .btn-jpg').attr('disabled','disabled');
                $('#'+id).data('pdf', rute_pdf_new+id+'.pdf');

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        //var result=id.split('_');
                        // checkPdfAlternative(id/*, result[0]+'_'+result[1]+'A_'+result[2]*/, x, rute_pdf, img_alt);
                        checkPdfAlternative3(id, img_alt/*result[0]+'_'+result[1]+'A_'+result[2]*/, x, rute_pdf);

                    })
                );
            }


            //Check 2 PDF
            function checkPdfAlternative(id, x, rute_pdf, img_alt){

                // $('#'+id).attr("src", '//images.weserv.nl/?url='+rute_pdf+id+'.pdf.pdf'+'?'+x);
                $('#'+id).attr("src", rute_pdf+id+'.pdf.pdf');
                $('#lic_'+id).data("pdf", rute_pdf+id+'.pdf.pdf');
                var project = $('#project_licensor_select option:selected').text();
                // $('.div-'+id+' .btn-jpg').attr('onclick', 'window.open("\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'/'+project+'_Forms/images/'+id+'.jpg")');
                rute_pdf = rute_pdf.replace('LicensorsB','Licensors');
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("'+rute_pdf+img_alt+'.pdf.pdf")');
                $('#'+id).data('pdf', rute_pdf+img_alt+'.pdf.pdf');

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {
                        // var result=id.split('_');
                        checkPdfAlternative3(id, img_alt/*result[0]+'_'+result[1]+'A_'+result[2]*/, x, rute_pdf);
                    })
                );
            }


            //Check 3 PDF
            function checkPdfAlternative3(id, alternative, x, rute_pdf){

                // $('#'+id).attr("src", '//images.weserv.nl/?url='+rute_pdf+alternative+'.pdf.pdf'+'?'+x);
                $('#'+id).attr("src", rute_pdf+alternative+'.pdf.pdf');
                $('#lic_'+id).data("pdf", rute_pdf+alternative+'.pdf.pdf');
                var project = $('#project_licensor_select option:selected').text();
                // $('.div-'+id+' .btn-jpg').attr('onclick', 'window.open("\\\\192.168.14.202\\main\\t\\topps\\cards\\'+project+'/'+project+'_Forms/images/'+alternative+'.jpg")');  // window.open("\\\\192.168.14.202\\main\\t\\topps\\cards\\23FSBB/23FSBB_Forms/images/23FSBB_4588_BK.jpg");  onclick='window.open(\"\\\\192.168.14.202\\main\\t\\topps\\cards\\{$project['code']}/{$project['code']}_Forms/images/{$jpg_title}.jpg\");
                $('.div-'+id+' .btn-pdf').attr('onclick', 'window.open("'+rute_pdf+alternative+'.pdf.pdf")');
                $('#'+id).data('pdf', rute_pdf+id+'.pdf.pdf');

                const imgs=Array.from($('#'+id));
                imgs.forEach(i => i.addEventListener('error',event => {

                        $('#'+id).parent().parent().css("border-color", "red");
                        $('.div-'+id+' .btn-pdf').addClass('a-disabled');
                        $('.div-'+id+' .btn-jpg').addClass('a-disabled');
                        // $('.div-'+id+' .btn-pdf').attr('disabled','disabled');
                        // $('.div-'+id+' .btn-jpg').attr('disabled','disabled');

                        $('#lic_'+id).prop("checked", false);
                        $('#lic_'+id).attr('disabled','disabled');
                        $('#lic_'+id).attr({"data-disable":"1" });
                        $('#'+id).attr("src", '../css/images/pdf_not_available.png');

                    })
                );
            }

            // stitchLicensor

            $('#stitchLicensor').click(function () {
                $.confirm({
                    title: 'Confirm Stitch Licensor PDF with Select',
                    content: 'The merge will only be performed if the PDF exists.',
                    type: 'succes',
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Stitch Licensor PDF',
                            btnClass: 'btn-red',
                            action: function(){
                                $("body").addClass("opacity-3");
                                $("body").addClass("opacity-3");
                                $(".loader").removeClass("dnone");

                                var image_checked = [];
                                $('.checkbox-case:checked').each(function(){

                                    if($(this).is(':disabled') != true){
                                        // console.log($(this).data( "pdf" ));
                                        image_checked.push($(this).data( "pdf" ));
                                    }
                                });

                                console.log(image_checked);

                                var project = $('#project_licensor_select option:selected').text();
                                var subset = $('#component_select option:selected').text().replace(/ /g, '_');
                                var filename = project+'_'+subset;
                                // console.log(project_select);
                                if(image_checked.length > 0) {
                                    $.ajax({
                                        type: "POST",
                                        async: true,
                                        url: "_actionLicensorPDF.php",
                                        data: "function=merge&targets="+image_checked+"&project="+project+"&subset="+subset,
                                        dataType: "text",
                                        success: function(msg) {
                                            // console.log(msg);
                                            $('.alert-message').removeClass('d-none');
                                            if(msg == ''){
                                                $('.alert-message').html('<center><font color="#FF0000"><big><strong>The Licensors were stitched.</strong></big></font></center>');
                                            }else{
                                                $('.alert-message').html('<div class="alert alert-warning" role="alert">'+msg+'</div>'  );
                                            }

                                            let a = document.createElement('a');
                                            a.href = "file_merge/"+filename+".pdf";
                                            a.download = filename+".pdf";
                                            document.body.appendChild(a);
                                            a.click();
                                            document.body.removeChild(a);
                                            window.URL.revokeObjectURL(a.href);
                                            swal.close();

                                            $("body").removeClass("opacity-3");
                                            $("body").removeClass("opacity-3");
                                            $(".loader").addClass("dnone");
                                        }
                                    });
                                }else{

                                    $("body").removeClass("opacity-3");
                                    $("body").removeClass("opacity-3");
                                    $(".loader").addClass("dnone");

                                    $('.alert-message').removeClass('d-none');
                                    $('.alert-message').html('<center><font color="#FF0000"><big><strong>You must select at least one Licensor.</strong></big></font></center>');
                                }

                            }
                        },
                    }
                });
            });

            $('#downloadLicensor').click(function () {
                $.confirm({
                    title: 'Confirm Download Licensor Report for Selected',
                    // content: 'The merge will only be performed if the PDF exists.',
                    type: 'succes',
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Download Report',
                            btnClass: 'btn-red',
                            action: function(){
                                $("body").addClass("opacity-3");
                                $("body").addClass("opacity-3");
                                $(".loader").removeClass("dnone");

                                var m =1;

                                var project = $('#project_licensor_select option:selected').text();
                                var subset = $('#component_select option:selected').text().replace(/ /g, '_');
                                var filename = project+'_'+subset;


                                var csvFileData = [];
                                var fileData = [];
                                csvFileData[0] = ['Project Code','Project Name','Subset Name','Card ID','Approval Status','Image #','Pickup Source','Uniform Change',''];


                                var image_checked = [];
                                var cards = [];
                                var positions_in_list = [];
                                <?php if($positions_json != ''){ ?>
                                positions_in_list = <?php echo $positions_json; ?>;
                                <?php } ?>
                                $('.checkbox-case:checked').each(function(){
                                    if($(this).is(':disabled') != true){

                                        var card = $(this).data( "card" );
                                        var component = $(this).data( "component" );
                                        var status = $(this).data( "status" );
                                        var panel = $(this).data( "panel" );
                                        var position = $(this).data( "position" );
                                        var pu = $(this).data( "pu" );

                                        $.each(positions_in_list,function(indice,valor) {
                                            var found = image_checked.includes(project+"_"+card+panel+"F"+valor);

                                            if(found === false){
                                                image_checked[m] = project+"_"+card+panel+"F"+valor;
                                                cards[m] = card;
                                                csvFileData[m] = [ project, component, subset, card, status, valor, pu,'No', project+"_"+card+panel+"F"+valor];
                                                m++;
                                            }
                                        });
                                    }
                                });


                                var unique = image_checked.filter((x, j) => image_checked.indexOf(x) === j);
                                csvFileData = csvFileData.filter((x, j) => csvFileData.indexOf(x) === j);

                                if(image_checked.length > 0) {

                                    $.ajax({
                                        type: "POST",
                                        async: true,
                                        url: "_getVersionHistory.php",
                                        data: "images="+unique,
                                        dataType: "text",
                                        success: function(data) {
                                            var obj = JSON.parse(data);
                                            var uc = obj.images;

                                            download(csvFileData, uc, project+' '+ subset+' Licensor Report');

                                        }
                                    });

                                }else{

                                    $("body").removeClass("opacity-3");
                                    $("body").removeClass("opacity-3");
                                    $(".loader").addClass("dnone");

                                    $('.alert-message').removeClass('d-none');
                                    $('.alert-message').html('<center><font color="#FF0000"><big><strong>You must select at least one Licensor.</strong></big></font></center>');
                                }

                            }
                        },
                    }
                });
            });


            function download(csvFileData, uc,  title){
                var csv = '';
                var rowfirst = '';

                csvFileData.forEach(function(row) {

                    if(uc[row[8]]){
                        if(uc[row[8]].uc){
                            row[7] = 'Yes';
                        }
                        if(uc[row[8]].pu){
                            row[6] = uc[row[8]].pu;
                        }
                    }
                    row[8] = '';
                    if(rowfirst != row.join(',')){
                        csv += row.join(',');
                        csv += "\n";
                        rowfirst = row;
                    }
                });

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

            $.ajax({
                type: "POST",
                url: "../includes/projectPickerSelects.php",
                data: "existBoardbyProject=" + $('#project_licensor_select').val(),
                dataType: "text",
                cache: true,
                success: function (r) {
                    if(r > 0){
                        $('#select_subset_board').removeClass('d-none');
                        $('#component_select_label_wrap').text('Board');
                    }else{
                        $('#select_subset_board').addClass('d-none');
                        $('#component_select_label_wrap').text('Subset');
                    }

                    if(load_by_board == 0){
                        $('#component_select_label_wrap').text('Subset');
                    }

                }
            });

        });



        $('#project_licensor_select').change(function () {
            var id = $(this).val();
            if (id == 0) {
                return;
            }

            _subset_board_id = '';
            $('#component_select').empty();
            $('.img-licensor').empty();


        });

        $('#select_subset_board').click(function () {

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

            var path = location.href;
            var url = path.split('&');
            window.history.replaceState(null, null, url[0]);

        });
    </script>

    <script src="../script/project_licensor_selects.js"></script>
    <script src="../script/html5tooltips.js"></script>
<?php include('../includes/footer.php'); ?>