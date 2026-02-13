<?php

require_once('../includes/config.inc.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

$card_panels_sides = CardPanelSide::get_all_card_panel_sides_group('subset', 611,
    'A', 'F', null, true, true, true);

foreach ($card_panels_sides as $cps) {
    echo "{$cps->topps_card_id}_{$cps->card_panel_code}_{$cps->card_panel_side}<br/>";
}

$card_panels_sides = CardPanelSide::get_all_card_panel_sides_group('subset', 611,
    'A', 'F', null, true, true, true);

foreach ($card_panels_sides as $cps) {
    echo "{$cps->topps_card_id}_{$cps->card_panel_code}_{$cps->card_panel_side}<br/>";
}

$card_panels_sides = CardPanelSide::get_all_card_panel_sides_group('subset', 611,
    'A', 'F', null, true, true, true);

foreach ($card_panels_sides as $cps) {
    echo "{$cps->topps_card_id}_{$cps->card_panel_code}_{$cps->card_panel_side}<br/>";
}
