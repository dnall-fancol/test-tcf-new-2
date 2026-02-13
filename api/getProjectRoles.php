<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');

header('Content-Type: application/json');

function gprErrorResponse($message) {
    echo json_encode(array(
        'error' => true,
        'message' => $message,
        'data' => array(),
    ));

    exit();
}

function gprSuccessResponse($data) {
    echo json_encode(array(
        'error' => false,
        'message' => '',
        'data' => $data,
    ));

    exit();
}

function userToUserData(User $user) {
    return array(
        'id' => (int) $user->id,
        'active' => (bool) $user->active,
        'username' => $user->username,
        'first_name' => $user->first_name,
        'last_name' => $user->last_name,
        'email' => $user->email,
        'company' => $user->company,
    );
}

try {
    $projectsT = new Projects();

    $id = null;
    $code = null;
    $project = null;

    if(isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = intval(trim($_GET['id']));
    }

    if(isset($_GET['code'])) {
        $code = trim($_GET['code']);
    }

    if($id) {
        $project = $projectsT->fetchById($id);
    }

    if(!$project && $code && strlen($code)) {
        $project = $projectsT->fetchByCode($code);
    }

    if(!$project) {
        throw new Exception("Project not found.");
    }

    $usersT = new Users();

    $roles = array(
        'production_coordinator',
        'production_coordinator_topps',
        'assistant_brand_manager',
        'brand_manager',
        'art_director',
        'lead_designer',
        'designer',
        'mastered_by',
        'production_assistant',
        'subject_list_editor',
        'associate_project_manager',
    );

    $users = array();

    foreach($roles as $role) {
        if($project[$role] && $user = $usersT->fetchById($project[$role])) {
            $users[$role] = userToUserData($user);
        } else {
            $users[$role] = null;
        }
    }

    gprSuccessResponse($users);
} catch(Exception $e) {
    gprErrorResponse($e->getMessage());
}