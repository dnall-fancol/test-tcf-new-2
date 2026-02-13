<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");


require_once('../login/loginChecker.php');
require_once '../includes/class.JobJackets.php';
require_once '../includes/class.Subsets.php';
require_once '../includes/class.PaceJobPart.php';


$project = '';
if (isset($_GET['project'])) {
    $project = $_GET['project'];
}
$jj = '';
if (isset($_GET['jj'])) {
    $jj = $_GET['jj'];
}
$board = '';
if (isset($_GET['board'])) {
    $board = $_GET['board'];
}

getSubsets($jj, $project, $board);

function getSubsets($jj, $project, $board){   

    try{ 
        
        $jobJacketsT = new JobJackets();
        $subsets = new Subsets();        
        $paceJobParts = new PaceJobParts();
        $subset_name = array();
        $subset_list = '';
        $subset_list_aa = '';        
        
        $dbTcf = new mysqli('10.224.160.21', 'rexuser', 'rex3dogs', 'topps_card_factory');

        $jobjacket = $jobJacketsT->fetchById($jj);
        $subs_array = explode(',', $jobjacket["partial_proof_subsets"]);
        $pacejp = $paceJobParts->fetchById($jobjacket["pace_job_part_id"]);

        $select = "Select partial_proof_subsets, card_panel_side FROM job_jackets where pace_job_part_id = '".$jobjacket["pace_job_part_id"]."'";
        $pp = $dbTcf->query($select);
        $subs = '';
        $i = 0;
        $subset_list .= '<div style = "display: flex;">'; 
        while ($row = $pp->fetch_assoc()) {

            $subs = substr($row['partial_proof_subsets'], 0, strlen($row['partial_proof_subsets'])-1) ;
            if($subs == ''){continue;}
            if($row['card_panel_side'] == 'F'){
                $subset_list .= '<div style = "width: 50%;"><p style="margin: 5px 0;"><b>FRONT</b></p>'; 
            }elseif($row['card_panel_side'] == 'B'){
                $subset_list .= '</div><div style = "width: 50%;"><p style="margin: 8px 0 5px;"><b>BACK</b></p>'; 
            }
            
            $select = "SELECT DISTINCT (name), subsets.id as card_panel_side
                       FROM subsets
                       WHERE subsets.id in (".$subs.")";
                       $ss = $dbTcf->query($select);

                       while ($sub = $ss->fetch_assoc()) {
                        $subset_list .= '<p style="font-size: 12px; margin: 0 0 5px 5px;">'.$sub['name'].'</p>';
                    }
        }
        $subset_list .= '</div></div>'; 
        
        $pp = substr($jobjacket["partial_proof_subsets"], 0, -1);
        $subset_array = array();
        //UP
    
                        $select = "SELECT DISTINCT (su.name), su.id as subset_id, cp.id, sp.panel_code
                        FROM card_panels cp
                        INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                        INNER JOIN cards ca ON cp.card_id = ca.id
                        INNER JOIN subsets su ON ca.subset_id = su.id
                        INNER JOIN components co ON su.component_id = co.id
                        INNER JOIN projects pr ON co.project_id = pr.id
                        LEFT JOIN basic_card_types bct ON su.card_type = bct.id
                        WHERE cp.board = ".$board."
                        AND pr.code LIKE '" . $project . "%'
                        AND su.id in (".$pp.")
                        ";

                        
        $anno2 = $dbTcf->query($select);
        
        while ($row = $anno2->fetch_assoc()) {
            
            if (!strpos($subset_list, $row['name']) === false) {
                if (!in_array($row['name'], $subset_array)) {
                    array_push($subset_array, $row['name']);
                    $subset_list_aa .= '<p style="font-size: 12px; margin: 0 0 5px 5px;">'.$row['name'].'</p>';
                }
                
            }
        }
            
        $result = array(
            'data'           => 'done',
            'subset_name'    => $subset_name,
            'subset_list'    => $subset_list,
            'side'           => $jobjacket["card_panel_side"],
            'part'           => $pacejp["job_part"],
            'board'          => $jobjacket["name_description"],
            'annotation'     => $subset_list_aa
        );

        echo json_encode($result);


    }catch (Exception $e){
        echo $e->getMessage();	
    }

    
}
