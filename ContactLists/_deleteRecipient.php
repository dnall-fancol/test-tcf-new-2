<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');
require_once('_contactListAPIFuncs.php');

$recipientsT = new ContactListRecipients();

if (empty($_POST['ids']) || !is_array($_POST['ids'])) {
    clAPIError("No recipient ids provided.");
}

foreach ($_POST['ids'] as $recipientId) {
    $recipientId = (int)$recipientId;

    if ($recipientId) {
        $recipient = $recipientsT->fetchById($recipientId);

        if ($recipient) {
            $recipient->delete();
        }
    }
}

echo json_encode(array(
    'error' => false,
));
