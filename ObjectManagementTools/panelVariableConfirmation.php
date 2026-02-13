<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.SubsetPanels.php');

$subsetPanelsClass = new SubsetPanels();

if(isset($_POST)) {
    if(isset($_POST['confirm_subset_panel_variables'])) {
        require_once('Save.php');
        SaveEdit::confirm_subset_panel_variables(json_decode($_POST['confirm_subset_panel_variables'], true), $_POST['userIdConfirming']);
        exit();
    } else if(isset($_POST['unhideSubsetPanel'])) {
        $subsetPanelHide = $subsetPanelsClass->fetchById($_POST['unhideSubsetPanel']);
        $subsetPanelHide->hide_from_variable_confirmation = 0;
        $subsetPanelHide->save();
        exit();
    } else if(isset($_POST['hideSubsetPanel'])) {
        $subsetPanelHide = $subsetPanelsClass->fetchById($_POST['hideSubsetPanel']);
        $subsetPanelHide->hide_from_variable_confirmation = 1;
        $subsetPanelHide->save();
        exit();
    }
}

$projectId = null;
$showHidden = null;

if(!empty($_GET['projectId'])) {
    $projectId = $_GET['projectId'];
}

if(!empty($_GET['showHidden'])) {
    $showHidden = $_GET['showHidden'];
}

