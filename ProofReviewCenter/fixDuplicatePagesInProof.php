<?php

require_once '../includes/config.inc.php';
require_once('../includes/class.Projects.php');
require_once('../includes/class.ProofSets.php');

$proofSetsT = new ProofSets();
$proofSetId = 357926;
$proofSet = $proofSetsT->fetchById($proofSetId);

if (!$proofSet) {
    die('Proof not found.');
}

$originalPageNumbers = array();

echo "<br/>Begin";

foreach ($proofSet->getPages(false) as $page) {
    if (!array_key_exists($page->page_number, $originalPageNumbers)) {
        $originalPageNumbers[$page->page_number] = $page;
        continue;
    }

    $originalPage = $originalPageNumbers[$page->page_number];

    foreach ($page->getAnnotations() as $annotation) {
        $annotation->proof_set_page_id = $originalPage->id;
        $annotation->save();
    }

    echo "<br/>Deleting {$page->id}";
    $page->delete();
}

echo "<br/>Done";