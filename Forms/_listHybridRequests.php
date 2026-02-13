<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('FormGrid.php');
require_once('_formAPIFuncs.php');

if (empty($_GET['formId'])) {
    formAPIError("No formId provided.");
}

$formId = (int)trim($_GET['formId']);
$formsT = new Forms();
$form = $formsT->fetchById($formId);

if (empty($form)) {
    formAPIError("No form found.");
}

$requests = array();

$res = $form->getHybridRequests(null);

while ($row = mysql_fetch_assoc($res)) {
    $resHistory = mysql_query("select note
        from external_request_histories 
        where external_request_id = {$row['id']} 
        order by id desc");

    $rowHistory = mysql_fetch_assoc($resHistory);

    if ($rowHistory && $rowHistory['note']) {
        $row['last_history_note'] = $rowHistory['note'];
    } else {
        $row['last_history_note'] = '';
    }

    $requests[] = $row;
}

echo json_encode(array(
    'error' => false,
    'requests' => $requests,
));
