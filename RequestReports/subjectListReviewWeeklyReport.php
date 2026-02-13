<?php

require_once '../login/loginChecker.php';
require_once '../includes/SubjectListWeeklyReport.php';

$milestonesT = new Milestones();
$subjectListMilestone = $milestonesT->fetchBySystemName('sl_up');

$slUp = new SubjectListWeeklyReportSLUp($subjectListMilestone);
$slUp->invoke();
$fileName = $slUp->getFileName();
//$filesPrintMilestone = $milestonesT->fetchBySystemName('files_print');

header("Location: " . URL_APPLICATION_BASE . 'RequestReports/misc-files/' . $fileName);
exit();
