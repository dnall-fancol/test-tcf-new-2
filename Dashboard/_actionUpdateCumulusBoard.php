<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$email = $User["email"];

$board = '';
if (isset($_GET['board'])) {
    $board = $_GET['board'];
}

mysql_query("SET AUTOCOMMIT=0");

$con = mysql_select_db($dbCumulusQueueParams['dbname'], mysql_connect($dbCumulusQueueParams['host'],$dbCumulusQueueParams['username'],$dbCumulusQueueParams['password']) ) or die('Could not select database.');
mysql_query("START TRANSACTION");

update($board);



function update($board){   
    try{   
        $string_query = "INSERT INTO cumulus_queue.action_queue (catalog_name, image_name, image_ext, action, last_message) VALUES ('Topps_Production', '".$board."', '999', 'data_update', '<message><active>1</active></message>');";        
        // var_dump($string_query);die;
        if(mysql_query($string_query)){
            mysql_query("COMMIT");
            echo 'The Board was Update.';
        }else{	
            throw new Exception("Error try to update Board");
        }
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
}
