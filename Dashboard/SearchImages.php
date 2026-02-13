<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.ImagePlates.php');
require_once('../includes/class.CardImages.php');
require_once('../includes/class.ProjectMilestones.php');
require_once('class.CardImagesNoZ.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$cardImagesTable = new CardImages();
$projectMilestonesClass = new ProjectMilestones();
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
$subset_id = "";
if (isset($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
}

$projects = $projectsTable->fetchActive('code ASC');

$json = file_get_contents('../public_access/assign_assistant_active.json');
// Decode Json into an array
$json = json_decode($json,true);
if (isset($_GET['image'])) {
    $search_image_name = $_GET['image'];
    // $image_list = explode(" ", $search_image_name); 
    $image_list = str_replace(" ","|" , $search_image_name); 
    if(isset($_GET['project_id'])){ 
        $project = $projectsTable->fetchById($project_id);
        $components = $componentsTable->fetchByProject($project_id, 'name ASC');
        // var_dump($project);die;
        $images_s= getImage($image_list, $project["code"]);
    }else{
        $images_s = getImage($image_list, '');
    }

}elseif(isset($_GET['subset_id']) && isset($_GET['project_id'])) {
    $project = $projectsTable->fetchById($project_id);
    $components = $componentsTable->fetchByProject($project_id, 'name ASC');
    $subset_board_id = $subset_id; 

    if (strpos($subset_id, 'board_') === false) {         

        $sub_aux = str_replace('subset_', '', $subset_id);   
        $subset = $subsetsTable->fetchById(intval($sub_aux));
        $images = CardImagesNoZ::getImageLicensorDisplay(intval($sub_aux));

    } else {

        $sub_aux = str_replace('board_', '', $subset_id);
        $images = CardImagesNoZ::getImageLicensorByBoard($project_id, $sub_aux);  
        $load_by_board = 1;
    }
}   

// var_dump($image_list);die;

$status_in_list = array(
    0 => "Active",
    1 => "Inactive",
);   
$rr_in_list = array(
    0 => "YES",
    1 => "NO",
);       


function getImage($img, $project){    
    
    // Performing SQL query
    $list = array();
    $query = "SELECT ci.*, ca.active AS card_active FROM card_images ci
                LEFT JOIN card_panels cp ON cp.id = ci.card_panel_id
                LEFT JOIN cards ca ON cp.card_id = ca.id 
                WHERE ci.image_name LIKE '".$project."%' AND ci.image_name REGEXP '".$img."' 
                 
    ";//ORDER BY name
    $lists = mysql_query($query) or die('Query failed: ' . mysql_error());
    while ($line = mysql_fetch_array($lists, MYSQL_ASSOC)) {
        array_push($list, $line);
    }
    return $list;
}

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Checkout Image</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css" integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/page_full_width_flow.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css"
              media="screen"/>
        <link rel="stylesheet" type="text/css" media="all" href="../script/tablesorter-2.17.3/css/theme.default.css"/>
        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css" integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf" crossorigin="anonymous">
        
  <!-- <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
  <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script> -->
  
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
            .pu_wrapper .thumb-img{width: 300px; position: absolute;}            
            .pu_wrapper .thumb-img:nth-child(2n) {opacity: .4; }

            .searchIN{
                border: #ccc 1px solid;
                padding: 4px;
                margin-left: -4px;
                cursor: pointer;
                border-radius: 0px 4px 4px 0px;
                margin-top: -2px;
            }
            .searchIN img{
                padding-bottom: 1px;
            }
            .txt_red{color: red;}
            .txt_green{color: green;}
            .txt_orange{color: orange;}
            .pu_wrapper .txt_red, .pu_wrapper_r .txt_red, .pu_wrapper_r .annotation_chk{display: none;}
            .d-none{ display: none;}
            .row {
                display: -ms-flexbox;
                display: flex;
                -ms-flex-wrap: wrap;
                flex-wrap: wrap;
            }
            .col-xs-2{width: 18.3%;}
            #select_correct, #select_incorrect, #select_partial_proof{height: 17px;}
            .pu_wrapper_multiple ol{list-style-type: none;}
            #fancybox-wrap{width: 860px !important; height: 560px !important;}
            #fancybox-wrap .table td, .table th { padding: 1px; border: 0px;}
            .col-flex{display: flex; align-items: flex-start;}
            .col-flex div{margin: 20px;}   
            
            table tbody td {
                background-color: transparent;
                vertical-align: top;
            }
            .table-hover tbody tr:hover td, .table-hover tbody tr:hover th, .table-hover tbody .tr-active {
                background-color: #d6d8db;
            }
            /* Dropdown Button */
            /* .dropbtn {
            background-color: #3498DB;
            color: white;
            padding: 16px;
            font-size: 16px;
            border: none;
            cursor: pointer;
            }

            /* Dropdown button on hover & focus */
            /*.dropbtn:hover, .dropbtn:focus {
            background-color: #2980B9;
            } */

            /* The container <div> - needed to position the dropdown content */
            .dropdown {
            position: relative;
            display: inline-block;
            }

            /* Dropdown Content (Hidden by Default) */
            .dropdown-content {
                display: none;
                position: absolute;
                background-color: #f1f1f1;
                min-width: 160px;
                box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
                z-index: 1;
                right: 0px;
            }

            /* Links inside the dropdown */
            .dropdown-content a {
            color: black;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
            }

            /* Change color of dropdown links on hover */
            .dropdown-content a:hover {background-color: #ddd;}

            /* Show the dropdown menu (use JS to add this class to the .dropdown-content container when the user clicks on the dropdown button) */
            .show {display:block;}
        </style>
    </head>
    
 <div class="loader dnone"></div>   
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Search Images - Rex
                <?php include_once('_project_licensor_selects_display_helper.php'); ?>   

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
                | 
                <input type="text" class="input_search" placeholder="Search" value=""/>
                <a id="searchIN" class="btn btn-success searchIN" >
                    <img src='../images/magnify.gif' title='Search Image'/>
                </a>

                
                <div id="image_filters"></div>  
                <span id="right_top_menu"></span>             
            </h5>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
            <?php if ($email !="" || $subset_id !='' || count($images_s) > 0) { ?>
                <div class="row">
                    <div class="col-sm-9" style="margin: 10px; text-align: center;">
                        <a id="downloadSelect" class="btn btn-dark" style="margin-left: 20px;">
                            <img src='../images/download_xls.png' title='Download Selected' style='width: 20px; vertical-align: sub;'/>
                            Download for Selected
                        </a>
                        <a id="unlockSelect" class="btn btn-dark" style="margin-left: 20px;">
                            <img src='../images/lock.png' title='Unlock Selected' style='width: 20px; vertical-align: sub;'/>
                            Unlock
                        </a>
                        <a id="stagedSelect" class="btn btn-dark" style="margin-left: 20px;">
                            <img src='../images/accept.png' title='Staged Selected' style='width: 20px; vertical-align: sub;'/>
                            Staged
                        </a>
                        <a id="pipSelect" class="btn btn-dark" style="margin-left: 20px;">
                            <img src='../images/accept.png' title='PIP Selected' style='width: 20px; vertical-align: sub;'/>
                            PIP
                        </a>
                        <a id="puSelect" class="btn btn-dark" style="margin-left: 20px;">
                            <img src='../images/accept.png' title='PU Selected' style='width: 20px; vertical-align: sub;'/>
                            PU
                        </a>
                    </div>
                </div>
                <div class="row ">
                    <?php           
                    $list = array();
                    $img_list = array();
                    if($email != ""){                    
                        $list =  getListImageCIP($email);
                    }elseif($subset_id !=''){  
                        while ($images_ = mysql_fetch_assoc($images)) { 
                            $img_list[$images_["image_name"]] = $images_;
                            $img =  getListImageCIPbyName($images_["image_name"]);
                            if(!empty($img)){
                                array_push($list, $img[0]);
                            }                       
                        }
                    }elseif(count($images_s) > 0){   
                        foreach($images_s as $images_){
                            $img_list[$images_["image_name"]] = $images_;
                            $img =  getListImageCIPbyName($images_["image_name"]);
                            if(!empty($img)){
                                array_push($list, $img[0]);
                            }                       
                        }
                    }
                    // var_dump($list);
                    // var_dump($img_list);die;
                    if($email != "" || $subset_id !='' || count($images_s) > 0){    
                        
                        $count_img = count($list);
                        ?>
                        <div class="images_num_wrap"></div>
                        <table class="img-down">
                            <thead>
                                <tr>
                                    <th><input id="selectall" type="checkbox"/></th>
                                    <th>Record Name             <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Status                  <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Thumbnail</th>
                                    <th>Cropster</th>
                                    <th>Subset                  <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Board                   <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Preproduction Meeting   <i class="fa fa-sort" aria-hidden="true"></i></th>  
                                    <th>R1 Proof                <i class="fa fa-sort" aria-hidden="true"></i></th>                                   
                                    <th>Cropster Notes          <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Details Collector       <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Version History</th>
                                    <th>Checkout User           <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Last Modification Date  <i class="fa fa-sort" aria-hidden="true"></i></th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="images_wrap">
                        <?php
                    }
                    
                    if($list != ""){
                        // var_dump(getVersions("427276"));die;
                        foreach($list as $id){              
                            $image_ =  getSearchImageCIP($id);
                            $name = explode(".", $image_["recordName"]);
                            if(isset($img_list[$name[0]])){
                                $img = $img_list[$name[0]];
                            }else { 
                                $img = $cardImagesTable->getCardImagesByName($name[0]);
                            }

                            $cp_ID = $img["card_panel_id"];
    
                            if(isset($cp_ID)){
                                $p = "";
                                if(isset($project["code"])){
                                    $p = $project["code"];
                                }else{
                                    $pn = explode("_", $name[0]);
                                    $p = $pn[0];
                                }
                            }

                            if(isset($image_["id"])){                                          
                                $status = ($img['card_active'] == 1) ? "Active" : 'Inactive';
                                $pip = (trim($img['cropster_data']) == "") ? "0" : '1';
                                $rr = (strpos($image_["DetailsCollector"], "Ready for Retouch") === false ) ? "NO" : "YES";
                                echo "<tr class='tr-down tr-image tr_{$image_["id"]}' data-status='{$status}' data-rr='{$rr}' data-pip='{$pip}'>";
                                echo "  <td>";    
                                echo "      <input type='checkbox' id='img_{$image_["id"]}' data-img='{$image_["recordName"]}' class='checkbox-case'/> ";             
                                echo "  </td>";    
                                echo "  <td>";
                                echo $image_["recordName"];                        
                                echo "  </td>";    
                                echo "  <td>";
                                echo ($img['card_active'] == 1) ? "Active" : "Inactive";                        
                                echo "  </td>";      
                                echo "  <td class='thumbnail'>";
                                echo '  <img src="data:image/jpeg;base64,'.$image_["thumbnail"]["data"].'" name="dst" id="dst" alt="dst" class="thumb-img" />';                
                                echo "  </td>";      
                                echo "  <td class='cropsterImage'>";
                                echo '  <img src="data:image/jpeg;base64,'.$image_["cropsterImage"]["data"].'" name="dst" id="dst" alt="dst" class="thumb-img" />';    
                                echo "  </td>";      
                                echo "  <td>";
                                echo $image_["subsetName"];                    
                                echo "  </td>";     
                                echo "  <td>";
                                echo $image_["boardID"];                    
                                echo "  </td>";   
                                echo "  <td>";                                
                                $dateData = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('prepro_meet', $subset_id, ScheduleQuickDateFuncs::DATE_TYPE_ACTUAL_AND_ESTIMATED);
                                echo $dateData["estimated_date"];                        
                                echo "  </td>"; 
                                echo "  <td>"; 
                                $r1Estimate = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('r1_proofs',  $subset_id, ScheduleQuickDateFuncs::DATE_TYPE_ESTIMATED);  
                                echo $r1Estimate;              
                                echo "  </td>";   
                                echo "  <td>";
                                echo nl2br($image_["cropsterNotes"]);                    
                                echo "  </td>";  
                                echo "  <td>";
                                echo nl2br($image_["DetailsCollector"]);                 
                                echo "  </td>";  
                                echo "  <td id='showV-".$image_["id"]."'>";                                
                                $text = nl2br($image_["VersionHistory"]); 
                                $versions = explode( "\n", $text);
                                $i = count($versions);
                                $ver = "";

                                foreach($versions as $version){
                                    if(trim($version) == '') continue;
                                    $i--;
                                    $version = substr( trim($version), 0, -6);                                    
                                    echo $version.'<a href="https://dam.rex3.com/CIP/asset/download/_topps_production/'.$image_["id"].'?version='.$i.'" style="margin-left: 20px;" download="'.$image_["recordName"].'.psd" ><i class="fa fa-download " aria-hidden="true" alt="Undo Checkout"></i></a> <br>';
                                    $ver .= $version.'<a href="https://dam.rex3.com/CIP/asset/download/_topps_production/'.$image_["id"].'?version='.$i.'" style="margin-left: 20px;" download="'.$image_["recordName"].'.psd" ><i class="fa fa-download " aria-hidden="true" alt="Undo Checkout"></i></a> <br>';
                                } 
 
                                // echo " <div class='d-none' id='showV-".$image_["id"]."' >".$ver."</div>";
                                echo "  </td>";  
                                echo "  <td>";
                                echo $image_["checkoutUser"];                 
                                echo "  </td>";  
                                echo "  <td>";
                                $date_day = str_replace("/Date(", "",  $image_["itemModificationDate"]);
                                $date_day = str_replace(")", "",  $date_day);
                                echo date('Y-m-d H:i:s', $date_day/1000);                
                                echo "  </td>";  
                                echo "  <td>";
                                // echo '  <a href="https://dam.rex3.com/CIP/asset/download/_topps_production/'.$image_["id"].'/cumulus/cumulus@rexthr##" class="btn btn-dark" style="margin: 2px;" download="'.$image_["recordName"].'.psd" ><i class="fa fa-download " aria-hidden="true" alt="Download"></i> Download</a>';   
                                // echo '  <a href="https://dam.rex3.com/CIP/asset/undocheckout/_topps_production/'.$image_["id"].'/cumulus/cumulus@rexthr##" class="btn btn-dark" style="margin-left: 20px;" ><i class="fa fa-undo undoCheckOut" aria-hidden="true" alt="Undo Checkout"></i></a>';                     
                               
                                $image_name = "'".$image_["recordName"]."'";
                                $vers = "'".$image_["VersionHistory"]."'"; //json_encode($versions);
                                // echo '<button class="btn btn-dark"  onclick="showHistory('.$image_["id"].', '.$image_name.' )" style="margin: 2px;"><i class="fa fa-eye showVersion" aria-hidden="true" alt="Version History"></i> Show Version</button>'; //aaaaaaaaaaa
                                // if($pip == 1){
                                //     echo '<button class="btn btn-dark"  onclick="PIP('.$image_["id"].', '.$image_name.' )" style="margin: 2px;"><i class="fa fa-check doPIP" aria-hidden="true" alt="PIP"></i> PIP</button>'; //aaaaaaaaaaa
                                // }
                                // echo "<i class='fa fa-undo undoCheckOut' aria-hidden='true' alt='Undo Checkout'></i>";   
                                // echo '<button class="btn btn-dark"  onclick="imageHistory('.$image_["id"].', '.$image_name.' )" style="margin: 2px;"><i class="fa fa-search imageHistory" aria-hidden="true" alt="Image History"></i> Image History</button>'; //aaaaaaaaaaa
                                
                                echo '<div class="dropdown">';
                                echo '    <button onclick="dropdown('.$image_["id"].')" class="dropbtn btn btn-dark">Actions</button>';
                                echo '    <div id="dropdown_'.$image_["id"].'" class="dropdown-content">';
                                echo '        <a style="padding: .25rem 1.5rem;" class="dropdown-item" href="https://dam.rex3.com/CIP/asset/download/_topps_production/'.$image_["id"].'/cumulus/cumulus@rexthr##" download="'.$image_["recordName"].'.psd" ><i class="fa fa-download " aria-hidden="true" alt="Download"></i> Download</a>';   
                                echo '        <span class="dropdown-item" onclick="showHistory('.$image_["id"].', '.$image_name.' )" ><i class="fa fa-eye showVersion" aria-hidden="true" alt="Version History"></i> Show Version</span>'; 
                                if($pip == 1){
                                    echo '    <span class="dropdown-item" onclick="PIP('.$image_["id"].', '.$image_name.' )" ><i class="fa fa-check doPIP" aria-hidden="true" alt="PIP"></i> PIP</span>'; 
                                }
                                echo '        <span class="dropdown-item" onclick="imageHistory('.$image_["id"].', '.$image_name.' )" ><i class="fa fa-search imageHistory" aria-hidden="true" alt="Image History"></i> Image History</span>'; 
                                echo '    <span class="dropdown-item" onclick="PU('.$image_["id"].', '.$image_name.' )" ><i class="fa fa-check doPU" aria-hidden="true" alt="PU"></i> PU</span>'; 
                                // echo '        <a class="dropdown-item" href="#">Another action</a>';
                                // echo '        <a class="dropdown-item" href="#">Something else here</a>';
                                echo '    </div>';
                                echo '</div>';

                                
                                echo "  </td></tr>"; continue;
                            }

                        }
                    }
                        ?>
                            </tbody>
                        </table>
                        <?php
					
                    ?>
                </div>
            <?php } 
            
                function getListImageCIP($email) {

                    $q = 'https://dam.rex3.com/CIP/metadata/search/_topps_production?querystring=';
                    $qq = '"{AF4B2E6D-5F6A-11D2-8F20-0000C0E166DC}:Check out User" == "'.$email.'"';

                    // example: https://dam.rex3.com/CIP/metadata/search/_topps_production?querystring="{AF4B2E6D-5F6A-11D2-8F20-0000C0E166DC}:Check out User" == "aortega@rex3.com"

                    $res = quickPostCIP($q.urlencode($qq));
                    $result = json_decode($res, true);
                    return $result["ids"];

                }

                
                function getSearchImageCIP($ID) {
                    
                    $q = 'https://dam.rex3.com/CIP/metadata/getfieldvalues/_topps_production/topps_fields_prod/';
                    $qq = $ID;
                    $res = quickPostCIP($q.urlencode($qq));
                    $result = json_decode($res, true);

                    
                    // $q = 'https://dam.rex3.com/CIP/asset/undocheckout/_topps_production/';
                    // $qq = 31;//.'/1/cumulus/cumulus@rexthr##';
                    // $res = quickPostCIP($q.urlencode($qq));
                    // $result = json_decode($res, true);
                    // https://dam.rex3.com/CIP/asset/undocheckout/_topps_production/311907

                    // var_dump($ID);
                    // var_dump($result);die;
                    return $result;
                }

                
            
                function getListImageCIPbyName($record_name) {

                    $q = 'https://dam.rex3.com/CIP/metadata/search/_topps_production?querystring=';
                    $qq = '"{af4b2e00-5f6a-11d2-8f20-0000c0e166dc}:Record Name" contains "'.$record_name.'"';

                    // var_dump($qq);
                    // example: https://dam.rex3.com/CIP/metadata/search/_topps_production?querystring="{af4b2e00-5f6a-11d2-8f20-0000c0e166dc}:Record Name" == "25NBLC_2051AF1"

                    $res = quickPostCIP($q.urlencode($qq));
                    $result = json_decode($res, true);

                    // var_dump($result);die;
                    if(isset($result["ids"])){
                        return $result["ids"];
                    }else{                        
                        return array();
                    }
                        

                }
                


                function quickPostCIP($url, $fields = array()) {
                    $ch = curl_init($url);
                    curl_setopt($ch, CURLOPT_POST, 1);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
                    $server_output = curl_exec($ch);
                    curl_close($ch);
                    return $server_output;
                }
            ?>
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
    
		<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easingdrag.js"></script>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen"/>
        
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

            $.each(status_in_list, function () {
                <?php if(isset($_GET['status'])) { ?>  
                    $status_filter_wrap.append('<span><label for="st_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" id="st_' + this + '" value="' + this + '"/></span>');
                <?php }else{ ?>  
                    $status_filter_wrap.append('<span><label for="st_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="st_' + this + '" value="' + this + '"/></span>');
                <?php } ?> 
            });
            
            $.each(rr_in_list, function () {
                <?php if(isset($_GET['rr'])) { ?>  
                    $rr_filter_wrap.append('<span><label for="rr_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" id="rr_' + this + '" value="' + this + '"/></span>');
                <?php }else{ ?>  
                    $rr_filter_wrap.append('<span><label for="rr_' + this + '">' + this + '</label><input class="image_filter_input" type="checkbox" checked="checked" id="rr_' + this + '" value="' + this + '"/></span>');
                <?php } ?> 
            });


            $image_filters.append($status_filter_wrap).append($rr_filter_wrap);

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

            
            $('#searchIN').click(function () {
                    window.location = "SearchImages.php?project_id=" + $('#project_licensor_select option:selected').val()+"&image=" + $('.input_search').val();  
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
            var showing_images = $images_rows.not(':hidden').length;

            $images_num_wrap.text('Showing ' + showing_images + ' of ' + total_images + ' images.');
        }

            
        $('#component_select').change(function () {
                $('.img-down').empty();                 
                $('#project_info_holder').append('<img width="14" src="../images/spinner.gif"/>');

                $.each(show_img, function (i, item) {
                    item.abort();
                });
                if($('#component_select').val() != 0){
                    window.location = "SearchImages.php?project_id=" + $('#project_licensor_select option:selected').val()+"&subset_id=" + $('#component_select').val();
                }
            
        });

        
        $('#retouchers').change(function () {
                    window.location = "SearchImages.php?email=" + $('#retouchers option:selected').val();            
        });


        update_num_images();            
            
        $('#downloadSelect').click(function () {
                $.confirm({
                    title: 'Confirm Download Selected',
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
                                csv = 'Project Name,Record Name,Status,Subset Name,Board,R1 Proof,Cropster Notes,Details Collector,Last Modification Date\n';
                                var m =1;

                                
                                $('.checkbox-case:checked').each(function(pos, line){
                                    if($(this).is(':disabled') != true){

                                        var tr_id = $(this).attr("id").replace("img_", "tr_");
                                        var tr = $('.'+tr_id);
                                        

                                        $.each(tr.find('td'), function(index, item){
                                            var aux = '';
                                            if(index == 1){
                                                csvFileData[m] = [];
                                                aux = item.childNodes[0].nodeValue;
                                                aux = item.childNodes[0].nodeValue.split("_");
                                                csvFileData[m].push(aux[0]);
                                                csvFileData[m].push($.trim(item.childNodes[0].nodeValue));
                                                csv += aux[0]+","+$.trim(item.childNodes[0].nodeValue); 

                                            }else if(index == 2 || index == 5 || index == 6 || index == 7 || index == 8 || index == 9|| index == 12){// || index == 11 
                                                csvFileData[m].push($.trim(item.childNodes[0].nodeValue));
                                                csv += ","+$.trim(item.childNodes[0].nodeValue);  
                                            }
                                            
                                        });
                                        m++;                                        
                                        csv += "\n";  
                                    }
                                });

                                download(csvFileData, csv, 'Images Report');
                                $("body").removeClass("opacity-3"); 
                                $("body").removeClass("opacity-3");
                                $(".loader").addClass("dnone");   

                                     
                            }
                        }
                    }
                });
            });


            function download_img(down_img, i){
                console.log(down_img);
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

            
            function download(csvFileData, csv, title){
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

                        
        $('#unlockSelect').click(function () {
                $.confirm({
                    title: 'Confirm Unlock Selected',
                    // content: '',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Unlock Selected',
                            btnClass: 'btn-red',
                            action: function(){
                                $("body").addClass("opacity-3"); 
                                $("body").addClass("opacity-3");
                                $(".loader").removeClass("dnone");   

                                var image_checked = [];
                                $('.checkbox-case:checked').each(function(){
                                    image_checked.push('"'+$(this).attr("data-img")+'"');
                                });

                                swal({
                                        title: "Success!",
                                        text: "All Images Selected was Unlock.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });
                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionUnlockImages.php",
                                    data: "targets="+image_checked,
                                    dataType: "text",
                                    success: function(msg) {
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong> '+image_checked.length+' Images was Unlock</strong></big></font></center>');
                                        swal.close();   
                                        
                                        $("body").removeClass("opacity-3"); 
                                        $("body").removeClass("opacity-3");
                                        $(".loader").addClass("dnone");   
                                 
                                    }
                                });

                                     
                            }
                        }
                    }
                });
            });

        $('#stagedSelect').click(function () {
            $.confirm({
                title: 'Confirm Staged Selected',
                // content: '',
                type: 'succes',                
                typeAnimated: true,
                columnClass: 'small',
                buttons: {
                    cancel: function () {
                    },
                    addInQueue: {
                        text: 'Staged Selected',
                        btnClass: 'btn-red',
                        action: function(){
                            $("body").addClass("opacity-3"); 
                            $("body").addClass("opacity-3");
                            $(".loader").removeClass("dnone");   

                            var image_checked = [];
                            $('.checkbox-case:checked').each(function(){
                                var _id = $(this).attr("id").replace("img_", "");
                                image_checked.push([_id, $(this).attr("data-img")]);
                            });

                            swal({
                                    title: "Success!",
                                    text: "All Images Selected was Staged.",
                                    type: "success",
                                    timer: 3000,
                                    showConfirmButton: false
                                    }, function(){
                                        
                                });
                            $.ajax({
                                type: "POST",
                                async: true,
                                url: "_actionStagedImages.php",
                                data: { 'targets[]': image_checked },
                                dataType: "text",
                                success: function(msg) {
                                    $('.alert-message').removeClass('d-none');
                                    $('.alert-message').html('<center><font color="#FF0000"><big><strong> '+image_checked.length+' Images was Staged</strong></big></font></center>');
                                    swal.close();   
                                    
                                    $("body").removeClass("opacity-3"); 
                                    $("body").removeClass("opacity-3");
                                    $(".loader").addClass("dnone");   
                                }
                            });

                                    
                        }
                    }
                }
            });
        });
        $('#pipSelect').click(function () {
            $.confirm({
                title: 'Confirm PIP Selected',
                // content: '',
                type: 'succes',                
                typeAnimated: true,
                columnClass: 'small',
                buttons: {
                    cancel: function () {
                    },
                    addInQueue: {
                        text: 'PIP Selected',
                        btnClass: 'btn-red',
                        action: function(){
                            $("body").addClass("opacity-3"); 
                            $("body").addClass("opacity-3");
                            $(".loader").removeClass("dnone");   

                            var image_checked = [];
                            $('.checkbox-case:checked').each(function(){
                                var _id = $(this).attr("id").replace("img_", "");
                                var version = $('#showV-'+_id).html();
                                if(version.indexOf("RM:") > -1 || version.indexOf("PU:L0:") > -1){
                                    image_checked.push([_id, $(this).attr("data-img")]);
                                }
                            });

                            swal({
                                    title: "Success!",
                                    text: "All Images Selected was PIPed.",
                                    type: "success",
                                    timer: 3000,
                                    showConfirmButton: false
                                    }, function(){
                                        
                                });
                            PIP(image_checked, '');
                            
                            $('.alert-message').removeClass('d-none');
                            $('.alert-message').html('<center><font color="#FF0000"><big><strong> '+image_checked.length+' Images was Staged</strong></big></font></center>');
                            swal.close();   
                            
                            $("body").removeClass("opacity-3"); 
                            $("body").removeClass("opacity-3");
                            $(".loader").addClass("dnone");   

                                    
                        }
                    }
                }
            });
        });
            
        $('#puSelect').click(function () {
            $.confirm({
                title: 'Confirm PU Selected',
                // content: '',
                type: 'succes',                
                typeAnimated: true,
                columnClass: 'small',
                buttons: {
                    cancel: function () {
                    },
                    addInQueue: {
                        text: 'PU Selected',
                        btnClass: 'btn-red',
                        action: function(){
                            $("body").addClass("opacity-3"); 
                            $("body").addClass("opacity-3");
                            $(".loader").removeClass("dnone");   

                            var image_checked = [];
                            $('.checkbox-case:checked').each(function(){
                                var _id = $(this).attr("id").replace("img_", "");
                                var version = $('#showV-'+_id).html();
                                if(version.indexOf("RM:") > -1 || version.indexOf("PU:L0:") > -1){
                                    image_checked.push([_id, $(this).attr("data-img")]);
                                }
                            });

                            swal({
                                    title: "Success!",
                                    text: "All Images Selected was PUed.",
                                    type: "success",
                                    timer: 3000,
                                    showConfirmButton: false
                                    }, function(){
                                        
                                });
                            PU(image_checked, '');
                            
                            $('.alert-message').removeClass('d-none');
                            $('.alert-message').html('<center><font color="#FF0000"><big><strong> '+image_checked.length+' Images was PU</strong></big></font></center>');
                            swal.close();   
                            
                            $("body").removeClass("opacity-3"); 
                            $("body").removeClass("opacity-3");
                            $(".loader").addClass("dnone");   

                                    
                        }
                    }
                }
            });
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

        
        function showHistory(ID, image_name){

            if(ID != ''){     

                var addImage = [];

                var sting_image = '';
                var card_panel_id = '';                               

                var versions = $("#showV-"+ID).html();
                var version_array = versions.split("<br>");

                var html_for_pu_wrapper = $('<div class="pu_wrapper" id="pu_wrapper"/>');
                var html_for_pu_inner = $('<div class="pu_wrapper" id="pu_wrapper_inner_'+image_name+'" style="width: 760px;"/>');
                html_for_pu_inner.append('<h3>Version History of assets "'+image_name+'"</h3>');
                html_for_pu_inner.append('<hr/>');
                var versions_html = "";
                versions_html = '<table class="table table-striped table-hover" cellspacing="0" cellpadding="0"><thead><tr><th scope="col">Version</th><th scope="col" style="width: 20%;">Date</th><th scope="col">User</th><th scope="col">Comment</th></tr></thead><tbody>';
                var pos = version_array.length;
                var show_ = '';
                $.each(version_array, function (index, item) {  
                    pos--;                 
                    if(item.trim() != ''){                 
                        var ver = item.split("\t");
                        var show = ver[3].split("<a");
                        var showM = '"'+show[0]+'"';

                        if(show_ == ""){show_ = show[0];}
                        
                        versions_html += "<tr class='tr-"+pos+"' onclick='showImage("+ID+", "+pos+", "+showM+")'>";
                        versions_html += "<td>"+ver[0]+"</td>";
                        versions_html += "<td>"+ver[1]+"</td>";
                        versions_html += "<td>"+ver[2]+"</td>";
                        versions_html += "<td>"+ver[3]+"</td>";
                        versions_html += "</tr>";
                    }
                });
                html_for_pu_inner.append(versions_html+'</tbody></table>');
                html_for_pu_wrapper.append(html_for_pu_inner);
                html_for_pu_wrapper.append("<div class='col-flex'><img class='img-showImage' src='https://dam.rex3.com/CIP/preview/thumbnail/_topps_production/"+ID+"?version=0' width='200px' style='border: 1px solid #ccc;'/><div class='div-showVersion'>"+show_+"</div></div>");
                

                $.fancybox(
                    html_for_pu_wrapper.html(),
                    {
                        'autoDimensions'	: false,
                        'width'         	: 800,
                        'height'        	: 500,
                        'onComplete': function(){
                        },
                        'onClosed'		: function() {
                        }
                    }
                );
        
                $('.pu_wrapper ol.pu_script_'+image_name+' > li .annotation_chk').each(function(index, value) {
                    console.log($(this).next('b.image_name').length);
                    if($(this).next('b.image_name').length < 1) {
                        $(this).after('<b class="image_name">'+ sting_image +'</b>');
                    }
                });                
            }
        }

        
        function imageHistory(ID, image_name){

            if(ID != ''){     

                var addImage = [];

                var sting_image = '';
                var card_panel_id = '';                               

                var versions = $("#showV-"+ID).html();
                var version_array = versions.split("<br>");

                var html_for_pu_wrapper = $('<div class="pu_wrapper" id="pu_wrapper"/>');
                var html_for_pu_inner = $('<div class="pu_wrapper" id="pu_wrapper_inner_'+image_name+'" style="width: 760px;"/>');
                html_for_pu_inner.append('<h3>Image History of assets "'+image_name+'"</h3>');
                html_for_pu_inner.append('<hr/>');
                var thumbnail = $('.tr_'+ID+' .thumbnail').html();
                var cropsterImage = $('.tr_'+ID+' .cropsterImage').html();

                html_for_pu_inner.append(thumbnail).append(cropsterImage);
                // html_for_pu_inner.append('<img src=""/>');

                // echo '  <img src="data:image/jpeg;base64,'.$image_["thumbnail"]["data"].'" name="dst" id="dst" alt="dst" class="thumb-img" />';                
                //                 echo "  </td>";      
                //                 echo "  <td class='cropsterImage'>";
                //                 echo '  <img src="data:image/jpeg;base64,'.$image_["cropsterImage"]["data"].'" name="dst" id="dst" alt="dst" class="thumb-img" />';    
                               
                
                html_for_pu_wrapper.append(html_for_pu_inner);
                // html_for_pu_wrapper.append("<div class='col-flex'><img class='img-showImage' src='https://dam.rex3.com/CIP/preview/thumbnail/_topps_production/"+ID+"?version=0' width='200px' style='border: 1px solid #ccc;'/><div class='div-showVersion'>"+show_+"</div></div>");
                

                $.fancybox(
                    html_for_pu_wrapper.html(),
                    {
                        'autoDimensions'	: false,
                        'width'         	: 800,
                        'height'        	: 500,
                        'onComplete': function(){
                            // append the handler on the top-left corner of fancybox
                            // $("#fancybox-wrap").append("<image id='handler' src='../images/drag_drop.png'/>");
                            // // set the handler using the handler's element ID
                            // $("#fancybox-wrap").setHandler('handler');
                        },
                        'onClosed'		: function() {
                            // $("#fancybox-wrap #handler").remove();
                        }
                    }
                );

                $('.pu_wrapper ol.pu_script_'+image_name+' > li .annotation_chk').each(function(index, value) {
                    console.log($(this).next('b.image_name').length);
                    if($(this).next('b.image_name').length < 1) {
                        $(this).after('<b class="image_name">'+ sting_image +'</b>');
                    }
                });
                
                // $("#fancybox-wrap").easydrag();
                
            }
            }

        function showImage(ID, pos, ver){

            $(".img-showImage").attr('src', "https://dam.rex3.com/CIP/preview/thumbnail/_topps_production/"+ID+"?version="+pos );
            $(".div-showVersion").text(ver);

            $('.table-hover tr').removeClass('tr-active');            
            $('.tr-'+pos).addClass('tr-active');            
        }

        

        function PIP(ID, image_name){            
            var param = "cumulus" + "&id=";
            if(image_name == ''){
                $.each(ID, function (index, item) {  
                    param = param + "30" + ":" + item[0] + "_";
                });
            }else{
                param = param + "30" + ":" + ID + "_";
            }

            var url = "http://192.168.14.200:9955/pip_index.jsp?url=" + stringToHex(param); 
            window.open(url, "_blank");
        }

        

        function PU(ID, image_name){            
            var param = "cumulus" + "&id=";
            if(image_name == ''){
                $.each(ID, function (index, item) {  
                    param = param + "30" + ":" + item[0] + "_";
                });
            }else{
                param = param + "30" + ":" + ID + "_";
            }
            var url = "http://192.168.14.200:9975/pu_index.jsp?url=" + stringToHex(param); 
            window.open(url, "_blank");
        }

        function stringToHex(str) {
            let hex = '';
            for (let i = 0; i < str.length; i++) {
                let charCode = str.charCodeAt(i);
                let hexValue = charCode.toString(16);
                hex += ('00' + hexValue).slice(-2); // Ensure two-digit representation
            }
            return hex;
        }

        /* When the user clicks on the button,
        toggle between hiding and showing the dropdown content */
        var elem_DROP_id = '';
        function dropdown(id) {
            if(elem_DROP_id != id){
                elem_DROP_id = id;
                $(".dropdown-content").removeClass('show');  
            }
            document.getElementById("dropdown_"+id).classList.toggle("show");
        }

        // Close the dropdown menu if the user clicks outside of it
        window.onclick = function(event) {
            if (!event.target.matches('.dropbtn')) {
                var dropdowns = document.getElementsByClassName("dropdown-content");
                var i;
                for (i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }

    </script>
 
<script src="../script/project_licensor_selects.js"></script>
<script src="../script/html5tooltips.js"></script>
<script type="text/javascript" src="js/fancybox/jquery.easing-1.3.pack.js"></script>
<script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easingdrag.js"></script>
<?php include('../includes/footer.php'); ?>