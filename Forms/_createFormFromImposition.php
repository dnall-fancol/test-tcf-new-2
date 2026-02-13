<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.Forms.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.Impositions.php');

$impositionId = 13461;
$impositions = Imposition::get_by_id($impositionId);

if (!count($impositions)) {
    die('No imposition found.');
}

$imposition = $impositions[0];

$formsT = new Forms();
$cardPanelsT = new CardPanels();
$formCardsT = new FormCards();

$newFormId = $formsT->insert(array(
    'project_id' => $imposition->project_id,
    'name' => '99' . $imposition->imposition_id,
    'created_at' => date('Y-m-d H:i:s'),
    'created_by_user_id' => $_SESSION['Login']['UserID'],
    'num_slots_total' => $imposition->numslots,
    'num_slots_wide' => (!empty($imposition->cardswide)) ? $imposition->cardswide : 10,
));

$impoSlots = ImpositionSlot::get_by_imposition_id($imposition->imposition_id, 'F');
$position = 1;

foreach ($impoSlots as $impoSlot) {
    if ($impoSlot->card_panel_id) {
        $cardPanel = $cardPanelsT->fetchById($impoSlot->card_panel_id);

        if ($cardPanel) {
            $formCard = $formCardsT->assignCPSToFormCard(
                $newFormId,
                $position,
                $cardPanel,
                'F',
                $_SESSION['Login']['UserID']
            );

            $position += 1;
        }
    }
}
