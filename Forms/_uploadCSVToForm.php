<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('FormGrid.php');
require_once('_formAPIFuncs.php');

if (empty($_GET['formId'])) {
    formAPIError("No form id provided.");
}

$formId = (int)$_GET['formId'];

if (!$formId) {
    formAPIError("Form id not formatted.");
}

$formsT = new Forms();
$form = $formsT->fetchById($formId);

if (!$form) {
    formAPIError("Form not found.");
}

if (empty($_FILES['csv_file'])) {
    formAPIError("No csv file provided.");
}

$tmpName = $_FILES['csv_file']['tmp_name'];
$csvAsArray = array_map('str_getcsv', file($tmpName));

if (!$csvAsArray || empty($csvAsArray)) {
    formAPIError("CSV file not formatted.");
}

unset($csvAsArray[0]);

$formProject = $form->getProject();
$formNumRows = intval($form->num_slots_total / $form->num_slots_wide);
$csvNumRows = count($csvAsArray);

if ($csvNumRows !== $formNumRows) {
    throw new Exception("CSV file should have {$formNumRows} rows. It contains {$csvNumRows}.");
}

$formCardsT = new FormCards();
$validRotations = FormCards::getValidRotationValues();
$newGrid = array();
$csvSlotPosition = 0;
$rowNum = 1;

foreach ($csvAsArray as $csvRow) {
    $rowNum++;
    $csvRowNumCols = count($csvRow);

    if ($csvRowNumCols !== (int)$form->num_slots_wide) {
        throw new Exception("CSV file at row {$rowNum} should have {$form->num_slots_wide} columns. It contains {$csvRowNumCols}.");
    }

    foreach ($csvRow as $csvSlot) {
        $csvSlotPosition++;

        if (strpos($csvSlot, ':') === false
            || strlen($csvSlot) < 20) {
            $newGrid[$csvSlotPosition] = null;
        } else {
            $splitColon = explode(":", $csvSlot);
            $csvSlotRotation = array_pop($splitColon);;
            $csvSlotFileName = $splitColon[0];
            $csvSlotCPS = str_replace(".pdf", "", $csvSlotFileName);
            $csvSlotCPSSplit = explode("_", $csvSlotCPS);

            $csvSlotProjectCode = $csvSlotCPSSplit[0];
            $csvSlotToppsCardId = substr($csvSlotCPSSplit[1], 0, 4);
            $csvSlotSide = $csvSlotCPSSplit[2][0];

            if ($csvSlotProjectCode !== $formProject->code) {
                throw new Exception("CSV file project code {$csvSlotProjectCode} does not match form project code {$formProject->code}.");
            }

            if (!in_array($csvSlotRotation, $validRotations, true)) {
                throw new Exception("CSV file rotation {$csvSlotRotation} is not valid. Should be in " . implode(", ", $validRotations) . ".");
            }

            if (strlen($csvSlotCPSSplit[1]) === 5) {
                $csvSlotPanelCode = substr($csvSlotCPSSplit[1], 4, 1);
            } else {
                $csvSlotPanelCode = 'A';
            }

            $resCardPanel = mysql_query("select cap.id as card_panel_id
                                    from projects pr
                                    inner join components co on pr.id = co.project_id
                                    inner join subsets su on co.id = su.component_id
                                    inner join cards ca on su.id = ca.subset_id
                                    inner join card_panels cap on ca.id = cap.card_id
                                    inner join subset_panels sup on cap.subset_panel_id = sup.id
                                    where
                                        pr.code = '{$csvSlotProjectCode}'
                                        and ca.topps_card_id = '{$csvSlotToppsCardId}'
                                        and sup.panel_code = '{$csvSlotPanelCode}'");

            $rowCardPanel = mysql_fetch_assoc($resCardPanel);

            if ($rowCardPanel) {
                $newGrid[$csvSlotPosition] = array(
                    'card_panel_id' => $rowCardPanel['card_panel_id'],
                    'card_panel_side' => $csvSlotSide,
                    'rotation' => $csvSlotRotation,
                );
            } else {
                throw new Exception("Card panel {$csvSlotProjectCode} {$csvSlotToppsCardId} {$csvSlotPanelCode} not found in CF.");
            }
        }
    }
}

foreach ($newGrid as $newGridSlotPosition => $newGridSlotInfo) {
    $existingFormCard = $formCardsT->fetchByFormIdAndPosition($form->id, $newGridSlotPosition);

    if ($existingFormCard && !$existingFormCard->card_panel_id && $newGridSlotInfo) {
        $existingFormCard->delete();
        $existingFormCard = null;
    }

    if (!$existingFormCard && $newGridSlotInfo) {
        $formCardsT->insert(array(
            'form_id' => $form->id,
            'created_at' => date('Y-m-d H:i:s'),
            'created_by_user_id' => $User->id,
            'card_panel_id' => $newGridSlotInfo['card_panel_id'],
            'card_panel_side' => $newGridSlotInfo['card_panel_side'],
            'assigned_by_user_id' => $User->id,
            'assigned_at' => date('Y-m-d H:i:s'),
            'rotation' => $newGridSlotInfo['rotation'],
            'position' => $newGridSlotPosition,
        ));
    }
}

header("Location: manageGrid.php?formId={$form->id}");
exit();
