<?php

    require_once('../includes/config.inc.php');
 	require_once('class.userPreferences.php');
	require_once('class.dashboardView.php');

    @session_start();

    $currentByUserId = $_SESSION['Login']['UserID'];
    $userPrefs = new MessagingUserPreferences($currentByUserId);
	$userViews = DashboardView::getUserViews($currentByUserId);

	if(isset($_POST['submitPrefs']))
    {
		$userPrefs->assigned_me_on_create = isset($_POST['assigned_me_on_create']) ? 1 : 0;
		$userPrefs->assigned_me_on_reassignment_me = isset($_POST['assigned_me_on_reassignment_me']) ? 1 : 0;
		$userPrefs->assigned_me_on_edit = isset($_POST['assigned_me_on_edit']) ? 1 : 0;
		$userPrefs->assigned_me_on_reassignment = isset($_POST['assigned_me_on_reassignment']) ? 1 : 0;
		$userPrefs->assigned_me_on_close = isset($_POST['assigned_me_on_close']) ? 1 : 0;
		$userPrefs->my_project_on_create = isset($_POST['my_project_on_create']) ? 1 : 0;
		$userPrefs->my_project_on_update = isset($_POST['my_project_on_update']) ? 1 : 0;
		$userPrefs->my_project_on_close = isset($_POST['my_project_on_close']) ? 1 : 0;
		$userPrefs->my_subscriptions_on_create = isset($_POST['my_subscriptions_on_create']) ? 1 : 0;
		$userPrefs->my_subscriptions_on_update = isset($_POST['my_subscriptions_on_update']) ? 1 : 0;
		$userPrefs->my_subscriptions_on_close = isset($_POST['my_subscriptions_on_close']) ? 1 : 0;
		$userPrefs->system_messages = isset($_POST['system_messages']) ? 1 : 0;
        $userPrefs->prc_show_templates = isset($_POST['prc_show_templates']) ? 1 : 0;

        $userPrefs->sl_conf_email_new_subjects = isset($_POST['sl_conf_email_new_subjects']) ? 1 : 0;
        $userPrefs->sl_conf_email_active_status_changes = isset($_POST['sl_conf_email_active_status_changes']) ? 1 : 0;
        $userPrefs->sl_conf_email_pickup_image_changes = isset($_POST['sl_conf_email_pickup_image_changes']) ? 1 : 0;
        $userPrefs->sl_conf_email_image_errors = isset($_POST['sl_conf_email_image_errors']) ? 1 : 0;
        $userPrefs->sl_conf_email_board_errors = isset($_POST['sl_conf_email_board_errors']) ? 1 : 0;
        $userPrefs->sl_conf_email_non_image_pickup_changes = isset($_POST['sl_conf_email_non_image_pickup_changes']) ? 1 : 0;
        $userPrefs->sl_conf_email_legal_changes = isset($_POST['sl_conf_email_legal_changes']) ? 1 : 0;
        $userPrefs->sl_conf_email_card_number_changes = isset($_POST['sl_conf_email_card_number_changes']) ? 1 : 0;
        $userPrefs->sl_conf_email_rex_var_changes = isset($_POST['sl_conf_email_rex_var_changes']) ? 1 : 0;
        $userPrefs->sl_conf_email_subject_locked_errors = isset($_POST['sl_conf_email_subject_locked_errors']) ? 1 : 0;
        $userPrefs->sl_conf_email_list_pu_images_pipes = isset($_POST['sl_conf_email_list_pu_images_pipes']) ? 1 : 0;
        $userPrefs->sl_conf_email_surpress_email_if_body_empty = isset($_POST['sl_conf_email_surpress_email_if_body_empty']) ? 1 : 0;
        $userPrefs->sl_conf_email_pickup_image_changes_only_already_picked_up = isset($_POST['sl_conf_email_pickup_image_changes_only_already_picked_up']) ? 1 : 0;

        $userPrefs->stretch_project_details_to_window_size = isset($_POST['stretch_project_details_to_window_size']) ? 1 : 0;
        $userPrefs->dm_review_redirect_to_list_after_approve_selected = isset($_POST['dm_review_redirect_to_list_after_approve_selected']) ? 1 : 0;
        
		$userPrefs->assigned_me_jobjacket = isset($_POST['assigned_me_jobjacket']) ? 1 : 0;
		$userPrefs->check_card = isset($_POST['check_card']) ? 1 : 0;        

		$userPrefs->login_default_page = isset($_POST['login_default_page']) ? $_POST['login_default_page'] : "Dashboard";

		$userPrefs->updateUserPrefs();

		$prefsUpdated = true;
	}
	else if(isset($_GET['reset']))
    {
		$userPrefs->resetUserPrefs();
		Header("Location: userPreferences.php");
	}
	else
	{
		$prefsUpdated = false;
	}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF:: Messaging Center</title>
        <link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="css/msging.css" type="text/css" media="screen" title="custom" charset="utf-8" />
	<script src="../ProofReviewCenter/js/attention_box-min.js"></script>
	<link href="../ProofReviewCenter/css/attention_box.css" media="screen" rel="stylesheet" />
        <style type="text/css">
        .openProject { border-bottom: none; color: #067EBD; text-decoration: none; }
        .openProject:hover { border-bottom: 1px dotted #067EBD; text-decoration: none !important; }
        #main_content { min-height: 350px;}
		h6 { display: block; margin-top: 20px !important; }
		#resetPrefs {
			text-decoration: none;
			color: #666;
		}
		#resetPrefs:hover {
			text-decoration: underline;
		}
		#dash_views {
			float: right;
			width: 300px;
		}
		#dash_views h6 {
			margin-bottom: 10px !important;
		}
		#dash_views a {
			text-decoration: none;
			color: #067EBD;
		}
		#dash_views a:hover {
			text-decoration: underline;
		}
        #sl_conf_email_pickup_image_changes_only_already_picked_up, #sl_conf_email_list_pu_images_pipes {
            margin-left: 15px;
        }




  
