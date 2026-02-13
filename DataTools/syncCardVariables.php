<?php
require_once('../includes/config.inc.php');

require_once('../includes/class.CardVariables.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetVariables.php');


$select = $dbCardFactory->select()
    ->from('subsets', array('subset_id' => 'subsets.id'))
    ->join('components', 'subsets.component_id = components.id', array())
    ->join('projects', 'components.project_id = projects.id', array())
    ->where('projects.active')
    ->where('NOT projects.shipped_product')
    ->order('subsets.id');

$subsets = $dbCardFactory->fetchAll($select);

$subsetsTable = new Subsets();
$cardVariablesTable = new CardVariables();
$subsetVariablesTable = new SubsetVariables();

foreach ($subsets as $specSub) {
    $subID = $specSub['subset_id'];
    $subset = $subsetsTable->fetchById($subID);

    foreach ($subset->getPanels() as $subsetPanel) {
        foreach ($subsetPanel->getCardPanels() as $cardPanel) {

            $cardVariablesSelect = $cardVariablesTable->select()
                ->where("card_panel_id = ?", $cardPanel->id);

            $cardVariables = $cardVariablesTable->fetchAll($cardVariablesSelect);

            foreach ($cardVariables as $cardVariable) {

                $specificCardSubVarID = $cardVariable->subset_variable_id;

                //build query
                $subVarSelect = $subsetVariablesTable->select()
                    ->where("id = ?", $specificCardSubVarID);
                //execute query
                $subVarSelResult = $subsetVariablesTable->fetchRow($subVarSelect);

                if (!$subVarSelResult) {
                    // if the subset variable no longer exists, delete the card variable that references it
                    $cardVariable->delete();
                }

            }

            foreach ($subsetPanel->getVariables() as $subsetVariable) {
                //build query
                $cardVariableSelect = $cardVariablesTable->select()
                    ->where("card_panel_id = ?", $cardPanel->id)
                    ->where("subset_variable_id = ?", $subsetVariable->id);
                //execute query
                $cardVar = $cardVariablesTable->fetchRow($cardVariableSelect);

                //create card panel if it doesnt exist
                if (!$cardVar) {
                    //build insert data
                    $insertData['card_panel_id'] = $cardPanel->id;
                    $insertData['subset_variable_id'] = $subsetVariable->id;
                    //do insert
                    $cardVariablesTable->insert($insertData);
                }
            }
        }
    }

}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Sync Card Variables</title>
</head>

<body>
DONE
</body>
</html>