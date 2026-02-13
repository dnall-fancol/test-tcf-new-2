<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('_formAPIFuncs.php');

$formSubsetsT = new FormSubsets();
$subsetsT = new Subsets();

if (empty($_POST['ids']) || !is_array($_POST['ids'])) {
    clAPIError("No form subset ids provided.");
}

foreach ($_POST['ids'] as $formSubsetId) {
    $formSubsetId = (int)$formSubsetId;

    if ($formSubsetId) {
        $formSubset = $formSubsetsT->fetchById($formSubsetId);

        if ($formSubset) {
            $subsetId = $formSubset->subset_id;
            $formSubset->delete();
            $subset = $subsetsT->fetchById($subsetId);

            if ($subset) {
                $subset->updateFormNumber();
            }
        }
    }
}

echo json_encode(array(
    'error' => false,
));
