<?php
exit();
require_once('../login/loginChecker.php');

function getName($name, $location) {
    if(file_exists($location . $name)) {
        $name = getSavedName($name, $location);
    }
    return $name;
}

function getSavedName($name, $location) {
    $orderI = 1;
    $nameEx = explode(".", $name);
    while(file_exists($location . $name)) {
        $nameEx1 = $nameEx;
        $nameEx1[0] = $nameEx1[0].$orderI;
        $name = implode(".", $nameEx1);
        $orderI++;
    }
    return $name;
}

if (!empty($_FILES)) {
    $uploadedName = $_FILES['Filedata']['name'];
    $exp = explode(".", $uploadedName);
    $ext = array_pop($exp);

    if ($ext === "doc" || $ext === "docx") {
        $uploadedName = str_replace(' ', '_', $uploadedName);
        $location = PATH_APPLICATION_BASE.'UploadedFiles\\ProjectContentDocuments\\';
        $savedName = getName($uploadedName, $location);

        move_uploaded_file($_FILES["Filedata"]["tmp_name"], $location . $savedName);
        echo $savedName;
    }
}
