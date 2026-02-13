<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.ProjectBoards.php');
require_once('../includes/function.createExternalRequest.php');

function dpcError($msg)
{
    echo json_encode(array(
        'error' => true,
        'message' => $msg,
    ));

    exit();
}

function dpcSuccess($msg = null)
{
    echo json_encode(array(
        'error' => false,
        'message' => $msg,
    ));

    exit();
}

function webGet($_url, $_postData)
{
    set_time_limit(700);
    $ch = curl_init();
    if ($ch === false) throw new Exception(curl_error($ch));
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 120000);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $_postData);
    curl_setopt($ch, CURLOPT_URL, $_url);
    $result = curl_exec($ch);
    if (curl_errno($ch)) {
        $curlErrM = curl_error($ch);
        error_log($curlErrM);
        echo $curlErrM;
        return FALSE;
    } else {
        curl_close($ch);
    }
    return $result;
}

$projectId = null;
$subsetId = null;
$boardNum = null;
$cps = null;
$trapOff = false;
$validCpsValues = array('F', 'B');
$subsetsT = new Subsets();

if (!empty($_REQUEST['projectId'])) {
    $projectId = (int)$_REQUEST['projectId'];
}

if (!empty($_REQUEST['subsetId'])) {
    $subsetId = (int)$_REQUEST['subsetId'];
}

if (!empty($_REQUEST['boardNum'])) {
    $boardNum = (int)$_REQUEST['boardNum'];
}

if (!empty($_REQUEST['cps'])) {
    $cps = $_REQUEST['cps'];
}

if ($_REQUEST['trapOff'] === 'true') {
    $trapOff = true;
}

if (!$projectId) {
    dpcError('No project provided.');
}

if (!$subsetId && !$boardNum) {
    dpcError('No subset or board provided.');
}

if (!$cps) {
    dpcError('No side provided.');
}

if (!in_array($cps, $validCpsValues)) {
    dpcError('Invalid side provided.');
}

$projectsT = new Projects();
$project = $projectsT->fetchById($projectId);

if (!$project) {
    dpcError('Project not found.');
}

if ($subsetId && $boardNum) {
    dpcError('Both subset and board provided. Please provide only one.');
}

$post_data = "projectId=" . $projectId;
$processorVersion = 2;

/*if ($User->username === 'krio' || $User->username === 'fcisneros' || $User->username === 'vsita') {
    $processorVersion = 2;
}*/

$sideLong = ($cps[0] === 'F') ? 'front' : 'back';

