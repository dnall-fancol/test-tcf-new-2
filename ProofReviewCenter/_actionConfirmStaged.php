<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');
require_once('../includes/class.CardImagesCumulusData.php');
require_once('../includes/class.CumulusAssetRecords.php');
require_once('../includes/class.CardImagesCumulusData.php');
require_once('../Dashboard/class.CardImagesNoZ.php');
require_once('_actionConfirmStagedXMPieSftp.php');

$email = $User["email"];

$id = '';
if (isset($_GET['id'])) {
    $id = $_GET['id'];
}
$project = '';
if (isset($_GET['project'])) {
    $project = $_GET['project'];
}
$side = '';
if (isset($_GET['side'])) {
    $side = $_GET['side'];
}
$panel = '';
if (isset($_GET['panel'])) {
    $panel = $_GET['panel'];
}
$subset = '';
if (isset($_GET['subset'])) {
    $subset = $_GET['subset'];

}

mysql_query("SET AUTOCOMMIT=0");
$con = mysql_select_db($dbCardFactoryParams['dbname'], mysql_connect($dbCardFactoryParams['host'],$dbCardFactoryParams['username'],$dbCardFactoryParams['password']) ) or die('Could not select database.');
mysql_query("START TRANSACTION");

update($id, $project, $side, $panel, $subset);

function update($id, $project, $side, $panel, $subset){   

    try{       
        
        $notstaged='';
        $staged='';
        $countnotstaged = 0;
        $countstaged = 0;

        $stageXMPieSftp = new stageXMPieSftp();

        // Calc %
        //$xmpieBaseDir = '\\\\192.168.14.195\\XMPieStorage\\';
        $xmpieBaseDir = '/XMPieStorage/';

        //$directory = '\\\\192.168.14.195\\XMPieStorage\\'.$project.'\\raw\\';
        $directory = $xmpieBaseDir.$project.'/raw/';
        //$files  = scandir($directory); 
        $files = $stageXMPieSftp->scandir($directory);

        $names = array();
        foreach($files as $file){
            if($file == "." || $file == ".."  || $file == ".DS_Store" || strpos($file, $project) === false){continue;}
            $replace = array(".psd", "_silo", ".PSD");
            array_push($names, str_replace($replace, '', $file));            
        }
        $stageds = array_unique($names);

        $sql = "SELECT  ci.image_name 
                FROM subset_panels sp
                INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                INNER JOIN card_images ci ON cp.id = ci.card_panel_id
                INNER JOIN cards ca ON cp.card_id = ca.id
                WHERE ci.image_name LIKE '".$project."%'";

       if (strpos($subset, 'subset_' ) === false) {
            $subset = str_replace('board_', '', $_GET['subset']);
            $sql .= " AND cp.board =".$subset ;
        }else{
            $subset = str_replace('subset_', '', $_GET['subset']);
            $sql .= " AND sp.subset_id =".$subset ;
        }

        $sql .= " AND ca.active=1";

        $query_file = mysql_query($sql);

        $count_staged = 0;
        $count_total = 0;

        while($row = mysql_fetch_assoc($query_file)){
            if (in_array($row["image_name"], $stageds)) {
                $count_staged++;
            }
            $count_total++;
        }       
        // End Calc %

        $ids = explode(",", $id);
        $total_ids = 0;
        foreach($ids as $item){

        $query = mysql_query("SELECT ci.*,
                                     sp.panel_code, 
                                     sp.default_frame_front_vertical, 
                                     sp.default_frame_back_vertical, 
                                     sp.default_frame_front_horizontal, 
                                     sp.default_frame_back_horizontal, 
                                     cp.orientation, 
                                     cp.board, 
                                     cp.cropster_lock_front, 
                                     cp.cropster_lock_back, 
                                     cp.pickup_card_front, 
                                     cp.pickup_card_back, 
                                     ca.active AS card_active, 
                                     ca.do_not_compose dnc, 
                                     ci.pickup_image AS pu_image 
                            FROM subset_panels sp 
                            INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id 
                            INNER JOIN card_images ci ON cp.id = ci.card_panel_id 
                            INNER JOIN cards ca ON cp.card_id = ca.id 
                            WHERE ci.image_name like '".$project."_".$item.$panel.$side."%'  ORDER BY ci.image_name ASC");


            while($row = mysql_fetch_assoc($query)){
                $dt_updated = strtotime($row['dt_updated']);
                $date = date("Y-m-d H", $dt_updated);

                $subquery = mysql_query("SELECT dt_updated
                            FROM proof_set_page_annotations pa 
                            WHERE pa.card_panel_id = ".$row['card_panel_id']." 
                            AND card_panel_side = '" . $side . "'
                            ORDER BY dt_updated DESC");//OREDR BY dt_updated ASC limit 1


                $dt_updated_anno = mysql_fetch_assoc($subquery);

                $date_anno = date("Y-m-d H", strtotime($dt_updated_anno["dt_updated"]));
                $total_ids++;
    
                $file_name = $xmpieBaseDir.$project.'\\raw\\'.$row['image_name'].'.psd';
                $file_name_silo = $xmpieBaseDir.$project.'\\raw\\'.$row['image_name'].'_silo.psd';
                
                //if (file_exists($file_name) || file_exists($file_name_silo)) {
                if ($stageXMPieSftp->file_exists($file_name) || $stageXMPieSftp->file_exists($file_name_silo)) {
                    //$dt_file_name = date("Y-m-d H", filectime($file_name));
                    //$dt_file_name_silo = date("Y-m-d H", filectime($file_name));
                    $dt_file_name_silo = $stageXMPieSftp->getFileLastModifiedDate($file_name);
                    $countstaged++;

                    if(($date_anno) && ($date_anno <= $dt_file_name_silo)){ //($date_anno <= $dt_file_name) && 
                        $notstaged .= '';
                    }else{
                        $notstaged .= str_replace($project.'_', '', $row['image_name']).'  ';
                        $countnotstaged++; 
                    }
                }else{	
                    $notstaged .= str_replace($project.'_', '', $row['image_name']).'  ';
                    $countnotstaged++;
                }
            }
        }


        $result = array(
            'data' => $notstaged,
            'staged' => $staged,
            'count' => $countnotstaged,
            'countS' => $countstaged,
            'countP' => $count_staged,
            'countT' => $count_total,
            'totalS' => $total_ids
        );

        echo json_encode($result);


    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }

    
}



function getIsTPIA()
{
    if ($this->isTPIA !== null) return $this->isTPIA;
    $tpia = $this->getTPIA();
    if ($tpia) {
        $this->isTPIA = $tpia->getIsTPIA();
    } else {
        $this->isTPIA = 0;
    }
    return $this->isTPIA;
}
