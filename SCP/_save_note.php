<?php

require_once('../login/loginChecker.php');

$note = mysql_real_escape_string(trim($_POST['note']));
$noteColDesc = trim($_POST['note_col']);
$groupType = trim($_POST['group_type']);
$groupId = (int)$_POST['group_id'];
$projectCode = mysql_real_escape_string(trim($_POST['project_code']));

$noteCols = array(
    'Current Round Notes' => 'cr',
    'Next Round Notes' => 'nr',
    'General Notes' => 'gen',
);

$groupTypes = array('subset_id', 'board');

if (!in_array($groupType, $groupTypes, true)) {
    throw new Exception('Group type does not exist.');
}

if (!array_key_exists($noteColDesc, $noteCols)) {
    throw new Exception('Note col not found.');
}

$noteCol = $noteCols[$noteColDesc];

if (empty($note) || empty($projectCode)) {
    throw new Exception("Empty data provided.");
}

$projectsT = new Projects();
$project = $projectsT->fetchByCode($projectCode);

if (!$project) {
    throw new Exception("Project not found.");
}

mysql_query("INSERT INTO scp_notes (project_id, type, {$groupType}, user_id, added, note) 
                    VALUES ({$project->id}, '{$noteCol}', {$groupId}, {$User->id}, NOW(), '{$note}')");

echo json_encode(array(
    'error' => false,
));
