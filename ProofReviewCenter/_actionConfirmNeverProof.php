<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$GLOBALS['images'] = array();
$project = '';
if (isset($_GET['project'])) {
    $project = $_GET['project'];
}
$component = '';
if (isset($_GET['component'])) {
    $component = str_replace(' ', '_', $_GET['component']);

}

$filenames = '';
if (isset($_GET['image'])) {
    $filenames = explode(',',$_GET['image']);

}

foreach($filenames as $filename){
    checkIfExist($project, $component, $filename);
}

echo json_encode($GLOBALS['images']);

function checkIfExist($project, $component, $filename){   

    try{ 
        $path = '';        
        $directory = '\\\\192.168.14.202\\main\\t\\topps\\CARDS\\'.$project.'\\'.$project.'_RampageHotFolders\\'.$project.'_'.$component.'\\fr\\Ramwrapped\\'.$filename.'.pdf';

        if (!file_exists($directory)) {
            array_push($GLOBALS['images'], $filename) ;
        }

    }catch (Exception $e){
        echo $e->getMessage();	
    }

    
}
