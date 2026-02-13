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

$q_projects_undefined =
"   SELECT pr__.id, pr__.code
    FROM projects pr__
    INNER JOIN components co__ ON pr__.id = co__.project_id
    INNER JOIN subsets su__ ON co__.id = su__.component_id
    INNER JOIN
    (
        SELECT
            su.id subset_id
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN
        (
            SELECT
                SUM(CASE WHEN sv_.source_field='' THEN 1 ELSE 0 END) num_subset_variable_not_sourced,
                su_.id subset_id
            FROM projects pr_
            INNER JOIN components co_ ON pr_.id = co_.project_id
            INNER JOIN subsets su_ ON co_.id = su_.component_id
            INNER JOIN subset_panels sp_ ON su_.id = sp_.subset_id
            LEFT JOIN subset_variables sv_ ON sp_.id = sv_.subset_panel_id
            WHERE
                pr_.active = 1
                AND pr_.shipped_product = 0
                AND (sp_.variables_not_required_front = 0 OR sp_.variables_not_required_back = 0)
            GROUP BY su_.id
        ) svc ON su.id = svc.subset_id
        WHERE
            pr.active = 1
            AND pr.shipped_product = 0
            AND svc.num_subset_variable_not_sourced = 0
        GROUP BY su.id
        ORDER BY su.name
    ) su_join__ ON su__.id = su_join__.subset_id
    GROUP BY pr__.id
    ORDER BY pr__.code
";

$projects = mysql_query($q_projects_undefined);

$components = array();
$subsets = array();

if(isset($_GET['project_id']) && !empty($_GET['project_id']))
{
    $project_id = trim($_GET['project_id']);
    $project = $projectsTable->fetchById($project_id);
    $project_id_ = mysql_real_escape_string($project_id);

    $q_undefined =
    "   SELECT
            co.id component_id,
            su.name subset_name,
            su.id subset_id
        FROM projects pr
        INNER JOIN components co ON pr.id = co.project_id
        INNER JOIN subsets su ON co.id = su.component_id
        INNER JOIN
        (
            SELECT
                SUM(CASE WHEN sv_.source_field='' THEN 1 ELSE 0 END) num_subset_variable_not_sourced,
                su_.id subset_id
            FROM projects pr_
            INNER JOIN components co_ ON pr_.id = co_.project_id
            INNER JOIN subsets su_ ON co_.id = su_.component_id
            INNER JOIN subset_panels sp_ ON su_.id = sp_.subset_id
            LEFT JOIN subset_variables sv_ ON sp_.id = sv_.subset_panel_id
            WHERE
                pr_.id = {$project_id_}
                AND (sp_.variables_not_required_front = 0 OR sp_.variables_not_required_back = 0)
            GROUP BY su_.id
        ) svc ON su.id = svc.subset_id
        WHERE
            pr.id = {$project_id_}
            AND svc.num_subset_variable_not_sourced = 0
        GROUP BY su.id
        ORDER BY su.name
    ";

    $res_undefined = mysql_query($q_undefined);
}
else
{
    $project_id = null;
    $project = null;
}

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
		<title>TCF :: Project Undefined Variables</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            #component_select_label_wrap, #component_select, #subset_select_label_wrap, #subset_select { display: none; }
            h5 { margin-top: 0px; text-transform: none; }
            a { color: #067EBD; text-decoration: none; }
            a:hover { text-decoration: underline; }
            #main_table { margin-top: 15px; }
        </style>
	</head>
<body>
 <div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
<div id="content">
    <div id="main_content" class="fullwidth">
        <h5><?php if($project) echo $project->code; ?> Undefined Variable Locator</h5>

        <span id="project_info_holder">
            <b>Project:</b>
            <select id="project_select">
            <option value="0">Project</option>
            <?php
            while($project_ = mysql_fetch_assoc($projects)) {
                if($project_['id'] == $project['id'])
                    $selected = " selected='selected' ";
                else
                    $selected = '';

                echo "<option {$selected} value='{$project_['id']}'>{$project_['code']}</option>";
            }
            ?>
            </select>
        </span>

        <?php if($project) { ?>
        <span id="right_top_menu">
        </span>
        <table id="main_table">
            <thead>
                <th>Subset</th>
            </thead>
            <tbody>
            <?php
                while($row_undefined = mysql_fetch_assoc($res_undefined))
                {
                    echo "
                        <tr>
                            <td><a target='_blank' href='showCardVariableStatus.php?btnSubmit=Show Status&project={$project_id}&component={$row_undefined['component_id']}-{$row_undefined['subset_id']}'>{$row_undefined['subset_name']}</a></td>
                        </tr>
                    ";
                }
            ?>
            </tbody>
        </table>
        <?php } ?>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {

    });

    $('#project_select').change(function() {
        var project_id = $(this).val();
        var project_info = '';

        if(project_id && project_id != 0) {
            project_info = '?project_id='+project_id;
        }

        window.location = "projectUndefinedVariables.php"+project_info;
    });
</script>
<?php include('../includes/footer.php'); ?>