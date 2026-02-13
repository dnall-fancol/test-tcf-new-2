<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.SubsetPlateStickerAttachments.php');

set_time_limit(0);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "0");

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

if (!empty($_FILES) && !empty($_FILES['Filedata']) && !empty($_FILES['Filedata']['name'])) {
    $uploadedName = $_FILES['Filedata']['name'];
    $ext = array_pop(explode(".", $uploadedName));

    if ($ext == "pdf") {
        $uploadedName = str_replace(' ', '_', $uploadedName);
        $location = PATH_APPLICATION_BASE.'UploadedFiles\\PlateStickerAttachments\\';
        $savedName = getName($uploadedName, $location);

        move_uploaded_file($_FILES["Filedata"]["tmp_name"], $location . $savedName);

        $subsetsT = new Subsets();
        $sStickerAttachmentsTable = new SubsetPlateStickerAttachments();

        $subset = $subsetsT->fetchById($_REQUEST['subset_id']);
        $project = $subset->getComponent()->getProject();

        $newAttachment = array();
        $newAttachment['subset_id'] = $_REQUEST['subset_id'];
        $newAttachment['name_uploaded'] = $uploadedName;
        $newAttachment['name_saved'] = $savedName;
        $newAttachment['created_by_user_id'] = $_REQUEST['created_by_user_id'];

        $sStickerAttachmentsTable->insert($newAttachment);

        header("Location: plateStickerNotification.php?projectId={$project->id}");

        exit();
    }
}