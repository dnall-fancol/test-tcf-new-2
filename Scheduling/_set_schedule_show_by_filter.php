<?php
require_once('../includes/config.inc.php');
require_once('../messaging/class.userPreferences.php');

$user_id = $_POST['user_id'];
$show_value = $_POST['show_by_date'];

$user_prefs = new MessagingUserPreferences($user_id);
$user_prefs->schedule_show_by_date = $show_value;
$user_prefs->updateUserPrefs();
