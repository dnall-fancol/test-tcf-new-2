<?php
require_once('../login/loginChecker.php');
require_once('helper-ExcelExport.php');

if(!isset($_GET['project_schedule_id'])) die('No schedule id provided');

$projectScheduleSchedulesT = new ProjectScheduleSchedules();
$schedule = $projectScheduleSchedulesT->fetchById($_GET['project_schedule_id']);

$report = new PSExcelProjectScheduleDetails($schedule, $User);

header("Location: excel_reports/".$report->file_name);
exit();
