<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.ContactLists.php');
require_once('_contactListAPIFuncs.php');

if (empty($_POST['name'])) {
    clAPIError("No list name provided.");
}

$listName = trim($_POST['name']);

if (empty($listName)) {
    clAPIError("Empty list name provided.");
}

$contactListsT = new ContactLists();
$existingList = $contactListsT->fetchByName($listName);

if ($existingList) {
    clAPIError("A list with this name already exists.");
}

$description = new Zend_Db_Expr('NULL');

if (!empty($_POST['description'])) {
    $desc = trim($_POST['description']);

    if ($desc) {
        $description = $desc;
    }
}

$ins = array(
    'name' => $listName,
    'created_at' => date('Y-m-d H:i:s'),
    'created_by_user_id' => $User->id,
    'description' => $description,
);

for ($i = 1; $i <= ContactLists::$NUM_KEYWORDS; $i++) {
    $ins['keyword_' . $i] = (!empty($_POST['keyword_' . $i]) ? $_POST['keyword_' . $i] : new Zend_Db_Expr('NULL'));
}

$contactListId = $contactListsT->insert($ins);

echo json_encode(array(
    'error' => false,
    'contact_list' => $contactListsT->fetchById($contactListId)->toArray(),
));
