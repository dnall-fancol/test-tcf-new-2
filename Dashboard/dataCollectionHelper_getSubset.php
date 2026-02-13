<?php

require_once('../includes/config.inc.php');

$output['error'] = 0;
$output['message'] = '';
$output['result'] = array();
  
try
{
	if (empty($_REQUEST['subsetId']) && empty($_REQUEST['board'])) throw new Exception('Missing required parameter: subsetId or board');

	$db = Zend_Registry::get('dbCardFactory');

	$subset = $db->select()->from('subsets')->where('id = ?', $_GET['subsetId']);

	
	$rows = $db->query($subset)->fetchAll();

	$output['result']['F'] = getTemplateBilling(@$rows[0]['template_billing_front']);
	$output['result']['B']  = getTemplateBilling(@$rows[0]['template_billing_back']);
}
catch (Exception $e)
{
	$output['error'] = 1;
	$output['message'] = $e->getMessage();
}

echo json_encode($output);


function getTemplateBilling($templateType){

    if ($templateType == 1) {
        return 'Variation';
    } else if ($templateType == 2) {
        return 'Simple';
    } else if ($templateType == 3) {
        return 'Complex';
    } else if ($templateType == 4) {
        return 'Manual';
    }

    return 'NotSet';
}








?>