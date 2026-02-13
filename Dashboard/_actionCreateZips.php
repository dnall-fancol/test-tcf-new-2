<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$email = $User["email"];

$project = '';
if (isset($_POST['project'])) {
    $project = $_POST['project'];
}
$subset = '';
if (isset($_POST['subset'])) {
    $subset = $_POST['subset'];
}
$type = '';
if (isset($_POST['type'])) {
    $type = $_POST['type'];
}
$targets = '';
if (isset($_POST['targets'])) {
    $targets = explode(',', $_POST['targets']);

}

create_zip($project ,$subset , $type, $targets);

function create_zip($project ,$subset, $type , $targets) {
    $zip = new ZipArchive();

    $nameArchiveZip = __DIR__ . "//sell_sheet//".$project."_".$subset.".zip";
    if (file_exists($nameArchiveZip)) {
        unlink($nameArchiveZip);
     }
    // $path = "\\\\192.168.14.202\\main\\t\\topps\\CARDS\\".$project."\\".$project."_SELL_SHEET";
    $path = "\\\\192.168.14.202\\main\\t\\topps\CARDS\\Sales_Images";
    
    if (!$zip->open($nameArchiveZip, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
        exit("Error creating ZIP at $nameArchiveZip");
    }
    
    foreach ($targets as $file) {
        $rutaAbsoluta = $path.'//'.$file.'.'.$type;
        $nombreArchivo = substr($rutaAbsoluta, strlen($path) + 2);
        $nombreArchivo = substr($nombreArchivo, 0, -4);
        if (in_array($nombreArchivo, $targets)) { 
            $zip->addFile($rutaAbsoluta, $nombreArchivo.'.'.$type);
        }
    }
    // close file
    $resultado = $zip->close();
    if ($resultado) {
        echo "Succefully ";
    } else {
        echo "Error creating file. ";
    }
}
    
    