/* Basic Rules */
.switch input { 
    display:none;
}
.switch {
    display:inline-block;
    /* width:60px;
    height:30px; */
    width:35px;
    height:10px;
    margin:8px;
    transform:translateY(50%);
    position:relative;
}
/* Style Wired */
.slider {
    position:absolute;
    top:0;
    bottom:0;
    left:0;
    right:0;
    border-radius:30px;
    box-shadow:0 0 0 2px #777, 0 0 4px #777;
    cursor:pointer;
    border:4px solid transparent;
    overflow:hidden;
    transition:.4s;
    width: 30px;
    height: 8px;

}
.slider:before {
    position:absolute;
    content:"";
    width:100%;
    height:100%;
    background:#777;
    border-radius:30px;
    /* transform:translateX(-30px); */
    transform:translateX(-20px);
    transition:.4s;
}

input:checked + .slider:before {
    /* transform:translateX(30px); */
    transform:translateX(20px);
    background:#067EBD;
}
input:checked + .slider {
    box-shadow:0 0 0 2px #067EBD,0 0 2px #067EBD;
}

/* Style Flat */
.switch.flat .slider {
 box-shadow:none;
}
.switch.flat .slider:before {
  background:#FFF;
}
.switch.flat input:checked + .slider:before {
 background:white;
}
.switch.flat input:checked + .slider {
  background:#067EBD;
}



        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
    <div id="main_content" class="fullwidth">
    <?php include('message_menu.php'); ?>
