<?php
if(!session_id()) session_start();
require_once('../includes/config.inc.php');
require_once("../includes/class.Login.php");
$result = array();
if (!isset($_SESSION['Login']) || !isset($_SESSION['Login']['UserID']) || is_null($_SESSION['Login']['UserID'])) {
    $result['isLoggedIn'] = false;
    $result['loginUrl'] = "../login/login.php?refURL=".base64_encode($_SERVER['HTTP_REFERER']);
} else {
    $result['isLoggedIn'] = true;
}
echo json_encode($result);