<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.PCRRequests.php');

$contactsT = new PCRDistributionContacts();

if (empty($_POST['contactIds']) || !is_array($_POST['contactIds'])) {
    throw new Exception("No contact ids provided.");
}

foreach ($_POST['contactIds'] as $contactId) {
    $contactId = (int)$contactId;

    if ($contactId) {
        $contact = $contactsT->fetchById($contactId);

        if ($contact) {
            $contact->delete();
        }
    }
}
