<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');
require_once('_contactListAPIFuncs.php');

if (empty($_POST['contactListId'])) {
    clAPIError("No contact list id provided.");
}

if (!isset($_POST['includeGlobals'])
    || !isset($_POST['includeEDRTeam'])
    || !isset($_POST['includeEditorialTeam'])) {
    clAPIError("No include globals provided.");
}

$contactListId = (int)$_POST['contactListId'];

if (!$contactListId) {
    clAPIError("Contact list id not formatted.");
}

$includeGlobals = ((int)$_POST['includeGlobals']) ? 1 : 0;
$includeEDRTeam = ((int)$_POST['includeEDRTeam']) ? 1 : 0;
$includeEditorialTeam = ((int)$_POST['includeEditorialTeam']) ? 1 : 0;

$contactListsT = new ContactLists();
$contactList = $contactListsT->fetchById($contactListId);

if (!$contactList) {
    clAPIError("Contact list not found.");
}

$contactList->include_globals = $includeGlobals;
$contactList->include_edr_team = $includeEDRTeam;
$contactList->include_editorial_team = $includeEditorialTeam;
$contactList->save();

echo json_encode(array(
    'error' => false,
    'contactList' => $contactList->toArray(),
));
