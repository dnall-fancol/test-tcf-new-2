<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");


require_once('../login/loginChecker.php');
require_once '../includes/class.JobJackets.php';
require_once '../includes/class.Subsets.php';
require_once '../includes/class.PaceJobPart.php';



$subset_id = '';
if (isset($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
}

$subset_side = '';
if (isset($_GET['subset_side'])) {
    $subset_side = $_GET['subset_side'];
}

$type = '';
if (isset($_GET['type'])) {
    $type = $_GET['type'];
}

$id = '';
if (isset($_GET['id'])) {
    $id = $_GET['id'];
}

if($type == ''){
    getCountSubsetSideCompositionNotes($subset_id, $subset_side);
}elseif($type == 'delete'){
    deleteSideCompositionNotes($subset_id, $subset_side, $id);
}else{
    getSubsetSideCompositionNotes($subset_id, $subset_side, $type);
}

function getSubsetSideCompositionNotes($subset_id, $subset_side, $type){ 
    
    try{ 

        $db = Zend_Registry::get('dbCardFactory');

        $notes = $db->select()->from('subset_side_composition_notes')->where('subset_id = ?', $subset_id)->where('subset_side = ?', $subset_side)->where('active = ?', 1);

        $rows = $db->query($notes)->fetchAll();

        $usersT = new Users();
        $div = '';
        
        foreach($rows as $i => $row){
            if(($type == 'query' && $row['composition_query'] == '') || ($type == 'comp' && $row['composition_note'] == '')){
                continue;
            }
            $user = $usersT->fetchById($row['created_by']);

            // if($i > 0 ){
            //     $div .= '<hr/>';
            // }
            
            $div .= '<div style="text-align: left; font-size: 12px;" class="div-note-'.$row['id'].'">';
            $div .= '   <div>';
            $div .= '       <span style="float: left;">'.$row['created_at'].'</span>';
            $div .= '       <span style="float: right;">'.$user["first_name"].' '.$user["last_name"].'</span>';
            $div .= '       <span style="float: right; position: absolute; right: 0; margin-top: 25px;"><span style="cursor: pointer;" class="action_note edit_note" data-id="'.$row['id'].'" onclick="edit_note('.$row['id'].')"> <img title="Edit" style="width: 14px;" class="" src="../images/paper-edit.png"/></span> <span style="cursor: pointer;" class="action_note delete_note" data-id="'.$row['id'].'" onclick="delete_note('.$row['id'].')"> <img title="Delete" style="width: 14px;" class="" src="../images/paper-delete.png"/> </span></span>';
            $div .= '   </div>';
            $div .= '   <div style="clear: both;">';
            $div .= '   </div>';
            $div .= '   <ul style="display: flex; width: 75%;">';
            if($type == 'query'){
                $div .= '       <li> <b class="list_composition_query">'.$row['composition_query'].'</b></li>';
            }else{
                $div .= '       <li> <b class="list_composition_note">'.$row['composition_note'].'</b></li>';
            }
            $div .= '   </ul>';
            $div .= '<hr/>';
            $div .= '</div>';
        }
            
        $result = array(
            'data'           => 'done',
            'composition'    => $div
        );

        echo json_encode($result);


    }catch (Exception $e){ 
        echo $e->getMessage();	
    }

    
}


function getCountSubsetSideCompositionNotes($subset_id, $subset_side){ 
    
    try{ 

        $db = Zend_Registry::get('dbCardFactory');

        $notes = $db->select('composition_query')->from('subset_side_composition_notes')->where('subset_id = ?', $subset_id)->where('subset_side = ?', $subset_side)->where('active = ?', 1)->where('composition_query != ? ', '');
        $rows_query = $db->query($notes)->rowCount();//->fetchAll();//

        $notes = $db->select('composition_note')->from('subset_side_composition_notes')->where('subset_id = ?', $subset_id)->where('subset_side = ?', $subset_side)->where('active = ?', 1)->where('composition_note != ? ', '');
        $rows_comp = $db->query($notes)->rowCount();//->fetchAll();//


        $result = array(
            'query'          => $rows_query,
            'composition'    => $rows_comp
        );

        echo json_encode($result);

    }catch (Exception $e){ 
        echo $e->getMessage();	
    }

    
}


function deleteSideCompositionNotes($subset_id, $subset_side, $id){ 
    
    try{ 

        mysql_query("UPDATE subset_side_composition_notes SET active=0 WHERE id='$id'");
        getCountSubsetSideCompositionNotes($subset_id, $subset_side);

    }catch (Exception $e){ 
        echo $e->getMessage();	
    }

    
}
