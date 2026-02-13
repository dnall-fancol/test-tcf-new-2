<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/class.Projects.php');
require_once('class.DesignerProjectDetailsViewRow.php');

if(!isset($_REQUEST['method']) || empty($_REQUEST['method']))
    throw new Exception('Method not provided.');

if(!isset($_REQUEST['requestUserId']) || empty($_REQUEST['requestUserId']))
    throw new Exception('requestUserId not provided.');

$subsetsTable = new Subsets();
$usersTable = new Users();
$requestUser = $usersTable->fetchById($_REQUEST['requestUserId']);

if(!$requestUser) throw new Exception('requestUserId not found.');

switch($_REQUEST['method']) {
    case "viewTable":
        $projectsTable = new Projects();
        if(!isset($_REQUEST['projectId'])) throw new Exception('projectId not found.');
        $project = $projectsTable->fetchById($_REQUEST['projectId']);
        if(!$project) throw new Exception('project not found.');
        $viewRows = DesignerProjectDetailsViewRow::getRowsFromSubsets($project->getSubsets());
        echo DesignerProjectDetailsViewRow::displayRows($viewRows);
        break;
    case "addNote":
        $subset = $subsetsTable->fetchById($_REQUEST['subsetId']);
        $dmvRow = new DesignerProjectDetailsViewRow($subset);
        $dmvRow->addNote($requestUser, $_REQUEST['note']);
        echo $dmvRow->displayRow();
        break;
    case "hideNote":
        $dvNotesClass = new DesignerViewNotes();
        $note = $dvNotesClass->fetchById($_REQUEST['id']);
        $note->hidden_user_id = $requestUser->id;
        $note->hidden_at = new Zend_Db_Expr('NOW()');
        $note->save();
        $subset = $subsetsTable->fetchById($note->subset_id);
        $dmvRow = new DesignerProjectDetailsViewRow($subset);
        echo $dmvRow->displayRow();
        break;
    case "createRD":
        $dvRoundsClass = new DesignerViewRounds();
        $rdInfo = array(
            'subset_id' => $_REQUEST['subset_id'],
            'user_id' => $requestUser->id,
            'round' => $_REQUEST['round'],
            'estimate' => date('Y-m-d', strtotime($_REQUEST['estimate']))
        );
        $id = $dvRoundsClass->insert($rdInfo);
        echo json_encode($dvRoundsClass->fetchById($id)->toArray());
        break;
    case "addDesigner":
        $subsetDesignersT = new SubsetDesigners();
        $sd = array(
            'subset_id' => $_REQUEST['subsetId'],
            'created_by' => $requestUser->id,
            'user_id' => $_REQUEST['user_id']
        );
        $subDesigner = $subsetDesignersT->fetchBySubsetIdAndUserId($sd['subset_id'], $sd['user_id']);
        if(!$subDesigner) {
            $subsetDesignersT->insert($sd);
        }
        $subset = $subsetsTable->fetchById($_REQUEST['subsetId']);
        $dmvRow = new DesignerProjectDetailsViewRow($subset);
        echo $dmvRow->displayRow();
        break;
    case "setFlag":
        $dFlagsT = new SubsetDesignerFlags();
        $typesT = new SubsetDesignerFlagTypes();
        $type = $typesT->fetchByName($_REQUEST['type_name']);
        $newFlag = array(
            'subset_id' => $_REQUEST['subset_id'],
            'user_id' => $requestUser->id,
            'flag_type_id' => $type->id,
            'flag' => $_REQUEST['flag']
        );
        $id = $dFlagsT->insert($newFlag);
        $subset = $subsetsTable->fetchById($_REQUEST['subset_id']);
        $dmvRow = new DesignerProjectDetailsViewRow($subset);
        echo $dmvRow->displayRow();
        break;
    default:
        throw new Exception('Method not found.');
}
