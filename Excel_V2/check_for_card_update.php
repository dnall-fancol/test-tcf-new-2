<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.SubjectLists.php');
require_once('../includes/class.Subsets.php');
$subjectListsTable = new SubjectLists();
$subsetsTable = new Subsets();
$projectId = (int)$_GET['project_id'];
$search = trim($_GET['search']);

if ($projectId) {
    $subjectLists = mysql_query("SELECT import_log FROM subject_lists WHERE project_id='{$projectId}'");

    while ($sl = mysql_fetch_assoc($subjectLists)) {
        if (strpos($sl['import_log'], $search) !== false) {
            $js = json_decode($sl['import_log'], true);
            echo "<pre>";
            print_r($js);
            echo "</pre>";
        }
    }
}
