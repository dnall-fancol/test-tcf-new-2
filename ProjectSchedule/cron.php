<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ProjectScheduleSchedules.php');

$schedulesT = new ProjectScheduleSchedules();

foreach($schedulesT->fetchToUpdateCompletionPercent() as $schedule) {
    $healthBar = new PSScheduleHealthBar($schedule, true);
}
