<?php
require_once('../login/loginChecker.php');

require_once('../includes/class.CardPanels.php');
require_once('../includes/class.CardVariables.php');
require_once('../includes/class.DataRepositoryRowClass.php');

$cardPanelsClass = new CardPanels();
$cardVariablesClass = new CardVariables();
$dataRepositoryClass = new DataRepository();

//Autos, AUTOGRAPHS, Autographs, RELICS, Relics, AUTO RELICS, Auto Relics, AUTOGRAPH RELICS,
//Autograph Relics, AUTOGRAPHED RELICS, Autographed Relics

$res_cards = mysql_query("
    SELECT
        ca.id card_id,
        ca.topps_card_id,
        pr.id project_id,
        pr.code project_code,
        su.id subset_id,
        su.name subset_name,
        co.id component_id,
        co.name component_name
    FROM subject_lists sl
    INNER JOIN projects pr
        ON sl.project_id = pr.id
    INNER JOIN components co
        ON pr.id = co.project_id
    INNER JOIN subsets su
        ON co.id = su.component_id
    INNER JOIN cards ca
        ON su.id = ca.subset_id
    WHERE
        sl.inserted >= STR_TO_DATE('09/01/2011', '%m/%d/%Y')
        AND sl.inserted <= STR_TO_DATE('09/01/2012', '%m/%d/%Y') + INTERVAL 1 DAY
        AND LOWER(co.name) IN ('autos', 'autographs', 'relics', 'auto relics', 'autograph relics', 'autographed relics')
");

while($card_arr = mysql_fetch_assoc($res_cards))
{
    $card_panels = $cardPanelsClass->fetchByCardId($card_arr['card_id']);
    foreach($card_panels as $card_panel)
    {
        $card_variables = $cardVariablesClass->fetchByCardPanelId($card_panel->id);
        foreach($card_variables as $card_variable)
        {

        }
    }
}
