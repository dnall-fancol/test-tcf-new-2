<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');
require_once('_contactListAPIFuncs.php');

if (empty($_POST['contactListId'])) {
    clAPIError("No contact list id provided.");
}

if (!isset($_POST['description'])) {
    clAPIError("No description provided.");
}

$contactListId = (int)$_POST['contactListId'];

if (!$contactListId) {
    clAPIError("Contact list id not formatted.");
}

$description = htmlentities(trim($_POST['description']));

$contactListsT = new ContactLists();
$contactList = $contactListsT->fetchById($contactListId);

if (!$contactList) {
    clAPIError("Contact list not found.");
}

$contactList->description = $description;
$contactList->save();

echo json_encode(array(
    'error' => false,
    'contactList' => $contactList->toArray(),
));
