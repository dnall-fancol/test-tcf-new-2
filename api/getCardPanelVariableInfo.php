<?php

require_once '../includes/config.inc.php';
require_once '../includes/class.CardPanels.php';
require_once '../includes/class.CardVariables.php';

$card_panels_class = new CardPanels();
$card_variables_class = new CardVariables();

if(!isset($_REQUEST['card_panel_id']))
{
	echo json_encode(array('error' => 'No card panel id provided'));
	exit();
}

$card_panel_id = $_REQUEST['card_panel_id'];
$card_panel = $card_panels_class->fetchById($card_panel_id);

if(!$card_panel)
{
	echo json_encode(array('error' => 'Card panel not found'));
	exit();
}

if(isset($_REQUEST['side']))
	$side = $_REQUEST['side'];
else
	$side = null;

$variable_info = $card_variables_class->fetchNonSourcedAndSLSourcedByCardPanelId($card_panel, $side, true);
echo json_encode($variable_info);