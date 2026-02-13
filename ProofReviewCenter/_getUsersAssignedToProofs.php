<?php

require_once('../login/loginChecker.php');

$users = array();

function addToUsers($res, &$users)
{
    while ($row = mysql_fetch_assoc($res)) {
        if (!isset($users[$row['username']])) {
            $users[$row['username']] = $row;
        }
    }
}

$res = mysql_query("SELECT DISTINCT u.id, u.username 
                            FROM users u 
                            INNER JOIN proof_sets ps ON ps.assigned_to = u.id 
                                                        AND ps.date_published != '0000-00-00 00:00:00' 
                                                        AND ps.date_checked_in = '0000-00-00 00:00:00' 
                            ");

addToUsers($res, $users);

$res = mysql_query("SELECT DISTINCT u.id, u.username 
                            FROM users u 
                            INNER JOIN documents d ON d.returned = 0 
                                                      AND d.published = 1
                                                      AND d.assigned_to = u.id 
                            ");

addToUsers($res, $users);

ksort($users);

header('Content-Type: application/json');
echo json_encode($users);
