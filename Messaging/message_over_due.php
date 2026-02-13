<?php
require_once('../login/loginChecker.php');
header("Content-type: text/html; charset='utf-8'");
require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.Messages.php');
require_once('class.miscMessagingFunctions.php');


$show_as_popup = (isset($_GET['show_as_popup'])) ? true : false;

$jjs = $_GET['jj'];
$jobJacketsT = new JobJackets();

$jjs = explode(',', $jjs);

$usersTable = new Users();
$users = $usersTable->fetchAllActiveUsers();
@session_start();
$userSendingMessage = $usersTable->fetchById($_SESSION['Login']['UserID']);
$shownUsers = array();
$coordinator = array();

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TCF:: Job Over Due</title>
    <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script src="../ProofReviewCenter/js/jquery-ui-1.8.1.custom.min.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../ProofReviewCenter/js/media/css/demo_table.css" />
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css" />
    <link rel="stylesheet" href="css/msging.css" type="text/css" media="screen" title="custom" charset="utf-8" />
    <link rel="stylesheet" href="css/form.css" type="text/css" media="screen" title="custom" charset="utf-8" />
    <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
    <link href="css/fileuploader.css" rel="stylesheet" type="text/css">
    <script src="../ProofReviewCenter/js/attention_box-min.js"></script>
    <script src="fileuploader.js" type="text/javascript"></script>
    <style type="text/css">
        .openProject {
            border-bottom: none;
            color: #067EBD;
            text-decoration: none;
        }

        .openProject:hover {
            border-bottom: 1px dotted #067EBD;
            text-decoration: none !important;
        }
 
        #main_content {
            min-height: 350px;
        }

        .userExtraAdd:hover,
        .messageSubject:hover,
        .emailInListCC:hover,
        .assignToUser:hover,
        .ccUser:hover {
            cursor: pointer;
        }

        .ccUser,
        .assignToUser {
            margin: 0;
            padding: 0;
        }

        .ccUser {
            margin-left: 4px;
        }

        #projectSelect,
        #subsetSelect,
        #panelSelect,
        #cardId {
            margin-top: 5px !important;
        }

        #file-uploader-demo1 {
            display: block;
            clear: both;
        }

        .div-hold {
            display: flex;
        }

        .pull-right {
            display: ruby;
            position: relative;
            left: 140px;
        }

        .d-none {
            display: none;
        }
        
        .d-ruby {
            display: block ruby;
        }

        <?php if ($show_as_popup) { ?>#right_box {
            width: 220px !important;
        }

        #left_box {
            width: 500px !important;
        }

        #content {
            width: 810px !important;
        }

        #contatiner {
            width: 850px !important;
        }

        #subsetSelect {
            max-width: 430px !important;
        }

        .alert {
            position: relative;
            padding: .75rem 1.25rem;
            margin-bottom: 1rem;
            border: 1px solid transparent;
            border-top-color: transparent;
            border-right-color: transparent;
            border-bottom-color: transparent;
            border-left-color: transparent;
            border-radius: .25rem;
        }

        .alert-primary {
            color: #004085;
            background-color: #cce5ff;
            border-color: #b8daff;
        }


        <?php } ?>
    </style>
    <script src="../ProofReviewCenter/js/media/js/jquery.dataTables.js"></script>
    <link rel="stylesheet" href="../ProofReviewCenter/css/jquery-ui-1.8.2.custom.css" type="text/css" />
</head>

