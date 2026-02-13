<?php

/*

        this file is a special request from brad to meet the following requirements 8/3/11

        This shows very nicely what is on form 1.
        http://toppscardfactory.rex3.com/Dashboard/DashImpositionDetails.php?imposition_id=632&side=F

        Now Brad wants to know if he can have a list of all card IDÕs
        That are.

        1.       Vertical

        2.       Approved both sides

        3.       In Board 1, 2, or 3.

        4.       Not assigned to imposition Form 1.

*/

require_once('../includes/config.inc.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

$project_code = $_GET['project_code'];
$panel_code = $_GET['panel_code'];

$res = mysql_query("SELECT
                        cp.id AS card_panel_id,
                        cp.orientation,
                        ca.topps_card_id
                    FROM projects pr
                    INNER JOIN components co ON pr.id = co.project_id
                    INNER JOIN subsets su ON co.id = su.component_id
                    INNER JOIN cards ca ON su.id = ca.subset_id
                    INNER JOIN card_panels cp ON ca.id = cp.card_id
                    INNER JOIN subset_panels sp ON cp.subset_panel_id = sp.id
                    WHERE
                        pr.code='{$project_code}'
                        AND sp.panel_code='{$panel_code}'
                        AND (cp.board=1 OR cp.board=2 OR cp.board=3)");

while($row = mysql_fetch_assoc($res)) {

    if($row['orientation'] != 'V') { continue; } // override per brad no longer care about orientation

    $cps_f = CardPanelSide::get_card_panel_side($row['card_panel_id'], 'F');
    $cps_f->get_all_cps_proof_pages_and_sets();
    $cps_b = CardPanelSide::get_card_panel_side($row['card_panel_id'], 'B');
    $cps_b->get_all_cps_proof_pages_and_sets();

    if($cps_f->status != 'A' || $cps_b->status != 'A') { continue; }

    if($cps_f->shown_on_imposition() || $cps_b->shown_on_imposition()) { continue; }

    echo "{$row['topps_card_id']} <br/>";
}

?>