<?php

require_once('../login/loginChecker.php');

$subsetId = null;
$columnName = null;

if (!empty($_REQUEST['subsetId'])) {
    $subsetId = (int)$_REQUEST['subsetId'];
}

if (!$subsetId) {
    echo "No subset ID provided";
    exit;
}

if (!empty($_REQUEST['columnName'])) {
    $columnName = preg_replace('/[^a-zA-Z0-9_]/', '', trim((string)$_REQUEST['columnName']));
}

if (empty($subsetId)) {
    echo "No subset ID provided";
    exit;
}

if (empty($columnName)) {
    echo "No column provided";
    exit;
}

$columnName = mysql_real_escape_string($columnName);

$q = "UPDATE osle_history
            INNER JOIN card_subjects ON card_subjects.id = osle_history.subject_id
            INNER JOIN card_panels ON card_panels.id = card_subjects.card_panel_id
            INNER JOIN cards ON cards.id = card_panels.card_id
            INNER JOIN subsets ON subsets.id = cards.subset_id
            INNER JOIN components ON components.id = subsets.component_id
            INNER JOIN projects ON projects.id = components.project_id
        SET sync_date = NOW(),
            note      = concat(note, ' | ', '{$User->username} override')
        WHERE osle_history.sync_date IS NULL
          AND subsets.id = '{$subsetId}'
          AND osle_history.column_name = '{$columnName}'";

$res = mysql_query($q);


