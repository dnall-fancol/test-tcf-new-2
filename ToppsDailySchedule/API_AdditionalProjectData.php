<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.PaceJobs.php');
require_once('../includes/class.ToppsDailyScheduleProjectNotes.php');
require_once('../includes/class.ProjectEffects.php');
require_once('../includes/class.ContactLists.php');

$response = array(
    'ProjectNote' => array(
        'data' => array(),
    ),
    'ProjectEffect' => array(),
    'EpaceJob' => null,
    'Printer' => null,
    'Retoucher' => null,
    'Managers' => array(),
    'CapRouting' => false,
    'TeamMode' => array(
        'team_mode' => false,
        'teams' => array(),
    ),
    'Tier' => 'Not Set',
    'Name' => '',
);

getProjectNote($response);
projectEffects($response);
epaceJob($response);

if (isset($_REQUEST['project_id'])) {
    $projectId = (int)$_REQUEST['project_id'];
    $projectsT = new Projects();
    $project = $projectsT->fetchById($projectId);

    if ($project) {
        $response['Name'] = $project->name;
        $response['CapRouting'] = (bool)$project->clean_proofing;
        getPrinter($response, $project);
        getManagers($response, $project);

        if ($project->tier !== null) {
            $response['Tier'] = $project->tier;
        }

        if ($project->team_mode) {
            $response['TeamMode']['team_mode'] = true;
            mysql_query("SET NAMES utf8");

            $resTeamsInProject = mysql_query("SELECT DISTINCT st.team
                            FROM projects pr
                            INNER JOIN components co ON pr.id = co.project_id
                            INNER JOIN subsets su ON co.id = su.component_id
                            INNER JOIN subset_teams st ON su.id = st.subset_id
                            WHERE pr.id = {$project->id}
                            ORDER BY st.team");

            while ($rowTeamInProject = mysql_fetch_assoc($resTeamsInProject)) {
                $response['TeamMode']['teams'][] = $rowTeamInProject['team'];
            }
        }
    }
}

echo json_encode($response);

function getManagers(&$response, Project $project)
{
    $usersT = new Users();
    $managers = $project->fetchManagers($usersT);

    addManagerIfExists('production_coordinator', $managers, $response);
    addManagerIfExists('production_coordinator_topps', $managers, $response);
    addManagerIfExists('brand_manager', $managers, $response);
    addManagerIfExists('assistant_brand_manager', $managers, $response);
    addManagerIfExists('art_director', $managers, $response);
    addManagerIfExists('lead_designer', $managers, $response);
    addManagerIfExists('designer', $managers, $response);
    addManagerIfExists('subject_list_editor', $managers, $response);
    addManagerIfExists('associate_project_manager', $managers, $response);
    addManagerIfExists('production_assistant', $managers, $response);
    addManagerIfExists('mastered_by', $managers, $response);
    addManagerIfExists('project_manager_topps', $managers, $response);
}

function addManagerIfExists($managerType, $managers, &$response)
{
    $managerUser = null;

    if (!empty($managers[$managerType])) {
        $managerUser = $managers[$managerType];
    }

    if ($managerUser) {
        $managerTypeFormatted = ContactLists::projectContactToShort($managerType);
        $response['Managers'][$managerTypeFormatted] = $managerUser->getFirstInitialLastName();
    }
}

function getPrinter(&$response, Project $project)
{
    $printer = $project->get_print_vendor();

    if ($printer) {
        $response['Printer'] = array(
            'id' => $printer->id,
            'company' => $printer->company,
        );
    }

    $retoucher = $project->get_retouch_vendor();

    if ($retoucher) {
        $response['Retoucher'] = array(
            'id' => $retoucher->id,
            'company' => $retoucher->company,
        );
    }
}

function epaceJob(&$response)
{
    $epaceJob = null;
    $projectId = (int)$_REQUEST['load_epace'];
    $paceJobsT = new PaceJobs();
    $paceJob = $paceJobsT->fetchByProjectId($projectId);

    if ($paceJob) {
        $epaceJob = $paceJob->job_number;
    }

    $response['EpaceJob'] = $epaceJob;
}

function projectEffects(&$response)
{
    $projectEffectsT = new ProjectEffects();
    $effects = $projectEffectsT->fetchByProjectId($_REQUEST['load_effects']);
    $res = array();
    foreach ($effects as $effect) {
        $res[] = $effect->toArray();
    }
    $response['ProjectEffect'] = $res;
}

function getProjectNote(&$response)
{
    $projNotesT = new ToppsDailyScheduleProjectNotes();
    $project_id = null;
    $hidden = null;

    if (!empty($_GET['project_id'])) {
        $project_id = $_GET['project_id'];
    }

    if (isset($_GET['hidden'])) {
        $hidden = $_GET['hidden'];
    }

    $results = $projNotesT->find($project_id, $hidden);

    foreach ($results as $result) {
        $response['ProjectNote']['data'][] = $result->toArray();
    }
}
