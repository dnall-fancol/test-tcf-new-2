<?php

require_once('../includes/class.Users.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../Dashboard/DashMiscInfo.php');
require_once('../Dashboard/class.IndividualBoard.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../includes/class.EightyPercentImageReports.php');
require_once('../includes/class.JobJackets.php');
require_once('../Dashboard/class.EightyPercentImages.php');

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

function refreshBoard($projectId, $board)
{
    ScheduleQuickDateFuncs::clearCacheForBoard($projectId, $board);
    $projectBoardsT = new ProjectBoards();
    $projectBoardsT->fetchByProjectIdAndBoard($projectId, $board, true);
    CardImagesNoZ::$storeImagesExaminedCache = false;
    $individualBoard = new IndividualBoard($projectId, $board, true);

    $resBoardStatus = mysql_query($individualBoard->cacheSql);
    $rowBoardStatus = mysql_fetch_assoc($resBoardStatus);

    $checkIfBoardRowRes = mysql_query("SELECT
                                            project_id,
                                            board
                                         FROM
                                            board_status
                                         WHERE
                                            project_id={$projectId}
										    AND board={$board}");

    // schedule_frameAssigned='{$individualBoard->schedule_frameAssigned}',

    $schedule_vars = "schedule_getBoardVariablesStatus='{$individualBoard->schedule_getBoardVariablesStatus}',
                        schedule_getSubjectListStatus='{$individualBoard->schedule_getSubjectListStatus}',
                        schedule_getFilesToPrinter='{$individualBoard->schedule_getFilesToPrinter}',
                        schedule_imagesSent='{$individualBoard->schedule_imagesSent}',
                        schedule_getReturnedStatusR2='{$individualBoard->schedule_getReturnedStatusR2}',
                        schedule_getProofStatusR2='{$individualBoard->schedule_getProofStatusR2}',
                        schedule_getReturnedStatusR1='{$individualBoard->schedule_getReturnedStatusR1}',
                        schedule_getProofStatusR1='{$individualBoard->schedule_getProofStatusR1}',
                        schedule_getImposedStatusR1='{$individualBoard->schedule_getImposedStatusR1}'";

    $tdsDateDueSql = ($individualBoard->tds_date_due) ? "'{$individualBoard->tds_date_due}'" : 'null';
    $tdsDateDueBackSql = ($individualBoard->tds_date_due_back) ? "'{$individualBoard->tds_date_due_back}'" : 'null';

    $to_update = "
        dash_total_cards='{$individualBoard->subsetInfoArr['totalCards']}',
        dash_total_card_panel_sides='{$individualBoard->subsetInfoArr['totalCardPanelSides']}',
        dash_total_approved='{$individualBoard->subsetInfoArr['totalApproved']}',
        dash_total_imposed='{$individualBoard->subsetInfoArr['totalImposed']}',
        dash_total_on_imposition='{$individualBoard->subsetInfoArr['totalOnImposition']}',
        dash_total_shipped='{$individualBoard->subsetInfoArr['totalShipped']}',
        dash_total_composed='{$individualBoard->subsetInfoArr['totalComposed']}',
        dash_total_billing_composed='{$individualBoard->subsetInfoArr['totalBillingComposed']}',
        dash_out_for_proof='{$individualBoard->subsetInfoArr['totalOutForProof']}',
        dash_total_images='{$individualBoard->subsetInfoArr['totalImages']}',
        dash_images_received='{$individualBoard->subsetInfoArr['totalImagesReceived']}',
        dash_card_type='{$individualBoard->subsetInfoArr['cardType']}',
        dash_text_content_status='{$individualBoard->subsetInfoArr['textContent']}',
        dash_cropster_pending='{$individualBoard->subsetInfoArr['cropsterPending']}',
        dash_cropster_pending_total='{$individualBoard->subsetInfoArr['cropsterPending_total']}',
        dash_cropster_pending_f='{$individualBoard->subsetInfoArr['cropsterPending_f']}',
        dash_cropster_pending_b='{$individualBoard->subsetInfoArr['cropsterPending_b']}',
        dash_pickups_expected='{$individualBoard->subsetInfoArr['pickupImagesExpected']}',
        dash_pickups_received='{$individualBoard->subsetInfoArr['pickupImagesReceived']}',
        front_images_expected='{$individualBoard->subsetInfoArr['front_images_expected']}',
        back_images_expected='{$individualBoard->subsetInfoArr['back_images_expected']}',
        front_pickups='{$individualBoard->subsetInfoArr['front_pickups']}',
        back_pickups='{$individualBoard->subsetInfoArr['back_pickups']}',
        front_images_received='{$individualBoard->subsetInfoArr['front_images_received']}',
        back_images_received='{$individualBoard->subsetInfoArr['back_images_received']}',
        front_images_missing='{$individualBoard->subsetInfoArr['front_images_missing']}',
        back_images_missing='{$individualBoard->subsetInfoArr['back_images_missing']}',
        front_images_ready_comp='{$individualBoard->subsetInfoArr['front_images_ready_comp']}',
        back_images_ready_comp='{$individualBoard->subsetInfoArr['back_images_ready_comp']}',
        pickup_cards='{$individualBoard->subsetInfoArr['pickupCards']}',
        pickup_cards_f='{$individualBoard->subsetInfoArr['pickupCardsF']}',
        pickup_cards_b='{$individualBoard->subsetInfoArr['pickupCardsB']}',
        dash_project_pickup_sources_received='{$individualBoard->subsetInfoArr['dash_project_pickup_sources_received']}',
        dash_project_pickup_sources_received_front='{$individualBoard->subsetInfoArr['dash_project_pickup_sources_received_front']}',
        dash_project_pickup_sources_received_back='{$individualBoard->subsetInfoArr['dash_project_pickup_sources_received_back']}',
        new_images='{$individualBoard->subsetInfoArr['new_images']}',
        new_images_front='{$individualBoard->subsetInfoArr['new_images_front']}',
        new_images_back='{$individualBoard->subsetInfoArr['new_images_back']}',
        dash_hi_low_topps_card_id='{$individualBoard->subsetInfoArr['dash_hi_low_topps_card_id']}',
        num_rejected_front='{$individualBoard->subsetInfoArr['num_rejected_front']}',
        num_rejected_back='{$individualBoard->subsetInfoArr['num_rejected_back']}',
        num_never_proofed_front='{$individualBoard->subsetInfoArr['num_never_proofed_front']}',
        num_never_proofed_back='{$individualBoard->subsetInfoArr['num_never_proofed_back']}',
        num_approved_front='{$individualBoard->subsetInfoArr['num_approved_front']}',
        num_approved_back='{$individualBoard->subsetInfoArr['num_approved_back']}',
        num_out_for_proof_front='{$individualBoard->subsetInfoArr['num_out_for_proof_front']}',
        num_out_for_proof_back='{$individualBoard->subsetInfoArr['num_out_for_proof_back']}',
        num_total_front='{$individualBoard->subsetInfoArr['num_total_front']}',
        num_total_back='{$individualBoard->subsetInfoArr['num_total_back']}',
        variables_expected='{$individualBoard->subsetInfoArr['variables_expected']}',
        variables_received='{$individualBoard->subsetInfoArr['variables_received']}',
        tds_date_due={$tdsDateDueSql},
        tds_date_due_back={$tdsDateDueBackSql}
    ";

    if (mysql_num_rows($checkIfBoardRowRes)) {
        mysql_query("UPDATE
                        board_status
                     SET
                        {$to_update},
                        dash_stamp_updated=NOW(),
                        {$schedule_vars}
                     WHERE
                        project_id={$projectId} AND board={$board}");
    } else {
        mysql_query("INSERT INTO
                        board_status
                     SET
                        project_id={$projectId}, board={$board},
                        {$to_update},
                        {$schedule_vars}");
    }

    new ToppsDailyScheduleRowUpdater($projectId, null, null, null, $board);

    setJobJacketsAdditionalDataBoard($projectId, $board, $individualBoard);

    eightyPercentImageReportSetterBoard(
        $projectId,
        $board,
        'F',
        $individualBoard->subsetInfoArr['front_images_expected'],
        $individualBoard->subsetInfoArr['front_images_ready_comp']
    );

    eightyPercentImageReportSetterBoard(
        $projectId,
        $board,
        'B',
        $individualBoard->subsetInfoArr['back_images_expected'],
        $individualBoard->subsetInfoArr['back_images_ready_comp']
    );

    CardSubjects::$isPanelSidePickupCard_cache = array();
    MilestoneResolutionFunctions::reset_level_cache_vars();
    CardPanelSide::$cps_cache = array();
    CardPanelSide::$_getAllCardPanelSidesGroupCache = array();
    CardPanelSide::$proof_set_cache = array();
    ToppsDailyScheduleCellPartSystemClasses::$subset_status_cache = array();
    ToppsDailyScheduleCellPartSystemClasses::$subset_cache = array();
    ToppsDailyScheduleCellPartSystemClasses::$getJobPartCache = array();
    CardImagesNoZ::clear_z_cache();
    CumulusCIPFuncs::resetCaches();
    DashCronAPI::remove_refresh_queue_entry_by_board($projectId, $board);
}

function setJobJacketsAdditionalDataBoard($projectId, $board, IndividualBoard $individualBoard)
{
    $paceJobsT = new PaceJobs();
    $paceJob = $paceJobsT->fetchByProjectId($projectId);

    if ($paceJob) {
        $paceJobPartsT = new PaceJobParts();
        $paceJobPart = $paceJobPartsT->fetchByPaceJobAndBoardNo($paceJob->id, $board);

        if ($paceJobPart) {
            $jobJacketsT = new JobJackets();
            $jobJackets = $jobJacketsT->fetchAllByPaceJobPartId($paceJobPart->id);

            if (count($jobJackets)) {
                $r1Proofs = new Zend_Db_Expr('NULL');
                $r2Proofs = new Zend_Db_Expr('NULL');
                $filesPrint = new Zend_Db_Expr('NULL');
                $teamName = new Zend_Db_Expr('NULL');
                $usersT = new Users();
                $userNotAssigned = $usersT->fetchByUserName('not_assigned');

                if ($r1ProofsRes = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('r1_proofs', $projectId, $board, null, null, false, true)) {
                    $r1Proofs = $r1ProofsRes;
                }

                if ($r2ProofsRes = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('r2_proofs', $projectId, $board, null, null, false, true)) {
                    $r2Proofs = $r2ProofsRes;
                }

                if ($fpRes = ScheduleQuickDateFuncs::dateForMilestoneAndBoard('files_print', $projectId, $board, null, null, false, true)) {
                    $filesPrint = $fpRes;
                }

                $boardTeamName = $individualBoard->getTeamName();

                if ($boardTeamName) {
                    $teamName = $boardTeamName;
                }

                foreach ($jobJackets as $jobJacket) {
                    $jobJacket->r1_proofs = $r1Proofs;
                    $jobJacket->r2_proofs = $r2Proofs;
                    $jobJacket->files_print = $filesPrint;
                    $jobJacket->name_description = $board;
                    $jobJacket->secondary_description = $teamName;
                    $jobJacket->correction_quantity = 0;
                    $jobJacket->proof_status = JobJacketProofStatusEnum::DefaultUndefined;

                    if ($jobJacket->card_panel_side === 'F') {
                        if ($individualBoard->num_rejected_front > 0) {
                            $jobJacket->correction_quantity = $individualBoard->num_rejected_front;
                        } else if ($individualBoard->num_never_proofed_front > 0) {
                            $jobJacket->correction_quantity = $individualBoard->num_never_proofed_front;
                        }

                        if ($individualBoard->num_out_for_proof_front > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::OutForProof;
                        } else if ($individualBoard->num_rejected_front > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::Rejected;
                        } else if ($individualBoard->num_never_proofed_front > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::NeverProofed;
                        } else if ($individualBoard->num_approved_front > 0
                            && $individualBoard->num_approved_front === $individualBoard->num_total_front) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::Approved;
                        }

                        $jobJacket->annotation_category_count = count($individualBoard->annotationCategoriesF);
                    } else if ($jobJacket->card_panel_side === 'B') {
                        if ($individualBoard->num_rejected_back > 0) {
                            $jobJacket->correction_quantity = $individualBoard->num_rejected_back;
                        } else if ($individualBoard->num_never_proofed_back > 0) {
                            $jobJacket->correction_quantity = $individualBoard->num_never_proofed_back;
                        }

                        if ($individualBoard->num_out_for_proof_back > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::OutForProof;
                        } else if ($individualBoard->num_rejected_back > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::Rejected;
                        } else if ($individualBoard->num_never_proofed_back > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::NeverProofed;
                        } else if ($individualBoard->num_approved_back > 0
                            && $individualBoard->num_approved_back === $individualBoard->num_total_back) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::Approved;
                        }

                        $jobJacket->annotation_category_count = count($individualBoard->annotationCategoriesB);
                    }

                    $jobJacket->save();
                    $jobJacket->createJobJacketLocTDSNote($userNotAssigned);
                    $jobJacket->createJobJacketHoldTDSNote($userNotAssigned);
                }
            }
        }
    }
}

function eightyPercentImageReportSetterBoard($projectId, $board, $side, $numExpectedImages, $numReadyCompImages)
{
    $eightyPercentImageReports = new EightyPercentImageReports();
    $eightyPercentImageReport = $eightyPercentImageReports->fetchByBoard($projectId, $board, $side);
    $percent = EightyPercentImages::calculatePercentage($numExpectedImages, $numReadyCompImages);
    $r1Proofed = false;

    $res = mysql_query("SELECT ps.id
                                FROM projects p
                                INNER JOIN components c ON p.id = c.project_id
                                INNER JOIN subsets s ON c.id = s.component_id
                                INNER JOIN subset_panels sp ON s.id = sp.subset_id
                                INNER JOIN card_panels cp ON cp.subset_panel_id = sp.id
                                INNER JOIN cards ca ON cp.card_id = ca.id
                                INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    p.id={$projectId}
                                    AND ca.active=1
                                    AND cp.board={$board}
                                    AND ca.do_not_compose=''
                                    AND psp.is_blank=0
                                    AND s.proof_by_board=1
                                    AND psp.card_panel_side='{$side}'
                                    AND pst.name='board'
                                    AND ps.licensor_num=0
                                    AND ps.date_published!='0000-00-00 00:00:00'
                                GROUP BY ps.id");

    if (mysql_num_rows($res) > 0) {
        $r1Proofed = true;
    }

    if ($percent >= 80 && !$r1Proofed) {
        if (!$eightyPercentImageReport) {
            $eightyPercentImageReports->insert(array(
                'project_id' => $projectId,
                'board' => $board,
                'side' => $side,
                'created_at' => new Zend_Db_Expr('NOW()'),
                'updated_at' => new Zend_Db_Expr('NOW()'),
            ));
        }
    } else if ($eightyPercentImageReport) {
        $eightyPercentImageReport->delete();
    }
}
