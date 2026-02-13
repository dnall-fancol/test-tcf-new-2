<?php

require_once('../includes/class.CardImages.php');
require_once('../includes/CumulusCIPFuncs.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../includes/class.DashCronAPI.php');

set_time_limit(2500);
ini_set("memory_limit", "400M");
ini_set("max_execution_time", "3000");

function updateCardImageReceivedStatus($subsetId = null)
{
    if ($subsetId) {
        ucirsSubset($subsetId);
    } else {
        ucirsMass();
    }
}

function ucirsMass()
{
    // get subsets that have card images that have not been marked as received
    $q = "select distinct su.id
            from projects pr
            inner join components c on pr.id = c.project_id
            inner join subsets su on c.id = su.component_id and su.name not like 'zzz%'
            inner join cards ca on su.id = ca.subset_id and ca.active = 1
            inner join card_panels cp on ca.id = cp.card_id
            inner join subset_panels sp on cp.subset_panel_id = sp.id
            inner join card_images ci on cp.id = ci.card_panel_id
            where 
              pr.active = 1
              and pr.is_test_project = 0
              and pr.shipped_product = 0
              and pr.billed = 0
              and (ci.image_received IS NULL OR ci.image_received = '')";

    $subsetIds = array();
    $res = mysql_query($q);

    while ($row = mysql_fetch_assoc($res)) {
        $subsetIds[] = $row['id'];
    }

    $res = null;

    foreach ($subsetIds as $subsetId) {
        $subWasUpdated = ucirsSubset($subsetId);

        if ($subWasUpdated) {
            DashCronAPI::create_refresh_queue_entry_by_subset($subsetId, false, 9);
        }

        // clear the gatherer cache after each subset because this script can pull tens of thousands of image records
        CumulusCIPImageInfoGatherer::clearCache();
    }
}

function ucirsSubset($subsetId)
{
    $showText = true;
    $cardImagesTable = new CardImages();
    $hasUpdated = false;
    $dbCardFactory = Zend_Registry::get('dbCardFactory');

    //get card images that have not been marked as received
    $cardImageSelect = $dbCardFactory->select()
        ->from('card_images', array('id', 'card_panel_side', 'image_position', 'pickup_image', 'image_received', 'image_name'))
        ->join('card_panels', 'card_panels.id = card_images.card_panel_id', array('pickup_card_front', 'pickup_card_back'))
        ->join('subset_panels', 'subset_panels.id = card_panels.subset_panel_id', array('panel_code'))
        ->join('cards', 'cards.id = card_panels.card_id', array('topps_card_id'))
        ->join('subsets', 'subsets.id = cards.subset_id', array())
        ->join('components', 'components.id = subsets.component_id', array())
        ->join('projects', 'projects.id = components.project_id', array('project_code' => 'code'))
        /*
        DO NOT COMMENT THE NEXT LINE!!!!!
        If it was EVER received, then it is STILL received!
        */
        ->where("(card_images.image_received IS NULL OR card_images.image_received = '')")
        ->where("subsets.id = ?", $subsetId)
        ->where("cards.active = 1");

    $cardImages = $dbCardFactory->query($cardImageSelect);
    $allImageNames = array();
    $allCardImages = array();

    foreach ($cardImages as $cardImage) {
        $allCardImages[] = $cardImage;

        if (!in_array($cardImage['image_name'], $allImageNames, true)) {
            $allImageNames[] = $cardImage['image_name'];
        }

        if ($cardImage['pickup_image']
            && !in_array($cardImage['pickup_image'], $allImageNames, true)) {
            $allImageNames[] = $cardImage['pickup_image'];
        }

        $pickupCard = null;

        if ($cardImage['card_panel_side'] === 'F') {
            if (!empty($cardImage['pickup_card_front'])) {
                $pickupCard = $cardImage['pickup_card_front'];
            }
        } else {
            if (!empty($cardImage['pickup_card_back'])) {
                $pickupCard = $cardImage['pickup_card_back'];
            }
        }

        if ($pickupCard && strlen($pickupCard) === 13) {
            $pickupCardImageName = $pickupCard . $cardImage['image_position'];

            if (!in_array($pickupCardImageName, $allImageNames, true)) {
                $allImageNames[] = $pickupCardImageName;
            }
        }
    }

    if ($showText) {
        echo "count all names/count all card images - " . count($allImageNames) . '/' . count($allCardImages) . "<br/>";
    }

    if (count($allImageNames)) {
        $cipGather = new CumulusCIPImageInfoGatherer($allImageNames);
        $cipGather->search();
    }

    foreach ($allCardImages as $cardImage) {
        $PUassetName = null;

        //set asset name to pickup source if there is a pickup image for this record
        if (strlen($cardImage['pickup_image'])) {
            $PUassetName = $cardImagesTable->expandPickupImageName($cardImage['pickup_image'], $cardImage['image_name'], false);
        }

        if ($showText) {
            echo 'Checking for asset ' . $cardImage['image_name'] . ' in Cumulus NEW: ';
        }

        $cumulusCIPProperties = CumulusCIPFuncs::searchAssetPropertiesFromName($cardImage['image_name']);

        if (!$cumulusCIPProperties && $PUassetName) {
            // if we can't find the asset, try the PU
            $cumulusCIPProperties = CumulusCIPFuncs::searchAssetPropertiesFromName($PUassetName);
        }

        if ($cumulusCIPProperties) {
            if ($showText) {
                $cipSearchInfo = $cumulusCIPProperties->getCumulusCIPSearchInfo();
                echo 'Asset ' . $cardImage['image_name'] . ' (' . $cipSearchInfo->getSearchedName() . ') WAS FOUND<br>';
            }

            //if not received, update to received
            if (!strlen($cardImage['image_received'])) {
                $recordCreationTime = null;
                $recordCreationDate = $cumulusCIPProperties->getRecordCreated();

                if ($recordCreationDate) {
                    $recordCreationTime = strtotime($recordCreationDate);
                }

                if ($recordCreationTime) {
                    $updateData = array('image_received' => date('YmdHis', $recordCreationTime));
                } else {
                    $updateData = array('image_received' => date('YmdHis'));
                }

                $updateWhere = $dbCardFactory->quoteInto('id = ?', $cardImage['id']);
                $cardImagesTable->update($updateData, $updateWhere);
                $hasUpdated = true;
            }
        } else {
            if ($showText) {
                echo 'Asset ' . $cardImage['image_name'] . ' NOT FOUND<br>';
            }

            /**
             * Never reset the received status.
             * If it was ever received then it is still received!
             */
        }

        if ($showText) {
            echo '<hr>';
        }
    }

    return $hasUpdated;
}
