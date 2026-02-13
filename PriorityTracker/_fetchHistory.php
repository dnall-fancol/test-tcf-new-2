<?php

require_once('../login/loginChecker.php');

/**
 * @var User $User
 */

header('Content-Type: application/json; charset=utf-8');

$priorityId = (int)$_GET['priorityId'];

if (!$priorityId) {
    die('No priority id specified');
}

$data = array();

$resPriorityList = mysql_query("SELECT pph.id, 
                pr.code as project_code, 
                su.name as group_name,
                pp.group_side,
                pph.history
            FROM prepress_priority_histories pph
            INNER JOIN prepress_priorities pp on pph.prepress_priority_id = pp.id
            INNER JOIN projects pr ON pp.project_id = pr.id
            INNER JOIN components co ON pr.id = co.project_id
            INNER JOIN subsets su ON co.id = su.component_id and su.id = pp.group_id
            WHERE
                 pp.group_type = 'subset'
                 and pph.prepress_priority_id = {$priorityId}
        UNION 
            SELECT pph.id, 
                pr.code as project_code, 
                concat('Board ', cap.board) as group_name,
                pp.group_side,
                pph.history
            FROM prepress_priority_histories pph
            INNER JOIN prepress_priorities pp on pph.prepress_priority_id = pp.id
            INNER JOIN projects pr ON pp.project_id = pr.id
            INNER JOIN components co ON pr.id = co.project_id
            INNER JOIN subsets su ON co.id = su.component_id
            INNER JOIN cards ca ON su.id = ca.subset_id
            INNER JOIN card_panels cap ON ca.id = cap.card_id AND cap.board = pp.group_id
            WHERE
                 pp.group_type = 'board'
                 and pph.prepress_priority_id = {$priorityId}
        ORDER BY id
        ");

$usersT = new Users();

while ($rowPriorityList = mysql_fetch_assoc($resPriorityList)) {
    $rowPriorityList['history'] = json_decode($rowPriorityList['history'], true);
    $rowPriorityList['history']['by'] = '';

    if ($rowPriorityList['history']['updated_by_user_id']) {
        $by = $usersT->fetchById($rowPriorityList['history']['updated_by_user_id'], true);

        if ($by) {
            $rowPriorityList['history']['by'] = $by->username;
        }
    }

    if (!$rowPriorityList['history']['notes']) {
        $rowPriorityList['history']['notes'] = '';
    }

    if (!$rowPriorityList['history']['priority_order']) {
        $rowPriorityList['history']['priority_order'] = '';
    }

    $data[] = $rowPriorityList;
}

echo json_encode(array(
    'data' => $data,
));
