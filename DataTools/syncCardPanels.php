<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.Cards.php');
require_once('../includes/class.SubsetVariables.php');
require_once('../includes/class.CardVariables.php');

$subsetsTable = new Subsets();
$cardPanelsTable = new CardPanels();
$subsetPanelsClass = new SubsetPanels();
$cardsClass = new Cards();
$subsetVariablesClass = new SubsetVariables();
$cardVariablesClass = new CardVariables();
$dbCardFactory = Zend_Registry::get('dbCardFactory');
$projectId = null;

if (isset($_REQUEST) && !empty($_REQUEST['projectId'])) {
    $projectId = (int)$_REQUEST['projectId'];
}

$select = $dbCardFactory->select()->from('subsets', array('subset_id' => 'subsets.id'))
    ->join('components', 'subsets.component_id = components.id')
    ->join('projects', 'components.project_id = projects.id')
    ->where('projects.active = ?', '1')
    ->order('subsets.id');

if ($projectId) {
    $select->where('projects.id = ?', $projectId);
}

$subsets = $dbCardFactory->fetchAll($select);

foreach ($subsets as $subset) {
    set_time_limit(500);
    $subID = $subset['subset_id'];
    $subset = $subsetsTable->fetchById($subID);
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
                echo "<br>Added card panel - TCID:{$card->topps_card_id} - CaPanId:{$card_panel_id}";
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
                    echo "<br>Added card variable - TCID:{$card->topps_card_id} - CaPanId:{$card_panel_id} - CardVarId:{$id}";
                }
            }
        }
    }

    $subsetPanelSelect = $subsetPanelsClass->getAdapter()->select()->from('subset_panels', 'id');
    $cardPanelSelect = $cardPanelsTable->select()->where('subset_panel_id NOT IN ?', $subsetPanelSelect);
    $cardPanels = $cardPanelsTable->fetchAll($cardPanelSelect);

    if (count($cardPanels) > 0) {
        foreach ($cardPanels as $cardPanel) {
            $cardVariablesClass->delete($cardVariablesClass->getAdapter()->quoteInto(" card_panel_id = ? ", $cardPanel->id));
            $cardPanelsTable->delete($cardPanelsTable->getAdapter()->quoteInto(" id = ? ", $cardPanel->id));
        }
    }
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Sync Card Panels</title>
</head>
<body>
DONE
</body>
</html>