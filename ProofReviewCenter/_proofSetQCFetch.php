<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ProofSets.php');
require_once('../ProofReviewCenter/class.ProofSetQCListFuncs.php');

$psRes = ProofSetQCListFuncs::proofSetsAwaitingReview();
$erqRes = ProofSetQCListFuncs::stitchJobsPending();
$oData = array();
$fileNames = array();
$duplicateFileNames = array();

while ($psRow = mysql_fetch_assoc($psRes)) {
    $psRow['error'] = '';
    $projectCode = substr($psRow['file_name'], 0, 6);

    if (!ProofSet::shouldProjectUseERQ($projectCode)) {
        continue;
    }

    if (isset($fileNames[$psRow['file_name']])) {
        $duplicateFileNames[$psRow['file_name']] = true;
    } else {
        $fileNames[$psRow['file_name']] = true;
    }

    $psRow['created_at'] = $psRow['erq_created_at'];
    $psRow['created_by'] = $psRow['erq_created_by'];
    $psRow['status'] = $psRow['erq_status'];

    $oData[] = $psRow;
}

while ($erqRow = mysql_fetch_assoc($erqRes)) {
    $erqRow['id'] = '';
    $erqRow['file_name'] = '';
    $erqRow['num_proof_set_pages'] = '';
    $erqRow['error'] = '';
    $dataRequest = json_decode($erqRow['data_request'], true);

    if ($dataRequest && is_array($dataRequest)) {
        if (!empty($dataRequest['cf'])) {
            if (!empty($dataRequest['cf']['proof_set_data'])) {
                $erqRow['file_name'] = basename($dataRequest['cf']['proof_set_data']['file_path']);
            }

            if (!empty($dataRequest['cf']['proof_set_page_data'])) {
                $erqRow['num_proof_set_pages'] = count($dataRequest['cf']['proof_set_page_data']);
            }
        }
    }

    $projectCode = substr($erqRow['file_name'], 0, 6);

    if (!ProofSet::shouldProjectUseERQ($projectCode)) {
        continue;
    }

    if (isset($fileNames[$erqRow['file_name']])) {
        $duplicateFileNames[$erqRow['file_name']] = true;
    } else {
        $fileNames[$erqRow['file_name']] = true;
    }

    $oData[] = $erqRow;
}

if (count($duplicateFileNames) > 0) {
    foreach ($oData as &$od) {
        if (isset($duplicateFileNames[$od['file_name']])) {
            $od['error'] = 'Duplicate file name on QC review list.';
        }
    }
}

echo json_encode($oData);
