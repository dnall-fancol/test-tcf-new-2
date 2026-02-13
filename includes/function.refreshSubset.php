<?php

require_once('../includes/class.Users.php');
require_once('../includes/class.Subsets.php');
require_once('../Dashboard/DashMiscInfo.php');
require_once('../Dashboard/class.IndividualSubset.php');
require_once('../includes/class.ToppsDailyScheduleRowUpdater.php');
require_once('../Scheduling/class.ScheduleAPI.php');
require_once('../Scheduling/ScheduleQuickDateFuncs.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../includes/class.EightyPercentImageReports.php');
require_once('../Dashboard/class.EightyPercentImages.php');

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

function createRefreshSubsetMainLog($subsetId)
{
    $unq = uniqid("", true);
    return fopen(PATH_APPLICATION_BASE . "logs\\dashboard_refresh_queue\\subset_main\\{$subsetId}_{$unq}.log", 'w');
}

function addToRefreshSubsetMainLog($fp, $msg)
{
    if ($fp) {
        $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
        fwrite($fp, $line);
    }
}

function refreshSubset($subsetId, $useLog = false)
{
    mysql_query("UPDATE dashboard_api_refresh_queue_subsets SET stage=9999, dt_started_stage=NOW() WHERE subset_id={$subsetId}");
    //$useLog = true;

    if ($useLog) {
        $logFp = createRefreshSubsetMainLog($subsetId);
    } else {
        $logFp = null;
    }

    addToRefreshSubsetMainLog($logFp, "Starting refresh {$subsetId}");

    ScheduleQuickDateFuncs::clearCacheForSubset($subsetId);

    addToRefreshSubsetMainLog($logFp, "Done Clear Sched Cache {$subsetId}");

    $subsetRes = mysql_query("SELECT su.id, 
                                        pr.id as project_id, 
                                        su.proof_by_board, 
                                        su.name, 
                                        co.name as component_name, 
                                        pr.code as project_code,
                                        pr.team_mode
                            FROM subsets su
                            INNER JOIN components co ON su.component_id = co.id
                            INNER JOIN projects pr ON co.project_id = pr.id
                            WHERE su.id=" . $subsetId);

    if (!$subset = mysql_fetch_assoc($subsetRes)) {
        DashCronAPI::remove_refresh_queue_entry_by_subset($subsetId);
        return;
    }

    CardImagesNoZ::$storeImagesExaminedCache = false;
    $individualSubset = new IndividualSubset($subset['id'], true, $useLog);

    addToRefreshSubsetMainLog($logFp, "Done Inv Subset {$subsetId}");

    $checkIfSubsetRowRes = mysql_query("SELECT subset_id
                                        FROM subset_status
                                        WHERE subset_id={$subset['id']}");

    $tdsDateDueSql = ($individualSubset->tds_date_due) ? "'{$individualSubset->tds_date_due}'" : 'null';
    $tdsDateDueBackSql = ($individualSubset->tds_date_due_back) ? "'{$individualSubset->tds_date_due_back}'" : 'null';

    $to_update = "
        dash_total_cards='{$individualSubset->subsetInfoArr['totalCards']}',
        dash_total_card_panel_sides='{$individualSubset->subsetInfoArr['totalCardPanelSides']}',
        dash_total_approved='{$individualSubset->subsetInfoArr['totalApproved']}',
        dash_total_imposed='{$individualSubset->subsetInfoArr['totalImposed']}',
        dash_total_on_imposition='{$individualSubset->subsetInfoArr['totalOnImposition']}',
        dash_total_shipped='{$individualSubset->subsetInfoArr['totalShipped']}',
        dash_total_composed='{$individualSubset->subsetInfoArr['totalComposed']}',
        dash_total_billing_composed='{$individualSubset->subsetInfoArr['totalBillingComposed']}',
        dash_out_for_proof='{$individualSubset->subsetInfoArr['totalOutForProof']}',
        dash_total_images='{$individualSubset->subsetInfoArr['totalImages']}',
        dash_images_received='{$individualSubset->subsetInfoArr['totalImagesReceived']}',
        dash_card_type='{$individualSubset->subsetInfoArr['cardType']}',
        dash_text_content_status='{$individualSubset->subsetInfoArr['textContent']}',
        dash_cropster_pending='{$individualSubset->subsetInfoArr['cropsterPending']}',
        all_subjects_empty='{$individualSubset->subsetInfoArr['all_subjects_empty']}',
        dash_cropster_pending_total='{$individualSubset->subsetInfoArr['cropsterPending_total']}',
        dash_cropster_pending_f='{$individualSubset->subsetInfoArr['cropsterPending_f']}',
        dash_cropster_pending_b='{$individualSubset->subsetInfoArr['cropsterPending_b']}',
        dash_pickups_expected='{$individualSubset->subsetInfoArr['pickupImagesExpected']}',
        dash_pickups_received='{$individualSubset->subsetInfoArr['pickupImagesReceived']}',
        front_images_expected='{$individualSubset->subsetInfoArr['front_images_expected']}',
        total_images_expected_with_inactives='{$individualSubset->subsetInfoArr['total_images_expected_with_inactives']}',
        back_images_expected='{$individualSubset->subsetInfoArr['back_images_expected']}',
        front_pickups='{$individualSubset->subsetInfoArr['front_pickups']}',
        back_pickups='{$individualSubset->subsetInfoArr['back_pickups']}',
        front_images_received='{$individualSubset->subsetInfoArr['front_images_received']}',
        back_images_received='{$individualSubset->subsetInfoArr['back_images_received']}',
        front_images_missing='{$individualSubset->subsetInfoArr['front_images_missing']}',
        back_images_missing='{$individualSubset->subsetInfoArr['back_images_missing']}',
        front_images_ready_comp='{$individualSubset->subsetInfoArr['front_images_ready_comp']}',
        back_images_ready_comp='{$individualSubset->subsetInfoArr['back_images_ready_comp']}',
        pickup_cards='{$individualSubset->subsetInfoArr['pickupCards']}',
        pickup_cards_f='{$individualSubset->subsetInfoArr['pickupCardsF']}',
        pickup_cards_b='{$individualSubset->subsetInfoArr['pickupCardsB']}',
        variables_expected='{$individualSubset->subsetInfoArr['variables_expected']}',
        variables_received='{$individualSubset->subsetInfoArr['variables_received']}',
        totalImagesReceivedRex='{$individualSubset->subsetInfoArr['totalImagesReceivedRex']}',
        dash_project_pickup_sources_received='{$individualSubset->subsetInfoArr['dash_project_pickup_sources_received']}',
        dash_project_pickup_sources_received_front='{$individualSubset->subsetInfoArr['dash_project_pickup_sources_received_front']}',
        dash_project_pickup_sources_received_back='{$individualSubset->subsetInfoArr['dash_project_pickup_sources_received_back']}',
        frame='{$individualSubset->subsetInfoArr['frame']}',
        dash_hi_low_topps_card_id='{$individualSubset->subsetInfoArr['dash_hi_low_topps_card_id']}',
        new_images='{$individualSubset->subsetInfoArr['new_images']}',
        new_images_front='{$individualSubset->subsetInfoArr['new_images_front']}',
        new_images_back='{$individualSubset->subsetInfoArr['new_images_back']}',
        num_rejected_front='{$individualSubset->subsetInfoArr['num_rejected_front']}',
        num_rejected_back='{$individualSubset->subsetInfoArr['num_rejected_back']}',
        num_never_proofed_front='{$individualSubset->subsetInfoArr['num_never_proofed_front']}',
        num_never_proofed_back='{$individualSubset->subsetInfoArr['num_never_proofed_back']}',
        num_approved_front='{$individualSubset->subsetInfoArr['num_approved_front']}',
        num_approved_back='{$individualSubset->subsetInfoArr['num_approved_back']}',
        num_out_for_proof_front='{$individualSubset->subsetInfoArr['num_out_for_proof_front']}',
        num_out_for_proof_back='{$individualSubset->subsetInfoArr['num_out_for_proof_back']}',
        num_total_front='{$individualSubset->subsetInfoArr['num_total_front']}',
        num_total_back='{$individualSubset->subsetInfoArr['num_total_back']}',
        all_dnc={$individualSubset->subsetInfoArr['all_dnc']},
        tds_date_due={$tdsDateDueSql},
        tds_date_due_back={$tdsDateDueBackSql}
    ";

    if (mysql_num_rows($checkIfSubsetRowRes)) {
        mysql_query("UPDATE
                        subset_status
                     SET
                        {$to_update},
                        dash_stamp_updated=NOW()
                     WHERE
                        subset_id='{$subset['id']}'");
    } else {
        mysql_query("INSERT INTO
                        subset_status
                     SET
                        subset_id='{$subset['id']}',
                        {$to_update}");
    }

    addToRefreshSubsetMainLog($logFp, "Done Update subset_status {$subsetId}");

    ScheduleAPI::run_milestones($subset['project_id'], $subset['id'], 'subset');

    addToRefreshSubsetMainLog($logFp, "Done Run Milestones {$subsetId}");

    new ToppsDailyScheduleRowUpdater($subset['project_id'], $subset['id']);

    addToRefreshSubsetMainLog($logFp, "Done TDS Row Updater {$subsetId}");

    setJobJacketsAdditionalDataSubset($subset['project_id'], $subset['id'], $subset['name'], $subset['component_name'], $subset['project_code'], $individualSubset);

    if ($subset['team_mode']) {
        setSubsetTeams($subset['id']);
    }

    addToRefreshSubsetMainLog($logFp, "Done Job Jackets Addl Data {$subsetId}");

    if (!$subset['proof_by_board']) {
        eightyPercentImageReportSetterSubset(
            $subset['project_id'],
            $subset['id'],
            'F',
            $individualSubset->subsetInfoArr['front_images_expected'],
            $individualSubset->subsetInfoArr['front_images_ready_comp']
        );

        eightyPercentImageReportSetterSubset(
            $subset['project_id'],
            $subset['id'],
            'B',
            $individualSubset->subsetInfoArr['back_images_expected'],
            $individualSubset->subsetInfoArr['back_images_ready_comp']
        );
    }

    addToRefreshSubsetMainLog($logFp, "Done Eighty Img {$subsetId}");

    CardSubjects::$isPanelSidePickupCard_cache = array();
    MilestoneResolutionFunctions::reset_level_cache_vars();
    CardPanelSide::$cps_cache = array();
    CardPanelSide::$_getAllCardPanelSidesGroupCache = array();
    CardPanelSide::$proof_set_cache = array();
    CardImagesNoZ::clear_z_cache();
    CumulusCIPFuncs::resetCaches();
    ToppsDailyScheduleCellPartSystemClasses::$subset_status_cache = array();
    ToppsDailyScheduleCellPartSystemClasses::$subset_cache = array();
    ToppsDailyScheduleCellPartSystemClasses::$getJobPartCache = array();
    JobJackets::$fetchByPaceJobIdAndCardPanelSideCache = array();
    DashCronAPI::remove_refresh_queue_entry_by_subset($subset['id']);

    addToRefreshSubsetMainLog($logFp, "Done Refresh {$subsetId}");

    if ($logFp) {
        fclose($logFp);
    }
}

function eightyPercentImageReportSetterSubset($projectId, $subsetId, $side, $numExpectedImages, $numReadyCompImages)
{
    $eightyPercentImageReports = new EightyPercentImageReports();
    $eightyPercentImageReport = $eightyPercentImageReports->fetchBySubset($subsetId, $side);
    $percent = EightyPercentImages::calculatePercentage($numExpectedImages, $numReadyCompImages);
    $r1Proofed = false;

    $res = mysql_query("SELECT ps.id
                                FROM cards ca
                                INNER JOIN card_panels cp ON ca.id = cp.card_id
                                INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                                INNER JOIN subsets s ON ca.subset_id = s.id
                                INNER JOIN components c ON s.component_id = c.id
                                INNER JOIN projects p ON c.project_id = p.id
                                INNER JOIN proof_set_pages psp ON psp.card_panel_id = cp.id
                                INNER JOIN proof_sets ps ON psp.proof_set_id = ps.id
                                INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
                                WHERE
                                    s.id={$subsetId}
                                    AND ca.active=1
                                    AND ca.do_not_compose=''
                                    AND psp.is_blank=0
                                    AND psp.card_panel_side='{$side}'
                                    AND pst.name='subset'
                                    AND s.proof_by_board=0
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
                'subset_id' => $subsetId,
                'side' => $side,
                'created_at' => new Zend_Db_Expr('NOW()'),
                'updated_at' => new Zend_Db_Expr('NOW()'),
            ));
        }
    } else {
        if ($eightyPercentImageReport) {
            $eightyPercentImageReport->delete();
        }
    }
}

function setJobJacketsAdditionalDataSubset($projectId, $subsetId, $subsetName, $componentName, $projectCode, IndividualSubset $individualSubset)
{
    $paceJobsT = new PaceJobs();
    $paceJob = $paceJobsT->fetchByProjectId($projectId);

    if ($paceJob) {
        $paceJobPartsT = new PaceJobParts();
        $paceJobPart = $paceJobPartsT->fetchByPaceJobAndSubsetID($paceJob->id, $subsetId);

        if ($paceJobPart) {
            $jobJacketsT = new JobJackets();
            $jobJackets = $jobJacketsT->fetchAllByPaceJobPartId($paceJobPart->id);

            if (count($jobJackets)) {
                $r1Proofs = new Zend_Db_Expr('NULL');
                $r2Proofs = new Zend_Db_Expr('NULL');
                $filesPrint = new Zend_Db_Expr('NULL');
                $usersT = new Users();
                $userNotAssigned = $usersT->fetchByUserName('not_assigned');

                if ($r1ProofsRes = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('r1_proofs', $subsetId, null, false)) {
                    $r1Proofs = $r1ProofsRes;
                }

                if ($r2ProofsRes = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('r2_proofs', $subsetId, null, false)) {
                    $r2Proofs = $r2ProofsRes;
                }

                if ($fpRes = ScheduleQuickDateFuncs::dateForMilestoneAndSubset('files_print', $subsetId, null, false)) {
                    $filesPrint = $fpRes;
                }

                foreach ($jobJackets as $jobJacket) {
                    $jobJacket->r1_proofs = $r1Proofs;
                    $jobJacket->r2_proofs = $r2Proofs;
                    $jobJacket->files_print = $filesPrint;
                    $jobJacket->correction_quantity = 0;

                    if (strpos($projectCode, 'TCSE') !== false) {
                        $jobJacket->name_description = $componentName . ': ' . $subsetName;
                    } else {
                        $jobJacket->name_description = $subsetName;
                    }

                    $jobJacket->proof_status = JobJacketProofStatusEnum::DefaultUndefined;

                    if ($jobJacket->card_panel_side === 'F') {
                        if ($individualSubset->num_rejected_front > 0) {
                            $jobJacket->correction_quantity = $individualSubset->num_rejected_front;
                        } else if ($individualSubset->num_never_proofed_front > 0) {
                            $jobJacket->correction_quantity = $individualSubset->num_never_proofed_front;
                        }

                        if ($individualSubset->num_out_for_proof_front > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::OutForProof;
                        } else if ($individualSubset->num_rejected_front > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::Rejected;
                        } else if ($individualSubset->num_never_proofed_front > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::NeverProofed;
                        } else if ($individualSubset->num_approved_front > 0
                            && $individualSubset->num_approved_front === $individualSubset->num_total_front) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::Approved;
                        }

                        $jobJacket->annotation_category_count = count($individualSubset->annotationCategoriesF);
                    } else if ($jobJacket->card_panel_side === 'B') {
                        if ($individualSubset->num_rejected_back > 0) {
                            $jobJacket->correction_quantity = $individualSubset->num_rejected_back;
                        } else if ($individualSubset->num_never_proofed_back > 0) {
                            $jobJacket->correction_quantity = $individualSubset->num_never_proofed_back;
                        }

                        if ($individualSubset->num_out_for_proof_back > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::OutForProof;
                        } else if ($individualSubset->num_rejected_back > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::Rejected;
                        } else if ($individualSubset->num_never_proofed_back > 0) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::NeverProofed;
                        } else if ($individualSubset->num_approved_back > 0
                            && $individualSubset->num_approved_back === $individualSubset->num_total_back) {
                            $jobJacket->proof_status = JobJacketProofStatusEnum::Approved;
                        }

                        $jobJacket->annotation_category_count = count($individualSubset->annotationCategoriesB);
                    }

                    $jobJacket->save();
                    $jobJacket->createJobJacketLocTDSNote($userNotAssigned);
                    $jobJacket->createJobJacketHoldTDSNote($userNotAssigned);
                }
            }
        }
    }
}

function setSubsetTeams($subsetId)
{
    mysql_query("SET NAMES utf8");

    $resTeams = mysql_query("SELECT DISTINCT cas.team
                    FROM cards ca
                    INNER JOIN card_panels cap ON ca.id = cap.card_id
                    INNER JOIN card_subjects cas ON cap.id = cas.card_panel_id
                    WHERE
                        ca.subset_id = {$subsetId}
                        AND ca.active = 1
                        AND cas.team != ''");

    while ($rowTeam = mysql_fetch_assoc($resTeams)) {
        $team = mysql_real_escape_string($rowTeam['team']);
        $res = mysql_query("SELECT * FROM subset_teams WHERE subset_id = {$subsetId} AND team = '{$team}'");

        if (mysql_num_rows($res) == 0) {
            mysql_query("INSERT INTO subset_teams (subset_id, team) VALUES ({$subsetId}, '{$team}')");
        }
    }
}
