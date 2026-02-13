<?php

require_once('../login/loginChecker.php');
require_once('../includes/function.createExternalRequest.php');

$variableFiles[] = '23MLSC_1050_FR.pdf';

$files = array();

$whitepaper_name = "REX_INTERNAL_PROOFING";
$input_name = "internalProofing";
$time_out = 10;
$variables = array(
    'projectCode' => '23MLSC',
    'projectSubset' => '23MLSC_BASE_CARDS_I',
    'QC_Email' => 'dnall@collectfanatics.com',
    'Operator' => 'dnall@collectfanatics.com',
    'board' => "0",
    'trapOff' => false,
    'files' => $variableFiles
);

$dataRequest = array(
    'whitepaper_name' => $whitepaper_name,
    'input_name' => $input_name,
    'variables' => $variables,
    'time_out' => $time_out,
    'files' => $files,
    'cf' => array(
        'notifications' => array('emails' => array(array('email' => $User->email, 'name' => $User->getFullName()))),
    ),
);

createExternalRequest(
    'CloudHybridProcessComposed',
    $dataRequest,
    $User->username
);
