<?php

@session_start();

if(isset($_SESSION) &&
    isset($_SESSION['Login']) &&
    isset($_SESSION['Login']['UserID']) &&
    !empty($_SESSION['Login']['UserID'])) {
    require_once('includes/config.inc.php');
    require_once('Messaging/class.userPreferences.php');

    $userPrefs = new MessagingUserPreferences($_SESSION['Login']['UserID']);
    $userPrefs->sendToDefaultLoginURL(); // if expired will be redirected to login from that page
} else {
    header("Location: login/login.php");
}

exit();

?>