$subsetPanelsNotConfirmed = $subsetPanelsClass->fetchByNotConfirmed();
$projectsInList = array();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>TCF :: Variable Confirmation</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.pack.js"></script>
    <script type="text/javascript" src="../ProofReviewCenter/js/fancybox/jquery.easing-1.3.pack.js"></script>
    <style type="text/css">
        #contatiner, #footer, #nav { width: 1200px !important; }
        #main_content, #content { width: 96.7% !important; }
        table tbody tr td { font-size: 11px; padding-top: 3px; padding-bottom: 3px; }
        table thead tr th { font-size: 10px; }
        table tbody tr td a { color: #067EBD; }
        table tbody tr td a:hover { text-decoration: none; }
        a.confirm_front, a.confirm_back { margin-right: 7px; }
        img.show_lightbox_dm_images:hover { cursor: pointer; }
    </style>
    <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
</head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <select style="margin-right: 20px;" id="projectsFilter"></select>
        Show hidden <input type="checkbox" id='show_hidden' <?php if($showHidden) echo "checked='checked'"; ?> />

        <table style="margin-top: 15px;" class="tableWithFloatingHeader">
            <thead>
                <tr>
                    <th>Project</th>
                    <th>Component</th>
                    <th>Subset</th>
                    <th title="Design Master">DM</th>
                    <th title="Panel">Pan</th>
                    <th title="Front variables required?">FR Req</th>
                    <th title="Back variables required?">BK Req</th>
                    <th>Confirm</th>
                    <th>Hide</th>
                </tr>
            </thead>
            <tbody>
            <?php
            foreach($subsetPanelsNotConfirmed as $subsetPanel) {
                $subset = $subsetPanel->getSubset();
                if($projectId && $subsetPanel->project_id != $projectId) continue;
                if(!$showHidden && $subsetPanel->hide_from_variable_confirmation) continue;
                if($subsetPanel->hasBeenComposed()) continue;
                if($subset->all_dnc() === DNCStatus::AllDNC) continue;

                $projectsInList[$subsetPanel['project_code']] = array('id' => $subsetPanel['project_id'], 'code' => $subsetPanel['project_code']);

                echo "<tr id='subsetpanelid_{$subsetPanel['subset_id']}_{$subsetPanel['id']}'>";
                echo "<td>".$subsetPanel['project_code']."</td>";
                echo "<td>".$subsetPanel['component_name']."</td>";
                echo "<td>".$subsetPanel['subset_name']."</td>";
                echo "<td>";
                if($subset->has_design_master())
                    echo '<img title="View design master preview" src="../images/eye.png" class="show_lightbox_dm_images panelVarConfPage"/>';
                else
                    echo '<img title="The design master is not routing yet." src="../images/eye.png" class="show_lightbox_dm_images show_lightbox_dm_images_disabled panelVarConfPage"/>';
                echo "</td>";
                echo "<td>".$subsetPanel['panel_code']."</td>";
                echo "<td>";
                if($subsetPanel->getVariablesRequired('front')) $checked = 'checked="checked"';
                else $checked = '';
                echo "<input type='checkbox' class='front-req' {$checked} />";
                echo "</td>";
                echo "<td>";
                if($subsetPanel->getVariablesRequired('back')) $checked = 'checked="checked"';
                else $checked = '';
                echo "<input type='checkbox' class='back-req' {$checked} />";
                echo "</td>";
                echo "<td>";
                if(!$subsetPanel->variables_front_confirmed_by_user_id
                    && !$subsetPanel->variables_back_confirmed_by_user_id) {
                    echo "
                        <a class='confirm confirm_front' href='#'>FR</a>
                        <a class='confirm confirm_back' href='#'>BK</a>
                        <a class='confirm confirm_both' href='#'>Both</a>
                    ";
                } else if(!$subsetPanel->variables_front_confirmed_by_user_id) {
                    echo "<a class='confirm confirm_front' href='#'>FR</a>";
                } else if(!$subsetPanel->variables_back_confirmed_by_user_id) {
                    echo "<a class='confirm confirm_back' href='#'>BK</a>";
                }
                echo "</td>";
                echo "<td>";
                if($subsetPanel->hide_from_variable_confirmation) {
                    echo "<a class='unhide-subset-panel' href='#'>Unhide</a>";
                } else {
                    echo "<a class='hide-subset-panel' href='#'>Hide</a>";
                }
                echo "</td>";
                echo "</tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
    <div style="display: none" id="holdDMImages"></div>
</div>
<script type="text/javascript">
    var projectsInList = <?php echo json_encode($projectsInList); ?>;

    $(document).ready(function() {
         var projectsFilter = $('#projectsFilter');
        projectsFilter.empty();
        projectsFilter.append('<option value="">Projects</option>');
        $.each(projectsInList, function() {
            projectsFilter.append('<option value="'+this.id+'">'+this.code+'</option>');
        });
        <?php if($projectId) { ?>
        projectsFilter.val('<?php echo $projectId; ?>');
        <?php } ?>
    });

    $('.confirm').click(function() {
        var thatConfirmButton = $(this);
        var subsetPanelRow = thatConfirmButton.closest('tr');
        var subsetPanel = {};
        subsetPanel.id = subsetPanelRow.attr('id').split('_').pop();
        subsetPanel.variables_not_required_front = (subsetPanelRow.find('.front-req').is(':checked')) ? 0 : 1;
        subsetPanel.variables_not_required_back = (subsetPanelRow.find('.back-req').is(':checked')) ? 0 : 1;

        if(thatConfirmButton.hasClass('confirm_both')) {
            subsetPanel.to_confirm = 'both'
        } else if(thatConfirmButton.hasClass('confirm_front')) {
            subsetPanel.to_confirm = 'front'
        } else if(thatConfirmButton.hasClass('confirm_back')) {
            subsetPanel.to_confirm = 'back'
        }

        $.ajax({
            type: "POST",
            url: "panelVariableConfirmation.php",
            data: "userIdConfirming=<?php echo $User->id; ?>&confirm_subset_panel_variables="+JSON.stringify(subsetPanel),
            dataType: "text",
            success: function(data) {
                if(subsetPanel.to_confirm === 'front') {
                    subsetPanelRow.find('.confirm_front').remove();
                    subsetPanelRow.find('.confirm_both').remove();
                } else if(subsetPanel.to_confirm === 'back') {
                    subsetPanelRow.find('.confirm_back').remove();
                    subsetPanelRow.find('.confirm_both').remove();
                }
                if(subsetPanel.to_confirm === 'both' || subsetPanelRow.find('.confirm').length < 1) {
                    subsetPanelRow.remove();
                }
            }
        });
    });

    $('.unhide-subset-panel').live('click', function() {
        var thatHideButton = $(this);
        var subsetPanelRow = thatHideButton.closest('tr');
        var subsetPanelId = subsetPanelRow.attr('id').split('_').pop();

        $.ajax({
            type: "POST",
            url: "panelVariableConfirmation.php",
            data: "unhideSubsetPanel="+subsetPanelId,
            dataType: "text",
            success: function(data) {
                thatHideButton.replaceWith("<a class='hide-subset-panel' href='#'>Hide</a>");
            }
        });
    });

    $('.hide-subset-panel').live('click', function() {
        var thatHideButton = $(this);
        var subsetPanelRow = thatHideButton.closest('tr');
        var subsetPanelId = subsetPanelRow.attr('id').split('_').pop();

        $.ajax({
            type: "POST",
            url: "panelVariableConfirmation.php",
            data: "hideSubsetPanel="+subsetPanelId,
            dataType: "text",
            success: function(data) {
                thatHideButton.replaceWith("<a class='unhide-subset-panel' href='#'>Unhide</a>");
                <?php if(!$showHidden) { ?>
                subsetPanelRow.remove();
                <?php } ?>
            }
        });
    });

    $('.show_lightbox_dm_images').live('click', function() {
        var that_dm_click = $(this);
        var subsetPanelRow = that_dm_click.closest('tr');

        if(that_dm_click.hasClass('show_lightbox_dm_images_disabled'))
            return;

        var spRowId = subsetPanelRow.attr('id').split('_');
        spRowId.pop();
        var subset_id = spRowId.pop();
        var id_to_hold_images = 'holdDMImages';
        $('#'+id_to_hold_images).empty();

        var show_dm = new show_dm_images_for_subset(subset_id, id_to_hold_images, false);
    });

    function filter(showHidden) {
        var projectId = $('#projectsFilter').val();
        var showHidden = ($('#show_hidden').is(':checked')) ? 1 : 0;
        window.location = 'panelVariableConfirmation.php?projectId='+projectId+'&showHidden='+showHidden;
    }

    $('#projectsFilter, #show_hidden').change(filter);
</script>
<script type="text/javascript" src="../script/floating_table_header.js"></script>
<script type="text/javascript" src="../script/show_dm_images_for_subset.js"></script>
<?php include('../includes/footer.php'); ?>