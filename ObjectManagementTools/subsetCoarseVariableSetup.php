<?php
require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.VariableTypes.php');
require_once('../includes/class.SubsetCoarseVariableRequirements.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once('../includes/class.DashCronAPI.php');

$projectsT = new Projects();
$variableTypesT = new VariableTypes();
$subsetsT = new Subsets();
$coarseReqT = new SubsetCoarseVariableRequirements();

if(!isset($_GET['projectId']) || empty($_GET['projectId'])) die('No projectId provided.');
$project = $projectsT->fetchById($_GET['projectId']);
if(!$project) die('Project not found.');

$allVariableTypes = $variableTypesT->fetchAllVariableTypes();

if(isset($_POST) && !empty($_POST)) {
    if(isset($_POST['saveSubset'])) {
        $postSubset = $subsetsT->fetchById($_POST['subset_id']);
        $reqVar = $coarseReqT->fetchBySubsetIdAndVariableTypeId($postSubset->id, $_POST['variable_type_id']);
        if($_POST['required'] === 'UNKNOWN')
        {
            if($reqVar)
            {
                //$reqVar->delete();
            }
        }
        else
        {
            $updateArr = array(
                'subset_id' => $postSubset->id,
                'variable_type_id' => $_POST['variable_type_id'],
                'updated_by' => $_POST['updated_by'],
                'required' => $_POST['required']
            );
            if(!$reqVar)
            {
                $coarseReqT->insert($updateArr);
            }
            else
            {
                $reqVar->setFromArray($updateArr);
                $reqVar->save();
            }

            DashCronAPI::create_refresh_queue_entry_by_subset($_POST['subset_id'], false, 123);
        }
        exit();
    }
}

require_once('../login/loginChecker.php');

$subsets = $project->getSubsets('name');
$allProjects = $projectsT->fetchActiveAndNotShipped('code');
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
        <title>TCF :: Subset Coarse Variable Setup</title>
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
            img.show_lightbox_dm_images:hover { cursor: pointer; }
            .status-led { width: 14px; }
        </style>
        <link rel="stylesheet" href="../ProofReviewCenter/js/fancybox/jquery.fancybox-1.3.1.css" type="text/css" media="screen" />
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <select style="margin-right: 20px;" id="projectsFilter">
                <?php
                foreach($allProjects as $allProject)
                {
                    $sel = ($allProject->id == $project->id) ? 'selected="selected"' : '';
                    echo "<option {$sel} value='{$allProject['id']}'>{$allProject['code']}</option>";
                }
                ?>
            </select>

            <table style="margin-top: 15px;" class="tableWithFloatingHeader">
                <thead>
                <tr>
                    <th>Subset</th>
                    <?php
                    foreach($allVariableTypes as $allVariableType)
                    {
                        echo "<th>{$allVariableType->name} Required</th>";
                        echo "<th>{$allVariableType->name} Repo</th>";
                    }
                    ?>
                    <th>DM</th>
                </tr>
                </thead>
                <tbody>
                <?php
                foreach($subsets as $subset) {
                    echo "<tr id='subsetrowid_{$subset->id}'>";
                    echo "<td>{$subset->name}</td>";
                    foreach($allVariableTypes as $allVariableType)
                    {
                        $variableReq = $coarseReqT->fetchBySubsetIdAndVariableTypeId($subset->id, $allVariableType->id);
                        echo "<td>";

                        echo "<select class='variableTypeReq' name='variableTypeId_{$allVariableType->id}'>";
                        if(!$variableReq)
                        {
                            echo "<option selected='selected' value='UNKNOWN'>Unknown</option>";
                        }
                        if($variableReq && $variableReq->required) $sel = "selected='selected'"; else $sel = '';
                        echo "<option {$sel} value='1'>Required</option>";
                        if($variableReq && !$variableReq->required) $sel = "selected='selected'"; else $sel = '';
                        echo "<option {$sel} value='0'>Not Required</option>";
                        echo "</select>";

                        echo "</td>";

                        echo "<td>";
                        if($subset->variableTypeInRepo($allVariableType->id))
                        {
                            echo "<img class='status-led' src='../images/green_check.gif'/>";
                        }
                        else
                        {
                            echo "<img class='status-led' src='../images/red_x.png'/>";
                        }
                        echo "</td>";
                    }
                    echo "<td>";
                    if($subset->has_design_master())
                        echo '<img title="View design master preview" src="../images/eye.png" class="show_lightbox_dm_images panelVarConfPage"/>';
                    else
                        echo '<img title="The design master is not routing yet." src="../images/eye.png" class="show_lightbox_dm_images show_lightbox_dm_images_disabled panelVarConfPage"/>';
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

        $(".variableTypeReq").change(function() {
            var that_chk = $(this);
            var subsetRow = that_chk.closest('tr');
            var subset_id = subsetRow.attr('id').split('_').pop();
            var is_req = that_chk.val();
            if(is_req === 'UNKNOWN')
            {
                alert('Once a requirement is set it cannot be unknown. Change not saved.');
                return;
            }
            else
            {
                that_chk.find('option[value=UNKNOWN]').remove();
            }
            var req = {
                'subset_id' : subset_id,
                'variable_type_id' : that_chk.attr('name').split('_').pop(),
                'required' : is_req,
                'updated_by' : <?php echo $User->id; ?>,
                'saveSubset' : 1
            };
            $.post('subsetCoarseVariableSetup.php?projectId=<?php echo $project->id; ?>', req);
        });

        $('.show_lightbox_dm_images').live('click', function() {
            var that_dm_click = $(this);
            var subsetRow = that_dm_click.closest('tr');

            if(that_dm_click.hasClass('show_lightbox_dm_images_disabled'))
                return;

            var subset_id = subsetRow.attr('id').split('_').pop();
            var id_to_hold_images = 'holdDMImages';
            $('#'+id_to_hold_images).empty();

            var show_dm = new show_dm_images_for_subset(subset_id, id_to_hold_images, false);
        });


        $('#projectsFilter').change(function() {
            var projectId = $(this).val();
            window.location = 'subsetCoarseVariableSetup.php?projectId='+projectId;
        });
    </script>
    <script type="text/javascript" src="../script/floating_table_header.js"></script>
    <script type="text/javascript" src="../script/show_dm_images_for_subset.js"></script>
<?php include('../includes/footer.php'); ?>