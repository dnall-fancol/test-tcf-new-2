<?php
require_once('../includes/class.Users.php');
require_once('../includes/class.Projects.php');
require_once('../Dashboard/DashMiscInfo.php');
require_once('../Dashboard/class.DashboardMain.php');
require_once('../includes/class.ToppsDailyScheduleRows.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');
require_once('../includes/class.DashCronAPI.php');

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

function refreshProject($projectId)
{
    $projectsTable = new Projects();

    if (!$project = $projectsTable->fetchById($projectId)) {
        return;
    }

    $cy = $project->parseCY();

    mysql_query("UPDATE projects SET dt_last_dash_refresh=NOW(), cy={$cy} WHERE id=" . $project['id']);

    $individualProject = new IndividualProject($project->id, $project->code, true);

    $checkIfProjectRowRes = mysql_query("SELECT project_code
                                         FROM project_status
                                         WHERE project_code='{$project['code']}'");

    if ($individualProject->earliest_r1_proofs) {
        $earliestR1Proofs = "'{$individualProject->earliest_r1_proofs}'";
    } else {
        $earliestR1Proofs = "null";
    }

    if (mysql_num_rows($checkIfProjectRowRes)) {
        mysql_query("UPDATE
                        project_status
                     SET
                        dash_total_cards='{$individualProject->numTotalCards}',
                        dash_total_card_panel_sides='{$individualProject->numTotalPanelSides}',
                        dash_total_approved='{$individualProject->numApprovedCombined}',
                        dash_total_composed='{$individualProject->numComposedCombined}',
                        dash_out_for_proof='{$individualProject->numOutForProofCombined}',
                        dash_total_images='{$individualProject->numImagesCombined}',
                        dash_images_received='{$individualProject->numImagesCombinedReceived}',
                        full_composed='{$individualProject->fullComposed}',
                        pickup_cards='{$individualProject->pickupCards}',
                        pickup_cards_f='{$individualProject->pickupCardsF}',
                        pickup_cards_b='{$individualProject->pickupCardsB}',
                        totalImagesReceivedRex='{$individualProject->totalImagesReceivedRex}',
                        dash_project_pickup_sources_received='{$individualProject->dash_project_pickup_sources_received}',
                        earliest_r1_proofs={$earliestR1Proofs},
                        dash_stamp_updated=NOW()
                     WHERE
                        project_code='{$project['code']}'");
    } else {
        mysql_query("INSERT INTO
                        project_status
                     SET
                        project_code='{$project['code']}',
                        dash_total_cards='{$individualProject->numTotalCards}',
                        dash_total_card_panel_sides='{$individualProject->numTotalPanelSides}',
                        dash_total_approved='{$individualProject->numApprovedCombined}',
                        dash_total_composed='{$individualProject->numComposedCombined}',
                        dash_out_for_proof='{$individualProject->numOutForProofCombined}',
                        dash_total_images='{$individualProject->numImagesCombined}',
                        dash_images_received='{$individualProject->numImagesCombinedReceived}',
                        full_composed='{$individualProject->fullComposed}',
                        pickup_cards='{$individualProject->pickupCards}',
                        pickup_cards_f='{$individualProject->pickupCardsF}',
                        pickup_cards_b='{$individualProject->pickupCardsB}',
                        totalImagesReceivedRex='{$individualProject->totalImagesReceivedRex}',
                        earliest_r1_proofs={$earliestR1Proofs},
                        dash_project_pickup_sources_received='{$individualProject->dash_project_pickup_sources_received}'");
    }

    $tdsRowsClass = new ToppsDailyScheduleRows();
    $tdsProjectImpositionRows = $tdsRowsClass->fetchByProjectId($project['id'], 'imposition');

    foreach ($tdsProjectImpositionRows as $tdsImpoRow) {
        new ToppsDailyScheduleRowUpdater($tdsImpoRow['project_id'], null, $tdsImpoRow['imposition_id'], $tdsImpoRow['imposition_name']);
    }


    $paceJobsT = new PaceJobs();
    $paceJob = $paceJobsT->fetchByProjectId($projectId);

    if ($paceJob) {
        setJobJacketsAdditionalDataImposition($paceJob, $individualProject);
    }

    CardPanelSide::$cps_cache = array();
    CardPanelSide::$_getAllCardPanelSidesGroupCache = array();
    CardPanelSide::$proof_set_cache = array();

    DashCronAPI::remove_refresh_queue_entry_by_project($project['id']);
}

function setJobJacketsAdditionalDataImposition(PaceJob $paceJob, IndividualProject $individualProject)
{
    $resImpo = mysql_query("SELECT id, name FROM imposition WHERE project_id={$paceJob->project_id}");
    $paceJobPartsT = new PaceJobParts();
    $jobJacketsT = new JobJackets();
    $usersT = new Users();
    $userNotAssigned = $usersT->fetchByUserName('not_assigned');

    while ($rowImpo = mysql_fetch_assoc($resImpo)) {
        $paceJobPart = $paceJobPartsT->fetchByPaceJobAndImpositionId($paceJob->id, $rowImpo['id']);

        if ($paceJobPart) {
            $jobJackets = $jobJacketsT->fetchAllByPaceJobPartId($paceJobPart->id);

            foreach ($jobJackets as $jobJacket) {
                $jobJacket->name_description = $rowImpo['name'];
                $jobJacket->correction_quantity = new Zend_Db_Expr('NULL');

                if (isset($individualProject->impoStats[$rowImpo['id']])) {
                    $jobJacket->correction_quantity = 0;
                    $rowImpo['id'] = (int)$rowImpo['id'];

                    if ($jobJacket->card_panel_side === 'F') {
                        if ($individualProject->impoStats[$rowImpo['id']]['numRejectedFront'] > 0) {
                            $jobJacket->correction_quantity = $individualProject->impoStats[$rowImpo['id']]['numRejectedFront'];
                        } else if ($individualProject->impoStats[$rowImpo['id']]['numNeverProofedFront'] > 0) {
                            $jobJacket->correction_quantity = $individualProject->impoStats[$rowImpo['id']]['numNeverProofedFront'];
                        }

                        $jobJacket->annotation_category_count = count($individualProject->impoStats[$rowImpo['id']]['annotationCategoriesF']);
                    } else if ($jobJacket->card_panel_side === 'B') {
                        if ($individualProject->impoStats[$rowImpo['id']]['numRejectedBack'] > 0) {
                            $jobJacket->correction_quantity = $individualProject->impoStats[$rowImpo['id']]['numRejectedBack'];
                        } else if ($individualProject->impoStats[$rowImpo['id']]['numNeverProofedBack'] > 0) {
                            $jobJacket->correction_quantity = $individualProject->impoStats[$rowImpo['id']]['numNeverProofedBack'];
                        }

                        $jobJacket->annotation_category_count = count($individualProject->impoStats[$rowImpo['id']]['annotationCategoriesB']);
                    }
                }

                $jobJacket->save();
                $jobJacket->createJobJacketLocTDSNote($userNotAssigned);
                $jobJacket->createJobJacketHoldTDSNote($userNotAssigned);
            }
        }
    }
}
