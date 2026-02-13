<?php

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

set_time_limit(1500);
ini_set("memory_limit", "4G");
ini_set("max_execution_time", "1500");

$location = $_REQUEST['location'];
$unc = '\\\\192.168.14.202\main\t\topps\CARDS\\' . str_replace('/', '\\', $location);
$url = 'http://proof.rex3.com/' . $location;
$filename = basename($unc);
$contentType = 'application/pdf';

/*
echo '<pre>';
echo 'url: ' . $url . "\n";
echo 'unc: ' . $unc . "\n";
echo 'filename: ' . $filename . "\n";
die();
*/

header('Content-disposition: attachment; filename="' . $filename . '"');
header('Content-type: ' . $contentType);

@ob_end_flush();
flush();

$fileDescriptor = fopen($unc, 'rb');

while ($chunk = fread($fileDescriptor, 8192)) {
    echo $chunk;
    @ob_end_flush();
    flush();
}

fclose($fileDescriptor);
exit;
