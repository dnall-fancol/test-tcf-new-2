<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('FormGrid.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.Impositions.php');
require_once('../includes/function.createExternalRequest.php');
require_once('_formAPIFuncs.php');
require_once('SendHybridFilesFormat.php');

if (empty($_POST['formId'])) {
    formAPIError("No form id provided.");
}

$formId = (int)$_POST['formId'];

if (!$formId) {
    formAPIError("Form id not formatted.");
}

$formsT = new Forms();
$form = $formsT->fetchById($formId);

if (!$form) {
    formAPIError("Form not found.");
}

$moduleKey = $form->getExternalRequestModuleKey();
$project = $form->getProject();
$formName = $form->getFormNameFormatted();
$subsetsInForm = $form->subsetsInForm();
$projectSubset = '';
$formGrid = new FormGrid($form, false);

if (strpos($formName, $project->code) === false) {
    $formName = "{$project->code}_{$formName}";
}

$filesFormatter = new SendHybridFilesFormat($formGrid);

if ($form->packz_template_path) {
    $files = $filesFormatter->formatTemplate();
} else {
    $files = $filesFormatter->format();
}

if (count($subsetsInForm)) {
    $projectSubset = $subsetsInForm[0]['rampage_name'];
}

$cardSizeW = 2.5;
$cardSizeH = 3.5;

if ($form->card_size_w) {
    $cardSizeW = $form->card_size_w;
}

if ($form->card_size_h) {
    $cardSizeH = $form->card_size_h;
}

$variables = array(
    'formName' => $formName,
    'projectCode' => $project->code,
    'productName' => $project->name,
    'jobTitle' => $project->name,
    'projectSubset' => $projectSubset,
    'slugVisible' => (int)$form->slug_visible,
    "sheetSizeW" => ($form->sheet_size_w) ? (float)$form->sheet_size_w : 40,
    "sheetSizeH" => ($form->sheet_size_h) ? (float)$form->sheet_size_h : 28,
    "bleedAllowance" => ($form->bleed) ? (float)$form->bleed : $form->getDefaultBleed(),
    "gutterCut" => ($form->gutter_cut) ? $form->gutter_cut : "{$form->num_slots_total} up",
    "subjectNum" => (int)$form->num_slots_total,
    "gripper" => ($form->gripper) ? (float)$form->gripper : Form::$defaultGripper,
    "spaceBetweenH" => ($form->space_between_h) ? (float)$form->space_between_h : Form::$defaultSpaceBetween,
    "spaceBetweenV" => ($form->space_between_v) ? (float)$form->space_between_v : Form::$defaultSpaceBetween,
    "cardSize" => "{$cardSizeW}\\\" x {$cardSizeH}\\\"",
    "numAround" => ceil($form->num_slots_total / $form->num_slots_wide),
    "numAcross" => (int)$form->num_slots_wide,
    "vendor" => ($form->vendor) ? $form->vendor : "GCP",
    "printer" => ($form->printer) ? $form->printer : "GCP",
    "component" => array(),
    "QC_Email" => CLOUDFLOW_PROCESS_COMMAND_QC_EMAIL,
    "Operator" => $User->email,
);

$extQDataRequest = array(
    'whitepaper_name' => 'Grid Imposition',
    'input_name' => 'gridImposition',
    'variables' => $variables,
    'time_out' => 30,
    'files' => $files,
    'cf' => array(
        'notifications' => array('emails' => array(array('email' => $User->email, 'name' => $User->getFullName()))),
        'project_code' => $project->code,
    ),
);

if ($form->packz_template_path) {
    $extQDataRequest['variables']['template_name'] = $form->packz_template_path;
    $extQDataRequest['template_data'] = json_decode($form->packz_template_data, true);
    $extQDataRequest['whitepaper_name'] = 'Template Imposition';
    $extQDataRequest['input_name'] = 'templateImposition';
    $requestProcessor = 'CloudHybridImpositionTemplate';
} else {
    $requestProcessor = 'CloudHybridGridImposition';
}

try {
    $extQId = createExternalRequest(
        $requestProcessor,
        $extQDataRequest,
        $User->username,
        'CloudHybridGridImpositionCheck',
        $moduleKey
    );

    if (empty($extQId)) {
        throw new Exception("Empty response from Hybrid request.");
    }

    echo json_encode(array(
        'error' => false,
        'form_hybrid_request' => $extQId,
    ));
} catch (Exception $e) {
    error_log($e);
    formAPIError("Error creating Hybrid request: " . $e->getMessage());
}