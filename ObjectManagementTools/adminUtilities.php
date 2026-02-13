<?php require_once('../login/loginChecker.php'); ?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Admin Utilities</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" href="ui/styles.css"/>
        <style type="text/css">
            #main_content a {
                text-decoration: none;
                color: #067EBD;
            }

            #main_content a:hover {
                text-decoration: underline;
            }

            #main_content h5 {
                margin-bottom: 0;
            }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<?php if($User->has_perm('Project Management') || $User->has_perm('Card Management') || $User->hasRole('Prepress Supervisor')) { ?>
<div id="content">
        <div id="main_content" class="fullwidth">
            <h4>Admin Utilities</h4>

            <h5>Proofs</h5>
            <a target="_blank" href="../Dashboard/annoCategoryRequests.php">Annotation Category Requests</a><br/>
            <a target="_blank" href='../ProofReviewCenter/AnnotationGroups.php'>Annotation Queries</a> <br/>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../ProofReviewCenter/unpublishProof.php'>Unpublish proofset</a> <br/><?php } ?>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../ProofReviewCenter/EditAnnotationCategories.php'>Edit Standard Annotations</a> <br/><?php } ?>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../DataTools/projectCommonRDM.php'>Common Card RDM Mapper</a> <br/><?php } ?>

            <h5>Cropping</h5>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href="../Cropster/Cropster_V2.php" >Cropster V2</a><br/><?php } ?>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../DataTools/setCardImageHideFromCropster.php'>Hide image from copster</a> <br/><?php } ?>

            <h5>Data/Variables/Pickups</h5>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../DataTools/compositionDataSetDriver.php'>Create Composition Data Set</a> <br/><?php } ?>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../DataTools/getImpoDataForPrintingPlateStickers.php'>Get Imposition Data for Printing Plate Stickers</a> <br/><?php } ?>
            <a target="_blank" href='../DataRepository/dataRepositoryDistributor.php'>Repository Distributor</a> <br/>
            <a target="_blank" href='../DataTools/pickupPerformer.php'>Pickup Performer</a> <br/>
            <a target="_blank" href='../ObjectManagementTools/dataRequestCenter.php'>Data Request Center</a> <br/>
            <a target="_blank" href='../DataTools/definevitalsparser.php'>Define Vitals Parser</a> <br/>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../DataTools/pickupCardPanelData.php'>Pickup Frames, Logos & Orientations</a> <br/><?php } ?>

            <h5>Other</h5>
            <?php if(($User->is_rex_user() && $User->has_perm('CSR')) || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../Dashboard/budgetStatus.php'>Billing Preview</a> <br/><?php } ?>
            <a target="_blank" href='../Dashboard/SubsetBillingReport.php'>Subset Billing Report</a> <br/>
            <a target="_blank" href='../Excel_V2/project_setup_with_sl.php'>Create project from SL</a> <br/>
            <a target="_blank" href='../ObjectManagementTools/deleteSubset.php'>Delete Subset</a> <br/>
            <a target="_blank" href='../ObjectManagementTools/multiDesignMapper.php'>Design Subset Mapper</a> <br/>
            <a target="_blank" href='../ObjectManagementTools/EditVendors.php'>Edit Retouch Vendors</a> <br/>
            <a target="_blank" href='../JobJackets'>Job Jackets</a> <br/>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../Pace/managePaceJobs.php'>Manage Pace Jobs</a> <br/><?php } ?>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../includes/panel_locker_main.php'>Panel Locker</a> <br/><?php } ?>
            <a target="_blank" href='../ObjectManagementTools/pickupFrames.php'>Pickup Frames</a> <br/>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a target="_blank" href='../ProofReviewCenter/ScatterCreator.php'>Scatter Creator</a> <br/><?php } ?>
            <a target="_blank" href='../Dashboard/subjectSearch.php'>Subject Search</a> <br/>
            <a target="_blank" href='../Dashboard/VdsDuplicate.php'>VDF Duplicate Tool</a> <br/>
            <?php if($User->is_rex_user() || $User->hasRole('Prepress Supervisor')) { ?><a href='../ObjectManagementTools/flushHosts.php'>Flush Hosts</a> <br/><?php } ?>
        </div>
</div>
<?php } ?>
<?php include('../includes/footer.php'); ?>
