<?php

require_once '../login/loginChecker.php';
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');
require_once('../includes/class.JobJackets.php');

$tdsRowsT = new ToppsDailyScheduleRows();
$tdsRowId = (int)$_POST['tdsRowId'];
$proofDueDateTime = strtotime($_POST['proofDueDate']);
$side = ($_POST['side'] === 'F' || $_POST['side'] === 'B') ? $_POST['side'] : null;

$allowedToUpdateProofDue = JobJacket::allowedToUpdateJJInlineDates($User);

if (!$allowedToUpdateProofDue) {
    throw new Exception("Unable to update Proof due.");
}

if ($tdsRowId && $proofDueDateTime && $side) {
    $tdsRow = $tdsRowsT->fetchById($tdsRowId);

    if ($tdsRow) {
        $proofDueDate = date('Y-m-d', $proofDueDateTime);
        $paceJobsT = new PaceJobs();
        $paceJob = $paceJobsT->fetchByProjectId($tdsRow->project_id);

        if ($paceJob) {
            $jpT = new PaceJobParts();
            $part = null;

            if ($tdsRow->group_type === ToppsDailyScheduleRowGroupType::Subset) {
                $part = $jpT->fetchByPaceJobAndSubsetID($paceJob->id, $tdsRow->subset_id);
            } else if ($tdsRow->group_type === ToppsDailyScheduleRowGroupType::Board) {
                $part = $jpT->fetchByPaceJobAndBoardNo($paceJob->id, $tdsRow->board);
            } else if ($tdsRow->group_type === ToppsDailyScheduleRowGroupType::Imposition) {
                $part = $jpT->fetchByPaceJobAndImpositionId($paceJob->id, $tdsRow->imposition_id);
            }

            if ($part) {
                $jobJacketsT = new JobJackets();
                $jobJacket = $jobJacketsT->fetchByPaceJobIdAndCardPanelSide($part->id, $side);

                if ($jobJacket && $proofDueDate != $jobJacket->proof_due) {
                    $jobJacketActivitiesT = new JobJacketActivities();

                    $jobJacketActivitiesT->insert(array(
                        'created_by' => $_SESSION['Login']['UserID'],
                        'job_jacket_id' => $jobJacket->id,
                        'department_id' => ($jobJacket->department_id) ? $jobJacket->department_id : new Zend_Db_Expr('NULL'),
                        'assigned_user_id' => ($jobJacket->assigned_user_id) ? $jobJacket->assigned_user_id : new Zend_Db_Expr('NULL'),
                        'note' => ($jobJacket->note) ? $jobJacket->note : new Zend_Db_Expr('NULL'),
                        'note_vds_qc' => ($jobJacket->note_vds_qc) ? $jobJacket->note_vds_qc : new Zend_Db_Expr('NULL'),
                        'rt_due' => ($jobJacket->rt_due) ? $jobJacket->rt_due : new Zend_Db_Expr('NULL'),
                        'correction_quantity' => ($jobJacket->correction_quantity) ? $jobJacket->correction_quantity : new Zend_Db_Expr('NULL'),
                        'proof_due' => $proofDueDate,
                        'operation' => 'vds change',
                    ));

                    $sendProofDueChangedEmail = $jobJacket->proof_due;
                    $jobJacket->proof_due = $proofDueDate;
                    $jobJacket->save();
                    $jobJacket->sendProofDueChangedEmail($User, $sendProofDueChangedEmail);

                    $tdsRowUpdater = new ToppsDailyScheduleRowUpdater($tdsRow->project_id, $tdsRow->subset_id,
                        $tdsRow->imposition_id, $tdsRow->imposition_name, $tdsRow->board);

                    $tdsRow->refresh();
                    echo $tdsRow->generate_html();
                }
            }
        }
    }
}
