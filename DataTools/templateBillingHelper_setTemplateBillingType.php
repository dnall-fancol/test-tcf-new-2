<?php

require_once('../includes/config.inc.php');

$output['error'] = 0;
$output['message'] = '';
$output['result'] = array();

try
{
	if (empty($_POST['subsetId'])) throw new Exception('Missing required parameter: subsetId');
	if (empty($_POST['cps'])) throw new Exception('Missing required parameter: cps');
	if (empty($_POST['user'])) throw new Exception('Missing required parameter: user');
	// templateType could be zero, so use !isset instead of empty
	if (!isset($_POST['templateType'])) throw new Exception('Missing required parameter: templateType');

	require_once '../includes/class.Subsets.php';
	$subsetsClass = new Subsets();
    $subset = $subsetsClass->fetchById($_POST["subsetId"]);
    if (!$subset)
    {
    	throw new Exception('Subset not found with ID = ' . $_POST["subsetId"]);
    }
    $subset->setTemplateBillingType($_POST['cps'], $_POST['templateType'], $_POST['user']);
    $subset->save();
}
catch (Exception $e)
{
	$output['error'] = 1;
	$output['message'] = $e->getMessage();
}

echo json_encode($output);










?>