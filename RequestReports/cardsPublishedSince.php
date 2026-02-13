<?php
require_once('../includes/config.inc.php');

$from_date = $_GET['from'];
$to_date = $_GET['to'];

$q = "
    SELECT COUNT(*)
    FROM proof_sets ps
    INNER JOIN proof_set_pages psp ON ps.id = psp.proof_set_id
    INNER JOIN proof_set_types pst ON ps.proof_set_type = pst.id
    WHERE
        psp.is_blank=0
        AND ps.robot_round_letter=''
        AND ps.date_published >= STR_TO_DATE('{$from_date}', '%m/%d/%Y')
        AND ps.date_published <= STR_TO_DATE('{$to_date}', '%m/%d/%Y')
        AND (pst.name='subset' OR pst.name='board')
    GROUP BY psp.card_panel_id
";

$res = mysql_query($q);
echo "Card panel sides published for subsets and boards between {$from_date} and {$to_date} <br/>";
echo mysql_num_rows($res);