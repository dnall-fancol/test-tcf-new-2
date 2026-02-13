<?php

require_once '../includes/config.inc.php';
require_once 'ProcessQueue.php';

$pq = new ProcessQueue();
$pq->handle();
