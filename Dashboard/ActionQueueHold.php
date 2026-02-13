<?php
ini_set("max_execution_time", "160");
set_time_limit(160);

require_once('../login/loginChecker.php');

mysql_query("SET AUTOCOMMIT=0");
$con = mysql_select_db($dbCumulusQueueParams['dbname'], mysql_connect($dbCumulusQueueParams['host'],$dbCumulusQueueParams['username'],$dbCumulusQueueParams['password']) ) or die('Could not select database.');
mysql_query("START TRANSACTION");

$query= mysql_query("SELECT * FROM action_queue_holds where released != 2 order by date_created DESC ");

?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Action Queue Hold Service</title>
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
                /* color: #ffc107;
                background-color: transparent;
                background-image: none;
                border-color: #ffc107; */
                color: #fff;
                background-color: #ffc107;
                border-color: #ffc107;
            }
            .btn-warning:hover {
                color: #ffc107;
                background-color: transparent;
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

            .form-check-input:checked[type="checkbox"] {
                background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='M6 10l3 3l6-6'/%3e%3c/svg%3e");
            }
            .form-check-input:disabled {
                pointer-events: none;
                filter: none;
                opacity: .5;
            }
            .form-check-input:checked {
                background-color: #0d6efd;
                border-color: #0d6efd;
            }
            .form-check-input[type="checkbox"] {
                border-radius: .25em;
            }
            .form-check .form-check-input {
                float: left;
                margin-left: -1.5em;
            }
            .form-check-input {
                width: 1em;
                height: 1em;
                margin-top: .25em;
                vertical-align: top;
                background-color: #fff;
                background-repeat: no-repeat;
                background-position: center;
                background-size: contain;
                border: 1px solid rgba(0,0,0,.25);
                    border-top-color: rgba(0, 0, 0, 0.25);
                    border-right-color: rgba(0, 0, 0, 0.25);
                    border-bottom-color: rgba(0, 0, 0, 0.25);
                    border-left-color: rgba(0, 0, 0, 0.25);
                -webkit-appearance: none;
                -moz-appearance: none;
                appearance: none;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>Action Queue Hold Service - Rex
                
                <div id="image_filters" style="margin-left: 20px;">
                    <select class="status">
                        <option value="">Select Status</option>
                        <option value="0">Hold</option>
                        <option value="1">Fixed</option>
                        <option value="2">Archived</option>
                    </select>
                    <a id="changeHold" class="btn btn-success" style="margin-left: 10px;">
                        <img src='../images/paper-edit.png' style="width: 16px; margin-bottom: -2px;" title='Change Hold'/>
                        Change Hold
                    </a>   </div>                
                <span id="right_top_menu">
                    Search by Image: 
                    <input type="text" name="search_img" id="search_img" onkeyup="myFunction()">
                </span>        
            </h5>
            <div id="message">
                <div class="alert-message d-none"></div>
            </div>
                           
                <table id="main_table">
                    <thead>
                    <th class="sorter-false"><input id="selectall" type="checkbox"/></th>
                    <th>Image</th>
                    <th>Reason</th>
                    <th>Released</th>
                    <th>Date Created</th>
                    </thead>
                    <tbody id="images_wrap">
                    <?php 
                    while($row = mysql_fetch_assoc($query)){
                        ?>
                        <tr id="tr-<?php echo $row['id'] ?>">
                            <td><input class="checkbox-case" type="checkbox" id="<?php echo $row['id'] ?>"> </td>
                            <td><?php echo $row['image_name'] ?></td>
                            <td><?php echo $row['reason'] ?></td>
                            <td>
                                <input class="released" type="checkbox" class="form-check-input" <?php if($row['released'] == '1') echo 'checked="checked"';  ?>value="<?php echo $row['released']?>" data-id="<?php echo $row['id'] ?>" disabled>                                
                                <img src='../images/paper-edit.png' style="width: 16px; margin-bottom: -2px;" title='Change Hold' onclick="changeHoldC(['<?php echo $row['id'] ?>'])"/>
                            </td>
                            <td><?php echo $row['date_created'] ?></td>
                        </tr>
                   <?php  } ?>
                    </tbody>
                </table>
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

    <script type="text/javascript">

        function myFunction() {
            var input, filter, table, tr, td, i, txtValue;
            input = document.getElementById("search_img");
            filter = input.value.toUpperCase();
            table = document.getElementById("main_table");
            tr = table.getElementsByTagName("tr");
            for (i = 0; i < tr.length; i++) {
                td = tr[i].getElementsByTagName("td")[1];
                if (td) {
                    txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }       
            }
        }

        $(document).ready(function () {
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

        $('#changeHold').click(function () {
            var image_checked = [];

            if($('.status').val() != ''){
                $('.checkbox-case:checked').each(function(){
                    image_checked.push($(this).attr("id"));
                });

                if(image_checked.length > 0){
                    changeHold(image_checked, $('.status').val());                    
                }else{
                    swal({
                        title: "Error!",
                        text: "Please select at least one image.",
                        type: "error",
                        timer: 3000,
                        showConfirmButton: false
                        }, function(){
                            swal.close(); 
                    });
                }
            }else{
                swal({
                    title: "Error!",
                    text: "Please select new status.",
                    type: "error",
                    timer: 3000,
                    showConfirmButton: false
                    }, function(){
                        swal.close(); 
                });
            }
            
        });

        function changeHoldC(ids){
            if($('#tr-'+ids[0]+' td .released').is(':checked')){
                changeHold(ids, 0);
            }else{
                changeHold(ids, 1);
            }
            
        }
       
        function changeHold(ids, released){
            $.confirm({
                    title: 'Confirm Change Released',
                    content: 'Are you sure you want to change hold fot the selected images?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        changeHold: {
                            text: 'Save',
                            btnClass: 'btn-green',
                            action: function(){
                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionOnHold.php",
                                    data: "targets="+ids+"&released="+released,
                                    dataType: "text",
                                    success: function(msg) {
                                        console.log(msg);
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong>'+msg+'/'+ids.length+' Images was Updated.</strong></big></font></center>');
                                        swal.close();     
                                        $.each(ids, function() {
                                            if(released == 0){                                    
                                                $('#tr-'+this+' td .released').prop("checked", false);
                                            }else if(released == 1){ 
                                                $('#tr-'+this+' td .released').prop("checked", true);
                                            }else{
                                                $('#tr-'+this).addClass('d-none');
                                            }
                                        });                      
                                    }
                                });
                            }
                        },
                    }
                });
        }
        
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
        
    </script>
<?php include('../includes/footer.php'); ?>