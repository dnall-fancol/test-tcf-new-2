<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');
require_once('_contactListAPIFuncs.php');

if (empty($_POST['contactListId'])) {
    clAPIError("No contact list id provided.");
}

if (empty($_POST['keyword'])) {
    clAPIError("No keyword provided.");
}

$contactListId = (int)$_POST['contactListId'];

if (!$contactListId) {
    clAPIError("Contact list id not formatted.");
}

$keyword = trim($_POST['keyword']);

if ($keyword === '') {
    clAPIError("Keyword not formatted.");
}

$contactListsT = new ContactLists();
$contactList = $contactListsT->fetchById($contactListId);

if (!$contactList) {
    clAPIError("Contact list not found.");
}

$numExistingKeywords = 0;

foreach ($contactList->keywords() as $existingKeyword) {
    $numExistingKeywords++;

    if (strtolower($existingKeyword) === strtolower($keyword)) {
        clAPIError("This keyword already exists for this contact list.");
    }
}

if ($numExistingKeywords >= ContactLists::$NUM_KEYWORDS) {
    clAPIError("Contact list already has the maximum number of keywords.");
}

for ($i = 1; $i <= ContactLists::$NUM_KEYWORDS; $i++) {
    if (empty($contactList["keyword_$i"])) {
        $contactList["keyword_$i"] = $keyword;
        $contactList->save();
        break;
    }
}

echo json_encode(array(
    'error' => false,
    'contactList' => $contactList->toArray(),
));
