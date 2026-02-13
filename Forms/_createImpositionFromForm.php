<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.Impositions.php');
require_once('FormGrid.php');
require_once('_formAPIFuncs.php');

if (empty($_POST['formId'])) {
    formAPIError("No form id provided.");
}

$formId = (int)$_POST['formId'];

if (!$formId) {
    formAPIError("Form id not formatted.");
}

$formsT = new Forms();
$cardPanelsT = new CardPanels();
$formCardsT = new FormCards();
$form = $formsT->fetchById($formId);

if (!$form) {
    formAPIError("Form not found.");
}

$impositionsIndexedBySide = $form->getImpositionsIndexedBySide();

function fetchExistingImpoTemplate($numSlots, $cardsWide, $sides = 1, $createIfNotExists = true)
{
    $res = mysql_query("select * from impotemplate where numslots={$numSlots} and cardswide={$cardsWide} and sides={$sides} order by id desc limit 1");
    $row = mysql_fetch_assoc($res);

    if (!$row && $createIfNotExists) {
        mysql_query("insert into impotemplate set name='{$numSlots}x{$cardsWide}-UP', numslots={$numSlots},cardswide={$cardsWide}, sides={$sides}");

        if (!mysql_error()) {
            $res = mysql_query("select * from impotemplate where id=" . mysql_insert_id());
            $row = mysql_fetch_assoc($res);
        }
    }

    return $row;
}

try {
    foreach ($impositionsIndexedBySide as $impoSide => &$imposition) {
        $impoTemplate = fetchExistingImpoTemplate($form->num_slots_total, $form->num_slots_wide);

        if (!$impoTemplate) {
            throw new Exception("Impo template not found.");
        }

        if ($imposition) {
            mysql_query("update imposition
                        set name = '" . $form->sanitizeNameForImpoSave($impoSide) . "',
                        numslots={$form->num_slots_total},
                        description='" . $form->getExternalModuleKeyWithSide($impoSide) . "',
                        project_id={$form->project_id},
                        modifiedby='{$User->username}',
                        moddate='" . date('n/j/Y g:i:s A') . "',
                        trapped=0,
                        revision=imposition.revision + 1,
                        impotemplate_id={$impoTemplate['id']}
                        where id={$imposition['id']}");
        } else {
            mysql_query("insert into imposition
                        set name = '" . $form->sanitizeNameForImpoSave($impoSide) . "',
                        numslots={$form->num_slots_total},
                        description='" . $form->getExternalModuleKeyWithSide($impoSide) . "',
                        project_id={$form->project_id},
                        modifiedby='{$User->username}',
                        moddate='" . date('n/j/Y g:i:s A') . "',
                        trapped=0,
                        revision=1,
                        impotemplate_id={$impoTemplate['id']}");

            if (mysql_error()) {
                throw new Exception(mysql_error());
            }

            $imposition = $form->getImpositionForFormSide($impoSide);
        }

        if (!$imposition) {
            throw new Exception("Unable to generate new imposition: {$form->id} {$impoSide}");
        }

        mysql_query("delete from imposlots where imposition_id = {$imposition['id']}");

        $formCards = $form->getFormCardsForSide($impoSide);

        foreach ($formCards as $formCard) {
            mysql_query("insert into imposlots
                set imposition_id = {$imposition['id']},
                    number={$formCard->position},
                    rdmname={$formCard->card_panel_id},
                    card_panel_id={$formCard->card_panel_id}");
        }
    }

    echo json_encode(array(
        'error' => false,
    ));
} catch (Exception $e) {
    error_log($e);
    formAPIError("Error pushing to imposition: " . $e->getMessage());
}
