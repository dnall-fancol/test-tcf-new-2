<?php

exit();

/*
require_once('../login/loginChecker.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Projects.php');
require_once('class.AutoUploadSLDrop.php');

if (!isset($_FILES["uploadfile"]) || !isset($_FILES["uploadfile"]["name"]))
    die('Error: File upload not found.');

$uploaded_file_name = $_FILES["uploadfile"]["name"];
$extension = pathinfo($uploaded_file_name, PATHINFO_EXTENSION);

if ($extension !== 'xlsx') {
    die('Error: Incorrect file format.');
}

$file_name_in_excel_files_folder = 'excel-files/' . $uploaded_file_name;
$file_name_in_excel_files_macro_folder = 'excel-files-macro-uploaded/' . $uploaded_file_name;
move_uploaded_file($_FILES["uploadfile"]["tmp_name"], $file_name_in_excel_files_macro_folder);
copy($file_name_in_excel_files_macro_folder, $file_name_in_excel_files_folder);

$auto_upload_sl_drop = new AutoUploadSLDrop($uploaded_file_name, $User);
$auto_upload_sl_drop->start_upload();
*/
