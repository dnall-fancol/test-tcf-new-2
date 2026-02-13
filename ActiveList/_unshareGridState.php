<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.AGGridStates.php');

function sgsError($msg = 'Error stopping view sharing.')
{
    echo json_encode(array(
        'error' => true,
        'message' => $msg,
    ));

    exit();
}

function sgsSuccess($msg = null)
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
    sgsError("Unable to find view.");
}

if ($state->user_id !== $User->id) {
    sgsError("Cannot stop sharing another users view.");
}

$state->shared = 0;
$state->save();

sgsSuccess();
