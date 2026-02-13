<?php

require_once('../login/loginChecker.php');

if (isset($_GET['unc'])) {
    $unc = $_GET['unc'];

    if (!empty($_REQUEST['unc'])) {
        $unc = $_REQUEST['unc'];
    }

    $pathData = pathinfo($unc);

    if (!in_array($pathData['extension'], array('jpeg', 'jpg', 'pdf'), true)) {
        die('Invalid file type.');
    }

    if (strpos($unc, 'pdf') === false) {
        header('Content-Type: image/jpeg');
    } else {
        header("Content-type:application/pdf");
    }

    echo file_get_contents($unc);
} else {
    echo "";
}
