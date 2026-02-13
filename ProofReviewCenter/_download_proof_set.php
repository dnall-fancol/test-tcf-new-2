<?php

require_once('../includes/config.inc.php');
require_once('class.Proof.php');

$ps = Proof::load($_REQUEST['ps_id']);
$file_url = Proof::file_path_to_http_source($ps->file_path);
echo $file_url;
//header("Location: {$file_url}", true);

/*set_time_limit(0);
ini_set("memory_limit", "2G");
ini_set("max_execution_time", "0");
if (!empty($_REQUEST['dl_pdf'])) {
    require_once('class.Proof.php');
    $file_location = str_replace('/', '\\', $_GET['file_path']);
	$file = Proof::file_path_to_http_source($file_location);
	$file_name = $_GET['file_name'];
    //echo $file; exit();
    header("Content-Disposition: attachment; filename=" . urlencode($file_name));
    header("Content-Type: application/force-download");
    header("Content-Type: application/octet-stream");
    header("Content-Type: application/download");
    header("Content-Description: File Transfer");
    //header("Content-Length: " . filesize($file));
    flush();
    $fp = fopen($file, "r");
    while (!feof($fp))
    {
        echo fread($fp, 65536);
        flush(); // this is essential for large downloads
    }
    fclose($fp);
    die();
}*/

?>