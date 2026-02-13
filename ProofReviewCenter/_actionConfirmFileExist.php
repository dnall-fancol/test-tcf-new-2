<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$project = '';
if (isset($_GET['project'])) {
    $project = $_GET['project'];
}
$subset = '';
if (isset($_GET['subset'])) {
    $subset = str_replace('subset_', '', $_GET['subset']);

}

mysql_query("SET AUTOCOMMIT=0");
$con = mysql_select_db($dbCardFactoryParams['dbname'], mysql_connect($dbCardFactoryParams['host'],$dbCardFactoryParams['username'],$dbCardFactoryParams['password']) ) or die('Could not select database.');

checkIfExist($project, $subset);

function checkIfExist($project, $subset){   

    try{ 

        $sql = "SELECT  s.rampage_name, s.name
        FROM subsets s
        WHERE s.id = '".$subset."'";
        $query_file = mysql_query($sql);
        $path = '';        
        $directory = '\\\\192.168.14.202\\main\\t\\topps\\CARDS\\'.$project.'\\'.$project.'_EDRs\\';
        $files = array_diff(scandir($directory), array('.', '..'));

        while($row = mysql_fetch_assoc($query_file)){
            $rampage_name = str_replace(array('_III', '_II', '_I'), '', $row['rampage_name']);
            $subset_name = $project.'_'.$row['name']; 


            foreach($files as $file){
                if(strpos($file, $rampage_name) === false && strpos($file, $subset_name) === false){
                    continue;
                }else{
                    if(strpos(strtolower($file), '.pdf') === false) continue;
                    $path = 'http://170.55.134.215/'.$project.'/'.$project.'_EDRs/'.$file;
                }
            }

            if($path == ''){
                $row_name = $row['name'];
                $pdf_name = array_reverse(explode(' ', $row_name));
                $length = count($pdf_name);
                
                foreach($pdf_name as $name){
                    if($length < 2 || $path != ''){
                        continue;
                    }else{
                        foreach($files as $file){
                            $row_name = str_replace(' '.$name, '', $row_name);
                            $row_name_ = str_replace(' ', '_', $row_name);
                            
                            if(strpos($file, $row_name) === false && strpos($file, $row_name_) === false){
                                continue;
                            }else{
                                if(strpos(strtolower($file), '.pdf') === false) continue;
                                $path = 'http://170.55.134.215/'.$project.'/'.$project.'_EDRs/'.$file;
                            }
                        }
                        $length--;
                    }
                }
            }
        }  
        echo json_encode(array('file' => $path, 'files' => $files) );

    }catch (Exception $e){
        mysql_query("ROLLBACK");
        echo $e->getMessage();	
    }

    
}
