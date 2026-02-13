<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.JobJackets.php');

die('The mass uploader for job jacket rush statuses has been disabled.');

set_time_limit(0);
ini_set("memory_limit", "1G");
ini_set("max_execution_time", "0");

if (TCF_APP_ENV !== 'PROD') {
    ini_set('display_startup_errors', 1);
    ini_set('display_errors', 1);
    error_reporting(-1);
}

if (isset($_POST['uploadFile']) && !empty($_FILES) && !empty($_FILES['file']) && !empty($_FILES['file']['tmp_name'])) {
    $uploadedName = $_FILES['file']['name'];
    $tmpName = $_FILES['file']['tmp_name'];

    if (!empty($uploadedName) && !empty($tmpName)) {
        $expNm = explode(".", $uploadedName);
        $ext = strtolower(array_pop($expNm));

        if ($ext === "csv") {
            $saveUploadedName = implode(".", $expNm) . uniqid("_", true) . ".csv";
            $savePath = PATH_APPLICATION_BASE . "UploadedFiles\JobJackets\MassUpdaters\\" . $saveUploadedName;

            if (file_exists($savePath)) {
                die('There was an error uploading the file. The file already exists.');
            }

            mysql_query("INSERT INTO job_jacket_mass_updaters 
                                (created_at, created_by_user_id, file_name) 
                                VALUES (NOW(), {$User->id}, '" . mysql_real_escape_string($saveUploadedName) . "')");

            $moveRes = move_uploaded_file($tmpName, $savePath);

            if (!$moveRes) {
                die('There was an error moving the uploaded file.');
            }

            header("Location: massUpdaterReview.php?id=" . mysql_insert_id());
            exit();
        } else {
            die('Please upload a csv file.');
        }
    }
}
?>
    <!DOCTYPE html
            PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Job Jacket Mass Updater: Upload</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" href="job_jackets.css"/>

        <style type="text/css">
            h5 {
                text-transform: none;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content">
            <div class="jacket-page-header">
                <h5>
                    Job Jacket Mass Updater: Upload
                </h5>
            </div>

            <div>
                <form action="massUpdaterUpload.php" method="post" enctype="multipart/form-data">
                    <input type="file" name="file" id="file">
                    <input type="submit" name="uploadFile" value="Upload">
                </form>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="assets/jquery-1.9.1.min.js"></script>
<?php include('../includes/footer.php'); ?>