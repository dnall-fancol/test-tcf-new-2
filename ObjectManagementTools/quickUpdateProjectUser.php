<?php

require_once('../login/loginChecker.php');
require_once '../includes/class.Projects.php';
require_once '../includes/class.Users.php';
require_once '../ObjectManagementTools/Save.php';

$usersT = new Users();
$projectsT = new Projects();

$userType = $_POST['user_type'];
$userId = (int)$_POST['user_id'];
$projectId = (int)$_POST['project_id'];

if (!$project = $projectsT->fetchById($projectId)) exit('Project not found');
if (!$user = $usersT->fetchById($userId)) exit('User not found');
if (!array_key_exists($userType, $project->toArray())) exit('UserType not found');

if ($userType === 'production_coordinator') {
    $old = (int)$project[$userType];

    /*if ($old
        && $old !== $userId) {
        SaveEdit::sendProdCoordinatorChangeEmail($project['code'], $old, $userId);
    }*/

    if ($userId && (int)$old !== (int)$userId) {
        SaveEdit::sendProdCoordinatorAssignedEmail($project['code'], $userId);
    }
}

$project->$userType = $userId;
$project->save();

echo json_encode($user->toArray());
exit();
