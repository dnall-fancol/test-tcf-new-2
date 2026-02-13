<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');
require_once('../includes/class.ProofSets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../includes/class.Impositions.php');
require_once('PartChangeOrder.php');

if (TCF_APP_ENV === 'PROD') {
    define('IS_EPACE_STAGING', false);
} else {
    define('IS_EPACE_STAGING', true);
}

$jobJacketsT = new JobJackets();
$subsetPanelsT = new SubsetPanels();
$subsetsT = new Subsets();
$proofSetsT = new ProofSets();
$usersT = new Users();

if (!empty($_GET['id']) && $id = intval($_GET['id'])) {
    $jobJacket = $jobJacketsT->fetchById($id);

    if (!$jobJacket) {
        die('There was an error locating this job jacket.');
    }
} else {
    die('There was an error formatting this job jacket request.');
}

$assignee = $jobJacket->assignee();
$jobJacketType = $jobJacket->jobJacketType();
$paceJobPart = $jobJacket->paceJobPart();
$paceJob = $jobJacket->paceJob();
$project = $paceJob->project();
$projectCoordinator = $project->get_coordinator();
$panelRounds = array();

if ($jobJacketType->name === 'Subset' && $paceJobPart->subset_id) {
    $subset = $subsetsT->fetchById($paceJobPart->subset_id);

    if ($subset) {
        foreach ($subset->getPanels() as $subsetPanel) {
            if (!isset($panelRounds[$subsetPanel->panel_code])) {
                $panelRounds[$subsetPanel->panel_code] = 0;
            }

            $latestPanelProof = $proofSetsT->get_latest_proof_for_group($project->code, $subsetPanel->panel_code, $jobJacket->card_panel_side, 'subset', $subset->id);

            if ($latestPanelProof && $latestPanelProof['version'] > $panelRounds[$subsetPanel->panel_code]) {
                $panelRounds[$subsetPanel->panel_code] = $latestPanelProof['version'];
            }
        }
    }
} else if ($jobJacketType->name === 'Board' && $paceJobPart->board_number) {
    $projectBoardsT = new ProjectBoards();
    $projectBoard = $projectBoardsT->fetchByProjectIdAndBoard($project->id, $paceJobPart->board_number);
    if ($projectBoard) {
        $panelCodesInBoard = $projectBoard->getPanelCodes();

        foreach ($panelCodesInBoard as $panelCodeInBoard) {
            if (!isset($panelRounds[$panelCodeInBoard])) {
                $panelRounds[$panelCodeInBoard] = 0;
            }

            $latestPanelProof = $proofSetsT->get_latest_proof_for_group($project->code, $panelCodeInBoard, $jobJacket->card_panel_side, 'board', $paceJobPart->board_number);

            if ($latestPanelProof && $latestPanelProof['version'] > $panelRounds[$panelCodeInBoard]) {
                $panelRounds[$panelCodeInBoard] = $latestPanelProof['version'];
            }
        }
    }
} else if ($jobJacketType->name === 'Imposition' && $paceJobPart->imposition_id) {
    $impos = Imposition::get_by_id($paceJobPart->imposition_id);

    if (count($impos)) {
        $impo = $impos[0];
        $round = $impo->get_current_round($jobJacket->card_panel_side);
        $panelRounds[''] = $round;
    }
}

$jjActivities = $jobJacket->jobJacketActivities();

if (TCF_APP_ENV === 'PROD') {
    $partChangeOrders = array();
    //$partChangeOrders = PartChangeOrder::fetchForPaceJobPart($paceJobPart);
} else {
    $partChangeOrders = array();
}

