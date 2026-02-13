<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Document.php');
require_once('../includes/class.Projects.php');

define('DM_UP_TEST', true);
$projectsClass = new Projects();
$project = $projectsClass->fetchByCode('99ZZZZ');
Document::parse_design_master_info('99ZZZZ_1997_TOPPS_SEASONS_BEST_AUTO_CRB.pdf', $project);
