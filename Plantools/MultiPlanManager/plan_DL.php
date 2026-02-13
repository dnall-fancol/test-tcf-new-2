<?php

if (empty($_GET['filename'])) {
    die('No filename provided.');
}

$filename = basename($_GET['filename']);

if (substr($filename, -5) !== '.plan') {
    die('Invalid file type.');
}

$filepath = "../MultiPlanManager/plan_temp/generated_plans/" . $filename;
header("Pragma: public");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
//setting content type of page
header("Content-Type: application/force-download");
header("Content-Disposition: attachment; filename=" . $filename);
header("Content-Description: File Transfer");

if (!file_exists($filepath)) {
    die('Bad file request.');
}

//Read File it will start downloading
@readfile($filepath);