if ($boardNum) {
    $resBoard = mysql_query("select distinct cp.board 
                from projects pr 
                inner join components c on pr.id = c.project_id 
                inner join subsets su on c.id = su.component_id
                inner join cards ca on su.id = ca.subset_id and ca.active = 1
                inner join card_panels cp on ca.id = cp.card_id
                where pr.id = {$projectId} 
                    and cp.board = {$boardNum}");

    if (!mysql_num_rows($resBoard)) {
        dpcError('Unable to find a card with this board assigned.');
    }

    $post_data .= "&boardNums=" . $boardNum;
    $processorVersion = 2;

    $projectBoardsT = new ProjectBoards();
    $projectBoard = $projectBoardsT->fetchByProjectIdAndBoard($projectId, $boardNum);

    if ($projectBoard) {
        $projectBoard["trap_off_{$sideLong}"] = (int)$trapOff;
        $projectBoard->save();
    }
} else if ($subsetId) {
    $subset = $subsetsT->fetchById($subsetId, true);

    if (!$subset) {
        dpcError('Subset not found.');
    }

    $component = $subset->getComponent();

    if ($component->project_id !== $project->id) {
        dpcError('Subset does not match project.');
    }

    $post_data .= "&subsetIds=" . $subsetId;

    $subset["trap_off_{$sideLong}"] = (int)$trapOff;
    $subset->save();
} else {
    dpcError('No subset or board provided.');
}

$post_data .= "&returnDataSet=1";
$variableFiles = array();
$url = URL_APPLICATION_BASE . "api/createCompositionDataSet.php";
$response = webGet($url, $post_data);
$Sxe = new SimpleXMLElement(utf8_encode($response), LIBXML_NOERROR | LIBXML_NOWARNING);

foreach ($Sxe->message->cardPanel as $cardPanel) {
    if ($processorVersion === 2) {
        $subsetIdInReq = (string)$cardPanel->Subset_ID;

        if ($subsetIdInReq) {
            $subsetInReq = $subsetsT->fetchById($subsetIdInReq, true);

            if ($subsetInReq && !empty($subsetInReq->rampage_name)) {
                $variableFiles[$subsetInReq->rampage_name][] = $project->code . '_' . $cardPanel->Topps_Card_ID . '_' . ($cps == 'F' ? 'FR' : 'BK') . '.pdf';
                $variableFiles[$subsetInReq->rampage_name][] = $project->code . '_' . $cardPanel->Topps_Card_ID . $cardPanel->Card_Panel_Code . '_' . ($cps == 'F' ? 'FR' : 'BK') . '.pdf';
            }
        }
    } else {
        $variableFiles[] = $project->code . '_' . $cardPanel->Topps_Card_ID . '_' . ($cps == 'F' ? 'FR' : 'BK') . '.pdf';
        $variableFiles[] = $project->code . '_' . $cardPanel->Topps_Card_ID . $cardPanel->Card_Panel_Code . '_' . ($cps == 'F' ? 'FR' : 'BK') . '.pdf';
    }
}

if ($processorVersion === 2) {
    if (!count($variableFiles)) {
        dpcError('No files found for this request.');
    }

    foreach ($variableFiles as $rampageName => $subVariableFiles) {
        $variableFiles[$rampageName] = array_values(array_unique($subVariableFiles));
    }

    $requestProcessor = 'CloudHybridProcessComposedv2';

    $variables = array(
        'projectCode' => $project->code,
        'QC_Email' => CLOUDFLOW_PROCESS_COMMAND_QC_EMAIL,
        'Operator' => $User->email,
        'board' => ($boardNum) ? "{$boardNum}" : "0",
        'trapOff' => $trapOff,
        'files' => $variableFiles
    );

    $extQDataRequest = array(
        'whitepaper_name' => 'REX_INTERNAL_SUBSET_BOARD_PROOFING',
        'input_name' => 'internalProofing',
        'variables' => $variables,
        'files' => array(),
        'cf' => array(
            'notifications' => array('emails' => array(array('email' => $User->email, 'name' => $User->getFullName()))),
        ),
    );
} else {
    $variableFiles = array_values(array_unique($variableFiles));
    $requestProcessor = 'CloudHybridProcessComposed';

    $variables = array(
        'projectCode' => $project->code,
        'projectSubset' => $subset->rampage_name,
        'QC_Email' => CLOUDFLOW_PROCESS_COMMAND_QC_EMAIL,
        'Operator' => $User->email,
        'board' => "0",
        'trapOff' => $trapOff,
        'files' => $variableFiles
    );

    $extQDataRequest = array(
        'whitepaper_name' => 'REX_INTERNAL_PROOFING',
        'input_name' => 'internalProofing',
        'variables' => $variables,
        'files' => array(),
        'cf' => array(
            'notifications' => array('emails' => array(array('email' => $User->email, 'name' => $User->getFullName()))),
        ),
    );
}

try {
    $extQId = createExternalRequest(
        $requestProcessor,
        $extQDataRequest,
        $User->username
    );

    if (empty($extQId)) {
        throw new Exception("Empty response from External Request.");
    }

    dpcSuccess("This request has been added to the Hybrid Cloudflow queue ({$extQId})");
} catch (Exception $e) {
    error_log($e);
    dpcError("Error creating External Request: " . $e->getMessage());
}
