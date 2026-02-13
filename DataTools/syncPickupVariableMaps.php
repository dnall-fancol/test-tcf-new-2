<?php

set_time_limit(0);
ini_set("memory_limit", "256M");
ini_set("max_execution_time", "0");

//require_once('../includes/config.inc.php');
//require_once('../includes/class.SubsetVariables.php');
//require_once('../includes/class.CardVariables.php');

$SubsetPanelID = mysql_real_escape_string($_REQUEST['subsetPanelId']);

$PickVarMapSyncer = new SyncPickupVariableMaps($SubsetPanelID);

class SyncPickupVariableMaps {
    
    public $SubsetPanelID; 
    public $SubsetVariables;
    
    public function __construct($SubsetPanelID)
    {
        $this->SubsetPanelID = $SubsetPanelID;
        
        $SubsetVariablesTable = new SubsetVariables();
        $this->SubsetVariables = $SubsetVariablesTable->fetchBySubsetPanelId($this->SubsetPanelID);
    } 
    
    public function checkMapsTableAndEditCardVariables()
    {
        $CardVariablesTable = new CardVariables();
        
        // iterate through the subset variables for the panel
        foreach($this->SubsetVariables as $SubsetVariable)
        {   
            $res = mysql_query("SELECT source_variable_id FROM pickup_variable_maps WHERE target_variable_id='{$SubsetVariable['id']}'");
            // iterate through the maps table for target variables that match the subset variable
            while($row = mysql_fetch_assoc($res))
            {
                // get the source variable id and get its value from the card variables table
                $CardVariable = $CardVariablesTable->fetchById($row['source_variable_id']);
                // update the target variable value with the new value from the source variable value
                $insertData['variable_value'] = $CardVariable['variable_value'];
                $where = $CardVariablesTable->getAdapter()->quoteInto('id = ?', $SubsetVariable['id']); 
                $CardVariablesTable->update($insertData, $where);
            }
        }
    }   
}

?>