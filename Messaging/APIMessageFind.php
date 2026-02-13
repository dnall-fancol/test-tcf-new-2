<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Messages.php');
require_once('../includes/class.Users.php');

$messagesClass = new Messages();

$created_by = $_REQUEST['created_by'];
$assigned_to = $_REQUEST['assigned_to'];
$message_type = $_REQUEST['message_type'];
$project = $_REQUEST['project'];
$current_status = $_REQUEST['current_status'];
$created_date = $_REQUEST['created_date'];
$has_text = $_REQUEST['has_text'];
$include_replies = $_REQUEST['include_replies'];

echo json_encode (
    $messagesClass->find_messages (
        $created_by, $assigned_to, $message_type, $project, $current_status,
        $created_date, $has_text, $include_replies
    )
);
