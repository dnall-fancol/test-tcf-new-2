<?php

require_once('../includes/config.inc.php');

$db = new PDO('mysql:host=192.168.14.22;dbname=cumulus_queue;charset=utf8', 'rexadmin', 'toppsendadmin');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

try {
	$stmt = $db->prepare("SELECT * FROM importer ");
	$stmt->execute();
	$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $ex) {
    echo "Ocurrió un error<br>";
    echo $ex->getMessage();
    exit;
}

?>
<!DOCTYPE HTML>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Importer Queue</title>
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
        div.arrow-wrap {
            width: 16px;
            height: 16px;
            margin-right: 10px;
            display: inline;
            float: left;
        }

        #created-wrap {
            margin-left: 45px;
            display: inline;
            float: left;
        }

        #licensor-image-wrap {
            display: block;
            width: 100%;
            clear: both;
            padding-top: 20px;
        }
        .btn-danger {
            /* color: #fff; */
            /* background-color: #dc3545; */
            border-color: #dc3545;
            box-shadow: none;
            cursor: pointer;
        }            
        .btn-danger:hover {
            color: #fff;
            background-color: rgb(200, 35, 51);
            border-color: rgb(200, 35, 51);
        }
    </style>
</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5> Importer Queue
                <span id="right_top_menu"></span>    
                
                <?php  if (count($rows)) {  ?>   
                    <span style="float: right; margin-right: 10px;"><b>Total: </b> <?php echo count($rows) ?></span>      
                <?php }  ?>   

            </h5>
            <br/>
            <div id="action_buttons">
                <div class="alert-message d-none"></div>
            </div>

            <div class="container-fluid">
            <?php  if (count($rows)) {  ?>
                <table>
                    <thead>
                        <tr>
                            <th>Catalog Name</th>
                            <th>Images</th>
                            <th>Ext</th>
                            <th>Position</th>
                            <th>Error</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>                     
                    <tbody>
                    <?php foreach($rows as $row){ 
                        ?>   
                        <tr id="row-<?php echo $row['id'] ?>">
                            <td><?php echo $row['catalog_name'] ?></td>
                            <td><?php echo $row['image_name'] ?></td>
                            <td><?php echo $row['image_ext'] ?></td>
                            <td><?php $vendor = explode('$Vendors:', $row['last_message']); echo $vendor[1]; ?></td>
                            <td><?php echo $row['last_error'] ?></td>
                            <td><?php echo $row['created_at'] ?></td>
                            <td>
                                <?php if(!(strpos($vendor[1], $User["username"])  === false ) || $User["username"] == 'ydelsol'){ ?>
                                    <a id="delete" class="btn btn-danger" onclick="deleteImage(<?php echo $row['id'] ?>)" style="margin-left: 20px; color: #fff">
                                        <img src='../images/icons/trash.png' title='Delete Image' style='width: 20px; vertical-align: sub;'/>
                                        Delete
                                    </a>
                                <?php } ?>   
                            </td>
                        </tr>
                    <?php } ?>                
                    </tbody>
                </table>
                <div class="row">
                    <?php
             
                    ?>
                </div>
            <?php } ?>
                </div>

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
        function deleteImage(id){

            $.confirm({
                    title: 'Confirm Delete Importer',
                    content: 'Are you sure you want to delete this images from Importer?',
                    type: 'succes',                
                    typeAnimated: true,
                    columnClass: 'small',
                    buttons: {
                        cancel: function () {
                        },
                        addInQueue: {
                            text: 'Delete in Queue',
                            btnClass: 'btn-green',
                            action: function(){

                                swal({
                                        title: "Success!",
                                        text: "Please check.",
                                        type: "success",
                                        timer: 3000,
                                        showConfirmButton: false
                                        }, function(){
                                            
                                    });
                                $.ajax({
                                    type: "GET",
                                    async: true,
                                    url: "_actionDeleteImporter.php",
                                    data: "target="+id,
                                    dataType: "text",
                                    success: function(msg) {
                                        console.log(msg);
                                        $('.alert-message').removeClass('d-none');
                                        $('.alert-message').html('<center><font color="#FF0000"><big><strong> The Images Was Delete From Importer Queue </strong></big></font></center>');
                                        $("#row-"+id).remove();
                                        swal.close();                                    
                                    }
                                });
                            }
                        },
                    }
                });

        }
    </script>
</body>
</html>