$annotationCenterLink = $jobJacket->annotationCenterUrl();
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Job Jacket: View</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="job_jackets.css?v=2"/>

        <style type="text/css">
            h5 {
                text-transform: none;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div class="jacket-page-header">
                <h5>
                    View Job Jacket
                    <a class="view-list" href="edit.php?id=<?php echo $jobJacket->id; ?>">Edit</a>
                    <a class="view-list" href="index.php">Back to List</a>
                </h5>
            </div>
            <div>
                <h6>Job Jacket Info</h6>

                <table class="job-jacket-info-table">
                    <tbody>
                    <tr>
                        <th>Project:</th>
                        <td><?php echo $project->code; ?></td>
                        <th><?php echo $jobJacketType->name; ?>:</th>
                        <td><?php echo $paceJobPart->getGroupName(); ?></td>
                        <?php if ($paceJobPart->isBackedByPace()) { ?>
                            <th>Prep Ticket:</th>
                            <td>
                                <a target="_blank"
                                   href="prep-ticket.php?paceJobPartId=<?php echo $paceJobPart->id; ?>">View</a>
                            </td>
                        <?php } ?>
                    </tr>
                    <tr>
                        <th>Job #:</th>
                        <td><?php echo $jobJacket->paceJob()->job_number; ?></td>
                        <th>Part:</th>
                        <td><?php echo $paceJobPart->job_part; ?></td>
                        <?php if ($annotationCenterLink) { ?>
                            <th>Anno Center:</th>
                            <td>
                                <a target="_blank"
                                   href="<?php echo $annotationCenterLink; ?>">View</a>
                            </td>
                        <?php } ?>
                    </tr>
                    <tr>
                        <th>Side:</th>
                        <td><?php echo $jobJacket->card_panel_side; ?></td>
                        <th>PC:</th>
                        <td><?php if ($projectCoordinator) echo $projectCoordinator->getFirstInitialLastName(); ?></td>
                        <th>Assignee</th>
                        <td>
                            <?php
                            if ($assignee) {
                                echo $assignee->getFirstInitialLastName();
                            } else if ($jobJacket->secondary_department) {
                                echo $jobJacket->secondary_department;
                            }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Department</th>
                        <td><?php echo $jobJacket->department()->name; ?></td>
                        <th>Location</th>
                        <td><?php echo $jobJacket->locationName(); ?></td>
                    </tr>
                    <tr>
                        <th>RT Due</th>
                        <td><?php if ($jobJacket->rt_due) echo date('m/d/Y', strtotime($jobJacket->rt_due)); ?></td>
                        <th>Img Lib Due</th>
                        <td><?php if ($jobJacket->image_librarian_due) echo date('m/d/Y', strtotime($jobJacket->image_librarian_due)); ?></td>
                        <th>Data Due</th>
                        <td><?php if ($jobJacket->data_due) echo date('m/d/Y', strtotime($jobJacket->data_due)); ?></td>
                        <th>VDS Due</th>
                        <td><?php if ($jobJacket->vds_due) echo date('m/d/Y', strtotime($jobJacket->vds_due)); ?></td>
                        <th>Proof Due</th>
                        <td><?php if ($jobJacket->proof_due) echo date('m/d/Y', strtotime($jobJacket->proof_due)); ?></td>
                    </tr>
                    <tr>
                        <th>Archived:</th>
                        <td><?php echo ($jobJacket->is_archived) ? 'Yes' : 'No'; ?></td>
                        <th>On Hold:</th>
                        <td><?php $jobJacket->quickOutputJobJacketHoldInfo(); ?></td>
                        <th>Rush:</th>
                        <td><?php echo JobJacketRushEnum::description($jobJacket->is_rush); ?></td>
                        <th>OCA:</th>
                        <td><?php echo ($jobJacket->is_oca) ? 'Yes' : 'No'; ?></td>
                    </tr>
                    <tr>
                        <th rowspan="2">RT/PC Note</th>
                        <td rowspan="2"><?php echo nl2br(htmlspecialchars($jobJacket->note)); ?></td>
                        <th rowspan="2">VDS/QC Note</th>
                        <td rowspan="2"><?php echo nl2br(htmlspecialchars($jobJacket->note_vds_qc)); ?></td>
                        <!--<th>Raw Folder:</th>
                        <td style="vertical-align: baseline; color: -webkit-link; cursor: pointer; text-decoration: underline;"
                            id="verify_raw_folder">Verify
                        </td>-->
                    </tr>
                    <tr>
                        <th>Licensor:</th>

                        <?php if ($paceJobPart->subset_id != '') { ?>
                            <td style="vertical-align: baseline;">
                                <?php $side = ($jobJacket->card_panel_side == 'F') ? "FR" : "BK"; ?>
                                <a target="_blank"
                                   href="../Dashboard/Licensor.php?project_id=<?php echo $project->id; ?>&subset_id=<?php echo $paceJobPart->subset_id; ?>&side=<?php echo $side; ?> ">View</a>
                            </td>
                        <?php } ?>
                    </tr>
                    </tbody>
                </table>
            </div>
            <div>
                <h6>Proof Rounds</h6>

                <table class="job-jacket-rounds-table">
                    <thead>
                    <?php if ($jobJacketType->name !== 'Imposition') { ?>
                        <th>Panel Code</th><?php } ?>
                    <th>Proof Round #</th>
                    </thead>
                    <tbody>
                    <?php foreach ($panelRounds as $panelCode => $panelRound) { ?>
                        <tr>
                            <?php if ($jobJacketType->name !== 'Imposition') { ?>
                                <td><?php echo $panelCode; ?></td><?php } ?>
                            <td><?php echo $panelRound; ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>

            <?php if (count($partChangeOrders)) { ?>
                <div>
                    <h6>Work Orders</h6>

                    <table class="job-jacket-rounds-table">
                        <thead>
                        <th>Description</th>
                        </thead>
                        <tbody>
                        <?php foreach ($partChangeOrders as $partChangeOrder) { ?>
                            <tr>
                                <td>
                                    <a target="_blank"
                                       href="work-order.php?changeOrderId=<?php echo $partChangeOrder->getChangeOrderId(); ?>">
                                        <?php echo $partChangeOrder->getDescription(); ?>
                                    </a>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>

            <div>
                <h6>Job Jacket Activity</h6>

                <table class="job-jacket-activities-table">
                    <thead>
                    <tr>
                        <th>Description</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($jjActivities as $jjActivity) { ?>
                        <?php
                        $jjaDepartment = $jjActivity->department();
                        $jjaAssignee = $jjActivity->assignee();
                        $jjaCreator = $jjActivity->creator();
                        $operationDesc = $jjActivity->operation;

                        if ($operationDesc === 'unhold') {
                            $operationDesc = 'release hold';
                        }
                        ?>
                        <tr>
                            <td><?php echo $jjActivity->description(); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="assets/jquery-1.9.1.min.js"></script>
    <script type="text/javascript" src="../script/moment2.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert-dev.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css"/>
    <script>
        $(document).ready(function () {
            $("#verify_raw_folder").on("click", function () {
                swal({
                    title: "Checking!",
                    //text: "Please check the Folder.",
                    type: "info",
                    timer: 3000,
                    showConfirmButton: false
                }, function () {

                });
                $.ajax({
                    type: "POST",
                    url: "_actionVerifyImagesRaw.php",
                    data: "project_code=<?php echo $project->code; ?>&type_jj=<?php echo $jobJacketType->name ?>&type_name=<?php echo $paceJobPart->getGroupName() ?>",
                    dataType: "json",
                    success: function (data) {

                        if (data['images'].length > 0) {
                            swal({
                                title: "File(s) Need Attention!",
                                type: "error",
                                timer: 100,
                                showConfirmButton: false,
                                showCancelButton: true,

                                inputType: 'textarea',
                                inputPlaceholder: '',
                                inputValue: '',
                            }, function () {

                                $('.sweet-alert fieldset textarea').remove();
                                $('.sweet-alert fieldset').append('<textarea id="not_staged_result" name="not_staged_result_class" style="width: 445px;height: 130px;" rows="5" cols="33">' + data['images'] + '</textarea>');

                            });
                        } else {
                            swal({
                                title: "Success All Staged!",
                                type: "success",
                                timer: 8000,
                                showConfirmButton: false,
                                showCancelButton: true,
                            }, function () {
                                swal.close();
                            });
                        }
                    }
                });
            });
        });
    </script>

<?php include('../includes/footer.php'); ?>