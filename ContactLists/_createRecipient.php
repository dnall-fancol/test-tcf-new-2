<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');
require_once('_contactListAPIFuncs.php');

if (empty($_POST['contactListId'])) {
    clAPIError("No contact list id provided.");
}

if (empty($_POST['contactable'])) {
    clAPIError("No contact email or project user identifier provided.");
}

$contactListId = (int)$_POST['contactListId'];

if (!$contactListId) {
    clAPIError("Contact list id not formatted.");
}

$contactable = trim($_POST['contactable']);

if ($contactable === '') {
    clAPIError("Contact email or project user identifier not formatted.");
}

$contactListsT = new ContactLists();
$contactList = $contactListsT->fetchById($contactListId);

if (!$contactList) {
    clAPIError("Contact list not found.");
}

$recipientsT = new ContactListRecipients();
$validateContactRes = $recipientsT->contactableError($contactable, $contactList);

if ($validateContactRes !== false) {
    clAPIError($validateContactRes);
} else {
    if ($contactList->recipientExists($contactable)) {
        clAPIError("This recipient already exists for this contact list.");
    }

    $recipientId = $recipientsT->insert(array(
        'contact_list_id' => $contactList->id,
        'contactable' => $contactable,
        'created_at' => date('Y-m-d H:i:s'),
        'created_by_user_id' => $User->id,
    ));

    $recipient = $recipientsT->fetchById($recipientId);

    echo json_encode(array(
        'error' => false,
        'recipient' => $recipient->toArray(),
    ));
}
