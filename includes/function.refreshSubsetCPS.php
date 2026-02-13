<?php

require_once('../Dashboard/class.IndividualCard.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.DashCronAPI.php');
require_once('../includes/function.updateCardImageReceivedStatus.php');
require_once('../ScheduledTasks/ERQEventHelpers/ERQFourAllUpdateCPS.php');

set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

function createRefreshSubsetCPSLog($subsetId)
{
    $unq = uniqid("", true);
    return fopen(PATH_APPLICATION_BASE . "logs\\dashboard_refresh_queue\\subset_cps\\{$subsetId}_{$unq}.log", 'w');
}

function addToRefreshSubsetCPSLog($fp, $msg)
{
    if ($fp) {
        $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
        fwrite($fp, $line);
    }
}

function refreshSubsetCPS($subsetId, $refreshImagesReceivedFirst = false, $useLog = false)
{
    //$useLog = true; // testing performance
    $subsetsClass = new Subsets();
    $subset_object = $subsetsClass->fetchById($subsetId);
    $pickupSubsetsToRefresh = array();

    if (!$subset_object) {
        DashCronAPI::remove_refresh_queue_entry_by_subset($subsetId);
        return;
    }

    mysql_query("UPDATE dashboard_api_refresh_queue_subsets SET stage=999, dt_started_stage=NOW() WHERE subset_id={$subset_object->id}");

    $logFp = null;

    if ($useLog) {
        $logFp = createRefreshSubsetCPSLog($subsetId);
    }

    addToRefreshSubsetCPSLog($logFp, "Starting refresh {$subsetId}");

    mysql_query("UPDATE subsets SET dt_last_dash_refresh=NOW() WHERE id=" . $subset_object->id);

    if ($refreshImagesReceivedFirst) {
        addToRefreshSubsetCPSLog($logFp, "Start update card image received status");
        updateCardImageReceivedStatus($subset_object->id);
        addToRefreshSubsetCPSLog($logFp, "End update card image received status");
    }

    $cards = IndividualCard::getCardsToEval('Subset Panel Side View', false, $subset_object->id);
    $extendedInsert = "INSERT INTO `subset_status_summary_panel_side` (`subset_id`, `card_panel_id`, `card_object`, `topps_card_id`, `card_panel_code`, `card_panel_side`, `dt_updated`) VALUES";
    $projectActive = true;

    addToRefreshSubsetCPSLog($logFp, "Start precache cumulus gatherer " . mysql_num_rows($cards) . " cards");

    if (mysql_num_rows($cards) > 0) {
        $allImageNames = array();

        while ($cardForPrecache = mysql_fetch_assoc($cards)) {
            $imagesNamesForCard = explode(' ', $cardForPrecache['card_image_names_to_search']);

            foreach ($imagesNamesForCard as $imageNameForCard) {
                $imageNameForCard = trim($imageNameForCard);

                if ($imageNameForCard && !in_array($imageNameForCard, $allImageNames, true)) {
                    $allImageNames[] = $imageNameForCard;
                }
            }
        }

        if (count($allImageNames)) {
            addToRefreshSubsetCPSLog($logFp, "Start precaching images: " . implode(', ', $allImageNames));
            $cipGather = new CumulusCIPImageInfoGatherer($allImageNames);
            $cipGather->search();
        }

        mysql_data_seek($cards, 0);
    }

    addToRefreshSubsetCPSLog($logFp, "Start individual " . mysql_num_rows($cards) . " cards");
    $defaultUpdatedAt = 'now()';

    while ($card = mysql_fetch_assoc($cards)) {
        $resExistingCache = mysql_query("select card_panel_side, dt_updated, card_object from subset_status_summary_panel_side where card_panel_id = {$card['card_panel_id']}");
        $existingCacheBySide = array();

        while ($rowExistingCache = mysql_fetch_assoc($resExistingCache)) {
            $rowExistingCache['card_object_decoded'] = null;

            if (!empty($rowExistingCache['card_object'])) {
                $rowExistingCache['card_object_decoded'] = json_decode($rowExistingCache['card_object'], true);
            }

            $existingCacheBySide[$rowExistingCache['card_panel_side']] = $rowExistingCache;
        }

        addToRefreshSubsetCPSLog($logFp, "Start card {$card['cardId']} {$card['topps_card_id']}");
        $dashCard = new IndividualCard($card['cardId'], 'Subset Panel Side View', $card['panel_code'], 'FR');
        $dashCard->subsetId = $card['subset_id'];
        $dashCard->project_id = $card['project_id'];
        $dashCard->component_id = $card['component_id'];
        $dashCard->card_panel_id = $card['card_panel_id'];
        $dashCard->cardObj = array('id' => $card['cardId'], 'topps_card_id' => $card['topps_card_id'],
            'subset_id' => $card['subset_id'], 'do_not_compose' => $card['do_not_compose']);

        if (!$card['project_active']) {
            $projectActive = false;
        }

        $dashCard->projectCode = $card['project_code'];

        addToRefreshSubsetCPSLog($logFp, "Start imposition info {$card['cardId']}");
        $dashCard->setImpositionInfo();
        addToRefreshSubsetCPSLog($logFp, "End imposition info {$card['cardId']}");
        addToRefreshSubsetCPSLog($logFp, "Start summary view variables {$card['cardId']}");
        $dashCard->setSummaryViewVariables($logFp);
        addToRefreshSubsetCPSLog($logFp, "End summary view variables {$card['cardId']}");
        addToRefreshSubsetCPSLog($logFp, "Start get schedule dates {$card['cardId']}");
        $dashCard->setScheduleDates($logFp);
        addToRefreshSubsetCPSLog($logFp, "End get schedule dates {$card['cardId']}");
        $dashCard->cardSubjectInfoArr['cardId'] = $card['cardId'];
        $dashCard->cardSubjectInfoArr['plate_number'] = $card['plate_number'];
        $dashCard->cardSubjectInfoArr['panel_code'] = $card['panel_code'];
        $dashCard->cardSubjectInfoArr['card_panel_id'] = $card['card_panel_id'];
        $dashCard->cardSubjectInfoArr['topps_card_id'] = $card['topps_card_id'];
        $dashCard->cardSubjectInfoArr['name'] = $card['subject_names'];
        $dashCard->cardSubjectInfoArr['card_title'] = preg_replace('/[^a-zA-Z0-9-\s|.]/', '', $card['card_title']);
        $dashCard->cardSubjectInfoArr['card_number'] = $card['card_number'];
        $dashCard->cardSubjectInfoArr['team'] = preg_replace('/[^a-zA-Z0-9-\s]/', '', $card['team']);
        $dashCard->cardSubjectInfoArr['legal'] = $card['legal'];
        $dashCard->cardSubjectInfoArr['position'] = $card['position'];
        $dashCard->cardSubjectInfoArr['subset_name'] = $card['subset_name'];
        $dashCard->cardSubjectInfoArr['board'] = $card['board'];
        $dashCard->cardSubjectInfoArr['side'] = 'FR';
        $dashCard->cardSubjectInfoArr['active'] = $card['active'];
        $dashCard->cardSubjectInfoArr['text_info'] = $dashCard->textInfo;
        $dashCard->cardSubjectInfoArr['text_info_pu'] = $dashCard->pickup_vars['front'];
        $dashCard->cardSubjectInfoArr['panel_composition_not_required'] = (int)$card['composition_not_required_front'];
        $dashCard->cardSubjectInfoArr['card_type_required'] = (int)$card['cardTypeFrontRequired'];
        $dashCard->makeJsonString();

        addToRefreshSubsetCPSLog($logFp, "Start get pickup sources F {$card['cardId']}");

        $pickupSubsetsForCardF = IndividualCard::getPickupSourcesToRefresh($card['project_code'], $card['project_id'], $card['topps_card_id'], $card['panel_code'], 'F', $card['subset_id']);
        $pickupSubsetsToRefresh = array_merge($pickupSubsetsToRefresh, $pickupSubsetsForCardF);

        addToRefreshSubsetCPSLog($logFp, "End get pickup sources F {$card['cardId']}");

        $frUpdatedAt = (isset($existingCacheBySide['F']) && $existingCacheBySide['F'] && $existingCacheBySide['F']['dt_updated'] && $existingCacheBySide['F']['card_object'] === $dashCard->jsonString) ? "'{$existingCacheBySide['F']['dt_updated']}'" : $defaultUpdatedAt;
        $extendedInsert .= " ('{$dashCard->subsetId}', '{$card['card_panel_id']}', '" . addslashes($dashCard->jsonString) . "', '{$card['topps_card_id']}', '{$card['panel_code']}', 'F', {$frUpdatedAt}), ";

        addToRefreshSubsetCPSLog($logFp, "End card front {$card['cardId']}");

        if ($card['project_dam_system'] === '4ALL'
            && !empty($dashCard->cardSubjectInfoArr['proof_status'])
            && !empty($dashCard->cardSubjectInfoArr['imageStatusInfo']['expected'])) {
            if (!empty($existingCacheBySide['F'])
                && !empty($existingCacheBySide['F']['dt_updated'])
                && !empty($existingCacheBySide['F']['card_object_decoded'])
                && !empty($existingCacheBySide['F']['card_object_decoded']['proof_status'])) {
                if ($existingCacheBySide['F']['card_object_decoded']['proof_status'] !== $dashCard->cardSubjectInfoArr['proof_status']) {
                    $erqFourAllUpdateCPSF = new ERQFourAllUpdateCPS($dashCard->card_panel_id, $dashCard->panelSide[0], 'not_assigned');
                    $erqFourAllUpdateCPSF->setProofStatusChange($dashCard->cardSubjectInfoArr['proof_status']);
                    $erqFourAllUpdateCPSF->createRequest();
                }
            } else {
                $erqFourAllUpdateCPSF = new ERQFourAllUpdateCPS($dashCard->card_panel_id, $dashCard->panelSide[0], 'not_assigned');
                $erqFourAllUpdateCPSF->setProofStatusChange($dashCard->cardSubjectInfoArr['proof_status']);
                $erqFourAllUpdateCPSF->createRequest();
            }
        }

        if (!$card['cardTypeBackRequired']) {
            $dashCard = null;
            continue;
        }

        $dashCardBK = new IndividualCard($card['cardId'], 'Subset Panel Side View', $card['panel_code'], 'BK');
        $dashCardBK->subsetId = $card['subset_id'];
        $dashCardBK->project_id = $card['project_id'];
        $dashCardBK->card_panel_id = $card['card_panel_id'];
        $dashCardBK->component_id = $card['component_id'];
        $dashCardBK->cardObj = $dashCard->cardObj;
        $dashCardBK->projectCode = $dashCard->projectCode;
        addToRefreshSubsetCPSLog($logFp, "Start summary view variables BK {$card['cardId']}");
        $dashCardBK->setSummaryViewVariables($logFp);
        addToRefreshSubsetCPSLog($logFp, "End summary view variables BK {$card['cardId']}");
        $dashCardBK->cardSubjectInfoArr['imposition_id'] = $dashCard->cardSubjectInfoArr['imposition_id'];
        $dashCardBK->cardSubjectInfoArr['imposition_name'] = $dashCard->cardSubjectInfoArr['imposition_name'];
        $dashCardBK->cardSubjectInfoArr['r1PrepressInfo'] = $dashCard->cardSubjectInfoArr['r1PrepressInfo'];
        $dashCardBK->cardSubjectInfoArr['imgPrepressInfo'] = $dashCard->cardSubjectInfoArr['imgPrepressInfo'];
        $dashCardBK->cardSubjectInfoArr['f2pPrepressInfo'] = $dashCard->cardSubjectInfoArr['f2pPrepressInfo'];
        $dashCardBK->cardSubjectInfoArr['cardId'] = $card['cardId'];
        $dashCardBK->cardSubjectInfoArr['side'] = 'BK';
        $dashCardBK->cardSubjectInfoArr['plate_number'] = $card['plate_number'];
        $dashCardBK->cardSubjectInfoArr['panel_code'] = $card['panel_code'];
        $dashCardBK->cardSubjectInfoArr['card_panel_id'] = $card['card_panel_id'];
        $dashCardBK->cardSubjectInfoArr['topps_card_id'] = $card['topps_card_id'];
        $dashCardBK->cardSubjectInfoArr['name'] = $dashCard->cardSubjectInfoArr['name'];
        $dashCardBK->cardSubjectInfoArr['card_title'] = preg_replace('/[^a-zA-Z0-9-\s|.]/', '', $card['card_title']);
        $dashCardBK->cardSubjectInfoArr['card_number'] = $card['card_number'];
        $dashCardBK->cardSubjectInfoArr['team'] = preg_replace('/[^a-zA-Z0-9-\s]/', '', $card['team']);
        $dashCardBK->cardSubjectInfoArr['legal'] = $card['legal'];
        $dashCardBK->cardSubjectInfoArr['subset_name'] = $card['subset_name'];
        $dashCardBK->cardSubjectInfoArr['position'] = $card['position'];
        $dashCardBK->cardSubjectInfoArr['board'] = $card['board'];
        $dashCardBK->cardSubjectInfoArr['active'] = $card['active'];
        $dashCardBK->cardSubjectInfoArr['text_info'] = $dashCardBK->textInfo;
        $dashCardBK->cardSubjectInfoArr['text_info_pu'] = $dashCardBK->pickup_vars['back'];
        $dashCardBK->cardSubjectInfoArr['panel_composition_not_required'] = (int)$card['composition_not_required_back'];
        $dashCardBK->cardSubjectInfoArr['card_type_required'] = (int)$card['cardTypeBackRequired'];
        $dashCardBK->makeJsonString();

        addToRefreshSubsetCPSLog($logFp, "Start get pickup sources B {$card['cardId']}");

        $pickupSubsetsForCardB = IndividualCard::getPickupSourcesToRefresh($card['project_code'], $card['project_id'], $card['topps_card_id'], $card['panel_code'], 'B', $card['subset_id']);
        $pickupSubsetsToRefresh = array_merge($pickupSubsetsToRefresh, $pickupSubsetsForCardB);

        addToRefreshSubsetCPSLog($logFp, "End get pickup sources B {$card['cardId']}");

        $bkUpdatedAt = (isset($existingCacheBySide['B']) && $existingCacheBySide['B'] && $existingCacheBySide['B']['dt_updated'] && $existingCacheBySide['B']['card_object'] === $dashCardBK->jsonString) ? "'{$existingCacheBySide['B']['dt_updated']}'" : $defaultUpdatedAt;
        $extendedInsert .= " ('{$dashCardBK->subsetId}', '{$card['card_panel_id']}', '" . addslashes($dashCardBK->jsonString) . "', '{$card['topps_card_id']}', '{$card['panel_code']}', 'B', {$bkUpdatedAt}), ";

        if ($card['project_dam_system'] === '4ALL'
            && !empty($dashCardBK->cardSubjectInfoArr['proof_status'])
            && !empty($dashCardBK->cardSubjectInfoArr['imageStatusInfo']['expected'])) {
            if (!empty($existingCacheBySide['B'])
                && !empty($existingCacheBySide['B']['dt_updated'])
                && !empty($existingCacheBySide['B']['card_object_decoded'])
                && !empty($existingCacheBySide['B']['card_object_decoded']['proof_status'])) {
                if ($existingCacheBySide['B']['card_object_decoded']['proof_status'] !== $dashCardBK->cardSubjectInfoArr['proof_status']) {
                    $erqFourAllUpdateCPSB = new ERQFourAllUpdateCPS($dashCardBK->card_panel_id, $dashCardBK->panelSide[0], 'not_assigned');
                    $erqFourAllUpdateCPSB->setProofStatusChange($dashCardBK->cardSubjectInfoArr['proof_status']);
                    $erqFourAllUpdateCPSB->createRequest();
                }
            } else {
                $erqFourAllUpdateCPSB = new ERQFourAllUpdateCPS($dashCardBK->card_panel_id, $dashCardBK->panelSide[0], 'not_assigned');
                $erqFourAllUpdateCPSB->setProofStatusChange($dashCardBK->cardSubjectInfoArr['proof_status']);
                $erqFourAllUpdateCPSB->createRequest();
            }
        }

        $dashCard = null;
        $dashCardBK = null;
        CardPanelSide::$cps_cache = array();
        CardPanelSide::$_getAllCardPanelSidesGroupCache = array();
        addToRefreshSubsetCPSLog($logFp, "End card {$card['cardId']}");
    }

    addToRefreshSubsetCPSLog($logFp, "End individual cards");

    $extendedInsert = substr_replace($extendedInsert, '', strrpos($extendedInsert, ','));
    mysql_query("DELETE FROM subset_status_summary_panel_side WHERE subset_id='{$subset_object->id}'");
    $extendedInsertRes = mysql_query($extendedInsert);

    if ($extendedInsertRes === false) {
        addToRefreshSubsetCPSLog($logFp, "Error inserting into subset_status_summary_panel_side");
        addToRefreshSubsetCPSLog($logFp, mysql_error());
        addToRefreshSubsetCPSLog($logFp, $extendedInsert);
    }

    addToRefreshSubsetCPSLog($logFp, "End sssps cache table update");

    CardPanels::$idCache = array();
    CardVariables::$fetchByPanelId_cache = array();
    CardSubjects::$isPanelSidePickupCard_cache = array();
    CardPanelSide::$_getAllCardPanelSidesGroupCache = array();
    SubsetPanels::$idCache = array();
    CardPanelSide::$cps_cache = array();
    CardPanelSide::$proof_set_cache = array();
    MilestoneResolutionFunctions::reset_level_cache_vars();
    CardImagesNoZ::clear_z_cache();
    CumulusCIPFuncs::resetCaches();
    ToppsDailyScheduleCellPartSystemClasses::$subset_status_cache = array();
    ToppsDailyScheduleCellPartSystemClasses::$subset_cache = array();
    system_get_project_row::$fetched_projects = array();
    ToppsDailyScheduleCellPartSystemClasses::$getJobPartCache = array();
    JobJackets::$fetchByPaceJobIdAndCardPanelSideCache = array();
    ScheduleQuickDateFuncs::clearMemoryCache();

    addToRefreshSubsetCPSLog($logFp, "End clear caches");

    if (count($pickupSubsetsToRefresh)) {
        $pickupSubsetsToRefresh = array_unique($pickupSubsetsToRefresh);

        foreach ($pickupSubsetsToRefresh as $pickupSubsetIdToRefresh) {
            DashCronAPI::create_refresh_queue_entry_by_subset($pickupSubsetIdToRefresh, false, 5);
        }
    }

    if ($projectActive) {
        mysql_query("UPDATE dashboard_api_refresh_queue_subsets SET stage=1, dt_started_stage=NULL WHERE subset_id={$subset_object->id}");
    } else {
        DashCronAPI::remove_refresh_queue_entry_by_subset($subset_object->id);
    }

    addToRefreshSubsetCPSLog($logFp, "Ending refresh {$subsetId}");

    if ($logFp) {
        fclose($logFp);
    }
}