<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");


require_once('../login/loginChecker.php');

$project = '';
if (isset($_POST['project_code'])) {
    $project = $_POST['project_code'];
}
$type = '';
if (isset($_POST['type_jj'])) {
    $type = $_POST['type_jj'];
}
$type_name = '';
if (isset($_POST['type_name'])) {
    $type_name = $_POST['type_name'];
}

mysql_query("SET AUTOCOMMIT=0");
$con = mysql_select_db($dbCardFactoryParams['dbname'], mysql_connect($dbCardFactoryParams['host'],$dbCardFactoryParams['username'],$dbCardFactoryParams['password']) ) or die('Could not select database.');
mysql_query("START TRANSACTION");

update($project, $type, $type_name);

function update($project, $type, $type_name){   

    try{ 

        $directory = '\\\\192.168.14.195\\XMPieStorage\\'.$project.'\\raw\\';
        $directory1 = '\\\\192.168.14.195\\XMPieStorage\\'.$project.'\\raw\\_files_re_piped\\';
        $directory2 = '\\\\192.168.14.195\\XMPieStorage\\'.$project.'\\raw\\moved_by_pip\\';
        $directory3 = '\\\\192.168.14.195\\XMPieStorage\\'.$project.'\\raw\\moved_by_restaging\\';

        $sql = "SELECT  ci.image_name 
                FROM subset_panels sp
                INNER JOIN card_panels cp ON sp.id = cp.subset_panel_id
                INNER JOIN card_images ci ON cp.id = ci.card_panel_id
                INNER JOIN cards ca ON cp.card_id = ca.id
                WHERE ci.image_name LIKE '".$project."%'";

        if (strpos($type, 'Subset' ) === false) {
            $sql .= " AND cp.board =".$type_name ;
        }else{
            $sql .= " AND sp.subset_id =".$type_name ;
        }

        $sql .= " AND ca.active=1";

        $query_file = mysql_query($sql);
        $images = array();

        while($row = mysql_fetch_assoc($query_file)){
            $name = $row["image_name"];
            $file_name1 = $directory.$row["image_name"].'.psd';
            $file_name2 = $directory1.$row["image_name"].'.psd';
            $file_name3 = $directory2.$row["image_name"].'.psd';
            $file_name4 = $directory3.$row["image_name"].'.psd';

            $file_name = "";
            $currentModified = 0;

            if (file_exists($file_name1)) {
                $file_name = $file_name1;
                $currentModified = filectime($file_name1);
            } 
            if (file_exists($file_name2) && ($currentModified < filectime($file_name2))) {
                $file_name = $file_name2;
                $currentModified = filectime($file_name2);
            } 
            if (file_exists($file_name3) && ($currentModified < filectime($file_name3))) {
                $file_name = $file_name3;
                $currentModified = filectime($file_name3);
            } 
            if (file_exists($file_name4) && ($currentModified < filectime($file_name4))) {
                $file_name = $file_name4;
                $currentModified = filectime($file_name4);
            } 

            if($file_name == ""){array_push($images, $name); }
            if((stripos($file_name, '_files_re_piped') === false && stripos($file_name, 'moved_by_pip') === false && stripos($file_name, 'moved_by_restaging') === false)){continue;}

            if (!copy($file_name, $directory.$row["image_name"].'.psd')) {
                echo "Error al copiar $file_name...\n";
            }
            if (!copy($file_name, $directory.$row["image_name"].'_silo.psd')) {
                echo "Error al copiar $file_name...\n";
            }

        }      
        
       
        $result = array(
            'data'      => 'done',
            'images'    => $images
        );

        echo json_encode($result);


    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }

    
}
