<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.AGGridStates.php');

$name = null;
$state = null;
$interface = null;

function sgsError($msg = 'Error saving view.')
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

if (isset($_POST['newState'])) {
    if (!empty($_POST['newState']['name'])) {
        $name = trim($_POST['newState']['name']);
    }

    if (!empty($_POST['newState']['state'])) {
        $state = $_POST['newState']['state'];
    }

    if (!empty($_POST['newState']['interface'])) {
        $interface = trim($_POST['newState']['interface']);
    }
}

if (!$name || !$state || !$interface) {
    sgsError();
}

$statesT = new AGGridStates();
$existing = $statesT->fetchByUserInterfaceName($User->id, $interface, $name);

if ($existing) {
    sgsError("This view already exists. Please choose a new name.");
}

$newStateId = $statesT->insert(array(
    'interface' => $interface,
    'user_id' => $User->id,
    'name' => $name,
    'created_at' => date('Y-m-d H:i:s'),
    'state' => $state,
));

$newState = $statesT->fetchById($newStateId);

sgsSuccess(array(
    'id' => $newState->id,
    'name' => $newState->name,
    'user_id' => $newState->user_id,
    'shared' => $newState->shared,
    'username' => $newState->username(),
));
