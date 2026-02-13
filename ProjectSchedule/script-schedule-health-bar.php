<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.ProjectScheduleSchedules.php');

if(empty($_GET['scheduleIds'])) throw new Exception('No scheduleIds found.');

$schedulesT = new ProjectScheduleSchedules();
$scheduleIds = explode(',', $_GET['scheduleIds']);
$healthBars = array();
foreach($scheduleIds as $scheduleId) {
    if($schedule = $schedulesT->fetchById($scheduleId)) {
        $healthBar = new PSScheduleHealthBar($schedule);
        $healthBars[] = $healthBar->jsonSerialize();
    }
}
if(!count($healthBars)) throw new Exception('Schedules could not be found.');

echo json_encode($healthBars);
