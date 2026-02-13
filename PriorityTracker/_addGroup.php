<?php

require_once('../login/loginChecker.php');
require_once('services/function.createHistory.php');
require_once('services/function.activatePriority.php');

header('Content-Type: application/json; charset=utf-8');

function apiReturnError($message)
{
    echo json_encode(array('error' => 1, 'message' => $message));
    exit();
}

/**
 * @var User $User
 */

if (!$User->hasRole('Priority Manager')) {
    apiReturnError('User requires role to add groups.');
}

$maxNumberOfActivePriorities = 3000;
$project = null;
$groupType = null;
$groupIds = array();
$groupTypes = array('subset', 'board', 'component');
$allowedGroupSides = array('F', 'B', 'FB');
$notes = "null";
$groupSides = array();
$onlyAddIfUnapproved = true;

if (!empty($_POST['projectId'])) {
    $projectId = (int)$_POST['projectId'];

    if ($projectId) {
        $projectsT = new Projects();
        $project = $projectsT->fetchById($projectId);
    }
}

if (!$project) {
    apiReturnError("Project not found");
}

if (!empty($_POST['groupType'])
    && in_array($_POST['groupType'], $groupTypes, true)) {
    $groupType = $_POST['groupType'];
}

if (!$groupType) {
    apiReturnError("Group type is missing");
}

if (!empty($_POST['groupSide'])
    && in_array($_POST['groupSide'], $allowedGroupSides, true)) {
    if ($_POST['groupSide'] === 'FB') {
        $groupSides = array('F', 'B');
    } else {
        $groupSides = array($_POST['groupSide']);
    }
}

if (!count($groupSides)) {
    apiReturnError("Group side is missing");
}

if (empty($_POST['onlyAddIfUnapproved'])) {
    $onlyAddIfUnapproved = false;
}