<body>
    <div id="contatiner">
        <?php include('../includes/header.php'); ?>
        <?php if (!$show_as_popup) include('../includes/menu.php'); ?>
        <div id="content">            
            <?php 
                if ($jjs[0] != '') { 
                ?>

            <div id="main_content" class="fullwidth">
                <?php if (!$show_as_popup) include('message_menu.php'); ?>
                <div id="messaging_center">
                    <h4 style="clear: both; display: block; font-size: 20px;">Job Over Due</h4>

                    <div id="left_box">
                        <form action="" method="post" id="form" class="stn-form">
                            
                            <?php     
                                foreach ($jjs as $i => $jj) {
                                    $jobJackets = $jobJacketsT->listJobJacketById($jj);
                                    $jobJacket = $jobJacketsT->fetchById($jj);

                                    $project = $jobJacket->paceJob()->project();
                                    $projectCoordinator = $project->get_coordinator();
                            ?>
                                    <div class="full clearfix border_t">
                                        <p class="f_half left">
                                            <label style="display: inline;"><?php echo $jobJackets[0]["project_code"]; ?></label>
                                            <br />
                                            <label style="display: inline;"><?php echo (is_numeric($jobJackets[0]["name_description"])) ? 'Board ' : '';
                                                                            echo $jobJackets[0]["name_description"]; ?></label>
                                            <label style="float: inline-end;"><a target="_blank" href="../Dashboard/routing.php?goto_anno_center_from_job_jacket=<?php echo $jobJackets[0]['id'] ?>">Part <?php echo $jobJackets[0]["pace_job_part_job_part"]; ?></a></label>
                                            <br />
                                            <small class="recipientsKnowledge" style="font-size: 12px;">
                                                Please Explain Why Due Date Was Not Made:
                                            </small>
                                            <br />
                                        <div style="" class="div-hold">
                                            <div class="pull-left">
                                                <textarea id="reason_<?php echo $i; ?>" class="reason"></textarea>
                                            </div>
                                            <div class="" style="display: grid; text-align: right;">
                                                <div class="pull-right">
                                                    <label for="pc">PC</label>
                                                    <input type="text" id="pc" name="pc" value="<?php if ($projectCoordinator) echo $projectCoordinator->getFirstInitialLastName(); ?>" disabled />
                                                </div>
                                                <div class="pull-right">
                                                    <label for="internal_hold">Internal Hold</label>
                                                    <input type="checkbox" id="internal_hold" class="internal_hold-<?php echo $jobJackets[0]['id'] ?>" name="internal_hold" <?php echo ($jobJackets[0]["is_on_hold"] == '1') ? 'checked' : ''; ?> value="<?php echo $jobJackets[0]["is_on_hold"]; ?>" onclick="changeInternalHold( <?php echo $jobJackets[0]['id'] ?>)" />
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-none div-int-hold div-hold-<?php echo $jobJackets[0]['id']; ?>">                                    
                                            <div class="pull-left">
                                                <input type="text" name="internal_hold_reason" class="internal_hold_reason" placeholder="Internal Hold Reason" style="width: 250px;" maxlength="254"/>
                                            </div>
                                            <div class="" style="display: ruby; position: relative; left: 25px;">
                                                <input type="button" name="AddInternalHold" value="Click here to ADD an internal hold." onclick="saveInternalHold(<?php echo $jobJackets[0]['id']; ?>)" class="add-internal-hold-button"/>
                                            </div>
                                        </div>                                        
                                            <div class="alert alert-primary alert-<?php echo $jobJackets[0]['id']; ?> d-none" style="margin-top: 10px;" role="alert"></div>
                                        </p>
                                    </div>
                                    <hr />
                            <?php }  ?>

                            <a style="margin-top: 5px;" href="javascript:;" id="submitMessage" class="btn-icon btn-plus"><span></span>Submit Message</a>
                            <span style="margin-left: 20px;"><b>For:</b></span>
                            <span id="recipientsForList">
                                <span>fcisneros@collectfanatics.com</span>,
                                <span> lmicali@collectfanatics.com</span>,
                                <span> rteachout@collectfanatics.com</span>
                            </span>
                            <br /><br /> 
                        </form>

                    </div>

                    <div id="right_box">
                        <table cellpadding="0" cellspacing="0" id="recipientsTable">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="table_body">
                                <?php foreach ($users as $user) {

                                    if (in_array($user['email'], $shownUsers))
                                        continue;
                                    else
                                        $shownUsers[] = $user['email'];
                                ?>
                                    <tr class="user" id="<?php echo $user['id']; ?>">
                                        <td><?php echo $user['first_name'] . " " . $user['last_name']; ?></td>
                                        <td class="email"><a class="ccUser" href="javascript:;"><?php echo $user['email']; ?></a></td>
                                        <td>
                                            <img class="ccUser" title="CC user" src="images/cc_user.png" />
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <small class="recipientsKnowledge" style="font-size: 12px;">
                If needed, CC additional recipients by searching to the right.
            </small>
            <br />
            <span id="recipientsCCList"></span> 

            <div id="div-send-email" class="d-none">
                <?php if (count($jjs) > 0) {
                    $parts = array();
                    foreach ($jjs as $i => $jj) {
                        $jobJackets = $jobJacketsT->listJobJacketById($jj);
                        $jobJacket = $jobJacketsT->fetchById($jj);

                        $project = $jobJacket->paceJob()->project();
                        $projectCoordinator = $project->get_coordinator();

                        $rush = '';
                        if ($jobJackets[0]["is_rush"] == 1) {
                            $rush = '(**L1 Rush**)';
                        } elseif ($jobJackets[0]["is_rush"] == 2) {
                            $rush = '(**L2 Super Rush**)';
                        } elseif ($jobJackets[0]["is_rush"] == 3) {
                            $rush = '(**L2 Emergency Rush**)';
                        }

                        if (!in_array($projectCoordinator->id, $coordinator)) {
                            array_push($coordinator, $projectCoordinator->id);
                        }
                        $parts[$jobJackets[0]['id']] = strtolower($_SERVER['SERVER_NAME']) . "/Dashboard/routing.php?goto_anno_center_from_job_jacket=" . $jobJackets[0]['id'];

                ?>

                        <div class="div-coo coo_<?php echo $projectCoordinator->id ?>">
                            <span style="display: inline;"><b>Project:</b> <?php echo $jobJackets[0]["project_code"]; ?></span><br />
                            <span style="display: inline; color: red;"> <?php echo $rush ?></span><br />
                            <span style="display: inline;"><?php echo (is_numeric($jobJackets[0]["name_description"])) ? '<b>Board:</b> ' : '<b>Subset:</b> ';
                                                            echo $jobJackets[0]["name_description"]; ?></span><br />
                            <span style="display: inline;"><b>Part:</b> <a href='<?php echo $jobJackets[0]['id'] ?>'> <?php echo $jobJackets[0]['pace_job_part_job_part'] ?> </a> </label><br />
                                <span style="display: inline;"><b>On Hold:</b> <input type="checkbox" id="internal_hold" name="internal_hold" <?php echo ($jobJackets[0]["is_on_hold"] == '1') ? 'checked' : ''; ?> value="<?php echo $jobJackets[0]["is_on_hold"]; ?>" disabled /> </span><br />
                                <span style="display: inline;"><b>PC:</b> <?php if ($projectCoordinator) echo $projectCoordinator->getFirstInitialLastName(); ?></span><br />
                                <span style="display: inline;"><b>REASON:</b><span class="reason_<?php echo $i; ?>"></span></span><br />

                                <br />
                                <hr>
                        </div>
                    <?php } ?>
                <?php }
                $parts = json_encode($parts); ?>
            </div>
            <div id="div-send-email-pc" class="d-none">
            </div>                    
                <?php 
                    }else{?>
                    <h3>You Must Select at least one Job Jacket!</h3>
                <?php }   ?>
        </div>

        <script type="text/javascript">
            var recipientsArray = new Array();
            var recipientToAddEmailArray = new Array();

            $(document).ready(function() {

                $(".reason").live("change", function() {
                    $("." + $(this).attr('id')).html($(this).val());
                });

                $("#submitMessage").live("click", function() {

                    var recipientsStr = '';

                    $.each(recipientToAddEmailArray, function(key, val) {
                        if (recipientsStr != '') {
                            recipientsStr = recipientsStr + ',';
                        }
                        recipientsStr = recipientsStr + val;
                    });

                    var message = $('#div-send-email').html();
                    var pathArray = "<?php echo $_GET['pathArray']; ?>";
                    var pc = '';

                    senEmail(recipientsStr, message, pathArray, pc);

                    var coordinatorArray = <?php echo json_encode($coordinator); ?>;
                    $.each(coordinatorArray, function(key, val) {
                        $('#div-send-email-pc').append("<div class='email-coo-" + val + "'></div>");
                        $('#div-send-email').children().clone().appendTo('#div-send-email-pc .email-coo-' + val);
                        $("#div-send-email-pc .email-coo-" + val + " .div-coo").not('.coo_' + val).remove();
                        message = $('#div-send-email-pc .email-coo-' + val).html();

                        senEmail(recipientsStr, message, pathArray, val);
                    });

                });

                function senEmail(recipientsStr, message, pathArray, pc) {
                    var parts = <?php echo $parts; ?>;

                    $.ajax({
                        type: "POST",
                        dataType: "html",
                        url: "message_send_jj.php",
                        data: "cc=" + recipientsStr + "&message=" + message + "&pathArray=" + pathArray + "&pc=" + pc + "&parts=" + <?php echo json_encode($parts); ?>,
                        success: function(msg) {
                            $('#div-send-email-pc .email-coo-' + pc).empty();
                            window.close();
                        }
                    });
                }


                $(".ccUser").live("click", function() {
                    var recipientToAddId = $(this).parent().parent().attr('id');
                    var recipientToAddEmail = $(this).parent().parent().children('.email').children('.ccUser').html();
                    ccUser(recipientToAddId, recipientToAddEmail);
                    $("#recipientsTable_filter").find("input:text").val('').focus();
                });


                function ccUser(recipientToAddId, recipientToAddEmail) {
                    if ($.inArray(recipientToAddId, recipientsArray) == -1) {
                        if (recipientsArray.length >= 1) {
                            $("#recipientsCCList").append(", ");
                        }
                        $("#recipientsCCList").append("<span class='emailInListCC' id='idInList_" + recipientToAddId + "'>" + recipientToAddEmail + "</span>");
                        recipientsArray.push(recipientToAddId);
                        recipientToAddEmailArray.push(recipientToAddEmail);
                    }
                }


                $('#recipientsTable').dataTable({
                    //"aaSorting": [],
                    "aaSorting": [
                        [0, 'asc'],
                        [1, 'asc']
                    ],
                    "iDisplayLength": 7,
                    "aoColumns": [{
                            "bVisible": false
                        },
                        null,
                        null
                    ],
                    "bAutoWidth": false
                });

            });

            function changeInternalHold(jj){
                if($('.internal_hold-'+jj).is(':checked')){
                    $('.div-hold-'+jj).addClass('d-ruby');
                    $('.div-hold-'+jj).removeClass('d-none');
                }else{                    
                    $('.div-hold-'+jj).removeClass('d-ruby');
                    $('.div-hold-'+jj).addClass('d-none');
                    saveInternalHold(jj);
                }
            }

            function saveInternalHold(jj){ 
                if($('.internal_hold-'+jj).is(':checked')){
                    var internal_hold_reason = $('.div-hold-'+jj+' .internal_hold_reason').val();
                    var internal_hold = $('.internal_hold-'+jj).is(':checked');
                }else{
                    var internal_hold_reason = '';
                    var internal_hold = 0;
                }
                $.ajax({
                        type: "POST",
                        dataType: "html",
                        url: "_actionInternalHold.php",
                        data: "jj=" + jj + "&internal_hold_reason=" + internal_hold_reason+ "&internal_hold=" + internal_hold,
                        success: function(msg) {

                            console.log(msg);
                            $('.alert-'+jj).html(msg);
                            $('.alert-'+jj).removeClass('d-none');

                            setTimeout(function() { 
                                $('.alert-'+jj).addClass('d-none');
                                $('.alert-'+jj).html('');
                            }, 3000);
                        }
                    });
            }
            
        </script>
        <?php include('../includes/footer.php'); ?>