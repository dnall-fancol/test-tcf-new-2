<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.ToppsSubjectIdReportCron.php');

$cron = new ToppsSubjectIdReportCron();
$cron->invoke();
