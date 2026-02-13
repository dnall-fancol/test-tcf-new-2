<?php

require_once('../login/loginChecker.php');
require_once('../includes/class.CardPanels.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Projects.php');
require_once('../ProofReviewCenter/class.MiscProof.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

$details = json_decode($_REQUEST['images'], true);

function display($image) {
    echo "<img class='item' src='{$image}' title=''/>";
}

$focus_index = null;

if(isset($details['focused_param']) && !empty($details['focused_param'])) {
    $focus_a = explode("_", $details['focused_param']);
    $side_ = ($focus_a[2] == 'FR') ? 'F' : 'B';
    $focus_to = array('card_id'=>$focus_a[0], 'panel_code'=>$focus_a[1], 'side'=>$side_);
} else {
    $focus_to = null;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Cover Flow</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <script language="JavaScript" type="text/javascript" src="../script/contentflow/contentflow.js" load="fancyScrollbar"></script>
        <style type="text/css">

        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5>Cover Flow</h5>
        <div id="myFantasticFlow" class="ContentFlow">
            <div class="loadIndicator"><div class="indicator"></div></div>
            <div class="flow">
            <?php
            if($details['with_images_in_array']) {
                foreach($details['images'] as $image) {
                    display($image);
                }
            } else {
                $cardPanelsTable = new CardPanels();
                $subsetsTable = new Subsets();
                $projectsTable = new Projects();

                if(!empty($details['side']))
                    $sides = array($details['side']);
                else
                    $sides = array('F', 'B');

                if(empty($details['specific_idents'])) {
                    $specific_idents = array();
                    if($details['showBy'] == 'Subset')
                        $idents_ = $subsetsTable->fetchByProject($details['project_id']);
                    else
                        $idents_ = $projectsTable->fetchBoards($details['project_id']);

                    foreach($idents_ as $ident_)
                        $specific_idents[] = $ident_['id'];
                } else {
                    $specific_idents = explode(",", $details['specific_idents']);
                }

                $cp_index = 0;

                foreach($specific_idents as $ident) {
                    if(empty($ident))
                        continue;

                    if($details['showBy'] == 'Subset') {
                        $card_panels = $cardPanelsTable->fetchBySubset($ident, true, true);
                    } else {
                        $card_panels = $cardPanelsTable->fetchByBoard($details['project_id'], $ident, true, true);
                    }

                    while($card_panel = mysql_fetch_assoc($card_panels)) {
                        foreach($sides as $side) {
                            $image_http = MiscProof::get_licensor_image_http($details['project_code'], $card_panel['topps_card_id'],
                                $card_panel['panel_code'], $side, null, $card_panel['subset_panel_id'], true);

                            $cps = CardPanelSide::get_card_panel_side($card_panel['id'], $side);

                            if($cps->status != 'NP') {
                                if($focus_to
                                    && $focus_index === null
                                    && $cps->card_id == $focus_to['card_id']
                                    && $cps->card_panel_code == $focus_to['panel_code']
                                    && $cps->card_panel_side == $focus_to['side']) {
                                    $focus_index = $cp_index;
                                }

                                $cp_index++;

                                display($image_http);
                            }
                        }
                    }
                }
            }
            ?>
            </div>
            <div class="globalCaption"></div>
            <div class="scrollbar"><div class="slider"><div class="position"></div></div></div>
        </div>
    </div>
</div>
<script src="../script/grid_view.js"></script>
<script type="text/javascript">
    $(document).ready(function() {
        var options = {
            reflectionHeight: 0,
            circularFlow: true<?php if($focus_index !== null) echo ", startItem: {$focus_index}"; ?>
        };
        var myNewFlow = new ContentFlow('myFantasticFlow', options);
    });
</script>
<?php include('../includes/footer.php'); ?>