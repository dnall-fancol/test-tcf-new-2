<?php

ini_set("max_execution_time", "60");
set_time_limit(60);

require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('../includes/class.Cards.php');
require_once('../ProofReviewCenter/class.CardPanelSide.php');

$projectsTable = new Projects();
$componentsTable = new Components();
$subsetsTable = new Subsets();
$cardsTable = new Cards();
$load_images = false;
$load_subset = false;
$components = array();
$subsets = array();
$preload_component = false;
$link_id_root = 0;
$link_id_disp = '';

if (isset($_GET['subset_id']) && is_numeric($_GET['subset_id'])) {
    $subset_id = $_GET['subset_id'];
    $subset = $subsetsTable->fetchById($subset_id);
    $component = $componentsTable->fetchById($subset['component_id']);
    $project = $projectsTable->fetchById($component['project_id']);
    $components = $componentsTable->fetchByProject($project['id']);
    $subsets = $subsetsTable->fetchByComponent($component);
    $load_images = true;
    $load_subset = true;
    $link_id_root = $subset_id;
    $link_id_disp = 'subset_id';
}

$projects = $projectsTable->fetchActive('code ASC');
$evaluated_panels_status = array();

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>TCF :: Subset Image View</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <link rel="stylesheet" type="text/css" href="../css/styles.css"/>
    <script type="text/javascript" src="../ProofReviewCenter/js/jquery.tablesorter.min.js"></script>
    <style type="text/css">
        .green_color_text {
            background-color: #e2fbdb !important;
        }

        .show_annotations_on_click:hover {
            cursor: pointer;
        }

        .anno_details_pu {
            display: block;
            margin-bottom: 10px !important;
        }

        h5 {
            padding-top: 0px;
            padding-bottom: 0px;
        }

        #info_wrap {
            margin-left: 25px;
        }

        html, body {
            background: white none;
            table-layout: auto;
        }

        #printable_ th {
            font-size: 10px;
            padding-top: 4px;
            padding-bottom: 4px;
        }

        #printable_ .inner_header_row {
            font-size: 10px;
            padding-top: 4px;
            padding-bottom: 4px;
            font-weight: 600;
            background-color: # #EFEFEF;
        }

        .b_cps {
            display: inline;
            margin-left: 20px;
        }

        h2 {
            font-size: 12px;
            margin-top: 5px;
            margin-bottom: 5px;
        }

        #printable_ {
            border-collapse: collapse !important;
        }

        #printable_ td {
            padding: 1px 5px;
        }

        .red {
            font-weight: 900;
            color: red;
        }
    </style>
</head>
<body>
<h5>
    Pickup View - Rex
    <span id="info_wrap"><?php echo "{$project['code']} :: {$subset['name']}"; ?></span>
</h5>
<?php if ($load_images) { ?>
    <table id="printable_">
        <thead>
        <th>Card</th>
        <th>Source Subset/Board</th>
        <th>Source Card Back</th>
        <th>Source CPS status</th>
        </thead>
        <tbody>
        <?php
        function display_row($tcid, $source_subset, $source_tcid, $source_status, $active = '')
        {
            $status_class = '';

            if ($source_status == 'Approved')
                $status_class .= ' green_color_text';

            if (!empty($active))
                $active = "<span class='red'>Inactive</span>";

            echo "<tr>
                  <td><b>{$tcid}</b></td>
                  <td>{$source_subset}</td>
                  <td>{$source_tcid}</td>
                  <td class='{$status_class}'>{$source_status} {$active}</td>
              </tr>";
        }

        $subset_panels = $subset->getPanels();

        foreach ($subset_panels as $subset_panel) {
            $card_panel_sides = CardPanelSide::get_all_card_panel_sides_group('subset', $subset->id, $subset_panel->panel_code, 'B', $project->id, true);
            foreach ($card_panel_sides as $cps) {
                $pu_card_backs = $cps->check_pickup('B', 'card');

                if (count($pu_card_backs)) {
                    $active = ($pu_card_backs[0]->card_active) ? '' : 'Inactive';

                    if ($pu_card_backs[0]->board) {
                        $group = "Board {$pu_card_backs[0]->board} - {$pu_card_backs[0]->subset_name}";
                    } else {
                        $group = $pu_card_backs[0]->subset_name;
                    }

                    display_row("{$cps->topps_card_id}-{$cps->card_panel_code}-BK", $group, "{$pu_card_backs[0]->topps_card_id}-{$pu_card_backs[0]->card_panel_code}", $pu_card_backs[0]->status_str, $active);
                } else {
                    $pu_image_backs = $cps->check_pickup('B', 'image');
                    if (count($pu_image_backs)) {
                        foreach ($pu_image_backs as $index => $source_image_back) {
                            $i = $index + 1;
                            $active = ($source_image_back->card_active) ? '' : 'Inactive';

                            if ($source_image_back->board) {
                                $group = "Board {$source_image_back->board} - {$source_image_back->subset_name}";
                            } else {
                                $group = $source_image_back->subset_name;
                            }

                            display_row("{$cps->topps_card_id}-{$cps->card_panel_code}-BK Image {$i}", $group, "{$source_image_back->topps_card_id}-{$source_image_back->card_panel_code}", $source_image_back->status_str, $active);
                        }
                    } else {
                        display_row("{$cps->topps_card_id}-{$cps->card_panel_code}-BK", '', '', '', '');
                    }
                }
            }
        }
        ?>
        </tbody>
    </table>
<?php } ?>
<script type="text/javascript">
    $(document).ready(function () {
        $('#printable_').tablesorter();
    });
</script>
</body>
</html>