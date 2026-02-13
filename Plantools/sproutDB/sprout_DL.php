<?php
   // The file path where the file exists

if (empty($_GET['filename'])) {
    die('No filename provided.');
}

$filename = basename($_GET['filename']);

if (substr($filename, -4) !== '.csv' && substr($filename, -6) !== '.proof') {
    die('Invalid file type.');
}

if (!in_array($_GET['impo'], array('2-up', '4-up', 'proof_template'), true)) {
    die('Invalid impo type.');
}

if ($_GET['file'] == "db") {
    $filepath = "../sproutDB/" . $_GET['impo'] . "/" . $filename;
} else if ($_GET['file'] == "proof") {
    $filepath = "../sproutDB/" . $_GET['impo'] . "/proof/" . $filename;
} else {
    die('No file specified.');
}

if (!file_exists($filepath)) {
    die('Bad file request.');
}

   header("Pragma: public");
   header("Expires: 0");
   header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
   //setting content type of page
   header("Content-Type: application/force-download");
   header("Content-Disposition: attachment; filename=".$filename);
   header("Content-Description: File Transfer");
   //Read File it will start downloading

   @readfile($filepath);

  ?>