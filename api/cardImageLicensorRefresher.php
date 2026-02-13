<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.CardImageLicensorRefresher.php');

if($_REQUEST['display_by'] == 'imposition') {
    CardImageLicensorRefresher::refreshAllInImpositionSide($_REQUEST['imposition_id'], $_REQUEST['side']);
} else if($_REQUEST['display_by'] == 'subset') {
    CardImageLicensorRefresher::refreshAllInSubsetPanelSide(
        $_REQUEST['subset_id'], $_REQUEST['panel_code'], $_REQUEST['side']);
} else if($_REQUEST['display_by'] == 'board') {
    CardImageLicensorRefresher::refreshAllInBoardPanelSide(
        $_REQUEST['project_id'], $_REQUEST['board_number'], $_REQUEST['panel_code'], $_REQUEST['side']);
}
