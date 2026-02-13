<?php

if (!session_id()) {
    session_start();
}

require_once('../includes/config.inc.php');
require_once("../includes/class.Login.php");

$Login = new Login();
$User = $Login->getUser();

if ($User == NULL) {
    $refURL = base64_encode(Login::curPageURL());
    header("Location: ../login/Login.php?refURL={$refURL}");
    exit();
} else {
    $UserID = $_SESSION['Login']['UserID'];

    if (isset($_SESSION['Login']['uniqueId'])) {
        $sessionId = $_SESSION['Login']['uniqueId'];
    } else {
        $sessionId = '';
    }

    $ipAddress = $_SERVER['REMOTE_ADDR'];
    $uniqueIdGen = uniqid('', true);

    mysql_query("INSERT INTO user_sessions SET user_id='{$UserID}', ip=INET_ATON('{$ipAddress}'), uniqueId='{$uniqueIdGen}', session_id='{$sessionId}'");

    $UserFullName = "{$User["first_name"]} {$User["last_name"]}";
}