<?php

function syncCardPanelsAndImagesForProject($projectId)
{
    $cardImagesTable = new CardImages();
    $subsetsTable = new Subsets();
    $cardPanelsTable = new CardPanels();
    $subsetPanelsClass = new SubsetPanels();
    $cardsClass = new Cards();
    $subsetVariablesClass = new SubsetVariables();
    $cardVariablesClass = new CardVariables();
    $dbCardFactory = Zend_Registry::get('dbCardFactory');

    $select = $dbCardFactory->select()->from('subsets', array('subset_id' => 'subsets.id'))
        ->join('components', 'subsets.component_id = components.id')
        ->join('projects', 'components.project_id = projects.id')
        ->where('projects.id = ?', $projectId)
        ->where('projects.active = ?', '1')
        ->order('subsets.id');

    $subsets = $dbCardFactory->fetchAll($select);

    foreach ($subsets as $subset) {
        $subset = $subsetsTable->fetchById((int)$subset['subset_id']);
        $subsetPanels = $subsetPanelsClass->fetchPanelsBySubsetId($subset->id);
        $cards = $cardsClass->fetchBySubset($subset->id);
        $subsetVariables = $subsetVariablesClass->fetchBySubset($subset->id);

        foreach ($subsetPanels as $subsetPanel) {
            foreach ($cards as $card) {
                $cardPanelSelect = $cardPanelsTable->select()
                    ->where("card_id = ?", $card->id)
                    ->where("subset_panel_id = ?", $subsetPanel->id);

                $cardPanel = $cardPanelsTable->fetchRow($cardPanelSelect);

                // create card panel if it doesn't exist
                if (!$cardPanel) {
                    $insertData = array(
                        'card_id' => $card->id,
                        'subset_panel_id' => $subsetPanel->id,
                    );

                    $card_panel_id = $cardPanelsTable->insert($insertData);
                    echo "<br>Added card panel - TCID:{$card->topps_card_id} - CaPanId:{$card_panel_id}" . PHP_EOL;
                } else {
                    $card_panel_id = $cardPanel->id;
                }

                foreach ($subsetVariables as $subsetVariable) {
                    $is_exists = $cardVariablesClass->fetchByPanelId($card_panel_id, $subsetVariable->id);

                    if (!$is_exists) {
                        $data = array();
                        $data["card_panel_id"] = $card_panel_id;
                        $data["subset_variable_id"] = $subsetVariable->id;
                        $id = $cardVariablesClass->insert($data);
                        echo "<br>Added card variable - TCID:{$card->topps_card_id} - CaPanId:{$card_panel_id} - CardVarId:{$id}" . PHP_EOL;
                    }
                }
            }

            $cardPanels = $subsetPanel->getCardPanels();

            foreach ($cardPanels as $cardPan) {
                $cardImages = array();

                //foreach card panel, get the images that are on the panel
                $selectCardImages = $cardImagesTable->select()->where("card_panel_id = ?", $cardPan->id);

                //loop through the images, deleting those whose position is greater than the number of images specified by the subset panel.
                //if they are not greater, then add to an array to check (later) what needs to be added
                foreach ($cardImagesTable->fetchAll($selectCardImages) as $cardImage) {
                    //delete extra front images
                    if ($cardImage->card_panel_side == 'F'
                        && $cardImage->image_position > $subsetPanel->num_images_front) {
                        echo "<br>Deleted image - {$cardImage->image_name}" . PHP_EOL;
                        $cardImage->delete();
                    } //delete extra back images
                    else if ($cardImage->card_panel_side == 'B'
                        && $cardImage->image_position > $subsetPanel->num_images_back) {
                        echo "<br>Deleted image - {$cardImage->image_name}" . PHP_EOL;
                        $cardImage->delete();
                    } //else add to array
                    else {
                        $cardImages[$cardImage->card_panel_side][$cardImage->image_position] = $cardImage;
                    }
                }

                //add front images
                for ($i = 1; $i <= $subsetPanel->num_images_front; $i++) {
                    //if the image has not been added to this array, then it does not exist, so we must add it
                    if (!isset($cardImages['F'][$i])) {
                        $insertData = array();
                        $insertData['card_panel_id'] = $cardPan->id;
                        $insertData['card_panel_side'] = 'F';
                        $insertData['image_position'] = $i;
                        $insertData['subset_image_id'] = getSubsetImageIdPanelSide($subsetPanel->id, 'F', $i);
                        $cardImagesTable->insert($insertData);
                        echo "<br>Created image - {$insertData['card_panel_id']}-F-{$i}" . PHP_EOL;
                    }
                }

                //add back images
                for ($i = 1; $i <= $subsetPanel->num_images_back; $i++) {
                    //if the image has not been added to this array, then it does not exist, so we must add it
                    if (!isset($cardImages['B'][$i])) {
                        $insertData = array();
                        $insertData['card_panel_id'] = $cardPan->id;
                        $insertData['card_panel_side'] = 'B';
                        $insertData['image_position'] = $i;
                        $insertData['subset_image_id'] = getSubsetImageIdPanelSide($subsetPanel->id, 'B', $i);
                        $cardImagesTable->insert($insertData);
                        echo "<br>Created image - {$insertData['card_panel_id']}-B-{$i}" . PHP_EOL;
                    }
                }
            }
        }
    }
}

function getSubsetImageIdPanelSide($sub_panel_id, $panel_side, $img_pos)
{
    $res = mysql_query("SELECT si.id
                        FROM subset_images si
                        WHERE
                            si.subset_panel_id={$sub_panel_id}
                            AND si.panel_side='{$panel_side}'
                            AND si.image_position={$img_pos}
                            AND si.subject_number={$img_pos}");

    $row = mysql_fetch_assoc($res);
    return $row['id'];
}
