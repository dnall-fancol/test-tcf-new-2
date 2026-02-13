<?php

require_once('../login/loginChecker.php');

$proofSetId = null;

if (!empty($_GET['proof_set_id'])) {
    $proofSetId = (int)$_GET['proof_set_id'];
}

if (!$proofSetId) {
    throw new Exception('No proof set id provided.');
}

$rows = array();

$res_assignment = mysql_query("SELECT users_to.username user_to_username,  
        users_by.username user_by_username,
        proof_assignment_log.time_assigned
    FROM proof_assignment_log 
    LEFT JOIN users users_to ON users_to.id = proof_assignment_log.assigned_to
    LEFT JOIN users users_by ON users_by.id = proof_assignment_log.assigned_by
    WHERE proof_assignment_log.proof_set_id={$proofSetId}
    ORDER BY proof_assignment_log.time_assigned");

while ($assignment = mysql_fetch_assoc($res_assignment)) {
    $rows[] = $assignment;
}

echo json_encode($rows);
