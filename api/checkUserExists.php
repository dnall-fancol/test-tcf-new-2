<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');

$usersClass = new Users();
$_REQUEST['email'] = trim($_REQUEST['email']);
$user = $usersClass->fetchByEmail($_REQUEST['email']);

if($user)
	echo 1;
else
	echo 0;

?>