<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../api/CfApiAuth.php');
require_once('../api/CfApiResponse.php');

function find_card_number($card_id, $plate_num = 1)
{
    $res = mysql_query("SELECT TRIM(cs.card_number) AS card_number
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                cp.card_id = {$card_id}
                                AND cs.plate_number = {$plate_num}
                                AND TRIM(cs.card_number) != ''");
    $row = mysql_fetch_assoc($res);
    return ($row) ? $row['card_number'] : '';
}

function sort_subjects_card_num($a, $b)
{
    return strnatcmp($a['card_number'], $b['card_number']);
}

function generate_uuid()
{
    $data = openssl_random_pseudo_bytes(16);
    assert(strlen($data) == 16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function generate_checklist_id($cardId)
{
    $res = mysql_query("select checklist_id from cards where id = {$cardId}");
    $row = mysql_fetch_assoc($res);

    if ($row && $row['checklist_id']) {
        return $row['checklist_id'];
    }

    $newChecklistId = generate_uuid();
    mysql_query("update cards set checklist_id = '{$newChecklistId}' where id = {$cardId} and checklist_id is null");
    return $newChecklistId;
}

$response = new CfApiResponse();
CfApiAuth::validateKey('checklist', $response);

$projectCode = null;
$project = null;

if (!empty($_GET['projectCode'])) {
    $projectCode = $_GET['projectCode'];
}

if ($projectCode) {
    $projectsT = new Projects();
    $project = $projectsT->fetchByCode($projectCode);
}

if (!$project) {
    $response->withErrors(
        "Project not found for {$projectCode}",
        null,
        '400'
    );
}

$subjectsQ = mysql_query("SELECT
                                pr.code as project_code,
                                pr.name as project_name,
                                co.name as component_name,
                                su.name as subset_name,
                                ca.topps_card_id,
                                ca.checklist_id,
                                TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) as player_name,
                                TRIM(cs.first_name) AS first_name,
                                TRIM(cs.last_name) AS last_name,
                                TRIM(cs.team) AS team,
                                TRIM(cs.card_number) AS card_number,
                                TRIM(cs.legal) AS legal,
                                TRIM(cs.card_title) AS card_title,
                                cp.card_id,
                                cs.alternate,
                                cs.plate_number
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN cards ca ON su.id = ca.subset_id
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                pr.code='{$project->code}'
                                AND ca.active=1
                                AND LENGTH(TRIM(cs.exclude_from_checklist)) = 0
                                AND LENGTH(TRIM(cs.alternate)) = 0
                            ORDER BY card_number, player_name, team");

$subjects = array();

while ($subject = mysql_fetch_assoc($subjectsQ)) {
    if (empty($subject['card_number'])) {
        $subject['card_number'] = find_card_number($subject['card_id'], $subject['plate_number']);
    }

    $subjects[] = $subject;
}

usort($subjects, 'sort_subjects_card_num');

if ($project->code[0] === 'T') {
    $projectCy = (int)substr($project->code, 1, 2);
} else {
    $projectCy = (int)substr($project->code, 0, 2);
}

$year = '20' . $projectCy;

$subjects_in_sub = array();
$rows = array();
$generatedChecklistIdsThisRun = array();

foreach ($subjects as $subject) {
    $unq_name_str = "{$subject['card_id']}-{$subject['player_name']}";

    // if a player with this name was already shown on panel, skip
    if (isset($subjects_in_sub[$unq_name_str])) {
        if ($subjects_in_sub[$unq_name_str]['plate_number'] == $subject['plate_number'] &&
            $subjects_in_sub[$unq_name_str]['card_number'] == $subject['card_number']) {
            continue;
        } else if ($subjects_in_sub[$unq_name_str]['plate_number'] != $subject['plate_number'] &&
            $subjects_in_sub[$unq_name_str]['card_number'] == $subject['card_number']) {
            continue;
        }
    }

    $data = array();

    if (!empty($subject['card_title']))
        $data['Title'] = $subject['card_title'];
    else
        $data['Title'] = "{$year} {$subject['player_name']}";

    if (!$subject['checklist_id']) {
        if (array_key_exists($subject['card_id'], $generatedChecklistIdsThisRun)) {
            $subject['checklist_id'] = $generatedChecklistIdsThisRun[$subject['card_id']];
        } else {
            $subject['checklist_id'] = generate_checklist_id($subject['card_id']);
            $generatedChecklistIdsThisRun[$subject['card_id']] = $subject['checklist_id'];
        }
    }

    $data['ProjectCode'] = $subject['project_code'];
    $data['ProjectName'] = $subject['project_name'];
    $data['ComponentName'] = $subject['component_name'];
    $data['SubsetName'] = $subject['subset_name'];
    $data['Legal'] = $subject['legal'];
    $data['ToppsCardId'] = $subject['topps_card_id'];
    $data['ChecklistId'] = $subject['checklist_id'];
    $data['CardNumber'] = $subject['card_number'];
    $data['ImageFront'] = '';
    $data['ImageBack'] = '';
    $data['Year'] = $year;
    $data['Team'] = (strlen($subject['team'])) ? $subject['team'] : '';
    $data['TeamLogo'] = '';
    $data['Name'] = $subject['player_name'];
    $data['FirstName'] = $subject['first_name'];
    $data['LastName'] = $subject['last_name'];
    $data['SKU'] = '';
    $data['nodeReferenceId'] = "{nodeReferenceId}";
    $data['Order'] = '';

    $rows[] = $data;
    $subjects_in_sub[$unq_name_str] = $subject;
}

$response->success($rows);
