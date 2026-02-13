<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.ToppsDailyScheduleCellPartSystemClasses.php');

$pbT = new ProjectBoards();
$pb = $pbT->fetchByProjectIdAndBoard(1679, 30);

if ($pb) {
    $allApproved = system_schedule_side::allApprovedInBoard($pb, 'B', 'A');
    var_dump($allApproved);
}
