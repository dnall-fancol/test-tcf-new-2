<?php

require_once('../login/loginChecker.php');
require_once('../ProofReviewCenter/class.MiscProof.php');

$img_name = '';
$proof_set_id = trim($_REQUEST['proof_set_id']);
$extra_emails = trim($_REQUEST['extra_emails']);
$ship_note = trim($_REQUEST['ship_note']);

MiscProof::notify_imposition_shipped($proof_set_id, $extra_emails, $img_name, $ship_note);
Header("Location: {$_SERVER['HTTP_REFERER']}");
