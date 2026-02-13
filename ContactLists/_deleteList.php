<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');
require_once('_contactListAPIFuncs.php');

$contactListsT = new ContactLists();

if (empty($_POST['ids']) || !is_array($_POST['ids'])) {
    clAPIError("No contact list ids provided.");
}

$adapter = $contactListsT->getAdapter();
$adapter->beginTransaction();

try {
    foreach ($_POST['ids'] as $contactListId) {
        $contactListId = (int)$contactListId;

        if ($contactListId) {
            $contactList = $contactListsT->fetchById($contactListId);

            if ($contactList) {
                if (count($contactList->recipients())) {
                    throw new Exception("Cannot delete contact list ({$contactList->name}) with recipients still attached.");
                }

                $contactList->delete();
            }
        }
    }

    $adapter->commit();
} catch (Exception $e) {
    $adapter->rollback();
    error_log($e);
    clAPIError($e->getMessage());
}

echo json_encode(array(
    'error' => false,
));
