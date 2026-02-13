<?php

require_once('../login/loginChecker.php');

header('Content-Type: application/json; charset=utf-8');

function apiReturnError($message)
{
    echo json_encode(array('error' => 1, 'message' => $message));
    exit();
}

$project = null;

if (!empty($_GET['project'])) {
    $projectId = (int)$_GET['project'];

    if ($projectId) {
        $projectsT = new Projects();
        $project = $projectsT->fetchById($projectId);
    }
}

if (!$project) {
    apiReturnError("Project not found");
}

$groups = array(
    'components' => array(),
    'boards' => array(),
);

$resSubsets = mysql_query("select pr.id as project_id, 'subset' as group_type, su.id as group_id, su.name as group_name, co.name as component_name
        from projects pr 
        inner join components co on pr.id = co.project_id
        inner join subsets su on co.id = su.component_id and su.name not like 'zzz%'
        inner join subset_status ss on su.id = ss.subset_id
        INNER JOIN pace_jobs pj ON pr.id = pj.project_id
                INNER JOIN pace_job_parts pjp
                            ON pj.id = pjp.pace_job_id
                                AND pjp.subset_id = su.id
                INNER JOIN job_jackets jj
                            ON pj.id = jj.pace_job_id
                                AND jj.pace_job_part_id = pjp.id
        where
            pr.id = {$project->id}
            and ss.all_dnc = 0
        group by pr.id, su.id
        order by co.name, su.name");

while ($rowSubset = mysql_fetch_assoc($resSubsets)) {
    $groups['components'][$rowSubset['component_name']][] = $rowSubset;
}

$resBoards = mysql_query("select distinct pr.id as project_id, 'board' as group_type, pjp.board_number as group_id, concat('Board ', pjp.board_number) as group_name
        from projects pr 
        INNER JOIN pace_jobs pj ON pr.id = pj.project_id
                INNER JOIN pace_job_parts pjp
                            ON pj.id = pjp.pace_job_id
                                AND pjp.board_number != 0
                INNER JOIN job_jackets jj
                            ON pj.id = jj.pace_job_id
                                AND jj.pace_job_part_id = pjp.id
        where
            pr.id = {$project->id}
        group by pr.id, pjp.board_number
        order by pjp.board_number");

while ($rowBoard = mysql_fetch_assoc($resBoards)) {
    $groups['boards'][] = $rowBoard;
}

echo json_encode(array(
    'error' => 0,
    'groups' => $groups,
));
