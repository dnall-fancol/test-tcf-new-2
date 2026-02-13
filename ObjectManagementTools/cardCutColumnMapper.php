<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.Subsets.php');

$projectsT = new Projects();
$subsetsT = new Subsets();

if (!isset($_GET['project_id'])) die('project_id not provided');
$project = $projectsT->fetchById($_GET['project_id']);
if (!$project) die('project_id not found');
$components = $project->getComponents('name');
$subsets = $project->getSubsets('name');

$possible_maps = array('');
for ($ivar = 1; $ivar < 26; $ivar++) {
    $possible_maps[] = 'rex_var_' . $ivar;
}
if (isset($_POST['subset'])) {
    foreach ($_POST['subset'] as $sub_info) {
        if ($subset_ = $subsetsT->fetchById($sub_info['subset_id'])) {
            if($subset_->card_cut_column != $sub_info['possible_map_sel']) {
                $subset_->card_cut_column = $sub_info['possible_map_sel'];
                $subset_->save();
            }
        }
    }

    header("Location: cardCutColumnMapper.php?project_id=" . $project->id);
    exit();
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>TCF :: Card Cut Column Mapper</title>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            #mapper_table {
                width: auto;
                margin-top: 10px;
            }

            h5 {
                margin-top: 0;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h5><?php echo $project->code; ?></h5>
            </div>
            <div>
                <select id="chk_by_component">
                    <?php
                    echo '<option value="">Component Selector</option>';
                    foreach ($components as $component) {
                        echo '<option value="' . $component->id . '">' . $component->name . '</option>';
                    }
                    ?>
                </select>
                <select id="update_checked">
                    <?php
                    echo '<option value="">Update Selected</option>';
                    foreach ($possible_maps as $possible_map) {
                        echo '<option value="' . $possible_map . '">' . $possible_map . '</option>';
                    }
                    ?>
                </select>
                <button id="check_all">Check all</button>
                <button id="uncheck_all">Uncheck all</button>
            </div>
            <div>
                <form action="" method="post">
                    <table id="mapper_table">
                        <thead>
                        <tr>
                            <th></th>
                            <th>Subset</th>
                            <th>Column Map</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $subi = 0;
                        foreach ($subsets as $subset) {
                            echo '<tr class="subset_row" id="subr_' . $subset->id . '" data-componentid="' . $subset->component_id . '">';

                            echo '<td><input class="subset_chk" type="checkbox" /></td>';

                            echo '<td>' . $subset->name . '</td>';

                            echo '<td><select name="subset[' . $subi . '][possible_map_sel]" class="possible_map_sel">';
                            foreach ($possible_maps as $possible_map) {
                                $sel = ($possible_map == $subset->card_cut_column) ? 'selected="selected"' : '';
                                echo '<option ' . $sel . ' value="' . $possible_map . '">' . $possible_map . '</option>';
                            }
                            echo '</select></td>';

                            echo '<input type="hidden" name="subset[' . $subi . '][subset_id]" value="' . $subset->id . '"/>';

                            echo '</tr>';
                            $subi++;
                        }
                        ?>
                        </tbody>
                    </table>
                    <input type="submit" value="Submit"/>
                </form>
            </div>
        </div>
    </div>
    <script type="text/javascript" src="../script/jquery-2.0.3.min.js"></script>
    <script type="text/javascript">
        $('button#check_all').click(function (e) {
            e.preventDefault();
            $('.subset_chk').prop('checked', true);
            return false;
        });

        $('button#uncheck_all').click(function (e) {
            e.preventDefault();
            uncheck_all();
            return false;
        });

        function uncheck_all() {
            $('.subset_chk').prop('checked', false);
        }

        $('select#chk_by_component').change(function () {
            var that = $(this);
            var component_id = that.val();
            uncheck_all();
            if (component_id) {
                $('tr[data-componentid="' + component_id + '"] .subset_chk').prop('checked', true);
            }
            that.val('');
        });

        $('select#update_checked').change(function () {
            var that = $(this);
            var possible_map = that.val();
            $('.subset_chk:checked').each(function () {
                $(this).closest('tr').find('.possible_map_sel').val(possible_map);
            });
            uncheck_all();
            that.val('');
        });
    </script>
<?php include('../includes/footer.php'); ?>