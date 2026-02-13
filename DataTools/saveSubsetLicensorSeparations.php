<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$user_id = $User["id"];

$subset = '';

if (isset($_GET['subset'])) {
    $subset = $_GET['subset'];
}
$cps = '';

if (isset($_GET['cps'])) {
    $cps = $_GET['cps'];
}
$targets = '';
if (isset($_GET['target'])) {
    $targets = explode(',', $_GET['target']);
}

mysql_query("SET AUTOCOMMIT=0");

if (isset($_GET['subset'])) {
    saveSubsetLicensorSeparations($subset, $cps, $targets, $user_id);
}


function saveSubsetLicensorSeparations($subset, $cps, $targets, $user_id){    
    
    
    mysql_query("START TRANSACTION");

    try{   

        // DELETE ALL FROM SUBSET
        $string_query = "DELETE FROM subset_licensor_separations WHERE subset_id = " . $subset . " AND panel_side = '" . $cps ."'";    
        if(mysql_query($string_query)){
            // echo 'All was deleted.';
        }else{	
            throw new Exception("Error try to delete");
        } 

        // INSERT 
        foreach($targets as $target){
            $string_query = "INSERT INTO subset_licensor_separations 
            (created_by, subset_id, panel_side,	licensor_separation_id) 
            VALUES 
            ('".$user_id."', '".$subset."', '".$cps."', '".$target."')";

            if(mysql_query($string_query)){
                // echo $target." was insert correctly.\n";
            }else{	
                throw new Exception("Error try to insert");
            }
         }

        echo "The Subset Licensor Separations were inserted correctly";        
        mysql_query("COMMIT");
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
}
