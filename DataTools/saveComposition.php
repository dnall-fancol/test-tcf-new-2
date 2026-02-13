<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$user_id = $User["id"];

$subset_id = '';
if (isset($_GET['subset_id'])) {
    $subset_id = (int)$_GET['subset_id'];
}

$subset_side = '';
if (isset($_GET['subset_side'])) {
    $subset_side = mysql_real_escape_string($_GET['subset_side']);
}

$composition_query = '';
if (isset($_GET['composition_query'])) {
    $composition_query = mysql_real_escape_string($_GET['composition_query']);
}


$composition_note = '';
if (isset($_GET['composition_note'])) {
    $composition_note = mysql_real_escape_string($_GET['composition_note']);
}

$id = '';
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
}

mysql_query("SET AUTOCOMMIT=0");

if ($subset_id) {
    saveComposition($subset_id, $subset_side, $composition_query, $composition_note, $user_id, $id);
}

function saveComposition($subset_id, $subset_side, $composition_query, $composition_note, $user_id, $id){    
    
    mysql_query("START TRANSACTION");

    try{   

        // INSERT 
            $string_query = 'INSERT INTO subset_side_composition_notes 
            (created_by, subset_id, subset_side, composition_query, composition_note) 
            VALUES 
            ("'.$user_id.'", "'.$subset_id.'", "'.$subset_side.'", "'.$composition_query.'", "'.$composition_note.'")';

            if(mysql_query($string_query)){
            }else{	
                throw new Exception("Error try to insert");
            }

        // DELETE
        mysql_query("UPDATE subset_side_composition_notes SET active=0 WHERE id='$id'");
        //getCountSubsetSideCompositionNotes($subset_id, $subset_side);

        echo "The Subset Side Composition Notes was inserted correctly";        
        mysql_query("COMMIT");
    }catch (Exception $e){
        mysql_query("ROLLBACK");
        error_log($e);
        echo $e->getMessage();	
    }
}
