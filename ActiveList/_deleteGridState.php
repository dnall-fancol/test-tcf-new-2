<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.AGGridStates.php');

function dgsError($msg = 'Error deleting view.')
{
    echo json_encode(array(
        'error' => true,
        'message' => $msg,
    ));

    exit();
}

function dgsSuccess($msg = null)
{
    echo json_encode(array(
        'error' => false,
        'message' => $msg,
    ));

    exit();
}

$statesT = new AGGridStates();
$state = null;

if (!empty($_POST['id'])) {
    $id = (int)$_POST['id'];

    if ($id) {
        $state = $statesT->fetchById($id);
    }
}

if (!$state) {
    dgsError("Unable to find view.");
}

if ($state->user_id !== $User->id) {
    dgsError("Cannot delete another users view.");
}

$state->delete();

dgsSuccess();
