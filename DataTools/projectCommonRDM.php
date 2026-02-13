<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.ProofSetPages.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.SubsetPanels.php');

$projectsT = new Projects();
$proofSetPagesT = new ProofSetPages();
$cardsT = new Cards();

$project = null;
$commonPSP = array();
$allProjects = $projectsT->fetchActiveAndNotShipped('code');

if(!empty($_GET['projectCode'])) {
	$project = $projectsT->fetchByCode($_GET['projectCode']);

	if($project) {
		$commonPSP = $proofSetPagesT->fetchAllCommonsByProject($project->code);

		if(!$User->hasRole('System Administrator') && !$User->hasRole('Rex Coordinator')) {
			die('Insufficient permissions to view page.');
		}

		if(isset($_POST['submit'])) {
			if($_POST['submit'] === 'Create') {
				if($proofSetPageC = $proofSetPagesT->fetchById($_POST['proof_set_page_id'])) {
					if($cardC = $cardsT->fetchByProjectCodeAndToppsCardId($project->code, $_POST['related_topps_card_id'])) {
						$proofSetPageC->createRDMFileStatus($cardC);
					} else {
						throw new Exception('Related card could not be found.');
					}
				} else {
					throw new Exception('PSP could not be found.');
				}
			} else if($_POST['submit'] === 'Update') {
				if($proofSetPageC = $proofSetPagesT->fetchById($_POST['proof_set_page_id'])) {
					$proofSetPageC->updateRDMFileStatus();
				} else {
					throw new Exception('PSP could not be found.');
				}
			}

			header("Location: projectCommonRDM.php?projectCode=".$project->code);
			exit();
		}
	}
}
?>
	<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
	<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Common RDM Mapper</title>
		<script src="../script/jquery-1.9.1.min.js"></script>
		<link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
		<link rel="stylesheet" type="text/css" media="all" href="../css/subset_images_styles.css"/>
		<style>
			.tcid-input { width: 85px; }
			form { display: inline; width: auto; }
		</style>
	</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
	<div id="content">
		<div id="main_content" class="fullwidth">
			<h5>Common RDM Mapper</h5>
			<div>
				<select id="projectCodeSelector">
					<option value="">Projects</option>
					<?php foreach($allProjects as $allProject) { ?>
						<option <?php if($project && $allProject->id == $project->id) echo 'selected'; ?> value="<?php echo $allProject->code; ?>"><?php echo $allProject->code; ?></option>
					<?php } ?>
				</select>
			</div>
			<?php if($project) { ?>
				<div>
					<table>
						<thead>
						<tr>
							<th>TCID</th>
							<th>Panel</th>
							<th>Side</th>
							<th>Version</th>
							<th>Status</th>
							<th>PSP</th>
							<th>RDM</th>
						</tr>
						</thead>
						<tbody>
						<?php foreach($commonPSP as $psp) { ?>
							<tr>
								<td><?php echo $psp->topps_card_id ?></td>
								<td><?php echo $psp->card_panel_code ?></td>
								<td><?php echo $psp->card_panel_side ?></td>
								<td><?php echo $psp->version ?></td>
								<td><?php echo $psp->status ?></td>
								<td><?php echo $psp->id ?></td>
								<td>
									<?php if($rdm = $psp->getRDMFileStatus()) { ?>
										<?php $rdmSubset = $rdm->getSubset(); ?>
										<?php echo $rdm->id ?><br/>
										<?php echo $rdmSubset->name; ?><br/>

										<?php if($rdm->proof_set_page_version < $psp->version) { ?>
											<b>Possibly outdated versions:</b><br/>
											<form action="projectCommonRDM.php?projectCode=<?php echo $project->code ?>" method="post">
												<input type="hidden" value="<?php echo $psp->id; ?>" name="proof_set_page_id"/>
												<input type="submit" name="submit" value="Update"/>
											</form>
										<?php } ?>
									<?php } else { ?>
										<form action="projectCommonRDM.php?projectCode=<?php echo $project->code ?>" method="post">
											<input type="text" class="tcid-input" name="related_topps_card_id" placeholder="Related TCID"/>
											<input type="hidden" value="<?php echo $psp->id; ?>" name="proof_set_page_id"/>
											<input type="submit" name="submit" value="Create"/>
										</form>
									<?php } ?>
								</td>
							</tr>
						<?php } ?>
						</tbody>
					</table>
				</div>
			<?php } ?>
		</div>
	</div>
	<script>
		$(document).ready(function() {
			$('#projectCodeSelector').change(function() {
				window.location = 'projectCommonRDM.php?projectCode=' + $(this).val();
			});
		});
	</script>
<?php include('../includes/footer.php'); ?>