<?php

require_once('../../includes/config.inc.php');
require_once('../includes/SendCronNotification.php');

ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);
error_reporting(-1);

$notT = new Notifications();

foreach ($notT->fetchAllForCronSend() as $notification) {
    $sendCronNotification = new SendCronNotification($notification);
    $sendCronNotification->send();
}
