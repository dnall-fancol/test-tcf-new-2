<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');
require_once('_contactListAPIFuncs.php');

$contactListsT = new ContactLists();

if (empty($_POST['ids']) || !is_array($_POST['ids'])) {
    clAPIError("No recipient ids provided.");
}

foreach ($_POST['ids'] as $keywordInfo) {
    $contactListId = (int)$keywordInfo['contactListId'];
    $keywordId = $keywordInfo['keywordId'];

    if ($contactListId && $keywordId) {
        $contactList = $contactListsT->fetchById($contactListId);

        if ($contactList) {
            $contactList[$keywordId] = new Zend_Db_Expr('NULL');
            $contactList->save();
        }
    }
}

echo json_encode(array(
    'error' => false,
));
