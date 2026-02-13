<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$email = $User["email"];

$id = '';
if (isset($_GET['id'])) {
    $id = $_GET['id'];
}

//var_dump($id); die;

mysql_query("SET AUTOCOMMIT=0");

$con = mysql_select_db($dbCardFactoryParams['dbname'], mysql_connect($dbCardFactoryParams['host'],$dbCardFactoryParams['username'],$dbCardFactoryParams['password']) ) or die('Could not select database.');

mysql_query("START TRANSACTION");
update($id);



function update($id){   
    try{   
        $string_query = "CALL update_images_changed_from_card_subjects(" . $id . ")";        
        
        if(mysql_query($string_query)){
            mysql_query("COMMIT");
            echo 'The Images was Update.';
        }else{	
            throw new Exception("Error try to update");
        }
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
}