if (!empty($_POST['groupId'])) {
    if ($_POST['groupId'] === 'all' && $groupType === 'board') {
        $resGroup = mysql_query("select distinct pjp.board_number as group_id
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
                group by pjp.board_number
                order by group_id
                ");

        while ($rowGroup = mysql_fetch_assoc($resGroup)) {
            $groupIds[] = (int)$rowGroup['group_id'];
        }
    } else if ($groupType === 'component') {
        $groupIdEsc = mysql_real_escape_string($_POST['groupId']);

        $resGroup = mysql_query("select su.id as group_id
                from projects pr 
                inner join components co on pr.id = co.project_id and co.name = '{$groupIdEsc}'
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
                group by su.id
                order by group_id   
            ");

        $groupType = 'subset';

        while ($rowGroup = mysql_fetch_assoc($resGroup)) {
            $groupIds[] = (int)$rowGroup['group_id'];
        }
    } else {
        $providedGroupId = (int)$_POST['groupId'];

        if ($groupType === 'subset') {
            $resGroup = mysql_query("select su.id as group_id
                from projects pr 
                inner join components co on pr.id = co.project_id
                inner join subsets su on co.id = su.component_id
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
                    and su.id = {$providedGroupId}
                    and ss.all_dnc = 0
                limit 1
            ");
        } else if ($groupType === 'board') {
            $resGroup = mysql_query("select pjp.board_number as group_id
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
                limit 1
            ");
        }

        $rowGroup = mysql_fetch_assoc($resGroup);

        if ($rowGroup && $rowGroup['group_id']) {
            $groupIds[] = (int)$rowGroup['group_id'];
        }
    }
}

if (!count($groupIds)) {
    apiReturnError("Group id not found");
}

if (isset($_POST['notes'])) {
    $postNotes = trim($_POST['notes']);

    if (strlen($postNotes)) {
        $notes = "'" . mysql_real_escape_string($postNotes) . "'";
    }
}

function isGroupApproved($projectId, $groupType, $groupId, $groupSide)
{
    if ($groupType === 'subset') {
        $resGroup = mysql_query("select sssps.card_object
                    from projects pr 
                    inner join components co on pr.id = co.project_id
                    inner join subsets su on co.id = su.component_id
                    inner join cards ca on su.id = ca.subset_id and ca.active = 1
                    inner join card_panels cap on ca.id = cap.card_id 
                    inner join subset_status_summary_panel_side sssps 
                                    on sssps.card_panel_id = cap.id 
                                    and sssps.card_panel_side = '{$groupSide}'
                    where
                        pr.id = {$projectId}
                        and su.id = {$groupId}
                ");
    } else if ($groupType === 'board') {
        $resGroup = mysql_query("select sssps.card_object
                    from projects pr 
                    inner join components co on pr.id = co.project_id
                    inner join subsets su on co.id = su.component_id
                    inner join cards ca on su.id = ca.subset_id and ca.active = 1
                    inner join card_panels cap on ca.id = cap.card_id 
                    inner join subset_status_summary_panel_side sssps 
                                    on sssps.card_panel_id = cap.id 
                                    and sssps.card_panel_side = '{$groupSide}'
                    where
                        pr.id = {$projectId}
                        and cap.board = {$groupId}
                ");
    }

    $numTotal = 0;
    $numApproved = 0;

    while ($rowGroup = mysql_fetch_assoc($resGroup)) {
        $numTotal++;

        $j = json_decode($rowGroup['card_object'], true);

        if ($j && $j['status'] === 'Approved') {
            $numApproved++;
        }
    }

    return $numTotal && $numApproved === $numTotal;
}

mysql_query("START TRANSACTION");

try {
    $resActive = mysql_query("select count(*) as num_active from prepress_priorities where active = 1");
    $rowActive = mysql_fetch_assoc($resActive);

    if ($rowActive
        && $rowActive['num_active']
        && (int)$rowActive['num_active'] >= $maxNumberOfActivePriorities) {
        throw new Exception("Number of active priorities already exceeds the max of {$maxNumberOfActivePriorities}.");
    }

    $resMaxPriority = mysql_query("select max(priority_order) as max_priority from prepress_priorities where active = 1");
    $rowMaxPriority = mysql_fetch_assoc($resMaxPriority);
    $numAddedThisRequest = 0;

    foreach ($groupIds as $groupId) {
        foreach ($groupSides as $groupSide) {
            if ($onlyAddIfUnapproved && isGroupApproved($project->id, $groupType, $groupId, $groupSide)) {
                continue;
            }

            $resGroupExists = mysql_query("select id, active, priority_order, active_reason 
                        from prepress_priorities 
                        where project_id = {$project->id} 
                            and group_type = '{$groupType}' 
                            and group_id = {$groupId} 
                            and group_side = '{$groupSide}'");

            $rowGroupExists = mysql_fetch_assoc($resGroupExists);

            if ($rowGroupExists && $rowGroupExists['active']) {
                $priorityOrder = $rowGroupExists['priority_order'];
            } else {
                $priorityOrder = 1;

                if ($rowMaxPriority && $rowMaxPriority['max_priority']) {
                    $priorityOrder = (int)$rowMaxPriority['max_priority'] + $numAddedThisRequest + 1;
                }
            }

            if ($rowGroupExists) {
                $actReason = (!$rowGroupExists['active']) ? 'Activated by user' : $rowGroupExists['active_reason'];
                activatePriority($rowGroupExists, $User->id, $priorityOrder, $notes, $actReason);
            } else {
                mysql_query("insert into prepress_priorities
                        set project_id = {$project->id},
                        group_type = '{$groupType}',
                        group_id = {$groupId},
                        group_side = '{$groupSide}',
                        created_at = now(),
                        updated_at = now(),
                        created_by_user_id = {$User->id},
                        updated_by_user_id = {$User->id},
                        priority_order = {$priorityOrder},
                        notes = {$notes},
                        active_reason = 'Added by user'
                        ");

                createHistory(mysql_insert_id());

                $numAddedThisRequest++;
            }
        }
    }

    mysql_query("COMMIT");
} catch (Exception $e) {
    mysql_query("ROLLBACK");
    error_log($e);
    apiReturnError($e->getMessage());
}

echo json_encode(array('error' => 0));
