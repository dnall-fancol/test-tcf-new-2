<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Forms.php');

$formsT = new Forms();
$formSubsetsT = new FormSubsets();
$subsetsT = new Subsets();

$subsetRes = mysql_query("SELECT DISTINCT pr.id AS project_id, su.id AS subset_id, su.form_number
                                FROM subsets su
                                         inner join components co on su.component_id = co.id
                                         inner join projects pr on co.project_id = pr.id and pr.active = 1
                                WHERE (su.form_number IS NOT NULL AND su.form_number <> '')
                                  AND NOT EXISTS (select fs.id from form_subsets fs where fs.subset_id = su.id LIMIT 1)
                                ");

while ($subsetRow = mysql_fetch_assoc($subsetRes)) {
    $formNumbers = explode(',', trim($subsetRow['form_number']));

    foreach ($formNumbers as $formNumber) {
        $formNumber = (int)trim($formNumber);

        if (!$formNumber) {
            continue;
        }

        $form = $formsT->fetchByProjectIdAndName($subsetRow['project_id'], $formNumber);

        $formSubset = null;

        if ($form) {
            $formSubset = $form->getFormSubsetForSubsetId($subsetRow['subset_id']);
        } else {
            $form = $formsT->createForm($subsetRow['project_id'], $formNumber, 68);
        }

        if (!$formSubset) {
            $subset = $subsetsT->fetchById($subsetRow['subset_id']);

            if ($subset) {
                $formSubset = $formSubsetsT->createFormSubset($form->id, $subset, 68);
            }
        }
    }
}

