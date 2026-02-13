<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Forms.php');

$formsT = new Forms();
$formSubsetsT = new FormSubsets();
$subsetsT = new Subsets();

$subsetRes = mysql_query("SELECT su.id AS subset_id, trim(cs.form) as form_num, pr.id as project_id
                                FROM subsets su
                                         INNER JOIN components co ON su.component_id = co.id
                                         INNER JOIN projects pr ON co.project_id = pr.id AND pr.active = 0
                                         INNER JOIN cards ca ON su.id = ca.subset_id AND ca.active = 1
                                         INNER JOIN card_panels cp ON ca.id = cp.card_id
                                         INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id AND cs.form != ''
                                WHERE su.form_number IS NULL
                                GROUP BY su.id, trim(cs.form)
                                ");

$fp = fopen("../RequestReports/misc-files/backfillsubsetform.csv", "w");

while ($subsetRow = mysql_fetch_assoc($subsetRes)) {
    $csFormNum = (int)filter_var($subsetRow['form_num'], FILTER_SANITIZE_NUMBER_INT);

    if ($csFormNum) {
        $form = $formsT->fetchByProjectIdAndName($subsetRow['project_id'], $csFormNum);
        $formSubset = null;

        if ($form) {
            $formSubset = $form->getFormSubsetForSubsetId($subsetRow['subset_id']);
        } else {
            $form = $formsT->createForm($subsetRow['project_id'], $csFormNum, 68);
        }

        if (!$formSubset) {
            $subset = $subsetsT->fetchById($subsetRow['subset_id']);
            $formSubset = $formSubsetsT->createFormSubset($form->id, $subset, 68);
        }
    } else {
        fputcsv($fp, array(
            $subsetRow['subset_id'],
            $subsetRow['form_num'],
        ));
    }
}

fclose($fp);