<div id="messaging_center">
<h4 class="head" style="display: block; clear: both;">My Preferences</h4>
<?php if($prefsUpdated) echo "<h6 style='color: red'>Your preferences have been updated</h6>"; ?>
<form name="prefs" action="" method="post" style="float: left;">
    <h6>TCF: Options</h6>

    Default login page
    <select style="margin-left: 10px" name="login_default_page">
        <option <?php if($userPrefs->login_default_page == "Dashboard") echo "selected"; ?> value="Dashboard">Dashboard</option>
        <option <?php if($userPrefs->login_default_page == "Project Admin") echo "selected"; ?> value="Project Admin">Project Admin</option>
        <option <?php if($userPrefs->login_default_page == "Proof Review Center") echo "selected"; ?> value="Proof Review Center">Proof Review Center</option>
        <option <?php if($userPrefs->login_default_page == "Proof Archive") echo "selected"; ?> value="Proof Archive">Proof Archive</option>
        <option <?php if($userPrefs->login_default_page == "Cropster") echo "selected"; ?> value="Cropster">Cropster</option>
        <option <?php if($userPrefs->login_default_page == "Upload Subject List") echo "selected"; ?> value="Upload Subject List">Upload Subject List</option>
        <option <?php if($userPrefs->login_default_page == "Messaging") echo "selected"; ?> value="Messaging">Messaging</option>
        <option <?php if($userPrefs->login_default_page == "Prepress Task List") echo "selected"; ?> value="Prepress Task List">Prepress Task List</option>
        <option <?php if($userPrefs->login_default_page == "PCR View") echo "selected"; ?> value="PCR View">PCR View</option>
    </select>

    <h6>Jobjacket Alerts:</h6>


    <div>
        New Assigments  <span style="margin-left:20px;">Off</span>
        <label class="switch">
            <input type="checkbox" name="assigned_me_jobjacket" id="assigned_me_jobjacket" <?php if($userPrefs->assigned_me_jobjacket) echo "checked=\"checked\""; ?>  value="<?php echo $userPrefs->assigned_me_jobjacket; ?>">
            <span class="slider"></span>
        </label> On
      </div>
      

      
    <h6>Missing cards NP Alert:</h6>


    <div>
        Check cards  <span style="margin-left:20px;">Off</span>
        <label class="switch">
            <input type="checkbox" name="check_card" id="check_card" <?php if($userPrefs->check_card) echo "checked=\"checked\""; ?>  value="<?php echo $userPrefs->check_card; ?>">
            <span class="slider"></span>
        </label> On
    </div>
  



    <h6>Messages: Assigned to me</h6>

	<input type="checkbox" <?php if($userPrefs->assigned_me_on_create) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="assigned_me_on_create"/> On Create <br />
	<input type="checkbox" <?php if($userPrefs->assigned_me_on_reassignment_me) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="assigned_me_on_reassignment_me"/> On Reassignment to Me <br />
	<input type="checkbox" <?php if($userPrefs->assigned_me_on_edit) echo "checked=\"checked\""; ?>  value="<?php echo $userPrefs->assigned_me_on_create; ?>"name="assigned_me_on_edit"/> On Edit <br />
	<input type="checkbox" <?php if($userPrefs->assigned_me_on_reassignment) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="assigned_me_on_reassignment"/> On Reassign <br />
	<input type="checkbox" <?php if($userPrefs->assigned_me_on_close) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="assigned_me_on_close"/> On Close

	<h6>Messages: Related to my projects</h6>

	<input type="checkbox" <?php if($userPrefs->my_project_on_create) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="my_project_on_create"/> On Create <br />
	<input type="checkbox" <?php if($userPrefs->my_project_on_update) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="my_project_on_update"/> On Update <br />
	<input type="checkbox" <?php if($userPrefs->my_project_on_close) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="my_project_on_close"/> On Close

	<h6>Messages: My subscriptions</h6>

	<input type="checkbox" <?php if($userPrefs->my_subscriptions_on_create) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="my_subscriptions_on_create"/> On Create <br />
	<input type="checkbox" <?php if($userPrefs->my_subscriptions_on_update) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="my_subscriptions_on_update"/> On Update <br />
	<input type="checkbox" <?php if($userPrefs->my_subscriptions_on_close) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->assigned_me_on_create; ?>" name="my_subscriptions_on_close"/> On Close

	<h6>Messages: Other options</h6>

	<input type="checkbox" <?php if($userPrefs->system_messages) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->system_messages; ?>" name="system_messages"/> Show System Messages

	<h6>Proof Review Center</h6>

	<input type="checkbox" <?php if($userPrefs->prc_show_templates) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->prc_show_templates; ?>" name="prc_show_templates"/> Show Standard Annotations

    <h6>Interface</h6>

    <input type="checkbox" <?php if($userPrefs->stretch_project_details_to_window_size) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->stretch_project_details_to_window_size; ?>" name="stretch_project_details_to_window_size"/> Stretch Wide Views

	<h6>DM Review</h6>

	<input type="checkbox" <?php if($userPrefs->dm_review_redirect_to_list_after_approve_selected) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dm_review_redirect_to_list_after_approve_selected; ?>" name="dm_review_redirect_to_list_after_approve_selected"/> Redirect after approve selected

    <h6>My SL Confirmation Emails</h6>

    <input type="checkbox" <?php if($userPrefs->sl_conf_email_new_subjects) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_new_subjects; ?>" name="sl_conf_email_new_subjects"/> Subjects added <br />
    <input type="checkbox" <?php if($userPrefs->sl_conf_email_active_status_changes) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_active_status_changes; ?>" name="sl_conf_email_active_status_changes"/> Active status changes <br />

    <input type="checkbox" <?php if($userPrefs->sl_conf_email_pickup_image_changes) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_pickup_image_changes; ?>" id="sl_conf_email_pickup_image_changes" name="sl_conf_email_pickup_image_changes"/> Pickup image updates
    <input type="checkbox" <?php if($userPrefs->sl_conf_email_pickup_image_changes_only_already_picked_up) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_pickup_image_changes_only_already_picked_up; ?>" id="sl_conf_email_pickup_image_changes_only_already_picked_up" name="sl_conf_email_pickup_image_changes_only_already_picked_up"/>
        Only already picked up images
    <input type="checkbox" <?php if($userPrefs->sl_conf_email_list_pu_images_pipes) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_list_pu_images_pipes; ?>" id="sl_conf_email_list_pu_images_pipes" name="sl_conf_email_list_pu_images_pipes"/>
        Format a list for cumulus | | <br/>

    <input type="checkbox" <?php if($userPrefs->sl_conf_email_image_errors) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_image_errors; ?>" name="sl_conf_email_image_errors"/> Image errors <br />
    <input type="checkbox" <?php if($userPrefs->sl_conf_email_board_errors) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_board_errors; ?>" name="sl_conf_email_board_errors"/> Board errors <br />
    <input type="checkbox" <?php if($userPrefs->sl_conf_email_subject_locked_errors) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_subject_locked_errors; ?>" name="sl_conf_email_subject_locked_errors"/> Subject locked errors <br />

    <input type="checkbox" <?php if($userPrefs->sl_conf_email_non_image_pickup_changes) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_non_image_pickup_changes; ?>" name="sl_conf_email_non_image_pickup_changes"/> Pickup changes (var &amp; card) <br />
    <input type="checkbox" <?php if($userPrefs->sl_conf_email_legal_changes) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_legal_changes; ?>" name="sl_conf_email_legal_changes"/> Legal text changes <br />
    <input type="checkbox" <?php if($userPrefs->sl_conf_email_card_number_changes) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_card_number_changes; ?>" name="sl_conf_email_card_number_changes"/> Card number changes <br />
    <input type="checkbox" <?php if($userPrefs->sl_conf_email_rex_var_changes) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_rex_var_changes; ?>" name="sl_conf_email_rex_var_changes"/> Rex var changes <br/>

    <input type="checkbox" <?php if($userPrefs->sl_conf_email_surpress_email_if_body_empty) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->sl_conf_email_surpress_email_if_body_empty; ?>" name="sl_conf_email_surpress_email_if_body_empty"/> Suppress email when no changes exist

    <input style="margin-top: 20px !important;" name="submitPrefs" type="submit" class="button2 wide" value="Update"/>

	<br /><a id="resetPrefs" href="userPreferences.php?reset=1">Reset Preferences</a>

