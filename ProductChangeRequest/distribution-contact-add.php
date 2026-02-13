<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

if (empty($_POST['distId'])) {
    dcaError("No distribution type id provided.");
}

if (empty($_POST['emailId'])) {
    dcaError("No email id provided.");
}

if (empty($_POST['contactInfo'])) {
    dcaError("No contact info provided.");
}

$distId = (int)$_POST['distId'];

if (!$distId) {
    dcaError("Distribution type id not formatted.");
}

$emailId = (int)$_POST['emailId'];

if (!$emailId) {
    dcaError("Email id not formatted.");
}

$contactInfo = trim($_POST['contactInfo']);

if ($contactInfo === '') {
    dcaError("Contact info not formatted.");
}

$changeTypeId = null;
$changeType = null;

if (isset($_POST['changeTypeId'])) {
    $changeTypeId = (int)$_POST['changeTypeId'];
}

if ($changeTypeId) {
    $changeTypesT = new PCRChangeTypes();
    $changeType = $changeTypesT->fetchById($changeTypeId);
}

$distT = new PCRDistributionTypes();
$distType = $distT->fetchById($distId);

if (!$distType) {
    dcaError("No distribution type found.");
}

$emailT = new PCREmails();
$email = $emailT->fetchById($emailId);

if (!$email) {
    dcaError("No email found.");
}

$contactsT = new PCRDistributionContacts();
$validateContactRes = $contactsT->contactInfoError($contactInfo);

if ($validateContactRes !== false) {
    dcaError($validateContactRes);
} else {
    if ($contactsT->fetchByDistributionTypeIdEmailAndContact($distType->id, $email->id, $contactInfo)) {
        dcaError("This contact already exists for this distribution type email.");
    }

    $contactsT->insert(array(
        'pcr_distribution_type_id' => $distType->id,
        'pcr_email_id' => $email->id,
        'pcr_change_type_id' => ($changeType) ? $changeType->id : new Zend_Db_Expr('NULL'),
        'contact' => $contactInfo,
    ));

    echo json_encode(array(
        'error' => false,
    ));
}

function dcaError($message)
{
    echo json_encode(array(
        'error' => true,
        'message' => $message,
    ));

    exit();
}
