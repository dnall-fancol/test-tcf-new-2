<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$user_id = $User["id"];

$separation = '';

if (isset($_GET['separation'])) {
    $separation = $_GET['separation'];
}

mysql_query("SET AUTOCOMMIT=0");

if (isset($_GET['separation'])) {
    saveSeparations($separation);
}


function saveSeparations($separation){    
    
    
    mysql_query("START TRANSACTION");

    try{   
        // INSERT 
        $string_query = "INSERT INTO licensor_separations 
        (separation, active) 
        VALUES 
        ('".$separation."', 1)";

        if(mysql_query($string_query)){
            // echo $target." was insert correctly.\n";
        }else{	
            throw new Exception("Error try to insert");
        }

        $licensor_separations_array = array();
    
        $res = mysql_query("SELECT * FROM licensor_separations WHERE active = 1 ORDER BY licensor_separations.separation ASC");

        $i = 0;        
        while ($row = mysql_fetch_assoc($res)) {
            $licensor_separations_array[$i]['id'] = $row['id'];
            $licensor_separations_array[$i]['separation'] = $row['separation'];
            $i++;
        }


        echo json_encode($licensor_separations_array);

        mysql_query("COMMIT");
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
}
