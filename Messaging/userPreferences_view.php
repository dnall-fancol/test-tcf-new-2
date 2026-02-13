<?php

    require_once('../login/loginChecker.php');
 	require_once('class.dashboardView.php');

    @session_start();

    $currentByUserId = $_SESSION['Login']['UserID'];

	if(isset($_REQUEST['id']) && !empty($_REQUEST['id'])) {
		$userPrefs = new DashboardView($_REQUEST['id']);
	}
	else {
		$userPrefs = new DashboardView();
	}

	if(isset($_POST['submitPrefs']))
    {
		$userPrefs->dash_main_total_cards = isset($_POST['dash_main_total_cards']) ? 1 : 0;
		$userPrefs->dash_main_total_card_panel_sides = isset($_POST['dash_main_total_card_panel_sides']) ? 1 : 0;
		$userPrefs->dash_main_total_approved = isset($_POST['dash_main_total_approved']) ? 1 : 0;
		$userPrefs->dash_main_total_composed = isset($_POST['dash_main_total_composed']) ? 1 : 0;
		$userPrefs->dash_main_total_CPS_composed_gross = isset($_POST['dash_main_total_CPS_composed_gross']) ? 1 : 0;
		$userPrefs->dash_main_out_for_proof = isset($_POST['dash_main_out_for_proof']) ? 1 : 0;
		$userPrefs->dash_main_total_images = isset($_POST['dash_main_total_images']) ? 1 : 0;
		$userPrefs->dash_main_images_received = isset($_POST['dash_main_images_received']) ? 1 : 0;
		$userPrefs->dash_main_images_received_rex = isset($_POST['dash_main_images_received_rex']) ? 1 : 0;

		$userPrefs->dash_main_images_missing_rex = isset($_POST['dash_main_images_missing_rex']) ? 1 : 0;
		$userPrefs->dash_main_images_missing = isset($_POST['dash_main_images_missing']) ? 1 : 0;
		$userPrefs->dash_main_subject_lists = isset($_POST['dash_main_subject_lists']) ? 1 : 0;
		$userPrefs->dash_main_rex_contact = isset($_POST['dash_main_rex_contact']) ? 1 : 0;
		$userPrefs->dash_main_topps_contact = isset($_POST['dash_main_topps_contact']) ? 1 : 0;
		$userPrefs->dash_main_images_level1 = isset($_POST['dash_main_images_level1']) ? 1 : 0;
		$userPrefs->dash_main_images_level2 = isset($_POST['dash_main_images_level2']) ? 1 : 0;
		$userPrefs->dash_main_images_level3 = isset($_POST['dash_main_images_level3']) ? 1 : 0;
		$userPrefs->dash_main_images_level4 = isset($_POST['dash_main_images_level4']) ? 1 : 0;
		$userPrefs->dash_main_images_retouched = isset($_POST['dash_main_images_retouched']) ? 1 : 0;
		$userPrefs->dash_main_images_replacements = isset($_POST['dash_main_images_replacements']) ? 1 : 0;
		$userPrefs->dash_main_images_total_pickups = isset($_POST['dash_main_images_total_pickups']) ? 1 : 0;
		$userPrefs->dash_main_images_total_including_replacement = isset($_POST['dash_main_images_total_including_replacement']) ? 1 : 0;
		$userPrefs->dash_main_incoming_files = isset($_POST['dash_main_incoming_files']) ? 1 : 0;
		$userPrefs->dash_main_pickup_cards = isset($_POST['dash_main_pickup_cards']) ? 1 : 0;
		$userPrefs->dash_main_pickup_cards_f = isset($_POST['dash_main_pickup_cards_f']) ? 1 : 0;
		$userPrefs->dash_main_pickup_cards_b = isset($_POST['dash_main_pickup_cards_b']) ? 1 : 0;

        $userPrefs->dash_main_num_subsets = isset($_POST['dash_main_num_subsets']) ? 1 : 0;
        $userPrefs->dash_main_earliest_r1 = isset($_POST['dash_main_earliest_r1']) ? 1 : 0;

        $userPrefs->dash_project_design_master_status = isset($_POST['dash_project_design_master_status']) ? 1 : 0;

        $userPrefs->dash_project_frame_status = isset($_POST['dash_project_frame_status']) ? 1 : 0;

		$userPrefs->dash_main_abm = isset($_POST['dash_main_abm']) ? 1 : 0;
		$userPrefs->dash_main_ad = isset($_POST['dash_main_ad']) ? 1 : 0;
		$userPrefs->dash_main_ld = isset($_POST['dash_main_ld']) ? 1 : 0;
		$userPrefs->dash_main_sle = isset($_POST['dash_main_sle']) ? 1 : 0;
        $userPrefs->dash_main_mastered_by = isset($_POST['dash_main_mastered_by']) ? 1 : 0;

		$userPrefs->dash_project_card_type = isset($_POST['dash_project_card_type']) ? 1 : 0;
		$userPrefs->dash_project_total_cards = isset($_POST['dash_project_total_cards']) ? 1 : 0;
		$userPrefs->dash_project_total_card_panel_sides = isset($_POST['dash_project_total_card_panel_sides']) ? 1 : 0;
		$userPrefs->dash_project_total_approved = isset($_POST['dash_project_total_approved']) ? 1 : 0;
		$userPrefs->dash_project_total_composed = isset($_POST['dash_project_total_composed']) ? 1 : 0;
		$userPrefs->dash_project_out_for_proof = isset($_POST['dash_project_out_for_proof']) ? 1 : 0;
		$userPrefs->dash_project_total_images = isset($_POST['dash_project_total_images']) ? 1 : 0;
		$userPrefs->dash_project_total_images_received = isset($_POST['dash_project_total_images_received']) ? 1 : 0;
		$userPrefs->dash_project_total_images_received_rex = isset($_POST['dash_project_total_images_received_rex']) ? 1 : 0;
		$userPrefs->dash_project_pickup_sources_received = isset($_POST['dash_project_pickup_sources_received']) ? 1 : 0;
        $userPrefs->dash_project_component_name = isset($_POST['dash_project_component_name']) ? 1 : 0;

		$userPrefs->dash_project_total_images_missing = isset($_POST['dash_project_total_images_missing']) ? 1 : 0;
		$userPrefs->dash_project_total_images_missing_rex = isset($_POST['dash_project_total_images_missing_rex']) ? 1 : 0;
		$userPrefs->dash_project_text_content = isset($_POST['dash_project_text_content']) ? 1 : 0;
		$userPrefs->dash_project_cropster_pending = isset($_POST['dash_project_cropster_pending']) ? 1 : 0;
        $userPrefs->dash_project_cropster_pending_total = isset($_POST['dash_project_cropster_pending_total']) ? 1 : 0;
		$userPrefs->dash_project_cropster_pending_f = isset($_POST['dash_project_cropster_pending_f']) ? 1 : 0;
		$userPrefs->dash_project_cropster_pending_b = isset($_POST['dash_project_cropster_pending_b']) ? 1 : 0;
		$userPrefs->dash_project_pickups_expected = isset($_POST['dash_project_pickups_expected']) ? 1 : 0;
		$userPrefs->dash_project_pickups_received = isset($_POST['dash_project_pickups_received']) ? 1 : 0;
		$userPrefs->dash_project_billing_composed = isset($_POST['dash_project_billing_composed']) ? 1 : 0;
        $userPrefs->dash_project_sticker_status = isset($_POST['dash_project_sticker_status']) ? 1 : 0;

		$userPrefs->new_images = isset($_POST['new_images']) ? 1 : 0;

		$userPrefs->dash_project_schedule_getProofStatusR1 = isset($_POST['dash_project_schedule_getProofStatusR1']) ? 1 : 0;
		$userPrefs->dash_project_schedule_getReturnedStatusR1 = isset($_POST['dash_project_schedule_getReturnedStatusR1']) ? 1 : 0;
		$userPrefs->dash_project_schedule_getProofStatusR2 = isset($_POST['dash_project_schedule_getProofStatusR2']) ? 1 : 0;
		$userPrefs->dash_project_schedule_getReturnedStatusR2 = isset($_POST['dash_project_schedule_getReturnedStatusR2']) ? 1 : 0;
		$userPrefs->dash_project_schedule_getFilesToPrinter = isset($_POST['dash_project_schedule_getFilesToPrinter']) ? 1 : 0;

        $userPrefs->dash_project_hi_low_topps_card_id = isset($_POST['dash_project_hi_low_topps_card_id']) ? 1 : 0;

        $userPrefs->dash_project_subset_name_green_when_approved = isset($_POST['dash_project_subset_name_green_when_approved']) ? 1 : 0;
        $userPrefs->dash_project_subset_on_imposition = isset($_POST['dash_project_subset_on_imposition']) ? 1 : 0;
        $userPrefs->dash_project_subset_shipped = isset($_POST['dash_project_subset_shipped']) ? 1 : 0;

		$userPrefs->dash_project_front_images_expected = isset($_POST['dash_project_front_images_expected']) ? 1 : 0;
		$userPrefs->dash_project_back_images_expected = isset($_POST['dash_project_back_images_expected']) ? 1 : 0;
		$userPrefs->dash_project_front_pickups = isset($_POST['dash_project_front_pickups']) ? 1 : 0;
		$userPrefs->dash_project_back_pickups = isset($_POST['dash_project_back_pickups']) ? 1 : 0;
		$userPrefs->dash_project_front_images_received = isset($_POST['dash_project_front_images_received']) ? 1 : 0;
		$userPrefs->dash_project_back_images_received = isset($_POST['dash_project_back_images_received']) ? 1 : 0;
		$userPrefs->dash_project_front_images_missing = isset($_POST['dash_project_front_images_missing']) ? 1 : 0;
		$userPrefs->dash_project_back_images_missing = isset($_POST['dash_project_back_images_missing']) ? 1 : 0;
		$userPrefs->dash_project_pickup_cards = isset($_POST['dash_project_pickup_cards']) ? 1 : 0;
		$userPrefs->dash_project_pickup_cards_f = isset($_POST['dash_project_pickup_cards_f']) ? 1 : 0;
		$userPrefs->dash_project_pickup_cards_b = isset($_POST['dash_project_pickup_cards_b']) ? 1 : 0;

		$userPrefs->dash_project_variables_expected = isset($_POST['dash_project_variables_expected']) ? 1 : 0;
		$userPrefs->dash_project_variables_received = isset($_POST['dash_project_variables_received']) ? 1 : 0;
		$userPrefs->dash_project_variables_missing = isset($_POST['dash_project_variables_missing']) ? 1 : 0;

		$userPrefs->name = $_POST['name'];
		$userPrefs->user_id = $currentByUserId;

		$userPrefs->updateUserPrefs();
		$prefsUpdated = true;
	}
	else if(isset($_GET['reset']))
    {
		$userPrefs->resetUserPrefs();
		Header("Location: userPreferences.php");
	}
	else if (isset($_GET['added_new'])) {
		$prefsUpdated = true;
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
        </style>
	</head>
<body>

     <!-- START CONTAINER -->
 <div id="contatiner">

<?php include('../includes/header.php'); ?>

<?php include('../includes/menu.php'); ?>

<!-- START CONTENT -->
    <div id="content">

<!-- START MAIN CONTEMT -->
    <div id="main_content" class="fullwidth">

    <?php include('message_menu.php'); ?>

<div id="messaging_center">

<h4 class="head" style="display: block; clear: both; padding-top: 15px;">Dashboard View</h4>

<?php if($prefsUpdated) echo "<h6 style='color: red'>Your view has been updated</h6>"; ?>

<form name="prefs" action="" method="post" name="submitPrefs">

	<h6>Name This View</h6>

	View Name: <input style="margin-left: 8px; margin-top: 15px; margin-bottom: 5px;" type="text" <?php if($userPrefs->name) echo "value=\"$userPrefs->name\""; ?> value="<?php echo $userPrefs->name; ?>" name="name"/><br />

	<h6>Dashboard Columns: Main Dashboard</h6>

	<input type="checkbox" <?php if($userPrefs->dash_main_total_cards) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_total_cards; ?>" name="dash_main_total_cards"/> Total Cards <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_total_card_panel_sides) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_total_card_panel_sides; ?>" name="dash_main_total_card_panel_sides"/> Total Card Panel Sides <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_total_approved) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_total_approved; ?>" name="dash_main_total_approved"/> Total Approved <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_total_composed) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_total_composed; ?>" name="dash_main_total_composed"/> Total Composed <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_total_CPS_composed_gross) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_total_CPS_composed_gross; ?>" name="dash_main_total_CPS_composed_gross"/> Total CPS Composed <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_out_for_proof) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_out_for_proof; ?>" name="dash_main_out_for_proof"/> Out For Proof <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_total_images) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_total_images; ?>" name="dash_main_total_images"/> Images Expected <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_images_received) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_received; ?>" name="dash_main_images_received"/> Images Received <br />
	<input type="checkbox" <?php if($userPrefs->dash_main_images_received_rex) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_received_rex; ?>" name="dash_main_images_received_rex"/> Images Received Rex <br />
	<input type="checkbox" <?php if($userPrefs->dash_main_images_missing) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_missing; ?>" name="dash_main_images_missing"/> Images Missing <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_images_missing_rex) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_missing_rex; ?>" name="dash_main_images_missing_rex"/> Images Missing Rex <br />

	<!--<input type="checkbox" <?php if($userPrefs->dash_main_incoming_files) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_incoming_files; ?>" name="dash_main_incoming_files"/> Incoming Files <br />-->

	<input type="checkbox" <?php if($userPrefs->dash_main_images_level1) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_level1; ?>" name="dash_main_images_level1"/> Level 1 Images <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_images_level2) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_level2; ?>" name="dash_main_images_level2"/> Level 2 Images <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_images_level3) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_level3; ?>" name="dash_main_images_level3"/> Level 3 Images <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_images_level4) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_level4; ?>" name="dash_main_images_level4"/> Level 4 Images <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_images_total_pickups) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_total_pickups; ?>" name="dash_main_images_total_pickups"/> Pickups <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_images_retouched) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_retouched; ?>" name="dash_main_images_retouched"/> Images Retouched <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_images_replacements) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_replacements; ?>" name="dash_main_images_replacements"/> Image Replacements <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_pickup_cards) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_pickup_cards; ?>" name="dash_main_pickup_cards"/> Pickup Cards <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_pickup_cards_f) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_pickup_cards_f; ?>" name="dash_main_pickup_cards_f"/> Pickup Cards Front <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_pickup_cards_b) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_pickup_cards_b; ?>" name="dash_main_pickup_cards_b"/> Pickup Cards Back <br />


	<!--<input type="checkbox" <?php if($userPrefs->dash_main_images_total_including_replacement) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_images_total_including_replacement; ?>" name="dash_main_images_total_including_replacement"/> Total Images With Replacements <br />-->

	<input type="checkbox" <?php if($userPrefs->dash_main_subject_lists) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_subject_lists; ?>" name="dash_main_subject_lists"/> Subject Lists <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_rex_contact) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_rex_contact; ?>" name="dash_main_rex_contact"/> Rex Contact <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_topps_contact) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_topps_contact; ?>" name="dash_main_topps_contact"/> Topps Contact <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_abm) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_abm; ?>" name="dash_main_abm"/> Assistant Brand Manager <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_ad) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_ad; ?>" name="dash_main_ad"/> Art Director <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_ld) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_ld; ?>" name="dash_main_ld"/> Designer 1 <br />

	<input type="checkbox" <?php if($userPrefs->dash_main_sle) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_sle; ?>" name="dash_main_sle"/> SL Editor <br />

    <input type="checkbox" <?php if($userPrefs->dash_main_mastered_by) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_mastered_by; ?>" name="dash_main_mastered_by"/> Mastered By <br />

    <input type="checkbox" <?php if($userPrefs->dash_main_num_subsets) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_num_subsets; ?>" name="dash_main_num_subsets"/> Number of Subsets <br />

    <input type="checkbox" <?php if($userPrefs->dash_main_earliest_r1) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_main_earliest_r1; ?>" name="dash_main_earliest_r1"/> Earliest R1 <br />


	<h6>Dashboard Columns: Project Details Dashboard</h6>

    <input type="checkbox" <?php if($userPrefs->dash_project_component_name) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_component_name; ?>" name="dash_project_component_name"/> Component Name <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_card_type) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_card_type; ?>" name="dash_project_card_type"/> Card Type <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_total_cards) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_cards; ?>" name="dash_project_total_cards"/> Total Cards <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_total_card_panel_sides) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_card_panel_sides; ?>" name="dash_project_total_card_panel_sides"/> Total Card Panel Sides <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_total_approved) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_approved; ?>" name="dash_project_total_approved"/> Total Approved <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_total_composed) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_composed; ?>" name="dash_project_total_composed"/> Total CPS Composed <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_billing_composed) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_billing_composed; ?>" name="dash_project_billing_composed"/> Total Composed (billing)<br />

	<input type="checkbox" <?php if($userPrefs->dash_project_out_for_proof) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_out_for_proof; ?>" name="dash_project_out_for_proof"/> Out For Proof <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_total_images) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_images; ?>" name="dash_project_total_images"/> Total Images <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_total_images_received) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_images_received; ?>" name="dash_project_total_images_received"/> Images Received <br />
	<input type="checkbox" <?php if($userPrefs->dash_project_total_images_received_rex) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_images_received_rex; ?>" name="dash_project_total_images_received_rex"/> Images Received Rex <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_total_images_missing) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_images_missing; ?>" name="dash_project_total_images_missing"/> Images Missing <br />
	<input type="checkbox" <?php if($userPrefs->dash_project_total_images_missing_rex) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_total_images_missing_rex; ?>" name="dash_project_total_images_missing_rex"/> Images Missing Rex <br />
	<input type="checkbox" <?php if($userPrefs->dash_project_pickup_sources_received) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_pickup_sources_received; ?>" name="dash_project_pickup_sources_received"/> Pickup Sources Received <br />
	<input type="checkbox" <?php if($userPrefs->new_images) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->new_images; ?>" name="new_images"/> New Images Received <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_text_content) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_text_content; ?>" name="dash_project_text_content"/> Text Received <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_cropster_pending) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_cropster_pending; ?>" name="dash_project_cropster_pending"/> Cropster Available <br />

    <input type="checkbox" <?php if($userPrefs->dash_project_cropster_pending_total) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_cropster_pending_total; ?>" name="dash_project_cropster_pending_total"/> Cropster Pending <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_cropster_pending_f) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_cropster_pending_f; ?>" name="dash_project_cropster_pending_f"/> Crop Rdy FR <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_cropster_pending_b) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_cropster_pending_b; ?>" name="dash_project_cropster_pending_b"/> Crop Rdy BK <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_pickups_expected) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_pickups_expected; ?>" name="dash_project_pickups_expected"/> Pickups Expected <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_pickups_received) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_pickups_received; ?>" name="dash_project_pickups_received"/> Pickups Received <br />

    <input type="checkbox" <?php if($userPrefs->dash_project_hi_low_topps_card_id) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_hi_low_topps_card_id; ?>" name="dash_project_hi_low_topps_card_id"/> Card ID (Low-High) <br />

    <input type="checkbox" <?php if($userPrefs->dash_project_subset_name_green_when_approved) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_subset_name_green_when_approved; ?>" name="dash_project_subset_name_green_when_approved"/> Group Name Green When Approved <br />
    <input type="checkbox" <?php if($userPrefs->dash_project_subset_on_imposition) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_subset_on_imposition; ?>" name="dash_project_subset_on_imposition"/> On Impo <br />
    <input type="checkbox" <?php if($userPrefs->dash_project_subset_shipped) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_subset_shipped; ?>" name="dash_project_subset_shipped"/> Shipped <br />

	<br/><br/>

	<input type="checkbox" <?php if($userPrefs->dash_project_front_images_expected) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_front_images_expected; ?>" name="dash_project_front_images_expected"/> Front Images Expected <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_back_images_expected) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_back_images_expected; ?>" name="dash_project_back_images_expected"/> Back Images Expected <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_front_pickups) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_front_pickups; ?>" name="dash_project_front_pickups"/> Front Pickups <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_back_pickups) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_back_pickups; ?>" name="dash_project_back_pickups"/> Back Pickups <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_front_images_received) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_front_images_received; ?>" name="dash_project_front_images_received"/> Front Images Received <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_back_images_received) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_back_images_received; ?>" name="dash_project_back_images_received"/> Back Images Received <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_front_images_missing) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_front_images_missing; ?>" name="dash_project_front_images_missing"/> Front Images Missing <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_back_images_missing) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_back_images_missing; ?>" name="dash_project_back_images_missing"/> Back Images Missing <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_pickup_cards) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_pickup_cards; ?>" name="dash_project_pickup_cards"/> Pickup Cards <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_pickup_cards_f) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_pickup_cards_f; ?>" name="dash_project_pickup_cards_f"/> Pickup Cards Front <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_pickup_cards_b) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_pickup_cards_b; ?>" name="dash_project_pickup_cards_b"/> Pickup Cards Back <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_variables_expected) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_variables_expected; ?>" name="dash_project_variables_expected"/> Variables Expected <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_variables_received) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_variables_received; ?>" name="dash_project_variables_received"/> Variables Received <br />

	<input type="checkbox" <?php if($userPrefs->dash_project_variables_missing) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_variables_missing; ?>" name="dash_project_variables_missing"/> Variables Missing <br />

    <input type="checkbox" <?php if($userPrefs->dash_project_design_master_status) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_design_master_status; ?>" name="dash_project_design_master_status"/> Design Master <br />

	<br/>
	<input type="checkbox" <?php if($userPrefs->dash_project_schedule_getProofStatusR1) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_schedule_getProofStatusR1; ?>" name="dash_project_schedule_getProofStatusR1"/> R1 Published <br />
	<input type="checkbox" <?php if($userPrefs->dash_project_schedule_getReturnedStatusR1) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_schedule_getReturnedStatusR1; ?>" name="dash_project_schedule_getReturnedStatusR1"/> R1 Returned <br />
	<input type="checkbox" <?php if($userPrefs->dash_project_schedule_getProofStatusR2) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_schedule_getProofStatusR2; ?>" name="dash_project_schedule_getProofStatusR2"/> R2 Published <br />
	<input type="checkbox" <?php if($userPrefs->dash_project_schedule_getReturnedStatusR2) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_schedule_getReturnedStatusR2; ?>" name="dash_project_schedule_getReturnedStatusR2"/> R2 Returned <br />
	<input type="checkbox" <?php if($userPrefs->dash_project_schedule_getFilesToPrinter) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_schedule_getFilesToPrinter; ?>" name="dash_project_schedule_getFilesToPrinter"/> Files to printer <br />

    <input type="checkbox" <?php if($userPrefs->dash_project_sticker_status) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_sticker_status; ?>" name="dash_project_sticker_status"/> Plate Sticker Status <br />

    <input type="checkbox" <?php if($userPrefs->dash_project_frame_status) echo "checked=\"checked\""; ?> value="<?php echo $userPrefs->dash_project_frame_status; ?>" name="dash_project_frame_status"/> Frames <br />

	<input type="hidden" name="id" value="<?php echo $userPrefs->id; ?>">

	<input style="margin-top: 20px !important;" name="submitPrefs" type="submit" class="button2 wide" value="Update"/>

</form>

<br /><a id="resetPrefs" href="userPreferences_view.php?reset=1&id=<?php echo $userPrefs->id; ?>">Delete View</a>

</div> <!-- END MESSAGING CENTER -->

    </div><!-- END MAIN CONTENT -->

</div>
<!-- END CONTENT -->

<?php include('../includes/footer.php'); ?>