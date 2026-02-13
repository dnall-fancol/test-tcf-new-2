<?php
require_once('../login/loginChecker.php');
require_once('class.ProofDisplayHelper.php');
require_once('../includes/class.ProofSetAdditionalRequests.php');

$projectId = null;
$subsetName = null;
$sideToShow = null;
$typeToShow = null;
$pcUserId = null;
$rejectionStatus = null;
$startRow = (int)$_GET['startRow'];
$endRow = (int)$_GET['endRow'];

if (isset($_GET['Filter'])) {
    if (isset($_GET['project']) && $_GET['project'] != '') {
        $projectCode = $_GET['project'];
        $projectsT = new Projects();
        $project = $projectsT->fetchByCode($projectCode);
        $projectId = $project->id;
    }

    if (isset($_GET['subset']) && $_GET['subset'] != '') {
        $subsetName = $_GET['subset'];
    }

    if (isset($_GET['side'])
        && $_GET['side'] != 'Side'
        && $_GET['side'] != ''
        && in_array($_GET['side'], array('F', 'B'), true)) {
        $sideToShow = $_GET['side'];
    }

    if (isset($_GET['type']) && $_GET['type'] != '') {
        $typeToShow = (int)$_GET['type'];
    }

    if (!empty($_GET['pcUserId'])) {
        $pcUserId = (int)$_GET['pcUserId'];
    }

    if (!empty($_GET['rejectionStatus'])
        && in_array($_GET['rejectionStatus'], array('with_rejections', 'without_rejections'), true)) {
        $rejectionStatus = $_GET['rejectionStatus'];
    }
}

$proofNotesTable = new ProofSetAdditionalRequests();
$proofHelper = new ProofDisplayHelper();

$archiveRes = $proofHelper->get_for_archive(
    $projectId,
    $subsetName,
    $typeToShow,
    $sideToShow,
    $pcUserId,
    $rejectionStatus,
    $startRow,
    $endRow
);

$rows = array();

while ($proofSet = mysql_fetch_assoc($archiveRes)) {
    $row = array();

    $row['id'] = $proofSet['id'];

    $row['Archive'] = '<a target="_blank" href="getProofSetAnnotations.php?id='
        . $proofSet['id']
        . '"><img title="View Proofset in Archive" src="../images/arrow_curve.png"/></a>';

    $row['Anno'] = '<a target="_blank" href="../Dashboard/routing.php?goto_anno_center_from_ps_id='
        . $proofSet['id']
        . '"><img title="View Annotation Center" src="../images/annotation_center.png"/></a>';

    $row['JobJacket'] = '<a target="_blank" href="../ToppsDailySchedule/forwardToJobJacket.php?proofSetId='
        . $proofSet['id']
        . '"><img title="View Job Jacket" src="../images/job_bag.png"/></a>';

    $row['File Name'] = substr($proofSet['file_name'], 0, strpos($proofSet['file_name'], '.'));
    $row['Total'] = $proofSet['numCPS'];
    $row['Approved'] = $proofSet['numCPSApproved'];
    $row['Rejected'] = $proofSet['numCPSRejected'];
    $row['Ret At'] = $proofSet['date_checked_in'];
    $row['Ret By'] = $proofSet['checked_in_by_username'];
    $row['PC'] = $proofSet['production_coordinator'];

    $notesS = array();

    if ($proofSet['has_additional_requests']) {
        $proofNotes = $proofNotesTable->fetchByProofSetId($proofSet['id']);

        foreach ($proofNotes as $note) {
            $notesS[] = $note['request'];
        }
    }

    $row['Notes'] = implode(" - ", $notesS);
    $rows[] = $row;
}

echo json_encode($rows);
