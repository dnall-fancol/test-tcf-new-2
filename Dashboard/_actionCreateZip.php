<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');

$email = $User["email"];

$targets = '';

if (isset($_GET['targets'])) {
    $targets = $_GET['targets'];
}

$targets = explode(',', $targets);

if(count($targets) > 0){
    createZip($targets);
}


function createZip($targets){    
    $count_img = 0; 
    $count_img_silo = 0;
    $count_error_img = 0;
    $count_error_img_silo = 0;

    $img = array();
    try{
        
        $project = substr($targets[0], 0, 6);
        $path = "\\\\192.168.14.195\\XMPieStorage\\".$project."\\raw";
        $dstend = '\\\\192.168.14.209\\pdflink\\pdf\\'.$project.'.zip'; 

        $zip = new ZipArchive;        
	
        if ($zip->open($dstend, ZipArchive::CREATE  | ZipArchive::OVERWRITE) === TRUE){
 
            foreach($targets as $target){                   
            // All files are added, so close the zip file.
                if($zip->addFile( $path."\\".$target.'.psd',$target.".psd") === true){$count_img++;} else{ $count_error_img++; array_push($img, $target);}
                if($zip->addFile( $path."\\".$target.'_silo.psd',$target."_silo.psd") === true){$count_img_silo++;}else{ $count_error_img_silo++; array_push($img, $target);}
            }
            
            $zip->close();
        }

        $result_img = array_unique($img);

        echo  json_encode(array("count_img" => $count_img, "count_img_silo" => $count_img_silo, "count_error_img" => $count_error_img, "count_error_img_silo" => $count_error_img_silo, "img" => $result_img));

    }catch (Exception $e){
        echo $e->getMessage();	
    }
}
