<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsSubjectIdReportCron.php');

$projects = ToppsSubjectIdReportCron::loadProjects();
$report = new ToppsSubjectIdReport($projects, false);
$report->invoke();
$url = $report->getReportHttp();
echo "<a href='{$url}' target='_blank'>{$url}</a>";
