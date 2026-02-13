<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('class.HeaderSearch.php');

if(!isset($_GET['q'])) throw new Exception('Invalid request. q not defined.');

$usersT = new Users();

$q = trim($_GET['q']);
$u = $usersT->fetchById($_SESSION['Login']['UserID']);

$headerSearch = new HeaderSearch($q, $u);
echo json_encode($headerSearch->getResults());