</form>
<div id="dash_views">
	<h6>My Dashboard Views</h6>
	<?php
		foreach($userViews as $viewKey => $viewVal) {
			echo "<a href='userPreferences_view.php?id={$viewVal->id}'>{$viewVal->name}</a><br />";
		}
	?>
	<b><a href='userPreferences_view.php'>Add new view</a></b>
	<h6><a href="proof_subscriptions.php">Edit My Proof Subscription Notifications</a></h6>
</div>
</div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        hide_or_show_only_already_picked_up();
    });

    $('#sl_conf_email_pickup_image_changes').change(function() {
        hide_or_show_only_already_picked_up();
    });

    function hide_or_show_only_already_picked_up() {
        var pu_image_changes_chk = $('#sl_conf_email_pickup_image_changes');
        var only_already_picked_up = $('#sl_conf_email_pickup_image_changes_only_already_picked_up');
        var pipes_chk = $('#sl_conf_email_list_pu_images_pipes');

        if(pu_image_changes_chk.is(':checked')) {
            only_already_picked_up.attr('disabled', '');
            pipes_chk.attr('disabled', '');
        } else {
            only_already_picked_up.attr('disabled', 'disabled');
            only_already_picked_up.attr('checked', '');

            pipes_chk.attr('disabled', 'disabled');
            pipes_chk.attr('checked', '');
        }
    }
</script>
<?php include('../includes/footer.php'); ?>