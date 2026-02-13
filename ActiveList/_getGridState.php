<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.AGGridStates.php');

function ggsError($msg = 'Error saving view.')
{
    echo json_encode(array(
        'error' => true,
        'message' => $msg,
    ));

    exit();
}

function ggsSuccess($msg = null)
{
    echo json_encode(array(
        'error' => false,
        'message' => $msg,
    ));

    exit();
}

$statesT = new AGGridStates();
$state = null;

if (!empty($_GET['id'])) {
    $id = (int)$_GET['id'];

    if ($id) {
        $state = $statesT->fetchById($id);
    }
}

if (!$state) {
    ggsError("Unable to find view.");
}

ggsSuccess(array(
    'state' => $state->state,
));
