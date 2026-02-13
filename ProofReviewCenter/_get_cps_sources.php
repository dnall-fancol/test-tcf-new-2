<?php

require_once('../login/loginChecker.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

//getCPSSourcesV2();
getCPSSourcesV1();

/*if ($User->username === 'krio') {
    getCPSSourcesV2();
} else {
    getCPSSourcesV1();
}*/

function getCPSSourcesV1()
{
    $result = array();

    foreach ($_POST['card_panel_sides'] as $cps_info) {
        if ($cps = CardPanelSide::get_card_panel_side($cps_info['card_panel_id'], $cps_info['side'])) {
            $result["{$cps_info['card_panel_id']}-{$cps_info['side']}"] = array(
                'images' => $cps->get_pickup_sources_list_images($cps_info['side']),
                'cards' => $cps->get_pickup_sources_list_cards($cps_info['side']),
                'vars' => $cps->get_pickup_sources_list_cards($cps_info['side'], 'var'),
            );
        }
    }

    echo json_encode($result);
}

function getCPSSourcesV2()
{
    $result = array();
    $side = null;
    $cardPanelIds = array();

    foreach ($_POST['card_panel_sides'] as $cps_info) {
        $cpId = (int)$cps_info['card_panel_id'];

        if ($cpId) {
            $cardPanelIds[] = $cpId;
        }

        if ($side === null && $cps_info['side']) {
            $side = $cps_info['side'];
        }
    }

    if (count($cardPanelIds) && $side) {
        $cardPanelIds = array_unique($cardPanelIds);
        getCPSSourcesBuildPanelSideCache($cardPanelIds, $side);
        getCPSSourcesImages($result, $cardPanelIds, $side);
        getCPSSourcesCardsVars($result, $cardPanelIds, $side, $_POST['project_code']);
    }

    echo json_encode($result);
}

function getCPSSourcesCardsVars(&$result, $cardPanelIds, $side, $projectCode)
{
    foreach ($cardPanelIds as $cpId) {
        $result["{$cpId}-{$side}"]['cards'] = CardPanelSide::source_list($cpId, $side, 'card', $projectCode);
        $result["{$cpId}-{$side}"]['vars'] = CardPanelSide::source_list($cpId, $side, 'var', $projectCode);

        if (!isset($result["{$cpId}-{$side}"]['images'])) {
            $result["{$cpId}-{$side}"]['images'] = array();
        }
    }
}

function getCPSSourcesBuildPanelSideCache($cardPanelIds, $side)
{
    $cardCacheRes = mysql_query("SELECT sssps.card_panel_id, sssps.card_object 
                        FROM subset_status_summary_panel_side sssps 
                         WHERE sssps.card_panel_id IN (" . implode(',', $cardPanelIds) . ")
                                AND sssps.card_panel_side = '{$side}'");

    while ($cardCacheRow = mysql_fetch_assoc($cardCacheRes)) {
        CardPanelSide::$_subsetStatusSummaryPanelSideCache["{$cardCacheRow['card_panel_id']}-{$side}"] = $cardCacheRow;
    }
}

function getCPSSourcesImages(&$result, $cardPanelIds, $side)
{
    $resImages = mysql_query("SELECT ci.id, ci.image_position, ci.pickup_image, ci.cumulus_data, ci.card_panel_id, ci.image_name
            FROM card_images ci
            WHERE
                ci.card_panel_id IN ( " . implode(',', $cardPanelIds) . " )
                AND ci.card_panel_side = '{$side}'");

    while ($rowImage = mysql_fetch_assoc($resImages)) {
        $pu_img = '';
        $puSourceNameOnly = null;

        if (!empty($rowImage['cumulus_data'])) {
            $tpia = new CardImagesCumulusData(intval($rowImage['id']));

            if ($tpia->getIsTPIA() && $tpia->getIsPickup()) {
                $source_name = $tpia->getSourceName();

                if (!empty($source_name)) {
                    $puSourceNameOnly = $source_name;
                    $pu_img = $source_name;
                    $pu_img .= " (" . $tpia->getPickupType() . ")";
                }
            }
        }

        if (empty($pu_img) && !empty($rowImage['pickup_image'])) {
            $pu_img = $rowImage['pickup_image'];
            $puSourceNameOnly = $pu_img;
        }

        if (!empty($pu_img)) {
            $puImgNoAst = str_replace('*', '', $puSourceNameOnly);
            $pickupCardImageRes = mysql_query("SELECT ci.id FROM card_images ci WHERE ci.image_name = '{$puImgNoAst}' LIMIT 1");
            $pickupCardImageRow = mysql_fetch_assoc($pickupCardImageRes);
            $sourceInfo = '';

            if ($pickupCardImageRow) {
                $sourceInfoData = CardPanelSide::source_list($rowImage['card_panel_id'], $side,
                    'image', substr($rowImage['image_name'], 0, 6), $pickupCardImageRow['id'], false);

                if (count($sourceInfoData)) {
                    $sourceInfo = ' ' . implode(" ", $sourceInfoData);
                }
            }

            $result["{$rowImage['card_panel_id']}-{$side}"]['images'][$rowImage['image_position']] = $pu_img . $sourceInfo;

            if (!isset( $result["{$rowImage['card_panel_id']}-{$side}"]['cards'])) {
                $result["{$rowImage['card_panel_id']}-{$side}"]['cards'] = array();
            }

            if (!isset( $result["{$rowImage['card_panel_id']}-{$side}"]['vars'])) {
                $result["{$rowImage['card_panel_id']}-{$side}"]['vars'] = array();
            }
        }
    }
}