<?php
exit();
require_once("../login/loginChecker.php");
require_once("../includes/class.Projects.php");
require_once("../includes/class.Subsets.php");
require_once("../ProofReviewCenter/class.CardPanelSide.php");

$project_id = $_REQUEST['project_id'];
$subset_id = $_REQUEST['subset_id'];
$board = $_REQUEST['board'];
$panel_code = $_REQUEST['panel_code'];
$side = $_REQUEST['side'];

$side_disp = ($side == 'F') ? 'FR' : 'BK';

$projectsClass = new Projects();
$subsetsClass = new Subsets();

$project = $projectsClass->fetchById($project_id);

if(!empty($subset_id)) {
    $subset = $subsetsClass->fetchById($subset_id);
    $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group('subset', $subset_id, $panel_code, $side, $project_id, true);
    $group_name = $subset['name'];
} else {
    $subset = null;
    $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group('board', $board, $panel_code, $side, $project_id, true);
    $group_name = 'Board '.$board;
}

?>
<html>
    <head>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
        <style type="text/css">
            #saving_gif { display: none; width: 16px; }
            th, td { padding: 5px; }
        </style>
    </head>
    <body>
    <div>
        <?php
        echo "{$project['code']} :: {$group_name} :: {$panel_code} :: {$side} <br/>";
        ?>
        <a id="select_all" href="javascript:;">Select All</a> |
        <a id="select_none" href="javascript:;">Select None</a>
    </div>
    <table id="annotations_table">
        <thead>
            <tr>
                <th></th>
                <th>Card</th>
                <th>Anno</th>
            </tr>
        </thead>
        <tbody>
        <?php
        foreach($card_panel_sides as $cps) {
            if($cps->has_open_annotations) {
                foreach($cps->annotations as $anno) {
                    if($anno->status == 'open') {
                        echo "<tr>
                            <td><input checked='checked' id='annochk_{$anno->id}' class='annochk' type='checkbox'/></td>
                            <td>{$cps->topps_card_id}</td>
                            <td>{$anno->annotation}</td>
                          </tr>";
                    }
                }
            }
        }
        ?>
        </tbody>
    </table>

    <br/><br/>
    <button id="verify_selected_annotations">Verify Selected Annotations</button>
    <img src='../images/spinner.gif' id='saving_gif'/>
    </body>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#annotations_table').tablesorter({
                sortList: [[1,0], [2,0]]
            });
        });

        $('#select_all').click(function() {
            $('.annochk:visible').attr('checked', 'checked');
        });

        $('#select_none').click(function() {
            $('.annochk:visible').attr('checked', '');
        });

        $('#verify_selected_annotations').click(function() {
            var annotations = [];
            var button = $(this);
            button.hide();
            
            $('.annochk:checked:visible').each(function() {
                annotations.push($(this).attr('id').split('_').pop());
            });

            if(annotations.length == 0) {
                alert('Please select annotations');
                return;
            }

            annotations = JSON.stringify(annotations);
            $('#saving_gif').show();

            $.ajax({
                type: "POST",
                url: "../ProofReviewCenter/class.MiscProof.php",
                data: "verify_selected_annotations_admin="+annotations,
                dataType: "text",
                success: function(data) {
                    $('.annochk:checked:visible').parent().parent().fadeOut().remove();
                    $('#saving_gif').hide();
                    button.show();
                }
            });
        });
    </script>
</html>