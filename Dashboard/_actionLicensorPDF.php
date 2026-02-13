<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

require_once('../login/loginChecker.php');
require_once('fpdf_merge.php');


$path = '';
$targets = '';
$project = '';
$subset = '';

if (isset($_POST['path'])) {
    $path = $_POST['path'];
}

if (isset($_POST['targets'])) {
    $targets = $_POST['targets'];
}
if (isset($_POST['project'])) {
    $project = $_POST['project'];
}
if (isset($_POST['subset'])) {
    $subset = $_POST['subset'];
}

if (isset($_POST['function']) && $_POST['function'] == 'exist') {
    existImage($path);
}else{
    merge($targets, $project, $subset);
}



function existImage($path){
    try{
        if (false!==file($path)){
            echo 'exist';
        }else{
            echo 'not-exist';
        }
    }catch (Exception $e){
        echo $e->getMessage();
    }
}

function merge($targets, $project, $subset){

    try{

        $expire = strtotime('-1 HOURS');
        $files = glob('file_merge/*');
        $file_not_exist = '';
        $server = ($_SERVER['HTTP_HOST'] == "tcf-test.web2.rex3.com") ? 'CardFactory_TEST' : 'CardFactory';
        foreach ($files as $file) {
            // Skip anything that is not a file
            if (!is_file($file)) {
                continue;
            }
            // Skip any files that have not expired
            if (filemtime($file) > $expire) {
                continue;
            }
            unlink($file);
        }

        $array_targets = explode(',' , $targets);

        $directory = 'D:\\Websites\\Topps\\'.$server.'\\public\\Dashboard\\file_merge';
        $str_compress ='';
        $merge_compress ='';
        $file_compress = array();
        $file_errors = array();



        foreach($array_targets as $i => $target){

            $target = str_replace("http://170.55.134.215","\\\\192.168.14.202\\main\\t\\topps\\CARDS", $target);
            $target = str_replace("/","\\", $target);

            $dst = 'D:\\Websites\\Topps\\'.$server.'\\public\\Dashboard\\file_merge\\'.$project.$i.'.pdf';

            $output = shell_exec('COPY "'.$target.'" "'.$dst.'"');

            if(strpos($output, 'copied')=== false){
                $target = str_replace("A_FR.pdf","_FR.pdf", $target);
                $target = str_replace("A_BK.pdf","_BK.pdf", $target);
                $output = shell_exec('COPY "'.$target.'" "'.$dst.'"');
                if(strpos($output, 'copied')=== false){

                    $target = str_replace("_FR.pdf","A_FR.pdf", $target);
                    $target = str_replace("_BK.pdf","A_BK.pdf", $target);
                    $output = shell_exec('COPY "'.$target.'" "'.$dst.'"');
                    if(strpos($output, 'copied')=== false){
                        $image_name = end(explode('\\', $target));
                        array_push($file_errors, $image_name);
                        // array_push($file_errors, $target);
                    }
                }
            }
            if( count($file_errors) == 0){
                $str_compress .= $directory.'\\'.$project.$i.'.pdf ';
                array_push($file_compress, 'file_merge/'.$project.$i.'.pdf');
                if(($i % 50 == 0) && ($i != 0)){
                    $title = 'lic_'.($i/50);
                    merge_files($directory, $str_compress, $title);
                    $str_compress = '';
                    $merge_compress .= $directory.'\\'.$title.'.pdf ';
                    array_push($file_compress, 'file_merge/'.$title.'.pdf');
                }
            }
        }

        if(count($file_errors) > 0){
            // echo "Missing PDF: <br/><ul><li>".implode(' </li><li> ', $file_errors)."</ul>";
            echo "<b><u>Missing PDF:</u></b> <br/>".implode(', ', $file_errors);
        }

        if( count($file_errors) == 0){
            $input = $project.'_'.$subset;
            // $output = shell_exec('"C:\\gs-lic\\gswin32c.exe" -dNOPAUSE -sDEVICE=pdfwrite -sOUTPUTFILE='.$directory.'\\'.$input.'.pdf -dBATCH '.$merge_compress.$str_compress); // Ghostscript
            $output = shell_exec('pdftk '.$merge_compress.$str_compress.' cat output '.$directory.'\\'.$input.'.pdf' );
            foreach($file_compress as $file){
                unlink($file);
            }
        }


    }catch (Exception $e){
        echo $e->getMessage();
    }
}

function UR_exists($url){
    $headers=get_headers($url);
    return stripos($headers[0],"200 OK")?true:false;
}


function file_get_contents_curl($url) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_HEADER, 0);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_URL, $url);
    $data = curl_exec($ch);
    curl_close($ch);
    return $data;
}


function merge_files($directory, $str_compress, $title){
    $output = shell_exec('pdftk '.$str_compress.' cat output '.$directory.'\\'.$title.'.pdf' );

    // $output = shell_exec('"C:\\gs-lic\\gswin32c.exe" -dNOPAUSE -sDEVICE=pdfwrite -sOUTPUTFILE='.$directory.'\\'.$title.'.pdf -dBATCH '.$str_compress);
}