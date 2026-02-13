<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$subset = '';

if (isset($_GET['subset'])) {
    $subset = $_GET['subset'];
}

$cps = '';

if (isset($_GET['cps'])) {
    $cps = $_GET['cps'];
}

mysql_query("SET AUTOCOMMIT=0");

if (isset($_GET['subset'])) {
    getSubsetLicensorSeparations($subset, $cps);
}

function getSubsetLicensorSeparations($subset, $cps){    
    
    try{        
            
        $licensor_separations_array = array();
        
        $res = mysql_query("SELECT licensor_separation_id FROM subset_licensor_separations WHERE subset_id = " . $subset . " AND panel_side = '" . $cps ."'");

        while ($row = mysql_fetch_assoc($res)) {
            array_push( $licensor_separations_array,intval($row['licensor_separation_id']) );
        }
        echo json_encode($licensor_separations_array);
    }catch (Exception $e){
        echo $e->getMessage();	
    }
}
