<?php

require_once '../login/loginChecker.php';
require_once '../includes/class.JobJackets.php';

if (isset($_GET['tdsRowId'])) {
    require_once '../includes/class.ToppsDailyScheduleRows.php';

    $tdsRowId = null;

    if (!empty($_GET['tdsRowId'])) {
        $tdsRowId = (int)$_GET['tdsRowId'];
    }

    if (!$tdsRowId) {
        die("Error parsing TDS row id.");
    }

    $tdsRowsT = new ToppsDailyScheduleRows();
    $tdsRow = $tdsRowsT->fetchById($tdsRowId);

    if (!$tdsRow) {
        die("Error finding TDS row.");
    }

    $jobsT = new PaceJobs();
    $job = $jobsT->fetchByProjectId($tdsRow->project_id);

    if (!$job) {
        die("Error finding job.");
    }

    $jobPartsT = new PaceJobParts();
    $epaceJobPart = null;

    if ($tdsRow->group_type === ToppsDailyScheduleRowGroupType::Subset) {
        $epaceJobPart = $jobPartsT->fetchByPaceJobAndSubsetID($job->id, $tdsRow->subset_id);
    } else if ($tdsRow->group_type === ToppsDailyScheduleRowGroupType::Board) {
        $epaceJobPart = $jobPartsT->fetchByPaceJobAndBoardNo($job->id, $tdsRow->board);
    } else if ($tdsRow->group_type === ToppsDailyScheduleRowGroupType::Imposition) {
        $epaceJobPart = $jobPartsT->fetchByPaceJobAndImpositionId($job->id, $tdsRow->imposition_id);
    }

    if (!$epaceJobPart) {
        die("Error finding job part.");
    }

    Header("Location: ../JobJackets/index.php?filters[department_id]=&filters[job_jacket_type_id]=&filters[assignee_user_id]=all&filters[project_id]={$job->project_id}&filters[job_part]={$epaceJobPart->job_part}&filters[job_jacket_status]=active&filters[job_jacket_hold]=either&filters[job_jacket_rush]=all&filters[job_jacket_oca]=either&filters[description]=&filters[numToShowEntries]=25&Filters=Search");
    exit();
} else if (isset($_GET['proofSetId'])) {
    require_once '../ProofReviewCenter/class.Proof.php';

    $proofSetId = null;

    if (!empty($_GET['proofSetId'])) {
        $proofSetId = (int)$_GET['proofSetId'];
    }

    if (!$proofSetId) {
        die("Error parsing PS id.");
    }

    $proof = Proof::load($proofSetId);

    if (!$proof) {
        die("No proof found.");
    }

    $jobJacket = null;
    $paceJob = null;
    $paceJobPart = null;
    $proof->get_proofed_by();

    if ($proof->proof_by_ident) {
        $jobJacketsT = new JobJackets();
        $paceJobT = new PaceJobs();
        $paceJobPartT = new PaceJobParts();
        $paceJob = $paceJobT->fetchByProjectId($proof->project_id);

        if ($paceJob) {
            if ($proof->proof_set_type_name === 'subset') {
                $paceJobPart = $paceJobPartT->fetchByPaceJobAndSubsetID($paceJob->id, $proof->proof_by_ident);
            } else if ($proof->proof_set_type_name === 'board') {
                $paceJobPart = $paceJobPartT->fetchByPaceJobAndBoardNo($paceJob->id, $proof->proof_by_ident);
            } else if ($proof->proof_set_type_name === 'imposed' && $proof->imposition_id) {
                $paceJobPart = $paceJobPartT->fetchByPaceJobAndImpositionId($paceJob->id, $proof->imposition_id);
            }

            if ($paceJobPart) {
                $jobJacket = $jobJacketsT->fetchByPaceJobIdAndCardPanelSide($paceJobPart->id, $proof->card_panel_side);
            }
        }
    }

    if (!$jobJacket || !$paceJob || !$paceJobPart) {
        die("Error finding job jacket.");
    }

    header("Location: ../JobJackets/show.php?id={$jobJacket->id}");
    //header("Location: ../JobJackets/show.php?filters[department_id]=&filters[job_jacket_type_id]=&filters[assignee_user_id]=all&filters[project_id]={$paceJob->project_id}&filters[job_part]={$paceJobPart->job_part}&filters[job_jacket_status]=active&filters[job_jacket_hold]=either&filters[job_jacket_rush]=all&filters[job_jacket_oca]=either&filters[description]=&filters[numToShowEntries]=25&Filters=Search");
    exit();
}
