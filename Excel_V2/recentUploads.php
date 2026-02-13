<?php
	require_once('../includes/config.inc.php');
	require_once('../includes/class.SubjectLists.php');
	require_once('../includes/class.Subsets.php');
	$subjectListsTable = new SubjectLists();
	$subsetsTable = new Subsets();
	
	if(isset($_REQUEST['slId']))
	{
		$SLid = $_REQUEST['slId'];
		$subjectLists = $subjectListsTable->fetchAllById($SLid);
	}	
	else
	{
		$SLid = null;
		$subjectLists = $subjectListsTable->fetchRecentUploadsWithChanges(15);
	}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>Topps Card Factory :: Recent Subject List Upload Changes</title>        
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>    
        <link rel="stylesheet" type="text/css" media="all" href="DashStyle.css"/> 
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <style type="text/css">
		h6 { font-size: 12px; text-transform: none; display: block; margin-bottom: 0px !important; }
		h5 { margin-bottom: 0px !important; color: #067EBD }
		.subjectListEntriesChanged span { margin-right: 10px !important; }
		</style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
    <div id="main_content" class="fullwidth">
			<h4>Recent subject list uploads with database changes</h4>
			<?php foreach($subjectLists as $subjectList) { ?>
								
				<div class='subjectListHolder'>
				
					<div class='subjectListHeading'>
						<h5 id="<?php echo $subjectList['project_id']; ?>"><?php echo substr($subjectList['file_name'], 0 , -4); ?></h5>
					</div>
					
					<div class='subjectListEntriesChanged'>
						
						<?php 
				
							$ChangedArr = json_decode($subjectList['import_log'], true);
							
							if(count($ChangedArr['PickupImageErrors']) > 0)
							{							
								echo "<h6>Pickup Images Not Setup</h6>";
								
								foreach($ChangedArr['PickupImageErrors'] as $alteredCardSubject)
								{
									$subsetWithError = $subsetsTable->fetchById($alteredCardSubject['subset_id']);
									echo "<span>Subset: {$subsetWithError['name']}</span>
										<span>Panel: {$alteredCardSubject['panel']}</span> 
										<span>Side: {$alteredCardSubject['side']}</span><br/>";
								}
							}
							
							if(count($ChangedArr['CardInactiveSubjects']) > 0)
							{							
								echo "<h6>Subjects Made Inactive</h6>";
								
								foreach($ChangedArr['CardInactiveSubjects'] as $alteredCardSubject)
								{
									if(isset($alteredCardSubject['subset'])) { 
										$subset = $subsetsTable->fetchById($alteredCardSubject['subset']); } 
									else { $subset['name'] = "No Subset Name Defined"; }
									
									echo "<span>Card ID: {$alteredCardSubject['topps_card_id']}</span>
										<span>Subset: {$subset['name']}</span>
										<span>Changed To: {$alteredCardSubject['inactive']}</span> 
										<span>Player: {$alteredCardSubject['player_first_name']} {$alteredCardSubject['player_last_name']}</span><br/>";
								}
							}
							
							if(count($ChangedArr['CardSubjects']) > 0)
							{							
								echo "<h6>Card Subject Changes</h6>";
								
								foreach($ChangedArr['CardSubjects'] as $alteredCardSubject)
								{
									echo "<span>ToppsID: {$alteredCardSubject['topps_card_id']}</span> <span>Subject Number: {$alteredCardSubject['subject_id']}</span> <span>Plate: {$alteredCardSubject['plate_id']}</span> <span>Change Type: " . ucfirst($alteredCardSubject['changeType']) . "</span> <span>First Name: {$alteredCardSubject['player_first_name']}</span> <span>Last Name: {$alteredCardSubject['player_last_name']}</span><br/>";
								}
							}
							
							if(count($ChangedArr['PickupImages']) > 0)
							{							
								echo "<h6>Specific Pickup Image Changes</h6>";
								
								foreach($ChangedArr['PickupImages'] as $alteredPickupImage)
								{
									echo "<span>ToppsID: {$alteredPickupImage['topps_card_id']}</span> <span>Side Altered: " . ucfirst($alteredPickupImage['changeType']) . "</span> <span>New Pickup: {$alteredPickupImage['changePickup']}</span><br/>";
								}
							}
							
							if(count($ChangedArr['PickupImages']) == 0 
								&& count($ChangedArr['CardSubjects']) == 0 
								&& count($ChangedArr['PickupImageErrors']) == 0
								&& count($ChangedArr['CardInactiveSubjects']) == 0)
								echo "<span>No subjects, inactives, or image information was updated. </span> <br/>";
				
						?>
					</div>
				</div>
			<?php } ?>
    </div>
</div>

<?php include('../includes/footer.php'); ?>