<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');
// require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.ImagePlates.php');
require_once('../includes/class.SubsetImagePlates.php');
require_once('class.CardImagesNoZ.php');

// $projectsTable = new Projects();
$subsetsTable = new Subsets();
$project_code = '';
$project_id = '';
$images_arr = array();

if(isset($_GET['project_id'])){    
    $project_id = $_GET['project_id'];
}
$subset_id = '';
if(isset($_GET['subset_id'])){    
    $subset_id = $_GET['subset_id'];
    $subsetlist = $subsetsTable->fetchById($subset_id);
}

// $projects = $projectsTable->fetchActive('code ASC');

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Sales Images</title>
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
            <h5>Sales Images - Rex
                <?php include_once('_project_sell_sheet_selects_display_helper.php'); ?>   
                <div id="image_filters"></div>                
                <span id="right_top_menu"></span>             
            </h5>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-2" style="margin: 10px;">
                        <input id="selectall" type="checkbox"/>
                        <span class="image_name"> Select / Deselect All</span>
                    </div>
                    <div class="col-sm-9" style="margin: 10px; text-align: center;">
                        <a id="downloadJpg" class="btn btn-dark" style="margin-left: 20px;" onclick="downloadSelect('jpg')">
                            <img src='../images/download_zip_w.png' title='Download Sales Images for Selected' style='width: 20px; vertical-align: sub;'/>
                            Download Sales Images JPG for Selected
                        </a>
                        <a id="downloadPSD" class="btn btn-dark" style="margin-left: 20px;"  onclick="downloadSelect('psd')">
                            <img src='../images/download_zip_s.png' title='Download Sales Images for Selected' style='width: 20px; vertical-align: sub;'/>
                            Download Sales Images PSD for Selected
                        </a>
                    </div>
                </div>
                
                <div class="row img-licensor">
                    <?php
                    if($subset_id != ''){
                        
                        $path = "\\\\192.168.14.202\\main\\t\\topps\CARDS\\Sales_Images";
                        
                        if (file_exists($path)) {
                            
                            foreach($images_arr[$subsetlist->name] as $files_) {   
                                
                                if(substr_count($files_, '.psd') > 0)continue;      
                                $files_name =  substr($files_, 0, -4);
                                if(strpos($subset_id, 'MINI') === false){
                                    $height = '200px';
                                }else{
                                    $height = '280px';
                                }

                                $themed = 'themed-container';
                                $btn = 'btn-outline-light';
                                if(substr_count($files_, '_') > 2){
                                    $themed = 'themed-container-gold';
                                    $btn = 'btn-outline-warning';                                    
                                }
                                $show = '';
                                
                                $psd = 1;
                                if (!in_array($files_name.'.psd', $images_arr[$subsetlist->name])) { $show = 'd-none'; $psd = 0;}
                                if(substr_count(strtolower($files_), '.psd') > 0) continue;

                                echo "<div class='col-sm-12 col-md-4 col-lg-2 div-licensor'  data-position='image->image_position' '>
                                    <div class='{$themed} div-{$project_code}_$files_'>
                                        <input type='hidden' class='show-image' data-imagename='{$files_name}' data-img='{$files_}' value='http://170.55.134.215/Sales_Images/{$files_}' />
                                        <div class='' style='text-align: initial;'>
                                            <label>
                                                <input type='checkbox' id='lic_{$project_code}_$files_name' class='checkbox-case' data-image_name='{$files_name}'  data-name='{$files_}' data-psd='{$psd}'/> 
                                                <span class='image_name'>{$files_}</span>
                                            </label>
                                        </div>
                                        <div class='zoom' id='img-{$files_}' style='text-align: center; height: {$height};'>
                                        <img id='{$files_name}' style='width:140px; margin-top: 8px;' src='../images/loading-icon.png' class='rotate'/></div>
                                        <div class='' style='display: flex; justify-content: center; margin-top: 15px;'>
                                            <a class='btn {$btn} btn-disabled btn-download' data-img='{$files_}'  href='http://170.55.134.215/Sales_Images/{$files_}'  download='{$files_}'><i class='fa fa-download'></i> JPG</a>
                                            <a class='btn {$btn} btn-disabled btn-download {$show}' data-img='{$files_name}.psd'  href='http://170.55.134.215/Sales_Images/{$files_}.psd'  download='{$files_name}.psd'><i class='fa fa-download'></i> PSD</a>
                                        </div>
                                    </div>
                                </div>";
                            }
                        }
                    }
                    ?>
                </div>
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
    <script src="../script/view_licensor_popup.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" />

    <script type="text/javascript">

        var page_name_title = 'Sell Shell';
        var count_img = 0;
        var waitTime = 1000;
        var subset_id = <?php echo $subset_id; ?>




            
        $('#component_select').change(function () {
                if($('#component_select').val() != 0){
                    window.location = "SellSheet.php?project_id=" + $('#project_sell_sheet_select option:selected').val()+"&subset_id=" + $('#component_select').val();
                }
            
        });

        $(document).ready(function() {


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


            $(".show-image").each(function(){
                var path = $(this).val();
                var id = $(this).data('img');
                var name = $(this).data('imagename');                

                count_img++;
                if(count_img == 10){
                    count_img = 0;
                    waitTime = waitTime+6000;
                }
                
                setTimeout(showImages, waitTime, id, path, name);                

        	});

            function showImages(id, path, name){
				let x = Math.floor((Math.random() * 1000) + 1);
				 var img = $('#'+name).attr("src", '//images.weserv.nl/?url='+path+'?'+x);   
                 $('#'+name).removeClass('rotate'); 
                 
				const imgs = Array.from($('#'+name));
				imgs.forEach(i => i.addEventListener('error',event => { 
                        $('#'+name).parent().parent().css("border-color", "red");
                        $('.div-'+name+' .btn-pdf').attr('disabled','disabled');                            
                        $('#lic_'+name).prop("checked", false);                     
                        $('#lic_'+name).attr('disabled','disabled');
                        $('#'+name).attr("src", '../css/images/not_available.png'); 
				  })
				); 

            }
            
            $(".btn-download").click(function (e) {
                e.preventDefault();
                var id = $(this).data('img');
                var project_code = $('#project_sell_sheet_select option:selected').text();
                var path = "Sales_Images\\"+id; //project_code+"\\"+project_code+"_SELL_SHEET\\"+id;

                $.ajax({
                    type: "POST",
                    async: true,
                    url: "_actionDownload.php",
                    data: "path="+path,
                    dataType: "text",
                    success: function(msg) {
                        $('.alert-message').removeClass('d-none');
                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'.</strong></big></font></center>');
                        
                        let a = document.createElement('a');                        
                        a.href = "sell_sheet/image.jpg";
                        a.download = id;
                        a.download = id;
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        window.URL.revokeObjectURL(a.href);
                    }
                });
            });
        });
          	

	    $('#project_sell_sheet_select').change(function () {
            var id = $(this).val();
            if (id == 0) {
                return;
            }
            
            _subset_board_id = '';
            $('#component_select').empty();
            
           
        });


        /* Download JPG */
                function downloadSelect(type_d){
                $.confirm({
                    title: 'Confirm Download with Select',
                    content: 'The download will only be performed if the image exists.',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Download Images',
                            btnClass: 'btn-red',
                            action: function(){
                                $("body").addClass("opacity-3"); 
                                $("body").addClass("opacity-3");
                                $(".loader").removeClass("dnone");

                                var image_checked = [];
                                $('.checkbox-case:checked').each(function(){
                                    
                                    if($(this).is(':disabled') != true){
                                        if(type_d == 'psd' && $(this).data('psd') == 1){
                                            image_checked.push($(this).data('image_name'));
                                        }else if(type_d == 'jpg'){
                                            image_checked.push($(this).data('image_name'));
                                        }
                                    }
                                    
                                });


                                var project = $('#project_sell_sheet_select option:selected').text();
                                var subset = $('#component_select option:selected').text().replace(/ /g, '_');
                                var filename = project+'_'+subset;
                                if(image_checked.length > 0) {
                                    $.ajax({
                                        type: "POST",
                                        async: true,
                                        url: "_actionCreateZips.php",
                                        data: "targets="+image_checked+"&project="+project+"&subset="+subset+"&type="+type_d,
                                        dataType: "text",
                                        success: function(msg) {
                                            // console.log(msg);
                                            $('.alert-message').removeClass('d-none');
                                            $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+' The zips was creating.</strong></big></font></center>');
                                            
                                            let a = document.createElement('a');
                                            a.href = "sell_sheet/"+project+"_"+subset+".zip";
                                            a.download = project+"_"+subset+".zip";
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
                                    $('.alert-message').html('<center><font color="#FF0000"><big><strong>You must select at least one Image that meets the conditions.</strong></big></font></center>');
                                }

                            }
                        },
                    }
                });
            }
            /* END */

       
    </script>
 
<script src="../script/project_sell_sheet_selects.js"></script>
<script src="../script/html5tooltips.js"></script>
<?php include('../includes/footer.php'); ?>