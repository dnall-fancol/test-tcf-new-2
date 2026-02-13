<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$projectsTable = new Projects();

$projects = $projectsTable->fetchActive('code ASC');

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Subset Billing Report</title>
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
        </style>
    </head>
<body>
    
<div class="loader dnone"></div> 
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Subset Billing Report - Rex
                <?php include_once('_project_subset_selects_display_helper.php'); ?>   
                <button id="search" class="search">Search</button>
                <div id="image_filters"></div>                
                <span id="right_top_menu"></span>             
            </h5>

            <input type="hidden" name="dataCollection[job]" id="dataCollection_job" value="" />
            <input type="hidden" name="dataCollection[jobPart]" id="dataCollection_jobPart" value="" />

            <div>Current Hours:
                <table>
                    <thead>
                        <tr>
                            <th>Subset</th>
                            <th>Template Billing</th>
                            <th>Position</th>
                            <th>User</th>
                            <th>Date</th>
                            <th>Activity</th>
                            <th># Hours</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody id="dataCollectionJobCosts">
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="../script/jquery-1.9.1.min.js"></script>
    <script src="../script/jquery-migrate-1.2.1.min.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.min.js"></script>
    <script src="../script/tablesorter-2.17.3/js/jquery.tablesorter.widgets.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.2/jquery-confirm.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" />
    

    <script type="text/javascript">

        var $image_filters = $('#image_filters');         
        var _subset_board_id = '';
        var template_billing_front ='';
        var template_billing_back ='';
        
        $('#project_licensor_select').change(function() {
            $('#component_select').empty();            
            getSubsets();

        });
 
        function getSubsets() {

            console.log('getSubsets');

            var project_id_ = $('#project_licensor_select').val();
            if (project_id_ == 0) return;

            $.ajax({
                type: "POST",
                url: "../includes/projectPickerSelects.php",
                data: "projectBilling=" + project_id_,
                dataType: "text",
                cache: true,
                success: function (r) {
                    
                    $('#component_select').empty().append(r);
                    if(_subset_board_id != ''){
                        $('#component_select option[value=' + _subset_board_id + ']').attr('selected', 'selected');
                        $('#component_select').change();
                    }
                    $('#component_select_label_wrap').text('Subset');
                }
            });

        }

        function loadDC_project()
        {
            $('#dataCollection_job').val('');

            $.ajax({
                async: false,
                url: '../DataTools/dataCollectionHelper_getJob.php?projectId='+$('#project_licensor_select').val(),
                dataType: 'json',
                success:function(data){
                    $('#dataCollection_job').val(data.result);
                }
            });
        }



        function loadDC_subset(subsetId)
        {
            $('#dataCollection_jobPart').val('');

            $.ajax({
                async: false,
                url: '../DataTools/dataCollectionHelper_getJobPart.php?subsetId='+subsetId,
                dataType: 'json',
                success:function(data){
                    $('#dataCollection_jobPart').val(data.result);
                }
            });
        }

        function loadDC_templateBilling(subsetId)
        {
            $('#dataCollection_jobPart').val('');

            $.ajax({
                async: false,
                url: 'dataCollectionHelper_getSubset.php?subsetId='+subsetId,
                dataType: 'json',
                success:function(data){
                    template_billing_front = data.result['F'];
                    template_billing_back = data.result['B'];
                }
            });
        }

        
    function getJobCosts(subsetId, subsetName)
    {
        $('.jobCostRow').replaceWith('');
        createJobCosts(subsetId, subsetName, 'F', template_billing_front);
        createJobCosts(subsetId, subsetName, 'B', template_billing_back);
       
    }


    function createJobCosts(subsetId, subsetName, position, template_billing){
        $.ajax({
          async: false,
          url: '../DataTools/dataCollectionHelper_getJobCosts.php?job='+ $('#dataCollection_job').val()+'&jobPart='+$('#dataCollection_jobPart').val()+'&side='+position,
          dataType: 'json',
          success:function(data){
            console.log(data);

            var totalHours = 0.0;
            
            if (data.result.length)
            {
                $('#dataCollection_activityCode option:eq(1)').attr("selected",true);

                var _append = '';
                $.each(data.result,function(i,row){
                    _append = $('<tr>').attr('id',row.id).attr('class', 'jobCostRow');
                    if(i == 0){
                        _append.append($('<td>').text(subsetName)).
                        append($('<td>').text(template_billing)).
                        append($('<td>').text(position));
                    }else{
                        
                        _append.append($('<td>').text('')).
                        append($('<td>').text('')).
                        append($('<td>').text(''));
                    }
                        _append.append($('<td>').text(row.user)).
                        append($('<td>').text(row.date)).
                        append($('<td>').append('<a href="http://epace<?php echo (IS_EPACE_STAGING) ? 'staging': ''; ?>.rex3.com/epace/company:public/object/JobJobCost/detail/' + row.id + '" target="_blank">' + row.activity + '</a>')).
                        append($('<td>').text(row.hours)).
                        append($('<td>').text(row.note)).appendTo('#dataCollectionJobCosts');

                    totalHours += Number(row.hours);
                });
            }
            else
            {
                $('#dataCollection_activityCode option:first').attr("selected",true);

                $('<tr>').attr('id','0').attr('class', 'jobCostRow').
                    append($('<td>').text(subsetName)).
                    append($('<td>').text(template_billing)).
                    append($('<td>').text(position)).
                    append($('<td colspan="5" align="center">').text('No jobCosts found.')).
                    appendTo('#dataCollectionJobCosts');
            }

          }
        });
    }

    $(document).ready(function() {
        
        $("#search").on("click", function() {
            
            $("body").addClass("opacity-3"); 
            $("body").addClass("opacity-3");
            $(".loader").removeClass("dnone");
       

            if ($('#project_licensor_select').val() > 0){
                setTimeout(function() { 
                    loadDC_project();
                    $('#dataCollectionJobCosts').empty();

                    if ($('#component_select').val() > 0)
                    {
                        loadDC_templateBilling($('#component_select').val());
                        var subsetName = $('#component_select option:selected').text();
                        loadDC_subset($('#component_select').val());                
                        getJobCosts($('#component_select').val(), subsetName);
                    }else if($('#project_licensor_select').val().length > 0){

                        $.each($('#component_select option'),(index,value)=>{
                            if (value.value > 0)
                            {
                                loadDC_templateBilling(value.value);
                                loadDC_subset(value.value);                
                                getJobCosts(value.value, value.text);
                            }
                        })

                    }
                    $("body").removeClass("opacity-3"); 
                    $("body").removeClass("opacity-3");
                    $(".loader").addClass("dnone");
                }, 500);
                   
            }else{
                $("body").removeClass("opacity-3"); 
                $("body").removeClass("opacity-3");
                $(".loader").addClass("dnone");
                swal({
                        title: "Error!",
                        text: "Please Select Project.",
                        type: "error",
                        timer: 3000,
                        showConfirmButton: false
                        }, function(){
                            swal.close(); 
                    });
            }           
                                            
        });
    });

    </script>
<?php include('../includes/footer.php'); ?>