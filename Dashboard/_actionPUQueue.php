<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$email = $User["email"];
$method = '';
$read_from = '';

if (isset($_GET['method'])) {
    $method = $_GET['method'];
}

$targets = '';

if (isset($_GET['targets'])) {
    $targets = $_GET['targets'];
}

if (isset($_GET['read_from'])) {
    $read_from = $_GET['read_from'];
}

$targets = explode(',', $targets);

$read_from = ($read_from == 2) ? "TPIA" : "SL";

mysql_query("SET AUTOCOMMIT=0");

$link = mysql_connect($dbCumulusQueueParams['host'],$dbCumulusQueueParams['username'],$dbCumulusQueueParams['password']);
$con = mysql_select_db($dbCumulusQueueParams['dbname'],  $link) or die('Could not select database.');

mysql_query("START TRANSACTION");
if (isset($_GET['function']) && $_GET['function'] == 'insert') {
    insert($targets, $method, $email, $read_from);
}elseif (isset($_GET['function']) && $_GET['function'] == 'remove') {
    delete($targets);
}elseif (isset($_GET['function']) && $_GET['function'] == 'jobjacket') {
    foreach($targets as $target){  
        $target = explode('-', $target);
        insert(array($target[0]), $target[1], $email, $read_from);
    }
}
mysql_close($link);


function insert($targets, $method, $email, $read_from){    
    

    $mPU = "PU";
    $count_PU = 0;
    $count_exist = 0;
    $count_error = 0;
    if(trim($method) == 'PU:SE'){
        $mPU = "PU:SE";
    }
    try{
        foreach($targets as $target){    
            $date_created = date('Y-m-d h:i:s');
            $target = explode('/', $target);
            
            if(count($target) > 1){
                $read = $target[1];
            }else{
                $read = '';
            }
            $target = $target[0];
            $temp = explode('=', $target);
            
            $select = "SELECT id, date_created, date_modified FROM action_queue WHERE catalog_name = 'Topps' 
                                                           AND image_name = '" . $temp[0] . "' 
                                                           AND image_ext = '999' 
                                                           AND action = 'puller-alarm'";

            $data = mysql_fetch_assoc(mysql_query($select));
            if($data["date_created"] != ''){
                $count_exist++;
                $date_created = ($data["date_created"] != NULL) ? $data["date_created"] : date('Y-m-d h:i:s');
                $string_delete = "DELETE FROM action_queue WHERE action = 'puller-alarm' AND id = ".$data["id"];  
                mysql_query($string_delete);
            }
            if($temp[0] == '' || $temp[1] == ''){
                $count_error++;
                continue;
            }
            $replace = array("*", "**", " (PIP)", " (RM)", " (SE)", "(PIP)", "(RM)", "(SE)");
            $temp[1] = str_replace($replace, "", $temp[1]);
            $image_name = strtoupper($temp[0]);
            
            $string_query = "INSERT INTO action_queue 
                                    (catalog_name, image_name, image_ext, action, action_param_1, last_message, last_error, date_created, date_modified,  
                                    image_record_id) 
                                    VALUES 
                                    ('Topps', '" . $image_name . "', '999',  'puller-alarm', NULL, 
                                    '<message><taskID><![CDATA[0]]></taskID>
                                    <user><![CDATA[U:{98ca1422-0171-4d1d-8b84-8cdda4ab70ae}:pu_script:::::pu_script]]></user>
                                    <email><![CDATA[\"".$mPU." Script\" <".$email.">]]></email>
                                    <vendorID><![CDATA[1]]></vendorID>
                                    <src_catalog_id><![CDATA[11]]></src_catalog_id>
                                    <src_catalog_name><![CDATA[".$read."]]></src_catalog_name>
                                    <src_category_id><![CDATA[726753]]></src_category_id>
                                    <src_category_full_name><![CDATA[" . $image_name . "]]></src_category_full_name>
                                    <src_is_pickup><![CDATA[true]]></src_is_pickup>
                                    <src_pickup_name><![CDATA[" . $temp[1] . "]]></src_pickup_name>"; 

            if(trim($method) == 'PU:CROP'){     
                $string_query .= " <src_pickup_cropster_image><![CDATA[" . $temp[1] . "]]></src_pickup_cropster_image> ";
            }else if(trim($method) == 'PU:RM'){ 
                $string_query .= "";
            }else if(trim($method) == 'PU:SE'){ 
                $string_query .= " <src_pickup_cropster_image><![CDATA[" . $temp[1] . "]]></src_pickup_cropster_image> 
                                <src_pickup_effect_image><![CDATA["  .$temp[1] . "]]></src_pickup_effect_image>";
            }

                            $string_query .= "
                            <retouched><![CDATA[true]]></retouched>
                            <needsResize><![CDATA[true]]></needsResize>
                            <approveOverride><![CDATA[false]]></approveOverride>
                            <timestamp><![CDATA[03/04/2020 11:14:39 AM]]></timestamp>
                            <src_record_name><![CDATA[103ed327-57fa-11ea-898a-00155d0df104GettyImages-1208272573.jpg]]></src_record_name>
                            <src_record_id><![CDATA[257175]]></src_record_id>
                            <src_image><![CDATA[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]]></src_image>
                            <src_record_url><![CDATA[http://38.105.215.38/TPIA/A/TPIA/257175?encoding=UTF-8]]></src_record_url>
                            <src_record_file><![CDATA[Windows: //192.168.15.201/imagedump/HighRes/The_Topps_Company/Baseball/2020/20HBHN/CLUBHOUSE COLLECTION QUAD RELICS/103ed327-57fa-11ea-898a-00155d0df104GettyImages-1208272573.jpg]]></src_record_file>
                            <file_size><![CDATA[8349233]]></file_size>
                            </message>', 
                            '', 
                            '".$date_created."', Null, '0')";

            
            if(mysql_query($string_query)){
                $count_PU++;
                // echo $temp[0]." was insert correctly.\n";
            }else{	
                throw new Exception("Error try to insert");
            }
        }
        if($count_exist > 0){
            echo $count_exist.' exists in Queue and was Update. ';
        }
        if($count_error > 0){
            echo $count_error.' with errors. ';
        }
        echo $count_PU-$count_exist;
        mysql_query("COMMIT");
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
}

function delete($targets){    
    $count_PU = 0;
    try{
        foreach($targets as $target){    
            $temp = explode('=', $target);

            $string_query = "DELETE FROM action_queue WHERE action = 'puller-alarm' AND image_name LIKE '%" . $temp[0] . "%'";            
            
            if(mysql_query($string_query)){
                $count_PU++;
            }else{	
                throw new Exception("Error try to delete");
            }
        }
        mysql_query("COMMIT");
        echo  $count_PU;
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }
}
