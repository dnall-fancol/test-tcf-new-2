<?php

require_once('../includes/config.inc.php');

$res = mysql_query("SELECT * FROM card_subjects WHERE card_panel_id=57873 AND subject_number=1 AND plate_number=1");
$row = mysql_fetch_assoc($res);

print_r($row);
