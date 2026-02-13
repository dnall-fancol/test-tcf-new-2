<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/lib.CloudFlow.php');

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

$projectId = null;
$subsetId = null;

if (!empty($_POST['projectId'])) {
    $projectId = (int)$_POST['projectId'];
}

if (!empty($_POST['subsetId'])) {
    $subsetId = (int)$_POST['subsetId'];
}

if (!$projectId) {
    dpcError('No project id provided.');
}

if (!$subsetId) {
    dpcError('No subset id provided.');
}

$projectsT = new Projects();
$subsetsT = new Subsets();

$project = $projectsT->fetchById($projectId);

if (!$project) {
    dpcError('Project not found.');
}

$subset = $subsetsT->fetchById($subsetId);

if (!$subset) {
    dpcError('Subset not found.');
}

$component = $subset->getComponent();

if ($component->project_id !== $project->id) {
    dpcError('Subset does not match project.');
}

\cloudflow\api_helper::set_address(CLOUDFLOW_ADDRESS);
$options = array('password' => CLOUDFLOW_PASSWORD);
$session = \cloudflow\auth\create_session(CLOUDFLOW_USERNAME, $options);
\cloudflow\api_helper::set_session($session['session']);
$files = array();

$variables = array(
    'projectCode' => $project->code,
    'projectSubset' => str_replace($project->code . '_', '', $subset->rampage_name),
    'QC_Email' => CLOUDFLOW_PROCESS_COMMAND_QC_EMAIL,
    'Operator' => $User->email,
);

try {
    $res = \cloudflow\hub\process_from_whitepaper_with_files_and_variables(
        'REX_INTERNAL_PROOFING',
        'internalProofing',
        $files,
        $variables,
        CLOUDFLOW_TIME_OUT
    );

    if (empty($res)) {
        throw new Exception("Empty response from cloudflow.");
    }

    if (is_array($res)) {
        if (isset($res['jacket_id'], $res['no_results'])) {
            $hasResults = (!$res['no_results']) ? 'Yes' : 'No';
            dpcSuccess("Process composed command has been sent to cloudflow.\nJacket Id: {$res['jacket_id']}\nHas Results? {$hasResults}");
        } else if (isset($res['error'])) {
            $errMsg = $res['error'];

            if (isset($res['messages'][0]['error'])) {
                $errMsg .= "\n{$res['messages'][0]['error']}";
            }

            if (isset($res['messages'][0]['description'])) {
                $errMsg .= "\n{$res['messages'][0]['description']}";
            }

            throw new Exception($errMsg);
        }
    }

    error_log("On-prem cloudflow process composed response:");
    error_log(json_encode($res));
    dpcSuccess('Process composed command has been sent to cloudflow, but unknown response received.');
} catch (Exception $e) {
    error_log($e);
    dpcError("Error sending cloudflow request.\n" . $e->getMessage());
}

/*
{
    "session": "62053239098059731024ad50303480E0325451C7F3DD8DA8DCF453FF1659581713",
    "method": "hub.process_from_whitepaper_with_files_and_variables",
    "whitepaper_name": "REX_INTERNAL_PROOFING",
    "input_name": "internalProofing",
    "files": [],
    "variables": {
        "projectCode":"19TBB1",
       "projectSubset": "Veterans I",
        "QC_Email": "lanis@hybridsoftware.com",
        "Operator": "scottb@hybridsoftware.com"
    }
}
*/

/*
{ ["error_code"]=> string(7) "unknown"
["error"]=> string(18) "Processing Failure"
["messages"]=> array(1) { [0]=> array(3) { ["severity"]=> string(5) "error" ["type"]=> string(17) "Invalid Parameter" ["description"]=> string(37) "Variables parameter must be an object" } }
}
 */

/*
{ ["workable_id"]=> string(24) "62fe436f72230000b3007a75"
["workable_name"]=> string(26) "Approval: 99ZZZR_4 subject"
["jacket_id"]=> string(24) "62fe436f72230000b3007a77"
["jacket_name"]=> string(26) "Approval: 99ZZZR_4 subject"
["no_results"]=> bool(true) }
 */