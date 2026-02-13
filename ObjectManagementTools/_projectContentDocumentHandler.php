<?php
exit();
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

$contentDocTable = new ProjectContentDocuments();

if(isset($_REQUEST['addContentDocument'])) {
    $newDoc = array();
    $newDoc['project_id'] = (int)$_REQUEST['project_id'];
    $newDoc['name_uploaded'] = trim($_REQUEST['name_uploaded']);
    $newDoc['name_saved'] = trim($_REQUEST['name_saved']);
    $newDoc['created_by_user_id'] = (int)$_REQUEST['created_by_user_id'];
    $contentDocTable->insert($newDoc);
}
