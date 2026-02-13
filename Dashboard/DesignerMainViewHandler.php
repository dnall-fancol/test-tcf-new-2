<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Projects.php');
require_once('class.DesignerMainViewRow.php');

if(!isset($_REQUEST['method']) || empty($_REQUEST['method']))
    throw new Exception('Method not provided.');

if(!isset($_REQUEST['requestUserId']) || empty($_REQUEST['requestUserId']))
    throw new Exception('requestUserId not provided.');

$projectsTable = new Projects();
$usersTable = new Users();
$requestUser = $usersTable->fetchById($_REQUEST['requestUserId']);

if(!$requestUser) throw new Exception('requestUserId not found.');

switch($_REQUEST['method']) {
    case "viewTable":
        $projectsUser = $usersTable->fetchById($_REQUEST['projectsUserId']);
        if(!$projectsUser) throw new Exception('projectsUserId not found.');
        $projects = $projectsTable->fetchAllRelatedUserProjects($projectsUser);
        $viewRows = DesignerMainViewRow::getRowsFromProjects($projects);
        echo DesignerMainViewRow::displayRows($viewRows);
        break;
    case "addNote":
        $project = $projectsTable->fetchById($_REQUEST['projectId']);
        $dmvRow = new DesignerMainViewRow($project);
        $dmvRow->addNote($requestUser, $_REQUEST['note']);
        echo $dmvRow->displayRow();
        break;
    case "hideNote":
        $dvNotesClass = new DesignerViewNotes();
        $note = $dvNotesClass->fetchById($_REQUEST['id']);
        $note->hidden_user_id = $requestUser->id;
        $note->hidden_at = new Zend_Db_Expr('NOW()');
        $note->save();
        $project = $projectsTable->fetchById($note->project_id);
        $dmvRow = new DesignerMainViewRow($project);
        echo $dmvRow->displayRow();
        break;
    case "createRD":
        $dvRoundsClass = new DesignerViewRounds();
        $rdInfo = array(
            'project_id' => $_REQUEST['project_id'],
            'user_id' => $requestUser->id,
            'round' => $_REQUEST['round'],
            'estimate' => date('Y-m-d', strtotime($_REQUEST['estimate']))
        );
        $id = $dvRoundsClass->insert($rdInfo);
        echo json_encode($dvRoundsClass->fetchById($id)->toArray());
        break;
    case "completeRD":
        $dvRoundsClass = new DesignerViewRounds();
        $dvRound = $dvRoundsClass->fetchById($_REQUEST['id']);
        $dvRound->setComplete($requestUser->id);
        $dvRound->save();
        echo json_encode($dvRoundsClass->fetchById($_REQUEST['id'])->toArray());
        break;
    default:
        throw new Exception('Method not found.');
}
