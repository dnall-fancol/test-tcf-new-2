<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');


$targets = '';

if (isset($_GET['targets'])) {
    $targets = $_GET['targets'];
}

$released = '';
if (isset($_GET['released'])) {
    $released = $_GET['released'];
}

$targets = explode(',', $targets);

mysql_query("SET AUTOCOMMIT=0");

$link = mysql_connect($dbCumulusQueueParams['host'],$dbCumulusQueueParams['username'],$dbCumulusQueueParams['password']);
$con = mysql_select_db($dbCumulusQueueParams['dbname'],  $link) or die('Could not select database.');

mysql_query("START TRANSACTION");

update($targets, $released);

mysql_close($link);


function update($targets, $released){        
    try{
        $count_ = 0;
        foreach($targets as $target){    
            $date_modified = date('Y-m-d h:i:s');
            $string_query = "UPDATE action_queue_holds SET released = '".$released."', date_modified = '".$date_modified."' WHERE id = ".$target;
            
            if(mysql_query($string_query)){
                $count_++;
            }else{	
                throw new Exception("Error try to insert");
            }
        }
      
        echo $count_;
        mysql_query("COMMIT");
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
}

