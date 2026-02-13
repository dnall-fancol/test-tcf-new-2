<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Cards.php');

$projectCode = '21SWMW';
$subsetNames = array(
    'TRIPLE AUTOGRAPH CARDS',
    'GALACTIC AUTOGRAPH BOOK',
    'STAMP CARDS',
);

//$projectCode = '10TSFB';
//$subsetNames = array('Autographed Rookies');

$projectsT = new Projects();
$project = $projectsT->fetchByCode($projectCode);

if (!$project) {
    die("No project found.");
}

$jsonData = array('project' => array(
    'code' => $project->code,
    'name' => $project->name,
    'components' => array()
));

$subsetsT = new Subsets();
$cardImagesT = new CardImages();
$subVariablesT = new SubsetVariables();
$cardVariablesT = new CardVariables();

foreach ($subsetNames as $subsetName) {
    $subset = $subsetsT->fetchByNameAndProject($subsetName, $project->id);

    if ($subset) {
        $component = $subset->getComponent();

        if ($component) {
            if (!isset($jsonData['project']['components'][$component->id])) {
                $jsonData['project']['components'][$component->id] = array(
                    'name' => $component->name,
                    'designs' => array(),
                );
            }

            $jsonData['project']['components'][$component->id]['designs'][$subset->id] = array(
                'name' => $subset->name,
                'design_panels' => array(),
                'cards' => array(),
            );

            foreach ($subset->getPanels() as $subsetPanel) {
                $jsonData['project']['components'][$component->id]['designs'][$subset->id]['design_panels'][$subsetPanel->id] = array(
                    'code' => $subsetPanel->panel_code,
                );

                foreach ($subsetPanel->getVariables() as $subPanVariable) {
                    $subPanVarType = $subPanVariable->getVariableType();

                    $jsonData['project']['components'][$component->id]['designs'][$subset->id]['design_panels'][$subsetPanel->id]['design_variables'][$subPanVariable->id] = array(
                        'name' => $subPanVariable->name,
                        'type' => $subPanVarType->name,
                        'source_table' => $subPanVariable->source_table,
                        'source_field' => $subPanVariable->source_field,
                        'source_position' => $subPanVariable->source_position,
                        'composition_data_target_field' => $subPanVariable->composition_data_target_field,
                    );
                }
            }

            foreach ($subset->getCards() as $card) {
                $jsonData['project']['components'][$component->id]['designs'][$subset->id]['cards'][$card->id] = array(
                    'topps_card_id' => $card->topps_card_id,
                    'card_panels' => array(),
                );

                foreach ($card->getCardPanels() as $cardPanel) {
                    $capSubsetPanel = $cardPanel->getSubsetPanel();

                    $jsonData['project']['components'][$component->id]['designs'][$subset->id]['cards'][$card->id]['card_panels'][$cardPanel->id] = array(
                        'design_panel_code' => $capSubsetPanel->panel_code,
                        'card_images' => array(),
                        'card_variables' => array(),
                    );

                    $cardImages = $cardImagesT->fetchByPanelId($cardPanel->id);

                    foreach ($cardImages as $cardImage) {
                        $jsonData['project']['components'][$component->id]['designs'][$subset->id]['cards'][$card->id]['card_panels'][$cardPanel->id]['card_images'][$cardImage->id] = array(
                            'name' => $cardImage->image_name,
                            'position' => $cardImage->image_position,
                            'side' => $cardImage->card_panel_side,
                            'image_download' => "http://toppscardfactory.rex3.com/api/getCropsterImage.php?imageName={$cardImage->image_name}",
                        );
                    }

                    $cardVariables = $cardVariablesT->fetchByCardPanelId($cardPanel->id);

                    foreach ($cardVariables as $cardVariable) {
                        $subsetVariable = $cardVariable->getSubsetVariable();

                        $jsonData['project']['components'][$component->id]['designs'][$subset->id]['cards'][$card->id]['card_panels'][$cardPanel->id]['card_variables'][$cardVariable->id] = array(
                            'value' => $cardVariable->variable_value,
                            'design_variable_name' => $subsetVariable->name,
                        );
                    }

                    foreach ($cardPanel->getSubjects() as $cardSubject) {
                        $jsonData['project']['components'][$component->id]['designs'][$subset->id]['cards'][$card->id]['card_panels'][$cardPanel->id]['card_subjects'][$cardSubject->id] = array(
                            'subject_number' => $cardSubject->subject_number,
                            'first_name' => $cardSubject->first_name,
                            'last_name' => $cardSubject->last_name,
                        );
                    }
                }
            }
        } else {
            die("Component not found.");
        }
    } else {
        die("Subset not found.");
    }
}

$jsonName = "misc-files/ProjectOutput_{$project->code}_" . date('Y-m-d') . '_' . time() . '.json';
$jsonFile = fopen($jsonName, 'w');
fwrite($jsonFile, json_encode($jsonData));
fclose($jsonFile);
