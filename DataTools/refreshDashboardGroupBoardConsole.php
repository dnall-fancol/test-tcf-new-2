<?php

define('CLI', PHP_SAPI === 'cli');

if (stripos(__FILE__, 'D:\Websites\Topps\CardFactory\public\\') !== false) {
    require_once('D:\Websites\Topps\CardFactory\public\includes\config.inc.php');
} else {
    require_once('E:\DeveloperSandboxes\KRio\www\ToppsCardFactory_NEW\includes\config.inc.php');
}

require_once PATH_APPLICATION_BASE . 'includes/function.refreshBoard.php';

$projectId = (int)$argv[1];
$board = (int)$argv[2];

if ($projectId && $board) {
    refreshBoard($projectId, $board);
}
